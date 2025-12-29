<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// 检查登录
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => '请先登录']);
    exit;
}

$user = getCurrentUser();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    // 处理报名请求
    $data = json_decode(file_get_contents('php://input'), true);
    $activityId = intval($data['activity_id'] ?? 0);

    if ($activityId <= 0) {
        echo json_encode(['success' => false, 'message' => '活动ID无效']);
        exit;
    }

    // 1. 检查活动是否存在且可报名
    $activity = db_fetch_one(
        "SELECT * FROM activities WHERE id = ? AND status IN ('published', 'ongoing') 
         AND (registration_end IS NULL OR registration_end > NOW())
         AND (registration_start IS NULL OR registration_start <= NOW())",
        [$activityId],
        'i'
    );

    if (!$activity) {
        echo json_encode(['success' => false, 'message' => '活动不存在或不可报名']);
        exit;
    }

    // 2. 检查是否已报名
    $existing = db_fetch_one(
        "SELECT * FROM enrollments WHERE activity_id = ? AND user_id = ?",
        [$activityId, $user['id']],
        'ii'
    );

    if ($existing) {
        echo json_encode(['success' => false, 'message' => '您已报名此活动']);
        exit;
    }

    // 3. 检查名额（使用事务和行锁）
    $conn = getDBConnection();
    $conn->begin_transaction();

    try {
        // 锁定活动记录
        $activityLock = db_fetch_one(
            "SELECT * FROM activities WHERE id = ? FOR UPDATE",
            [$activityId],
            'i'
        );

        if ($activityLock['current_participants'] >= $activityLock['max_participants']) {
            throw new Exception('名额已满');
        }

        // 4. 创建报名记录
        $enrollmentId = db_query(
            "INSERT INTO enrollments (activity_id, user_id, status) VALUES (?, ?, 'pending')",
            [$activityId, $user['id']],
            'ii'
        );

        if (!$enrollmentId) {
            throw new Exception('报名失败');
        }

        // 5. 更新活动报名人数
        db_query(
            "UPDATE activities SET current_participants = current_participants + 1 WHERE id = ?",
            [$activityId],
            'i'
        );

        // 6. 发送通知
        db_query(
            "INSERT INTO notifications (user_id, title, content, type, related_id) 
             VALUES (?, ?, ?, 'enrollment', ?)",
            [
                $user['id'],
                '报名成功',
                "您已成功报名活动：" . $activityLock['title'],
                $activityId
            ],
            'isssi'
        );

        $conn->commit();

        // 记录日志
        log_action('enroll', "用户报名活动: {$activityLock['title']}", $user['id']);

        echo json_encode([
            'success' => true,
            'message' => '报名成功',
            'data' => ['enrollment_id' => $enrollmentId]
        ]);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }

} elseif ($method === 'GET') {
    // 获取用户的报名列表
    $enrollments = db_fetch_all(
        "SELECT e.*, a.title as activity_title, a.activity_date, a.location 
         FROM enrollments e 
         JOIN activities a ON e.activity_id = a.id 
         WHERE e.user_id = ? 
         ORDER BY e.enrollment_time DESC",
        [$user['id']],
        'i'
    );

    echo json_encode(['success' => true, 'data' => $enrollments]);
}
?>