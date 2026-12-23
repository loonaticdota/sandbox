<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Access Denied: cli.php can only be executed via the command line.\n");
}

require_once __DIR__ . '/core/config.php';
require_once __DIR__ . '/core/bootstrap.php';

$command = $argv[1] ?? 'help';
$rawPayload = $argv[2] ?? '{}';
$params = json_decode($rawPayload, true) ?? [];

if ($command === 'help' || $command === '--help') {
    echo "=====================================================\n";
    echo " SANDBOX CLI RUNNER\n";
    echo "=====================================================\n";
    echo "Database & Migration Commands:\n";
    echo "  php cli.php db:create        Create database if missing\n";
    echo "  php cli.php migrate          Run all pending migrations\n";
    echo "  php cli.php migrate:status   Show migration status\n";
    echo "  php cli.php migrate:rollback Roll back last migration batch\n";
    echo "  php cli.php migrate:fresh    Drop all tables & re-run (dev only)\n";
    echo "  php cli.php db:seed          Run idempotent database seeder\n\n";
    echo "Route Dispatch:\n";
    echo "  php cli.php <route> [json_arguments]\n\n";
    echo "Examples:\n";
    echo "  php cli.php migrate\n";
    echo "  php cli.php mail/send '{\"to\":\"user@example.com\"}'\n";
    echo "=====================================================\n";
    exit(0);
}

$dbCommands = ['db:create', 'migrate', 'migrate:status', 'migrate:rollback', 'migrate:fresh', 'db:seed'];
if (in_array($command, $dbCommands, true)) {
    require_once BASEPATH . '/core/migrator.php';
    $migrator = new Migrator();

    try {
        match ($command) {
            'db:create'        => print('Database ready: ' . Database::ensureDatabaseExists() . "\n"),
            'migrate'          => $migrator->migrate(),
            'migrate:status'   => $migrator->status(),
            'migrate:rollback' => $migrator->rollback(),
            'migrate:fresh'    => $migrator->fresh(),
            'db:seed'          => $migrator->seed(),
        };
        exit(0);
    } catch (\Throwable $e) {
        fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
        exit(1);
    }
}

require_once BASEPATH . '/core/router.php';
$router = new Router();
$router->load($command, !empty($params) ? [$params] : []);
