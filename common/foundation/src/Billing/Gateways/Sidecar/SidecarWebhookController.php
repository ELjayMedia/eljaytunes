<?php namespace Common\Billing\Gateways\Sidecar;

use Common\Core\BaseController;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class SidecarWebhookController extends BaseController
{
    public function __construct(
        protected Request $request,
        protected Sidecar $sidecar,
    ) {
    }

    public function handle()
    {
        $payload = $this->request->getContent();
        $signature = $this->request->header('X-Sidecar-Signature');

        if (!$this->sidecar->verifySignature($payload, $signature)) {
            throw new AccessDeniedHttpException('Invalid sidecar signature.');
        }

        $data = $this->validate($this->request, [
            'event' => 'required|string|in:payment.completed',
            'user_id' => 'required|integer|exists:users,id',
            'plan_id' => 'required|integer|exists:prices,id',
            'provider' => 'required|string|in:paystack,momo,deltapay',
            'reference' => 'required|string|max:255',
            'intent_id' => 'nullable',
        ]);

        $subscription = $this->sidecar->syncCompletedPayment(
            $data['user_id'],
            $data['plan_id'],
            $data['provider'],
            $data['reference'],
        );

        return $this->success([
            'subscription' => $subscription->load('product', 'price'),
        ]);
    }
}
