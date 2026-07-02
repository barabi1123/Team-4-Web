<?php
//Trang cửa hàng — lọc theo danh mục, tìm kiếm, phân trang.
require_once __DIR__ . '/config/app.php';

require_once __DIR__ . '/includes/product-card.php';

$pageTitle = 'Cửa hàng';
$categorySlug = $_GET['category'] ?? '';
$search = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

$where = ['p.is_active = 1'];
$params = [];

if ($categorySlug) {
    $where[] = 'c.slug = ?';
    $params[] = $categorySlug;
}

if ($search) {
    $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

$whereClause = implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id WHERE {$whereClause}");
$countStmt->execute($params);
$totalProducts = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalProducts / $perPage));

$stmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name, c.slug AS category_slug
    FROM products p
    JOIN categories c ON c.id = p.category_id
    WHERE {$whereClause}
    ORDER BY p.created_at DESC
    LIMIT {$perPage} OFFSET {$offset}
");
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query('SELECT * FROM categories ORDER BY sort_order ASC')->fetchAll();
$hideCategoryBar = true;

include __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="shop-header flex-between">
            <div>
                <h1 class="h2">Cửa hàng</h1>
                <p class="text-muted"><?= $totalProducts ?> sản phẩm</p>
            </div>
            <form action="<?= BASE_URL ?>/shop.php" method="GET" class="search-input-wrap">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="search" name="q" class="search-input" placeholder="Tìm sản phẩm..." value="<?= e($search) ?>">
                <?php if ($categorySlug): ?>
                    <input type="hidden" name="category" value="<?= e($categorySlug) ?>">
                <?php endif; ?>
            </form>
        </div>

        <div class="shop-filters">
            <a href="<?= BASE_URL ?>/shop.php<?= $search ? '?q=' . urlencode($search) : '' ?>"
               class="chip <?= !$categorySlug ? 'chip--active' : '' ?>">Tất cả</a>
            <?php foreach ($categories as $cat): ?>
                <a href="<?= BASE_URL ?>/shop.php?category=<?= e($cat['slug']) ?><?= $search ? '&q=' . urlencode($search) : '' ?>"
                   class="chip <?= $categorySlug === $cat['slug'] ? 'chip--active' : '' ?>">
                    <?= e($cat['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($products)): ?>
            <div class="cart-empty">
                <p>Không tìm thấy sản phẩm nào.</p>
                <a href="<?= BASE_URL ?>/shop.php" class="btn btn-primary">Xem tất cả</a>
            </div>
        <?php else: ?>
            <div class="grid grid--products">
                <?php foreach ($products as $product): ?>
                    <?php renderProductCard($product); ?>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="pagination" aria-label="Phân trang">
                    <?php if ($page > 1): ?>
                        <a href="?<?= http_build_query(array_filter(['category' => $categorySlug ?: null, 'q' => $search ?: null, 'page' => $page - 1])) ?>">‹</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i === $page): ?>
                            <span class="current"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?<?= http_build_query(array_filter(['category' => $categorySlug ?: null, 'q' => $search ?: null, 'page' => $i])) ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="?<?= http_build_query(array_filter(['category' => $categorySlug ?: null, 'q' => $search ?: null, 'page' => $page + 1])) ?>">›</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
