<?php
// -*- coding: utf-8 -*-
/**
 * 数据验证类
 */

namespace App\Helpers;

class Validator
{
    private array $errors = [];
    private array $data;
    private array $rules;
    
    public function __construct(array $data, array $rules)
    {
        $this->data = $data;
        $this->rules = $rules;
    }
    
    /**
     * 执行验证
     */
    public function validate(): bool
    {
        $this->errors = [];
        
        foreach ($this->rules as $field => $rules) {
            $value = $this->data[$field] ?? null;
            $ruleList = is_string($rules) ? explode('|', $rules) : $rules;
            
            foreach ($ruleList as $rule) {
                $this->applyRule($field, $value, $rule);
            }
        }
        
        return empty($this->errors);
    }
    
    /**
     * 应用单条规则
     */
    private function applyRule(string $field, $value, string $rule): void
    {
        $params = [];
        if (strpos($rule, ':') !== false) {
            [$rule, $paramStr] = explode(':', $rule, 2);
            $params = explode(',', $paramStr);
        }
        
        $label = $this->getLabel($field);
        
        switch ($rule) {
            case 'required':
                if ($value === null || $value === '' || (is_array($value) && empty($value))) {
                    $this->addError($field, "{$label}不能为空");
                }
                break;
                
            case 'email':
                if ($value && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, "{$label}格式不正确");
                }
                break;
                
            case 'phone':
                if ($value && !preg_match('/^1[3-9]\d{9}$/', $value)) {
                    $this->addError($field, "{$label}格式不正确");
                }
                break;
                
            case 'min':
                $min = (int)($params[0] ?? 0);
                if (is_string($value) && mb_strlen($value) < $min) {
                    $this->addError($field, "{$label}长度不能少于{$min}个字符");
                } elseif (is_numeric($value) && $value < $min) {
                    $this->addError($field, "{$label}不能小于{$min}");
                }
                break;
                
            case 'max':
                $max = (int)($params[0] ?? 0);
                if (is_string($value)) {
                    // 字符串按长度校验
                    if (mb_strlen($value) > $max) {
                        $this->addError($field, "{$label}长度不能超过{$max}个字符");
                    }
                } elseif (is_numeric($value) && $value > $max) {
                    $this->addError($field, "{$label}不能大于{$max}");
                }
                break;
                
            case 'numeric':
                if ($value && !is_numeric($value)) {
                    $this->addError($field, "{$label}必须是数字");
                }
                break;
                
            case 'integer':
                if ($value && !filter_var($value, FILTER_VALIDATE_INT)) {
                    $this->addError($field, "{$label}必须是整数");
                }
                break;
                
            case 'in':
                if ($value && !in_array($value, $params)) {
                    $this->addError($field, "{$label}值不在允许范围内");
                }
                break;
                
            case 'regex':
                $pattern = $params[0] ?? '';
                if ($value && !preg_match($pattern, $value)) {
                    $this->addError($field, "{$label}格式不正确");
                }
                break;
                
            case 'url':
                if ($value && !filter_var($value, FILTER_VALIDATE_URL)) {
                    $this->addError($field, "{$label}必须是有效的URL");
                }
                break;
                
            case 'date':
                if ($value && !strtotime($value)) {
                    $this->addError($field, "{$label}必须是有效的日期");
                }
                break;
                
            case 'array':
                if ($value !== null && !is_array($value)) {
                    $this->addError($field, "{$label}必须是数组");
                }
                break;
        }
    }
    
    /**
     * 添加错误信息
     */
    private function addError(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }
        $this->errors[$field][] = $message;
    }
    
    /**
     * 获取字段标签
     */
    private function getLabel(string $field): string
    {
        $labels = [
            'username' => '用户名',
            'password' => '密码',
            'email' => '邮箱',
            'phone' => '手机号',
            'title' => '标题',
            'name' => '名称',
            'content' => '内容',
            'amount' => '金额',
            'status' => '状态',
        ];
        
        return $labels[$field] ?? $field;
    }
    
    /**
     * 获取错误信息
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
    
    /**
     * 获取第一个错误
     */
    public function getFirstError(): ?string
    {
        foreach ($this->errors as $fieldErrors) {
            return $fieldErrors[0] ?? null;
        }
        return null;
    }
}
