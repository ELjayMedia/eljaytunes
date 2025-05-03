<?php
namespace App\PaymentGateways;

use Yabacon\Paystack;
use Vebto\Billing\Gateways\GatewayInterface;
use Illuminate\Http\Request;

class PaystackGateway implements GatewayInterface
{
    public function code(): string { return 'paystack'; }

    public function title(): string { return 'Paystack'; }

    public function initiate(array $data)
    {
        $paystack = new Paystack(config('services.paystack.secret'));
        $response = $paystack->transaction->initialize([
            'amount'    => $data['amount'] * 100,  // kobo
            'email'     => $data['user']->email,
            'callback_url' => route('paystack.callback'),
            'metadata'  => ['order_id' => $data['order_id']],
        ]);
        return $response->data->authorization_url;
    }

    public function handleCallback(Request $request)
    {
        $paystack = new Paystack(config('services.paystack.secret'));
        $trx = $paystack->transaction->verify([
            'reference' => $request->get('reference')
        ]);

        if ($trx->data->status === 'success') {
            // Handle successful payment (e.g., activate subscription, record payment, etc.)
        }

        return $trx->data;
    }
}