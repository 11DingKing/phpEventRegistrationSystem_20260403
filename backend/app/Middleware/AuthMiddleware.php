<?php
// -*- coding: utf-8 -*-
/**
 * 认证中间件
 */

namespace App\Middleware;

use App\Helpers\JWT;
use App\Helpers\Response;

class AuthMiddleware
{
    /**
     * 需要认证的路由前缀
     */
    private static array $protectedRoutes = [
        '/api/auth/profile',
        '/api/auth/password',
        '/api/auth/logout',
        '/api/admins',
        '/api/activities',
        '/api/packages',
        '/api/banners',
        '/api/registrations',
        '/api/wechat/config',
        '/api/upload',
        '/api/dashboard',
    ];
    
    /**
     * 公开路由（不需要认证）
     */
    private static array $publicRoutes = [
        '/api/auth/login',
        '/api/auth/reset-password',
        '/api/public/',
        '/api/wechat/notify',
    ];
    
    /**
     * 当前用户信息
     */
    private static ?array $currentUser = null;
    
    /**
     * 执行认证检查
     */
    public static function handle(string $path): void
    {
        // 检查是否是公开路由
        foreach (self::$publicRoutes as $route) {
            if (strpos($path, $route) === 0) {
                return;
            }
        }
        
        // 检查是否需要认证
        $needAuth = false;
        foreach (self::$protectedRoutes as $route) {
            if (strpos($path, $route) === 0) {
                $needAuth = true;
                break;
            }
        }
        
        if (!$needAuth) {
            return;
        }
        
        // 获取Token
        $token = self::getTokenFromHeader();
        
        if (!$token) {
            Response::unauthorized('请先登录');
        }
        
        // 验证Token
        $payload = JWT::decode($token);
        
        if (!$payload) {
            Response::unauthorized('登录已过期，请重新登录');
        }
        
        // 保存当前用户信息
        self::$currentUser = $payload;
    }
    
    /**
     * 从请求头获取Token
     */
    private static function getTokenFromHeader(): ?string
    {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        
        if (preg_match('/Bearer\s+(.+)$/i', $authHeader, $matches)) {
            return $matches[1];
        }
        
        return null;
    }
    
    /**
     * 获取当前用户
     */
    public static function getCurrentUser(): ?array
    {
        return self::$currentUser;
    }
    
    /**
     * 获取当前用户ID
     */
    public static function getCurrentUserId(): ?int
    {
        return self::$currentUser['user_id'] ?? null;
    }
    
    /**
     * 检查是否是超级管理员
     */
    public static function isSuperAdmin(): bool
    {
        return (self::$currentUser['role'] ?? '') === 'superadmin';
    }
    
    /**
     * 检查权限
     */
    public static function checkRole(array $allowedRoles): void
    {
        $currentRole = self::$currentUser['role'] ?? '';
        
        if (!in_array($currentRole, $allowedRoles) && $currentRole !== 'superadmin') {
            Response::forbidden('没有权限执行此操作');
        }
    }
}
