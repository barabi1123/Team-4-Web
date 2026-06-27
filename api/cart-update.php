<?php
require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$product_id = (int) ($_POST['product_id'] ?? 0);
$quantity = (int) ($_POST['quantity'] ?? 1);

if (!$product_id) {
    echo json_encode(['success' => false, 'message' => 'Sản phẩm không hợp lệ']);
    exit;
}

$stmt = $pdo->prepare('SELECT stock FROM products WHERE id = ? AND is_active = 1');
$stmt->execute([$product_id]);
$stock = $stmt->fetchColumn();

if ($stock === false) {
    echo json_encode(['success' => false, 'message' => 'Sản phẩm không tồn tại']);
    exit;
}

if ($quantity > 0 && $quantity > $stock) {
    echo json_encode(['success' => false, 'message' => 'Không đủ hàng trong kho']);
    exit;
}

updateCartItem($pdo, $product_id, $quantity);

echo json_encode([
    'success' => true,
    'cart_count' => getCartCount($pdo),
    'cart_total' => getCartTotal($pdo),
]);
