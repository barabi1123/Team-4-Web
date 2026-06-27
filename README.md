# Nhóm 4 Web Premium

Website thương mại điện tử thời trang — HTML, CSS, JS, PHP, MySQL.

## Cài đặt trên XAMPP

1. Copy thư mục `nhom4-premium` vào `C:\xampp\htdocs\`
2. Mở **XAMPP Control Panel**, start **Apache** và **MySQL**
3. Truy cập http://localhost/phpmyadmin
4. Import lần lượt qua phpMyAdmin (chọn bảng mã **utf8mb4**):
   - `sql/schema.sql`
   - `sql/seed.sql`

   **Hoặc** mở trình duyệt: `http://localhost/nhom4-premium/sql/install.php` (tự cài lại DB UTF-8 đúng)

5. Mở trình duyệt: **http://localhost/nhom4-premium/**

> **Lưu ý:** Project phải nằm trong `htdocs` thì Apache mới phục vụ được. Nếu code ở thư mục khác, hãy copy sang `C:\xampp\htdocs\nhom4-premium\`.

## Tài khoản mẫu

| Vai trò | Email | Mật khẩu |
|---------|-------|----------|
| Admin | admin@nhom4.vn | admin123 |
| Khách hàng | customer@nhom4.vn | customer123 |

## Cấu hình

Sửa `config/database.php` nếu MySQL có mật khẩu khác mặc định XAMPP.

Sửa `BASE_URL` trong `config/app.php` nếu deploy ở đường dẫn khác.

## Admin

Truy cập: http://localhost/nhom4-premium/admin/
