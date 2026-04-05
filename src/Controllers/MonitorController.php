<?php namespace CloudComm\Controllers;

use CloudComm\Services\MonitorService;

class MonitorController extends BaseController
{
    public function __construct() { parent::__construct(); }
    public function index(): void
    {
        $this->requirePermission('read:system');
        $mon = new MonitorService();
        $summary = $mon->getSystemSummary();
        $extMap = $mon->getExtensionStatusMap();
        $trunkMap = $mon->getTrunkStatusMap();
        $history = $mon->getChannelHistory(24);
        $this->render('monitor/index', compact('summary','extMap','trunkMap','history'));
    }
    public function apiSummary(): void { $this->json((new MonitorService())->getSystemSummary()); }
    public function apiHistory(): void { $this->json((new MonitorService())->getChannelHistory((int)($_GET['hours'] ?? 24))); }
}
