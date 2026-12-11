<?php
require_once __DIR__ . '/includes/init.php';

$page_title = 'Liên hệ & hỗ trợ';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= BASE_URL ?>/index.php">Trang chủ</a>
        <span class="sep">/</span>
        <span class="current">Liên hệ</span>
    </nav>

    <div class="page-head">
        <div>
            <h1>Liên hệ &amp; hỗ trợ</h1>
        </div>
    </div>

    <div class="contact-page">
        <div class="contact-intro">
            <img class="contact-logo" src="<?= logo_url('full') ?>" alt="<?= e(setting('site_name', APP_NAME)) ?>">
            <p>Chúng tôi cung cấp văn phòng phẩm chính hãng cho học sinh, sinh viên, văn phòng và doanh nghiệp: bút viết, vở, giấy in, dụng cụ, thiết bị và mực in. Cửa hàng hỗ trợ giao hàng toàn quốc, thanh toán COD khi nhận hàng và xuất hóa đơn cho mỗi đơn.</p>
        </div>

        <div class="contact-details">
            <div class="contact-detail">
                <span class="contact-icon"><?= icon('pin') ?></span>
                <div><strong>Địa chỉ</strong><span><?= e(setting('site_address', '')) ?></span></div>
            </div>
            <div class="contact-detail">
                <span class="contact-icon"><?= icon('phone') ?></span>
                <div><strong>Hotline</strong><a href="tel:<?= e(preg_replace('/\s+/', '', (string) setting('site_phone', ''))) ?>"><?= e(setting('site_phone', '')) ?></a></div>
            </div>
            <div class="contact-detail">
                <span class="contact-icon"><?= icon('mail') ?></span>
                <div><strong>Email</strong><a href="mailto:<?= e(setting('site_email', '')) ?>"><?= e(setting('site_email', '')) ?></a></div>
            </div>
            <div class="contact-detail">
                <span class="contact-icon"><?= icon('calendar') ?></span>
                <div><strong>Giờ mở cửa</strong><span><?= e(setting('working_hours', '')) ?></span></div>
            </div>
        </div>

        <div class="faq-block">
            <h2>Câu hỏi thường gặp</h2>
            <div class="faq-list">
                <details class="faq-item" open>
                    <summary>Cửa hàng có giao hàng toàn quốc không?</summary>
                    <p>Có. Đơn hàng được giao toàn quốc trong 2 – 4 ngày làm việc. Miễn phí giao hàng cho đơn từ <?= money((float) setting('free_shipping_threshold', '500000')) ?>.</p>
                </details>
                <details class="faq-item">
                    <summary>Tôi có thể thanh toán bằng hình thức nào?</summary>
                    <p>Hiện cửa hàng chỉ hỗ trợ thanh toán khi nhận hàng (COD). Bạn kiểm tra hàng rồi mới thanh toán cho nhân viên giao hàng.</p>
                </details>
                <details class="faq-item">
                    <summary>Đặt hàng có cần tạo tài khoản không?</summary>
                    <p>Không. Bạn chỉ cần điền họ tên, số điện thoại, địa chỉ nhận hàng và ghi chú (nếu có). Tài khoản chỉ cần khi muốn lưu lịch sử đơn hàng.</p>
                </details>
                <details class="faq-item">
                    <summary>Chính sách đổi trả như thế nào?</summary>
                    <p>Hỗ trợ đổi trả trong 7 ngày nếu sản phẩm lỗi từ nhà sản xuất hoặc giao sai. Vui lòng liên hệ hotline kèm mã đơn hàng.</p>
                </details>
                <details class="faq-item">
                    <summary>Làm sao để theo dõi đơn hàng?</summary>
                    <p>Nếu đã đăng nhập, vào mục <a href="<?= BASE_URL ?>/orders.php">Đơn hàng của tôi</a>. Khách vãng lai có thể xem lại đơn vừa đặt và in hóa đơn ngay trên trang xác nhận đơn hàng.</p>
                </details>
                <details class="faq-item">
                    <summary>Cửa hàng có xuất hóa đơn không?</summary>
                    <p>Có. Mỗi đơn hàng đều có hóa đơn bán hàng và có thể in trực tiếp từ trang chi tiết đơn hàng.</p>
                </details>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
