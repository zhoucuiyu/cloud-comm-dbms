<?php
/**
 * 仪表盘控制器
 */

namespace CloudComm\Controllers;

use CloudComm\Services\MonitorService;
use CloudComm\Models\CdrModel;
use CloudComm\Models\BillingModel;

class DashboardController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
        $this->requirePermission('read:own');
    }

    public function index(): void
    {
        $monitor = new MonitorService();
        $summary = $monitor->getSystemSummary();

        // 最近的通话记录
        $cdr = new CdrModel();
        $recent = $cdr->list(['date_from' => date('Y-m-d')], 1, 10);

        // 计费概览
        $billing = new BillingModel();
        $billingStats = $billing->getDashboardStats();

        // 告警
        $alerts = $summary['alerts'] ?? [];

        $this->render('dashboard/index', [
            'summary' => $summary,
            'recent_calls' => $recent['data'] ?? [],
            'billing_stats' => $billingStats,
            'alerts' => $alerts,
        ]);
    }

    // AJAX 实时数据
    public function realtime(): void
    {
        $monitor = new MonitorService();
        $summary = $monitor->getSystemSummary();
        $this->json($summary);
    }
}
