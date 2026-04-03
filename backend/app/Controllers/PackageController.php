<?php
// -*- coding: utf-8 -*-
/**
 * 套餐控制器
 */

namespace App\Controllers;

use App\Models\Activity;
use App\Models\Package;
use App\Models\FormField;
use App\Helpers\Response;
use App\Helpers\Validator;

class PackageController
{
    private Activity $activityModel;
    private Package $packageModel;
    private FormField $formFieldModel;
    
    public function __construct()
    {
        $this->activityModel = new Activity();
        $this->packageModel = new Package();
        $this->formFieldModel = new FormField();
    }
    
    /**
     * 获取活动的套餐列表
     */
    public function index(int $activityId): void
    {
        $activity = $this->activityModel->find($activityId);
        
        if (!$activity) {
            Response::notFound('活动不存在');
        }
        
        $packages = $this->packageModel->getByActivityId($activityId);
        
        // 添加表单字段（与 Public 接口保持一致的解码格式）
        foreach ($packages as &$package) {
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
        }
        
        Response::success($packages);
    }
    
    /**
     * 创建套餐
     */
    public function store(int $activityId): void
    {
        $activity = $this->activityModel->find($activityId);
        
        if (!$activity) {
            Response::notFound('活动不存在');
        }
        
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        
        $validator = new Validator($data, [
            'name' => 'required|max:100',
            'payment_type' => 'in:free,fixed,custom',
        ]);
        
        if (!$validator->validate()) {
            Response::validationError($validator->getErrors());
        }
        
        // 获取最大排序值
        $packages = $this->packageModel->getByActivityId($activityId);
        $maxSort = 0;
        foreach ($packages as $package) {
            if ($package['sort_order'] > $maxSort) {
                $maxSort = $package['sort_order'];
            }
        }
        
        $id = $this->packageModel->create([
            'activity_id' => $activityId,
            'name' => $data['name'],
            'description' => $data['description'] ?? '',
            'payment_type' => $data['payment_type'] ?? 'fixed',
            'fixed_amount' => $data['fixed_amount'] ?? 0,
            'min_amount' => $data['min_amount'] ?? 0,
            'max_amount' => $data['max_amount'] ?? 0,
            'stock' => $data['stock'] ?? -1,
            'sold_count' => 0,
            'sort_order' => $maxSort + 1,
            'status' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        
        // 保存表单字段
        if (!empty($data['fields']) && is_array($data['fields'])) {
            $this->formFieldModel->saveBatch($id, $data['fields']);
        }
        
        Response::success(['id' => $id], '创建成功', 201);
    }
    
    /**
     * 套餐详情
     */
    public function show(int $id): void
    {
        $package = $this->packageModel->getWithFields($id);
        
        if (!$package) {
            Response::notFound('套餐不存在');
        }
        
        foreach ($package['fields'] ?? [] as &$field) {
            if (!empty($field['field_options'])) {
                $field['field_options'] = json_decode($field['field_options'], true);
            }
            if (!empty($field['validation_rules'])) {
                $field['validation_rules'] = json_decode($field['validation_rules'], true);
            }
        }
        
        Response::success($package);
    }
    
    /**
     * 更新套餐
     */
    public function update(int $id): void
    {
        $package = $this->packageModel->find($id);
        
        if (!$package) {
            Response::notFound('套餐不存在');
        }
        
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        
        $updateData = [];
        
        $allowedFields = [
            'name', 'description', 'payment_type',
            'fixed_amount', 'min_amount', 'max_amount',
            'stock', 'status',
        ];
        
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }
        
        if (!empty($updateData)) {
            $updateData['updated_at'] = date('Y-m-d H:i:s');
            $this->packageModel->update($id, $updateData);
        }
        
        // 更新表单字段
        if (isset($data['fields']) && is_array($data['fields'])) {
            $this->formFieldModel->saveBatch($id, $data['fields']);
        }
        
        Response::success(null, '更新成功');
    }
    
    /**
     * 删除套餐
     */
    public function destroy(int $id): void
    {
        $package = $this->packageModel->find($id);
        
        if (!$package) {
            Response::notFound('套餐不存在');
        }
        
        // 检查是否有报名记录
        $sql = "SELECT COUNT(*) as count FROM registrations WHERE package_id = ?";
        $stmt = \Database::getInstance()->prepare($sql);
        $stmt->execute([$id]);
        $count = (int)$stmt->fetch()['count'];
        
        if ($count > 0) {
            Response::error("该套餐下有 {$count} 条报名记录，无法删除");
        }
        
        // 删除表单字段
        $this->formFieldModel->deleteByPackageId($id);
        
        // 删除套餐
        $this->packageModel->delete($id);
        
        Response::success(null, '删除成功');
    }
}
