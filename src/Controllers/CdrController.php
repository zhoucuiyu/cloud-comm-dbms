<?php
/**
 * CDR 控制器
 */

namespace CloudComm\Controllers;

use CloudComm\Models\CdrModel;
use CloudComm\Models\RecordingModel;

class CdrController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    public function index(): void
    {
        $this->requirePermission('read:cdr');
        $input = array_merge($_GET, $_POST);
        ['page' => $page, 'per_page' => $perPage] = $this->paginateInput();

        $model = new CdrModel();
        $filters = array_filter([
            'direction' => $input['direction'] ?? null,
            'disposition' => $input['disposition'] ?? null,
            'src' => $input['src'] ?? null,
            'dst' => $input['dst'] ?? null,
            'extension_id' => $input['extension_id'] ?? null,
            'trunk_id' => $input['trunk_id'] ?? null,
            'date_from' => $input['date_from'] ?? null,
            'date_to' => $input['date_to'] ?? null,
        ]);
        $data = $model->list($filters, $page, $perPage);

        $this->render('cdr/index', [
            'records' => $data['data'],
            'pagination' => $data,
            'filters' => $filters,
        ]);
    }

    public function detail(): void
    {
        $this->requirePermission('read:cdr');
        $id = (int)($_GET['id'] ?? 0);
        $model = new CdrModel();
        $record = $model->find($id);
        if (!$record) {
            header('Location: /public/index.php?c=cdr&error=notfound');
            exit;
        }
        $this->render('cdr/detail', ['record' => $record]);
    }

    public function export(): void
    {
        $this->requirePermission('read:cdr');
        $input = $_GET;
        $model = new CdrModel();
        $filters = array_filter([
            'direction' => $input['direction'] ?? null,
            'disposition' => $input['disposition'] ?? null,
            'src' => $input['src'] ?? null,
            'dst' => $input['dst'] ?? null,
            'date_from' => $input['date_from'] ?? null,
            'date_to' => $input['date_to'] ?? null,
        ]);

        // 分页导出(最多10000条)
        $data = $model->list($filters, 1, 10000);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="cdr_export_' . date('Ymd_His') . '.csv"');

        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM
        fputcsv($output, ['呼叫ID','主叫','被叫','方向','状态','通话时长','计费时长','开始时间','应答时间','挂断时间','费用','分机','中继']);

        foreach ($data['data'] as $row) {
            fputcsv($output, [
                $row['call_id'], $row['clid'], $row['dst'], $row['direction'],
                $row['disposition'], $row['duration'], $row['billsec'],
                $row['start_time'], $row['answer_time'] ?? '', $row['end_time'] ?? '',
                $row['cost'], $row['extension'] ?? '', $row['trunk_name'] ?? '',
            ]);
        }
        fclose($output);
        exit;
    }

    public function summary(): void
    {
        $this->requirePermission('read:cdr');
        $input = $_GET;
        $model = new CdrModel();
        $filters = array_filter([
            'date_from' => $input['date_from'] ?? date('Y-m-01'),
            'date_to' => $input['date_to'] ?? date('Y-m-d'),
            'extension_id' => $input['extension_id'] ?? null,
            'trunk_id' => $input['trunk_id'] ?? null,
        ]);
        $summary = $model->getSummary($filters);
        $this->render('cdr/summary', ['summary' => $summary, 'filters' => $filters]);
    }

    public function apiList(): void
    {
        $this->requirePermission('read:cdr');
        $input = $this->getInput();
        ['page' => $page, 'per_page' => $perPage] = $this->paginateInput();
        $model = new CdrModel();
        $data = $model->list($input, $page, $perPage);
        $this->json($data);
    }

    public function apiSummary(): void
    {
        $this->requirePermission('read:cdr');
        $model = new CdrModel();
        $filters = array_filter($this->getInput());
        $summary = $model->getSummary($filters);
        $this->json($summary);
    }
}
