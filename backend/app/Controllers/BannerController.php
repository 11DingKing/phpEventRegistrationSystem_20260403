<?php
// -*- coding: utf-8 -*-
/**
 * 轮播图控制器
 */

namespace App\Controllers;

use App\Models\Activity;
use App\Models\ActivityBanner;
use App\Helpers\Response;
use App\Helpers\Validator;

class BannerController
{
    private Activity $activityModel;
    private ActivityBanner $bannerModel;
    
    public function __construct()
    {
        $this->activityModel = new Activity();
        $this->bannerModel = new ActivityBanner();
    }
    
    /**
     * 获取活动的轮播图
     */
    public function index(int $activityId): void
    {
        $activity = $this->activityModel->find($activityId);
        
        if (!$activity) {
            Response::notFound('活动不存在');
        }
        
        $banners = $this->bannerModel->getByActivityId($activityId);
        
        Response::success($banners);
    }
    
    /**
     * 添加轮播图
     */
    public function store(int $activityId): void
    {
        $activity = $this->activityModel->find($activityId);
        
        if (!$activity) {
            Response::notFound('活动不存在');
        }
        
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        
        $validator = new Validator($data, [
            'image_url' => 'required|url',
        ]);
        
        if (!$validator->validate()) {
            Response::validationError($validator->getErrors());
        }
        
        // 获取最大排序值
        $banners = $this->bannerModel->getByActivityId($activityId);
        $maxSort = 0;
        foreach ($banners as $banner) {
            if ($banner['sort_order'] > $maxSort) {
                $maxSort = $banner['sort_order'];
            }
        }
        
        $id = $this->bannerModel->create([
            'activity_id' => $activityId,
            'image_url' => $data['image_url'],
            'link_url' => $data['link_url'] ?? '',
            'sort_order' => $maxSort + 1,
            'status' => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        
        Response::success(['id' => $id], '添加成功', 201);
    }
    
    /**
     * 更新轮播图
     */
    public function update(int $id): void
    {
        $banner = $this->bannerModel->find($id);
        
        if (!$banner) {
            Response::notFound('轮播图不存在');
        }
        
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        
        $updateData = [];
        
        if (isset($data['image_url'])) {
            $updateData['image_url'] = $data['image_url'];
        }
        
        if (isset($data['link_url'])) {
            $updateData['link_url'] = $data['link_url'];
        }
        
        if (isset($data['status'])) {
            $updateData['status'] = $data['status'];
        }
        
        if (!empty($updateData)) {
            $this->bannerModel->update($id, $updateData);
        }
        
        Response::success(null, '更新成功');
    }
    
    /**
     * 删除轮播图
     */
    public function destroy(int $id): void
    {
        $banner = $this->bannerModel->find($id);
        
        if (!$banner) {
            Response::notFound('轮播图不存在');
        }
        
        $this->bannerModel->delete($id);
        
        Response::success(null, '删除成功');
    }
    
    /**
     * 排序轮播图
     */
    public function sort(int $activityId): void
    {
        $activity = $this->activityModel->find($activityId);
        
        if (!$activity) {
            Response::notFound('活动不存在');
        }
        
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        
        if (empty($data['items']) || !is_array($data['items'])) {
            Response::error('参数错误');
        }
        
        $this->bannerModel->updateSort($activityId, $data['items']);
        
        Response::success(null, '排序成功');
    }
}
