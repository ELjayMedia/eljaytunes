<?php

namespace Tests\Unit\Royalties;

use App\Services\Royalties\ListenerRoyaltyCalculator;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class ListenerRoyaltyCalculatorTest extends TestCase
{
    private ListenerRoyaltyCalculator $calc;

    protected function setUp(): void
    {
        $this->calc = new ListenerRoyaltyCalculator(3000, 8000, 12);
    }

    public function test_monthly_payment_keeps_30_percent_and_splits_70_by_play_share(): void
    {
        // E25 monthly plan; artist 1 got 3 plays, artist 2 got 1.
        $split = $this->calc->split(2500, [1 => 3, 2 => 1]);

        $this->assertSame(1312, $split->forArtist(1)); // 1750 * 3/4 = 1312.5, rounded down
        $this->assertSame(437, $split->forArtist(2));  // 1750 * 1/4 = 437.5
        $this->assertSame(751, $split->platformCents);
        $this->assertSame(2500, $split->platformCents + $split->artistTotalCents());
    }

    public function test_only_artists_the_subscriber_played_are_paid(): void
    {
        $split = $this->calc->split(7000, [5 => 10, 6 => 0]);

        $this->assertSame(4900, $split->forArtist(5)); // whole 70% of the E70 plan
        $this->assertSame(0, $split->forArtist(6));
        $this->assertArrayNotHasKey(6, $split->artists);
        $this->assertSame(2100, $split->platformCents);
    }

    public function test_no_plays_means_nothing_to_artists(): void
    {
        $split = $this->calc->split(2500, []);

        $this->assertSame([], $split->artists);
        $this->assertSame(2500, $split->platformCents);
    }

    public function test_referring_artist_gets_80_percent_rate_within_12_months(): void
    {
        $signedUp = new DateTimeImmutable('2027-01-15');
        $split = $this->calc->split(2500, [1 => 1, 2 => 1], 1, $signedUp, new DateTimeImmutable('2027-06-01'));

        $this->assertSame(1000, $split->forArtist(1)); // 2500 * 80% * 1/2
        $this->assertTrue($split->artists[1]->referralRate);
        $this->assertSame(875, $split->forArtist(2));  // 2500 * 70% * 1/2
        $this->assertFalse($split->artists[2]->referralRate);
        $this->assertSame(625, $split->platformCents);
    }

    public function test_referral_rate_ends_after_12_months(): void
    {
        $signedUp = new DateTimeImmutable('2027-01-15');

        $this->assertTrue($this->calc->referralActive(1, $signedUp, new DateTimeImmutable('2028-01-14')));
        $this->assertFalse($this->calc->referralActive(1, $signedUp, new DateTimeImmutable('2028-01-15')));
        $this->assertFalse($this->calc->referralActive(1, $signedUp, new DateTimeImmutable('2026-12-31')));

        $split = $this->calc->split(2500, [1 => 1], 1, $signedUp, new DateTimeImmutable('2028-02-01'));
        $this->assertSame(1750, $split->forArtist(1));
        $this->assertFalse($split->artists[1]->referralRate);
    }

    public function test_no_referrer_means_normal_rate(): void
    {
        $this->assertFalse($this->calc->referralActive(null, new DateTimeImmutable(), new DateTimeImmutable()));
        $this->assertFalse($this->calc->referralActive(1, null, new DateTimeImmutable()));
    }

    public function test_features_split_a_play_equally(): void
    {
        $plays = ListenerRoyaltyCalculator::creditPlays([[1], [1, 2], [2, 2], []]);

        $this->assertEqualsWithDelta(1.5, $plays[1], 1e-9);
        $this->assertEqualsWithDelta(1.5, $plays[2], 1e-9);

        $split = $this->calc->split(2500, $plays);
        $this->assertSame(875, $split->forArtist(1));
        $this->assertSame(875, $split->forArtist(2));
    }

    public function test_split_never_pays_out_more_than_the_payment(): void
    {
        $plays = [];
        for ($i = 1; $i <= 37; $i++) {
            $plays[$i] = ($i * 7) % 11 + 1;
        }
        foreach ([1, 2499, 2500, 7000, 99999] as $payment) {
            $split = $this->calc->split($payment, $plays, 3, new DateTimeImmutable('2027-01-01'), new DateTimeImmutable('2027-02-01'));
            $this->assertSame($payment, $split->platformCents + $split->artistTotalCents());
            $this->assertGreaterThanOrEqual((int) floor($payment * 0.2), $split->platformCents);
        }
    }

    public function test_average_earnings_per_stream(): void
    {
        $this->assertSame(12.5, ListenerRoyaltyCalculator::averagePerStreamCents(250, 20));
        $this->assertSame(0.0, ListenerRoyaltyCalculator::averagePerStreamCents(250, 0));
    }

    public function test_rejects_bad_settings_and_payments(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ListenerRoyaltyCalculator(12000);
    }

    public function test_rejects_negative_payment(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->calc->split(-1, [1 => 1]);
    }
}
