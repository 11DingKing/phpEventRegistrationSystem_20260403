<?php
// -*- coding: utf-8 -*-
/**
 * 登录日志模型
 */

namespace App\Models;

class LoginLog extends BaseModel
{
    protected static string $table = 'login_logs';
    
    /**
     * 记录登录日志
     */
    public function log(int $adminId, bool $success = true): int
    {
        return $this->create([
            'admin_id' => $adminId,
            'ip_address' => $this->getClientIp(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'device_info' => $this->parseDeviceInfo(),
            'login_status' => $success ? 1 : 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
    
    /**
     * 获取客户端IP
     */
    private function getClientIp(): string
    {
        $headers = [
            'HTTP_CF_CONNECTING_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
            'REMOTE_ADDR',
        ];
        
        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ips = explode(',', $_SERVER[$header]);
                return trim($ips[0]);
            }
        }
        
        return '0.0.0.0';
    }
    
    /**
     * 解析设备信息
     */
    private function parseDeviceInfo(): string
    {
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $os = 'Unknown';
        $browser = 'Unknown';
        
        // 检测操作系统
        if (preg_match('/Windows/i', $ua)) {
            $os = 'Windows';
        } elseif (preg_match('/Macintosh|Mac OS/i', $ua)) {
            $os = 'macOS';
        } elseif (preg_match('/Linux/i', $ua)) {
            $os = 'Linux';
        } elseif (preg_match('/iPhone/i', $ua)) {
            $os = 'iOS';
        } elseif (preg_match('/Android/i', $ua)) {
            $os = 'Android';
        }
        
        // 检测浏览器
        if (preg_match('/Chrome/i', $ua)) {
            $browser = 'Chrome';
        } elseif (preg_match('/Firefox/i', $ua)) {
            $browser = 'Firefox';
        } elseif (preg_match('/Safari/i', $ua)) {
            $browser = 'Safari';
        } elseif (preg_match('/Edge/i', $ua)) {
            $browser = 'Edge';
        }
        
        return "{$os} {$browser}";
    }
    
    /**
     * 获取管理员的登录日志
     */
    public function getByAdminId(int $adminId, int $limit = 20): array
    {
        $sql = "SELECT * FROM login_logs WHERE admin_id = ? ORDER BY created_at DESC LIMIT ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$adminId, $limit]);
        return $stmt->fetchAll();
    }
}
