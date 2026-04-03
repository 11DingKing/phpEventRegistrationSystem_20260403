<?php
// -*- coding: utf-8 -*-
/**
 * 密码重置令牌模型
 */

namespace App\Models;

class PasswordResetToken extends BaseModel
{
    protected static string $table = 'password_reset_tokens';

    public function createToken(int $adminId, string $token, int $expireMinutes = 60): bool
    {
        $expiresAt = date('Y-m-d H:i:s', time() + $expireMinutes * 60);
        return (bool)$this->create([
            'admin_id' => $adminId,
            'token' => $token,
            'expires_at' => $expiresAt,
        ]);
    }

    public function findValidToken(string $token): ?array
    {
        $row = $this->findBy(['token' => $token]);
        if (!$row) {
            return null;
        }
        if ($row['used']) {
            return null;
        }
        if (strtotime($row['expires_at']) < time()) {
            return null;
        }
        return $row;
    }

    public function markUsed(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET used = 1 WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function invalidateByAdmin(int $adminId): void
    {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET used = 1 WHERE admin_id = ?");
        $stmt->execute([$adminId]);
    }
}
