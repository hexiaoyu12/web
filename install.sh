#!/bin/bash
echo "正在安装校园活动系统..."

# 创建数据库
echo "创建数据库..."
mysql -u root -prootroot << EOF
$(cat database/schema.sql)
$(cat database/test_data.sql)
EOF

if [ $? -eq 0 ]; then
    echo "✅ 数据库创建成功！"
else
    echo "❌ 数据库创建失败"
    exit 1
fi

echo "安装完成！"
echo "访问地址：http://localhost/campus-activity-system2"
echo "管理员账号：admin / 123456"
echo "学生账号：student1 / 123456"