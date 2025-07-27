<?php

namespace Common\Settings\Validators;

use Exception;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

class PaystackCredentialsValidator implements SettingsValidator
{
    const KEYS = ['paystack_public_key', 'paystack_secret_key'];

    public function fails($settings)
    {
        $this->setConfigDynamically($settings);

        try {
            $secret = Arr::get($settings, 'paystack_secret_key');

            if (!$secret) {
                return $this->getDefaultError();
            }

            $response = Http::withToken($secret)
                ->get('https://api.paystack.co/plan');

            if ($response->failed()) {
                return $this->getDefaultError();
            }
        } catch (Exception $e) {
            return $this->getDefaultError();
        }

        return false;
    }

    private function setConfigDynamically(array $settings): void
    {
        foreach (self::KEYS as $key) {
            if (!Arr::has($settings, $key)) {
                continue;
            }

            $configKey = str_replace('paystack_', '', $key);
            Config::set("services.paystack.$configKey", $settings[$key]);
        }
    }

    private function getDefaultError(): array
    {
        return ['paystack_group' => 'These paystack credentials are not valid.'];
    }
}

