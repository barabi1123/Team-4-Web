<?php

// File cấu hình chung 
// Khởi tạo session PHP để lưu đăng nhập, giỏ hàng khách, CSRF token, flash message

if (session_status() === PHP_SESSION_NONE) {

    session_start();

}

ini_set('default_charset', 'UTF-8');

// Hằng số cấu hình toàn site

define('APP_NAME', 'Nhóm 4');

define('BASE_PATH', dirname(__DIR__));           // Đường dẫn thư mục gốc project trên server

define('FREE_SHIPPING_MINIMUM', 500000);         // giá tiền sẽ được miễn phí ship

define('SHIPPING_FEE', 30000);



// Tự động tính BASE_URL từ vị trí thư mục trong htdocs 

$docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');

$projectRoot = str_replace('\\', '/', realpath(BASE_PATH) ?: '');

if ($docRoot && $projectRoot && str_starts_with($projectRoot, $docRoot)) {

    define('BASE_URL', rtrim(substr($projectRoot, strlen($docRoot)), '/') ?: '');

} else {

    define('BASE_URL', '/nhom4-premium'); // Dự phòng khi file chạy ra khỏi htdocs

}



// đưa vàv các module dùng chung

require_once BASE_PATH . '/config/database.php';

require_once BASE_PATH . '/includes/functions.php';

require_once BASE_PATH . '/includes/auth.php';

require_once BASE_PATH . '/includes/cart.php';



// Đồng bộ thông tin user lại từ DB mỗi request (phòng vai trò/email bị đổi)

if (isLoggedIn()) {

    refreshSessionUser($pdo);

}


