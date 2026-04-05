<?php namespace CloudComm\Controllers;

use CloudComm\Models\CdrModel;

class ReportController extends BaseController
{
    public function __construct() { parent::__construct(); }
    public function index(): void
    {
        $this->requirePermission('read:cdr');
        $this->render('report/index');
    }
    public function callReport(): void
    {
        $this->requirePermission('read:cdr');
        $f = $this->getInput();
        $filters = array_filter(['date_from' => $f['date_from'] ?? date('Y-m-01'), 'date_to' => $f['date_to'] ?? date('Y-m-d')]);
        $summary = (new CdrModel())->getSummary($filters);
        $this->json($summary);
    }
    public function billingReport(): void
    {
        $this->requirePermission('read:billing');
        $this->json(['ok' => true]);
    }
}
