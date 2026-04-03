<?php
// -*- coding: utf-8 -*-
/**
 * API 访问频率限制中间件
 */

namespace App\Middleware;

use App\Helpers\FileCache;
use App\Helpers\Response;

class RateLimitMiddleware
{
    private const LIMIT_DEFAULT = 60;
    private const WINDOW_DEFAULT = 60;

    private const LIMIT_PUBLIC = 30;
    private const WINDOW_PUBLIC = 60;

    private const LIMIT_SENSITIVE = 10;
    private const WINDOW_SENSITIVE = 60;

    private const SENSITIVE_PATHS = [
        '/api/public/register',
        '/api/public/pay/',
        '/api/public/wechat/',
        '/api/auth/login',
        '/api/auth/reset-password',
        '/api/wechat/notify',
    ];

    public static function handle(string $path): void
    {
        [$limit, $window] = self::getLimitForPath($path);
        $key = self::clientKey();
        $cacheKey = "ratelimit_{$key}_" . md5($limit . $window);
        $raw = FileCache::get($cacheKey);
        $now = time();
        $data = $raw ? json_decode($raw, true) : null;
        if (!$data || ($now - ($data['start'] ?? 0)) >= $window) {
            $data = ['start' => $now, 'count' => 1];
        } else {
            $data['count'] = ($data['count'] ?? 0) + 1;
        }
        if ($data['count'] > $limit) {
            Response::error('请求过于频繁，请稍后再试', 429);
        }
        FileCache::set($cacheKey, json_encode($data), $window);
    }

    private static function getLimitForPath(string $path): array
    {
        foreach (self::SENSITIVE_PATHS as $prefix) {
            if (strpos($path, $prefix) === 0) {
                return [self::LIMIT_SENSITIVE, self::WINDOW_SENSITIVE];
            }
        }
        if (strpos($path, '/api/public/') === 0) {
            return [self::LIMIT_PUBLIC, self::WINDOW_PUBLIC];
        }
        return [self::LIMIT_DEFAULT, self::WINDOW_DEFAULT];
    }

    private static function clientKey(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
        if ($forwarded) {
            $ip = trim(explode(',', $forwarded)[0]);
        }
        $token = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        return md5($ip . '|' . substr($token, 0, 20));
    }
}
