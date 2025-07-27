<?php

namespace Tests\Unit;

use Common\Billing\Subscription;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    public function test_to_normalized_array_returns_gateway_name()
    {
        $subscription = Subscription::factory()->make(['gateway_name' => 'stripe']);

        $normalized = $subscription->toNormalizedArray();

        $this->assertEquals('stripe', $normalized['name']);
    }
}
