<?php
require_once __DIR__ . '/includes/admin-auth.php';

$page_title = 'Quản lý đơn hàng';
$page_subtitle = 'Theo dõi, xác nhận và cập nhật trạng thái đơn hàng.';
$active = 'orders';

$q = get_str('q');
$status = get_str('status');
$page = max(1, get_int('page', 1));
$perPage = 12;

$statuses = ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'];
$where = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[] = '(o.order_code LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if (in_array($status, $statuses, true)) {
    $where[] = 'o.status = ?';
    $params[] = $status;
} else {
    $status = '';
}
$whereSql = implode(' AND ', $where);

$total = (int) db_value("SELECT COUNT(*) FROM orders o WHERE {$whereSql}", $params, 0);
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$orders = db_rows("SELECT o.*, (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
    FROM orders o WHERE {$whereSql} ORDER BY o.created_at DESC, o.id DESC LIMIT {$perPage} OFFSET {$offset}", $params);

$statusCounts = [];
foreach (db_rows('SELECT status, COUNT(*) AS total FROM orders GROUP BY status') as $row) {
    $statusCounts[$row['status']] = (int) $row['total'];
}
$currentFilters = array_filter(['q' => $q ?: null, 'status' => $status ?: null]);
$returnParam = urlencode($_SERVER['REQUEST_URI'] ?? (BASE_URL . '/admin/orders.php'));

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="filter-tabs">
    <a class="filter-tab <?= $status === '' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/orders.php">Tất cả</a>
    <?php foreach ($statuses as $s): ?>
        <a class="filter-tab <?= $status === $s ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/orders.php?status=<?= e($s) ?>">
            <?= e(order_status_label($s)) ?> (<?= $statusCounts[$s] ?? 0 ?>)
        </a>
    <?php endforeach; ?>
</div>

<div class="admin-toolbar">
    <form class="admin-filters" method="get" action="<?= BASE_URL ?>/admin/orders.php">
        <input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Mã đơn, tên, SĐT…">
        <select class="form-select" name="status">
            <option value="">Mọi trạng thái</option>
            <?php foreach ($statuses as $s): ?>
                <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(order_status_label($s)) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-sm" type="submit"><?= icon('search') ?> Lọc</button>
        <?php if ($currentFilters): ?>
            <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/admin/orders.php">Xóa lọc</a>
        <?php endif; ?>
    </form>
</div>

<div class="panel">
    <div class="panel-head">
        <h2><?= icon('package') ?> Danh sách đơn hàng</h2>
        <span class="muted small"><?= $total ?> đơn hàng</span>
    </div>
    <div class="panel-body p0">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr><th>Mã đơn</th><th>Khách hàng</th><th class="num">Tổng tiền</th><th>Thanh toán</th><th>Trạng thái</th><th>Ngày đặt</th><th></th></tr>
                </thead>
                <tbody>
                <?php if (!$orders): ?>
                    <tr><td colspan="7" class="table-empty">Không có đơn hàng nào.</td></tr>
                <?php endif; ?>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td class="nowrap">
                            <strong><?= e($order['order_code']) ?></strong><br>
                            <span class="muted small"><?= (int) $order['item_count'] ?> sản phẩm</span>
                        </td>
                        <td>
                            <?= e($order['customer_name']) ?><br>
                            <span class="muted small"><?= e($order['customer_phone']) ?></span>
                        </td>
                        <td class="num"><strong><?= money((float) $order['total']) ?></strong></td>
                        <td>
                            <?= e(payment_method_label($order['payment_method'])) ?><br>
                            <?= payment_status_badge($order['payment_status']) ?>
                        </td>
                        <td><?= order_status_badge($order['status']) ?></td>
                        <td class="nowrap"><?= format_date($order['created_at'], true) ?></td>
                        <td>
                            <div class="table-actions">
                                <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/order-detail.php?id=<?= (int) $order['id'] ?>&return=<?= $returnParam ?>" title="Chi tiết"><?= icon('eye') ?></a>
                                <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/invoice.php?id=<?= (int) $order['id'] ?>" target="_blank" title="In hóa đơn"><?= icon('printer') ?></a>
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
