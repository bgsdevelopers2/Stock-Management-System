<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/env.php';
require_once dirname(__DIR__) . '/includes/D1Client.php';

if (!defined('MYSQLI_ASSOC')) {
    define('MYSQLI_ASSOC', 1);
}
if (!defined('MYSQLI_NUM')) {
    define('MYSQLI_NUM', 2);
}
if (!defined('MYSQLI_BOTH')) {
    define('MYSQLI_BOTH', 3);
}

/**
 * Lightweight mysqli_result-compatible wrapper backed by Cloudflare D1 rows.
 */
class D1Result
{
    /** @var array<int, array<string, mixed>> */
    private array $rows;
    private int $cursor = 0;
    public int $num_rows;

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    public function __construct(array $rows)
    {
        $this->rows = array_values($rows);
        $this->num_rows = count($this->rows);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function fetch_assoc(): ?array
    {
        if (!isset($this->rows[$this->cursor])) {
            return null;
        }
        return $this->rows[$this->cursor++];
    }

    /**
     * @return array<int|string, mixed>|null
     */
    public function fetch_array(int $mode = MYSQLI_BOTH): ?array
    {
        $assoc = $this->fetch_assoc();
        if ($assoc === null) {
            return null;
        }
        if ($mode === MYSQLI_ASSOC) {
            return $assoc;
        }
        $num = array_values($assoc);
        if ($mode === MYSQLI_NUM) {
            return $num;
        }
        return $assoc + $num;
    }

    /**
     * @return array<int, array<int|string, mixed>>
     */
    public function fetch_all(int $mode = MYSQLI_ASSOC): array
    {
        if ($mode === MYSQLI_ASSOC) {
            return $this->rows;
        }
        $out = [];
        foreach ($this->rows as $row) {
            $num = array_values($row);
            $out[] = ($mode === MYSQLI_NUM) ? $num : ($row + $num);
        }
        return $out;
    }
}

/**
 * Database connection facade backed by Cloudflare D1 REST API.
 */
class D1Database
{
    private D1Client $client;
    public string $error = '';
    public int $insert_id = 0;
    public int $affected_rows = 0;

    public function __construct(?D1Client $client = null)
    {
        $this->client = $client ?? new D1Client();
    }

    /**
     * Execute a parameterized SQL query and return D1Result on SELECT/PRAGMA
     * or true/false on DML queries.
     *
     * @param array<int, mixed> $params
     * @return D1Result|bool
     */
    public function query(string $sql, array $params = []): D1Result|bool
    {
        $this->error = '';
        $this->affected_rows = 0;

        try {
            $res = $this->client->query($sql, $params);
            $this->insert_id = (int)$res['last_row_id'];
            $this->affected_rows = (int)$res['changes'];

            $trimmed = ltrim($sql);
            if (preg_match('/^(SELECT|PRAGMA|WITH|EXPLAIN)\b/i', $trimmed)) {
                return new D1Result($res['rows']);
            }
            return true;
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            error_log('[D1Database] ' . $this->error);
            return false;
        }
    }

    /**
     * Execute a parameterized SELECT and return all rows as associative arrays.
     *
     * @param array<int, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        $res = $this->query($sql, $params);
        return ($res instanceof D1Result) ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Execute a parameterized SELECT and return the first row or null.
     *
     * @param array<int, mixed> $params
     * @return array<string, mixed>|null
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $res = $this->query($sql, $params);
        return ($res instanceof D1Result) ? $res->fetch_assoc() : null;
    }

    /**
     * Execute multiple parameterized statements atomically using D1 batch.
     *
     * @param array<int, array{sql: string, params?: array<int, mixed>}> $statements
     */
    public function batch(array $statements): array|false
    {
        $this->error = '';
        try {
            return $this->client->batch($statements);
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            error_log('[D1Database batch] ' . $this->error);
            return false;
        }
    }

    public function ping(): bool
    {
        $this->error = '';
        try {
            return $this->client->ping();
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    public function real_escape_string(string $value): string
    {
        return str_replace("'", "''", $value);
    }

    public function close(): void
    {
        // Stateless HTTPS client; nothing to close.
    }
}

class DBConnection
{
    public ?D1Database $conn = null;

    public function __construct()
    {
        if (!isset($this->conn)) {
            $this->conn = new D1Database();
        }
    }

    public function __destruct()
    {
        if ($this->conn !== null) {
            $this->conn->close();
        }
    }
}
