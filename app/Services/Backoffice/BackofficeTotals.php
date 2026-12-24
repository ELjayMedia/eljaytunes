<?php

namespace App\Services\Backoffice;

/**
 * TUNES-41: EljayTunes' side of the n8n back office (AGENCY-143, AGENCY-152).
 * n8n asks once a night for yesterday's subscription takings and records them
 * in Perfex as one total per rail. Only sums and counts leave EljayTunes.
 *
 * Plain PHP with no framework calls, so it is unit tested on its own. Kept
 * outside the vendor (BeMusic) folders so vendor updates don't touch it.
 */
final class BackofficeTotals
{
    public const PLATFORM = 'eljaytunes';
    public const PLATFORM_HEADER = 'X-Connect-Platform';
    public const TIMESTAMP_HEADER = 'X-Connect-Timestamp';
    public const SIGNATURE_HEADER = 'X-Connect-Signature';
    public const MAX_SKEW_SECONDS = 300;

    /** Order rails are reported in; also the rails the n8n intake accepts. */
    public const RAILS = ['momo', 'paystack', 'card', 'bank_transfer', 'cash', 'other'];

    public static function sign(string $secret, string $timestamp, string $payload): string
    {
        return hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
    }

    /** n8n signs "<timestamp>.date=<date>" and sends "sha256=<hex>". */
    public static function verify(
        ?string $secret,
        ?string $timestamp,
        ?string $signature,
        string $payload,
        ?int $now = null,
    ): bool {
        $now ??= time();
        if ($secret === null || strlen($secret) < 32 || !$timestamp || !$signature) {
            return false;
        }
        if (!preg_match('/^\d{1,11}$/', $timestamp) || abs($now - (int) $timestamp) > self::MAX_SKEW_SECONDS) {
            return false;
        }
        $hex = preg_replace('/^sha256=/', '', $signature);
        if (!preg_match('/^[0-9a-f]{64}$/', $hex)) {
            return false;
        }

        return hash_equals(self::sign($secret, $timestamp, $payload), $hex);
    }

    public static function isDay(?string $value): bool
    {
        if ($value === null || !preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $value, $m)) {
            return false;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /**
     * The Eswatini calendar day (UTC+2 all year) as a UTC window [from, to),
     * in the "Y-m-d H:i:s" form the database stores.
     *
     * @return array{0: string, 1: string}
     */
    public static function dayWindowUtc(string $day): array
    {
        $start = new \DateTimeImmutable($day . ' 00:00:00', new \DateTimeZone('+02:00'));
        $utc = new \DateTimeZone('UTC');

        return [
            $start->setTimezone($utc)->format('Y-m-d H:i:s'),
            $start->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s'),
        ];
    }

    public static function railFor(?string $gateway): string
    {
        $gateway = strtolower(trim((string) $gateway));

        return match (true) {
            $gateway === 'paystack' => 'paystack',
            in_array($gateway, ['momo', 'mtn', 'mtn_momo', 'mobile_money'], true) => 'momo',
            $gateway === 'stripe' => 'card',
            default => 'other',
        };
    }

    /**
     * @param list<array{gateway: ?string, amount_cents: int, currency: ?string}> $payments
     * @return array{date: string, currency: string, rails: list<array{rail: string, gross: float, count: int, fees: float, refunds: float}>, sms_sent: int, other_currency_records: int}
     */
    public static function sum(string $day, array $payments, int $smsSent = 0): array
    {
        $byRail = [];
        $otherCurrency = 0;
        foreach ($payments as $payment) {
            $currency = strtoupper((string) ($payment['currency'] ?? 'SZL')) ?: 'SZL';
            if ($currency !== 'SZL') {
                $otherCurrency++;
                continue;
            }
            $rail = self::railFor($payment['gateway'] ?? null);
            $byRail[$rail] ??= ['gross' => 0, 'count' => 0];
            $byRail[$rail]['gross'] += max(0, (int) $payment['amount_cents']);
            $byRail[$rail]['count']++;
        }

        $rails = [];
        foreach (self::RAILS as $rail) {
            if (!isset($byRail[$rail])) {
                continue;
            }
            $rails[] = [
                'rail' => $rail,
                'gross' => round($byRail[$rail]['gross'] / 100, 2),
                'count' => $byRail[$rail]['count'],
                // The rails don't report their fees to EljayTunes yet, and
                // refunds aren't recorded per invoice, so both are zero for now.
                'fees' => 0.0,
                'refunds' => 0.0,
            ];
        }

        return [
            'date' => $day,
            'currency' => 'SZL',
            'rails' => $rails,
            'sms_sent' => max(0, $smsSent),
            'other_currency_records' => $otherCurrency,
        ];
    }
}
