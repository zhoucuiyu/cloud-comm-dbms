<?php
/**
 * API 路由器
 * 统一 REST API 入口
 */

namespace CloudComm\Api;

class Router
{
    private static array $routes = [];

    public static function register(string $method, string $path, callable $handler): void
    {
        self::$routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'handler' => $handler,
        ];
    }

    public static function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $uri = rtrim($uri, '/');

        foreach (self::$routes as $route) {
            if ($route['method'] !== $method) continue;
            $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $route['path']);
            $pattern = '#^' . $pattern . '$#';
            if (preg_match($pattern, $uri, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                $handler = $route['handler'];
                $handler($params);
                return;
            }
        }

        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['code' => 404, 'message' => 'API not found'], JSON_UNESCAPED_UNICODE);
    }
}

// ============ API 路由注册 ============

// SIP 中继
Router::register('GET', '/api/trunks', fn() => (new \CloudComm\Controllers\TrunkController())->apiList());
Router::register('GET', '/api/trunks/{id}', fn($p) => (new \CloudComm\Controllers\TrunkController())->apiGet($p['id']));
Router::register('POST', '/api/trunks', fn() => (new \CloudComm\Controllers\TrunkController())->apiStore());
Router::register('PUT', '/api/trunks/{id}', fn($p) => (new \CloudComm\Controllers\TrunkController())->apiUpdate($p['id']));
Router::register('DELETE', '/api/trunks/{id}', fn($p) => (new \CloudComm\Controllers\TrunkController())->apiDelete($p['id']));

// 分机
Router::register('GET', '/api/extensions', fn() => (new \CloudComm\Controllers\ExtensionController())->apiList());
Router::register('GET', '/api/extensions/online', fn() => (new \CloudComm\Controllers\ExtensionController())->apiOnline());
Router::register('POST', '/api/extensions', fn() => (new \CloudComm\Controllers\ExtensionController())->apiStore());
Router::register('PUT', '/api/extensions/{id}', fn($p) => (new \CloudComm\Controllers\ExtensionController())->apiUpdate($p['id']));
Router::register('DELETE', '/api/extensions/{id}', fn($p) => (new \CloudComm\Controllers\ExtensionController())->apiDelete($p['id']));

// CDR
Router::register('GET', '/api/cdr', fn() => (new \CloudComm\Controllers\CdrController())->apiList());
Router::register('GET', '/api/cdr/summary', fn() => (new \CloudComm\Controllers\CdrController())->apiSummary());

// 计费
Router::register('GET', '/api/billing/accounts', fn() => (new \CloudComm\Controllers\BillingController())->apiListAccounts());
Router::register('POST', '/api/billing/charge', fn() => (new \CloudComm\Controllers\BillingController())->apiCharge());
Router::register('POST', '/api/billing/recharge', fn() => (new \CloudComm\Controllers\BillingController())->apiRecharge());

// 监控
Router::register('GET', '/api/monitor/summary', fn() => (new \CloudComm\Controllers\MonitorController())->apiSummary());
Router::register('GET', '/api/monitor/history', fn() => (new \CloudComm\Controllers\MonitorController())->apiHistory());

// DID
Router::register('GET', '/api/dids', fn() => (new \CloudComm\Controllers\DidController())->apiList());
Router::register('POST', '/api/dids', fn() => (new \CloudComm\Controllers\DidController())->apiStore());

// 报表
Router::register('GET', '/api/reports/call', fn() => (new \CloudComm\Controllers\ReportController())->callReport());
Router::register('GET', '/api/reports/billing', fn() => (new \CloudComm\Controllers\ReportController())->billingReport());
