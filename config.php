<?php
declare(strict_types=1);

ob_start();
ini_set('date.timezone', 'UTC');
date_default_timezone_set('UTC');

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/includes/security.php';
init_secure_session();

require_once __DIR__ . '/initialize.php';
require_once __DIR__ . '/classes/DBConnection.php';
require_once __DIR__ . '/classes/SystemSettings.php';

$db = new DBConnection();
$conn = $db->conn;

function redirect(string $url = ''): void
{
    if ($url !== '') {
        $target = base_url . ltrim($url, '/');
        if (!headers_sent()) {
            header('Location: ' . $target);
            exit;
        }
        echo '<script>location.href=' . json_encode($target) . ';</script>';
        exit;
    }
}

function validate_image(?string $file): string
{
    if (!empty($file)) {
        $ex = explode('?', $file, 2);
        $rel = ltrim($ex[0], '/');
        $param = isset($ex[1]) ? '?' . $ex[1] : '';
        if (is_file(base_app . $rel)) {
            return base_url . $rel . $param;
        }
    }
    return base_url . 'dist/img/no-image-available.png';
}

function isMobileDevice(): bool
{
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if ($ua === '') {
        return false;
    }
    $patterns = [
        '/iphone/i',
        '/ipod/i',
        '/ipad/i',
        '/android/i',
        '/blackberry/i',
        '/webos/i',
    ];
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $ua)) {
            return true;
        }
    }
    return false;
}

if (ob_get_level() > 0) {
    ob_end_flush();
}
