<?php
require_once __DIR__ . '/includes/admin-auth.php';

$page_title = 'Hóa đơn';
$page_subtitle = 'Danh sách hóa đơn đã xuất cho đơn hàng.';
$active = 'invoices';

$q = get_str('q');
$page = max(1, get_int('page', 1));
$perPage = 12;

$where = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[] = '(i.invoice_no LIKE ? OR o.order_code LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);

$total = (int) db_value("SELECT COUNT(*) FROM invoices i JOIN orders o ON o.id = i.order_id WHERE {$whereSql}", $params, 0);
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$invoices = db_rows("SELECT i.*, o.order_code, o.customer_name, o.customer_phone, o.total, o.payment_method, o.payment_status, o.status AS order_status
    FROM invoices i JOIN orders o ON o.id = i.order_id
    WHERE {$whereSql}
    ORDER BY i.id DESC
    LIMIT {$perPage} OFFSET {$offset}", $params);

$currentFilters = array_filter(['q' => $q ?: null]);

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-toolbar">
    <form class="admin-filters" method="get" action="<?= BASE_URL ?>/admin/invoices.php">
        <input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Số hóa đơn, mã đơn, khách hàng…">
        <button class="btn btn-sm" type="submit"><?= icon('search') ?> Tìm</button>
        <?php if ($q): ?><a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/admin/invoices.php">Xóa lọc</a><?php endif; ?>
    </form>
</div>

<div class="panel">
    <div class="panel-head">
        <h2><?= icon('file') ?> Danh sách hóa đơn</h2>
        <span class="muted small"><?= $total ?> hóa đơn</span>
    </div>
    <div class="panel-body p0">
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Số hóa đơn</th><th>Đơn hàng</th><th>Khách hàng</th><th class="num">Tổng tiền</th><th>Thanh toán</th><th>Ngày xuất</th><th></th></tr></thead>
                <tbody>
                <?php if (!$invoices): ?>
                    <tr><td colspan="7" class="table-empty">Không có hóa đơn nào.</td></tr>
                <?php endif; ?>
                <?php foreach ($invoices as $invoice): ?>
                    <tr>
                        <td class="nowrap"><strong><?= e($invoice['invoice_no']) ?></strong></td>
                        <td class="nowrap"><?= e($invoice['order_code']) ?><br><?= order_status_badge($invoice['order_status']) ?></td>
                        <td><?= e($invoice['customer_name']) ?><br><span class="muted small"><?= e($invoice['customer_phone']) ?></span></td>
                        <td class="num"><strong><?= money((float) $invoice['total']) ?></strong></td>
                        <td><?= e(payment_method_label($invoice['payment_method'])) ?><br><?= payment_status_badge($invoice['payment_status']) ?></td>
                        <td class="nowrap"><?= format_date($invoice['issued_at'], true) ?></td>
                        <td>
                            <div class="table-actions">
                                <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/invoice.php?id=<?= (int) $invoice['order_id'] ?>" target="_blank" title="Xem / in"><?= icon('printer') ?></a>
                                <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/admin/order-detail.php?id=<?= (int) $invoice['order_id'] ?>" title="Đơn hàng"><?= icon('eye') ?></a>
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
