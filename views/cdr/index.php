<?php
$pageTitle = '通话详单';
require __DIR__ . '/../layouts/header.php';
$records = $records ?? [];
$pagination = $pagination ?? [];
$f = $filters ?? [];
?>
<div class="toolbar">
    <form method="GET" action="/public/index.php" style="display:flex;gap:10px;flex-wrap:wrap;flex:1">
        <input type="hidden" name="c" value="cdr">
        <input type="text" name="src" class="form-control" placeholder="主叫号码" value="<?= htmlspecialchars($f['src'] ?? '') ?>" style="width:140px">
        <input type="text" name="dst" class="form-control" placeholder="被叫号码" value="<?= htmlspecialchars($f['dst'] ?? '') ?>" style="width:140px">
        <input type="date" name="date_from" class="form-control" value="<?= $f['date_from'] ?? '' ?>" style="width:150px">
        <input type="date" name="date_to" class="form-control" value="<?= $f['date_to'] ?? '' ?>" style="width:150px">
        <select name="direction" class="form-control">
            <option value="">全方向</option>
            <option value="inbound" <?= ($f['direction'] ?? '') === 'inbound' ? 'selected' : '' ?>>呼入</option>
            <option value="outbound" <?= ($f['direction'] ?? '') === 'outbound' ? 'selected' : '' ?>>呼出</option>
            <option value="internal" <?= ($f['direction'] ?? '') === 'internal' ? 'selected' : '' ?>>内部</option>
        </select>
        <select name="disposition" class="form-control">
            <option value="">全状态</option>
            <option value="ANSWERED" <?= ($f['disposition'] ?? '') === 'ANSWERED' ? 'selected' : '' ?>>已接通</option>
            <option value="NO ANSWER" <?= ($f['disposition'] ?? '') === 'NO ANSWER' ? 'selected' : '' ?>>无应答</option>
            <option value="BUSY" <?= ($f['disposition'] ?? '') === 'BUSY' ? 'selected' : '' ?>>忙</option>
            <option value="FAILED" <?= ($f['disposition'] ?? '') === 'FAILED' ? 'selected' : '' ?>>失败</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">🔍 搜索</button>
    </form>
    <a href="/public/index.php?c=cdr&a=export&<?= http_build_query(array_filter($f)) ?>" class="btn btn-secondary">📥 导出CSV</a>
    <a href="/public/index.php?c=cdr&a=summary" class="btn btn-secondary">📊 统计报表</a>
</div>

<div class="card">
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>呼叫ID</th>
                    <th>方向</th>
                    <th>主叫</th>
                    <th>被叫</th>
                    <th>分机</th>
                    <th>中继</th>
                    <th>状态</th>
                    <th>时长</th>
                    <th>费用</th>
                    <th>开始时间</th>
                    <th>录音</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($records as $r): ?>
                    <tr>
                        <td style="font-size:11px;color:var(--text-muted);max-width:120px;overflow:hidden;text-overflow:ellipsis"><?= htmlspecialchars($r['call_id'] ?? '') ?></td>
                        <td><span class="badge badge-<?= $r['direction'] === 'inbound' ? 'success' : ($r['direction'] === 'outbound' ? 'info' : 'gray') ?>"><?= \CloudComm\Utils\Helper::directionLabel($r['direction']) ?></span></td>
                        <td><?= htmlspecialchars($r['clid'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($r['dst'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($r['extension'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($r['trunk_name'] ?? '-') ?></td>
                        <td>
                            <span class="badge badge-<?= $r['disposition'] === 'ANSWERED' ? 'success' : ($r['disposition'] === 'FAILED' ? 'danger' : 'warning') ?>">
                                <?= \CloudComm\Utils\Helper::dispositionLabel($r['disposition']) ?>
                            </span>
                        </td>
                        <td><?= \CloudComm\Utils\Helper::formatDuration($r['duration']) ?></td>
                        <td><?= \CloudComm\Utils\Helper::formatMoney($r['cost'] ?? 0) ?></td>
                        <td><?= \CloudComm\Utils\Helper::formatDateTime($r['start_time'] ?? '') ?></td>
                        <td>
                            <?php if (!empty($r['recording_url'])): ?>
                                <a href="<?= htmlspecialchars($r['recording_url']) ?>" target="_blank" class="btn btn-secondary btn-sm">🎵 播放</a>
                            <?php else: ?>
                                <span style="color:var(--text-muted)">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($records)): ?>
                    <tr><td colspan="11" style="text-align:center;padding:40px;color:var(--text-muted)">暂无记录</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if (!empty($pagination['last_page']) && $pagination['last_page'] > 1): ?>
    <div class="pagination">
        <?php if ($pagination['page'] > 1): ?>
            <a href="?c=cdr&page=<?= $pagination['page'] - 1 ?>&<?= http_build_query(array_filter($f)) ?>">← 上一页</a>
        <?php endif; ?>
        <span>第 <?= $pagination['page'] ?> / <?= $pagination['last_page'] ?> 页，共 <?= $pagination['total'] ?> 条</span>
        <?php if ($pagination['page'] < $pagination['last_page']): ?>
            <a href="?c=cdr&page=<?= $pagination['page'] + 1 ?>&<?= http_build_query(array_filter($f)) ?>">下一页 →</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
