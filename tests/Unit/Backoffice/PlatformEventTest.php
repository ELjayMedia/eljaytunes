<?php

namespace Tests\Unit\Backoffice;

use App\Services\Backoffice\BackofficeTotals;
use App\Services\Backoffice\PlatformEvent;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/** TUNES-41 part 3: artist events pushed to the n8n back office intake. */
class PlatformEventTest extends TestCase
{
    private const SECRET = 'kkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkkk';

    public function test_artist_becomes_a_customer_upserted_event(): void
    {
        $event = PlatformEvent::artistUpserted(42, "  Frans\n <i>Mkhaliphi</i> ", new DateTimeImmutable('2026-12-25 10:00:00+02:00'));

        $this->assertSame([
            'v' => 1,
            'id' => 'artist-42-1798185600',
            'platform' => 'eljaytunes',
            'occurred_at' => '2026-12-25T08:00:00Z',
            'kind' => 'customer.upserted',
            'data' => ['external_id' => 'artist-42', 'role' => 'artist', 'name' => 'Frans Mkhaliphi'],
        ], $event);
        // The intake allows letters, digits and ._:- up to 64 characters in ids.
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9._:-]{1,64}$/', $event['id']);
        $this->assertSame('Artist 7', PlatformEvent::artistUpserted(7, ' ', new DateTimeImmutable())['data']['name']);
    }

    public function test_headers_sign_timestamp_and_raw_body(): void
    {
        $raw = PlatformEvent::encode(PlatformEvent::artistUpserted(1, 'A', new DateTimeImmutable('@1766649600')));
        $headers = PlatformEvent::headers(self::SECRET, '1766649600', $raw);

        $this->assertSame('eljaytunes', $headers['X-Connect-Platform']);
        $this->assertSame('1766649600', $headers['X-Connect-Timestamp']);
        $this->assertSame('sha256=' . hash_hmac('sha256', '1766649600.' . $raw, self::SECRET), $headers['X-Connect-Signature']);
        $this->assertTrue(BackofficeTotals::verify(self::SECRET, '1766649600', $headers['X-Connect-Signature'], $raw, 1766649600));
        $this->assertStringNotContainsString('\/', $raw);
    }

    public function test_outcomes_and_backoff(): void
    {
        $this->assertSame('sent', PlatformEvent::outcome(202));
        $this->assertSame('sent', PlatformEvent::outcome(200));
        foreach ([401, 409, 413, 422] as $status) {
            $this->assertSame('failed', PlatformEvent::outcome($status));
        }
        foreach ([null, 429, 500, 502, 503] as $status) {
            $this->assertSame('retry', PlatformEvent::outcome($status));
        }
        $this->assertSame(60, PlatformEvent::retryDelaySeconds(1));
        $this->assertSame(240, PlatformEvent::retryDelaySeconds(3));
        $this->assertSame(21600, PlatformEvent::retryDelaySeconds(20));
    }
}
