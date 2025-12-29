USE campus_activity1;

-- 插入测试用户 (密码都是: 123456)
INSERT INTO users (username, password, real_name, student_id, college, role) VALUES
                                                                                 ('admin', '123456', '系统管理员', '20210001', '计算机学院', 'admin'),
                                                                                 ('student1', 'student1hxy', '张三', '20210002', '计算机学院', 'student'),
                                                                                 ('student2', 'student2hxy', '李四', '20210003', '软件学院', 'student'),
                                                                                 ('teacher1', 'teacher1hxy', '王老师', 'T001', '计算机学院', 'teacher');

-- 插入测试活动
INSERT INTO activities (title, description, location, activity_date, organizer_id, college, max_participants, status) VALUES
                                                                                                                          ('校园编程大赛', '年度校园编程比赛，欢迎各学院同学参加', '计算机学院报告厅', '2024-12-20', 1, '计算机学院', 50, 'published'),
                                                                                                                          ('学术讲座：人工智能前沿', '邀请业界专家讲解AI最新发展', '图书馆报告厅', '2024-12-15', 4, '计算机学院', 200, 'published'),
                                                                                                                          ('篮球友谊赛', '软件学院 vs 计算机学院', '体育馆', '2024-12-10', 1, '软件学院', 30, 'ongoing'),
                                                                                                                          ('志愿者招募', '社区服务志愿者招募', '学生活动中心', '2024-12-25', 4, '人文学院', 100, 'published');

-- 插入测试报名数据
INSERT INTO enrollments (activity_id, user_id, status) VALUES
                                                           (1, 2, 'confirmed'),
                                                           (1, 3, 'confirmed'),
                                                           (2, 2, 'pending'),
                                                           (2, 3, 'confirmed'),
                                                           (3, 2, 'attended');