<?php
/**
 * 认证控制器
 */

namespace CloudComm\Controllers;

use CloudComm\Models\UserModel;

class AuthController extends BaseController
{
    private UserModel $userModel;

    public function __construct()
    {
        // 登录页不需要登录
        $action = $_GET['a'] ?? 'login';
        if ($action === 'login' || $action === 'doLogin') {
            parent::__construct(); // 仍然调用以初始化session
            return;
        }
        parent::__construct();
    }

    public function login(): void
    {
        $error = $_GET['error'] ?? null;
        require __DIR__ . '/../../views/auth/login.php';
    }

    public function doLogin(): void
    {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $captcha = $_POST['captcha'] ?? '';

        if (empty($username) || empty($password)) {
            header('Location: /public/index.php?c=auth&a=login&error=empty');
            exit;
        }

        $this->userModel = new UserModel();
        $user = $this->userModel->authenticate($username, $password);

        if (!$user) {
            header('Location: /public/index.php?c=auth&a=login&error=invalid');
            exit;
        }

        // 更新登录信息
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $this->userModel->updateLoginInfo($user['id'], $ip);

        // 写入会话
        $_SESSION['user'] = $user;

        // 审计日志
        $this->userModel->logAudit($user['id'], $user['username'], 'login', 'auth', null, null, null, $ip);

        header('Location: /public/index.php?c=dashboard');
        exit;
    }

    public function logout(): void
    {
        if (!empty($_SESSION['user'])) {
            $user = $_SESSION['user'];
            $userModel = new UserModel();
            $userModel->logAudit($user['id'], $user['username'], 'logout', 'auth', null, null, null, $_SERVER['REMOTE_ADDR'] ?? '');
        }
        session_destroy();
        header('Location: /public/index.php?c=auth&a=login');
        exit;
    }

    public function profile(): void
    {
        $this->requirePermission('read:own');
        $this->render('auth/profile', ['user' => $this->user]);
    }

    public function updateProfile(): void
    {
        $this->requirePermission('write:self');
        $input = $this->getInput();
        $userModel = new UserModel();

        $data = [];
        if (!empty($input['real_name'])) $data['real_name'] = $input['real_name'];
        if (!empty($input['email'])) $data['email'] = $input['email'];
        if (!empty($input['phone'])) $data['phone'] = $input['phone'];
        if (!empty($input['password'])) $data['password'] = $input['password'];

        if (!empty($data)) {
            $userModel->updateUser($this->currentUserId(), $data);
            // 刷新会话
            $updated = $userModel->findById($this->currentUserId());
            $_SESSION['user'] = $updated;
        }

        header('Location: /public/index.php?c=auth&a=profile&success=1');
    }
}
