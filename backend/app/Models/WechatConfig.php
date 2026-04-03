<?php
// -*- coding: utf-8 -*-
/**
 * 微信配置模型
 */

namespace App\Models;

use App\Helpers\Crypto;

class WechatConfig extends BaseModel
{
    protected static string $table = 'wechat_config';

    /** 需要二次加密存储的敏感字段 */
    private const ENCRYPTED_FIELDS = ['app_secret', 'api_key', 'api_v3_key', 'cert_pem', 'key_pem'];
    
    /**
     * 获取配置
     */
    public function getConfig(): ?array
    {
        $config = $this->find(1);
        
        if ($config) {
            // 隐藏敏感信息
            unset($config['cert_pem'], $config['key_pem']);
            
            // 部分隐藏密钥
            if (!empty($config['app_secret'])) {
                $config['app_secret_masked'] = $this->maskString($config['app_secret']);
            }
            if (!empty($config['api_key'])) {
                $config['api_key_masked'] = $this->maskString($config['api_key']);
            }
            if (!empty($config['api_v3_key'])) {
                $config['api_v3_key_masked'] = $this->maskString($config['api_v3_key']);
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
            foreach (['app_secret', 'api_key', 'api_v3_key'] as $field) {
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

    /**
     * 保存证书
     */
    public function saveCert(string $certPem, string $keyPem): bool
    {
        return $this->saveConfig([
            'cert_pem' => $certPem,
            'key_pem' => $keyPem,
        ]);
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
     * 检查配置是否完整
     */
    public function isConfigured(): bool
    {
        $config = $this->getFullConfig();
        
        if (!$config) {
            return false;
        }
        
        return !empty($config['app_id']) 
            && !empty($config['mch_id']) 
            && !empty($config['api_key']);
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
