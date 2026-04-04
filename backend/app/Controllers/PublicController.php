<?php
// -*- coding: utf-8 -*-
/**
 * 前台公开接口控制器
 */

namespace App\Controllers;

use App\Models\Activity;
use App\Models\ActivityBanner;
use App\Models\Package;
use App\Models\FormField;
use App\Models\Registration;
use App\Models\WechatConfig;
use App\Helpers\Response;
use App\Helpers\FileCache;
use App\Services\WechatPayService;
use App\Services\MailService;

class PublicController
{
    private Activity $activityModel;
    private ActivityBanner $bannerModel;
    private Package $packageModel;
    private FormField $formFieldModel;
    private Registration $registrationModel;
    private WechatConfig $wechatConfigModel;
    
    public function __construct()
    {
        $this->activityModel = new Activity();
        $this->bannerModel = new ActivityBanner();
        $this->packageModel = new Package();
        $this->formFieldModel = new FormField();
        $this->registrationModel = new Registration();
        $this->wechatConfigModel = new WechatConfig();
    }
    
    /**
     * 健康检查（供 Docker/K8s 等使用）
     */
    public function health(): void
    {
        Response::success(['status' => 'ok', 'time' => date('Y-m-d H:i:s')], 'OK');
    }
    
    /**
     * 获取活动页面数据
     */
    public function activity(string $slug): void
    {
        $activity = $this->activityModel->findBySlug($slug);
        
        if (!$activity) {
            Response::notFound('活动不存在');
        }
        
        // 检查是否是预览模式
        $isPreview = isset($_GET['preview']) && $_GET['preview'] == '1';
        
        // 检查活动状态（预览模式跳过状态检查）
        if (!$isPreview && $activity['status'] != Activity::STATUS_PUBLISHED) {
            Response::error('活动未发布或已下架', 403);
        }
        
        // 增加浏览量（预览模式不增加）
        if (!$isPreview) {
            $this->activityModel->incrementViewCount($activity['id']);
        }
        
        // 标记预览模式
        $activity['is_preview'] = $isPreview;
        
        // 获取轮播图
        $activity['banners'] = $this->bannerModel->getByActivityId($activity['id']);
        
        // 获取套餐（含表单字段）
        $packages = $this->packageModel->getByActivityId($activity['id']);
        foreach ($packages as &$package) {
            // 只返回启用的套餐
            if ($package['status'] != 1) {
                continue;
            }
            
            $fields = $this->formFieldModel->getByPackageId($package['id']);
            foreach ($fields as &$field) {
                if (!empty($field['field_options'])) {
                    $field['field_options'] = json_decode($field['field_options'], true);
                }
                if (!empty($field['validation_rules'])) {
                    $field['validation_rules'] = json_decode($field['validation_rules'], true);
                }
            }
            $package['fields'] = $fields;
            
            // 计算剩余库存
            if ($package['stock'] > 0) {
                $package['remaining'] = max(0, $package['stock'] - $package['sold_count']);
            } else {
                $package['remaining'] = -1; // 不限
            }
        }
        
        $activity['packages'] = array_values(array_filter($packages, fn($p) => $p['status'] == 1));
        
        // 分享配置
        $activity['share'] = [
            'title' => $activity['share_title'] ?: $activity['title'],
            'desc' => $activity['share_desc'] ?: $activity['description'],
            'imgUrl' => $activity['share_image'] ?: $activity['cover_image'],
        ];
        
        Response::success($activity);
    }
    
    /**
     * 提交报名
     */
    public function register(): void
    {
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        
        // 验证必要参数
        if (empty($data['activity_id']) || empty($data['package_id'])) {
            Response::error('参数错误');
        }
        
        // 验证活动
        $activity = $this->activityModel->find($data['activity_id']);
        if (!$activity || $activity['status'] != Activity::STATUS_PUBLISHED) {
            Response::error('活动不存在或已下架');
        }
        
        // 验证套餐
        $package = $this->packageModel->find($data['package_id']);
        if (!$package || $package['activity_id'] != $activity['id'] || $package['status'] != 1) {
            Response::error('套餐不存在或已下架');
        }
        
        // 检查库存
        if (!$this->packageModel->checkStock($package['id'])) {
            Response::error('该套餐已售罄');
        }
        
        // 验证表单数据
        $formData = $data['form_data'] ?? [];
        $errors = $this->formFieldModel->validateFormData($package['id'], $formData);
        if (!empty($errors)) {
            Response::validationError($errors);
        }
        
        // 计算金额
        $amount = 0;
        if ($package['payment_type'] === 'fixed') {
            $amount = (float)$package['fixed_amount'];
        } elseif ($package['payment_type'] === 'custom') {
            $amount = (float)($data['amount'] ?? 0);
            if ($amount < $package['min_amount'] || ($package['max_amount'] > 0 && $amount > $package['max_amount'])) {
                Response::error("金额必须在 {$package['min_amount']} - {$package['max_amount']} 之间");
            }
        }
        // free类型金额为0
        
        // 生成订单号
        $orderNo = $this->registrationModel->generateOrderNo();
        
        // 创建报名记录
        $registrationId = $this->registrationModel->create([
            'activity_id' => $activity['id'],
            'package_id' => $package['id'],
            'order_no' => $orderNo,
            'form_data' => json_encode($formData, JSON_UNESCAPED_UNICODE),
            'amount' => $amount,
            'payment_status' => $amount > 0 ? Registration::STATUS_PENDING : Registration::STATUS_PAID,
            'ip_address' => $this->getClientIp(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        
        // 如果是免费套餐，直接增加销量
        if ($amount == 0) {
            $this->packageModel->incrementSoldCount($package['id']);
        }
        
        // 发送报名成功邮件
        try {
            $mailService = new MailService();
            if ($amount == 0) {
                $mailService->sendPaymentSuccess($this->registrationModel, $registrationId);
            } else {
                $mailService->sendRegistrationSuccess($this->registrationModel, $registrationId);
            }
        } catch (\Exception $e) {
            error_log("发送邮件失败: " . $e->getMessage());
        }
        
        Response::success([
            'order_no' => $orderNo,
            'amount' => $amount,
            'need_pay' => $amount > 0,
        ], '报名成功');
    }
    
    /**
     * 获取订单状态
     */
    public function orderStatus(string $orderNo): void
    {
        $this->registrationModel->closeExpiredPending();
        $registration = $this->registrationModel->findByOrderNo($orderNo);
        
        if (!$registration) {
            Response::notFound('订单不存在');
        }
        
        Response::success([
            'order_no' => $registration['order_no'],
            'amount' => $registration['amount'],
            'payment_status' => $registration['payment_status'],
            'paid_at' => $registration['paid_at'],
        ]);
    }
    
    /**
     * 发起支付
     */
    public function pay(string $orderNo): void
    {
        $registration = $this->registrationModel->findByOrderNo($orderNo);
        
        if (!$registration) {
            Response::notFound('订单不存在');
        }
        
        if ($registration['payment_status'] !== Registration::STATUS_PENDING) {
            Response::error('订单状态不正确');
        }
        
        if ($registration['amount'] <= 0) {
            Response::error('该订单无需支付');
        }
        
        // Mock 模式：直接模拟支付成功，无需微信配置
        if (defined('WECHAT_PAY_MOCK') && WECHAT_PAY_MOCK) {
            $this->registrationModel->updatePaymentStatus(
                $registration['id'],
                Registration::STATUS_PAID,
                'MOCK_' . $orderNo . '_' . time()
            );
            $this->packageModel->incrementSoldCount($registration['package_id']);
            
            // 发送支付成功邮件
            try {
                $mailService = new MailService();
                $mailService->sendPaymentSuccess($this->registrationModel, $registration['id']);
            } catch (\Exception $e) {
                error_log("发送邮件失败: " . $e->getMessage());
            }
            
            Response::success(['mock' => true], '模拟支付成功');
            return;
        }
        
        // 获取微信支付配置
        if (!$this->wechatConfigModel->isConfigured()) {
            Response::error('微信支付未配置');
        }
        
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        $openid = $data['openid'] ?? null;
        
        if (empty($openid)) {
            Response::error('请先获取微信授权');
        }
        
        // 保存openid
        $this->registrationModel->update($registration['id'], [
            'wechat_openid' => $openid,
        ]);
        
        // 获取活动信息
        $activity = $this->activityModel->find($registration['activity_id']);
        
        // 调用微信支付
        $wechatPayService = new WechatPayService();
        $payParams = $wechatPayService->createOrder([
            'out_trade_no' => $orderNo,
            'total_fee' => (int)($registration['amount'] * 100), // 转换为分
            'body' => mb_substr($activity['title'], 0, 32),
            'openid' => $openid,
        ]);
        
        if (!$payParams) {
            Response::error('创建支付订单失败');
        }
        
        Response::success($payParams);
    }
    
    /**
     * 获取微信 AppID（用于前端拼接 OAuth 授权链接）
     * Mock 模式下返回 mock: true，前端显示「模拟支付」按钮
     */
    public function wechatAppId(): void
    {
        if (defined('WECHAT_PAY_MOCK') && WECHAT_PAY_MOCK) {
            Response::success(['app_id' => '', 'mock' => true]);
            return;
        }
        $config = $this->wechatConfigModel->getFullConfig();
        if (!$config || empty($config['app_id'])) {
            Response::success(['app_id' => '']);
            return;
        }
        Response::success(['app_id' => $config['app_id']]);
    }
    
    /**
     * 通过 code 换取 openid（微信 OAuth 回调后前端调用）
     */
    public function wechatOpenId(): void
    {
        $code = $_GET['code'] ?? '';
        if (empty($code)) {
            Response::error('缺少 code 参数');
        }
        
        $config = $this->wechatConfigModel->getFullConfig();
        if (!$config || empty($config['app_id']) || empty($config['app_secret'])) {
            Response::error('微信配置不完整');
        }
        
        $url = "https://api.weixin.qq.com/sns/oauth2/access_token?appid={$config['app_id']}&secret={$config['app_secret']}&code={$code}&grant_type=authorization_code";
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        $result = json_decode($response, true);
        
        if (empty($result['openid'])) {
            $errmsg = $result['errmsg'] ?? '获取 openid 失败';
            Response::error($errmsg);
        }
        
        Response::success(['openid' => $result['openid']]);
    }
    
    /**
     * 获取微信JS-SDK配置
     */
    public function wechatConfig(): void
    {
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        $url = $data['url'] ?? '';
        
        if (empty($url)) {
            Response::error('缺少URL参数');
        }
        
        $config = $this->wechatConfigModel->getFullConfig();
        
        if (!$config || empty($config['app_id']) || empty($config['app_secret'])) {
            Response::error('微信配置不完整');
        }
        
        // 获取access_token
        $accessToken = $this->getWechatAccessToken($config['app_id'], $config['app_secret']);
        if (!$accessToken) {
            Response::error('获取access_token失败');
        }
        
        // 获取jsapi_ticket
        $ticket = $this->getJsapiTicket($config['app_id'], $accessToken);
        if (!$ticket) {
            Response::error('获取jsapi_ticket失败');
        }
        
        // 生成签名
        $timestamp = time();
        $nonceStr = md5(uniqid(mt_rand(), true));
        
        $signStr = "jsapi_ticket={$ticket}&noncestr={$nonceStr}&timestamp={$timestamp}&url={$url}";
        $signature = sha1($signStr);
        
        Response::success([
            'appId' => $config['app_id'],
            'timestamp' => $timestamp,
            'nonceStr' => $nonceStr,
            'signature' => $signature,
        ]);
    }
    
    /**
     * 获取微信 access_token（带缓存，默认 7000 秒，微信有效期 7200）
     */
    private function getWechatAccessToken(string $appId, string $appSecret): ?string
    {
        $cacheKey = "wechat_access_token_{$appId}";
        $cached = FileCache::get($cacheKey);
        if ($cached) {
            return $cached;
        }
        $url = "https://api.weixin.qq.com/cgi-bin/token?grant_type=client_credential&appid={$appId}&secret={$appSecret}";
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($ch);
        curl_close($ch);
        $result = json_decode($response, true);
        $token = $result['access_token'] ?? null;
        if ($token) {
            FileCache::set($cacheKey, $token, 7000);
        }
        return $token;
    }
    
    /**
     * 获取 jsapi_ticket（带缓存，默认 7000 秒）
     */
    private function getJsapiTicket(string $appId, string $accessToken): ?string
    {
        $cacheKey = "wechat_jsapi_ticket_{$appId}";
        $cached = FileCache::get($cacheKey);
        if ($cached) {
            return $cached;
        }
        $url = "https://api.weixin.qq.com/cgi-bin/ticket/getticket?access_token={$accessToken}&type=jsapi";
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($ch);
        curl_close($ch);
        $result = json_decode($response, true);
        $ticket = $result['ticket'] ?? null;
        if ($ticket) {
            FileCache::set($cacheKey, $ticket, 7000);
        }
        return $ticket;
    }
    
    /**
     * 公开文件上传（报名表单等场景，无需登录）
     */
    public function uploadFile(): void
    {
        if (empty($_FILES['file'])) {
            Response::error('请选择要上传的文件');
        }
        
        $file = $_FILES['file'];
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errorMessages = [
                UPLOAD_ERR_INI_SIZE => '文件大小超过系统限制',
                UPLOAD_ERR_FORM_SIZE => '文件大小超过表单限制',
                UPLOAD_ERR_PARTIAL => '文件上传不完整',
                UPLOAD_ERR_NO_FILE => '没有文件被上传',
                UPLOAD_ERR_NO_TMP_DIR => '缺少临时目录',
                UPLOAD_ERR_CANT_WRITE => '无法写入文件',
            ];
            Response::error($errorMessages[$file['error']] ?? '上传失败');
        }
        
        if ($file['size'] > UPLOAD_MAX_SIZE) {
            Response::error('文件大小不能超过 ' . (UPLOAD_MAX_SIZE / 1024 / 1024) . 'MB');
        }
        
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ALLOWED_EXTENSIONS)) {
            Response::error('不支持的文件类型');
        }
        
        $dateDir = date('Y/m');
        $newName = date('YmdHis') . '_' . substr(md5(uniqid(mt_rand(), true)), 0, 8) . '.' . $extension;
        $relativePath = "{$dateDir}/{$newName}";
        $fullPath = UPLOAD_PATH . $relativePath;
        
        $dir = dirname($fullPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        
        if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
            Response::error('文件保存失败');
        }
        
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $baseUrl = "{$protocol}://{$host}";
        $url = $baseUrl . '/uploads/' . $relativePath;
        
        Response::success([
            'url' => $url,
            'name' => $file['name'],
            'size' => $file['size'],
            'type' => $file['type'],
        ], '上传成功');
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
        
        return '0.0.0.0';
    }
}
