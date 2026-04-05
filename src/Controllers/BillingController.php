<?php namespace CloudComm\Controllers;

use CloudComm\Models\BillingModel;

class BillingController extends BaseController
{
    public function __construct() { parent::__construct(); }
    public function index(): void
    {
        $this->requirePermission('read:billing');
        ['page' => $p, 'per_page' => $pp] = $this->paginateInput();
        $model = new BillingModel();
        $data = $model->listAccounts($this->getInput(), $p, $pp);
        $stats = $model->getDashboardStats();
        $this->render('billing/index', ['accounts' => $data['data'], 'pagination' => $data, 'stats' => $stats]);
    }
    public function accountCreate(): void { $this->requirePermission('write:billing'); $this->render('billing/account-form', ['acc' => [], 'action' => 'create']); }
    public function accountStore(): void
    {
        $this->requirePermission('write:billing');
        $id = (new BillingModel())->createAccount($this->getInput());
        header('Location: /public/index.php?c=billing&success=created'); exit;
    }
    public function accountEdit(): void
    {
        $this->requirePermission('write:billing');
        $acc = (new BillingModel())->findAccount((int)($_GET['id'] ?? 0));
        if (!$acc) { header('Location: /public/index.php?c=billing&error=notfound'); exit; }
        $this->render('billing/account-form', ['acc' => $acc, 'action' => 'edit']);
    }
    public function accountUpdate(): void
    {
        $this->requirePermission('write:billing');
        (new BillingModel())->updateAccount((int)($_GET['id'] ?? 0), $this->getInput());
        header('Location: /public/index.php?c=billing&success=updated'); exit;
    }
    public function rates(): void
    {
        $this->requirePermission('read:billing');
        ['page' => $p, 'per_page' => $pp] = $this->paginateInput();
        $data = (new BillingModel())->listRates($this->getInput(), $p, $pp);
        $this->render('billing/rates', ['rates' => $data['data'], 'pagination' => $data]);
    }
    public function rateCreate(): void { $this->requirePermission('write:billing'); $this->render('billing/rate-form', ['rate' => [], 'action' => 'create']); }
    public function rateStore(): void
    {
        $this->requirePermission('write:billing');
        (new BillingModel())->createRate($this->getInput());
        header('Location: /public/index.php?c=billing&a=rates&success=created'); exit;
    }
    public function recharge(): void
    {
        $this->requirePermission('write:billing');
        $id = (int)($_GET['id'] ?? 0);
        $amount = (float)($_GET['amount'] ?? 0);
        if ($amount > 0) (new BillingModel())->recharge($id, $amount);
        header('Location: /public/index.php?c=billing&success=recharged'); exit;
    }
    public function apiListAccounts(): void { ['page' => $p, 'per_page' => $pp] = $this->paginateInput(); $this->json((new BillingModel())->listAccounts($this->getInput(), $p, $pp)); }
    public function apiCharge(): void
    {
        $i = $this->getInput();
        $ok = (new BillingModel())->charge((int)($i['account_id'] ?? 0), (float)($i['amount'] ?? 0), $i['description'] ?? '', null);
        $this->json(['ok' => $ok]);
    }
    public function apiRecharge(): void
    {
        $i = $this->getInput();
        $ok = (new BillingModel())->recharge((int)($i['account_id'] ?? 0), (float)($i['amount'] ?? 0));
        $this->json(['ok' => $ok]);
    }
}
