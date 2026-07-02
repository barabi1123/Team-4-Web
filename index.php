<?php
/**
 * Trang chủ — hiển thị banner và sản phẩm nổi bật.
 * Kỹ thuật: SQL JOIN lấy SP kèm tên danh mục, LIMIT phân trang đơn giản.
 */
require_once __DIR__ . '/config/app.php';

require_once __DIR__ . '/includes/product-card.php';

$pageTitle = 'Trang chủ';

$featuredProducts = $pdo->query('
    SELECT p.*, c.name AS category_name
    FROM products p
    JOIN categories c ON c.id = p.category_id
    WHERE p.is_active = 1
    ORDER BY p.created_at DESC
    LIMIT 8
')->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="hero__media">
        <img
            src="<?= assetUrl('assets/images/banner.jpg') ?>"
            alt="Bộ sưu tập thời trang premium"
            class="hero__image"
            loading="eager"
        >
        <span class="hero__tag hero__tag--cover">Happy Week</span>
    </div>

    <div class="container hero__inner">
        <div class="hero__content">
            <h1 class="hero__title">Giảm đến <span>50%</span> — Bộ sưu tập mùa mới</h1>
            <p class="hero__desc">Khám phá thời trang premium với thiết kế hiện đại, chất liệu cao cấp. Ưu đãi có hạn — đừng bỏ lỡ!</p>
            <div class="hero__actions">
                <a href="<?= BASE_URL ?>/shop.php" class="btn btn-primary">Mua ngay</a>
                <a href="<?= BASE_URL ?>/shop.php?category=bo-suu-tap-moi" class="btn btn-outline btn-outline--light">Bộ sưu tập mới</a>
            </div>
        </div>
    </div>
</section>

<section class="section section--promo">
    <div class="container">
        <h2 class="section-title h2">Ưu đãi đặc biệt</h2>
        <div class="grid grid--vouchers">
            <div class="voucher-card">
                <div class="voucher-card__title">Freeship toàn quốc</div>
                <p class="voucher-card__desc">Miễn phí vận chuyển cho đơn từ 500.000đ</p>
                <div class="voucher-card__expiry">HSD: 31/12/2026</div>
                <a href="<?= BASE_URL ?>/shop.php" class="btn btn-primary">Mua sắm</a>
            </div>
            <div class="voucher-card">
                <div class="voucher-card__title">Giảm 15% đơn đầu</div>
                <p class="voucher-card__desc">Áp dụng cho khách hàng mới đăng ký tài khoản</p>
                <div class="voucher-card__expiry">HSD: 30/06/2026</div>
                <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary">Đăng ký ngay</a>
            </div>
            <div class="voucher-card">
                <div class="voucher-card__title">Chỉ bán tại Online</div>
                <p class="voucher-card__desc">Nhiều sản phẩm độc quyền với giá ưu đãi chỉ có trên web</p>
                <div class="voucher-card__expiry">Cập nhật hàng tuần</div>
                <a href="<?= BASE_URL ?>/shop.php" class="btn btn-primary">Khám phá</a>
            </div>
        </div>
    </div>
</section>

<section class="section" style="background: var(--color-light-gray);">
    <div class="container">
        <div class="flex-between">
            <h2 class="section-title h2" style="margin-bottom:0">Sản phẩm nổi bật</h2>
            <a href="<?= BASE_URL ?>/shop.php" class="btn btn-ghost">Xem tất cả →</a>
        </div>
        <div class="grid grid--products" style="margin-top: var(--space-6);">
            <?php foreach ($featuredProducts as $product): ?>
                <?php renderProductCard($product); ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
