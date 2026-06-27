<?php

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = preg_replace('/[^\p{L}\p{N}\s-]/u', '', $text);
    $text = preg_replace('/[\s-]+/u', '-', $text);
    return trim($text, '-');
}

function formatPrice(float $amount): string
{
    return number_format($amount, 0, ',', '.') . 'đ';
}

function getEffectivePrice(array $product): float
{
    $sale = $product['sale_price'] ?? null;
    if ($sale !== null && $sale > 0 && $sale < $product['price']) {
        return (float) $sale;
    }
    return (float) $product['price'];
}

function hasDiscount(array $product): bool
{
    $sale = $product['sale_price'] ?? null;
    return $sale !== null && $sale > 0 && $sale < $product['price'];
}

function discountPercent(array $product): int
{
    if (!hasDiscount($product)) {
        return 0;
    }
    return (int) round((1 - $product['sale_price'] / $product['price']) * 100);
}

function assetUrl(string $path): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(?string $token): bool
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token ?? '');
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function orderStatusLabel(string $status): string
{
    $labels = [
        'pending' => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'shipping' => 'Đang giao',
        'done' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
    ];
    return $labels[$status] ?? $status;
}

function productImageUrl(?string $image): string
{
    if ($image && file_exists(BASE_PATH . '/' . $image)) {
        return assetUrl($image);
    }
    return assetUrl('assets/images/placeholder.svg');
}
