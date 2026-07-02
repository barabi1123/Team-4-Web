<?php
require_once __DIR__ . '/config/app.php';

$orderId = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    redirect('/shop.php');
}

$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$itemsStmt->execute([$orderId]);
$items = $itemsStmt->fetchAll();

$pageTitle = 'Đặt hàng thành công';
$hideCategoryBar = true;
include __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container order-success">
        <div class="order-success__icon">✓</div>
        <h1 class="h2">Đặt hàng thành công!</h1>
        <p class="text-muted" style="margin-bottom: var(--space-5);">
            Cảm ơn bạn đã mua sắm tại <?= e(APP_NAME) ?>. Mã đơn hàng của bạn là: <strong style="color: var(--color-teal); font-size: 1.2rem;">#<?= (int) $order['id'] ?></strong>
        </p>

        <div class="order-card" style="text-align:left;margin-bottom:var(--space-8);">
            <div class="order-card__header">
                <div style="display:flex; align-items:center; gap:10px;">
                    <strong style="font-size: 1.1rem;">Chi tiết đơn hàng #<?= (int) $order['id'] ?></strong>
                    <span class="badge badge-status"><?= e(orderStatusLabel($order['status'])) ?></span>
                </div>
                <div class="order-card__items" style="font-weight:bold; font-size: 1.2rem; margin-top:5px;"><?= formatPrice((float) $order['total']) ?></div>
            </div>
            <div style="padding-top: var(--space-4); border-top: 1px dashed #ddd;">
                <?php foreach ($items as $item): ?>
                    <div class="cart-summary__row" style="font-size:var(--font-size-body); display:flex; justify-content:space-between; margin-bottom: 8px;">
                        <span>
                            <?= e($item['product_name']) ?>
                            <?php if (!empty($item['size'])): ?>
                                <small>(Size: <?= e($item['size']) ?>)</small>
                            <?php endif; ?>
                            × <?= (int) $item['quantity'] ?>
                        </span>
                        <span><?= formatPrice((float) $item['unit_price'] * $item['quantity']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <p style="margin-top:var(--space-5);padding-top:var(--space-4);border-top:1px solid #eee;font-size:var(--font-size-label);color:var(--color-steel-gray);">
                <strong>Thông tin giao hàng:</strong><br>
                <?= e($order['shipping_name']) ?> — <?= e($order['shipping_phone']) ?><br>
                <?= e($order['shipping_address']) ?>
            </p>
        </div>

        <?php if (!isLoggedIn()): ?>
            <div class="guest-promo" style="background: var(--color-light-gray); padding: var(--space-6); border-radius: 12px; margin-bottom: var(--space-8); text-align: center; border: 1px solid #eee;">
                <h3 class="h4" style="margin-bottom: 8px;">Quản lý đơn hàng dễ dàng hơn!</h3>
                <p class="text-muted" style="margin-bottom: var(--space-4);">Tạo tài khoản ngay bây giờ để theo dõi trạng thái đơn hàng và nhận ưu đãi cho lần mua sau.</p>
                <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary">Đăng ký tài khoản nhanh</a>
            </div>
        <?php endif; ?>

        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
            <?php if (isLoggedIn()): ?>
                <a href="<?= BASE_URL ?>/account.php" class="btn btn-primary">Xem lịch sử đơn hàng</a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/shop.php" class="btn btn-outline">Tiếp tục mua sắm</a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
