<?php
require_once __DIR__ . '/includes/admin-auth.php';
require_admin();

$page_title = 'Trang nội dung';
$page_subtitle = 'Quản lý nội dung chính sách hiển thị trên cửa hàng.';
$active = 'pages';

$pages = db_rows('SELECT * FROM pages ORDER BY id');

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="panel">
    <div class="panel-head">
        <h2><?= icon('file') ?> Danh sách trang nội dung</h2>
        <span class="muted small"><?= count($pages) ?> trang</span>
    </div>
    <div class="panel-body p0">
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Trang</th><th>Đường dẫn</th><th class="center">Trạng thái</th><th>Cập nhật</th><th></th></tr></thead>
                <tbody>
                <?php if (!$pages): ?>
                    <tr><td colspan="5" class="table-empty">Chưa có trang nội dung nào.</td></tr>
                <?php endif; ?>
                <?php foreach ($pages as $contentPage): ?>
                    <tr>
                        <td><strong><?= e($contentPage['title']) ?></strong></td>
                        <td class="small"><?= e($contentPage['slug']) ?></td>
                        <td class="center"><?= (int) $contentPage['status'] ? '<span class="badge badge-success">Hiển thị</span>' : '<span class="badge badge-secondary">Ẩn</span>' ?></td>
                        <td class="nowrap"><?= format_date($contentPage['updated_at'] ?: $contentPage['created_at'], true) ?></td>
                        <td>
                            <div class="table-actions">
                                <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/admin/page-form.php?id=<?= (int) $contentPage['id'] ?>" title="Sửa"><?= icon('edit') ?></a>
                                <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/page.php?slug=<?= e(urlencode($contentPage['slug'])) ?>" target="_blank" title="Xem"><?= icon('eye') ?></a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
