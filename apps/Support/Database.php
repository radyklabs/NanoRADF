<?php declare (strict_types=1);

/**
 * Minimal PDO wrapper for SQLite/MySQL — app-layer database support.
 * --
 * Replaces MySQL with SQLite file database. Required for app to run.
 * Not a framework core component — lives in apps/Support/.
 *
 * @package     NanoRADF
 * @author      RADLabs Development Team
 * @copyright   Radlabs Studio (c) 1986 - 2026
 * @since       0.0.1
 */

namespace App\Support;

use PDO;
use Throwable;
use function System\interlace;

if (!defined ('basepath'))
{
    try {exit (@require dirname (__DIR__, 2).DIRECTORY_SEPARATOR.'.errors');}
    catch (Throwable $e){$file = basename (__FILE__); exit("404 Forbidden {$file}");}
}

final class Database
{
    private PDO $pdo;

    /**
     * Create database connection.
     *
     * @param string|null $dsn DSN string (sqlite:..., mysql:...). Defaults to sqlite in sql/app.sqlite
     * @param string|null $username Username for MySQL
     * @param string|null $password Password for MySQL
     * @param array $options PDO options
     */
    public function __construct (
        ?string $dsn = null,
        ?string $username = null,
        ?string $password = null,
        array $options = []
    )
    {
        $dsn ??= 'sqlite:' . interlace (basepath, 'sql', 'app.sqlite');

        $defaultOptions = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $this->pdo = new PDO ($dsn, $username, $password, $defaultOptions + $options);
    }

    /**
     * Get the underlying PDO instance.
     *
     * @return PDO
     */
    public function pdo (): PDO
    {
        return $this->pdo;
    }

    /**
     * Execute a query and return all results.
     *
     * @param string $sql SQL query
     * @param array $params Bound parameters
     * @return array
     */
    public function fetchAll (string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare ($sql);
        $stmt->execute ($params);
        return $stmt->fetchAll ();
    }

    /**
     * Execute a query and return single result.
     *
     * @param string $sql SQL query
     * @param array $params Bound parameters
     * @return array|false
     */
    public function fetchOne (string $sql, array $params = []): array|false
    {
        $stmt = $this->pdo->prepare ($sql);
        $stmt->execute ($params);
        return $stmt->fetch ();
    }

    /**
     * Execute an insert/update/delete and return affected rows.
     *
     * @param string $sql SQL query
     * @param array $params Bound parameters
     * @return int
     */
    public function execute (string $sql, array $params = []): int
    {
        $stmt = $this->pdo->prepare ($sql);
        $stmt->execute ($params);
        return $stmt->rowCount ();
    }

    /**
     * Get last insert ID.
     *
     * @return string
     */
    public function lastInsertId (): string
    {
        return $this->pdo->lastInsertId ();
    }

    /**
     * Begin transaction.
     *
     * @return void
     */
    public function beginTransaction (): void
    {
        $this->pdo->beginTransaction ();
    }

    /**
     * Commit transaction.
     *
     * @return void
     */
    public function commit (): void
    {
        $this->pdo->commit ();
    }

    /**
     * Rollback transaction.
     *
     * @return void
     */
    public function rollBack (): void
    {
        $this->pdo->rollBack ();
    }
}