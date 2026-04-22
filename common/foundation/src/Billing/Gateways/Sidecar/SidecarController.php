<?php namespace Common\Billing\Gateways\Sidecar;

use Common\Billing\Models\Product;
use Common\Core\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class SidecarController extends BaseController
{
    public function __construct(
        protected Request $request,
        protected Sidecar $sidecar,
    ) {
        $this->middleware('auth');
    }

    public function createIntent(): Response|JsonResponse
    {
        $providers = collect(Sidecar::PROVIDERS)
            ->filter(fn(string $provider) => $this->sidecar->isProviderEnabled($provider))
            ->values()
            ->all();

        $data = $this->validate($this->request, [
            'product_id' => 'required|integer|exists:products,id',
            'price_id' => 'required|integer|exists:prices,id',
            'provider' => ['required', Rule::in($providers)],
            'phone' => 'nullable|string|max:40',
        ]);

        $product = Product::findOrFail($data['product_id']);
        $price = $product->prices()->findOrFail($data['price_id']);

        $intent = $this->sidecar->createIntent(
            Auth::user(),
            $price,
            $data['provider'],
            $data['phone'] ?? null,
        );

        return $this->success($intent);
    }
}
