<?php
// -*- coding: utf-8 -*-
/**
 * 管理员控制器
 */

namespace App\Controllers;

use App\Models\Admin;
use App\Models\LoginLog;
use App\Helpers\Response;
use App\Helpers\Validator;
use App\Middleware\AuthMiddleware;

class AdminController
{
    private Admin $adminModel;
    private LoginLog $loginLogModel;
    
    public function __construct()
    {
        $this->adminModel = new Admin();
        $this->loginLogModel = new LoginLog();
    }
    
    /**
     * 管理员列表
     */
    public function index(): void
    {
        AuthMiddleware::checkRole(['superadmin']);
        
        $page = (int)($_GET['page'] ?? 1);
        $pageSize = min((int)($_GET['page_size'] ?? PAGE_SIZE), MAX_PAGE_SIZE);
        
        $filters = [
            'status' => $_GET['status'] ?? null,
            'role' => $_GET['role'] ?? null,
        ];
        
        $result = $this->adminModel->getList($page, $pageSize, array_filter($filters));
        
        Response::paginate(
            $result['items'],
            $result['total'],
            $result['page'],
            $result['page_size']
        );
    }
    
    /**
     * 创建管理员
     */
    public function store(): void
    {
        AuthMiddleware::checkRole(['superadmin']);
        
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        
        $validator = new Validator($data, [
            'username' => 'required|min:3|max:50',
            'password' => 'required|min:6',
            'email' => 'email',
            'role' => 'in:superadmin,admin,operator',
        ]);
        
        if (!$validator->validate()) {
            Response::validationError($validator->getErrors());
        }
        
        // 检查用户名是否已存在
        if ($this->adminModel->findByUsername($data['username'])) {
            Response::error('用户名已存在');
        }
        
        // 检查邮箱是否已存在
        if (!empty($data['email']) && $this->adminModel->findByEmail($data['email'])) {
            Response::error('邮箱已被使用');
        }
        
        $id = $this->adminModel->create([
            'username' => $data['username'],
            'password' => $this->adminModel->hashPassword($data['password']),
            'email' => $data['email'] ?? null,
            'real_name' => $data['real_name'] ?? null,
            'role' => $data['role'] ?? 'admin',
            'status' => $data['status'] ?? 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        
        Response::success(['id' => $id], '创建成功', 201);
    }
    
    /**
     * 管理员详情
     */
    public function show(int $id): void
    {
        AuthMiddleware::checkRole(['superadmin']);
        
        $admin = $this->adminModel->find($id);
        
        if (!$admin) {
            Response::notFound('管理员不存在');
        }
        
        unset($admin['password']);
        
        Response::success($admin);
    }
    
    /**
     * 更新管理员
     */
    public function update(int $id): void
    {
        AuthMiddleware::checkRole(['superadmin']);
        
        $admin = $this->adminModel->find($id);
        
        if (!$admin) {
            Response::notFound('管理员不存在');
        }
        
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        
        $updateData = [];
        
        if (isset($data['email'])) {
            // 检查邮箱是否被其他用户使用
            $existing = $this->adminModel->findByEmail($data['email']);
            if ($existing && $existing['id'] != $id) {
                Response::error('邮箱已被使用');
            }
            $updateData['email'] = $data['email'];
        }
        
        if (isset($data['real_name'])) {
            $updateData['real_name'] = $data['real_name'];
        }
        
        if (isset($data['role'])) {
            $updateData['role'] = $data['role'];
        }
        
        if (isset($data['status'])) {
            $updateData['status'] = $data['status'];
        }
        
        if (!empty($data['password'])) {
            $updateData['password'] = $this->adminModel->hashPassword($data['password']);
        }
        
        if (!empty($updateData)) {
            $updateData['updated_at'] = date('Y-m-d H:i:s');
            $this->adminModel->update($id, $updateData);
        }
        
        Response::success(null, '更新成功');
    }
    
    /**
     * 删除管理员
     */
    public function destroy(int $id): void
    {
        AuthMiddleware::checkRole(['superadmin']);
        
        $currentUserId = AuthMiddleware::getCurrentUserId();
        
        if ($id == $currentUserId) {
            Response::error('不能删除自己的账号');
        }
        
        $admin = $this->adminModel->find($id);
        
        if (!$admin) {
            Response::notFound('管理员不存在');
        }
        
        $this->adminModel->delete($id);
        
        Response::success(null, '删除成功');
    }
    
    /**
     * 获取登录日志
     */
    public function logs(int $id): void
    {
        AuthMiddleware::checkRole(['superadmin']);
        
        $admin = $this->adminModel->find($id);
        
        if (!$admin) {
            Response::notFound('管理员不存在');
        }
        
        $limit = min((int)($_GET['limit'] ?? 20), 100);
        $logs = $this->loginLogModel->getByAdminId($id, $limit);
        
        Response::success($logs);
    }
}
