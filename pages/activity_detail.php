<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

// 检查登录
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// 获取活动ID
$activity_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($activity_id <= 0) {
    die("无效的活动ID");
}

// 获取活动详情
$activity = db_simple_fetch_one("SELECT * FROM activities WHERE id = $activity_id");
if (!$activity) {
    die("活动不存在");
}

// 获取组织者信息
$organizer = db_simple_fetch_one("SELECT real_name, email FROM users WHERE id = " . $activity['organizer_id']);

// 获取当前用户
$user = getCurrentUser();

// 检查是否已报名
$enrollment = db_simple_fetch_one("SELECT * FROM enrollments WHERE activity_id = $activity_id AND user_id = " . $user['id']);

// 获取已报名用户
$participants = db_simple_fetch_all(
    "SELECT u.real_name, u.college, e.enrollment_time, e.status 
     FROM enrollments e 
     JOIN users u ON e.user_id = u.id 
     WHERE e.activity_id = $activity_id 
     ORDER BY e.enrollment_time DESC 
     LIMIT 10"
);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($activity['title']); ?> - 活动详情</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            position: relative;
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
        .activity-title {
            font-size: 36px;
            margin-bottom: 10px;
            text-align: center;
        }
        .activity-status {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 20px;
            background: white;
            color: #667eea;
        }
        .content {
            padding: 40px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }
        .info-card {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
        }
        .info-title {
            font-size: 18px;
            font-weight: bold;
            color: #333;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }
        .info-item {
            display: flex;
            align-items: center;
            margin: 15px 0;
            color: #555;
        }
        .info-item i {
            font-size: 20px;
            margin-right: 15px;
            color: #667eea;
            min-width: 30px;
        }
        .description {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            line-height: 1.8;
        }
        .description h3 {
            margin-bottom: 15px;
            color: #333;
        }
        .participants {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 10px;
        }
        .participant-list {
            margin-top: 15px;
        }
        .participant-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 15px;
            background: white;
            border-radius: 8px;
            margin-bottom: 10px;
            border-left: 4px solid #667eea;
        }
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            justify-content: center;
        }
        .btn {
            display: inline-block;
            padding: 15px 30px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            font-size: 16px;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .btn-success {
            background: #28a745;
        }
        .btn-success:hover {
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
        }
        .btn-warning {
            background: #ffc107;
            color: #333;
        }
        .btn-disabled {
            background: #6c757d;
            cursor: not-allowed;
        }
        .btn-disabled:hover {
            transform: none;
            box-shadow: none;
        }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            margin-left: 10px;
        }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-info { background: #d1ecf1; color: #0c5460; }

        /* 响应式设计 */
        @media (max-width: 768px) {
            .header { padding: 30px 20px; }
            .activity-title { font-size: 28px; }
            .content { padding: 20px; }
            .action-buttons { flex-direction: column; }
            .btn { width: 100%; text-align: center; }
        }
    </style>
</head>
<body>
<div class="container">
    <!-- 头部 -->
    <div class="header">
        <a href="dashboard.php" class="back-btn">← 返回</a>
        <h1 class="activity-title"><?php echo htmlspecialchars($activity['title']); ?></h1>
        <div style="text-align: center;">
            <span class="activity-status"><?php echo strtoupper($activity['status']); ?></span>
        </div>
    </div>

    <!-- 内容 -->
    <div class="content">
        <!-- 基本信息 -->
        <div class="info-grid">
            <div class="info-card">
                <h3 class="info-title">📅 活动信息</h3>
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
                    <i>⏰</i>
                    <span><strong>时间：</strong>
                            <?php
                            if ($activity['start_time'] && $activity['end_time']) {
                                echo $activity['start_time'] . ' - ' . $activity['end_time'];
                            } else {
                                echo '时间待定';
                            }
                            ?>
                        </span>
                </div>
            </div>

            <div class="info-card">
                <h3 class="info-title">👥 报名信息</h3>
                <div class="info-item">
                    <i>👤</i>
                    <span><strong>组织者：</strong><?php echo htmlspecialchars($organizer['real_name']); ?></span>
                </div>
                <div class="info-item">
                    <i>📧</i>
                    <span><strong>联系邮箱：</strong><?php echo htmlspecialchars($organizer['email'] ?: '暂无'); ?></span>
                </div>
                <div class="info-item">
                    <i>👥</i>
                    <span><strong>报名人数：</strong><?php echo $activity['current_participants']; ?>/<?php echo $activity['max_participants']; ?></span>
                </div>
                <div class="info-item">
                    <i>📝</i>
                    <span><strong>我的状态：</strong>
                            <?php if ($enrollment): ?>
                                <span class="badge badge-<?php
                                echo $enrollment['status'] === 'confirmed' ? 'success' :
                                    ($enrollment['status'] === 'attended' ? 'warning' : 'info');
                                ?>">
                                    <?php echo $enrollment['status']; ?>
                                </span>
                            <?php else: ?>
                                <span style="color: #666;">未报名</span>
                            <?php endif; ?>
                        </span>
                </div>
            </div>
        </div>

        <!-- 活动描述 -->
        <div class="description">
            <h3>📋 活动介绍</h3>
            <div style="white-space: pre-line; color: #555;">
                <?php echo nl2br(htmlspecialchars($activity['description'] ?: '暂无详细描述')); ?>
            </div>
        </div>

        <!-- 已报名用户 -->
        <div class="participants">
            <h3>👥 已报名同学</h3>
            <div class="participant-list">
                <?php if (!empty($participants)): ?>
                    <?php foreach ($participants as $participant): ?>
                        <div class="participant-item">
                            <div>
                                <strong><?php echo htmlspecialchars($participant['real_name']); ?></strong>
                                <span style="color: #666; margin-left: 10px;"><?php echo $participant['college']; ?></span>
                            </div>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                    <span style="color: #666; font-size: 14px;">
                                        <?php echo date('m-d H:i', strtotime($participant['enrollment_time'])); ?>
                                    </span>
                                <span class="badge badge-info"><?php echo $participant['status']; ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 30px; color: #666; background: white; border-radius: 8px;">
                        <p>暂时还没有人报名</p>
                        <p style="margin-top: 10px;">成为第一个报名的人吧！</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 操作按钮 -->
        <div class="action-buttons">
            <a href="dashboard.php" class="btn">返回仪表板</a>
            <a href="activities.php" class="btn">浏览更多活动</a>

            <?php if (!$enrollment): ?>
                <?php if ($activity['current_participants'] < $activity['max_participants']): ?>
                    <a href="enroll.php?activity_id=<?php echo $activity['id']; ?>" class="btn btn-success">立即报名</a>
                <?php else: ?>
                    <button class="btn btn-disabled" disabled>名额已满</button>
                <?php endif; ?>
            <?php else: ?>
                <?php if ($enrollment['status'] === 'pending'): ?>
                    <button class="btn btn-warning" disabled>已提交报名</button>
                <?php elseif ($enrollment['status'] === 'confirmed'): ?>
                    <button class="btn btn-success" disabled>报名成功</button>
                <?php elseif ($enrollment['status'] === 'attended'): ?>
                    <button class="btn btn-warning" disabled>已参加</button>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>