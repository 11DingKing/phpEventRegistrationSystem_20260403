<?php
// -*- coding: utf-8 -*-
/**
 * 仪表盘控制器
 */

namespace App\Controllers;

use App\Models\Activity;
use App\Models\Registration;
use App\Helpers\Response;
use Database;

class DashboardController
{
    /**
     * 获取仪表盘统计数据
     */
    public function stats(): void
    {
        $db = Database::getInstance();
        
        // 活动统计
        $activityStats = $this->getActivityStats($db);
        
        // 报名统计
        $registrationStats = $this->getRegistrationStats($db);
        
        // 收入统计
        $revenueStats = $this->getRevenueStats($db);
        
        // 最近7天趋势
        $dailyTrend = $this->getDailyTrend($db, 7);
        
        // 最近报名
        $recentRegistrations = $this->getRecentRegistrations($db, 10);
        
        Response::success([
            'activities' => $activityStats,
            'registrations' => $registrationStats,
            'revenue' => $revenueStats,
            'daily_trend' => $dailyTrend,
            'recent_registrations' => $recentRegistrations,
        ]);
    }
    
    /**
     * 活动统计
     */
    private function getActivityStats($db): array
    {
        // 总活动数
        $stmt = $db->query("SELECT COUNT(*) as total FROM activities");
        $total = (int)$stmt->fetch()['total'];
        
        // 进行中的活动
        $stmt = $db->query("SELECT COUNT(*) as count FROM activities WHERE status = 1");
        $published = (int)$stmt->fetch()['count'];
        
        // 草稿
        $stmt = $db->query("SELECT COUNT(*) as count FROM activities WHERE status = 0");
        $draft = (int)$stmt->fetch()['count'];
        
        // 今日新增
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM activities WHERE DATE(created_at) = DATE('now')");
        $stmt->execute();
        $todayNew = (int)$stmt->fetch()['count'];
        
        return [
            'total' => $total,
            'published' => $published,
            'draft' => $draft,
            'today_new' => $todayNew,
        ];
    }
    
    /**
     * 报名统计
     */
    private function getRegistrationStats($db): array
    {
        // 总报名数
        $stmt = $db->query("SELECT COUNT(*) as total FROM registrations");
        $total = (int)$stmt->fetch()['total'];
        
        // 各状态数量
        $stmt = $db->query("SELECT payment_status, COUNT(*) as count FROM registrations GROUP BY payment_status");
        $statusCounts = [];
        while ($row = $stmt->fetch()) {
            $statusCounts[$row['payment_status']] = (int)$row['count'];
        }
        
        // 今日报名
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM registrations WHERE DATE(created_at) = DATE('now')");
        $stmt->execute();
        $todayNew = (int)$stmt->fetch()['count'];
        
        // 今日支付
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM registrations WHERE DATE(paid_at) = DATE('now')");
        $stmt->execute();
        $todayPaid = (int)$stmt->fetch()['count'];
        
        return [
            'total' => $total,
            'paid' => $statusCounts['paid'] ?? 0,
            'pending' => $statusCounts['pending'] ?? 0,
            'cancelled' => $statusCounts['cancelled'] ?? 0,
            'refunded' => $statusCounts['refunded'] ?? 0,
            'today_new' => $todayNew,
            'today_paid' => $todayPaid,
        ];
    }
    
    /**
     * 收入统计
     */
    private function getRevenueStats($db): array
    {
        // 总收入
        $stmt = $db->query("SELECT COALESCE(SUM(amount), 0) as total FROM registrations WHERE payment_status = 'paid'");
        $totalRevenue = (float)$stmt->fetch()['total'];
        
        // 今日收入
        $stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM registrations WHERE payment_status = 'paid' AND DATE(paid_at) = DATE('now')");
        $stmt->execute();
        $todayRevenue = (float)$stmt->fetch()['total'];
        
        // 本月收入
        $stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM registrations WHERE payment_status = 'paid' AND strftime('%Y-%m', paid_at) = strftime('%Y-%m', 'now')");
        $stmt->execute();
        $monthRevenue = (float)$stmt->fetch()['total'];
        
        // 退款金额
        $stmt = $db->query("SELECT COALESCE(SUM(refund_amount), 0) as total FROM registrations WHERE payment_status = 'refunded'");
        $refundAmount = (float)$stmt->fetch()['total'];
        
        return [
            'total' => $totalRevenue,
            'today' => $todayRevenue,
            'month' => $monthRevenue,
            'refund' => $refundAmount,
        ];
    }
    
    /**
     * 每日趋势
     */
    private function getDailyTrend($db, int $days): array
    {
        $trend = [];
        
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            
            $stmt = $db->prepare("
                SELECT 
                    COUNT(*) as registration_count,
                    COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN amount ELSE 0 END), 0) as revenue
                FROM registrations
                WHERE DATE(created_at) = ?
            ");
            $stmt->execute([$date]);
            $row = $stmt->fetch();
            
            $trend[] = [
                'date' => $date,
                'registrations' => (int)$row['registration_count'],
                'revenue' => (float)$row['revenue'],
            ];
        }
        
        return $trend;
    }
    
    /**
     * 最近报名
     */
    private function getRecentRegistrations($db, int $limit): array
    {
        $stmt = $db->prepare("
            SELECT r.*, a.title as activity_title, p.name as package_name
            FROM registrations r
            LEFT JOIN activities a ON r.activity_id = a.id
            LEFT JOIN packages p ON r.package_id = p.id
            ORDER BY r.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        $items = $stmt->fetchAll();
        
        foreach ($items as &$item) {
            $item['form_data'] = json_decode($item['form_data'], true) ?: [];
        }
        
        return $items;
    }
}
