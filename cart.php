<?php
require_once __DIR__ . '/includes/init.php';

$items = cart_items();
$totals = cart_totals($items);
$page_title = 'Giỏ hàng';

$threshold = (float) setting('free_shipping_threshold', '0');
$missingForFreeShip = $threshold > 0 ? max(0, $threshold - ($totals['subtotal'] - $totals['discount'])) : 0;

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= BASE_URL ?>/index.php">Trang chủ</a>
        <span class="sep">/</span>
        <span class="current">Giỏ hàng</span>
    </nav>

    <div class="page-head">
        <div>
            <h1>Giỏ hàng của bạn</h1>
            <p><?= count($items) ?> sản phẩm trong giỏ</p>
        </div>
        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/products.php"><?= icon('chevron-left') ?> Tiếp tục mua sắm</a>
    </div>

    <?php if (!$items): ?>
        <div class="empty-state">
            <?= icon('cart') ?>
            <h3>Giỏ hàng đang trống</h3>
            <p>Bạn chưa thêm sản phẩm nào. Hãy chọn vài món văn phòng phẩm nhé!</p>
            <a class="btn" href="<?= BASE_URL ?>/products.php">Mua sắm ngay</a>
        </div>
    <?php else: ?>
        <div class="cart-layout">
            <div class="cart-box">
                <div class="cart-box-head">
                    <h2>Sản phẩm (<span data-cart-item-count><?= (int) $totals['count'] ?></span>)</h2>
                    <form method="post" action="<?= BASE_URL ?>/cart-action.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="clear">
                        <input type="hidden" name="redirect" value="cart.php">
                        <button class="btn btn-ghost btn-sm" type="submit" data-confirm="Xóa toàn bộ sản phẩm trong giỏ?"><?= icon('trash') ?> Xóa tất cả</button>
                    </form>
                </div>

                <?php foreach ($items as $item): ?>
                    <?php
                    $itemUrl = BASE_URL . '/product.php?slug=' . urlencode($item['slug']);
                    $lineTotal = (float) $item['price'] * (int) $item['qty'];
                    ?>
                    <div class="cart-item">
                        <a class="cart-thumb" href="<?= e($itemUrl) ?>">
                            <img src="<?= e(product_image($item['image'])) ?>" alt="<?= e($item['name']) ?>">
                        </a>
                        <div class="cart-info">
                            <h3><a href="<?= e($itemUrl) ?>"><?= e($item['name']) ?></a></h3>
                            <span class="unit-price"><?= money((float) $item['price']) ?></span>
                            <?php if (!(int) $item['status']): ?>
                                <div class="stock-note text-danger">Sản phẩm đã ngừng bán – vui lòng xóa khỏi giỏ.</div>
                            <?php elseif ((int) $item['qty'] >= (int) $item['stock']): ?>
                                <div class="stock-note">Tối đa còn <?= (int) $item['stock'] ?> sản phẩm.</div>
                            <?php endif; ?>
                        </div>
                        <form class="qty-control" method="post" action="<?= BASE_URL ?>/cart-action.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                            <input type="hidden" name="redirect" value="cart.php">
                            <button type="button" data-qty="minus" aria-label="Giảm"><?= icon('minus') ?></button>
                            <input type="number" name="qty" value="<?= (int) $item['qty'] ?>" min="1" max="<?= max(1, (int) $item['stock']) ?>" data-auto-submit="1" aria-label="Số lượng">
                            <button type="button" data-qty="plus" aria-label="Tăng"><?= icon('plus') ?></button>
                        </form>
                        <div class="cart-end">
                            <span class="cart-line-total"><?= money($lineTotal) ?></span>
                            <form method="post" action="<?= BASE_URL ?>/cart-action.php" data-ajax-remove>
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                                <input type="hidden" name="redirect" value="cart.php">
                                <button class="cart-remove" type="submit" aria-label="Xóa sản phẩm"><?= icon('trash') ?></button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <aside class="summary-card">
                <h2>Tóm tắt đơn hàng</h2>

                <?php if ($totals['coupon']): ?>
                    <div class="coupon-active">
                        <span><?= icon('tag') ?> <?= e($totals['coupon']['code']) ?> đã áp dụng</span>
                        <form method="post" action="<?= BASE_URL ?>/cart-action.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="coupon">
                            <input type="hidden" name="code" value="">
                            <input type="hidden" name="redirect" value="cart.php">
                            <button class="cart-remove" type="submit" aria-label="Bỏ mã"><?= icon('x') ?></button>
                        </form>
                    </div>
                <?php else: ?>
                    <form class="coupon-form" method="post" action="<?= BASE_URL ?>/cart-action.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="coupon">
                        <input type="hidden" name="redirect" value="cart.php">
                        <input class="form-control" type="text" name="code" placeholder="Nhập mã giảm giá" aria-label="Mã giảm giá">
                        <button class="btn btn-sm" type="submit">Áp dụng</button>
                    </form>
                <?php endif; ?>
                <?php if ($totals['coupon_message']): ?>
                    <p class="small text-danger"><?= e($totals['coupon_message']) ?></p>
                <?php endif; ?>

                <div class="free-ship-note">
                    <?= icon('truck') ?>
                    <span data-free-ship-text><?= $missingForFreeShip > 0 ? 'Thêm ' . money($missingForFreeShip) . ' để miễn phí giao hàng.' : 'Đơn hàng đã được miễn phí giao hàng.' ?></span>
                </div>

                <div class="summary-row"><span>Tạm tính</span><strong data-cart-subtotal><?= money($totals['subtotal']) ?></strong></div>
                <div class="summary-row discount<?= $totals['discount'] > 0 ? '' : ' hidden' ?>" data-cart-discount-row><span>Giảm giá</span><strong data-cart-discount>−<?= money($totals['discount']) ?></strong></div>
                <div class="summary-row"><span>Phí giao hàng</span><strong data-cart-shipping><?= $totals['shipping'] > 0 ? money($totals['shipping']) : 'Miễn phí' ?></strong></div>
                <hr class="summary-divider">
                <div class="summary-total"><span>Tổng cộng</span><strong data-cart-total><?= money($totals['total']) ?></strong></div>

                <a class="btn btn-block btn-lg" href="<?= BASE_URL ?>/checkout.php"><?= icon('credit-card') ?> Tiến hành thanh toán</a>
            </aside>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
