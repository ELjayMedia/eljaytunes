<?php

namespace App\Http\Controllers\Backoffice;

use App\Services\Backoffice\BackofficeTotals;
use App\Services\Backoffice\RoyaltyStatement;
use App\Services\Royalties\ListenerRoyaltyCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * TUNES-41 part 2: GET api/v1/eljay/backoffice/royalty-statement?month=YYYY-MM,
 * called only by the n8n back office on the 1st (AGENCY-153). Signed the same
 * way as the nightly totals ("<timestamp>.month=<month>"), read-only, no
 * session. Answers per-artist sums only. 404 while N8N_BACKOFFICE_SECRET is unset.
 */
class RoyaltyStatementController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $headers = ['Cache-Control' => 'no-store'];
        $secret = config('eljaytunes.backoffice.secret');
        if (!$secret) {
            return response()->json(['error' => 'not_found'], 404, $headers);
        }

        $month = $request->query('month');
        $month = is_string($month) ? $month : null;
        $signed = $request->header(BackofficeTotals::PLATFORM_HEADER) === BackofficeTotals::PLATFORM
            && BackofficeTotals::verify(
                $secret,
                $request->header(BackofficeTotals::TIMESTAMP_HEADER),
                $request->header(BackofficeTotals::SIGNATURE_HEADER),
                'month=' . ($month ?? ''),
            );
        if (!$signed) {
            return response()->json(['error' => 'unauthorized'], 401, $headers);
        }
        if (!RoyaltyStatement::isMonth($month)) {
            return response()->json(['error' => 'invalid_month'], 422, $headers);
        }

        try {
            $statement = $this->statement($month);
        } catch (Throwable $e) {
            Log::warning('backoffice-royalty-statement failed', ['month' => $month, 'error' => $e->getMessage()]);

            return response()->json(['error' => 'unavailable'], 503, $headers);
        }

        Log::info('backoffice-royalty-statement', [
            'month' => $month,
            'artists' => count($statement['artists']),
            'total' => $statement['totals']['artists'],
        ]);

        return response()->json($statement, 200, $headers);
    }

    private function statement(string $month): array
    {
        // 1. What each subscriber paid towards this month. Paid SZL invoices
        //    from the last 12 months, spread over the months their plan covers.
        [$lookbackFrom, $monthTo] = RoyaltyStatement::monthWindowUtc($month, RoyaltyStatement::LOOKBACK_MONTHS);
        $invoices = DB::table('invoices')
            ->join('subscriptions', 'subscriptions.id', '=', 'invoices.subscription_id')
            ->leftJoin('prices', 'prices.id', '=', 'subscriptions.price_id')
            ->where(function ($q) {
                $q->where('invoices.status', 'paid')->orWhere(function ($q) {
                    $q->whereNull('invoices.status')->where('invoices.paid', true);
                });
            })
            ->where('invoices.created_at', '>=', $lookbackFrom)
            ->where('invoices.created_at', '<', $monthTo)
            ->get([
                'subscriptions.user_id',
                'invoices.created_at',
                'invoices.amount_paid',
                'invoices.currency as invoice_currency',
                'prices.amount as price_amount',
                'prices.currency as price_currency',
                'prices.interval',
                'prices.interval_count',
            ]);

        $payments = [];
        foreach ($invoices as $row) {
            $currency = strtoupper((string) ($row->invoice_currency ?: ($row->price_currency ?: 'SZL')));
            if ($currency !== 'SZL' || !$row->user_id || !$row->created_at) {
                continue;
            }
            $cents = $row->amount_paid !== null
                ? (int) $row->amount_paid
                : (int) round(((float) ($row->price_amount ?? 0)) * 100);
            $share = RoyaltyStatement::shareForMonth(
                $cents,
                RoyaltyStatement::eswatiniMonth((string) $row->created_at),
                RoyaltyStatement::monthsCovered($row->interval, $row->interval_count !== null ? (int) $row->interval_count : null),
                $month,
            );
            if ($share > 0) {
                $payments[(int) $row->user_id] = ($payments[(int) $row->user_id] ?? 0) + $share;
            }
        }

        // 2. What those subscribers played this month, per artist.
        [$from, $to] = RoyaltyStatement::monthWindowUtc($month);
        $playsByUser = [];
        $trackIds = [];
        $playRows = [];
        foreach (array_chunk(array_keys($payments), 500) as $userIds) {
            $rows = DB::table('track_plays')
                ->whereIn('user_id', $userIds)
                ->where('created_at', '>=', $from)
                ->where('created_at', '<', $to)
                ->groupBy('user_id', 'track_id')
                ->get(['user_id', 'track_id', DB::raw('count(*) as plays')]);
            foreach ($rows as $row) {
                $playRows[] = $row;
                $trackIds[(int) $row->track_id] = true;
            }
        }

        $artistsByTrack = [];
        foreach (array_chunk(array_keys($trackIds), 1000) as $ids) {
            foreach (DB::table('artist_track')->whereIn('track_id', $ids)->get(['track_id', 'artist_id']) as $row) {
                $artistsByTrack[(int) $row->track_id][] = (int) $row->artist_id;
            }
        }

        $tracksByUser = [];
        foreach ($playRows as $row) {
            $tracksByUser[(int) $row->user_id][(int) $row->track_id] = (int) $row->plays;
        }
        foreach ($tracksByUser as $userId => $playsByTrack) {
            $playsByUser[$userId] = RoyaltyStatement::playsByArtist($playsByTrack, $artistsByTrack);
        }

        // 3. Referral links (TUNES-27 / TUNES-34), if that table exists yet.
        $referrals = [];
        if (DB::getSchemaBuilder()->hasTable('artist_referrals')) {
            foreach (array_chunk(array_keys($payments), 500) as $userIds) {
                foreach (DB::table('artist_referrals')->whereIn('user_id', $userIds)->get(['user_id', 'artist_id', 'created_at']) as $row) {
                    if ($row->created_at) {
                        $referrals[(int) $row->user_id] = [
                            'artist_id' => (int) $row->artist_id,
                            'signed_up_at' => (string) $row->created_at,
                        ];
                    }
                }
            }
        }

        // 4. Artist names for the Perfex note.
        $artistIds = [];
        foreach ($playsByUser as $plays) {
            foreach (array_keys($plays) as $artistId) {
                $artistIds[$artistId] = true;
            }
        }
        $names = [];
        foreach (array_chunk(array_keys($artistIds), 1000) as $ids) {
            $names += DB::table('artists')->whereIn('id', $ids)->pluck('name', 'id')->all();
        }

        $statement = RoyaltyStatement::build(
            $month,
            $payments,
            $playsByUser,
            $referrals,
            $names,
            ListenerRoyaltyCalculator::fromConfig(),
        );

        return $statement;
    }
}
