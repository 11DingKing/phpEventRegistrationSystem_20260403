<?php
// -*- coding: utf-8 -*-
/**
 * 报名记录模型
 */

namespace App\Models;

class Registration extends BaseModel
{
    protected static string $table = 'registrations';
    
    // 支付状态
    const STATUS_PENDING = 'pending';      // 待支付
    const STATUS_PAID = 'paid';            // 已支付
    const STATUS_CANCELLED = 'cancelled';  // 已取消
    const STATUS_REFUNDED = 'refunded';    // 已退款
    const STATUS_CLOSED = 'closed';        // 已关闭
    
    /**
     * 生成订单号
     */
    public function generateOrderNo(): string
    {
        return 'REG' . date('YmdHis') . sprintf('%04d', mt_rand(0, 9999));
    }
    
    /**
     * 关闭超时的待支付订单
     */
    public function closeExpiredPending(): int
    {
        $hours = defined('ORDER_TIMEOUT_HOURS') ? ORDER_TIMEOUT_HOURS : 2;
        $cutoff = date('Y-m-d H:i:s', strtotime("-{$hours} hours"));
        $stmt = $this->db->prepare("UPDATE registrations SET payment_status = ? WHERE payment_status = ? AND created_at < ?");
        $stmt->execute([self::STATUS_CLOSED, self::STATUS_PENDING, $cutoff]);
        return $stmt->rowCount();
    }

    /**
     * 根据订单号查找
     */
    public function findByOrderNo(string $orderNo): ?array
    {
        return $this->findBy(['order_no' => $orderNo]);
    }
    
    /**
     * 获取报名列表（含活动和套餐信息）
     */
    public function getList(int $page = 1, int $pageSize = 20, array $filters = []): array
    {
        $where = "1=1";
        $params = [];
        
        if (!empty($filters['activity_id'])) {
            $where .= " AND r.activity_id = ?";
            $params[] = $filters['activity_id'];
        }
        
        if (!empty($filters['payment_status'])) {
            $where .= " AND r.payment_status = ?";
            $params[] = $filters['payment_status'];
        }
        
        if (!empty($filters['order_no'])) {
            $where .= " AND r.order_no LIKE ?";
            $params[] = '%' . $filters['order_no'] . '%';
        }
        
        if (!empty($filters['start_date'])) {
            $where .= " AND DATE(r.created_at) >= ?";
            $params[] = $filters['start_date'];
        }
        
        if (!empty($filters['end_date'])) {
            $where .= " AND DATE(r.created_at) <= ?";
            $params[] = $filters['end_date'];
        }
        
        // 查询总数
        $countSql = "SELECT COUNT(*) as total FROM registrations r WHERE {$where}";
        $stmt = $this->db->prepare($countSql);
        $stmt->execute($params);
        $total = (int)$stmt->fetch()['total'];
        
        // 查询数据
        $offset = ($page - 1) * $pageSize;
        $sql = "SELECT r.*, a.title as activity_title, p.name as package_name
                FROM registrations r
                LEFT JOIN activities a ON r.activity_id = a.id
                LEFT JOIN packages p ON r.package_id = p.id
                WHERE {$where}
                ORDER BY r.id DESC
                LIMIT {$pageSize} OFFSET {$offset}";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll();
        
        // 解析表单数据
        foreach ($items as &$item) {
            $item['form_data'] = json_decode($item['form_data'], true) ?: [];
        }
        
        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
        ];
    }
    
    /**
     * 获取报名详情
     */
    public function getDetail(int $id): ?array
    {
        $sql = "SELECT r.*, a.title as activity_title, a.slug as activity_slug,
                       p.name as package_name, p.payment_type
                FROM registrations r
                LEFT JOIN activities a ON r.activity_id = a.id
                LEFT JOIN packages p ON r.package_id = p.id
                WHERE r.id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        
        if ($result) {
            $result['form_data'] = json_decode($result['form_data'], true) ?: [];
        }
        
        return $result ?: null;
    }
    
    /**
     * 更新支付状态
     */
    public function updatePaymentStatus(int $id, string $status, ?string $transactionId = null): bool
    {
        $data = [
            'payment_status' => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        
        if ($status === self::STATUS_PAID) {
            $data['paid_at'] = date('Y-m-d H:i:s');
            if ($transactionId) {
                $data['wechat_transaction_id'] = $transactionId;
            }
        }
        
        if ($status === self::STATUS_REFUNDED) {
            $data['refund_at'] = date('Y-m-d H:i:s');
        }
        
        return $this->update($id, $data);
    }
    
    /**
     * 导出数据
     */
    public function export(array $filters = []): array
    {
        $where = "1=1";
        $params = [];
        
        if (!empty($filters['activity_id'])) {
            $where .= " AND r.activity_id = ?";
            $params[] = $filters['activity_id'];
        }
        
        if (!empty($filters['payment_status'])) {
            $where .= " AND r.payment_status = ?";
            $params[] = $filters['payment_status'];
        }
        
        if (!empty($filters['start_date'])) {
            $where .= " AND DATE(r.created_at) >= ?";
            $params[] = $filters['start_date'];
        }
        
        if (!empty($filters['end_date'])) {
            $where .= " AND DATE(r.created_at) <= ?";
            $params[] = $filters['end_date'];
        }
        
        $sql = "SELECT r.*, a.title as activity_title, p.name as package_name
                FROM registrations r
                LEFT JOIN activities a ON r.activity_id = a.id
                LEFT JOIN packages p ON r.package_id = p.id
                WHERE {$where}
                ORDER BY r.created_at DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll();
        
        // 解析表单数据
        foreach ($items as &$item) {
            $item['form_data'] = json_decode($item['form_data'], true) ?: [];
        }
        
        return $items;
    }
    
    /**
     * 获取统计数据
     */
    public function getStats(array $filters = []): array
    {
        $where = "1=1";
        $params = [];
        
        if (!empty($filters['activity_id'])) {
            $where .= " AND activity_id = ?";
            $params[] = $filters['activity_id'];
        }
        
        // 总报名数
        $sql = "SELECT COUNT(*) as total FROM registrations WHERE {$where}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $total = (int)$stmt->fetch()['total'];
        
        // 各状态数量
        $statusSql = "SELECT payment_status, COUNT(*) as count 
                      FROM registrations WHERE {$where} 
                      GROUP BY payment_status";
        $stmt = $this->db->prepare($statusSql);
        $stmt->execute($params);
        $statusStats = $stmt->fetchAll();
        
        // 总金额
        $amountSql = "SELECT COALESCE(SUM(amount), 0) as total_amount,
                             COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN amount ELSE 0 END), 0) as paid_amount,
                             COALESCE(SUM(refund_amount), 0) as refund_amount
                      FROM registrations WHERE {$where}";
        $stmt = $this->db->prepare($amountSql);
        $stmt->execute($params);
        $amountStats = $stmt->fetch();
        
        // 计算报名人数、取消人数
        $statusArray = array_column($statusStats, 'count', 'payment_status');
        $paidCount = (int)($statusArray['paid'] ?? 0);
        $cancelledCount = (int)($statusArray['cancelled'] ?? 0);
        $refundedCount = (int)($statusArray['refunded'] ?? 0);
        
        return [
            'total' => $total,
            'paid_count' => $paidCount,
            'cancelled_count' => $cancelledCount,
            'refunded_count' => $refundedCount,
            'status_stats' => $statusArray,
            'total_amount' => (float)$amountStats['total_amount'],
            'paid_amount' => (float)$amountStats['paid_amount'],
            'refund_amount' => (float)$amountStats['refund_amount'],
        ];
    }
    
    /**
     * 获取活动报名统计（供前台活动详情页使用）
     * 返回报名人数、取消人数、当前剩余名额
     */
    public function getActivityStats(int $activityId): array
    {
        // 获取活动的所有套餐
        $packageModel = new \App\Models\Package();
        $packages = $packageModel->getByActivityId($activityId);
        
        // 计算总库存和已售数量
        $totalStock = 0;
        $totalSold = 0;
        $hasUnlimited = false;
        
        foreach ($packages as $package) {
            if ($package['stock'] == -1) {
                $hasUnlimited = true;
            } else {
                $totalStock += (int)$package['stock'];
            }
            $totalSold += (int)$package['sold_count'];
        }
        
        // 计算剩余名额
        if ($hasUnlimited) {
            $remaining = -1; // 不限
        } else {
            $remaining = max(0, $totalStock - $totalSold);
        }
        
        // 获取报名状态统计
        $where = "activity_id = ?";
        $params = [$activityId];
        
        // 各状态数量
        $statusSql = "SELECT payment_status, COUNT(*) as count 
                      FROM registrations WHERE {$where} 
                      GROUP BY payment_status";
        $stmt = $this->db->prepare($statusSql);
        $stmt->execute($params);
        $statusStats = $stmt->fetchAll();
        
        $statusArray = array_column($statusStats, 'count', 'payment_status');
        
        // 报名人数 = 已支付 + 待支付
        $registrationCount = (int)($statusArray['paid'] ?? 0) + (int)($statusArray['pending'] ?? 0);
        
        // 取消人数 = 已取消 + 已退款
        $cancelledCount = (int)($statusArray['cancelled'] ?? 0) + (int)($statusArray['refunded'] ?? 0);
        
        return [
            'registration_count' => $registrationCount,
            'paid_count' => (int)($statusArray['paid'] ?? 0),
            'pending_count' => (int)($statusArray['pending'] ?? 0),
            'cancelled_count' => $cancelledCount,
            'remaining' => $remaining,
            'total_stock' => $totalStock,
            'total_sold' => $totalSold,
            'has_unlimited' => $hasUnlimited,
        ];
    }
}
