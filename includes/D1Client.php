<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';

/**
 * Cloudflare D1 REST API client (/query endpoint) with parameterized bindings,
 * atomic batch execution, curl + TLS stream fallback, and health ping.
 */
class D1Client
{
    private string $accountId;
    private string $apiToken;
    private string $databaseId;
    private string $endpoint;
    private int $timeout;

    public function __construct(
        ?string $accountId = null,
        ?string $apiToken = null,
        ?string $databaseId = null,
        int $timeout = 20
    ) {
        $this->accountId = trim((string)($accountId ?? env_get_cf('ACCOUNT_ID', '')));
        $this->apiToken = trim((string)($apiToken ?? env_get_cf('API_TOKEN', '')));
        $this->databaseId = trim((string)($databaseId ?? env_get_cf('D1_DATABASE_ID', '')));
        $this->timeout = $timeout;

        if ($this->accountId === '' || $this->apiToken === '' || $this->databaseId === '') {
            throw new RuntimeException(
                'Cloudflare D1 configuration missing. Set CF_ACCOUNT_ID, CF_API_TOKEN, and CF_D1_DATABASE_ID (or CLOUDFLARE_* equivalents).'
            );
        }

        $this->endpoint = sprintf(
            'https://api.cloudflare.com/client/v4/accounts/%s/d1/database/%s/query',
            rawurlencode($this->accountId),
            rawurlencode($this->databaseId)
        );
    }

    /**
     * Execute a single parameterized SQL query with ? placeholders.
     *
     * @param string $sql
     * @param array<int, mixed> $params
     * @return array{rows: array<int, array<string, mixed>>, meta: array<string, mixed>, changes: int, last_row_id: int}
     */
    public function query(string $sql, array $params = []): array
    {
        $payload = [
            'sql' => $sql,
            'params' => $this->normalizeParams(array_values($params)),
        ];
        $decoded = $this->request($payload);
        $entry = $decoded['result'][0] ?? null;

        if (!is_array($entry) || empty($entry['success'])) {
            throw new RuntimeException('D1 query returned an unexpected or unsuccessful result.');
        }

        $meta = is_array($entry['meta'] ?? null) ? $entry['meta'] : [];
        return [
            'rows' => is_array($entry['results'] ?? null) ? $entry['results'] : [],
            'meta' => $meta,
            'changes' => (int)($meta['changes'] ?? 0),
            'last_row_id' => (int)($meta['last_row_id'] ?? 0),
        ];
    }

    /**
     * Execute multiple parameterized SQL statements atomically via Cloudflare D1 batch.
     *
     * @param array<int, array{sql: string, params?: array<int, mixed>}> $statements
     * @return array<int, array{rows: array<int, array<string, mixed>>, meta: array<string, mixed>, changes: int, last_row_id: int}>
     */
    public function batch(array $statements): array
    {
        if (empty($statements)) {
            return [];
        }

        $batchPayload = [];
        foreach ($statements as $stmt) {
            if (!isset($stmt['sql']) || trim((string)$stmt['sql']) === '') {
                throw new InvalidArgumentException('Each batch statement must include a non-empty sql key.');
            }
            $batchPayload[] = [
                'sql' => (string)$stmt['sql'],
                'params' => $this->normalizeParams(array_values($stmt['params'] ?? [])),
            ];
        }

        $decoded = $this->request(['batch' => $batchPayload]);
        $results = [];
        foreach (($decoded['result'] ?? []) as $entry) {
            if (!is_array($entry) || empty($entry['success'])) {
                throw new RuntimeException('D1 batch statement failed.');
            }
            $meta = is_array($entry['meta'] ?? null) ? $entry['meta'] : [];
            $results[] = [
                'rows' => is_array($entry['results'] ?? null) ? $entry['results'] : [],
                'meta' => $meta,
                'changes' => (int)($meta['changes'] ?? 0),
                'last_row_id' => (int)($meta['last_row_id'] ?? 0),
            ];
        }
        return $results;
    }

    /**
     * Execute raw multi-statement SQL (e.g., DDL/seed scripts without bound parameters).
     *
     * @return array<int, array<string, mixed>>
     */
    public function executeRaw(string $sql): array
    {
        $decoded = $this->request(['sql' => $sql]);
        return is_array($decoded['result'] ?? null) ? $decoded['result'] : [];
    }

    /**
     * Verify connectivity to the D1 database.
     */
    public function ping(): bool
    {
        $res = $this->query('SELECT 1 AS ok');
        return isset($res['rows'][0]['ok']) && (int)$res['rows'][0]['ok'] === 1;
    }

    /**
     * @param array<int, mixed> $params
     * @return array<int, mixed>
     */
    private function normalizeParams(array $params): array
    {
        $out = [];
        foreach ($params as $p) {
            if ($p === null || is_int($p) || is_float($p) || is_string($p)) {
                $out[] = $p;
            } elseif (is_bool($p)) {
                $out[] = $p ? 1 : 0;
            } else {
                $out[] = (string)$p;
            }
        }
        return $out;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function request(array $payload): array
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException('Failed to encode D1 request payload as JSON.');
        }

        if (function_exists('curl_init')) {
            [$statusCode, $body, $transportError] = $this->sendWithCurl($json);
        } else {
            [$statusCode, $body, $transportError] = $this->sendWithStream($json);
        }

        if ($body === false || $body === '') {
            throw new RuntimeException('D1 HTTP request failed: ' . ($transportError ?: 'Empty response'));
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('D1 returned invalid JSON (HTTP ' . $statusCode . ').');
        }

        if ($statusCode >= 400 || empty($decoded['success'])) {
            $errMsg = 'D1 API error (HTTP ' . $statusCode . ')';
            if (!empty($decoded['errors']) && is_array($decoded['errors'])) {
                $parts = [];
                foreach ($decoded['errors'] as $err) {
                    if (is_array($err)) {
                        $code = isset($err['code']) ? '[' . $err['code'] . '] ' : '';
                        $msg = $err['message'] ?? 'Unknown error';
                        $parts[] = $code . $msg;
                    }
                }
                if (!empty($parts)) {
                    $errMsg .= ': ' . implode('; ', $parts);
                }
            }
            throw new RuntimeException($errMsg);
        }

        return $decoded;
    }

    /**
     * @return array{0: int, 1: string|false, 2: string}
     */
    private function sendWithCurl(string $json): array
    {
        $ch = curl_init($this->endpoint);
        if ($ch === false) {
            return [0, false, 'curl_init failed'];
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $json,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiToken,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
        ]);

        $body = curl_exec($ch);
        $statusCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        return [$statusCode, $body, $err];
    }

    /**
     * @return array{0: int, 1: string|false, 2: string}
     */
    private function sendWithStream(string $json): array
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Authorization: Bearer " . $this->apiToken . "\r\n"
                    . "Content-Type: application/json\r\n"
                    . "Accept: application/json\r\n",
                'content' => $json,
                'timeout' => $this->timeout,
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $http_response_header = [];
        $body = @file_get_contents($this->endpoint, false, $context);
        $statusCode = 0;
        if (!empty($http_response_header) && preg_match('#HTTP/\S+\s+(\d{3})#', $http_response_header[0], $m)) {
            $statusCode = (int)$m[1];
        }
        $err = '';
        if ($body === false) {
            $last = error_get_last();
            $err = $last['message'] ?? 'TLS stream request failed';
        }

        return [$statusCode, $body, $err];
    }
}
