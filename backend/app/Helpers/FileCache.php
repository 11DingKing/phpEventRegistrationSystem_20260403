<?php
// -*- coding: utf-8 -*-
/**
 * 简单文件缓存（用于 access_token、jsapi_ticket 等）
 */

namespace App\Helpers;

class FileCache
{
    private static string $dir;

    private static function getDir(): string
    {
        if (!isset(self::$dir)) {
            self::$dir = dirname(__DIR__, 2) . '/storage/cache';
            if (!is_dir(self::$dir)) {
                mkdir(self::$dir, 0755, true);
            }
        }
        return self::$dir;
    }

    public static function get(string $key): ?string
    {
        $file = self::getDir() . '/' . md5($key) . '.cache';
        if (!file_exists($file)) {
            return null;
        }
        $raw = @file_get_contents($file);
        if ($raw === false) {
            return null;
        }
        $data = @unserialize($raw);
        if (!is_array($data) || !isset($data['v'], $data['e'])) {
            return null;
        }
        if ($data['e'] < time()) {
            @unlink($file);
            return null;
        }
        return $data['v'];
    }

    public static function set(string $key, string $value, int $ttl = 3600): bool
    {
        $file = self::getDir() . '/' . md5($key) . '.cache';
        $data = ['v' => $value, 'e' => time() + $ttl];
        return file_put_contents($file, serialize($data), LOCK_EX) !== false;
    }
}
