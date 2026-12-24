<?php

namespace App\Services\Royalties;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * TUNES-33: free listeners get a set number of skips in any rolling hour
 * (6 by default). Paid listeners are never limited.
 */
final class FreeTierSkipLimiter
{
    public function __construct(private readonly int $skipsPerHour = 6)
    {
    }

    public static function fromConfig(): self
    {
        return new self((int) config('eljaytunes.free_tier.skips_per_hour', 6));
    }

    /** @param DateTimeInterface[] $recentSkips */
    public function remaining(array $recentSkips, DateTimeInterface $now): int
    {
        $since = DateTimeImmutable::createFromInterface($now)->modify('-1 hour');
        $used = count(array_filter(
            $recentSkips,
            fn (DateTimeInterface $at) => $at > $since && $at <= $now,
        ));

        return max(0, $this->skipsPerHour - $used);
    }

    /** @param DateTimeInterface[] $recentSkips */
    public function canSkip(bool $isSubscriber, array $recentSkips, DateTimeInterface $now): bool
    {
        return $isSubscriber || $this->remaining($recentSkips, $now) > 0;
    }
}
