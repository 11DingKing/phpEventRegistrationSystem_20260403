<?php
// -*- coding: utf-8 -*-
/**
 * 认证控制器
 */

namespace App\Controllers;

use App\Models\Admin;
use App\Models\LoginLog;
use App\Models\PasswordResetToken;
use App\Helpers\Response;
use App\Helpers\JWT;
use App\Helpers\Validator;
use App\Helpers\MailHelper;
use App\Middleware\AuthMiddleware;

class AuthController
{
    private Admin $adminModel;
    private LoginLog $loginLogModel;
    private PasswordResetToken $tokenModel;
    
    public function __construct()
    {
        $this->adminModel = new Admin();
        $this->loginLogModel = new LoginLog();
        $this->tokenModel = new PasswordResetToken();
    }
    
    /**
     * 登录
     */
    public function login(): void
    {
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        
        $validator = new Validator($data, [
            'username' => 'required',
            'password' => 'required',
        ]);
        
        if (!$validator->validate()) {
            Response::validationError($validator->getErrors());
        }
        
        $admin = $this->adminModel->findByUsername($data['username']);
        
        if (!$admin) {
            Response::error('用户名或密码错误', 401);
        }
        
        if (!$this->adminModel->verifyPassword($data['password'], $admin['password'])) {
            try {
                $this->loginLogModel->log($admin['id'], false);
            } catch (\Throwable $e) {
                error_log('登录日志写入失败: ' . $e->getMessage());
            }
            Response::error('用户名或密码错误', 401);
        }
        
        if ($admin['status'] != 1) {
            Response::error('账号已被禁用', 403);
        }
        
        // 更新最后登录时间
        try {
            $this->adminModel->updateLastLogin($admin['id']);
        } catch (\Throwable $e) {
            error_log('更新登录时间失败: ' . $e->getMessage());
        }
        
        // 记录登录日志（失败不影响登录）
        try {
            $this->loginLogModel->log($admin['id'], true);
        } catch (\Throwable $e) {
            error_log('登录日志写入失败: ' . $e->getMessage());
        }
        
        // 生成Token
        $token = JWT::encode([
            'user_id' => $admin['id'],
            'username' => $admin['username'],
            'role' => $admin['role'],
        ]);
        
        Response::success([
            'token' => $token,
            'user' => [
                'id' => $admin['id'],
                'username' => $admin['username'],
                'email' => $admin['email'],
                'real_name' => $admin['real_name'],
                'role' => $admin['role'],
            ],
        ], '登录成功');
    }
    
    /**
     * 退出登录
     */
    public function logout(): void
    {
        // JWT是无状态的，客户端删除token即可
        Response::success(null, '退出成功');
    }
    
    /**
     * 获取当前用户信息
     */
    public function profile(): void
    {
        $userId = AuthMiddleware::getCurrentUserId();
        $admin = $this->adminModel->find($userId);
        
        if (!$admin) {
            Response::notFound('用户不存在');
        }
        
        unset($admin['password']);
        
        Response::success($admin);
    }
    
    /**
     * 修改密码
     */
    public function changePassword(): void
    {
        $userId = AuthMiddleware::getCurrentUserId();
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        
        $validator = new Validator($data, [
            'old_password' => 'required',
            'new_password' => 'required|min:6',
        ]);
        
        if (!$validator->validate()) {
            Response::validationError($validator->getErrors());
        }
        
        $admin = $this->adminModel->find($userId);
        
        if (!$this->adminModel->verifyPassword($data['old_password'], $admin['password'])) {
            Response::error('原密码错误');
        }
        
        $this->adminModel->update($userId, [
            'password' => $this->adminModel->hashPassword($data['new_password']),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        
        Response::success(null, '密码修改成功');
    }
    
    /**
     * 重置密码请求
     */
    public function resetPasswordRequest(): void
    {
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        
        $validator = new Validator($data, [
            'email' => 'required|email',
        ]);
        
        if (!$validator->validate()) {
            Response::validationError($validator->getErrors());
        }
        
        $admin = $this->adminModel->findByEmail($data['email']);
        
        if (!$admin) {
            // 为安全起见，不透露邮箱是否存在
            Response::success(null, '如果邮箱存在，重置链接已发送');
            return;
        }
        
        // 使该管理员之前的令牌失效
        $this->tokenModel->invalidateByAdmin($admin['id']);
        
        // 生成随机 token（64 字符）
        $token = bin2hex(random_bytes(32));
        $this->tokenModel->createToken($admin['id'], $token, 60); // 60 分钟有效
        
        // 拼接重置链接（前端需提供重置页基础 URL，或从 Referer 获取）
        $baseUrl = rtrim($data['reset_base_url'] ?? ($_SERVER['HTTP_ORIGIN'] ?? 'http://localhost:8081'), '/');
        $resetUrl = rtrim($baseUrl, '/') . '/reset-password/confirm?token=' . $token;
        
        $subject = '重置密码 - 活动报名管理系统';
        $body = "您好，{$admin['username']}：<br><br>您正在申请重置密码，请点击以下链接完成重置（有效期 60 分钟）：<br><br><a href=\"{$resetUrl}\">{$resetUrl}</a><br><br>如非本人操作，请忽略此邮件。";
        
        MailHelper::send($admin['email'], $subject, $body);
        
        Response::success(null, '如果邮箱存在，重置链接已发送');
    }
    
    /**
     * 确认重置密码
     */
    public function resetPasswordConfirm(): void
    {
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        
        $validator = new Validator($data, [
            'token' => 'required',
            'password' => 'required|min:6',
        ]);
        
        if (!$validator->validate()) {
            Response::validationError($validator->getErrors());
        }
        
        $record = $this->tokenModel->findValidToken($data['token']);
        if (!$record) {
            Response::error('链接已失效或已使用，请重新申请');
        }
        
        $this->tokenModel->markUsed($record['id']);
        
        $this->adminModel->update($record['admin_id'], [
            'password' => $this->adminModel->hashPassword($data['password']),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        
        Response::success(null, '密码重置成功');
    }
}
