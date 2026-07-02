<?php
// Xác thực người dùng & phân quyền.

function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

function refreshSessionUser(PDO $pdo): void
{
    if (!isLoggedIn()) {
        return;
    }

    $stmt = $pdo->prepare('SELECT id, role, full_name, email FROM users WHERE id = ?');
    $stmt->execute([currentUserId()]);
    $user = $stmt->fetch();

    if (!$user) {
        logoutUser();
        return;
    }

    $_SESSION['role'] = $user['role'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
}

function isAdmin(): bool
{
    return isLoggedIn() && ($_SESSION['role'] ?? '') === 'admin';
}

function currentUserId(): ?int
{
    return isLoggedIn() ? (int) $_SESSION['user_id'] : null;
}

// Middleware: chặn truy cập nếu chưa đăng nhập, lưu URL để quay lại sau login
function requireLogin(): void
{
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? BASE_URL . '/';
        redirect('/login.php');
    }
}

// Middleware: chỉ admin mới vào được trang quản trị
function requireAdmin(): void
{
    global $pdo;

    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? BASE_URL . '/admin/';
        redirect('/login.php');
    }

    refreshSessionUser($pdo);

    if (!isAdmin()) {
        setFlash('error', 'Bạn không có quyền truy cập trang quản trị.');
        redirect('/');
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

// Gộp giỏ hàng cảu khách vào bảng cart_items (user đã đăng nhập) sau login/register
function mergeGuestCartToUser(PDO $pdo, int $userId): void
{
    if (empty($_SESSION['guest_cart']) || !is_array($_SESSION['guest_cart'])) {
        return;
    }

    foreach ($_SESSION['guest_cart'] as $key => $quantity) {
        [$productId, $size] = parseGuestCartKey((string) $key);
        $quantity = (int) $quantity;
        if ($productId < 1 || $quantity < 1) {
            continue;
        }

        $stmt = $pdo->prepare('SELECT id, quantity FROM cart_items WHERE user_id = ? AND product_id = ? AND size = ?');
        $stmt->execute([$userId, $productId, $size]);
        $existing = $stmt->fetch();

        if ($existing) {
            $newQty = $existing['quantity'] + $quantity;
            $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?')->execute([$newQty, $existing['id']]);
        } else {
            $pdo->prepare('INSERT INTO cart_items (user_id, product_id, size, quantity) VALUES (?, ?, ?, ?)')
                ->execute([$userId, $productId, $size, $quantity]);
        }
    }

    unset($_SESSION['guest_cart']);
}
