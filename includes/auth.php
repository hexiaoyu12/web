<?php
session_start();

// 检查用户是否登录
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// 获取当前用户ID
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// 获取当前用户信息
function getCurrentUser() {
    static $user = null;

    if ($user === null && isLoggedIn()) {
        $user = db_fetch_one(
            "SELECT * FROM users WHERE id = ?",
            [$_SESSION['user_id']],
            'i'
        );
    }

    return $user;
}

// 登录验证 - 修正版
function login($username, $password) {
    $user = db_fetch_one(
        "SELECT * FROM users WHERE username = ? AND status = 1",
        [$username],
        's'
    );

    if ($user) {
        // 临时方案：先检查是否是明文密码
        if ($password === $user['password']) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            return true;
        }

        // 如果是加密密码
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            return true;
        }
    }

    return false;
}

// 登出
function logout() {
    session_destroy();
}

// 权限检查 - 添加这个函数
function checkPermission($requiredRole = 'student') {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }

    $user = getCurrentUser();
    $roleHierarchy = ['student' => 1, 'teacher' => 2, 'admin' => 3];

    if ($roleHierarchy[$user['role']] < $roleHierarchy[$requiredRole]) {
        die('权限不足');
    }
}

// 记录日志
function log_action($action, $message, $userId = null) {
    // 可以稍后实现
    return;
}
?>