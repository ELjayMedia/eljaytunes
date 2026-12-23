<?php

namespace App\Http\Controllers\Artist;

use App\Models\Artist;
use App\Services\Referrals\ArtistReferrals;
use Common\Core\BaseController;
use Illuminate\Http\JsonResponse;

/**
 * TUNES-27: fan growth from an artist's referral link, for the people who
 * manage that artist (and admins).
 */
class ArtistReferralStatsController extends BaseController
{
    public function __invoke(Artist $artist, ArtistReferrals $referrals): JsonResponse
    {
        $this->authorize('update', $artist);

        return response()
            ->json($referrals->statsFor($artist))
            ->header('Cache-Control', 'no-store');
    }
}
