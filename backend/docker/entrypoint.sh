#!/bin/sh
# 容器启动入口脚本

# 确保存储目录存在
mkdir -p /var/www/html/storage/cache
mkdir -p /var/www/html/storage/logs
mkdir -p /var/www/html/storage/uploads

# 检查数据库是否需要初始化
DB_PATH="/var/www/html/storage/database.sqlite"
INIT_SQL="/var/www/html/database/init.sql"

if [ ! -f "$DB_PATH" ] || [ ! -s "$DB_PATH" ]; then
    echo "初始化数据库..."
    sqlite3 "$DB_PATH" < "$INIT_SQL"
    echo "数据库初始化完成"
fi

# 设置正确的权限
chown -R www-data:www-data /var/www/html/storage
chmod -R 755 /var/www/html/storage

# 启动 supervisor
exec /usr/bin/supervisord -c /etc/supervisord.conf
