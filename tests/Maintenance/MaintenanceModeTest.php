<?php

declare(strict_types=1);

namespace App\Tests\Maintenance;

use App\Maintenance\MaintenanceMode;
use PHPUnit\Framework\TestCase;

class MaintenanceModeTest extends TestCase
{
    private string $lockFile;

    protected function setUp(): void
    {
        $this->lockFile = \sys_get_temp_dir().'/maintenance-'.\bin2hex(\random_bytes(4)).'.lock';
    }

    protected function tearDown(): void
    {
        if (\is_file($this->lockFile)) {
            \unlink($this->lockFile);
        }
    }

    public function testIsDisabledWithoutLockFile(): void
    {
        self::assertFalse(new MaintenanceMode($this->lockFile)->isEnabled());
    }

    public function testEnableAndDisable(): void
    {
        $maintenanceMode = new MaintenanceMode($this->lockFile);

        $maintenanceMode->enable();
        self::assertTrue($maintenanceMode->isEnabled());
        self::assertFileExists($this->lockFile);

        $maintenanceMode->disable();
        self::assertFalse($maintenanceMode->isEnabled());
        self::assertFileDoesNotExist($this->lockFile);
    }

    public function testDisableWhenAlreadyDisabled(): void
    {
        $maintenanceMode = new MaintenanceMode($this->lockFile);

        $maintenanceMode->disable();

        self::assertFalse($maintenanceMode->isEnabled());
    }
}
