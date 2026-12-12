<?php
require_once __DIR__ . '/includes/admin-auth.php';

$page_title = 'Quản lý sản phẩm';
$page_subtitle = 'Thêm, sửa, ẩn/hiện và quản lý tồn kho sản phẩm.';
$active = 'products';

$q = get_str('q');
$categoryId = get_int('category');
$statusParam = get_str('status');
$page = max(1, get_int('page', 1));
$perPage = 10;

$where = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.sku LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like);
}
if ($categoryId > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $categoryId;
}
if ($statusParam !== '') {
    $where[] = 'p.status = ?';
    $params[] = (int) $statusParam;
}
$whereSql = implode(' AND ', $where);

$total = (int) db_value("SELECT COUNT(*) FROM products p WHERE {$whereSql}", $params, 0);
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$products = db_rows("SELECT p.*, c.name AS category_name, b.name AS brand_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    LEFT JOIN brands b ON b.id = p.brand_id
    WHERE {$whereSql}
    ORDER BY p.id DESC
    LIMIT {$perPage} OFFSET {$offset}", $params);

$categories = db_rows('SELECT id, name FROM categories ORDER BY name');
$currentFilters = array_filter(['q' => $q ?: null, 'category' => $categoryId ?: null, 'status' => $statusParam !== '' ? $statusParam : null]);
$returnUrl = $_SERVER['REQUEST_URI'] ?? (BASE_URL . '/admin/products.php');
$returnParam = urlencode($returnUrl);

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="admin-toolbar">
    <form class="admin-filters" method="get" action="<?= BASE_URL ?>/admin/products.php">
        <input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm tên hoặc SKU…">
        <select class="form-select" name="category">
            <option value="">Tất cả danh mục</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= $categoryId === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="form-select" name="status">
            <option value="">Mọi trạng thái</option>
            <option value="1" <?= $statusParam === '1' ? 'selected' : '' ?>>Đang bán</option>
            <option value="0" <?= $statusParam === '0' ? 'selected' : '' ?>>Ngừng bán</option>
        </select>
        <button class="btn btn-sm" type="submit"><?= icon('search') ?> Lọc</button>
        <?php if ($currentFilters): ?>
            <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/admin/products.php">Xóa lọc</a>
        <?php endif; ?>
    </form>
    <a class="btn" href="<?= BASE_URL ?>/admin/product-form.php?return=<?= $returnParam ?>"><?= icon('plus') ?> Thêm sản phẩm</a>
</div>

<div class="panel">
    <div class="panel-head">
        <h2><?= icon('box') ?> Danh sách sản phẩm</h2>
        <span class="muted small"><?= $total ?> sản phẩm</span>
    </div>
    <div class="panel-body p0">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Danh mục</th>
                    <th class="num">Giá bán</th>
                    <th class="center">Tồn kho</th>
                    <th class="center">Đã bán</th>
                    <th class="center">Trạng thái</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$products): ?>
                    <tr><td colspan="7" class="table-empty">Không có sản phẩm nào phù hợp.</td></tr>
                <?php endif; ?>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td>
                            <div class="table-product">
                                <img src="<?= e(product_image($product['image'])) ?>" alt="">
                                <div>
                                    <strong><?= e(truncate($product['name'], 42)) ?></strong>
                                    <span><?= e($product['sku']) ?> · <?= e($product['brand_name'] ?: 'Chưa có thương hiệu') ?></span>
                                </div>
                            </div>
                        </td>
                        <td><?= e($product['category_name'] ?: '—') ?></td>
                        <td class="num">
                            <?= money(effective_price($product)) ?>
                            <?php if ((float) $product['sale_price'] > 0): ?><br><span class="muted small"><s><?= money((float) $product['price']) ?></s></span><?php endif; ?>
                        </td>
                        <td class="center">
                            <span class="badge <?= (int) $product['stock'] === 0 ? 'badge-danger' : ((int) $product['stock'] <= 10 ? 'badge-warning' : 'badge-secondary') ?>"><?= (int) $product['stock'] ?></span>
                        </td>
                        <td class="center"><?= (int) $product['sold'] ?></td>
                        <td class="center"><?= (int) $product['status'] ? '<span class="badge badge-success">Đang bán</span>' : '<span class="badge badge-secondary">Ngừng bán</span>' ?></td>
                        <td>
                            <div class="table-actions">
                                <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/product-form.php?id=<?= (int) $product['id'] ?>&return=<?= $returnParam ?>" title="Sửa"><?= icon('edit') ?></a>
                                <form method="post" action="<?= BASE_URL ?>/admin/product-delete.php">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                    <input type="hidden" name="mode" value="toggle">
                                    <button class="btn <?= (int) $product['status'] ? 'btn-soft-warning' : 'btn-soft-success' ?> btn-sm" type="submit" title="<?= (int) $product['status'] ? 'Ngừng bán' : 'Bán lại' ?>"><?= icon((int) $product['status'] ? 'x' : 'check') ?></button>
                                </form>
                                <?php if (is_admin()): ?>
                                    <form method="post" action="<?= BASE_URL ?>/admin/product-delete.php">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                        <input type="hidden" name="mode" value="delete">
                                        <button class="btn btn-soft-danger btn-sm" type="submit" title="Xóa" data-confirm="Xóa sản phẩm “<?= e($product['name']) ?>”? Lịch sử đơn hàng cũ vẫn được giữ nguyên."><?= icon('trash') ?></button>
                                    </form>
                                <?php endif; ?>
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
