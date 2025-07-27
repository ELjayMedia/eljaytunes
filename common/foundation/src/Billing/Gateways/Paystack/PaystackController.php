<?php namespace Common\Billing\Gateways\Paystack;

use Common\Billing\Subscription;
use Common\Core\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class PaystackController extends BaseController
{
    public function __construct(
        protected Request $request,
        protected Subscription $subscription,
        protected Paystack $paystack,
    ) {
        $this->middleware('auth');
    }

    public function storeSubscriptionDetailsLocally(): Response|JsonResponse
    {
        $data = $this->validate($this->request, [
            'paystack_subscription_id' => 'required|string',
        ]);

        $this->paystack->subscriptions->sync(
            $data['paystack_subscription_id'],
            Auth::id(),
        );

        return $this->success();
    }
}
