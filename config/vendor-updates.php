<?php

/*
 * CodeCanyon (Envato) vendor updates.
 *
 * The vendor's one-click updater deletes and replaces app/, common/, config/,
 * resources/, routes/, vendor/ and other folders with the vendor's release,
 * which would wipe EljayTunes' own code. It is switched off by default.
 * Vendor releases are applied through Git instead: see docs/vendor-updates.md.
 *
 * Set ELJAYTUNES_VENDOR_UPDATER_ENABLED=true only on a throwaway copy of the
 * app, never on UAT or production.
 */
return [
    'updater_enabled' => (bool) env('ELJAYTUNES_VENDOR_UPDATER_ENABLED', false),
];
