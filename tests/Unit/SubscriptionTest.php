<?php

namespace Tests\Unit;

use Common\Billing\Subscription;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    /** @covers \Common\Billing\Subscription::toNormalizedArray */
    public function test_to_normalized_array_returns_gateway_name()
    {
        $subscription = new Subscription(['gateway_name' => 'stripe']);
        $normalized = $subscription->toNormalizedArray();
        $this->assertEquals('stripe', $normalized['name']);
    }
}
