<?php
/**
 * 云网融合通信数据库管理系统 - 配置文件
 */

// 禁止直接访问
if (!defined('APP_RUN')) {
    define('APP_RUN', true);
}

// 应用环境
define('APP_ENV', 'development'); // development | production
define('APP_DEBUG', APP_ENV === 'development');

// 数据库配置
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'cloud_comm_dbms');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// 系统配置
define('APP_NAME', '云网融合通信管理系统');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://127.0.0.1:8080');

// 时区
date_default_timezone_set('Asia/Shanghai');

// 会话配置
define('SESSION_LIFETIME', 7200);
define('SESSION_NAME', 'CCM_SID');

// 安全配置
define('HASH_ALGO', PASSWORD_ARGON2ID);
define('TOKEN_EXPIRE', 86400 * 7);

// 分页
define('PER_PAGE', 20);

// 日志
define('LOG_PATH', __DIR__ . '/../logs/');
define('LOG_LEVEL', 'DEBUG'); // DEBUG | INFO | WARNING | ERROR

// 上传配置
define('UPLOAD_PATH', __DIR__ . '/../public/uploads/');
define('MAX_UPLOAD_SIZE', 50 * 1024 * 1024); // 50MB
define('ALLOWED_EXTENSIONS', ['wav', 'mp3', 'gsm', 'ul']);

// SIP 配置
define('SIP_PORT', 5060);
define('SIP_TLS_PORT', 5061);
define('RTP_MIN_PORT', 10000);
define('RTP_MAX_PORT', 60000);
define('SIP_DOMAIN', 'cloudcomm.local');

// 时区映射表
return [
    'db' => [
        'host' => DB_HOST,
        'port' => DB_PORT,
        'name' => DB_NAME,
        'user' => DB_USER,
        'pass' => DB_PASS,
        'charset' => DB_CHARSET,
    ],
    'app' => [
        'name' => APP_NAME,
        'version' => APP_VERSION,
        'url' => APP_URL,
        'env' => APP_ENV,
        'debug' => APP_DEBUG,
    ],
    'session' => [
        'lifetime' => SESSION_LIFETIME,
        'name' => SESSION_NAME,
    ],
    'sip' => [
        'port' => SIP_PORT,
        'tls_port' => SIP_TLS_PORT,
        'rtp_min' => RTP_MIN_PORT,
        'rtp_max' => RTP_MAX_PORT,
        'domain' => SIP_DOMAIN,
    ],
];
