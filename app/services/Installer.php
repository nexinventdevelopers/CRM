<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;
use PDOException;

/**
 * First-run helper so the app "just works" on Herd / XAMPP / Laragon:
 *  - creates the database if MySQL is reachable but the database doesn't exist yet
 *  - detects an empty database and offers a one-click install of the tables + sample data
 *  - explains connection problems in plain language instead of a stack trace
 */
final class Installer
{
    /** @return array{state: string, error: ?string, created_db: bool} state: ready | no_connection | no_tables */
    public static function status(): array
    {
        $created = false;
        try {
            Database::pdo();
        } catch (PDOException $e) {
            if (self::isUnknownDatabase($e) && self::createDatabase()) {
                $created = true;
                try {
                    Database::pdo();
                } catch (PDOException $e2) {
                    return ['state' => 'no_connection', 'error' => $e2->getMessage(), 'created_db' => false];
                }
            } else {
                return ['state' => 'no_connection', 'error' => $e->getMessage(), 'created_db' => false];
            }
        }

        $hasTables = (int) Database::value(
            "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'"
        ) > 0;

        return ['state' => $hasTables ? 'ready' : 'no_tables', 'error' => null, 'created_db' => $created];
    }

    /** Create tables and load sample data. Refuses if the CRM is already installed. */
    public static function install(): void
    {
        if (self::status()['state'] !== 'no_tables') {
            throw new \RuntimeException('The database is already installed.');
        }
        Database::runFile(APP_ROOT . '/database/schema.sql');
        Database::runFile(APP_ROOT . '/database/seed.sql');
    }

    private static function isUnknownDatabase(PDOException $e): bool
    {
        return (int) $e->getCode() === 1049 || str_contains($e->getMessage(), 'Unknown database');
    }

    private static function createDatabase(): bool
    {
        $c = config('db');
        if (!preg_match('/^[A-Za-z0-9_]+$/', (string) $c['name'])) {
            return false; // only create safely-named databases
        }
        try {
            $pdo = new PDO(sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $c['host'], $c['port'] ?? 3306), $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$c['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            return true;
        } catch (PDOException) {
            return false;
        }
    }
}
