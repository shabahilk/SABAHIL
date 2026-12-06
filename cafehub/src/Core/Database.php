<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $pdo = null;
    private static string $driver = 'sqlite';

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $config = require dirname(__DIR__, 2) . '/config/database.php';
        self::$driver = $config['driver'] ?? 'sqlite';

        if (self::$driver === 'mysql') {
            $mysql = $config['mysql'];
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $mysql['host'],
                $mysql['port'],
                $mysql['database'],
                $mysql['charset'] ?? 'utf8mb4'
            );
            $pdo = new PDO($dsn, $mysql['username'], $mysql['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            self::$pdo = $pdo;
            return self::$pdo;
        }

        $sqlitePath = $config['sqlite']['path'];
        $dir = dirname($sqlitePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $isNew = !file_exists($sqlitePath) || filesize($sqlitePath) === 0;
        $pdo = new PDO('sqlite:' . $sqlitePath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('PRAGMA busy_timeout = 5000;');

        self::$pdo = $pdo;

        if ($isNew) {
            $schema = file_get_contents(dirname(__DIR__, 2) . '/database/schema_sqlite.sql');
            if ($schema === false) {
                throw new RuntimeException('Cannot read SQLite schema file.');
            }
            $pdo->exec($schema);
            require_once dirname(__DIR__, 2) . '/database/seed.php';
            seedDatabase($pdo);
        } else {
            // Ensure tables exist if file was empty/created externally
            $check = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'")->fetchColumn();
            if (!$check) {
                $schema = file_get_contents(dirname(__DIR__, 2) . '/database/schema_sqlite.sql');
                if ($schema !== false) {
                    $pdo->exec($schema);
                    require_once dirname(__DIR__, 2) . '/database/seed.php';
                    seedDatabase($pdo);
                }
            }
        }

        return self::$pdo;
    }

    public static function driver(): string
    {
        return self::$driver;
    }

    /**
     * Execute callback inside an immediate/serializable DB transaction.
     *
     * @template T
     * @param callable(PDO): T $callback
     * @return T
     */
    public static function transaction(callable $callback): mixed
    {
        $pdo = self::pdo();
        if (self::$driver === 'sqlite') {
            $pdo->exec('BEGIN IMMEDIATE');
            try {
                $result = $callback($pdo);
                $pdo->exec('COMMIT');
                return $result;
            } catch (\Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->exec('ROLLBACK');
                } else {
                    try {
                        $pdo->exec('ROLLBACK');
                    } catch (PDOException) {
                    }
                }
                throw $e;
            }
        }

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
}
