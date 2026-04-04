<?php
// -*- coding: utf-8 -*-
/**
 * 微信支付回调控制器
 */

namespace App\Controllers;

use App\Models\Registration;
use App\Models\Package;
use App\Models\WechatConfig;
use App\Helpers\Response;
use App\Services\MailService;

class WechatPayController
{
    private Registration $registrationModel;
    private Package $packageModel;
    private WechatConfig $wechatConfigModel;
    
    public function __construct()
    {
        $this->registrationModel = new Registration();
        $this->packageModel = new Package();
        $this->wechatConfigModel = new WechatConfig();
    }
    
    /**
     * 支付结果通知
     */
    public function notify(): void
    {
        // 获取通知数据
        $xmlData = file_get_contents('php://input');
        
        if (empty($xmlData)) {
            $this->responseXml('FAIL', '无效的请求');
            return;
        }
        
        // 解析XML
        $data = $this->parseXml($xmlData);
        
        if (!$data || $data['return_code'] !== 'SUCCESS') {
            $this->responseXml('FAIL', '数据解析失败');
            return;
        }
        
        // 验证签名
        $config = $this->wechatConfigModel->getFullConfig();
        if (!$this->verifySign($data, $config['api_key'])) {
            $this->responseXml('FAIL', '签名验证失败');
            return;
        }
        
        // 获取订单
        $orderNo = $data['out_trade_no'] ?? '';
        $registration = $this->registrationModel->findByOrderNo($orderNo);
        
        if (!$registration) {
            $this->responseXml('FAIL', '订单不存在');
            return;
        }
        
        // 检查订单状态，避免重复处理
        if ($registration['payment_status'] === Registration::STATUS_PAID) {
            $this->responseXml('SUCCESS', 'OK');
            return;
        }
        
        // 验证金额（转换为分进行比较）
        $totalFee = (int)($data['total_fee'] ?? 0);
        $orderAmount = (int)($registration['amount'] * 100);
        
        if ($totalFee !== $orderAmount) {
            error_log("支付金额不匹配: 订单 {$orderNo}, 期望 {$orderAmount}, 实际 {$totalFee}");
            $this->responseXml('FAIL', '金额不匹配');
            return;
        }
        
        // 检查业务结果
        if ($data['result_code'] !== 'SUCCESS') {
            error_log("支付失败: 订单 {$orderNo}, 错误: " . ($data['err_code_des'] ?? '未知'));
            $this->responseXml('SUCCESS', 'OK'); // 即使失败也返回成功，避免微信重复通知
            return;
        }
        
        // 更新订单状态
        $transactionId = $data['transaction_id'] ?? '';
        $this->registrationModel->updatePaymentStatus(
            $registration['id'],
            Registration::STATUS_PAID,
            $transactionId
        );
        
        // 增加套餐销量
        $this->packageModel->incrementSoldCount($registration['package_id']);
        
        // 发送支付成功邮件
        try {
            $mailService = new MailService();
            $mailService->sendPaymentSuccess($this->registrationModel, $registration['id']);
        } catch (\Exception $e) {
            error_log("发送邮件失败: " . $e->getMessage());
        }
        
        // 记录日志
        error_log("支付成功: 订单 {$orderNo}, 微信交易号 {$transactionId}");
        
        $this->responseXml('SUCCESS', 'OK');
    }
    
    /**
     * 解析XML
     */
    private function parseXml(string $xml): ?array
    {
        libxml_disable_entity_loader(true);
        $data = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA);
        
        if (!$data) {
            return null;
        }
        
        return json_decode(json_encode($data), true);
    }
    
    /**
     * 验证签名
     */
    private function verifySign(array $data, string $key): bool
    {
        $sign = $data['sign'] ?? '';
        unset($data['sign']);
        
        // 按字典序排序
        ksort($data);
        
        // 拼接字符串
        $stringA = '';
        foreach ($data as $k => $v) {
            if ($v !== '' && $k !== 'sign') {
                $stringA .= "{$k}={$v}&";
            }
        }
        $stringSignTemp = $stringA . "key={$key}";
        
        // 计算签名
        $calculatedSign = strtoupper(md5($stringSignTemp));
        
        return $sign === $calculatedSign;
    }
    
    /**
     * 返回XML响应
     */
    private function responseXml(string $returnCode, string $returnMsg): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        echo "<xml><return_code><![CDATA[{$returnCode}]]></return_code><return_msg><![CDATA[{$returnMsg}]]></return_msg></xml>";
        exit;
    }
}
