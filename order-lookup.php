<?php
require_once __DIR__ . '/includes/init.php';

$phone = get_str('phone');
$from = get_str('from');
$to = get_str('to');
$page = max(1, get_int('page', 1));
$perPage = 8;

$validDate = static fn (string $date): bool => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date) !== false;
if ($from !== '' && !$validDate($from)) {
    $from = '';
}
if ($to !== '' && !$validDate($to)) {
    $to = '';
}
if ($from !== '' && $to !== '' && $from > $to) {
    [$from, $to] = [$to, $from];
}

$searched = $phone !== '';
$error = '';
$orders = [];
$total = 0;
$pages = 1;

if ($searched) {
    $digits = preg_replace('/\D+/', '', $phone);
    if (str_starts_with($digits, '84') && strlen($digits) > 9) {
        $digits = '0' . substr($digits, 2);
    }
    if (strlen($digits) < 8) {
        $error = 'Số điện thoại không hợp lệ.';
    } else {
        $phoneExpr = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone, ' ', ''), '.', ''), '-', ''), '(', ''), ')', ''), '+', '')";
        $where = ["{$phoneExpr} = ?"];
        $params = [$digits];
        if ($from !== '') {
            $where[] = 'created_at >= ?';
            $params[] = $from . ' 00:00:00';
        }
        if ($to !== '') {
            $where[] = 'created_at <= ?';
            $params[] = $to . ' 23:59:59';
        }
        $whereSql = implode(' AND ', $where);

        $total = (int) db_value("SELECT COUNT(*) FROM orders WHERE {$whereSql}", $params, 0);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        $offset = ($page - 1) * $perPage;

        $orders = db_rows("SELECT id, order_code, customer_name, customer_phone, total, payment_status, status, created_at,
                (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = orders.id) AS item_count
            FROM orders
            WHERE {$whereSql}
            ORDER BY created_at DESC, id DESC
            LIMIT {$perPage} OFFSET {$offset}", $params);
    }
}

$currentParams = array_filter([
    'phone' => $phone ?: null,
    'from'  => $from ?: null,
    'to'    => $to ?: null,
], static fn ($value) => $value !== null && $value !== '');

$page_title = 'Tra cứu đơn hàng';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= BASE_URL ?>/index.php">Trang chủ</a>
        <span class="sep">/</span>
        <span class="current">Tra cứu đơn hàng</span>
    </nav>

    <div class="page-head">
        <div>
            <h1>Tra cứu đơn hàng</h1>
            <p>Nhập số điện thoại đặt hàng và khoảng ngày (nếu cần) để xem trạng thái đơn.</p>
        </div>
    </div>

    <div class="lookup-layout">
        <div class="form-card lookup-form">
            <form method="get" action="<?= BASE_URL ?>/order-lookup.php">
                <div class="form-grid">
                    <div class="form-group full">
                        <label for="phone">Số điện thoại đặt hàng <span class="required">*</span></label>
                        <input class="form-control" id="phone" type="tel" name="phone" value="<?= e($phone) ?>" placeholder="0909 123 456" maxlength="20" required>
                    </div>
                    <div class="form-group">
                        <label for="from">Từ ngày</label>
                        <input class="form-control" id="from" type="date" name="from" value="<?= e($from) ?>">
                    </div>
                    <div class="form-group">
                        <label for="to">Đến ngày</label>
                        <input class="form-control" id="to" type="date" name="to" value="<?= e($to) ?>">
                    </div>
                </div>
                <div class="d-flex gap-1 mt-2 flex-wrap">
                    <button class="btn" type="submit"><?= icon('search') ?> Tra cứu</button>
                    <?php if ($searched): ?>
                        <a class="btn btn-ghost" href="<?= BASE_URL ?>/order-lookup.php">Xóa bộ lọc</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <?php if ($error): ?>
            <div class="form-errors"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($searched && !$error): ?>
            <div class="lookup-summary">
                <h2><?= $total > 0 ? 'Tìm thấy ' . $total . ' đơn hàng' : 'Không tìm thấy đơn hàng' ?></h2>
                <?php if ($from !== '' || $to !== ''): ?>
                    <span class="muted small">Khoảng ngày: <?= $from !== '' ? format_date($from) : '…' ?> – <?= $to !== '' ? format_date($to) : '…' ?></span>
                <?php endif; ?>
            </div>

            <?php if ($orders): ?>
                <div class="lookup-results">
                    <?php foreach ($orders as $order): ?>
                        <article class="lookup-result">
                            <div class="lookup-result-head">
                                <strong><?= e($order['order_code']) ?></strong>
                                <span class="date"><?= format_date($order['created_at'], true) ?></span>
                                <?= order_status_badge($order['status']) ?>
                            </div>
                            <div class="lookup-result-body">
                                <div class="lookup-result-meta">
                                    <span><?= icon('user') ?> <?= e(mask_name($order['customer_name'])) ?></span>
                                    <span><?= icon('phone') ?> <?= e(mask_phone($order['customer_phone'])) ?></span>
                                    <span><?= icon('box') ?> <?= (int) $order['item_count'] ?> sản phẩm</span>
                                </div>
                                <div class="lookup-result-total">
                                    <?= payment_status_badge($order['payment_status']) ?>
                                    <strong><?= money((float) $order['total']) ?></strong>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <?= pager($page, $total, $perPage, $currentParams) ?>
            <?php else: ?>
                <div class="empty-state">
                    <?= icon('package') ?>
                    <h3>Không có đơn hàng phù hợp</h3>
                    <p>Kiểm tra lại số điện thoại hoặc mở rộng khoảng ngày tìm kiếm.</p>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
