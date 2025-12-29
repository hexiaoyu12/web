<?php
// dashboard_fixed.php - 修复版本
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// 包含文件
require_once '../config/database.php';
require_once '../includes/auth.php';

// 检查是否已登录
if (!isset($_SESSION)) {
    session_start();
}

if (!isLoggedIn()) {
    echo "未登录，跳转到登录页面...";
    header('Location: login.php');
    exit;
}

// 获取用户信息
$user = getCurrentUser();
if (!$user) {
    echo "获取用户信息失败";
    header('Location: login.php');
    exit;
}

// 获取数据
$myActivities = [];
$availableActivities = [];
$activityCount = 0;
$enrollmentCount = 0;

try {
    // 获取用户报名的活动
    $myActivities = db_simple_fetch_all(
        "SELECT a.*, e.status as enrollment_status, e.enrollment_time 
         FROM activities a 
         LEFT JOIN enrollments e ON a.id = e.activity_id 
         WHERE e.user_id = " . intval($user['id']) . "
         ORDER BY a.activity_date DESC 
         LIMIT 5"
    );

    // 获取可用活动
    $availableActivities = db_simple_fetch_all(
        "SELECT * FROM activities 
         WHERE status = 'published' 
         ORDER BY activity_date ASC 
         LIMIT 5"
    );

    // 统计数量
    $activityCountResult = db_simple_fetch_one("SELECT COUNT(*) as count FROM activities");
    $activityCount = $activityCountResult ? $activityCountResult['count'] : 0;

    $enrollmentCountResult = db_simple_fetch_one(
        "SELECT COUNT(*) as count FROM enrollments WHERE user_id = " . intval($user['id'])
    );
    $enrollmentCount = $enrollmentCountResult ? $enrollmentCountResult['count'] : 0;

} catch (Exception $e) {
    echo "<div style='background:#ffcccc;padding:10px;border:1px solid red;'>";
    echo "<strong>数据库错误：</strong> " . htmlspecialchars($e->getMessage());
    echo "</div>";
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>仪表板 - 校园活动系统</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .avatar {
            width: 60px;
            height: 60px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #667eea;
            font-size: 24px;
            font-weight: bold;
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            padding: 30px;
            background: #f8f9fa;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            font-size: 40px;
            margin-bottom: 15px;
        }
        .stat-value {
            font-size: 36px;
            font-weight: bold;
            color: #333;
            margin: 10px 0;
        }
        .stat-label {
            color: #666;
            font-size: 14px;
        }
        .content {
            padding: 30px;
        }
        .section {
            margin-bottom: 40px;
        }
        .section-title {
            font-size: 24px;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid #667eea;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .activities-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        .activity-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border: 2px solid transparent;
            transition: all 0.3s;
        }
        .activity-card:hover {
            border-color: #667eea;
            transform: translateY(-5px);
        }
        .activity-title {
            font-size: 18px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }
        .activity-meta {
            color: #666;
            font-size: 14px;
            margin: 5px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-weight: bold;
            transition: background 0.3s;
            margin-top: 15px;
        }
        .btn:hover { background: #5a67d8; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218838; }
        .logout-btn {
            background: #dc3545;
            padding: 8px 16px;
            border-radius: 5px;
            color: white;
            text-decoration: none;
            font-weight: bold;
        }
        .logout-btn:hover { background: #c82333; }
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
            background: #f8f9fa;
            border-radius: 10px;
            border: 2px dashed #ddd;
            grid-column: 1 / -1;
        }
        .debug-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-top: 30px;
            font-family: monospace;
            font-size: 12px;
            border-left: 4px solid #667eea;
        }
    </style>
</head>
<body>
<div class="container">
    <!-- 头部 -->
    <div class="header">
        <div>
            <h1 style="font-size: 32px; margin-bottom: 10px;">校园活动管理系统</h1>
            <p style="opacity: 0.9;">欢迎使用校园活动管理平台</p>
        </div>
        <div class="user-info">
            <div class="avatar">
                <?php echo strtoupper(substr($user['real_name'], 0, 1)); ?>
            </div>
            <div>
                <div style="font-size: 18px; font-weight: bold;"><?php echo htmlspecialchars($user['real_name']); ?></div>
                <div style="font-size: 14px; opacity: 0.9;"><?php echo $user['role']; ?></div>
                <a href="logout.php" class="logout-btn" style="margin-top: 10px; display: inline-block;">退出登录</a>
            </div>
        </div>
    </div>

    <!-- 数据统计 -->
    <div class="stats">
        <div class="stat-card">
            <div class="stat-icon">🎯</div>
            <div class="stat-value"><?php echo $activityCount; ?></div>
            <div class="stat-label">总活动数量</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">📝</div>
            <div class="stat-value"><?php echo $enrollmentCount; ?></div>
            <div class="stat-label">我的报名</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-value">4</div>
            <div class="stat-label">系统用户</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🚀</div>
            <div class="stat-value"><?php echo count($availableActivities); ?></div>
            <div class="stat-label">可报名活动</div>
        </div>
    </div>

    <!-- 主要内容 -->
    <div class="content">
        <!-- 我报名的活动 -->
        <div class="section">
            <h2 class="section-title">
                <span>📋 我报名的活动</span>
                <span style="font-size: 16px; color: #666;">共 <?php echo $enrollmentCount; ?> 个</span>
            </h2>

            <div class="activities-grid">
                <?php if (!empty($myActivities)): ?>
                    <?php foreach ($myActivities as $activity): ?>
                        <div class="activity-card">
                            <div class="activity-title">
                                <?php echo htmlspecialchars($activity['title']); ?>
                                <span class="badge badge-<?php
                                echo $activity['enrollment_status'] === 'confirmed' ? 'success' :
                                    ($activity['enrollment_status'] === 'attended' ? 'warning' : 'info');
                                ?>">
                                        <?php echo $activity['enrollment_status']; ?>
                                    </span>
                            </div>

                            <div class="activity-meta">
                                <span>🏫</span>
                                <span><?php echo htmlspecialchars($activity['college']); ?></span>
                            </div>

                            <div class="activity-meta">
                                <span>📍</span>
                                <span><?php echo htmlspecialchars($activity['location']); ?></span>
                            </div>

                            <div class="activity-meta">
                                <span>📅</span>
                                <span><?php echo $activity['activity_date']; ?></span>
                            </div>

                            <div class="activity-meta">
                                <span>⏰</span>
                                <span>报名时间: <?php echo date('Y-m-d H:i', strtotime($activity['enrollment_time'])); ?></span>
                            </div>

                            <a href="activity_detail.php?id=<?php echo $activity['id']; ?>" class="btn">查看详情</a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div style="font-size: 48px; margin-bottom: 20px;">📭</div>
                        <h3 style="margin-bottom: 10px;">还没有报名任何活动</h3>
                        <p style="margin-bottom: 20px; color: #666;">去发现有趣的活动吧！</p>
                        <a href="activities.php" class="btn btn-success">浏览活动</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 可报名活动 -->
        <div class="section">
            <h2 class="section-title">
                <span>🎯 可报名活动</span>
                <span style="font-size: 16px; color: #666;">共 <?php echo count($availableActivities); ?> 个</span>
            </h2>

            <div class="activities-grid">
                <?php if (!empty($availableActivities)): ?>
                    <?php foreach ($availableActivities as $activity): ?>
                        <?php
                        $available = $activity['max_participants'] - $activity['current_participants'];
                        $canEnroll = $available > 0;
                        ?>

                        <div class="activity-card">
                            <div class="activity-title">
                                <?php echo htmlspecialchars($activity['title']); ?>
                                <span class="badge <?php echo $canEnroll ? 'badge-success' : 'badge-warning'; ?>">
                                        <?php echo $canEnroll ? '可报名' : '已满员'; ?>
                                    </span>
                            </div>

                            <div class="activity-meta">
                                <span>🏫</span>
                                <span><?php echo htmlspecialchars($activity['college']); ?></span>
                            </div>

                            <div class="activity-meta">
                                <span>📍</span>
                                <span><?php echo htmlspecialchars($activity['location']); ?></span>
                            </div>

                            <div class="activity-meta">
                                <span>📅</span>
                                <span><?php echo $activity['activity_date']; ?></span>
                            </div>

                            <div class="activity-meta">
                                <span>👥</span>
                                <span>名额: <?php echo $activity['current_participants']; ?>/<?php echo $activity['max_participants']; ?></span>
                            </div>

                            <div style="margin-top: 15px; display: flex; gap: 10px;">
                                <a href="activity_detail.php?id=<?php echo $activity['id']; ?>" class="btn">查看详情</a>
                                <?php if ($canEnroll): ?>
                                    <a href="enroll.php?activity_id=<?php echo $activity['id']; ?>" class="btn btn-success">立即报名</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div style="font-size: 48px; margin-bottom: 20px;">📋</div>
                        <h3 style="margin-bottom: 10px;">暂无可用活动</h3>
                        <p style="color: #666;">暂时没有可报名的活动，请稍后再来查看。</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 调试信息（开发时显示） -->
        <div class="debug-info">
            <h4>系统信息</h4>
            <p>用户ID: <?php echo $user['id']; ?> | 用户名: <?php echo $user['username']; ?> | 角色: <?php echo $user['role']; ?></p>
            <p>登录时间: <?php echo date('Y-m-d H:i:s'); ?> | 数据更新时间: <?php echo date('Y-m-d H:i:s'); ?></p>
            <p>我的活动: <?php echo count($myActivities); ?> 个 | 可报名活动: <?php echo count($availableActivities); ?> 个</p>
        </div>
    </div>
</div>
</body>
</html>