<?php

function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

function isAdmin(): bool
{
    return isLoggedIn() && ($_SESSION['role'] ?? '') === 'admin';
}

function currentUserId(): ?int
{
    return isLoggedIn() ? (int) $_SESSION['user_id'] : null;
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? BASE_URL . '/';
        redirect('/login.php');
    }
}

function requireAdmin(): void
{
    if (!isAdmin()) {
        redirect('/login.php');
    }
}

function loginUser(array $user): void
{
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
}

function logoutUser(): void
{
    unset($_SESSION['user_id'], $_SESSION['role'], $_SESSION['full_name'], $_SESSION['email']);
}

function mergeGuestCartToUser(PDO $pdo, int $userId): void
{
    if (empty($_SESSION['guest_cart']) || !is_array($_SESSION['guest_cart'])) {
        return;
    }

    foreach ($_SESSION['guest_cart'] as $productId => $quantity) {
        $productId = (int) $productId;
        $quantity = (int) $quantity;
        if ($quantity < 1) {
            continue;
        }

        $stmt = $pdo->prepare('SELECT id, quantity FROM cart_items WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$userId, $productId]);
        $existing = $stmt->fetch();

        if ($existing) {
            $newQty = $existing['quantity'] + $quantity;
            $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?')->execute([$newQty, $existing['id']]);
        } else {
            $pdo->prepare('INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)')
                ->execute([$userId, $productId, $quantity]);
        }
    }

    unset($_SESSION['guest_cart']);
}
