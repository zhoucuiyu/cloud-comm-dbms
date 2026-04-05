<?php namespace CloudComm\Controllers;

use CloudComm\Models\UserModel;

class UserController extends BaseController
{
    public function __construct() { parent::__construct(); }
    public function index(): void
    {
        $this->requirePermission('write:system');
        ['page' => $p, 'per_page' => $pp] = $this->paginateInput();
        $data = (new UserModel())->listUsers($this->getInput(), $p, $pp);
        $this->render('system/users', ['users' => $data['data'], 'pagination' => $data]);
    }
    public function create(): void { $this->requirePermission('write:system'); $this->render('system/user-form', ['u' => [], 'action' => 'create']); }
    public function store(): void
    {
        $this->requirePermission('write:system');
        (new UserModel())->createUser($this->getInput());
        header('Location: /public/index.php?c=user&success=created'); exit;
    }
    public function edit(): void
    {
        $this->requirePermission('write:system');
        $u = (new UserModel())->findById((int)($_GET['id'] ?? 0));
        if (!$u) { header('Location: /public/index.php?c=user&error=notfound'); exit; }
        $this->render('system/user-form', ['u' => $u, 'action' => 'edit']);
    }
    public function update(): void
    {
        $this->requirePermission('write:system');
        (new UserModel())->updateUser((int)($_GET['id'] ?? 0), $this->getInput());
        header('Location: /public/index.php?c=user&success=updated'); exit;
    }
    public function delete(): void
    {
        $this->requirePermission('write:system');
        (new UserModel())->deleteUser((int)($_GET['id'] ?? 0));
        header('Location: /public/index.php?c=user&success=deleted'); exit;
    }
}
