<?php
require_once __DIR__ . '/includes/init.php';

$q             = get_str('q');
$categoryParam = get_str('category');
$brandParam    = get_int('brand');

$maxCatalogPrice = (float) db_value("SELECT COALESCE(MAX(CASE WHEN sale_price > 0 AND sale_price < price THEN sale_price ELSE price END), 0) FROM products WHERE status = 1", [], 0);
$priceCeiling = max(100000, (int) (ceil($maxCatalogPrice / 100000) * 100000));

$minRaw = get_str('min_price');
$maxRaw = get_str('max_price');
$minPrice = $minRaw !== '' ? min((float) $priceCeiling, max(0, (float) $minRaw)) : null;
$maxPrice = $maxRaw !== '' ? min((float) $priceCeiling, max(0, (float) $maxRaw)) : null;
if ($minPrice !== null && $minPrice <= 0) {
    $minPrice = null;
}
if ($maxPrice !== null && $maxPrice >= $priceCeiling) {
    $maxPrice = null;
}
if ($minPrice !== null && $maxPrice !== null && $maxPrice < $minPrice) {
    [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
}
$sliderMin = $minPrice ?? 0;
$sliderMax = $maxPrice ?? $priceCeiling;
$sortMap = [
    'newest'     => 'p.created_at DESC, p.id DESC',
    'price_asc'  => 'effective_price ASC, p.id DESC',
    'price_desc' => 'effective_price DESC, p.id DESC',
    'popular'    => 'p.sold DESC, p.id DESC',
    'name'       => 'p.name ASC',
];
$sortParam = get_str('sort');
$sort = isset($sortMap[$sortParam]) ? $sortParam : 'newest';
$page = max(1, get_int('page', 1));
$perPage = 12;

$where = ['p.status = 1'];
$params = [];

$category = null;
if ($categoryParam !== '') {
    $category = db_row('SELECT * FROM categories WHERE (slug = ? OR id = ?) AND status = 1 LIMIT 1', [$categoryParam, ctype_digit($categoryParam) ? (int) $categoryParam : 0]);
    if ($category) {
        $where[] = 'p.category_id = ?';
        $params[] = (int) $category['id'];
    }
}

$brand = null;
if ($brandParam > 0) {
    $brand = db_row('SELECT * FROM brands WHERE id = ? AND status = 1', [$brandParam]);
    if ($brand) {
        $where[] = 'p.brand_id = ?';
        $params[] = (int) $brand['id'];
    }
}

if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.sku LIKE ? OR p.short_description LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}

$effectivePriceSql = 'CASE WHEN p.sale_price IS NOT NULL AND p.sale_price > 0 AND p.sale_price < p.price THEN p.sale_price ELSE p.price END';
if ($minPrice !== null) {
    $where[] = "{$effectivePriceSql} >= ?";
    $params[] = $minPrice;
}
if ($maxPrice !== null) {
    $where[] = "{$effectivePriceSql} <= ?";
    $params[] = $maxPrice;
}

$whereSql = implode(' AND ', $where);

$total = (int) db_value("SELECT COUNT(*) FROM products p WHERE {$whereSql}", $params, 0);
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$orderBy = $sortMap[$sort];

$sql = "SELECT p.*, c.name AS category_name, b.name AS brand_name,
        {$effectivePriceSql} AS effective_price,
        (SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.product_id = p.id AND r.status = 'approved') AS rating_avg,
        (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id AND r.status = 'approved') AS review_count
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    LEFT JOIN brands b ON b.id = p.brand_id
    WHERE {$whereSql}
    ORDER BY {$orderBy}
    LIMIT {$perPage} OFFSET {$offset}";
$products = db_rows($sql, $params);

$allCategories = db_rows("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.status = 1) AS product_count
    FROM categories c WHERE c.status = 1 ORDER BY c.name");
$allBrands = db_rows("SELECT b.*, (SELECT COUNT(*) FROM products p WHERE p.brand_id = b.id AND p.status = 1) AS product_count
    FROM brands b WHERE b.status = 1 ORDER BY b.name");

$currentParams = array_filter([
    'q'         => $q !== '' ? $q : null,
    'category'  => $category ? $category['slug'] : null,
    'brand'     => $brand ? $brand['id'] : null,
    'min_price' => $minPrice,
    'max_price' => $maxPrice,
    'sort'      => $sort !== 'newest' ? $sort : null,
], static fn ($value) => $value !== null && $value !== '');

$filterUrl = static function (array $overrides) use ($currentParams): string {
    $query = array_merge($currentParams, $overrides);
    $query = array_filter($query, static fn ($value) => $value !== null && $value !== '');
    return BASE_URL . '/products.php' . ($query ? '?' . http_build_query($query) : '');
};

$page_title = $category ? $category['name'] : ($q !== '' ? 'Tìm kiếm: ' . $q : 'Tất cả sản phẩm');
$activeCategorySlug = (string) ($category['slug'] ?? '');

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= BASE_URL ?>/index.php">Trang chủ</a>
        <span class="sep">/</span>
        <a href="<?= BASE_URL ?>/products.php">Sản phẩm</a>
        <?php if ($category): ?>
            <span class="sep">/</span>
            <span class="current"><?= e($category['name']) ?></span>
        <?php endif; ?>
    </nav>

    <div class="page-head">
        <div>
            <h1><?= e($page_title) ?></h1>
            <?php if ($q !== ''): ?>
                <p>Kết quả cho từ khóa “<?= e($q) ?>” – <?= $total ?> sản phẩm</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="shop-layout">
        <aside class="shop-sidebar" id="shopFilters">
            <div class="filter-drawer-head">
                <strong>Bộ lọc sản phẩm</strong>
                <button class="filter-close" type="button" data-filter-close aria-label="Đóng bộ lọc"><?= icon('x') ?></button>
            </div>
            <div class="filter-card" data-filter>
                <button class="filter-trigger<?= $category ? ' active' : '' ?>" type="button" data-filter-trigger aria-expanded="false">
                    <span>Danh mục</span><?= icon('chevron-down') ?>
                </button>
                <div class="filter-popup">
                    <ul class="filter-list">
                        <li><a class="<?= !$category ? 'active' : '' ?>" href="<?= e($filterUrl(['category' => null])) ?>">Tất cả sản phẩm</a></li>
                        <?php foreach ($allCategories as $cat): ?>
                            <li>
                                <a class="<?= $category && (int) $category['id'] === (int) $cat['id'] ? 'active' : '' ?>"
                                   href="<?= e($filterUrl(['category' => $cat['slug']])) ?>">
                                    <?= e($cat['name']) ?><span class="count"><?= (int) $cat['product_count'] ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

            <?php if ($allBrands): ?>
                <div class="filter-card" data-filter>
                    <button class="filter-trigger<?= $brand ? ' active' : '' ?>" type="button" data-filter-trigger aria-expanded="false">
                        <span>Thương hiệu</span><?= icon('chevron-down') ?>
                    </button>
                    <div class="filter-popup">
                        <ul class="filter-list">
                            <li><a class="<?= !$brand ? 'active' : '' ?>" href="<?= e($filterUrl(['brand' => null])) ?>">Tất cả thương hiệu</a></li>
                            <?php foreach ($allBrands as $b): ?>
                                <li>
                                    <a class="<?= $brand && (int) $brand['id'] === (int) $b['id'] ? 'active' : '' ?>"
                                       href="<?= e($filterUrl(['brand' => $b['id']])) ?>">
                                        <?= e($b['name']) ?><span class="count"><?= (int) $b['product_count'] ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <div class="filter-card" data-filter>
                <button class="filter-trigger<?= ($minPrice !== null || $maxPrice !== null) ? ' active' : '' ?>" type="button" data-filter-trigger aria-expanded="false">
                    <span>Khoảng giá</span><?= icon('chevron-down') ?>
                </button>
                <div class="filter-popup filter-popup-price">
                    <form class="price-form" method="get" action="<?= BASE_URL ?>/products.php">
                        <?php foreach ($currentParams as $key => $value): ?>
                            <?php if (!in_array($key, ['min_price', 'max_price'], true)): ?>
                                <input type="hidden" name="<?= e($key) ?>" value="<?= e((string) $value) ?>">
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <div class="price-slider" data-price-slider>
                            <div class="price-slider-values">
                                <span data-price-min-label><?= money($sliderMin) ?></span>
                                <span class="muted">–</span>
                                <span data-price-max-label><?= money($sliderMax) ?></span>
                            </div>
                            <div class="range-wrap">
                                <div class="range-track"></div>
                                <div class="range-fill" data-range-fill></div>
                                <input type="range" name="min_price" min="0" max="<?= $priceCeiling ?>" step="50000" value="<?= (int) $sliderMin ?>" data-range-min aria-label="Giá thấp nhất">
                                <input type="range" name="max_price" min="0" max="<?= $priceCeiling ?>" step="50000" value="<?= (int) $sliderMax ?>" data-range-max aria-label="Giá cao nhất">
                            </div>
                            <div class="range-ticks"><span>0đ</span><span><?= money($priceCeiling / 2) ?></span><span><?= money($priceCeiling) ?></span></div>
                        </div>
                        <button class="btn btn-sm btn-block" type="submit">Áp dụng giá</button>
                        <?php if ($minPrice !== null || $maxPrice !== null): ?>
                            <a class="btn btn-ghost btn-sm btn-block" href="<?= e($filterUrl(['min_price' => null, 'max_price' => null])) ?>">Xóa lọc giá</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </aside>
        <div class="filter-backdrop" data-filter-close></div>

        <div class="shop-main">
            <div class="shop-toolbar">
                <button class="btn btn-outline btn-sm filter-toggle" type="button" data-filter-toggle aria-controls="shopFilters" aria-expanded="false">
                    <?= icon('filter') ?> Bộ lọc
                </button>
                <p class="result-count">Hiển thị <strong><?= count($products) ?></strong> / <?= $total ?> sản phẩm</p>
                <form class="sort-form" method="get" action="<?= BASE_URL ?>/products.php">
                    <?php foreach ($currentParams as $key => $value): ?>
                        <?php if ($key !== 'sort'): ?>
                            <input type="hidden" name="<?= e($key) ?>" value="<?= e((string) $value) ?>">
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <label for="sort">Sắp xếp:</label>
                    <select name="sort" id="sort" data-auto-submit>
                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                        <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Bán chạy</option>
                        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá thấp → cao</option>
                        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá cao → thấp</option>
                        <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Tên A → Z</option>
                    </select>
                    <noscript><button class="btn btn-sm" type="submit">Áp dụng</button></noscript>
                </form>
            </div>

            <?php
            $activeChips = [];
            if ($q !== '') {
                $activeChips[] = ['label' => 'Từ khóa: ' . $q, 'remove' => $filterUrl(['q' => null])];
            }
            if ($category) {
                $activeChips[] = ['label' => $category['name'], 'remove' => $filterUrl(['category' => null])];
            }
            if ($brand) {
                $activeChips[] = ['label' => $brand['name'], 'remove' => $filterUrl(['brand' => null])];
            }
            if ($minPrice !== null || $maxPrice !== null) {
                $label = 'Giá: ' . ($minPrice !== null ? money($minPrice) : '0đ') . ' – ' . ($maxPrice !== null ? money($maxPrice) : '∞');
                $activeChips[] = ['label' => $label, 'remove' => $filterUrl(['min_price' => null, 'max_price' => null])];
            }
            ?>
            <?php if ($activeChips): ?>
                <div class="active-filters">
                    <?php foreach ($activeChips as $chip): ?>
                        <span class="filter-chip"><?= e($chip['label']) ?> <a href="<?= e($chip['remove']) ?>" aria-label="Bỏ lọc"><?= icon('x') ?></a></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($products): ?>
                <div class="product-grid">
                    <?php foreach ($products as $product): ?>
                        <?php include __DIR__ . '/includes/product-card.php'; ?>
                    <?php endforeach; ?>
                </div>
                <?= pager($page, $total, $perPage, $currentParams) ?>
            <?php else: ?>
                <div class="empty-state">
                    <?= icon('search') ?>
                    <h3>Không tìm thấy sản phẩm phù hợp</h3>
                    <p>Thử từ khóa khác hoặc bỏ bớt bộ lọc để xem nhiều sản phẩm hơn.</p>
                    <a class="btn" href="<?= BASE_URL ?>/products.php">Xem tất cả sản phẩm</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
