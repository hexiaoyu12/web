<?php
// 数据库配置
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'campus_activity1');
define('DB_USER', 'root');
define('DB_PASS', 'rootroot');
define('DB_CHARSET', 'utf8mb4');

// 创建数据库连接
function getDBConnection() {
    static $conn = null;

    if ($conn === null) {
        try {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

            if ($conn->connect_error) {
                throw new Exception("数据库连接失败: " . $conn->connect_error);
            }

            $conn->set_charset(DB_CHARSET);

        } catch (Exception $e) {
            die($e->getMessage());
        }
    }

    return $conn;
}

// 安全的SQL查询
function db_query($sql, $params = [], $types = '') {
    $conn = getDBConnection();

    if (empty($params)) {
        $result = $conn->query($sql);
        if (!$result) {
            throw new Exception("查询失败: " . $conn->error);
        }
        return $result;
    }

    // 预处理查询
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("SQL预处理失败: " . $conn->error);
    }

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    return $stmt;
}

// 获取单行结果 - 兼容版本
function db_fetch_one($sql, $params = [], $types = '') {
    $conn = getDBConnection();

    if (empty($params)) {
        // 简单查询
        $result = $conn->query($sql);
        if (!$result) {
            throw new Exception("查询失败: " . $conn->error);
        }
        return $result->fetch_assoc();
    }

    // 预处理查询
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("SQL预处理失败: " . $conn->error);
    }

    $stmt->bind_param($types, ...$params);
    $stmt->execute();

    // 兼容性方法：使用 bind_result
    $result = $stmt->get_result();
    if ($result) {
        // 如果 get_result() 可用
        return $result->fetch_assoc();
    } else {
        // 如果 get_result() 不可用，使用传统方法
        $meta = $stmt->result_metadata();
        if (!$meta) {
            // 没有结果集（如 INSERT, UPDATE）
            return true;
        }

        $fields = [];
        $data = [];

        while ($field = $meta->fetch_field()) {
            $fields[] = &$data[$field->name];
        }

        call_user_func_array([$stmt, 'bind_result'], $fields);

        if ($stmt->fetch()) {
            $row = [];
            foreach ($data as $key => $val) {
                $row[$key] = $val;
            }
            return $row;
        }

        return null;
    }
}

// 获取所有结果 - 兼容版本
function db_fetch_all($sql, $params = [], $types = '') {
    $conn = getDBConnection();

    if (empty($params)) {
        // 简单查询
        $result = $conn->query($sql);
        if (!$result) {
            throw new Exception("查询失败: " . $conn->error);
        }

        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    }

    // 预处理查询
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("SQL预处理失败: " . $conn->error);
    }

    $stmt->bind_param($types, ...$params);
    $stmt->execute();

    // 兼容性方法
    $result = $stmt->get_result();
    if ($result) {
        // 如果 get_result() 可用
        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        return $rows;
    } else {
        // 如果 get_result() 不可用，使用传统方法
        $meta = $stmt->result_metadata();
        if (!$meta) {
            // 没有结果集
            return true;
        }

        $fields = [];
        $data = [];

        while ($field = $meta->fetch_field()) {
            $fields[] = &$data[$field->name];
        }

        call_user_func_array([$stmt, 'bind_result'], $fields);

        $rows = [];
        while ($stmt->fetch()) {
            $row = [];
            foreach ($data as $key => $val) {
                $row[$key] = $val;
            }
            $rows[] = $row;
        }

        return $rows;
    }
}

// 简化版本（推荐使用这个）
function db_simple_fetch_all($sql) {
    $conn = getDBConnection();
    $result = $conn->query($sql);

    if (!$result) {
        throw new Exception("查询失败: " . $conn->error);
    }

    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }

    return $rows;
}

function db_simple_fetch_one($sql) {
    $conn = getDBConnection();
    $result = $conn->query($sql);

    if (!$result) {
        throw new Exception("查询失败: " . $conn->error);
    }

    return $result->fetch_assoc();
}

// 执行SQL（用于INSERT, UPDATE, DELETE）
function db_execute($sql) {
    $conn = getDBConnection();
    $result = $conn->query($sql);

    if (!$result) {
        throw new Exception("执行失败: " . $conn->error);
    }

    return $result;
}

// 插入数据并返回ID
function db_insert($sql, $params = [], $types = '') {
    $conn = getDBConnection();

    if (empty($params)) {
        // 简单插入
        $result = $conn->query($sql);
        if (!$result) {
            throw new Exception("插入失败: " . $conn->error);
        }
        return $conn->insert_id;
    }

    // 预处理插入
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("SQL预处理失败: " . $conn->error);
    }

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    return $stmt->insert_id;
}

// 检查mysqlnd是否可用
function is_mysqlnd_available() {
    static $available = null;

    if ($available === null) {
        $available = function_exists('mysqli_fetch_all');
    }

    return $available;
}
?>