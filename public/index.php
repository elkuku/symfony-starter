<?php

use App\Kernel;

// Checked before the autoloader, so the page also shows while bin/deploy replaces vendor/.
// The lock file is written by bin/deploy.pre or "bin/console app:maintenance on".
if (is_file(dirname(__DIR__).'/var/maintenance.lock')) {
    http_response_code(503);
    header('Retry-After: 300');
    header('Cache-Control: no-store');
    readfile(dirname(__DIR__).'/templates/maintenance.html');

    return;
}

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return static function (array $context) {
    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};
