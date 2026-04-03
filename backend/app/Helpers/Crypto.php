<?php
// -*- coding: utf-8 -*-
/**
 * 对称加密辅助类（AES-256-CBC）
 * 用于对数据库中敏感配置字段进行二次加密
 *
 * 使用方式：
 *   $enc = Crypto::encrypt('my_secret');   // 存入数据库
 *   $raw = Crypto::decrypt($enc);          // 从数据库读出后还原
 *
 * 加密密钥优先取 APP_ENCRYPT_KEY 环境变量，
 * 未配置时回退使用 JWT_SECRET（长度不足则自动 hash 填充）。
 */

namespace App\Helpers;

class Crypto
{
    private const CIPHER = 'AES-256-CBC';
    private const PREFIX = 'enc:';

    private static function key(): string
    {
        $raw = getenv('APP_ENCRYPT_KEY') ?: (defined('JWT_SECRET') ? JWT_SECRET : '');
        return substr(hash('sha256', $raw), 0, 32);
    }

    /**
     * 加密字符串，返回 "enc:<base64>" 格式；空值直接返回
     */
    public static function encrypt(string $plaintext): string
    {
        if ($plaintext === '') {
            return '';
        }
        $iv = random_bytes(16);
        $encrypted = openssl_encrypt($plaintext, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv);
        return self::PREFIX . base64_encode($iv . $encrypted);
    }

    /**
     * 解密 "enc:<base64>" 格式，非加密值原样返回
     */
    public static function decrypt(string $value): string
    {
        if ($value === '' || strpos($value, self::PREFIX) !== 0) {
            return $value; // 兼容旧明文数据
        }
        $raw = base64_decode(substr($value, strlen(self::PREFIX)));
        if ($raw === false || strlen($raw) < 17) {
            return $value;
        }
        $iv = substr($raw, 0, 16);
        $ciphertext = substr($raw, 16);
        $result = openssl_decrypt($ciphertext, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv);
        return $result !== false ? $result : $value;
    }

    /**
     * 判断字符串是否已加密
     */
    public static function isEncrypted(string $value): bool
    {
        return strpos($value, self::PREFIX) === 0;
    }
}
