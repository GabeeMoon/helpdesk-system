<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__) . '/vendor/autoload.php';

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__) . '/.env');
}

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

// Prepare a fresh SQLite test database with schema and fixtures before the suite runs.
if (($_SERVER['APP_ENV'] ?? '') === 'test') {
    $projectDir = dirname(__DIR__);
    $dbPath = $projectDir . '/var/test.db';
    if (is_file($dbPath)) {
        @unlink($dbPath);
    }
    if (!is_dir($projectDir . '/var')) {
        mkdir($projectDir . '/var', 0775, true);
    }

    $commands = [
        'php bin/console doctrine:schema:create --env=test --no-interaction --quiet',
        'php bin/console doctrine:fixtures:load --env=test --no-interaction --quiet',
        'php bin/console cache:pool:clear cache.rate_limiter --env=test --quiet',
    ];
    foreach ($commands as $cmd) {
        $exitCode = 0;
        passthru('cd ' . escapeshellarg($projectDir) . ' && ' . $cmd, $exitCode);
        if ($exitCode !== 0) {
            fwrite(STDERR, "Failed running bootstrap command: $cmd\n");
            exit($exitCode);
        }
    }
}
