<?php
require_once __DIR__ . '/includes/admin-auth.php';

$page_title = 'Tổng quan';
$active = 'dashboard';

$revenueMonth = (float) db_value("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status <> 'cancelled' AND created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')", [], 0);
$revenueToday = (float) db_value("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status <> 'cancelled' AND DATE(created_at) = CURDATE()", [], 0);
$pendingOrders = (int) db_value("SELECT COUNT(*) FROM orders WHERE status = 'pending'", [], 0);
$totalOrders = (int) db_value('SELECT COUNT(*) FROM orders', [], 0);
$totalCustomers = (int) db_value("SELECT COUNT(*) FROM users WHERE role = 'customer'", [], 0);
$totalProducts = (int) db_value('SELECT COUNT(*) FROM products WHERE status = 1', [], 0);
$lowStockCount = (int) db_value('SELECT COUNT(*) FROM products WHERE status = 1 AND stock <= 10', [], 0);

$recentOrders = db_rows('SELECT * FROM orders ORDER BY created_at DESC, id DESC LIMIT 6');
$topProducts = db_rows('SELECT * FROM products WHERE status = 1 ORDER BY sold DESC, id DESC LIMIT 5');
$lowStock = db_rows('SELECT * FROM products WHERE status = 1 AND stock <= 10 ORDER BY stock ASC LIMIT 5');

$months = [];
for ($i = 5; $i >= 0; $i--) {
    $key = date('Y-m', strtotime("-{$i} months"));
    $months[$key] = ['label' => date('m/Y', strtotime("-{$i} months")), 'revenue' => 0.0];
}
foreach (db_rows("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, SUM(total) AS revenue FROM orders WHERE status <> 'cancelled' AND created_at >= ? GROUP BY ym", [date('Y-m-01', strtotime('-5 months'))]) as $row) {
    if (isset($months[$row['ym']])) {
        $months[$row['ym']]['revenue'] = (float) $row['revenue'];
    }
}
$maxRevenue = max(1.0, ...array_column($months, 'revenue'));

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon"><?= icon('chart') ?></span>
        <div class="stat-info">
            <div class="stat-value"><?= money($revenueMonth) ?></div>
            <div class="stat-label">Doanh thu tháng này</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="stat-icon warning"><?= icon('package') ?></span>
        <div class="stat-info">
            <div class="stat-value"><?= $pendingOrders ?></div>
            <div class="stat-label">Đơn hàng chờ xử lý / <?= $totalOrders ?> đơn</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="stat-icon info"><?= icon('users') ?></span>
        <div class="stat-info">
            <div class="stat-value"><?= $totalCustomers ?></div>
            <div class="stat-label">Khách hàng thành viên</div>
        </div>
    </div>
    <div class="stat-card">
        <span class="stat-icon danger"><?= icon('box') ?></span>
        <div class="stat-info">
            <div class="stat-value"><?= $lowStockCount ?></div>
            <div class="stat-label">Sản phẩm sắp hết (≤ 10) / <?= $totalProducts ?> đang bán</div>
        </div>
    </div>
</div>

<div class="dashboard-grid">
    <div>
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2><?= icon('chart') ?> Doanh thu 6 tháng gần nhất</h2>
                    <p>Không tính đơn hàng đã hủy · Hôm nay: <?= money($revenueToday) ?></p>
                </div>
            </div>
            <div class="panel-body">
                <div class="chart-bars">
                    <?php foreach ($months as $month): ?>
                        <?php $height = max(4, (int) round($month['revenue'] / $maxRevenue * 100)); ?>
                        <div class="chart-col">
                            <span class="chart-value"><?= $month['revenue'] > 0 ? money($month['revenue']) : '' ?></span>
                            <div class="chart-bar" style="height: <?= $height ?>%"></div>
                            <span class="chart-label"><?= e($month['label']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <h2><?= icon('package') ?> Đơn hàng mới nhất</h2>
                <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/orders.php">Xem tất cả</a>
            </div>
            <div class="panel-body p0">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th class="num">Tổng tiền</th><th>Trạng thái</th><th>Ngày</th><th></th></tr></thead>
                        <tbody>
                        <?php if (!$recentOrders): ?>
                            <tr><td colspan="6" class="table-empty">Chưa có đơn hàng nào.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td class="nowrap"><strong><?= e($order['order_code']) ?></strong></td>
                                <td><?= e($order['customer_name']) ?><br><span class="muted small"><?= e($order['customer_phone']) ?></span></td>
                                <td class="num"><?= money((float) $order['total']) ?></td>
                                <td><?= order_status_badge($order['status']) ?></td>
                                <td class="nowrap"><?= format_date($order['created_at'], true) ?></td>
                                <td><a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/order-detail.php?id=<?= (int) $order['id'] ?>"><?= icon('eye') ?></a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div>
        <div class="panel">
            <div class="panel-head"><h2><?= icon('star') ?> Sản phẩm bán chạy</h2></div>
            <div class="panel-body">
                <?php if (!$topProducts): ?><p class="muted mb-0">Chưa có dữ liệu.</p><?php endif; ?>
                <?php foreach ($topProducts as $product): ?>
                    <div class="low-stock-item">
                        <img src="<?= e(product_image($product['image'])) ?>" alt="">
                        <div><strong><?= e(truncate($product['name'], 34)) ?></strong><span>Đã bán <?= (int) $product['sold'] ?></span></div>
                        <span class="badge badge-primary"><?= money(effective_price($product)) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <h2><?= icon('box') ?> Tồn kho thấp</h2>
                <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/admin/products.php">Quản lý</a>
            </div>
            <div class="panel-body">
                <?php if (!$lowStock): ?><p class="muted mb-0">Tất cả sản phẩm đều còn đủ hàng.</p><?php endif; ?>
                <?php foreach ($lowStock as $product): ?>
                    <div class="low-stock-item">
                        <img src="<?= e(product_image($product['image'])) ?>" alt="">
                        <div><strong><?= e(truncate($product['name'], 30)) ?></strong><span>SKU: <?= e($product['sku']) ?></span></div>
                        <span class="badge <?= (int) $product['stock'] === 0 ? 'badge-danger' : 'badge-warning' ?>">Còn <?= (int) $product['stock'] ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
