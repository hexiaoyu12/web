<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

// 如果已登录，跳转到仪表板
if (isLoggedIn()) {
    header('Location: pages/dashboard.php');
    exit;
} else {
    header('Location: pages/login.php');
    exit;
}
?>