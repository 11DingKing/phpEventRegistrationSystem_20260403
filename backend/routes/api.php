<?php
// -*- coding: utf-8 -*-
/**
 * API 路由配置
 */

return [
    // 认证
    'POST /api/auth/login' => ['AuthController', 'login'],
    'POST /api/auth/logout' => ['AuthController', 'logout'],
    'GET /api/auth/profile' => ['AuthController', 'profile'],
    'PUT /api/auth/password' => ['AuthController', 'changePassword'],
    'POST /api/auth/reset-password' => ['AuthController', 'resetPasswordRequest'],
    'POST /api/auth/reset-password/confirm' => ['AuthController', 'resetPasswordConfirm'],
    
    // 仪表盘
    'GET /api/dashboard/stats' => ['DashboardController', 'stats'],
    
    // 管理员
    'GET /api/admins' => ['AdminController', 'index'],
    'POST /api/admins' => ['AdminController', 'store'],
    'GET /api/admins/{id}' => ['AdminController', 'show'],
    'PUT /api/admins/{id}' => ['AdminController', 'update'],
    'DELETE /api/admins/{id}' => ['AdminController', 'destroy'],
    'GET /api/admins/{id}/logs' => ['AdminController', 'logs'],
    
    // 活动
    'GET /api/activities' => ['ActivityController', 'index'],
    'POST /api/activities' => ['ActivityController', 'store'],
    'GET /api/activities/{id}' => ['ActivityController', 'show'],
    'PUT /api/activities/{id}' => ['ActivityController', 'update'],
    'DELETE /api/activities/{id}' => ['ActivityController', 'destroy'],
    'POST /api/activities/{id}/publish' => ['ActivityController', 'publish'],
    'POST /api/activities/{id}/offline' => ['ActivityController', 'offline'],
    'POST /api/activities/{id}/copy' => ['ActivityController', 'copy'],
    'GET /api/activities/{id}/stats' => ['ActivityController', 'stats'],
    
    // 轮播图
    'GET /api/activities/{id}/banners' => ['BannerController', 'index'],
    'POST /api/activities/{id}/banners' => ['BannerController', 'store'],
    'PUT /api/activities/{id}/banners/sort' => ['BannerController', 'sort'],
    'PUT /api/banners/{id}' => ['BannerController', 'update'],
    'DELETE /api/banners/{id}' => ['BannerController', 'destroy'],
    
    // 套餐
    'GET /api/activities/{id}/packages' => ['PackageController', 'index'],
    'POST /api/activities/{id}/packages' => ['PackageController', 'store'],
    'GET /api/packages/{id}' => ['PackageController', 'show'],
    'PUT /api/packages/{id}' => ['PackageController', 'update'],
    'DELETE /api/packages/{id}' => ['PackageController', 'destroy'],
    
    // 表单字段
    'GET /api/packages/{id}/fields' => ['FormFieldController', 'index'],
    'POST /api/packages/{id}/fields' => ['FormFieldController', 'saveBatch'],
    'PUT /api/packages/{id}/fields/sort' => ['FormFieldController', 'sort'],
    'GET /api/form-fields/types' => ['FormFieldController', 'fieldTypes'],
    
    // 报名记录
    'GET /api/registrations' => ['RegistrationController', 'index'],
    'GET /api/registrations/stats' => ['RegistrationController', 'stats'],
    'GET /api/registrations/activity/{id}/stats' => ['RegistrationController', 'activityStats'],
    'POST /api/registrations/export' => ['RegistrationController', 'export'],
    'GET /api/registrations/{id}' => ['RegistrationController', 'show'],
    'PUT /api/registrations/{id}/status' => ['RegistrationController', 'updateStatus'],
    
    // 微信配置
    'GET /api/wechat/config' => ['WechatConfigController', 'show'],
    'PUT /api/wechat/config' => ['WechatConfigController', 'update'],
    'POST /api/wechat/config/test' => ['WechatConfigController', 'test'],
    'POST /api/wechat/config/cert' => ['WechatConfigController', 'uploadCert'],
    
    // 邮件配置
    'GET /api/mail/config' => ['MailConfigController', 'show'],
    'PUT /api/mail/config' => ['MailConfigController', 'update'],
    'POST /api/mail/config/test' => ['MailConfigController', 'test'],
    
    // 文件上传
    'POST /api/upload/image' => ['UploadController', 'image'],
    'POST /api/upload/file' => ['UploadController', 'file'],
    
    // 前台公开接口
    'GET /api/public/health' => ['PublicController', 'health'],
    'GET /api/public/activity/{slug}' => ['PublicController', 'activity'],
    'POST /api/public/register' => ['PublicController', 'register'],
    'POST /api/public/upload' => ['PublicController', 'uploadFile'],
    'GET /api/public/order/{order_no}' => ['PublicController', 'orderStatus'],
    'POST /api/public/pay/{order_no}' => ['PublicController', 'pay'],
    'GET /api/public/wechat/app-id' => ['PublicController', 'wechatAppId'],
    'GET /api/public/wechat/openid' => ['PublicController', 'wechatOpenId'],
    'POST /api/public/wechat/config' => ['PublicController', 'wechatConfig'],
    
    // 微信支付回调
    'POST /api/wechat/notify' => ['WechatPayController', 'notify'],
];
