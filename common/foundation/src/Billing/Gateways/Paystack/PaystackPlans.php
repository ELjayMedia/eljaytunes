<?php

namespace Common\Billing\Gateways\Paystack;

use Common\Billing\Models\Product;
use Common\Billing\Models\Price;

class PaystackPlans
{
    public function sync(Product $product): bool
    {
        // Implement actual Paystack plan sync logic
        return true;
    }

    public function delete(Product $product): bool
    {
        // Implement Paystack plan deletion
        return true;
    }
}
