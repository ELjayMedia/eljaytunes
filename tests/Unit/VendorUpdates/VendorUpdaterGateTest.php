<?php

namespace Tests\Unit\VendorUpdates;

use App\Http\Controllers\Admin\GuardedUpdateController;
use App\Services\VendorUpdates\VendorUpdaterGate;
use Common\Core\Install\UpdateController;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class VendorUpdaterGateTest extends TestCase
{
    public function test_gate_blocks_when_switched_off(): void
    {
        $this->assertFalse((new VendorUpdaterGate(false))->allowsOnlineUpdate());
    }

    public function test_gate_allows_when_switched_on(): void
    {
        $this->assertTrue((new VendorUpdaterGate(true))->allowsOnlineUpdate());
    }

    public function test_config_defaults_to_off(): void
    {
        $previous = getenv('ELJAYTUNES_VENDOR_UPDATER_ENABLED');
        putenv('ELJAYTUNES_VENDOR_UPDATER_ENABLED');
        unset($_ENV['ELJAYTUNES_VENDOR_UPDATER_ENABLED'], $_SERVER['ELJAYTUNES_VENDOR_UPDATER_ENABLED']);

        $config = require __DIR__ . '/../../../config/vendor-updates.php';
        $this->assertFalse($config['updater_enabled']);

        if ($previous !== false) {
            putenv("ELJAYTUNES_VENDOR_UPDATER_ENABLED=$previous");
        }
    }

    public function test_guarded_controller_replaces_the_vendor_update_action(): void
    {
        $this->assertTrue(is_subclass_of(GuardedUpdateController::class, UpdateController::class));
        $method = new ReflectionMethod(GuardedUpdateController::class, 'runUpdate');
        $this->assertSame(GuardedUpdateController::class, $method->getDeclaringClass()->getName());
    }

    public function test_app_binds_the_guarded_controller(): void
    {
        $provider = file_get_contents(__DIR__ . '/../../../app/Providers/AppServiceProvider.php');
        $this->assertMatchesRegularExpression(
            '/bind\(\s*UpdateController::class,\s*GuardedUpdateController::class\s*\)/',
            $provider,
        );
    }
}
