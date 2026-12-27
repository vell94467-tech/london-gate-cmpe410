<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if (!session_id()) {
    \App\Legacy\Runtime::sessionStart();
}

function lg_isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function lg_requireLogin() {
    if (!lg_isLoggedIn()) {
        \App\Legacy\Runtime::header('Location: ' . APP_URL . '/admin/login.php');
        throw new \App\Legacy\LegacyExit;
    }
}

function lg_login($username, $password) {
    $db = lg_getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];
        return true;
    }
    return false;
}

function lg_logout() {
    \App\Legacy\Runtime::sessionDestroy();
    \App\Legacy\Runtime::header('Location: ' . APP_URL . '/admin/login.php');
    throw new \App\Legacy\LegacyExit;
}

function lg_currentUser() {
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? '',
        'full_name' => $_SESSION['full_name'] ?? '',
        'role' => $_SESSION['role'] ?? ''
    ];
}
