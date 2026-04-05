<?php
$error = $_GET['error'] ?? '';
$errorMessages = [
    'empty' => '请输入用户名和密码',
    'invalid' => '用户名或密码错误',
    'disabled' => '账号已被禁用',
];
$errorMsg = $errorMessages[$error] ?? '';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<title>登录 - 云网融合通信管理系统</title>
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
</style>
<link rel="stylesheet" href="/public/assets/css/style.css">
</head>
<body>
<div class="login-page">
    <div class="login-card">
        <div class="form-logo">☁️📞</div>
        <h1><?= APP_NAME ?></h1>
        <p class="subtitle">云网融合通信数据库管理系统</p>

        <?php if ($errorMsg): ?>
            <div class="alert alert-danger" style="margin-bottom:16px"><?= $errorMsg ?></div>
        <?php endif; ?>

        <form action="/public/index.php?c=auth&a=doLogin" method="POST" id="loginForm">
            <div class="form-group">
                <label class="form-label">用户名</label>
                <input type="text" name="username" class="form-control"
                       placeholder="请输入用户名" required autofocus
                       value="<?= htmlspecialchars($_COOKIE['last_user'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">密码</label>
                <input type="password" name="password" class="form-control"
                       placeholder="请输入密码" required>
            </div>
            <div class="form-group" style="display:flex;align-items:center;gap:6px">
                <input type="checkbox" name="remember" id="remember" style="width:auto">
                <label for="remember" style="font-size:13px;cursor:pointer">记住登录</label>
            </div>
            <button type="submit" class="btn btn-primary">登 录</button>
        </form>

        <div style="margin-top:20px;text-align:center;font-size:12px;color:var(--text-muted)">
            默认账号: admin / admin123
        </div>
    </div>
</div>
<script>
document.getElementById('loginForm').addEventListener('submit', function(e) {
    const user = this.username.value.trim();
    if (this.remember.checked) {
        document.cookie = 'last_user=' + encodeURIComponent(user) + ';path=/;max-age=' + (86400 * 30);
    }
});
</script>
</body>
</html>
