<?php

function getGuestCart(): array
{
    // Try to get from session first
    if (isset($_SESSION['guest_cart']) && is_array($_SESSION['guest_cart'])) {
        return $_SESSION['guest_cart'];
    }

    // Try to get from cookie
    if (isset($_COOKIE['guest_cart'])) {
        $cart = json_decode($_COOKIE['guest_cart'], true);
        if (is_array($cart)) {
            $_SESSION['guest_cart'] = $cart;
            return $cart;
        }
    }

    $_SESSION['guest_cart'] = [];
    return [];
}

function saveGuestCart(array $cart): void
{
    $_SESSION['guest_cart'] = $cart;
    // Save to cookie for 30 days
    setcookie('guest_cart', json_encode($cart), time() + (86400 * 30), '/');
}

function getCartCount(PDO $pdo): int
{
    $total = 0;

    if (isLoggedIn()) {
        $stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ?');
        $stmt->execute([currentUserId()]);
        return (int) $stmt->fetchColumn();
    }

    foreach (getGuestCart() as $qty) {
        $total += (int) $qty;
    }
    return $total;
}

function getCartItems(PDO $pdo): array
{
    if (isLoggedIn()) {
        $stmt = $pdo->prepare('
            SELECT ci.id AS cart_id, ci.quantity, p.*
            FROM cart_items ci
            JOIN products p ON p.id = ci.product_id
            WHERE ci.user_id = ? AND p.is_active = 1
        ');
        $stmt->execute([currentUserId()]);
        return $stmt->fetchAll();
    }

    $items = [];
    foreach (getGuestCart() as $productId => $quantity) {
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? AND is_active = 1');
        $stmt->execute([(int) $productId]);
        $product = $stmt->fetch();
        if ($product) {
            $product['cart_id'] = (int) $productId;
            $product['quantity'] = (int) $quantity;
            $items[] = $product;
        }
    }
    return $items;
}

function addToCart(PDO $pdo, int $productId, int $quantity = 1): void
{
    $quantity = max(1, $quantity);

    if (isLoggedIn()) {
        $userId = currentUserId();
        $stmt = $pdo->prepare('SELECT id, quantity FROM cart_items WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$userId, $productId]);
        $existing = $stmt->fetch();

        if ($existing) {
            $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?')
                ->execute([$existing['quantity'] + $quantity, $existing['id']]);
        } else {
            $pdo->prepare('INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)')
                ->execute([$userId, $productId, $quantity]);
        }
        return;
    }

    $cart = getGuestCart();
    $cart[$productId] = ($cart[$productId] ?? 0) + $quantity;
    saveGuestCart($cart);
}

function updateCartItem(PDO $pdo, int $productId, int $quantity): void
{
    if ($quantity < 1) {
        removeFromCart($pdo, $productId);
        return;
    }

    if (isLoggedIn()) {
        $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE user_id = ? AND product_id = ?')
            ->execute([$quantity, currentUserId(), $productId]);
        return;
    }

    $cart = getGuestCart();
    $cart[$productId] = $quantity;
    saveGuestCart($cart);
}

function removeFromCart(PDO $pdo, int $productId): void
{
    if (isLoggedIn()) {
        $pdo->prepare('DELETE FROM cart_items WHERE user_id = ? AND product_id = ?')
            ->execute([currentUserId(), $productId]);
        return;
    }

    $cart = getGuestCart();
    unset($cart[$productId]);
    saveGuestCart($cart);
}

function clearCart(PDO $pdo): void
{
    if (isLoggedIn()) {
        $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([currentUserId()]);
    }
    $_SESSION['guest_cart'] = [];
    setcookie('guest_cart', '', time() - 3600, '/');
}

function getCartTotal(PDO $pdo): float
{
    $total = 0;
    foreach (getCartItems($pdo) as $item) {
        $total += getEffectivePrice($item) * $item['quantity'];
    }
    return $total;
}
