<?php
require_once __DIR__ . '/includes/init.php';

require_login('orders.php');

$page = max(1, get_int('page', 1));
$perPage = 8;
$total = (int) db_value('SELECT COUNT(*) FROM orders WHERE user_id = ?', [user_id()], 0);
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$orders = db_rows('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset, [user_id()]);

$itemsByOrder = [];
if ($orders) {
    $ids = array_column($orders, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    foreach (db_rows("SELECT oi.*, p.image, p.slug FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id IN ($placeholders) ORDER BY oi.id", $ids) as $row) {
        $itemsByOrder[$row['order_id']][] = $row;
    }
}

$page_title = 'Đơn hàng của tôi';
$accountTab = 'orders';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= BASE_URL ?>/index.php">Trang chủ</a>
        <span class="sep">/</span>
        <span class="current">Đơn hàng của tôi</span>
    </nav>

    <div class="page-head">
        <div>
            <h1>Đơn hàng của tôi</h1>
            <p><?= $total ?> đơn hàng đã đặt tại cửa hàng.</p>
        </div>
    </div>

    <?php require __DIR__ . '/includes/account-tabs.php'; ?>

    <div class="account-panel">
        <div class="account-card">
            <?php if ($orders): ?>
                    <div class="order-list">
                        <?php foreach ($orders as $order): ?>
                            <?php $orderItems = $itemsByOrder[$order['id']] ?? []; ?>
                            <article class="order-card">
                                <div class="order-card-head">
                                    <span class="code"><?= e($order['order_code']) ?></span>
                                    <span class="date"><?= format_date($order['created_at'], true) ?></span>
                                    <?= order_status_badge($order['status']) ?>
                                    <?= payment_status_badge($order['payment_status']) ?>
                                </div>
                                <div class="order-card-body">
                                    <div class="order-thumbs">
                                        <?php foreach (array_slice($orderItems, 0, 3) as $item): ?>
                                            <img src="<?= e(product_image($item['image'])) ?>" alt="<?= e($item['product_name']) ?>" title="<?= e($item['product_name']) ?>">
                                        <?php endforeach; ?>
                                        <?php if (count($orderItems) > 3): ?>
                                            <span class="more">+<?= count($orderItems) - 3 ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="order-card-total">
                                        <span><?= count($orderItems) ?> sản phẩm · <?= e(payment_method_label($order['payment_method'])) ?></span>
                                        <strong><?= money((float) $order['total']) ?></strong>
                                    </div>
                                </div>
                                <div class="order-card-foot">
                                    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/order-detail.php?id=<?= (int) $order['id'] ?>"><?= icon('eye') ?> Xem chi tiết</a>
                                    <a class="btn btn-sm" href="<?= BASE_URL ?>/invoice.php?id=<?= (int) $order['id'] ?>" target="_blank"><?= icon('printer') ?> Hóa đơn</a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <?= pager($page, $total, $perPage) ?>
                <?php else: ?>
                    <div class="empty-state">
                        <?= icon('package') ?>
                        <h3>Bạn chưa có đơn hàng nào</h3>
                        <p>Khám phá gian hàng văn phòng phẩm và đặt đơn đầu tiên nhé.</p>
                        <a class="btn" href="<?= BASE_URL ?>/products.php">Mua sắm ngay</a>
                    </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
