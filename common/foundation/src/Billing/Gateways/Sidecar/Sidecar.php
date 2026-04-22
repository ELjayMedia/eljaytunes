<?php namespace Common\Billing\Gateways\Sidecar;

use App\Models\User;
use Carbon\Carbon;
use Common\Billing\Gateways\Contracts\CommonSubscriptionGatewayActions;
use Common\Billing\Models\Price;
use Common\Billing\Models\Product;
use Common\Billing\Subscription;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Sidecar implements CommonSubscriptionGatewayActions
{
    public const PROVIDERS = ['paystack', 'momo', 'deltapay'];

    protected ?array $sidecarEnv = null;

    public function isEnabled(): bool
    {
        return filled(config('services.sidecar.url')) &&
            filled(config('services.sidecar.shared_secret')) &&
            filled(config('services.sidecar.callback_hmac_secret'));
    }

    public function getFrontendConfig(): array
    {
        $providers = collect(self::PROVIDERS)
            ->mapWithKeys(fn(string $provider) => [
                $provider => [
                    'enable' => $this->isProviderEnabled($provider),
                    'requires_phone' => $provider === 'momo',
                    'label' => $this->providerLabel($provider),
                ],
            ])
            ->all();

        return [
            'enable' => $this->isEnabled() && collect($providers)->contains(
                fn(array $provider) => $provider['enable'],
            ),
            'providers' => $providers,
        ];
    }

    public function createIntent(
        User $user,
        Price $price,
        string $provider,
        ?string $phone = null,
    ): array {
        $this->assertProviderEnabled($provider);

        if ($provider === 'momo' && !$phone) {
            throw ValidationException::withMessages([
                'phone' => __('Phone number is required for MTN MoMo.'),
            ]);
        }

        $response = Http::timeout(20)
            ->withHeaders([
                'x-sidecar-key' => config('services.sidecar.shared_secret'),
            ])
            ->post($this->sidecarUrl('/pay/intents'), [
                'user_id' => $user->id,
                'plan_id' => $price->id,
                'provider' => $provider,
                'email' => $user->email,
                'phone' => $phone,
            ]);

        if ($response->failed()) {
            throw ValidationException::withMessages([
                'provider' => [
                    Arr::get(
                        $response->json(),
                        'detail',
                        Arr::get(
                            $response->json(),
                            'error',
                            __('Could not start payment.'),
                        ),
                    ),
                ],
            ]);
        }

        return $response->json();
    }

    public function syncCompletedPayment(
        int $userId,
        int $priceId,
        string $provider,
        string $reference,
    ): Subscription {
        $this->assertProviderEnabled($provider);

        $user = User::findOrFail($userId);
        $price = Price::findOrFail($priceId);

        $subscription = $user->subscriptions()->firstOrNew([
            'gateway_name' => $provider,
            'gateway_id' => $reference,
        ]);

        $subscription
            ->fill([
                'price_id' => $price->id,
                'product_id' => $price->product_id,
                'gateway_name' => $provider,
                'gateway_id' => $reference,
                'gateway_status' => 'ACTIVE',
                'trial_ends_at' => null,
                'ends_at' => null,
                'renews_at' => $this->resolveRenewalDate($price),
            ])
            ->save();

        return $subscription;
    }

    public function syncPlan(Product $product): bool
    {
        return true;
    }

    public function deletePlan(Product $product): bool
    {
        return true;
    }

    public function changePlan(
        Subscription $subscription,
        Product $newProduct,
        Price $newPrice,
    ): bool {
        return true;
    }

    public function cancelSubscription(
        Subscription $subscription,
        bool $atPeriodEnd = true,
    ): bool {
        return true;
    }

    public function resumeSubscription(
        Subscription $subscription,
        array $gatewayParams = [],
    ): bool {
        return true;
    }

    public function isSubscriptionIncomplete(Subscription $subscription): bool
    {
        return false;
    }

    public function isSubscriptionPastDue(Subscription $subscription): bool
    {
        return false;
    }

    public function verifySignature(string $payload, ?string $signature): bool
    {
        if (!$signature || !$this->isEnabled()) {
            return false;
        }

        $expected = $this->expectedSignature($payload);

        return hash_equals($expected, $signature);
    }

    public function expectedSignature(string $payload): string
    {
        return 'sha256=' .
            hash_hmac(
                'sha256',
                $payload,
                config('services.sidecar.callback_hmac_secret'),
            );
    }

    public function isProviderEnabled(string $provider): bool
    {
        if (!$this->isEnabled() || !in_array($provider, self::PROVIDERS)) {
            return false;
        }

        $env = $this->getSidecarEnv();

        return match ($provider) {
            'paystack' => $this->hasRealValue($env['PAYSTACK_SECRET'] ?? null),
            'momo' => $this->hasRealValue($env['MOMO_API_USER'] ?? null) &&
                $this->hasRealValue($env['MOMO_API_KEY'] ?? null) &&
                $this->hasRealValue(
                    $env['MOMO_SUBSCRIPTION_KEY'] ?? null,
                ),
            'deltapay' => $this->hasRealValue(
                $env['DELTAPAY_API_KEY'] ?? null,
            ) &&
                $this->hasRealValue(
                    $env['DELTAPAY_MERCHANT_ID'] ?? null,
                ),
            default => false,
        };
    }

    protected function assertProviderEnabled(string $provider): void
    {
        if ($this->isProviderEnabled($provider)) {
            return;
        }

        throw ValidationException::withMessages([
            'provider' => [
                __(':provider is not configured on this server.', [
                    'provider' => $this->providerLabel($provider),
                ]),
            ],
        ]);
    }

    protected function providerLabel(string $provider): string
    {
        return match ($provider) {
            'paystack' => 'Paystack',
            'momo' => 'MTN MoMo',
            'deltapay' => 'DeltaPay',
            default => Str::title($provider),
        };
    }

    protected function resolveRenewalDate(Price $price): Carbon
    {
        return match ($price->interval) {
            'day' => now()->addDays($price->interval_count),
            'week' => now()->addWeeks($price->interval_count),
            'year' => now()->addYears($price->interval_count),
            default => now()->addMonths($price->interval_count),
        };
    }

    protected function sidecarUrl(string $path): string
    {
        return rtrim(config('services.sidecar.url'), '/') . $path;
    }

    protected function hasRealValue(?string $value): bool
    {
        if (!filled($value)) {
            return false;
        }

        $normalized = strtolower(trim($value));

        return !str_contains($normalized, 'your_') &&
            !str_contains($normalized, '_here');
    }

    protected function getSidecarEnv(): array
    {
        if ($this->sidecarEnv !== null) {
            return $this->sidecarEnv;
        }

        $path = config('services.sidecar.env_path');
        if (!$path || !is_readable($path)) {
            return $this->sidecarEnv = [];
        }

        $values = [];
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            [$key, $value] = array_pad(explode('=', $line, 2), 2, null);
            if (!$key) {
                continue;
            }
            $values[$key] = trim((string) $value, "\"'");
        }

        return $this->sidecarEnv = $values;
    }
}
