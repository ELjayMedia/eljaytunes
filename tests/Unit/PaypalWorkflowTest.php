<?php

namespace Tests\Unit;

use Common\Billing\Gateways\Paypal\PaypalController;
use Common\Billing\Gateways\Paypal\PaypalPlans;
use Common\Billing\Gateways\Paypal\PaypalWebhookController;
use Common\Billing\Models\Price;
use Common\Billing\Models\Product;
use Common\Billing\Subscription;
use Common\Settings\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class PaypalWorkflowTest extends TestCase
{
    /** @covers \Common\Billing\Gateways\Paypal\PaypalPlans::sync */
    public function test_plan_sync_posts_to_paypal()
    {
        app(Settings::class)->set('billing.paypal_test_mode', true);
        config()->set('services.paypal.client_id', 'id');
        config()->set('services.paypal.secret', 'secret');
        config()->set('services.paypal.product_id', 'prod_1');
        config()->set('services.paypal.product_name', 'Pro');

        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
                'access_token' => 'token',
                'expires_in' => 3600,
            ], 200),
            'https://api-m.sandbox.paypal.com/v1/catalogs/products/*' => Http::response([], 404),
            'https://api-m.sandbox.paypal.com/v1/catalogs/products' => Http::response([], 201),
            'https://api-m.sandbox.paypal.com/v1/billing/plans' => Http::response(['id' => 'plan_1'], 201),
        ]);

        $product = new Product(['name' => 'Pro']);
        $price = new Price([
            'amount' => 10,
            'currency' => 'usd',
            'interval' => 'month',
            'interval_count' => 1,
        ]);
        $product->setRelation('prices', collect([$price]));

        $plans = new PaypalPlans();
        $this->assertTrue($plans->sync($product));

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api-m.sandbox.paypal.com/v1/billing/plans';
        });
    }

    /** @covers \Common\Billing\Gateways\Paypal\PaypalController::storeSubscriptionDetailsLocally */
    public function test_payment_verification()
    {
        app(Settings::class)->set('billing.paypal_test_mode', true);
        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/billing/subscriptions/*' => Http::response([
                'id' => 'sub_1',
            ], 200),
        ]);

        $paypalSubscriptions = new class {
            public function sync($id, $userId = null)
            {
                Http::get("https://api-m.sandbox.paypal.com/v1/billing/subscriptions/$id");
            }
        };
        $paypal = Mockery::mock('Common\\Billing\\Gateways\\Paypal\\Paypal');
        $paypal->subscriptions = $paypalSubscriptions;

        $request = Request::create('/paypal/callback', 'POST', [
            'paypal_subscription_id' => 'sub_1',
        ]);
        Auth::shouldReceive('id')->andReturn(1);
        $controller = new PaypalController($request, new Subscription(), $paypal);
        $response = $controller->storeSubscriptionDetailsLocally();
        $this->assertEquals(200, $response->getStatusCode());

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/billing/subscriptions/sub_1');
        });
    }

    /** @covers \Common\Billing\Gateways\Paypal\PaypalWebhookController::handleWebhook */
    public function test_webhook_syncs_subscription()
    {
        app(Settings::class)->set('billing.paypal_test_mode', true);
        Http::fake([
            'https://api-m.sandbox.paypal.com/v1/billing/subscriptions/*' => Http::response([
                'id' => 'sub_1',
            ], 200),
        ]);

        $paypalSubscriptions = new class {
            public function sync($id, $userId = null)
            {
                Http::get("https://api-m.sandbox.paypal.com/v1/billing/subscriptions/$id");
            }
        };
        $paypal = Mockery::mock('Common\\Billing\\Gateways\\Paypal\\Paypal');
        $paypal->subscriptions = $paypalSubscriptions;

        $controller = new PaypalWebhookController(new Subscription(), $paypal);
        $payload = [
            'event_type' => 'BILLING.SUBSCRIPTION.ACTIVATED',
            'resource' => ['id' => 'sub_1'],
        ];
        $response = $controller->handleWebhook(new Request($payload));
        $this->assertEquals(200, $response->getStatusCode());

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/billing/subscriptions/sub_1');
        });
    }
}
