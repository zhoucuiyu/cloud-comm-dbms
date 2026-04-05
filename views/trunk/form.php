<?php
$pageTitle = ($action ?? '') === 'create' ? '新增SIP中继' : '编辑SIP中继';
require __DIR__ . '/../layouts/header.php';
$t = $trunk ?? [];
?>
<div class="card">
    <div class="card-header"><div class="card-title"><?= $pageTitle ?></div></div>
    <form action="/public/index.php?c=trunk&a=<?= $action === 'create' ? 'store' : 'update' ?><?= $t ? '&id=' . $t['id'] : '' ?>" method="POST" style="max-width:700px">
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">中继名称 *</label>
                <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($t['name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">中继类型</label>
                <select name="type" class="form-control">
                    <option value="register" <?= ($t['type'] ?? 'register') === 'register' ? 'selected' : '' ?>>注册式</option>
                    <option value="symmetric" <?= ($t['type'] ?? '') === 'symmetric' ? 'selected' : '' ?>>对称式</option>
                    <option value="asymmetric" <?= ($t['type'] ?? '') === 'asymmetric' ? 'selected' : '' ?>>非对称式</option>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label">对端地址 *</label>
                <input type="text" name="host" class="form-control" required placeholder="如: sip.provider.com" value="<?= htmlspecialchars($t['host'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">对端端口</label>
                <input type="number" name="port" class="form-control" value="<?= $t['port'] ?? 5060 ?>">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label">传输协议</label>
                <select name="transport" class="form-control">
                    <option value="udp" <?= ($t['transport'] ?? 'udp') === 'udp' ? 'selected' : '' ?>>UDP</option>
                    <option value="tcp" <?= ($t['transport'] ?? '') === 'tcp' ? 'selected' : '' ?>>TCP</option>
                    <option value="tls" <?= ($t['transport'] ?? '') === 'tls' ? 'selected' : '' ?>>TLS</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">认证用户名</label>
                <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($t['username'] ?? '') ?>">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label">认证ID</label>
                <input type="text" name="auth_id" class="form-control" value="<?= htmlspecialchars($t['auth_id'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">认证密码</label>
                <input type="password" name="password" class="form-control" placeholder="<?= $t['password'] ? '不修改请留空' : '请输入' ?>">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label">From 用户</label>
                <input type="text" name="from_user" class="form-control" value="<?= htmlspecialchars($t['from_user'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">From 域</label>
                <input type="text" name="from_domain" class="form-control" value="<?= htmlspecialchars($t['from_domain'] ?? '') ?>">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label">编解码</label>
                <input type="text" name="codecs" class="form-control" value="<?= $t['codecs'] ?? 'alaw,ulaw,g729' ?>">
                <div class="form-hint">逗号分隔，如: alaw,ulaw,g729</div>
            </div>
            <div class="form-group">
                <label class="form-label">DTMF 模式</label>
                <select name="dtmf_mode" class="form-control">
                    <option value="rfc2833" <?= ($t['dtmf_mode'] ?? 'rfc2833') === 'rfc2833' ? 'selected' : '' ?>>RFC 2833</option>
                    <option value="info" <?= ($t['dtmf_mode'] ?? '') === 'info' ? 'selected' : '' ?>>INFO</option>
                    <option value="inband" <?= ($t['dtmf_mode'] ?? '') === 'inband' ? 'selected' : '' ?>>Inband</option>
                    <option value="auto" <?= ($t['dtmf_mode'] ?? '') === 'auto' ? 'selected' : '' ?>>Auto</option>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label class="form-label">最大并发通道</label>
                <input type="number" name="max_channels" class="form-control" value="<?= $t['max_channels'] ?? 100 ?>">
            </div>
            <div class="form-group">
                <label class="form-label">呼叫超时(秒)</label>
                <input type="number" name="timeout" class="form-control" value="<?= $t['timeout'] ?? 30 ?>">
            </div>
        </div>

        <div class="form-group">
            <label class="form-label">拨号上下文</label>
            <input type="text" name="context" class="form-control" value="<?= $t['context'] ?? 'from-trunk' ?>">
        </div>

        <div class="form-group">
            <label class="form-label">状态</label>
            <select name="status" class="form-control">
                <option value="active" <?= ($t['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>活跃</option>
                <option value="inactive" <?= ($t['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>停用</option>
                <option value="blocked" <?= ($t['status'] ?? '') === 'blocked' ? 'selected' : '' ?>>阻断</option>
            </select>
        </div>

        <div style="display:flex;gap:12px;margin-top:20px">
            <button type="submit" class="btn btn-primary">💾 保存</button>
            <a href="/public/index.php?c=trunk" class="btn btn-secondary">取消</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
