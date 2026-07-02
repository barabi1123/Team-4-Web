<?php
require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$product_id = (int) ($_POST['product_id'] ?? 0);
$size = normalizeCartSize($_POST['size'] ?? null);

if (!$product_id) {
    echo json_encode(['success' => false, 'message' => 'Sản phẩm không hợp lệ']);
    exit;
}

removeFromCart($pdo, $product_id);

echo json_encode([
    'success' => true,
    'cart_count' => getCartCount($pdo),
    'cart_total' => getCartTotal($pdo),
]);
