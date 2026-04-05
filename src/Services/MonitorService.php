<?php
/**
 * 实时监控服务
 */

namespace CloudComm\Services;

use CloudComm\Db\Database;

class MonitorService
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getSystemSummary(): array
    {
        // 在线分机数
        $onlineExt = $this->db->count('sip_extension', "status = 'registered'");
        $totalExt = $this->db->count('sip_extension');
        $unregisteredExt = $this->db->count('sip_extension', "status = 'unregistered'");

        // 活跃中继
        $activeTrunks = $this->db->count('sip_trunk', "status = 'active'");
        $totalTrunks = $this->db->count('sip_trunk');

        // 实时通话
        $activeCalls = $this->db->count('cdr_record', "disposition = 'ANSWERED' AND end_time IS NULL");

        // 今日统计
        $today = date('Y-m-d');
        $todayCdr = $this->db->fetchOne(
            "SELECT COUNT(*) as cnt, SUM(duration) as dur, SUM(billsec) as bill, SUM(cost) as cost 
             FROM cdr_record WHERE DATE(start_time) = ?",
            [$today]
        );

        // 等待队列
        $queueStats = $this->db->fetchAll(
            "SELECT q.id, q.name, q.queue_number,
                    (SELECT COUNT(*) FROM sip_queue_member qm INNER JOIN sip_extension e ON qm.extension_id = e.id WHERE qm.queue_id = q.id AND qm.paused = 0 AND e.status = 'registered') as available_members,
                    (SELECT COUNT(*) FROM sip_queue_member qm INNER JOIN sip_extension e ON qm.extension_id = e.id WHERE qm.queue_id = q.id AND qm.paused = 1) as paused_members
             FROM sip_queue q WHERE q.status = 1"
        );

        // 系统告警检查
        $alerts = $this->_checkAlerts($activeCalls, $onlineExt, $totalExt);

        return [
            'timestamp' => date('Y-m-d H:i:s'),
            'extensions' => [
                'online' => $onlineExt,
                'offline' => $unregisteredExt,
                'total' => $totalExt,
            ],
            'trunks' => [
                'active' => $activeTrunks,
                'total' => $totalTrunks,
            ],
            'calls' => [
                'active' => $activeCalls,
                'today_total' => (int)($todayCdr['cnt'] ?? 0),
                'today_duration' => (int)($todayCdr['dur'] ?? 0),
                'today_billsec' => (int)($todayCdr['bill'] ?? 0),
                'today_cost' => round((float)($todayCdr['cost'] ?? 0), 4),
            ],
            'queues' => $queueStats,
            'alerts' => $alerts,
        ];
    }

    private function _checkAlerts(int $activeCalls, int $onlineExt, int $totalExt): array
    {
        $alerts = [];
        $maxCalls = (int)($this->db->fetchOne("SELECT value FROM sys_config WHERE `key` = 'max_concurrent_calls'")['value'] ?? 500);

        if ($activeCalls >= $maxCalls * 0.9) {
            $alerts[] = [
                'level' => 'warning',
                'message' => "活跃呼叫数({$activeCalls})接近系统上限({$maxCalls})",
            ];
        }

        if ($totalExt > 0 && ($onlineExt / $totalExt) < 0.3) {
            $alerts[] = [
                'level' => 'warning',
                'message' => "分机在线率过低: {$onlineExt}/{$totalExt}",
            ];
        }

        // 检查中继失败率
        $failedTrunks = $this->db->fetchAll(
            "SELECT name, total_calls, total_failures FROM sip_trunk 
             WHERE status = 'active' AND total_calls > 10 
             HAVING total_failures / total_calls > 0.5"
        );
        foreach ($failedTrunks as $trunk) {
            $alerts[] = [
                'level' => 'error',
                'message' => "中继[{$trunk['name']}]失败率过高: {$trunk['total_failures']}/{$trunk['total_calls']}",
            ];
        }

        return $alerts;
    }

    /**
     * 获取扩展状态映射
     */
    public function getExtensionStatusMap(): array
    {
        $exts = $this->db->fetchAll(
            "SELECT extension, status, ip_address, last_activity_at 
             FROM sip_extension ORDER BY extension+0"
        );
        $result = [];
        foreach ($exts as $e) {
            $result[$e['extension']] = $e;
        }
        return $result;
    }

    /**
     * 获取中继状态映射
     */
    public function getTrunkStatusMap(): array
    {
        $trunks = $this->db->fetchAll(
            "SELECT id, name, host, status, call_count, max_channels, last_keepalive_at, total_calls, total_failures 
             FROM sip_trunk ORDER BY id"
        );
        $result = [];
        foreach ($trunks as $t) {
            $result[$t['id']] = $t;
        }
        return $result;
    }

    /**
     * 获取实时通道图数据（小时级）
     */
    public function getChannelHistory(int $hours = 24): array
    {
        $data = $this->db->fetchAll(
            "SELECT 
                DATE_FORMAT(start_time, '%Y-%m-%d %H:00:00') as hour,
                COUNT(*) as total_calls,
                SUM(CASE WHEN disposition = 'ANSWERED' THEN 1 ELSE 0 END) as answered,
                SUM(CASE WHEN disposition != 'ANSWERED' THEN 1 ELSE 0 END) as failed,
                AVG(duration) as avg_duration
             FROM cdr_record 
             WHERE start_time >= DATE_SUB(NOW(), INTERVAL ? HOUR)
             GROUP BY DATE_FORMAT(start_time, '%Y-%m-%d %H')
             ORDER BY hour",
            [$hours]
        );
        return $data;
    }
}
