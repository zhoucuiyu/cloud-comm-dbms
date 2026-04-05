<?php
/**
 * 中间件：认证检查
 */

namespace CloudComm\Middleware;

class AuthMiddleware
{
    public static function handle(): bool
    {
        session_start();
        if (empty($_SESSION['user'])) {
            // API 请求返回 JSON 401
            if (php_sapi_name() !== 'cli' && strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') === 0) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['code' => 401, 'message' => 'Unauthorized']);
                exit;
            }
            header('Location: /public/index.php?c=auth&a=login');
            exit;
            return false;
        }
        return true;
    }

    public static function permission(string $perm): bool
    {
        if (!self::handle()) return false;
        $perms = $_SESSION['user']['permissions'] ?? [];
        if (in_array('*', $perms)) return true;
        if (!in_array($perm, $perms)) {
            if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') === 0) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode(['code' => 403, 'message' => 'Forbidden: ' . $perm]);
                exit;
            }
            http_response_code(403);
            echo '403 Forbidden';
            exit;
            return false;
        }
        return true;
    }
}
