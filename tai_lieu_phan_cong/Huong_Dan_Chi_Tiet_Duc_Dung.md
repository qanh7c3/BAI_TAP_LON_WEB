# HƯỚNG DẪN SIÊU CHI TIẾT TỪNG DÒNG CODE — PHÂN HỆ THÀNH VIÊN ĐỨC DŨNG (DOOF FOOD)

> **Dành cho thành viên Đức Dũng** — Tài liệu được biên soạn theo phong cách **cầm tay chỉ việc cho người mới hoàn toàn với dự án Doof Food cũng như mới làm quen PHP, MySQL và CSS**. Bạn chỉ cần đọc tuần tự từ Phần 1 đến Phần 4 là nắm trọn kiến trúc, hiểu rõ từng dòng code trong cả **11 tệp** mình phụ trách và tự tin trả lời mọi câu hỏi bảo vệ đồ án.

---

## PHẦN 1: TỔNG QUAN DỰ ÁN DOOF FOOD & BỨC TRANH TOÀN CẢNH PHÂN HỆ CỦA ĐỨC DŨNG

### 1.1. Dự án Doof Food làm gì?
**Doof Food** là một website đặt đồ ăn đặc sản Hải Phòng trực tuyến, được xây dựng theo mô hình web cổ điển **PHP thuần + MySQL (`mysqli`) + HTML/CSS + JavaScript nhẹ** (chạy trên XAMPP/Laragon). Website cung cấp trọn vẹn các chức năng của một cửa hàng ẩm thực online:
- Xem giới thiệu, tra cứu trạng thái đơn hàng theo mã đơn (`index.php`), đặt dịch vụ tiệc/catering (`dattiec.php`).
- Xem thực đơn món ăn đặc sản Hải Phòng, lọc theo danh mục, chọn kích cỡ/phần ăn, thêm vào giỏ hàng (`thucdon.php`), nhập mã giảm giá (voucher), hưởng chiết khấu thành viên và đặt hàng (`giohang.php`).
- Đăng ký tài khoản, đăng nhập, quên mật khẩu, đăng xuất, xem và nâng cấp hạng thành viên (`Bạc`, `Vàng`, `Kim Cương`), xem khuyến mãi/voucher và hệ thống cửa hàng.
- Khu vực quản trị món ăn CRUD — xem danh sách, thêm, sửa, xóa món (`food-list.php`, `food-add.php`, `food-edit.php`, `food-delete.php`).

### 1.2. Đức Dũng phụ trách những mảng nào trong dự án?
Nếu coi website Doof Food như một ngôi nhà:
- **Đức Dũng** là người dựng **khung nhà, sơn sửa toàn bộ ngoại thất/nội thất** (`layouts/main.php` và `style.css`) đồng thời xây dựng **hệ thống cửa ra vào & thẻ thành viên** (toàn bộ luồng Tài khoản: `database.sql` bảng `users`, `includes/auth.php`, `login.php`, `dangky.php`, `forgot-password.php`, `logout.php`, `thanhvien.php`) cùng **2 trang thông tin thương hiệu** (`khuyenmai.php`, `cuahang.php`).

Cụ thể, phân hệ của Đức Dũng gồm **3 trụ cột lớn**:
1. **Hệ thống xác thực & quản lý tài khoản / hạng thành viên (Auth & Membership)**:
   - Thiết kế bảng `users` trong MySQL (`database.sql`) lưu thông tin đăng nhập, mật khẩu băm an toàn, họ tên, số điện thoại, hạng thành viên (`member_rank`) và vai trò (`role`).
   - Xây dựng thư viện xác thực dùng chung (`includes/auth.php`) quản lý phiên làm việc (`$_SESSION['user']`), đăng nhập, đăng ký, nâng cấp hạng và hàm chặn người chưa đăng nhập (`redirect_if_not_logged_in()`).
   - Xây dựng đầy đủ 5 trang chức năng: `login.php`, `dangky.php`, `forgot-password.php`, `logout.php`, `thanhvien.php`.
2. **Trang nội dung khuyến mãi & cửa hàng (Marketing & Store Info)**:
   - `khuyenmai.php`: Trưng bày các mã voucher (`DOOF10`, `DOOF20`, `DOOF30`) và chương trình ưu đãi nổi bật, dẫn nút **"Sử dụng ngay"** sang trang thực đơn (`thucdon.php`).
   - `cuahang.php`: Giới thiệu hệ thống 2 cơ sở tại Hải Phòng (48 Lạch Tray và 27 Minh Khai) và thông tin liên hệ.
3. **Khung giao diện dùng chung (Master Layout) & Toàn bộ CSS của website**:
   - `layouts/main.php`: Khung HTML chuẩn gồm `<head>`, `<header>` (logo, thanh menu, bộ đếm giỏ hàng `#cart-count`, hiển thị tên & hạng người dùng), vị trí nhúng nội dung động `$content`, và `<footer>`. Mọi trang trong cả dự án (của cả Đức Dũng, QA và Hoàng Dũng) đều nhúng lại tệp này để giữ giao diện đồng nhất.
   - `style.css` (497 dòng): Bộ quy tắc thiết kế toàn site (màu chủ đạo cam đỏ `#ee4d2d`, biến CSS `:root`, bố cục Flexbox/Grid, thẻ sản phẩm, bảng giỏ hàng, popup thanh toán/nâng cấp, form đăng nhập/đặt tiệc và giao diện di động `@media`).

### 1.3. Cách phân hệ của Đức Dũng kết nối với QA và Hoàng Dũng
Dự án được chia cho 3 thành viên (Đức Dũng, QA, Hoàng Dũng) và các tệp móc nối với nhau rất chặt chẽ:

| Kết nối với | Cơ chế liên kết cụ thể trong code |
| :--- | :--- |
| **Thành viên QA** (Thực đơn, Giỏ hàng, Đơn hàng, Đặt tiệc) | 1. **Chiết khấu thành viên trong `giohang.php`**: Khi người dùng đăng nhập (do Đức Dũng xử lý ở `includes/auth.php`), thông tin được lưu vào `$_SESSION['user']`. Sang trang `giohang.php` của QA (dòng 45–54), QA đọc trực tiếp `$_SESSION['user']['member_rank']`: hạng **Bạc** giảm **5%**, **Vàng** giảm **10%**, **Kim Cương** giảm **15%**. Khi Đức Dũng cho phép khách nâng cấp gói ở `thanhvien.php`, hàm `upgrade_member_rank()` cập nhật cả MySQL lẫn `$_SESSION['user']['member_rank']` nên quay lại `giohang.php` mức giảm giá đổi ngay lập tức.<br>2. **Tự động điền form đặt hàng & gắn `user_id`**: Trong `giohang.php` (dòng 82–83 và 110), QA lấy `$_SESSION['user']['fullname']`, `$_SESSION['user']['phone']` để điền sẵn vào form đặt hàng và lưu `$_SESSION['user']['user_id']` vào bảng `tb_orders`.<br>3. **Voucher đồng bộ giữa `khuyenmai.php` (Đức Dũng) và `giohang.php` (QA)**: Các mã `DOOF10` (giảm 10% đơn từ 100k), `DOOF20` (giảm 20k đơn từ 150k), `DOOF30` (giảm 30% đơn từ 250k) mà Đức Dũng hiển thị trên `khuyenmai.php` khớp 100% với điều kiện kiểm tra ở `giohang.php` (dòng 58–66).<br>4. **Bộ đếm giỏ hàng trên Header (`layouts/main.php`)**: QA thêm/sửa/xóa món trong mảng `$_SESSION['cart']`, còn `layouts/main.php` của Đức Dũng (dòng 8–13 và 43) duyệt mảng đó để cộng tổng số lượng món hiển thị trong badge đỏ `<span id="cart-count">`.<br>5. **Giao diện dùng chung**: Toàn bộ trang của QA đều nhúng `layouts/main.php` và dùng các class CSS mà Đức Dũng định nghĩa trong `style.css` (`.hero`, `.food-card`, `.cart-container`, `.popup-overlay`, `.booking-section`...). |
| **Thành viên Hoàng Dũng** (Kết nối CSDL `includes/db.php` & Quản trị món ăn CRUD) | 1. **Dùng chung kết nối CSDL `includes/db.php`**: `includes/auth.php` (dòng 5) và `forgot-password.php` (dòng 2) của Đức Dũng gọi `require_once` tệp `includes/db.php` của Hoàng Dũng để dùng biến toàn cục `$conn` và 2 hàm `connect_db()`, `disconnect_db()`.<br>2. **Bảo vệ trang quản trị món bằng `redirect_if_not_logged_in()`**: Ở đầu các trang quản trị món (`food-list.php`, `food-add.php`, `food-edit.php`, `food-delete.php`), Hoàng Dũng gọi hàm `redirect_if_not_logged_in()` của Đức Dũng (viết trong `includes/auth.php` dòng 7–13). Nếu khách chưa đăng nhập (`!isset($_SESSION['user'])`), hệ thống lập tức đá về `login.php`.<br>3. **Hiển thị menu `Quản lý món` trên Header (`layouts/main.php`)**: Tại dòng 46–48 của `layouts/main.php`, Đức Dũng kiểm tra `<?php if ($current_user): ?>` để hiển thị mục `<li><a href="food-list.php">Quản lý món</a></li>` trên thanh điều hướng khi đã đăng nhập. |

### 1.4. Từ điển nhanh các khái niệm PHP / MySQL / CSS dành cho người mới
Trước khi đọc code, bạn chỉ cần nắm nhanh 8 khái niệm cốt lõi xuất hiện liên tục trong 11 tệp của Đức Dũng:
1. **`session_start()` & `$_SESSION`**: Giao thức web HTTP vốn "không nhớ" người dùng giữa các lần chuyển trang. `session_start()` bật một phiên làm việc riêng cho từng trình duyệt (dựa trên Cookie `PHPSESSID`). Mảng `$_SESSION` là "túi nhớ tạm" trên máy chủ: khi đăng nhập xong ta cất thông tin người dùng vào `$_SESSION['user']`, đi sang trang nào cũng đọc lại được cho tới khi gọi `session_destroy()` ở `logout.php`.
2. **`password_hash()` & `password_verify()`**: Không bao giờ được lưu mật khẩu gốc (như `123456`) thẳng vào CSDL vì lộ CSDL sẽ lộ sạch mật khẩu. `password_hash($password, PASSWORD_DEFAULT)` băm mật khẩu một chiều bằng thuật toán **bcrypt** kèm chuỗi muối ngẫu nhiên (*salt*). Khi đăng nhập, ta không "giải mã" mà dùng `password_verify($password, $row['password'])` để PHP tự kiểm tra xem mật khẩu vừa nhập có khớp chuỗi băm hay không.
3. **`mysqli_real_escape_string($conn, $str)`**: Xử lý các ký tự đặc biệt như dấu nháy đơn `'` trước khi ghép chuỗi vào câu lệnh SQL nhằm hạn chế lỗi vỡ cú pháp và tấn công **SQL Injection**.
4. **`htmlspecialchars($str)`**: Chuyển các ký tự HTML nguy hiểm (`<`, `>`, `"`, `&`) thành thực thể văn bản an toàn (`&lt;`, `&gt;`...) trước khi in ra trình duyệt để chống tấn công **XSS (Cross-Site Scripting)**.
5. **`ob_start()` & `ob_get_clean()` (Output Buffering)**: Thay vì in HTML ra trình duyệt ngay lập tức, `ob_start()` mở một "khay chứa tạm" trong bộ nhớ. Mọi HTML viết sau đó được gom vào khay. Tới cuối trang, `$content = ob_get_clean();` lấy toàn bộ HTML đó gán vào biến `$content` rồi xóa khay, sau đó `include 'layouts/main.php';` sẽ in `$content` vào đúng giữa `<header>` và `<footer>`.
6. **`$_SERVER['REQUEST_METHOD'] === 'POST'` & toán tử `??`**: Khi mới bấm link vào trang, trình duyệt gửi yêu cầu kiểu `GET`. Khi bấm nút **Submit** trên form có `method="post"`, trình duyệt gửi yêu cầu kiểu `POST` kèm dữ liệu trong mảng `$_POST`. Toán tử `??` (Null Coalescing) như `$_POST['username'] ?? ''` nghĩa là: nếu có `$_POST['username']` thì lấy giá trị đó, nếu không tồn tại thì trả về chuỗi rỗng `''` thay vì báo lỗi `Undefined array key`.
7. **CSS Variables (`:root { --main: #ee4d2d; }`)**: Cho phép khai báo màu sắc, bo góc, bóng đổ tại một chỗ duy nhất ở đầu `style.css` rồi tái sử dụng bằng `var(--main)`. Muốn đổi màu chủ đạo toàn website chỉ cần sửa 1 dòng!
8. **Flexbox, CSS Grid, `:has()` và `@media`**:
   - **Flexbox (`display: flex`)**: Xếp các phần tử thẳng hàng ngang hoặc dọc linh hoạt (dùng cho menu, thanh hành động, nút popup, căn giữa popup).
   - **CSS Grid (`display: grid`)**: Chia lưới nhiều cột tự co giãn (ví dụ `grid-template-columns: repeat(auto-fit, minmax(260px, 1fr))` tự động xếp 3 cột trên máy tính, 2 cột trên tablet, 1 cột trên điện thoại).
   - **Bộ chọn `:has(...)`**: Bộ chọn CSS hiện đại cho phép chọn phần tử cha dựa vào trạng thái phần tử con — ví dụ `.payment-option:has(input:checked)` tô viền cam cho ô thanh toán đang được tick radio!
   - **Responsive `@media (max-width: 768px)`**: Chỉ áp dụng các luật CSS bên trong khi chiều rộng màn hình nhỏ hơn hoặc bằng `768px` (điện thoại/máy tính bảng nhỏ).

---

## PHẦN 2: GIẢI THÍCH TỔNG THỂ TỪNG TỆP CỦA ĐỨC DŨNG

### 2.1. Bảng tổng hợp 11 tệp Đức Dũng phụ trách

| STT | Đường dẫn tệp | Số dòng | Vai trò chính trong dự án |
| :-: | :--- | :-: | :--- |
| 1 | `database.sql` *(dòng 1–12, 64–66)* | 78 *(15 dòng trọng tâm)* | Tạo CSDL `doof_food`, định nghĩa cấu trúc bảng `users` và nạp sẵn 2 tài khoản mẫu (`admin` hạng Kim Cương và `khach` hạng Bạc). |
| 2 | `includes/auth.php` | 71 | Thư viện xác thực lõi: khởi động session, kết nối DB, cung cấp 4 hàm: `redirect_if_not_logged_in()`, `login()`, `register_user()`, `upgrade_member_rank()`. |
| 3 | `login.php` | 55 | Trang đăng nhập: nhận form POST, kiểm tra rỗng, gọi `login()`, chuyển hướng về `index.php` hoặc báo lỗi; hiển thị thông báo xanh khi vừa đăng ký xong (`?registered=1`). |
| 4 | `dangky.php` | 99 | Trang đăng ký thành viên: hỗ trợ chọn sẵn hạng qua URL (`?rank=Vàng`), kiểm tra hợp lệ 4 điều kiện (rỗng/trùng mật khẩu), gọi `register_user()`, giữ lại dữ liệu đã nhập khi có lỗi. |
| 5 | `forgot-password.php` | 44 | Trang quên mật khẩu: nhập `username`, cập nhật thẳng mật khẩu trong bảng `users` về chuỗi băm của `'1234567'` và hiển thị kết quả. |
| 6 | `logout.php` | 6 | Trang đăng xuất: khởi động session, hủy toàn bộ dữ liệu phiên bằng `session_destroy()` rồi điều hướng về `login.php`. |
| 7 | `thanhvien.php` | 204 | Trang ưu đãi & nâng cấp hạng thành viên: hiển thị 3 gói (`Bạc`/`Vàng`/`Kim Cương`), đánh dấu gói đang dùng, khóa hạ gói, mở popup chọn tiền mặt / VietQR và cập nhật hạng. |
| 8 | `khuyenmai.php` | 72 | Trang khuyến mãi: trưng bày 3 thẻ voucher (`DOOF10`, `DOOF20`, `DOOF30`) kèm điều kiện/hạn dùng và 3 chương trình ưu đãi nổi bật. |
| 9 | `cuahang.php` | 51 | Trang hệ thống cửa hàng: giới thiệu thương hiệu, danh sách 2 chi nhánh tại Hải Phòng (Lạch Tray, Minh Khai) và thông tin liên hệ. |
| 10 | `layouts/main.php` | 99 | Khung giao diện dùng chung (Master Layout): đọc session user & tính tổng số món trong giỏ hàng `#cart-count`, vẽ `<header>`, nhúng `$content`, vẽ `<footer>`. |
| 11 | `style.css` | 497 | Tệp định kiểu toàn bộ website Doof Food: biến màu `:root`, header dính (`sticky`), nút, trang chủ, banner, lưới thẻ cửa hàng/voucher/thành viên, thực đơn, giỏ hàng, popup, form, footer và responsive mobile. |

### 2.2. Sơ đồ luồng hoạt động tổng thể của phân hệ Đức Dũng

```
[Khách chưa đăng nhập]
        │
        ├──► Vào thanhvien.php ──► Bấm "Nâng cấp" gói X ──► Chuyển sang dangky.php?rank=X
        │                                                            │
        └──► Vào dangky.php ◄────────────────────────────────────────┘
                  │
                  │ (Submit POST hợp lệ)
                  ▼
       register_user() [includes/auth.php]
       - Kiểm tra trùng username trong bảng `users`
       - Mã hóa mật khẩu bằng password_hash()
       - INSERT INTO users(..., role='user')
                  │
                  ▼ (Thành công)
       header('Location: login.php?registered=1')
                  │
                  ▼
       [login.php] Hiển thị "Đăng ký thành công!"
                  │ (Nhập username + password → Submit POST)
                  ▼
       login() [includes/auth.php]
       - SELECT * FROM users WHERE username = ...
       - Kiểm tra mật khẩu bằng password_verify()
       - Lưu toàn bộ dòng user vào $_SESSION['user']
                  │
                  ▼ (Thành công)
       header('Location: index.php')
                  │
                  ├───────────────────────────────┬───────────────────────────────┐
                  ▼                               ▼                               ▼
     [Mọi trang PHP trong dự án]           [thanhvien.php]                 [giohang.php (QA)]
     1. ob_start()                         - Đọc $_SESSION['user']         - Đọc $_SESSION['user']['member_rank']
     2. Render HTML riêng của trang        - Khóa nút gói <= hạng hiện tại   → Tự giảm 5% / 10% / 15%
     3. $content = ob_get_clean()          - Bấm "Nâng cấp" → JS mở popup  - Áp voucher từ khuyenmai.php
     4. include 'layouts/main.php'           chọn Tiền mặt / QR              (DOOF10 / DOOF20 / DOOF30)
        ├─ Đọc $_SESSION['user']           - Submit POST → upgrade_member_rank()
        │  → Hiện tên, hạng, menu            → UPDATE users SET member_rank=...
        │    "Quản lý món" (Hoàng Dũng)              → Cập nhật $_SESSION['user']['member_rank']
        ├─ Đọc $_SESSION['cart']
        │  → Tính #cart-count (QA)
        └─ echo $content vào giữa
           <header> và <footer>
```

---

## PHẦN 3: LIỆT KÊ TOÀN BỘ MÃ NGUỒN & GIẢI THÍCH CHI TIẾT CẶN KẼ TỪNG DÒNG

> **Lưu ý đọc mã nguồn**: Mọi đoạn code dưới đây đều được trích **nguyên văn 100%** từ mã nguồn thực tế của dự án kèm đúng số dòng gốc. Các dòng trống giữa các khối lệnh cũng được ghi chú rõ ràng để bạn đối chiếu chính xác từng số dòng khi mở bằng VS Code.

---

### TỆP 1: `database.sql` (Trọng tâm phần Đức Dũng: Dòng 1–12 và Dòng 64–66)

> **Tổng quan tệp**: Tệp `database.sql` gồm 78 dòng, dùng để khởi tạo toàn bộ cơ sở dữ liệu `doof_food` trong MySQL (nhập qua phpMyAdmin). Trong đó **Đức Dũng trực tiếp phụ trách** phần tạo CSDL + bảng `users` (dòng 1–12) và dữ liệu 2 tài khoản mẫu (dòng 64–66). Các bảng còn lại (`tb_foods` dòng 14–24, `tb_orders` dòng 26–40, `tb_order_items` dòng 42–50, `tb_catering` dòng 52–62 và dữ liệu món ăn dòng 68–78) thuộc phần Hoàng Dũng và QA.

#### Đoạn 1: Khởi tạo cơ sở dữ liệu và bảng `users` (Dòng 1–12)

```sql
1: CREATE DATABASE IF NOT EXISTS doof_food CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
2: USE doof_food;
3: 
4: CREATE TABLE IF NOT EXISTS users (
5:     user_id INT AUTO_INCREMENT PRIMARY KEY,
6:     username VARCHAR(50) NOT NULL UNIQUE,
7:     password VARCHAR(255) NOT NULL,
8:     fullname VARCHAR(100) NOT NULL,
9:     phone VARCHAR(20) DEFAULT '',
10:     member_rank VARCHAR(30) DEFAULT 'Bạc',
11:     role VARCHAR(20) DEFAULT 'user'
12: );
```

**Giải thích chi tiết từng dòng:**
- **Dòng 1:** `CREATE DATABASE IF NOT EXISTS doof_food CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;` — Tạo cơ sở dữ liệu tên là `doof_food` nếu nó chưa tồn tại (`IF NOT EXISTS` giúp chạy lại file SQL nhiều lần không bị báo lỗi). `CHARACTER SET utf8mb4` và `COLLATE utf8mb4_unicode_ci` cấu hình bảng mã UTF-8 đầy đủ (4 byte) để lưu được tiếng Việt có dấu chuẩn xác (như `"Nguyễn Văn A"`, `"Kim Cương"`) và cả emoji, đồng thời so sánh chuỗi không phân biệt chữ hoa/thường (`ci` = *case-insensitive*).
- **Dòng 2:** `USE doof_food;` — Chọn cơ sở dữ liệu `doof_food` làm CSDL hiện hành để tất cả các lệnh tạo bảng và chèn dữ liệu phía sau đều thực thi bên trong `doof_food`.
- **Dòng 3:** Dòng trống giúp tách biệt phần khởi tạo CSDL với phần định nghĩa bảng cho dễ đọc.
- **Dòng 4:** `CREATE TABLE IF NOT EXISTS users (` — Bắt đầu tạo bảng `users` (lưu toàn bộ tài khoản người dùng & quản trị viên) nếu bảng này chưa tồn tại.
- **Dòng 5:** `user_id INT AUTO_INCREMENT PRIMARY KEY,` — Cột mã định danh người dùng (`user_id`), kiểu số nguyên `INT`, tự động tăng dần 1, 2, 3... mỗi khi thêm người mới (`AUTO_INCREMENT`), và là khóa chính (`PRIMARY KEY`) đảm bảo duy nhất không trùng lặp. Cột này cũng được liên kết sang cột `user_id` của bảng `tb_orders` khi khách đặt hàng.
- **Dòng 6:** `username VARCHAR(50) NOT NULL UNIQUE,` — Cột tên đăng nhập, kiểu chuỗi tối đa 50 ký tự, bắt buộc phải có giá trị (`NOT NULL`) và không được trùng nhau giữa 2 tài khoản (`UNIQUE`).
- **Dòng 7:** `password VARCHAR(255) NOT NULL,` — Cột mật khẩu, bắt buộc có giá trị (`NOT NULL`). Lý do đặt độ dài lớn `VARCHAR(255)` (thay vì 50) là vì PHP lưu **chuỗi băm bcrypt** dài 60 ký tự (và các thuật toán băm tương lai của `PASSWORD_DEFAULT` có thể dài hơn 60 ký tự, tài liệu PHP khuyến nghị cột lưu hash nên là `VARCHAR(255)`).
- **Dòng 8:** `fullname VARCHAR(100) NOT NULL,` — Cột họ và tên đầy đủ của người dùng, tối đa 100 ký tự, bắt buộc nhập. Giá trị này sẽ hiện ở lời chào `"Xin chào: ..."` trên header và điền sẵn khi đặt hàng.
- **Dòng 9:** `phone VARCHAR(20) DEFAULT '',` — Cột số điện thoại, kiểu chuỗi `VARCHAR(20)` (không dùng kiểu số `INT` vì số điện thoại bắt đầu bằng số `0`, kiểu số sẽ làm mất số `0` đầu). Nếu người dùng bỏ trống khi đăng ký, giá trị mặc định là chuỗi rỗng `''`.
- **Dòng 10:** `member_rank VARCHAR(30) DEFAULT 'Bạc',` — Cột lưu hạng thành viên (`'Bạc'`, `'Vàng'` hoặc `'Kim Cương'`), mặc định là `'Bạc'`. Cột này quyết định phần trăm giảm giá (5%/10%/15%) ở `giohang.php` và trạng thái nút nâng cấp ở `thanhvien.php`.
- **Dòng 11:** `role VARCHAR(20) DEFAULT 'user'` — Cột phân vai trò tài khoản (`'admin'` hoặc `'user'`), mặc định là `'user'` cho người đăng ký mới.
- **Dòng 12:** `);` — Đóng ngoặc kết thúc định nghĩa bảng `users` và kết thúc câu lệnh SQL bằng dấu chấm phẩy `;`.

*(Ghi chú ngữ cảnh: Từ dòng 13 đến dòng 63 trong `database.sql` là định nghĩa 4 bảng của Hoàng Dũng & QA gồm `tb_foods`, `tb_orders`, `tb_order_items`, `tb_catering` — trong đó `tb_orders` có cột `user_id INT NULL` để lưu mã tài khoản đặt đơn nếu khách đã đăng nhập).*

#### Đoạn 2: Chèn dữ liệu 2 tài khoản mẫu vào bảng `users` (Dòng 64–66)

```sql
64: INSERT INTO users (username, password, fullname, phone, member_rank, role) VALUES
65: ('admin', '$2y$10$8/PB2g/QE9JIomRnWshg2u97d0yWiuwVrY3zuKYMwskKkpPcPvCK2', 'Quản trị Doof Food', '0123456789', 'Kim Cương', 'admin'),
66: ('khach', '$2y$10$8/PB2g/QE9JIomRnWshg2u97d0yWiuwVrY3zuKYMwskKkpPcPvCK2', 'Nguyễn Văn A', '0987654321', 'Bạc', 'user');
```

**Giải thích chi tiết từng dòng:**
- **Dòng 64:** `INSERT INTO users (username, password, fullname, phone, member_rank, role) VALUES` — Bắt đầu lệnh chèn dữ liệu mẫu vào 6 cột của bảng `users`. Không cần liệt kê cột `user_id` vì nó có thuộc tính `AUTO_INCREMENT`, MySQL sẽ tự cấp `user_id = 1` cho dòng đầu và `user_id = 2` cho dòng hai.
- **Dòng 65:** Chèn tài khoản mẫu thứ nhất: tên đăng nhập `'admin'`, mật khẩu đã được mã hóa băm chuẩn bcrypt (`$2y$10$...`, tạo bởi `password_hash()` trong PHP), họ tên `'Quản trị Doof Food'`, SĐT `'0123456789'`, hạng thành viên cao nhất `'Kim Cương'` (hưởng giảm 15% và tất cả gói thấp hơn trên `thanhvien.php` bị khóa `"Không thể hạ gói"`), vai trò `'admin'`. Kết thúc bằng dấu phẩy `,` để chèn tiếp dòng thứ hai.
- **Dòng 66:** Chèn tài khoản mẫu thứ hai: tên đăng nhập `'khach'`, mật khẩu băm bcrypt tương tự, họ tên `'Nguyễn Văn A'`, SĐT `'0987654321'`, hạng thành viên khởi đầu `'Bạc'` (hưởng giảm 5%, rất tiện để demo chức năng nâng cấp lên Vàng hoặc Kim Cương trên `thanhvien.php`), vai trò `'user'`. Kết thúc câu lệnh bằng dấu chấm phẩy `;`. *(Mẹo kiểm thử: nếu bạn không nhớ mật khẩu gốc của 2 tài khoản mẫu, có thể vào `forgot-password.php` nhập `admin` hoặc `khach` để đặt lại mật khẩu thành `1234567`).*

---

### TỆP 2: `includes/auth.php` (Toàn bộ 71 dòng)

> **Tổng quan tệp**: Đây là **trái tim xác thực** của toàn bộ website Doof Food. Hầu hết các trang PHP (`login.php`, `dangky.php`, `thanhvien.php`, `khuyenmai.php`, `cuahang.php`, `giohang.php`, `food-list.php`...) đều gọi `require_once 'includes/auth.php';` ở dòng đầu tiên để bật session và sử dụng 4 hàm xử lý tài khoản.

#### Đoạn 1: Khởi động Session, nhúng CSDL & hàm bảo vệ trang (Dòng 1–14)

```php
1: <?php
2: if (session_status() === PHP_SESSION_NONE) {
3:     session_start();
4: }
5: require_once __DIR__ . '/db.php';
6: 
7: function redirect_if_not_logged_in()
8: {
9:     if (!isset($_SESSION['user'])) {
10:         header('Location: login.php');
11:         exit;
12:     }
13: }
14: 
```

**Giải thích chi tiết từng dòng:**
- **Dòng 1:** `<?php` — Mở thẻ xử lý mã PHP.
- **Dòng 2:** `if (session_status() === PHP_SESSION_NONE) {` — Kiểm tra xem phiên làm việc (session) hiện tại đã được khởi động hay chưa. `PHP_SESSION_NONE` nghĩa là session được bật trên server nhưng chưa gọi `session_start()`. Kiểm tra điều kiện này giúp tránh cảnh báo `Notice: session_start(): Ignoring session_start() because a session is already active` nếu trang gọi nhiều tệp cùng bật session.
- **Dòng 3:** `session_start();` — Khởi động hoặc khôi phục phiên làm việc hiện tại để đọc/ghi biến toàn cục `$_SESSION`.
- **Dòng 4:** `}` — Đóng khối lệnh `if`.
- **Dòng 5:** `require_once __DIR__ . '/db.php';` — Nhúng tệp `db.php` (của Hoàng Dũng) đúng 1 lần duy nhất. Hằng số `__DIR__` trả về đường dẫn tuyệt đối đến thư mục đang chứa tệp `auth.php` (tức thư mục `includes`), nên `__DIR__ . '/db.php'` luôn tìm đúng `includes/db.php` bất kể trang gốc gọi `auth.php` nằm ở thư mục nào.
- **Dòng 6:** Dòng trống phân tách phần khởi tạo với phần khai báo hàm.
- **Dòng 7:** `function redirect_if_not_logged_in()` — Khai báo hàm kiểm tra bắt buộc đăng nhập (được Hoàng Dũng gọi ở đầu các trang quản trị `food-list.php`, `food-add.php`, `food-edit.php`, `food-delete.php`).
- **Dòng 8:** `{` — Mở thân hàm `redirect_if_not_logged_in`.
- **Dòng 9:** `if (!isset($_SESSION['user'])) {` — Kiểm tra nếu trong `$_SESSION` **chưa có** phần tử `'user'` (tức người dùng chưa đăng nhập hoặc đã đăng xuất).
- **Dòng 10:** `header('Location: login.php');` — Gửi tiêu đề HTTP chuyển hướng trình duyệt ngay lập tức về trang `login.php`.
- **Dòng 11:** `exit;` — Dừng thực thi toàn bộ mã PHP phía sau ngay lập tức. Rất quan trọng về bảo mật: nếu thiếu `exit;`, các dòng code HTML/CSDL bên dưới vẫn tiếp tục chạy ngầm dù đã gửi `header('Location: ...')`.
- **Dòng 12:** `}` — Đóng khối `if`.
- **Dòng 13:** `}` — Đóng hàm `redirect_if_not_logged_in`.
- **Dòng 14:** Dòng trống phân tách sang hàm tiếp theo.

#### Đoạn 2: Hàm đăng nhập `login($username, $password)` (Dòng 15–31)

```php
15: function login($username, $password)
16: {
17:     global $conn;
18:     connect_db();
19: 
20:     $username = mysqli_real_escape_string($conn, $username);
21:     $sql = "SELECT * FROM users WHERE username = '$username' LIMIT 1";
22:     $res = mysqli_query($conn, $sql);
23:     if ($row = mysqli_fetch_assoc($res)) {
24:         if (password_verify($password, $row['password'])) {
25:             $_SESSION['user'] = $row;
26:             return true;
27:         }
28:     }
29:     return false;
30: }
31: 
```

**Giải thích chi tiết từng dòng:**
- **Dòng 15:** `function login($username, $password)` — Khai báo hàm xác thực đăng nhập nhận 2 tham số: tên đăng nhập và mật khẩu thô người dùng vừa gõ trên form.
- **Dòng 16:** `{` — Mở thân hàm.
- **Dòng 17:** `global $conn;` — Khai báo sử dụng biến kết nối MySQL toàn cục `$conn` (được định nghĩa ở `includes/db.php`). Nếu thiếu `global`, PHP sẽ coi `$conn` là biến cục bộ rỗng bên trong hàm.
- **Dòng 18:** `connect_db();` — Gọi hàm mở kết nối tới CSDL `doof_food` (nếu chưa kết nối).
- **Dòng 19:** Dòng trống tạo khoảng thoáng trước đoạn truy vấn SQL.
- **Dòng 20:** `$username = mysqli_real_escape_string($conn, $username);` — Làm sạch chuỗi `$username` bằng cách thêm dấu gạch chéo ngược trước các ký tự đặc biệt (`'`, `"`, `\`), giúp ngăn tấn công SQL Injection (như nhập `' OR '1'='1`).
- **Dòng 21:** `$sql = "SELECT * FROM users WHERE username = '$username' LIMIT 1";` — Soạn câu lệnh SQL lấy toàn bộ các cột (`user_id`, `username`, `password`, `fullname`, `phone`, `member_rank`, `role`) của người dùng có `username` khớp. `LIMIT 1` dừng tìm kiếm ngay sau khi thấy 1 bản ghi để tối ưu tốc độ.
- **Dòng 22:** `$res = mysqli_query($conn, $sql);` — Gửi câu lệnh SQL lên MySQL thực thi và nhận lại đối tượng kết quả `$res`.
- **Dòng 23:** `if ($row = mysqli_fetch_assoc($res)) {` — Lấy 1 dòng kết quả dưới dạng mảng kết hợp (tên cột làm khóa, ví dụ `$row['fullname']`) gán vào `$row`. Nếu tìm thấy tài khoản trong CSDL thì `$row` khác rỗng/false và đi vào bên trong khối `if`.
- **Dòng 24:** `if (password_verify($password, $row['password'])) {` — So sánh mật khẩu thô người dùng vừa nhập (`$password`) với chuỗi băm bcrypt đang lưu trong CSDL (`$row['password']`). Hàm tự trích xuất salt từ chuỗi băm để kiểm tra một cách bảo mật.
- **Dòng 25:** `$_SESSION['user'] = $row;` — Khi mật khẩu chính xác, lưu toàn bộ mảng thông tin người dùng `$row` vào `$_SESSION['user']`. Từ thời điểm này, mọi trang trong website đều biết người dùng là ai, tên gì, SĐT nào, hạng thành viên gì.
- **Dòng 26:** `return true;` — Trả về `true` báo cho `login.php` biết đăng nhập thành công.
- **Dòng 27:** `}` — Đóng khối `if (password_verify(...))`.
- **Dòng 28:** `}` — Đóng khối `if ($row = ...)`.
- **Dòng 29:** `return false;` — Nếu không tìm thấy `username` hoặc sai mật khẩu, hàm đi xuống đây và trả về `false`.
- **Dòng 30:** `}` — Đóng thân hàm `login`.
- **Dòng 31:** Dòng trống phân tách sang hàm tiếp theo.

#### Đoạn 3: Hàm đăng ký `register_user(...)` (Dòng 32–56)

```php
32: function register_user($username, $password, $fullname, $phone, $member_rank)
33: {
34:     global $conn;
35:     connect_db();
36: 
37:     $username = mysqli_real_escape_string($conn, $username);
38:     $fullname = mysqli_real_escape_string($conn, $fullname);
39:     $phone = mysqli_real_escape_string($conn, $phone);
40:     $member_rank = mysqli_real_escape_string($conn, $member_rank);
41: 
42:     $check_sql = "SELECT user_id FROM users WHERE username = '$username' LIMIT 1";
43:     $check = mysqli_query($conn, $check_sql);
44:     if ($check && mysqli_num_rows($check) > 0) {
45:         return false;
46:     }
47: 
48:     $hash = password_hash($password, PASSWORD_DEFAULT);
49:     $sql = "
50:         INSERT INTO users(username, password, fullname, phone, member_rank, role) VALUES
51:         ('$username', '$hash', '$fullname', '$phone', '$member_rank', 'user')
52:     ";
53:     $query = mysqli_query($conn, $sql);
54:     return $query;
55: }
56: 
```

**Giải thích chi tiết từng dòng:**
- **Dòng 32:** `function register_user($username, $password, $fullname, $phone, $member_rank)` — Khai báo hàm tạo tài khoản mới nhận 5 thông tin từ form đăng ký.
- **Dòng 33:** `{` — Mở thân hàm.
- **Dòng 34:** `global $conn;` — Truy cập biến kết nối MySQL toàn cục.
- **Dòng 35:** `connect_db();` — Bảo đảm kết nối CSDL đã sẵn sàng.
- **Dòng 36:** Dòng trống phân tách.
- **Dòng 37–40:** Lần lượt làm sạch 4 chuỗi đầu vào (`$username`, `$fullname`, `$phone`, `$member_rank`) bằng `mysqli_real_escape_string()` để tránh lỗi ký tự đặc biệt và chống SQL Injection. Riêng `$password` không cần escape vì ở dòng 48 nó sẽ được băm thành chuỗi bcrypt an toàn.
- **Dòng 41:** Dòng trống phân tách sang bước kiểm tra trùng tên đăng nhập.
- **Dòng 42:** `$check_sql = "SELECT user_id FROM users WHERE username = '$username' LIMIT 1";` — Viết truy vấn kiểm tra xem đã có ai dùng `username` này chưa (chỉ cần lấy cột `user_id` cho nhẹ).
- **Dòng 43:** `$check = mysqli_query($conn, $check_sql);` — Thực thi truy vấn kiểm tra.
- **Dòng 44:** `if ($check && mysqli_num_rows($check) > 0) {` — Nếu truy vấn thành công và số dòng trả về lớn hơn 0 (tức `username` đã tồn tại trong CSDL).
- **Dòng 45:** `return false;` — Trả về `false` ngay lập tức để ngăn tạo trùng tài khoản (và `dangky.php` sẽ hiện lỗi `"Tên đăng nhập đã tồn tại"`).
- **Dòng 46:** `}` — Đóng khối `if`.
- **Dòng 47:** Dòng trống phân tách sang bước chèn bản ghi mới.
- **Dòng 48:** `$hash = password_hash($password, PASSWORD_DEFAULT);` — Băm mật khẩu người dùng bằng thuật toán mặc định mạnh nhất của PHP (hiện là bcrypt). Mỗi lần băm kể cả cùng mật khẩu cũng tạo chuỗi khác nhau nhờ salt ngẫu nhiên.
- **Dòng 49–52:** Xây dựng câu lệnh SQL `INSERT INTO users(...) VALUES (...)` trên nhiều dòng cho dễ đọc: lưu 5 giá trị người dùng cung cấp (với mật khẩu là `$hash`) và cố định cột `role` là `'user'` để người đăng ký mới không bao giờ tự gán mình làm `'admin'`.
- **Dòng 53:** `$query = mysqli_query($conn, $sql);` — Chạy lệnh `INSERT` vào bảng `users`. Trả về `true` nếu thêm thành công, `false` nếu thất bại.
- **Dòng 54:** `return $query;` — Trả kết quả thành công/thất bại về cho trang gọi (`dangky.php`).
- **Dòng 55:** `}` — Đóng thân hàm `register_user`.
- **Dòng 56:** Dòng trống phân tách sang hàm cuối cùng.

#### Đoạn 4: Hàm nâng cấp hạng thành viên `upgrade_member_rank($user_id, $new_rank)` (Dòng 57–71)

```php
57: function upgrade_member_rank($user_id, $new_rank)
58: {
59:     global $conn;
60:     connect_db();
61: 
62:     $user_id = (int)$user_id;
63:     $new_rank = mysqli_real_escape_string($conn, $new_rank);
64:     $sql = "UPDATE users SET member_rank = '$new_rank' WHERE user_id = $user_id";
65:     $query = mysqli_query($conn, $sql);
66:     if ($query && isset($_SESSION['user'])) {
67:         $_SESSION['user']['member_rank'] = $new_rank;
68:     }
69:     return $query;
70: }
71: ?>
```

**Giải thích chi tiết từng dòng:**
- **Dòng 57:** `function upgrade_member_rank($user_id, $new_rank)` — Khai báo hàm cập nhật hạng thành viên mới cho một người dùng theo `user_id` (được gọi từ `thanhvien.php`).
- **Dòng 58:** `{` — Mở thân hàm.
- **Dòng 59:** `global $conn;` — Lấy biến kết nối DB toàn cục.
- **Dòng 60:** `connect_db();` — Mở kết nối tới MySQL.
- **Dòng 61:** Dòng trống phân tách.
- **Dòng 62:** `$user_id = (int)$user_id;` — Ép kiểu tường minh sang số nguyên `int` để chắc chắn `$user_id` là con số hợp lệ, chống SQL Injection tuyệt đối cho điều kiện `WHERE`.
- **Dòng 63:** `$new_rank = mysqli_real_escape_string($conn, $new_rank);` — Làm sạch tên hạng mới trước khi đưa vào câu lệnh SQL.
- **Dòng 64:** `$sql = "UPDATE users SET member_rank = '$new_rank' WHERE user_id = $user_id";` — Câu lệnh cập nhật cột `member_rank` cho đúng dòng có `user_id` tương ứng.
- **Dòng 65:** `$query = mysqli_query($conn, $sql);` — Thực thi câu lệnh `UPDATE`.
- **Dòng 66:** `if ($query && isset($_SESSION['user'])) {` — Kiểm tra nếu cập nhật CSDL thành công **và** người dùng đang có session đăng nhập.
- **Dòng 67:** `$_SESSION['user']['member_rank'] = $new_rank;` — **Dòng cực kỳ quan trọng!** Đồng bộ lại hạng thành viên ngay trong `$_SESSION['user']`. Nếu thiếu dòng này, CSDL đã đổi lên `'Vàng'`/`'Kim Cương'` nhưng giao diện header, `thanhvien.php` và chiết khấu ở `giohang.php` vẫn hiện hạng cũ cho đến khi người dùng đăng xuất đăng nhập lại!
- **Dòng 68:** `}` — Đóng khối `if`.
- **Dòng 69:** `return $query;` — Trả về `true`/`false` cho `thanhvien.php`.
- **Dòng 70:** `}` — Đóng thân hàm `upgrade_member_rank`.
- **Dòng 71:** `?>` — Đóng thẻ PHP kết thúc tệp `includes/auth.php`.

---

### TỆP 3: `login.php` (Toàn bộ 55 dòng)

> **Tổng quan tệp**: Hiển thị biểu mẫu đăng nhập và xử lý xác thực tài khoản thông qua hàm `login()` của `includes/auth.php`. Khi đăng nhập thành công, trang chuyển hướng về `index.php`; nếu có lỗi (bỏ trống hoặc sai thông tin), trang giữ lại tên đăng nhập đã gõ và hiện thông báo lỗi màu đỏ.

#### Đoạn 1: Xử lý logic đăng nhập phía máy chủ (Dòng 1–27)

```php
1: <?php
2: require_once 'includes/auth.php';
3: 
4: $page_title = 'Đăng nhập - Doof Food';
5: $error = '';
6: $username = '';
7: 
8: if ($_SERVER['REQUEST_METHOD'] === 'POST') {
9:     $username = trim($_POST['username'] ?? '');
10:     $password = $_POST['password'] ?? '';
11: 
12:     if (empty($username) || empty($password)) {
13:         $error = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu';
14:     } else {
15:         if (login($username, $password)) {
16:             disconnect_db();
17:             header('Location: index.php');
18:             exit;
19:         } else {
20:             $error = 'Sai tên đăng nhập hoặc mật khẩu';
21:         }
22:         disconnect_db();
23:     }
24: }
25: 
26: ob_start();
27: ?>
```

**Giải thích chi tiết từng dòng:**
- **Dòng 1:** `<?php` — Bắt đầu khối mã PHP.
- **Dòng 2:** `require_once 'includes/auth.php';` — Nhúng thư viện xác thực để bật `session_start()`, có hàm `login()` và có hàm `disconnect_db()` (từ `db.php`).
- **Dòng 3:** Dòng trống phân tách.
- **Dòng 4:** `$page_title = 'Đăng nhập - Doof Food';` — Đặt tiêu đề trang; biến này sẽ được `layouts/main.php` (dòng 20) đọc và in vào thẻ `<title>` trên tab trình duyệt.
- **Dòng 5:** `$error = '';` — Khởi tạo biến chuỗi rỗng lưu thông báo lỗi (nếu đăng nhập thất bại).
- **Dòng 6:** `$username = '';` — Khởi tạo biến rỗng lưu lại tên đăng nhập để khi nhập sai mật khẩu, người dùng không phải gõ lại tên đăng nhập.
- **Dòng 7:** Dòng trống phân tách.
- **Dòng 8:** `if ($_SERVER['REQUEST_METHOD'] === 'POST') {` — Kiểm tra xem người dùng có vừa bấm nút **"Đăng nhập"** gửi form bằng phương thức `POST` hay không (nếu mới mở trang lần đầu là `GET` thì bỏ qua toàn bộ khối này).
- **Dòng 9:** `$username = trim($_POST['username'] ?? '');` — Lấy dữ liệu từ ô input `name="username"`, dùng `?? ''` tránh lỗi nếu thiếu key, rồi dùng `trim()` cắt bỏ khoảng trắng thừa ở hai đầu chuỗi.
- **Dòng 10:** `$password = $_POST['password'] ?? '';` — Lấy mật khẩu người dùng nhập. Lưu ý **không** dùng `trim()` cho mật khẩu vì khoảng trắng có thể là một phần hợp lệ của mật khẩu.
- **Dòng 11:** Dòng trống phân tách.
- **Dòng 12:** `if (empty($username) || empty($password)) {` — Kiểm tra xác thực cơ bản: nếu tên đăng nhập **hoặc** (`||`) mật khẩu bị bỏ trống.
- **Dòng 13:** `$error = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu';` — Gán câu thông báo nhắc nhở vào `$error`.
- **Dòng 14:** `} else {` — Ngược lại, cả hai ô đều đã được nhập.
- **Dòng 15:** `if (login($username, $password)) {` — Gọi hàm `login()` trong `includes/auth.php` để kiểm tra tài khoản trong MySQL và gán `$_SESSION['user']`.
- **Dòng 16:** `disconnect_db();` — Đóng kết nối MySQL sạch sẽ trước khi rời khỏi trang.
- **Dòng 17:** `header('Location: index.php');` — Chuyển hướng trình duyệt sang trang chủ `index.php`.
- **Dòng 18:** `exit;` — Dừng thực thi script ngay để không render phần HTML bên dưới.
- **Dòng 19:** `} else {` — Nếu `login()` trả về `false`.
- **Dòng 20:** `$error = 'Sai tên đăng nhập hoặc mật khẩu';` — Thông báo lỗi chung (cố tình không nói rõ sai username hay sai password để tránh kẻ xấu dò tên tài khoản hợp lệ).
- **Dòng 21:** `}` — Đóng nhánh `else` của `if (login(...))`.
- **Dòng 22:** `disconnect_db();` — Đóng kết nối CSDL sau trường hợp đăng nhập thất bại (vì hàm `login()` đã mở kết nối).
- **Dòng 23:** `}` — Đóng nhánh `else` của kiểm tra rỗng.
- **Dòng 24:** `}` — Đóng khối `if ($_SERVER['REQUEST_METHOD'] === 'POST')`.
- **Dòng 25:** Dòng trống phân tách.
- **Dòng 26:** `ob_start();` — Bắt đầu bộ đệm đầu ra (*output buffering*) để gom toàn bộ HTML phía sau vào biến `$content` ở cuối tệp.
- **Dòng 27:** `?>` — Tạm đóng thẻ PHP để chuyển sang viết mã HTML giao diện.

#### Đoạn 2: Giao diện form đăng nhập & ghép vào Layout (Dòng 28–55)

```php
28: <main>
29:     <section class="booking-section">
30:         <h2>Đăng nhập tài khoản</h2>
31:         <?php if (!empty($_GET['registered'])): ?>
32:             <p style="color:green">Đăng ký thành công! Vui lòng đăng nhập.</p>
33:         <?php endif; ?>
34:         <?php if ($error): ?>
35:             <p style="color:red"><?= htmlspecialchars($error) ?></p>
36:         <?php endif; ?>
37:         <form method="post" action="login.php">
38:             <label for="username">Tên đăng nhập:</label>
39:             <input type="text" id="username" name="username" value="<?= htmlspecialchars($username) ?>" placeholder="Nhập tên đăng nhập">
40: 
41:             <label for="password">Mật khẩu:</label>
42:             <input type="password" id="password" name="password" placeholder="Nhập mật khẩu">
43: 
44:             <button type="submit">Đăng nhập</button>
45:         </form>
46:         <p style="margin-top:14px;">
47:             <a href="forgot-password.php">Quên mật khẩu?</a> |
48:             <a href="dangky.php">Chưa có tài khoản? Đăng ký ngay</a>
49:         </p>
50:     </section>
51: </main>
52: <?php
53: $content = ob_get_clean();
54: include 'layouts/main.php';
55: ?>
```

**Giải thích chi tiết từng dòng:**
- **Dòng 28:** `<main>` — Thẻ chứa nội dung chính của trang (được `style.css` dòng 35 giới hạn chiều rộng tối đa `1100px` và căn giữa).
- **Dòng 29:** `<section class="booking-section">` — Tái sử dụng class `.booking-section` từ `style.css` (dòng 449–462) để tạo khung thẻ trắng bo góc, rộng tối đa `640px`, có bóng đổ và tự căn form rộng 100% rất gọn đẹp.
- **Dòng 30:** `<h2>Đăng nhập tài khoản</h2>` — Tiêu đề hộp đăng nhập (được tô màu cam đỏ `--main`).
- **Dòng 31:** `<?php if (!empty($_GET['registered'])): ?>` — Kiểm tra xem trên URL có tham số `?registered=1` hay không (do `dangky.php` dòng 43 chuyển hướng sang sau khi đăng ký thành công).
- **Dòng 32:** `<p style="color:green">Đăng ký thành công! Vui lòng đăng nhập.</p>` — Nếu đúng, hiển thị dòng thông báo màu xanh lá chúc mừng.
- **Dòng 33:** `<?php endif; ?>` — Kết thúc khối `if` (dùng cú pháp thay thế `if ... endif;` rất sạch khi xen kẽ HTML).
- **Dòng 34:** `<?php if ($error): ?>` — Nếu biến `$error` khác rỗng.
- **Dòng 35:** `<p style="color:red"><?= htmlspecialchars($error) ?></p>` — Hiển thị nội dung lỗi bằng chữ đỏ; `<?= ... ?>` là cách viết tắt của `<?php echo ...; ?>`, bọc `htmlspecialchars()` để in an toàn.
- **Dòng 36:** `<?php endif; ?>` — Kết thúc khối `if ($error)`.
- **Dòng 37:** `<form method="post" action="login.php">` — Khai báo biểu mẫu gửi dữ liệu ẩn trong thân HTTP request (`method="post"`, an toàn hơn `get` vì mật khẩu không lộ trên thanh địa chỉ) về chính tệp `login.php`.
- **Dòng 38:** `<label for="username">Tên đăng nhập:</label>` — Nhãn mô tả gắn với ô input có `id="username"` (bấm vào chữ nhãn sẽ tự trỏ chuột vào ô nhập).
- **Dòng 39:** `<input type="text" id="username" name="username" value="<?= htmlspecialchars($username) ?>" placeholder="Nhập tên đăng nhập">` — Ô nhập tên đăng nhập. Thuộc tính `value` in lại biến `$username` đã qua `htmlspecialchars()` để giữ nguyên giá trị người dùng vừa gõ nếu có lỗi và chống XSS.
- **Dòng 40:** Dòng trống tạo độ thoáng giữa các cặp label-input.
- **Dòng 41:** `<label for="password">Mật khẩu:</label>` — Nhãn cho ô mật khẩu.
- **Dòng 42:** `<input type="password" id="password" name="password" placeholder="Nhập mật khẩu">` — Ô nhập mật khẩu (`type="password"` tự che ký tự thành dấu chấm tròn; cố tình không điền lại `value` để bảo mật).
- **Dòng 43:** Dòng trống phân tách.
- **Dòng 44:** `<button type="submit">Đăng nhập</button>` — Nút gửi form (`type="submit"`), tự nhận style nút cam toàn chiều rộng từ `style.css`.
- **Dòng 45:** `</form>` — Đóng thẻ biểu mẫu.
- **Dòng 46:** `<p style="margin-top:14px;">` — Đoạn văn chứa các liên kết hỗ trợ, cách phía trên nút `14px`.
- **Dòng 47:** `<a href="forgot-password.php">Quên mật khẩu?</a> |` — Link dẫn sang trang khôi phục mật khẩu.
- **Dòng 48:** `<a href="dangky.php">Chưa có tài khoản? Đăng ký ngay</a>` — Link dẫn sang trang đăng ký tài khoản mới.
- **Dòng 49:** `</p>` — Đóng thẻ đoạn văn.
- **Dòng 50:** `</section>` — Đóng khung `.booking-section`.
- **Dòng 51:** `</main>` — Đóng nội dung chính.
- **Dòng 52:** `<?php` — Mở lại khối PHP.
- **Dòng 53:** `$content = ob_get_clean();` — Lấy toàn bộ mã HTML từ dòng 28–51 lưu vào biến `$content` và xóa bộ đệm tạm.
- **Dòng 54:** `include 'layouts/main.php';` — Nhúng khung giao diện chung; khung này sẽ vẽ `<header>`, chèn `$content` vào giữa và vẽ `<footer>`.
- **Dòng 55:** `?>` — Kết thúc tệp `login.php`.

---

### TỆP 4: `dangky.php` (Toàn bộ 99 dòng)

> **Tổng quan tệp**: Cho phép khách tạo tài khoản thành viên mới (chọn hạng Bạc / Vàng / Kim Cương), hỗ trợ nhận sẵn hạng từ trang `thanhvien.php` qua tham số URL `?rank=...`, kiểm tra lỗi chi tiết cho từng trường nhập liệu, giữ nguyên thông tin hợp lệ đã gõ khi báo lỗi và chuyển sang `login.php?registered=1` khi đăng ký thành công.

#### Đoạn 1: Khởi tạo giá trị mặc định & nhận tham số `?rank=` từ URL (Dòng 1–17)

```php
1: <?php
2: require_once 'includes/auth.php';
3: 
4: $page_title = 'Đăng ký thành viên - Doof Food';
5: $errors = array();
6: $default_rank = $_GET['rank'] ?? 'Bạc';
7: if (!in_array($default_rank, array('Bạc', 'Vàng', 'Kim Cương'))) {
8:     $default_rank = 'Bạc';
9: }
10: 
11: $data = array(
12:     'username' => '',
13:     'fullname' => '',
14:     'phone' => '',
15:     'member_rank' => $default_rank
16: );
17: 
```

**Giải thích chi tiết từng dòng:**
- **Dòng 1:** `<?php` — Mở thẻ PHP.
- **Dòng 2:** `require_once 'includes/auth.php';` — Nhúng thư viện xác thực để dùng hàm `register_user()` và `disconnect_db()`.
- **Dòng 3:** Dòng trống phân tách.
- **Dòng 4:** `$page_title = 'Đăng ký thành viên - Doof Food';` — Đặt tiêu đề trang cho `<title>` trong `layouts/main.php`.
- **Dòng 5:** `$errors = array();` — Khởi tạo mảng rỗng chứa các thông báo lỗi theo từng trường (ví dụ `$errors['username']`, `$errors['password']`).
- **Dòng 6:** `$default_rank = $_GET['rank'] ?? 'Bạc';` — Đọc tham số `rank` trên thanh địa chỉ (ví dụ khi khách chưa đăng nhập bấm nút "Nâng cấp" gói Vàng ở `thanhvien.php`, họ được đưa tới `dangky.php?rank=Vàng`). Nếu không có tham số này thì mặc định là `'Bạc'`.
- **Dòng 7:** `if (!in_array($default_rank, array('Bạc', 'Vàng', 'Kim Cương'))) {` — Kiểm tra danh sách trắng (*whitelist*): đảm bảo giá trị `?rank=` phải nằm đúng trong 3 hạng hợp lệ. Nếu ai đó cố tình sửa URL thành `?rank=VIP` thì `in_array` trả về `false`.
- **Dòng 8:** `$default_rank = 'Bạc';` — Ép quay về hạng mặc định `'Bạc'` nếu giá trị trên URL không hợp lệ.
- **Dòng 9:** `}` — Đóng khối `if`.
- **Dòng 10:** Dòng trống phân tách.
- **Dòng 11–16:** Khởi tạo mảng `$data` chứa giá trị ban đầu của 4 trường trên form (`username`, `fullname`, `phone` để trống `''`, còn `member_rank` nhận `$default_rank`). Việc gom dữ liệu vào mảng `$data` giúp giữ lại giá trị người dùng đã nhập nếu form bị báo lỗi.
- **Dòng 17:** Dòng trống phân tách sang khối xử lý POST.

#### Đoạn 2: Xác thực dữ liệu form POST & gọi `register_user()` (Dòng 18–52)

```php
18: if ($_SERVER['REQUEST_METHOD'] === 'POST') {
19:     $data['username'] = trim($_POST['username'] ?? '');
20:     $data['fullname'] = trim($_POST['fullname'] ?? '');
21:     $data['phone'] = trim($_POST['phone'] ?? '');
22:     $data['member_rank'] = $_POST['member_rank'] ?? 'Bạc';
23:     $password = $_POST['password'] ?? '';
24:     $confirm_password = $_POST['confirm_password'] ?? '';
25: 
26:     if (empty($data['username'])) {
27:         $errors['username'] = 'Chưa nhập tên đăng nhập';
28:     }
29:     if (empty($data['fullname'])) {
30:         $errors['fullname'] = 'Chưa nhập họ tên';
31:     }
32:     if (empty($password)) {
33:         $errors['password'] = 'Chưa nhập mật khẩu';
34:     }
35:     if ($password !== $confirm_password) {
36:         $errors['confirm_password'] = 'Mật khẩu nhập lại không khớp';
37:     }
38: 
39:     if (empty($errors)) {
40:         $ok = register_user($data['username'], $password, $data['fullname'], $data['phone'], $data['member_rank']);
41:         disconnect_db();
42:         if ($ok) {
43:             header('Location: login.php?registered=1');
44:             exit;
45:         } else {
46:             $errors['username'] = 'Tên đăng nhập đã tồn tại';
47:         }
48:     }
49: }
50: 
51: ob_start();
52: ?>
```

**Giải thích chi tiết từng dòng:**
- **Dòng 18:** `if ($_SERVER['REQUEST_METHOD'] === 'POST') {` — Chỉ xử lý khi người dùng bấm nút **"Đăng ký"**.
- **Dòng 19–21:** Lấy và cắt khoảng trắng hai đầu cho `username`, `fullname`, `phone` từ `$_POST` rồi lưu vào mảng `$data`.
- **Dòng 22:** `$data['member_rank'] = $_POST['member_rank'] ?? 'Bạc';` — Lấy hạng thành viên từ thẻ `<select name="member_rank">`. *(Ghi chú nhỏ: ở đây chưa kiểm tra lại bằng `in_array` trên POST như đã làm ở GET dòng 7; đây là điểm cải tiến hay có thể nêu khi bảo vệ).*
- **Dòng 23–24:** Lấy mật khẩu (`$password`) và mật khẩu nhập lại (`$confirm_password`) từ `$_POST`.
- **Dòng 25:** Dòng trống phân tách sang bước kiểm tra lỗi (*validation*).
- **Dòng 26–28:** Nếu tên đăng nhập rỗng thì ghi lỗi `'Chưa nhập tên đăng nhập'` vào `$errors['username']`.
- **Dòng 29–31:** Nếu họ tên rỗng thì ghi lỗi `'Chưa nhập họ tên'` vào `$errors['fullname']`. *(Chú ý: số điện thoại `phone` là tùy chọn nên không bắt buộc kiểm tra rỗng).*
- **Dòng 32–34:** Nếu mật khẩu rỗng thì ghi lỗi `'Chưa nhập mật khẩu'` vào `$errors['password']`.
- **Dòng 35–37:** So sánh nghiêm ngặt (`!==`) giữa `$password` và `$confirm_password`; nếu khác nhau thì báo lỗi `'Mật khẩu nhập lại không khớp'` ở `$errors['confirm_password']`.
- **Dòng 38:** Dòng trống phân tách sang bước ghi CSDL.
- **Dòng 39:** `if (empty($errors)) {` — Chỉ gọi CSDL khi mảng `$errors` hoàn toàn rỗng (không có lỗi nào).
- **Dòng 40:** `$ok = register_user($data['username'], $password, $data['fullname'], $data['phone'], $data['member_rank']);` — Gọi hàm tạo tài khoản trong `includes/auth.php`, nhận về `true` (thành công) hoặc `false` (trùng username / lỗi SQL).
- **Dòng 41:** `disconnect_db();` — Đóng kết nối MySQL ngay sau khi truy vấn xong.
- **Dòng 42:** `if ($ok) {` — Nếu đăng ký thành công.
- **Dòng 43:** `header('Location: login.php?registered=1');` — Chuyển hướng sang `login.php` kèm tham số `?registered=1` để trang đăng nhập hiện thông báo xanh `"Đăng ký thành công! Vui lòng đăng nhập."`.
- **Dòng 44:** `exit;` — Kết thúc thực thi script ngay lập tức.
- **Dòng 45:** `} else {` — Nếu `$ok` là `false`.
- **Dòng 46:** `$errors['username'] = 'Tên đăng nhập đã tồn tại';` — Gán thông báo lỗi trùng tài khoản ngay dưới ô nhập tên đăng nhập.
- **Dòng 47:** `}` — Đóng nhánh `else`.
- **Dòng 48:** `}` — Đóng `if (empty($errors))`.
- **Dòng 49:** `}` — Đóng `if ($_SERVER['REQUEST_METHOD'] === 'POST')`.
- **Dòng 50:** Dòng trống phân tách.
- **Dòng 51:** `ob_start();` — Bật bộ đệm đầu ra để chuẩn bị thu thập HTML form đăng ký.
- **Dòng 52:** `?>` — Tạm đóng thẻ PHP.

#### Đoạn 3: Giao diện HTML form đăng ký & nhúng Layout (Dòng 53–99)

```php
53: <main>
54:     <section class="booking-section">
55:         <h2>Đăng ký tài khoản thành viên</h2>
56:         <form method="post" action="dangky.php">
57:             <label for="username">Tên đăng nhập:</label>
58:             <input type="text" id="username" name="username" value="<?= htmlspecialchars($data['username']) ?>" placeholder="Nhập tên đăng nhập">
59:             <?php if (!empty($errors['username'])): ?>
60:                 <span style="color:red"><?= htmlspecialchars($errors['username']) ?></span>
61:             <?php endif; ?>
62: 
63:             <label for="fullname">Họ và tên:</label>
64:             <input type="text" id="fullname" name="fullname" value="<?= htmlspecialchars($data['fullname']) ?>" placeholder="Nhập họ tên">
65:             <?php if (!empty($errors['fullname'])): ?>
66:                 <span style="color:red"><?= htmlspecialchars($errors['fullname']) ?></span>
67:             <?php endif; ?>
68: 
69:             <label for="phone">Số điện thoại:</label>
70:             <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($data['phone']) ?>" placeholder="Nhập số điện thoại">
71: 
72:             <label for="member_rank">Hạng thành viên:</label>
73:             <select id="member_rank" name="member_rank">
74:                 <option value="Bạc" <?= $data['member_rank'] === 'Bạc' ? 'selected' : '' ?>>Thành viên Bạc (Giảm 5%)</option>
75:                 <option value="Vàng" <?= $data['member_rank'] === 'Vàng' ? 'selected' : '' ?>>Thành viên Vàng (Giảm 10%)</option>
76:                 <option value="Kim Cương" <?= $data['member_rank'] === 'Kim Cương' ? 'selected' : '' ?>>Thành viên Kim Cương (Giảm 15%)</option>
77:             </select>
78: 
79:             <label for="password">Mật khẩu:</label>
80:             <input type="password" id="password" name="password" placeholder="Nhập mật khẩu">
81:             <?php if (!empty($errors['password'])): ?>
82:                 <span style="color:red"><?= htmlspecialchars($errors['password']) ?></span>
83:             <?php endif; ?>
84: 
85:             <label for="confirm_password">Nhập lại mật khẩu:</label>
86:             <input type="password" id="confirm_password" name="confirm_password" placeholder="Nhập lại mật khẩu">
87:             <?php if (!empty($errors['confirm_password'])): ?>
88:                 <span style="color:red"><?= htmlspecialchars($errors['confirm_password']) ?></span>
89:             <?php endif; ?>
90: 
91:             <button type="submit">Đăng ký</button>
92:         </form>
93:         <p style="margin-top:14px;"><a href="login.php">Đã có tài khoản? Đăng nhập</a></p>
94:     </section>
95: </main>
96: <?php
97: $content = ob_get_clean();
98: include 'layouts/main.php';
99: ?>
```

**Giải thích chi tiết từng dòng:**
- **Dòng 53:** `<main>` — Vùng nội dung chính.
- **Dòng 54:** `<section class="booking-section">` — Hộp form thẻ trắng căn giữa (`max-width: 640px`).
- **Dòng 55:** `<h2>Đăng ký tài khoản thành viên</h2>` — Tiêu đề form.
- **Dòng 56:** `<form method="post" action="dangky.php">` — Form gửi POST về chính tệp `dangky.php`.
- **Dòng 57–61:** Nhãn + ô nhập `username` (điền lại `$data['username']` qua `htmlspecialchars()`) và khối điều kiện `<?php if (!empty($errors['username'])): ?> ... <?php endif; ?>` hiển thị lỗi màu đỏ ngay dưới ô nếu có.
- **Dòng 62:** Dòng trống phân tách nhóm trường.
- **Dòng 63–67:** Nhãn + ô nhập `fullname` (điền lại `$data['fullname']`) và khối hiển thị lỗi `$errors['fullname']` màu đỏ.
- **Dòng 68:** Dòng trống phân tách.
- **Dòng 69–70:** Nhãn + ô nhập `phone` (điền lại `$data['phone']`; không có khối lỗi vì trường này không bắt buộc).
- **Dòng 71:** Dòng trống phân tách.
- **Dòng 72:** `<label for="member_rank">Hạng thành viên:</label>` — Nhãn cho hộp thả chọn hạng.
- **Dòng 73:** `<select id="member_rank" name="member_rank">` — Mở danh sách thả xuống chọn hạng thành viên.
- **Dòng 74:** `<option value="Bạc" ...>` — Lựa chọn hạng Bạc (Giảm 5%). Biểu thức 3 ngôi `<?= $data['member_rank'] === 'Bạc' ? 'selected' : '' ?>` sẽ in thuộc tính `selected` để tự chọn sẵn mục này nếu `$data['member_rank']` là `'Bạc'`.
- **Dòng 75:** Tương tự dòng 74 cho lựa chọn `'Vàng'` (Giảm 10%).
- **Dòng 76:** Tương tự dòng 74 cho lựa chọn `'Kim Cương'` (Giảm 15%).
- **Dòng 77:** `</select>` — Đóng danh sách chọn.
- **Dòng 78:** Dòng trống phân tách.
- **Dòng 79–83:** Nhãn + ô nhập mật khẩu (`type="password"`, `name="password"`) và khối hiển thị lỗi `$errors['password']`.
- **Dòng 84:** Dòng trống phân tách.
- **Dòng 85–89:** Nhãn + ô nhập lại mật khẩu (`type="password"`, `name="confirm_password"`) và khối hiển thị lỗi `$errors['confirm_password']`.
- **Dòng 90:** Dòng trống phân tách.
- **Dòng 91:** `<button type="submit">Đăng ký</button>` — Nút gửi form đăng ký.
- **Dòng 92:** `</form>` — Đóng form.
- **Dòng 93:** `<p style="margin-top:14px;"><a href="login.php">Đã có tài khoản? Đăng nhập</a></p>` — Liên kết quay lại trang đăng nhập nếu đã có tài khoản.
- **Dòng 94:** `</section>` — Đóng khung `.booking-section`.
- **Dòng 95:** `</main>` — Đóng thẻ `<main>`.
- **Dòng 96:** `<?php` — Mở lại PHP.
- **Dòng 97:** `$content = ob_get_clean();` — Lấy toàn bộ HTML dòng 53–95 lưu vào `$content`.
- **Dòng 98:** `include 'layouts/main.php';` — Ghép vào bố cục chung của website.
- **Dòng 99:** `?>` — Kết thúc tệp `dangky.php`.

---

### TỆP 5: `forgot-password.php` (Toàn bộ 44 dòng)

> **Tổng quan tệp**: Trang khôi phục mật khẩu phiên bản đơn giản cho đồ án môn học: người dùng nhập `username`, hệ thống cập nhật trực tiếp cột `password` trong bảng `users` về chuỗi băm của mật khẩu mặc định **`1234567`** và báo ngay trên màn hình.

#### Đoạn 1: Xử lý đặt lại mật khẩu trong CSDL (Dòng 1–26)

```php
1: <?php
2: require_once 'includes/db.php';
3: 
4: $page_title = 'Quên mật khẩu - Doof Food';
5: $message = '';
6: $is_error = false;
7: 
8: if ($_POST) {
9:     $username = trim($_POST['username'] ?? '');
10:     if ($username) {
11:         connect_db();
12:         $new_pass = password_hash('1234567', PASSWORD_DEFAULT);
13:         $username = mysqli_real_escape_string($conn, $username);
14:         $sql = "UPDATE users SET password = '$new_pass' WHERE username = '$username'";
15:         if (mysqli_query($conn, $sql) && mysqli_affected_rows($conn) > 0) {
16:             $message = "Mật khẩu đã được đặt lại thành: <strong>1234567</strong>";
17:         } else {
18:             $message = "Không tìm thấy người dùng.";
19:             $is_error = true;
20:         }
21:         disconnect_db();
22:     }
23: }
24: 
25: ob_start();
26: ?>
```

**Giải thích chi tiết từng dòng:**
- **Dòng 1:** `<?php` — Mở thẻ PHP.
- **Dòng 2:** `require_once 'includes/db.php';` — Nhúng trực tiếp `includes/db.php` (không nhúng `auth.php` vì trang này tự chạy câu `UPDATE` đơn lẻ). Lưu ý thú vị: tuy `session_start()` chưa chạy ở đây, nhưng vì dòng 25 dùng `ob_start()` gom đầu ra nên tới dòng 43 khi `layouts/main.php` gọi `session_start()`, header HTTP vẫn chưa gửi đi nên không hề bị lỗi!
- **Dòng 3:** Dòng trống phân tách.
- **Dòng 4:** `$page_title = 'Quên mật khẩu - Doof Food';` — Tiêu đề trang.
- **Dòng 5:** `$message = '';` — Chuỗi chứa thông báo kết quả (thành công hoặc lỗi).
- **Dòng 6:** `$is_error = false;` — Cờ boolean đánh dấu thông báo là lỗi (`true` → chữ đỏ) hay thành công (`false` → chữ xanh lá).
- **Dòng 7:** Dòng trống phân tách.
- **Dòng 8:** `if ($_POST) {` — Kiểm tra nếu mảng `$_POST` không rỗng (tức người dùng đã gửi form).
- **Dòng 9:** `$username = trim($_POST['username'] ?? '');` — Lấy tên đăng nhập và cắt khoảng trắng hai đầu.
- **Dòng 10:** `if ($username) {` — Chỉ xử lý khi `$username` khác chuỗi rỗng.
- **Dòng 11:** `connect_db();` — Mở kết nối tới CSDL `doof_food` (tạo biến `$conn` ở phạm vi toàn cục vì đang đứng ngoài hàm).
- **Dòng 12:** `$new_pass = password_hash('1234567', PASSWORD_DEFAULT);` — Băm mật khẩu cố định `'1234567'` bằng bcrypt để lưu vào CSDL đúng định dạng mà `password_verify()` ở `login.php` kiểm tra được.
- **Dòng 13:** `$username = mysqli_real_escape_string($conn, $username);` — Làm sạch `$username` chống SQL Injection.
- **Dòng 14:** `$sql = "UPDATE users SET password = '$new_pass' WHERE username = '$username'";` — Câu lệnh cập nhật mật khẩu mới cho tài khoản có `username` khớp.
- **Dòng 15:** `if (mysqli_query($conn, $sql) && mysqli_affected_rows($conn) > 0) {` — Thực thi câu lệnh `UPDATE` **và** kiểm tra số dòng thực sự bị ảnh hưởng (`mysqli_affected_rows($conn) > 0`). Tại sao phải kiểm tra `> 0`? Vì nếu `username` không tồn tại, câu `UPDATE` vẫn chạy thành công (`mysqli_query` trả `true`) nhưng số dòng thay đổi bằng `0`! (Vì mỗi lần gọi `password_hash('1234567', ...)` tạo ra một chuỗi muối ngẫu nhiên khác nhau, nên nếu tài khoản tồn tại, giá trị mới luôn khác giá trị cũ và `affected_rows` luôn là `1`).
- **Dòng 16:** `$message = "Mật khẩu đã được đặt lại thành: <strong>1234567</strong>";` — Gán thông báo thành công có thẻ `<strong>` in đậm mật khẩu mới.
- **Dòng 17:** `} else {` — Nếu truy vấn lỗi hoặc `affected_rows == 0` (không có tài khoản nào tên như vậy).
- **Dòng 18:** `$message = "Không tìm thấy người dùng.";` — Thông báo không tìm thấy tài khoản.
- **Dòng 19:** `$is_error = true;` — Bật cờ lỗi để hiển thị chữ màu đỏ ở dòng 31.
- **Dòng 20:** `}` — Đóng nhánh `else`.
- **Dòng 21:** `disconnect_db();` — Đóng kết nối MySQL.
- **Dòng 22:** `}` — Đóng `if ($username)`.
- **Dòng 23:** `}` — Đóng `if ($_POST)`.
- **Dòng 24:** Dòng trống phân tách.
- **Dòng 25:** `ob_start();` — Bật bộ đệm đầu ra.
- **Dòng 26:** `?>` — Tạm đóng thẻ PHP.

#### Đoạn 2: Giao diện form quên mật khẩu & ghép Layout (Dòng 27–44)

```php
27: <main>
28:     <section class="booking-section">
29:         <h2>Quên mật khẩu</h2>
30:         <?php if ($message): ?>
31:             <p style="color:<?= $is_error ? 'red' : 'green' ?>"><?php echo $message; ?></p>
32:         <?php endif; ?>
33:         <form method="post">
34:             <p>Nhập tên đăng nhập để khôi phục mật khẩu:</p>
35:             <p><input type="text" name="username" placeholder="Tên đăng nhập" required></p>
36:             <p><button type="submit">Khôi phục</button></p>
37:             <p><a href="login.php">Quay lại đăng nhập</a></p>
38:         </form>
39:     </section>
40: </main>
41: <?php
42: $content = ob_get_clean();
43: include 'layouts/main.php';
44: ?>
```

**Giải thích chi tiết từng dòng:**
- **Dòng 27:** `<main>` — Vùng nội dung chính.
- **Dòng 28:** `<section class="booking-section">` — Thẻ form trắng căn giữa.
- **Dòng 29:** `<h2>Quên mật khẩu</h2>` — Tiêu đề hộp form.
- **Dòng 30:** `<?php if ($message): ?>` — Nếu đã có thông báo kết quả thì mới in thẻ `<p>`.
- **Dòng 31:** `<p style="color:<?= $is_error ? 'red' : 'green' ?>"><?php echo $message; ?></p>` — Dùng toán tử 3 ngôi chọn màu chữ `red` nếu `$is_error` là `true`, ngược lại là `green`. Ở đây dùng `echo $message;` trực tiếp (không bọc `htmlspecialchars`) để trình duyệt hiển thị thẻ `<strong>1234567</strong>` in đậm; điều này an toàn vì `$message` hoàn toàn là chuỗi cố định do server tạo, không chứa dữ liệu người dùng nhập.
- **Dòng 32:** `<?php endif; ?>` — Đóng khối `if ($message)`.
- **Dòng 33:** `<form method="post">` — Biểu mẫu POST gửi về chính trang hiện tại (bỏ qua thuộc tính `action` thì trình duyệt mặc định gửi về đúng URL hiện tại là `forgot-password.php`).
- **Dòng 34:** `<p>Nhập tên đăng nhập để khôi phục mật khẩu:</p>` — Dòng hướng dẫn ngắn cho người dùng.
- **Dòng 35:** `<p><input type="text" name="username" placeholder="Tên đăng nhập" required></p>` — Ô nhập tên đăng nhập có thuộc tính HTML5 `required` (trình duyệt tự chặn nếu để trống).
- **Dòng 36:** `<p><button type="submit">Khôi phục</button></p>` — Nút gửi yêu cầu đặt lại mật khẩu.
- **Dòng 37:** `<p><a href="login.php">Quay lại đăng nhập</a></p>` — Liên kết quay về trang đăng nhập sau khi đã lấy lại mật khẩu.
- **Dòng 38:** `</form>` — Đóng thẻ form.
- **Dòng 39:** `</section>` — Đóng khung `.booking-section`.
- **Dòng 40:** `</main>` — Đóng thẻ `<main>`.
- **Dòng 41:** `<?php` — Mở lại PHP.
- **Dòng 42:** `$content = ob_get_clean();` — Thu thập HTML dòng 27–40 vào `$content`.
- **Dòng 43:** `include 'layouts/main.php';` — Nhúng bố cục dùng chung.
- **Dòng 44:** `?>` — Kết thúc tệp `forgot-password.php`.

---

### TỆP 6: `logout.php` (Toàn bộ 6 dòng)

> **Tổng quan tệp**: Tệp ngắn nhất trong dự án, chỉ làm đúng một việc: hủy phiên đăng nhập hiện tại và đưa người dùng về trang `login.php`.

```php
1: <?php
2: session_start();
3: session_destroy();
4: header('Location: login.php');
5: exit;
6: ?>
```

**Giải thích chi tiết từng dòng:**
- **Dòng 1:** `<?php` — Mở thẻ PHP.
- **Dòng 2:** `session_start();` — Bắt buộc phải gọi `session_start()` trước khi hủy, để PHP biết phiên (session ID) hiện tại của trình duyệt là phiên nào mà xóa!
- **Dòng 3:** `session_destroy();` — Xóa toàn bộ dữ liệu phiên làm việc đã lưu trên máy chủ (bao gồm cả `$_SESSION['user']`, `$_SESSION['cart']`, `$_SESSION['voucher']` của phiên đó).
- **Dòng 4:** `header('Location: login.php');` — Gửi lệnh chuyển hướng trình duyệt về trang đăng nhập `login.php`.
- **Dòng 5:** `exit;` — Dừng thực thi script ngay sau khi chuyển hướng.
- **Dòng 6:** `?>` — Kết thúc tệp `logout.php`.

---

### TỆP 7: `thanhvien.php` (Toàn bộ 204 dòng)

> **Tổng quan tệp**: Đây là tệp chức năng phong phú nhất của Đức Dũng, kết hợp cả **PHP xử lý nghiệp vụ nâng cấp hạng**, **HTML hiển thị 3 thẻ thành viên với trạng thái động theo hạng hiện tại**, **Modal Popup chọn hình thức thanh toán (Tiền mặt / Chuyển khoản QR)** và **JavaScript mở/đóng popup động**. Điểm đặc sắc là cơ chế **đánh dấu gói hiện tại (`current-rank`)**, **khóa không cho hạ gói ở cả giao diện lẫn máy chủ** (dùng thang điểm `Bạc=1`, `Vàng=2`, `Kim Cương=3`).

#### Đoạn 1: Định nghĩa cấp bậc, bảng giá & xử lý POST nâng cấp hạng (Dòng 1–50)

```php
1: <?php
2: require_once 'includes/auth.php';
3: $page_title = 'Ưu đãi thành viên - Doof Food';
4: 
5: $rank_levels = array(
6:     'Bạc' => 1,
7:     'Vàng' => 2,
8:     'Kim Cương' => 3
9: );
10: 
11: $rank_prices = array(
12:     'Bạc' => '49.000đ / tháng',
13:     'Vàng' => '99.000đ / tháng',
14:     'Kim Cương' => '199.000đ / tháng'
15: );
16: 
17: $is_logged_in = isset($_SESSION['user']);
18: $current_rank = $is_logged_in ? $_SESSION['user']['member_rank'] : '';
19: $current_level = isset($rank_levels[$current_rank]) ? $rank_levels[$current_rank] : 0;
20: 
21: $message = '';
22: $error = '';
23: 
24: if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['confirm_upgrade'])) {
25:     if (!$is_logged_in) {
26:         header('Location: login.php');
27:         exit;
28:     }
29: 
30:     $target_rank = $_POST['target_rank'] ?? '';
31:     $pay_method = $_POST['pay_method'] ?? 'Tiền mặt';
32: 
33:     if (!isset($rank_levels[$target_rank])) {
34:         $error = 'Gói thành viên không hợp lệ.';
35:     } elseif ($rank_levels[$target_rank] <= $current_level) {
36:         $error = 'Không thể nâng cấp gói bé hơn hoặc bằng hạng hiện tại.';
37:     } else {
38:         if (upgrade_member_rank($_SESSION['user']['user_id'], $target_rank)) {
39:             $current_rank = $target_rank;
40:             $current_level = $rank_levels[$target_rank];
41:             $message = 'Nâng cấp lên Thành viên ' . $target_rank . ' (' . $pay_method . ') thành công!';
42:         } else {
43:             $error = 'Có lỗi xảy ra, vui lòng thử lại.';
44:         }
45:         disconnect_db();
46:     }
47: }
48: 
49: ob_start();
50: ?>
```

**Giải thích chi tiết từng dòng:**
- **Dòng 1:** `<?php` — Mở thẻ PHP.
- **Dòng 2:** `require_once 'includes/auth.php';` — Nhúng thư viện xác thực để bật session và lấy hàm `upgrade_member_rank()` cùng `disconnect_db()`.
- **Dòng 3:** `$page_title = 'Ưu đãi thành viên - Doof Food';` — Đặt tiêu đề cho trang.
- **Dòng 4:** Dòng trống phân tách.
- **Dòng 5–9:** Khai báo mảng ánh xạ `$rank_levels` quy đổi tên hạng (dạng chữ) sang cấp độ số nguyên: `'Bạc' => 1`, `'Vàng' => 2`, `'Kim Cương' => 3`. Quy đổi ra số giúp so sánh lớn hơn / nhỏ hơn / bằng cực kỳ dễ dàng để chặn hạ gói!
- **Dòng 10:** Dòng trống phân tách.
- **Dòng 11–15:** Khai báo mảng bảng giá `$rank_prices` lưu chuỗi hiển thị giá tiền hàng tháng cho từng hạng (`49.000đ`, `99.000đ`, `199.000đ`) để dùng thống nhất trên thẻ và trong popup.
- **Dòng 16:** Dòng trống phân tách.
- **Dòng 17:** `$is_logged_in = isset($_SESSION['user']);` — Lưu trạng thái boolean: `true` nếu đã đăng nhập, `false` nếu là khách vãng lai.
- **Dòng 18:** `$current_rank = $is_logged_in ? $_SESSION['user']['member_rank'] : '';` — Nếu đã đăng nhập thì lấy tên hạng hiện tại từ session; nếu chưa thì để chuỗi rỗng `''`.
- **Dòng 19:** `$current_level = isset($rank_levels[$current_rank]) ? $rank_levels[$current_rank] : 0;` — Tra cứu số cấp độ tương ứng (`1`, `2`, `3`); nếu chưa đăng nhập (hoặc hạng lạ không có trong mảng) thì nhận giá trị `0`.
- **Dòng 20:** Dòng trống phân tách.
- **Dòng 21–22:** Khởi tạo hai biến rỗng `$message` (thông báo thành công chữ xanh) và `$error` (thông báo lỗi chữ đỏ).
- **Dòng 23:** Dòng trống phân tách sang khối xử lý POST.
- **Dòng 24:** `if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['confirm_upgrade'])) {` — Chỉ chạy khi người dùng bấm nút **"Xác nhận nâng cấp"** (`name="confirm_upgrade" value="1"` ở dòng 185) bên trong popup.
- **Dòng 25–28:** Kiểm tra lại ở phía máy chủ: nếu chưa đăng nhập (`!$is_logged_in`), lập tức chuyển hướng về `login.php` và `exit;` (tránh bị gửi request POST trái phép bằng công cụ bên ngoài).
- **Dòng 29:** Dòng trống phân tách.
- **Dòng 30:** `$target_rank = $_POST['target_rank'] ?? '';` — Lấy tên gói muốn nâng cấp từ thẻ `<input type="hidden" name="target_rank">` (dòng 153).
- **Dòng 31:** `$pay_method = $_POST['pay_method'] ?? 'Tiền mặt';` — Lấy phương thức thanh toán khách chọn trong popup (`'Tiền mặt'` hoặc `'Chuyển khoản QR'`).
- **Dòng 32:** Dòng trống phân tách sang bước kiểm tra nghiệp vụ phía server.
- **Dòng 33–34:** Nếu `$target_rank` không tồn tại trong `$rank_levels` (ví dụ ai đó sửa Inspect Element thành `'Siêu VIP'`), gán lỗi `'Gói thành viên không hợp lệ.'`.
- **Dòng 35–36:** `elseif ($rank_levels[$target_rank] <= $current_level)` — **Chốt chặn bảo mật phía máy chủ chống hạ gói / nâng trùng gói**: dù người dùng có bật DevTools bỏ thuộc tính `disabled` trên nút HTML để cố tình gửi gói thấp hơn hoặc bằng gói đang dùng, server vẫn so sánh cấp độ và từ chối!
- **Dòng 37:** `} else {` — Gói mục tiêu hoàn toàn hợp lệ và cao hơn hạng hiện tại.
- **Dòng 38:** `if (upgrade_member_rank($_SESSION['user']['user_id'], $target_rank)) {` — Gọi hàm cập nhật bảng `users` trong MySQL đồng thời cập nhật `$_SESSION['user']['member_rank']`.
- **Dòng 39–40:** Cập nhật luôn hai biến cục bộ `$current_rank` và `$current_level` ngay trong lần tải trang này để 3 thẻ bên dưới lập tức đổi viền đậm (`current-rank`), đổi nút thành `"Đang sử dụng"` / `"Không thể hạ gói"` mà không cần tải lại trang lần nữa!
- **Dòng 41:** `$message = 'Nâng cấp lên Thành viên ' . $target_rank . ' (' . $pay_method . ') thành công!';` — Ghép chuỗi thông báo chúc mừng kèm tên gói và hình thức thanh toán.
- **Dòng 42–44:** Nhánh `else` phòng trường hợp câu SQL gặp lỗi kỹ thuật.
- **Dòng 45:** `disconnect_db();` — Đóng kết nối MySQL.
- **Dòng 46:** `}` — Đóng nhánh `else` lớn.
- **Dòng 47:** `}` — Đóng khối `if ($_SERVER['REQUEST_METHOD'] === 'POST' ...)`.
- **Dòng 48:** Dòng trống phân tách.
- **Dòng 49:** `ob_start();` — Bắt đầu gom HTML giao diện vào bộ đệm.
- **Dòng 50:** `?>` — Tạm đóng thẻ PHP.

#### Đoạn 2: Banner, thông báo kết quả & Thẻ Thành viên Bạc (Dòng 51–90)

```php
51: <main>
52:     <section class="member-banner">
53:         <h1>HẠNG THÀNH VIÊN DOOF FOOD</h1>
54:         <p>Đồng hành cùng Doof Food và tận hưởng những đặc quyền dành riêng cho từng hạng thành viên.</p>
55:     </section>
56: 
57:     <?php if ($message): ?>
58:         <p style="color:green; font-weight:bold; text-align:center;"><?= htmlspecialchars($message) ?></p>
59:     <?php endif; ?>
60:     <?php if ($error): ?>
61:         <p style="color:red; font-weight:bold; text-align:center;"><?= htmlspecialchars($error) ?></p>
62:     <?php endif; ?>
63: 
64:     <section class="member-section">
65:         <h2>CÁC HẠNG THÀNH VIÊN</h2>
66:         <div class="member-list">
67:             <article class="member-card silver <?= $current_rank === 'Bạc' ? 'current-rank' : '' ?>">
68:                 <div class="member-icon">🥈</div>
69:                 <h3>THÀNH VIÊN BẠC</h3>
70:                 <?php if ($current_rank === 'Bạc'): ?>
71:                     <p style="color:#ee4d2d; font-weight:bold;">★ Hạng hiện tại của bạn</p>
72:                 <?php endif; ?>
73:                 <p class="member-desc">Hạng thành viên cơ bản</p>
74:                 <p style="font-size:20px; font-weight:bold; color:#ee4d2d;"><?= $rank_prices['Bạc'] ?></p>
75:                 <div class="member-benefits">
76:                     <p>✓ Giảm giá 5% cho đơn hàng</p>
77:                     <p>✓ Tích lũy điểm thưởng</p>
78:                     <p>✓ Nhận thông tin khuyến mãi</p>
79:                 </div>
80:                 <?php if (!$is_logged_in): ?>
81:                     <button class="member-register" type="button" onclick="window.location.href='dangky.php?rank=Bạc'">Nâng cấp</button>
82:                 <?php elseif ($current_level == 1): ?>
83:                     <button class="member-register" type="button" disabled style="background:#4caf50; cursor:default;">Đang sử dụng</button>
84:                 <?php elseif ($current_level > 1): ?>
85:                     <button class="member-register" type="button" disabled style="background:#ccc; color:#666; cursor:not-allowed;">Không thể hạ gói</button>
86:                 <?php else: ?>
87:                     <button class="member-register" type="button" onclick="moBangNangCap('Bạc', '<?= $rank_prices['Bạc'] ?>')">Nâng cấp</button>
88:                 <?php endif; ?>
89:             </article>
90: 
```

**Giải thích chi tiết từng dòng:**
- **Dòng 51:** `<main>` — Vùng chứa chính của trang.
- **Dòng 52–55:** Khối banner đầu trang `.member-banner` (nền gradient cam đỏ rực rỡ định nghĩa ở `style.css` dòng 197–206) gồm tiêu đề `<h1>` và đoạn mô tả `<p>`.
- **Dòng 56:** Dòng trống phân tách.
- **Dòng 57–59:** Nếu biến `$message` có nội dung (nâng cấp thành công), hiển thị dòng thông báo căn giữa, chữ xanh lá đậm, đã qua `htmlspecialchars()`.
- **Dòng 60–62:** Nếu biến `$error` có nội dung, hiển thị dòng thông báo lỗi căn giữa, chữ đỏ đậm.
- **Dòng 63:** Dòng trống phân tách.
- **Dòng 64–66:** Mở khung thẻ trắng `.member-section`, tiêu đề `<h2>` và lưới CSS Grid `.member-list` (3 cột tự co giãn trên máy tính, 1 cột trên điện thoại).
- **Dòng 67:** `<article class="member-card silver <?= $current_rank === 'Bạc' ? 'current-rank' : '' ?>">` — Thẻ Thành viên Bạc. Toán tử 3 ngôi kiểm tra nếu hạng hiện tại là `'Bạc'` thì tự động gắn thêm class `current-rank` (trong `style.css` dòng 265–266 class này làm viền dày `5px`, đổi sang xám đậm `#5c6670` và tăng bóng đổ nổi bật hẳn lên).
- **Dòng 68:** `<div class="member-icon">🥈</div>` — Biểu tượng huy chương bạc cỡ lớn (`48px`).
- **Dòng 69:** `<h3>THÀNH VIÊN BẠC</h3>` — Tên gói.
- **Dòng 70–72:** Nếu đang là hạng `'Bạc'`, hiển thị thêm nhãn ngôi sao màu cam đỏ `"★ Hạng hiện tại của bạn"`.
- **Dòng 73:** `<p class="member-desc">Hạng thành viên cơ bản</p>` — Mô tả ngắn màu xám nhạt.
- **Dòng 74:** In giá gói từ mảng `$rank_prices['Bạc']` (`49.000đ / tháng`) bằng chữ cỡ `20px`, đậm, màu cam chủ đạo.
- **Dòng 75–79:** Khối `.member-benefits` (căn lề trái) liệt kê 3 quyền lợi của hạng Bạc, nổi bật nhất là **Giảm giá 5% cho đơn hàng** (khớp với `giohang.php`).
- **Dòng 80–88:** Logic 4 trạng thái cho nút bấm trên thẻ Bạc (cấp độ `1`):
  - **Dòng 80–81 (`!$is_logged_in`):** Chưa đăng nhập → Hiện nút **"Nâng cấp"**, khi bấm chuyển sang `dangky.php?rank=Bạc` để đăng ký mới với hạng Bạc chọn sẵn.
  - **Dòng 82–83 (`$current_level == 1`):** Đang ở hạng Bạc → Hiện nút xanh lá (`#4caf50`), thuộc tính `disabled` (không bấm được), con trỏ chuột `default`, chữ **"Đang sử dụng"**.
  - **Dòng 84–85 (`$current_level > 1`):** Đang ở hạng Vàng (`2`) hoặc Kim Cương (`3`) → Hiện nút xám (`#ccc`), `disabled`, con trỏ `not-allowed` (biểu tượng cấm), chữ **"Không thể hạ gói"**.
  - **Dòng 86–88 (`else`):** Trường hợp dự phòng nếu người dùng đã đăng nhập nhưng cấp độ là `0` (dữ liệu hạng bị trống) → Cho bấm mở popup `moBangNangCap('Bạc', '49.000đ / tháng')`.
- **Dòng 89:** `</article>` — Đóng thẻ Thành viên Bạc.
- **Dòng 90:** Dòng trống phân tách sang thẻ Vàng.

#### Đoạn 3: Thẻ Thành viên Vàng & Thẻ Thành viên Kim Cương (Dòng 91–141)

```php
91:             <article class="member-card gold <?= $current_rank === 'Vàng' ? 'current-rank' : '' ?>">
92:                 <div class="member-icon">🥇</div>
93:                 <h3>THÀNH VIÊN VÀNG</h3>
94:                 <?php if ($current_rank === 'Vàng'): ?>
95:                     <p style="color:#ee4d2d; font-weight:bold;">★ Hạng hiện tại của bạn</p>
96:                 <?php endif; ?>
97:                 <p class="member-desc">Hạng thành viên cao cấp</p>
98:                 <p style="font-size:20px; font-weight:bold; color:#ee4d2d;"><?= $rank_prices['Vàng'] ?></p>
99:                 <div class="member-benefits">
100:                     <p>✓ Giảm giá 10% cho đơn hàng</p>
101:                     <p>✓ Tích lũy điểm thưởng</p>
102:                     <p>✓ Nhận voucher sinh nhật</p>
103:                     <p>✓ Ưu tiên nhận khuyến mãi</p>
104:                 </div>
105:                 <?php if (!$is_logged_in): ?>
106:                     <button class="member-register" type="button" onclick="window.location.href='dangky.php?rank=Vàng'">Nâng cấp</button>
107:                 <?php elseif ($current_level == 2): ?>
108:                     <button class="member-register" type="button" disabled style="background:#4caf50; cursor:default;">Đang sử dụng</button>
109:                 <?php elseif ($current_level > 2): ?>
110:                     <button class="member-register" type="button" disabled style="background:#ccc; color:#666; cursor:not-allowed;">Không thể hạ gói</button>
111:                 <?php else: ?>
112:                     <button class="member-register" type="button" onclick="moBangNangCap('Vàng', '<?= $rank_prices['Vàng'] ?>')">Nâng cấp</button>
113:                 <?php endif; ?>
114:             </article>
115: 
116:             <article class="member-card diamond <?= $current_rank === 'Kim Cương' ? 'current-rank' : '' ?>">
117:                 <div class="member-icon">💎</div>
118:                 <h3>THÀNH VIÊN KIM CƯƠNG</h3>
119:                 <?php if ($current_rank === 'Kim Cương'): ?>
120:                     <p style="color:#ee4d2d; font-weight:bold;">★ Hạng hiện tại của bạn</p>
121:                 <?php endif; ?>
122:                 <p class="member-desc">Hạng thành viên đặc biệt</p>
123:                 <p style="font-size:20px; font-weight:bold; color:#ee4d2d;"><?= $rank_prices['Kim Cương'] ?></p>
124:                 <div class="member-benefits">
125:                     <p>✓ Giảm giá 15% cho đơn hàng</p>
126:                     <p>✓ Tích lũy điểm thưởng</p>
127:                     <p>✓ Nhận voucher đặc biệt</p>
128:                     <p>✓ Ưu tiên hỗ trợ khách hàng</p>
129:                     <p>✓ Nhận ưu đãi độc quyền</p>
130:                 </div>
131:                 <?php if (!$is_logged_in): ?>
132:                     <button class="member-register" type="button" onclick="window.location.href='dangky.php?rank=Kim Cương'">Nâng cấp</button>
133:                 <?php elseif ($current_level == 3): ?>
134:                     <button class="member-register" type="button" disabled style="background:#4caf50; cursor:default;">Đang sử dụng</button>
135:                 <?php else: ?>
136:                     <button class="member-register" type="button" onclick="moBangNangCap('Kim Cương', '<?= $rank_prices['Kim Cương'] ?>')">Nâng cấp</button>
137:                 <?php endif; ?>
138:             </article>
139:         </div>
140:     </section>
141: </main>
```

**Giải thích chi tiết từng dòng:**
- **Dòng 91:** Mở thẻ Thành viên Vàng với class `gold` (viền vàng `#f5b301`), tự thêm `current-rank` nếu `$current_rank === 'Vàng'` (lúc đó viền dày `5px` màu vàng đậm `#d49600`).
- **Dòng 92–93:** Biểu tượng huy chương vàng `🥇` và tiêu đề `THÀNH VIÊN VÀNG`.
- **Dòng 94–96:** Hiện nhãn `"★ Hạng hiện tại của bạn"` nếu đang là hạng Vàng.
- **Dòng 97–98:** Mô tả ngắn và giá `$rank_prices['Vàng']` (`99.000đ / tháng`).
- **Dòng 99–104:** Liệt kê 4 quyền lợi của hạng Vàng (nổi bật: **Giảm giá 10% cho đơn hàng**, voucher sinh nhật, ưu tiên khuyến mãi).
- **Dòng 105–113:** Logic 4 nhánh nút bấm của hạng Vàng (cấp độ `2`):
  - Chưa đăng nhập (dòng 105–106) → sang `dangky.php?rank=Vàng`.
  - Đang là Vàng (`$current_level == 2`, dòng 107–108) → nút xanh `"Đang sử dụng"` (`disabled`).
  - Đang là Kim Cương (`$current_level > 2`, dòng 109–110) → nút xám `"Không thể hạ gói"` (`disabled`).
  - Đang là Bạc hoặc cấp `0` (`else`, dòng 111–112) → nút cam `"Nâng cấp"` gọi hàm JS `moBangNangCap('Vàng', '99.000đ / tháng')`.
- **Dòng 114:** `</article>` — Đóng thẻ Thành viên Vàng.
- **Dòng 115:** Dòng trống phân tách sang thẻ Kim Cương.
- **Dòng 116:** Mở thẻ Thành viên Kim Cương với class `diamond` (viền xanh dương sáng `#38b6ff`), thêm `current-rank` nếu đang ở hạng Kim Cương (viền dày `5px` màu xanh đậm `#0077cc`).
- **Dòng 117–118:** Biểu tượng kim cương `💎` và tiêu đề `THÀNH VIÊN KIM CƯƠNG`.
- **Dòng 119–121:** Hiện nhãn `"★ Hạng hiện tại của bạn"` nếu đang ở hạng Kim Cương.
- **Dòng 122–123:** Mô tả ngắn và giá `$rank_prices['Kim Cương']` (`199.000đ / tháng`).
- **Dòng 124–130:** Liệt kê 5 quyền lợi cao cấp nhất (nổi bật: **Giảm giá 15% cho đơn hàng**, voucher đặc biệt, ưu tiên hỗ trợ, ưu đãi độc quyền).
- **Dòng 131–137:** Logic 3 nhánh nút bấm cho hạng Kim Cương (cấp độ `3` — cao nhất nên không cần nhánh `$current_level > 3` "Không thể hạ gói"):
  - Chưa đăng nhập (dòng 131–132) → sang `dangky.php?rank=Kim Cương`.
  - Đang là Kim Cương (`$current_level == 3`, dòng 133–134) → nút xanh `"Đang sử dụng"` (`disabled`).
  - Đang là Bạc hoặc Vàng (`else`, dòng 135–136) → nút cam `"Nâng cấp"` gọi JS `moBangNangCap('Kim Cương', '199.000đ / tháng')`.
- **Dòng 138:** `</article>` — Đóng thẻ Kim Cương.
- **Dòng 139:** `</div>` — Đóng lưới `.member-list`.
- **Dòng 140:** `</section>` — Đóng khung `.member-section`.
- **Dòng 141:** `</main>` — Đóng nội dung chính.

#### Đoạn 4: Hộp thoại Popup xác nhận nâng cấp & chọn thanh toán (Dòng 142–190)

```php
142: 
143: <div class="popup-overlay" id="popup-nangcap">
144:     <div class="popup-container">
145:         <div class="popup-header">
146:             <div>
147:                 <h2>Nâng cấp gói thành viên</h2>
148:                 <p>Chọn hình thức đóng tiền để nâng cấp</p>
149:             </div>
150:             <button type="button" class="popup-close" onclick="document.getElementById('popup-nangcap').classList.remove('active')">×</button>
151:         </div>
152:         <form method="post" action="thanhvien.php" class="popup-content">
153:             <input type="hidden" id="target_rank" name="target_rank" value="">
154:             <div class="order-summary">
155:                 <p style="margin:0;"><strong>Gói nâng cấp:</strong> Thành viên <span id="ten-goi"></span></p>
156:                 <p style="margin:6px 0 0;"><strong>Giá gói:</strong> <span id="gia-goi" style="color:#ee4d2d; font-weight:bold;"></span></p>
157:             </div>
158: 
159:             <div class="form-group">
160:                 <label>Hình thức đóng tiền</label>
161:                 <div class="payment-method">
162:                     <label class="payment-option">
163:                         <input type="radio" id="pay-cash" name="pay_method" value="Tiền mặt" checked onchange="document.getElementById('qr-member-box').style.display='none'">
164:                         <div>
165:                             <strong>Đóng bằng tiền mặt</strong>
166:                             <p>Thanh toán trực tiếp tại cửa hàng hoặc nhân viên giao hàng</p>
167:                         </div>
168:                     </label>
169:                     <label class="payment-option">
170:                         <input type="radio" id="pay-qr" name="pay_method" value="Chuyển khoản QR" onchange="document.getElementById('qr-member-box').style.display='block'">
171:                         <div>
172:                             <strong>Chuyển khoản QR</strong>
173:                             <p>Quét mã VietQR để thanh toán ngay</p>
174:                         </div>
175:                     </label>
176:                 </div>
177:                 <div id="qr-member-box" style="display:none; text-align:center; margin-top:12px;">
178:                     <p style="margin:0 0 8px; font-weight:600;">Quét mã QR để thanh toán:</p>
179:                     <img src="anh html/images/qr-thanhtoan.jpg" alt="Mã QR thanh toán" style="max-width:260px; border-radius:8px; border:1px solid #ddd;">
180:                 </div>
181:             </div>
182: 
183:             <div class="popup-actions">
184:                 <button type="button" class="btn-back" onclick="document.getElementById('popup-nangcap').classList.remove('active')">Quay lại</button>
185:                 <button type="submit" name="confirm_upgrade" value="1" class="btn-confirm">Xác nhận nâng cấp</button>
186:             </div>
187:         </form>
188:     </div>
189: </div>
190: 
```

**Giải thích chi tiết từng dòng:**
- **Dòng 142:** Dòng trống phân tách.
- **Dòng 143:** `<div class="popup-overlay" id="popup-nangcap">` — Lớp phủ nền đen mờ toàn màn hình (`position: fixed; inset: 0`). Mặc định trong `style.css` dòng 385 có `display: none` (ẩn); chỉ hiện ra giữa màn hình khi JavaScript thêm class `active`.
- **Dòng 144:** `<div class="popup-container">` — Khung hộp thoại màu trắng bo góc rộng tối đa `560px`, tự có thanh cuộn nếu màn hình thấp (`max-height: 90vh; overflow-y: auto`).
- **Dòng 145–151:** Thanh tiêu đề màu cam đỏ `.popup-header` gồm tiêu đề `"Nâng cấp gói thành viên"`, phụ đề và nút dấu nhân `×` (dòng 150) có `onclick` gỡ class `active` khỏi `#popup-nangcap` để đóng popup.
- **Dòng 152:** `<form method="post" action="thanhvien.php" class="popup-content">` — Form gửi POST quay lại chính `thanhvien.php` (kích hoạt khối PHP ở dòng 24–47).
- **Dòng 153:** `<input type="hidden" id="target_rank" name="target_rank" value="">` — Trường ẩn chứa tên hạng cần nâng cấp (`Vàng` hoặc `Kim Cương`); giá trị `value` sẽ được hàm JS `moBangNangCap()` điền vào trước khi mở popup.
- **Dòng 154–157:** Hộp tóm tắt `.order-summary` nền xám nhạt chứa 2 thẻ rỗng `<span id="ten-goi"></span>` và `<span id="gia-goi"></span>` để JavaScript đổ tên gói & giá gói tương ứng vào mỗi lần bấm nút.
- **Dòng 158:** Dòng trống phân tách.
- **Dòng 159–161:** Khối `.form-group`, nhãn `"Hình thức đóng tiền"` và lưới `.payment-method`.
- **Dòng 162–168:** Lựa chọn 1 (`.payment-option`): thẻ `<label>` bọc cả nút `<input type="radio" id="pay-cash" name="pay_method" value="Tiền mặt" checked>` nên bấm vào bất kỳ chỗ nào trong ô cũng chọn được. Khi chọn, sự kiện `onchange` ẩn hộp mã QR (`display='none'`). Đặc biệt trong `style.css` dòng 433, luật `.payment-option:has(input:checked)` tự tô viền cam và nền hồng nhạt cho ô đang được tick!
- **Dòng 169–175:** Lựa chọn 2: nút radio `id="pay-qr"`, `value="Chuyển khoản QR"`. Khi người dùng tick vào, sự kiện `onchange` bật hiển thị khối mã QR (`display='block'`).
- **Dòng 176:** `</div>` — Đóng `.payment-method`.
- **Dòng 177–180:** Hộp `#qr-member-box` mặc định ẩn (`display:none`), bên trong có dòng hướng dẫn và ảnh mã VietQR `anh html/images/qr-thanhtoan.jpg` bo góc, rộng tối đa `260px`.
- **Dòng 181:** `</div>` — Đóng `.form-group`.
- **Dòng 182:** Dòng trống phân tách.
- **Dòng 183–186:** Hàng nút hành động `.popup-actions` căn phải:
  - **Dòng 184:** Nút **"Quay lại"** (`type="button"` để không gửi form) gỡ class `active` để đóng popup.
  - **Dòng 185:** Nút **"Xác nhận nâng cấp"** (`type="submit" name="confirm_upgrade" value="1"`) gửi form POST lên PHP xử lý nâng cấp ở dòng 24.
- **Dòng 187–189:** Lần lượt đóng thẻ `</form>`, `</div>` (`.popup-container`), và `</div>` (`.popup-overlay`).
- **Dòng 190:** Dòng trống phân tách sang đoạn JavaScript.

#### Đoạn 5: JavaScript mở popup & ghép vào Layout (Dòng 191–204)

```php
191: <script>
192: function moBangNangCap(rank, price) {
193:     document.getElementById('target_rank').value = rank;
194:     document.getElementById('ten-goi').innerText = rank;
195:     document.getElementById('gia-goi').innerText = price;
196:     document.getElementById('pay-cash').checked = true;
197:     document.getElementById('qr-member-box').style.display = 'none';
198:     document.getElementById('popup-nangcap').classList.add('active');
199: }
200: </script>
201: <?php
202: $content = ob_get_clean();
203: include 'layouts/main.php';
204: ?>
```

**Giải thích chi tiết từng dòng:**
- **Dòng 191:** `<script>` — Mở khối mã JavaScript chạy trên trình duyệt.
- **Dòng 192:** `function moBangNangCap(rank, price) {` — Định nghĩa hàm được gọi khi bấm nút **"Nâng cấp"** trên thẻ thành viên, nhận 2 tham số là tên hạng (`rank`) và chuỗi giá (`price`).
- **Dòng 193:** `document.getElementById('target_rank').value = rank;` — Gán tên hạng vào ô input ẩn `#target_rank` để gửi về server khi bấm xác nhận.
- **Dòng 194:** `document.getElementById('ten-goi').innerText = rank;` — Hiển thị tên hạng vào phần tóm tắt trong popup (dòng 155).
- **Dòng 195:** `document.getElementById('gia-goi').innerText = price;` — Hiển thị giá gói tương ứng vào popup (dòng 156).
- **Dòng 196:** `document.getElementById('pay-cash').checked = true;` — Đặt lại lựa chọn mặc định là **"Đóng bằng tiền mặt"** mỗi lần mở lại popup (tránh bị kẹt ở trạng thái QR từ lần mở trước).
- **Dòng 197:** `document.getElementById('qr-member-box').style.display = 'none';` — Ẩn khung ảnh mã QR cho đồng bộ với lựa chọn tiền mặt vừa reset ở dòng 196.
- **Dòng 198:** `document.getElementById('popup-nangcap').classList.add('active');` — Thêm class `active` vào `#popup-nangcap`, kích hoạt luật `.popup-overlay.active { display: flex; }` trong `style.css` để bật popup hiện ra giữa màn hình.
- **Dòng 199:** `}` — Đóng thân hàm `moBangNangCap`.
- **Dòng 200:** `</script>` — Đóng khối JavaScript.
- **Dòng 201:** `<?php` — Mở lại PHP.
- **Dòng 202:** `$content = ob_get_clean();` — Thu thập toàn bộ nội dung HTML + Popup + JS từ dòng 51–200 vào biến `$content`.
- **Dòng 203:** `include 'layouts/main.php';` — Nhúng bố cục dùng chung để hoàn thiện trang.
- **Dòng 204:** `?>` — Kết thúc tệp `thanhvien.php`.

---

### TỆP 8: `khuyenmai.php` (Toàn bộ 72 dòng)

> **Tổng quan tệp**: Trang giới thiệu các mã giảm giá (voucher) và chương trình khuyến mãi nổi bật của Doof Food. Các mã `DOOF10`, `DOOF20`, `DOOF30` cùng điều kiện giá trị đơn hàng tối thiểu trên trang này được đồng bộ chặt chẽ với logic tính giảm giá trong `giohang.php` của thành viên QA.

#### Đoạn 1: Khởi tạo trang, Banner & 3 thẻ Voucher (Dòng 1–46)

```php
1: <?php
2: require_once 'includes/auth.php';
3: $page_title = 'Khuyến mãi - Doof Food';
4: 
5: ob_start();
6: ?>
7: <main>
8:     <section class="promotion-banner">
9:         <h1>ƯU ĐÃI HẤP DẪN</h1>
10:         <p>Khám phá những chương trình khuyến mãi và voucher đặc biệt từ Doof Food!</p>
11:     </section>
12: 
13:     <section class="promotion-section">
14:         <h2>Voucher dành cho bạn</h2>
15:         <div class="voucher-list">
16:             <article class="voucher-card">
17:                 <div class="voucher-content">
18:                     <h3>GIẢM 10%</h3>
19:                     <p>Cho đơn hàng từ 100.000đ</p>
20:                     <p class="voucher-code">Mã: DOOF10</p>
21:                     <p class="voucher-expiry">Hạn sử dụng: 31/12/2026</p>
22:                     <a href="thucdon.php" class="voucher-button">Sử dụng ngay</a>
23:                 </div>
24:             </article>
25: 
26:             <article class="voucher-card">
27:                 <div class="voucher-content">
28:                     <h3>GIẢM 20.000đ</h3>
29:                     <p>Cho đơn hàng từ 150.000đ</p>
30:                     <p class="voucher-code">Mã: DOOF20</p>
31:                     <p class="voucher-expiry">Hạn sử dụng: 31/12/2026</p>
32:                     <a href="thucdon.php" class="voucher-button">Sử dụng ngay</a>
33:                 </div>
34:             </article>
35: 
36:             <article class="voucher-card">
37:                 <div class="voucher-content">
38:                     <h3>GIẢM 30%</h3>
39:                     <p>Cho đơn hàng từ 250.000đ</p>
40:                     <p class="voucher-code">Mã: DOOF30</p>
41:                     <p class="voucher-expiry">Hạn sử dụng: 31/12/2026</p>
42:                     <a href="thucdon.php" class="voucher-button">Sử dụng ngay</a>
43:                 </div>
44:             </article>
45:         </div>
46:     </section>
```

**Giải thích chi tiết từng dòng:**
- **Dòng 1:** `<?php` — Mở thẻ PHP.
- **Dòng 2:** `require_once 'includes/auth.php';` — Nhúng `auth.php` để khởi tạo phiên làm việc (giúp header trên `layouts/main.php` nhận diện trạng thái đăng nhập nhất quán trên mọi trang).
- **Dòng 3:** `$page_title = 'Khuyến mãi - Doof Food';` — Đặt tiêu đề trang.
- **Dòng 4:** Dòng trống phân tách.
- **Dòng 5:** `ob_start();` — Bật bộ đệm đầu ra để thu gom HTML vào `$content`.
- **Dòng 6:** `?>` — Tạm đóng PHP chuyển sang HTML.
- **Dòng 7:** `<main>` — Vùng nội dung chính (`max-width: 1100px`, căn giữa).
- **Dòng 8–11:** Khối banner đầu trang `.promotion-banner` (nền gradient cam đỏ, chữ trắng căn giữa) gồm tiêu đề `<h1>ƯU ĐÃI HẤP DẪN</h1>` và câu mô tả `<p>`.
- **Dòng 12:** Dòng trống phân tách.
- **Dòng 13–15:** Khung thẻ trắng `.promotion-section`, tiêu đề `<h2>Voucher dành cho bạn</h2>` và lưới CSS Grid `.voucher-list` tự chia 3 cột đều nhau.
- **Dòng 16–24 (Voucher 1 — `DOOF10`):**
  - **Dòng 16–17:** Mở thẻ `<article class="voucher-card">` (nền cam nhạt `--main-light`, viền nét đứt `2px dashed` giống cuống phiếu giảm giá thật) và hộp bọc `.voucher-content`.
  - **Dòng 18–19:** Mức giảm `<h3>GIẢM 10%</h3>` (chữ to `26px` màu cam) và điều kiện `<p>Cho đơn hàng từ 100.000đ</p>`.
  - **Dòng 20:** `<p class="voucher-code">Mã: DOOF10</p>` — Khung nền trắng in đậm mã `DOOF10` (khớp với `giohang.php` dòng 58: đơn `>= 100000` giảm `10%`).
  - **Dòng 21:** `<p class="voucher-expiry">Hạn sử dụng: 31/12/2026</p>` — Dòng hạn dùng cỡ nhỏ `13px`, màu xám nhạt `--muted`.
  - **Dòng 22:** `<a href="thucdon.php" class="voucher-button">Sử dụng ngay</a>` — Nút cam điều hướng sang trang thực đơn `thucdon.php` để khách chọn món rồi áp mã ở giỏ hàng.
  - **Dòng 23–24:** Đóng `</div>` và `</article>`.
- **Dòng 25:** Dòng trống phân tách sang voucher 2.
- **Dòng 26–34 (Voucher 2 — `DOOF20`):** Cấu trúc giống thẻ 1 nhưng giảm cố định `20.000đ` cho đơn từ `150.000đ`, mã `DOOF20` (khớp với `giohang.php` dòng 61–62), hạn `31/12/2026`, nút `"Sử dụng ngay"` dẫn tới `thucdon.php`.
- **Dòng 35:** Dòng trống phân tách sang voucher 3.
- **Dòng 36–44 (Voucher 3 — `DOOF30`):** Cấu trúc giống thẻ 1 nhưng giảm `30%` cho đơn từ `250.000đ`, mã `DOOF30` (khớp với `giohang.php` dòng 64–65), hạn `31/12/2026`, nút `"Sử dụng ngay"` dẫn tới `thucdon.php`.
- **Dòng 45–46:** Đóng lưới `.voucher-list` và đóng phần `.promotion-section`.

#### Đoạn 2: Đường kẻ ngang, Chương trình nổi bật & ghép Layout (Dòng 47–72)

```php
47:     <hr>
48: 
49:     <section class="promotion-section">
50:         <h2>Chương trình nổi bật</h2>
51:         <div class="promotion-list">
52:             <article class="promotion-card">
53:                 <h3>Ưu đãi khách hàng mới</h3>
54:                 <p>Khách hàng lần đầu trải nghiệm Doof Food có thể nhận ưu đãi cho đơn hàng đầu tiên.</p>
55:             </article>
56: 
57:             <article class="promotion-card">
58:                 <h3>Ưu đãi cuối tuần</h3>
59:                 <p>Khám phá các chương trình ưu đãi đặc biệt dành cho khách hàng vào dịp cuối tuần.</p>
60:             </article>
61: 
62:             <article class="promotion-card">
63:                 <h3>Ưu đãi khi đặt nhóm</h3>
64:                 <p>Nhận ưu đãi hấp dẫn khi đặt nhiều món ăn trong cùng một đơn hàng.</p>
65:             </article>
66:         </div>
67:     </section>
68: </main>
69: <?php
70: $content = ob_get_clean();
71: include 'layouts/main.php';
72: ?>
```

**Giải thích chi tiết từng dòng:**
- **Dòng 47:** `<hr>` — Đường kẻ ngang mảnh màu xám nhạt (`1px solid var(--border)` trong `style.css` dòng 30) ngăn cách giữa mục Voucher và mục Chương trình nổi bật.
- **Dòng 48:** Dòng trống phân tách.
- **Dòng 49–51:** Mở thẻ trắng `.promotion-section` thứ hai với tiêu đề `<h2>Chương trình nổi bật</h2>` và lưới `.promotion-list` 3 cột.
- **Dòng 52–55:** Thẻ `.promotion-card` thứ nhất (nền trắng, viền xám mảnh bo góc): giới thiệu **Ưu đãi khách hàng mới**.
- **Dòng 56:** Dòng trống phân tách.
- **Dòng 57–60:** Thẻ `.promotion-card` thứ hai: giới thiệu **Ưu đãi cuối tuần**.
- **Dòng 61:** Dòng trống phân tách.
- **Dòng 62–65:** Thẻ `.promotion-card` thứ ba: giới thiệu **Ưu đãi khi đặt nhóm**.
- **Dòng 66–68:** Đóng lưới `.promotion-list`, đóng `.promotion-section`, đóng `<main>`.
- **Dòng 69:** `<?php` — Mở lại PHP.
- **Dòng 70:** `$content = ob_get_clean();` — Lưu toàn bộ HTML dòng 7–68 vào `$content`.
- **Dòng 71:** `include 'layouts/main.php';` — Nhúng khung giao diện chung.
- **Dòng 72:** `?>` — Kết thúc tệp `khuyenmai.php`.

---

### TỆP 9: `cuahang.php` (Toàn bộ 51 dòng)

> **Tổng quan tệp**: Trang giới thiệu thương hiệu Doof Food, danh sách 2 cửa hàng tại Hải Phòng (48 Lạch Tray và 27 Minh Khai) kèm giờ mở cửa, hotline và mục liên hệ hỗ trợ.

#### Toàn bộ mã nguồn `cuahang.php` (Dòng 1–51)

```php
1: <?php
2: require_once 'includes/auth.php';
3: $page_title = 'Hệ thống cửa hàng - Doof Food';
4: 
5: ob_start();
6: ?>
7: <main>
8:     <section class="store-banner">
9:         <h1>HỆ THỐNG CỬA HÀNG DOOF FOOD</h1>
10:         <p>Mang hương vị ẩm thực Hải Phòng đến gần hơn với khách hàng.</p>
11:     </section>
12: 
13:     <section class="store-intro">
14:         <h2>Về hệ thống cửa hàng</h2>
15:         <p>
16:             Doof Food hướng đến việc mang những món ăn đặc trưng của Hải Phòng đến với khách hàng
17:             thông qua hệ thống cửa hàng và dịch vụ đặt món trực tuyến.
18:         </p>
19:     </section>
20: 
21:     <section class="store-section">
22:         <h2>Thông tin cửa hàng</h2>
23:         <div class="store-list">
24:             <article class="store-card">
25:                 <h3>Doof Food - Cửa hàng 1</h3>
26:                 <p><strong>Địa chỉ:</strong> 48 Lạch Tray, Ngô Quyền, Hải Phòng</p>
27:                 <p><strong>Giờ hoạt động:</strong> 08:00 - 22:00</p>
28:                 <p><strong>Hotline:</strong> 0123 456 789</p>
29:             </article>
30: 
31:             <article class="store-card">
32:                 <h3>Doof Food - Cửa hàng 2</h3>
33:                 <p><strong>Địa chỉ:</strong> 27 Minh Khai, Hồng Bàng, Hải Phòng</p>
34:                 <p><strong>Giờ hoạt động:</strong> 08:00 - 22:00</p>
35:                 <p><strong>Hotline:</strong> 0123 456 789</p>
36:             </article>
37:         </div>
38:     </section>
39:     <hr>
40: 
41:     <section class="store-contact">
42:         <h2>Liên hệ với chúng tôi</h2>
43:         <p>Nếu cần hỗ trợ, khách hàng có thể liên hệ với Doof Food.</p>
44:         <p>Email: dooffood@gmail.com</p>
45:         <p>Hotline: 0123 456 789</p>
46:     </section>
47: </main>
48: <?php
49: $content = ob_get_clean();
50: include 'layouts/main.php';
51: ?>
```

**Giải thích chi tiết từng dòng:**
- **Dòng 1:** `<?php` — Mở thẻ PHP.
- **Dòng 2:** `require_once 'includes/auth.php';` — Khởi tạo session dùng chung cho trang.
- **Dòng 3:** `$page_title = 'Hệ thống cửa hàng - Doof Food';` — Đặt tiêu đề trang cho tab trình duyệt.
- **Dòng 4:** Dòng trống phân tách.
- **Dòng 5:** `ob_start();` — Bật bộ đệm đầu ra để thu gom nội dung chính.
- **Dòng 6:** `?>` — Đóng PHP sang HTML.
- **Dòng 7:** `<main>` — Vùng nội dung chính.
- **Dòng 8–11:** Banner đầu trang `.store-banner` nền gradient cam đỏ cùng tiêu đề `<h1>` và khẩu hiệu thương hiệu.
- **Dòng 12:** Dòng trống phân tách.
- **Dòng 13–19:** Khối thẻ trắng `.store-intro` giới thiệu sứ mệnh mang ẩm thực đặc trưng Hải Phòng qua cửa hàng và đặt món trực tuyến.
- **Dòng 20:** Dòng trống phân tách.
- **Dòng 21–23:** Khối thẻ trắng `.store-section`, tiêu đề `<h2>Thông tin cửa hàng</h2>` và lưới `.store-list` (tự xếp 2 cột song song trên màn hình máy tính, xếp dọc trên điện thoại).
- **Dòng 24–29:** Thẻ `.store-card` chi nhánh 1 — **Doof Food - Cửa hàng 1**, địa chỉ `48 Lạch Tray, Ngô Quyền, Hải Phòng`, giờ mở cửa `08:00 - 22:00`, hotline `0123 456 789` (dùng thẻ `<strong>` in đậm tên mục).
- **Dòng 30:** Dòng trống phân tách.
- **Dòng 31–36:** Thẻ `.store-card` chi nhánh 2 — **Doof Food - Cửa hàng 2**, địa chỉ `27 Minh Khai, Hồng Bàng, Hải Phòng`, giờ mở cửa và hotline tương tự.
- **Dòng 37–38:** Đóng `.store-list` và `.store-section`.
- **Dòng 39:** `<hr>` — Đường kẻ ngang phân cách sang phần liên hệ.
- **Dòng 40:** Dòng trống phân tách.
- **Dòng 41–46:** Khối thẻ trắng `.store-contact` hiển thị thông tin hỗ trợ khách hàng gồm Email (`dooffood@gmail.com`) và Hotline (`0123 456 789`).
- **Dòng 47:** `</main>` — Đóng thẻ `<main>`.
- **Dòng 48:** `<?php` — Mở lại PHP.
- **Dòng 49:** `$content = ob_get_clean();` — Thu thập HTML dòng 7–47 gán vào `$content`.
- **Dòng 50:** `include 'layouts/main.php';` — Ghép vào khung layout chung của website.
- **Dòng 51:** `?>` — Kết thúc tệp `cuahang.php`.

---

### TỆP 10: `layouts/main.php` (Toàn bộ 99 dòng)

> **Tổng quan tệp**: Đây là **khung xương giao diện (Master Layout)** được dùng chung cho **toàn bộ các trang PHP** trong dự án Doof Food (từ `index.php`, `thucdon.php`, `giohang.php`, `dattiec.php`, `food-list.php` đến các trang đăng nhập/đăng ký/thành viên/khuyến mãi/cửa hàng). Nhờ tệp này, nhóm không bao giờ phải copy-paste `<header>` và `<footer>` lặp đi lặp lại; chỉ cần sửa 1 chỗ là cả website cập nhật theo!

#### Đoạn 1: Đọc thông tin người dùng, tiêu đề trang & đếm tổng số món trong giỏ hàng (Dòng 1–24)

```php
1: <?php
2: if (session_status() === PHP_SESSION_NONE) {
3:     session_start();
4: }
5: $current_user = isset($_SESSION['user']) ? $_SESSION['user']['fullname'] : '';
6: $current_rank = isset($_SESSION['user']) ? $_SESSION['user']['member_rank'] : '';
7: $page_title = isset($page_title) ? $page_title : 'Doof Food - Website đặt đồ ăn';
8: $cart_count = 0;
9: if (!empty($_SESSION['cart'])) {
10:     foreach ($_SESSION['cart'] as $c) {
11:         $cart_count += $c['quantity'];
12:     }
13: }
14: ?>
15: <!DOCTYPE html>
16: <html lang="vi">
17: <head>
18:     <meta charset="UTF-8">
19:     <meta name="viewport" content="width=device-width, initial-scale=1.0">
20:     <title><?= htmlspecialchars($page_title) ?></title>
21:     <link rel="stylesheet" href="style.css">
22:     <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
23: </head>
24: <body>
```

**Giải thích chi tiết từng dòng:**
- **Dòng 1:** `<?php` — Mở thẻ PHP.
- **Dòng 2–4:** Kiểm tra `session_status() === PHP_SESSION_NONE` rồi mới gọi `session_start()`. Đây là lớp bảo vệ phòng trường hợp một trang con (như `forgot-password.php`) quên hoặc không nhúng `includes/auth.php`, thì `layouts/main.php` vẫn tự bật được session để đọc thông tin người dùng và giỏ hàng.
- **Dòng 5:** `$current_user = isset($_SESSION['user']) ? $_SESSION['user']['fullname'] : '';` — Nếu đã đăng nhập, lấy họ tên đầy đủ từ session; nếu chưa thì gán rỗng `''`. Biến `$current_user` vừa dùng để hiển thị lời chào, vừa làm cờ kiểm tra `if ($current_user)` cho nút `Quản lý món` và `Đăng xuất`.
- **Dòng 6:** `$current_rank = isset($_SESSION['user']) ? $_SESSION['user']['member_rank'] : '';` — Lấy hạng thành viên hiện tại (`Bạc`, `Vàng`, `Kim Cương`) để hiển thị cạnh tên người dùng trên header.
- **Dòng 7:** `$page_title = isset($page_title) ? $page_title : 'Doof Food - Website đặt đồ ăn';` — Nếu trang con đã định nghĩa biến `$page_title` trước khi `include 'layouts/main.php'` thì giữ nguyên; nếu quên đặt thì dùng tiêu đề mặc định `'Doof Food - Website đặt đồ ăn'`.
- **Dòng 8:** `$cart_count = 0;` — Khởi tạo biến tổng số lượng món ăn đang có trong giỏ hàng bằng `0`.
- **Dòng 9–13:** Nếu mảng `$_SESSION['cart']` (do trang thực đơn / giỏ hàng của QA quản lý) có phần tử, dùng vòng lặp `foreach` duyệt qua từng món `$c` và cộng dồn số lượng `$c['quantity']` vào `$cart_count`. *(Lưu ý: tính tổng **số lượng món**, ví dụ 2 tô bánh đa cua + 3 bánh mì que → hiển thị `5`, chứ không chỉ đếm `count($_SESSION['cart'])` là `2`!).*
- **Dòng 14:** `?>` — Kết thúc khối PHP chuẩn bị dữ liệu.
- **Dòng 15:** `<!DOCTYPE html>` — Khai báo chuẩn tài liệu HTML5 cho trình duyệt.
- **Dòng 16:** `<html lang="vi">` — Mở thẻ gốc HTML, khai báo ngôn ngữ trang là tiếng Việt (`vi`).
- **Dòng 17:** `<head>` — Mở phần đầu tài liệu chứa siêu dữ liệu và tệp CSS.
- **Dòng 18:** `<meta charset="UTF-8">` — Bảng mã UTF-8 giúp hiển thị tiếng Việt có dấu không bị lỗi font.
- **Dòng 19:** `<meta name="viewport" content="width=device-width, initial-scale=1.0">` — Bắt buộc để giao diện responsive (`@media (max-width: 768px)` trong `style.css`) hiển thị đúng tỉ lệ trên màn hình điện thoại.
- **Dòng 20:** `<title><?= htmlspecialchars($page_title) ?></title>` — In tiêu đề riêng của từng trang lên tab trình duyệt, bọc `htmlspecialchars()` cho an toàn.
- **Dòng 21:** `<link rel="stylesheet" href="style.css">` — Nhúng tệp CSS chính `style.css` (của Đức Dũng) áp dụng cho toàn bộ website.
- **Dòng 22:** `<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">` — Nhúng bộ thư viện biểu tượng **Font Awesome 6.7.2** từ CDN để dùng icon giỏ hàng `<i class="fa-solid fa-cart-shopping"></i>` ở dòng 41.
- **Dòng 23:** `</head>` — Đóng thẻ `<head>`.
- **Dòng 24:** `<body>` — Mở phần thân hiển thị của trang web.

#### Đoạn 2: Thanh đầu trang `<header>` (Logo, Menu điều hướng, Badge giỏ hàng & Khu vực tài khoản) (Dòng 25–62)

```php
25:     <header>
26:         <div class="logo">
27:             <a href="index.php">
28:                 <img width="300px" src="anh html/images/1793013929461_8924446136831943708_g6147288263816683401_651cab4cb875ba927a2cfc3bd7e672c3.jpg" alt="Doof Food">
29:             </a>
30:         </div>
31:         <nav>
32:             <ul>
33:                 <li><a href="index.php">Trang chủ</a></li>
34:                 <li><a href="thucdon.php">Thực đơn</a></li>
35:                 <li><a href="khuyenmai.php">Khuyến mãi</a></li>
36:                 <li><a href="cuahang.php">Hệ thống cửa hàng</a></li>
37:                 <li><a href="thanhvien.php">Ưu đãi thành viên</a></li>
38:                 <li><a href="dattiec.php">Đặt tiệc</a></li>
39:                 <li>
40:                     <a href="giohang.php">
41:                         <i class="fa-solid fa-cart-shopping"></i>
42:                         Giỏ hàng
43:                         <span id="cart-count"><?= $cart_count ?></span>
44:                     </a>
45:                 </li>
46:                 <?php if ($current_user): ?>
47:                     <li><a href="food-list.php">Quản lý món</a></li>
48:                 <?php endif; ?>
49:             </ul>
50:         </nav>
51:         <div class="user-action" style="margin-top:8px;">
52:             <?php if ($current_user): ?>
53:                 <span>Xin chào: <strong><?= htmlspecialchars($current_user) ?></strong> (<?= htmlspecialchars($current_rank) ?>)</span> |
54:                 <a href="logout.php">Đăng xuất</a>
55:             <?php else: ?>
56:                 <a href="login.php">Đăng nhập</a> |
57:                 <a href="dangky.php">Đăng ký</a>
58:             <?php endif; ?>
59:         </div>
60:     </header>
61: 
62:     <?php echo $content; ?>
```

**Giải thích chi tiết từng dòng:**
- **Dòng 25:** `<header>` — Mở thanh tiêu đề đầu trang (được `style.css` dòng 38–45 đặt `position: sticky; top: 0; z-index: 50` nên luôn bám cố định phía trên khi cuộn trang trên máy tính).
- **Dòng 26–30:** Khối `.logo` chứa thẻ `<a>` bọc ảnh logo Doof Food bấm vào quay về `index.php`. Dù thuộc tính HTML ghi `width="300px"`, tệp `style.css` dòng 47 ép lại `.logo img { height: 56px; width: auto; }` nên logo hiển thị gọn gàng đúng tỉ lệ.
- **Dòng 31–32:** Mở thẻ điều hướng `<nav>` và danh sách không thứ tự `<ul>` (được CSS xếp ngang bằng `display: flex; flex-wrap: wrap`).
- **Dòng 33–38:** 6 liên kết điều hướng chính dẫn tới đủ các trang cốt lõi: `index.php` (Trang chủ), `thucdon.php` (Thực đơn), `khuyenmai.php` (Khuyến mãi), `cuahang.php` (Hệ thống cửa hàng), `thanhvien.php` (Ưu đãi thành viên), `dattiec.php` (Đặt tiệc).
- **Dòng 39–45:** Mục **Giỏ hàng** dẫn sang `giohang.php`:
  - **Dòng 41:** Icon xe đẩy từ Font Awesome (`fa-solid fa-cart-shopping`).
  - **Dòng 42:** Chữ `"Giỏ hàng"`.
  - **Dòng 43:** `<span id="cart-count"><?= $cart_count ?></span>` — Huy hiệu tròn màu cam đỏ (`#cart-count` ở `style.css` dòng 70–80) hiển thị tổng số lượng món ăn vừa cộng ở dòng 8–13.
- **Dòng 46–48:** Khối điều kiện `<?php if ($current_user): ?>` — Chỉ hiện mục **`Quản lý món`** (trỏ tới `food-list.php` của Hoàng Dũng) khi người dùng đã đăng nhập. *(Lưu ý kỹ thuật để trả lời bảo vệ: điều kiện ở đây chỉ kiểm tra `$current_user` — tức đã đăng nhập bất kỳ tài khoản nào, chứ chưa lọc `$_SESSION['user']['role'] === 'admin'`).*
- **Dòng 49–50:** Đóng `</ul>` và `</nav>`.
- **Dòng 51–59:** Thanh trạng thái tài khoản `.user-action` (cách phía trên `8px`):
  - **Dòng 52–54 (`if ($current_user)`):** Đã đăng nhập → hiện `"Xin chào: [Họ tên đậm] ([Hạng thành viên])"` (đều bọc `htmlspecialchars()`) kèm nút **`Đăng xuất`** (`logout.php`).
  - **Dòng 55–58 (`else`):** Chưa đăng nhập → hiện 2 nút viền cam bo tròn **`Đăng nhập`** (`login.php`) và **`Đăng ký`** (`dangky.php`).
  - **Dòng 59:** Đóng `</div>`.
- **Dòng 60:** `</header>` — Đóng phần đầu trang.
- **Dòng 61:** Dòng trống phân tách nổi bật.
- **Dòng 62:** `<?php echo $content; ?>` — **Mắt xích quan trọng nhất của cơ chế Master Layout!** In toàn bộ chuỗi HTML mà trang con đã gom được bằng `ob_start()` → `$content = ob_get_clean();` vào chính giữa `<header>` và `<footer>`.

#### Đoạn 3: Chân trang `<footer>` & đóng tài liệu HTML (Dòng 63–99)

```php
63: 
64:     <footer class="footer">
65:         <div class="footer-container">
66:             <div class="footer-section">
67:                 <h3>Thông tin liên hệ</h3>
68:                 <p>Hotline: 0123 456 789</p>
69:                 <p>Email: dooffood@gmail.com</p>
70:                 <p>Địa chỉ: Hải Phòng, Việt Nam</p>
71:             </div>
72:             <div class="footer-section">
73:                 <h3>Về chúng tôi</h3>
74:                 <p>Mang đến những món ăn đặc trưng của Hải Phòng, giúp khách hàng dễ dàng khám phá ẩm thực địa phương.</p>
75:                 <a href="cuahang.php">Hệ thống cửa hàng</a>
76:             </div>
77:             <div class="footer-section">
78:                 <h3>Hỗ trợ khách hàng</h3>
79:                 <a href="thucdon.php">Thực đơn</a> |
80:                 <a href="khuyenmai.php">Khuyến mãi</a> |
81:                 <a href="dattiec.php">Đặt tiệc</a> |
82:                 <a href="thanhvien.php">Thành viên</a>
83:             </div>
84:             <div class="footer-section">
85:                 <h3>Kết nối với chúng tôi</h3>
86:                 <a href="#">Facebook</a>
87:                 <a href="#">Instagram</a>
88:                 <a href="#">TikTok</a>
89:             </div>
90:         </div>
91:         <div class="footer-bottom">
92:             <?php if ($current_user): ?>
93:                 <p>Đăng nhập bởi: <strong><?= htmlspecialchars($current_user) ?></strong></p>
94:             <?php endif; ?>
95:             <p>&copy; 2026 Doof Food. Bản quyền thuộc về website.</p>
96:         </div>
97:     </footer>
98: </body>
99: </html>
```

**Giải thích chi tiết từng dòng:**
- **Dòng 63:** Dòng trống phân tách.
- **Dòng 64:** `<footer class="footer">` — Mở chân trang nền xám đậm `#2b2b2b`, chữ sáng `#ddd`.
- **Dòng 65:** `<div class="footer-container">` — Khung lưới CSS Grid tối đa `1100px` tự chia 4 cột (mỗi cột tối thiểu `220px`, tự xuống hàng trên màn hình nhỏ).
- **Dòng 66–71 (Cột 1 — Thông tin liên hệ):** Hiển thị tiêu đề `<h3>`, Hotline, Email và Địa chỉ tại Hải Phòng.
- **Dòng 72–76 (Cột 2 — Về chúng tôi):** Giới thiệu ngắn gọn về Doof Food và liên kết sang `cuahang.php`.
- **Dòng 77–83 (Cột 3 — Hỗ trợ khách hàng):** Liệt kê 4 liên kết truy cập nhanh tới `thucdon.php`, `khuyenmai.php`, `dattiec.php`, `thanhvien.php`, ngăn cách bằng ký tự `|`.
- **Dòng 84–89 (Cột 4 — Kết nối với chúng tôi):** 3 liên kết mạng xã hội minh họa (`href="#"`) cho Facebook, Instagram, TikTok.
- **Dòng 90:** `</div>` — Đóng `.footer-container`.
- **Dòng 91–96:** Khối đáy chân trang `.footer-bottom` (có đường kẻ ngang `#444` phía trên):
  - **Dòng 92–94:** Nếu đã đăng nhập, hiển thị thêm dòng `"Đăng nhập bởi: [Họ tên]"` nhắc lại người đang thao tác.
  - **Dòng 95:** Dòng bản quyền `&copy; 2026 Doof Food. Bản quyền thuộc về website.` (`&copy;` là thực thể HTML cho ký hiệu `©`).
  - **Dòng 96:** Đóng `.footer-bottom`.
- **Dòng 97–99:** Đóng `</footer>`, `</body>`, `</html>` hoàn tất toàn bộ tài liệu HTML.

---

### TỆP 11: `style.css` (Toàn bộ 497 dòng)

> **Tổng quan tệp**: Tệp CSS duy nhất định kiểu cho **toàn bộ website Doof Food** (gồm tất cả trang của Đức Dũng, QA và Hoàng Dũng). Tệp được tổ chức thành 13 nhóm rõ ràng từ trên xuống dưới: Biến màu & nền tảng chung → Header/Menu → Nút & Input → Trang chủ → Banner & Thẻ trắng → Cửa hàng → Khuyến mãi → Thành viên → Thực đơn → Giỏ hàng → Popup đặt hàng/nâng cấp → Form đăng nhập/đặt tiệc → Footer & Mobile Responsive.

#### Đoạn 1: Biến màu `:root` & quy tắc cơ bản toàn trang (Dòng 1–36)

```css
1: /* ===== Doof Food - style chung ===== */
2: :root {
3:     --main: #ee4d2d;
4:     --main-dark: #d63b1c;
5:     --main-light: #fff1ee;
6:     --text: #222;
7:     --muted: #777;
8:     --bg: #f5f5f5;
9:     --white: #fff;
10:     --border: #e5e5e5;
11:     --radius: 12px;
12:     --shadow: 0 2px 8px rgba(0, 0, 0, .08);
13: }
14: 
15: * { box-sizing: border-box; }
16: 
17: body {
18:     margin: 0;
19:     font-family: "Segoe UI", Arial, sans-serif;
20:     color: var(--text);
21:     background: var(--bg);
22:     line-height: 1.6;
23: }
24: 
25: a { color: var(--main); text-decoration: none; }
26: a:hover { color: var(--main-dark); }
27: 
28: img { max-width: 100%; }
29: 
30: hr { border: none; border-top: 1px solid var(--border); margin: 0; }
31: 
32: h1, h2, h3 { line-height: 1.3; margin-top: 0; }
33: h2 { font-size: 24px; }
34: 
35: main { max-width: 1100px; margin: 0 auto; padding: 24px 16px; }
36: 
```

**Giải thích chi tiết từng dòng:**
- **Dòng 1:** Ghi chú phân vùng mở đầu cho phần quy tắc chung.
- **Dòng 2–13 (`:root { ... }`):** Khai báo **10 biến CSS toàn cục** (*CSS Custom Properties*) gắn vào phần tử gốc `<html>` để gọi lại bằng `var(...)` ở mọi nơi:
  - **Dòng 3:** `--main: #ee4d2d;` — Màu cam đỏ chủ đạo thương hiệu (giống phong cách ShopeeFood/ẩm thực, kích thích vị giác).
  - **Dòng 4:** `--main-dark: #d63b1c;` — Màu cam đỏ sẫm hơn dùng khi di chuột (`:hover`) lên nút hoặc liên kết.
  - **Dòng 5:** `--main-light: #fff1ee;` — Màu hồng cam rất nhạt làm nền nhấn nhẹ cho voucher, ô radio đang chọn, tiêu đề bảng giỏ hàng, khung tra cứu đơn.
  - **Dòng 6:** `--text: #222;` — Màu chữ chính (xám than đậm, dễ chịu cho mắt hơn đen tuyền `#000`).
  - **Dòng 7:** `--muted: #777;` — Màu chữ phụ (mô tả mờ, hạn dùng voucher, địa chỉ quán).
  - **Dòng 8:** `--bg: #f5f5f5;` — Màu nền tổng thể xám rất nhạt để các thẻ trắng nổi bật lên.
  - **Dòng 9:** `--white: #fff;` — Màu trắng tinh dùng cho thẻ nội dung và header.
  - **Dòng 10:** `--border: #e5e5e5;` — Màu đường viền mảnh dịu mắt.
  - **Dòng 11:** `--radius: 12px;` — Độ bo tròn góc tiêu chuẩn cho các khung lớn/thẻ.
  - **Dòng 12:** `--shadow: 0 2px 8px rgba(0, 0, 0, .08);` — Đổ bóng mềm lệch xuống `2px`, độ nhòe `8px`, đen trong suốt `8%`.
  - **Dòng 13:** `}` — Đóng khối `:root`.
- **Dòng 14:** Dòng trống phân tách.
- **Dòng 15:** `* { box-sizing: border-box; }` — Áp dụng cho mọi thẻ trên trang: khi đặt `width: 100%` kèm `padding` và `border`, tổng kích thước vẫn giữ đúng `100%` thay vì bị phình tràn khỏi khung cha.
- **Dòng 16:** Dòng trống phân tách.
- **Dòng 17–23 (`body`):**
  - **Dòng 18:** `margin: 0;` — Xóa khoảng lề trắng mặc định `8px` của trình duyệt quanh trang web.
  - **Dòng 19:** `font-family: "Segoe UI", Arial, sans-serif;` — Chọn font không chân hiện đại, hỗ trợ tiếng Việt rất đẹp trên Windows/macOS.
  - **Dòng 20–21:** Áp dụng màu chữ `--text` và màu nền `--bg`.
  - **Dòng 22:** `line-height: 1.6;` — Giãn dòng thoáng `1.6` lần cỡ chữ cho dễ đọc đoạn văn dài.
  - **Dòng 23:** `}` — Đóng khối `body`.
- **Dòng 24:** Dòng trống phân tách.
- **Dòng 25:** `a { color: var(--main); text-decoration: none; }` — Toàn bộ thẻ liên kết có màu cam đỏ và bỏ gạch chân mặc định.
- **Dòng 26:** `a:hover { color: var(--main-dark); }` — Khi rê chuột vào liên kết, màu chữ chuyển sang cam sẫm.
- **Dòng 27:** Dòng trống phân tách.
- **Dòng 28:** `img { max-width: 100%; }` — Ngăn mọi hình ảnh bị tràn ra ngoài khung chứa trên màn hình nhỏ.
- **Dòng 29:** Dòng trống phân tách.
- **Dòng 30:** `hr { border: none; border-top: 1px solid var(--border); margin: 0; }` — Xóa viền 3D thô mặc định của thẻ `<hr>`, thay bằng 1 đường kẻ ngang phẳng `1px` màu `--border`, bỏ lề trên dưới.
- **Dòng 31:** Dòng trống phân tách.
- **Dòng 32:** `h1, h2, h3 { line-height: 1.3; margin-top: 0; }` — Tiêu đề giãn dòng gọn `1.3` và bỏ khoảng cách thừa phía trên để căn thẳng mép khung.
- **Dòng 33:** `h2 { font-size: 24px; }` — Cố định cỡ chữ tiêu đề cấp 2 là `24px`.
- **Dòng 34:** Dòng trống phân tách.
- **Dòng 35:** `main { max-width: 1100px; margin: 0 auto; padding: 24px 16px; }` — Khung nội dung chính rộng tối đa `1100px`, tự căn giữa ngang màn hình (`margin: 0 auto`) và đệm trong `24px` trên/dưới, `16px` trái/phải.
- **Dòng 36:** Dòng trống phân tách sang phần Header.

#### Đoạn 2: Header, Thanh điều hướng, Badge giỏ hàng & Thanh hành động (Dòng 37–119)

```css
37: /* ===== Header / Nav ===== */
38: header {
39:     background: var(--white);
40:     padding: 10px 32px;
41:     box-shadow: var(--shadow);
42:     position: sticky;
43:     top: 0;
44:     z-index: 50;
45: }
46: 
47: .logo img { height: 56px; width: auto; display: block; border-radius: 8px; }
48: 
49: header nav ul,
50: nav ul {
51:     list-style: none;
52:     margin: 8px 0 0;
53:     padding: 0;
54:     display: flex;
55:     flex-wrap: wrap;
56:     gap: 4px;
57: }
58: 
59: nav a {
60:     display: inline-block;
61:     padding: 8px 14px;
62:     color: var(--text);
63:     font-weight: 600;
64:     border-bottom: 3px solid transparent;
65: }
66: nav a:hover { color: var(--main); border-bottom-color: var(--main); }
67: 
68: body > nav { background: var(--white); padding: 8px 32px; box-shadow: var(--shadow); }
69: 
70: #cart-count {
71:     display: inline-block;
72:     min-width: 20px;
73:     padding: 0 6px;
74:     margin-left: 4px;
75:     background: var(--main);
76:     color: #fff;
77:     font-size: 12px;
78:     text-align: center;
79:     border-radius: 10px;
80: }
81: 
82: /* Thanh phụ ở trang chủ */
83: .fufillment, .user-action, .language { margin: 6px 0; font-size: 14px; }
84: .fufillment a, .user-action a {
85:     display: inline-block;
86:     margin-right: 8px;
87:     padding: 4px 12px;
88:     border: 1px solid var(--main);
89:     border-radius: 20px;
90: }
91: .fufillment a:hover, .user-action a:hover { background: var(--main); color: #fff; }
92: 
93: .nut-giaohang a {
94:     display: inline-block;
95:     padding: 10px 24px;
96:     background: var(--main);
97:     color: #fff;
98:     font-weight: 700;
99:     border-radius: 8px;
100: }
101: .nut-giaohang a:hover { background: var(--main-dark); color: #fff; }
102: 
103: /* Header trang chủ: gọn lại thành hàng ngang, không dính khi cuộn
104:    (chỉ áp dụng cho header có thanh .fufillment, tức index.html) */
105: header:has(.fufillment) {
106:     position: static;
107:     display: flex;
108:     flex-wrap: wrap;
109:     align-items: center;
110:     gap: 8px 20px;
111: }
112: header:has(.fufillment) br { display: none; }
113: header:has(.fufillment) hr { flex-basis: 100%; }
114: header:has(.fufillment) nav ul { margin: 0; }
115: header:has(.fufillment) .fufillment,
116: header:has(.fufillment) .user-action,
117: header:has(.fufillment) .language { margin: 0; }
118: header:has(.fufillment) .language { margin-left: auto; }
119: 
```

**Giải thích chi tiết từng dòng:**
- **Dòng 37:** Ghi chú khu vực Header / Nav.
- **Dòng 38–45 (`header`):** Nền trắng, đệm `10px` trên/dưới và `32px` trái/phải, có bóng đổ `--shadow`. Thuộc tính `position: sticky; top: 0; z-index: 50;` giữ thanh header luôn dính ở mép trên khi người dùng cuộn xuống và nằm nổi trên các thẻ nội dung (nhưng nằm dưới popup vì popup có `z-index: 100`).
- **Dòng 46:** Dòng trống phân tách.
- **Dòng 47:** `.logo img { height: 56px; width: auto; display: block; border-radius: 8px; }` — Cố định chiều cao ảnh logo `56px`, chiều rộng tự co đúng tỉ lệ gốc (`width: auto`), loại bỏ khoảng trống chân ảnh (`display: block`) và bo góc nhẹ `8px`.
- **Dòng 48:** Dòng trống phân tách.
- **Dòng 49–57 (`header nav ul, nav ul`):** Xóa dấu chấm đầu dòng (`list-style: none`), cách logo phía trên `8px`, bỏ padding mặc định, xếp các mục menu nằm ngang bằng Flexbox (`display: flex`), cho phép tự xuống dòng nếu hẹp (`flex-wrap: wrap`) với khoảng cách `4px` giữa các mục.
- **Dòng 58:** Dòng trống phân tách.
- **Dòng 59–65 (`nav a`):** Mỗi liên kết menu hiển thị dạng `inline-block`, đệm `8px 14px` cho vùng bấm rộng, chữ đậm `600`, sẵn một đường gạch chân `3px` trong suốt (`transparent`) để khi hover không bị giật khung.
- **Dòng 66:** `nav a:hover { color: var(--main); border-bottom-color: var(--main); }` — Rê chuột vào mục menu nào thì chữ và gạch dưới `3px` của mục đó chuyển sang màu cam đỏ.
- **Dòng 67:** Dòng trống phân tách.
- **Dòng 68:** `body > nav { ... }` — Quy tắc tương thích ngược cho trang nào đặt thẻ `<nav>` trực tiếp dưới `<body>` (từ giai đoạn HTML tĩnh trước khi gộp vào `layouts/main.php`).
- **Dòng 69:** Dòng trống phân tách.
- **Dòng 70–80 (`#cart-count`):** Định dạng huy hiệu đếm số món trong giỏ hàng: rộng tối thiểu `20px`, đệm ngang `6px`, cách chữ "Giỏ hàng" `4px`, nền cam đỏ, chữ trắng cỡ `12px`, căn giữa và bo tròn thành hình viên thuốc (`border-radius: 10px`).
- **Dòng 81:** Dòng trống phân tách.
- **Dòng 82–91 (`.fufillment, .user-action, .language`):** Định dạng cho thanh trạng thái người dùng `.user-action` (nút **Đăng nhập**, **Đăng ký**, **Đăng xuất** trong `layouts/main.php`) cùng 2 class kế thừa từ bản HTML tĩnh cũ (`.fufillment`, `.language`). Các thẻ `<a>` bên trong có kiểu nút viên thuốc viền cam (`border: 1px solid var(--main); border-radius: 20px; padding: 4px 12px`), khi di chuột vào (dòng 91) sẽ đổi nền cam chữ trắng.
- **Dòng 92:** Dòng trống phân tách.
- **Dòng 93–101 (`.nut-giaohang a`):** Nút kêu gọi hành động lớn màu cam nền đặc, chữ trắng đậm `700`, bo góc `8px`, rê chuột sang cam sẫm `--main-dark` (dùng cho nút "Đặt hàng ngay" / giao hàng ở trang chủ cũ).
- **Dòng 102:** Dòng trống phân tách.
- **Dòng 103–118 (`header:has(.fufillment)`):** Quy tắc CSS hiện đại dùng bộ chọn `:has()` dành riêng cho phiên bản HTML tĩnh `index.html` trước kia (khi header còn chứa `.fufillment`, `<br>`, `<hr>`, `.language`): tắt `sticky` (`position: static`), xếp ngang toàn bộ bằng Flexbox, ẩn thẻ `<br>`, ép `<hr>` chiếm đủ 100% chiều ngang để ngắt hàng, xóa margin thừa và đẩy `.language` sang sát mép phải (`margin-left: auto`). Trên phiên bản PHP hiện tại dùng `layouts/main.php` không có `.fufillment` nên header vẫn giữ hiệu ứng `sticky` mượt mà.
- **Dòng 119:** Dòng trống phân tách sang phần nút & input.

#### Đoạn 3: Nút bấm & ô nhập liệu dùng chung toàn site (Dòng 120–157)

```css
120: /* ===== Nút & ô nhập chung ===== */
121: button, .btn-order, .btn-catering, .voucher-button, .continue-shopping {
122:     cursor: pointer;
123:     font-family: inherit;
124: }
125: 
126: input, select, textarea {
127:     font-family: inherit;
128:     font-size: 15px;
129:     padding: 8px 10px;
130:     border: 1px solid var(--border);
131:     border-radius: 8px;
132:     background: #fff;
133:     max-width: 100%;
134: }
135: input:focus, select:focus, textarea:focus {
136:     outline: none;
137:     border-color: var(--main);
138:     box-shadow: 0 0 0 3px rgba(238, 77, 45, .15);
139: }
140: 
141: button[type="submit"], .btn-order, .btn-catering, .voucher-button,
142: .member-register, .checkout-button, .btn-confirm, .btn-add, .continue-shopping {
143:     display: inline-block;
144:     padding: 10px 20px;
145:     border: none;
146:     border-radius: 8px;
147:     background: var(--main);
148:     color: #fff;
149:     font-size: 15px;
150:     font-weight: 700;
151:     text-align: center;
152:     transition: background .2s;
153: }
154: button[type="submit"]:hover, .btn-order:hover, .btn-catering:hover, .voucher-button:hover,
155: .member-register:hover, .checkout-button:hover, .btn-confirm:hover, .btn-add:hover,
156: .continue-shopping:hover { background: var(--main-dark); color: #fff; }
157: 
```

**Giải thích chi tiết từng dòng:**
- **Dòng 120:** Ghi chú phân vùng nút & ô nhập liệu.
- **Dòng 121–124:** Mọi thẻ `<button>` và các nút liên kết (`.btn-order`, `.btn-catering`, `.voucher-button`, `.continue-shopping`) đều đổi con trỏ chuột thành hình bàn tay (`cursor: pointer`) và kế thừa font của `body` (`font-family: inherit`).
- **Dòng 125:** Dòng trống phân tách.
- **Dòng 126–134 (`input, select, textarea`):** Đồng bộ giao diện tất cả ô nhập văn bản, hộp chọn và vùng nhập ghi chú: kế thừa font, cỡ `15px`, đệm `8px 10px`, viền mảnh `1px` bo góc `8px`, nền trắng và không bao giờ vượt quá 100% khung cha (`max-width: 100%`).
- **Dòng 135–139 (`:focus`):** Khi người dùng bấm chuột vào ô nhập liệu, tắt viền đen thô mặc định (`outline: none`), đổi viền sang màu cam `--main` và tạo vầng sáng cam mờ `3px` (`rgba(238, 77, 45, .15)`) rất chuyên nghiệp.
- **Dòng 140:** Dòng trống phân tách.
- **Dòng 141–153:** Gom tất cả nút hành động chính trên toàn website (nút submit form, đặt hàng, đặt tiệc, dùng voucher, đăng ký/nâng cấp thành viên, thanh toán, xác nhận popup, thêm vào giỏ, tiếp tục mua sắm) về 1 phong cách đồng bộ: nền cam đỏ, chữ trắng in đậm `700`, cỡ `15px`, đệm `10px 20px`, bỏ viền, bo góc `8px`, và có hiệu ứng chuyển màu nền mượt trong `0.2` giây (`transition: background .2s`).
- **Dòng 154–156:** Khi rê chuột lên bất kỳ nút nào trong danh sách trên, màu nền tối dần sang `--main-dark` và giữ nguyên chữ trắng `#fff`.
- **Dòng 157:** Dòng trống phân tách sang phần Trang chủ.

#### Đoạn 4: Giao diện Trang chủ (`.hero`, `.about-us`, `.order-service`) (Dòng 158–195)

```css
158: /* ===== Trang chủ ===== */
159: .hero {
160:     max-width: 1100px;
161:     margin: 24px auto;
162:     display: flex;
163:     flex-wrap: wrap;
164:     align-items: center;
165:     gap: 24px;
166:     background: var(--white);
167:     border-radius: var(--radius);
168:     box-shadow: var(--shadow);
169:     overflow: hidden;
170: }
171: .hero-image { flex: 1 1 400px; }
172: .hero-image img { display: block; width: 100%; height: 100%; object-fit: cover; }
173: .hero-content { flex: 1 1 360px; padding: 24px; }
174: .hero-content h1 { font-size: 34px; color: var(--main); }
175: 
176: .about-us, .order-service {
177:     max-width: 1100px;
178:     margin: 24px auto;
179:     padding: 24px;
180:     background: var(--white);
181:     border-radius: var(--radius);
182:     box-shadow: var(--shadow);
183: }
184: .about-us h2, .order-service h2 { color: var(--main); }
185: 
186: .order-tracking, .catering-service {
187:     margin-top: 20px;
188:     padding: 20px;
189:     background: var(--main-light);
190:     border-radius: var(--radius);
191: }
192: .order-tracking form { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
193: .order-tracking input { flex: 1 1 220px; }
194: .catering-service img { display: block; width: 100%; max-width: 700px; border-radius: var(--radius); margin-bottom: 12px; }
195: 
```

**Giải thích chi tiết từng dòng:**
- **Dòng 158:** Ghi chú phân vùng Trang chủ (`index.php`).
- **Dòng 159–170 (`.hero`):** Khối giới thiệu lớn đầu trang chủ: rộng tối đa `1100px`, căn giữa, bố cục Flexbox 2 nửa (ảnh + chữ) tự xuống hàng khi hẹp (`flex-wrap: wrap`), căn giữa theo chiều dọc (`align-items: center`), khoảng cách `24px`, nền trắng bo góc có bóng đổ, `overflow: hidden` cắt gọn góc ảnh nằm sát viền bo tròn.
- **Dòng 171:** `.hero-image { flex: 1 1 400px; }` — Khung ảnh chiếm ít nhất `400px` và tự giãn đều phần còn lại.
- **Dòng 172:** `.hero-image img` — Ảnh phủ kín khung (`width: 100%; height: 100%`) và dùng `object-fit: cover` để cắt cân đối không bao giờ bị méo/dẹt hình.
- **Dòng 173:** `.hero-content { flex: 1 1 360px; padding: 24px; }` — Khối chữ rộng tối thiểu `360px`, đệm trong `24px`.
- **Dòng 174:** `.hero-content h1` — Tiêu đề chính trang chủ cỡ lớn `34px`, màu cam thương hiệu.
- **Dòng 175:** Dòng trống phân tách.
- **Dòng 176–183 (`.about-us, .order-service`):** Hai khối giới thiệu và dịch vụ đặt hàng kiểu thẻ trắng căn giữa (`max-width: 1100px`), đệm `24px`, bo góc, có bóng đổ.
- **Dòng 184:** Tô màu cam đỏ cho tiêu đề `<h2>` bên trong 2 khối này.
- **Dòng 185:** Dòng trống phân tách.
- **Dòng 186–191 (`.order-tracking, .catering-service`):** Hai hộp con nổi bật (tra cứu mã đơn hàng và giới thiệu dịch vụ đặt tiệc) đặt trên nền cam nhạt `--main-light`, bo góc `12px`, đệm `20px`.
- **Dòng 192:** `.order-tracking form` — Xếp ô nhập mã đơn và nút tra cứu nằm cùng hàng ngang bằng Flexbox, cách nhau `8px`.
- **Dòng 193:** `.order-tracking input { flex: 1 1 220px; }` — Ô nhập mã đơn tự co giãn chiếm hết khoảng trống còn lại trên hàng (tối thiểu `220px`).
- **Dòng 194:** `.catering-service img` — Ảnh minh họa tiệc rộng tối đa `700px`, bo góc, cách nội dung bên dưới `12px`.
- **Dòng 195:** Dòng trống phân tách sang phần Banner & Thẻ trang con.

#### Đoạn 5: Banner đầu trang, Khối thẻ trắng, Cửa hàng & Khuyến mãi (Dòng 196–252)

```css
196: /* ===== Banner các trang ===== */
197: .store-banner, .promotion-banner, .member-banner, .cart-banner {
198:     text-align: center;
199:     padding: 36px 20px;
200:     margin-bottom: 24px;
201:     color: #fff;
202:     background: linear-gradient(135deg, var(--main), #ff8a5c);
203:     border-radius: var(--radius);
204: }
205: .store-banner h1, .promotion-banner h1, .member-banner h1, .cart-banner h1 { margin-bottom: 8px; }
206: .store-banner p, .promotion-banner p, .member-banner p, .cart-banner p { margin: 0; }
207: 
208: /* Khối nội dung dạng "thẻ trắng" */
209: .store-intro, .store-section, .store-contact, .promotion-section, .member-section {
210:     background: var(--white);
211:     padding: 24px;
212:     margin-bottom: 24px;
213:     border-radius: var(--radius);
214:     box-shadow: var(--shadow);
215: }
216: .store-intro h2, .store-section h2, .store-contact h2,
217: .promotion-section h2, .member-section h2 { color: var(--main); }
218: 
219: /* ===== Cửa hàng ===== */
220: .store-list, .promotion-list, .voucher-list, .member-list {
221:     display: grid;
222:     grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
223:     gap: 20px;
224: }
225: .store-card, .promotion-card {
226:     padding: 20px;
227:     background: #fff;
228:     border: 1px solid var(--border);
229:     border-radius: var(--radius);
230: }
231: .store-card h3, .promotion-card h3 { color: var(--main); }
232: .store-card p { margin: 6px 0; }
233: 
234: /* ===== Khuyến mãi ===== */
235: .voucher-card {
236:     background: var(--main-light);
237:     border: 2px dashed var(--main);
238:     border-radius: var(--radius);
239:     padding: 20px;
240: }
241: .voucher-card h3 { font-size: 26px; color: var(--main); }
242: .voucher-card p { margin: 4px 0; }
243: .voucher-code {
244:     display: inline-block;
245:     padding: 2px 10px;
246:     background: #fff;
247:     border-radius: 6px;
248:     font-weight: 700;
249: }
250: .voucher-expiry { font-size: 13px; color: var(--muted); }
251: .voucher-button { margin-top: 10px; }
252: 
```

**Giải thích chi tiết từng dòng:**
- **Dòng 196:** Ghi chú phân vùng Banner dùng chung cho 4 trang (`cuahang.php`, `khuyenmai.php`, `thanhvien.php`, `giohang.php`).
- **Dòng 197–204:** Định kiểu chung cho cả 4 banner: chữ căn giữa, đệm thoáng `36px` trên/dưới và `20px` trái/phải, cách phần bên dưới `24px`, chữ màu trắng, nền chuyển sắc chéo `135deg` từ cam đỏ `--main` sang cam sáng `#ff8a5c` rất bắt mắt, bo góc `12px`.
- **Dòng 205–206:** Thu gọn khoảng cách dưới `<h1>` còn `8px` và xóa lề thừa của đoạn mô tả `<p>` trong banner.
- **Dòng 207:** Dòng trống phân tách.
- **Dòng 208–215:** Gom 5 khối nội dung của các trang con về chung 1 mẫu **"thẻ trắng"**: nền `--white`, đệm `24px`, cách khối tiếp theo `24px`, bo góc `12px`, bóng đổ `--shadow`.
- **Dòng 216–217:** Toàn bộ tiêu đề `<h2>` trong 5 khối trên đều mang màu cam thương hiệu `--main`.
- **Dòng 218:** Dòng trống phân tách.
- **Dòng 219:** Ghi chú phân vùng Cửa hàng (và lưới dùng chung).
- **Dòng 220–224 (`.store-list, .promotion-list, .voucher-list, .member-list`):** Dùng **CSS Grid tự co giãn**: `grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));` — trình duyệt tự động tính xem chiều rộng màn hình nhét được bao nhiêu cột rộng tối thiểu `260px`, rồi chia đều phần dư (`1fr`) cho các cột, khoảng cách giữa các thẻ là `20px`. Không cần viết media query riêng mà lưới vẫn tự chuyển từ 3 cột → 2 cột → 1 cột cực gọn!
- **Dòng 225–230 (`.store-card, .promotion-card`):** Định dạng thẻ chi nhánh và thẻ chương trình nổi bật: đệm `20px`, nền trắng, viền xám mảnh `1px`, bo góc `12px`.
- **Dòng 231:** Tiêu đề `<h3>` bên trong 2 loại thẻ này có màu cam `--main`.
- **Dòng 232:** Khoảng cách trên/dưới các dòng thông tin cửa hàng (Địa chỉ, Giờ, Hotline) là `6px`.
- **Dòng 233:** Dòng trống phân tách.
- **Dòng 234:** Ghi chú phân vùng Khuyến mãi (`khuyenmai.php`).
- **Dòng 235–240 (`.voucher-card`):** Thiết kế thẻ phiếu giảm giá: nền hồng cam nhạt `--main-light`, viền **nét đứt `2px dashed var(--main)`** tạo cảm giác giống vé cắt coupon, bo góc `12px`, đệm `20px`.
- **Dòng 241:** Mức giảm `<h3>` cỡ lớn `26px`, màu cam nổi bật.
- **Dòng 242:** Các dòng mô tả `<p>` trong voucher cách nhau gọn `4px`.
- **Dòng 243–249 (`.voucher-code`):** Ô hiển thị mã (`DOOF10`, `DOOF20`, `DOOF30`): dạng `inline-block` ôm vừa chữ, nền trắng nổi trên nền hồng cam, đệm `2px 10px`, bo góc `6px`, in đậm `700`.
- **Dòng 250:** `.voucher-expiry` — Hạn sử dụng cỡ nhỏ `13px`, chữ xám mờ `--muted`.
- **Dòng 251:** `.voucher-button { margin-top: 10px; }` — Đẩy nút **"Sử dụng ngay"** xuống cách dòng hạn dùng `10px` (màu sắc & bo góc nút đã kế thừa từ dòng 141–156).
- **Dòng 252:** Dòng trống phân tách sang phần Thành viên.

#### Đoạn 6: Thẻ hạng thành viên & trạng thái gói hiện tại `.current-rank` (Dòng 253–275)

```css
253: /* ===== Thành viên ===== */
254: .member-card {
255:     padding: 24px;
256:     text-align: center;
257:     background: #fff;
258:     border: 2px solid var(--border);
259:     border-radius: var(--radius);
260:     box-shadow: var(--shadow);
261: }
262: .member-card.silver { border-color: #b8c0c8; }
263: .member-card.gold { border-color: #f5b301; }
264: .member-card.diamond { border-color: #38b6ff; }
265: .member-card.current-rank { border-width: 5px; box-shadow: 0 6px 20px rgba(0, 0, 0, .18); }
266: .member-card.silver.current-rank { border-color: #5c6670; }
267: .member-card.gold.current-rank { border-color: #d49600; }
268: .member-card.diamond.current-rank { border-color: #0077cc; }
269: .member-icon { font-size: 48px; }
270: .member-desc { color: var(--muted); margin-top: 0; }
271: .member-benefits { text-align: left; margin: 16px 0; }
272: .member-benefits p { margin: 6px 0; }
273: /* các <hr> nằm giữa thẻ thành viên làm vỡ lưới, ẩn đi */
274: .member-list > hr { display: none; }
275: 
```

**Giải thích chi tiết từng dòng:**
- **Dòng 253:** Ghi chú phân vùng Thành viên (`thanhvien.php`).
- **Dòng 254–261 (`.member-card`):** Định dạng khung chung cho 3 thẻ thành viên: đệm `24px`, căn giữa văn bản, nền trắng, viền mặc định dày `2px`, bo góc `12px`, bóng đổ `--shadow`.
- **Dòng 262:** `.member-card.silver` — Gói Bạc có viền màu bạc sáng `#b8c0c8`.
- **Dòng 263:** `.member-card.gold` — Gói Vàng có viền màu vàng ánh kim `#f5b301`.
- **Dòng 264:** `.member-card.diamond` — Gói Kim Cương có viền màu xanh lam sáng `#38b6ff`.
- **Dòng 265:** `.member-card.current-rank` — Khi PHP ở `thanhvien.php` gắn thêm class `current-rank` cho hạng người dùng đang sở hữu, viền tăng dày gấp 2.5 lần lên `5px` và bóng đổ đậm/rộng hơn (`0 6px 20px rgba(0,0,0,.18)`) để nổi bật rõ rệt so với 2 thẻ còn lại.
- **Dòng 266–268:** Tăng độ tương phản màu viền khi đang là hạng hiện tại: Bạc đổi sang xám thép đậm `#5c6670`, Vàng sang vàng đồng đậm `#d49600`, Kim Cương sang xanh dương đậm `#0077cc`.
- **Dòng 269:** `.member-icon { font-size: 48px; }` — Phóng to emoji huy chương/kim cương (`🥈`, `🥇`, `💎`) lên `48px`.
- **Dòng 270:** `.member-desc` — Dòng mô tả phụ màu xám nhạt, sát tiêu đề.
- **Dòng 271–272 (`.member-benefits`):** Danh sách quyền lợi dấu `✓` được căn trái (`text-align: left`) dù cả thẻ căn giữa để các dấu tích thẳng cột đẹp mắt, cách trên dưới `16px`, mỗi dòng cách nhau `6px`.
- **Dòng 273–274:** Ghi chú và quy tắc `.member-list > hr { display: none; }` — ẩn bất kỳ thẻ `<hr>` con trực tiếp nào trong `.member-list` (tương thích ngược với bản HTML cũ vốn có `<hr>` giữa các thẻ khiến lưới CSS Grid bị đếm nhầm làm 1 cột trống).
- **Dòng 275:** Dòng trống phân tách sang phần Thực đơn.

#### Đoạn 7: Thực đơn & Thẻ món ăn (`.food-menu`, `.category-btn`, `.food-card`) (Dòng 276–345)

```css
276: /* ===== Thực đơn ===== */
277: .food-menu { max-width: 1200px; margin: 0 auto; padding: 24px 16px; }
278: .food-menu > h2 { color: var(--main); margin-bottom: 4px; }
279: .food-menu > p { color: var(--muted); margin-top: 0; }
280: 
281: .category-btn {
282:     margin: 4px 6px 12px 0;
283:     padding: 8px 18px;
284:     background: #fff;
285:     border: 1px solid var(--border);
286:     border-radius: 20px;
287:     font-weight: 600;
288:     transition: all .2s;
289: }
290: .category-btn:hover, .category-btn.active { background: var(--main); border-color: var(--main); color: #fff; }
291: 
292: .food-list {
293:     display: grid;
294:     grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
295:     gap: 20px;
296:     margin-top: 12px;
297: }
298: 
299: .food-card {
300:     display: flex;
301:     flex-direction: column;
302:     background: #fff;
303:     border-radius: var(--radius);
304:     box-shadow: var(--shadow);
305:     overflow: hidden;
306:     transition: transform .2s, box-shadow .2s;
307: }
308: .food-card:hover { transform: translateY(-3px); box-shadow: 0 6px 16px rgba(0, 0, 0, .12); }
309: 
310: .food-image img { display: block; width: 100%; height: 210px; object-fit: cover; }
311: 
312: .food-info { padding: 14px 16px 6px; }
313: .food-info h3 { font-size: 18px; margin: 8px 0; }
314: 
315: .food-tag {
316:     display: inline-block;
317:     padding: 2px 10px;
318:     background: var(--main);
319:     color: #fff;
320:     font-size: 12px;
321:     font-weight: 600;
322:     border-radius: 4px;
323: }
324: 
325: .food-description { font-size: 14px; color: #555; margin: 6px 0; }
326: .food-address { font-size: 13px; color: var(--muted); margin: 6px 0; }
327: 
328: .food-option { padding: 4px 16px; font-size: 14px; }
329: .food-info .food-option { padding: 4px 0; }
330: .food-option label { display: inline-block; margin-right: 6px; }
331: .food-option select { margin: 2px 8px 2px 0; }
332: .food-option input[type="number"], .food-bottom input[type="number"] { width: 70px; }
333: 
334: .food-bottom {
335:     display: flex;
336:     flex-wrap: wrap;
337:     align-items: center;
338:     justify-content: space-between;
339:     gap: 8px;
340:     margin-top: auto;
341:     padding: 12px 16px 16px;
342: }
343: .food-info .food-bottom { padding: 12px 0 10px; }
344: .food-price { margin: 0; font-size: 18px; font-weight: 700; color: var(--main); }
345: 
```

**Giải thích chi tiết từng dòng:**
- **Dòng 276:** Ghi chú phân vùng Thực đơn (`thucdon.php` của QA).
- **Dòng 277–279:** Khung `.food-menu` rộng hơn chút (`1200px`) để chứa đẹp lưới 3 thẻ món ăn; tiêu đề `<h2>` màu cam, phụ đề `<p>` màu xám nhạt.
- **Dòng 280:** Dòng trống phân tách.
- **Dòng 281–290 (`.category-btn`):** Các nút lọc danh mục (*Tất cả*, *Món nước*, *Món chiên*, *Đồ ăn vặt*, *Đồ uống*) dạng viên thuốc (`border-radius: 20px`), nền trắng viền xám; khi di chuột (`:hover`) hoặc đang chọn (`.active`), chuyển mượt (`transition: all .2s`) sang nền cam chữ trắng.
- **Dòng 291:** Dòng trống phân tách.
- **Dòng 292–297 (`.food-list`):** Lưới CSS Grid `repeat(auto-fill, minmax(300px, 1fr))`. Lưu ý lý do chọn `auto-fill` (khác `auto-fit` ở dòng 222): khi lọc danh mục chỉ còn 1 món ăn, `auto-fill` giữ kích thước thẻ ở 1/3 chiều rộng chuẩn thay vì kéo dãn 1 thẻ món ăn rộng ngoác hết cả màn hình!
- **Dòng 298:** Dòng trống phân tách.
- **Dòng 299–308 (`.food-card`):** Mỗi thẻ món là 1 cột Flexbox (`display: flex; flex-direction: column`), nền trắng, bo góc, bóng đổ, `overflow: hidden` cắt mượt góc ảnh. Khi rê chuột (`:hover`, dòng 308), thẻ nhấc nhẹ lên `3px` (`transform: translateY(-3px)`) kèm bóng sâu hơn tạo cảm giác tương tác sống động.
- **Dòng 309:** Dòng trống phân tách.
- **Dòng 310:** `.food-image img` — Mọi ảnh món ăn đều có chiều cao đồng nhất `210px`, rộng `100%`, `object-fit: cover` giúp hàng thẻ đều tăm tắp dù ảnh gốc khác tỉ lệ.
- **Dòng 311:** Dòng trống phân tách.
- **Dòng 312–313:** Khối thông tin `.food-info` đệm `14px 16px 6px`, tên món `<h3>` cỡ `18px`.
- **Dòng 314:** Dòng trống phân tách.
- **Dòng 315–323 (`.food-tag`):** Nhãn nổi bật (như *"Đặc sản Hải Phòng"*, *"Best seller của quán"*) dạng badge cam chữ trắng nhỏ gọn `12px`, bo góc `4px`.
- **Dòng 324:** Dòng trống phân tách.
- **Dòng 325–326:** Mô tả món chữ `14px` xám đậm `#555`; địa chỉ quán nhỏ hơn `13px` màu xám mờ `--muted`.
- **Dòng 327:** Dòng trống phân tách.
- **Dòng 328–332 (`.food-option`):** Khu chọn kích cỡ/phần ăn (`<select>`) và số lượng (`input[type="number"]` cố định gọn `width: 70px`); dòng 329 bỏ padding ngang thừa nếu `.food-option` nằm lồng trong `.food-info`.
- **Dòng 333:** Dòng trống phân tách.
- **Dòng 334–344 (`.food-bottom` & `.food-price`):** Chân thẻ món ăn chứa giá tiền (trái) và nút thêm vào giỏ (phải) nhờ `justify-content: space-between`. Đặc biệt thuộc tính **`margin-top: auto;` ở dòng 340** đẩy chân thẻ xuống sát đáy của `.food-card`, nên dù món này mô tả 2 dòng còn món bên cạnh mô tả 5 dòng, hàng giá & nút đặt món của các thẻ vẫn thẳng tắp một hàng ngang!
- **Dòng 345:** Dòng trống phân tách sang phần Giỏ hàng.

#### Đoạn 8: Giao diện Giỏ hàng & Bảng tóm tắt thanh toán (Dòng 346–382)

```css
346: /* ===== Giỏ hàng ===== */
347: .cart-container {
348:     display: grid;
349:     grid-template-columns: 2fr 1fr;
350:     gap: 20px;
351:     align-items: start;
352: }
353: .cart-products, .cart-summary {
354:     background: #fff;
355:     padding: 20px;
356:     border-radius: var(--radius);
357:     box-shadow: var(--shadow);
358: }
359: .cart-products h2, .cart-summary h2 { color: var(--main); font-size: 20px; }
360: 
361: .cart-table { width: 100%; border-collapse: collapse; }
362: .cart-table th {
363:     text-align: left;
364:     padding: 10px;
365:     background: var(--main-light);
366:     color: var(--main-dark);
367: }
368: .cart-table td { padding: 10px; border-bottom: 1px solid var(--border); }
369: 
370: .empty-cart { text-align: center; padding: 30px 0; color: var(--muted); }
371: 
372: .cart-summary { position: sticky; top: 130px; }
373: .summary-row, .summary-total {
374:     display: flex;
375:     justify-content: space-between;
376:     padding: 8px 0;
377: }
378: .summary-row.total, .summary-total { border-top: 1px solid var(--border); margin-top: 8px; padding-top: 12px; font-size: 18px; }
379: .summary-row.total strong, .summary-total strong:last-child { color: var(--main); }
380: .checkout-button { width: 100%; margin: 14px 0 8px; padding: 12px; font-size: 16px; }
381: .continue-link { display: block; text-align: center; }
382: 
```

**Giải thích chi tiết từng dòng:**
- **Dòng 346:** Ghi chú phân vùng Giỏ hàng (`giohang.php` của QA).
- **Dòng 347–352 (`.cart-container`):** Chia bố cục 2 cột tỉ lệ `2fr 1fr` (cột danh sách món chiếm 2/3, cột tóm tắt tiền chiếm 1/3), khoảng cách `20px`, `align-items: start` giữ hộp bên phải ôm vừa chiều cao nội dung chứ không bị kéo dài bằng bảng bên trái (điều kiện cần để `position: sticky` ở dòng 372 hoạt động!).
- **Dòng 353–359 (`.cart-products, .cart-summary`):** Cả 2 cột đều là thẻ trắng bo góc có bóng đổ, tiêu đề `<h2>` màu cam cỡ `20px`.
- **Dòng 360:** Dòng trống phân tách.
- **Dòng 361–368 (`.cart-table`):** Bảng giỏ hàng rộng 100%, gộp đường viền liền mạch (`border-collapse: collapse`); hàng tiêu đề `<th>` căn trái, nền hồng cam nhạt `--main-light`, chữ cam sẫm `--main-dark`; các ô dữ liệu `<td>` đệm `10px` và có đường kẻ ngang mảnh bên dưới phân cách từng món.
- **Dòng 369:** Dòng trống phân tách.
- **Dòng 370:** `.empty-cart` — Khi giỏ trống, căn giữa dòng thông báo với đệm trên dưới `30px` màu chữ xám mờ.
- **Dòng 371:** Dòng trống phân tách.
- **Dòng 372:** `.cart-summary { position: sticky; top: 130px; }` — Hộp tóm tắt thanh toán trượt bám theo khi cuộn danh sách món dài, cách mép trên `130px` để không bị che bởi thanh `<header>` dính.
- **Dòng 373–377 (`.summary-row, .summary-total`):** Mỗi dòng tạm tính / giảm giá thành viên / giảm voucher / tổng cộng xếp 2 đầu trái–phải bằng Flexbox (`justify-content: space-between`).
- **Dòng 378–379:** Dòng tổng thanh toán cuối cùng có đường kẻ phân cách phía trên, chữ to `18px`, và số tiền tổng tô nổi bằng màu cam `--main`.
- **Dòng 380:** `.checkout-button` — Nút **"Đặt hàng"** rộng full 100% hộp tóm tắt, cao hơn chút (`padding: 12px; font-size: 16px`).
- **Dòng 381:** `.continue-link` — Link `"Tiếp tục mua sắm"` hiển thị thành khối riêng căn giữa dưới nút đặt hàng.
- **Dòng 382:** Dòng trống phân tách sang phần Popup.

#### Đoạn 9: Hộp thoại Popup đặt hàng & nâng cấp thành viên (Dòng 383–447)

```css
383: /* Popup đặt hàng (ẩn mặc định; JS thêm class active/show/open hoặc đặt display để mở) */
384: .popup-overlay {
385:     display: none;
386:     position: fixed;
387:     inset: 0;
388:     z-index: 100;
389:     background: rgba(0, 0, 0, .55);
390:     align-items: center;
391:     justify-content: center;
392:     padding: 16px;
393: }
394: .popup-overlay.active, .popup-overlay.show, .popup-overlay.open { display: flex; }
395: 
396: .popup-container {
397:     width: 100%;
398:     max-width: 560px;
399:     max-height: 90vh;
400:     overflow-y: auto;
401:     background: #fff;
402:     border-radius: var(--radius);
403: }
404: .popup-header {
405:     display: flex;
406:     justify-content: space-between;
407:     gap: 12px;
408:     padding: 16px 20px;
409:     background: var(--main);
410:     color: #fff;
411:     border-radius: var(--radius) var(--radius) 0 0;
412: }
413: .popup-header h2 { font-size: 20px; margin-bottom: 2px; }
414: .popup-header p { margin: 0; font-size: 14px; }
415: .popup-close { background: none; border: none; color: #fff; font-size: 28px; line-height: 1; }
416: 
417: .popup-content { padding: 20px; }
418: .form-group { margin-bottom: 14px; }
419: .form-group > label { display: block; margin-bottom: 4px; font-weight: 600; }
420: .form-group label span { color: var(--main); margin-left: 2px; }
421: .form-group input[type="text"], .form-group input[type="tel"] { width: 100%; }
422: 
423: .payment-method { display: grid; gap: 8px; }
424: .payment-option {
425:     display: flex;
426:     gap: 10px;
427:     align-items: center;
428:     padding: 10px 12px;
429:     border: 1px solid var(--border);
430:     border-radius: 8px;
431:     cursor: pointer;
432: }
433: .payment-option:has(input:checked) { border-color: var(--main); background: var(--main-light); }
434: .payment-option p { margin: 0; font-size: 13px; color: var(--muted); }
435: 
436: .order-summary { padding: 12px; background: var(--bg); border-radius: 8px; margin-bottom: 14px; }
437: .popup-actions { display: flex; gap: 10px; justify-content: flex-end; }
438: .btn-back {
439:     padding: 10px 20px;
440:     background: #fff;
441:     border: 1px solid var(--main);
442:     color: var(--main);
443:     font-weight: 700;
444:     border-radius: 8px;
445: }
446: .btn-back:hover { background: var(--main-light); }
447: 
```

**Giải thích chi tiết từng dòng:**
- **Dòng 383:** Ghi chú giải thích cơ chế đóng/mở popup dùng chung cho cả `thanhvien.php` (popup nâng cấp gói của Đức Dũng) và `giohang.php` (popup điền địa chỉ đặt hàng của QA).
- **Dòng 384–393 (`.popup-overlay`):**
  - **Dòng 385:** `display: none;` — Mặc định ẩn hoàn toàn khỏi màn hình.
  - **Dòng 386–387:** `position: fixed; inset: 0;` — Ghim cố định phủ kín 4 cạnh màn hình (`top: 0; right: 0; bottom: 0; left: 0`), không bị trôi khi cuộn trang.
  - **Dòng 388:** `z-index: 100;` — Nằm đè lên trên cả `<header>` (`z-index: 50`) và toàn bộ trang.
  - **Dòng 389:** `background: rgba(0, 0, 0, .55);` — Lớp màn nền đen mờ 55% để làm nổi bật hộp thoại ở giữa.
  - **Dòng 390–392:** Căn hộp thoại chính giữa cả chiều dọc và ngang (`align-items: center; justify-content: center`) và chừa lề an toàn `16px` quanh mép điện thoại.
  - **Dòng 393:** `}` — Đóng khối `.popup-overlay`.
- **Dòng 394:** `.popup-overlay.active, .popup-overlay.show, .popup-overlay.open { display: flex; }` — Chỉ cần JS gắn 1 trong 3 class (`active`, `show`, hoặc `open` — trong `thanhvien.php` dòng 198 dùng `active`), lớp phủ đổi từ `display: none` sang `display: flex` để hiện ngay giữa màn hình.
- **Dòng 395:** Dòng trống phân tách.
- **Dòng 396–403 (`.popup-container`):** Khung hộp thoại trắng rộng 100% tối đa `560px`, cao tối đa `90vh` (90% chiều cao khung nhìn) và tự bật thanh cuộn dọc bên trong (`overflow-y: auto`) nếu nội dung dài (ví dụ khi bung thêm ảnh mã VietQR), bo góc `12px`.
- **Dòng 404–412 (`.popup-header`):** Đầu popup màu cam đỏ, chữ trắng, chia trái (tiêu đề) – phải (nút `×`) bằng Flexbox `justify-content: space-between`, chỉ bo 2 góc trên (`var(--radius) var(--radius) 0 0`) để khớp khít với `.popup-container`.
- **Dòng 413–414:** Chỉnh cỡ chữ `h2` (`20px`) và `p` (`14px`) trong đầu popup cho gọn.
- **Dòng 415:** `.popup-close` — Nút dấu nhân `×` trong suốt không viền, chữ trắng lớn `28px`, `line-height: 1` dễ bấm.
- **Dòng 416:** Dòng trống phân tách.
- **Dòng 417–421 (`.popup-content` & `.form-group`):** Đệm trong `20px`; mỗi nhóm trường cách nhau `14px`; nhãn con trực tiếp `label` hiện thành dòng riêng đậm `600`; dấu sao bắt buộc `<span>*</span>` tô màu cam; ô nhập văn bản/SĐT rộng đủ `100%`.
- **Dòng 422:** Dòng trống phân tách.
- **Dòng 423–432 (`.payment-method` & `.payment-option`):** Các lựa chọn thanh toán xếp chồng bằng Grid cách nhau `8px`. Mỗi `.payment-option` là 1 thẻ ngang Flexbox (`gap: 10px`, căn giữa dọc), có viền xám bo góc `8px` và con trỏ bàn tay `cursor: pointer`.
- **Dòng 433:** **`.payment-option:has(input:checked) { border-color: var(--main); background: var(--main-light); }`** — Điểm nhấn CSS hiện đại cực tinh tế! Không cần viết 1 dòng JavaScript nào để đổi màu thẻ: hễ thẻ `<input type="radio">` nằm bên trong đang ở trạng thái `:checked`, trình duyệt lập tức tô viền cam đỏ và nền hồng cam nhạt cho cả thẻ `.payment-option` cha!
- **Dòng 434:** Mô tả phụ của từng phương thức thanh toán cỡ `13px`, màu xám mờ.
- **Dòng 435:** Dòng trống phân tách.
- **Dòng 436:** `.order-summary` — Khung tóm tắt gói nâng cấp/đơn hàng nền xám nhạt `--bg`, bo góc `8px`, đệm `12px`.
- **Dòng 437:** `.popup-actions` — Hàng nút chân popup xếp ngang bằng Flexbox, dồn sát bên phải (`justify-content: flex-end`), cách nhau `10px`.
- **Dòng 438–446 (`.btn-back` & `:hover`):** Nút phụ **"Quay lại"** kiểu nút viền (nền trắng, viền cam, chữ cam đậm) để phân cấp thị giác rõ ràng với nút chính nền cam đặc **"Xác nhận nâng cấp"** (`.btn-confirm`); khi di chuột vào đổi sang nền hồng nhạt `--main-light`.
- **Dòng 447:** Dòng trống phân tách sang phần Form & Footer.

#### Đoạn 10: Form dùng chung `.booking-section`, Footer & Mobile Responsive `@media` (Dòng 448–497)

```css
448: /* ===== Form đặt tiệc ===== */
449: .booking-section {
450:     max-width: 640px;
451:     margin: 24px auto;
452:     padding: 24px;
453:     background: #fff;
454:     border-radius: var(--radius);
455:     box-shadow: var(--shadow);
456: }
457: .booking-section h2 { color: var(--main); }
458: .booking-section form label { display: block; margin: 12px 0 4px; font-weight: 600; }
459: .booking-section form input:not([type="submit"]),
460: .booking-section form select,
461: .booking-section form textarea { width: 100%; }
462: .booking-section form button { margin-top: 8px; width: 100%; padding: 12px; }
463: 
464: /* dattiec.html dùng <header><h1> */
465: header h1 { margin: 0; font-size: 22px; color: var(--main); }
466: 
467: /* ===== Footer ===== */
468: footer {
469:     margin-top: 32px;
470:     padding: 20px 16px;
471:     background: #2b2b2b;
472:     color: #ddd;
473:     text-align: center;
474: }
475: footer p { margin: 4px 0; }
476: footer a { color: #ffb199; }
477: 
478: .footer-container {
479:     max-width: 1100px;
480:     margin: 0 auto;
481:     display: grid;
482:     grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
483:     gap: 24px;
484:     text-align: left;
485: }
486: .footer-section h3 { color: #fff; font-size: 16px; }
487: .footer-section a { display: inline-block; margin-right: 6px; }
488: .footer-bottom { margin-top: 16px; padding-top: 12px; border-top: 1px solid #444; }
489: 
490: /* ===== Mobile ===== */
491: @media (max-width: 768px) {
492:     header { padding: 10px 12px; position: static; }
493:     .cart-container { grid-template-columns: 1fr; }
494:     .cart-summary { position: static; }
495:     .hero-content h1 { font-size: 26px; }
496:     nav a { padding: 6px 10px; font-size: 14px; }
497: }
```

**Giải thích chi tiết từng dòng:**
- **Dòng 448:** Ghi chú phân vùng Form `.booking-section` (ban đầu viết cho trang đặt tiệc `dattiec.php`, sau đó Đức Dũng tái sử dụng luôn cho `login.php`, `dangky.php`, `forgot-password.php` để toàn bộ form trên website đồng bộ 100%).
- **Dòng 449–456 (`.booking-section`):** Hộp form thẻ trắng rộng tối đa `640px`, căn giữa ngang (`margin: 24px auto`), đệm `24px`, bo góc `12px`, bóng đổ `--shadow`.
- **Dòng 457:** Tiêu đề `<h2>` trong hộp form tô màu cam `--main`.
- **Dòng 458:** Mọi thẻ `<label>` trong form hiển thị riêng 1 dòng (`display: block`), cách phần trên `12px`, cách ô input dưới `4px`, chữ đậm `600`.
- **Dòng 459–461:** Toàn bộ ô nhập (`input` ngoại trừ `type="submit"`), hộp chọn (`select`) và vùng nhập (`textarea`) giãn full 100% chiều rộng hộp form.
- **Dòng 462:** Nút `<button>` trong form (Đăng nhập, Đăng ký, Khôi phục, Đặt tiệc) rộng 100%, đệm dày `12px` dễ bấm trên cả máy tính lẫn điện thoại.
- **Dòng 463:** Dòng trống phân tách.
- **Dòng 464–465:** Quy tắc kế thừa cho tiêu đề `header h1` (từ bản `dattiec.html` tĩnh cũ).
- **Dòng 466:** Dòng trống phân tách sang phần Footer.
- **Dòng 467–476 (`footer`):** Chân trang cách nội dung phía trên `32px`, đệm `20px 16px`, nền xám than `#2b2b2b`, chữ sáng `#ddd`, căn giữa; đoạn văn cách nhau `4px`; liên kết `<a>` trong footer dùng màu cam đào sáng `#ffb199` để nổi rõ trên nền tối (thay vì cam đậm `#ee4d2d` sẽ hơi tối khó đọc).
- **Dòng 477:** Dòng trống phân tách.
- **Dòng 478–485 (`.footer-container`):** Lưới 4 cột chân trang tối đa `1100px` căn giữa, `repeat(auto-fit, minmax(220px, 1fr))` tự dồn thành 2 cột hoặc 1 cột khi màn hình thu hẹp, khoảng cách `24px`, nội dung trong mỗi cột căn trái (`text-align: left`).
- **Dòng 486:** Tiêu đề mỗi cột footer `<h3>` màu trắng tinh `#fff`, cỡ `16px`.
- **Dòng 487:** Các liên kết trong cột footer hiển thị dạng `inline-block`, cách nhau `6px`.
- **Dòng 488:** `.footer-bottom` — Dòng bản quyền cuối trang có đường kẻ ngang màu `#444` phân cách với phần cột phía trên.
- **Dòng 489:** Dòng trống phân tách sang phần Mobile.
- **Dòng 490–497 (`@media (max-width: 768px)` — Giao diện điện thoại/tablet nhỏ):**
  - **Dòng 491:** Kích hoạt toàn bộ các luật bên trong khi chiều rộng màn hình `<= 768px`.
  - **Dòng 492:** `header { padding: 10px 12px; position: static; }` — Thu hẹp đệm ngang còn `12px` và **tắt dính (`position: static`)** để thanh header (vốn có nhiều mục menu xuống 2–3 dòng trên điện thoại) không che mất nửa màn hình khi cuộn!
  - **Dòng 493:** `.cart-container { grid-template-columns: 1fr; }` — Chuyển giỏ hàng từ 2 cột thành 1 cột dọc (bảng món ăn ở trên, khung tóm tắt tiền ở dưới).
  - **Dòng 494:** `.cart-summary { position: static; }` — Tắt sticky cho hộp tóm tắt giỏ hàng khi đã xếp thành 1 cột.
  - **Dòng 495:** `.hero-content h1 { font-size: 26px; }` — Giảm cỡ tiêu đề trang chủ từ `34px` xuống `26px` để không bị ngắt dòng quá dài trên màn hình nhỏ.
  - **Dòng 496:** `nav a { padding: 6px 10px; font-size: 14px; }` — Thu gọn kích thước nút menu cho vừa vặn trên màn hình điện thoại.
  - **Dòng 497:** `}` — Đóng khối `@media` kết thúc toàn bộ tệp `style.css` (dòng cuối cùng 497).

---

## PHẦN 4: BỘ CÂU HỎI BẢO VỆ GIẢNG VIÊN HAY HỎI CHO PHẦN ĐỨC DŨNG & GỢI Ý TRẢ LỜI CHUẨN XÁC THEO CODE

Dưới đây là 10 câu hỏi trọng tâm giảng viên rất thường hỏi khi chấm phần **Xác thực tài khoản, Thành viên và Giao diện/Layout** — kèm câu trả lời bám sát 100% mã nguồn thực tế (kể cả những điểm hạn chế hiện tại và hướng cải tiến để ghi điểm cộng trung thực, nắm vững chuyên môn):

### Câu 1: Vì sao mật khẩu trong bảng `users` lại là chuỗi `$2y$10$...` và cột `password` để `VARCHAR(255)`? Đăng nhập kiểm tra mật khẩu bằng cách nào?
- **Trả lời chuẩn theo code:**
  - Trong `includes/auth.php` (dòng 48) và `forgot-password.php` (dòng 12), mật khẩu không bao giờ lưu dạng văn bản thuần mà được băm một chiều bằng `password_hash($password, PASSWORD_DEFAULT)` (sử dụng thuật toán **bcrypt**, có tiền tố `$2y$10$` và tự sinh *salt* ngẫu nhiên).
  - Bảng `users` trong `database.sql` (dòng 7) khai báo `VARCHAR(255)` theo khuyến nghị chính thức của PHP để đủ chỗ cho chuỗi bcrypt (60 ký tự) cũng như các thuật toán băm dài hơn trong tương lai.
  - Khi đăng nhập ở `includes/auth.php` (dòng 24), hàm `login()` không giải mã ngược mà dùng `password_verify($password, $row['password'])` để so khớp mật khẩu người dùng nhập với chuỗi băm trong CSDL. Nếu đúng thì lưu toàn bộ mảng `$row` vào `$_SESSION['user']` (dòng 25).

### Câu 2: Cơ chế ghép giao diện dùng chung (`ob_start()` → `$content = ob_get_clean()` → `include 'layouts/main.php'`) hoạt động như thế nào?
- **Trả lời chuẩn theo code:**
  - Thay vì lặp lại `<head>`, `<header>`, `<footer>` ở hơn chục trang PHP, mỗi trang con (như `login.php`, `thanhvien.php`, `khuyenmai.php`, `cuahang.php`...) sẽ đặt tiêu đề `$page_title`, gọi `ob_start()` để bật bộ đệm đầu ra, viết phần `<main>...</main>` riêng của mình, sau đó gọi `$content = ob_get_clean();` để gom toàn bộ HTML đó vào biến `$content`.
  - Cuối cùng gọi `include 'layouts/main.php';`. Tệp `layouts/main.php` vẽ `<head>` (với `$page_title` và `style.css`), vẽ `<header>` (hiển thị tên/hạng user và tổng số lượng món `#cart-count` tính từ `$_SESSION['cart']` ở dòng 8–13), in `<?php echo $content; ?>` vào đúng dòng 62, rồi vẽ `<footer>`. Nhờ vậy sửa header/footer một chỗ là cả website thay đổi đồng bộ.

### Câu 3: Khi khách nâng cấp hạng thành viên ở `thanhvien.php`, hệ thống làm thế nào để đánh dấu gói hiện tại, không cho hạ gói và cập nhật ngay chiết khấu bên `giohang.php`?
- **Trả lời chuẩn theo code:**
  - **Quy đổi cấp bậc:** `thanhvien.php` (dòng 5–9) ánh xạ `'Bạc' => 1`, `'Vàng' => 2`, `'Kim Cương' => 3` trong `$rank_levels`, từ đó xác định `$current_level` của người dùng đang đăng nhập.
  - **Đánh dấu gói hiện tại:** Trên từng thẻ `<article>` (dòng 67, 91, 116), nếu `$current_rank` trùng tên gói thì PHP gắn thêm class `current-rank` (tăng viền lên `5px` và bóng đậm ở `style.css` dòng 265–268) và in dòng `"★ Hạng hiện tại của bạn"`.
  - **Khóa hạ gói ở cả 2 lớp:**
    - *Lớp giao diện:* Nếu `$current_level == cấp_thẻ` thì hiện nút xanh `"Đang sử dụng"` có `disabled`; nếu `$current_level > cấp_thẻ` thì hiện nút xám `"Không thể hạ gói"` có `disabled`.
    - *Lớp máy chủ (bảo mật):* Ở dòng 33–36, dù ai đó sửa HTML gửi POST giả mạo, PHP vẫn kiểm tra `if (!isset($rank_levels[$target_rank]))` và `elseif ($rank_levels[$target_rank] <= $current_level)` để từ chối.
  - **Đồng bộ ngay với `giohang.php`:** Trong `upgrade_member_rank()` (`includes/auth.php` dòng 64–68), sau khi chạy `UPDATE users SET member_rank = ...`, hàm cập nhật ngay `$_SESSION['user']['member_rank'] = $new_rank;`. Nhờ vậy sang `giohang.php` (dòng 45–54 của QA), mức giảm giá 5% / 10% / 15% tự động áp dụng ngay mà không cần đăng xuất đăng nhập lại.

### Câu 4: Nút `"Nâng cấp"` trên `thanhvien.php` hoạt động khác nhau thế nào giữa khách chưa đăng nhập và người đã đăng nhập?
- **Trả lời chuẩn theo code:**
  - Nếu **chưa đăng nhập** (`!$is_logged_in`, dòng 80–81, 105–106, 131–132), bấm `"Nâng cấp"` sẽ chuyển sang `dangky.php?rank=Bạc` (hoặc `Vàng` / `Kim Cương`). Bên `dangky.php` (dòng 6–9) đọc `$_GET['rank']`, kiểm tra hợp lệ bằng `in_array()` rồi chọn sẵn (`selected`) đúng hạng đó trong thẻ `<select>`.
  - Nếu **đã đăng nhập** và thẻ có cấp cao hơn hạng hiện tại, bấm `"Nâng cấp"` gọi hàm JS `moBangNangCap(rank, price)` (dòng 192–199) để điền dữ liệu vào `#target_rank`, `#ten-goi`, `#gia-goi`, reset radio về Tiền mặt và mở popup `#popup-nangcap` bằng cách thêm class `active`.

### Câu 5: Chức năng `forgot-password.php` hiện tại có hạn chế bảo mật gì? Nếu làm thực tế em sẽ cải tiến ra sao?
- **Trả lời thẳng thắn, ghi điểm cao:**
  - **Hạn chế thực tế trong code hiện tại (`forgot-password.php` dòng 12–16):** Vì là đồ án chạy cục bộ không có máy chủ gửi mail (SMTP), trang đang cho phép bất kỳ ai chỉ cần biết `username` là có thể bấm khôi phục và đặt lại cứng mật khẩu của tài khoản đó thành **`1234567`**, thậm chí hiển thị thẳng mật khẩu mới ra màn hình. Điều này tiềm ẩn rủi ro chiếm đoạt tài khoản nếu triển khai ngoài thực tế.
  - **Hướng cải tiến cho sản phẩm thật:** Bổ sung cột `email` trong bảng `users` và bảng `password_resets(token, expires_at)`. Khi quên mật khẩu, hệ thống tạo token ngẫu nhiên (hoặc mã OTP 6 số) có thời hạn 15 phút gửi qua email bằng PHPMailer/SMTP; người dùng xác thực đúng token/OTP mới được tự nhập mật khẩu mới, thay vì đặt cứng `'1234567'`.

### Câu 6: Hàm `redirect_if_not_logged_in()` và menu `Quản lý món` trên `layouts/main.php` có phân biệt `admin` và `user` thường chưa?
- **Trả lời thẳng thắn, đúng 100% mã nguồn:**
  - **Hiện trạng trong code:** Bảng `users` đã thiết kế sẵn cột `role` (`'admin'` cho tài khoản quản trị và `'user'` mặc định cho người đăng ký mới ở `database.sql` dòng 11, 65–66 và `includes/auth.php` dòng 51). Tuy nhiên:
    - Hàm `redirect_if_not_logged_in()` ở `includes/auth.php` (dòng 7–13) hiện mới kiểm tra `!isset($_SESSION['user'])` (chỉ kiểm tra **đã đăng nhập** hay chưa, chưa kiểm tra `$_SESSION['user']['role'] === 'admin'`).
    - Menu `Quản lý món` ở `layouts/main.php` (dòng 46–48) cũng chỉ kiểm tra `<?php if ($current_user): ?>`, nên tài khoản khách (`role = 'user'`) sau khi đăng nhập vẫn thấy và vào được `food-list.php`.
  - **Cách khắc phục rất ngắn gọn:** Thêm kiểm tra `$_SESSION['user']['role'] === 'admin'` ở cả `layouts/main.php` (chỉ hiện menu `Quản lý món` cho admin) và viết thêm hàm `redirect_if_not_admin()` trong `includes/auth.php` kiểm tra `!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin'` rồi gọi hàm này ở đầu các tệp quản trị món (`food-list.php`, `food-add.php`, `food-edit.php`, `food-delete.php`).

### Câu 7: Ở `dangky.php`, nếu người dùng cố tình dùng DevTools sửa giá trị `<select name="member_rank">` thành giá trị lạ rồi bấm Đăng ký thì sao?
- **Trả lời chuẩn theo code:**
  - Ở `dangky.php`, dòng 7–9 mới kiểm tra danh sách trắng `in_array($default_rank, array('Bạc', 'Vàng', 'Kim Cương'))` cho tham số `$_GET['rank']`, còn ở khối `POST` dòng 22 (`$data['member_rank'] = $_POST['member_rank'] ?? 'Bạc';`) chưa kiểm tra lại `in_array(...)`.
  - **Hướng cải tiến:** Thêm đoạn kiểm tra `if (!in_array($data['member_rank'], array('Bạc', 'Vàng', 'Kim Cương'))) { $data['member_rank'] = 'Bạc'; }` ngay sau dòng 22 (tương tự cách Đức Dũng đã làm rất chặt chẽ ở `thanhvien.php` dòng 33).

### Câu 8: Trong dự án chống SQL Injection và XSS như thế nào? Có thể nâng cấp tốt hơn không?
- **Trả lời chuẩn theo code:**
  - **Chống SQL Injection:** Mọi dữ liệu chuỗi đưa vào câu truy vấn ở `includes/auth.php` (dòng 20, 37–40, 63) và `forgot-password.php` (dòng 13) đều đi qua `mysqli_real_escape_string($conn, ...)`, còn `$user_id` ở dòng 62 được ép kiểu nguyên `(int)$user_id`. Để chuẩn công nghiệp hơn nữa, có thể nâng cấp sang **Prepared Statements** (`mysqli_prepare` + `mysqli_stmt_bind_param`).
  - **Chống XSS:** Tất cả dữ liệu in ra HTML trên `login.php`, `dangky.php`, `thanhvien.php`, `layouts/main.php` (tên người dùng, hạng thành viên, tiêu đề trang, thông báo lỗi, giá trị nhập lại trên form) đều được bọc `htmlspecialchars(...)`. Riêng dòng 31 của `forgot-password.php` in trực tiếp `$message` không bọc `htmlspecialchars` vì chuỗi đó chứa thẻ `<strong>` do máy chủ viết cứng, không có dữ liệu từ người dùng.

### Câu 9: Vì sao `style.css` dùng `:root`, `repeat(auto-fit, minmax(...))` và `:has(input:checked)`? Chúng mang lại lợi ích gì?
- **Trả lời chuẩn theo code:**
  - **Biến CSS `:root` (dòng 2–13):** Tập trung toàn bộ bảng màu (`--main: #ee4d2d`, `--main-dark`, `--main-light`...), bo góc `--radius` và bóng đổ `--shadow` tại một nơi. Giúp toàn bộ website giữ nhận diện thương hiệu thống nhất và đổi theme cực nhanh.
  - **CSS Grid `repeat(auto-fit, minmax(260px, 1fr))` (dòng 222) và `repeat(auto-fill, minmax(300px, 1fr))` (dòng 294):** Tự động chia số cột linh hoạt theo kích thước màn hình mà không cần viết nhiều Media Query; riêng `.food-list` dùng `auto-fill` để khi lọc danh mục chỉ còn 1 món, thẻ món không bị kéo bè ra kín màn hình.
  - **Bộ chọn `.payment-option:has(input:checked)` (dòng 433):** Cho phép CSS tự đổi màu viền cam và nền hồng nhạt cho toàn bộ khung phương thức thanh toán khi nút radio bên trong được chọn mà không cần viết thêm code JavaScript lắng nghe sự kiện đổi class.

### Câu 10: Vì sao trên điện thoại (`@media (max-width: 768px)` dòng 491–497) lại phải chuyển `header` và `.cart-summary` từ `position: sticky` sang `position: static`?
- **Trả lời chuẩn theo code:**
  - Trên máy tính màn hình rộng, `<header>` chỉ cao khoảng 1–2 dòng và `.cart-container` nằm 2 cột nên đặt `sticky` giúp người dùng luôn thấy thanh menu và tổng tiền khi cuộn.
  - Nhưng trên điện thoại (`<= 768px`), menu trong `<header>` tự xuống nhiều dòng (cao hơn rất nhiều), nếu vẫn để `position: sticky` sẽ che mất gần nửa chiều cao màn hình điện thoại. Đồng thời `.cart-container` đã thu về 1 cột (`grid-template-columns: 1fr`), nên `.cart-summary` cần về `position: static` để nằm tự nhiên bên dưới bảng sản phẩm.
