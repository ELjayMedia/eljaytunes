<?php

namespace App\Services\Backoffice;

use DateTimeInterface;
use DateTimeZone;

/**
 * TUNES-41 part 3: events EljayTunes pushes to the n8n back office intake
 * (https://automate.eljaymedia.com/webhook/backoffice/eljaytunes). Envelope,
 * signature and kinds follow eljay-connect docs/platform-events.md:
 * { v: 1, id, platform, occurred_at, kind, data }, signed with HMAC-SHA256 of
 * "<timestamp>.<raw body>" in X-Connect-Signature as "sha256=<hex>".
 *
 * Only business records (artists) go out, never listener data. Plain PHP, so
 * it is unit tested on its own.
 */
final class PlatformEvent
{
    /** Retries before an event is given up and left for a person to look at. */
    public const MAX_ATTEMPTS = 12;

    /**
     * An artist as a Perfex customer. The id carries the time of the change,
     * so n8n's repeat protection drops resends but lets each rename through.
     */
    public static function artistUpserted(int $artistId, string $name, DateTimeInterface $at): array
    {
        $name = trim(preg_replace('/\s+/u', ' ', strip_tags($name)) ?? '');
        $name = $name !== '' ? mb_substr($name, 0, 191) : 'Artist ' . $artistId;

        return [
            'v' => 1,
            'id' => 'artist-' . $artistId . '-' . $at->getTimestamp(),
            'platform' => BackofficeTotals::PLATFORM,
            'occurred_at' => self::iso($at),
            'kind' => 'customer.upserted',
            'data' => [
                'external_id' => 'artist-' . $artistId,
                'role' => 'artist',
                'name' => $name,
            ],
        ];
    }

    public static function encode(array $event): string
    {
        return json_encode($event, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /** @return array<string, string> */
    public static function headers(string $secret, string $timestamp, string $raw): array
    {
        return [
            'Content-Type' => 'application/json',
            BackofficeTotals::PLATFORM_HEADER => BackofficeTotals::PLATFORM,
            BackofficeTotals::TIMESTAMP_HEADER => $timestamp,
            BackofficeTotals::SIGNATURE_HEADER => 'sha256=' . BackofficeTotals::sign($secret, $timestamp, $raw),
        ];
    }

    /**
     * What to do with an outbox row after n8n answered with $status
     * (null = no answer). 2xx is delivered (200 also means "already had it").
     * 401, 409, 413 and 422 will not get better by retrying.
     */
    public static function outcome(?int $status): string
    {
        if ($status !== null && $status >= 200 && $status < 300) {
            return 'sent';
        }
        if (in_array($status, [401, 409, 413, 422], true)) {
            return 'failed';
        }

        return 'retry';
    }

    /** Seconds to wait before the next try: 1, 2, 4 ... minutes, at most 6 hours. */
    public static function retryDelaySeconds(int $attempts): int
    {
        return (int) min(6 * 3600, 60 * (2 ** max(0, $attempts - 1)));
    }

    private static function iso(DateTimeInterface $at): string
    {
        return \DateTimeImmutable::createFromInterface($at)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
    }
}
