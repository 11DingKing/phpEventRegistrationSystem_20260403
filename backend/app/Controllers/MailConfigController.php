<?php
// -*- coding: utf-8 -*-
/**
 * 邮件配置控制器
 */

namespace App\Controllers;

use App\Models\MailConfig;
use App\Helpers\Response;
use App\Helpers\MailHelper;
use App\Middleware\AuthMiddleware;

class MailConfigController
{
    private MailConfig $configModel;
    
    public function __construct()
    {
        $this->configModel = new MailConfig();
    }
    
    /**
     * 获取配置
     */
    public function show(): void
    {
        AuthMiddleware::checkRole(['superadmin', 'admin']);
        
        $config = $this->configModel->getConfig();
        
        Response::success($config);
    }
    
    /**
     * 更新配置
     */
    public function update(): void
    {
        AuthMiddleware::checkRole(['superadmin']);
        
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        
        $allowedFields = [
            'mail_driver', 
            'smtp_host', 
            'smtp_port', 
            'smtp_username', 
            'smtp_password', 
            'smtp_encryption',
            'mail_from_address',
            'mail_from_name',
            'status'
        ];
        $configData = [];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $configData[$field] = $data[$field];
            }
        }
        
        if (empty($configData)) {
            Response::error('没有要更新的数据');
        }
        
        $this->configModel->saveConfig($configData);
        
        Response::success(null, '配置更新成功');
    }
    
    /**
     * 测试邮件发送
     */
    public function test(): void
    {
        AuthMiddleware::checkRole(['superadmin', 'admin']);
        
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        
        $testEmail = $data['test_email'] ?? '';
        
        if (empty($testEmail) || !filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
            Response::error('请输入有效的测试邮箱地址');
        }
        
        $config = $this->configModel->getFullConfig();
        
        // 如果没有配置，使用 log 模式测试
        $driver = $config['mail_driver'] ?? 'log';
        
        $subject = '邮件配置测试 - 活动报名系统';
        $body = <<<HTML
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
        .footer { text-align: center; padding: 20px; color: #909399; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>邮件配置测试成功</h1>
        </div>
        <div class="content">
            <p>尊敬的用户：</p>
            <p>这是一封来自活动报名系统的测试邮件。</p>
            <p>如果您收到了这封邮件，说明邮件配置已经成功！</p>
            <p>发送时间：{$this->formatDate()}</p>
        </div>
        <div class="footer">
            <p>此邮件由系统自动发送，请勿回复</p>
        </div>
    </div>
</body>
</html>
HTML;
        
        $result = MailHelper::send($testEmail, $subject, $body);
        
        if ($result) {
            if ($driver === 'log') {
                Response::success(['mode' => 'log', 'message' => '测试邮件已写入日志文件（storage/logs/mail_*.log）'], '测试成功（日志模式）');
            } else {
                Response::success(['mode' => 'smtp', 'message' => '测试邮件已发送至 ' . $testEmail], '测试成功');
            }
        } else {
            Response::error('邮件发送失败，请检查配置');
        }
    }
    
    private function formatDate(): string
    {
        return date('Y-m-d H:i:s');
    }
}
