<?php
/**
 * Logic giỏ hàng — hỗ trợ cả user đăng nhập (MySQL) và khách vãng lai (session).
 * Kỹ thuật: Dual storage, JOIN query, LEFT JOIN dọn giỏ hàng lỗi thời.
 */

function normalizeGuestCart(array $cart): array
{
    $normalized = [];

    foreach ($cart as $key => $quantity) {
        $quantity = (int) $quantity;
        if ($quantity < 1) {
            continue;
        }

        [$productId, $size] = parseGuestCartKey((string) $key);
        if ($productId < 1) {
            continue;
        }

        $cartKey = guestCartKey($productId, $size);
        $normalized[$cartKey] = ($normalized[$cartKey] ?? 0) + $quantity;
    }

    return $normalized;
}

// Giỏ khách: lưu trong $_SESSION['guest_cart']
function getGuestCart(): array
{
    if (isset($_SESSION['guest_cart']) && is_array($_SESSION['guest_cart'])) {
        return normalizeGuestCart($_SESSION['guest_cart']);
    }

    $_SESSION['guest_cart'] = [];
    return [];
}

function saveGuestCart(array $cart): void
{
    $_SESSION['guest_cart'] = normalizeGuestCart($cart);
}

// Xóa sản phẩm đã ẩn/xóa khỏi giỏ (LEFT JOIN kiểm tra product còn active)
function pruneCart(PDO $pdo): void
{
    if (isLoggedIn()) {
        $pdo->prepare('
            DELETE ci FROM cart_items ci
            LEFT JOIN products p ON p.id = ci.product_id AND p.is_active = 1
            WHERE ci.user_id = ? AND p.id IS NULL
        ')->execute([currentUserId()]);

        return;
    }

    $cart = getGuestCart();
    $changed = false;

    foreach (array_keys($cart) as $key) {
        [$productId] = parseGuestCartKey((string) $key);
        $stmt = $pdo->prepare('SELECT id FROM products WHERE id = ? AND is_active = 1');
        $stmt->execute([$productId]);

        if (!$stmt->fetch()) {
            unset($cart[$key]);
            $changed = true;
        }
    }

    if ($changed) {
        saveGuestCart($cart);
    }
}

function getCartCount(PDO $pdo): int
{
    pruneCart($pdo);

    $total = 0;
    foreach (getCartItems($pdo) as $item) {
        $total += (int) $item['quantity'];
    }

    return $total;
}

// User đăng nhập: JOIN cart_items + products | Khách: đọc từ session rồi query từng SP
function getCartItems(PDO $pdo): array
{
    if (isLoggedIn()) {
        $stmt = $pdo->prepare('
            SELECT ci.id AS cart_id, ci.quantity, ci.size, p.*
            FROM cart_items ci
            JOIN products p ON p.id = ci.product_id
            WHERE ci.user_id = ? AND p.is_active = 1
        ');
        $stmt->execute([currentUserId()]);
        return $stmt->fetchAll();
    }

    $items = [];
    foreach (getGuestCart() as $key => $quantity) {
        [$productId, $size] = parseGuestCartKey((string) $key);
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? AND is_active = 1');
        $stmt->execute([$productId]);
        $product = $stmt->fetch();

        if ($product) {
            $product['cart_id'] = guestCartKey($productId, $size);
            $product['size'] = $size;
            $product['quantity'] = (int) $quantity;
            $items[] = $product;
        }
    }

    return $items;
}

// Upsert: nếu SP+size đã có thì cộng dồn số lượng, chưa có thì INSERT
function addToCart(PDO $pdo, int $productId, int $quantity = 1, string $size = ''): void
{
    $quantity = max(1, $quantity);
    $size = normalizeCartSize($size);

    if (isLoggedIn()) {
        $userId = currentUserId();
        $stmt = $pdo->prepare('SELECT id, quantity FROM cart_items WHERE user_id = ? AND product_id = ? AND size = ?');
        $stmt->execute([$userId, $productId, $size]);
        $existing = $stmt->fetch();

        if ($existing) {
            $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?')
                ->execute([$existing['quantity'] + $quantity, $existing['id']]);
        } else {
            $pdo->prepare('INSERT INTO cart_items (user_id, product_id, size, quantity) VALUES (?, ?, ?, ?)')
                ->execute([$userId, $productId, $size, $quantity]);
        }

        return;
    }

    $cart = getGuestCart();
    $cartKey = guestCartKey($productId, $size);
    $cart[$cartKey] = ($cart[$cartKey] ?? 0) + $quantity;
    saveGuestCart($cart);
}

function updateCartItem(PDO $pdo, int $productId, int $quantity, string $size = ''): void
{
    $size = normalizeCartSize($size);

    if ($quantity < 1) {
        removeFromCart($pdo, $productId, $size);
        return;
    }

    if (isLoggedIn()) {
        $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE user_id = ? AND product_id = ? AND size = ?')
            ->execute([$quantity, currentUserId(), $productId, $size]);
        return;
    }

    $cart = getGuestCart();
    $cartKey = guestCartKey($productId, $size);
    $cart[$cartKey] = $quantity;
    saveGuestCart($cart);
}

function removeFromCart(PDO $pdo, int $productId, string $size = ''): void
{
    $size = normalizeCartSize($size);

    if (isLoggedIn()) {
        $pdo->prepare('DELETE FROM cart_items WHERE user_id = ? AND product_id = ? AND size = ?')
            ->execute([currentUserId(), $productId, $size]);
        return;
    }

    $cart = getGuestCart();
    unset($cart[guestCartKey($productId, $size)]);
    saveGuestCart($cart);
}

function clearCart(PDO $pdo): void
{
    if (isLoggedIn()) {
        $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([currentUserId()]);
    }

    $_SESSION['guest_cart'] = [];
}

function getCartItemQuantity(PDO $pdo, int $productId, string $size = ''): int
{
    $size = normalizeCartSize($size);

    if (isLoggedIn()) {
        $stmt = $pdo->prepare('SELECT quantity FROM cart_items WHERE user_id = ? AND product_id = ? AND size = ?');
        $stmt->execute([currentUserId(), $productId, $size]);
        return (int) ($stmt->fetchColumn() ?: 0);
    }

    $cart = getGuestCart();
    return (int) ($cart[guestCartKey($productId, $size)] ?? 0);
}

function getCartTotal(PDO $pdo): float
{
    $total = 0;
    foreach (getCartItems($pdo) as $item) {
        $total += getEffectivePrice($item) * $item['quantity'];
    }

    return $total;
}

function getShippingFee(float $subtotal): float
{
    return $subtotal >= FREE_SHIPPING_MINIMUM ? 0.0 : (float) SHIPPING_FEE;
}

function getGrandTotal(float $subtotal): float
{
    return $subtotal + getShippingFee($subtotal);
}

function formatShippingFeeLabel(float $subtotal): string
{
    $fee = getShippingFee($subtotal);
    return $fee === 0.0 ? 'Miễn phí' : formatPrice($fee);
}

function cartTotalsPayload(PDO $pdo): array
{
    $subtotal = getCartTotal($pdo);
    $shippingFee = getShippingFee($subtotal);

    return [
        'cart_total' => $subtotal,
        'shipping_fee' => $shippingFee,
        'grand_total' => $subtotal + $shippingFee,
        'shipping_label' => formatShippingFeeLabel($subtotal),
    ];
}
