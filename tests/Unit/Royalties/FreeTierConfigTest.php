<?php

namespace Tests\Unit\Royalties;

use PHPUnit\Framework\TestCase;

/**
 * TUNES-25: the player reads these values from the bootstrap data, so the
 * defaults must match the free tier decided in TUNES-33.
 */
class FreeTierConfigTest extends TestCase
{
    public function test_free_tier_defaults_match_the_decision(): void
    {
        $config = require __DIR__.'/../../../config/eljaytunes.php';

        $this->assertTrue($config['free_tier']['enabled']);
        $this->assertTrue($config['free_tier']['shuffle_only']);
        $this->assertSame(6, $config['free_tier']['skips_per_hour']);
        $this->assertFalse($config['free_tier']['offline_downloads']);
    }
}
