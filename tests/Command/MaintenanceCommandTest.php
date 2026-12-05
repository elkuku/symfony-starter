<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Maintenance\MaintenanceMode;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class MaintenanceCommandTest extends KernelTestCase
{
    private CommandTester $tester;

    private MaintenanceMode $maintenanceMode;

    protected function setUp(): void
    {
        $application = new Application(self::bootKernel());
        $this->tester = new CommandTester($application->find('app:maintenance'));

        /** @var MaintenanceMode $maintenanceMode */
        $maintenanceMode = static::getContainer()->get(MaintenanceMode::class);
        $this->maintenanceMode = $maintenanceMode;
    }

    protected function tearDown(): void
    {
        $this->maintenanceMode->disable();

        parent::tearDown();
    }

    public function testOnAndOff(): void
    {
        $this->tester->execute(['action' => 'on']);
        $this->tester->assertCommandIsSuccessful();
        self::assertTrue($this->maintenanceMode->isEnabled());

        $this->tester->execute(['action' => 'off']);
        $this->tester->assertCommandIsSuccessful();
        self::assertFalse($this->maintenanceMode->isEnabled());
    }

    public function testStatus(): void
    {
        $this->tester->execute([]);
        self::assertStringContainsString('Maintenance mode is off.', $this->tester->getDisplay());

        $this->maintenanceMode->enable();

        $this->tester->execute(['action' => 'status']);
        self::assertStringContainsString('Maintenance mode is on.', $this->tester->getDisplay());
    }

    public function testUnknownAction(): void
    {
        $this->tester->execute(['action' => 'maybe']);

        self::assertSame(Command::INVALID, $this->tester->getStatusCode());
        self::assertFalse($this->maintenanceMode->isEnabled());
    }
}
