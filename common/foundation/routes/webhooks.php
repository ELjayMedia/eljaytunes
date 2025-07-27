<?php

use Common\Billing\Gateways\Paypal\PaypalWebhookController;
use Common\Billing\Gateways\Stripe\StripeWebhookController;
use Common\Billing\Gateways\Paystack\PaystackWebhookController;
use Illuminate\Support\Facades\Route;

// PAYPAL
Route::post('billing/paypal/webhook', [
    PaypalWebhookController::class,
    'handleWebhook',
]);

// STRIPE
Route::post('billing/stripe/webhook', [
    StripeWebhookController::class,
    'handleWebhook',
]);

// PAYSTACK
Route::post('billing/paystack/webhook', [
    PaystackWebhookController::class,
    'handleWebhook',
]);
