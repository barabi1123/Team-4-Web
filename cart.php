<?php
require_once __DIR__ . '/config/app.php';

$pageTitle = 'Giỏ hàng';
$cartItems = getCartItems($pdo);
$cartTotal = getCartTotal($pdo);

include __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <h1 class="h2" style="margin-bottom: var(--space-6);">Giỏ hàng</h1>

        <?php if (empty($cartItems)): ?>
            <div class="cart-empty">
                <p>Giỏ hàng của bạn đang trống.</p>
                <a href="<?= BASE_URL ?>/shop.php" class="btn btn-primary">Tiếp tục mua sắm</a>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <div class="table-wrap">
                    <table class="table" id="cart-table">
                        <thead>
                            <tr>
                                <th>Sản phẩm</th>
                                <th>Đơn giá</th>
                                <th>Số lượng</th>
                                <th>Tổng</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cartItems as $item): ?>
                                <?php $lineTotal = getEffectivePrice($item) * $item['quantity']; ?>
                                <tr data-product-id="<?= (int) $item['id'] ?>">
                                    <td>
                                        <div style="display:flex;align-items:center;gap:12px;">
                                            <img src="<?= e(productImageUrl($item['image'])) ?>" alt="" class="table__img">
                                            <a href="<?= BASE_URL ?>/product.php?slug=<?= e($item['slug']) ?>"><?= e($item['name']) ?></a>
                                        </div>
                                    </td>
                                    <td class="item-price"><?= formatPrice(getEffectivePrice($item)) ?></td>
                                    <td>
                                        <div class="qty-control">
                                            <button type="button" class="cart-qty-minus" aria-label="Giảm">−</button>
                                            <input type="number" class="cart-qty-input" value="<?= (int) $item['quantity'] ?>" min="1" max="<?= (int) $item['stock'] ?>">
                                            <button type="button" class="cart-qty-plus" aria-label="Tăng">+</button>
                                        </div>
                                    </td>
                                    <td class="item-total"><?= formatPrice($lineTotal) ?></td>
                                    <td>
                                        <button type="button" class="btn btn-ghost cart-remove" aria-label="Xóa">✕</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <aside class="cart-summary">
                    <h3 class="h3" style="margin-bottom: var(--space-4);">Tóm tắt đơn hàng</h3>
                    <div class="cart-summary__row">
                        <span>Tạm tính</span>
                        <span id="cart-subtotal"><?= formatPrice($cartTotal) ?></span>
                    </div>
                    <div class="cart-summary__row">
                        <span>Phí vận chuyển</span>
                        <span>Miễn phí</span>
                    </div>
                    <div class="cart-summary__total flex-between">
                        <span>Tổng cộng</span>
                        <span id="cart-total"><?= formatPrice($cartTotal) ?></span>
                    </div>
                    <a href="<?= BASE_URL ?>/checkout.php" class="btn btn-primary btn-block">Thanh toán ngay</a>
                    <a href="<?= BASE_URL ?>/shop.php" class="btn btn-outline btn-block" style="margin-top: var(--space-3);">Tiếp tục mua sắm</a>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
