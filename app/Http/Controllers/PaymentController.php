<?php

namespace App\Http\Controllers;

use Common\Core\BaseController;
use Unicodeveloper\Paystack\Facades\Paystack;
use Exception;
use Illuminate\Http\Request;

class PaymentController extends BaseController
{
    public function redirectToGateway(Request $request)
    {
        try {
            return Paystack::getAuthorizationUrl()->redirectNow();
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['message' => $e->getMessage()]);
        }
    }

    public function handleGatewayCallback()
    {
        $paymentDetails = Paystack::getPaymentData();

        return $this->success(['payment' => $paymentDetails]);
    }
}
