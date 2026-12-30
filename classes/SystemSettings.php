<?php
declare(strict_types=1);

if (!class_exists('DBConnection')) {
    require_once dirname(__DIR__) . '/config.php';
    require_once __DIR__ . '/DBConnection.php';
}

class SystemSettings extends DBConnection
{
    public function __construct()
    {
        parent::__construct();
    }

    public function check_connection(): ?D1Database
    {
        return $this->conn;
    }

    public function load_system_info(): void
    {
        $rows = $this->conn->fetchAll('SELECT meta_field, meta_value FROM system_info');
        foreach ($rows as $row) {
            $_SESSION['system_info'][$row['meta_field']] = $row['meta_value'];
        }
    }

    public function update_system_info(): bool
    {
        $rows = $this->conn->fetchAll('SELECT meta_field, meta_value FROM system_info');
        $_SESSION['system_info'] = [];
        foreach ($rows as $row) {
            $_SESSION['system_info'][$row['meta_field']] = $row['meta_value'];
        }
        return true;
    }

    public function update_settings_info(): string|int
    {
        require_admin(true);
        require_csrf_or_abort();

        $allowedFields = ['name', 'short_name', 'title'];
        foreach ($allowedFields as $field) {
            if (!array_key_exists($field, $_POST)) {
                continue;
            }
            $value = trim((string)$_POST[$field]);
            $this->conn->query(
                'INSERT INTO system_info (meta_field, meta_value) VALUES (?, ?) ON CONFLICT(meta_field) DO UPDATE SET meta_value = excluded.meta_value',
                [$field, $value]
            );
        }

        $uploadError = '';
        if (isset($_FILES['img']) && ($_FILES['img']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $check = validate_uploaded_image($_FILES['img']);
            if (!$check['ok']) {
                $uploadError = $check['error'] ?? 'Invalid logo upload.';
            } else {
                $fname = 'uploads/logo-' . time() . '.' . ($check['ext'] === 'png' || function_exists('imagecreatetruecolor') ? 'png' : $check['ext']);
                $dirPath = base_app . $fname;
                if (save_uploaded_image($check, $dirPath, 200, 200)) {
                    $oldLogo = $this->info('logo');
                    $this->conn->query(
                        'INSERT INTO system_info (meta_field, meta_value) VALUES (?, ?) ON CONFLICT(meta_field) DO UPDATE SET meta_value = excluded.meta_value',
                        ['logo', $fname]
                    );
                    if ($oldLogo && $oldLogo !== $fname && is_file(base_app . ltrim((string)$oldLogo, '/'))) {
                        @unlink(base_app . ltrim((string)$oldLogo, '/'));
                    }
                } else {
                    $uploadError = 'Logo upload could not be saved.';
                }
            }
        }

        if (isset($_FILES['cover']) && ($_FILES['cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $check = validate_uploaded_image($_FILES['cover']);
            if (!$check['ok']) {
                $uploadError = trim($uploadError . ' ' . ($check['error'] ?? 'Invalid cover upload.'));
            } else {
                $fname = 'uploads/cover-' . time() . '.' . ($check['ext'] === 'png' || function_exists('imagecreatetruecolor') ? 'png' : $check['ext']);
                $dirPath = base_app . $fname;
                if (save_uploaded_image($check, $dirPath, 1280, 720)) {
                    $oldCover = $this->info('cover');
                    $this->conn->query(
                        'INSERT INTO system_info (meta_field, meta_value) VALUES (?, ?) ON CONFLICT(meta_field) DO UPDATE SET meta_value = excluded.meta_value',
                        ['cover', $fname]
                    );
                    if ($oldCover && $oldCover !== $fname && is_file(base_app . ltrim((string)$oldCover, '/'))) {
                        @unlink(base_app . ltrim((string)$oldCover, '/'));
                    }
                } else {
                    $uploadError = trim($uploadError . ' Cover upload could not be saved.');
                }
            }
        }

        $this->update_system_info();
        if ($uploadError !== '') {
            $this->set_flashdata('success', 'System settings updated, note: ' . $uploadError);
        } else {
            $this->set_flashdata('success', 'System Info Successfully Updated.');
        }

        return 1;
    }

    public function set_userdata(string $field = '', mixed $value = ''): void
    {
        if ($field !== '' && $value !== '' && $value !== null) {
            $_SESSION['userdata'][$field] = $value;
        }
    }

    public function userdata(string $field = ''): mixed
    {
        if ($field !== '') {
            return $_SESSION['userdata'][$field] ?? null;
        }
        return false;
    }

    public function set_flashdata(string $flash = '', mixed $value = ''): bool
    {
        if ($flash !== '' && $value !== '' && $value !== null) {
            $_SESSION['flashdata'][$flash] = $value;
            return true;
        }
        return false;
    }

    public function chk_flashdata(string $flash = ''): bool
    {
        return isset($_SESSION['flashdata'][$flash]);
    }

    public function flashdata(string $flash = ''): mixed
    {
        if ($flash !== '' && isset($_SESSION['flashdata'][$flash])) {
            $_tmp = $_SESSION['flashdata'][$flash];
            unset($_SESSION['flashdata'][$flash]);
            return $_tmp;
        }
        return false;
    }

    public function sess_des(): bool
    {
        if (isset($_SESSION['userdata'])) {
            unset($_SESSION['userdata']);
        }
        return true;
    }

    public function info(string $field = ''): mixed
    {
        if ($field !== '') {
            return $_SESSION['system_info'][$field] ?? false;
        }
        return false;
    }

    public function set_info(string $field = '', mixed $value = ''): void
    {
        if ($field !== '' && $value !== '') {
            $_SESSION['system_info'][$field] = $value;
        }
    }
}

$_settings = new SystemSettings();
$_settings->load_system_info();

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'SystemSettings.php') {
    $action = !isset($_GET['f']) ? 'none' : strtolower((string)$_GET['f']);
    switch ($action) {
        case 'update_settings':
            echo $_settings->update_settings_info();
            break;
        default:
            http_response_code(404);
            break;
    }
}
