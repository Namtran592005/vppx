        </main>
    </div>
</div>

<div class="admin-fab" data-admin-fab>
    <div class="admin-fab-menu">
        <a class="admin-fab-item" href="<?= BASE_URL ?>/admin/product-form.php"><?= icon('plus') ?> Thêm sản phẩm</a>
        <a class="admin-fab-item" href="<?= BASE_URL ?>/admin/inventory.php"><?= icon('box') ?> Quản lý tồn kho</a>
        <a class="admin-fab-item" href="<?= BASE_URL ?>/admin/orders.php?status=pending"><?= icon('package') ?> Đơn chờ xử lý</a>
        <?php if (is_admin()): ?>
            <a class="admin-fab-item" href="<?= BASE_URL ?>/admin/coupons.php"><?= icon('tag') ?> Tạo mã giảm giá</a>
            <a class="admin-fab-item" href="<?= BASE_URL ?>/admin/slides.php"><?= icon('eye') ?> Slide trang chủ</a>
            <a class="admin-fab-item" href="<?= BASE_URL ?>/admin/reports.php"><?= icon('chart') ?> Báo cáo doanh thu</a>
            <a class="admin-fab-item" href="<?= BASE_URL ?>/admin/settings.php"><?= icon('settings') ?> Cài đặt cửa hàng</a>
        <?php endif; ?>
    </div>
    <button class="admin-fab-btn" type="button" data-admin-fab-toggle aria-expanded="false" aria-label="Thao tác nhanh">
        <?= icon('plus') ?>
    </button>
</div>

<script src="<?= asset_url('assets/js/address-picker.js') ?>"></script>
<script src="<?= asset_url('assets/js/admin.js') ?>"></script>
</body>
</html>
