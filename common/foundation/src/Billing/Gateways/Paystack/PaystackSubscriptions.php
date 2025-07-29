<?php

namespace Common\Billing\Gateways\Paystack;

use Common\Billing\Subscription;
use Common\Billing\Models\Product;
use Common\Billing\Models\Price;
use Illuminate\Support\Facades\Http;

class PaystackSubscriptions
{
    public function changePlan(
        Subscription $subscription,
        Product $newProduct,
        Price $newPrice,
    ): bool {
        $secret = config('services.paystack.secret_key');

        Http::withToken($secret)->put(
            'https://api.paystack.co/subscription/' . $subscription->gateway_id,
            [
                'plan' => $newPrice->paystack_id ?? $newPrice->id,
            ],
        );

        return true;
    }

    public function cancel(
        Subscription $subscription,
        bool $atPeriodEnd = true,
    ): bool {
        $secret = config('services.paystack.secret_key');

        Http::withToken($secret)->post('https://api.paystack.co/subscription/disable', [
            'code' => $subscription->gateway_id,
            'token' => $subscription->gateway_id,
        ]);

        return true;
    }

    public function resume(Subscription $subscription, array $params = []): bool
    {
        $secret = config('services.paystack.secret_key');

        Http::withToken($secret)->post('https://api.paystack.co/subscription/enable', [
            'code' => $subscription->gateway_id,
            'token' => $subscription->gateway_id,
        ]);

        return true;
    }

    public function isIncomplete(Subscription $subscription): bool
    {
        return $subscription->gateway_status === 'pending';
    }

    public function isPastDue(Subscription $subscription): bool
    {
        return $subscription->gateway_status === 'past_due';
    }

    public function sync(string $paystackSubscriptionId, ?int $userId = null): void
    {
        $secret = config('services.paystack.secret_key');

        Http::withToken($secret)->get(
            'https://api.paystack.co/subscription/' . $paystackSubscriptionId,
        );
    }
}
