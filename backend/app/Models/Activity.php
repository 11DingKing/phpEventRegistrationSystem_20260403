<?php
// -*- coding: utf-8 -*-
/**
 * 活动模型
 */

namespace App\Models;

class Activity extends BaseModel
{
    protected static string $table = 'activities';
    
    // 活动状态
    const STATUS_DRAFT = 0;      // 草稿
    const STATUS_PUBLISHED = 1;  // 已发布
    const STATUS_OFFLINE = 2;    // 已下架
    
    /**
     * 根据slug查找
     */
    public function findBySlug(string $slug): ?array
    {
        return $this->findBy(['slug' => $slug]);
    }
    
    /**
     * 生成唯一slug
     */
    public function generateSlug(string $title): string
    {
        // 使用拼音或时间戳生成slug
        $base = preg_replace('/[^a-zA-Z0-9\x{4e00}-\x{9fa5}]/u', '', $title);
        $slug = strtolower($base) . '-' . time();
        
        // 如果还不够唯一，添加随机字符串
        $existing = $this->findBySlug($slug);
        if ($existing) {
            $slug .= '-' . substr(md5(uniqid()), 0, 6);
        }
        
        return $slug;
    }
    
    /**
     * 获取活动列表（含统计信息）
     */
    public function getList(int $page = 1, int $pageSize = 20, array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];
        
        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== null) {
            $where[] = 'status = ?';
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['keyword']) && trim($filters['keyword']) !== '') {
            $where[] = '(title LIKE ? OR description LIKE ? OR slug LIKE ?)';
            $kw = '%' . trim($filters['keyword']) . '%';
            $params[] = $kw;
            $params[] = $kw;
            $params[] = $kw;
        }
        
        $whereClause = implode(' AND ', $where);
        $offset = ($page - 1) * $pageSize;
        
        $countSql = "SELECT COUNT(*) as total FROM " . static::$table . " WHERE {$whereClause}";
        $stmt = $this->db->prepare($countSql);
        $stmt->execute($params);
        $total = (int)$stmt->fetch()['total'];
        
        $sql = "SELECT * FROM " . static::$table . " WHERE {$whereClause} ORDER BY id DESC LIMIT {$pageSize} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll();
        
        $result = [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
        ];
        
        // 添加统计信息
        foreach ($result['items'] as &$item) {
            $item['registration_count'] = $this->getRegistrationCount($item['id']);
            $item['paid_count'] = $this->getPaidCount($item['id']);
            $item['total_amount'] = $this->getTotalAmount($item['id']);
        }
        
        return $result;
    }
    
    /**
     * 获取报名数量
     */
    public function getRegistrationCount(int $activityId): int
    {
        $sql = "SELECT COUNT(*) as count FROM registrations WHERE activity_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$activityId]);
        return (int)$stmt->fetch()['count'];
    }
    
    /**
     * 获取已支付数量
     */
    public function getPaidCount(int $activityId): int
    {
        $sql = "SELECT COUNT(*) as count FROM registrations WHERE activity_id = ? AND payment_status = 'paid'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$activityId]);
        return (int)$stmt->fetch()['count'];
    }
    
    /**
     * 获取总金额
     */
    public function getTotalAmount(int $activityId): float
    {
        $sql = "SELECT COALESCE(SUM(amount), 0) as total FROM registrations WHERE activity_id = ? AND payment_status = 'paid'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$activityId]);
        return (float)$stmt->fetch()['total'];
    }
    
    /**
     * 增加浏览量
     */
    public function incrementViewCount(int $id): void
    {
        $sql = "UPDATE activities SET view_count = view_count + 1 WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
    }
    
    /**
     * 复制活动
     */
    public function copy(int $id): ?int
    {
        $activity = $this->find($id);
        if (!$activity) {
            return null;
        }
        
        // 移除ID和时间戳
        unset($activity['id'], $activity['created_at'], $activity['updated_at']);
        
        // 修改标题和slug
        $activity['title'] = $activity['title'] . ' (副本)';
        $activity['slug'] = $this->generateSlug($activity['title']);
        $activity['status'] = self::STATUS_DRAFT;
        $activity['view_count'] = 0;
        $activity['created_at'] = date('Y-m-d H:i:s');
        $activity['updated_at'] = date('Y-m-d H:i:s');
        
        $newId = $this->create($activity);
        
        // 复制轮播图
        $bannerModel = new ActivityBanner();
        $banners = $bannerModel->getByActivityId($id);
        foreach ($banners as $banner) {
            unset($banner['id'], $banner['created_at']);
            $banner['activity_id'] = $newId;
            $banner['created_at'] = date('Y-m-d H:i:s');
            $bannerModel->create($banner);
        }
        
        // 复制套餐和表单字段
        $packageModel = new Package();
        $formFieldModel = new FormField();
        $packages = $packageModel->getByActivityId($id);
        
        foreach ($packages as $package) {
            $oldPackageId = $package['id'];
            unset($package['id'], $package['created_at'], $package['updated_at']);
            $package['activity_id'] = $newId;
            $package['sold_count'] = 0;
            $package['created_at'] = date('Y-m-d H:i:s');
            $package['updated_at'] = date('Y-m-d H:i:s');
            
            $newPackageId = $packageModel->create($package);
            
            // 复制表单字段
            $fields = $formFieldModel->getByPackageId($oldPackageId);
            foreach ($fields as $field) {
                unset($field['id'], $field['created_at']);
                $field['package_id'] = $newPackageId;
                $field['created_at'] = date('Y-m-d H:i:s');
                $formFieldModel->create($field);
            }
        }
        
        return $newId;
    }
    
    /**
     * 获取活动统计
     */
    public function getStats(int $id): array
    {
        $activity = $this->find($id);
        if (!$activity) {
            return [];
        }
        
        // 报名统计
        $registrationCount = $this->getRegistrationCount($id);
        $paidCount = $this->getPaidCount($id);
        $totalAmount = $this->getTotalAmount($id);
        
        // 每日报名趋势（最近7天）
        $dailyStats = $this->getDailyStats($id, 7);
        
        // 套餐销售统计
        $packageStats = $this->getPackageStats($id);
        
        return [
            'view_count' => $activity['view_count'],
            'registration_count' => $registrationCount,
            'paid_count' => $paidCount,
            'total_amount' => $totalAmount,
            'daily_stats' => $dailyStats,
            'package_stats' => $packageStats,
        ];
    }
    
    /**
     * 获取每日统计
     */
    private function getDailyStats(int $activityId, int $days = 7): array
    {
        $stats = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $sql = "SELECT COUNT(*) as count, COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN amount ELSE 0 END), 0) as amount 
                    FROM registrations 
                    WHERE activity_id = ? AND DATE(created_at) = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$activityId, $date]);
            $row = $stmt->fetch();
            
            $stats[] = [
                'date' => $date,
                'count' => (int)$row['count'],
                'amount' => (float)$row['amount'],
            ];
        }
        return $stats;
    }
    
    /**
     * 获取套餐统计
     */
    private function getPackageStats(int $activityId): array
    {
        $sql = "SELECT p.id, p.name, p.sold_count,
                       COUNT(r.id) as registration_count,
                       COALESCE(SUM(CASE WHEN r.payment_status = 'paid' THEN r.amount ELSE 0 END), 0) as total_amount
                FROM packages p
                LEFT JOIN registrations r ON p.id = r.package_id
                WHERE p.activity_id = ?
                GROUP BY p.id
                ORDER BY p.sort_order";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$activityId]);
        return $stmt->fetchAll();
    }
}
