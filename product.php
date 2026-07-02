<?php
/**
 * Chi tiết sản phẩm — truy vấn theo slug URL.
 * Kỹ thuật: Prepared statement, form POST thêm giỏ, HTTP 404 khi không tìm thấy.
 */
require_once __DIR__ . '/config/app.php';

$slug = $_GET['slug'] ?? '';
if (!$slug) {
    redirect('/shop.php');
}

$stmt = $pdo->prepare('
    SELECT p.*, c.name AS category_name, c.slug AS category_slug
    FROM products p
    JOIN categories c ON c.id = p.category_id
    WHERE p.slug = ? AND p.is_active = 1
');
$stmt->execute([$slug]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Không tìm thấy';
    include __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container cart-empty"><h1 class="h2">Sản phẩm không tồn tại</h1><p class="text-muted">Sản phẩm có thể đã bị gỡ hoặc đường dẫn không đúng.</p><a href="' . BASE_URL . '/shop.php" class="btn btn-primary">Quay lại cửa hàng</a></div></section>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $product['name'];
$hasSale = hasDiscount($product);
$inStock = $product['stock'] > 0;
$productSizes = parseProductSizes($product['sizes'] ?? '');
$hasSizes = !empty($productSizes);

include __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?= BASE_URL ?>/">Trang chủ</a>
            <span class="breadcrumb__sep">/</span>
            <a href="<?= BASE_URL ?>/shop.php">Cửa hàng</a>
            <span class="breadcrumb__sep">/</span>
            <a href="<?= BASE_URL ?>/shop.php?category=<?= e($product['category_slug']) ?>"><?= e($product['category_name']) ?></a>
            <span class="breadcrumb__sep">/</span>
            <span class="breadcrumb__current"><?= e($product['name']) ?></span>
        </nav>

        <div class="product-detail">
            <div class="product-detail__image">
                <img src="<?= e(productImageUrl($product['image'])) ?>" alt="<?= e($product['name']) ?>">
            </div>
            <div class="product-detail__info">
                <?php if ($hasSale): ?>
                    <span class="badge badge-sale" style="margin-bottom: var(--space-3);">Giảm <?= discountPercent($product) ?>%</span>
                <?php endif; ?>
                <h1 class="product-detail__name"><?= e($product['name']) ?></h1>
                <div class="product-detail__price">
                    <?php if ($hasSale): ?>
                        <span class="product-detail__price--old"><?= formatPrice((float) $product['price']) ?></span>
                    <?php endif; ?>
                    <?= formatPrice(getEffectivePrice($product)) ?>
                </div>
                <p class="product-detail__desc"><?= nl2br(e($product['description'])) ?></p>
                <p class="product-detail__stock <?= $inStock ? 'product-detail__stock--in' : 'product-detail__stock--out' ?>">
                    <?= $inStock ? 'Còn hàng (' . (int) $product['stock'] . ' sản phẩm)' : 'Hết hàng' ?>
                </p>

                <?php if ($inStock): ?>
                <?php if ($hasSizes): ?>
                <div class="product-detail__sizes">
                    <span class="form-label">Chọn size</span>
                    <div class="size-options" id="size-options">
                        <?php foreach ($productSizes as $index => $sizeOption): ?>
                            <?php $isWideSize = mb_strlen($sizeOption) > 3; ?>
                            <label class="size-option">
                                <input type="radio" name="size" form="add-to-cart-form" value="<?= e($sizeOption) ?>" <?= $index === 0 ? 'checked' : '' ?>>
                                <span class="<?= $isWideSize ? 'size-option--wide' : '' ?>"><?= e($sizeOption) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                <form method="POST" action="<?= BASE_URL ?>/cart-action.php" class="product-detail__actions" id="add-to-cart-form">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                    <input type="hidden" name="redirect" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                    <?php if (!$hasSizes): ?>
                        <input type="hidden" name="size" value="">
                    <?php endif; ?>
                    <div class="qty-control">
                        <input type="number" name="quantity" value="1" min="1" max="<?= (int) $product['stock'] ?>" aria-label="Số lượng" class="cart-qty-input">
                    </div>
                    <button type="submit" class="btn btn-primary">Thêm vào giỏ</button>
                </form>
                <?php else: ?>
                    <button type="button" class="btn btn-primary" disabled>Hết hàng</button>
                <?php endif; ?>

                <div style="margin-top: var(--space-5);">
                    <span class="badge badge-info">Freeship đơn từ 500.000đ</span>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
