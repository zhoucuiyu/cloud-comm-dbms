<?php
/**
 * DID 号码模型
 */

namespace CloudComm\Models;

use CloudComm\Db\Database;

class DidModel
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
            $where[] = 'd.status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['trunk_id'])) {
            $where[] = 'd.trunk_id = :trunk_id';
            $params['trunk_id'] = $filters['trunk_id'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(d.number LIKE :search OR d.description LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        $sql = "SELECT d.*, t.name AS trunk_name 
                FROM did_number d 
                LEFT JOIN sip_trunk t ON d.trunk_id = t.id 
                WHERE " . implode(' AND ', $where) . " ORDER BY d.id DESC";
        return $this->db->paginate($sql, $params, $page, $perPage);
    }

    public function find(int $id): ?array
    {
        return $this->db->fetchOne(
            "SELECT d.*, t.name AS trunk_name FROM did_number d LEFT JOIN sip_trunk t ON d.trunk_id = t.id WHERE d.id = ?",
            [$id]
        );
    }

    public function findByNumber(string $number): ?array
    {
        return $this->db->fetchOne("SELECT * FROM did_number WHERE number = ? AND status = 1", [$number]);
    }

    public function create(array $data): int
    {
        $fields = ['number', 'description', 'trunk_id', 'destination_type', 'destination_value',
                    'ivr_id', 'failover_type', 'failover_value', 'billing_type', 'monthly_fee',
                    'setup_fee', 'status', 'activated_at', 'expired_at'];
        return $this->db->insert('did_number', array_intersect_key($data, array_flip($fields)));
    }

    public function update(int $id, array $data): int
    {
        return $this->db->update('did_number', $data, 'id = :id', ['id' => $id]);
    }

    public function delete(int $id): int
    {
        return $this->db->delete('did_number', 'id = :id', ['id' => $id]);
    }

    public function getStats(): array
    {
        $total = $this->db->count('did_number');
        $active = $this->db->count('did_number', 'status = 1');
        $inactive = $this->db->count('did_number', 'status = 0');
        return ['total' => $total, 'active' => $active, 'inactive' => $inactive];
    }
}

/**
 * IVR 模型
 */
class IvrModel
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
        $sql = "SELECT * FROM ivr_menu WHERE " . implode(' AND ', $where) . " ORDER BY id DESC";
        return $this->db->paginate($sql, $params, $page, $perPage);
    }

    public function find(int $id): ?array
    {
        $menu = $this->db->fetchOne("SELECT * FROM ivr_menu WHERE id = ?", [$id]);
        if ($menu) {
            $menu['options'] = $this->db->fetchAll(
                "SELECT * FROM ivr_option WHERE menu_id = ? ORDER BY priority ASC, digit ASC",
                [$id]
            );
        }
        return $menu;
    }

    public function create(array $data): int
    {
        $this->db->begin();
        try {
            $menuData = array_intersect_key($data, array_flip(['name','extension','description','prompt_audio','timeout','invalid_audio','invalid_retry','timeout_action','direct_dial','allow_fax','status','created_by']));
            $id = $this->db->insert('ivr_menu', $menuData);

            if (!empty($data['options'])) {
                foreach ($data['options'] as $opt) {
                    $opt['menu_id'] = $id;
                    $this->db->insert('ivr_option', $opt);
                }
            }
            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function update(int $id, array $data): int
    {
        $this->db->begin();
        try {
            $menuData = array_intersect_key($data, array_flip(['name','extension','description','prompt_audio','timeout','invalid_audio','invalid_retry','timeout_action','direct_dial','allow_fax','status']));
            $affected = $this->db->update('ivr_menu', $menuData, 'id = :id', ['id' => $id]);

            if (isset($data['options'])) {
                $this->db->delete('ivr_option', 'menu_id = :menu_id', ['menu_id' => $id]);
                foreach ($data['options'] as $opt) {
                    $opt['menu_id'] = $id;
                    $this->db->insert('ivr_option', $opt);
                }
            }
            $this->db->commit();
            return $affected;
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function delete(int $id): int
    {
        $this->db->begin();
        try {
            $this->db->delete('ivr_option', 'menu_id = :id', ['id' => $id]);
            $affected = $this->db->delete('ivr_menu', 'id = :id', ['id' => $id]);
            $this->db->commit();
            return $affected;
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }
}
