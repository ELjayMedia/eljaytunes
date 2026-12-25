<?php

namespace Tests\Unit\Referrals;

use App\Listeners\CreditSocialSignupReferral;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/** TUNES-27: Google/Facebook sign-ups are credited to the referring artist too. */
class SocialSignupReferralTest extends TestCase
{
    public function test_only_an_account_created_just_now_counts_as_the_sign_up(): void
    {
        $now = new DateTimeImmutable('2026-12-25 10:00:00');

        $this->assertTrue(CreditSocialSignupReferral::isNewSignup(new DateTimeImmutable('2026-12-25 10:00:00'), $now));
        $this->assertTrue(CreditSocialSignupReferral::isNewSignup(new DateTimeImmutable('2026-12-25 09:50:00'), $now));
        // An existing listener logging in with Google for the first time.
        $this->assertFalse(CreditSocialSignupReferral::isNewSignup(new DateTimeImmutable('2026-12-25 09:40:00'), $now));
        $this->assertFalse(CreditSocialSignupReferral::isNewSignup(new DateTimeImmutable('2025-06-01'), $now));
        $this->assertFalse(CreditSocialSignupReferral::isNewSignup(null, $now));
    }
}
