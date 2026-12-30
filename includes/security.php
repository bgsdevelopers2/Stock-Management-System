<?php
declare(strict_types=1);

/**
 * Security, session, output escaping, authorization, upload validation, and
 * route allowlist helpers.
 */

function is_https_request(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        $proto = strtolower(trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
        if ($proto === 'https') {
            return true;
        }
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    return false;
}

function init_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => is_https_request(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

function csrf_token(): string
{
    init_secure_session();
    return (string)($_SESSION['csrf_token'] ?? '');
}

function verify_csrf_token(?string $token = null): bool
{
    init_secure_session();
    $sessionToken = (string)($_SESSION['csrf_token'] ?? '');
    if ($sessionToken === '') {
        return false;
    }
    $provided = $token ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));
    return is_string($provided) && hash_equals($sessionToken, $provided);
}

function require_csrf_or_abort(): void
{
    if (!verify_csrf_token()) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'failed', 'msg' => 'Invalid or missing CSRF token. Please refresh the page.']);
        exit;
    }
}

/**
 * HTML output escaping helper.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_authenticated(): bool
{
    return !empty($_SESSION['userdata']['id']) && in_array((int)($_SESSION['userdata']['login_type'] ?? 0), [1, 2], true);
}

function is_admin_user(): bool
{
    return is_authenticated() && (int)($_SESSION['userdata']['type'] ?? 0) === 1;
}

function require_login(bool $isApi = false): void
{
    if (is_authenticated()) {
        return;
    }
    if ($isApi) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'unauthorized', 'msg' => 'Authentication required.']);
        exit;
    }
    $loginUrl = defined('base_url') ? base_url . 'admin/login.php' : '/admin/login.php';
    header('Location: ' . $loginUrl);
    exit;
}

function require_admin(bool $isApi = false): void
{
    require_login($isApi);
    if (is_admin_user()) {
        return;
    }
    if ($isApi) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'forbidden', 'msg' => 'Administrator privileges required.']);
        exit;
    }
    http_response_code(403);
    echo '<div class="alert alert-danger m-3"><h4>Access Denied</h4><p>Administrator privileges are required to view this page.</p></div>';
    exit;
}

/**
 * Strict allowlist of admin pages mapped to relative PHP files under /admin/.
 *
 * @return array<string, array{file: string, admin_only: bool}>
 */
function allowed_admin_pages(): array
{
    return [
        'home' => ['file' => 'home.php', 'admin_only' => false],
        'purchase_order' => ['file' => 'purchase_order/index.php', 'admin_only' => false],
        'purchase_order/manage_po' => ['file' => 'purchase_order/manage_po.php', 'admin_only' => false],
        'purchase_order/view_po' => ['file' => 'purchase_order/view_po.php', 'admin_only' => false],
        'receiving' => ['file' => 'receiving/index.php', 'admin_only' => false],
        'receiving/manage_receiving' => ['file' => 'receiving/manage_receiving.php', 'admin_only' => false],
        'receiving/view_receiving' => ['file' => 'receiving/view_receiving.php', 'admin_only' => false],
        'back_order' => ['file' => 'back_order/index.php', 'admin_only' => false],
        'back_order/view_bo' => ['file' => 'back_order/view_bo.php', 'admin_only' => false],
        'return' => ['file' => 'return/index.php', 'admin_only' => false],
        'return/manage_return' => ['file' => 'return/manage_return.php', 'admin_only' => false],
        'return/view_return' => ['file' => 'return/view_return.php', 'admin_only' => false],
        'stocks' => ['file' => 'stocks/index.php', 'admin_only' => false],
        'sales' => ['file' => 'sales/index.php', 'admin_only' => false],
        'sales/manage_sale' => ['file' => 'sales/manage_sale.php', 'admin_only' => false],
        'sales/view_sale' => ['file' => 'sales/view_sale.php', 'admin_only' => false],
        'user' => ['file' => 'user/index.php', 'admin_only' => false],
        'maintenance/supplier' => ['file' => 'maintenance/supplier.php', 'admin_only' => true],
        'maintenance/item' => ['file' => 'maintenance/item.php', 'admin_only' => true],
        'user/list' => ['file' => 'user/list.php', 'admin_only' => true],
        'user/manage_user' => ['file' => 'user/manage_user.php', 'admin_only' => true],
        'system_info' => ['file' => 'system_info/index.php', 'admin_only' => true],
        'clients' => ['file' => 'clients/index.php', 'admin_only' => true],
    ];
}

/**
 * Validate an uploaded image file safely.
 *
 * @return array{ok: bool, error?: string, mime?: string, tmp?: string, ext?: string}
 */
function validate_uploaded_image(array $file, int $maxBytes = 5242880): array
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed.'];
    }
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'error' => 'Invalid upload source.'];
    }
    if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'error' => 'Image file size must be under 5 MB.'];
    }

    $tmp = $file['tmp_name'];
    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mime = (string)finfo_file($finfo, $tmp);
            finfo_close($finfo);
        }
    } elseif (function_exists('mime_content_type')) {
        $mime = (string)mime_content_type($tmp);
    }

    $allowed = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'error' => 'Invalid image type. Only PNG, JPEG, and WebP are allowed.'];
    }

    $imgInfo = @getimagesize($tmp);
    if ($imgInfo === false || ($imgInfo[0] ?? 0) <= 0 || ($imgInfo[1] ?? 0) <= 0) {
        return ['ok' => false, 'error' => 'Uploaded file is not a valid image.'];
    }

    return [
        'ok' => true,
        'mime' => $mime,
        'tmp' => $tmp,
        'ext' => $allowed[$mime],
    ];
}

/**
 * Save a validated uploaded image, resizing via GD when available.
 */
function save_uploaded_image(array $validated, string $destPath, int $targetWidth, int $targetHeight): bool
{
    $dir = dirname($destPath);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    if (is_file($destPath)) {
        @unlink($destPath);
    }

    $tmp = $validated['tmp'];
    $mime = $validated['mime'];

    if (function_exists('imagecreatetruecolor')) {
        $gdImg = null;
        if ($mime === 'image/png' && function_exists('imagecreatefrompng')) {
            $gdImg = @imagecreatefrompng($tmp);
        } elseif ($mime === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
            $gdImg = @imagecreatefromjpeg($tmp);
        } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
            $gdImg = @imagecreatefromwebp($tmp);
        }

        if ($gdImg) {
            [$width, $height] = getimagesize($tmp);
            $tImage = imagecreatetruecolor($targetWidth, $targetHeight);
            imagealphablending($tImage, false);
            imagesavealpha($tImage, true);
            imagecopyresampled($tImage, $gdImg, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
            $saved = imagepng($tImage, $destPath);
            imagedestroy($gdImg);
            imagedestroy($tImage);
            return (bool)$saved;
        }
    }

    return move_uploaded_file($tmp, $destPath);
}
