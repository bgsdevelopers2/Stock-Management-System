<?php
declare(strict_types=1);

/**
 * Loads environment variables from .env without overwriting variables already
 * provided by the runtime (e.g. Render Docker environment variables).
 * Supports both CF_* and CLOUDFLARE_* variable naming conventions.
 */
function load_env_file(?string $path = null): void
{
    static $loaded = false;
    if ($loaded) {
        return;
    }
    $loaded = true;

    $envPath = $path ?? dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
    if (!is_file($envPath) || !is_readable($envPath)) {
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        if (str_starts_with($trimmed, 'export ')) {
            $trimmed = trim(substr($trimmed, 7));
        }

        $eqPos = strpos($trimmed, '=');
        if ($eqPos === false) {
            continue;
        }

        $key = trim(substr($trimmed, 0, $eqPos));
        $val = trim(substr($trimmed, $eqPos + 1));

        if ($key === '') {
            continue;
        }

        $len = strlen($val);
        if ($len >= 2) {
            $first = $val[0];
            $last = $val[$len - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $val = substr($val, 1, -1);
            } else {
                // Strip inline comments for unquoted values
                $hashPos = strpos($val, ' #');
                if ($hashPos !== false) {
                    $val = trim(substr($val, 0, $hashPos));
                }
            }
        }

        // Never overwrite already-defined environment variables (Render / OS)
        if (getenv($key) !== false || array_key_exists($key, $_ENV) || array_key_exists($key, $_SERVER)) {
            continue;
        }

        putenv($key . '=' . $val);
        $_ENV[$key] = $val;
        $_SERVER[$key] = $val;
    }
}

/**
 * Retrieve an environment variable value, checking process env, $_ENV, and $_SERVER.
 */
function env_get(string $key, ?string $default = null): ?string
{
    load_env_file();

    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return (string)$val;
    }
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return (string)$_ENV[$key];
    }
    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
        return (string)$_SERVER[$key];
    }
    return $default;
}

/**
 * Retrieve a Cloudflare credential supporting both CF_* and CLOUDFLARE_* prefixes.
 */
function env_get_cf(string $suffix, ?string $default = null): ?string
{
    $cf = env_get('CF_' . $suffix);
    if ($cf !== null) {
        return $cf;
    }
    return env_get('CLOUDFLARE_' . $suffix, $default);
}

load_env_file();
