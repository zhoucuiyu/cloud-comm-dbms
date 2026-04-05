<?php
$pageTitle = '仪表盘';
require __DIR__ . '/../layouts/header.php';

$ext = $summary['extensions'] ?? [];
$trk = $summary['trunks'] ?? [];
$calls = $summary['calls'] ?? [];
$bs = $billing_stats ?? [];
?>
<style>
.summary-cards { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:16px; margin-bottom:24px }
.summary-card {
    background:var(--bg-card); border:1px solid var(--border); border-radius:10px;
    padding:20px; display:flex; align-items:center; gap:16px;
}
.summary-card .icon {
    width:52px; height:52px; border-radius:14px;
    display:flex; align-items:center; justify-content:center; font-size:24px;
}
.summary-card .info .label { font-size:12px; color:var(--text-muted) }
.summary-card .info .value { font-size:28px; font-weight:700; margin-top:2px }
.summary-card .info .sub { font-size:12px; color:var(--text-muted) }
.alert-list { list-style:none }
.alert-item {
    padding:10px 14px; border-radius:8px; margin-bottom:8px;
    font-size:13px; display:flex; align-items:center; gap:8px;
}
.alert-error { background:#fee2e2; color:#b91c1c }
.alert-warning { background:#ffedd5; color:#92400e }
</style>

<!-- 统计卡片 -->
<div class="summary-cards">
    <div class="summary-card">
        <div class="icon" style="background:#dbeafe">📞</div>
        <div class="info">
            <div class="label">当前在线分机</div>
            <div class="value" id="stat-online-ext"><?= $ext['online'] ?? 0 ?><span style="font-size:14px;font-weight:400;color:var(--text-muted)"> / <?= $ext['total'] ?? 0 ?></span></div>
            <div class="sub">离线 <?= $ext['offline'] ?? 0 ?> 个</div>
        </div>
    </div>
    <div class="summary-card">
        <div class="icon" style="background:#f0fdf4">📡</div>
        <div class="info">
            <div class="label">当前活跃通话</div>
            <div class="value" id="stat-active-calls"><?= $calls['active'] ?? 0 ?></div>
            <div class="sub">今日 <?= $calls['today_total'] ?? 0 ?> 次呼叫</div>
        </div>
    </div>
    <div class="summary-card">
        <div class="icon" style="background:#fef3c7">🔗</div>
        <div class="info">
            <div class="label">SIP中继</div>
            <div class="value" id="stat-active-trunks"><?= $trk['active'] ?? 0 ?><span style="font-size:14px;font-weight:400;color:var(--text-muted)"> / <?= $trk['total'] ?? 0 ?></span></div>
            <div class="sub">活跃中继数量</div>
        </div>
    </div>
    <div class="summary-card">
        <div class="icon" style="background:#fce7f3">💰</div>
        <div class="info">
            <div class="label">今日通话费用</div>
            <div class="value" id="stat-today-cost" style="font-size:22px"><?= number_format($calls['today_cost'] ?? 0, 4) ?></div>
            <div class="sub">本月 <?= number_format($bs['month_cost'] ?? 0, 4) ?> 元</div>
        </div>
    </div>
</div>

<div class="flex-row">
    <!-- 系统告警 -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">🚨 系统告警</div>
        </div>
        <?php if (!empty($alerts)): ?>
            <ul class="alert-list">
                <?php foreach ($alerts as $alert): ?>
                    <li class="alert-item alert-<?= $alert['level'] === 'error' ? 'error' : 'warning' ?>">
                        <?= $alert['level'] === 'error' ? '⛔' : '⚠️' ?>
                        <?= htmlspecialchars($alert['message']) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div style="text-align:center;padding:30px;color:var(--text-muted);font-size:14px">
                ✅ 系统运行正常，无告警
            </div>
        <?php endif; ?>
    </div>

    <!-- 今日呼叫趋势 -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">📈 今日呼叫统计</div>
            <a href="/public/index.php?c=cdr" class="btn btn-secondary btn-sm">查看详情 →</a>
        </div>
        <div style="font-size:13px;color:var(--text-muted)">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:12px">
                <div><span style="color:var(--success)">●</span> 今日呼叫: <strong><?= $calls['today_total'] ?? 0 ?></strong> 次</div>
                <div><span style="color:var(--primary)">●</span> 总时长: <strong><?= \CloudComm\Utils\Helper::formatDuration($calls['today_duration'] ?? 0) ?></strong></div>
                <div><span style="color:var(--warning)">●</span> 计费时长: <strong><?= \CloudComm\Utils\Helper::formatDuration($calls['today_billsec'] ?? 0) ?></strong></div>
                <div><span style="color:var(--danger)">●</span> 总费用: <strong><?= \CloudComm\Utils\Helper::formatMoney($calls['today_cost'] ?? 0) ?></strong></div>
            </div>
        </div>
    </div>
</div>

<!-- 最近通话记录 -->
<div class="card">
    <div class="card-header">
        <div class="card-title">📋 最近通话记录</div>
        <a href="/public/index.php?c=cdr" class="btn btn-secondary btn-sm">全部记录 →</a>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>方向</th>
                    <th>主叫</th>
                    <th>被叫</th>
                    <th>分机</th>
                    <th>状态</th>
                    <th>时长</th>
                    <th>开始时间</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (($recent_calls ?? []) as $r): ?>
                    <tr>
                        <td><span class="badge badge-<?= $r['direction'] === 'inbound' ? 'success' : ($r['direction'] === 'outbound' ? 'info' : 'gray') ?>"><?= \CloudComm\Utils\Helper::directionLabel($r['direction']) ?></span></td>
                        <td><?= htmlspecialchars($r['clid'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($r['dst'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($r['extension'] ?? '-') ?></td>
                        <td><span class="badge badge-<?= $r['disposition'] === 'ANSWERED' ? 'success' : ($r['disposition'] === 'FAILED' ? 'danger' : 'warning') ?>"><?= \CloudComm\Utils\Helper::dispositionLabel($r['disposition']) ?></span></td>
                        <td><?= \CloudComm\Utils\Helper::formatDuration($r['duration']) ?></td>
                        <td><?= \CloudComm\Utils\Helper::formatDateTime($r['start_time']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($recent_calls)): ?>
                    <tr><td colspan="7" style="text-align:center;padding:30px;color:var(--text-muted)">暂无记录</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// 启动实时监控
Monitor.start(15000);
</script>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
