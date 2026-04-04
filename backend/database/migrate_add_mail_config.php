<?php
// -*- coding: utf-8 -*-
/**
 * 数据库迁移脚本：添加邮件配置表
 * 运行方式：php database/migrate_add_mail_config.php
 */

require_once __DIR__ . '/../config/config.php';

use App\Models\MailConfig;

echo "开始数据库迁移...\n";

try {
    $db = new PDO('sqlite:' . DB_PATH);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 检查 mail_config 表是否存在
    $stmt = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='mail_config'");
    $tableExists = $stmt->fetch() !== false;
    
    if ($tableExists) {
        echo "mail_config 表已存在，跳过创建\n";
    } else {
        // 创建 mail_config 表
        $sql = "
        CREATE TABLE mail_config (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            mail_driver VARCHAR(20) DEFAULT 'log',
            smtp_host VARCHAR(255),
            smtp_port INTEGER DEFAULT 25,
            smtp_username VARCHAR(255),
            smtp_password VARCHAR(255),
            smtp_encryption VARCHAR(20),
            mail_from_address VARCHAR(255),
            mail_from_name VARCHAR(100),
            status INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
        ";
        $db->exec($sql);
        echo "✓ mail_config 表创建成功\n";
        
        // 插入默认配置
        $sql = "INSERT INTO mail_config (mail_driver, status) VALUES ('log', 1)";
        $db->exec($sql);
        echo "✓ 默认配置插入成功\n";
    }
    
    // 检查是否需要添加新字段（用于未来升级）
    $stmt = $db->query("PRAGMA table_info(mail_config)");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN, 1);
    
    echo "\n当前 mail_config 表字段：\n";
    foreach ($columns as $col) {
        echo "  - {$col}\n";
    }
    
    echo "\n✓ 数据库迁移完成！\n";
    
} catch (PDOException $e) {
    echo "✗ 数据库迁移失败: " . $e->getMessage() . "\n";
    exit(1);
}
