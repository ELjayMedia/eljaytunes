<?php

namespace App\Http\Controllers\Admin;

use App\Services\VendorUpdates\VendorUpdaterGate;
use Common\Core\Install\UpdateController;

/**
 * Stands in for the vendor's UpdateController (bound in AppServiceProvider),
 * so the vendor file stays untouched. The one-click update and module
 * install endpoint (POST api/v1/update) is refused unless the updater is
 * switched on in config/vendor-updates.php. The other update pages, which
 * run database migrations after a release is deployed, keep working.
 */
class GuardedUpdateController extends UpdateController
{
    public function runUpdate()
    {
        if (!VendorUpdaterGate::fromConfig()->allowsOnlineUpdate()) {
            abort(403, VendorUpdaterGate::BLOCKED_MESSAGE);
        }

        return parent::runUpdate();
    }
}
