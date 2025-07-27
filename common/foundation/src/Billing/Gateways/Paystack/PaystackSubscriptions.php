<?php

namespace Common\Billing\Gateways\Paystack;

use Common\Billing\Subscription;
use Common\Billing\Models\Product;
use Common\Billing\Models\Price;

class PaystackSubscriptions
{
    public function changePlan(
        Subscription $subscription,
        Product $newProduct,
        Price $newPrice,
    ): bool {
        // Implement Paystack change plan logic
        return true;
    }

    public function cancel(
        Subscription $subscription,
        bool $atPeriodEnd = true,
    ): bool {
        // Implement Paystack cancel logic
        return true;
    }

    public function resume(Subscription $subscription, array $params = []): bool
    {
        // Implement Paystack resume logic
        return true;
    }

    public function isIncomplete(Subscription $subscription): bool
    {
        // Implement Paystack incomplete check
        return false;
    }

    public function isPastDue(Subscription $subscription): bool
    {
        // Implement Paystack past due check
        return false;
    }

    public function sync(string $paystackSubscriptionId, ?int $userId = null): void
    {
        // Sync subscription with Paystack
    }
}
