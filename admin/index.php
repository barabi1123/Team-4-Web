<?php
require_once __DIR__ . '/../config/app.php';
requireAdmin();

$adminTitle = 'Dashboard';

$totalProducts = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalOrders = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalRevenue = (float) $pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status != 'cancelled'")->fetchColumn();

$recentOrders = $pdo->query('
    SELECT o.*, u.full_name, u.email
    FROM orders o
    LEFT JOIN users u ON u.id = o.user_id
    ORDER BY o.created_at DESC
    LIMIT 5
')->fetchAll();

include __DIR__ . '/includes/admin-header.php';
?>

<h1 class="h2" style="margin-bottom: var(--space-6);">Dashboard</h1>

<div class="admin-stats">
    <div class="stat-card">
        <div class="stat-card__label">Sản phẩm</div>
        <div class="stat-card__value"><?= $totalProducts ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-card__label">Đơn hàng</div>
        <div class="stat-card__value"><?= $totalOrders ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-card__label">Doanh thu</div>
        <div class="stat-card__value" style="font-size:22px;"><?= formatPrice($totalRevenue) ?></div>
    </div>
</div>

<div class="admin-card">
    <h2>Đơn hàng gần đây</h2>
    <?php if (empty($recentOrders)): ?>
        <p class="text-muted">Chưa có đơn hàng.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Mã</th>
                        <th>Khách hàng</th>
                        <th>Tổng</th>
                        <th>Trạng thái</th>
                        <th>Ngày</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $order): ?>
                        <tr>
                            <td>#<?= (int) $order['id'] ?></td>
                            <td><?= e(orderCustomerName($order)) ?></td>
                            <td><?= formatPrice((float) $order['total']) ?></td>
                            <td><span class="badge badge-status"><?= e(orderStatusLabel($order['status'])) ?></span></td>
                            <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-outline" style="margin-top:var(--space-4);">Xem tất cả</a>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
