<?php

namespace Tests\Unit;

use Common\Billing\Gateways\Paystack\PaystackPlans;
use Common\Billing\Models\Product;
use Common\Billing\Models\Price;
use Common\Billing\Subscription;
use Tests\TestCase;
use Illuminate\Support\Facades\Http;

class PaystackWorkflowTest extends TestCase
{
    /** @covers \Common\Billing\Gateways\Paystack\PaystackPlans::sync */
    public function test_plan_sync_posts_to_paystack()
    {
        Http::fake();

        $product = new Product(['name' => 'Pro']);
        $price = new Price([
            'amount' => 10,
            'currency' => 'NGN',
            'interval' => 'month',
            'interval_count' => 1,
        ]);
        $product->setRelation('prices', collect([$price]));

        $plans = new PaystackPlans();
        $this->assertTrue($plans->sync($product));

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.paystack.co/plan';
        });
    }

    /** @covers \App\Http\Controllers\PaymentController::handleGatewayCallback */
    public function test_payment_verification()
    {
        Http::fake([
            'https://api.paystack.co/transaction/verify/*' => Http::response([
                'data' => ['status' => 'success'],
            ], 200),
        ]);

        request()->merge(['reference' => 'abc']);
        request()->setRouteResolver(function () {
            $route = new \Illuminate\Routing\Route('GET', '/payment/callback', []);
            $route->computedMiddleware = [];
            $route->action = ['uses' => 'App\\Http\\Controllers\\PaymentController@handleGatewayCallback'];
            return $route;
        });
        $controller = app(\App\Http\Controllers\PaymentController::class);
        $response = $controller->handleGatewayCallback();
        $this->assertEquals('success', $response->getData(true)['status']);
    }

    /** @covers \Common\Billing\Gateways\Paystack\PaystackWebhookController::handleWebhook */
    public function test_webhook_syncs_subscription()
    {
        Http::fake();

        $payload = [
            'event' => 'subscription.create',
            'data' => ['subscription_code' => 'sub_1'],
        ];

        $controller = app(\Common\Billing\Gateways\Paystack\PaystackWebhookController::class);
        $response = $controller->handleWebhook(new \Illuminate\Http\Request($payload));
        $this->assertEquals(200, $response->getStatusCode());

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/subscription/sub_1');
        });
    }
}
