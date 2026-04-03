# 后端 PHP API Dockerfile
FROM php:7.4-fpm-alpine

# 设置环境变量
ENV LANG=C.UTF-8
ENV LC_ALL=C.UTF-8

# 安装依赖
RUN apk add --no-cache \
    nginx \
    supervisor \
    sqlite \
    sqlite-dev \
    curl-dev \
    libzip-dev \
    && docker-php-ext-install pdo pdo_sqlite curl zip

# 创建目录
RUN mkdir -p /var/www/html /run/nginx /var/log/supervisor

# 复制应用代码
COPY . /var/www/html/

# 设置权限
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

# Nginx 配置
COPY docker/nginx.conf /etc/nginx/nginx.conf

# Supervisor 配置
COPY docker/supervisord.conf /etc/supervisord.conf

# 入口脚本
COPY docker/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

# 暴露端口
EXPOSE 8080

# 启动命令（使用入口脚本初始化数据库并启动服务）
CMD ["/entrypoint.sh"]
