<?php
// -*- coding: utf-8 -*-
/**
 * 报名记录控制器
 */

namespace App\Controllers;

use App\Models\Registration;
use App\Helpers\Response;
use App\Services\WechatPayService;
use App\Services\MailService;

class RegistrationController
{
    private Registration $registrationModel;
    
    public function __construct()
    {
        $this->registrationModel = new Registration();
    }
    
    /**
     * 报名列表
     */
    public function index(): void
    {
        $this->registrationModel->closeExpiredPending();
        $page = (int)($_GET['page'] ?? 1);
        $pageSize = min((int)($_GET['page_size'] ?? PAGE_SIZE), MAX_PAGE_SIZE);
        
        $filters = [
            'activity_id' => $_GET['activity_id'] ?? null,
            'payment_status' => $_GET['payment_status'] ?? null,
            'order_no' => $_GET['order_no'] ?? null,
            'start_date' => $_GET['start_date'] ?? null,
            'end_date' => $_GET['end_date'] ?? null,
        ];
        
        $result = $this->registrationModel->getList($page, $pageSize, array_filter($filters, fn($v) => $v !== null && $v !== ''));
        
        Response::paginate(
            $result['items'],
            $result['total'],
            $result['page'],
            $result['page_size']
        );
    }
    
    /**
     * 报名详情
     */
    public function show(int $id): void
    {
        $registration = $this->registrationModel->getDetail($id);
        
        if (!$registration) {
            Response::notFound('报名记录不存在');
        }
        
        Response::success($registration);
    }
    
    /**
     * 更新状态
     */
    public function updateStatus(int $id): void
    {
        $registration = $this->registrationModel->find($id);
        
        if (!$registration) {
            Response::notFound('报名记录不存在');
        }
        
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        
        if (empty($data['payment_status'])) {
            Response::error('请选择状态');
        }
        
        $allowedStatus = ['pending', 'paid', 'cancelled', 'refunded', 'closed'];
        if (!in_array($data['payment_status'], $allowedStatus)) {
            Response::error('无效的状态');
        }
        
        $updateData = [
            'payment_status' => $data['payment_status'],
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        
        // 如果是退款，执行微信退款并记录退款信息
        if ($data['payment_status'] === 'refunded') {
            if ($registration['payment_status'] !== 'paid') {
                Response::error('只有已支付的订单才能退款');
            }
            
            $refundAmount = isset($data['refund_amount']) ? (float)$data['refund_amount'] : 0;
            if ($refundAmount <= 0 || $refundAmount > (float)$registration['amount']) {
                Response::error('退款金额无效，必须大于0且不超过订单金额 ¥' . number_format($registration['amount'], 2));
            }
            
            // 调用微信退款（Mock 模式下跳过）
            if (!(defined('WECHAT_PAY_MOCK') && WECHAT_PAY_MOCK)) {
                $wechatPayService = new WechatPayService();
                $refundResult = $wechatPayService->refund([
                    'out_trade_no' => $registration['order_no'],
                    'out_refund_no' => 'REF' . $registration['order_no'] . '_' . time(),
                    'total_fee' => (int)($registration['amount'] * 100),
                    'refund_fee' => (int)($refundAmount * 100),
                ]);
                
                if (!$refundResult || ($refundResult['return_code'] ?? '') !== 'SUCCESS' || ($refundResult['result_code'] ?? '') !== 'SUCCESS') {
                    $errMsg = $refundResult['err_code_des'] ?? $refundResult['return_msg'] ?? '未知错误';
                    error_log("微信退款失败: 订单 {$registration['order_no']}, 错误: {$errMsg}");
                    Response::error('微信退款失败: ' . $errMsg);
                }
            }
            
            $updateData['refund_at'] = date('Y-m-d H:i:s');
            $updateData['refund_amount'] = $refundAmount;
            if (!empty($data['refund_reason'])) {
                $updateData['refund_reason'] = $data['refund_reason'];
            }
        }
        
        // 检查是否是取消或退款状态
        $isCancelled = in_array($data['payment_status'], ['cancelled', 'refunded']);
        $oldStatus = $registration['payment_status'];
        
        $this->registrationModel->update($id, $updateData);
        
        // 如果是取消或退款，发送邮件通知
        if ($isCancelled && !in_array($oldStatus, ['cancelled', 'refunded'])) {
            try {
                $mailService = new MailService();
                $reason = $data['refund_reason'] ?? ($data['payment_status'] === 'refunded' ? '退款' : '取消报名');
                $mailService->sendRegistrationCancelled($this->registrationModel, $id, $reason);
            } catch (\Exception $e) {
                error_log("发送取消邮件失败: " . $e->getMessage());
            }
        }
        
        Response::success(null, '状态更新成功');
    }
    
    /**
     * 导出数据
     */
    public function export(): void
    {
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        
        $filters = [
            'activity_id' => $data['activity_id'] ?? null,
            'payment_status' => $data['payment_status'] ?? null,
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
        ];
        
        $items = $this->registrationModel->export(array_filter($filters, fn($v) => $v !== null && $v !== ''));
        
        // 返回数据供前端处理导出
        Response::success($items);
    }
    
    /**
     * 统计数据
     */
    public function stats(): void
    {
        $filters = [
            'activity_id' => $_GET['activity_id'] ?? null,
        ];
        
        $stats = $this->registrationModel->getStats(array_filter($filters, fn($v) => $v !== null && $v !== ''));
        
        Response::success($stats);
    }
    
    /**
     * 获取活动报名统计（供前台活动详情页使用）
     * 返回报名人数、取消人数、当前剩余名额
     */
    public function activityStats(int $activityId): void
    {
        $stats = $this->registrationModel->getActivityStats($activityId);
        
        Response::success($stats);
    }
}
