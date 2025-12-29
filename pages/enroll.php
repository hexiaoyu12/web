<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

// 检查登录
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// 获取活动ID
$activity_id = isset($_GET['activity_id']) ? intval($_GET['activity_id']) : 0;
if ($activity_id <= 0) {
    die("无效的活动ID");
}

// 获取当前用户
$user = getCurrentUser();

// 获取活动详情
$activity = db_simple_fetch_one("SELECT * FROM activities WHERE id = $activity_id");
if (!$activity) {
    die("活动不存在");
}

// 检查活动状态
if ($activity['status'] !== 'published') {
    die("该活动当前不可报名");
}

// 检查是否已报名
$existing_enrollment = db_simple_fetch_one("SELECT * FROM enrollments WHERE activity_id = $activity_id AND user_id = " . $user['id']);

// 检查名额
$available = $activity['max_participants'] - $activity['current_participants'];
if ($available <= 0) {
    $error = "该活动名额已满";
}

// 处理报名提交
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$existing_enrollment && $available > 0) {
    try {
        // 开始事务
        $conn = getDBConnection();
        $conn->begin_transaction();

        // 插入报名记录
        $enroll_sql = "INSERT INTO enrollments (activity_id, user_id, status) VALUES ($activity_id, " . $user['id'] . ", 'pending')";
        $conn->query($enroll_sql);

        // 更新活动报名人数
        $update_sql = "UPDATE activities SET current_participants = current_participants + 1 WHERE id = $activity_id";
        $conn->query($update_sql);

        // 提交事务
        $conn->commit();

        // 添加通知
        $notification_sql = "INSERT INTO notifications (user_id, title, content, type, related_id) VALUES (" . $user['id'] . ", '报名成功', '您已成功报名活动：" . addslashes($activity['title']) . "', 'enrollment', $activity_id)";
        $conn->query($notification_sql);

        // 重定向到成功页面
        header('Location: enroll_success.php?activity_id=' . $activity_id);
        exit;

    } catch (Exception $e) {
        $conn->rollback();
        $error = "报名失败: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>报名活动 - <?php echo htmlspecialchars($activity['title']); ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .container {
            max-width: 800px;
            width: 100%;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .back-btn {
            position: absolute;
            top: 20px;
            left: 20px;
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
        }
        .back-btn:hover {
            background: rgba(255,255,255,0.3);
        }
        .content {
            padding: 40px;
        }
        .activity-info {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .info-item {
            display: flex;
            margin: 15px 0;
            color: #555;
        }
        .info-item i {
            font-size: 20px;
            margin-right: 15px;
            color: #667eea;
            min-width: 30px;
        }
        .user-info {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 25px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        }
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            box-sizing: border-box;
        }
        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
        }
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .warning-message {
            background: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        .btn {
            flex: 1;
            padding: 15px;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
            text-decoration: none;
        }
        .btn-primary {
            background: #667eea;
            color: white;
        }
        .btn-primary:hover {
            background: #5a67d8;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .btn-success {
            background: #28a745;
            color: white;
        }
        .btn-success:hover {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        .btn-disabled {
            background: #6c757d;
            color: white;
            cursor: not-allowed;
        }
        .btn-disabled:hover {
            transform: none;
            box-shadow: none;
        }

        /* 响应式设计 */
        @media (max-width: 768px) {
            .content { padding: 20px; }
            .action-buttons { flex-direction: column; }
        }
    </style>
</head>
<body>
<div class="container">
    <!-- 头部 -->
    <div class="header">
        <a href="activity_detail.php?id=<?php echo $activity_id; ?>" class="back-btn">← 返回</a>
        <h1>报名活动</h1>
        <p><?php echo htmlspecialchars($activity['title']); ?></p>
    </div>

    <!-- 内容 -->
    <div class="content">
        <?php if (isset($error)): ?>
            <div class="error-message">
                <h3>❌ 报名失败</h3>
                <p><?php echo htmlspecialchars($error); ?></p>
                <a href="activity_detail.php?id=<?php echo $activity_id; ?>" class="btn btn-secondary" style="margin-top: 10px; display: inline-block;">返回活动详情</a>
            </div>
        <?php elseif ($existing_enrollment): ?>
            <div class="success-message">
                <h3>✅ 已报名</h3>
                <p>您已经报名了此活动</p>
                <p>报名状态：<strong><?php echo $existing_enrollment['status']; ?></strong></p>
                <div class="action-buttons">
                    <a href="activity_detail.php?id=<?php echo $activity_id; ?>" class="btn btn-primary">查看活动详情</a>
                    <a href="dashboard.php" class="btn btn-secondary">返回仪表板</a>
                </div>
            </div>
        <?php elseif ($available <= 0): ?>
            <div class="warning-message">
                <h3>⛔ 名额已满</h3>
                <p>该活动报名人数已达到上限</p>
                <div class="action-buttons">
                    <a href="activity_detail.php?id=<?php echo $activity_id; ?>" class="btn btn-primary">返回活动详情</a>
                    <a href="activities.php" class="btn btn-secondary">浏览其他活动</a>
                </div>
            </div>
        <?php else: ?>
            <!-- 活动信息 -->
            <div class="activity-info">
                <h3 style="margin-bottom: 20px; color: #333;">活动信息</h3>
                <div class="info-item">
                    <i>🏫</i>
                    <span><strong>学院：</strong><?php echo htmlspecialchars($activity['college']); ?></span>
                </div>
                <div class="info-item">
                    <i>📍</i>
                    <span><strong>地点：</strong><?php echo htmlspecialchars($activity['location']); ?></span>
                </div>
                <div class="info-item">
                    <i>📅</i>
                    <span><strong>日期：</strong><?php echo $activity['activity_date']; ?></span>
                </div>
                <div class="info-item">
                    <i>👥</i>
                    <span><strong>剩余名额：</strong><?php echo $available; ?>/<?php echo $activity['max_participants']; ?></span>
                </div>
            </div>

            <!-- 用户信息 -->
            <div class="user-info">
                <h3 style="margin-bottom: 20px; color: #333;">我的信息</h3>
                <div class="info-item">
                    <i>👤</i>
                    <span><strong>姓名：</strong><?php echo htmlspecialchars($user['real_name']); ?></span>
                </div>
                <div class="info-item">
                    <i>🎓</i>
                    <span><strong>学号：</strong><?php echo htmlspecialchars($user['student_id']); ?></span>
                </div>
                <div class="info-item">
                    <i>🏫</i>
                    <span><strong>学院：</strong><?php echo htmlspecialchars($user['college']); ?></span>
                </div>
            </div>

            <!-- 报名表单 -->
            <form method="POST">
                <div class="form-group">
                    <label for="notes">备注（可选）</label>
                    <textarea id="notes" name="notes" class="form-control" rows="3" placeholder="如果有特殊需求或备注，请在此填写..."></textarea>
                </div>

                <div class="action-buttons">
                    <a href="activity_detail.php?id=<?php echo $activity_id; ?>" class="btn btn-secondary">取消</a>
                    <button type="submit" class="btn btn-success">确认报名</button>
                </div>
            </form>

            <div style="margin-top: 20px; padding: 15px; background: #e7f3ff; border-radius: 8px; border-left: 4px solid #667eea;">
                <p style="color: #333; margin: 0;">
                    <strong>📝 报名须知：</strong>提交报名后，请等待活动组织者确认。您可以在"我的报名"中查看报名状态。
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>