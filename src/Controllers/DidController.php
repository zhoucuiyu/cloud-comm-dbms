<?php namespace CloudComm\Controllers;

use CloudComm\Models\DidModel;

class DidController extends BaseController
{
    public function __construct() { parent::__construct(); }
    public function index(): void
    {
        $this->requirePermission('read:dids');
        ['page' => $page, 'per_page' => $perPage] = $this->paginateInput();
        $model = new DidModel();
        $data = $model->list($this->getInput(), $page, $perPage);
        $this->render('did/index', ['dids' => $data['data'], 'pagination' => $data]);
    }
    public function create(): void { $this->requirePermission('write:dids'); $this->render('did/form', ['did' => [], 'action' => 'create']); }
    public function store(): void
    {
        $this->requirePermission('write:dids');
        $id = (new DidModel())->create($this->getInput());
        header('Location: /public/index.php?c=did&success=created'); exit;
    }
    public function edit(): void
    {
        $this->requirePermission('write:dids');
        $did = (new DidModel())->find((int)($_GET['id'] ?? 0));
        if (!$did) { header('Location: /public/index.php?c=did&error=notfound'); exit; }
        $this->render('did/form', ['did' => $did, 'action' => 'edit']);
    }
    public function update(): void
    {
        $this->requirePermission('write:dids');
        (new DidModel())->update((int)($_GET['id'] ?? 0), $this->getInput());
        header('Location: /public/index.php?c=did&success=updated'); exit;
    }
    public function delete(): void
    {
        $this->requirePermission('write:dids');
        (new DidModel())->delete((int)($_GET['id'] ?? 0));
        header('Location: /public/index.php?c=did&success=deleted'); exit;
    }
    public function apiList(): void { ['page' => $p, 'per_page' => $pp] = $this->paginateInput(); $this->json((new DidModel())->list($this->getInput(), $p, $pp)); }
    public function apiStore(): void { $id = (new DidModel())->create($this->getInput()); $this->json(['id' => $id]); }
    public function apiUpdate($id): void { (new DidModel())->update((int)$id, $this->getInput()); $this->json(['ok' => true]); }
    public function apiDelete($id): void { (new DidModel())->delete((int)$id); $this->json(['ok' => true]); }
}
