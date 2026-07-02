<?php
// Trang đăng nhập.
require_once __DIR__ . '/config/app.php';


$pageTitle = 'Đăng nhập';
$error = '';

if (isLoggedIn()) {
    redirect(isAdmin() ? '/admin/' : '/account.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Phiên không hợp lệ. Vui lòng thử lại.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && $password === $user['password']) {
            loginUser($user);
            mergeGuestCartToUser($pdo, (int) $user['id']);

            $redirect = $_SESSION['redirect_after_login'] ?? (isAdmin() ? BASE_URL . '/admin/' : BASE_URL . '/account.php');
            unset($_SESSION['redirect_after_login']);
            header('Location: ' . $redirect);
            exit;
        }

        $error = 'Email hoặc mật khẩu không đúng.';
    }
}

$hideCategoryBar = true;
include __DIR__ . '/includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <h1>Đăng nhập</h1>
        <p class="auth-card__subtitle">Chào mừng trở lại <?= e(APP_NAME) ?></p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <?= csrfField() ?>
            <div class="form-group">
                <label class="form-label" for="email">Email</label>
                <input type="email" id="email" name="email" class="form-input" required
                       value="<?= e($_POST['email'] ?? '') ?>" placeholder="email@example.com">
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Mật khẩu</label>
                <input type="password" id="password" name="password" class="form-input" required placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Đăng nhập</button>
        </form>

        <p class="auth-card__footer">
            Chưa có tài khoản? <a href="<?= BASE_URL ?>/register.php">Đăng ký ngay</a>
        </p>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
