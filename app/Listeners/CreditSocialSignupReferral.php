<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\Referrals\ArtistReferrals;
use Common\Auth\Events\SocialLogin;
use DateTimeImmutable;
use DateTimeInterface;
use Throwable;

/**
 * TUNES-27 gap: a Google or Facebook sign-up creates the account inside the
 * vendor OAuth code, which fires SocialLogin but never Registered, so the
 * CreditArtistReferral listener missed it. Here a social login by an account
 * created in the last few minutes counts as that sign-up and credits the
 * artist named in the referral cookie. An older account logging in with
 * Google for the first time is not a new sign-up and is not credited.
 * A failure here must never stop the login.
 */
class CreditSocialSignupReferral
{
    /** How recently the account must have been created to count as this sign-up. */
    public const NEW_ACCOUNT_MINUTES = 15;

    public function __construct(private readonly ArtistReferrals $referrals)
    {
    }

    public function handle(SocialLogin $event): void
    {
        if (!$event->user instanceof User) {
            return;
        }

        try {
            if (!self::isNewSignup($event->user->created_at, new DateTimeImmutable())) {
                return;
            }
            $this->referrals->recordSignup(
                $event->user,
                request()->cookie(ArtistReferrals::COOKIE),
            );
        } catch (Throwable $e) {
            report($e);
        }
    }

    public static function isNewSignup(?DateTimeInterface $createdAt, DateTimeInterface $now): bool
    {
        if ($createdAt === null) {
            return false;
        }
        $age = $now->getTimestamp() - $createdAt->getTimestamp();

        return $age >= -60 && $age <= self::NEW_ACCOUNT_MINUTES * 60;
    }
}
