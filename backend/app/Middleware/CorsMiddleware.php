<?php
// -*- coding: utf-8 -*-
/**
 * CORS 跨域中间件
 */

namespace App\Middleware;

class CorsMiddleware
{
    /**
     * 处理CORS
     */
    public static function handle(): void
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
        
        // 设置CORS头
        header("Access-Control-Allow-Origin: " . (CORS_ORIGINS === '*' ? '*' : $origin));
        header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS, PATCH");
        header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept");
        header("Access-Control-Allow-Credentials: true");
        header("Access-Control-Max-Age: 86400");
        
        // 处理预检请求
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }
}
