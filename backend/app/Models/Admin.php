<?php
// -*- coding: utf-8 -*-
/**
 * 管理员模型
 */

namespace App\Models;

class Admin extends BaseModel
{
    protected static string $table = 'admins';
    
    /**
     * 根据用户名查找
     */
    public function findByUsername(string $username): ?array
    {
        return $this->findBy(['username' => $username]);
    }
    
    /**
     * 根据邮箱查找
     */
    public function findByEmail(string $email): ?array
    {
        return $this->findBy(['email' => $email]);
    }
    
    /**
     * 验证密码
     */
    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
    
    /**
     * 加密密码
     */
    public function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT);
    }
    
    /**
     * 更新最后登录时间
     */
    public function updateLastLogin(int $id): void
    {
        $this->update($id, [
            'last_login_at' => date('Y-m-d H:i:s'),
        ]);
    }
    
    /**
     * 获取管理员列表（排除密码）
     */
    public function getList(int $page = 1, int $pageSize = 20, array $filters = []): array
    {
        $conditions = [];
        
        if (!empty($filters['status'])) {
            $conditions['status'] = $filters['status'];
        }
        
        if (!empty($filters['role'])) {
            $conditions['role'] = $filters['role'];
        }
        
        $result = $this->paginate($page, $pageSize, $conditions, 'id DESC');
        
        // 移除密码字段
        foreach ($result['items'] as &$item) {
            unset($item['password']);
        }
        
        return $result;
    }
}
