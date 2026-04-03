<?php
// -*- coding: utf-8 -*-
/**
 * 数据库连接类
 */

class Database
{
    private static ?PDO $instance = null;

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $dbPath = DB_PATH;
            $dbDir = dirname($dbPath);
            
            // 确保数据库目录存在
            if (!is_dir($dbDir)) {
                mkdir($dbDir, 0755, true);
            }
            
            try {
                self::$instance = new PDO(
                    "sqlite:{$dbPath}",
                    null,
                    null,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]
                );
                
                // 启用外键约束
                self::$instance->exec('PRAGMA foreign_keys = ON');
                
                // 数据库已在 Docker 构建时初始化，这里只做检查
                // 如果表不存在（本地开发时），则初始化
                $result = self::$instance->query("SELECT name FROM sqlite_master WHERE type='table' AND name='admins'");
                if (!$result->fetch()) {
                    self::initDatabase();
                }
                self::ensureMigrations();
            } catch (PDOException $e) {
                throw new RuntimeException('数据库连接失败: ' . $e->getMessage());
            }
        }
        
        return self::$instance;
    }
    
    /** 确保迁移表存在（用于已有数据库升级） */
    private static function ensureMigrations(): void
    {
        // password_reset_tokens
        $result = self::$instance->query("SELECT name FROM sqlite_master WHERE type='table' AND name='password_reset_tokens'");
        if (!$result->fetch()) {
            self::$instance->exec("CREATE TABLE password_reset_tokens (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                admin_id INTEGER NOT NULL,
                token VARCHAR(64) NOT NULL UNIQUE,
                expires_at DATETIME NOT NULL,
                used INTEGER DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (admin_id) REFERENCES admins(id)
            )");
            self::$instance->exec("CREATE INDEX idx_password_reset_tokens_token ON password_reset_tokens(token)");
            self::$instance->exec("CREATE INDEX idx_password_reset_tokens_expires ON password_reset_tokens(expires_at)");
        }
        // login_logs（登录 500 常见原因：表不存在）
        $result = self::$instance->query("SELECT name FROM sqlite_master WHERE type='table' AND name='login_logs'");
        if (!$result->fetch()) {
            self::$instance->exec("CREATE TABLE login_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                admin_id INTEGER NOT NULL,
                ip_address VARCHAR(45),
                user_agent TEXT,
                device_info VARCHAR(255),
                login_status INTEGER DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
            )");
            self::$instance->exec("CREATE INDEX idx_login_logs_admin_id ON login_logs(admin_id)");
            self::$instance->exec("CREATE INDEX idx_login_logs_created_at ON login_logs(created_at)");
        }
    }

    private static function initDatabase(): void
    {
        $initSqlPath = dirname(__DIR__) . '/database/init.sql';
        
        if (file_exists($initSqlPath)) {
            $sql = file_get_contents($initSqlPath);
            
            // 使用更智能的SQL分割方法，避免分割字符串中的分号
            $statements = self::splitSqlStatements($sql);
            
            foreach ($statements as $statement) {
                $statement = trim($statement);
                if (!empty($statement) && strpos($statement, '--') !== 0) {
                    try {
                        self::$instance->exec($statement);
                    } catch (PDOException $e) {
                        // 忽略某些错误（如表已存在）
                        if (strpos($e->getMessage(), 'already exists') === false) {
                            error_log("SQL执行错误: " . $e->getMessage() . " | SQL: " . substr($statement, 0, 100));
                        }
                    }
                }
            }
        }
    }
    
    /**
     * 智能分割SQL语句，正确处理字符串中的分号
     */
    private static function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $currentStatement = '';
        $inString = false;
        $stringChar = '';
        $length = strlen($sql);
        
        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $prevChar = $i > 0 ? $sql[$i - 1] : '';
            
            // 检查是否进入或退出字符串
            if (($char === "'" || $char === '"') && $prevChar !== '\\') {
                if (!$inString) {
                    $inString = true;
                    $stringChar = $char;
                } elseif ($char === $stringChar) {
                    $inString = false;
                    $stringChar = '';
                }
            }
            
            // 如果是分号且不在字符串中，则为语句结束
            if ($char === ';' && !$inString) {
                $statement = trim($currentStatement);
                if (!empty($statement)) {
                    $statements[] = $statement;
                }
                $currentStatement = '';
            } else {
                $currentStatement .= $char;
            }
        }
        
        // 添加最后一个语句（如果有）
        $statement = trim($currentStatement);
        if (!empty($statement)) {
            $statements[] = $statement;
        }
        
        return $statements;
    }
    
    public static function beginTransaction(): void
    {
        self::getInstance()->beginTransaction();
    }
    
    public static function commit(): void
    {
        self::getInstance()->commit();
    }
    
    public static function rollBack(): void
    {
        self::getInstance()->rollBack();
    }
}
