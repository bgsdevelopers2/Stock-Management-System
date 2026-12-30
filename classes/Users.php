<?php
declare(strict_types=1);

require_once '../config.php';

class Users extends DBConnection
{
    private SystemSettings $settings;

    public function __construct()
    {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function save_users(): int
    {
        require_login(true);
        require_csrf_or_abort();

        $currentUserId = (int)($this->settings->userdata('id') ?? 0);
        $isAdmin = is_admin_user();

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : 0;
        $firstname = trim((string)($_POST['firstname'] ?? ''));
        $middlename = trim((string)($_POST['middlename'] ?? ''));
        $lastname = trim((string)($_POST['lastname'] ?? ''));
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $oldpassword = isset($_POST['oldpassword']) ? (string)$_POST['oldpassword'] : null;

        // Only admins may create users or edit someone else's account
        if ($id === 0 || $id !== $currentUserId) {
            if (!$isAdmin) {
                http_response_code(403);
                return 2;
            }
        }

        if ($firstname === '' || $lastname === '' || $username === '') {
            return 2;
        }

        if ($oldpassword !== null && $id > 0) {
            $uRow = $this->conn->fetchOne('SELECT password FROM users WHERE id = ? LIMIT 1', [$id]);
            if (!$uRow || !password_verify($oldpassword, (string)$uRow['password'])) {
                return 4;
            }
        }

        if ($id > 0) {
            $chk = $this->conn->fetchOne('SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1', [$username, $id]);
        } else {
            $chk = $this->conn->fetchOne('SELECT id FROM users WHERE username = ? LIMIT 1', [$username]);
        }
        if ($chk !== null) {
            return 3;
        }

        // Only admins can set/change user role type
        $type = $isAdmin && isset($_POST['type']) && in_array((int)$_POST['type'], [1, 2], true)
            ? (int)$_POST['type']
            : (int)($this->settings->userdata('type') ?? 2);

        if ($id === 0) {
            if ($password === '') {
                return 2;
            }
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $ok = $this->conn->query(
                "INSERT INTO users (firstname, middlename, lastname, username, password, type, date_added, date_updated) VALUES (?, ?, ?, ?, ?, ?, datetime('now'), datetime('now'))",
                [$firstname, $middlename !== '' ? $middlename : null, $lastname, $username, $hash, $type]
            );
            if (!$ok) {
                return 2;
            }
            $id = $this->conn->insert_id;
            $this->settings->set_flashdata('success', 'User Details successfully saved.');
        } else {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                if ($isAdmin && isset($_POST['type'])) {
                    $ok = $this->conn->query(
                        "UPDATE users SET firstname = ?, middlename = ?, lastname = ?, username = ?, password = ?, type = ?, date_updated = datetime('now') WHERE id = ?",
                        [$firstname, $middlename !== '' ? $middlename : null, $lastname, $username, $hash, $type, $id]
                    );
                } else {
                    $ok = $this->conn->query(
                        "UPDATE users SET firstname = ?, middlename = ?, lastname = ?, username = ?, password = ?, date_updated = datetime('now') WHERE id = ?",
                        [$firstname, $middlename !== '' ? $middlename : null, $lastname, $username, $hash, $id]
                    );
                }
            } else {
                if ($isAdmin && isset($_POST['type'])) {
                    $ok = $this->conn->query(
                        "UPDATE users SET firstname = ?, middlename = ?, lastname = ?, username = ?, type = ?, date_updated = datetime('now') WHERE id = ?",
                        [$firstname, $middlename !== '' ? $middlename : null, $lastname, $username, $type, $id]
                    );
                } else {
                    $ok = $this->conn->query(
                        "UPDATE users SET firstname = ?, middlename = ?, lastname = ?, username = ?, date_updated = datetime('now') WHERE id = ?",
                        [$firstname, $middlename !== '' ? $middlename : null, $lastname, $username, $id]
                    );
                }
            }
            if (!$ok) {
                return 2;
            }
            $this->settings->set_flashdata('success', 'User Details successfully updated.');
            if ($id === $currentUserId) {
                $this->settings->set_userdata('firstname', $firstname);
                $this->settings->set_userdata('middlename', $middlename);
                $this->settings->set_userdata('lastname', $lastname);
                $this->settings->set_userdata('username', $username);
                if ($isAdmin && isset($_POST['type'])) {
                    $this->settings->set_userdata('type', $type);
                    $this->settings->set_userdata('login_type', $type);
                }
            }
        }

        // Save any additional user_meta fields safely
        $excluded = ['id', 'firstname', 'middlename', 'lastname', 'username', 'password', 'type', 'oldpassword', 'csrf_token'];
        $metaStmts = [];
        foreach ($_POST as $k => $v) {
            if (!in_array($k, $excluded, true) && !is_array($v)) {
                $metaStmts[] = [
                    'sql' => 'INSERT INTO user_meta (user_id, meta_field, meta_value) VALUES (?, ?, ?)',
                    'params' => [$id, (string)$k, (string)$v],
                ];
            }
        }
        if (!empty($metaStmts)) {
            $this->conn->query('DELETE FROM user_meta WHERE user_id = ?', [$id]);
            $this->conn->batch($metaStmts);
        }

        // Handle optional avatar upload
        if (isset($_FILES['img']) && ($_FILES['img']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $check = validate_uploaded_image($_FILES['img']);
            if ($check['ok']) {
                $ext = function_exists('imagecreatetruecolor') ? 'png' : $check['ext'];
                $fname = 'uploads/avatar-' . $id . '.' . $ext;
                $dirPath = base_app . $fname;
                if (save_uploaded_image($check, $dirPath, 200, 200)) {
                    $avatarVal = $fname . '?v=' . time();
                    $this->conn->query('UPDATE users SET avatar = ? WHERE id = ?', [$avatarVal, $id]);
                    if ($id === $currentUserId) {
                        $this->settings->set_userdata('avatar', $avatarVal);
                    }
                }
            }
        }

        return 1;
    }

    public function delete_users(): string
    {
        header('Content-Type: application/json; charset=utf-8');
        require_admin(true);
        require_csrf_or_abort();

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $currentUserId = (int)($this->settings->userdata('id') ?? 0);

        if ($id <= 1 || $id === $currentUserId) {
            return json_encode(['status' => 'failed', 'msg' => 'Cannot delete this account.']);
        }

        $row = $this->conn->fetchOne('SELECT avatar FROM users WHERE id = ? LIMIT 1', [$id]);
        if ($row === null) {
            return json_encode(['status' => 'failed', 'msg' => 'User not found.']);
        }

        $ok = $this->conn->query('DELETE FROM users WHERE id = ?', [$id]);
        if ($ok) {
            $avatar = explode('?', (string)($row['avatar'] ?? ''))[0];
            if ($avatar !== '' && is_file(base_app . ltrim($avatar, '/'))) {
                @unlink(base_app . ltrim($avatar, '/'));
            }
            $this->settings->set_flashdata('success', 'User Details successfully deleted.');
            return json_encode(['status' => 'success']);
        }

        return json_encode(['status' => 'failed', 'error' => $this->conn->error]);
    }
}

$users = new Users();
$action = !isset($_GET['f']) ? 'none' : strtolower((string)$_GET['f']);
switch ($action) {
    case 'save':
        echo $users->save_users();
        break;
    case 'delete':
        echo $users->delete_users();
        break;
    default:
        http_response_code(404);
        break;
}
