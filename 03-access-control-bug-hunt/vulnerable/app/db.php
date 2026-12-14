<?php
// Database helpers. Every query is a prepared statement: values never go into the SQL text.

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            $pdo->exec("SET time_zone = '+08:00'");
        } catch (PDOException $ex) {
            error_log('[LunasCare ' . BUILD . '] ' . $ex->getMessage());
            http_response_code(500);
            header('Content-Type: text/plain; charset=utf-8');
            exit('Cannot reach the database. Start MySQL in XAMPP and import database.sql (it creates ' . DB_NAME . ').');
        }
    }
    return $pdo;
}

function run(string $sql, array $args = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($args);
    return $statement;
}

function one(string $sql, array $args = []): ?array
{
    $row = run($sql, $args)->fetch();
    return $row === false ? null : $row;
}

function many(string $sql, array $args = []): array
{
    return run($sql, $args)->fetchAll();
}

function scalar(string $sql, array $args = [])
{
    return run($sql, $args)->fetchColumn();
}

function now(): string
{
    return date('Y-m-d H:i:s');
}
