<?php
// -*- coding: utf-8 -*-
/**
 * 单页活动报名登记管理系统 - API入口
 * PHP 7.4+
 */

// 设置字符编码
header('Content-Type: application/json; charset=utf-8');

// 错误处理
set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(function ($exception) {
    $msg = $exception->getMessage();
    $trace = $exception->getTraceAsString();
    error_log('[API 500] ' . $msg . "\n" . $trace);
    http_response_code(500);
    $debug = (defined('APP_DEBUG') && APP_DEBUG);
    echo json_encode([
        'code' => 500,
        'message' => $debug ? $msg : '服务器内部错误',
        'trace' => $debug ? $trace : null,
    ], JSON_UNESCAPED_UNICODE);
    exit;
});

// 加载配置
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';

// 简单的自动加载
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = dirname(__DIR__) . '/app/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
});

use App\Middleware\CorsMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\RateLimitMiddleware;
use App\Helpers\Response;

// 处理CORS
CorsMiddleware::handle();

// 获取请求路径和方法
$requestUri = $_SERVER['REQUEST_URI'];
$requestMethod = $_SERVER['REQUEST_METHOD'];

// 移除查询字符串
$path = parse_url($requestUri, PHP_URL_PATH);

// 访问频率限制（需在 $path 之后）
RateLimitMiddleware::handle($path);

// 认证检查
AuthMiddleware::handle($path);

// 加载路由
$routes = require dirname(__DIR__) . '/routes/api.php';

// 路由匹配
$matched = false;
$params = [];

foreach ($routes as $route => $handler) {
    [$method, $pattern] = explode(' ', $route, 2);
    
    if ($requestMethod !== $method) {
        continue;
    }
    
    // 将路由模式转换为正则表达式
    $regex = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $pattern);
    $regex = '#^' . $regex . '$#';
    
    if (preg_match($regex, $path, $matches)) {
        $matched = true;
        
        // 提取参数
        foreach ($matches as $key => $value) {
            if (is_string($key)) {
                $params[$key] = $value;
            }
        }
        
        // 实例化控制器并调用方法
        [$controllerName, $methodName] = $handler;
        $controllerClass = "App\\Controllers\\{$controllerName}";
        
        if (!class_exists($controllerClass)) {
            Response::serverError("Controller not found: {$controllerName}");
        }
        
        $controller = new $controllerClass();
        
        if (!method_exists($controller, $methodName)) {
            Response::serverError("Method not found: {$methodName}");
        }
        
        // 调用控制器方法
        call_user_func_array([$controller, $methodName], array_values($params));
        break;
    }
}

if (!$matched) {
    // 静态文件处理（上传的文件）
    if (strpos($path, '/uploads/') === 0) {
        $filePath = dirname(__DIR__) . '/storage' . $path;
        if (file_exists($filePath)) {
            $mimeTypes = [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
                'pdf' => 'application/pdf',
            ];
            $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
            $mimeType = $mimeTypes[$ext] ?? 'application/octet-stream';
            
            header('Content-Type: ' . $mimeType);
            header('Content-Length: ' . filesize($filePath));
            readfile($filePath);
            exit;
        }
    }
    
    Response::notFound('接口不存在');
}
