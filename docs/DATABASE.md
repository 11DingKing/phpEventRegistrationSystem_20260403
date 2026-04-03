# 数据库结构说明

系统使用 **SQLite**，数据库文件位于 `backend/storage/database.sqlite`。初始化脚本：`backend/database/init.sql`。

---

## 表清单

| 表名 | 说明 |
|------|------|
| admins | 管理员账号 |
| password_reset_tokens | 密码重置令牌 |
| login_logs | 登录日志 |
| activities | 活动 |
| activity_banners | 活动轮播图 |
| packages | 套餐 |
| form_fields | 表单字段 |
| registrations | 报名记录 |
| wechat_config | 微信配置 |
| system_config | 系统配置 |
| uploads | 文件上传记录 |

---

## 表结构详情

### admins（管理员）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INTEGER | 主键 |
| username | VARCHAR(50) | 登录用户名，唯一 |
| password | VARCHAR(255) | 密码（bcrypt 加密） |
| email | VARCHAR(100) | 邮箱 |
| real_name | VARCHAR(50) | 姓名 |
| role | VARCHAR(20) | 角色：superadmin/admin/operator |
| status | INTEGER | 状态：1 正常，0 禁用 |
| last_login_at | DATETIME | 最后登录时间 |
| created_at | DATETIME | 创建时间 |
| updated_at | DATETIME | 更新时间 |

### password_reset_tokens（密码重置令牌）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INTEGER | 主键 |
| admin_id | INTEGER | 关联管理员 |
| token | VARCHAR(64) | 重置令牌，唯一 |
| expires_at | DATETIME | 过期时间 |
| used | INTEGER | 是否已使用：0 未用，1 已用 |
| created_at | DATETIME | 创建时间 |

### login_logs（登录日志）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INTEGER | 主键 |
| admin_id | INTEGER | 管理员 ID |
| ip_address | VARCHAR(45) | IP 地址 |
| user_agent | TEXT | 浏览器标识 |
| device_info | VARCHAR(255) | 设备信息 |
| login_status | INTEGER | 登录结果：1 成功，0 失败 |
| created_at | DATETIME | 登录时间 |

### activities（活动）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INTEGER | 主键 |
| title | VARCHAR(200) | 活动标题 |
| slug | VARCHAR(100) | URL 标识，唯一 |
| description | TEXT | 简介 |
| content | TEXT | 富文本内容 |
| cover_image | VARCHAR(500) | 封面图 |
| share_title | VARCHAR(200) | 分享标题 |
| share_desc | VARCHAR(500) | 分享描述 |
| share_image | VARCHAR(500) | 分享图 |
| status | INTEGER | 0 草稿，1 已发布 |
| start_time | DATETIME | 开始时间 |
| end_time | DATETIME | 结束时间 |
| view_count | INTEGER | 浏览量 |
| created_by | INTEGER | 创建人 |
| created_at | DATETIME | 创建时间 |
| updated_at | DATETIME | 更新时间 |

### activity_banners（活动轮播图）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INTEGER | 主键 |
| activity_id | INTEGER | 活动 ID |
| image_url | VARCHAR(500) | 图片 URL |
| link_url | VARCHAR(500) | 链接 |
| sort_order | INTEGER | 排序 |
| status | INTEGER | 1 启用 |
| created_at | DATETIME | 创建时间 |

### packages（套餐）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INTEGER | 主键 |
| activity_id | INTEGER | 活动 ID |
| name | VARCHAR(100) | 套餐名称 |
| description | TEXT | 描述 |
| payment_type | VARCHAR(20) | free/fixed/custom |
| fixed_amount | DECIMAL(10,2) | 固定金额 |
| min_amount | DECIMAL(10,2) | 最小金额（自定义） |
| max_amount | DECIMAL(10,2) | 最大金额（自定义） |
| stock | INTEGER | 库存，-1 不限 |
| sold_count | INTEGER | 已售数量 |
| sort_order | INTEGER | 排序 |
| status | INTEGER | 1 启用 |
| created_at | DATETIME | 创建时间 |
| updated_at | DATETIME | 更新时间 |

### form_fields（表单字段）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INTEGER | 主键 |
| package_id | INTEGER | 套餐 ID |
| field_name | VARCHAR(50) | 字段名 |
| field_label | VARCHAR(100) | 显示标签 |
| field_type | VARCHAR(30) | 类型：text/email/phone/number/select/radio/date 等 |
| field_options | TEXT | 选项（JSON） |
| validation_rules | TEXT | 校验规则（JSON） |
| placeholder | VARCHAR(200) | 占位符 |
| default_value | VARCHAR(500) | 默认值 |
| is_required | INTEGER | 是否必填 |
| sort_order | INTEGER | 排序 |
| created_at | DATETIME | 创建时间 |

### registrations（报名记录）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INTEGER | 主键 |
| activity_id | INTEGER | 活动 ID |
| package_id | INTEGER | 套餐 ID |
| order_no | VARCHAR(32) | 订单号，唯一 |
| form_data | TEXT | 表单数据（JSON） |
| amount | DECIMAL(10,2) | 金额 |
| payment_status | VARCHAR(20) | pending/paid/cancelled/refunded/closed |
| wechat_transaction_id | VARCHAR(64) | 微信交易号 |
| wechat_openid | VARCHAR(128) | 微信 openid |
| paid_at | DATETIME | 支付时间 |
| refund_amount | DECIMAL(10,2) | 退款金额 |
| refund_at | DATETIME | 退款时间 |
| refund_reason | VARCHAR(500) | 退款原因 |
| ip_address | VARCHAR(45) | IP |
| user_agent | TEXT | 浏览器 |
| created_at | DATETIME | 报名时间 |
| updated_at | DATETIME | 更新时间 |

### wechat_config（微信配置）

| 字段 | 类型 | 说明 |
|------|------|------|
| id | INTEGER | 主键 |
| app_id | VARCHAR(50) | 公众号 AppID |
| app_secret | VARCHAR(100) | AppSecret |
| mch_id | VARCHAR(50) | 商户号 |
| api_key | VARCHAR(100) | API 密钥 |
| api_v3_key | VARCHAR(100) | APIv3 密钥 |
| cert_pem | TEXT | 证书 |
| key_pem | TEXT | 私钥 |
| notify_url | VARCHAR(500) | 支付回调 URL |
| status | INTEGER | 0 禁用，1 启用 |
| created_at | DATETIME | 创建时间 |
| updated_at | DATETIME | 更新时间 |

---

## 索引

主要索引已包含在 `init.sql` 中，例如：
- `idx_login_logs_admin_id`, `idx_login_logs_created_at`
- `idx_activities_status`, `idx_activities_slug`
- `idx_registrations_order_no`, `idx_registrations_payment_status`
- 等

---

## 升级已有数据库

若项目已有数据库且缺少新表（如 `password_reset_tokens`），首次访问 API 时会自动创建。也可手动执行：

```sql
CREATE TABLE IF NOT EXISTS password_reset_tokens (...);
```

详见 `backend/config/database.php` 中的 `ensureMigrations()` 逻辑。
