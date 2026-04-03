# 部署文档

## 一、环境要求

### 后端
- PHP 7.4+（需启用扩展：PDO、PDO_SQLite、SQLite、JSON、mbstring、curl、openssl）
- Web 服务器：Nginx 或 Apache
- 可选：Composer（若使用依赖包）

### 前端
- Node.js 16+
- npm 或 pnpm

---

## 二、Docker 部署（推荐）

### 1. 克隆项目并配置

```bash
git clone <repo-url>
cd label-00925
cp .env.example .env
```

### 2. 编辑 .env

```bash
# 必改：生产环境 JWT 密钥
JWT_SECRET=<随机生成 32+ 位字符串>

# 可选：微信支付
WECHAT_NOTIFY_URL=https://你的域名/api/wechat/notify
WECHAT_PAY_MOCK=0   # 生产务必关闭 Mock

# 可选：订单超时
ORDER_TIMEOUT_HOURS=2
```

### 3. 启动

```bash
docker-compose up -d --build
```

### 4. 访问

- 管理后台：http://服务器IP:8081
- H5 活动页：http://服务器IP:8081/h5/活动slug

---

## 三、手动部署

### 1. 后端

#### 1.1 配置 Nginx

将 `backend/public` 设为网站根目录，并配置 URL 重写：

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /path/to/label-00925/backend/public;

    index index.php;
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

#### 1.2 配置 PHP

确保 `php.ini` 中启用：
- `extension=pdo_sqlite`
- `extension=sqlite3`
- `extension=json`
- `extension=mbstring`
- `extension=curl`

#### 1.3 创建数据库目录

```bash
mkdir -p backend/storage
chmod 755 backend/storage
```

首次访问 API 时，数据库将自动初始化。

### 2. 前端

```bash
cd frontend-admin
npm install
npm run build
```

将 `dist/` 内容部署到 Web 服务器，或与后端同域通过 Nginx 提供静态资源。

### 3. 生产环境反向代理示例

```nginx
server {
    listen 80;
    server_name your-domain.com;

    # 前端静态
    location / {
        root /path/to/frontend-admin/dist;
        index index.html;
        try_files $uri $uri/ /index.html;
    }

    # API
    location /api {
        proxy_pass http://127.0.0.1:8080;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

---

## 四、HTTPS 配置（生产推荐）

使用 Let's Encrypt 或云厂商 SSL 证书，在 Nginx 中配置：

```nginx
server {
    listen 443 ssl http2;
    server_name your-domain.com;

    ssl_certificate /path/to/fullchain.pem;
    ssl_certificate_key /path/to/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;

    # ... 同上 location 配置
}
```

---

## 五、定时任务（可选）

如需定期清理超时订单，可添加 Cron（若未在接口中自动处理）：

```cron
# 每 15 分钟执行一次（需自行实现 cleanup 接口或脚本）
*/15 * * * * curl -s http://localhost/api/cron/cleanup 2>/dev/null
```

当前实现：在管理员查看报名列表或用户查看订单时，会自动关闭超时待支付订单，无需单独 Cron。

---

## 六、密码重置邮件

- **log 模式**（默认）：邮件内容写入 `backend/storage/logs/mail_YYYY-MM-DD.log`，便于本地调试。
- **mail 模式**：设置 `MAIL_DRIVER=mail`，使用 PHP `mail()` 发送，需服务器配置好 sendmail/postfix。

---

## 七、常见问题

### 1. 数据库初始化失败
确保 `backend/storage` 目录可写，且 PHP 有 SQLite 扩展。

### 2. 跨域问题
在 `.env` 中设置 `CORS_ORIGINS` 为实际前端域名，或用 Nginx 反向代理到同域。

### 3. 微信支付回调收不到
- 确保 `WECHAT_NOTIFY_URL` 为公网可访问的 HTTPS 地址
- 微信要求回调地址为 HTTPS

### 4. 502 Bad Gateway
检查 PHP-FPM 是否正常运行，及 `fastcgi_pass` 配置是否正确。
