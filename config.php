<?php

/**
 * Database configuration and a small mysqli wrapper.
 *
 * Credentials come from environment variables (DB_HOST, DB_USERNAME,
 * DB_PASSWORD, DB_NAME) or from an optional, git-ignored config.local.php
 * that defines the same constants.
 */

if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

defined('DB_SERVER') || define('DB_SERVER', getenv('DB_HOST') ?: 'localhost');
defined('DB_USERNAME') || define('DB_USERNAME', getenv('DB_USERNAME') ?: 'root');
defined('DB_PASSWORD') || define('DB_PASSWORD', getenv('DB_PASSWORD') ?: '');
defined('DB_NAME') || define('DB_NAME', getenv('DB_NAME') ?: 'auth');

class Database
{
    private mysqli $conn;

    public function __construct()
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try {
            $this->conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
            $this->conn->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $e) {
            // Never show connection details to visitors.
            error_log('Database connection error: ' . $e->getMessage());
            http_response_code(500);
            exit('Service temporarily unavailable. Please try again later.');
        }
    }

    public function __destruct()
    {
        if (isset($this->conn)) {
            $this->conn->close();
        }
    }

    /**
     * Runs a prepared statement. Throws mysqli_sql_exception on failure.
     */
    public function executeQuery(string $sql, array $params = [], string $types = ''): mysqli_stmt
    {
        $stmt = $this->conn->prepare($sql);

        if ($params) {
            $stmt->bind_param($types ?: str_repeat('s', count($params)), ...$params);
        }

        $stmt->execute();

        return $stmt;
    }

    public function select(string $table, string $columns = '*', string $condition = '', array $params = [], string $types = ''): array
    {
        $sql = "SELECT $columns FROM $table" . ($condition ? " WHERE $condition" : '');

        return $this->executeQuery($sql, $params, $types)->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function insert(string $table, array $data): int
    {
        $keys = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $sql = "INSERT INTO $table ($keys) VALUES ($placeholders)";

        $this->executeQuery($sql, array_values($data), str_repeat('s', count($data)));

        return $this->conn->insert_id;
    }

    public function update(string $table, array $data, string $condition = '', array $params = [], string $types = ''): int
    {
        $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($data)));
        $sql = "UPDATE $table SET $set" . ($condition ? " WHERE $condition" : '');
        $types = str_repeat('s', count($data)) . ($types ?: str_repeat('s', count($params)));

        $this->executeQuery($sql, array_merge(array_values($data), $params), $types);

        return $this->conn->affected_rows;
    }

    public function delete(string $table, string $condition = '', array $params = [], string $types = ''): int
    {
        $sql = "DELETE FROM $table" . ($condition ? " WHERE $condition" : '');

        $this->executeQuery($sql, $params, $types);

        return $this->conn->affected_rows;
    }

    public function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
}
