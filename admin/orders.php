<?php
require_once __DIR__ . '/../config/app.php';
requireAdmin();

$adminTitle = 'Đơn hàng';
$message = '';
$error = '';

$validStatuses = ['pending', 'confirmed', 'shipping', 'done', 'cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['status'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Phiên không hợp lệ.';
    } else {
        $orderId = (int) $_POST['order_id'];
        $status = $_POST['status'];
        if (in_array($status, $validStatuses, true)) {
            $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $orderId]);
            $message = 'Đã cập nhật trạng thái đơn hhàng #' . $orderId;
        }
    }
}

$orders = $pdo->query('
    SELECT o.*, u.full_name, u.email,
           (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
    FROM orders o
    LEFT JOIN users u ON u.id = o.user_id
    ORDER BY o.created_at DESC
')->fetchAll();

$viewId = (int) ($_GET['view'] ?? 0);
$viewOrder = null;
$viewItems = [];
if ($viewId) {
    $stmt = $pdo->prepare('SELECT o.*, u.full_name, u.email FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE o.id = ?');
    $stmt->execute([$viewId]);
    $viewOrder = $stmt->fetch();
    if ($viewOrder) {
        $itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $itemsStmt->execute([$viewId]);
        $viewItems = $itemsStmt->fetchAll();
    }
}

include __DIR__ . '/includes/admin-header.php';
?>

<h1 class="h2" style="margin-bottom: var(--space-6);">Quản lý đơn hàng</h1>

<?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<?php if ($viewOrder): ?>
<div class="admin-card">
    <h2>Chi tiết đơn #<?= (int) $viewOrder['id'] ?></h2>
    <p><strong>Khách hàng:</strong> <?= e(orderCustomerName($viewOrder)) ?> (<?= e(orderCustomerEmail($viewOrder)) ?>)</p>
    <p><strong>Giao hàng:</strong> <?= e($viewOrder['shipping_name']) ?> — <?= e($viewOrder['shipping_phone']) ?></p>
    <p><strong>Địa chỉ:</strong> <?= e($viewOrder['shipping_address']) ?></p>
    <p><strong>Ngày đặt:</strong> <?= date('d/m/Y H:i', strtotime($viewOrder['created_at'])) ?></p>

    <div class="table-wrap" style="margin: var(--space-4) 0;">
        <table class="table">
            <thead>
                <tr><th>Sản phẩm</th><th>Size</th><th>Đơn giá</th><th>SL</th><th>Tổng</th></tr>
            </thead>
            <tbody>
                <?php foreach ($viewItems as $item): ?>
                    <tr>
                        <td><?= e($item['product_name']) ?></td>
                        <td><?= e(formatSizeLabel(normalizeCartSize($item['size'] ?? ''))) ?></td>
                        <td><?= formatPrice((float) $item['unit_price']) ?></td>
                        <td><?= (int) $item['quantity'] ?></td>
                        <td><?= formatPrice((float) $item['unit_price'] * $item['quantity']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <p style="font-weight:700;font-size:18px;">Tổng: <?= formatPrice((float) $viewOrder['total']) ?></p>

    <form method="POST" style="margin-top:var(--space-4);display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
        <?= csrfField() ?>
        <input type="hidden" name="order_id" value="<?= (int) $viewOrder['id'] ?>">
        <select name="status" class="form-input" style="width:auto;">
            <?php foreach ($validStatuses as $s): ?>
                <option value="<?= $s ?>" <?= $viewOrder['status'] === $s ? 'selected' : '' ?>><?= orderStatusLabel($s) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Cập nhật trạng thái</button>
        <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-outline">Quay lại</a>
    </form>
</div>
<?php endif; ?>

<div class="admin-card">
    <h2>Tất cả đơn hàng</h2>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Mã</th>
                    <th>Khách hàng</th>
                    <th>Sản phẩm</th>
                    <th>Tổng</th>
                    <th>Trạng thái</th>
                    <th>Ngày</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td>#<?= (int) $order['id'] ?></td>
                        <td><?= e(orderCustomerName($order)) ?></td>
                        <td><?= (int) $order['item_count'] ?></td>
                        <td><?= formatPrice((float) $order['total']) ?></td>
                        <td><span class="badge badge-status badge-status--<?= e($order['status']) ?>"><?= e(orderStatusLabel($order['status'])) ?></span></td>
                        <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                        <td><a href="?view=<?= (int) $order['id'] ?>" class="btn btn-ghost">Chi tiết</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
