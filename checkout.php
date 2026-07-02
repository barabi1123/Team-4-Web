<?php
/**
 * Trang thanh toán — hỗ trợ khách vãng lai (guest checkout).
 * Kỹ thuật: Transaction (ACID), row locking (FOR UPDATE), regex validate, cookie lưu địa chỉ.
 */
require_once __DIR__ . '/config/app.php';


$pageTitle = 'Thanh toán nhanh';
$cartItems = getCartItems($pdo);
$cartTotal = getCartTotal($pdo);
$shippingFee = getShippingFee($cartTotal);
$grandTotal = getGrandTotal($cartTotal);
$error = '';

if (empty($cartItems)) {
    redirect('/cart.php');
}

// Tự động lấy thông tin từ cookie nếu có (để tối ưu UX)
$saved_name = $_COOKIE['guest_shipping_name'] ?? ($_SESSION['full_name'] ?? '');
$saved_phone = $_COOKIE['guest_shipping_phone'] ?? '';
$saved_address = $_COOKIE['guest_shipping_address'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Phiên không hợp lệ. Vui lòng thử lại.';
    } else {
        $name = trim($_POST['shipping_name'] ?? '');
        $phone = trim($_POST['shipping_phone'] ?? '');
        $address = trim($_POST['shipping_address'] ?? '');

        if (!$name || !$phone || !$address) {
            $error = 'Vui lòng điền đầy đủ thông tin giao hàng để chúng tôi gửi hàng đến bạn.';
        } elseif (!preg_match('/^(0|\+84)[0-9]{9,10}$/', preg_replace('/\s+/', '', $phone))) {
            // Validate số điện thoại VN bằng biểu thức chính quy (regex)
            $error = 'Số điện thoại không hợp lệ. Vui lòng kiểm tra lại.';
        } else {
            try {
                // Bắt đầu transaction — đảm bảo tạo đơn + trừ kho + xóa giỏ cùng thành công hoặc rollback
                $pdo->beginTransaction();

                $freshItems = getCartItems($pdo);
                if (empty($freshItems)) {
                    throw new Exception('Giỏ hàng của bạn hiện đang trống.');
                }

                $total = 0;
                foreach ($freshItems as $item) {
                    // FOR UPDATE: khóa dòng sản phẩm tránh 2 đơn cùng mua hết kho (race condition)
                    $lock = $pdo->prepare('SELECT stock, name, price, sale_price FROM products WHERE id = ? FOR UPDATE');
                    $lock->execute([$item['id']]);
                    $product = $lock->fetch();

                    if (!$product || $product['stock'] < $item['quantity']) {
                        throw new Exception('Xin lỗi, sản phẩm "' . $item['name'] . '" hiện không đủ số lượng trong kho.');
                    }

                    $unitPrice = getEffectivePrice($product);
                    $total += $unitPrice * $item['quantity'];
                }

                $total += getShippingFee($total);

                // Lưu đơn hàng — user_id = NULL nếu khách chưa đăng nhập (guest checkout)
                $userId = currentUserId();
                $orderStmt = $pdo->prepare('
                    INSERT INTO orders (user_id, total, status, shipping_name, shipping_phone, shipping_address)
                    VALUES (?, ?, ?, ?, ?, ?)
                ');
                $orderStmt->execute([$userId, $total, 'pending', $name, $phone, $address]);
                $orderId = (int) $pdo->lastInsertId();

                foreach ($freshItems as $item) {
                    $lock = $pdo->prepare('SELECT stock, name, price, sale_price FROM products WHERE id = ? FOR UPDATE');
                    $lock->execute([$item['id']]);
                    $product = $lock->fetch();
                    $unitPrice = getEffectivePrice($product);

                    $pdo->prepare('
                        INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, size)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ')->execute([$orderId, $item['id'], $product['name'], $unitPrice, $item['quantity'], normalizeCartSize($item['size'] ?? '')]);

                    $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?')
                        ->execute([$item['quantity'], $item['id']]);
                }

                // Lưu thông tin giao hàng vào cookie để lần sau khách không phải nhập lại (UX optimization)
                if (!$userId) {
                    setcookie('guest_shipping_name', $name, time() + (86400 * 30), '/');
                    setcookie('guest_shipping_phone', $phone, time() + (86400 * 30), '/');
                    setcookie('guest_shipping_address', $address, time() + (86400 * 30), '/');
                }

                clearCart($pdo);
                $pdo->commit();

                redirect('/order-success.php?id=' . $orderId);
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = $e->getMessage();
            }
        }
    }
}

$hideCategoryBar = true;
include __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="checkout-header" style="text-align: center; margin-bottom: var(--space-8);">
            <h1 class="h2">Thanh Toán Nhanh</h1>
            <p class="text-muted">Bạn không cần tạo tài khoản, chỉ cần cung cấp thông tin giao hàng!</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="checkout-layout">
            <form method="POST" class="checkout-form" id="checkout-form">
                <?= csrfField() ?>
                <h3 class="h3" style="margin-bottom: var(--space-4);">Thông tin nhận hàng</h3>

                <div class="form-group">
                    <label class="form-label" for="shipping_name">Họ và tên</label>
                    <input type="text" id="shipping_name" name="shipping_name" class="form-input" required
                           value="<?= e($saved_name) ?>" placeholder="Nguyễn Văn A">
                </div>
                <div class="form-group">
                    <label class="form-label" for="shipping_phone">Số điện thoại</label>
                    <input type="tel" id="shipping_phone" name="shipping_phone" class="form-input" required
                           value="<?= e($saved_phone) ?>" placeholder="0912345678">
                </div>
                <div class="form-group">
                    <label class="form-label" for="shipping_address">Địa chỉ giao hàng</label>
                    <textarea id="shipping_address" name="shipping_address" class="form-input" rows="3" required
                              style="height:auto;padding:12px;"><?= e($saved_address) ?></textarea>
                </div>

                <div class="payment-method-box" style="background: var(--color-light-gray); padding: var(--space-4); border-radius: 8px; margin-bottom: var(--space-6); border-left: 4px solid var(--color-teal);">
                    <strong style="display:block; margin-bottom: 4px;">Phương thức thanh toán:</strong>
                    <span class="text-muted">Thanh toán khi nhận hàng (COD) - An toàn và tiện lợi.</span>
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="width: 100%; font-weight: bold;">
                    Xác Nhận Đặt Hàng Ngay
                </button>
            </form>

            <aside class="cart-summary">
                <h3 class="h3" style="margin-bottom: var(--space-4);">Đơn hàng của bạn</h3>
                <div class="summary-items">
                    <?php foreach ($cartItems as $item): ?>
                        <div class="cart-summary__row" style="font-size: var(--font-size-body); margin-bottom: 8px;">
                            <span>
                                <?= e($item['name']) ?>
                                <?php if (!empty($item['size'])): ?>
                                    <small>(Size: <?= e($item['size']) ?>)</small>
                                <?php endif; ?>
                                <small>x <?= (int) $item['quantity'] ?></small>
                            </span>
                            <span style="font-weight: 500;"><?= formatPrice(getEffectivePrice($item) * $item['quantity']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <hr style="border: 0; border-top: 1px solid #eee; margin: var(--space-4) 0;">
                <div class="cart-summary__row">
                    <span>Tạm tính</span>
                    <span><?= formatPrice($cartTotal) ?></span>
                </div>
                <div class="cart-summary__row">
                    <span>Phí vận chuyển</span>
                    <span><?= e(formatShippingFeeLabel($cartTotal)) ?></span>
                </div>
                <?php if ($shippingFee > 0): ?>
                    <p class="text-muted" style="font-size:var(--font-size-label);margin:-4px 0 var(--space-3);">
                        Miễn phí ship cho đơn từ <?= formatPrice(FREE_SHIPPING_MINIMUM) ?>
                    </p>
                <?php endif; ?>
                <div class="cart-summary__total flex-between" style="font-size: var(--font-size-h4); font-weight: bold;">
                    <span>Tổng cộng</span>
                    <span style="color: var(--color-teal);"><?= formatPrice($grandTotal) ?></span>
                </div>
            </aside>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
