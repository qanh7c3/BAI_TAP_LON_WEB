CREATE DATABASE IF NOT EXISTS doof_food CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE doof_food;

CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    fullname VARCHAR(100) NOT NULL,
    phone VARCHAR(20) DEFAULT '',
    email VARCHAR(120) DEFAULT '',
    member_rank VARCHAR(30) DEFAULT 'Không hạng',
    member_billing_cycle VARCHAR(20) NOT NULL DEFAULT 'monthly',
    member_expires_at DATETIME NULL,
    role VARCHAR(20) DEFAULT 'user',
    status VARCHAR(20) DEFAULT 'active'
);

CREATE TABLE IF NOT EXISTS tb_foods (
    food_id INT AUTO_INCREMENT PRIMARY KEY,
    food_name VARCHAR(255) NOT NULL,
    food_category VARCHAR(50) NOT NULL,
    food_tag VARCHAR(100) DEFAULT '',
    food_desc TEXT,
    food_address VARCHAR(255) DEFAULT '',
    food_price INT NOT NULL DEFAULT 0,
    food_image VARCHAR(255) DEFAULT '',
    food_gallery TEXT NULL,
    food_options VARCHAR(255) DEFAULT '',
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    status VARCHAR(20) NOT NULL DEFAULT 'active'
);

CREATE TABLE IF NOT EXISTS tb_orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(30) NOT NULL UNIQUE,
    user_id INT NULL,
    customer_name VARCHAR(100) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    customer_address VARCHAR(255) NOT NULL,
    order_note VARCHAR(255) DEFAULT '',
    payment_method VARCHAR(20) DEFAULT 'COD',
    voucher_code VARCHAR(30) DEFAULT '',
    discount_amount INT DEFAULT 0,
    shipping_fee INT NOT NULL DEFAULT 0,
    prep_minutes INT NOT NULL DEFAULT 15,
    delivery_minutes INT NOT NULL DEFAULT 20,
    total_amount INT DEFAULT 0,
    order_status VARCHAR(50) DEFAULT 'Chờ quán xác nhận',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS tb_order_items (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    food_id INT NOT NULL,
    food_name VARCHAR(255) NOT NULL,
    food_option VARCHAR(100) DEFAULT '',
    price INT NOT NULL,
    quantity INT NOT NULL
);

CREATE TABLE IF NOT EXISTS tb_catering (
    catering_id INT AUTO_INCREMENT PRIMARY KEY,
    catering_code VARCHAR(30) DEFAULT '',
    user_id INT NULL,
    fullname VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    service_type VARCHAR(50) NOT NULL,
    meal_quantity INT NOT NULL DEFAULT 1,
    unit_price INT NOT NULL DEFAULT 120000,
    estimated_total INT NOT NULL DEFAULT 0,
    discount_amount INT NOT NULL DEFAULT 0,
    deposit_amount INT NOT NULL DEFAULT 0,
    payment_method VARCHAR(30) NOT NULL DEFAULT 'QR',
    catering_status VARCHAR(50) NOT NULL DEFAULT 'Đã đặt cọc',
    serve_date DATE NOT NULL,
    serve_time VARCHAR(20) NOT NULL DEFAULT '11:00',
    location VARCHAR(255) DEFAULT '',
    selected_items_json TEXT NULL,
    note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS tb_stores (
    store_id INT AUTO_INCREMENT PRIMARY KEY,
    store_name VARCHAR(150) NOT NULL,
    address VARCHAR(255) NOT NULL,
    open_hours VARCHAR(100) NOT NULL DEFAULT '08:00 - 22:00',
    phone VARCHAR(20) NOT NULL DEFAULT '',
    email VARCHAR(120) DEFAULT '',
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS tb_qr_requests (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    token VARCHAR(64) NOT NULL UNIQUE,
    verify_code VARCHAR(12) NOT NULL DEFAULT '',
    request_type VARCHAR(30) NOT NULL,
    payment_method VARCHAR(30) NOT NULL DEFAULT 'QR',
    user_id INT NULL,
    order_id INT NULL,
    catering_id INT NULL,
    reference_code VARCHAR(50) DEFAULT '',
    customer_name VARCHAR(100) NOT NULL,
    customer_phone VARCHAR(20) DEFAULT '',
    customer_email VARCHAR(120) DEFAULT '',
    target_rank VARCHAR(30) DEFAULT '',
    billing_cycle VARCHAR(20) NOT NULL DEFAULT 'monthly',
    amount INT NOT NULL DEFAULT 0,
    attempt_count INT NOT NULL DEFAULT 0,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    admin_note VARCHAR(255) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NULL,
    processed_at TIMESTAMP NULL
);

CREATE TABLE IF NOT EXISTS tb_password_requests (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    token VARCHAR(64) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    username VARCHAR(50) NOT NULL,
    user_email VARCHAR(120) DEFAULT '',
    new_password_hash VARCHAR(255) NOT NULL,
    request_source VARCHAR(20) NOT NULL DEFAULT 'change',
    reason VARCHAR(255) DEFAULT '',
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    admin_note VARCHAR(255) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_at TIMESTAMP NULL
);

CREATE TABLE IF NOT EXISTS tb_email_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    to_email VARCHAR(150) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    send_status VARCHAR(30) NOT NULL DEFAULT 'logged',
    error_message VARCHAR(255) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS tb_user_otp (
    otp_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    purpose VARCHAR(40) NOT NULL,
    target_email VARCHAR(150) NOT NULL,
    otp_code VARCHAR(6) NOT NULL,
    attempt_count INT NOT NULL DEFAULT 0,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    used_at DATETIME DEFAULT NULL,
    INDEX idx_user_otp_lookup (user_id, purpose, status)
);

INSERT INTO users (username, password, fullname, phone, email, member_rank, role, status) VALUES
('admin', '$2y$10$8/PB2g/QE9JIomRnWshg2u97d0yWiuwVrY3zuKYMwskKkpPcPvCK2', 'Quản trị Doof Food', '0901234567', 'qanh7c3@gmail.com', 'Kim Cương', 'admin', 'active'),
('khach', '$2y$10$8/PB2g/QE9JIomRnWshg2u97d0yWiuwVrY3zuKYMwskKkpPcPvCK2', 'Nguyễn Văn A', '0987654321', 'khach@gmail.com', 'Bạc', 'user', 'active');

INSERT INTO tb_stores (store_name, address, open_hours, phone, email, status) VALUES
('Cửa hàng 1 - Doof Food Lạch Tray', '48 Lạch Tray, Ngô Quyền, Hải Phòng', '08:00 - 22:00', '0912345678', 'lachtray.dooffood@gmail.com', 'active'),
('Cửa hàng 2 - Doof Food Minh Khai', '27 Minh Khai, Hồng Bàng, Hải Phòng', '08:00 - 22:00', '0912345679', 'minhkhai.dooffood@gmail.com', 'active');

INSERT INTO tb_foods (food_name, food_category, food_tag, food_desc, food_address, food_price, food_image, food_options) VALUES
('Hamburger bò phô mai', 'do-an-vat', 'Best seller của quán', 'Thịt bò, phô mai cheddar, rau xà lách, cà chua và sốt đặc biệt.', '27 Minh Khai, Quận Hồng Bàng, Hải Phòng', 65000, 'anh html/images/59-620x620-3.jpg', 'Tiêu chuẩn:65000|Cỡ lớn:85000|Cỡ nhỏ:45000'),
('Bánh đa cua Hải Phòng', 'mon-nuoc', 'Đặc sản Hải Phòng', 'Bánh đa đỏ kết hợp cùng riêu cua, chả lá lốt, các loại chả, hành lá và nước dùng đậm đà.', 'Bánh đa cua 48 Lạch Tray - Số 48 Lạch Tray, Ngô Quyền, TP Hải Phòng', 45000, 'anh html/images/images.jpg', 'Phần thường:45000|Phần đặc biệt:65000'),
('Nem cua bể Bà Cụ', 'mon-chien', 'Đặc sản Hải Phòng', 'Chả nem giòn rụm, nhân thịt cua đậm đà, ăn kèm rau sống và nước chấm chua ngọt.', '179 P. Cầu Đất, Gia Viên, Hải Phòng, Việt Nam', 25000, 'anh html/images/nem-cua-be.jpg', ''),
('Bún cá cay', 'mon-nuoc', 'Món ăn bình dân', 'Tô bún cá hấp dẫn cả sắc, hương, vị với phi lê cá chiên giòn bên trong mềm ngọt. Món ăn này dễ chiều vị giác trong tiết thu se lạnh.', '66 P. Lê Lợi, Gia Viên, Hải Phòng, Việt Nam', 35000, 'anh html/images/bun-ca-cay-hai-phong-o-ha-noi-12.jpg', 'Phần thường:35000|Phần đặc biệt:65000'),
('Bánh mì que cay Hải Phòng', 'do-an-vat', 'Đặc sản Hải Phòng', 'Từ một món ăn dân dã, bánh mì que Hải Phòng hiện nay đã trở thành món ăn nổi tiếng hấp dẫn thực khách bốn phương.', 'Tiệm Bánh Mì Cay Ông Cuông - 184 P. Hàng Kênh, Lê Chân, Hải Phòng, Việt Nam', 5000, 'anh html/images/banh-mi-que-hai-phong-o-ha-noi-2.jpg', ''),
('Sủi dìn, chè vừng', 'do-an-vat', 'Giải pháp cho mùa đông', 'Một bát sủi dìn, chè vừng nóng hổi có mùi thơm của gừng, vị bùi của lạc, dừa tươi, rất thích hợp để thưởng thức vào những ngày gió lạnh.', 'Quán Đông Dung - Số 163 Cầu Đất, Ngô Quyền', 20000, 'anh html/images/sui-din-thumb.jpg', ''),
('Bánh bèo Hải Phòng', 'do-an-vat', 'Đặc sản Hải Phòng', 'Bánh bèo được bọc trong lá chuối, mềm dẻo, nhân đẫm thịt và có nước chấm độc đáo làm từ nước xương ninh nhừ.', 'Bánh bèo Lạch Tray - Số 294 Lạch Tray, Ngô Quyền', 30000, 'anh html/images/mon-ngon-hai-phong-6.jpg', ''),
('Cà phê cốt dừa', 'do-uong', 'Thức uống mới lạ', 'Cà phê cốt dừa được đánh đều quyện cùng cốt dừa đặc sệt, thêm trân châu, thạch đen, dừa khô và dừa tươi nạo sợi.', 'Quán cô Hạnh - Số 130 Lam Sơn, Lê Chân', 15000, 'anh html/images/cach-pha-ca-phe-cot-dua.jpg', 'Cỡ nhỏ:15000|Cỡ to:60000'),
('Cháo cay Hải Phòng', 'mon-nuoc', 'Cháo cay vừa miệng', 'Cháo cay Hải Phòng sánh mịn, nóng hổi, kết hợp cùng các loại topping thơm ngon và vị cay nồng đặc trưng.', 'Quán cháo Trần Bình Trọng: Số 17 Trần Bình Trọng, Ngô Quyền', 15000, 'anh html/images/mon-ngon-hai-phong-14.jpg', 'Cháo truyền thống:5000|Quẩy + ruốc:15000|Mộc nhĩ + thịt:25000|Tiết + lòng:30000'),
('Nem chua An Thọ', 'do-an-vat', 'Đặc sản Hải Phòng', 'Nem chua An Thọ làm từ thịt và bì heo tươi ngon, lên men tự nhiên giòn sừn sựt, ăn kèm sung muối, dưa chuột muối.', 'Cửa hàng Thanh Thủy - Số 311 Phủ Thượng Đoạn, Hải An', 30000, 'anh html/images/mon-ngon-hai-phong-16.jpg', '');
