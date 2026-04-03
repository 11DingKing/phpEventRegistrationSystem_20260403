<?php
// -*- coding: utf-8 -*-
/**
 * 基础模型类
 */

namespace App\Models;

use Database;
use PDO;

abstract class BaseModel
{
    protected static string $table = '';
    protected static string $primaryKey = 'id';
    protected PDO $db;
    
    public function __construct()
    {
        $this->db = Database::getInstance();
    }
    
    /**
     * 根据ID查找
     */
    public function find(int $id): ?array
    {
        $table = static::$table;
        $pk = static::$primaryKey;
        
        $stmt = $this->db->prepare("SELECT * FROM {$table} WHERE {$pk} = ?");
        $stmt->execute([$id]);
        
        $result = $stmt->fetch();
        return $result ?: null;
    }
    
    /**
     * 查询所有
     */
    public function all(array $conditions = [], string $orderBy = 'id DESC'): array
    {
        $table = static::$table;
        $sql = "SELECT * FROM {$table}";
        $params = [];
        
        if (!empty($conditions)) {
            $where = [];
            foreach ($conditions as $key => $value) {
                if (is_array($value)) {
                    $placeholders = implode(',', array_fill(0, count($value), '?'));
                    $where[] = "{$key} IN ({$placeholders})";
                    $params = array_merge($params, $value);
                } else {
                    $where[] = "{$key} = ?";
                    $params[] = $value;
                }
            }
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        
        $sql .= " ORDER BY {$orderBy}";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll();
    }
    
    /**
     * 分页查询
     */
    public function paginate(int $page = 1, int $pageSize = 20, array $conditions = [], string $orderBy = 'id DESC'): array
    {
        $table = static::$table;
        $offset = ($page - 1) * $pageSize;
        
        // 构建查询条件
        $whereClause = '';
        $params = [];
        
        if (!empty($conditions)) {
            $where = [];
            foreach ($conditions as $key => $value) {
                if (is_array($value)) {
                    if (isset($value['operator'])) {
                        $where[] = "{$key} {$value['operator']} ?";
                        $params[] = $value['value'];
                    } else {
                        $placeholders = implode(',', array_fill(0, count($value), '?'));
                        $where[] = "{$key} IN ({$placeholders})";
                        $params = array_merge($params, $value);
                    }
                } elseif ($value === null) {
                    $where[] = "{$key} IS NULL";
                } else {
                    $where[] = "{$key} = ?";
                    $params[] = $value;
                }
            }
            $whereClause = " WHERE " . implode(' AND ', $where);
        }
        
        // 查询总数
        $countSql = "SELECT COUNT(*) as total FROM {$table}{$whereClause}";
        $stmt = $this->db->prepare($countSql);
        $stmt->execute($params);
        $total = (int)$stmt->fetch()['total'];
        
        // 查询数据
        $sql = "SELECT * FROM {$table}{$whereClause} ORDER BY {$orderBy} LIMIT {$pageSize} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll();
        
        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
        ];
    }
    
    /**
     * 创建记录
     */
    public function create(array $data): int
    {
        $table = static::$table;
        
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        
        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_values($data));
        
        return (int)$this->db->lastInsertId();
    }
    
    /**
     * 更新记录
     */
    public function update(int $id, array $data): bool
    {
        $table = static::$table;
        $pk = static::$primaryKey;
        
        $set = implode(', ', array_map(fn($k) => "{$k} = ?", array_keys($data)));
        
        $sql = "UPDATE {$table} SET {$set} WHERE {$pk} = ?";
        
        $params = array_values($data);
        $params[] = $id;
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }
    
    /**
     * 删除记录
     */
    public function delete(int $id): bool
    {
        $table = static::$table;
        $pk = static::$primaryKey;
        
        $stmt = $this->db->prepare("DELETE FROM {$table} WHERE {$pk} = ?");
        return $stmt->execute([$id]);
    }
    
    /**
     * 根据条件查找单条
     */
    public function findBy(array $conditions): ?array
    {
        $table = static::$table;
        
        $where = [];
        $params = [];
        foreach ($conditions as $key => $value) {
            $where[] = "{$key} = ?";
            $params[] = $value;
        }
        
        $whereClause = implode(' AND ', $where);
        $sql = "SELECT * FROM {$table} WHERE {$whereClause} LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        
        $result = $stmt->fetch();
        return $result ?: null;
    }
    
    /**
     * 统计数量
     */
    public function count(array $conditions = []): int
    {
        $table = static::$table;
        $sql = "SELECT COUNT(*) as total FROM {$table}";
        $params = [];
        
        if (!empty($conditions)) {
            $where = [];
            foreach ($conditions as $key => $value) {
                if (is_array($value) && isset($value['operator'])) {
                    $where[] = "{$key} {$value['operator']} ?";
                    $params[] = $value['value'];
                } else {
                    $where[] = "{$key} = ?";
                    $params[] = $value;
                }
            }
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        
        return (int)$stmt->fetch()['total'];
    }
    
    /**
     * 执行原生SQL
     */
    public function query(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * 执行原生SQL（无返回）
     */
    public function execute(string $sql, array $params = []): bool
    {
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }
}
