<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/env.php';

if (!defined('base_app')) {
    define('base_app', str_replace('\\', '/', __DIR__) . '/');
}

if (!defined('base_url')) {
    $envBaseUrl = env_get('APP_BASE_URL');
    if ($envBaseUrl !== null && $envBaseUrl !== '') {
        $baseUrl = rtrim($envBaseUrl, '/') . '/';
    } elseif (!empty($_SERVER['HTTP_HOST'])) {
        $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower(trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0])) === 'https')
            || (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_SSL']) === 'on');
        $scheme = $isHttps ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];

        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT']) : '';
        $appRoot = rtrim(str_replace('\\', '/', realpath(__DIR__) ?: __DIR__), '/');
        $subPath = '';
        if ($docRoot !== '' && str_starts_with(strtolower($appRoot), strtolower(rtrim($docRoot, '/')))) {
            $subPath = trim(substr($appRoot, strlen(rtrim($docRoot, '/'))), '/');
        }
        $baseUrl = $scheme . '://' . $host . ($subPath !== '' ? '/' . $subPath . '/' : '/');
    } else {
        $baseUrl = 'http://localhost/';
    }
    define('base_url', $baseUrl);
}
