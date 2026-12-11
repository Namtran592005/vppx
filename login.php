<?php
require_once __DIR__ . '/includes/init.php';

$redirect = safe_redirect_target(get_str('redirect'), '');

if (is_logged_in()) {
    redirect($redirect !== '' ? $redirect : (is_admin_area_user() ? 'admin/index.php' : 'index.php'));
}

$identifier = '';
$error = '';

if (is_post()) {
    verify_csrf();
    $identifier = post_str('identifier');
    $password = (string) ($_POST['password'] ?? '');

    if ($identifier === '' || $password === '') {
        $error = 'Vui lòng nhập email/số điện thoại và mật khẩu.';
    } else {
        $user = db_row('SELECT * FROM users WHERE email = ? OR phone = ? LIMIT 1', [$identifier, $identifier]);

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Email/số điện thoại hoặc mật khẩu không đúng.';
        } elseif (!(int) $user['status']) {
            $error = 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ cửa hàng.';
        } else {
            merge_guest_cart((int) $user['id']);
            login_user($user);
            flash('success', 'Xin chào ' . $user['name'] . ', đăng nhập thành công!');
            if ($redirect !== '') {
                redirect($redirect);
            }
            redirect(is_admin_area_user() ? 'admin/index.php' : 'index.php');
        }
    }
}

$page_title = 'Đăng nhập';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="auth-layout">
        <aside class="auth-side">
            <h2><?= e(setting('site_name', APP_NAME)) ?></h2>
            <p>Đăng nhập để theo dõi đơn hàng, lưu thông tin giao hàng và nhận ưu đãi dành riêng cho thành viên.</p>
            <ul>
                <li>Theo dõi đơn hàng mọi lúc</li>
                <li>Thanh toán COD nhanh chóng</li>
                <li>Hóa đơn điện tử đầy đủ</li>
                <li>Đánh giá sản phẩm sau khi mua</li>
            </ul>
        </aside>

        <div class="auth-card">
            <h1>Đăng nhập</h1>
            <p class="sub">Chào mừng bạn quay lại cửa hàng!</p>

            <?php if ($error): ?>
                <div class="form-errors"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="<?= BASE_URL ?>/login.php<?= $redirect !== '' ? '?redirect=' . urlencode($redirect) : '' ?>">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="identifier">Email hoặc số điện thoại</label>
                    <input class="form-control" id="identifier" type="text" name="identifier" value="<?= e($identifier) ?>" placeholder="ban@example.com hoặc 0909 123 456" required autofocus>
                </div>
                <div class="form-group">
                    <label for="password">Mật khẩu</label>
                    <input class="form-control" id="password" type="password" name="password" placeholder="••••••" required>
                </div>
                <button class="btn btn-block btn-lg" type="submit">Đăng nhập</button>
            </form>

            <p class="auth-footer">Chưa có tài khoản? <a href="<?= BASE_URL ?>/register.php<?= $redirect !== '' ? '?redirect=' . urlencode($redirect) : '' ?>">Đăng ký ngay</a></p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
