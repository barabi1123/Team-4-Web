<?php
if (!isset($adminTitle)) {
    $adminTitle = 'Admin';
}
$currentAdmin = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($adminTitle) ?> — Admin — <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= assetUrl('assets/css/main.css') ?>">
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="admin-sidebar__brand"><?= e(APP_NAME) ?><br><small style="font-weight:400;font-size:12px;color:var(--color-pale-lavender);">Quản trị</small></div>
        <nav>
            <a href="<?= BASE_URL ?>/admin/" class="<?= $currentAdmin === 'index.php' ? 'active' : '' ?>">Dashboard</a>
            <a href="<?= BASE_URL ?>/admin/products.php" class="<?= $currentAdmin === 'products.php' ? 'active' : '' ?>">Sản phẩm</a>
            <a href="<?= BASE_URL ?>/admin/categories.php" class="<?= $currentAdmin === 'categories.php' ? 'active' : '' ?>">Danh mục</a>
            <a href="<?= BASE_URL ?>/admin/orders.php" class="<?= $currentAdmin === 'orders.php' ? 'active' : '' ?>">Đơn hàng</a>
            <a href="<?= BASE_URL ?>/" style="margin-top:var(--space-4);">← Về trang chủ</a>
            <a href="<?= BASE_URL ?>/logout.php" style="margin-top:var(--space-2);">Đăng xuất</a>
        </nav>
    </aside>
    <div class="admin-main">
        <div class="admin-topbar" style="display:flex;justify-content:flex-end;align-items:center;margin-bottom:var(--space-4);gap:12px;font-size:var(--font-size-label);color:var(--color-steel-gray);">
            <span><?= e($_SESSION['full_name'] ?? '') ?> (Admin)</span>
            <a href="<?= BASE_URL ?>/logout.php">Đăng xuất</a>
        </div>
        <nav class="admin-mobile-nav">
            <a href="<?= BASE_URL ?>/admin/" class="<?= $currentAdmin === 'index.php' ? 'active' : '' ?>">Dashboard</a>
            <a href="<?= BASE_URL ?>/admin/products.php" class="<?= $currentAdmin === 'products.php' ? 'active' : '' ?>">Sản phẩm</a>
            <a href="<?= BASE_URL ?>/admin/categories.php" class="<?= $currentAdmin === 'categories.php' ? 'active' : '' ?>">Danh mục</a>
            <a href="<?= BASE_URL ?>/admin/orders.php" class="<?= $currentAdmin === 'orders.php' ? 'active' : '' ?>">Đơn hàng</a>
        </nav>
