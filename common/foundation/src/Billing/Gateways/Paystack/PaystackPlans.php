<?php

namespace Common\Billing\Gateways\Paystack;

use Common\Billing\Models\Product;
use Common\Billing\Models\Price;
use Illuminate\Support\Facades\Http;

class PaystackPlans
{
    public function sync(Product $product): bool
    {
        $secret = config('services.paystack.secret_key');

        $prices = $product->prices ?? [];
        foreach ($prices as $price) {
            Http::withToken($secret)->post('https://api.paystack.co/plan', [
                'name' => $product->name,
                'interval' => $price->interval,
                'amount' => (int) ($price->amount * 100),
                'currency' => $price->currency,
            ]);
        }

        return true;
    }

    public function delete(Product $product): bool
    {
        $secret = config('services.paystack.secret_key');

        $prices = $product->prices ?? [];
        foreach ($prices as $price) {
            if ($price->paystack_id ?? false) {
                Http::withToken($secret)->delete(
                    'https://api.paystack.co/plan/' . $price->paystack_id,
                );
            }
        }

        return true;
    }
}
