<?php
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
                <div class="product-detail__actions">
                    <div class="qty-control">
                        <button type="button" id="qty-minus" aria-label="Giảm">−</button>
                        <input type="number" id="qty-input" value="1" min="1" max="<?= (int) $product['stock'] ?>" aria-label="Số lượng">
                        <button type="button" id="qty-plus" aria-label="Tăng">+</button>
                    </div>
                    <button type="button" class="btn btn-primary" id="add-to-cart"
                            data-product-id="<?= (int) $product['id'] ?>">
                        Thêm vào giỏ
                    </button>
                </div>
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

<?php if ($inStock): ?>
<script>
document.getElementById('qty-minus')?.addEventListener('click', () => {
    const input = document.getElementById('qty-input');
    input.value = Math.max(1, parseInt(input.value) - 1);
});
document.getElementById('qty-plus')?.addEventListener('click', () => {
    const input = document.getElementById('qty-input');
    input.value = Math.min(<?= (int) $product['stock'] ?>, parseInt(input.value) + 1);
});
document.getElementById('add-to-cart')?.addEventListener('click', () => {
    const qty = parseInt(document.getElementById('qty-input').value) || 1;
    addToCart(<?= (int) $product['id'] ?>, qty);
});
</script>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
