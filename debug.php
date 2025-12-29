<?php
// debug.php - 调试脚本
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h3>调试信息</h3>";

// 1. 检查数据库连接
require_once 'config/database.php';

echo "1. 测试数据库连接...<br>";
try {
    $conn = getDBConnection();
    echo "✅ 数据库连接成功<br>";

    // 2. 检查表是否存在
    echo "2. 检查数据库表...<br>";
    $tables = db_simple_fetch_all("SHOW TABLES");

    if (empty($tables)) {
        echo "❌ 数据库中没有表<br>";
    } else {
        echo "✅ 数据库表列表：<br>";
        foreach ($tables as $table) {
            echo "- " . $table['Tables_in_campus_activity1'] . "<br>";
        }
    }

    // 3. 检查用户表数据
    echo "3. 检查用户数据...<br>";
    $users = db_simple_fetch_all("SELECT id, username, role FROM users");

    if (empty($users)) {
        echo "❌ 用户表中没有数据<br>";
    } else {
        echo "✅ 用户数据：<br>";
        foreach ($users as $user) {
            echo "- ID: {$user['id']}, 用户名: {$user['username']}, 角色: {$user['role']}<br>";
        }
    }

    // 4. 检查活动表数据
    echo "4. 检查活动数据...<br>";
    $activities = db_simple_fetch_all("SELECT id, title, status FROM activities");

    if (empty($activities)) {
        echo "❌ 活动表中没有数据<br>";
    } else {
        echo "✅ 活动数据：<br>";
        foreach ($activities as $activity) {
            echo "- ID: {$activity['id']}, 标题: {$activity['title']}, 状态: {$activity['status']}<br>";
        }
    }

    // 5. 测试 dashboard.php 中的查询
    echo "5. 测试dashboard中的查询...<br>";

    // 测试第一个查询
    echo "测试查询1（用户报名的活动）：<br>";
    $testQuery1 = "SELECT a.*, e.status as enrollment_status, e.enrollment_time 
                   FROM activities a 
                   LEFT JOIN enrollments e ON a.id = e.activity_id 
                   WHERE e.user_id = 2
                   ORDER BY a.activity_date DESC 
                   LIMIT 5";

    try {
        $result1 = db_simple_fetch_all($testQuery1);
        echo "✅ 查询1执行成功，返回 " . count($result1) . " 条记录<br>";
    } catch (Exception $e) {
        echo "❌ 查询1失败: " . $e->getMessage() . "<br>";
    }

    // 测试第二个查询
    echo "测试查询2（可用活动）：<br>";
    $testQuery2 = "SELECT * FROM activities WHERE status = 'published' ORDER BY activity_date ASC LIMIT 5";

    try {
        $result2 = db_simple_fetch_all($testQuery2);
        echo "✅ 查询2执行成功，返回 " . count($result2) . " 条记录<br>";
    } catch (Exception $e) {
        echo "❌ 查询2失败: " . $e->getMessage() . "<br>";
    }

} catch (Exception $e) {
    echo "❌ 数据库错误: " . $e->getMessage() . "<br>";
}

// 6. 检查会话和登录状态
echo "6. 检查会话状态...<br>";
session_start();
echo "会话ID: " . session_id() . "<br>";
echo "SESSION数组: ";
print_r($_SESSION);
echo "<br>";

if (isset($_SESSION['user_id'])) {
    echo "✅ 用户已登录，用户ID: " . $_SESSION['user_id'] . "<br>";
} else {
    echo "❌ 用户未登录<br>";
}

// 7. 测试auth函数
echo "7. 测试auth函数...<br>";
require_once 'includes/auth.php';

echo "isLoggedIn(): " . (isLoggedIn() ? 'true' : 'false') . "<br>";

if (isLoggedIn()) {
    $user = getCurrentUser();
    echo "getCurrentUser() 返回: ";
    print_r($user);
}
?>