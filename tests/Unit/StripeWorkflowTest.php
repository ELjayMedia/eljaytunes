<?php

namespace Tests\Unit;

use App\Models\User;
use Common\Billing\Gateways\Stripe\StripeController;
use Common\Billing\Gateways\Stripe\StripePlans;
use Common\Billing\Gateways\Stripe\StripeWebhookController;
use Common\Billing\Gateways\Stripe\StripeSubscriptions;
use Common\Billing\Models\Price;
use Common\Billing\Models\Product;
use Common\Billing\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Stripe\StripeClient;
use Tests\TestCase;

class StripeWorkflowTest extends TestCase
{
    /** @covers \Common\Billing\Gateways\Stripe\StripePlans::sync */
    public function test_plan_sync_posts_to_stripe()
    {
        Http::fake();

        $client = new class extends StripeClient {
            public $fakeProducts;
            public $fakePrices;
            public function __construct() {}
            public function getService($name)
            {
                return match ($name) {
                    'products' => $this->fakeProducts,
                    'prices' => $this->fakePrices,
                    default => null,
                };
            }
        };
        $client->fakeProducts = new class {
            public function retrieve($id)
            {
                Http::get("https://api.stripe.com/v1/products/$id");
                return null;
            }
            public function create($data)
            {
                Http::post('https://api.stripe.com/v1/products', $data);
                return (object) ['id' => $data['id'] ?? 'prod_fake'];
            }
        };
        $client->fakePrices = new class {
            public function create($data)
            {
                Http::post('https://api.stripe.com/v1/prices', $data);
                return \Stripe\Price::constructFrom(['id' => 'price_fake']);
            }
        };

        $product = new class extends Product {
            public function load($relations)
            {
                return $this;
            }
        };
        $product->fill(['uuid' => 'prod_1', 'name' => 'Pro']);
        $price = new class extends Price {
            public function save(array $options = []) { return true; }
        };
        $price->fill([
            'amount' => 10,
            'currency' => 'usd',
            'interval' => 'month',
            'interval_count' => 1,
        ]);
        $product->setRelation('prices', collect([$price]));

        $plans = new StripePlans($client);
        $this->assertTrue($plans->sync($product));

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.stripe.com/v1/prices';
        });
    }

    /** @covers \Common\Billing\Gateways\Stripe\StripeController::storeSubscriptionDetailsLocally */
    public function test_payment_verification()
    {
        Http::fake();

        $client = new class extends StripeClient {
            public $fakePaymentIntents;
            public function __construct() {}
            public function getService($name)
            {
                return match ($name) {
                    'paymentIntents' => $this->fakePaymentIntents,
                    default => null,
                };
            }
        };
        $client->fakePaymentIntents = new class {
            public function retrieve($id, $params)
            {
                Http::get("https://api.stripe.com/v1/payment_intents/$id", $params);
                return (object) [
                    'invoice' => (object) ['subscription' => 'sub_1'],
                ];
            }
        };

        $subscriptions = new class extends StripeSubscriptions {
            public function __construct() {}
            public function sync(string $stripeSubscriptionId): void
            {
                Http::get("https://api.stripe.com/v1/subscriptions/$stripeSubscriptionId");
            }
        };
        $subscriptions->client = $client; // satisfy typed property

        $stripe = new class extends \Common\Billing\Gateways\Stripe\Stripe {
            public function __construct() {}
        };
        $stripe->client = $client;
        $stripe->subscriptions = $subscriptions;

        $request = Request::create('/stripe/callback', 'POST', [
            'payment_intent_id' => 'pi_test',
        ]);
        app()->instance('request', $request);
        request()->setRouteResolver(function () {
            $route = new \Illuminate\Routing\Route('POST', '/stripe/callback', []);
            $route->computedMiddleware = [];
            $route->action = ['uses' => '\\Common\\Billing\\Gateways\\Stripe\\StripeController@storeSubscriptionDetailsLocally'];
            return $route;
        });
        Auth::shouldReceive('user')->andReturn(new User());
        $controller = new StripeController($request, new Subscription(), $stripe);
        $response = $controller->storeSubscriptionDetailsLocally();
        $this->assertEquals(200, $response->getStatusCode());

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/payment_intents/pi_test');
        });
    }

    /** @covers \Common\Billing\Gateways\Stripe\StripeWebhookController::handleWebhook */
    public function test_webhook_syncs_subscription()
    {
        Http::fake();

        $subscriptions = new class extends StripeSubscriptions {
            public function __construct() {}
            public function sync(string $stripeSubscriptionId): void
            {
                Http::get("https://api.stripe.com/v1/subscriptions/$stripeSubscriptionId");
            }
        };
        $subscriptions->client = new class extends StripeClient {
            public function __construct() {}
        };

        $stripe = new class extends \Common\Billing\Gateways\Stripe\Stripe {
            public function __construct() {}
        };
        $stripe->subscriptions = $subscriptions;

        $controller = new StripeWebhookController($stripe, new Subscription());
        $payload = [
            'type' => 'customer.subscription.created',
            'data' => ['object' => ['id' => 'sub_1', 'status' => 'active']],
        ];
        $response = $controller->handleWebhook(new Request($payload));
        $this->assertEquals(200, $response->getStatusCode());

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/subscriptions/sub_1');
        });
    }
}
