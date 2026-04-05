<?php
/**
 * SIP 中继模型
 */

namespace CloudComm\Models;

use CloudComm\Db\Database;

class SipTrunkModel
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

        if (!empty($filters['status'])) {
            $where[] = 'status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['type'])) {
            $where[] = 'type = :type';
            $params['type'] = $filters['type'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(name LIKE :search OR host LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }

        $sql = "SELECT * FROM sip_trunk WHERE " . implode(' AND ', $where) . " ORDER BY id DESC";
        return $this->db->paginate($sql, $params, $page, $perPage);
    }

    public function find(int $id): ?array
    {
        return $this->db->fetchOne("SELECT * FROM sip_trunk WHERE id = ?", [$id]);
    }

    public function create(array $data): int
    {
        $fields = [
            'name', 'host', 'port', 'transport', 'type', 'username', 'auth_id',
            'password', 'from_user', 'from_domain', 'context', 'codecs', 'dtmf_mode',
            'max_channels', 'timeout', 'status', 'qualify', 'created_by'
        ];
        $insert = array_intersect_key($data, array_flip($fields));
        return $this->db->insert('sip_trunk', $insert);
    }

    public function update(int $id, array $data): int
    {
        $fields = [
            'name', 'host', 'port', 'transport', 'type', 'username', 'auth_id',
            'password', 'from_user', 'from_domain', 'context', 'codecs', 'dtmf_mode',
            'max_channels', 'timeout', 'status', 'qualify'
        ];
        $update = array_intersect_key($data, array_flip($fields));
        return $this->db->update('sip_trunk', $update, 'id = :id', ['id' => $id]);
    }

    public function delete(int $id): int
    {
        return $this->db->delete('sip_trunk', 'id = :id', ['id' => $id]);
    }

    public function updateStatus(int $id, string $status): int
    {
        return $this->db->update('sip_trunk', ['status' => $status], 'id = :id', ['id' => $id]);
    }

    public function updateRegistration(int $id, array $data): int
    {
        $fields = ['last_register_at', 'last_keepalive_at', 'status'];
        $update = array_intersect_key($data, array_flip($fields));
        return $this->db->update('sip_trunk', $update, 'id = :id', ['id' => $id]);
    }

    public function incrementCallCount(int $id): void
    {
        $this->db->query(
            "UPDATE sip_trunk SET call_count = call_count + 1, total_calls = total_calls + 1 WHERE id = ?",
            [$id]
        );
    }

    public function decrementCallCount(int $id): void
    {
        $this->db->query(
            "UPDATE sip_trunk SET call_count = GREATEST(call_count - 1, 0) WHERE id = ?",
            [$id]
        );
    }

    public function recordFailure(int $id): void
    {
        $this->db->query(
            "UPDATE sip_trunk SET total_failures = total_failures + 1 WHERE id = ?",
            [$id]
        );
    }

    public function getActiveTrunks(): array
    {
        return $this->db->fetchAll("SELECT * FROM sip_trunk WHERE status = 'active' ORDER BY name");
    }

    public function getStats(int $trunkId, string $date): ?array
    {
        return $this->db->fetchOne(
            "SELECT * FROM sip_trunk_stats WHERE trunk_id = ? AND stat_date = ?",
            [$trunkId, $date]
        );
    }

    public function upsertStats(int $trunkId, string $date, array $data): void
    {
        $existing = $this->getStats($trunkId, $date);
        if ($existing) {
            $this->db->update('sip_trunk_stats', $data, 'id = :id', ['id' => $existing['id']]);
        } else {
            $this->db->insert('sip_trunk_stats', array_merge(['trunk_id' => $trunkId, 'stat_date' => $date], $data));
        }
    }

    public function getDailyStats(int $trunkId, int $days = 30): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM sip_trunk_stats WHERE trunk_id = ? AND stat_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY) ORDER BY stat_date",
            [$trunkId, $days]
        );
    }
}
