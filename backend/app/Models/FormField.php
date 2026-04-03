<?php
// -*- coding: utf-8 -*-
/**
 * 表单字段模型
 */

namespace App\Models;

class FormField extends BaseModel
{
    protected static string $table = 'form_fields';
    
    // 字段类型
    const TYPE_TEXT = 'text';
    const TYPE_TEXTAREA = 'textarea';
    const TYPE_NUMBER = 'number';
    const TYPE_EMAIL = 'email';
    const TYPE_PHONE = 'phone';
    const TYPE_SELECT = 'select';
    const TYPE_RADIO = 'radio';
    const TYPE_CHECKBOX = 'checkbox';
    const TYPE_DATE = 'date';
    const TYPE_FILE = 'file';
    const TYPE_LOCATION = 'location';
    
    /**
     * 获取套餐的表单字段
     */
    public function getByPackageId(int $packageId): array
    {
        return $this->all(['package_id' => $packageId], 'sort_order ASC, id ASC');
    }
    
    /**
     * 批量保存字段
     */
    public function saveBatch(int $packageId, array $fields): bool
    {
        // 先删除现有字段
        $this->deleteByPackageId($packageId);
        
        // 插入新字段
        foreach ($fields as $index => $field) {
            $this->create([
                'package_id' => $packageId,
                'field_name' => $field['field_name'],
                'field_label' => $field['field_label'],
                'field_type' => $field['field_type'] ?? 'text',
                'field_options' => isset($field['field_options']) ? json_encode($field['field_options']) : null,
                'validation_rules' => isset($field['validation_rules']) ? json_encode($field['validation_rules']) : null,
                'placeholder' => $field['placeholder'] ?? '',
                'default_value' => $field['default_value'] ?? '',
                'is_required' => $field['is_required'] ?? 0,
                'sort_order' => $index,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
        
        return true;
    }
    
    /**
     * 删除套餐的所有字段
     */
    public function deleteByPackageId(int $packageId): bool
    {
        $sql = "DELETE FROM form_fields WHERE package_id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$packageId]);
    }
    
    /**
     * 验证表单数据
     */
    public function validateFormData(int $packageId, array $data): array
    {
        $fields = $this->getByPackageId($packageId);
        $errors = [];
        
        foreach ($fields as $field) {
            $name = $field['field_name'];
            $label = $field['field_label'];
            $value = $data[$name] ?? null;
            
            // 必填验证
            if ($field['is_required'] && ($value === null || $value === '' || (is_array($value) && empty($value)))) {
                $errors[$name] = "{$label}不能为空";
                continue;
            }
            
            if ($value === null || $value === '') {
                continue;
            }
            
            // 类型验证
            switch ($field['field_type']) {
                case 'email':
                    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $errors[$name] = "{$label}格式不正确";
                    }
                    break;
                    
                case 'phone':
                    if (!preg_match('/^1[3-9]\d{9}$/', $value)) {
                        $errors[$name] = "{$label}格式不正确";
                    }
                    break;
                    
                case 'number':
                    if (!is_numeric($value)) {
                        $errors[$name] = "{$label}必须是数字";
                    }
                    break;
                    
                case 'checkbox':
                    if (!is_array($value)) {
                        $errors[$name] = "{$label}必须为多选值";
                    } else {
                        $options = !empty($field['field_options'])
                            ? (is_string($field['field_options']) ? json_decode($field['field_options'], true) : $field['field_options'])
                            : [];
                        if (!empty($options)) {
                            foreach ($value as $v) {
                                if (!in_array($v, $options)) {
                                    $errors[$name] = "{$label}包含无效选项";
                                    break;
                                }
                            }
                        }
                    }
                    break;
                    
                case 'file':
                    if (!is_string($value) || empty($value)) {
                        $errors[$name] = "请上传{$label}";
                    }
                    break;
                    
                case 'location':
                    if (!is_string($value) || mb_strlen(trim($value)) < 2) {
                        $errors[$name] = "请填写{$label}";
                    }
                    break;
            }
            
            // 自定义验证规则
            if (!empty($field['validation_rules'])) {
                $rules = is_string($field['validation_rules']) 
                    ? json_decode($field['validation_rules'], true) 
                    : $field['validation_rules'];
                
                if (!empty($rules['min']) && is_numeric($value) && $value < $rules['min']) {
                    $errors[$name] = "{$label}不能小于{$rules['min']}";
                }
                
                if (!empty($rules['max']) && is_numeric($value) && $value > $rules['max']) {
                    $errors[$name] = "{$label}不能大于{$rules['max']}";
                }
                
                if (!empty($rules['minLength']) && mb_strlen($value) < $rules['minLength']) {
                    $errors[$name] = "{$label}长度不能少于{$rules['minLength']}个字符";
                }
                
                if (!empty($rules['maxLength']) && mb_strlen($value) > $rules['maxLength']) {
                    $errors[$name] = "{$label}长度不能超过{$rules['maxLength']}个字符";
                }
                
                if (!empty($rules['pattern']) && !preg_match($rules['pattern'], $value)) {
                    $errors[$name] = "{$label}格式不正确";
                }
            }
        }
        
        return $errors;
    }
}
