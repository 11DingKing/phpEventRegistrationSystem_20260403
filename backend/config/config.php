<?php
// -*- coding: utf-8 -*-
/**
 * 系统配置文件
 */

// 环境配置
define('APP_ENV', getenv('APP_ENV') ?: 'development');
define('APP_DEBUG', APP_ENV === 'development');

// 数据库配置
define('DB_PATH', getenv('DB_PATH') ?: dirname(__DIR__) . '/storage/database.sqlite');

// JWT配置
define('JWT_SECRET', getenv('JWT_SECRET') ?: 'your-secret-key-change-in-production');

// 敏感字段加密密钥（用于 wechat_config 等表的二次加密）
// 建议单独配置，与 JWT_SECRET 分离；未配置时回退使用 JWT_SECRET 派生
define('APP_ENCRYPT_KEY', getenv('APP_ENCRYPT_KEY') ?: '');
define('JWT_EXPIRE', 86400 * 7); // 7天

// 上传配置
define('UPLOAD_PATH', dirname(__DIR__) . '/storage/uploads/');
define('UPLOAD_MAX_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx']);
define('UPLOAD_BASE_URL', getenv('UPLOAD_BASE_URL') ?: '');

// API配置
define('API_PREFIX', '/api');
define('CORS_ORIGINS', getenv('CORS_ORIGINS') ?: '*');

// 微信支付配置（从数据库读取）
define('WECHAT_NOTIFY_URL', getenv('WECHAT_NOTIFY_URL') ?: '');

// 微信支付 Mock 模式（开发环境无需真实配置即可完成支付闭环，设为 1 或 true 开启）
define('WECHAT_PAY_MOCK', filter_var(getenv('WECHAT_PAY_MOCK') ?: '0', FILTER_VALIDATE_BOOLEAN));

// 分页配置
define('PAGE_SIZE', 20);
define('MAX_PAGE_SIZE', 100);

// 订单超时（小时），待支付订单超时后自动关闭
define('ORDER_TIMEOUT_HOURS', (int)(getenv('ORDER_TIMEOUT_HOURS') ?: 2));

// 时区配置
date_default_timezone_set('Asia/Shanghai');

// 错误报告
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

// 设置UTF-8编码
mb_internal_encoding('UTF-8');
