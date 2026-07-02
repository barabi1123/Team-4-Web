<?php
/**
 * Trang giỏ hàng — hiển thị SP và form cập nhật/xóa (POST → cart-action.php).
 */
require_once __DIR__ . '/config/app.php';

$pageTitle = 'Giỏ hàng';
$cartItems = getCartItems($pdo);
$cartTotal = getCartTotal($pdo);
$shippingFee = getShippingFee($cartTotal);
$grandTotal = getGrandTotal($cartTotal);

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
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Sản phẩm</th>
                                <th>Size</th>
                                <th>Đơn giá</th>
                                <th>Số lượng</th>
                                <th>Tổng</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cartItems as $item): ?>
                                <?php
                                $lineTotal = getEffectivePrice($item) * $item['quantity'];
                                $itemSize = normalizeCartSize($item['size'] ?? '');
                                $itemQty = (int) $item['quantity'];
                                ?>
                                <tr>
                                    <td>
                                        <div style="display:flex;align-items:center;gap:12px;">
                                            <img src="<?= e(productImageUrl($item['image'])) ?>" alt="" class="table__img">
                                            <a href="<?= BASE_URL ?>/product.php?slug=<?= e($item['slug']) ?>"><?= e($item['name']) ?></a>
                                        </div>
                                    </td>
                                    <td><?= e(formatSizeLabel($itemSize)) ?></td>
                                    <td><?= formatPrice(getEffectivePrice($item)) ?></td>
                                    <td>
                                        <div class="qty-control">
                                            <form method="POST" action="<?= BASE_URL ?>/cart-action.php">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="update">
                                                <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                                <input type="hidden" name="size" value="<?= e($itemSize) ?>">
                                                <input type="hidden" name="redirect" value="<?= BASE_URL ?>/cart.php">
                                                <input type="hidden" name="quantity" value="<?= max(0, $itemQty - 1) ?>">
                                                <button type="submit" class="cart-qty-minus" aria-label="Giảm">−</button>
                                            </form>
                                            <form method="POST" action="<?= BASE_URL ?>/cart-action.php" id="cart-qty-form-<?= (int) $item['id'] ?>-<?= e($itemSize) ?>">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="update">
                                                <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                                <input type="hidden" name="size" value="<?= e($itemSize) ?>">
                                                <input type="hidden" name="redirect" value="<?= BASE_URL ?>/cart.php">
                                                <input type="number" class="cart-qty-input" name="quantity" value="<?= $itemQty ?>" min="1" max="<?= (int) $item['stock'] ?>" aria-label="Số lượng">
                                                <button type="submit" class="cart-qty-update" aria-label="Cập nhật">✓</button>
                                            </form>
                                            <form method="POST" action="<?= BASE_URL ?>/cart-action.php">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="update">
                                                <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                                <input type="hidden" name="size" value="<?= e($itemSize) ?>">
                                                <input type="hidden" name="redirect" value="<?= BASE_URL ?>/cart.php">
                                                <input type="hidden" name="quantity" value="<?= min((int) $item['stock'], $itemQty + 1) ?>">
                                                <button type="submit" class="cart-qty-plus" aria-label="Tăng">+</button>
                                            </form>
                                        </div>
                                    </td>
                                    <td><?= formatPrice($lineTotal) ?></td>
                                    <td>
                                        <form method="POST" action="<?= BASE_URL ?>/cart-action.php">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="remove">
                                            <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                            <input type="hidden" name="size" value="<?= e($itemSize) ?>">
                                            <input type="hidden" name="redirect" value="<?= BASE_URL ?>/cart.php">
                                            <button type="submit" class="btn btn-ghost cart-remove" aria-label="Xóa">✕</button>
                                        </form>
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
                        <span id="cart-shipping"><?= e(formatShippingFeeLabel($cartTotal)) ?></span>
                    </div>
                    <?php if ($shippingFee > 0): ?>
                        <p class="text-muted" style="font-size:var(--font-size-label);margin:-4px 0 var(--space-3);">
                            Miễn phí ship cho đơn từ <?= formatPrice(FREE_SHIPPING_MINIMUM) ?>
                        </p>
                    <?php endif; ?>
                    <div class="cart-summary__total flex-between">
                        <span>Tổng cộng</span>
                        <span id="cart-total"><?= formatPrice($grandTotal) ?></span>
                    </div>
                    <a href="<?= BASE_URL ?>/checkout.php" class="btn btn-primary btn-block">Thanh toán ngay</a>
                    <a href="<?= BASE_URL ?>/shop.php" class="btn btn-outline btn-block" style="margin-top: var(--space-3);">Tiếp tục mua sắm</a>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
