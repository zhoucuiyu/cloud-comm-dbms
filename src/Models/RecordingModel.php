<?php
/**
 * 录音模型
 */

namespace CloudComm\Models;

use CloudComm\Db\Database;

class RecordingModel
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
        if (!empty($filters['extension_id'])) {
            $where[] = 'extension_id = :extension_id';
            $params['extension_id'] = $filters['extension_id'];
        }
        if (!empty($filters['type'])) {
            $where[] = 'type = :type';
            $params['type'] = $filters['type'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'created_at >= :date_from';
            $params['date_from'] = $filters['date_from'] . ' 00:00:00';
        }
        $sql = "SELECT r.*, e.extension 
                FROM recording r 
                LEFT JOIN sip_extension e ON r.extension_id = e.id 
                WHERE " . implode(' AND ', $where) . " ORDER BY r.created_at DESC";
        return $this->db->paginate($sql, $params, $page, $perPage);
    }

    public function find(int $id): ?array
    {
        return $this->db->fetchOne("SELECT * FROM recording WHERE id = ?", [$id]);
    }

    public function create(array $data): int
    {
        return $this->db->insert('recording', $data);
    }

    public function delete(int $id): int
    {
        $rec = $this->find($id);
        if ($rec && $rec['file_path'] && file_exists($rec['file_path'])) {
            unlink($rec['file_path']);
        }
        return $this->db->delete('recording', 'id = :id', ['id' => $id]);
    }

    public function getTotalSize(): int
    {
        $result = $this->db->fetchOne("SELECT SUM(file_size) as total FROM recording");
        return (int)($result['total'] ?? 0);
    }
}
