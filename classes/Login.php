<?php
declare(strict_types=1);

require_once '../config.php';

class Login extends DBConnection
{
    private SystemSettings $settings;

    public function __construct()
    {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function index(): void
    {
        http_response_code(403);
        echo '<h1>Access Denied</h1> <a href="' . e(base_url) . '">Go Back.</a>';
    }

    public function login(): string
    {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return json_encode(['status' => 'failed', 'msg' => 'Method not allowed.']);
        }

        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            return json_encode(['status' => 'incorrect']);
        }

        $row = $this->conn->fetchOne(
            'SELECT id, firstname, middlename, lastname, username, password, avatar, type FROM users WHERE username = ? LIMIT 1',
            [$username]
        );

        if ($row === null) {
            if ($this->conn->error !== '') {
                return json_encode(['status' => 'failed', 'msg' => 'Database error during login.']);
            }
            return json_encode(['status' => 'incorrect']);
        }

        if (!password_verify($password, (string)$row['password'])) {
            return json_encode(['status' => 'incorrect']);
        }

        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        foreach ($row as $k => $v) {
            if ($k !== 'password') {
                $this->settings->set_userdata($k, $v);
            }
        }
        $userType = (int)$row['type'];
        $this->settings->set_userdata('login_type', $userType);

        $this->conn->query("UPDATE users SET last_login = datetime('now') WHERE id = ?", [(int)$row['id']]);

        return json_encode(['status' => 'success', 'csrf_token' => $_SESSION['csrf_token']]);
    }

    public function logout(): void
    {
        $this->settings->sess_des();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool)$params['secure'],
                (bool)$params['httponly']
            );
        }
        session_destroy();
        redirect('admin/login.php');
    }
}

$action = !isset($_GET['f']) ? 'none' : strtolower((string)$_GET['f']);
$auth = new Login();
switch ($action) {
    case 'login':
        echo $auth->login();
        break;
    case 'logout':
        $auth->logout();
        break;
    default:
        $auth->index();
        break;
}
