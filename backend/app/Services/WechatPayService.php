<?php
// -*- coding: utf-8 -*-
/**
 * 微信支付服务
 */

namespace App\Services;

use App\Models\WechatConfig;

class WechatPayService
{
    private ?array $config = null;
    
    public function __construct()
    {
        $configModel = new WechatConfig();
        $this->config = $configModel->getFullConfig();
    }
    
    /**
     * 创建支付订单
     */
    public function createOrder(array $params): ?array
    {
        if (!$this->config || empty($this->config['app_id'])) {
            return null;
        }
        
        $unifiedOrderData = [
            'appid' => $this->config['app_id'],
            'mch_id' => $this->config['mch_id'],
            'nonce_str' => $this->generateNonceStr(),
            'body' => $params['body'],
            'out_trade_no' => $params['out_trade_no'],
            'total_fee' => $params['total_fee'],
            'spbill_create_ip' => $this->getClientIp(),
            'notify_url' => $this->config['notify_url'] ?: WECHAT_NOTIFY_URL,
            'trade_type' => 'JSAPI',
            'openid' => $params['openid'],
        ];
        
        // 签名
        $unifiedOrderData['sign'] = $this->sign($unifiedOrderData);
        
        // 发送请求
        $xml = $this->arrayToXml($unifiedOrderData);
        $response = $this->postXml('https://api.mch.weixin.qq.com/pay/unifiedorder', $xml);
        
        if (!$response) {
            error_log('微信支付统一下单失败：请求失败');
            return null;
        }
        
        $result = $this->parseXml($response);
        
        if (!$result || $result['return_code'] !== 'SUCCESS') {
            error_log('微信支付统一下单失败：' . ($result['return_msg'] ?? '未知错误'));
            return null;
        }
        
        if ($result['result_code'] !== 'SUCCESS') {
            error_log('微信支付统一下单失败：' . ($result['err_code_des'] ?? '未知错误'));
            return null;
        }
        
        // 生成JS支付参数
        $prepayId = $result['prepay_id'];
        $jsApiParams = [
            'appId' => $this->config['app_id'],
            'timeStamp' => (string)time(),
            'nonceStr' => $this->generateNonceStr(),
            'package' => "prepay_id={$prepayId}",
            'signType' => 'MD5',
        ];
        
        $jsApiParams['paySign'] = $this->sign($jsApiParams);
        
        return $jsApiParams;
    }
    
    /**
     * 查询订单
     */
    public function queryOrder(string $outTradeNo): ?array
    {
        if (!$this->config) {
            return null;
        }
        
        $data = [
            'appid' => $this->config['app_id'],
            'mch_id' => $this->config['mch_id'],
            'out_trade_no' => $outTradeNo,
            'nonce_str' => $this->generateNonceStr(),
        ];
        
        $data['sign'] = $this->sign($data);
        
        $xml = $this->arrayToXml($data);
        $response = $this->postXml('https://api.mch.weixin.qq.com/pay/orderquery', $xml);
        
        if (!$response) {
            return null;
        }
        
        return $this->parseXml($response);
    }
    
    /**
     * 申请退款
     */
    public function refund(array $params): ?array
    {
        if (!$this->config || empty($this->config['cert_pem'])) {
            return null;
        }
        
        $data = [
            'appid' => $this->config['app_id'],
            'mch_id' => $this->config['mch_id'],
            'nonce_str' => $this->generateNonceStr(),
            'out_trade_no' => $params['out_trade_no'],
            'out_refund_no' => $params['out_refund_no'],
            'total_fee' => $params['total_fee'],
            'refund_fee' => $params['refund_fee'],
        ];
        
        $data['sign'] = $this->sign($data);
        
        $xml = $this->arrayToXml($data);
        $response = $this->postXmlWithCert('https://api.mch.weixin.qq.com/secapi/pay/refund', $xml);
        
        if (!$response) {
            return null;
        }
        
        return $this->parseXml($response);
    }
    
    /**
     * 生成签名
     */
    private function sign(array $data): string
    {
        ksort($data);
        
        $stringA = '';
        foreach ($data as $key => $value) {
            if ($value !== '' && $key !== 'sign') {
                $stringA .= "{$key}={$value}&";
            }
        }
        
        $stringSignTemp = $stringA . "key=" . $this->config['api_key'];
        
        return strtoupper(md5($stringSignTemp));
    }
    
    /**
     * 生成随机字符串
     */
    private function generateNonceStr(int $length = 32): string
    {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $str = '';
        for ($i = 0; $i < $length; $i++) {
            $str .= $chars[mt_rand(0, strlen($chars) - 1)];
        }
        return $str;
    }
    
    /**
     * 数组转XML
     */
    private function arrayToXml(array $data): string
    {
        $xml = '<xml>';
        foreach ($data as $key => $value) {
            $xml .= "<{$key}><![CDATA[{$value}]]></{$key}>";
        }
        $xml .= '</xml>';
        return $xml;
    }
    
    /**
     * XML转数组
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
     * 发送XML请求
     */
    private function postXml(string $url, string $xml): ?string
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $xml);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/xml']);
        
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            error_log("微信支付请求失败: {$error}");
            return null;
        }
        
        return $response;
    }
    
    /**
     * 发送带证书的XML请求
     */
    private function postXmlWithCert(string $url, string $xml): ?string
    {
        // 保存证书到临时文件
        $certFile = tempnam(sys_get_temp_dir(), 'wechat_cert_');
        $keyFile = tempnam(sys_get_temp_dir(), 'wechat_key_');
        
        file_put_contents($certFile, $this->config['cert_pem']);
        file_put_contents($keyFile, $this->config['key_pem']);
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $xml);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_SSLCERT, $certFile);
        curl_setopt($ch, CURLOPT_SSLKEY, $keyFile);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/xml']);
        
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        
        // 删除临时文件
        unlink($certFile);
        unlink($keyFile);
        
        if ($error) {
            error_log("微信支付请求失败: {$error}");
            return null;
        }
        
        return $response;
    }
    
    /**
     * 获取客户端IP
     */
    private function getClientIp(): string
    {
        $headers = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
        
        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                return explode(',', $_SERVER[$header])[0];
            }
        }
        
        return '127.0.0.1';
    }
}
