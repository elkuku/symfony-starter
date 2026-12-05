<?php

declare(strict_types=1);

namespace App\Maintenance;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * public/index.php, bin/deploy.pre and bin/deploy.post use the same lock file path.
 * The lock file lives in var/ and not in the cache directory, so that cache:clear doesn't end maintenance mode.
 */
final readonly class MaintenanceMode
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/var/maintenance.lock')]
        private string $lockFile,
    ) {
    }

    public function isEnabled(): bool
    {
        return \is_file($this->lockFile);
    }

    public function enable(): void
    {
        if (false === \file_put_contents($this->lockFile, \date(\DATE_ATOM))) {
            throw new \RuntimeException(\sprintf('Cannot write the lock file "%s".', $this->lockFile));
        }
    }

    public function disable(): void
    {
        if ($this->isEnabled() && !\unlink($this->lockFile)) {
            throw new \RuntimeException(\sprintf('Cannot delete the lock file "%s".', $this->lockFile));
        }
    }
}
