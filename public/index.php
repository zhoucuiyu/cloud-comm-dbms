<?php
/**
 * 云网融合通信数据库管理系统 - 入口文件
 */

// 应用根目录
define('APP_ROOT', dirname(__DIR__));

// 加载配置
$configFile = APP_ROOT . '/config/config.php';
if (!file_exists($configFile)) {
    die('配置文件不存在，请复制 config/config.example.php 为 config/config.php');
}
$config = require $configFile;

// 自动加载
spl_autoload_register(function ($class) {
    $prefixes = [
        'CloudComm\\' => APP_ROOT . '/src/',
    ];
    foreach ($prefixes as $prefix => $baseDir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) === 0) {
            $relativeClass = substr($class, $len);
            $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
            if (file_exists($file)) {
                require $file;
                return;
            }
        }
    }
});

// 路由
$c = $_GET['c'] ?? 'dashboard';
$a = $_GET['a'] ?? 'index';

$controllerMap = [
    'auth' => \CloudComm\Controllers\AuthController::class,
    'dashboard' => \CloudComm\Controllers\DashboardController::class,
    'trunk' => \CloudComm\Controllers\TrunkController::class,
    'extension' => \CloudComm\Controllers\ExtensionController::class,
    'cdr' => \CloudComm\Controllers\CdrController::class,
    'did' => \CloudComm\Controllers\DidController::class,
    'billing' => \CloudComm\Controllers\BillingController::class,
    'voicemail' => \CloudComm\Controllers\VoicemailController::class,
    'system' => \CloudComm\Controllers\SystemController::class,
    'report' => \CloudComm\Controllers\ReportController::class,
    'monitor' => \CloudComm\Controllers\MonitorController::class,
    'user' => \CloudComm\Controllers\UserController::class,
];

if ($c === 'api') {
    // API 路由
    require APP_ROOT . '/src/Api/Router.php';
    \CloudComm\Api\Router::dispatch();
    exit;
}

if (!isset($controllerMap[$c])) {
    $c = 'dashboard';
}

$controllerClass = $controllerMap[$c];

// 路由到方法
$method = method_exists($controllerClass, $a) ? $a : 'index';
try {
    $controller = new $controllerClass();
    $controller->$method();
} catch (\Throwable $e) {
    if ($config['app']['debug'] ?? false) {
        echo '<pre>' . $e . '</pre>';
    } else {
        http_response_code(500);
        echo '系统错误，请联系管理员';
    }
}
