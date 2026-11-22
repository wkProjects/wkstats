<?php

namespace WkStats;

use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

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
            // TIMESTAMP columns and FROM_UNIXTIME()/NOW() in UTC, independent of the server's setting:
            // no daylight saving gaps or repeated hours when converting (see Clock)
            \Pdo\Mysql::ATTR_INIT_COMMAND => "SET time_zone = '+00:00'",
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
     * concatenating them into $query.
     *
     * @param array<int|string, mixed> $params
     * @throws RuntimeException if the query fails. The message contains the SQL but not the
     *         parameters (they can hold password hashes or e-mail addresses).
     */
    public static function query(string $query, array $params = []): PDOStatement
    {
        try {
            if ($params === []) {
                $result = self::connection()->query($query);
                if ($result === false) {
                    throw new PDOException("query() returned false");
                }
                return $result;
            }
            $stmt = self::connection()->prepare($query);
            $stmt->execute(array_values($params));
            return $stmt;
        } catch (PDOException $e) {
            throw new RuntimeException("Database query failed: " . $e->getMessage() . " -- " . $query);
        }
    }

    /**
     * Run $work in a transaction: committed if it returns, rolled back (and rethrown) if it throws.
     *
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public static function transaction(callable $work): mixed
    {
        $pdo = self::connection();
        $pdo->beginTransaction();
        try {
            $result = $work();
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function rows(PDOStatement $result): int
    {
        return $result->rowCount();
    }

    /** Next row (by column name and by position), or false when there are no more rows. */
    public static function fetch(PDOStatement $result): array|false
    {
        return $result->fetch(PDO::FETCH_BOTH);
    }
}
