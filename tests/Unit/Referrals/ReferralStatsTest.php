<?php

namespace Tests\Unit\Referrals;

use App\Services\Referrals\ReferralStats;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class ReferralStatsTest extends TestCase
{
    private function row(string $at, bool $subscribed): array
    {
        return ['referred_at' => new DateTimeImmutable($at), 'subscribed' => $subscribed];
    }

    public function test_counts_listeners_and_subscribers_by_month(): void
    {
        $now = new DateTimeImmutable('2026-12-23 12:00:00');
        $stats = (new ReferralStats())->summarise([
            $this->row('2026-12-01', true),
            $this->row('2026-12-20', false),
            $this->row('2026-10-05', true),
            $this->row('2026-03-01', false), // older than the 6 months shown
        ], $now);

        $this->assertSame(4, $stats['listeners']);
        $this->assertSame(2, $stats['subscribers']);
        $this->assertCount(6, $stats['months']);
        $this->assertSame('2026-07', $stats['months'][0]['month']);
        $this->assertSame(
            ['month' => '2026-12', 'listeners' => 2, 'subscribers' => 1],
            $stats['months'][5],
        );
        $this->assertSame(1, $stats['months'][3]['subscribers']);
    }

    public function test_higher_share_only_counts_subscribers_from_the_last_12_months(): void
    {
        $now = new DateTimeImmutable('2026-12-23');
        $stats = (new ReferralStats())->summarise([
            $this->row('2026-06-01', true),
            $this->row('2025-11-01', true), // past the 12 months
            $this->row('2026-11-01', false),
        ], $now);

        $this->assertSame(2, $stats['subscribers']);
        $this->assertSame(1, $stats['earning_boost']);
    }

    public function test_no_referrals_gives_empty_months(): void
    {
        $stats = (new ReferralStats())->summarise([], new DateTimeImmutable('2026-01-15'));

        $this->assertSame(0, $stats['listeners']);
        $this->assertSame('2025-08', $stats['months'][0]['month']);
        $this->assertSame('2026-01', $stats['months'][5]['month']);
    }
}
