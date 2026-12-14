<?php
declare(strict_types=1);

namespace Lunas;

use PDO;
use PDOException;
use PDOStatement;

/**
 * Thin PDO wrapper. Every query goes through prepare() + execute() with the values passed
 * separately, and emulated prepares are OFF — so user input never becomes part of the SQL text.
 */
final class Database
{
    private PDO $pdo;

    public function __construct(array $c)
    {
        try {
            $this->pdo = new PDO(
                "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4",
                $c['user'],
                $c['pass'],
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $ex) {
            error_log('[LunasCare] DB connection failed: ' . $ex->getMessage());
            throw new SetupException('Cannot connect to the database. Start MySQL in XAMPP and import database.sql (see README.md).');
        }
        $this->pdo->exec("SET time_zone = '+08:00'");
    }

    public function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function one(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public function all(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    public function value(string $sql, array $params = []): mixed
    {
        $value = $this->run($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    public function insert(string $sql, array $params = []): int
    {
        $this->run($sql, $params);
        return (int) $this->pdo->lastInsertId();
    }
}
