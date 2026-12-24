<?php

namespace App\Http\Controllers\Artist;

use App\Models\Artist;
use App\Services\Referrals\ArtistReferrals;
use Common\Core\BaseController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * TUNES-27: an artist's referral link. Remembers the artist for 30 days and
 * sends the visitor to the artist's page. An earlier artist's cookie is kept,
 * so the first link a listener used gets the credit.
 */
class ArtistReferralLinkController extends BaseController
{
    public function __invoke(Request $request, int $artist): RedirectResponse
    {
        $model = Artist::find($artist);
        if (!$model || $model->disabled) {
            return redirect('/');
        }

        $response = redirect("artist/{$model->id}");
        if ($request->user() || $request->cookie(ArtistReferrals::COOKIE)) {
            return $response;
        }

        return $response->withCookie(cookie(
            ArtistReferrals::COOKIE,
            (string) $model->id,
            ArtistReferrals::COOKIE_MINUTES,
        ));
    }
}
