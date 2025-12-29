<?php
// 简单的文件缓存（实际项目可用Redis）
class SimpleCache {
    private $cacheDir;
    private $ttl;

    public function __construct($cacheDir = '../cache', $ttl = 300) {
        $this->cacheDir = rtrim($cacheDir, '/') . '/';
        $this->ttl = $ttl;

        if (!file_exists($this->cacheDir)) {
            mkdir($this->cacheDir, 0755, true);
        }
    }

    public function get($key) {
        $file = $this->cacheDir . md5($key);

        if (file_exists($file) && (time() - filemtime($file)) < $this->ttl) {
            return unserialize(file_get_contents($file));
        }

        return null;
    }

    public function set($key, $value) {
        $file = $this->cacheDir . md5($key);
        file_put_contents($file, serialize($value));
    }

    public function delete($key) {
        $file = $this->cacheDir . md5($key);
        if (file_exists($file)) {
            unlink($file);
        }
    }
}

// 使用示例
$cache = new SimpleCache();

// 获取活动列表（带缓存）
function getActivitiesWithCache($page = 1, $limit = 10) {
    global $cache;
    $cacheKey = "activities_page_{$page}_limit_{$limit}";

    $data = $cache->get($cacheKey);

    if ($data === null) {
        // 从数据库查询
        $data = db_fetch_all(
            "SELECT * FROM activities WHERE status = 'published' 
             ORDER BY activity_date DESC LIMIT ? OFFSET ?",
            [$limit, ($page - 1) * $limit],
            'ii'
        );

        $cache->set($cacheKey, $data);
    }

    return $data;
}
?>