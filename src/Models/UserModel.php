<?php
/**
 * 用户认证模型
 */

namespace CloudComm\Models;

use CloudComm\Db\Database;

class UserModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function authenticate(string $username, string $password): ?array
    {
        $user = $this->db->fetchOne(
            "SELECT u.*, r.name AS role_name, r.slug AS role_slug, r.permissions 
             FROM sys_user u 
             LEFT JOIN sys_role r ON u.role_id = r.id 
             WHERE u.username = ? AND u.status = 1 AND u.deleted_at IS NULL",
            [$username]
        );

        if (!$user) {
            return null;
        }

        if (!password_verify($password, $user['password'])) {
            return null;
        }

        $user['permissions'] = json_decode($user['permissions'], true) ?? [];

        return $user;
    }

    public function getPermissions(int $roleId): array
    {
        $role = $this->db->fetchOne("SELECT permissions FROM sys_role WHERE id = ?", [$roleId]);
        if (!$role) return [];
        $perms = json_decode($role['permissions'], true) ?? [];
        return in_array('*', $perms) ? ['*'] : $perms;
    }

    public function hasPermission(array $permissions, string $permission): bool
    {
        if (in_array('*', $permissions)) {
            return true;
        }
        return in_array($permission, $permissions);
    }

    public function findById(int $id): ?array
    {
        return $this->db->fetchOne(
            "SELECT u.id, u.username, u.real_name, u.email, u.phone, u.avatar, u.role_id, 
                    u.status, u.last_login_at, u.last_login_ip, u.created_at,
                    r.name AS role_name, r.slug AS role_slug, r.permissions
             FROM sys_user u
             LEFT JOIN sys_role r ON u.role_id = r.id
             WHERE u.id = ? AND u.deleted_at IS NULL",
            [$id]
        );
    }

    public function updateLoginInfo(int $id, string $ip): void
    {
        $this->db->update('sys_user', [
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => $ip,
        ], 'id = :id', ['id' => $id]);
    }

    public function listUsers(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $where = ['u.deleted_at IS NULL'];
        $params = [];
        if (!empty($filters['role_id'])) {
            $where[] = 'u.role_id = :role_id';
            $params['role_id'] = $filters['role_id'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'u.status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(u.username LIKE :search OR u.real_name LIKE :search OR u.email LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        $sql = "SELECT u.id, u.username, u.real_name, u.email, u.phone, u.status, u.last_login_at, u.last_login_ip, u.created_at, r.name AS role_name 
                FROM sys_user u LEFT JOIN sys_role r ON u.role_id = r.id 
                WHERE " . implode(' AND ', $where) . " ORDER BY u.id ASC";
        return $this->db->paginate($sql, $params, $page, $perPage);
    }

    public function createUser(array $data): int
    {
        if (!empty($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_ARGON2ID);
        }
        return $this->db->insert('sys_user', $data);
    }

    public function updateUser(int $id, array $data): int
    {
        if (isset($data['password'])) {
            if (empty($data['password'])) {
                unset($data['password']);
            } else {
                $data['password'] = password_hash($data['password'], PASSWORD_ARGON2ID);
            }
        }
        return $this->db->update('sys_user', $data, 'id = :id', ['id' => $id]);
    }

    public function deleteUser(int $id): int
    {
        return $this->db->update('sys_user', ['deleted_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $id]);
    }

    // 审计日志
    public function logAudit(int $userId, string $username, string $action, string $module, ?string $targetType = null, ?string $targetId = null, ?array $detail = null, ?string $ip = null): void
    {
        $this->db->insert('sys_audit_log', [
            'user_id' => $userId,
            'username' => $username,
            'action' => $action,
            'module' => $module,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'detail' => $detail ? json_encode($detail, JSON_UNESCAPED_UNICODE) : null,
            'ip' => $ip,
        ]);
    }

    public function listAuditLogs(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['user_id'])) {
            $where[] = 'user_id = :user_id';
            $params['user_id'] = $filters['user_id'];
        }
        if (!empty($filters['module'])) {
            $where[] = 'module = :module';
            $params['module'] = $filters['module'];
        }
        if (!empty($filters['action'])) {
            $where[] = 'action = :action';
            $params['action'] = $filters['action'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'created_at >= :date_from';
            $params['date_from'] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'created_at <= :date_to';
            $params['date_to'] = $filters['date_to'] . ' 23:59:59';
        }
        $sql = "SELECT * FROM sys_audit_log WHERE " . implode(' AND ', $where) . " ORDER BY id DESC";
        return $this->db->paginate($sql, $params, $page, $perPage);
    }

    // 角色管理
    public function listRoles(): array
    {
        return $this->db->fetchAll("SELECT * FROM sys_role ORDER BY is_system DESC, id ASC");
    }

    public function createRole(array $data): int
    {
        if (isset($data['permissions']) && is_array($data['permissions'])) {
            $data['permissions'] = json_encode($data['permissions'], JSON_UNESCAPED_UNICODE);
        }
        return $this->db->insert('sys_role', $data);
    }

    public function updateRole(int $id, array $data): int
    {
        if (isset($data['permissions']) && is_array($data['permissions'])) {
            $data['permissions'] = json_encode($data['permissions'], JSON_UNESCAPED_UNICODE);
        }
        return $this->db->update('sys_role', $data, 'id = :id', ['id' => $id]);
    }

    public function deleteRole(int $id): int
    {
        $role = $this->db->fetchOne("SELECT is_system FROM sys_role WHERE id = ?", [$id]);
        if ($role && $role['is_system']) {
            return 0; // 系统内置角色不可删除
        }
        return $this->db->delete('sys_role', 'id = :id AND is_system = 0', ['id' => $id]);
    }
}
