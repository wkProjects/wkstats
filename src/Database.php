<?php

namespace WkStats;

use PDO;
use PDOException;
use PDOStatement;

/**
 * Database access. The connection is opened on the first query, so scripts that don't
 * touch the database (or fail before) don't need one.
 */
final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }
        $port = intval($_ENV["DB_PORT"] ?? 0) ?: 3306;
        $dsn = "mysql:host=" . $_ENV["DB_HOST"] . ";port=" . $port . ";dbname=" . $_ENV["DB_NAME"] . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_BOTH,
            PDO::ATTR_EMULATE_PREPARES => false,
            // Keep the mysqli behaviour of returning every column as a string.
            PDO::ATTR_STRINGIFY_FETCHES => true,
        ];
        if (intval($_ENV["DB_SSL"] ?? 0) === 1 && !in_array($_ENV['DB_HOST'], ["127.0.0.1", "localhost"])) {
            $options[\Pdo\Mysql::ATTR_SSL_CA] = $_ENV["DB_SSL_CA_FILE"];
            $options[\Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
        try {
            return self::$connection = new PDO($dsn, $_ENV["DB_USER"], $_ENV["DB_PASS"], $options);
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            die("<div style='font-family:Verdana;text-align:center;'><strong>Konnte keine Datenbankverbindung aufbauen</strong></div>");
        }
    }

    /**
     * Runs a query. Pass user-supplied values as positional `?` parameters, never by
     * concatenating them into $query. Returns false on error (logged).
     */
    public static function query(string $query, array $params = []): PDOStatement|false
    {
        try {
            if ($params === []) {
                return self::connection()->query($query);
            }
            $stmt = self::connection()->prepare($query);
            $stmt->execute(array_values($params));
            return $stmt;
        } catch (PDOException $e) {
            error_log("Database query failed: " . $e->getMessage() . " -- " . $query);
            return false;
        }
    }

    public static function rows(PDOStatement|false $result): int
    {
        return $result === false ? 0 : $result->rowCount();
    }

    public static function fetch(PDOStatement|false $result): array|false
    {
        return $result === false ? false : $result->fetch(PDO::FETCH_BOTH);
    }
}
