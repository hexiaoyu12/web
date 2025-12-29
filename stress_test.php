<?php
// stress_test.php - 简单压力测试
$url = "http://localhost/api/enrollments.php";
$activityId = 1; // 测试活动ID
$concurrent = 50; // 并发数

// 创建测试用户
function createTestUsers($count) {
    $conn = new mysqli('localhost', 'root', 'rootroot', 'campus_activity1');

    for ($i = 1; $i <= $count; $i++) {
        $username = "test_user_{$i}";
        $password = password_hash('123456', PASSWORD_DEFAULT);

        $conn->query("INSERT IGNORE INTO users (username, password, real_name, role) 
                      VALUES ('{$username}', '{$password}', '测试用户{$i}', 'student')");
    }
}

// 并发测试报名
function testConcurrentEnrollment($url, $activityId, $concurrent) {
    $mh = curl_multi_init();
    $handles = [];

    for ($i = 1; $i <= $concurrent; $i++) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
            'activity_id' => $activityId,
            'user_id' => $i + 100 // 测试用户ID
        ]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode("test_user_{$i}:123456")
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        curl_multi_add_handle($mh, $ch);
        $handles[] = $ch;
    }

    // 执行并发请求
    $running = null;
    do {
        curl_multi_exec($mh, $running);
    } while ($running);

    // 处理结果
    $success = 0;
    $failed = 0;

    foreach ($handles as $ch) {
        $result = curl_multi_getcontent($ch);
        $data = json_decode($result, true);

        if ($data['success']) {
            $success++;
        } else {
            $failed++;
        }

        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }

    curl_multi_close($mh);

    echo "测试结果：\n";
    echo "成功：{$success}\n";
    echo "失败：{$failed}\n";
    echo "成功率：" . round(($success / $concurrent) * 100, 2) . "%\n";
}

// 运行测试
createTestUsers(100);
testConcurrentEnrollment($url, $activityId, $concurrent);
?>