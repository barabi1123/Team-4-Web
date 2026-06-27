<?php
require_once __DIR__ . '/../config/app.php';
requireAdmin();

$adminTitle = 'Sản phẩm';
$message = '';
$error = '';

function handleProductUpload(): ?string
{
    if (empty($_FILES['image']['name'])) {
        return null;
    }

    $file = $_FILES['image'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, $allowed, true) || $file['size'] > 2 * 1024 * 1024) {
        return false;
    }

    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        default => 'jpg',
    };

    $filename = 'product_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = BASE_PATH . '/assets/images/products/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return 'assets/images/products/' . $filename;
    }

    return false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Phiên không hợp lệ.';
    } elseif (isset($_POST['delete_id'])) {
        $id = (int) $_POST['delete_id'];
        $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = ?')->execute([$id]);
        $message = 'Đã ẩn sản phẩm.';
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $price = (float) ($_POST['price'] ?? 0);
        $salePrice = $_POST['sale_price'] !== '' ? (float) $_POST['sale_price'] : null;
        $stock = (int) ($_POST['stock'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if (!$name || !$categoryId || $price <= 0) {
            $error = 'Vui lòng điền đầy đủ thông tin bắt buộc.';
        } else {
            $slug = slugify($name);
            $upload = handleProductUpload();

            if ($upload === false) {
                $error = 'Ảnh không hợp lệ (jpg/png/webp, tối đa 2MB).';
            } else {
                if ($id) {
                    $existing = $pdo->prepare('SELECT image FROM products WHERE id = ?');
                    $existing->execute([$id]);
                    $oldImage = $existing->fetchColumn();
                    $image = $upload ?? $oldImage;

                    $pdo->prepare('
                        UPDATE products SET category_id=?, name=?, slug=?, description=?, price=?, sale_price=?, stock=?, image=?, is_active=?
                        WHERE id=?
                    ')->execute([$categoryId, $name, $slug, $description, $price, $salePrice, $stock, $image, $isActive, $id]);
                    $message = 'Đã cập nhật sản phẩm.';
                } else {
                    $image = $upload ?? 'assets/images/placeholder.svg';
                    $pdo->prepare('
                        INSERT INTO products (category_id, name, slug, description, price, sale_price, stock, image, is_active)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ')->execute([$categoryId, $name, $slug, $description, $price, $salePrice, $stock, $image, $isActive]);
                    $message = 'Đã thêm sản phẩm.';
                }
            }
        }
    }
}

$categories = $pdo->query('SELECT * FROM categories ORDER BY sort_order ASC')->fetchAll();
$products = $pdo->query('
    SELECT p.*, c.name AS category_name
    FROM products p
    JOIN categories c ON c.id = p.category_id
    ORDER BY p.created_at DESC
')->fetchAll();

$editId = (int) ($_GET['edit'] ?? 0);
$editProduct = null;
if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$editId]);
    $editProduct = $stmt->fetch();
}

include __DIR__ . '/includes/admin-header.php';
?>

<h1 class="h2" style="margin-bottom: var(--space-6);">Quản lý sản phẩm</h1>

<?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<div class="admin-card">
    <h2><?= $editProduct ? 'Sửa sản phẩm' : 'Thêm sản phẩm' ?></h2>
    <form method="POST" enctype="multipart/form-data">
        <?= csrfField() ?>
        <?php if ($editProduct): ?>
            <input type="hidden" name="id" value="<?= (int) $editProduct['id'] ?>">
        <?php endif; ?>
        <div class="admin-form-grid">
            <div class="form-group">
                <label class="form-label">Tên sản phẩm *</label>
                <input type="text" name="name" class="form-input" required value="<?= e($editProduct['name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Danh mục *</label>
                <select name="category_id" class="form-input" required>
                    <option value="">-- Chọn --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= ($editProduct['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Giá gốc *</label>
                <input type="number" name="price" class="form-input" required min="0" step="1000" value="<?= e($editProduct['price'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Giá sale</label>
                <input type="number" name="sale_price" class="form-input" min="0" step="1000" value="<?= e($editProduct['sale_price'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Tồn kho</label>
                <input type="number" name="stock" class="form-input" min="0" value="<?= (int) ($editProduct['stock'] ?? 0) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Ảnh sản phẩm</label>
                <input type="file" name="image" class="form-input" accept="image/jpeg,image/png,image/webp" style="padding:8px;">
            </div>
            <div class="form-group full-width">
                <label class="form-label">Mô tả</label>
                <textarea name="description" class="form-input" rows="4" style="height:auto;padding:12px;"><?= e($editProduct['description'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="is_active" value="1" <?= ($editProduct['is_active'] ?? 1) ? 'checked' : '' ?>>
                    Hiển thị sản phẩm
                </label>
            </div>
        </div>
        <button type="submit" class="btn btn-primary"><?= $editProduct ? 'Cập nhật' : 'Thêm mới' ?></button>
        <?php if ($editProduct): ?>
            <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-outline">Hủy</a>
        <?php endif; ?>
    </form>
</div>

<div class="admin-card">
    <h2>Danh sách sản phẩm (<?= count($products) ?>)</h2>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Ảnh</th>
                    <th>Tên</th>
                    <th>Danh mục</th>
                    <th>Giá</th>
                    <th>Kho</th>
                    <th>TT</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td><img src="<?= e(productImageUrl($p['image'])) ?>" class="table__img" alt=""></td>
                        <td><?= e($p['name']) ?></td>
                        <td><?= e($p['category_name']) ?></td>
                        <td><?= formatPrice(getEffectivePrice($p)) ?></td>
                        <td><?= (int) $p['stock'] ?></td>
                        <td><?= $p['is_active'] ? '✓' : '✕' ?></td>
                        <td>
                            <a href="?edit=<?= (int) $p['id'] ?>" class="btn btn-ghost">Sửa</a>
                            <?php if ($p['is_active']): ?>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Ẩn sản phẩm này?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="delete_id" value="<?= (int) $p['id'] ?>">
                                <button type="submit" class="btn btn-ghost text-error">Ẩn</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
