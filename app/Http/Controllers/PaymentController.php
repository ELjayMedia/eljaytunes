<?php

namespace App\Http\Controllers;

use Common\Core\BaseController;
use Illuminate\Support\Facades\Http;
use Exception;
use Illuminate\Http\Request;

class PaymentController extends BaseController
{
    public function redirectToGateway(Request $request)
    {
        try {
            return \Unicodeveloper\Paystack\Facades\Paystack::getAuthorizationUrl()->redirectNow();
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['message' => $e->getMessage()]);
        }
    }

    public function handleGatewayCallback()
    {
        $reference = request('reference');

        $response = Http::withToken(config('services.paystack.secret_key'))
            ->get("https://api.paystack.co/transaction/verify/{$reference}");

        if ($response->failed() || ($response['data']['status'] ?? null) !== 'success') {
            return $this->error('Payment verification failed');
        }

        return $this->success(['payment' => $response['data']]);
    }
}
