<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_admin();

$page_title = 'Khách hàng';
$page_subtitle = 'Danh sách thành viên và lịch sử mua hàng.';
$active = 'customers';

if (is_post()) {
    verify_csrf();
    if (post_str('action') === 'toggle') {
        $userId = post_int('id');
        $found = db_row("SELECT * FROM users WHERE id = ? AND role = 'customer'", [$userId]);
        if ($found) {
            db_exec('UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?', [(int) $found['status'] ? 0 : 1, $userId]);
            flash('success', (int) $found['status'] ? 'Đã khóa tài khoản khách hàng.' : 'Đã mở khóa tài khoản khách hàng.');
        }
    }
    redirect(return_url('admin/customers.php'));
}

$q = get_str('q');
$page = max(1, get_int('page', 1));
$perPage = 12;

$where = ["u.role = 'customer'"];
$params = [];
if ($q !== '') {
    $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);

$total = (int) db_value("SELECT COUNT(*) FROM users u WHERE {$whereSql}", $params, 0);
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$customers = db_rows("SELECT u.*,
        (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS order_count,
        (SELECT COALESCE(SUM(o.total), 0) FROM orders o WHERE o.user_id = u.id AND o.status <> 'cancelled') AS total_spent
    FROM users u WHERE {$whereSql}
    ORDER BY u.id DESC
    LIMIT {$perPage} OFFSET {$offset}", $params);

$currentFilters = array_filter(['q' => $q ?: null]);
$listUrl = $_SERVER['REQUEST_URI'] ?? (BASE_URL . '/admin/customers.php');

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-toolbar">
    <form class="admin-filters" method="get" action="<?= BASE_URL ?>/admin/customers.php">
        <input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm tên, email, SĐT…">
        <button class="btn btn-sm" type="submit"><?= icon('search') ?> Tìm</button>
        <?php if ($q): ?><a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/admin/customers.php">Xóa lọc</a><?php endif; ?>
    </form>
</div>

<div class="panel">
    <div class="panel-head">
        <h2><?= icon('users') ?> Danh sách khách hàng</h2>
        <span class="muted small"><?= $total ?> khách hàng</span>
    </div>
    <div class="panel-body p0">
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Khách hàng</th><th>Liên hệ</th><th class="center">Đơn hàng</th><th class="num">Đã chi tiêu</th><th class="center">Trạng thái</th><th>Ngày tham gia</th><th></th></tr></thead>
                <tbody>
                <?php if (!$customers): ?>
                    <tr><td colspan="7" class="table-empty">Không có khách hàng nào.</td></tr>
                <?php endif; ?>
                <?php foreach ($customers as $customer): ?>
                    <tr>
                        <td>
                            <div class="table-user">
                                <span class="table-avatar"><?= e(mb_strtoupper(mb_substr($customer['name'], 0, 1))) ?></span>
                                <div><strong><?= e($customer['name']) ?></strong><br><span class="muted small"><?= e($customer['email'] ?: 'Chưa có email') ?></span></div>
                            </div>
                        </td>
                        <td><?= e($customer['phone'] ?: '—') ?><br><span class="muted small"><?= e($customer['city'] ?: '') ?></span></td>
                        <td class="center"><?= (int) $customer['order_count'] ?></td>
                        <td class="num"><?= money((float) $customer['total_spent']) ?></td>
                        <td class="center"><?= (int) $customer['status'] ? '<span class="badge badge-success">Hoạt động</span>' : '<span class="badge badge-danger">Đã khóa</span>' ?></td>
                        <td class="nowrap"><?= format_date($customer['created_at']) ?></td>
                        <td>
                            <div class="table-actions">
                                <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/orders.php?q=<?= e(urlencode($customer['phone'] ?: $customer['email'])) ?>" title="Đơn hàng"><?= icon('package') ?></a>
                                <form method="post" action="<?= BASE_URL ?>/admin/customers.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="return" value="<?= e($listUrl) ?>">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= (int) $customer['id'] ?>">
                                    <button class="btn <?= (int) $customer['status'] ? 'btn-soft-danger' : 'btn-soft-success' ?> btn-sm" type="submit" data-confirm="<?= (int) $customer['status'] ? 'Khóa' : 'Mở khóa' ?> tài khoản của <?= e($customer['name']) ?>?">
                                        <?= icon((int) $customer['status'] ? 'x' : 'check') ?>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= pager($page, $total, $perPage, $currentFilters) ?>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
