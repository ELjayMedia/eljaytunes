<?php

namespace App\Services\Backoffice;

use App\Services\Royalties\ListenerRoyaltyCalculator;
use DateTimeImmutable;
use DateTimeZone;

/**
 * TUNES-41 part 2: the monthly royalties statement that n8n reads on the 1st
 * (AGENCY-153) and records in Perfex as one royalties expense per artist.
 *
 * Each subscriber's payment for the month is split with the per-listener
 * rule (ListenerRoyaltyCalculator: EljayTunes keeps 30%, the rest goes to the
 * artists that subscriber played that month, by play share; 80% for the
 * referring artist in the first 12 months). A plan paid for several months at
 * once (quarterly) counts towards each month it covers, not only the month it
 * was paid in.
 *
 * Only per-artist sums leave EljayTunes: no subscriber appears in the answer.
 * Plain PHP with no framework calls, so it is unit tested on its own.
 */
final class RoyaltyStatement
{
    /** How far back a paid invoice can still cover the statement month. */
    public const LOOKBACK_MONTHS = 11;

    public static function isMonth(?string $value): bool
    {
        if ($value === null || !preg_match('/^(\d{4})-(\d\d)$/', $value, $m)) {
            return false;
        }
        $month = (int) $m[2];

        return $month >= 1 && $month <= 12 && (int) $m[1] >= 2000;
    }

    /**
     * The Eswatini calendar month (UTC+2 all year) as a UTC window [from, to).
     *
     * @return array{0: string, 1: string}
     */
    public static function monthWindowUtc(string $month, int $monthsBack = 0): array
    {
        $start = new DateTimeImmutable($month . '-01 00:00:00', new DateTimeZone('+02:00'));
        $from = $start->modify("-{$monthsBack} months");
        $utc = new DateTimeZone('UTC');

        return [
            $from->setTimezone($utc)->format('Y-m-d H:i:s'),
            $start->modify('+1 month')->setTimezone($utc)->format('Y-m-d H:i:s'),
        ];
    }

    /** The Eswatini month (Y-m) a UTC database timestamp falls in. */
    public static function eswatiniMonth(string $utcTimestamp): string
    {
        return (new DateTimeImmutable($utcTimestamp, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone('+02:00'))
            ->format('Y-m');
    }

    /** How many months one payment of a price covers. */
    public static function monthsCovered(?string $interval, ?int $intervalCount): int
    {
        $count = max(1, (int) ($intervalCount ?? 1));

        return match (strtolower((string) $interval)) {
            'year' => 12 * $count,
            'week', 'day' => 1,
            default => $count,
        };
    }

    /**
     * The part of a payment that belongs to $statementMonth. A payment covering
     * n months is split into n equal parts in whole cents; the first month
     * keeps the leftover cents so the parts add back up to the payment.
     */
    public static function shareForMonth(int $amountCents, string $paidMonth, int $months, string $statementMonth): int
    {
        $months = max(1, $months);
        $offset = self::monthsBetween($paidMonth, $statementMonth);
        if ($amountCents <= 0 || $offset < 0 || $offset >= $months) {
            return 0;
        }
        $part = intdiv($amountCents, $months);

        return $offset === 0 ? $amountCents - $part * ($months - 1) : $part;
    }

    public static function monthsBetween(string $from, string $to): int
    {
        [$fy, $fm] = array_map('intval', explode('-', $from));
        [$ty, $tm] = array_map('intval', explode('-', $to));

        return ($ty - $fy) * 12 + ($tm - $fm);
    }

    /**
     * Turn plays grouped by track into plays per artist, splitting a play on
     * a track with several credited artists equally between them.
     *
     * @param array<int, int> $playsByTrack track id => plays
     * @param array<int, int[]> $artistsByTrack track id => credited artist ids
     * @return array<int, float> artist id => plays
     */
    public static function playsByArtist(array $playsByTrack, array $artistsByTrack): array
    {
        $out = [];
        foreach ($playsByTrack as $trackId => $plays) {
            $artists = array_values(array_unique(array_map('intval', $artistsByTrack[$trackId] ?? [])));
            if (!$artists || $plays <= 0) {
                continue;
            }
            $each = (float) $plays / count($artists);
            foreach ($artists as $artistId) {
                $out[$artistId] = ($out[$artistId] ?? 0.0) + $each;
            }
        }

        return $out;
    }

    /**
     * @param string $month statement month, Y-m
     * @param array<int, int> $paymentsByUser subscriber id => cents for this month
     * @param array<int, array<int, float>> $playsByUser subscriber id => (artist id => plays this month)
     * @param array<int, array{artist_id: int, signed_up_at: string}> $referrals subscriber id => referral
     * @param array<int, string> $artistNames artist id => name
     * @return array{month: string, currency: string, artists: list<array{external_id: string, artist_id: int, name: string, amount: float, plays: float}>, totals: array{subscriber_payments: float, artists: float, platform: float}, subscribers: int}
     */
    public static function build(
        string $month,
        array $paymentsByUser,
        array $playsByUser,
        array $referrals,
        array $artistNames,
        ListenerRoyaltyCalculator $calculator,
    ): array {
        $periodStart = new DateTimeImmutable($month . '-01 00:00:00', new DateTimeZone('+02:00'));
        $byArtist = [];
        $paymentsTotal = 0;
        $artistsTotal = 0;

        ksort($paymentsByUser);
        foreach ($paymentsByUser as $userId => $cents) {
            $cents = max(0, (int) $cents);
            $paymentsTotal += $cents;
            $referral = $referrals[$userId] ?? null;
            $split = $calculator->split(
                $cents,
                $playsByUser[$userId] ?? [],
                $referral ? (int) $referral['artist_id'] : null,
                $referral ? new DateTimeImmutable($referral['signed_up_at'], new DateTimeZone('UTC')) : null,
                $periodStart,
            );
            foreach ($split->artists as $artistId => $share) {
                $byArtist[$artistId] ??= ['cents' => 0, 'plays' => 0.0];
                $byArtist[$artistId]['cents'] += $share->amountCents;
                $byArtist[$artistId]['plays'] += $share->plays;
                $artistsTotal += $share->amountCents;
            }
        }

        ksort($byArtist);
        $artists = [];
        foreach ($byArtist as $artistId => $row) {
            if ($row['cents'] <= 0) {
                continue;
            }
            $artists[] = [
                'external_id' => 'artist-' . $artistId,
                'artist_id' => (int) $artistId,
                'name' => self::name($artistNames[$artistId] ?? null, $artistId),
                'amount' => round($row['cents'] / 100, 2),
                'plays' => round($row['plays'], 2),
            ];
        }

        return [
            'month' => $month,
            'currency' => 'SZL',
            'artists' => $artists,
            'totals' => [
                'subscriber_payments' => round($paymentsTotal / 100, 2),
                'artists' => round($artistsTotal / 100, 2),
                'platform' => round(($paymentsTotal - $artistsTotal) / 100, 2),
            ],
            'subscribers' => count($paymentsByUser),
        ];
    }

    /** n8n puts the name in a Perfex note: plain text, at most 200 characters. */
    private static function name(?string $name, int $artistId): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $name)) ?? '');

        return $name !== '' ? mb_substr($name, 0, 200) : 'Artist ' . $artistId;
    }
}
