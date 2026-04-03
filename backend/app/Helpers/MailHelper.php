<?php
// -*- coding: utf-8 -*-
/**
 * 邮件发送辅助类
 * 支持 mail() 或 log 模式（开发环境写入日志文件）
 */

namespace App\Helpers;

class MailHelper
{
    /**
     * 发送邮件
     * @param string $to 收件人邮箱
     * @param string $subject 邮件主题
     * @param string $body 邮件正文（支持 HTML）
     * @return bool 是否发送成功
     */
    public static function send(string $to, string $subject, string $body): bool
    {
        $driver = getenv('MAIL_DRIVER') ?: 'log';

        if ($driver === 'mail') {
            return self::sendViaMail($to, $subject, $body);
        }

        // 默认 log 模式：写入 storage/logs/mail_YYYY-MM-DD.log
        return self::sendToLog($to, $subject, $body);
    }

    private static function sendToLog(string $to, string $subject, string $body): bool
    {
        $logDir = dirname(__DIR__, 2) . '/storage/logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        $logFile = $logDir . '/mail_' . date('Y-m-d') . '.log';
        $content = sprintf(
            "[%s] To: %s | Subject: %s\n%s\n---\n",
            date('Y-m-d H:i:s'),
            $to,
            $subject,
            strip_tags($body)
        );
        return file_put_contents($logFile, $content, FILE_APPEND | LOCK_EX) !== false;
    }

    private static function sendViaMail(string $to, string $subject, string $body): bool
    {
        $from = getenv('MAIL_FROM_ADDRESS') ?: 'noreply@example.com';
        $fromName = getenv('MAIL_FROM_NAME') ?: '活动报名系统';
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . $fromName . ' <' . $from . '>',
        ];
        return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $headers));
    }
}
