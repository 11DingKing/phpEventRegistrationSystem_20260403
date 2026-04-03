<?php
// -*- coding: utf-8 -*-
/**
 * 文件上传控制器
 */

namespace App\Controllers;

use App\Helpers\Response;
use App\Middleware\AuthMiddleware;

class UploadController
{
    /**
     * 上传图片
     */
    public function image(): void
    {
        $this->upload(['jpg', 'jpeg', 'png', 'gif', 'webp']);
    }
    
    /**
     * 上传文件
     */
    public function file(): void
    {
        $this->upload(ALLOWED_EXTENSIONS);
    }
    
    /**
     * 通用上传处理
     */
    private function upload(array $allowedExtensions): void
    {
        if (empty($_FILES['file'])) {
            Response::error('请选择要上传的文件');
        }
        
        $file = $_FILES['file'];
        
        // 检查上传错误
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
        
        // 检查文件大小
        if ($file['size'] > UPLOAD_MAX_SIZE) {
            Response::error('文件大小不能超过 ' . (UPLOAD_MAX_SIZE / 1024 / 1024) . 'MB');
        }
        
        // 获取文件扩展名
        $originalName = $file['name'];
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        
        // 检查扩展名
        if (!in_array($extension, $allowedExtensions)) {
            Response::error('不支持的文件类型');
        }
        
        // 生成新文件名
        $dateDir = date('Y/m');
        $newName = date('YmdHis') . '_' . substr(md5(uniqid(mt_rand(), true)), 0, 8) . '.' . $extension;
        $relativePath = "{$dateDir}/{$newName}";
        $fullPath = UPLOAD_PATH . $relativePath;
        
        // 确保目录存在
        $dir = dirname($fullPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        
        // 移动文件
        if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
            Response::error('文件保存失败');
        }
        
        // 始终返回相对路径，由前端使用自身 origin 拼接，避免后端获取不到真实端口的问题
        $url = '/uploads/' . $relativePath;
        
        // 记录上传
        $this->logUpload($originalName, $newName, $relativePath, $file['type'], $file['size']);
        
        Response::success([
            'url' => $url,
            'name' => $originalName,
            'size' => $file['size'],
            'type' => $file['type'],
        ], '上传成功');
    }
    
    /**
     * 获取基础URL
     */
    private function getBaseUrl(): string
    {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return "{$protocol}://{$host}";
    }
    
    /**
     * 记录上传日志
     */
    private function logUpload(string $originalName, string $fileName, string $filePath, string $mimeType, int $fileSize): void
    {
        $db = \Database::getInstance();
        
        $stmt = $db->prepare("
            INSERT INTO uploads (original_name, file_name, file_path, file_type, file_size, mime_type, uploaded_by, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        
        $stmt->execute([
            $originalName,
            $fileName,
            $filePath,
            $extension,
            $fileSize,
            $mimeType,
            AuthMiddleware::getCurrentUserId(),
            date('Y-m-d H:i:s'),
        ]);
    }
}
