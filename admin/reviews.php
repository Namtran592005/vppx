<?php
require_once __DIR__ . '/includes/admin-auth.php';

$page_title = 'Đánh giá sản phẩm';
$page_subtitle = 'Duyệt hoặc ẩn đánh giá của khách hàng.';
$active = 'reviews';

if (is_post()) {
    verify_csrf();
    $action = post_str('action');
    $id = post_int('id');
    if ($id > 0) {
        if ($action === 'approve') {
            db_exec("UPDATE reviews SET status = 'approved' WHERE id = ?", [$id]);
            flash('success', 'Đã duyệt đánh giá.');
        } elseif ($action === 'hide') {
            db_exec("UPDATE reviews SET status = 'hidden' WHERE id = ?", [$id]);
            flash('success', 'Đã ẩn đánh giá.');
        } elseif ($action === 'delete') {
            db_exec('DELETE FROM reviews WHERE id = ?', [$id]);
            flash('success', 'Đã xóa đánh giá.');
        }
    }
    redirect(return_url('admin/reviews.php'));
}

$statusFilter = get_str('status');
if (!in_array($statusFilter, ['pending', 'approved', 'hidden'], true)) {
    $statusFilter = '';
}
$page = max(1, get_int('page', 1));
$perPage = 12;

$where = ['1 = 1'];
$params = [];
if ($statusFilter !== '') {
    $where[] = 'r.status = ?';
    $params[] = $statusFilter;
}
$whereSql = implode(' AND ', $where);

$total = (int) db_value("SELECT COUNT(*) FROM reviews r WHERE {$whereSql}", $params, 0);
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$reviews = db_rows("SELECT r.*, p.name AS product_name, p.image AS product_image, p.slug AS product_slug, u.name AS user_name, u.email AS user_email
    FROM reviews r
    JOIN products p ON p.id = r.product_id
    JOIN users u ON u.id = r.user_id
    WHERE {$whereSql}
    ORDER BY r.created_at DESC
    LIMIT {$perPage} OFFSET {$offset}", $params);

$statusCounts = ['pending' => 0, 'approved' => 0, 'hidden' => 0];
foreach (db_rows('SELECT status, COUNT(*) AS total FROM reviews GROUP BY status') as $row) {
    $statusCounts[$row['status']] = (int) $row['total'];
}

$currentFilters = array_filter(['status' => $statusFilter ?: null]);
$listUrl = $_SERVER['REQUEST_URI'] ?? (BASE_URL . '/admin/reviews.php');
$badgeMap = ['pending' => 'badge-warning', 'approved' => 'badge-success', 'hidden' => 'badge-secondary'];
$labelMap = ['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'hidden' => 'Đã ẩn'];

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="filter-tabs">
    <a class="filter-tab <?= $statusFilter === '' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/reviews.php">Tất cả</a>
    <a class="filter-tab <?= $statusFilter === 'pending' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/reviews.php?status=pending">Chờ duyệt (<?= $statusCounts['pending'] ?>)</a>
    <a class="filter-tab <?= $statusFilter === 'approved' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/reviews.php?status=approved">Đã duyệt (<?= $statusCounts['approved'] ?>)</a>
    <a class="filter-tab <?= $statusFilter === 'hidden' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/reviews.php?status=hidden">Đã ẩn (<?= $statusCounts['hidden'] ?>)</a>
</div>

<div class="panel">
    <div class="panel-head">
        <h2><?= icon('star') ?> Danh sách đánh giá</h2>
        <span class="muted small"><?= $total ?> đánh giá</span>
    </div>
    <div class="panel-body p0">
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Sản phẩm</th><th>Khách hàng</th><th class="center">Sao</th><th>Nội dung</th><th class="center">Trạng thái</th><th>Ngày</th><th></th></tr></thead>
                <tbody>
                <?php if (!$reviews): ?>
                    <tr><td colspan="7" class="table-empty">Không có đánh giá nào.</td></tr>
                <?php endif; ?>
                <?php foreach ($reviews as $review): ?>
                    <tr>
                        <td>
                            <div class="table-product">
                                <img src="<?= e(product_image($review['product_image'])) ?>" alt="">
                                <div><strong><?= e(truncate($review['product_name'], 32)) ?></strong></div>
                            </div>
                        </td>
                        <td><?= e($review['user_name']) ?><br><span class="muted small"><?= e($review['user_email']) ?></span></td>
                        <td class="center"><?= rating_stars((float) $review['rating']) ?><br><strong><?= (int) $review['rating'] ?>/5</strong></td>
                        <td style="max-width:320px"><?= e(truncate($review['comment'], 120)) ?></td>
                        <td class="center"><span class="badge <?= $badgeMap[$review['status']] ?? 'badge-secondary' ?>"><?= $labelMap[$review['status']] ?? $review['status'] ?></span></td>
                        <td class="nowrap"><?= format_date($review['created_at'], true) ?></td>
                        <td>
                            <div class="table-actions">
                                <?php if ($review['status'] !== 'approved'): ?>
                                    <form method="post" action="<?= BASE_URL ?>/admin/reviews.php">
                                        <?= csrf_field() ?><input type="hidden" name="return" value="<?= e($listUrl) ?>"><input type="hidden" name="action" value="approve"><input type="hidden" name="id" value="<?= (int) $review['id'] ?>">
                                        <button class="btn btn-soft-success btn-sm" type="submit" title="Duyệt"><?= icon('check') ?></button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($review['status'] !== 'hidden'): ?>
                                    <form method="post" action="<?= BASE_URL ?>/admin/reviews.php">
                                        <?= csrf_field() ?><input type="hidden" name="return" value="<?= e($listUrl) ?>"><input type="hidden" name="action" value="hide"><input type="hidden" name="id" value="<?= (int) $review['id'] ?>">
                                        <button class="btn btn-soft-warning btn-sm" type="submit" title="Ẩn"><?= icon('eye') ?></button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" action="<?= BASE_URL ?>/admin/reviews.php">
                                    <?= csrf_field() ?><input type="hidden" name="return" value="<?= e($listUrl) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $review['id'] ?>">
                                    <button class="btn btn-soft-danger btn-sm" type="submit" title="Xóa" data-confirm="Xóa đánh giá này?"><?= icon('trash') ?></button>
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
