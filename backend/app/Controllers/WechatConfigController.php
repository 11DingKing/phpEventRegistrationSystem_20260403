<?php
// -*- coding: utf-8 -*-
/**
 * 微信配置控制器
 */

namespace App\Controllers;

use App\Models\WechatConfig;
use App\Helpers\Response;
use App\Middleware\AuthMiddleware;

class WechatConfigController
{
    private WechatConfig $configModel;
    
    public function __construct()
    {
        $this->configModel = new WechatConfig();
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
        
        $allowedFields = ['app_id', 'app_secret', 'mch_id', 'api_key', 'api_v3_key', 'notify_url', 'status'];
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
     * 测试配置
     */
    public function test(): void
    {
        AuthMiddleware::checkRole(['superadmin', 'admin']);
        
        $config = $this->configModel->getFullConfig();
        
        if (!$config || empty($config['app_id']) || empty($config['mch_id'])) {
            Response::error('请先完成微信支付配置');
        }
        
        // 测试获取Access Token（验证AppID和AppSecret）
        $accessTokenUrl = "https://api.weixin.qq.com/cgi-bin/token?grant_type=client_credential&appid={$config['app_id']}&secret={$config['app_secret']}";
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $accessTokenUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            Response::error('无法连接微信服务器');
        }
        
        $result = json_decode($response, true);
        
        if (isset($result['errcode']) && $result['errcode'] !== 0) {
            Response::error('配置验证失败: ' . ($result['errmsg'] ?? '未知错误'));
        }
        
        Response::success(['message' => 'AppID和AppSecret验证通过'], '配置验证成功');
    }
    
    /**
     * 上传证书
     */
    public function uploadCert(): void
    {
        AuthMiddleware::checkRole(['superadmin']);
        
        if (empty($_FILES['cert']) || empty($_FILES['key'])) {
            Response::error('请上传证书文件');
        }
        
        $certFile = $_FILES['cert'];
        $keyFile = $_FILES['key'];
        
        // 验证文件类型
        $allowedTypes = ['application/x-pem-file', 'application/octet-stream', 'text/plain'];
        
        if (!in_array($certFile['type'], $allowedTypes) || !in_array($keyFile['type'], $allowedTypes)) {
            Response::error('文件类型不正确');
        }
        
        // 读取文件内容
        $certPem = file_get_contents($certFile['tmp_name']);
        $keyPem = file_get_contents($keyFile['tmp_name']);
        
        // 验证证书格式
        if (strpos($certPem, '-----BEGIN CERTIFICATE-----') === false) {
            Response::error('证书文件格式不正确');
        }
        
        if (strpos($keyPem, '-----BEGIN PRIVATE KEY-----') === false && 
            strpos($keyPem, '-----BEGIN RSA PRIVATE KEY-----') === false) {
            Response::error('密钥文件格式不正确');
        }
        
        $this->configModel->saveCert($certPem, $keyPem);
        
        Response::success(null, '证书上传成功');
    }
}
