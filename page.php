<?php
require_once __DIR__ . '/includes/init.php';

$slug = get_str('slug');
$contentPage = $slug !== '' ? db_row('SELECT * FROM pages WHERE slug = ? AND status = 1 LIMIT 1', [$slug]) : null;

if (!$contentPage) {
    http_response_code(404);
    $page_title = 'Không tìm thấy trang';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container"><div class="empty-state mt-3">' . icon('file')
        . '<h3>Không tìm thấy trang</h3><p>Trang có thể đã bị ẩn hoặc đường dẫn không đúng.</p>'
        . '<a class="btn" href="' . BASE_URL . '/index.php">Về trang chủ</a></div></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$page_title = $contentPage['title'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= BASE_URL ?>/index.php">Trang chủ</a>
        <span class="sep">/</span>
        <span class="current"><?= e($contentPage['title']) ?></span>
    </nav>

    <div class="page-head">
        <div>
            <h1><?= e($contentPage['title']) ?></h1>
            <p>Cập nhật lần cuối: <?= format_date($contentPage['updated_at'] ?: $contentPage['created_at']) ?></p>
        </div>
    </div>

    <article class="policy-content">
        <?= $contentPage['content'] ?>
    </article>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
