<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    init_secure_session();
}

$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$isLoginPage = str_ends_with($scriptName, '/login.php') || str_ends_with($scriptName, 'login.php');

if (!is_authenticated() && !$isLoginPage) {
    redirect('admin/login.php');
}

if (is_authenticated() && $isLoginPage) {
    redirect('admin/index.php');
}
