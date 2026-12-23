<?php

class Migrator
{
    private string $migrationsDir;
    private string $seedersDir;

    public function __construct(?string $migrationsDir = null, ?string $seedersDir = null)
    {
        $this->migrationsDir = $migrationsDir ?? BASEPATH . '/database/migrations';
        $this->seedersDir = $seedersDir ?? BASEPATH . '/database/seeders';
    }

    /**
     * Create the database (if missing) and apply all pending migrations.
     *
     * @return array<int, string> Names of migrations applied
     */
    public function migrate(): array
    {
        $dbName = Database::ensureDatabaseExists();
        $pdo = Database::connection();
        $this->ensureMigrationsTable($pdo);

        $applied = $this->getAppliedMigrations($pdo);
        $files = $this->getMigrationFiles();
        $batch = $this->getNextBatch($pdo);
        $executed = [];

        foreach ($files as $name => $path) {
            if (isset($applied[$name])) {
                continue;
            }

            $migration = require $path;
            if (!is_array($migration) || !isset($migration['up']) || !is_callable($migration['up'])) {
                throw new \RuntimeException("Migration [{$name}] must return an array with a callable 'up' key.");
            }

            echo "Migrating: {$name} ... ";
            $start = microtime(true);

            // DDL statements implicitly commit in MySQL, so run directly
            ($migration['up'])($pdo);

            $stmt = $pdo->prepare('INSERT INTO `migrations` (`migration`, `batch`) VALUES (?, ?)');
            $stmt->execute([$name, $batch]);

            $elapsed = number_format((microtime(true) - $start) * 1000, 1);
            echo "DONE ({$elapsed} ms)\n";
            $executed[] = $name;
        }

        if (empty($executed)) {
            echo "Nothing to migrate on database [{$dbName}].\n";
        } else {
            echo "Applied " . count($executed) . " migration(s) to [{$dbName}] (batch {$batch}).\n";
        }

        return $executed;
    }

    /**
     * Roll back the most recent migration batch in reverse order.
     *
     * @return array<int, string> Names of migrations rolled back
     */
    public function rollback(): array
    {
        $pdo = Database::connection();
        $this->ensureMigrationsTable($pdo);

        $lastBatch = (int) $pdo->query('SELECT COALESCE(MAX(`batch`), 0) FROM `migrations`')->fetchColumn();
        if ($lastBatch === 0) {
            echo "Nothing to roll back.\n";
            return [];
        }

        $stmt = $pdo->prepare('SELECT `migration` FROM `migrations` WHERE `batch` = ? ORDER BY `id` DESC');
        $stmt->execute([$lastBatch]);
        $toRollback = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $files = $this->getMigrationFiles();
        $rolledBack = [];

        foreach ($toRollback as $name) {
            if (!isset($files[$name])) {
                throw new \RuntimeException("Migration file not found for rollback: [{$name}].");
            }

            $migration = require $files[$name];
            if (!is_array($migration) || !isset($migration['down']) || !is_callable($migration['down'])) {
                throw new \RuntimeException("Migration [{$name}] must return an array with a callable 'down' key.");
            }

            echo "Rolling back: {$name} ... ";
            ($migration['down'])($pdo);

            $del = $pdo->prepare('DELETE FROM `migrations` WHERE `migration` = ?');
            $del->execute([$name]);

            echo "DONE\n";
            $rolledBack[] = $name;
        }

        echo "Rolled back " . count($rolledBack) . " migration(s) (batch {$lastBatch}).\n";
        return $rolledBack;
    }

    /**
     * Drop all tables in the configured database and re-run all migrations.
     * Blocked when app status is 'production'.
     */
    public function fresh(): array
    {
        if (($GLOBALS['config']['status'] ?? '') === 'production') {
            throw new \RuntimeException('migrate:fresh is disabled in production.');
        }

        $dbName = Database::ensureDatabaseExists();
        $pdo = Database::connection();

        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($tables)) {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            foreach ($tables as $table) {
                $pdo->exec("DROP TABLE IF EXISTS `{$table}`");
            }
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            echo "Dropped " . count($tables) . " table(s) from [{$dbName}].\n";
        }

        return $this->migrate();
    }

    /**
     * Print migration status table.
     */
    public function status(): void
    {
        Database::ensureDatabaseExists();
        $pdo = Database::connection();
        $this->ensureMigrationsTable($pdo);

        $applied = $this->getAppliedMigrations($pdo);
        $files = $this->getMigrationFiles();

        if (empty($files)) {
            echo "No migration files found in [{$this->migrationsDir}].\n";
            return;
        }

        echo sprintf("%-10s %-7s %-20s %s\n", 'STATUS', 'BATCH', 'EXECUTED AT', 'MIGRATION');
        echo str_repeat('-', 90) . "\n";

        foreach ($files as $name => $path) {
            if (isset($applied[$name])) {
                $row = $applied[$name];
                echo sprintf("%-10s %-7d %-20s %s\n", 'APPLIED', (int) $row['batch'], $row['executed_at'], $name);
            } else {
                echo sprintf("%-10s %-7s %-20s %s\n", 'PENDING', '-', '-', $name);
            }
        }
    }

    /**
     * Run the default database seeder.
     */
    public function seed(string $seederFile = 'DatabaseSeeder.php'): void
    {
        $path = $this->seedersDir . '/' . $seederFile;
        if (!file_exists($path)) {
            throw new \RuntimeException("Seeder file not found: [{$path}].");
        }

        $seeder = require $path;
        if (!is_callable($seeder)) {
            throw new \RuntimeException("Seeder [{$seederFile}] must return a callable.");
        }

        echo "Seeding: {$seederFile} ... ";
        $start = microtime(true);
        $seeder(Database::connection());
        $elapsed = number_format((microtime(true) - $start) * 1000, 1);
        echo "DONE ({$elapsed} ms)\n";
    }

    private function ensureMigrationsTable(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `migrations` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `migration` VARCHAR(255) NOT NULL,
                `batch` INT UNSIGNED NOT NULL,
                `executed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_migrations_name` (`migration`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    private function getAppliedMigrations(PDO $pdo): array
    {
        $rows = $pdo->query('SELECT `migration`, `batch`, `executed_at` FROM `migrations` ORDER BY `id` ASC')->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[$row['migration']] = $row;
        }
        return $map;
    }

    private function getNextBatch(PDO $pdo): int
    {
        return ((int) $pdo->query('SELECT COALESCE(MAX(`batch`), 0) FROM `migrations`')->fetchColumn()) + 1;
    }

    private function getMigrationFiles(): array
    {
        if (!is_dir($this->migrationsDir)) {
            return [];
        }

        $paths = glob($this->migrationsDir . '/*.php') ?: [];
        sort($paths, SORT_STRING);

        $files = [];
        foreach ($paths as $path) {
            $files[basename($path, '.php')] = $path;
        }
        return $files;
    }
}

