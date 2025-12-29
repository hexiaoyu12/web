<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

// 检查登录
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = getCurrentUser();

// 获取搜索参数
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$college = isset($_GET['college']) ? trim($_GET['college']) : '';

// 构建查询条件
$conditions = ["status = 'published'"];
$params = [];

if ($search) {
    $conditions[] = "(title LIKE '%" . addslashes($search) . "%' OR description LIKE '%" . addslashes($search) . "%')";
}

if ($college) {
    $conditions[] = "college = '" . addslashes($college) . "'";
}

$where = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

// 获取活动列表
$activities = db_simple_fetch_all("SELECT * FROM activities $where ORDER BY activity_date ASC");

// 获取学院列表（用于筛选）
$colleges = db_simple_fetch_all("SELECT DISTINCT college FROM activities WHERE college IS NOT NULL ORDER BY college");
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>活动列表 - 校园活动系统</title>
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
        }
        .back-btn {
            display: inline-block;
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            margin-bottom: 20px;
        }
        .back-btn:hover {
            background: rgba(255,255,255,0.3);
        }
        .search-box {
            background: rgba(255,255,255,0.1);
            padding: 25px;
            border-radius: 10px;
            margin-top: 20px;
        }
        .search-form {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .search-input {
            flex: 1;
            min-width: 200px;
            padding: 12px 15px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
        }
        .search-select {
            padding: 12px 15px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            min-width: 150px;
        }
        .search-btn {
            padding: 12px 30px;
            background: white;
            color: #667eea;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }
        .search-btn:hover {
            background: #f8f9fa;
            transform: translateY(-2px);
        }
        .content {
            padding: 30px;
        }
        .activities-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 30px;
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
        .btn-group {
            margin-top: 15px;
            display: flex;
            gap: 10px;
        }
        .btn {
            flex: 1;
            padding: 10px;
            text-align: center;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #667eea;
            color: white;
        }
        .btn-primary:hover {
            background: #5a67d8;
        }
        .btn-success {
            background: #28a745;
            color: white;
        }
        .btn-success:hover {
            background: #218838;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
            grid-column: 1 / -1;
        }
        .empty-state-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }

        /* 响应式设计 */
        @media (max-width: 768px) {
            .header { padding: 20px; }
            .search-form { flex-direction: column; }
            .search-input, .search-select, .search-btn { width: 100%; }
            .content { padding: 20px; }
            .activities-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="container">
    <!-- 头部 -->
    <div class="header">
        <a href="dashboard.php" class="back-btn">← 返回仪表板</a>
        <h1 style="font-size: 32px; margin: 20px 0 10px;">活动列表</h1>
        <p>发现精彩校园活动，丰富你的大学生活</p>

        <!-- 搜索框 -->
        <div class="search-box">
            <form method="GET" class="search-form">
                <input type="text" name="search" class="search-input" placeholder="搜索活动名称或描述..." value="<?php echo htmlspecialchars($search); ?>">
                <select name="college" class="search-select">
                    <option value="">全部学院</option>
                    <?php foreach ($colleges as $col): ?>
                        <option value="<?php echo htmlspecialchars($col['college']); ?>" <?php echo $college == $col['college'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($col['college']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="search-btn">搜索</button>
            </form>
        </div>
    </div>

    <!-- 内容 -->
    <div class="content">
        <div style="margin-bottom: 20px; color: #666;">
            <p>共找到 <strong><?php echo count($activities); ?></strong> 个活动</p>
        </div>

        <div class="activities-grid">
            <?php if (!empty($activities)): ?>
                <?php foreach ($activities as $activity): ?>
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

                        <div class="btn-group">
                            <a href="activity_detail.php?id=<?php echo $activity['id']; ?>" class="btn btn-primary">查看详情</a>
                            <?php if ($canEnroll): ?>
                                <a href="enroll.php?activity_id=<?php echo $activity['id']; ?>" class="btn btn-success">立即报名</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📭</div>
                    <h2 style="margin-bottom: 15px; color: #333;">暂无活动</h2>
                    <p style="margin-bottom: 20px; color: #666;">暂时没有可参加的活动</p>
                    <a href="dashboard.php" class="btn btn-primary" style="display: inline-block; width: auto; padding: 12px 30px;">返回仪表板</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>