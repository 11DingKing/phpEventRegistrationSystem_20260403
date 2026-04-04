<?php
// -*- coding: utf-8 -*-
/**
 * 邮件配置模型
 */

namespace App\Models;

use App\Helpers\Crypto;

class MailConfig extends BaseModel
{
    protected static string $table = 'mail_config';

    /** 需要二次加密存储的敏感字段 */
    private const ENCRYPTED_FIELDS = ['smtp_password', 'smtp_username'];
    
    /**
     * 获取配置
     */
    public function getConfig(): ?array
    {
        $config = $this->find(1);
        
        if ($config) {
            // 部分隐藏密码
            if (!empty($config['smtp_password'])) {
                $config['smtp_password_masked'] = $this->maskString($config['smtp_password']);
            }
            if (!empty($config['smtp_username'])) {
                $config['smtp_username_masked'] = $this->maskString($config['smtp_username']);
            }
        }
        
        return $config;
    }
    
    /**
     * 获取完整配置（解密敏感字段后返回）
     */
    public function getFullConfig(): ?array
    {
        $row = $this->find(1);
        if (!$row) {
            return null;
        }
        return $this->decryptFields($row);
    }

    /**
     * 保存配置（加密敏感字段后写入）
     */
    public function saveConfig(array $data): bool
    {
        $existing = $this->find(1);
        $data['updated_at'] = date('Y-m-d H:i:s');

        if ($existing) {
            // 若空值字段原本有值，保留原值
            foreach (['smtp_password', 'smtp_username'] as $field) {
                if (empty($data[$field]) && !empty($existing[$field])) {
                    unset($data[$field]);
                }
            }
            return $this->update(1, $this->encryptFields($data));
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            return $this->create($this->encryptFields($data)) > 0;
        }
    }

    /** 对敏感字段加密 */
    private function encryptFields(array $data): array
    {
        foreach (self::ENCRYPTED_FIELDS as $field) {
            if (isset($data[$field]) && $data[$field] !== '' && !Crypto::isEncrypted($data[$field])) {
                $data[$field] = Crypto::encrypt($data[$field]);
            }
        }
        return $data;
    }

    /** 对敏感字段解密 */
    private function decryptFields(array $row): array
    {
        foreach (self::ENCRYPTED_FIELDS as $field) {
            if (!empty($row[$field])) {
                $row[$field] = Crypto::decrypt($row[$field]);
            }
        }
        return $row;
    }
    
    /**
     * 检查是否配置了 SMTP
     */
    public function isConfigured(): bool
    {
        $config = $this->getFullConfig();
        
        if (!$config) {
            return false;
        }
        
        return !empty($config['smtp_host']) 
            && !empty($config['smtp_port']);
    }
    
    /**
     * 部分隐藏字符串
     */
    private function maskString(string $str): string
    {
        $length = strlen($str);
        if ($length <= 8) {
            return str_repeat('*', $length);
        }
        
        return substr($str, 0, 4) . str_repeat('*', $length - 8) . substr($str, -4);
    }
}
