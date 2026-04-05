<?php
$pageTitle = 'SIP中继管理';
require __DIR__ . '/../layouts/header.php';
$trunks = $trunks ?? [];
$pagination = $pagination ?? [];
$f = $filters ?? [];
?>
<div class="toolbar">
    <form method="GET" action="/public/index.php" style="display:flex;gap:10px;flex-wrap:wrap;flex:1">
        <input type="hidden" name="c" value="trunk">
        <input type="text" name="search" class="form-control" placeholder="搜索中继名称/地址..." value="<?= htmlspecialchars($f['search'] ?? '') ?>" style="width:200px">
        <select name="status" class="form-control">
            <option value="">全部状态</option>
            <option value="active" <?= ($f['status'] ?? '') === 'active' ? 'selected' : '' ?>>活跃</option>
            <option value="inactive" <?= ($f['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>停用</option>
            <option value="blocked" <?= ($f['status'] ?? '') === 'blocked' ? 'selected' : '' ?>>阻断</option>
        </select>
        <select name="type" class="form-control">
            <option value="">全部类型</option>
            <option value="register" <?= ($f['type'] ?? '') === 'register' ? 'selected' : '' ?>>注册式</option>
            <option value="symmetric" <?= ($f['type'] ?? '') === 'symmetric' ? 'selected' : '' ?>>对称式</option>
            <option value="asymmetric" <?= ($f['type'] ?? '') === 'asymmetric' ? 'selected' : '' ?>>非对称式</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">🔍 搜索</button>
    </form>
    <a href="/public/index.php?c=trunk&a=create" class="btn btn-success">+ 新增中继</a>
</div>

<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>名称</th>
                    <th>类型</th>
                    <th>对端地址</th>
                    <th>传输</th>
                    <th>状态</th>
                    <th>并发/上限</th>
                    <th>累计呼叫</th>
                    <th>最后保活</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($trunks as $t): ?>
                    <tr>
                        <td><?= $t['id'] ?></td>
                        <td><?= htmlspecialchars($t['name']) ?></td>
                        <td><span class="badge badge-info"><?= $t['type'] === 'register' ? '注册式' : ($t['type'] === 'symmetric' ? '对称式' : '非对称式') ?></span></td>
                        <td><?= htmlspecialchars($t['host']) ?>:<?= $t['port'] ?></td>
                        <td><span class="badge badge-gray"><?= strtoupper($t['transport']) ?></span></td>
                        <td>
                            <span class="badge badge-<?= $t['status'] === 'active' ? 'success' : ($t['status'] === 'blocked' ? 'danger' : 'warning') ?>">
                                <?= $t['status'] === 'active' ? '活跃' : ($t['status'] === 'blocked' ? '阻断' : '停用') ?>
                            </span>
                        </td>
                        <td><?= $t['call_count'] ?> / <?= $t['max_channels'] ?></td>
                        <td><?= number_format($t['total_calls']) ?></td>
                        <td><?= $t['last_keepalive_at'] ? substr($t['last_keepalive_at'], 0, 16) : '-' ?></td>
                        <td>
                            <a href="/public/index.php?c=trunk&a=edit&id=<?= $t['id'] ?>" class="btn btn-secondary btn-sm">编辑</a>
                            <a href="/public/index.php?c=trunk&a=stats&id=<?= $t['id'] ?>" class="btn btn-secondary btn-sm">📊 统计</a>
                            <a href="javascript:App.delete('/public/index.php?c=trunk&a=delete&id=<?= $t['id'] ?>', '确认删除中继【<?= htmlspecialchars($t['name']) ?>】？')" class="btn btn-danger btn-sm">删除</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($trunks)): ?>
                    <tr><td colspan="10" style="text-align:center;padding:40px;color:var(--text-muted)">暂无数据</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if (!empty($pagination['last_page']) && $pagination['last_page'] > 1): ?>
    <div class="pagination">
        <?php if ($pagination['page'] > 1): ?>
            <a href="?c=trunk&page=<?= $pagination['page'] - 1 ?>">← 上一页</a>
        <?php endif; ?>
        <span>第 <?= $pagination['page'] ?> / <?= $pagination['last_page'] ?> 页</span>
        <?php if ($pagination['page'] < $pagination['last_page']): ?>
            <a href="?c=trunk&page=<?= $pagination['page'] + 1 ?>">下一页 →</a>
        <?php endif; ?>
        <span style="margin-left:8px;color:var(--text-muted)">共 <?= $pagination['total'] ?> 条</span>
    </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
