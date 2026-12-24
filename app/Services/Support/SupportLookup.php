<?php

namespace App\Services\Support;

use App\Models\User;
use Common\Billing\Invoices\Invoice;
use Common\Billing\Subscription;
use Illuminate\Support\Carbon;

/**
 * TUNES-40: read-only lookup for the EljayMedia support panel in Chatwoot
 * (AGENCY-147). Returns the listener and their subscription and payments from
 * the last 12 months, in the record shape every EljayMedia app shares.
 * No card or account numbers leave here.
 */
class SupportLookup
{
    public function find(?string $email, ?string $reference): array
    {
        $user = null;
        $subscriptions = collect();

        if ($email) {
            $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        }
        if (!$user && $reference) {
            $invoice = Invoice::query()->where('uuid', $reference)->first();
            $subscription = $invoice?->subscription;
            $user = $subscription ? User::query()->find($subscription->user_id) : null;
        }
        if ($user) {
            $subscriptions = Subscription::query()
                ->with(['product', 'price'])
                ->where('user_id', $user->id)
                ->orderByDesc('created_at')
                ->get();
        }

        $since = Carbon::now()->subDays(SupportLookupRequest::LOOKBACK_DAYS);
        $records = [];
        foreach ($subscriptions as $subscription) {
            $records[] = $this->subscriptionRecord($subscription);
            $invoices = Invoice::query()
                ->where('subscription_id', $subscription->id)
                ->where('created_at', '>=', $since)
                ->orderByDesc('created_at')
                ->get();
            foreach ($invoices as $invoice) {
                $records[] = $this->invoiceRecord($invoice, $subscription);
            }
        }

        $truncated = count($records) > SupportLookupRequest::MAX_RECORDS;
        $records = array_slice($records, 0, SupportLookupRequest::MAX_RECORDS);
        $base = rtrim((string) config('app.url'), '/');

        return [
            'business' => 'eljaytunes',
            'matched' => $user !== null,
            'person' => $user ? [
                'name' => trim(($user->name ?? '') ?: ($user->email ?? 'Listener')),
                'email' => $user->email,
                'phone_masked' => null,
                'admin_url' => $base . '/admin/users/' . $user->id,
            ] : null,
            'records' => $records,
            'truncated' => $truncated,
        ];
    }

    private function subscriptionRecord(Subscription $s): array
    {
        $status = match (true) {
            $s->onGracePeriod() => 'cancelled_until_end',
            $s->cancelled() => 'cancelled',
            $s->past_due => 'past_due',
            $s->active() => 'active',
            default => 'ended',
        };
        $date = $s->ends_at ?? $s->renews_at;

        return [
            'kind' => 'subscription',
            'ref' => 'SUB-' . $s->id,
            'title' => $s->product?->name ?? 'EljayTunes subscription',
            'date' => $date?->toIso8601String(),
            'date_label' => $s->ends_at ? 'Ends' : 'Renews',
            'item_count' => 1,
            'amount_cents' => (int) round(((float) ($s->price?->amount ?? 0)) * 100),
            'currency' => strtoupper((string) ($s->price?->currency ?? 'SZL')),
            'rail' => $s->gateway_name ?: null,
            'payment_status' => $status,
            'refund_status' => 'none',
            'created_at' => $s->created_at?->toIso8601String(),
            'admin_url' => rtrim((string) config('app.url'), '/') . '/admin/subscriptions',
        ];
    }

    private function invoiceRecord(Invoice $i, Subscription $s): array
    {
        $paid = ($i->status ?? null) === Invoice::STATUS_PAID || (bool) ($i->paid ?? false);

        return [
            'kind' => 'payment',
            'ref' => (string) $i->uuid,
            'title' => $s->product?->name ?? 'EljayTunes subscription',
            'date' => $i->created_at?->toIso8601String(),
            'date_label' => 'Invoice date',
            'item_count' => 1,
            'amount_cents' => (int) ($i->amount_paid ?? round(((float) ($s->price?->amount ?? 0)) * 100)),
            'currency' => strtoupper((string) ($i->currency ?? $s->price?->currency ?? 'SZL')),
            'rail' => $s->gateway_name ?: null,
            'payment_status' => $paid ? 'paid' : 'unpaid',
            'refund_status' => 'none',
            'created_at' => $i->created_at?->toIso8601String(),
            'admin_url' => rtrim((string) config('app.url'), '/') . '/admin/subscriptions',
        ];
    }
}
