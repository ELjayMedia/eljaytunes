<?php

namespace App\Http\Controllers\Support;

use App\Services\Support\SupportLookup;
use App\Services\Support\SupportLookupRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * TUNES-40: POST api/v1/eljay/support/lookup, called only by ELJAY Connect
 * for the support panel in Chatwoot. No session, no cookies, read-only.
 * Answers 404 while ELJAYTUNES_CONNECT_SUPPORT_SECRET is unset.
 */
class SupportLookupController extends Controller
{
    public function __invoke(Request $request, SupportLookup $lookup): JsonResponse
    {
        $headers = ['Cache-Control' => 'no-store'];
        $secret = config('eljaytunes.support_lookup.secret');
        if (!$secret) {
            return response()->json(['error' => 'not_found'], 404, $headers);
        }

        $body = $request->getContent();
        if (strlen($body) > SupportLookupRequest::MAX_BODY_BYTES) {
            return response()->json(['error' => 'request_limit'], 413, $headers);
        }
        $signed = SupportLookupRequest::verify(
            $secret,
            $request->header(SupportLookupRequest::TIMESTAMP_HEADER),
            $request->header(SupportLookupRequest::SIGNATURE_HEADER),
            $body,
        );
        if (!$signed) {
            return response()->json(['error' => 'unauthorized'], 401, $headers);
        }

        $parsed = SupportLookupRequest::parse(json_decode($body, true));
        if (!$parsed['ok']) {
            return response()->json(['error' => $parsed['error']], 400, $headers);
        }

        try {
            $result = $lookup->find($parsed['email'] ?? null, $parsed['reference'] ?? null);
        } catch (Throwable) {
            return response()->json(['error' => 'unavailable'], 503, $headers);
        }
        // Audit line without personal data.
        Log::info('support-lookup', [
            'by' => ($parsed['email'] ?? null) ? 'email' : (($parsed['reference'] ?? null) ? 'reference' : 'phone'),
            'matched' => $result['matched'],
            'records' => count($result['records']),
        ]);

        return response()->json($result, 200, $headers);
    }
}
