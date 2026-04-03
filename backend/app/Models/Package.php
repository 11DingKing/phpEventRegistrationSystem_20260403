<?php
// -*- coding: utf-8 -*-
/**
 * 套餐模型
 */

namespace App\Models;

class Package extends BaseModel
{
    protected static string $table = 'packages';
    
    // 支付类型
    const PAYMENT_FREE = 'free';        // 免费
    const PAYMENT_FIXED = 'fixed';      // 固定金额
    const PAYMENT_CUSTOM = 'custom';    // 自定义金额
    
    /**
     * 获取活动的套餐列表
     */
    public function getByActivityId(int $activityId): array
    {
        return $this->all(['activity_id' => $activityId], 'sort_order ASC, id ASC');
    }
    
    /**
     * 获取套餐详情（含表单字段）
     */
    public function getWithFields(int $id): ?array
    {
        $package = $this->find($id);
        if (!$package) {
            return null;
        }
        
        $formFieldModel = new FormField();
        $package['fields'] = $formFieldModel->getByPackageId($id);
        
        return $package;
    }
    
    /**
     * 检查库存
     */
    public function checkStock(int $id): bool
    {
        $package = $this->find($id);
        if (!$package) {
            return false;
        }
        
        // -1 表示不限库存
        if ($package['stock'] == -1) {
            return true;
        }
        
        return $package['stock'] > $package['sold_count'];
    }
    
    /**
     * 增加销售数量
     */
    public function incrementSoldCount(int $id): bool
    {
        $sql = "UPDATE packages SET sold_count = sold_count + 1, updated_at = ? WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([date('Y-m-d H:i:s'), $id]);
    }
    
    /**
     * 减少销售数量
     */
    public function decrementSoldCount(int $id): bool
    {
        $sql = "UPDATE packages SET sold_count = CASE WHEN sold_count > 0 THEN sold_count - 1 ELSE 0 END, updated_at = ? WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([date('Y-m-d H:i:s'), $id]);
    }
    
    /**
     * 删除活动的所有套餐
     */
    public function deleteByActivityId(int $activityId): bool
    {
        // 先删除表单字段
        $packages = $this->getByActivityId($activityId);
        $formFieldModel = new FormField();
        foreach ($packages as $package) {
            $formFieldModel->deleteByPackageId($package['id']);
        }
        
        $sql = "DELETE FROM packages WHERE activity_id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$activityId]);
    }
}
