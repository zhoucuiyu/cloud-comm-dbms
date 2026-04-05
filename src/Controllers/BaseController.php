<?php
/**
 * 基础控制器
 */

namespace CloudComm\Controllers;

class BaseController
{
    protected array $user = [];
    protected array $permissions = [];

    public function __construct()
    {
        session_start();
        if (empty($_SESSION['user'])) {
            if (php_sapi_name() !== 'cli') {
                header('Location: /public/index.php?c=auth&a=login');
                exit;
            }
        } else {
            $this->user = $_SESSION['user'];
            $this->permissions = $_SESSION['user']['permissions'] ?? [];
        }
    }

    protected function requirePermission(string $perm): void
    {
        if (!in_array('*', $this->permissions) && !in_array($perm, $this->permissions)) {
            http_response_code(403);
            $this->render('errors/403', ['message' => '无权限访问']);
            exit;
        }
    }

    protected function json(array $data, int $code = 200): void
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    protected function success($data = null, string $message = '操作成功'): void
    {
        $this->json(['code' => 0, 'message' => $message, 'data' => $data]);
    }

    protected function error(string $message, int $code = 400): void
    {
        $this->json(['code' => $code, 'message' => $message, 'data' => null], $code);
    }

    protected function render(string $view, array $data = []): void
    {
        extract($data);
        $viewPath = __DIR__ . '/../../views/' . str_replace('.', '/', $view) . '.php';
        if (file_exists($viewPath)) {
            require $viewPath;
        } else {
            echo "View not found: $view";
        }
    }

    protected function getInput(): array
    {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        return array_merge($_GET, $_POST, $input);
    }

    protected function paginateInput(): array
    {
        $input = $this->getInput();
        return [
            'page' => max(1, (int)($input['page'] ?? 1)),
            'per_page' => min(100, max(1, (int)($input['per_page'] ?? 20))),
        ];
    }

    protected function currentUser(): array
    {
        return $this->user;
    }

    protected function currentUserId(): int
    {
        return (int)($this->user['id'] ?? 0);
    }
}
