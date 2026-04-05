<?php
/**
 * 计费模型
 */

namespace CloudComm\Models;

use CloudComm\Db\Database;

class BillingModel
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ==================== 账户 ====================
    public function listAccounts(array $filters = [], int $page = 1, int $perPage = 20): array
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
            $where[] = '(account_number LIKE :search OR name LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }
        $sql = "SELECT * FROM billing_account WHERE " . implode(' AND ', $where) . " ORDER BY id DESC";
        return $this->db->paginate($sql, $params, $page, $perPage);
    }

    public function findAccount(int $id): ?array
    {
        return $this->db->fetchOne("SELECT * FROM billing_account WHERE id = ?", [$id]);
    }

    public function createAccount(array $data): int
    {
        return $this->db->insert('billing_account', $data);
    }

    public function updateAccount(int $id, array $data): int
    {
        return $this->db->update('billing_account', $data, 'id = :id', ['id' => $id]);
    }

    /**
     * 扣费
     */
    public function charge(int $accountId, float $amount, string $description = '', ?string $refId = null): bool
    {
        $account = $this->findAccount($accountId);
        if (!$account) {
            return false;
        }

        if ($account['type'] === 'prepaid' && $account['balance'] < $amount) {
            return false; // 余额不足
        }

        $this->db->begin();
        try {
            $balanceBefore = $account['balance'];
            $balanceAfter = $account['type'] === 'prepaid'
                ? $account['balance'] - $amount
                : $account['balance']; // 后付费不减余额

            $this->db->update('billing_account', ['balance' => $balanceAfter], 'id = :id', ['id' => $accountId]);

            $this->db->insert('billing_transaction', [
                'account_id' => $accountId,
                'type' => 'call',
                'amount' => -$amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference_id' => $refId,
                'description' => $description,
            ]);

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollback();
            return false;
        }
    }

    /**
     * 充值
     */
    public function recharge(int $accountId, float $amount, string $paymentMethod = 'manual', ?string $transactionRef = null): bool
    {
        $account = $this->findAccount($accountId);
        if (!$account) return false;

        $this->db->begin();
        try {
            $balanceBefore = $account['balance'];
            $balanceAfter = $balanceBefore + $amount;

            $this->db->update('billing_account', ['balance' => $balanceAfter], 'id = :id', ['id' => $accountId]);

            $this->db->insert('billing_transaction', [
                'account_id' => $accountId,
                'type' => 'charge',
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'payment_method' => $paymentMethod,
                'transaction_ref' => $transactionRef,
                'description' => '账户充值',
            ]);

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollback();
            return false;
        }
    }

    public function getAccountTransactions(int $accountId, int $page = 1, int $perPage = 20): array
    {
        $sql = "SELECT * FROM billing_transaction WHERE account_id = ? ORDER BY created_at DESC";
        return $this->db->paginate($sql, [$accountId], $page, $perPage);
    }

    // ==================== 费率 ====================
    public function listRates(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['type'])) {
            $where[] = 'type = :type';
            $params['type'] = $filters['type'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'status = :status';
            $params['status'] = $filters['status'];
        }
        $sql = "SELECT * FROM billing_rate WHERE " . implode(' AND ', $where) . " ORDER BY priority DESC, id ASC";
        return $this->db->paginate($sql, $params, $page, $perPage);
    }

    public function findRate(int $id): ?array
    {
        return $this->db->fetchOne("SELECT * FROM billing_rate WHERE id = ?", [$id]);
    }

    /**
     * 根据号码匹配费率
     */
    public function matchRate(string $number, string $type): ?array
    {
        $rates = $this->db->fetchAll(
            "SELECT * FROM billing_rate WHERE type = ? AND status = 1 
             AND effective_from <= CURDATE() 
             AND (effective_to IS NULL OR effective_to >= CURDATE())
             ORDER BY priority DESC",
            [$type]
        );

        foreach ($rates as $rate) {
            if (preg_match('/^' . str_replace(['_', 'X', 'Z', 'N'], ['\d', '\d', '[1-9]', '[2-9]'), $rate['destination_pattern']) . '$/', $number)) {
                return $rate;
            }
        }
        return null;
    }

    public function createRate(array $data): int
    {
        return $this->db->insert('billing_rate', $data);
    }

    public function updateRate(int $id, array $data): int
    {
        return $this->db->update('billing_rate', $data, 'id = :id', ['id' => $id]);
    }

    public function deleteRate(int $id): int
    {
        return $this->db->delete('billing_rate', 'id = :id', ['id' => $id]);
    }

    // ==================== 统计 ====================
    public function getDashboardStats(): array
    {
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');

        $totalAccounts = $this->db->count('billing_account', 'status = 1');
        $totalBalance = $this->db->fetchOne(
            "SELECT SUM(balance) as total FROM billing_account WHERE status = 1"
        )['total'] ?? 0;

        $todayCost = $this->db->fetchOne(
            "SELECT SUM(ABS(amount)) as cost FROM billing_transaction WHERE type = 'call' AND DATE(created_at) = ?",
            [$today]
        )['cost'] ?? 0;

        $monthCost = $this->db->fetchOne(
            "SELECT SUM(ABS(amount)) as cost FROM billing_transaction WHERE type = 'call' AND DATE(created_at) >= ?",
            [$monthStart]
        )['cost'] ?? 0;

        return [
            'total_accounts' => $totalAccounts,
            'total_balance' => round($totalBalance, 2),
            'today_cost' => round($todayCost, 4),
            'month_cost' => round($monthCost, 4),
        ];
    }
}
