<?php
require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$product_id = (int) ($_POST['product_id'] ?? 0);
$quantity = max(1, (int) ($_POST['quantity'] ?? 1));

if (!$product_id) {
    echo json_encode(['success' => false, 'message' => 'Sản phẩm không hợp lệ']);
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? AND is_active = 1');
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    echo json_encode(['success' => false, 'message' => 'Sản phẩm không tồn tại']);
    exit;
}

$current_qty = 0;
if (isLoggedIn()) {
    $q = $pdo->prepare('SELECT quantity FROM cart_items WHERE user_id = ? AND product_id = ?');
    $q->execute([currentUserId(), $product_id]);
    $current_qty = (int) ($q->fetchColumn() ?: 0);
} else {
    $cart = getGuestCart();
    $current_qty = (int) ($cart[$product_id] ?? 0);
}

if ($current_qty + $quantity > $product['stock']) {
    echo json_encode(['success' => false, 'message' => 'Không đủ hàng trong kho']);
    exit;
}

addToCart($pdo, $product_id, $quantity);

echo json_encode([
    'success' => true,
    'message' => 'Đã thêm vào giỏ hàng',
    'cart_count' => getCartCount($pdo),
]);
