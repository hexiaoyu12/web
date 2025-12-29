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

// 获取活动详情
$activity = $activity_id > 0 ? db_simple_fetch_one("SELECT * FROM activities WHERE id = $activity_id") : null;

// 获取用户信息
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>报名成功 - 校园活动系统</title>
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
        .success-container {
            max-width: 600px;
            width: 100%;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            text-align: center;
            padding: 40px;
        }
        .success-icon {
            font-size: 80px;
            color: #28a745;
            margin-bottom: 20px;
        }
        .success-title {
            font-size: 32px;
            color: #28a745;
            margin-bottom: 15px;
        }
        .success-message {
            color: #666;
            font-size: 18px;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        .activity-info {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
            margin: 25px 0;
            text-align: left;
        }
        .info-item {
            display: flex;
            margin: 12px 0;
            color: #555;
        }
        .info-item i {
            font-size: 20px;
            margin-right: 15px;
            color: #667eea;
            min-width: 30px;
        }
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            justify-content: center;
        }
        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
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
        .tips {
            margin-top: 30px;
            padding: 20px;
            background: #e7f3ff;
            border-radius: 8px;
            border-left: 4px solid #667eea;
            text-align: left;
        }
        .tips h3 {
            color: #333;
            margin-bottom: 10px;
        }
        .tips ul {
            padding-left: 20px;
            color: #555;
        }
        .tips li {
            margin: 8px 0;
        }

        /* 响应式设计 */
        @media (max-width: 768px) {
            .success-container { padding: 20px; }
            .action-buttons { flex-direction: column; }
            .btn { width: 100%; text-align: center; }
        }
    </style>
</head>
<body>
<div class="success-container">
    <div class="success-icon">✅</div>
    <h1 class="success-title">报名成功！</h1>

    <p class="success-message">
        恭喜您成功报名活动！<br>
        请关注活动通知，按时参加。
    </p>

    <?php if ($activity): ?>
        <div class="activity-info">
            <h3 style="margin-bottom: 15px; color: #333;">活动信息</h3>
            <div class="info-item">
                <i>🎯</i>
                <span><strong>活动名称：</strong><?php echo htmlspecialchars($activity['title']); ?></span>
            </div>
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
        </div>
    <?php endif; ?>

    <div class="action-buttons">
        <a href="dashboard.php" class="btn btn-primary">返回仪表板</a>
        <a href="activities.php" class="btn btn-success">浏览更多活动</a>
    </div>

    <div class="tips">
        <h3>📋 温馨提示</h3>
        <ul>
            <li>请保存好您的报名信息</li>
            <li>活动前会通过系统通知提醒您</li>
            <li>如需取消报名，请在活动开始前联系组织者</li>
            <li>请准时参加活动，不要迟到</li>
        </ul>
    </div>

    <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; color: #666; font-size: 14px;">
        <p>报名时间：<?php echo date('Y-m-d H:i:s'); ?></p>
        <p>报名用户：<?php echo htmlspecialchars($user['real_name']); ?> (<?php echo $user['student_id']; ?>)</p>
    </div>
</div>
</body>
</html>