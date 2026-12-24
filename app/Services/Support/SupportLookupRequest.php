<?php

namespace App\Services\Support;

/**
 * TUNES-40: signature check and input rules for the support panel lookup
 * (AGENCY-147). ELJAY Connect signs each call the same way it signs its own
 * webhooks: hex HMAC-SHA256 of "<timestamp>.<raw body>".
 *
 * Plain PHP with no framework calls, so it is unit tested on its own.
 */
final class SupportLookupRequest
{
    public const SIGNATURE_HEADER = 'X-Connect-Signature';
    public const TIMESTAMP_HEADER = 'X-Connect-Timestamp';
    public const MAX_SKEW_SECONDS = 180;
    public const MAX_BODY_BYTES = 2048;
    public const LOOKBACK_DAYS = 365;
    public const MAX_RECORDS = 25;

    public static function sign(string $secret, string $timestamp, string $body): string
    {
        return hash_hmac('sha256', $timestamp . '.' . $body, $secret);
    }

    public static function verify(
        ?string $secret,
        ?string $timestamp,
        ?string $signature,
        string $body,
        ?int $now = null,
    ): bool {
        $now ??= time();
        if ($secret === null || strlen($secret) < 32 || !$timestamp || !$signature) {
            return false;
        }
        if (!preg_match('/^\d{1,11}$/', $timestamp) || abs($now - (int) $timestamp) > self::MAX_SKEW_SECONDS) {
            return false;
        }
        if (!preg_match('/^[0-9a-f]{64}$/', $signature)) {
            return false;
        }

        return hash_equals(self::sign($secret, $timestamp, $body), $signature);
    }

    /**
     * @return array{ok: bool, error?: string, email?: ?string, reference?: ?string}
     */
    public static function parse(mixed $raw): array
    {
        if (!is_array($raw) || array_is_list($raw) && $raw !== []) {
            return ['ok' => false, 'error' => 'invalid_body'];
        }
        foreach (array_keys($raw) as $key) {
            if (!in_array($key, ['email', 'phone', 'reference'], true)) {
                return ['ok' => false, 'error' => 'unknown_field'];
            }
            if ($raw[$key] !== null && !is_string($raw[$key])) {
                return ['ok' => false, 'error' => 'invalid_field'];
            }
        }

        $email = isset($raw['email']) ? strtolower(trim($raw['email'])) : '';
        if ($email !== '' && (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            return ['ok' => false, 'error' => 'invalid_email'];
        }
        $reference = isset($raw['reference']) ? trim($raw['reference']) : '';
        if ($reference !== '' && !preg_match('/^[A-Za-z0-9-]{4,40}$/', $reference)) {
            return ['ok' => false, 'error' => 'invalid_reference'];
        }
        // EljayTunes accounts carry no phone number, so a phone alone finds nothing;
        // it is accepted so every EljayMedia app takes the same request.
        if ($email === '' && $reference === '') {
            $phone = isset($raw['phone']) ? trim($raw['phone']) : '';

            return $phone === ''
                ? ['ok' => false, 'error' => 'nothing_to_look_up']
                : ['ok' => true, 'email' => null, 'reference' => null];
        }

        return ['ok' => true, 'email' => $email ?: null, 'reference' => $reference ?: null];
    }
}
