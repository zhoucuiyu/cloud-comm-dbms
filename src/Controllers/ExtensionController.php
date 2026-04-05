<?php namespace CloudComm\Controllers;

use CloudComm\Models\SipExtensionModel;
use CloudComm\Models\UserModel;
use CloudComm\Utils\Helper;

class ExtensionController extends BaseController
{
    public function __construct() { parent::__construct(); }

    public function index(): void
    {
        $this->requirePermission('read:extensions');
        ['page' => $page, 'per_page' => $perPage] = $this->paginateInput();
        $filters = array_filter($_GET, fn($k) => in_array($k, ['status','queue_id','search']), ARRAY_FILTER_USE_KEY);
        $model = new SipExtensionModel();
        $data = $model->list($filters, $page, $perPage);
        $this->render('extensions/index', ['extensions' => $data['data'], 'pagination' => $data, 'filters' => $filters]);
    }

    public function create(): void
    {
        $this->requirePermission('write:extensions');
        $this->render('extensions/form', ['ext' => [], 'action' => 'create']);
    }

    public function store(): void
    {
        $this->requirePermission('write:extensions');
        $input = $this->getInput();
        if (empty($input['password'])) $input['password'] = Helper::randomPassword(12);
        $model = new SipExtensionModel();
        $id = $model->create(array_merge($input, ['created_by' => $this->currentUserId()]));
        (new UserModel())->logAudit($this->currentUserId(), $this->currentUser()['username'], 'create', 'extension', 'sip_extension', (string)$id, $input);
        header('Location: /public/index.php?c=extension&success=created'); exit;
    }

    public function edit(): void
    {
        $this->requirePermission('write:extensions');
        $id = (int)($_GET['id'] ?? 0);
        $ext = (new SipExtensionModel())->find($id);
        if (!$ext) { header('Location: /public/index.php?c=extension&error=notfound'); exit; }
        $this->render('extensions/form', ['ext' => $ext, 'action' => 'edit']);
    }

    public function update(): void
    {
        $this->requirePermission('write:extensions');
        $id = (int)($_GET['id'] ?? 0);
        $input = $this->getInput();
        (new SipExtensionModel())->update($id, $input);
        header('Location: /public/index.php?c=extension&success=updated'); exit;
    }

    public function delete(): void
    {
        $this->requirePermission('write:extensions');
        (new SipExtensionModel())->delete((int)($_GET['id'] ?? 0));
        header('Location: /public/index.php?c=extension&success=deleted'); exit;
    }

    public function apiList(): void
    {
        ['page' => $page, 'per_page' => $perPage] = $this->paginateInput();
        $this->json((new SipExtensionModel())->list($this->getInput(), $page, $perPage));
    }
    public function apiOnline(): void { $this->json((new SipExtensionModel())->getRegisteredExtensions()); }
    public function apiGet($id): void { $this->json((new SipExtensionModel())->find((int)$id)); }
    public function apiStore(): void
    {
        $input = $this->getInput();
        if (empty($input['password'])) $input['password'] = Helper::randomPassword(12);
        $id = (new SipExtensionModel())->create(array_merge($input, ['created_by' => $this->currentUserId()]));
        $this->json(['id' => $id]);
    }
    public function apiUpdate($id): void
    {
        (new SipExtensionModel())->update((int)$id, $this->getInput());
        $this->json(['ok' => true]);
    }
    public function apiDelete($id): void
    {
        (new SipExtensionModel())->delete((int)$id);
        $this->json(['ok' => true]);
    }
}
