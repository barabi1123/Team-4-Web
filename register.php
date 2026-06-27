<?php
require_once __DIR__ . '/config/app.php';

$pageTitle = 'Đăng ký';
$error = '';
$success = '';

if (isLoggedIn()) {
    redirect('/account.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Phiên không hợp lệ. Vui lòng thử lại.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!$fullName || !$email || !$password) {
            $error = 'Vui lòng điền đầy đủ thông tin.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Email không hợp lệ.';
        } elseif (strlen($password) < 6) {
            $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
        } elseif ($password !== $confirm) {
            $error = 'Mật khẩu xác nhận không khớp.';
        } else {
            $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $check->execute([$email]);
            if ($check->fetch()) {
                $error = 'Email đã được sử dụng.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare('INSERT INTO users (email, password_hash, full_name, role) VALUES (?, ?, ?, ?)')
                    ->execute([$email, $hash, $fullName, 'customer']);

                $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                loginUser($user);
                mergeGuestCartToUser($pdo, (int) $user['id']);
                redirect('/account.php');
            }
        }
    }
}

$hideCategoryBar = true;
include __DIR__ . '/includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <h1>Đăng ký</h1>
        <p class="auth-card__subtitle">Tạo tài khoản tại <?= e(APP_NAME) ?></p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <?= csrfField() ?>
            <div class="form-group">
                <label class="form-label" for="full_name">Họ và tên</label>
                <input type="text" id="full_name" name="full_name" class="form-input" required
                       value="<?= e($_POST['full_name'] ?? '') ?>" placeholder="Nguyễn Văn A">
            </div>
            <div class="form-group">
                <label class="form-label" for="email">Email</label>
                <input type="email" id="email" name="email" class="form-input" required
                       value="<?= e($_POST['email'] ?? '') ?>" placeholder="email@example.com">
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Mật khẩu</label>
                <input type="password" id="password" name="password" class="form-input" required minlength="6" placeholder="Ít nhất 6 ký tự">
            </div>
            <div class="form-group">
                <label class="form-label" for="confirm_password">Xác nhận mật khẩu</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-input" required placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Đăng ký</button>
        </form>

        <p class="auth-card__footer">
            Đã có tài khoản? <a href="<?= BASE_URL ?>/login.php">Đăng nhập</a>
        </p>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
