<?php
require_once dirname(__DIR__) . '/includes/init.php';

$redirect = safe_redirect_target(get_str('redirect'), 'admin/index.php');

if (is_admin_area_user()) {
    redirect('admin/index.php');
}

$identifier = '';
$error = '';

if (is_post()) {
    verify_csrf();
    $identifier = post_str('identifier');
    $password = (string) ($_POST['password'] ?? '');

    if ($identifier === '' || $password === '') {
        $error = 'Vui lòng nhập tài khoản và mật khẩu.';
    } else {
        $user = db_row("SELECT * FROM users WHERE (email = ? OR phone = ?) AND role IN ('admin', 'staff') LIMIT 1", [$identifier, $identifier]);
        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Tài khoản hoặc mật khẩu không đúng.';
        } elseif (!(int) $user['status']) {
            $error = 'Tài khoản đã bị khóa.';
        } else {
            login_user($user);
            flash('success', 'Đăng nhập quản trị thành công.');
            redirect($redirect);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập quản trị · <?= e(setting('site_name', APP_NAME)) ?></title>
    <link rel="icon" href="<?= logo_url('mark') ?>" type="image/png">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
</head>
<body class="admin-body admin-login-body">
<div class="admin-login-wrap">
    <div class="admin-login-card">
        <a class="admin-login-brand" href="<?= BASE_URL ?>/index.php">
            <img src="<?= logo_url('full') ?>" alt="<?= e(setting('site_name', APP_NAME)) ?>">
        </a>

        <h1>Đăng nhập quản trị</h1>
        <p class="muted">Dành cho quản trị viên và nhân viên cửa hàng.</p>

        <?php foreach (get_flashes() as $flash): ?>
            <div class="flash flash-<?= e($flash['type']) ?> mb-2"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>

        <?php if (is_logged_in()): ?>
            <div class="info-box mb-2">Bạn đang đăng nhập bằng tài khoản khách hàng. Đăng nhập quản trị sẽ thay thế phiên hiện tại.</div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="form-errors"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= BASE_URL ?>/admin/login.php?redirect=<?= e(urlencode($redirect)) ?>">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="identifier">Email hoặc số điện thoại</label>
                <input class="form-control" id="identifier" type="text" name="identifier" value="<?= e($identifier) ?>" placeholder="admin@example.com hoặc 0909 123 456" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Mật khẩu</label>
                <input class="form-control" id="password" type="password" name="password" placeholder="Nhập mật khẩu" required>
            </div>
            <button class="btn btn-block btn-lg" type="submit">Đăng nhập</button>
        </form>

        <div class="admin-login-links">
            <a href="<?= BASE_URL ?>/index.php">← Về cửa hàng</a>
            <a href="<?= BASE_URL ?>/login.php">Đăng nhập khách hàng</a>
        </div>
    </div>
</div>
</body>
</html>
