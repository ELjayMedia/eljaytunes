<?php

namespace App\Http\Controllers\Backoffice;

use App\Services\Backoffice\BackofficeTotals;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * TUNES-41: GET api/v1/eljay/backoffice/daily-totals?date=YYYY-MM-DD, called
 * only by the n8n back office once a night (AGENCY-152). Signed, read-only,
 * no session, no listener data. Answers 404 while N8N_BACKOFFICE_SECRET is unset.
 */
class DailyTotalsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $headers = ['Cache-Control' => 'no-store'];
        $secret = config('eljaytunes.backoffice.secret');
        if (!$secret) {
            return response()->json(['error' => 'not_found'], 404, $headers);
        }

        $date = $request->query('date');
        $date = is_string($date) ? $date : null;
        $signed = $request->header(BackofficeTotals::PLATFORM_HEADER) === BackofficeTotals::PLATFORM
            && BackofficeTotals::verify(
                $secret,
                $request->header(BackofficeTotals::TIMESTAMP_HEADER),
                $request->header(BackofficeTotals::SIGNATURE_HEADER),
                'date=' . ($date ?? ''),
            );
        if (!$signed) {
            return response()->json(['error' => 'unauthorized'], 401, $headers);
        }
        if (!BackofficeTotals::isDay($date)) {
            return response()->json(['error' => 'invalid_date'], 422, $headers);
        }

        try {
            [$from, $to] = BackofficeTotals::dayWindowUtc($date);
            // Paid invoices raised that day, with the rail of their subscription.
            // BeMusic marks a paid invoice with status "paid" (older rows: paid = 1).
            $rows = DB::table('invoices')
                ->leftJoin('subscriptions', 'subscriptions.id', '=', 'invoices.subscription_id')
                ->leftJoin('prices', 'prices.id', '=', 'subscriptions.price_id')
                ->where(function ($q) {
                    $q->where('invoices.status', 'paid')->orWhere(function ($q) {
                        $q->whereNull('invoices.status')->where('invoices.paid', true);
                    });
                })
                ->where('invoices.created_at', '>=', $from)
                ->where('invoices.created_at', '<', $to)
                ->get([
                    'subscriptions.gateway_name as gateway',
                    'invoices.amount_paid',
                    'invoices.currency as invoice_currency',
                    'prices.amount as price_amount',
                    'prices.currency as price_currency',
                ]);

            $payments = [];
            foreach ($rows as $row) {
                $payments[] = [
                    'gateway' => $row->gateway,
                    'amount_cents' => $row->amount_paid !== null
                        ? (int) $row->amount_paid
                        : (int) round(((float) ($row->price_amount ?? 0)) * 100),
                    'currency' => $row->invoice_currency ?: ($row->price_currency ?: 'SZL'),
                ];
            }
            // EljayTunes sends no SMS yet (TUNES-37), so there is nothing to count.
            $totals = BackofficeTotals::sum($date, $payments, 0);
        } catch (Throwable) {
            return response()->json(['error' => 'unavailable'], 503, $headers);
        }

        Log::info('backoffice-daily-totals', ['date' => $date, 'rails' => count($totals['rails'])]);

        return response()->json($totals, 200, $headers);
    }
}
