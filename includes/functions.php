<?php
/**
 * Hàm tiện ích dùng chung toàn site.
 * Kỹ thuật: XSS escape, slug, CSRF, flash message, xử lý giá/size sản phẩm.
 */

// Chống XSS: escape ký tự đặc biệt trước khi in ra HTML
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// Chuyển tên tiếng Việt thành slug URL (vd: "Áo Thun" → "ao-thun")
function slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = preg_replace('/[^\p{L}\p{N}\s-]/u', '', $text);
    $text = preg_replace('/[\s-]+/u', '-', $text);
    return trim($text, '-');
}

// Tạo slug duy nhất — nếu trùng thì thêm hậu tố -2, -3...
function uniqueProductSlug(PDO $pdo, string $name, ?int $excludeId = null): string
{
    $base = slugify($name) ?: 'san-pham';
    $slug = $base;
    $suffix = 2;

    while (true) {
        $sql = 'SELECT id FROM products WHERE slug = ?';
        $params = [$slug];
        if ($excludeId) {
            $sql .= ' AND id != ?';
            $params[] = $excludeId;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $base . '-' . $suffix;
        $suffix++;
    }
}

function formatPrice(float $amount): string
{
    return number_format($amount, 0, ',', '.') . 'đ';
}

// Lấy giá bán thực tế (ưu tiên giá sale nếu hợp lệ)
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

// Chuyển hướng HTTP (Post/Redirect/Get pattern)
function redirect(string $path): void
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

// Kiểm tra URL redirect an toàn — chỉ cho phép đường dẫn nội bộ site
function safeRedirectPath(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '/cart.php';
    }

    if (str_starts_with($url, BASE_URL)) {
        $path = substr($url, strlen(BASE_URL));
        return $path !== '' ? $path : '/';
    }

    if (str_starts_with($url, '/')) {
        return $url;
    }

    return '/cart.php';
}

// Bảo mật CSRF (Cross-Site Request Forgery)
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

// Flash message: thông báo 1 lần sau redirect
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function orderCustomerName(array $order): string
{
    if (!empty($order['full_name'])) {
        return $order['full_name'];
    }

    return ($order['shipping_name'] ?? 'Khách') . ' (Khách vãng lai)';
}

function orderCustomerEmail(array $order): string
{
    return $order['email'] ?? '—';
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

// Size sản phẩm & giỏ hàng
function normalizeCartSize(?string $size): string
{
    return trim((string) ($size ?? ''));
}

function parseProductSizes(?string $sizes): array
{
    if ($sizes === null || $sizes === '') {
        return [];
    }

    $parts = preg_split('/[,;|]+/', $sizes);
    $result = [];

    foreach ($parts as $part) {
        $part = trim($part);
        if ($part !== '') {
            $result[] = $part;
        }
    }

    return array_values(array_unique($result));
}

function formatProductSizesInput(string $input): string
{
    return implode(', ', parseProductSizes($input));
}

function availableProductSizes(): array
{
    return ['XS', 'S', 'M', 'L', 'XL', 'XXL', '2XL', '3XL', 'Free size'];
}

function formatProductSizesFromSelection(array $selected): string
{
    $result = [];

    foreach (availableProductSizes() as $size) {
        if (in_array($size, $selected, true)) {
            $result[] = $size;
        }
    }

    return implode(', ', $result);
}

function productHasSizes(array $product): bool
{
    return !empty(parseProductSizes($product['sizes'] ?? ''));
}

function validateProductSize(array $product, string $size): bool
{
    $sizes = parseProductSizes($product['sizes'] ?? '');
    if (empty($sizes)) {
        return $size === '';
    }

    return in_array($size, $sizes, true);
}

// Khóa giỏ khách: productId|size (mảng session)
function guestCartKey(int $productId, string $size): string
{
    return $productId . '|' . normalizeCartSize($size);
}

function parseGuestCartKey(string $key): array
{
    if (str_contains($key, '|')) {
        [$productId, $size] = explode('|', $key, 2);
        return [(int) $productId, normalizeCartSize($size)];
    }

    return [(int) $key, ''];
}

function formatSizeLabel(string $size): string
{
    return $size === '' ? '—' : $size;
}
