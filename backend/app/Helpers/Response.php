<?php
// -*- coding: utf-8 -*-
/**
 * 统一响应类
 */

namespace App\Helpers;

class Response
{
    /**
     * 成功响应
     */
    public static function success($data = null, string $message = '操作成功', int $code = 200): void
    {
        self::json([
            'code' => $code,
            'message' => $message,
            'data' => $data,
        ], $code);
    }
    
    /**
     * 分页数据响应
     */
    public static function paginate(array $items, int $total, int $page, int $pageSize): void
    {
        self::json([
            'code' => 200,
            'message' => '获取成功',
            'data' => [
                'items' => $items,
                'pagination' => [
                    'total' => $total,
                    'page' => $page,
                    'page_size' => $pageSize,
                    'total_pages' => ceil($total / $pageSize),
                ],
            ],
        ]);
    }
    
    /**
     * 错误响应
     */
    public static function error(string $message = '操作失败', int $code = 400, $data = null): void
    {
        self::json([
            'code' => $code,
            'message' => $message,
            'data' => $data,
        ], $code);
    }
    
    /**
     * 401 未授权
     */
    public static function unauthorized(string $message = '未授权，请先登录'): void
    {
        self::error($message, 401);
    }
    
    /**
     * 403 禁止访问
     */
    public static function forbidden(string $message = '没有权限执行此操作'): void
    {
        self::error($message, 403);
    }
    
    /**
     * 404 未找到
     */
    public static function notFound(string $message = '资源不存在'): void
    {
        self::error($message, 404);
    }
    
    /**
     * 422 验证错误
     */
    public static function validationError(array $errors, string $message = '数据验证失败'): void
    {
        self::json([
            'code' => 422,
            'message' => $message,
            'errors' => $errors,
        ], 422);
    }
    
    /**
     * 500 服务器错误
     */
    public static function serverError(string $message = '服务器内部错误'): void
    {
        self::error($message, 500);
    }
    
    /**
     * 输出JSON
     */
    private static function json(array $data, int $httpCode = 200): void
    {
        http_response_code($httpCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
