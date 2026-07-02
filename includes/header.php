<?php
// Header chung — navigation, giỏ hàng, menu mobile (CSS checkbox, không JS).
if (!isset($pageTitle)) {
    $pageTitle = APP_NAME;
}
$cartCount = getCartCount($pdo);
$currentUri = $_SERVER['REQUEST_URI'] ?? '';
$isHome = preg_match('#/nhom4-premium/?(\?.*)?$#', $currentUri) || str_contains($currentUri, 'index.php');
$isShop = str_contains($currentUri, 'shop.php') || str_contains($currentUri, 'product.php');
$isAccount = str_contains($currentUri, 'account.php');
$categories = $pdo->query('SELECT * FROM categories ORDER BY sort_order ASC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= assetUrl('assets/css/main.css') ?>">
</head>
<body id="top">
<header>
    <nav class="top-nav">
        <div class="container top-nav__inner">
            <a href="<?= BASE_URL ?>/" class="top-nav__logo"><?= e(APP_NAME) ?></a>

            <div class="top-nav__menu">
                <a href="<?= BASE_URL ?>/" class="<?= $isHome ? 'active' : '' ?>">Trang chủ</a>
                <a href="<?= BASE_URL ?>/shop.php" class="<?= $isShop ? 'active' : '' ?>">Cửa hàng</a>
                <?php if (isLoggedIn()): ?>
                    <a href="<?= BASE_URL ?>/account.php" class="<?= $isAccount ? 'active' : '' ?>">Tài khoản</a>
                    <?php if (isAdmin()): ?>
                        <a href="<?= BASE_URL ?>/admin/">Admin</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="top-nav__actions">
                <a href="<?= BASE_URL ?>/cart.php" class="top-nav__icon" aria-label="Giỏ hàng">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    <?php if ($cartCount > 0): ?>
                        <span class="cart-badge" id="cart-badge"><?= $cartCount ?></span>
                    <?php else: ?>
                        <span class="cart-badge" id="cart-badge" style="display:none">0</span>
                    <?php endif; ?>
                </a>

                <?php if (isLoggedIn()): ?>
                    <a href="<?= BASE_URL ?>/logout.php" class="top-nav__icon" aria-label="Đăng xuất" title="Đăng xuất">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                    </a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/login.php" class="top-nav__icon" aria-label="Đăng nhập">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </a>
                <?php endif; ?>

                <div class="top-nav__menu-wrap">
                    <input type="checkbox" id="nav-toggle" class="nav-toggle" aria-hidden="true">
                    <label for="nav-toggle" class="top-nav__hamburger" aria-label="Menu">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </label>

                    <div class="mobile-nav" id="mobile-nav">
                        <a href="<?= BASE_URL ?>/" class="<?= $isHome ? 'active' : '' ?>">Trang chủ</a>
                        <a href="<?= BASE_URL ?>/shop.php" class="<?= $isShop ? 'active' : '' ?>">Cửa hàng</a>
                        <a href="<?= BASE_URL ?>/cart.php">Giỏ hàng</a>
                        <?php if (isLoggedIn()): ?>
                            <a href="<?= BASE_URL ?>/account.php" class="<?= $isAccount ? 'active' : '' ?>">Tài khoản</a>
                            <?php if (isAdmin()): ?>
                                <a href="<?= BASE_URL ?>/admin/">Admin</a>
                            <?php endif; ?>
                            <a href="<?= BASE_URL ?>/logout.php">Đăng xuất</a>
                        <?php else: ?>
                            <a href="<?= BASE_URL ?>/login.php">Đăng nhập</a>
                            <a href="<?= BASE_URL ?>/register.php">Đăng ký</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <?php if (!isset($hideCategoryBar) || !$hideCategoryBar): ?>
    <div class="category-bar">
        <div class="container">
            <div class="category-bar__scroll">
                <a href="<?= BASE_URL ?>/shop.php" class="chip <?= empty($_GET['category'] ?? '') ? 'chip--active' : '' ?>">Tất cả</a>
                <?php foreach ($categories as $cat): ?>
                    <a href="<?= BASE_URL ?>/shop.php?category=<?= e($cat['slug']) ?>"
                       class="chip <?= ($_GET['category'] ?? '') === $cat['slug'] ? 'chip--active' : '' ?>">
                        <?= e($cat['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</header>
<main>
<?php $flash = getFlash(); if ($flash): ?>
    <div class="container" style="padding-top: var(--space-4);">
        <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"><?= e($flash['message']) ?></div>
    </div>
<?php endif; ?>
