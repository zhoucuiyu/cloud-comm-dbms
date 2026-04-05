<?php
/**
 * SIP 中继控制器
 */

namespace CloudComm\Controllers;

use CloudComm\Models\SipTrunkModel;
use CloudComm\Models\UserModel;

class TrunkController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    public function index(): void
    {
        $this->requirePermission('read:trunks');
        $input = array_merge($_GET, $_POST);
        ['page' => $page, 'per_page' => $perPage] = $this->paginateInput();

        $model = new SipTrunkModel();
        $filters = array_filter([
            'status' => $input['status'] ?? null,
            'type' => $input['type'] ?? null,
            'search' => $input['search'] ?? null,
        ]);
        $data = $model->list($filters, $page, $perPage);

        $this->render('trunk/index', [
            'trunks' => $data['data'],
            'pagination' => $data,
            'filters' => $filters,
        ]);
    }

    public function create(): void
    {
        $this->requirePermission('write:trunks');
        $this->render('trunk/form', ['trunk' => [], 'action' => 'create']);
    }

    public function store(): void
    {
        $this->requirePermission('write:trunks');
        $input = $this->getInput();

        $model = new SipTrunkModel();
        $id = $model->create(array_merge($input, [
            'created_by' => $this->currentUserId(),
        ]));

        $this->_audit('create', 'trunk', 'sip_trunk', (string)$id, $input);

        header('Location: /public/index.php?c=trunk&success=created');
    }

    public function edit(): void
    {
        $this->requirePermission('write:trunks');
        $id = (int)($_GET['id'] ?? 0);
        $model = new SipTrunkModel();
        $trunk = $model->find($id);
        if (!$trunk) {
            header('Location: /public/index.php?c=trunk&error=notfound');
            exit;
        }
        $this->render('trunk/form', ['trunk' => $trunk, 'action' => 'edit']);
    }

    public function update(): void
    {
        $this->requirePermission('write:trunks');
        $id = (int)($_GET['id'] ?? 0);
        $input = $this->getInput();

        $model = new SipTrunkModel();
        $model->update($id, $input);

        $this->_audit('update', 'trunk', 'sip_trunk', (string)$id, $input);

        header('Location: /public/index.php?c=trunk&success=updated');
    }

    public function delete(): void
    {
        $this->requirePermission('write:trunks');
        $id = (int)($_GET['id'] ?? 0);

        $model = new SipTrunkModel();
        $trunk = $model->find($id);
        $model->delete($id);

        $this->_audit('delete', 'trunk', 'sip_trunk', (string)$id, $trunk ?? []);

        header('Location: /public/index.php?c=trunk&success=deleted');
    }

    public function stats(): void
    {
        $this->requirePermission('read:trunks');
        $id = (int)($_GET['id'] ?? 0);
        $days = (int)($_GET['days'] ?? 30);

        $model = new SipTrunkModel();
        $trunk = $model->find($id);
        $dailyStats = $model->getDailyStats($id, $days);

        $this->render('trunk/stats', ['trunk' => $trunk, 'daily_stats' => $dailyStats]);
    }

    private function _audit(string $action, string $module, ?string $targetType, ?string $targetId, ?array $data): void
    {
        $userModel = new UserModel();
        $userModel->logAudit(
            $this->currentUserId(),
            $this->currentUser()['username'],
            $action,
            $module,
            $targetType,
            $targetId,
            $data,
            $_SERVER['REMOTE_ADDR'] ?? null
        );
    }
}
