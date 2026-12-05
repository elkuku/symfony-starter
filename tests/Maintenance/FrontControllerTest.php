<?php

declare(strict_types=1);

namespace App\Tests\Maintenance;

use App\Maintenance\MaintenanceMode;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Runs the real front controller and deploy script, because the maintenance check happens before Symfony boots.
 */
class FrontControllerTest extends KernelTestCase
{
    private MaintenanceMode $maintenanceMode;

    private string $projectDir;

    protected function setUp(): void
    {
        $kernel = self::bootKernel();

        /** @var MaintenanceMode $maintenanceMode */
        $maintenanceMode = static::getContainer()->get(MaintenanceMode::class);
        $this->maintenanceMode = $maintenanceMode;
        $this->projectDir = $kernel->getProjectDir();
    }

    protected function tearDown(): void
    {
        $this->maintenanceMode->disable();

        parent::tearDown();
    }

    public function testFrontControllerServesMaintenancePage(): void
    {
        $this->maintenanceMode->enable();

        $php = new PhpExecutableFinder()->find();
        self::assertIsString($php);
        $process = new Process([$php, 'public/index.php'], $this->projectDir);
        $process->mustRun();

        self::assertStringContainsString('<h1>Down for maintenance</h1>', $process->getOutput());
    }

    public function testDeployPreHookTurnsMaintenanceModeOn(): void
    {
        new Process(['bin/deploy.pre'], $this->projectDir)->mustRun();

        self::assertTrue($this->maintenanceMode->isEnabled());
    }
}
