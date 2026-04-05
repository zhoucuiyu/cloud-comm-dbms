<?php
/**
 * CDR 通话详单模型
 */

namespace CloudComm\Models;

use CloudComm\Db\Database;

class CdrModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function list(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['direction'])) {
            $where[] = 'cdr.direction = :direction';
            $params['direction'] = $filters['direction'];
        }
        if (!empty($filters['disposition'])) {
            $where[] = 'cdr.disposition = :disposition';
            $params['disposition'] = $filters['disposition'];
        }
        if (!empty($filters['src'])) {
            $where[] = '(cdr.src LIKE :src OR cdr.clid LIKE :src)';
            $params['src'] = '%' . $filters['src'] . '%';
        }
        if (!empty($filters['dst'])) {
            $where[] = 'cdr.dst LIKE :dst';
            $params['dst'] = '%' . $filters['dst'] . '%';
        }
        if (!empty($filters['extension_id'])) {
            $where[] = 'cdr.extension_id = :extension_id';
            $params['extension_id'] = $filters['extension_id'];
        }
        if (!empty($filters['trunk_id'])) {
            $where[] = 'cdr.trunk_id = :trunk_id';
            $params['trunk_id'] = $filters['trunk_id'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'cdr.start_time >= :date_from';
            $params['date_from'] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'cdr.start_time <= :date_to';
            $params['date_to'] = $filters['date_to'] . ' 23:59:59';
        }

        $sql = "SELECT cdr.*, 
                       e.extension, e.caller_name AS ext_caller_name,
                       t.name AS trunk_name,
                       q.name AS queue_name,
                       d.number AS did_number
                FROM cdr_record cdr
                LEFT JOIN sip_extension e ON cdr.extension_id = e.id
                LEFT JOIN sip_trunk t ON cdr.trunk_id = t.id
                LEFT JOIN sip_queue q ON cdr.queue_id = q.id
                LEFT JOIN did_number d ON cdr.did_id = d.id
                WHERE " . implode(' AND ', $where) . " ORDER BY cdr.start_time DESC";

        return $this->db->paginate($sql, $params, $page, $perPage);
    }

    public function find(int $id): ?array
    {
        return $this->db->fetchOne(
            "SELECT cdr.*, e.extension, e.caller_name AS ext_caller_name, t.name AS trunk_name 
             FROM cdr_record cdr 
             LEFT JOIN sip_extension e ON cdr.extension_id = e.id 
             LEFT JOIN sip_trunk t ON cdr.trunk_id = t.id 
             WHERE cdr.id = ?", [$id]
        );
    }

    public function findByCallId(string $callId): ?array
    {
        return $this->db->fetchOne("SELECT * FROM cdr_record WHERE call_id = ?", [$callId]);
    }

    public function create(array $data): int
    {
        $fields = [
            'call_id', 'clid', 'clid_name', 'src', 'dst', 'trunk_id', 'extension_id',
            'queue_id', 'did_id', 'direction', 'disposition', 'dialstatus',
            'duration', 'billsec', 'start_time', 'answer_time', 'end_time',
            'ring_time', 'wait_time', 'cost', 'rate_id', 'account_id',
            'recording_url', 'is_recorded', 'hangup_cause', 'hangup_party', 'user_field'
        ];
        $insert = array_intersect_key($data, array_flip($fields));
        return $this->db->insert('cdr_record', $insert);
    }

    public function update(int $id, array $data): int
    {
        return $this->db->update('cdr_record', $data, 'id = :id', ['id' => $id]);
    }

    /**
     * 计算通话费用
     */
    public function calculateCost(int $billsec, int $rateId): float
    {
        $rate = $this->db->fetchOne("SELECT * FROM billing_rate WHERE id = ? AND status = 1", [$rateId]);
        if (!$rate) {
            return 0.0;
        }

        $billable = max(0, $billsec - $rate['free_seconds']);
        if ($billable <= 0) {
            return 0.0;
        }

        $block = $rate['billing_block'];
        $blocks = ceil($billable / $block);
        $cost = $rate['connection_fee'] + ($blocks * $rate['rate_per_minute'] * $block / 60);

        return round($cost, 4);
    }

    /**
     * 汇总统计
     */
    public function getSummary(array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['date_from'])) {
            $where[] = 'start_time >= :date_from';
            $params['date_from'] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'start_time <= :date_to';
            $params['date_to'] = $filters['date_to'] . ' 23:59:59';
        }
        if (!empty($filters['extension_id'])) {
            $where[] = 'extension_id = :extension_id';
            $params['extension_id'] = $filters['extension_id'];
        }
        if (!empty($filters['trunk_id'])) {
            $where[] = 'trunk_id = :trunk_id';
            $params['trunk_id'] = $filters['trunk_id'];
        }

        $whereStr = implode(' AND ', $where);

        $total = $this->db->fetchOne(
            "SELECT COUNT(*) as cnt, SUM(duration) as total_duration, SUM(billsec) as total_billsec, SUM(cost) as total_cost 
             FROM cdr_record WHERE $whereStr",
            $params
        );

        $byDisposition = $this->db->fetchAll(
            "SELECT disposition, COUNT(*) as cnt, SUM(duration) as duration 
             FROM cdr_record WHERE $whereStr GROUP BY disposition",
            $params
        );

        $byDirection = $this->db->fetchAll(
            "SELECT direction, COUNT(*) as cnt, SUM(duration) as duration, SUM(cost) as cost 
             FROM cdr_record WHERE $whereStr GROUP BY direction",
            $params
        );

        return [
            'total_calls' => (int)($total['cnt'] ?? 0),
            'total_duration' => (int)($total['total_duration'] ?? 0),
            'total_billsec' => (int)($total['total_billsec'] ?? 0),
            'total_cost' => (float)($total['total_cost'] ?? 0),
            'by_disposition' => $byDisposition,
            'by_direction' => $byDirection,
        ];
    }

    /**
     * 实时通道数
     */
    public function getActiveCalls(): int
    {
        return $this->db->count('cdr_record', "disposition = 'ANSWERED' AND end_time IS NULL");
    }

    /**
     * 按时段统计
     */
    public function getHourlyStats(string $date):