<?php

class Database
{
    private static ?PDO $instance = null;

    /**
     * Get the shared PDO connection for the configured application database.
     */
    public static function connection(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $cfg = self::config();
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $cfg['host'],
            $cfg['port'],
            $cfg['database'],
            $cfg['charset']
        );

        self::$instance = self::createPdo($dsn, $cfg['username'], $cfg['password']);
        return self::$instance;
    }

    /**
     * Open a server-level PDO connection without selecting a database.
     * Useful for creating the database before running migrations.
     */
    public static function connectionWithoutDatabase(): PDO
    {
        $cfg = self::config();
        $dsn = sprintf(
            'mysql:host=%s;port=%d;charset=%s',
            $cfg['host'],
            $cfg['port'],
            $cfg['charset']
        );

        return self::createPdo($dsn, $cfg['username'], $cfg['password']);
    }

    /**
     * Ensure the configured database exists with utf8mb4_unicode_ci collation.
     */
    public static function ensureDatabaseExists(): string
    {
        $cfg = self::config();
        $dbName = $cfg['database'];

        if (!preg_match('/^[a-zA-Z0-9_]+$/', $dbName)) {
            throw new \InvalidArgumentException("Invalid database name [{$dbName}].");
        }

        $pdo = self::connectionWithoutDatabase();
        $charset = $cfg['charset'];
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET {$charset} COLLATE {$charset}_unicode_ci");

        return $dbName;
    }

    /**
     * Execute a prepared SQL statement and return the statement handle.
     */
    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Run a callback inside a database transaction.
     */
    public static function transaction(callable $callback): mixed
    {
        $pdo = self::connection();
        $pdo->beginTransaction();

        try {
            $result = $callback($pdo);
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Reset the cached PDO instance.
     */
    public static function close(): void
    {
        self::$instance = null;
    }

    private static function config(): array
    {
        $db = $GLOBALS['config']['db'] ?? [];

        return [
            'host'     => (string) ($db['host'] ?? '127.0.0.1'),
            'port'     => (int) ($db['port'] ?? 3306),
            'database' => (string) ($db['database'] ?? 'emtqnew_dev'),
            'username' => (string) ($db['username'] ?? 'root'),
            'password' => (string) ($db['password'] ?? ''),
            'charset'  => (string) ($db['charset'] ?? 'utf8mb4'),
        ];
    }

    private static function createPdo(string $dsn, string $username, string $password): PDO
    {
        return new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+08:00', sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'",
        ]);
    }
}

