<?php
/**
 * SIP 分机模型
 */

namespace CloudComm\Models;

use CloudComm\Db\Database;

class SipExtensionModel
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
            $where[] = 'e.status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['queue_id'])) {
            $where[] = 'e.queue_id = :queue_id';
            $params['queue_id'] = $filters['queue_id'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(e.extension LIKE :search OR e.caller_name LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }

        $sql = "SELECT e.*, q.name AS queue_name 
                FROM sip_extension e 
                LEFT JOIN sip_queue q ON e.queue_id = q.id 
                WHERE " . implode(' AND ', $where) . " ORDER BY e.extension+0 ASC";
        return $this->db->paginate($sql, $params, $page, $perPage);
    }

    public function find(int $id): ?array
    {
        return $this->db->fetchOne(
            "SELECT e.*, q.name AS queue_name FROM sip_extension e LEFT JOIN sip_queue q ON e.queue_id = q.id WHERE e.id = ?",
            [$id]
        );
    }

    public function findByExtension(string $extension): ?array
    {
        return $this->db->fetchOne("SELECT * FROM sip_extension WHERE extension = ?", [$extension]);
    }

    public function create(array $data): int
    {
        $fields = [
            'extension', 'password', 'caller_name', 'email', 'vm_enabled', 'vm_password',
            'call_forward', 'call_transfer', 'record_enabled', 'max_call_duration',
            'queue_id', 'ring_timeout', 'context', 'created_by'
        ];
        $insert = array_intersect_key($data, array_flip($fields));
        return $this->db->insert('sip_extension', $insert);
    }

    public function update(int $id, array $data): int
    {
        $fields = [
            'password', 'caller_name', 'email', 'vm_enabled', 'vm_password',
            'call_forward', 'call_transfer', 'record_enabled', 'max_call_duration',
            'queue_id', 'ring_timeout', 'context'
        ];
        $update = array_intersect_key($data, array_flip($fields));
        return $this->db->update('sip_extension', $update, 'id = :id', ['id' => $id]);
    }

    public function delete(int $id): int
    {
        return $this->db->delete('sip_extension', 'id = :id', ['id' => $id]);
    }

    public function updateRegistration(int $id, array $data): int
    {
        $fields = ['status', 'user_agent', 'ip_address', 'port', 'expires', 'registered_at', 'last_activity_at'];
        $update = array_intersect_key($data, array_flip($fields));
        return $this->db->update('sip_extension', $update, 'id = :id', ['id' => $id]);
    }

    public function getRegisteredExtensions(): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM sip_extension WHERE status = 'registered' ORDER BY extension+0"
        );
    }

    public function getOnlineCount(): int
    {
        return $this->db->count('sip_extension', "status = 'registered'");
    }

    public function getCountByStatus(): array
    {
        return $this->db->fetchAll(
            "SELECT status, COUNT(*) as count FROM sip_extension GROUP BY status"
        );
    }

    public function bulkUpdateStatus(array $ids, string $status): int
    {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $this->db->query(
            "UPDATE sip_extension SET status = ? WHERE id IN ($placeholders)",
            array_merge([$status], $ids)
        );
        return count($ids);
    }

    public function getExtensionsByQueue(int $queueId): array
    {
        return $this->db->fetchAll(
            "SELECT e.* FROM sip_extension e INNER JOIN sip_queue_member qm ON e.id = qm.extension_id WHERE qm.queue_id = ? AND e.status = 'registered' ORDER BY e.extension+0",
            [$queueId]
        );
    }
}
