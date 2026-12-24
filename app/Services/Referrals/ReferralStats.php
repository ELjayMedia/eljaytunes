<?php

namespace App\Services\Referrals;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * TUNES-27: turns an artist's referral rows into the numbers on their fan
 * growth panel. Kept free of the database so it can be unit tested.
 */
final class ReferralStats
{
    public function __construct(
        private readonly int $months = 6,
        private readonly int $referralMonths = 12,
    ) {
    }

    /**
     * @param  array<int, array{referred_at: DateTimeInterface, subscribed: bool}>  $referrals
     * @return array{listeners: int, subscribers: int, earning_boost: int, months: array<int, array{month: string, listeners: int, subscribers: int}>}
     */
    public function summarise(array $referrals, DateTimeInterface $now): array
    {
        $now = DateTimeImmutable::createFromInterface($now);
        $boostSince = $now->modify("-{$this->referralMonths} months");

        $months = [];
        $first = $now->modify('first day of this month')->setTime(0, 0)
            ->modify('-'.($this->months - 1).' months');
        for ($i = 0; $i < $this->months; $i++) {
            $key = $first->modify("+{$i} months")->format('Y-m');
            $months[$key] = ['month' => $key, 'listeners' => 0, 'subscribers' => 0];
        }

        $listeners = 0;
        $subscribers = 0;
        $boost = 0;
        foreach ($referrals as $row) {
            $at = DateTimeImmutable::createFromInterface($row['referred_at']);
            if ($at > $now) {
                continue;
            }
            $listeners++;
            if ($row['subscribed']) {
                $subscribers++;
                // TUNES-34: the higher share applies for 12 months from sign-up
                if ($at > $boostSince) {
                    $boost++;
                }
            }
            $key = $at->format('Y-m');
            if (isset($months[$key])) {
                $months[$key]['listeners']++;
                if ($row['subscribed']) {
                    $months[$key]['subscribers']++;
                }
            }
        }

        return [
            'listeners' => $listeners,
            'subscribers' => $subscribers,
            'earning_boost' => $boost,
            'months' => array_values($months),
        ];
    }
}
