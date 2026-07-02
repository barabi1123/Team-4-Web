<?php
// Component tái sử dụng: thẻ sản phẩm trên trang chủ / cửa hàng.

function renderProductCard(array $product): void

{
    $url = BASE_URL . '/product.php?slug=' . urlencode($product['slug']);
    $img = productImageUrl($product['image']);
    $hasSale = hasDiscount($product);
    ?>
    <article class="product-card">
        <a href="<?= e($url) ?>" class="product-card__link">
            <div class="product-card__image">
                <?php if ($hasSale): ?>
                    <span class="product-card__badge badge badge-sale">-<?= discountPercent($product) ?>%</span>
                <?php endif; ?>
                <img src="<?= e($img) ?>" alt="<?= e($product['name']) ?>" loading="lazy">
            </div>
            <div class="product-card__body">
                <h3 class="product-card__title"><?= e($product['name']) ?></h3>
                <div class="product-card__price">
                    <?php if ($hasSale): ?>
                        <span class="product-card__price--old"><?= formatPrice((float) $product['price']) ?></span>
                    <?php endif; ?>
                    <?= formatPrice(getEffectivePrice($product)) ?>
                </div>
            </div>
        </a>
    </article>
    <?php
}
