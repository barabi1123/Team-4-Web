<?php
/**
 * Script cài đặt database tự động qua trình duyệt.
 * Kỹ thuật: PDO exec, đọc file SQL, tách câu lệnh bằng regex, DROP + CREATE lại DB.
 * Truy cập: http://localhost/nhom4-premium/sql/install.php
 */
declare(strict_types=1);

header('Content-Type: text/html; charset=UTF-8');

/** Đọc file .sql và thực thi từng câu lệnh (phân tách bởi dấu ;) */
function runSqlFile(PDO $pdo, string $file): void
{
    $sql = file_get_contents($file);
    $sql = preg_replace('/^--.*$/m', '', $sql); // Bỏ comment dòng
    $statements = preg_split('/;\s*[\r\n]+/', $sql);

    foreach ($statements as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }
}

$schemaFile = __DIR__ . '/schema.sql';
$seedFile = __DIR__ . '/seed.sql';

try {
    $pdo = new PDO('mysql:host=localhost;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $pdo->exec('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');

    // Xóa DB cũ và tạo lại từ đầu (chỉ dùng khi cài đặt / reset)
    $pdo->exec('DROP DATABASE IF EXISTS nhom4_premium');
    runSqlFile($pdo, $schemaFile);
    runSqlFile($pdo, $seedFile);

    $pdo->exec('USE nhom4_premium');
    $count = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    $sample = $pdo->query('SELECT name FROM categories LIMIT 1')->fetchColumn();

    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><title>Cài đặt DB</title></head><body>';
    echo '<h1>Cài đặt database thành công</h1>';
    echo '<p>Sản phẩm: ' . $count . '</p>';
    echo '<p>Danh mục mẫu: ' . htmlspecialchars((string) $sample, ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p><a href="../index.php">Về trang chủ</a></p>';
    echo '</body></html>';
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Lỗi: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
}
