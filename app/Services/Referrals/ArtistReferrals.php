<?php

namespace App\Services\Referrals;

use App\Models\Artist;
use App\Models\ArtistReferral;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * TUNES-27: artist referral links. A visit to /r/{artist} leaves a cookie
 * naming the artist; when that visitor signs up, the artist is credited.
 */
class ArtistReferrals
{
    public const COOKIE = 'eljaytunes_ref';
    public const COOKIE_MINUTES = 60 * 24 * 30;

    public function linkFor(Artist $artist): string
    {
        return url("r/{$artist->id}");
    }

    /** Credits the artist named in the cookie, if any, for a new sign-up. */
    public function recordSignup(User $user, mixed $cookie): ?ArtistReferral
    {
        if (!is_string($cookie) && !is_int($cookie)) {
            return null;
        }
        $artistId = filter_var($cookie, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($artistId === false) {
            return null;
        }

        $artist = Artist::find($artistId);
        if (!$artist || $artist->disabled) {
            return null;
        }

        return ArtistReferral::firstOrCreate(
            ['user_id' => $user->id],
            ['artist_id' => $artist->id],
        );
    }

    public function statsFor(Artist $artist): array
    {
        $now = now();
        $rows = ArtistReferral::query()
            ->where('artist_id', $artist->id)
            ->get(['user_id', 'created_at']);

        $subscribed = DB::table('subscriptions')
            ->whereIn('user_id', $rows->pluck('user_id'))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $now))
            ->pluck('user_id')
            ->flip();

        $referrals = $rows
            ->map(fn (ArtistReferral $r) => [
                'referred_at' => $r->created_at,
                'subscribed' => $subscribed->has($r->user_id),
            ])
            ->all();

        $stats = (new ReferralStats(
            6,
            (int) config('eljaytunes.royalties.referral_months', 12),
        ))->summarise($referrals, $now);

        return ['link' => $this->linkFor($artist)] + $stats;
    }
}
