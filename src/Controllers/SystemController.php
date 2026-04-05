<?php namespace CloudComm\Controllers;

use CloudComm\Models\UserModel;

class SystemController extends BaseController
{
    public function __construct() { parent::__construct(); }
    public function index(): void
    {
        $this->requirePermission('read:system');
        $this->render('system/index');
    }
    public function config(): void
    {
        $this->requirePermission('write:system');
        $this->render('system/config');
    }
    public function audit(): void
    {
        $this->requirePermission('read:system');
        ['page' => $p, 'per_page' => $pp] = $this->paginateInput();
        $data = (new UserModel())->listAuditLogs($this->getInput(), $p, $pp);
        $this->render('system/audit', ['logs' => $data['data'], 'pagination' => $data]);
    }
}
