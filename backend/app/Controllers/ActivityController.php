<?php
// -*- coding: utf-8 -*-
/**
 * 活动控制器
 */

namespace App\Controllers;

use App\Models\Activity;
use App\Models\ActivityBanner;
use App\Models\Package;
use App\Helpers\Response;
use App\Helpers\Validator;
use App\Middleware\AuthMiddleware;

class ActivityController
{
    private Activity $activityModel;
    private ActivityBanner $bannerModel;
    private Package $packageModel;
    
    public function __construct()
    {
        $this->activityModel = new Activity();
        $this->bannerModel = new ActivityBanner();
        $this->packageModel = new Package();
    }
    
    /**
     * 活动列表
     */
    public function index(): void
    {
        $page = (int)($_GET['page'] ?? 1);
        $pageSize = min((int)($_GET['page_size'] ?? PAGE_SIZE), MAX_PAGE_SIZE);
        
        $filters = [
            'status' => $_GET['status'] ?? null,
            'keyword' => $_GET['keyword'] ?? null,
        ];
        
        $result = $this->activityModel->getList($page, $pageSize, array_filter($filters, fn($v) => $v !== null && $v !== ''));
        
        Response::paginate(
            $result['items'],
            $result['total'],
            $result['page'],
            $result['page_size']
        );
    }
    
    /**
     * 创建活动
     */
    public function store(): void
    {
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        
        $validator = new Validator($data, [
            'title' => 'required|max:200',
        ]);
        
        if (!$validator->validate()) {
            Response::validationError($validator->getErrors());
        }
        
        // 生成slug
        $slug = !empty($data['slug']) ? $data['slug'] : $this->activityModel->generateSlug($data['title']);
        
        // 检查slug是否已存在
        if ($this->activityModel->findBySlug($slug)) {
            $slug = $this->activityModel->generateSlug($data['title']);
        }
        
        $id = $this->activityModel->create([
            'title' => $data['title'],
            'slug' => $slug,
            'description' => $data['description'] ?? '',
            'content' => $data['content'] ?? '',
            'cover_image' => $data['cover_image'] ?? '',
            'share_title' => $data['share_title'] ?? $data['title'],
            'share_desc' => $data['share_desc'] ?? '',
            'share_image' => $data['share_image'] ?? '',
            'status' => Activity::STATUS_DRAFT,
            'start_time' => $data['start_time'] ?? null,
            'end_time' => $data['end_time'] ?? null,
            'view_count' => 0,
            'created_by' => AuthMiddleware::getCurrentUserId(),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        
        Response::success(['id' => $id, 'slug' => $slug], '创建成功', 201);
    }
    
    /**
     * 活动详情
     */
    public function show(int $id): void
    {
        $activity = $this->activityModel->find($id);
        
        if (!$activity) {
            Response::notFound('活动不存在');
        }
        
        // 获取轮播图
        $activity['banners'] = $this->bannerModel->getByActivityId($id);
        
        // 获取套餐
        $activity['packages'] = $this->packageModel->getByActivityId($id);
        
        Response::success($activity);
    }
    
    /**
     * 更新活动
     */
    public function update(int $id): void
    {
        $activity = $this->activityModel->find($id);
        
        if (!$activity) {
            Response::notFound('活动不存在');
        }
        
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        
        $updateData = [];
        
        $allowedFields = [
            'title', 'description', 'content', 'cover_image',
            'share_title', 'share_desc', 'share_image',
            'start_time', 'end_time',
        ];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }
        
        // 如果修改了slug
        if (!empty($data['slug']) && $data['slug'] !== $activity['slug']) {
            $existing = $this->activityModel->findBySlug($data['slug']);
            if ($existing && $existing['id'] != $id) {
                Response::error('活动链接已被使用');
            }
            $updateData['slug'] = $data['slug'];
        }
        
        if (!empty($updateData)) {
            $updateData['updated_at'] = date('Y-m-d H:i:s');
            $this->activityModel->update($id, $updateData);
        }
        
        Response::success(null, '更新成功');
    }
    
    /**
     * 删除活动
     */
    public function destroy(int $id): void
    {
        $activity = $this->activityModel->find($id);
        
        if (!$activity) {
            Response::notFound('活动不存在');
        }
        
        // 检查是否有报名记录
        $registrationCount = $this->activityModel->getRegistrationCount($id);
        if ($registrationCount > 0) {
            Response::error("该活动下有 {$registrationCount} 条报名记录，无法删除。请先处理相关报名数据。");
        }
        
        // 删除关联数据
        $this->bannerModel->deleteByActivityId($id);
        $this->packageModel->deleteByActivityId($id);
        
        // 删除活动
        $this->activityModel->delete($id);
        
        Response::success(null, '删除成功');
    }
    
    /**
     * 发布活动
     */
    public function publish(int $id): void
    {
        $activity = $this->activityModel->find($id);
        
        if (!$activity) {
            Response::notFound('活动不存在');
        }
        
        if ($activity['status'] == Activity::STATUS_PUBLISHED) {
            Response::error('活动已经发布');
        }
        
        // 检查是否配置了套餐
        $packages = $this->packageModel->getByActivityId($id);
        if (empty($packages)) {
            Response::error('请先配置至少一个套餐');
        }
        
        $this->activityModel->update($id, [
            'status' => Activity::STATUS_PUBLISHED,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        
        Response::success(null, '发布成功');
    }
    
    /**
     * 下架活动
     */
    public function offline(int $id): void
    {
        $activity = $this->activityModel->find($id);
        
        if (!$activity) {
            Response::notFound('活动不存在');
        }
        
        if ($activity['status'] == Activity::STATUS_OFFLINE) {
            Response::error('活动已经下架');
        }
        
        $this->activityModel->update($id, [
            'status' => Activity::STATUS_OFFLINE,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        
        Response::success(null, '下架成功');
    }
    
    /**
     * 复制活动
     */
    public function copy(int $id): void
    {
        $newId = $this->activityModel->copy($id);
        
        if (!$newId) {
            Response::notFound('活动不存在');
        }
        
        Response::success(['id' => $newId], '复制成功');
    }
    
    /**
     * 活动统计
     */
    public function stats(int $id): void
    {
        $stats = $this->activityModel->getStats($id);
        
        if (empty($stats)) {
            Response::notFound('活动不存在');
        }
        
        Response::success($stats);
    }
}
