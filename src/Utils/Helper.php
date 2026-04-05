<?php
/**
 * 工具类
 */

namespace CloudComm\Utils;

class Helper
{
    /**
     * 生成 UUID v4
     */
    public static function uuid(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }

    /**
     * 格式化通话时长
     */
    public static function formatDuration(int $seconds): string
    {
        if ($seconds < 60) return "{$seconds}秒";
        $m = floor($seconds / 60);
        $s = $seconds % 60;
        if ($m < 60) return "{$m}分{$s}秒";
        $h = floor($m / 60);
        $m = $m % 60;
        return "{$h}时{$m}分{$s}秒";
    }

    /**
     * 格式化金额
     */
    public static function formatMoney(float $amount, string $currency = 'CNY'): string
    {
        return $currency . ' ' . number_format($amount, 4, '.', ',');
    }

    /**
     * 格式化文件大小
     */
    public static function formatSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }

    /**
     * SIP URI 构建
     */
    public static function buildSipUri(string $user, string $domain = '', string $transport = 'udp', bool $secure = false): string
    {
        $domain = $domain ?: ($_SERVER['SIP_DOMAIN'] ?? 'cloudcomm.local');
        $proto = $secure ? 'sips' : 'sip';
        $port = ($transport === 'tls' && !$secure) ? ':5061' : '';
        return "{$proto}:{$user}@{$domain}{$port}";
    }

    /**
     * 解析 SIP URI
     */
    public static function parseSipUri(string $uri): array
    {
        $result = ['user' => '', 'host' => '', 'port' => 5060, 'transport' => 'udp'];
        if (preg_match('#^(sips?):([^@]+)@([^:]+)(?::(\d+))?(?:;(.*))?$#', $uri, $m)) {
            $result['proto'] = $m[1];
            $result['user'] = $m[2];
            $result['host'] = $m[3];
            if (!empty($m[4])) $result['port'] = (int)$m[4];
            if (!empty($m[5])) {
                if (preg_match('/transport=(tcp|udp|tls)/', $m[5], $t)) {
                    $result['transport'] = $t[1];
                }
            }
        }
        return $result;
    }

    /**
     * 简单日志
     */
    public static function log(string $message, string $level = 'INFO'): void
    {
        $logFile = LOG_PATH . date('Y-m-d') . '.log';
        $time = date('Y-m-d H:i:s');
        $entry = "[{$time}] [{$level}] {$message}\n";
        file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
    }

    /**
     * IP 地址验证
     */
    public static function isValidIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }

    /**
     * SIP 用户名验证
     */
    public static function isValidSipUser(string $user): bool
    {
        return preg_match('/^[0-9]{2,16}$/', $user) === 1;
    }

    /**
     * 呼叫方向中文
     */
    public static function directionLabel(string $direction): string
    {
        return match($direction) {
            'inbound' => '呼入',
            'outbound' => '呼出',
            'internal' => '内部',
            default => $direction,
        };
    }

    /**
     * 呼叫状态中文
     */
    public static function dispositionLabel(string $disposition): string
    {
        return match($disposition) {
            'ANSWERED' => '已接通',
            'NO ANSWER' => '无应答',
            'BUSY' => '忙',
            'FAILED' => '失败',
            'CONGESTED' => '拥塞',
            default => $disposition,
        };
    }

    /**
     * 生成随机密码
     */
    public static function randomPassword(int $length = 16): string
    {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%';
        $password = '';
        for ($i = 0; $i < $length; $i++) {
            $password .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $password;
    }

    /**
     * 安全输出 HTML
     */
    public static function e(string $str): string
    {
        return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
    }
}
