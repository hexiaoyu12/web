-- 创建数据库
CREATE DATABASE IF NOT EXISTS campus_activity1 DEFAULT CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE campus_activity1;

-- 用户表
CREATE TABLE IF NOT EXISTS users (
                                     id INT AUTO_INCREMENT PRIMARY KEY,
                                     username VARCHAR(50) NOT NULL UNIQUE,
                                     password VARCHAR(255) NOT NULL,
                                     real_name VARCHAR(50) NOT NULL,
                                     student_id VARCHAR(20),
                                     college VARCHAR(50),
                                     email VARCHAR(100),
                                     phone VARCHAR(20),
                                     role ENUM('student', 'teacher', 'admin') DEFAULT 'student',
                                     status TINYINT DEFAULT 1,
                                     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                                     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 活动表（先创建，后面再加外键）
CREATE TABLE IF NOT EXISTS activities (
                                          id INT AUTO_INCREMENT PRIMARY KEY,
                                          title VARCHAR(200) NOT NULL,
                                          description TEXT,
                                          cover_image VARCHAR(255),
                                          location VARCHAR(200),
                                          activity_date DATE NOT NULL,
                                          start_time TIME,
                                          end_time TIME,
                                          organizer_id INT NOT NULL,
                                          college VARCHAR(50),
                                          max_participants INT DEFAULT 100,
                                          current_participants INT DEFAULT 0,
                                          status ENUM('draft', 'published', 'ongoing', 'finished', 'cancelled') DEFAULT 'draft',
                                          registration_start DATETIME NULL,
                                          registration_end DATETIME NULL,
                                          created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                                          updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 报名表
CREATE TABLE IF NOT EXISTS enrollments (
                                           id INT AUTO_INCREMENT PRIMARY KEY,
                                           activity_id INT NOT NULL,
                                           user_id INT NOT NULL,
                                           enrollment_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                                           status ENUM('pending', 'confirmed', 'attended', 'cancelled') DEFAULT 'pending',
                                           check_in_time TIMESTAMP NULL,
                                           notes VARCHAR(500),
                                           created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                                           updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                                           UNIQUE KEY uk_activity_user (activity_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 通知表
CREATE TABLE IF NOT EXISTS notifications (
                                             id INT AUTO_INCREMENT PRIMARY KEY,
                                             user_id INT NOT NULL,
                                             title VARCHAR(200) NOT NULL,
                                             content TEXT,
                                             type ENUM('system', 'activity', 'enrollment') DEFAULT 'system',
                                             related_id INT,
                                             is_read TINYINT DEFAULT 0,
                                             created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 添加外键约束（在所有表创建完成后）
ALTER TABLE activities
    ADD CONSTRAINT fk_activities_organizer
        FOREIGN KEY (organizer_id) REFERENCES users(id)
            ON DELETE CASCADE;

ALTER TABLE enrollments
    ADD CONSTRAINT fk_enrollments_activity
        FOREIGN KEY (activity_id) REFERENCES activities(id)
            ON DELETE CASCADE;

ALTER TABLE enrollments
    ADD CONSTRAINT fk_enrollments_user
        FOREIGN KEY (user_id) REFERENCES users(id)
            ON DELETE CASCADE;

ALTER TABLE notifications
    ADD CONSTRAINT fk_notifications_user
        FOREIGN KEY (user_id) REFERENCES users(id)
            ON DELETE CASCADE;