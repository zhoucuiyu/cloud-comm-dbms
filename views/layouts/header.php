<?php
// 布局头部
$currentPage = $_GET['c'] ?? 'dashboard';
$navItems = [
    'dashboard' => ['icon' => '📊', 'label' => '仪表盘'],
    'trunk' => ['icon' => '🔗', 'label' => 'SIP中继'],
    'extension' => ['icon' => '📞', 'label' => '分机管理'],
    'cdr' => ['icon' => '📋', 'label' => '通话记录'],
    'did' => ['icon' => '🔢', 'label' => 'DID号码'],
    'billing' => ['icon' => '💰', 'label' => '计费管理'],
    'voicemail' => ['icon' => '📬', 'label' => '语音邮箱'],
    'monitor' => ['icon' => '📡', 'label' => '系统监控'],
    'report' => ['icon' => '📈', 'label' => '报表中心'],
    'system' => ['icon' => '⚙️', 'label' => '系统设置', 'children' => [
        'user' => ['icon' => '👤', 'label' => '用户管理'],
        'role' => ['icon' => '🛡️', 'label' => '角色权限'],
        'config' => ['icon' => '🔧', 'label' => '系统配置'],
        'audit' => ['icon' => '📝', 'label' => '审计日志'],
    ]],
];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?? '仪表盘' ?> - <?= APP_NAME ?></title>
<link rel="stylesheet" href="/public/assets/css/style.css">
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="logo">
            <span class="icon">☁️</span>
            <span>云网融合通信</span>
        </div>
        <nav>
            <div class="nav-section">
                <div class="nav-section-title">通信管理</div>
                <?php foreach (['dashboard', 'trunk', 'extension', 'cdr', 'did', 'voicemail'] as $item): ?>
                    <?php if (!isset($navItems[$item])) continue; ?>
                    <?php $n = $navItems[$item]; ?>
                    <a href="/public/index.php?c=<?= $item ?>" class="<?= $currentPage === $item ? 'active' : '' ?>">
                        <span class="icon"><?= $n['icon'] ?></span>
                        <span><?= $n['label'] ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="nav-section">
                <div class="nav-section-title">商业运营</div>
                <?php foreach (['billing', 'report'] as $item): ?>
                    <?php if (!isset($navItems[$item])) continue; ?>
                    <?php $n = $navItems[$item]; ?>
                    <a href="/public/index.php?c=<?= $item ?>" class="<?= $currentPage === $item ? 'active' : '' ?>">
                        <span class="icon"><?= $n['icon'] ?></span>
                        <span><?= $n['label'] ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="nav-section">
                <div class="nav-section-title">系统</div>
                <?php foreach (['monitor', 'system'] as $item): ?>
                    <?php if (!isset($navItems[$item])) continue; ?>
                    <?php $n = $navItems[$item]; ?>
                    <a href="/public/index.php?c=<?= $item ?>" class="<?= strpos($currentPage, $item) === 0 ? 'active' : '' ?>">
                        <span class="icon"><?= $n['icon'] ?></span>
                        <span><?= $n['label'] ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </nav>
        <div style="position:absolute;bottom:0;width:100%;padding:12px 20px;border-top:1px solid rgba(255,255,255,0.1)">
            <div style="display:flex;align-items:center;gap:10px;color:rgba(255,255,255,0.7);font-size:13px">
                <span>👤</span>
                <div>
                    <div style="color:#fff;font-weight:500"><?= htmlspecialchars($user['real_name'] ?? 'Admin') ?></div>
                    <div style="font-size:11px"><?= htmlspecialchars($user['role_name'] ?? '') ?></div>
                </div>
                <a href="/public/index.php?c=auth&a=logout" style="margin-left:auto;color:rgba(255,255,255,0.5)" title="退出">🚪</a>
            </div>
        </div>
    </aside>
    <main class="main">
        <header class="header">
            <div>
                <h1 style="font-size:18px;font-weight:600"><?= $pageTitle ?? '仪表盘' ?></h1>
            </div>
            <div style="display:flex;align-items:center;gap:12px">
                <span style="font-size:13px;color:var(--text-muted)"><?= date('Y年m月d日 H:i') ?></span>
                <a href="/public/index.php?c=auth&a=profile" class="btn btn-secondary btn-sm">👤 个人设置</a>
            </div>
        </header>
        <div class="content">
            <?php if (!empty($_GET['success'])): ?>
                <div class="alert alert-success">✅ 操作成功</div>
            <?php elseif (!empty($_GET['error'])): ?>
                <div class="alert alert-danger">❌ 操作失败：<?= htmlspecialchars($_GET['error']) ?></div>
            <?php endif; ?>
