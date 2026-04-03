<?php
// -*- coding: utf-8 -*-
/**
 * 表单字段控制器
 */

namespace App\Controllers;

use App\Models\Package;
use App\Models\FormField;
use App\Helpers\Response;

class FormFieldController
{
    private Package $packageModel;
    private FormField $formFieldModel;
    
    public function __construct()
    {
        $this->packageModel = new Package();
        $this->formFieldModel = new FormField();
    }
    
    /**
     * 获取套餐的表单字段
     */
    public function index(int $packageId): void
    {
        $package = $this->packageModel->find($packageId);
        
        if (!$package) {
            Response::notFound('套餐不存在');
        }
        
        $fields = $this->formFieldModel->getByPackageId($packageId);
        
        // 解析JSON字段
        foreach ($fields as &$field) {
            if (!empty($field['field_options'])) {
                $field['field_options'] = json_decode($field['field_options'], true);
            }
            if (!empty($field['validation_rules'])) {
                $field['validation_rules'] = json_decode($field['validation_rules'], true);
            }
        }
        
        Response::success($fields);
    }
    
    /**
     * 批量保存字段
     */
    public function saveBatch(int $packageId): void
    {
        $package = $this->packageModel->find($packageId);
        
        if (!$package) {
            Response::notFound('套餐不存在');
        }
        
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        
        if (!isset($data['fields']) || !is_array($data['fields'])) {
            Response::error('参数错误');
        }
        
        // 验证字段数据
        foreach ($data['fields'] as $index => $field) {
            if (empty($field['field_name'])) {
                Response::error("第 " . ($index + 1) . " 个字段缺少字段名");
            }
            if (empty($field['field_label'])) {
                Response::error("第 " . ($index + 1) . " 个字段缺少标签");
            }
        }
        
        $this->formFieldModel->saveBatch($packageId, $data['fields']);
        
        Response::success(null, '保存成功');
    }
    
    /**
     * 排序字段
     */
    public function sort(int $packageId): void
    {
        $package = $this->packageModel->find($packageId);
        
        if (!$package) {
            Response::notFound('套餐不存在');
        }
        
        $data = json_decode(file_get_contents('php://input'), true) ?: [];
        
        if (empty($data['items']) || !is_array($data['items'])) {
            Response::error('参数错误');
        }
        
        foreach ($data['items'] as $item) {
            $this->formFieldModel->update($item['id'], ['sort_order' => $item['sort_order']]);
        }
        
        Response::success(null, '排序成功');
    }
    
    /**
     * 获取可用的字段类型
     */
    public function fieldTypes(): void
    {
        $types = [
            ['value' => 'text', 'label' => '单行文本'],
            ['value' => 'textarea', 'label' => '多行文本'],
            ['value' => 'number', 'label' => '数字'],
            ['value' => 'email', 'label' => '邮箱'],
            ['value' => 'phone', 'label' => '手机号'],
            ['value' => 'select', 'label' => '下拉选择'],
            ['value' => 'radio', 'label' => '单选框'],
            ['value' => 'checkbox', 'label' => '复选框'],
            ['value' => 'date', 'label' => '日期'],
            ['value' => 'file', 'label' => '文件上传'],
            ['value' => 'location', 'label' => '地理位置'],
        ];
        
        Response::success($types);
    }
}
