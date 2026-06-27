<?php
require_once __DIR__ . '/config/app.php';

requireLogin();

$pageTitle = 'Tài khoản';

$ordersStmt = $pdo->prepare('
    SELECT o.*, (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
    FROM orders o
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC
');
$ordersStmt->execute([currentUserId()]);
$orders = $ordersStmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="flex-between" style="margin-bottom: var(--space-6);">
            <div>
                <h1 class="h2">Xin chào, <?= e($_SESSION['full_name'] ?? '') ?></h1>
                <p class="text-muted"><?= e($_SESSION['email'] ?? '') ?></p>
            </div>
            <a href="<?= BASE_URL ?>/logout.php" class="btn btn-outline">Đăng xuất</a>
        </div>

        <h2 class="h3" style="margin-bottom: var(--space-4);">Lịch sử đơn hàng</h2>

        <?php if (empty($orders)): ?>
            <div class="cart-empty" style="padding: var(--space-6);">
                <p>Bạn chưa có đơn hàng nào.</p>
                <a href="<?= BASE_URL ?>/shop.php" class="btn btn-primary">Mua sắm ngay</a>
            </div>
        <?php else: ?>
            <div class="order-list">
                <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <div class="order-card__header">
                            <div>
                                <strong>Đơn hàng #<?= (int) $order['id'] ?></strong>
                                <div class="order-card__items">
                                    <?= (int) $order['item_count'] ?> sản phẩm — <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?>
                                </div>
                            </div>
                            <div style="text-align:right;">
                                <span class="badge badge-status badge-status--<?= e($order['status']) ?>">
                                    <?= e(orderStatusLabel($order['status'])) ?>
                                </span>
                                <div style="font-weight:700;margin-top:4px;"><?= formatPrice((float) $order['total']) ?></div>
                            </div>
                        </div>
                        <p style="font-size:var(--font-size-label);color:var(--color-steel-gray);margin:0;">
                            Giao đến: <?= e($order['shipping_name']) ?> — <?= e($order['shipping_phone']) ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
