<?php

namespace WkStats;

use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

/**
 * Database access. The connection is opened on the first query, so scripts that don't
 * touch the database (or fail before) don't need one. Rows are arrays by column name with native
 * types: INT columns and COUNT() are ints, but SUM() and DECIMAL columns come back as strings.
 */
final class Database
{
    private static ?PDO $connection = null;

    /** If the connection fails, the PDOException reaches the exception handler in bootstrap.php (logged, generic page). */
    public static function connection(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }
        $port = intval($_ENV["DB_PORT"] ?? 0) ?: 3306;
        $dsn = "mysql:host=" . $_ENV["DB_HOST"] . ";port=" . $port . ";dbname=" . $_ENV["DB_NAME"] . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            // TIMESTAMP columns and FROM_UNIXTIME()/NOW() in UTC, independent of the server's setting:
            // no daylight saving gaps or repeated hours when converting (see Clock)
            \Pdo\Mysql::ATTR_INIT_COMMAND => "SET time_zone = '+00:00'",
        ];
        if (intval($_ENV["DB_SSL"] ?? 0) === 1 && !in_array($_ENV['DB_HOST'], ["127.0.0.1", "localhost"])) {
            $options[\Pdo\Mysql::ATTR_SSL_CA] = $_ENV["DB_SSL_CA_FILE"];
            $options[\Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
        return self::$connection = new PDO($dsn, $_ENV["DB_USER"], $_ENV["DB_PASS"], $options);
    }

    /**
     * Runs a query. Pass user-supplied values as positional `?` parameters, never by
     * concatenating them into $sql.
     *
     * @param list<mixed> $params
     * @throws RuntimeException if the query fails. The message contains the SQL but not the
     *         parameters (they can hold password hashes or e-mail addresses).
     */
    public static function query(string $sql, array $params = []): PDOStatement
    {
        try {
            $stmt = self::connection()->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            throw new RuntimeException("Database query failed: " . $e->getMessage() . " -- " . $sql);
        }
    }

    /**
     * The first row, or null if there is none.
     *
     * @param list<mixed> $params
     * @return array<string, mixed>|null
     */
    public static function one(string $sql, array $params = []): ?array
    {
        return self::query($sql, $params)->fetch() ?: null;
    }

    /**
     * All rows.
     *
     * @param list<mixed> $params
     * @return list<array<string, mixed>>
     */
    public static function all(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    /**
     * The first column of the first row, or null if there is no row.
     *
     * @param list<mixed> $params
     */
    public static function value(string $sql, array $params = []): mixed
    {
        $value = self::query($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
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
}
