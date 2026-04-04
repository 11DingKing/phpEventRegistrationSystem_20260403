<?php
// -*- coding: utf-8 -*-
/**
 * 邮件服务类
 * 处理报名状态变更的邮件通知
 */

namespace App\Services;

use App\Helpers\MailHelper;
use App\Models\Activity;
use App\Models\Package;
use App\Models\Registration;

class MailService
{
    /**
     * 发送报名成功邮件
     */
    public function sendRegistrationSuccess(Registration $registrationModel, int $registrationId): bool
    {
        $registration = $registrationModel->getDetail($registrationId);
        if (!$registration) {
            return false;
        }

        $formData = json_decode($registration['form_data'], true) ?: [];
        $email = $this->extractEmail($formData);
        if (!$email) {
            return false;
        }

        $activityModel = new Activity();
        $activity = $activityModel->find($registration['activity_id']);
        $packageModel = new Package();
        $package = $packageModel->find($registration['package_id']);

        $subject = '报名成功通知 - ' . ($activity['title'] ?? '活动报名');
        
        $body = $this->buildRegistrationSuccessBody($registration, $activity, $package, $formData);

        return MailHelper::send($email, $subject, $body);
    }

    /**
     * 发送取消报名邮件
     */
    public function sendRegistrationCancelled(Registration $registrationModel, int $registrationId, ?string $reason = null): bool
    {
        $registration = $registrationModel->getDetail($registrationId);
        if (!$registration) {
            return false;
        }

        $formData = json_decode($registration['form_data'], true) ?: [];
        $email = $this->extractEmail($formData);
        if (!$email) {
            return false;
        }

        $activityModel = new Activity();
        $activity = $activityModel->find($registration['activity_id']);

        $subject = '报名取消通知 - ' . ($activity['title'] ?? '活动报名');
        
        $body = $this->buildCancelledBody($registration, $activity, $reason);

        return MailHelper::send($email, $subject, $body);
    }

    /**
     * 发送支付成功邮件
     */
    public function sendPaymentSuccess(Registration $registrationModel, int $registrationId): bool
    {
        $registration = $registrationModel->getDetail($registrationId);
        if (!$registration) {
            return false;
        }

        $formData = json_decode($registration['form_data'], true) ?: [];
        $email = $this->extractEmail($formData);
        if (!$email) {
            return false;
        }

        $activityModel = new Activity();
        $activity = $activityModel->find($registration['activity_id']);
        $packageModel = new Package();
        $package = $packageModel->find($registration['package_id']);

        $subject = '支付成功通知 - ' . ($activity['title'] ?? '活动报名');
        
        $body = $this->buildPaymentSuccessBody($registration, $activity, $package, $formData);

        return MailHelper::send($email, $subject, $body);
    }

    /**
     * 从表单数据中提取邮箱
     */
    private function extractEmail(array $formData): ?string
    {
        $emailFields = [
            'email', 'mail', '邮箱', '电子邮箱', 'contact_email',
            'e_mail', 'Email', 'MAIL', '联系邮箱', '报名邮箱',
            'user_email', 'member_email', '申请人邮箱', '联系人邮箱'
        ];
        
        foreach ($emailFields as $field) {
            if (empty($formData[$field])) {
                continue;
            }
            $email = trim($formData[$field]);
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return $email;
            }
        }
        
        // 如果没有找到明确的邮箱字段，尝试遍历所有字段查找邮箱格式的值
        foreach ($formData as $key => $value) {
            if (is_string($value)) {
                $trimmed = trim($value);
                if (filter_var($trimmed, FILTER_VALIDATE_EMAIL)) {
                    return $trimmed;
                }
            }
        }
        
        return null;
    }

    /**
     * 构建报名成功邮件内容
     */
    private function buildRegistrationSuccessBody(array $registration, ?array $activity, ?array $package, array $formData): string
    {
        $activityTitle = $activity['title'] ?? '活动';
        $packageName = $package['name'] ?? '默认套餐';
        $orderNo = $registration['order_no'];
        $amount = (float)$registration['amount'];
        $paidAt = $registration['paid_at'] ?? '';

        $name = $this->extractName($formData);

        $greeting = $name ? "尊敬的 {$name} 先生/女士：" : '尊敬的用户：';

        $statusText = $amount > 0 ? '您已成功提交报名申请' : '您已成功报名';
        $paymentText = $amount > 0 ? '请在订单有效期内完成支付' : '无需支付';

        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: 'Microsoft YaHei', Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #409eff; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
        .header h1 { margin: 0; font-size: 20px; }
        .content { background: #f9f9f9; padding: 20px; border: 1px solid #e4e7ed; border-top: none; }
        .info-item { margin-bottom: 15px; padding: 10px; background: white; border-radius: 4px; }
        .info-label { font-weight: bold; color: #909399; font-size: 14px; }
        .info-value { color: #303133; font-size: 16px; margin-top: 4px; }
        .amount { color: #f56c6c; font-size: 24px; font-weight: bold; }
        .footer { text-align: center; padding: 20px; color: #909399; font-size: 12px; }
        .highlight { background: #ecf5ff; padding: 15px; border-radius: 4px; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{$statusText}</h1>
        </div>
        <div class="content">
            <p>{$greeting}</p>
            <p>感谢您报名参加活动，以下是您的报名信息：</p>
            
            <div class="info-item">
                <div class="info-label">活动名称</div>
                <div class="info-value">{$activityTitle}</div>
            </div>
            
            <div class="info-item">
                <div class="info-label">套餐名称</div>
                <div class="info-value">{$packageName}</div>
            </div>
            
            <div class="info-item">
                <div class="info-label">订单号</div>
                <div class="info-value">{$orderNo}</div>
            </div>
            
            <div class="info-item">
                <div class="info-label">报名金额</div>
                <div class="info-value">
                    <span class="amount">¥{$this->formatAmount($amount)}</span>
                </div>
            </div>
            
            <div class="highlight">
                <p><strong>温馨提示：</strong></p>
                <p>{$paymentText}</p>
                <p>如有疑问，请联系活动组织者。</p>
            </div>
        </div>
        <div class="footer">
            <p>此邮件由系统自动发送，请勿回复</p>
        </div>
    </div>
</body>
</html>
HTML;

        return $html;
    }

    /**
     * 构建支付成功邮件内容
     */
    private function buildPaymentSuccessBody(array $registration, ?array $activity, ?array $package, array $formData): string
    {
        $activityTitle = $activity['title'] ?? '活动';
        $packageName = $package['name'] ?? '默认套餐';
        $orderNo = $registration['order_no'];
        $amount = (float)$registration['amount'];
        $paidAt = $registration['paid_at'] ?? '';

        $name = $this->extractName($formData);

        $greeting = $name ? "尊敬的 {$name} 先生/女士：" : '尊敬的用户：';

        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: 'Microsoft YaHei', Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #67c23a; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
        .header h1 { margin: 0; font-size: 20px; }
        .content { background: #f9f9f9; padding: 20px; border: 1px solid #e4e7ed; border-top: none; }
        .info-item { margin-bottom: 15px; padding: 10px; background: white; border-radius: 4px; }
        .info-label { font-weight: bold; color: #909399; font-size: 14px; }
        .info-value { color: #303133; font-size: 16px; margin-top: 4px; }
        .amount { color: #f56c6c; font-size: 24px; font-weight: bold; }
        .footer { text-align: center; padding: 20px; color: #909399; font-size: 12px; }
        .highlight { background: #f0f9eb; padding: 15px; border-radius: 4px; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>支付成功</h1>
        </div>
        <div class="content">
            <p>{$greeting}</p>
            <p>您已成功完成支付，以下是您的订单信息：</p>
            
            <div class="info-item">
                <div class="info-label">活动名称</div>
                <div class="info-value">{$activityTitle}</div>
            </div>
            
            <div class="info-item">
                <div class="info-label">套餐名称</div>
                <div class="info-value">{$packageName}</div>
            </div>
            
            <div class="info-item">
                <div class="info-label">订单号</div>
                <div class="info-value">{$orderNo}</div>
            </div>
            
            <div class="info-item">
                <div class="info-label">支付金额</div>
                <div class="info-value">
                    <span class="amount">¥{$this->formatAmount($amount)}</span>
                </div>
            </div>
            
            <div class="info-item">
                <div class="info-label">支付时间</div>
                <div class="info-value">{$paidAt}</div>
            </div>
            
            <div class="highlight">
                <p><strong>温馨提示：</strong></p>
                <p>您的报名已确认，请准时参加活动。</p>
                <p>如有疑问，请联系活动组织者。</p>
            </div>
        </div>
        <div class="footer">
            <p>此邮件由系统自动发送，请勿回复</p>
        </div>
    </div>
</body>
</html>
HTML;

        return $html;
    }

    /**
     * 构建取消报名邮件内容
     */
    private function buildCancelledBody(array $registration, ?array $activity, ?string $reason): string
    {
        $activityTitle = $activity['title'] ?? '活动';
        $orderNo = $registration['order_no'];
        $amount = (float)$registration['amount'];

        $formData = json_decode($registration['form_data'], true) ?: [];
        $name = $this->extractName($formData);

        $greeting = $name ? "尊敬的 {$name} 先生/女士：" : '尊敬的用户：';

        $reasonText = $reason ? "<p>取消原因：{$reason}</p>" : '';

        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: 'Microsoft YaHei', Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #e6a23c; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
        .header h1 { margin: 0; font-size: 20px; }
        .content { background: #f9f9f9; padding: 20px; border: 1px solid #e4e7ed; border-top: none; }
        .info-item { margin-bottom: 15px; padding: 10px; background: white; border-radius: 4px; }
        .info-label { font-weight: bold; color: #909399; font-size: 14px; }
        .info-value { color: #303133; font-size: 16px; margin-top: 4px; }
        .footer { text-align: center; padding: 20px; color: #909399; font-size: 12px; }
        .highlight { background: #fdf6ec; padding: 15px; border-radius: 4px; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>报名已取消</h1>
        </div>
        <div class="content">
            <p>{$greeting}</p>
            <p>您的报名已取消，以下是相关信息：</p>
            
            <div class="info-item">
                <div class="info-label">活动名称</div>
                <div class="info-value">{$activityTitle}</div>
            </div>
            
            <div class="info-item">
                <div class="info-label">订单号</div>
                <div class="info-value">{$orderNo}</div>
            </div>
            
            <div class="info-item">
                <div class="info-label">订单金额</div>
                <div class="info-value">¥{$this->formatAmount($amount)}</div>
            </div>
            
            {$reasonText}
            
            <div class="highlight">
                <p><strong>温馨提示：</strong></p>
                <p>您的报名已成功取消。</p>
                <p>如有疑问，请联系活动组织者。</p>
            </div>
        </div>
        <div class="footer">
            <p>此邮件由系统自动发送，请勿回复</p>
        </div>
    </div>
</body>
</html>
HTML;

        return $html;
    }

    /**
     * 从表单数据中提取姓名
     */
    private function extractName(array $formData): ?string
    {
        $nameFields = ['name', '姓名', 'real_name', 'username', 'contact_name'];
        foreach ($nameFields as $field) {
            if (empty($formData[$field])) {
                continue;
            }
            $name = trim($formData[$field]);
            if ($name) {
                return $name;
            }
        }
        return null;
    }

    /**
     * 格式化金额
     */
    private function formatAmount(float $amount): string
    {
        return number_format($amount, 2);
    }
}
