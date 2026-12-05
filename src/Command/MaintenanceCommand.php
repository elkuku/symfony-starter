<?php

declare(strict_types=1);

namespace App\Command;

use App\Maintenance\MaintenanceMode;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:maintenance',
    description: 'Turn maintenance mode on or off, or show its status',
)]
final readonly class MaintenanceCommand
{
    public function __construct(
        private MaintenanceMode $maintenanceMode,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'on, off or status', suggestedValues: ['on', 'off', 'status'])]
        string $action = 'status',
    ): int {
        switch ($action) {
            case 'on':
                $this->maintenanceMode->enable();
                $io->warning('Maintenance mode is on. Every request gets the maintenance page (status 503).');

                return Command::SUCCESS;
            case 'off':
                $this->maintenanceMode->disable();
                $io->success('Maintenance mode is off.');

                return Command::SUCCESS;
            case 'status':
                $io->writeln(\sprintf('Maintenance mode is %s.', $this->maintenanceMode->isEnabled() ? 'on' : 'off'));

                return Command::SUCCESS;
            default:
                $io->error(\sprintf('Unknown action "%s". Use on, off or status.', $action));

                return Command::INVALID;
        }
    }
}
