<?php

/*
 * EljayTunes business rules decided by the owner on 22 Dec 2026.
 * Amounts are in emalangeni (SZL) cents. Shares are basis points (10000 = 100%).
 * Every value can be overridden from the environment so admin can change
 * them without a code release.
 */
return [
    // TUNES-31: per-listener (user-centric) payouts.
    'royalties' => [
        // EljayTunes keeps 30% of each subscriber's payment first.
        'platform_share_bps' => (int) env('ELJAYTUNES_PLATFORM_SHARE_BPS', 3000),
        // TUNES-34: for an artist who referred the subscriber, their slice is
        // worked out at 80% instead of 70% for 12 months from sign-up.
        'referral_artist_share_bps' => (int) env('ELJAYTUNES_REFERRAL_SHARE_BPS', 8000),
        'referral_months' => (int) env('ELJAYTUNES_REFERRAL_MONTHS', 12),
    ],

    // TUNES-32: subscription plans. A higher tier will be added later.
    'plans' => [
        'monthly' => [
            'price_cents' => (int) env('ELJAYTUNES_MONTHLY_PRICE_CENTS', 2500),
            'interval_months' => 1,
        ],
        'quarterly' => [
            'price_cents' => (int) env('ELJAYTUNES_QUARTERLY_PRICE_CENTS', 7000),
            'interval_months' => 3,
        ],
    ],

    // TUNES-33: free tier.
    'free_tier' => [
        // TUNES-25: the player only applies these limits while billing is
        // switched on, so nobody is limited before a plan can be bought.
        'enabled' => (bool) env('ELJAYTUNES_FREE_TIER_ENABLED', true),
        'shuffle_only' => (bool) env('ELJAYTUNES_FREE_SHUFFLE_ONLY', true),
        'skips_per_hour' => (int) env('ELJAYTUNES_FREE_SKIPS_PER_HOUR', 6),
        'offline_downloads' => false,
        'audio_quality' => 'standard',
        'ads_enabled' => true,
    ],

    // TUNES-31: plans feel unlimited; above this many plays a month we lower
    // audio quality or prompt an upgrade, never cut playback off.
    'fair_use' => [
        'monthly_play_cap' => (int) env('ELJAYTUNES_FAIR_USE_MONTHLY_PLAYS', 10000),
    ],

    // TUNES-40: support panel in Chatwoot (AGENCY-147). ELJAY Connect signs
    // POST api/v1/eljay/support/lookup with this shared secret (32+ chars).
    // Unset keeps the endpoint off (404).
    'support_lookup' => [
        'secret' => env('ELJAYTUNES_CONNECT_SUPPORT_SECRET'),
    ],

    // TUNES-41: n8n back office (AGENCY-143). n8n signs its nightly read of
    // GET api/v1/eljay/backoffice/daily-totals with this secret (32+ chars),
    // the same value as n8n's EljayTunes signing credential. Unset = 404.
    // The same secret signs GET api/v1/eljay/backoffice/royalty-statement
    // and the artist events EljayTunes pushes to events_url (n8n's
    // .../webhook/backoffice/eljaytunes). Either unset = no events queued.
    'backoffice' => [
        'secret' => env('N8N_BACKOFFICE_SECRET'),
        'events_url' => env('N8N_BACKOFFICE_EVENTS_URL'),
    ],
];
