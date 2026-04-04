<?php
// -*- coding: utf-8 -*-
/**
 * 邮件发送辅助类
 * 支持 log、mail、smtp 三种模式
 */

namespace App\Helpers;

use App\Models\MailConfig;

class MailHelper
{
    private static ?array $config = null;
    
    /**
     * 获取邮件配置（优先从数据库读取，其次从环境变量读取）
     */
    private static function getConfig(): array
    {
        if (self::$config !== null) {
            return self::$config;
        }
        
        // 尝试从数据库读取配置
        try {
            $configModel = new MailConfig();
            $dbConfig = $configModel->getFullConfig();
            
            if ($dbConfig && !empty($dbConfig['mail_driver'])) {
                self::$config = [
                    'driver' => $dbConfig['mail_driver'] ?? 'log',
                    'smtp_host' => $dbConfig['smtp_host'] ?? '',
                    'smtp_port' => $dbConfig['smtp_port'] ?? 25,
                    'smtp_username' => $dbConfig['smtp_username'] ?? '',
                    'smtp_password' => $dbConfig['smtp_password'] ?? '',
                    'smtp_encryption' => $dbConfig['smtp_encryption'] ?? '',
                    'from_address' => $dbConfig['mail_from_address'] ?: getenv('MAIL_FROM_ADDRESS') ?: 'noreply@example.com',
                    'from_name' => $dbConfig['mail_from_name'] ?: getenv('MAIL_FROM_NAME') ?: '活动报名系统',
                ];
                return self::$config;
            }
        } catch (\Exception $e) {
            // 数据库读取失败，继续使用环境变量
        }
        
        // 从环境变量读取
        self::$config = [
            'driver' => getenv('MAIL_DRIVER') ?: 'log',
            'smtp_host' => getenv('MAIL_HOST') ?: '',
            'smtp_port' => getenv('MAIL_PORT') ?: 25,
            'smtp_username' => getenv('MAIL_USERNAME') ?: '',
            'smtp_password' => getenv('MAIL_PASSWORD') ?: '',
            'smtp_encryption' => getenv('MAIL_ENCRYPTION') ?: '',
            'from_address' => getenv('MAIL_FROM_ADDRESS') ?: 'noreply@example.com',
            'from_name' => getenv('MAIL_FROM_NAME') ?: '活动报名系统',
        ];
        
        return self::$config;
    }
    
    /**
     * 发送邮件
     * @param string $to 收件人邮箱
     * @param string $subject 邮件主题
     * @param string $body 邮件正文（支持 HTML）
     * @return bool 是否发送成功
     */
    public static function send(string $to, string $subject, string $body): bool
    {
        $config = self::getConfig();
        $driver = $config['driver'];

        if ($driver === 'smtp') {
            return self::sendViaSmtp($to, $subject, $body, $config);
        }
        
        if ($driver === 'mail') {
            return self::sendViaMail($to, $subject, $body, $config);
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

    private static function sendViaMail(string $to, string $subject, string $body, array $config): bool
    {
        $from = $config['from_address'];
        $fromName = $config['from_name'];
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . $fromName . ' <' . $from . '>',
        ];
        return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $headers));
    }
    
    /**
     * 使用 SMTP 发送邮件
     */
    private static function sendViaSmtp(string $to, string $subject, string $body, array $config): bool
    {
        $host = $config['smtp_host'];
        $port = (int)$config['smtp_port'];
        $username = $config['smtp_username'];
        $password = $config['smtp_password'];
        $encryption = $config['smtp_encryption'];
        $from = $config['from_address'];
        $fromName = $config['from_name'];
        
        if (empty($host) || empty($port)) {
            error_log("SMTP 配置不完整: host={$host}, port={$port}");
            return false;
        }
        
        // 构建邮件头
        $eol = "\r\n";
        $boundary = md5(uniqid(time()));
        
        $headers = [];
        $headers[] = "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <{$from}>";
        $headers[] = "To: <{$to}>";
        $headers[] = "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=";
        $headers[] = "MIME-Version: 1.0";
        $headers[] = "Content-Type: text/html; charset=UTF-8";
        $headers[] = "Content-Transfer-Encoding: base64";
        
        // 编码邮件正文
        $encodedBody = chunk_split(base64_encode($body));
        
        // 构建完整邮件内容
        $message = implode($eol, $headers) . $eol . $eol . $encodedBody;
        
        // 连接 SMTP 服务器
        $socket = null;
        $timeout = 30;
        
        try {
            // 根据加密类型选择连接方式
            if ($encryption === 'ssl') {
                $socket = @fsockopen('ssl://' . $host, $port, $errno, $errstr, $timeout);
            } else {
                $socket = @fsockopen($host, $port, $errno, $errstr, $timeout);
            }
            
            if (!$socket) {
                error_log("无法连接 SMTP 服务器: {$host}:{$port}, 错误: {$errstr}");
                return false;
            }
            
            stream_set_timeout($socket, $timeout);
            
            // 读取欢迎信息
            $response = fgets($socket, 515);
            if (substr($response, 0, 3) !== '220') {
                error_log("SMTP 服务器返回错误: {$response}");
                fclose($socket);
                return false;
            }
            
            // EHLO
            fputs($socket, "EHLO " . gethostname() . $eol);
            $response = self::readResponse($socket);
            if (substr($response, 0, 3) !== '250') {
                // 尝试 HELO
                fputs($socket, "HELO " . gethostname() . $eol);
                $response = self::readResponse($socket);
                if (substr($response, 0, 3) !== '250') {
                    error_log("EHLO/HELO 失败: {$response}");
                    fclose($socket);
                    return false;
                }
            }
            
            // STARTTLS（如果需要）
            if ($encryption === 'tls') {
                fputs($socket, "STARTTLS" . $eol);
                $response = self::readResponse($socket);
                if (substr($response, 0, 3) === '220') {
                    stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                    
                    // 重新 EHLO
                    fputs($socket, "EHLO " . gethostname() . $eol);
                    self::readResponse($socket);
                }
            }
            
            // 认证（如果需要）
            if (!empty($username) && !empty($password)) {
                fputs($socket, "AUTH LOGIN" . $eol);
                $response = self::readResponse($socket);
                if (substr($response, 0, 3) !== '334') {
                    error_log("AUTH LOGIN 失败: {$response}");
                    fclose($socket);
                    return false;
                }
                
                fputs($socket, base64_encode($username) . $eol);
                $response = self::readResponse($socket);
                if (substr($response, 0, 3) !== '334') {
                    error_log("用户名认证失败: {$response}");
                    fclose($socket);
                    return false;
                }
                
                fputs($socket, base64_encode($password) . $eol);
                $response = self::readResponse($socket);
                if (substr($response, 0, 3) !== '235') {
                    error_log("密码认证失败: {$response}");
                    fclose($socket);
                    return false;
                }
            }
            
            // MAIL FROM
            fputs($socket, "MAIL FROM:<{$from}>" . $eol);
            $response = self::readResponse($socket);
            if (substr($response, 0, 3) !== '250') {
                error_log("MAIL FROM 失败: {$response}");
                fclose($socket);
                return false;
            }
            
            // RCPT TO
            fputs($socket, "RCPT TO:<{$to}>" . $eol);
            $response = self::readResponse($socket);
            if (substr($response, 0, 3) !== '250' && substr($response, 0, 3) !== '251') {
                error_log("RCPT TO 失败: {$response}");
                fclose($socket);
                return false;
            }
            
            // DATA
            fputs($socket, "DATA" . $eol);
            $response = self::readResponse($socket);
            if (substr($response, 0, 3) !== '354') {
                error_log("DATA 失败: {$response}");
                fclose($socket);
                return false;
            }
            
            // 发送邮件内容
            fputs($socket, $message . $eol . "." . $eol);
            $response = self::readResponse($socket);
            if (substr($response, 0, 3) !== '250') {
                error_log("发送邮件内容失败: {$response}");
                fclose($socket);
                return false;
            }
            
            // QUIT
            fputs($socket, "QUIT" . $eol);
            fclose($socket);
            
            return true;
            
        } catch (\Exception $e) {
            error_log("SMTP 发送异常: " . $e->getMessage());
            if ($socket) {
                fclose($socket);
            }
            return false;
        }
    }
    
    /**
     * 读取 SMTP 响应
     */
    private static function readResponse($socket): string
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (substr($line, 3, 1) === ' ') {
                break;
            }
        }
        return $response;
    }
}
