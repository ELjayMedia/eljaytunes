<?php namespace Common\Billing\Gateways\Paystack;

use Common\Billing\Subscription;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\Response;

class PaystackWebhookController extends Controller
{
    public function __construct(protected Paystack $paystack)
    {
    }

    public function handleWebhook(Request $request): Response
    {
        $signature = $request->header('x-paystack-signature');
        $secret = config('services.paystack.webhook_secret');

        if ($secret && $signature !== hash_hmac('sha512', $request->getContent(), $secret)) {
            return response('Invalid signature', 403);
        }

        $payload = $request->all();

        if (isset($payload['event']) && isset($payload['data']['subscription_code'])) {
            $code = $payload['data']['subscription_code'];

            if ($payload['event'] === 'invoice.create' || $payload['event'] === 'subscription.create') {
                $this->paystack->subscriptions->sync($code);
            }

            if ($payload['event'] === 'subscription.disable') {
                $subscription = Subscription::where('gateway_id', $code)->first();
                $subscription?->markAsCancelled();
            }
        }

        return response('Webhook Handled', 200);
    }
}
