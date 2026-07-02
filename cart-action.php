<?php

/**

 * Xử lý thao tác giỏ hàng qua form POST (không dùng AJAX/JSON).

 * Kỹ thuật: Post/Redirect/Get, CSRF, flash message, validation server-side.

 */

require_once __DIR__ . '/config/app.php';



// Chỉ chấp nhận POST — GET sẽ bị chuyển về trang giỏ

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    redirect('/cart.php');

}



$redirect = safeRedirectPath($_POST['redirect'] ?? '/cart.php');



// Kiểm tra token CSRF chống giả mạo form từ site khác

if (!verifyCsrf($_POST['csrf_token'] ?? '')) {

    setFlash('error', 'Phiên không hợp lệ.');

    redirect($redirect);

}



$action = $_POST['action'] ?? '';

$productId = (int) ($_POST['product_id'] ?? 0);

$quantity = (int) ($_POST['quantity'] ?? 1);

$size = normalizeCartSize($_POST['size'] ?? null);



if (!$productId) {

    setFlash('error', 'Sản phẩm không hợp lệ.');

    redirect($redirect);

}



// Xóa không cần kiểm tra SP còn active (cho phép xóa SP đã ẩn khỏi giỏ)

if ($action === 'remove') {

    removeFromCart($pdo, $productId, $size);

    setFlash('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');

    redirect('/cart.php');

}



// Prepared statement: truy vấn an toàn với tham số ?

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? AND is_active = 1');

$stmt->execute([$productId]);

$product = $stmt->fetch();



if (!$product) {

    setFlash('error', 'Sản phẩm không tồn tại.');

    redirect($redirect);

}



if (productHasSizes($product) && $size === '') {

    setFlash('error', 'Vui lòng chọn size.');

    redirect($redirect);

}



if (!validateProductSize($product, $size)) {

    setFlash('error', 'Size không hợp lệ.');

    redirect($redirect);

}



if ($action === 'add') {

    $quantity = max(1, $quantity);

    $currentQty = getCartItemQuantity($pdo, $productId, $size);



    // Kiểm tra tồn kho trước khi thêm

    if ($currentQty + $quantity > (int) $product['stock']) {

        setFlash('error', 'Không đủ hàng trong kho.');

        redirect($redirect);

    }



    addToCart($pdo, $productId, $quantity, $size);

    setFlash('success', 'Đã thêm vào giỏ hàng.');

    redirect($redirect);

}



if ($action === 'update') {

    if ($quantity < 1) {

        removeFromCart($pdo, $productId, $size);

        setFlash('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');

        redirect('/cart.php');

    }



    if ($quantity > (int) $product['stock']) {

        setFlash('error', 'Không đủ hàng trong kho.');

        redirect('/cart.php');

    }



    updateCartItem($pdo, $productId, $quantity, $size);

    setFlash('success', 'Đã cập nhật giỏ hàng.');

    redirect('/cart.php');

}



setFlash('error', 'Thao tác không hợp lệ.');

redirect($redirect);


