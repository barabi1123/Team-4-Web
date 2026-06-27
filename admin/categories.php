<?php
require_once __DIR__ . '/../config/app.php';
requireAdmin();

$adminTitle = 'Danh mục';
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Phiên không hợp lệ.';
    } elseif (isset($_POST['delete_id'])) {
        $id = (int) $_POST['delete_id'];
        $check = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
        $check->execute([$id]);
        if ($check->fetchColumn() > 0) {
            $error = 'Không thể xóa danh mục đang có sản phẩm.';
        } else {
            $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
            $message = 'Đã xóa danh mục.';
        }
    } else {
        $name = trim($_POST['name'] ?? '');
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);
        $id = (int) ($_POST['id'] ?? 0);

        if (!$name) {
            $error = 'Tên danh mục không được để trống.';
        } else {
            $slug = slugify($name);
            if ($id) {
                $pdo->prepare('UPDATE categories SET name = ?, slug = ?, sort_order = ? WHERE id = ?')
                    ->execute([$name, $slug, $sortOrder, $id]);
                $message = 'Đã cập nhật danh mục.';
            } else {
                $pdo->prepare('INSERT INTO categories (name, slug, sort_order) VALUES (?, ?, ?)')
                    ->execute([$name, $slug, $sortOrder]);
                $message = 'Đã thêm danh mục.';
            }
        }
    }
}

$categories = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count FROM categories c ORDER BY sort_order ASC')->fetchAll();
$editId = (int) ($_GET['edit'] ?? 0);
$editCat = null;
if ($editId) {
    foreach ($categories as $c) {
        if ((int) $c['id'] === $editId) {
            $editCat = $c;
            break;
        }
    }
}

include __DIR__ . '/includes/admin-header.php';
?>

<h1 class="h2" style="margin-bottom: var(--space-6);">Quản lý danh mục</h1>

<?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

<div class="admin-card">
    <h2><?= $editCat ? 'Sửa danh mục' : 'Thêm danh mục' ?></h2>
    <form method="POST">
        <?= csrfField() ?>
        <?php if ($editCat): ?>
            <input type="hidden" name="id" value="<?= (int) $editCat['id'] ?>">
        <?php endif; ?>
        <div class="admin-form-grid">
            <div class="form-group">
                <label class="form-label">Tên danh mục</label>
                <input type="text" name="name" class="form-input" required value="<?= e($editCat['name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Thứ tự</label>
                <input type="number" name="sort_order" class="form-input" value="<?= (int) ($editCat['sort_order'] ?? 0) ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-primary"><?= $editCat ? 'Cập nhật' : 'Thêm mới' ?></button>
        <?php if ($editCat): ?>
            <a href="<?= BASE_URL ?>/admin/categories.php" class="btn btn-outline">Hủy</a>
        <?php endif; ?>
    </form>
</div>

<div class="admin-card">
    <h2>Danh sách danh mục</h2>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên</th>
                    <th>Slug</th>
                    <th>Sản phẩm</th>
                    <th>Thứ tự</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td><?= (int) $cat['id'] ?></td>
                        <td><?= e($cat['name']) ?></td>
                        <td><?= e($cat['slug']) ?></td>
                        <td><?= (int) $cat['product_count'] ?></td>
                        <td><?= (int) $cat['sort_order'] ?></td>
                        <td>
                            <a href="?edit=<?= (int) $cat['id'] ?>" class="btn btn-ghost">Sửa</a>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Xóa danh mục này?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="delete_id" value="<?= (int) $cat['id'] ?>">
                                <button type="submit" class="btn btn-ghost text-error">Xóa</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/includes/admin-footer.php'; ?>
