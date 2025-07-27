<?php namespace Common\Billing\Gateways\Paystack;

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
        // Handle Paystack webhook events
        return response('Webhook Handled', 200);
    }
}
