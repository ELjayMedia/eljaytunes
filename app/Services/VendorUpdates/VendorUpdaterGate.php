<?php

namespace App\Services\VendorUpdates;

/**
 * Decides whether the vendor's in-app updater may run. It covers both the app
 * update and the module install/update, because both overwrite files.
 */
final class VendorUpdaterGate
{
    public const BLOCKED_MESSAGE =
        'The built-in updater is switched off for EljayTunes. Vendor updates are applied through Git (see docs/vendor-updates.md).';

    public function __construct(private readonly bool $enabled)
    {
    }

    public static function fromConfig(): self
    {
        return new self((bool) config('vendor-updates.updater_enabled', false));
    }

    public function allowsOnlineUpdate(): bool
    {
        return $this->enabled;
    }
}
