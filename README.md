# Nhóm 4

Website thương mại điện tử bán thời trang — bài tập lớn Nhóm 4.

Xây dựng bằng **HTML, CSS, PHP và MySQL**. 
---

## Tính năng

### Khách hàng (frontend)

- Trang chủ: banner, ưu đãi, sản phẩm nổi bật
- Cửa hàng: lọc theo danh mục, tìm kiếm, phân trang
- Chi tiết sản phẩm: chọn size, thêm vào giỏ
- Giỏ hàng: cập nhật số lượng, xóa sản phẩm
- Thanh toán nhanh (COD) — **không bắt buộc đăng nhập**
- Đăng ký / đăng nhập / xem lịch sử đơn hàng
- Giỏ hàng khách vãng lai lưu bằng PHP Session, tự gộp vào tài khoản sau khi đăng nhập

### Quản trị (admin)

- Dashboard: thống kê sản phẩm, đơn hàng, doanh thu
- Quản lý danh mục (thêm, sửa, xóa)
- Quản lý sản phẩm (thêm, sửa, ẩn, xóa vĩnh viễn, upload ảnh)
- Quản lý đơn hàng (xem chi tiết, cập nhật trạng thái)

---

## Công nghệ sử dụng

| Thành phần | Mô tả |
|-----------|--------|
| HTML | Cấu trúc trang, form POST |
| CSS | Giao diện responsive, biến màu, component tái sử dụng |
| PHP | Xử lý logic, session, routing đơn giản |
| MySQL | Lưu trữ dữ liệu qua PDO |
| SQL | Schema, seed data, script cài đặt |
## Cấu trúc thư mục

```
nhom4-premium/
├── admin/                  # Trang quản trị
│   ├── index.php           # Dashboard
│   ├── products.php        # CRUD sản phẩm
│   ├── categories.php      # CRUD danh mục
│   └── orders.php          # Quản lý đơn hàng
├── assets/
│   ├── css/                # base, components, layout, pages
│   └── images/             # ảnh banner, sản phẩm
├── config/
│   ├── app.php             # Cấu hình chung, session, BASE_URL
│   └── database.php        # Kết nối PDO MySQL
├── includes/
│   ├── auth.php            # Đăng nhập, phân quyền
│   ├── cart.php            # Logic giỏ hàng
│   ├── functions.php       # Hàm tiện ích
│   ├── header.php          # Header + menu
│   ├── footer.php          # Footer
│   └── product-card.php    # Component thẻ sản phẩm
├── sql/
│   ├── schema.sql          # Tạo database + bảng
│   ├── seed.sql            # Dữ liệu mẫu
│   └── install.php         # Cài DB tự động qua trình duyệt
├── index.php               # Trang chủ
├── shop.php                # Cửa hàng
├── product.php             # Chi tiết sản phẩm
├── cart.php                # Giỏ hàng
├── cart-action.php         # Xử lý thêm/sửa/xóa giỏ (POST)
├── checkout.php            # Thanh toán
├── order-success.php       # Xác nhận đơn hàng
├── login.php / register.php / account.php
└── logout.php
```

---

## Cài đặt trên XAMPP

### Yêu cầu

- [XAMPP](https://www.apachefriends.org/) (PHP 8+, MySQL/MariaDB)
- Trình duyệt web

### Các bước

1. Copy thư mục `nhom4-premium` vào `C:\xampp\htdocs\`

2. Mở **XAMPP Control Panel**, bật **Apache** và **MySQL**

3. Cài database — chọn **một** trong hai cách:

   **Cách A — Tự động (khuyên dùng):**

   Mở trình duyệt: `http://localhost/nhom4-premium/sql/install.php`

   Script sẽ xóa database cũ (nếu có), tạo mới và nạp dữ liệu mẫu.

   **Cách B — phpMyAdmin:**

   1. Truy cập `http://localhost/phpmyadmin`
   2. Import `sql/schema.sql` (bảng mã **utf8mb4**)
   3. Import tiếp `sql/seed.sql`

4. Truy cập website: **http://localhost/nhom4-premium/**

> Project cần nằm trong `htdocs` để Apache phục vụ được. `BASE_URL` được tự tính từ đường dẫn thư mục.

---

## Tài khoản mẫu

| Vai trò | Email | Mật khẩu |
|---------|-------|----------|
| Admin | pq67777@gmail.com | 123456 |
| Khách hàng | hgba@gmail.com | hgba2006 |

**Trang admin:** `http://localhost/nhom4-premium/admin/` (đăng nhập bằng tài khoản Admin)

---

## Cấu hình

### Database — `config/database.php`

```php
private $host = 'localhost';
private $dbname = 'nhom4_premium';
private $username = 'root';
private $password = '';   
```

### Ứng dụng — `config/app.php`

| Hằng số | Mặc định | Ý nghĩa |
|---------|----------|---------|
| `APP_NAME` | Nhóm 4 | Tên hiển thị trên site |
| `FREE_SHIPPING_MINIMUM` | 500000 | Đơn từ 500.000đ miễn phí ship |
| `SHIPPING_FEE` | 30000 | Phí ship mặc định |
| `BASE_URL` | Tự động | Đường dẫn gốc (vd: `/nhom4-premium`) |

Nếu deploy ở thư mục khác và `BASE_URL` tự tính sai, sửa giá trị dự phòng trong `config/app.php`.

---

## Database

| Bảng | Mô tả |
|------|--------|
| `users` | Tài khoản (customer / admin) |
| `categories` | Danh mục sản phẩm |
| `products` | Sản phẩm |
| `cart_items` | Giỏ hàng user đăng nhập |
| `orders` | Đơn hàng (`user_id` NULL = khách vãng lai) |
| `order_items` | Chi tiết từng đơn |

---

## Luồng hoạt động chính

```
Khách xem SP → Thêm giỏ (form POST → cart-action.php)
            → Giỏ hàng (cart.php)
            → Thanh toán (checkout.php) → Đơn thành công (order-success.php)

Admin đăng nhập → Quản lý SP / danh mục / đơn hàng
```

Giỏ hàng khách chưa đăng nhập lưu trong `$_SESSION`. Sau khi đăng nhập hoặc đăng ký, giỏ tự gộp vào bảng `cart_items`.

---

## Nhóm thực hiện

**Nhóm 4** — Bài tập lớn môn lập trình web.
