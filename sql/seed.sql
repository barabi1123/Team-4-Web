USE nhom4_premium;

INSERT INTO users (email, password_hash, full_name, role) VALUES
('admin@nhom4.vn', '$2y$10$f9SRq37jbScBeyqVKXFQc.QSQC/TH7ofbHhUkxNJIkH12alqnEJ/m', 'Quản trị viên', 'admin'),
('customer@nhom4.vn', '$2y$10$J.Ev3lgAU9WlKGslr88BqOg.2DigJTcn9DWm7Mmd8iG00ut4e9jw6', 'Nguyễn Văn A', 'customer');

INSERT INTO categories (name, slug, sort_order) VALUES
('Áo', 'ao', 1),
('Quần', 'quan', 2),
('Phụ kiện', 'phu-kien', 3),
('Bộ sưu tập mới', 'bo-suu-tap-moi', 4),
('Thể thao', 'the-thao', 5);

INSERT INTO products (category_id, name, slug, description, price, sale_price, stock, image, is_active) VALUES
(1, 'Áo thun basic cotton', 'ao-thun-basic-cotton', 'Áo thun cotton 100% thoáng mát, form regular fit phù hợp mọi hoạt động hàng ngày.', 299000, 199000, 50, 'assets/images/placeholder.svg', 1),
(1, 'Áo polo premium', 'ao-polo-premium', 'Áo polo chất liệu pique cao cấp, logo thêu tinh tế.', 450000, NULL, 30, 'assets/images/placeholder.svg', 1),
(1, 'Áo sơ mi oxford', 'ao-so-mi-oxford', 'Sơ mi oxford trắng classic, dễ phối đồ công sở và casual.', 520000, 399000, 25, 'assets/images/placeholder.svg', 1),
(1, 'Áo hoodie unisex', 'ao-hoodie-unisex', 'Hoodie nỉ bông ấm áp, form oversize trendy.', 680000, 549000, 40, 'assets/images/placeholder.svg', 1),
(2, 'Quần jean slim fit', 'quan-jean-slim-fit', 'Jean co giãn nhẹ, màu indigo đậm bền màu.', 590000, 449000, 35, 'assets/images/placeholder.svg', 1),
(2, 'Quần kaki chinos', 'quan-kaki-chinos', 'Quần kaki form straight, đi làm và đi chơi đều phù hợp.', 480000, NULL, 28, 'assets/images/placeholder.svg', 1),
(2, 'Quần short thể thao', 'quan-short-the-thao', 'Short thoáng khí, chất liệu quick-dry cho vận động.', 320000, 249000, 60, 'assets/images/placeholder.svg', 1),
(2, 'Quần jogger nỉ', 'quan-jogger-ni', 'Jogger bo gấu, túi kéo tiện lợi.', 420000, 350000, 22, 'assets/images/placeholder.svg', 1),
(3, 'Mũ lưỡi trai logo', 'mu-luoi-trai-logo', 'Nón snapback thêu logo thương hiệu.', 180000, NULL, 45, 'assets/images/placeholder.svg', 1),
(3, 'Túi tote canvas', 'tui-tote-canvas', 'Túi canvas bền chắc, in họa tiết tối giản.', 250000, 199000, 38, 'assets/images/placeholder.svg', 1),
(3, 'Thắt lưng da PU', 'that-lung-da-pu', 'Thắt lưng da PU mặt khóa kim loại.', 220000, 179000, 55, 'assets/images/placeholder.svg', 1),
(4, 'Set đồ thể thao nữ', 'set-do-the-thao-nu', 'Bộ đồ tập yoga/ gym co giãn 4 chiều.', 750000, 599000, 20, 'assets/images/placeholder.svg', 1),
(4, 'Áo khoác gió chống nước', 'ao-khoac-gio-chong-nuoc', 'Áo gió nhẹ, chống nước nhẹ, gấp gọn tiện lợi.', 890000, 699000, 15, 'assets/images/placeholder.svg', 1),
(4, 'Legging cao cấp', 'legging-cao-cap', 'Legging nén nhẹ, đường may phẳng không cọ xát.', 380000, NULL, 42, 'assets/images/placeholder.svg', 1),
(5, 'Áo tank top gym', 'ao-tank-top-gym', 'Tank top thấm hút mồ hôi tốt cho tập luyện.', 199000, 149000, 70, 'assets/images/placeholder.svg', 1),
(5, 'Quần short chạy bộ', 'quan-short-chay-bo', 'Short chạy bộ có lót, phản quang an toàn.', 290000, 229000, 33, 'assets/images/placeholder.svg', 1);
