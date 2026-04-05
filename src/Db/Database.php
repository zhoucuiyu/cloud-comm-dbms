<?php
/**
 * 数据库连接管理 - 单例模式
 */

namespace CloudComm\Db;

use PDO;
use PDOException;
use PDOStatement;

class Database
{
    private static ?Database $instance = null;
    private PDO $pdo;
    private bool $inTransaction = false;

    private function __construct()
    {
        $config = require __DIR__ . '/../../config/config.php';
        $db = $config['db'];

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $db['host'], $db['port'], $db['name'], $db['charset']
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
        ];

        try {
            $this->pdo = new PDO($dsn, $db['user'], $db['pass'], $options);
        } catch (PDOException $e) {
            throw new \RuntimeException('数据库连接失败: ' . $e->getMessage());
        }
    }

    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    public function begin(): void
    {
        if (!$this->inTransaction) {
            $this->pdo->beginTransaction();
            $this->inTransaction = true;
        }
    }

    public function commit(): void
    {
        if ($this->inTransaction) {
            $this->pdo->commit();
            $this->inTransaction = false;
        }
    }

    public function rollback(): void
    {
        if ($this->inTransaction) {
            $this->pdo->rollBack();
            $this->inTransaction = false;
        }
    }

    /**
     * 执行查询，返回 PDOStatement
     */
    public function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * 获取单行
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $result = $this->query($sql, $params)->fetch();
        return $result ?: null;
    }

    /**
     * 获取所有行
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    /**
     * 插入并返回自增ID
     */
    public function insert(string $table, array $data): int
    {
        $fields = array_keys($data);
        $placeholders = array_map(fn($f) => ":$f", $fields);
        $sql = sprintf(
            "INSERT INTO `%s` (%s) VALUES (%s)",
            $table,
            '`' . implode('`,`', $fields) . '`',
            implode(',', $placeholders)
        );
        $this->query($sql, $data);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * 更新并返回影响行数
     */
    public function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $set = array_map(fn($f) => "`$f` = :$f", array_keys($data));
        $sql = sprintf(
            "UPDATE `%s` SET %s WHERE %s",
            $table,
            implode(',', $set),
            $where
        );
        $this->query($sql, array_merge($data, $whereParams));
        return $this->query("SELECT ROW_COUNT()")->fetchColumn();
    }

    /**
     * 删除并返回影响行数
     */
    public function delete(string $table, string $where, array $whereParams = []): int
    {
        $sql = "DELETE FROM `$table` WHERE $where";
        $this->query($sql, $whereParams);
        return $this->query("SELECT ROW_COUNT()")->fetchColumn();
    }

    /**
     * 统计数量
     */
    public function count(string $table, string $where = '1=1', array $params = []): int
    {
        $sql = "SELECT COUNT(*) FROM `$table` WHERE $where";
        return (int) $this->fetchOne($sql, $params)['COUNT(*)'];
    }

    /**
     * 分页查询
     */
    public function paginate(string $sql, array $params, int $page, int $perPage): array
    {
        $total = $this->fetchOne(
            "SELECT COUNT(*) FROM ({$sql}) AS t",
            $params
        )['COUNT(*)'] ?? 0;

        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;
        $data = $this->fetchAll(
            "{$sql} LIMIT :offset LIMIT :limit",
            array_merge($params, ['offset' => $offset, 'limit' => $perPage])
        );

        return [
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => $total > 0 ? ceil($total / $perPage) : 1,
            'data' => $data,
        ];
    }
}
