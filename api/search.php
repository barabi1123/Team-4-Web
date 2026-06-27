<?php
require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json');

$q = trim($_GET['q'] ?? '');
if (strlen($q) < 2) {
    echo json_encode(['results' => []]);
    exit;
}

$stmt = $pdo->prepare('
    SELECT id, name, slug, price, sale_price, image
    FROM products
    WHERE is_active = 1 AND name LIKE ?
    ORDER BY name ASC
    LIMIT 8
');
$stmt->execute(['%' . $q . '%']);
$results = $stmt->fetchAll();

foreach ($results as &$item) {
    $item['url'] = BASE_URL . '/product.php?slug=' . urlencode($item['slug']);
    $item['price_formatted'] = formatPrice(getEffectivePrice($item));
    $item['image'] = productImageUrl($item['image']);
}
unset($item);

echo json_encode(['results' => $results]);
