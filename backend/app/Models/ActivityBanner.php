<?php
// -*- coding: utf-8 -*-
/**
 * 活动轮播图模型
 */

namespace App\Models;

class ActivityBanner extends BaseModel
{
    protected static string $table = 'activity_banners';
    
    /**
     * 获取活动的轮播图
     */
    public function getByActivityId(int $activityId): array
    {
        return $this->all(['activity_id' => $activityId], 'sort_order ASC, id ASC');
    }
    
    /**
     * 更新排序
     */
    public function updateSort(int $activityId, array $sortData): bool
    {
        foreach ($sortData as $item) {
            $this->update($item['id'], ['sort_order' => $item['sort_order']]);
        }
        return true;
    }
    
    /**
     * 删除活动的所有轮播图
     */
    public function deleteByActivityId(int $activityId): bool
    {
        $sql = "DELETE FROM activity_banners WHERE activity_id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$activityId]);
    }
}
