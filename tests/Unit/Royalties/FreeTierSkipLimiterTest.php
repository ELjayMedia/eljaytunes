<?php

namespace Tests\Unit\Royalties;

use App\Services\Royalties\FreeTierSkipLimiter;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class FreeTierSkipLimiterTest extends TestCase
{
    public function test_free_listener_gets_six_skips_in_a_rolling_hour(): void
    {
        $limiter = new FreeTierSkipLimiter(6);
        $now = new DateTimeImmutable('2027-03-01 12:00:00');
        $skips = [];
        for ($i = 0; $i < 6; $i++) {
            $skips[] = $now->modify("-{$i} minutes");
        }

        $this->assertSame(0, $limiter->remaining($skips, $now));
        $this->assertFalse($limiter->canSkip(false, $skips, $now));
        // An hour after the oldest skip, one comes back.
        $this->assertSame(1, $limiter->remaining($skips, $now->modify('+55 minutes')));
    }

    public function test_old_skips_do_not_count(): void
    {
        $limiter = new FreeTierSkipLimiter(6);
        $now = new DateTimeImmutable('2027-03-01 12:00:00');
        $skips = [$now->modify('-61 minutes'), $now->modify('-2 hours')];

        $this->assertSame(6, $limiter->remaining($skips, $now));
    }

    public function test_subscribers_are_never_limited(): void
    {
        $limiter = new FreeTierSkipLimiter(0);
        $this->assertTrue($limiter->canSkip(true, [], new DateTimeImmutable()));
        $this->assertFalse($limiter->canSkip(false, [], new DateTimeImmutable()));
    }
}
