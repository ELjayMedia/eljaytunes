<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\Referrals\ArtistReferrals;
use Illuminate\Auth\Events\Registered;
use Throwable;

/**
 * TUNES-27: when someone signs up after following an artist's link, credit
 * that artist. A failure here must never stop the sign-up.
 */
class CreditArtistReferral
{
    public function __construct(private readonly ArtistReferrals $referrals)
    {
    }

    public function handle(Registered $event): void
    {
        if (!$event->user instanceof User) {
            return;
        }

        try {
            $this->referrals->recordSignup(
                $event->user,
                request()->cookie(ArtistReferrals::COOKIE),
            );
        } catch (Throwable $e) {
            report($e);
        }
    }
}
