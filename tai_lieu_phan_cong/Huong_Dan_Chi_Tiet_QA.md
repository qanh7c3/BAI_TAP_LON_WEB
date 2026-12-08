# TÀI LIỆU HƯỚNG DẪN SIÊU CHI TIẾT PHÂN HỆ CỦA THÀNH VIÊN QA — DỰ ÁN DOOF FOOD

> **Dành cho thành viên QA:** Tài liệu này được biên soạn dành riêng cho người **chưa biết gì về dự án Doof Food** và còn mới với **PHP / MySQL**. Bạn chỉ cần đọc tuần tự từ Phần 1 đến Phần 4 là có thể hiểu rõ kiến trúc toàn dự án, nắm chắc từng dòng code mình phụ trách và tự tin trả lời mọi câu hỏi khi bảo vệ đồ án trước giảng viên.

---

## PHẦN 1: TỔNG QUAN DỰ ÁN DOOF FOOD & BỨC TRANH TOÀN CẢNH PHÂN HỆ CỦA QA

### 1.1. Dự án Doof Food làm gì và chạy như thế nào?
**Doof Food** là một website giới thiệu ẩm thực đặc sản Hải Phòng và cho phép khách hàng đặt món ăn trực tuyến, theo dõi đơn hàng, tích lũy ưu đãi thành viên và gửi yêu cầu đặt tiệc/suất ăn văn phòng.

- **Công nghệ sử dụng:**
  - **Backend (xử lý máy chủ):** PHP thuần (không dùng framework như Laravel) chạy trên XAMPP / Apache.
  - **Cơ sở dữ liệu (CSDL):** MySQL (`doof_food`) kết nối thông qua bộ hàm mở rộng `mysqli` (viết trong `includes/db.php`, kết nối `localhost`, user `root`, mật khẩu rỗng `''`, bảng mã `utf8mb4` để lưu tiếng Việt có dấu chuẩn).
  - **Frontend (giao diện trình duyệt):** HTML5, CSS (`style.css`), thư viện icon Font Awesome và một chút JavaScript inline (viết trực tiếp trong thuộc tính `onclick` / `onchange` để bật tắt cửa sổ popup đặt hàng và khung mã QR).
  - **Cơ chế ghép giao diện chung:** Tất cả các trang đều tạo nội dung phần thân bằng cặp hàm `ob_start()` và `ob_get_clean()` rồi nhúng khung đầu trang (header, thanh menu, số lượng giỏ hàng) và chân trang (footer) dùng chung từ tệp `layouts/main.php`.

### 1.2. Các khái niệm PHP/MySQL nền tảng cần nắm trước khi đọc code
Nếu bạn còn mới với PHP/MySQL, hãy nhớ nhanh 8 khái niệm xuất hiện xuyên suốt trong phần code của QA:

1. **`$_SESSION` (Phiên làm việc):** Là một mảng lưu tạm dữ liệu trên máy chủ cho riêng từng trình duyệt người dùng (giống như một cái "túi đựng đồ" đi theo khách khi họ chuyển từ trang này sang trang khác). Doof Food lưu 3 thứ quan trọng trong `$_SESSION`:
   - `$_SESSION['user']`: Thông tin người dùng đã đăng nhập (do `includes/auth.php` tạo ra, gồm `user_id`, `fullname`, `phone`, `member_rank`, `role`...).
   - `$_SESSION['cart']`: Danh sách các món khách đã bấm thêm vào giỏ (do `thucdon.php` tạo ra, `giohang.php` đọc/sửa/xóa).
   - `$_SESSION['voucher']`: Mã khuyến mãi khách vừa chọn ở trang giỏ hàng.
   *(Lưu ý: Muốn dùng `$_SESSION`, PHP bắt buộc phải gọi `session_start()`. Trong các file của QA, ta gọi `require_once 'includes/auth.php';` ở đầu file, mà ngay dòng 2–4 của `includes/auth.php` đã tự động chạy `session_start()` giúp ta rồi!)*
2. **`$_POST` (Gửi dữ liệu ngầm qua form):** Dùng khi người dùng bấm nút gửi biểu mẫu có `method="post"` (cập nhật số lượng, xóa món, áp mã giảm giá, xác nhận đặt hàng, gửi yêu cầu đặt tiệc). Dữ liệu nằm trong thân gói tin HTTP, **không lộ trên thanh địa chỉ URL**.
3. **`$_GET` (Lấy dữ liệu từ thanh địa chỉ URL):** Dùng cho hành động tìm kiếm/tra cứu (`method="get"`). Ví dụ khi truy cập `index.php?order_code=DH2026...` thì `$_GET['order_code']` sẽ nhận giá trị `'DH2026...'`.
4. **Toán tử `??` (Null Coalescing):** Viết `$a = $_POST['x'] ?? '';` nghĩa là: *"Nếu `$_POST['x']` có tồn tại và không bị null thì lấy giá trị của nó, ngược lại lấy chuỗi rỗng `''`"* — giúp tránh lỗi cảnh báo `Undefined array key` của PHP.
5. **`htmlspecialchars(...)`:** Biến các ký tự đặc biệt của HTML như `<`, `>`, `"`, `'` thành dạng văn bản an toàn (`&lt;`, `&gt;`...) trước khi in ra màn hình. Đây là lớp bảo vệ chống lỗ hổng **XSS (Cross-Site Scripting)** — ngăn kẻ xấu chèn mã `<script>...</script>` vào ô nhập họ tên hay địa chỉ.
6. **`ob_start()` và `ob_get_clean()` (Output Buffering — Bộ đệm đầu ra):** Khi gọi `ob_start()`, mọi đoạn HTML viết phía dưới chưa bị đẩy ngay về trình duyệt mà được PHP "gom" tạm vào bộ nhớ đệm. Đến cuối file, `$content = ob_get_clean();` lấy toàn bộ HTML vừa gom lưu vào biến `$content` rồi xóa đệm; sau đó `include 'layouts/main.php';` sẽ in `$content` vào đúng giữa thẻ `<header>` và `<footer>`.
7. **`header('Location: ...'); exit;` và mẫu PRG (Post-Redirect-Get):** Sau khi xử lý xong yêu cầu `POST` (như xóa món hay sửa số lượng), máy chủ gửi lệnh chuyển hướng trình duyệt tải lại trang bằng phương thức `GET`, rồi gọi `exit;` để dừng code PHP ngay lập tức. Nếu không chuyển hướng, khi người dùng nhấn **F5 (tải lại trang)**, trình duyệt sẽ gửi lại gói tin `POST` cũ một lần nữa (gây cảnh báo *Confirm Form Resubmission* hoặc thực hiện lại thao tác ngoài ý muốn).
8. **`mysqli_insert_id($conn)`:** Sau khi chạy lệnh `INSERT INTO tb_orders ...`, MySQL tự động cấp một mã số nguyên tăng dần (`AUTO_INCREMENT`) cho cột `order_id`. Hàm `mysqli_insert_id($conn)` lấy đúng con số vừa sinh ra đó để gán vào bảng con `tb_order_items` — nhờ vậy biết được các món ăn nào thuộc về đơn hàng nào.

---

### 1.3. Phân công toàn nhóm và vị trí của QA trong bức tranh chung
Dự án Doof Food được chia làm 3 phân hệ lớn phối hợp chặt chẽ với nhau:
- **Thành viên Hoàng Dũng (Thực đơn & Quản lý món ăn):** Phụ trách bảng `tb_foods`, trang hiển thị & thêm món vào giỏ (`thucdon.php`), bộ CRUD quản lý món (`includes/foods.php`, `food-list.php`, `food-add.php`, `food-edit.php`, `food-delete.php`) và trang cửa hàng (`cuahang.php`).
- **Thành viên Đức Dũng (Tài khoản, Thành viên & Khuyến mãi):** Phụ trách bảng `users`, đăng nhập/đăng ký/đăng xuất (`includes/auth.php`, `login.php`, `dangky.php`, `logout.php`), nâng cấp hạng thành viên (`thanhvien.php`) và trang trưng bày mã khuyến mãi (`khuyenmai.php`).
- **Thành viên QA (Giỏ hàng, Thanh toán, Đơn hàng, Trang chủ & Đặt tiệc):** Là **khâu chốt đơn và cung cấp dịch vụ cốt lõi** của website, phụ trách 5 tệp:
  1. `database.sql` (cấu trúc CSDL, trọng tâm 3 bảng `tb_orders`, `tb_order_items`, `tb_catering`).
  2. `includes/orders.php` (tầng thao tác CSDL cho đơn hàng và đặt tiệc).
  3. `giohang.php` (giỏ hàng, tính chiết khấu thành viên + voucher, popup nhập thông tin giao hàng, chọn COD/QR và tạo đơn).
  4. `index.php` (trang chủ giới thiệu Doof Food, khung tra cứu trạng thái đơn hàng theo mã đơn, khu vực dẫn sang đặt tiệc).
  5. `dattiec.php` (biểu mẫu gửi yêu cầu đặt tiệc & suất ăn văn phòng).

### 1.4. Luồng dữ liệu xuyên suốt giữa Hoàng Dũng → Đức Dũng → QA

```mermaid
flowchart TD
    A["1. Khách xem thực đơn<br/>thucdon.php (của Hoàng Dũng)"] -->|"POST add_to_cart<br/>Lưu món vào $_SESSION['cart']"| B["2. Khách mở Giỏ hàng<br/>giohang.php (của QA)"]
    C["Tài khoản & Hạng thành viên<br/>includes/auth.php + thanhvien.php (của Đức Dũng)"] -->|"Đọc $_SESSION['user']<br/>(user_id, fullname, phone, member_rank)"| B
    D["Mã khuyến mãi<br/>khuyenmai.php (của Đức Dũng)"] -->|"Chọn DOOF10 / DOOF20 / DOOF30<br/>Lưu vào $_SESSION['voucher']"| B
    B -->|"Sửa số lượng / Xóa món"| B
    B -->|"Bấm 'Xác nhận đặt hàng'<br/>Mở Popup + chọn COD hoặc QR<br/>POST place_order"| E["3. Hàm create_order()<br/>includes/orders.php (của QA)"]
    E -->|"INSERT đơn tổng<br/>lấy mysqli_insert_id()"| F[("MySQL: tb_orders")]
    E -->|"Vòng lặp INSERT từng món"| G[("MySQL: tb_order_items")]
    E -->|"Trả về mã đơn DH...<br/>Xóa giỏ hàng & voucher"| H["Hiển thị thông báo thành công<br/>Link: index.php?order_code=DH..."]
    H -->|"GET order_code"| I["4. Trang chủ & Tra cứu đơn<br/>index.php (của QA)"]
    I -->|"Gọi get_order_by_code() &<br/>get_order_items()"| F
    I -->|"Lấy danh sách món trong đơn"| G
    I -->|"Bấm nút 'Yêu cầu đặt tiệc'"| J["5. Trang Đặt tiệc<br/>dattiec.php (của QA)"]
    J -->|"POST form -> add_catering()"| K[("MySQL: tb_catering")]
```

**Diễn giải luồng dữ liệu bằng lời dễ nhớ:**
1. Khách vào `thucdon.php` (của **Hoàng Dũng**), chọn món + chọn phần (`Tiêu chuẩn`, `Cỡ lớn`...) + độ cay rồi bấm thêm vào giỏ. `thucdon.php` đóng gói món ăn thành một mảng có 5 khóa (`food_id`, `food_name`, `food_option`, `price`, `quantity`) với mã định danh `$key = $food_id . '_' . md5($opt_label)` rồi cất vào `$_SESSION['cart'][$key]`.
2. Khách bấm vào biểu tượng Giỏ hàng trên thanh menu (ở `layouts/main.php` có biến `$cart_count` cộng dồn `quantity` của `$_SESSION['cart']`) để mở `giohang.php` (của **QA**).
3. Tại `giohang.php`, hệ thống đọc `$_SESSION['cart']` để tính tổng tiền hàng (`$subtotal`). Đồng thời:
   - Nếu khách đã đăng nhập (nhờ `login.php`/`auth.php` của **Đức Dũng**), `giohang.php` đọc hạng `$_SESSION['user']['member_rank']` (vốn có thể nâng cấp ở `thanhvien.php` của **Đức Dũng**) để tự động trừ chiết khấu: **Bạc 5%**, **Vàng 10%**, **Kim Cương 15%**, đồng thời tự điền sẵn họ tên và số điện thoại vào popup đặt hàng.
   - Khách có thể chọn thêm mã giảm giá (`DOOF10`, `DOOF20`, `DOOF30` giới thiệu ở `khuyenmai.php` của **Đức Dũng**) để trừ thêm vào tổng thanh toán.
4. Khi khách mở popup, điền địa chỉ, chọn thanh toán **COD** (tiền mặt) hoặc **QR** (hiện ảnh mã QR chuyển khoản) và bấm **Xác nhận đặt hàng**, `giohang.php` kiểm tra dữ liệu rồi gọi `create_order(...)` trong `includes/orders.php`.
5. `create_order()` tạo mã đơn dạng `DH` + ngày giờ + 2 số ngẫu nhiên, lưu thông tin chung vào bảng `tb_orders`, lấy `order_id` vừa sinh ra bằng `mysqli_insert_id()`, rồi lặp qua giỏ hàng lưu từng món vào bảng `tb_order_items`. Thành công thì trả về mã đơn, `giohang.php` xóa sạch giỏ hàng và in thông báo kèm đường link `index.php?order_code=MãĐơn`.
6. Khách bấm link đó (hoặc tự gõ mã đơn vào ô tra cứu ở trang chủ `index.php`) → `index.php` gọi `get_order_by_code()` và `get_order_items()` để hiển thị trạng thái đơn (mặc định `'Đang chuẩn bị'`) cùng chi tiết các món đã đặt.
7. Ngoài ra, từ trang chủ `index.php` (hoặc thanh menu), khách bấm vào **Đặt tiệc** (`dattiec.php`), điền thông tin tiệc/suất ăn văn phòng → hệ thống kiểm tra dữ liệu và gọi `add_catering()` lưu thẳng vào bảng `tb_catering`.

---

## PHẦN 2: GIẢI THÍCH TỔNG THỂ TỪNG TỆP CỦA QA

### 2.1. Bảng tổng hợp 5 tệp QA phụ trách

| STT | Đường dẫn tệp | Số dòng phụ trách | Vai trò chính | Tương tác CSDL / Session |
| :-: | :--- | :-: | :--- | :--- |
| 1 | `database.sql` | Dòng 1–2 và 26–62 | Khởi tạo CSDL `doof_food` và định nghĩa 3 bảng nghiệp vụ của QA (`tb_orders`, `tb_order_items`, `tb_catering`). | MySQL (DDL: `CREATE DATABASE`, `CREATE TABLE`). |
| 2 | `includes/orders.php` | Toàn bộ 1–103 | Tầng Model / truy vấn CSDL gồm 4 hàm: `create_order`, `get_order_by_code`, `get_order_items`, `add_catering`. | Đọc/ghi `tb_orders`, `tb_order_items`, `tb_catering` qua `includes/db.php`. |
| 3 | `giohang.php` | Toàn bộ 1–340 | Quản lý giỏ hàng (xóa/cập nhật số lượng), áp mã khuyến mãi, tính chiết khấu hạng thành viên, hiển thị popup đặt hàng & thanh toán COD/QR, gọi lưu đơn. | Đọc/ghi `$_SESSION['cart']`, `$_SESSION['voucher']`, đọc `$_SESSION['user']`, gọi `create_order()`. |
| 4 | `index.php` | Toàn bộ 1–103 | Trang chủ (Hero banner, Về chúng tôi), chức năng **Tra cứu đơn hàng** theo `GET order_code`, và mục giới thiệu dẫn sang **Đặt tiệc**. | Đọc `$_GET['order_code']`, gọi `get_order_by_code()` và `get_order_items()`. |
| 5 | `dattiec.php` | Toàn bộ 1–114 | Form gửi yêu cầu đặt tiệc & suất ăn văn phòng, kiểm tra đầu vào (validate), tự điền sẵn thông tin user nếu đã đăng nhập, lưu CSDL. | Đọc `$_SESSION['user']`, xử lý `$_POST`, gọi `add_catering()`. |

### 2.2. Sơ đồ luồng xử lý GET / POST / Session / DB của từng tệp

#### a) Tệp `includes/orders.php` (Tầng truy vấn CSDL)
- `create_order(...)` → `connect_db()` → sinh `$order_code` → thoát ký tự đặc biệt bằng `mysqli_real_escape_string` + ép kiểu `(int)` → `INSERT INTO tb_orders` → lấy `$order_id = mysqli_insert_id($conn)` → lặp `foreach ($cart_items)` chạy `INSERT INTO tb_order_items` → trả về `$order_code` (hoặc `false` nếu lỗi).
- `get_order_by_code($order_code)` → `connect_db()` → lọc chuỗi → `SELECT * FROM tb_orders WHERE order_code = '...' LIMIT 1` → trả về mảng 1 dòng đơn hàng (hoặc mảng rỗng).
- `get_order_items($order_id)` → `connect_db()` → ép kiểu `(int)$order_id` → `SELECT * FROM tb_order_items WHERE order_id = ...` → lặp `mysqli_fetch_assoc` gom thành mảng nhiều món → trả về mảng.
- `add_catering(...)` → `connect_db()` → thoát ký tự bằng `addslashes()` + ép kiểu `(int)` → `INSERT INTO tb_catering` → trả về `true`/`false`.

#### b) Tệp `giohang.php` (4 luồng POST + 1 luồng GET)
```text
[Người dùng truy cập giohang.php]
   ├── Nếu chưa có $_SESSION['cart'] -> khởi tạo mảng rỗng array()
   ├── Nhánh POST 1: Có $_POST['remove_key'] (bấm nút "Xóa" ở từng dòng món)
   │     -> unset($_SESSION['cart'][$rk]) -> Redirect GET giohang.php (PRG)
   ├── Nhánh POST 2: Có $_POST['update_cart'] (bấm "Cập nhật số lượng")
   │     -> Duyệt mảng $_POST['qty']: nếu <= 0 thì xóa, ngược lại cập nhật quantity
   │     -> Redirect GET giohang.php (PRG)
   ├── Nhánh POST 3: Có $_POST['apply_voucher'] (bấm "Áp dụng mã")
   │     -> Lưu mã in hoa vào $_SESSION['voucher'] (chạy tiếp xuống bước tính tiền)
   ├── [Tính tiền luôn chạy ở mọi request]
   │     -> Tính $subtotal từ $_SESSION['cart']
   │     -> Tính $member_discount từ $_SESSION['user']['member_rank'] (5% / 10% / 15%)
   │     -> Tính $voucher_discount từ $_SESSION['voucher'] (DOOF10 / DOOF20 / DOOF30)
   │     -> $total = max(0, $subtotal - ($member_discount + $voucher_discount))
   ├── Nhánh POST 4: Có $_POST['place_order'] (bấm "Xác nhận đặt hàng" trong Popup)
   │     -> Validate họ tên, SĐT, địa chỉ, giỏ hàng không trống
   │     -> Nếu hợp lệ: gọi create_order() -> disconnect_db() -> xóa giỏ & voucher -> gán $order_success = $code
   │     -> Nếu có lỗi: gán $open_popup = true để tự mở lại popup báo lỗi màu đỏ
   └── [Render giao diện qua ob_start() ... ob_get_clean() -> include 'layouts/main.php']
```

#### c) Tệp `index.php` (Luồng GET tra cứu)
```text
[Người dùng mở index.php hoặc index.php?order_code=DH...]
   ├── Đọc $order_code = trim($_GET['order_code'] ?? '')
   ├── Nếu $order_code khác rỗng:
   │     ├── Gọi get_order_by_code($order_code) -> lưu vào $found_order
   │     ├── Nếu tìm thấy: gọi get_order_items($found_order['order_id']) -> lưu vào $order_items
   │     ├── Nếu không thấy: gán $order_error = 'Không tìm thấy đơn hàng với mã: ...'
   │     └── Gọi disconnect_db()
   └── Render Hero + Giới thiệu + Form tra cứu (kèm kết quả/lỗi) + Box Đặt tiệc -> layouts/main.php
```

#### d) Tệp `dattiec.php` (Luồng GET hiển thị & POST lưu đặt tiệc)
```text
[Người dùng mở dattiec.php]
   ├── Khởi tạo $data (tự điền sẵn fullname, phone nếu đã đăng nhập $_SESSION['user'])
   ├── Nếu là POST:
   │     ├── Lấy 7 trường từ $_POST (lưu ý name="meal-quanity")
   │     ├── Kiểm tra 4 trường bắt buộc: fullname, phone, service, date
   │     └── Nếu $errors rỗng:
   │           ├── Gọi add_catering(...)
   │           ├── Thành công -> hiện $message xanh & reset $data về rỗng
   │           ├── Thất bại -> ghi $errors['db']
   │           └── Gọi disconnect_db()
   └── Render form đặt tiệc (giữ lại giá trị vừa nhập & hiện lỗi dưới từng ô) -> layouts/main.php
```

---

## PHẦN 3: LIỆT KÊ TOÀN BỘ MÃ NGUỒN & GIẢI THÍCH CHI TIẾT TỪNG DÒNG

> **Cách học hiệu quả:** Đọc từng khối code nguyên văn (có đánh số dòng giống hệt trong file gốc) rồi đọc phần giải thích từng dòng ngay bên dưới. Không có bất kỳ dòng nào bị bỏ qua.

---

### TỆP 1/5: `database.sql` (Dòng 1–2 và Dòng 26–62 — Phần CSDL của QA)

*(Lưu ý: Trong `database.sql`, dòng 4–12 là bảng `users` của Đức Dũng, dòng 14–24 là bảng `tb_foods` của Hoàng Dũng, dòng 64–78 là dữ liệu mẫu của Đức Dũng và Hoàng Dũng. Dưới đây là đầy đủ từng dòng phần khởi tạo DB và 3 bảng mà QA quản lý.)*

#### Đoạn 1.1: Khởi tạo và chọn Cơ sở dữ liệu (Dòng 1–2)
```sql
1: CREATE DATABASE IF NOT EXISTS doof_food CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
2: USE doof_food;
```

**Giải thích từng dòng:**
- **Dòng 1:** Tạo mới cơ sở dữ liệu tên `doof_food` nếu nó chưa tồn tại (`IF NOT EXISTS` giúp chạy lại file SQL nhiều lần không bị báo lỗi trùng tên). `CHARACTER SET utf8mb4` và `COLLATE utf8mb4_unicode_ci` thiết lập bảng mã Unicode đầy đủ 4 byte, giúp lưu trữ chính xác tiếng Việt có dấu (như *"Đang chuẩn bị"*, *"Bánh đa cua"*) và cả ký tự emoji nếu có, đồng thời so sánh chuỗi không phân biệt chữ hoa/thường (`ci` = case-insensitive).
- **Dòng 2:** Chọn `doof_food` làm cơ sở dữ liệu đang làm việc để tất cả các câu lệnh `CREATE TABLE` bên dưới đều được tạo bên trong `doof_food`.

---

#### Đoạn 1.2: Bảng `tb_orders` — Lưu thông tin tổng quan đơn hàng (Dòng 26–40)
```sql
26: CREATE TABLE IF NOT EXISTS tb_orders (
27:     order_id INT AUTO_INCREMENT PRIMARY KEY,
28:     order_code VARCHAR(30) NOT NULL UNIQUE,
29:     user_id INT NULL,
30:     customer_name VARCHAR(100) NOT NULL,
31:     customer_phone VARCHAR(20) NOT NULL,
32:     customer_address VARCHAR(255) NOT NULL,
33:     order_note VARCHAR(255) DEFAULT '',
34:     payment_method VARCHAR(20) DEFAULT 'COD',
35:     voucher_code VARCHAR(30) DEFAULT '',
36:     discount_amount INT DEFAULT 0,
37:     total_amount INT DEFAULT 0,
38:     order_status VARCHAR(50) DEFAULT 'Đang chuẩn bị',
39:     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
40: );
```

**Giải thích từng dòng:**
- **Dòng 26:** Tạo bảng `tb_orders` (lưu mỗi đơn hàng thành 1 dòng bản ghi) nếu bảng chưa tồn tại.
- **Dòng 27:** Cột `order_id` kiểu số nguyên (`INT`), tự động tăng từ 1, 2, 3... (`AUTO_INCREMENT`) và là **Khóa chính** (`PRIMARY KEY`) để định danh duy nhất từng đơn hàng ở tầng nội bộ CSDL.
- **Dòng 28:** Cột `order_code` kiểu chuỗi tối đa 30 ký tự, bắt buộc phải có (`NOT NULL`) và không được trùng lặp (`UNIQUE`). Đây là mã đơn hàng hiển thị cho khách (ví dụ `DH2026120321301542`) dùng để tra cứu ở trang chủ `index.php`.
- **Dòng 29:** Cột `user_id` kiểu số nguyên, **cho phép `NULL`** vì hệ thống hỗ trợ **khách vãng lai (chưa đăng nhập)** vẫn có thể đặt hàng! Nếu khách đã đăng nhập thì lưu `user_id` từ bảng `users`; nếu chưa đăng nhập thì lưu `NULL`.
- **Dòng 30:** Cột `customer_name` lưu họ tên người nhận hàng, chuỗi tối đa 100 ký tự, bắt buộc nhập (`NOT NULL`).
- **Dòng 31:** Cột `customer_phone` lưu số điện thoại liên hệ, chuỗi tối đa 20 ký tự (dùng `VARCHAR` thay vì `INT` để không bị mất số `0` ở đầu như `0987...`), bắt buộc nhập.
- **Dòng 32:** Cột `customer_address` lưu địa chỉ giao hàng chi tiết, tối đa 255 ký tự, bắt buộc nhập.
- **Dòng 33:** Cột `order_note` lưu ghi chú cho tài xế, tối đa 255 ký tự, không bắt buộc — nếu khách bỏ trống thì mặc định là chuỗi rỗng `''`.
- **Dòng 34:** Cột `payment_method` lưu phương thức thanh toán (`'COD'` hoặc `'QR'`), tối đa 20 ký tự, mặc định `'COD'` (thanh toán khi nhận hàng).
- **Dòng 35:** Cột `voucher_code` lưu mã khuyến mãi khách đã áp dụng (`'DOOF10'`, `'DOOF20'`, `'DOOF30'` hoặc rỗng `''`), tối đa 30 ký tự, mặc định `''`.
- **Dòng 36:** Cột `discount_amount` kiểu số nguyên lưu tổng số tiền được giảm (đơn vị VNĐ, gồm giảm giá thành viên + giảm giá voucher), mặc định `0`.
- **Dòng 37:** Cột `total_amount` kiểu số nguyên lưu tổng tiền cuối cùng khách phải thanh toán sau khi đã trừ giảm giá (VNĐ), mặc định `0`.
- **Dòng 38:** Cột `order_status` lưu trạng thái đơn hàng, tối đa 50 ký tự, mặc định khi mới tạo là `'Đang chuẩn bị'`.
- **Dòng 39:** Cột `created_at` kiểu mốc thời gian (`TIMESTAMP`), tự động điền ngày giờ hiện tại của máy chủ MySQL (`DEFAULT CURRENT_TIMESTAMP`) ngay lúc đơn hàng được chèn vào bảng.
- **Dòng 40:** Đóng ngoặc kết thúc định nghĩa bảng `tb_orders`.

---

#### Đoạn 1.3: Bảng `tb_order_items` — Lưu chi tiết từng món trong mỗi đơn hàng (Dòng 42–50)
```sql
42: CREATE TABLE IF NOT EXISTS tb_order_items (
43:     item_id INT AUTO_INCREMENT PRIMARY KEY,
44:     order_id INT NOT NULL,
45:     food_id INT NOT NULL,
46:     food_name VARCHAR(255) NOT NULL,
47:     food_option VARCHAR(100) DEFAULT '',
48:     price INT NOT NULL,
49:     quantity INT NOT NULL
50: );
```

**Giải thích từng dòng:**
- **Dòng 42:** Tạo bảng `tb_order_items` nếu chưa tồn tại. Tại sao phải tách thành 2 bảng `tb_orders` và `tb_order_items`? Vì **1 đơn hàng có thể mua nhiều món ăn** (quan hệ 1-nhiều / 1-N). Tách bảng giúp chuẩn hóa CSDL, không phải nhồi nhiều món vào chung 1 ô văn bản.
- **Dòng 43:** Cột `item_id` là khóa chính tự động tăng cho từng dòng chi tiết món trong đơn.
- **Dòng 44:** Cột `order_id` (số nguyên, bắt buộc) liên kết logic tới `tb_orders.order_id` để biết dòng món ăn này thuộc về đơn hàng nào.
- **Dòng 45:** Cột `food_id` (số nguyên, bắt buộc) lưu ID gốc của món ăn từ bảng `tb_foods` (của Hoàng Dũng).
- **Dòng 46:** Cột `food_name` (chuỗi tối đa 255 ký tự, bắt buộc) lưu **bản chụp (snapshot) tên món ăn tại thời điểm khách đặt**. Nhờ lưu lại cột này, sau này chủ quán có đổi tên hoặc xóa món khỏi bảng `tb_foods` thì lịch sử đơn hàng cũ vẫn hiện đúng tên món khách đã mua.
- **Dòng 47:** Cột `food_option` (chuỗi tối đa 100 ký tự, mặc định rỗng) lưu tùy chọn đi kèm của món (ví dụ: `'Cỡ lớn - Cay vừa'`, `'Phần đặc biệt'`, `'Mặc định'`).
- **Dòng 48:** Cột `price` (số nguyên, bắt buộc) lưu **đơn giá của 1 phần món tại thời điểm đặt** (snapshot giá) để tránh bị sai tiền hóa đơn cũ khi quán tăng/giảm giá sau này.
- **Dòng 49:** Cột `quantity` (số nguyên, bắt buộc) lưu số lượng phần khách đã đặt cho món đó.
- **Dòng 50:** Đóng ngoặc kết thúc định nghĩa bảng `tb_order_items`.

---

#### Đoạn 1.4: Bảng `tb_catering` — Lưu yêu cầu đặt tiệc & suất ăn văn phòng (Dòng 52–62)
```sql
52: CREATE TABLE IF NOT EXISTS tb_catering (
53:     catering_id INT AUTO_INCREMENT PRIMARY KEY,
54:     fullname VARCHAR(100) NOT NULL,
55:     phone VARCHAR(20) NOT NULL,
56:     service_type VARCHAR(50) NOT NULL,
57:     meal_quantity INT NOT NULL DEFAULT 1,
58:     serve_date DATE NOT NULL,
59:     location VARCHAR(255) DEFAULT '',
60:     note TEXT,
61:     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
62: );
```

**Giải thích từng dòng:**
- **Dòng 52:** Tạo bảng `tb_catering` nếu chưa tồn tại, dùng để lưu dữ liệu gửi lên từ trang `dattiec.php`.
- **Dòng 53:** Cột `catering_id` khóa chính tự động tăng cho từng yêu cầu đặt tiệc.
- **Dòng 54:** Cột `fullname` lưu họ tên người liên hệ đặt tiệc, tối đa 100 ký tự, bắt buộc.
- **Dòng 55:** Cột `phone` lưu số điện thoại liên hệ, tối đa 20 ký tự, bắt buộc.
- **Dòng 56:** Cột `service_type` lưu loại hình dịch vụ khách chọn (`'sinh-nhat'`, `'su-kien'`, hoặc `'van-phong'`), tối đa 50 ký tự, bắt buộc.
- **Dòng 57:** Cột `meal_quantity` lưu số lượng suất ăn cần đặt (số nguyên, bắt buộc, mặc định `1`).
- **Dòng 58:** Cột `serve_date` kiểu ngày tháng `DATE` (định dạng chuẩn `YYYY-MM-DD`, trùng khớp với giá trị thẻ `<input type="date">` của HTML5), bắt buộc nhập.
- **Dòng 59:** Cột `location` lưu địa điểm giao hàng/tổ chức tiệc, tối đa 255 ký tự, không bắt buộc (mặc định rỗng `''`).
- **Dòng 60:** Cột `note` kiểu văn bản dài `TEXT` (lưu được đến ~65.535 ký tự) để khách thoải mái liệt kê danh sách món ăn và yêu cầu đặc biệt cho buổi tiệc.
- **Dòng 61:** Cột `created_at` tự động ghi nhận thời điểm khách bấm gửi yêu cầu.
- **Dòng 62:** Đóng ngoặc kết thúc định nghĩa bảng `tb_catering`.

---

### TỆP 2/5: `includes/orders.php` (Toàn bộ dòng 1–103)

> **Vai trò của tệp:** Đây là thư viện hàm (tầng xử lý dữ liệu / Model) dành riêng cho đơn hàng và đặt tiệc. Các trang giao diện (`giohang.php`, `index.php`, `dattiec.php`) sẽ nhúng tệp này bằng `require_once 'includes/orders.php';` rồi gọi 4 hàm có sẵn thay vì viết câu lệnh SQL trực tiếp lẫn lộn vào HTML.

#### Đoạn 2.1: Khởi tạo & Phần đầu hàm `create_order()` — Lưu bảng cha `tb_orders` (Dòng 1–28)
```php
1: <?php
2: require_once __DIR__ . '/db.php';
3: 
4: function create_order($user_id, $customer_name, $customer_phone, $customer_address, $order_note, $payment_method, $voucher_code, $discount_amount, $total_amount, $cart_items)
5: {
6:     global $conn;
7:     connect_db();
8: 
9:     $order_code = 'DH' . date('YmdHis') . rand(10, 99);
10:     $user_id_sql = $user_id ? (int)$user_id : 'NULL';
11:     $customer_name = mysqli_real_escape_string($conn, $customer_name);
12:     $customer_phone = mysqli_real_escape_string($conn, $customer_phone);
13:     $customer_address = mysqli_real_escape_string($conn, $customer_address);
14:     $order_note = mysqli_real_escape_string($conn, $order_note);
15:     $payment_method = mysqli_real_escape_string($conn, $payment_method);
16:     $voucher_code = mysqli_real_escape_string($conn, $voucher_code);
17:     $discount_amount = (int)$discount_amount;
18:     $total_amount = (int)$total_amount;
19: 
20:     $sql = "
21:         INSERT INTO tb_orders(order_code, user_id, customer_name, customer_phone, customer_address, order_note, payment_method, voucher_code, discount_amount, total_amount, order_status) VALUES
22:         ('$order_code', $user_id_sql, '$customer_name', '$customer_phone', '$customer_address', '$order_note', '$payment_method', '$voucher_code', $discount_amount, $total_amount, 'Đang chuẩn bị')
23:     ";
24:     $query = mysqli_query($conn, $sql);
25:     if (!$query) {
26:         return false;
27:     }
28: 
```

**Giải thích từng dòng:**
- **Dòng 1:** Thẻ mở PHP, báo hiệu máy chủ bắt đầu thông dịch mã PHP.
- **Dòng 2:** Nạp tệp `db.php` nằm trong cùng thư mục `includes/` (`__DIR__` là hằng số trả về đường dẫn thư mục chứa chính tệp `orders.php` này, tránh lỗi sai đường dẫn tương đối khi được `require` từ trang khác). `require_once` đảm bảo chỉ nạp duy nhất 1 lần dù nhiều file cùng gọi, mang vào 2 hàm `connect_db()`, `disconnect_db()` và biến kết nối `$conn`.
- **Dòng 3:** Dòng trống ngăn cách cho dễ đọc.
- **Dòng 4:** Khai báo hàm `create_order` nhận 10 tham số: ID người dùng (`$user_id` hoặc `null`), họ tên (`$customer_name`), SĐT (`$customer_phone`), địa chỉ (`$customer_address`), ghi chú (`$order_note`), phương thức thanh toán (`$payment_method`), mã voucher (`$voucher_code`), tổng tiền giảm (`$discount_amount`), tổng tiền phải trả (`$total_amount`), và mảng các món trong giỏ (`$cart_items`).
- **Dòng 5:** Mở ngoặc nhọn bắt đầu thân hàm `create_order`.
- **Dòng 6:** Khai báo `global $conn;` để hàm này truy cập được biến kết nối MySQL toàn cục `$conn` định nghĩa trong `includes/db.php`.
- **Dòng 7:** Gọi `connect_db();` để mở kết nối tới CSDL `doof_food` (nếu `$conn` chưa mở thì tạo mới và đặt charset `utf8mb4`).
- **Dòng 8:** Dòng trống ngăn cách bước kết nối và bước xử lý dữ liệu.
- **Dòng 9:** Sinh mã đơn hàng duy nhất `$order_code`: ghép tiền tố `'DH'` + thời gian hiện tại theo định dạng `NămThángNgàyGiờPhútGiây` (`date('YmdHis')`, dài 14 ký tự, ví dụ `20261203213045`) + 2 chữ số ngẫu nhiên từ 10 đến 99 (`rand(10, 99)`). Kết quả có dạng `DH2026120321304587` (dài 18 ký tự, vừa vặn `VARCHAR(30)`).
- **Dòng 10:** Xử lý cột `user_id` cho câu SQL bằng toán tử 3 ngôi (`điều_kiện ? nếu_đúng : nếu_sai`): nếu khách đã đăng nhập (`$user_id` khác null/0) thì ép kiểu thành số nguyên `(int)$user_id`; nếu khách chưa đăng nhập thì gán chuỗi `'NULL'` (lưu ý khi ghép vào SQL ở dòng 22 không có dấu nháy đơn bao quanh `$user_id_sql`, nên MySQL sẽ hiểu đúng là giá trị `NULL` thật).
- **Dòng 11:** Dùng `mysqli_real_escape_string($conn, $customer_name)` để thoát (thêm dấu `\`) các ký tự đặc biệt như dấu nháy đơn `'` trong tên khách hàng, giúp phòng chống lỗi cú pháp SQL và hạn chế tấn công **SQL Injection**.
- **Dòng 12:** Thoát ký tự đặc biệt cho số điện thoại `$customer_phone`.
- **Dòng 13:** Thoát ký tự đặc biệt cho địa chỉ giao hàng `$customer_address`.
- **Dòng 14:** Thoát ký tự đặc biệt cho ghi chú đơn hàng `$order_note`.
- **Dòng 15:** Thoát ký tự đặc biệt cho phương thức thanh toán `$payment_method`.
- **Dòng 16:** Thoát ký tự đặc biệt cho mã khuyến mãi `$voucher_code`.
- **Dòng 17:** Ép kiểu `$discount_amount` sang số nguyên `(int)` để đảm bảo tuyệt đối là số, không thể chứa mã SQL độc hại.
- **Dòng 18:** Ép kiểu `$total_amount` sang số nguyên `(int)`.
- **Dòng 19:** Dòng trống ngăn cách bước làm sạch dữ liệu và câu lệnh SQL.
- **Dòng 20:** Mở chuỗi câu lệnh SQL nhiều dòng lưu vào biến `$sql`.
- **Dòng 21:** Khai báo chèn 1 bản ghi mới vào bảng `tb_orders` với 11 cột (`order_id` tự tăng và `created_at` tự lấy giờ hiện tại nên không cần liệt kê).
- **Dòng 22:** Truyền 11 giá trị tương ứng: các cột chuỗi được bọc trong nháy đơn `'...'`, các cột số (`$user_id_sql`, `$discount_amount`, `$total_amount`) để trần không nháy đơn, và cột `order_status` gán cứng giá trị ban đầu là `'Đang chuẩn bị'`.
- **Dòng 23:** Đóng chuỗi `$sql`.
- **Dòng 24:** Thực thi câu lệnh `$sql` trên kết nối `$conn` bằng `mysqli_query($conn, $sql)`. Kết quả trả về `true` nếu chèn thành công, hoặc `false` nếu thất bại (ví dụ trùng `order_code` hoặc lỗi DB).
- **Dòng 25:** Kiểm tra nếu truy vấn chèn đơn cha thất bại (`!$query`).
- **Dòng 26:** Lập tức thoát hàm và trả về `false` để `giohang.php` biết đặt hàng không thành công (không chèn tiếp bảng con `tb_order_items` nữa).
- **Dòng 27:** Đóng khối `if`.
- **Dòng 28:** Dòng trống ngăn cách giữa phần lưu bảng cha và lưu bảng con.

---

#### Đoạn 2.2: Phần sau hàm `create_order()` — Lưu chi tiết các món vào bảng con `tb_order_items` (Dòng 29–46)
```php
29:     $order_id = mysqli_insert_id($conn);
30:     foreach ($cart_items as $item) {
31:         $food_id = (int)$item['food_id'];
32:         $food_name = mysqli_real_escape_string($conn, $item['food_name']);
33:         $food_option = mysqli_real_escape_string($conn, $item['food_option']);
34:         $price = (int)$item['price'];
35:         $quantity = (int)$item['quantity'];
36: 
37:         $sql_item = "
38:             INSERT INTO tb_order_items(order_id, food_id, food_name, food_option, price, quantity) VALUES
39:             ($order_id, $food_id, '$food_name', '$food_option', $price, $quantity)
40:         ";
41:         mysqli_query($conn, $sql_item);
42:     }
43: 
44:     return $order_code;
45: }
46: 
```

**Giải thích từng dòng:**
- **Dòng 29:** Gọi `mysqli_insert_id($conn)` để lấy chính xác giá trị khóa chính `order_id` (`AUTO_INCREMENT`) mà MySQL vừa sinh ra ở lệnh `INSERT INTO tb_orders` ngay phía trên (dòng 24).
- **Dòng 30:** Bắt đầu vòng lặp `foreach` duyệt qua từng món ăn `$item` có trong mảng giỏ hàng `$cart_items`.
- **Dòng 31:** Lấy mã món ăn `$item['food_id']` và ép kiểu sang số nguyên `(int)`.
- **Dòng 32:** Lấy tên món `$item['food_name']` và thoát ký tự đặc biệt bằng `mysqli_real_escape_string`.
- **Dòng 33:** Lấy tùy chọn món `$item['food_option']` (ví dụ `'Cỡ lớn - Cay nhẹ'`) và thoát ký tự đặc biệt.
- **Dòng 34:** Lấy đơn giá `$item['price']` và ép kiểu số nguyên `(int)`.
- **Dòng 35:** Lấy số lượng `$item['quantity']` và ép kiểu số nguyên `(int)`.
- **Dòng 36:** Dòng trống ngăn cách.
- **Dòng 37:** Mở chuỗi câu lệnh SQL `$sql_item`.
- **Dòng 38:** Khai báo chèn 1 dòng chi tiết món vào bảng `tb_order_items` gồm 6 cột (`order_id`, `food_id`, `food_name`, `food_option`, `price`, `quantity`).
- **Dòng 39:** Gắn 6 giá trị vào câu SQL, trong đó `$order_id` liên kết dòng món này về đúng đơn hàng cha vừa tạo ở dòng 24.
- **Dòng 40:** Đóng chuỗi `$sql_item`.
- **Dòng 41:** Thực thi câu lệnh chèn món vào `tb_order_items` *(Lưu ý: code hiện tại chưa kiểm tra giá trị trả về của dòng này và chưa bọc Transaction — đây là điểm cần nhớ cho Phần 4 bảo vệ)*.
- **Dòng 42:** Đóng vòng lặp `foreach`.
- **Dòng 43:** Dòng trống ngăn cách.
- **Dòng 44:** Trả về chuỗi mã đơn hàng `$order_code` (ví dụ `'DH2026120321304587'`) cho nơi gọi hàm (`giohang.php`) để hiển thị cho khách.
- **Dòng 45:** Đóng ngoặc nhọn kết thúc hàm `create_order`.
- **Dòng 46:** Dòng trống ngăn cách giữa các hàm.

---

#### Đoạn 2.3: Hai hàm tra cứu đơn hàng `get_order_by_code()` và `get_order_items()` (Dòng 47–82)
```php
47: function get_order_by_code($order_code)
48: {
49:     global $conn;
50:     connect_db();
51: 
52:     $order_code = mysqli_real_escape_string($conn, $order_code);
53:     $sql = "SELECT * FROM tb_orders WHERE order_code = '$order_code' LIMIT 1";
54:     $query = mysqli_query($conn, $sql);
55:     $result = array();
56: 
57:     if ($query && mysqli_num_rows($query) > 0) {
58:         $result = mysqli_fetch_assoc($query);
59:     }
60: 
61:     return $result;
62: }
63: 
64: function get_order_items($order_id)
65: {
66:     global $conn;
67:     connect_db();
68: 
69:     $order_id = (int)$order_id;
70:     $sql = "SELECT * FROM tb_order_items WHERE order_id = $order_id";
71:     $query = mysqli_query($conn, $sql);
72:     $result = array();
73: 
74:     if ($query) {
75:         while ($row = mysqli_fetch_assoc($query)) {
76:             $result[] = $row;
77:         }
78:     }
79: 
80:     return $result;
81: }
82: 
```

**Giải thích từng dòng:**
- **Dòng 47:** Khai báo hàm `get_order_by_code($order_code)` dùng cho chức năng tra cứu đơn hàng ở `index.php`, nhận vào chuỗi mã đơn hàng khách nhập.
- **Dòng 48:** Mở ngoặc nhọn thân hàm.
- **Dòng 49:** Truy cập biến kết nối toàn cục `$conn`.
- **Dòng 50:** Đảm bảo đã mở kết nối CSDL bằng `connect_db()`.
- **Dòng 51:** Dòng trống ngăn cách.
- **Dòng 52:** Thoát các ký tự đặc biệt trong `$order_code` bằng `mysqli_real_escape_string` để chống SQL Injection (vì `$order_code` đến trực tiếp từ ô tìm kiếm `$_GET['order_code']` người dùng nhập).
- **Dòng 53:** Câu truy vấn lấy toàn bộ cột (`SELECT *`) từ bảng `tb_orders` có mã khớp chính xác với `'$order_code'`. Từ khóa `LIMIT 1` giúp MySQL dừng tìm ngay khi thấy 1 dòng (tối ưu hiệu năng, vì `order_code` là duy nhất).
- **Dòng 54:** Thực thi câu truy vấn, nhận về đối tượng kết quả `mysqli_result` (hoặc `false` nếu lỗi).
- **Dòng 55:** Khởi tạo biến `$result` là mảng rỗng `array()` làm giá trị mặc định trong trường hợp không tìm thấy đơn nào.
- **Dòng 56:** Dòng trống ngăn cách.
- **Dòng 57:** Kiểm tra truy vấn chạy thành công (`$query`) VÀ số dòng tìm thấy lớn hơn 0 (`mysqli_num_rows($query) > 0`).
- **Dòng 58:** Lấy 1 dòng kết quả dưới dạng mảng kết hợp (associative array, ví dụ `$result['customer_name']`, `$result['order_status']`) bằng `mysqli_fetch_assoc($query)`.
- **Dòng 59:** Đóng khối `if`.
- **Dòng 60:** Dòng trống ngăn cách.
- **Dòng 61:** Trả về mảng `$result` (chứa thông tin đơn hàng nếu tìm thấy, hoặc mảng rỗng `[]` nếu không thấy).
- **Dòng 62:** Đóng ngoặc nhọn kết thúc hàm `get_order_by_code`.
- **Dòng 63:** Dòng trống ngăn cách giữa 2 hàm.
- **Dòng 64:** Khai báo hàm `get_order_items($order_id)` để lấy toàn bộ danh sách các món ăn thuộc về một `order_id` cụ thể.
- **Dòng 65:** Mở ngoặc nhọn thân hàm.
- **Dòng 66:** Truy cập biến toàn cục `$conn`.
- **Dòng 67:** Đảm bảo kết nối CSDL đang mở.
- **Dòng 68:** Dòng trống ngăn cách.
- **Dòng 69:** Ép kiểu `$order_id` về số nguyên `(int)` để đảm bảo an toàn truy vấn.
- **Dòng 70:** Viết câu truy vấn lấy tất cả các dòng món ăn trong `tb_order_items` có `order_id` bằng `$order_id`.
- **Dòng 71:** Thực thi truy vấn `mysqli_query`.
- **Dòng 72:** Khởi tạo mảng rỗng `$result = array();` để gom nhiều dòng món ăn.
- **Dòng 73:** Dòng trống ngăn cách.
- **Dòng 74:** Kiểm tra nếu truy vấn thực thi thành công (`if ($query)`).
- **Dòng 75:** Dùng vòng lặp `while` lần lượt rút từng dòng bản ghi `$row` bằng `mysqli_fetch_assoc($query)` cho đến khi hết dòng (hàm trả về `null` thì dừng vòng lặp).
- **Dòng 76:** Đẩy từng dòng món `$row` vào cuối mảng `$result` (`$result[] = $row;` tạo thành mảng 2 chiều: danh sách các món).
- **Dòng 77:** Đóng vòng lặp `while`.
- **Dòng 78:** Đóng khối `if`.
- **Dòng 79:** Dòng trống ngăn cách.
- **Dòng 80:** Trả về danh sách các món ăn `$result`.
- **Dòng 81:** Đóng ngoặc nhọn kết thúc hàm `get_order_items`.
- **Dòng 82:** Dòng trống ngăn cách.

---

#### Đoạn 2.4: Hàm `add_catering()` — Lưu yêu cầu đặt tiệc vào `tb_catering` (Dòng 83–103)
```php
83: function add_catering($fullname, $phone, $service_type, $meal_quantity, $serve_date, $location, $note)
84: {
85:     global $conn;
86:     connect_db();
87: 
88:     $fullname = addslashes($fullname);
89:     $phone = addslashes($phone);
90:     $service_type = addslashes($service_type);
91:     $meal_quantity = (int)$meal_quantity;
92:     $serve_date = addslashes($serve_date);
93:     $location = addslashes($location);
94:     $note = addslashes($note);
95: 
96:     $sql = "
97:         INSERT INTO tb_catering(fullname, phone, service_type, meal_quantity, serve_date, location, note) VALUES
98:         ('$fullname', '$phone', '$service_type', $meal_quantity, '$serve_date', '$location', '$note')
99:     ";
100:     $query = mysqli_query($conn, $sql);
101:     return $query;
102: }
103: ?>
```

**Giải thích từng dòng:**
- **Dòng 83:** Khai báo hàm `add_catering` nhận 7 tham số từ form `dattiec.php`: họ tên (`$fullname`), SĐT (`$phone`), loại dịch vụ (`$service_type`), số suất ăn (`$meal_quantity`), ngày phục vụ (`$serve_date`), địa điểm (`$location`) và ghi chú món ăn (`$note`).
- **Dòng 84:** Mở ngoặc nhọn thân hàm.
- **Dòng 85:** Truy cập biến kết nối MySQL toàn cục `$conn`.
- **Dòng 86:** Mở kết nối CSDL bằng `connect_db()`.
- **Dòng 87:** Dòng trống ngăn cách.
- **Dòng 88:** Dùng hàm PHP `addslashes($fullname)` để thêm dấu gạch chéo ngược `\` trước dấu nháy đơn `'`, nháy kép `"` và `\`. *(Lưu ý quan trọng để trả lời bảo vệ: `addslashes()` không hiểu bảng mã kết nối của MySQL nên kém chuẩn hơn `mysqli_real_escape_string($conn, ...)` dùng ở 2 hàm phía trên, và chuẩn nhất trong thực tế là dùng Prepared Statement `mysqli_prepare`).*
- **Dòng 89:** Lọc dấu nháy cho `$phone` bằng `addslashes`.
- **Dòng 90:** Lọc dấu nháy cho `$service_type` bằng `addslashes`.
- **Dòng 91:** Ép kiểu số suất ăn `$meal_quantity` thành số nguyên `(int)`.
- **Dòng 92:** Lọc dấu nháy cho ngày phục vụ `$serve_date` bằng `addslashes`.
- **Dòng 93:** Lọc dấu nháy cho địa điểm `$location` bằng `addslashes`.
- **Dòng 94:** Lọc dấu nháy cho ghi chú `$note` bằng `addslashes`.
- **Dòng 95:** Dòng trống ngăn cách.
- **Dòng 96:** Mở chuỗi câu lệnh SQL `$sql`.
- **Dòng 97:** Khai báo chèn 1 bản ghi mới vào bảng `tb_catering` với 7 cột dữ liệu (`catering_id` tự tăng và `created_at` tự động điền giờ hiện tại).
- **Dòng 98:** Truyền 7 giá trị tương ứng; 6 cột chuỗi/ngày bọc trong nháy đơn `'...'`, riêng `$meal_quantity` là số nguyên nên để trần.
- **Dòng 99:** Đóng chuỗi `$sql`.
- **Dòng 100:** Thực thi câu lệnh `INSERT` bằng `mysqli_query($conn, $sql)`.
- **Dòng 101:** Trả về kết quả `$query` (`true` nếu lưu thành công vào CSDL, `false` nếu có lỗi — ví dụ sai định dạng ngày `serve_date` hoặc mất kết nối).
- **Dòng 102:** Đóng ngoặc nhọn kết thúc hàm `add_catering`.
- **Dòng 103:** Thẻ đóng PHP `?>`.

---

### TỆP 3/5: `giohang.php` (Toàn bộ dòng 1–340)

> **Vai trò của tệp:** Đây là tệp dài và quan trọng nhất của QA, đóng vai trò cả **Controller (xử lý 4 hành động POST + tính tiền)** ở nửa trên (dòng 1–143) lẫn **View (hiển thị bảng giỏ hàng, khung tính tiền, popup nhập địa chỉ và mã QR)** ở nửa dưới (dòng 144–340).

#### Đoạn 3.1: Khởi tạo phiên, giỏ hàng & Xử lý xóa món / cập nhật số lượng theo mẫu PRG (Dòng 1–32)
```php
1: <?php
2: require_once 'includes/auth.php';
3: require_once 'includes/orders.php';
4: 
5: $page_title = 'Giỏ hàng - Doof Food';
6: 
7: if (!isset($_SESSION['cart'])) {
8:     $_SESSION['cart'] = array();
9: }
10: 
11: if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['remove_key'])) {
12:     $rk = $_POST['remove_key'];
13:     unset($_SESSION['cart'][$rk]);
14:     header('Location: giohang.php');
15:     exit;
16: }
17: 
18: if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['update_cart'])) {
19:     if (!empty($_POST['qty']) && is_array($_POST['qty'])) {
20:         foreach ($_POST['qty'] as $k => $v) {
21:             $q = (int)$v;
22:             if ($q <= 0) {
23:                 unset($_SESSION['cart'][$k]);
24:             } elseif (isset($_SESSION['cart'][$k])) {
25:                 $_SESSION['cart'][$k]['quantity'] = $q;
26:             }
27:         }
28:     }
29:     header('Location: giohang.php');
30:     exit;
31: }
32: 
```

**Giải thích từng dòng:**
- **Dòng 1:** Thẻ mở PHP.
- **Dòng 2:** Nạp `includes/auth.php` — tệp này tự động gọi `session_start()` để ta dùng được `$_SESSION['cart']`, `$_SESSION['user']`, `$_SESSION['voucher']` (đồng thời nạp luôn `includes/db.php`).
- **Dòng 3:** Nạp `includes/orders.php` để sử dụng hàm `create_order(...)` khi khách xác nhận đặt hàng.
- **Dòng 4:** Dòng trống ngăn cách.
- **Dòng 5:** Đặt tiêu đề thẻ `<title>` của trình duyệt là `'Giỏ hàng - Doof Food'` (biến `$page_title` sẽ được `layouts/main.php` dòng 20 đọc và in ra).
- **Dòng 6:** Dòng trống ngăn cách.
- **Dòng 7:** Kiểm tra xem trong phiên làm việc đã có mảng `$_SESSION['cart']` hay chưa (chẳng hạn khách mới vào web lần đầu và bấm thẳng vào Giỏ hàng trước khi thêm món nào).
- **Dòng 8:** Nếu chưa có thì khởi tạo `$_SESSION['cart'] = array();` (mảng rỗng) để các vòng lặp `foreach` bên dưới không bị báo lỗi.
- **Dòng 9:** Đóng khối `if`.
- **Dòng 10:** Dòng trống ngăn cách.
- **Dòng 11:** **Nhánh POST 1 — Xóa 1 món khỏi giỏ:** Kiểm tra yêu cầu gửi lên là phương thức `POST` VÀ có tham số `remove_key` không rỗng (được gửi khi khách bấm nút `<button type="submit" name="remove_key" value="...">Xóa</button>` ở dòng 187).
- **Dòng 12:** Lấy mã khóa định danh món cần xóa gán vào `$rk` (khóa này do `thucdon.php` sinh ra theo dạng `food_id . '_' . md5(opt_label)`).
- **Dòng 13:** Gọi `unset($_SESSION['cart'][$rk]);` để xóa hoàn toàn phần tử tương ứng ra khỏi mảng giỏ hàng trong Session.
- **Dòng 14:** Gửi HTTP header chuyển hướng trình duyệt tải lại `giohang.php` bằng phương thức `GET` (**mẫu PRG — Post-Redirect-Get**). Nhờ vậy số đếm giỏ hàng trên thanh menu cập nhật lại sạch sẽ và bấm F5 không bị hỏi gửi lại form.
- **Dòng 15:** Gọi `exit;` để chấm dứt ngay kịch bản PHP hiện tại, tránh chạy thừa các đoạn code phía dưới khi đã chuyển hướng.
- **Dòng 16:** Đóng khối `if` xóa món.
- **Dòng 17:** Dòng trống ngăn cách.
- **Dòng 18:** **Nhánh POST 2 — Cập nhật số lượng món:** Kiểm tra là `POST` VÀ có `$_POST['update_cart']` (khi khách bấm nút `"Cập nhật số lượng"` ở dòng 194).
- **Dòng 19:** Kiểm tra dữ liệu số lượng `$_POST['qty']` có tồn tại và đúng là một mảng (`is_array`) hay không (vì các ô nhập số lượng ở dòng 183 đặt tên theo dạng mảng `name="qty[mã_món]"`).
- **Dòng 20:** Duyệt qua từng cặp `$k => $v` trong `$_POST['qty']`, trong đó `$k` là khóa món trong giỏ, `$v` là số lượng mới khách gõ.
- **Dòng 21:** Ép kiểu giá trị `$v` về số nguyên `(int)` lưu vào `$q`.
- **Dòng 22:** Nếu số lượng mới `$q <= 0` (khách gõ 0 hoặc số âm).
- **Dòng 23:** Xóa món đó khỏi giỏ hàng bằng `unset($_SESSION['cart'][$k])`.
- **Dòng 24:** Ngược lại (`$q > 0`), kiểm tra chắc chắn khóa `$k` có tồn tại thật trong `$_SESSION['cart']` hay không (tránh trường hợp ai đó giả mạo key lạ qua POST tạo phần tử rác trong giỏ).
- **Dòng 25:** Cập nhật lại số lượng mới cho món đó: `$_SESSION['cart'][$k]['quantity'] = $q;`.
- **Dòng 26:** Đóng khối `if/elseif`.
- **Dòng 27:** Đóng vòng lặp `foreach`.
- **Dòng 28:** Đóng khối `if` kiểm tra mảng `qty`.
- **Dòng 29:** Chuyển hướng theo mẫu PRG về `giohang.php` để tải lại trang với tổng tiền mới.
- **Dòng 30:** Dừng thực thi bằng `exit;`.
- **Dòng 31:** Đóng khối `if` cập nhật giỏ hàng.
- **Dòng 32:** Dòng trống ngăn cách.

---

#### Đoạn 3.2: Áp mã khuyến mãi, tính tổng tiền hàng, chiết khấu thành viên & tổng thanh toán (Dòng 33–77)
```php
33: $voucher_msg = '';
34: if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_voucher'])) {
35:     $_SESSION['voucher'] = strtoupper(trim($_POST['voucher_code'] ?? ''));
36: }
37: 
38: $voucher_code = isset($_SESSION['voucher']) ? $_SESSION['voucher'] : '';
39: $subtotal = 0;
40: foreach ($_SESSION['cart'] as $item) {
41:     $subtotal += $item['price'] * $item['quantity'];
42: }
43: 
44: $member_discount = 0;
45: if (isset($_SESSION['user'])) {
46:     $rank = $_SESSION['user']['member_rank'];
47:     if ($rank === 'Bạc') {
48:         $member_discount = (int)($subtotal * 0.05);
49:     } elseif ($rank === 'Vàng') {
50:         $member_discount = (int)($subtotal * 0.10);
51:     } elseif ($rank === 'Kim Cương') {
52:         $member_discount = (int)($subtotal * 0.15);
53:     }
54: }
55: 
56: $voucher_discount = 0;
57: if ($voucher_code !== '' && $subtotal > 0) {
58:     if ($voucher_code === 'DOOF10' && $subtotal >= 100000) {
59:         $voucher_discount = (int)($subtotal * 0.10);
60:         $voucher_msg = 'Áp dụng mã DOOF10 giảm 10% thành công!';
61:     } elseif ($voucher_code === 'DOOF20' && $subtotal >= 150000) {
62:         $voucher_discount = 20000;
63:         $voucher_msg = 'Áp dụng mã DOOF20 giảm 20.000đ thành công!';
64:     } elseif ($voucher_code === 'DOOF30' && $subtotal >= 250000) {
65:         $voucher_discount = (int)($subtotal * 0.30);
66:         $voucher_msg = 'Áp dụng mã DOOF30 giảm 30% thành công!';
67:     } else {
68:         $voucher_msg = 'Mã không hợp lệ hoặc đơn hàng chưa đủ điều kiện.';
69:     }
70: }
71: 
72: $total_discount = $member_discount + $voucher_discount;
73: $total = $subtotal - $total_discount;
74: if ($total < 0) {
75:     $total = 0;
76: }
77: 
```

**Giải thích từng dòng:**
- **Dòng 33:** Khởi tạo chuỗi thông báo trạng thái áp mã khuyến mãi `$voucher_msg = ''`.
- **Dòng 34:** **Nhánh POST 3 — Áp dụng mã khuyến mãi:** Kiểm tra là `POST` VÀ nút `apply_voucher` (dòng 215) được bấm (`isset` giúp kể cả khi khách chọn lại `"-- Chọn mã khuyến mãi --"` có `value=""` thì vẫn chạy vào đây để hủy mã).
- **Dòng 35:** Lấy mã từ `$_POST['voucher_code']` (mặc định `''` nếu không có), cắt khoảng trắng 2 đầu bằng `trim()`, chuyển toàn bộ sang chữ IN HOA bằng `strtoupper()` rồi lưu vào `$_SESSION['voucher']` để giữ nguyên mã khi khách chuyển trang hoặc sửa số lượng món.
- **Dòng 36:** Đóng khối `if` (nhánh này không `header('Location')` mà chạy thẳng xuống phần tính tiền bên dưới để hiện ngay `$voucher_msg`).
- **Dòng 37:** Dòng trống ngăn cách.
- **Dòng 38:** Lấy mã voucher đang lưu trong Session ra biến `$voucher_code` (nếu chưa có thì gán rỗng `''`).
- **Dòng 39:** Khởi tạo tổng tiền hàng tạm tính `$subtotal = 0`.
- **Dòng 40:** Lặp qua từng món `$item` đang có trong `$_SESSION['cart']`.
- **Dòng 41:** Cộng dồn `đơn giá × số lượng` của từng món vào `$subtotal`.
- **Dòng 42:** Đóng vòng lặp `foreach`.
- **Dòng 43:** Dòng trống ngăn cách.
- **Dòng 44:** Khởi tạo số tiền giảm giá thành viên `$member_discount = 0` (mặc định bằng 0 đối với khách chưa đăng nhập).
- **Dòng 45:** Kiểm tra xem khách hàng đã đăng nhập hay chưa (`isset($_SESSION['user'])` — do `login.php` của Đức Dũng tạo ra).
- **Dòng 46:** Đọc hạng thành viên hiện tại của khách từ `$_SESSION['user']['member_rank']` (hạng này khớp với trang `thanhvien.php` của Đức Dũng).
- **Dòng 47:** Nếu hạng là `'Bạc'`:
- **Dòng 48:** Giảm 5% trên tổng tiền hàng (`$subtotal * 0.05`) và ép kiểu `(int)` bỏ phần thập phân.
- **Dòng 49:** Ngược lại nếu hạng là `'Vàng'`:
- **Dòng 50:** Giảm 10% trên tổng tiền hàng (`$subtotal * 0.10`), ép kiểu `(int)`.
- **Dòng 51:** Ngược lại nếu hạng là `'Kim Cương'`:
- **Dòng 52:** Giảm 15% trên tổng tiền hàng (`$subtotal * 0.15`), ép kiểu `(int)`.
- **Dòng 53:** Đóng khối `if/elseif` xét hạng thành viên.
- **Dòng 54:** Đóng khối `if` kiểm tra đăng nhập.
- **Dòng 55:** Dòng trống ngăn cách.
- **Dòng 56:** Khởi tạo số tiền giảm từ voucher `$voucher_discount = 0`.
- **Dòng 57:** Chỉ xét áp mã khuyến mãi khi khách đã chọn mã (`$voucher_code !== ''`) VÀ giỏ hàng có tiền (`$subtotal > 0`).
- **Dòng 58:** Nếu mã là `'DOOF10'` VÀ đơn hàng từ `100.000đ` trở lên (`$subtotal >= 100000`):
- **Dòng 59:** Giảm 10% tổng tiền hàng, ép kiểu `(int)`.
- **Dòng 60:** Gán thông báo áp mã `DOOF10` thành công.
- **Dòng 61:** Ngược lại nếu mã là `'DOOF20'` VÀ đơn hàng từ `150.000đ` trở lên:
- **Dòng 62:** Giảm cố định `20.000đ`.
- **Dòng 63:** Gán thông báo áp mã `DOOF20` thành công.
- **Dòng 64:** Ngược lại nếu mã là `'DOOF30'` VÀ đơn hàng từ `250.000đ` trở lên:
- **Dòng 65:** Giảm 30% tổng tiền hàng, ép kiểu `(int)`.
- **Dòng 66:** Gán thông báo áp mã `DOOF30` thành công.
- **Dòng 67:** Ngược lại (nhập/chọn mã không tồn tại hoặc tổng tiền chưa đạt mức tối thiểu — ví dụ chọn `DOOF30` khi đơn mới `100.000đ`):
- **Dòng 68:** Gán thông báo lỗi điều kiện voucher (lúc này `$voucher_discount` vẫn là `0`).
- **Dòng 69:** Đóng khối `if/elseif/else` xét từng mã voucher.
- **Dòng 70:** Đóng khối `if` kiểm tra có voucher.
- **Dòng 71:** Dòng trống ngăn cách.
- **Dòng 72:** Tính tổng tiền được giảm `$total_discount` bằng cách cộng dồn giảm giá thành viên + giảm giá voucher (cả 2 đều đang tính trên `$subtotal` gốc).
- **Dòng 73:** Tính số tiền khách phải thanh toán cuối cùng `$total = $subtotal - $total_discount`.
- **Dòng 74:** Kiểm tra phòng vệ: nếu vì lý do nào đó tổng giảm giá lớn hơn tiền hàng làm `$total < 0`...
- **Dòng 75:** ...thì chặn lại bằng `0` để không bao giờ xảy ra hóa đơn số tiền âm.
- **Dòng 76:** Đóng khối `if`.
- **Dòng 77:** Dòng trống ngăn cách.

---

#### Đoạn 3.3: Khởi tạo dữ liệu form đặt hàng & Kiểm tra dữ liệu đầu vào khi bấm đặt hàng (Dòng 78–108)
```php
78: $errors = array();
79: $open_popup = false;
80: $order_success = '';
81: $data = array(
82:     'hoten' => isset($_SESSION['user']) ? $_SESSION['user']['fullname'] : '',
83:     'sdt' => isset($_SESSION['user']) ? $_SESSION['user']['phone'] : '',
84:     'diachi' => '',
85:     'ghichu' => '',
86:     'thanhtoan' => 'COD'
87: );
88: 
89: if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['place_order'])) {
90:     $data['hoten'] = trim($_POST['hoten'] ?? '');
91:     $data['sdt'] = trim($_POST['sdt'] ?? '');
92:     $data['diachi'] = trim($_POST['diachi'] ?? '');
93:     $data['ghichu'] = trim($_POST['ghichu'] ?? '');
94:     $data['thanhtoan'] = $_POST['thanhtoan'] ?? 'COD';
95: 
96:     if (empty($data['hoten'])) {
97:         $errors['hoten'] = 'Chưa nhập họ tên người nhận';
98:     }
99:     if (empty($data['sdt'])) {
100:         $errors['sdt'] = 'Chưa nhập số điện thoại';
101:     }
102:     if (empty($data['diachi'])) {
103:         $errors['diachi'] = 'Chưa nhập địa chỉ giao hàng';
104:     }
105:     if (empty($_SESSION['cart'])) {
106:         $errors['cart'] = 'Giỏ hàng đang trống';
107:     }
108: 
```

**Giải thích từng dòng:**
- **Dòng 78:** Khởi tạo mảng `$errors = array();` để chứa các thông báo lỗi theo từng trường nhập liệu (ví dụ `$errors['hoten']`, `$errors['sdt']`, `$errors['diachi']`, `$errors['cart']`).
- **Dòng 79:** Khởi tạo cờ boolean `$open_popup = false;` — biến này cực kỳ thông minh: mặc định khi mới mở trang, popup đặt hàng bị ẩn; nhưng nếu khách bấm gửi form trong popup mà bị lỗi thiếu thông tin, trang tải lại sẽ đặt `$open_popup = true` để tự động thêm class CSS `active` giúp popup mở sẵn hiển thị ngay dòng lỗi màu đỏ cho khách sửa!
- **Dòng 80:** Khởi tạo `$order_success = '';` — nếu đặt hàng thành công, biến này sẽ lưu chuỗi mã đơn hàng (`DH...`) để hiển thị hộp thông báo xanh lá ở dòng 150.
- **Dòng 81:** Mở mảng `$data` chứa giá trị mặc định cho 5 trường trong form popup đặt hàng (cũng dùng để giữ lại những gì khách vừa gõ nếu form báo lỗi, tránh bắt khách gõ lại từ đầu).
- **Dòng 82:** `'hoten'`: nếu khách đã đăng nhập thì tự điền sẵn `$_SESSION['user']['fullname']`, ngược lại để rỗng `''`.
- **Dòng 83:** `'sdt'`: nếu đã đăng nhập thì tự điền sẵn `$_SESSION['user']['phone']`, ngược lại để rỗng `''`.
- **Dòng 84:** `'diachi'`: mặc định rỗng `''` (vì bảng `users` không lưu địa chỉ).
- **Dòng 85:** `'ghichu'`: mặc định rỗng `''`.
- **Dòng 86:** `'thanhtoan'`: mặc định chọn phương thức `'COD'` (tiền mặt khi nhận hàng).
- **Dòng 87:** Đóng mảng `$data`.
- **Dòng 88:** Dòng trống ngăn cách.
- **Dòng 89:** **Nhánh POST 4 — Xác nhận đặt hàng:** Kiểm tra là `POST` VÀ có `$_POST['place_order']` (khi khách bấm nút `"Xác nhận đặt hàng"` bên trong popup ở dòng 332).
- **Dòng 90:** Đọc họ tên từ `$_POST['hoten']` (mặc định rỗng nếu thiếu) và cắt bỏ khoảng trắng thừa 2 đầu bằng `trim()`.
- **Dòng 91:** Đọc số điện thoại từ `$_POST['sdt']` và `trim()`.
- **Dòng 92:** Đọc địa chỉ từ `$_POST['diachi']` và `trim()`.
- **Dòng 93:** Đọc ghi chú tài xế từ `$_POST['ghichu']` và `trim()`.
- **Dòng 94:** Đọc phương thức thanh toán từ nút radio `$_POST['thanhtoan']` (`'COD'` hoặc `'QR'`), mặc định `'COD'`.
- **Dòng 95:** Dòng trống ngăn cách bước đọc dữ liệu và bước kiểm tra (validate).
- **Dòng 96:** Kiểm tra nếu họ tên để trống (`empty`).
- **Dòng 97:** Ghi thông báo lỗi vào `$errors['hoten']`.
- **Dòng 98:** Đóng khối `if`.
- **Dòng 99:** Kiểm tra nếu số điện thoại để trống.
- **Dòng 100:** Ghi thông báo lỗi vào `$errors['sdt']`.
- **Dòng 101:** Đóng khối `if`.
- **Dòng 102:** Kiểm tra nếu địa chỉ giao hàng để trống.
- **Dòng 103:** Ghi thông báo lỗi vào `$errors['diachi']`.
- **Dòng 104:** Đóng khối `if`.
- **Dòng 105:** Kiểm tra nếu giỏ hàng đang trống (ví dụ khách mở 2 tab, xóa giỏ ở tab kia rồi bấm đặt ở tab này, hoặc bấm F5 gửi lại POST ngay sau khi đã đặt xong).
- **Dòng 106:** Ghi thông báo lỗi vào `$errors['cart']`.
- **Dòng 107:** Đóng khối `if`.
- **Dòng 108:** Dòng trống ngăn cách.

---

#### Đoạn 3.4: Gọi lưu đơn hàng vào CSDL, dọn giỏ hàng & bắt đầu Output Buffering (Dòng 109–143)
```php
109:     if (empty($errors)) {
110:         $uid = isset($_SESSION['user']) ? $_SESSION['user']['user_id'] : null;
111:         $code = create_order(
112:             $uid,
113:             $data['hoten'],
114:             $data['sdt'],
115:             $data['diachi'],
116:             $data['ghichu'],
117:             $data['thanhtoan'],
118:             $voucher_code,
119:             $total_discount,
120:             $total,
121:             $_SESSION['cart']
122:         );
123:         disconnect_db();
124:         if ($code) {
125:             $_SESSION['cart'] = array();
126:             unset($_SESSION['voucher']);
127:             $order_success = $code;
128:             $subtotal = 0;
129:             $member_discount = 0;
130:             $voucher_discount = 0;
131:             $total_discount = 0;
132:             $total = 0;
133:         } else {
134:             $errors['cart'] = 'Đặt hàng thất bại, vui lòng thử lại';
135:             $open_popup = true;
136:         }
137:     } else {
138:         $open_popup = true;
139:     }
140: }
141: 
142: ob_start();
143: ?>
```

**Giải thích từng dòng:**
- **Dòng 109:** Kiểm tra nếu không có lỗi nhập liệu nào (`empty($errors)`).
- **Dòng 110:** Xác định ID người dùng `$uid`: nếu đã đăng nhập thì lấy `$_SESSION['user']['user_id']`, nếu là khách vãng lai thì truyền `null`.
- **Dòng 111:** Gọi hàm `create_order(...)` từ `includes/orders.php` để lưu đơn hàng và lưu giá trị trả về (mã đơn `DH...` hoặc `false`) vào biến `$code`.
- **Dòng 112:** Tham số 1: ID người dùng `$uid`.
- **Dòng 113:** Tham số 2: họ tên người nhận `$data['hoten']`.
- **Dòng 114:** Tham số 3: số điện thoại `$data['sdt']`.
- **Dòng 115:** Tham số 4: địa chỉ giao hàng `$data['diachi']`.
- **Dòng 116:** Tham số 5: ghi chú cho tài xế `$data['ghichu']`.
- **Dòng 117:** Tham số 6: phương thức thanh toán `$data['thanhtoan']` (`'COD'` hoặc `'QR'`).
- **Dòng 118:** Tham số 7: mã khuyến mãi `$voucher_code`.
- **Dòng 119:** Tham số 8: tổng số tiền giảm `$total_discount`.
- **Dòng 120:** Tham số 9: tổng tiền thanh toán cuối `$total`.
- **Dòng 121:** Tham số 10: toàn bộ danh sách món ăn đang có trong `$_SESSION['cart']`.
- **Dòng 122:** Đóng lời gọi hàm `create_order`.
- **Dòng 123:** Gọi `disconnect_db();` (trong `includes/db.php`) để đóng kết nối MySQL ngay sau khi thao tác xong, giải phóng tài nguyên máy chủ.
- **Dòng 124:** Kiểm tra nếu `$code` khác `false` (tức lưu vào CSDL thành công).
- **Dòng 125:** Làm rỗng giỏ hàng `$_SESSION['cart'] = array();` để các món đã đặt không còn nằm trong giỏ nữa (và con số đếm giỏ hàng trên thanh menu ở `layouts/main.php` cũng về `0`).
- **Dòng 126:** Xóa mã voucher khỏi Session bằng `unset($_SESSION['voucher']);` để không bị tự áp cho lần mua sau.
- **Dòng 127:** Gán mã đơn vừa tạo vào `$order_success = $code;` để khối HTML dòng 150–156 bật khung thông báo thành công.
- **Dòng 128:** Đặt lại biến hiển thị tổng tiền hàng `$subtotal = 0;` cho khớp với giỏ hàng đã trống ngay trong lần render trang này.
- **Dòng 129:** Đặt lại biến hiển thị giảm giá thành viên `$member_discount = 0;`.
- **Dòng 130:** Đặt lại biến hiển thị giảm giá voucher `$voucher_discount = 0;`.
- **Dòng 131:** Đặt lại tổng tiền giảm `$total_discount = 0;`.
- **Dòng 132:** Đặt lại tổng thanh toán `$total = 0;`.
- **Dòng 133:** Nhánh `else` khi `create_order()` trả về `false` (lỗi phía MySQL).
- **Dòng 134:** Gán thông báo lỗi chung `'Đặt hàng thất bại, vui lòng thử lại'` vào `$errors['cart']`.
- **Dòng 135:** Bật `$open_popup = true;` để tự mở lại popup cho khách thấy thông báo lỗi.
- **Dòng 136:** Đóng khối `if/else` kiểm tra `$code`.
- **Dòng 137:** Nhánh `else` của dòng 109 (khi mảng `$errors` có ít nhất 1 lỗi nhập thiếu họ tên/SĐT/địa chỉ/giỏ trống).
- **Dòng 138:** Bật `$open_popup = true;` để khi trang tải lại, popup đặt hàng lập tức mở sẵn cùng các dòng cảnh báo màu đỏ bên dưới từng ô bị thiếu.
- **Dòng 139:** Đóng khối `if/else` kiểm tra `$errors`.
- **Dòng 140:** Đóng khối `if` xử lý đặt hàng `place_order`.
- **Dòng 141:** Dòng trống ngăn cách.
- **Dòng 142:** Gọi `ob_start();` để bắt đầu ghi đệm toàn bộ mã HTML từ dòng 144 đến dòng 336 vào bộ nhớ tạm.
- **Dòng 143:** Đóng khối PHP `?>` để bắt đầu viết mã HTML hiển thị giao diện.

#### Đoạn 3.5: Banner giỏ hàng, Thông báo đặt hàng thành công & Đầu bảng sản phẩm (Dòng 144–173)
```php
144: <main>
145:     <section class="cart-banner">
146:         <h1>GIỎ HÀNG CỦA BẠN</h1>
147:         <p>Kiểm tra các món ăn bạn đã lựa chọn trước khi thanh toán.</p>
148:     </section>
149: 
150:     <?php if ($order_success): ?>
151:         <div style="background:#e8f8ec; border:1px solid #4caf50; padding:16px; border-radius:8px; margin-bottom:20px;">
152:             <h3 style="color:green; margin-bottom:6px;">Đặt hàng thành công!</h3>
153:             <p>Mã đơn hàng của bạn là: <strong><?= htmlspecialchars($order_success) ?></strong></p>
154:             <p><a href="index.php?order_code=<?= urlencode($order_success) ?>">Tra cứu đơn hàng ngay</a> | <a href="thucdon.php">Tiếp tục đặt món</a></p>
155:         </div>
156:     <?php endif; ?>
157: 
158:     <section class="cart-section">
159:         <div class="cart-container">
160:             <div class="cart-products">
161:                 <h2>Sản phẩm đã chọn</h2>
162:                 <?php if (!empty($_SESSION['cart'])): ?>
163:                     <form method="post" action="giohang.php">
164:                         <table class="cart-table">
165:                             <thead>
166:                                 <tr>
167:                                     <th>Món ăn</th>
168:                                     <th>Đơn giá</th>
169:                                     <th>Số lượng</th>
170:                                     <th>Thành tiền</th>
171:                                     <th>Xóa</th>
172:                                 </tr>
173:                             </thead>
```

**Giải thích từng dòng:**
- **Dòng 144:** Mở thẻ ngữ nghĩa HTML5 `<main>` chứa nội dung chính của trang giỏ hàng.
- **Dòng 145:** Mở vùng banner đầu trang `<section class="cart-banner">` (được trang trí nền/chữ bằng CSS trong `style.css`).
- **Dòng 146:** Tiêu đề lớn `<h1>` hiển thị `"GIỎ HÀNG CỦA BẠN"`.
- **Dòng 147:** Đoạn mô tả ngắn hướng dẫn khách kiểm tra lại món trước khi thanh toán.
- **Dòng 148:** Đóng thẻ `</section>` của banner.
- **Dòng 149:** Dòng trống ngăn cách.
- **Dòng 150:** Cú pháp `if (...):` của PHP lồng trong HTML: chỉ hiển thị hộp thông báo xanh lá nếu khách vừa đặt hàng thành công (`$order_success` có chứa mã đơn `DH...`).
- **Dòng 151:** Khung `<div>` có CSS inline màu nền xanh nhạt `#e8f8ec`, viền xanh `#4caf50`, đệm 16px, bo góc 8px.
- **Dòng 152:** Tiêu đề nhỏ màu xanh lá `"Đặt hàng thành công!"`.
- **Dòng 153:** In mã đơn hàng in đậm; cú pháp rút gọn `<?= ... ?>` tương đương `<?php echo ...; ?>`, bọc trong `htmlspecialchars(...)` để chống XSS.
- **Dòng 154:** In 2 đường liên kết tiện ích: link 1 trỏ thẳng tới `index.php?order_code=...` (dùng `urlencode()` để mã hóa chuỗi an toàn khi đặt vào tham số URL GET) giúp khách bấm phát là sang trang chủ tra cứu ngay đơn hàng vừa đặt; link 2 trỏ về `thucdon.php` để đặt tiếp.
- **Dòng 155:** Đóng thẻ `</div>` khung thông báo thành công.
- **Dòng 156:** Kết thúc khối điều kiện `<?php endif; ?>`.
- **Dòng 157:** Dòng trống ngăn cách.
- **Dòng 158:** Mở khu vực nội dung giỏ hàng `<section class="cart-section">`.
- **Dòng 159:** Khung bao 2 cột `<div class="cart-container">` (bên trái là bảng sản phẩm `cart-products`, bên phải là khung tính tiền `cart-summary`).
- **Dòng 160:** Mở cột bên trái `<div class="cart-products">`.
- **Dòng 161:** Tiêu đề cột trái `"Sản phẩm đã chọn"`.
- **Dòng 162:** Kiểm tra nếu giỏ hàng **không trống** (`!empty($_SESSION['cart'])`) thì hiển thị bảng danh sách món.
- **Dòng 163:** Mở Form 1 (`method="post" action="giohang.php"`) bọc toàn bộ bảng món ăn để phục vụ cả 2 nút **Xóa từng món** (`remove_key`) và **Cập nhật số lượng** (`update_cart`).
- **Dòng 164:** Mở bảng HTML `<table class="cart-table">`.
- **Dòng 165:** Mở phần tiêu đề bảng `<thead>`.
- **Dòng 166:** Mở hàng tiêu đề `<tr>`.
- **Dòng 167:** Cột 1: `"Món ăn"`.
- **Dòng 168:** Cột 2: `"Đơn giá"`.
- **Dòng 169:** Cột 3: `"Số lượng"`.
- **Dòng 170:** Cột 4: `"Thành tiền"`.
- **Dòng 171:** Cột 5: `"Xóa"`.
- **Dòng 172:** Đóng hàng tiêu đề `</tr>`.
- **Dòng 173:** Đóng phần đầu bảng `</thead>`.

---

#### Đoạn 3.6: Thân bảng liệt kê từng món, nút Xóa, nút Cập nhật & Trường hợp giỏ trống (Dòng 174–204)
```php
174:                             <tbody>
175:                                 <?php foreach ($_SESSION['cart'] as $key => $item): ?>
176:                                     <tr>
177:                                         <td>
178:                                             <strong><?= htmlspecialchars($item['food_name']) ?></strong><br>
179:                                             <small><?= htmlspecialchars($item['food_option']) ?></small>
180:                                         </td>
181:                                         <td><?= number_format($item['price'], 0, ',', '.') ?>đ</td>
182:                                         <td>
183:                                             <input type="number" name="qty[<?= htmlspecialchars($key) ?>]" value="<?= $item['quantity'] ?>" min="1" style="width:65px;">
184:                                         </td>
185:                                         <td><?= number_format($item['price'] * $item['quantity'], 0, ',', '.') ?>đ</td>
186:                                         <td>
187:                                             <button type="submit" name="remove_key" value="<?= htmlspecialchars($key) ?>" onclick="return confirm('Bạn có chắc muốn xóa không?');">Xóa</button>
188:                                         </td>
189:                                     </tr>
190:                                 <?php endforeach; ?>
191:                             </tbody>
192:                         </table>
193:                         <div style="margin-top:12px;">
194:                             <button type="submit" name="update_cart" value="1">Cập nhật số lượng</button>
195:                         </div>
196:                     </form>
197:                 <?php else: ?>
198:                     <div class="empty-cart">
199:                         <p>Giỏ hàng của bạn đang trống!</p>
200:                         <a href="thucdon.php" class="continue-shopping">Tiếp tục mua hàng</a>
201:                     </div>
202:                 <?php endif; ?>
203:             </div>
204: 
```

**Giải thích từng dòng:**
- **Dòng 174:** Mở phần thân bảng `<tbody>`.
- **Dòng 175:** Vòng lặp `foreach` duyệt từng phần tử trong `$_SESSION['cart']`: `$key` là mã định danh duy nhất của món+tùy chọn, `$item` là mảng chứa `food_id`, `food_name`, `food_option`, `price`, `quantity`.
- **Dòng 176:** Mở 1 hàng `<tr>` cho món ăn hiện tại.
- **Dòng 177:** Mở ô cột 1 (Món ăn).
- **Dòng 178:** In tên món ăn in đậm (`<strong>`) có lọc XSS bằng `htmlspecialchars()`, kèm `<br>` xuống dòng.
- **Dòng 179:** In tùy chọn món (ví dụ `Cỡ lớn - Cay nhẹ`) bằng chữ nhỏ (`<small>`) có lọc XSS.
- **Dòng 180:** Đóng ô cột 1 `</td>`.
- **Dòng 181:** Ô cột 2: định dạng đơn giá kiểu tiền Việt bằng `number_format($item['price'], 0, ',', '.')` (0 chữ số thập phân, dấu chấm `.` phân tách hàng nghìn, ví dụ `65000` → `65.000đ`).
- **Dòng 182:** Mở ô cột 3 (Số lượng).
- **Dòng 183:** Ô nhập số `<input type="number">` với thuộc tính `name="qty[<?= htmlspecialchars($key) ?>]"`. Khi gửi form, PHP tự động gom tất cả ô có tên dạng `qty[...]` thành mảng kết hợp `$_POST['qty']` để dòng 19–27 cập nhật đồng loạt tất cả món chỉ với 1 lần bấm nút! `value` hiển thị số lượng hiện tại, `min="1"` giới hạn tối thiểu 1 trên trình duyệt.
- **Dòng 184:** Đóng ô cột 3 `</td>`.
- **Dòng 185:** Ô cột 4: tính và định dạng thành tiền của riêng dòng món đó (`$item['price'] * $item['quantity']`).
- **Dòng 186:** Mở ô cột 5 (Xóa).
- **Dòng 187:** Nút `<button type="submit" name="remove_key" value="...">Xóa</button>`: khi bấm sẽ hiện hộp thoại xác nhận của JavaScript `confirm('Bạn có chắc muốn xóa không?')`. Nếu khách chọn **Cancel** (`false`), `return false` sẽ hủy việc gửi form; nếu chọn **OK** (`true`), form gửi `POST` lên kèm `$_POST['remove_key'] = $key` và nhảy vào nhánh xử lý dòng 11–16.
- **Dòng 188:** Đóng ô cột 5 `</td>`.
- **Dòng 189:** Đóng hàng `</tr>` của món hiện tại.
- **Dòng 190:** Kết thúc vòng lặp `<?php endforeach; ?>`.
- **Dòng 191:** Đóng thân bảng `</tbody>`.
- **Dòng 192:** Đóng bảng `</table>`.
- **Dòng 193:** Khung `<div>` chứa nút cập nhật cách bảng 12px.
- **Dòng 194:** Nút submit `"Cập nhật số lượng"` có `name="update_cart" value="1"`, khi bấm sẽ gửi toàn bộ mảng `qty[...]` vào nhánh xử lý dòng 18–31.
- **Dòng 195:** Đóng thẻ `</div>`.
- **Dòng 196:** Đóng Form 1 `</form>`.
- **Dòng 197:** Nhánh `<?php else: ?>` chạy khi giỏ hàng `$_SESSION['cart']` đang rỗng.
- **Dòng 198:** Mở khung hiển thị giỏ hàng trống `<div class="empty-cart">`.
- **Dòng 199:** In thông báo `"Giỏ hàng của bạn đang trống!"`.
- **Dòng 200:** Liên kết dạng nút dẫn khách quay lại trang thực đơn `thucdon.php`.
- **Dòng 201:** Đóng khung `.empty-cart`.
- **Dòng 202:** Kết thúc khối `<?php endif; ?>` của dòng 162.
- **Dòng 203:** Đóng cột bên trái `<div class="cart-products">`.
- **Dòng 204:** Dòng trống ngăn cách giữa cột trái và cột phải.

---

#### Đoạn 3.7: Cột tổng đơn hàng, Form chọn mã khuyến mãi & Nút mở Popup đặt hàng (Dòng 205–245)
```php
205:             <div class="cart-summary">
206:                 <h2>Tổng đơn hàng</h2>
207:                 <form method="post" action="giohang.php" style="margin-bottom:12px;">
208:                     <label for="voucher_code">Mã khuyến mãi:</label>
209:                     <select id="voucher_code" name="voucher_code" style="width:100%; margin:4px 0; padding:8px;">
210:                         <option value="" <?= $voucher_code === '' ? 'selected' : '' ?>>-- Chọn mã khuyến mãi --</option>
211:                         <option value="DOOF10" <?= $voucher_code === 'DOOF10' ? 'selected' : '' ?>>DOOF10 - Giảm 10% (đơn từ 100.000đ)</option>
212:                         <option value="DOOF20" <?= $voucher_code === 'DOOF20' ? 'selected' : '' ?>>DOOF20 - Giảm 20.000đ (đơn từ 150.000đ)</option>
213:                         <option value="DOOF30" <?= $voucher_code === 'DOOF30' ? 'selected' : '' ?>>DOOF30 - Giảm 30% (đơn từ 250.000đ)</option>
214:                     </select>
215:                     <button type="submit" name="apply_voucher" value="1">Áp dụng mã</button>
216:                     <?php if ($voucher_msg): ?>
217:                         <p style="font-size:13px; color:#555;"><?= htmlspecialchars($voucher_msg) ?></p>
218:                     <?php endif; ?>
219:                 </form>
220: 
221:                 <div class="summary-row">
222:                     <span>Tổng tiền hàng:</span>
223:                     <span><?= number_format($subtotal, 0, ',', '.') ?>đ</span>
224:                 </div>
225:                 <div class="summary-row">
226:                     <span>Giảm giá thành viên:</span>
227:                     <span>-<?= number_format($member_discount, 0, ',', '.') ?>đ</span>
228:                 </div>
229:                 <div class="summary-row">
230:                     <span>Giảm giá voucher:</span>
231:                     <span>-<?= number_format($voucher_discount, 0, ',', '.') ?>đ</span>
232:                 </div>
233:                 <div class="summary-row total">
234:                     <strong>Tổng thanh toán:</strong>
235:                     <strong><?= number_format($total, 0, ',', '.') ?>đ</strong>
236:                 </div>
237: 
238:                 <?php if (!empty($_SESSION['cart'])): ?>
239:                     <button type="button" class="checkout-button" onclick="document.getElementById('popup-dathang').classList.add('active')">Xác nhận đặt hàng</button>
240:                 <?php endif; ?>
241:                 <a href="thucdon.php" class="continue-link">Tiếp tục chọn món</a>
242:             </div>
243:         </div>
244:     </section>
245: </main>
```

**Giải thích từng dòng:**
- **Dòng 205:** Mở cột bên phải `<div class="cart-summary">` chứa khung tóm tắt hóa đơn.
- **Dòng 206:** Tiêu đề `"Tổng đơn hàng"`.
- **Dòng 207:** Mở Form 2 (`method="post" action="giohang.php"`) riêng cho chức năng áp dụng mã khuyến mãi.
- **Dòng 208:** Nhãn `<label>` liên kết tới thẻ `<select id="voucher_code">`.
- **Dòng 209:** Hộp chọn danh sách thả xuống `<select name="voucher_code">` hiển thị sẵn 3 mã voucher chuẩn để khách chọn nhanh không sợ gõ sai chính tả.
- **Dòng 210:** Tùy chọn rỗng (không dùng mã). Toán tử 3 ngôi kiểm tra nếu `$voucher_code === ''` thì in thuộc tính `selected` để giữ trạng thái đang chọn.
- **Dòng 211:** Tùy chọn `DOOF10` (giảm 10%, đơn từ 100.000đ); giữ `selected` nếu mã hiện hành là `'DOOF10'`.
- **Dòng 212:** Tùy chọn `DOOF20` (giảm 20.000đ, đơn từ 150.000đ); giữ `selected` nếu là `'DOOF20'`.
- **Dòng 213:** Tùy chọn `DOOF30` (giảm 30%, đơn từ 250.000đ); giữ `selected` nếu là `'DOOF30'`.
- **Dòng 214:** Đóng thẻ `</select>`.
- **Dòng 215:** Nút submit `"Áp dụng mã"` mang tên `name="apply_voucher"`, khi bấm gửi POST về nhánh dòng 34–36.
- **Dòng 216:** Kiểm tra nếu có thông báo áp mã `$voucher_msg` (thành công hoặc chưa đủ điều kiện).
- **Dòng 217:** In dòng thông báo `$voucher_msg` bằng chữ nhỏ màu xám, lọc XSS bằng `htmlspecialchars()`.
- **Dòng 218:** Đóng khối `<?php endif; ?>`.
- **Dòng 219:** Đóng Form 2 `</form>`.
- **Dòng 220:** Dòng trống ngăn cách.
- **Dòng 221:** Mở dòng hiển thị tổng tiền hàng `<div class="summary-row">`.
- **Dòng 222:** Nhãn `"Tổng tiền hàng:"`.
- **Dòng 223:** Giá trị `$subtotal` định dạng tiền Việt (`0` thập phân, dấu chấm ngăn nghìn).
- **Dòng 224:** Đóng dòng `.summary-row`.
- **Dòng 225:** Mở dòng hiển thị giảm giá thành viên.
- **Dòng 226:** Nhãn `"Giảm giá thành viên:"`.
- **Dòng 227:** In dấu trừ `-` kèm số tiền `$member_discount` (5%/10%/15% tùy hạng Bạc/Vàng/Kim Cương).
- **Dòng 228:** Đóng dòng `.summary-row`.
- **Dòng 229:** Mở dòng hiển thị giảm giá voucher.
- **Dòng 230:** Nhãn `"Giảm giá voucher:"`.
- **Dòng 231:** In dấu trừ `-` kèm số tiền `$voucher_discount`.
- **Dòng 232:** Đóng dòng `.summary-row`.
- **Dòng 233:** Mở dòng tổng thanh toán cuối cùng `<div class="summary-row total">`.
- **Dòng 234:** Nhãn in đậm `"Tổng thanh toán:"`.
- **Dòng 235:** Số tiền phải trả `$total` in đậm, định dạng tiền Việt.
- **Dòng 236:** Đóng dòng tổng thanh toán.
- **Dòng 237:** Dòng trống ngăn cách.
- **Dòng 238:** Chỉ hiển thị nút `"Xác nhận đặt hàng"` khi trong giỏ có ít nhất 1 món (`!empty($_SESSION['cart'])`).
- **Dòng 239:** Nút `<button type="button">` (không submit form mà chỉ chạy JavaScript): khi bấm sẽ tìm phần tử có `id="popup-dathang"` (ở dòng 247) và thêm class CSS `'active'` (`classList.add('active')`) làm hộp thoại đặt hàng hiện nổi lên giữa màn hình.
- **Dòng 240:** Đóng khối `<?php endif; ?>`.
- **Dòng 241:** Link `"Tiếp tục chọn món"` dẫn về `thucdon.php`.
- **Dòng 242:** Đóng cột phải `<div class="cart-summary">`.
- **Dòng 243:** Đóng khung 2 cột `<div class="cart-container">`.
- **Dòng 244:** Đóng `<section class="cart-section">`.
- **Dòng 245:** Đóng thẻ `<main>`.

#### Đoạn 3.8: Mở Popup đặt hàng & Các trường nhập thông tin giao hàng (Dòng 246–286)
```php
246: 
247: <div class="popup-overlay <?= $open_popup ? 'active' : '' ?>" id="popup-dathang">
248:     <div class="popup-container">
249:         <div class="popup-header">
250:             <div>
251:                 <h2>Thông tin giao hàng & đặt món</h2>
252:                 <p>Vui lòng cung cấp thông tin để hoàn tất đơn hàng</p>
253:             </div>
254:             <button type="button" class="popup-close" onclick="document.getElementById('popup-dathang').classList.remove('active')">×</button>
255:         </div>
256: 
257:         <form method="post" action="giohang.php" class="popup-content">
258:             <div class="form-group">
259:                 <label for="hoten">Họ và tên người nhận<span>*</span></label>
260:                 <input type="text" id="hoten" name="hoten" value="<?= htmlspecialchars($data['hoten']) ?>" placeholder="Nhập họ tên">
261:                 <?php if (!empty($errors['hoten'])): ?>
262:                     <span style="color:red"><?= htmlspecialchars($errors['hoten']) ?></span>
263:                 <?php endif; ?>
264:             </div>
265: 
266:             <div class="form-group">
267:                 <label for="sdt">Số điện thoại liên hệ<span>*</span></label>
268:                 <input type="tel" id="sdt" name="sdt" value="<?= htmlspecialchars($data['sdt']) ?>" placeholder="Nhập số điện thoại">
269:                 <?php if (!empty($errors['sdt'])): ?>
270:                     <span style="color:red"><?= htmlspecialchars($errors['sdt']) ?></span>
271:                 <?php endif; ?>
272:             </div>
273: 
274:             <div class="form-group">
275:                 <label for="diachi">Địa chỉ giao hàng chi tiết<span>*</span></label>
276:                 <input type="text" id="diachi" name="diachi" value="<?= htmlspecialchars($data['diachi']) ?>" placeholder="Nhập địa chỉ">
277:                 <?php if (!empty($errors['diachi'])): ?>
278:                     <span style="color:red"><?= htmlspecialchars($errors['diachi']) ?></span>
279:                 <?php endif; ?>
280:             </div>
281: 
282:             <div class="form-group">
283:                 <label for="ghichu">Ghi chú cho tài xế (tùy chọn)</label>
284:                 <input type="text" id="ghichu" name="ghichu" value="<?= htmlspecialchars($data['ghichu']) ?>" placeholder="Nhập ghi chú nếu có">
285:             </div>
286: 
```

**Giải thích từng dòng:**
- **Dòng 246:** Dòng trống ngăn cách giữa nội dung trang `<main>` và lớp phủ cửa sổ nổi (Modal / Popup).
- **Dòng 247:** Lớp phủ nền mờ toàn màn hình `<div class="popup-overlay ... " id="popup-dathang">`. Trong `style.css`, mặc định `.popup-overlay` ẩn (`display: none`) và chỉ hiện khi có thêm class `active` (`.popup-overlay.active`). Ở đây PHP nhúng `<?= $open_popup ? 'active' : '' ?>` để tự động mở lại popup nếu lần gửi trước có lỗi validate!
- **Dòng 248:** Hộp thoại trắng ở chính giữa màn hình `<div class="popup-container">`.
- **Dòng 249:** Phần tiêu đề trên cùng của popup `<div class="popup-header">`.
- **Dòng 250:** Thẻ `<div>` gom tiêu đề và mô tả bên trái header.
- **Dòng 251:** Tiêu đề popup `"Thông tin giao hàng & đặt món"`.
- **Dòng 252:** Mô tả phụ hướng dẫn khách điền thông tin.
- **Dòng 253:** Đóng thẻ `</div>` bọc tiêu đề.
- **Dòng 254:** Nút dấu nhân `×` đóng popup: dùng JS inline `document.getElementById('popup-dathang').classList.remove('active')` để gỡ class `active`, làm popup ẩn đi ngay lập tức mà không cần tải lại trang.
- **Dòng 255:** Đóng thẻ `</div>` của `.popup-header`.
- **Dòng 256:** Dòng trống ngăn cách.
- **Dòng 257:** Mở Form 3 (`method="post" action="giohang.php" class="popup-content"`) gửi toàn bộ thông tin đặt hàng lên nhánh xử lý dòng 89–140.
- **Dòng 258:** Nhóm trường nhập 1 (`form-group`) cho Họ tên.
- **Dòng 259:** Nhãn `"Họ và tên người nhận"` kèm dấu hoa thị `*` đánh dấu bắt buộc.
- **Dòng 260:** Ô nhập văn bản `name="hoten"`, thuộc tính `value` in ra `$data['hoten']` (đã điền sẵn tên user nếu đăng nhập, hoặc giữ lại giá trị khách vừa gõ nếu form bị lỗi) qua `htmlspecialchars()`.
- **Dòng 261:** Kiểm tra nếu có lỗi thiếu họ tên trong `$errors['hoten']`.
- **Dòng 262:** In thông báo lỗi màu đỏ ngay dưới ô nhập.
- **Dòng 263:** Đóng khối `<?php endif; ?>`.
- **Dòng 264:** Đóng `.form-group` của Họ tên.
- **Dòng 265:** Dòng trống ngăn cách.
- **Dòng 266:** Nhóm trường nhập 2 cho Số điện thoại.
- **Dòng 267:** Nhãn `"Số điện thoại liên hệ*"`.
- **Dòng 268:** Ô nhập `type="tel" name="sdt"` (hiển thị bàn phím số trên điện thoại), giữ giá trị `$data['sdt']` an toàn qua `htmlspecialchars()`.
- **Dòng 269:** Kiểm tra nếu có lỗi thiếu SĐT trong `$errors['sdt']`.
- **Dòng 270:** In thông báo lỗi màu đỏ.
- **Dòng 271:** Đóng khối `<?php endif; ?>`.
- **Dòng 272:** Đóng `.form-group` của SĐT.
- **Dòng 273:** Dòng trống ngăn cách.
- **Dòng 274:** Nhóm trường nhập 3 cho Địa chỉ giao hàng.
- **Dòng 275:** Nhãn `"Địa chỉ giao hàng chi tiết*"`.
- **Dòng 276:** Ô nhập `type="text" name="diachi"`, giữ lại giá trị `$data['diachi']`.
- **Dòng 277:** Kiểm tra nếu có lỗi thiếu địa chỉ trong `$errors['diachi']`.
- **Dòng 278:** In thông báo lỗi màu đỏ.
- **Dòng 279:** Đóng khối `<?php endif; ?>`.
- **Dòng 280:** Đóng `.form-group` của Địa chỉ.
- **Dòng 281:** Dòng trống ngăn cách.
- **Dòng 282:** Nhóm trường nhập 4 cho Ghi chú (không bắt buộc nên không có kiểm tra lỗi).
- **Dòng 283:** Nhãn `"Ghi chú cho tài xế (tùy chọn)"`.
- **Dòng 284:** Ô nhập `type="text" name="ghichu"`, giữ lại giá trị `$data['ghichu']`.
- **Dòng 285:** Đóng `.form-group` của Ghi chú.
- **Dòng 286:** Dòng trống ngăn cách.

---

#### Đoạn 3.9: Chọn phương thức thanh toán COD / QR & Khung ảnh QR động theo JS (Dòng 287–310)
```php
287:             <div class="form-group">
288:                 <label>Phương thức thanh toán</label>
289:                 <div class="payment-method">
290:                     <label class="payment-option">
291:                         <input type="radio" name="thanhtoan" value="COD" <?= $data['thanhtoan'] === 'COD' ? 'checked' : '' ?> onchange="document.getElementById('qr-order-box').style.display='none'">
292:                         <div>
293:                             <strong>Tiền mặt khi nhận</strong>
294:                             <p>COD - Thanh toán khi nhận hàng</p>
295:                         </div>
296:                     </label>
297:                     <label class="payment-option">
298:                         <input type="radio" name="thanhtoan" value="QR" <?= $data['thanhtoan'] === 'QR' ? 'checked' : '' ?> onchange="document.getElementById('qr-order-box').style.display='block'">
299:                         <div>
300:                             <strong>Chuyển khoản QR</strong>
301:                             <p>Thanh toán qua mã ngân hàng</p>
302:                         </div>
303:                     </label>
304:                 </div>
305:                 <div id="qr-order-box" style="display:<?= $data['thanhtoan'] === 'QR' ? 'block' : 'none' ?>; text-align:center; margin-top:12px;">
306:                     <p style="margin:0 0 8px; font-weight:600;">Quét mã QR để thanh toán:</p>
307:                     <img src="anh html/images/qr-thanhtoan.jpg" alt="Mã QR thanh toán" style="max-width:260px; border-radius:8px; border:1px solid #ddd;">
308:                 </div>
309:             </div>
310: 
```

**Giải thích từng dòng:**
- **Dòng 287:** Nhóm trường nhập 5 cho Phương thức thanh toán.
- **Dòng 288:** Nhãn `"Phương thức thanh toán"`.
- **Dòng 289:** Khung bao 2 lựa chọn thanh toán `<div class="payment-method">`.
- **Dòng 290:** Nhãn bọc lựa chọn 1 (`<label class="payment-option">`) giúp khách bấm vào bất cứ đâu trong ô cũng tự tick nút radio.
- **Dòng 291:** Nút radio 1 (`name="thanhtoan" value="COD"`):
  - Phần PHP: nếu `$data['thanhtoan'] === 'COD'` thì in `checked` (mặc định được chọn sẵn).
  - Phần JS `onchange`: khi khách bấm chuyển về COD, lập tức ẩn khung mã QR bằng `document.getElementById('qr-order-box').style.display='none'`.
- **Dòng 292:** Thẻ `<div>` bọc tiêu đề và mô tả của lựa chọn COD.
- **Dòng 293:** Tiêu đề in đậm `"Tiền mặt khi nhận"`.
- **Dòng 294:** Mô tả `"COD - Thanh toán khi nhận hàng"`.
- **Dòng 295:** Đóng thẻ `</div>`.
- **Dòng 296:** Đóng thẻ `</label>` của lựa chọn COD.
- **Dòng 297:** Nhãn bọc lựa chọn 2 (`QR`).
- **Dòng 298:** Nút radio 2 (`name="thanhtoan" value="QR"`):
  - Phần PHP: giữ trạng thái `checked` nếu lần submit trước khách chọn `'QR'` nhưng bị báo lỗi thiếu địa chỉ/SĐT.
  - Phần JS `onchange`: khi khách chọn chuyển khoản QR, lập tức đổi `display='block'` để hiện khung mã QR (`#qr-order-box`) ngay trong popup!
- **Dòng 299:** Thẻ `<div>` bọc nội dung lựa chọn QR.
- **Dòng 300:** Tiêu đề in đậm `"Chuyển khoản QR"`.
- **Dòng 301:** Mô tả `"Thanh toán qua mã ngân hàng"`.
- **Dòng 302:** Đóng thẻ `</div>`.
- **Dòng 303:** Đóng thẻ `</label>` của lựa chọn QR.
- **Dòng 304:** Đóng khung `.payment-method`.
- **Dòng 305:** Khung chứa ảnh mã QR `<div id="qr-order-box">`. Trạng thái ẩn/hiện ban đầu được PHP đồng bộ theo `$data['thanhtoan'] === 'QR' ? 'block' : 'none'` (nên nếu khách chọn QR mà quên nhập địa chỉ, lúc popup tự mở lại thì ảnh QR vẫn hiển thị sẵn chứ không bị ẩn mất!).
- **Dòng 306:** Dòng hướng dẫn in đậm `"Quét mã QR để thanh toán:"`.
- **Dòng 307:** Thẻ `<img>` hiển thị tệp ảnh mã QR tĩnh `anh html/images/qr-thanhtoan.jpg`, giới hạn chiều rộng tối đa `260px`, bo góc `8px` và viền xám nhạt.
- **Dòng 308:** Đóng khung `#qr-order-box`.
- **Dòng 309:** Đóng `.form-group` của Phương thức thanh toán.
- **Dòng 310:** Dòng trống ngăn cách.

---

#### Đoạn 3.10: Tóm tắt đơn trong Popup, Nút xác nhận & Đẩy HTML vào `layouts/main.php` (Dòng 311–340)
```php
311:             <div class="order-summary">
312:                 <div class="summary-heading">
313:                     <strong>Tóm tắt đơn hàng</strong>
314:                 </div>
315:                 <div class="summary-item">
316:                     <?php foreach ($_SESSION['cart'] as $item): ?>
317:                         <p><?= htmlspecialchars($item['food_name']) ?> (<?= htmlspecialchars($item['food_option']) ?>) x <?= $item['quantity'] ?></p>
318:                     <?php endforeach; ?>
319:                 </div>
320:                 <div class="summary-total">
321:                     <strong>Tổng thanh toán:</strong>
322:                     <strong><?= number_format($total, 0, ',', '.') ?>đ</strong>
323:                 </div>
324:             </div>
325: 
326:             <?php if (!empty($errors['cart'])): ?>
327:                 <p style="color:red"><?= htmlspecialchars($errors['cart']) ?></p>
328:             <?php endif; ?>
329: 
330:             <div class="popup-actions">
331:                 <button type="button" class="btn-back" onclick="document.getElementById('popup-dathang').classList.remove('active')">Quay lại</button>
332:                 <button type="submit" name="place_order" value="1" class="btn-confirm">Xác nhận đặt hàng</button>
333:             </div>
334:         </form>
335:     </div>
336: </div>
337: <?php
338: $content = ob_get_clean();
339: include 'layouts/main.php';
340: ?>
```

**Giải thích từng dòng:**
- **Dòng 311:** Mở khối tóm tắt lại đơn hàng ngay bên trong popup (`<div class="order-summary">`) để khách đối chiếu lần cuối trước khi chốt đơn.
- **Dòng 312:** Khung tiêu đề tóm tắt `.summary-heading`.
- **Dòng 313:** Chữ in đậm `"Tóm tắt đơn hàng"`.
- **Dòng 314:** Đóng `.summary-heading`.
- **Dòng 315:** Khung liệt kê các món `.summary-item`.
- **Dòng 316:** Lặp `foreach` qua từng món trong `$_SESSION['cart']`.
- **Dòng 317:** In 1 dòng ngắn gọn dạng: `Tên món (Tùy chọn) x Số lượng`, đã lọc XSS cho tên món và tùy chọn.
- **Dòng 318:** Kết thúc vòng lặp `<?php endforeach; ?>`.
- **Dòng 319:** Đóng `.summary-item`.
- **Dòng 320:** Khung hiển thị tổng tiền cuối `.summary-total`.
- **Dòng 321:** Nhãn in đậm `"Tổng thanh toán:"`.
- **Dòng 322:** In số tiền `$total` sau khi đã trừ mọi khuyến mãi/thành viên.
- **Dòng 323:** Đóng `.summary-total`.
- **Dòng 324:** Đóng `.order-summary`.
- **Dòng 325:** Dòng trống ngăn cách.
- **Dòng 326:** Kiểm tra nếu có lỗi chung của đơn hàng trong `$errors['cart']` (giỏ trống hoặc lỗi DB khi lưu).
- **Dòng 327:** In thông báo lỗi màu đỏ.
- **Dòng 328:** Kết thúc khối `<?php endif; ?>`.
- **Dòng 329:** Dòng trống ngăn cách.
- **Dòng 330:** Khung chứa 2 nút hành động ở chân popup `<div class="popup-actions">`.
- **Dòng 331:** Nút `"Quay lại"` (`type="button"`): dùng JS gỡ class `active` khỏi `#popup-dathang` để đóng hộp thoại, quay về chỉnh sửa giỏ hàng.
- **Dòng 332:** Nút `"Xác nhận đặt hàng"` (`type="submit" name="place_order" value="1"`): gửi Form 3 bằng phương thức `POST` lên nhánh dòng 89–140 để tạo đơn hàng trong MySQL.
- **Dòng 333:** Đóng `.popup-actions`.
- **Dòng 334:** Đóng Form 3 `</form>`.
- **Dòng 335:** Đóng `.popup-container`.
- **Dòng 336:** Đóng lớp phủ `.popup-overlay`.
- **Dòng 337:** Mở khối PHP cuối trang.
- **Dòng 338:** Gọi `$content = ob_get_clean();` để lấy toàn bộ HTML từ dòng 144 đến 336 gán vào biến `$content`, đồng thời dọn sạch bộ đệm đầu ra.
- **Dòng 339:** Nhúng `layouts/main.php` — tệp layout chung sẽ vẽ thẻ `<html>`, `<head>`, `<header>` (với số lượng giỏ hàng `$cart_count` đã cập nhật), in `<?php echo $content; ?>` vào giữa, rồi vẽ `<footer>`.
- **Dòng 340:** Thẻ đóng PHP `?>`.

---

### TỆP 4/5: `index.php` (Toàn bộ dòng 1–103)

> **Vai trò của tệp:** Là **Trang chủ** mặc định khi người dùng truy cập website Doof Food (`http://localhost/.../`). Trang gồm 4 khu vực: Hero banner (dẫn sang thực đơn), Về chúng tôi, **Tiện ích tra cứu đơn hàng theo mã đơn** (nhận `GET order_code` và truy vấn 2 bảng `tb_orders` + `tb_order_items`), và Giới thiệu dịch vụ đặt tiệc (dẫn sang `dattiec.php`).

#### Đoạn 4.1: Xử lý tra cứu đơn hàng qua phương thức GET (Dòng 1–22)
```php
1: <?php
2: require_once 'includes/auth.php';
3: require_once 'includes/orders.php';
4: 
5: $page_title = 'Website đặt đồ ăn - Doof Food';
6: $order_code = trim($_GET['order_code'] ?? '');
7: $found_order = array();
8: $order_items = array();
9: $order_error = '';
10: 
11: if ($order_code !== '') {
12:     $found_order = get_order_by_code($order_code);
13:     if (!empty($found_order)) {
14:         $order_items = get_order_items($found_order['order_id']);
15:     } else {
16:         $order_error = 'Không tìm thấy đơn hàng với mã: ' . $order_code;
17:     }
18:     disconnect_db();
19: }
20: 
21: ob_start();
22: ?>
```

**Giải thích từng dòng:**
- **Dòng 1:** Thẻ mở PHP.
- **Dòng 2:** Nạp `includes/auth.php` để khởi động phiên làm việc `session_start()` (giúp `layouts/main.php` hiển thị đúng tên người dùng đang đăng nhập và số lượng giỏ hàng).
- **Dòng 3:** Nạp `includes/orders.php` để sử dụng 2 hàm tra cứu `get_order_by_code()` và `get_order_items()`.
- **Dòng 4:** Dòng trống ngăn cách.
- **Dòng 5:** Đặt tiêu đề trang chủ `$page_title = 'Website đặt đồ ăn - Doof Food';`.
- **Dòng 6:** Đọc tham số `order_code` từ thanh địa chỉ URL (`$_GET['order_code']`), nếu không có thì mặc định chuỗi rỗng `''` (nhờ toán tử `??`), và dùng `trim()` cắt khoảng trắng thừa ở 2 đầu (tránh khách copy mã đơn bị dính dấu cách).
- **Dòng 7:** Khởi tạo mảng rỗng `$found_order` để chứa thông tin đơn hàng tìm được (nếu có).
- **Dòng 8:** Khởi tạo mảng rỗng `$order_items` để chứa danh sách các món ăn thuộc đơn hàng tìm được.
- **Dòng 9:** Khởi tạo chuỗi rỗng `$order_error` để chứa thông báo nếu mã đơn không tồn tại.
- **Dòng 10:** Dòng trống ngăn cách.
- **Dòng 11:** Kiểm tra nếu khách có nhập mã đơn (hoặc đi từ đường link `index.php?order_code=DH...` ở trang `giohang.php` sang) tức `$order_code !== ''`:
- **Dòng 12:** Gọi `get_order_by_code($order_code)` truy vấn bảng `tb_orders` tìm đơn hàng khớp mã.
- **Dòng 13:** Nếu tìm thấy đơn hàng (`!empty($found_order)`):
- **Dòng 14:** Lấy khóa chính `$found_order['order_id']` rồi gọi `get_order_items(...)` truy vấn bảng `tb_order_items` lấy toàn bộ các món có trong đơn đó.
- **Dòng 15:** Ngược lại (không có bản ghi nào khớp mã đơn):
- **Dòng 16:** Gán thông báo lỗi `'Không tìm thấy đơn hàng với mã: ' . $order_code` vào `$order_error`.
- **Dòng 17:** Đóng khối `if/else`.
- **Dòng 18:** Gọi `disconnect_db();` đóng kết nối MySQL ngay sau khi tra cứu xong.
- **Dòng 19:** Đóng khối `if ($order_code !== '')`.
- **Dòng 20:** Dòng trống ngăn cách.
- **Dòng 21:** Gọi `ob_start();` bắt đầu gom HTML phần nội dung trang chủ vào bộ đệm.
- **Dòng 22:** Đóng khối PHP `?>`.

---

#### Đoạn 4.2: Khu vực Hero Banner, Về chúng tôi & Form tra cứu đơn hàng (Dòng 23–65)
```php
23: <section class="hero">
24:     <div class="hero-image">
25:         <img src="anh html/images/Gemini_Generated_Image_1afz5p1afz5p1afz.png" alt="Các món ăn hấp dẫn và đặc sản Hải Phòng">
26:     </div>
27:     <div class="hero-content">
28:         <h1>Ngon mỗi ngày, vui mỗi bữa</h1>
29:         <p>
30:             Khám phá nét đặc sắc của ẩm thực Hải Phòng với những món ăn hấp dẫn và hương vị khó quên.
31:             Cùng Doof Food tìm hiểu và lựa chọn món ăn yêu thích!
32:         </p>
33:         <a href="thucdon.php" class="btn-order">Khám phá thực đơn</a>
34:     </div>
35: </section>
36: 
37: <section class="about-us">
38:     <h2>Về chúng tôi</h2>
39:     <p>
40:         Doof Food là website giới thiệu và đặt món ăn, mang đến cho khách hàng cơ hội khám phá những
41:         món ăn đặc trưng và đặc sản nổi tiếng của Hải Phòng.
42:     </p>
43:     <p>
44:         Chúng tôi mong muốn giúp khách hàng dễ dàng tìm hiểu các món ăn, lựa chọn món yêu thích và
45:         trải nghiệm nét đặc sắc trong văn hóa ẩm thực địa phương.
46:     </p>
47: </section>
48: <hr>
49: 
50: <section class="order-service">
51:     <h2>Tiện ích đơn hàng & Dịch vụ nâng cao</h2>
52: 
53:     <div class="order-tracking">
54:         <h3>Theo dõi đơn hàng</h3>
55:         <p>Kiểm tra trạng thái đơn hàng và tình trạng giao hàng bằng cách nhập mã đơn hàng của bạn.</p>
56:         <form method="get" action="index.php">
57:             <label for="order-code">Mã đơn hàng</label>
58:             <input type="text" id="order-code" name="order_code" placeholder="Nhập mã đơn hàng" value="<?= htmlspecialchars($order_code) ?>">
59:             <button type="submit">Tra cứu đơn hàng</button>
60:         </form>
61: 
62:         <?php if ($order_error): ?>
63:             <p style="color:red; margin-top:10px;"><?= htmlspecialchars($order_error) ?></p>
64:         <?php endif; ?>
65: 
```

**Giải thích từng dòng:**
- **Dòng 23:** Mở khu vực ảnh bìa giới thiệu lớn đầu trang `<section class="hero">`.
- **Dòng 24:** Khung chứa ảnh minh họa `.hero-image`.
- **Dòng 25:** Thẻ `<img>` hiển thị ảnh tổng hợp các món đặc sản Hải Phòng cùng thuộc tính `alt` hỗ trợ trình đọc màn hình/SEO.
- **Dòng 26:** Đóng `.hero-image`.
- **Dòng 27:** Khung chữ quảng bá `.hero-content`.
- **Dòng 28:** Khẩu hiệu chính `<h1>`: `"Ngon mỗi ngày, vui mỗi bữa"`.
- **Dòng 29:** Mở đoạn văn giới thiệu `<p>`.
- **Dòng 30:** Nội dung giới thiệu ẩm thực Hải Phòng (dòng 1).
- **Dòng 31:** Nội dung kêu gọi khách lựa chọn món yêu thích (dòng 2).
- **Dòng 32:** Đóng đoạn văn `</p>`.
- **Dòng 33:** Nút kêu gọi hành động (CTA) `<a href="thucdon.php" class="btn-order">` dẫn khách sang trang thực đơn của Hoàng Dũng.
- **Dòng 34:** Đóng `.hero-content`.
- **Dòng 35:** Đóng `<section class="hero">`.
- **Dòng 36:** Dòng trống ngăn cách.
- **Dòng 37:** Mở khu vực giới thiệu thương hiệu `<section class="about-us">`.
- **Dòng 38:** Tiêu đề `"Về chúng tôi"`.
- **Dòng 39:** Mở đoạn văn giới thiệu 1 `<p>`.
- **Dòng 40:** Mô tả Doof Food là website giới thiệu và đặt món ăn đặc sản Hải Phòng (dòng 1).
- **Dòng 41:** Tiếp tục câu giới thiệu (dòng 2).
- **Dòng 42:** Đóng đoạn văn 1 `</p>`.
- **Dòng 43:** Mở đoạn văn giới thiệu 2 `<p>`.
- **Dòng 44:** Mô tả mục tiêu giúp khách dễ tìm hiểu và lựa chọn món (dòng 1).
- **Dòng 45:** Tiếp tục mô tả trải nghiệm văn hóa ẩm thực (dòng 2).
- **Dòng 46:** Đóng đoạn văn 2 `</p>`.
- **Dòng 47:** Đóng `<section class="about-us">`.
- **Dòng 48:** Đường kẻ ngang `<hr>` ngăn cách phần giới thiệu với phần tiện ích đơn hàng.
- **Dòng 49:** Dòng trống ngăn cách.
- **Dòng 50:** Mở khu vực tiện ích `<section class="order-service">`.
- **Dòng 51:** Tiêu đề `"Tiện ích đơn hàng & Dịch vụ nâng cao"`.
- **Dòng 52:** Dòng trống ngăn cách.
- **Dòng 53:** Mở khối tra cứu đơn hàng `<div class="order-tracking">`.
- **Dòng 54:** Tiêu đề nhỏ `"Theo dõi đơn hàng"`.
- **Dòng 55:** Dòng hướng dẫn khách nhập mã đơn hàng để kiểm tra trạng thái.
- **Dòng 56:** Mở form tra cứu dùng **`method="get"`** gửi tới `index.php`. Dùng `GET` (thay vì `POST`) vì đây là thao tác chỉ đọc dữ liệu, không làm thay đổi CSDL; đồng thời tham số `order_code` hiển thị trên URL (`index.php?order_code=...`) giúp người dùng dễ copy chia sẻ hoặc đi trực tiếp từ link xác nhận đặt hàng bên `giohang.php`.
- **Dòng 57:** Nhãn `"Mã đơn hàng"` gắn với ô nhập `id="order-code"`.
- **Dòng 58:** Ô nhập `name="order_code"`, hiển thị lại giá trị `$order_code` khách vừa tra (lọc XSS bằng `htmlspecialchars()`).
- **Dòng 59:** Nút submit `"Tra cứu đơn hàng"`.
- **Dòng 60:** Đóng thẻ `</form>`.
- **Dòng 61:** Dòng trống ngăn cách.
- **Dòng 62:** Kiểm tra nếu có lỗi không tìm thấy đơn (`$order_error` khác rỗng).
- **Dòng 63:** In thông báo lỗi màu đỏ, bắt buộc bọc `htmlspecialchars($order_error)` vì bên trong `$order_error` có nối chuỗi `$order_code` do người dùng gõ từ URL — nếu thiếu `htmlspecialchars` thì sẽ bị lỗ hổng **Reflected XSS** ngay lập tức!
- **Dòng 64:** Đóng khối `<?php endif; ?>`.
- **Dòng 65:** Dòng trống ngăn cách.

---

#### Đoạn 4.3: Hiển thị kết quả tra cứu đơn hàng, Mục giới thiệu đặt tiệc & Nhúng Layout (Dòng 66–103)
```php
66:         <?php if (!empty($found_order)): ?>
67:             <div style="margin-top:15px; padding:12px; background:#fff; border:1px solid #ddd; border-radius:8px;">
68:                 <p><strong>Mã đơn:</strong> <?= htmlspecialchars($found_order['order_code']) ?></p>
69:                 <p><strong>Người nhận:</strong> <?= htmlspecialchars($found_order['customer_name']) ?> - <?= htmlspecialchars($found_order['customer_phone']) ?></p>
70:                 <p><strong>Địa chỉ:</strong> <?= htmlspecialchars($found_order['customer_address']) ?></p>
71:                 <p><strong>Thanh toán:</strong> <?= htmlspecialchars($found_order['payment_method']) ?></p>
72:                 <p><strong>Trạng thái:</strong> <span style="color:green; font-weight:bold;"><?= htmlspecialchars($found_order['order_status']) ?></span></p>
73:                 <p><strong>Tổng tiền:</strong> <?= number_format($found_order['total_amount'], 0, ',', '.') ?>đ</p>
74:                 <?php if (!empty($order_items)): ?>
75:                     <ul>
76:                         <?php foreach ($order_items as $item): ?>
77:                             <li>
78:                                 <?= htmlspecialchars($item['food_name']) ?>
79:                                 (<?= htmlspecialchars($item['food_option']) ?>)
80:                                 x <?= $item['quantity'] ?>
81:                                 - <?= number_format($item['price'] * $item['quantity'], 0, ',', '.') ?>đ
82:                             </li>
83:                         <?php endforeach; ?>
84:                     </ul>
85:                 <?php endif; ?>
86:             </div>
87:         <?php endif; ?>
88:     </div>
89: 
90:     <div class="catering-service">
91:         <h3>Dịch vụ đặt tiệc & Suất ăn văn phòng</h3>
92:         <img width="700px" src="anh html/images/Vietnamese Office Catering Feast.png" alt="Dịch vụ đặt tiệc và suất ăn văn phòng">
93:         <p>
94:             Cung cấp dịch vụ đặt món số lượng lớn cho tiệc gia đình, sinh nhật, sự kiện và các bữa ăn văn phòng.
95:             Khách hàng có thể yêu cầu báo giá theo số lượng suất ăn và nhu cầu phục vụ.
96:         </p>
97:         <a href="dattiec.php" class="btn-catering">Yêu cầu đặt tiệc</a>
98:     </div>
99: </section>
100: <?php
101: $content = ob_get_clean();
102: include 'layouts/main.php';
103: ?>
```

**Giải thích từng dòng:**
- **Dòng 66:** Kiểm tra nếu đã tìm thấy đơn hàng trong CSDL (`!empty($found_order)`).
- **Dòng 67:** Khung thẻ trắng có viền bo góc hiển thị chi tiết đơn hàng.
- **Dòng 68:** In mã đơn hàng `$found_order['order_code']` qua `htmlspecialchars()`.
- **Dòng 69:** In tên người nhận và số điện thoại (`customer_name` - `customer_phone`), đều lọc XSS.
- **Dòng 70:** In địa chỉ giao hàng `customer_address`.
- **Dòng 71:** In phương thức thanh toán (`COD` hoặc `QR`).
- **Dòng 72:** In trạng thái đơn hàng `order_status` (mặc định `'Đang chuẩn bị'`) nổi bật bằng chữ xanh lá in đậm.
- **Dòng 73:** In tổng tiền đã thanh toán (`total_amount`) định dạng kiểu Việt Nam (`number_format(..., 0, ',', '.')` + `đ`).
- **Dòng 74:** Kiểm tra nếu danh sách chi tiết món ăn `$order_items` không rỗng.
- **Dòng 75:** Mở danh sách gạch đầu dòng `<ul>`.
- **Dòng 76:** Vòng lặp `foreach` duyệt qua từng dòng món `$item` lấy từ bảng `tb_order_items`.
- **Dòng 77:** Mở thẻ mục danh sách `<li>`.
- **Dòng 78:** In tên món ăn `food_name` (bản chụp tại thời điểm đặt).
- **Dòng 79:** In tùy chọn món `food_option` nằm trong cặp ngoặc đơn `(...)`.
- **Dòng 80:** In chữ `x` kèm số lượng `quantity`.
- **Dòng 81:** In dấu `-` kèm thành tiền từng món (`$item['price'] * $item['quantity']`) đã định dạng tiền Việt.
- **Dòng 82:** Đóng thẻ `</li>`.
- **Dòng 83:** Kết thúc vòng lặp `<?php endforeach; ?>`.
- **Dòng 84:** Đóng danh sách `</ul>`.
- **Dòng 85:** Kết thúc khối `<?php endif; ?>` kiểm tra `$order_items`.
- **Dòng 86:** Đóng khung trắng kết quả tra cứu `</div>`.
- **Dòng 87:** Kết thúc khối `<?php endif; ?>` kiểm tra `$found_order`.
- **Dòng 88:** Đóng khối `<div class="order-tracking">`.
- **Dòng 89:** Dòng trống ngăn cách.
- **Dòng 90:** Mở khối giới thiệu dịch vụ đặt tiệc `<div class="catering-service">`.
- **Dòng 91:** Tiêu đề `"Dịch vụ đặt tiệc & Suất ăn văn phòng"`.
- **Dòng 92:** Hiển thị ảnh minh họa mâm tiệc văn phòng (`width="700px"`).
- **Dòng 93:** Mở đoạn văn mô tả `<p>`.
- **Dòng 94:** Mô tả dịch vụ đặt số lượng lớn cho tiệc gia đình, sinh nhật, sự kiện, văn phòng.
- **Dòng 95:** Mô tả khả năng yêu cầu báo giá theo số lượng suất ăn.
- **Dòng 96:** Đóng đoạn văn `</p>`.
- **Dòng 97:** Nút liên kết `<a href="dattiec.php" class="btn-catering">` chuyển khách sang trang đặt tiệc `dattiec.php` (cũng do QA phụ trách).
- **Dòng 98:** Đóng `<div class="catering-service">`.
- **Dòng 99:** Đóng `<section class="order-service">`.
- **Dòng 100:** Mở khối PHP cuối file.
- **Dòng 101:** Thu toàn bộ HTML trang chủ từ bộ đệm vào biến `$content` bằng `ob_get_clean()`.
- **Dòng 102:** Nhúng `layouts/main.php` để ghép đầu trang và chân trang dùng chung.
- **Dòng 103:** Thẻ đóng PHP `?>`.

---

### TỆP 5/5: `dattiec.php` (Toàn bộ dòng 1–114)

> **Vai trò của tệp:** Cung cấp biểu mẫu cho khách hàng gửi yêu cầu **đặt tiệc gia đình, sinh nhật, sự kiện hoặc suất ăn văn phòng** số lượng lớn. Tự động điền sẵn họ tên và số điện thoại nếu khách đã đăng nhập, kiểm tra 4 trường bắt buộc phía máy chủ, rồi lưu vào bảng `tb_catering` thông qua hàm `add_catering()`.

#### Đoạn 5.1: Khởi tạo dữ liệu, Validate biểu mẫu POST & Gọi lưu vào `tb_catering` (Dòng 1–52)
```php
1: <?php
2: require_once 'includes/auth.php';
3: require_once 'includes/orders.php';
4: 
5: $page_title = 'Trang đặt tiệc - Doof Food';
6: $errors = array();
7: $message = '';
8: $data = array(
9:     'fullname' => isset($_SESSION['user']) ? $_SESSION['user']['fullname'] : '',
10:     'phone' => isset($_SESSION['user']) ? $_SESSION['user']['phone'] : '',
11:     'service' => '',
12:     'meal_quantity' => 1,
13:     'date' => '',
14:     'location' => '',
15:     'note' => ''
16: );
17: 
18: if ($_SERVER['REQUEST_METHOD'] === 'POST') {
19:     $data['fullname'] = trim($_POST['fullname'] ?? '');
20:     $data['phone'] = trim($_POST['phone'] ?? '');
21:     $data['service'] = $_POST['service'] ?? '';
22:     $data['meal_quantity'] = (int)($_POST['meal-quanity'] ?? 1);
23:     $data['date'] = $_POST['date'] ?? '';
24:     $data['location'] = trim($_POST['location'] ?? '');
25:     $data['note'] = trim($_POST['note'] ?? '');
26: 
27:     if (empty($data['fullname'])) {
28:         $errors['fullname'] = 'Chưa nhập họ và tên';
29:     }
30:     if (empty($data['phone'])) {
31:         $errors['phone'] = 'Chưa nhập số điện thoại';
32:     }
33:     if (empty($data['service'])) {
34:         $errors['service'] = 'Chưa chọn loại dịch vụ';
35:     }
36:     if (empty($data['date'])) {
37:         $errors['date'] = 'Chưa chọn ngày phục vụ';
38:     }
39: 
40:     if (empty($errors)) {
41:         if (add_catering($data['fullname'], $data['phone'], $data['service'], $data['meal_quantity'], $data['date'], $data['location'], $data['note'])) {
42:             $message = 'Gửi yêu cầu đặt tiệc thành công! Chúng tôi sẽ sớm liên hệ với bạn.';
43:             $data = array('fullname' => '', 'phone' => '', 'service' => '', 'meal_quantity' => 1, 'date' => '', 'location' => '', 'note' => '');
44:         } else {
45:             $errors['db'] = 'Có lỗi xảy ra, vui lòng thử lại.';
46:         }
47:         disconnect_db();
48:     }
49: }
50: 
51: ob_start();
52: ?>
```

**Giải thích từng dòng:**
- **Dòng 1:** Thẻ mở PHP.
- **Dòng 2:** Nạp `includes/auth.php` để mở `$_SESSION` (đọc thông tin user nếu đã đăng nhập và giữ trạng thái thanh menu ở layout).
- **Dòng 3:** Nạp `includes/orders.php` để sử dụng hàm `add_catering(...)`.
- **Dòng 4:** Dòng trống ngăn cách.
- **Dòng 5:** Gán tiêu đề thẻ `<title>` là `'Trang đặt tiệc - Doof Food'`.
- **Dòng 6:** Khởi tạo mảng `$errors = array();` để gom các thông báo lỗi từng ô nhập liệu.
- **Dòng 7:** Khởi tạo chuỗi `$message = '';` chứa thông báo thành công màu xanh.
- **Dòng 8:** Khởi tạo mảng `$data` chứa giá trị mặc định cho 7 trường của biểu mẫu đặt tiệc.
- **Dòng 9:** `'fullname'`: nếu đã đăng nhập (`isset($_SESSION['user'])`) thì tự điền họ tên tài khoản; chưa đăng nhập thì để rỗng `''`.
- **Dòng 10:** `'phone'`: nếu đã đăng nhập thì tự điền số điện thoại tài khoản; ngược lại để rỗng.
- **Dòng 11:** `'service'`: loại dịch vụ mặc định rỗng `''` (tương ứng `"-- Chọn dịch vụ --"`).
- **Dòng 12:** `'meal_quantity'`: số lượng suất ăn mặc định là `1`.
- **Dòng 13:** `'date'`: ngày phục vụ mặc định rỗng `''`.
- **Dòng 14:** `'location'`: địa điểm giao hàng mặc định rỗng `''`.
- **Dòng 15:** `'note'`: ghi chú món ăn mặc định rỗng `''`.
- **Dòng 16:** Đóng mảng `$data`.
- **Dòng 17:** Dòng trống ngăn cách.
- **Dòng 18:** Kiểm tra nếu người dùng vừa bấm gửi form (`$_SERVER['REQUEST_METHOD'] === 'POST'`).
- **Dòng 19:** Đọc họ tên từ `$_POST['fullname']` (mặc định `''`) và `trim()` cắt khoảng trắng 2 đầu.
- **Dòng 20:** Đọc số điện thoại từ `$_POST['phone']` và `trim()`.
- **Dòng 21:** Đọc loại dịch vụ từ `$_POST['service']` (`'sinh-nhat'`, `'su-kien'`, `'van-phong'` hoặc `''`).
- **Dòng 22:** Đọc số lượng suất ăn từ `$_POST['meal-quanity']` (mặc định `1`) và ép kiểu nguyên `(int)`. *(Lưu ý nhỏ rất hay bị soi: tên field trong HTML ở dòng 93 và ở đây đều viết thiếu chữ `t` thành `meal-quanity` thay vì `meal-quantity` — vì cả 2 chỗ viết khớp nhau nên chạy bình thường không lỗi, nhưng QA nên nhớ rõ để giải thích nếu giảng viên hỏi!)*
- **Dòng 23:** Đọc ngày phục vụ từ `$_POST['date']` (định dạng `YYYY-MM-DD`).
- **Dòng 24:** Đọc địa điểm giao hàng từ `$_POST['location']` và `trim()`.
- **Dòng 25:** Đọc ghi chú món ăn/yêu cầu thêm từ `$_POST['note']` và `trim()`.
- **Dòng 26:** Dòng trống ngăn cách giữa bước đọc dữ liệu và kiểm tra lỗi.
- **Dòng 27:** Kiểm tra nếu bỏ trống họ và tên (`empty($data['fullname'])`).
- **Dòng 28:** Ghi lỗi vào `$errors['fullname']`.
- **Dòng 29:** Đóng khối `if`.
- **Dòng 30:** Kiểm tra nếu bỏ trống số điện thoại.
- **Dòng 31:** Ghi lỗi vào `$errors['phone']`.
- **Dòng 32:** Đóng khối `if`.
- **Dòng 33:** Kiểm tra nếu chưa chọn loại dịch vụ (`value=""`).
- **Dòng 34:** Ghi lỗi vào `$errors['service']`.
- **Dòng 35:** Đóng khối `if`.
- **Dòng 36:** Kiểm tra nếu chưa chọn ngày phục vụ (`empty($data['date'])`). *(Bắt buộc phải kiểm tra vì cột `serve_date` trong bảng `tb_catering` kiểu `DATE NOT NULL`, nếu truyền chuỗi rỗng vào MySQL sẽ báo lỗi).*
- **Dòng 37:** Ghi lỗi vào `$errors['date']`.
- **Dòng 38:** Đóng khối `if`.
- **Dòng 39:** Dòng trống ngăn cách.
- **Dòng 40:** Nếu không có bất kỳ lỗi nào (`empty($errors)`):
- **Dòng 41:** Gọi `add_catering(...)` truyền đủ 7 giá trị để chèn bản ghi vào bảng `tb_catering`, đồng thời kiểm tra kết quả `true`/`false`.
- **Dòng 42:** Nếu chèn thành công: gán thông báo chúc mừng vào `$message`.
- **Dòng 43:** Xóa trắng toàn bộ mảng `$data` (đưa `meal_quantity` về `1`) để làm sạch các ô nhập trên form sau khi gửi thành công.
- **Dòng 44:** Nhánh `else` khi `add_catering()` trả về `false` (lỗi CSDL).
- **Dòng 45:** Ghi thông báo lỗi chung `'Có lỗi xảy ra, vui lòng thử lại.'` vào `$errors['db']`.
- **Dòng 46:** Đóng khối `if/else` kết quả lưu DB.
- **Dòng 47:** Gọi `disconnect_db();` đóng kết nối MySQL.
- **Dòng 48:** Đóng khối `if (empty($errors))`.
- **Dòng 49:** Đóng khối `if ($_SERVER['REQUEST_METHOD'] === 'POST')`.
- **Dòng 50:** Dòng trống ngăn cách.
- **Dòng 51:** Gọi `ob_start();` bắt đầu gom HTML vào bộ đệm đầu ra.
- **Dòng 52:** Đóng khối PHP `?>`.

---

#### Đoạn 5.2: Tiêu đề, Thông báo trạng thái & Phần đầu Form Đặt tiệc (Dòng 53–80)
```php
53: <main>
54:     <section class="booking-section">
55:         <h2>Đặt tiệc & Suất ăn văn phòng</h2>
56:         <p>
57:             Đặt món đặc sản Hải Phòng cho tiệc gia đình, sinh nhật, sự kiện hoặc bữa ăn văn phòng.<br>
58:             <b>Vui lòng điền thông tin để gửi yêu cầu.</b>
59:         </p>
60: 
61:         <?php if ($message): ?>
62:             <p style="color:green; font-weight:bold;"><?= htmlspecialchars($message) ?></p>
63:         <?php endif; ?>
64:         <?php if (!empty($errors['db'])): ?>
65:             <p style="color:red"><?= htmlspecialchars($errors['db']) ?></p>
66:         <?php endif; ?>
67: 
68:         <form action="dattiec.php" method="post">
69:             <label for="fullname">Họ và tên:</label>
70:             <input type="text" id="fullname" name="fullname" value="<?= htmlspecialchars($data['fullname']) ?>" placeholder="Nhập họ và tên">
71:             <?php if (!empty($errors['fullname'])): ?>
72:                 <span style="color:red"><?= htmlspecialchars($errors['fullname']) ?></span>
73:             <?php endif; ?>
74: 
75:             <label for="phone">Số điện thoại:</label>
76:             <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($data['phone']) ?>" placeholder="Nhập số điện thoại">
77:             <?php if (!empty($errors['phone'])): ?>
78:                 <span style="color:red"><?= htmlspecialchars($errors['phone']) ?></span>
79:             <?php endif; ?>
80: 
```

**Giải thích từng dòng:**
- **Dòng 53:** Mở thẻ `<main>` chứa nội dung chính trang đặt tiệc.
- **Dòng 54:** Mở vùng đặt tiệc `<section class="booking-section">` (được căn giữa và tạo kiểu khung đẹp bởi `style.css`).
- **Dòng 55:** Tiêu đề `"Đặt tiệc & Suất ăn văn phòng"`.
- **Dòng 56:** Mở đoạn mô tả `<p>`.
- **Dòng 57:** Giới thiệu dịch vụ đặt món đặc sản Hải Phòng cho tiệc/văn phòng kèm `<br>` xuống dòng.
- **Dòng 58:** Dòng nhấn mạnh in đậm `"Vui lòng điền thông tin để gửi yêu cầu."`.
- **Dòng 59:** Đóng đoạn mô tả `</p>`.
- **Dòng 60:** Dòng trống ngăn cách.
- **Dòng 61:** Kiểm tra nếu có thông báo thành công `$message` (từ dòng 42).
- **Dòng 62:** In thông báo màu xanh lá in đậm qua `htmlspecialchars()`.
- **Dòng 63:** Đóng khối `<?php endif; ?>`.
- **Dòng 64:** Kiểm tra nếu có lỗi lưu cơ sở dữ liệu `$errors['db']` (từ dòng 45).
- **Dòng 65:** In thông báo lỗi DB màu đỏ qua `htmlspecialchars()`.
- **Dòng 66:** Đóng khối `<?php endif; ?>`.
- **Dòng 67:** Dòng trống ngăn cách.
- **Dòng 68:** Mở biểu mẫu gửi yêu cầu `<form action="dattiec.php" method="post">` gửi dữ liệu về chính trang `dattiec.php` bằng `POST`.
- **Dòng 69:** Nhãn `"Họ và tên:"` trỏ tới `id="fullname"`.
- **Dòng 70:** Ô nhập văn bản `name="fullname"`, tự điền giá trị `$data['fullname']` (tên tài khoản đang đăng nhập hoặc giá trị cũ vừa nhập) qua `htmlspecialchars()`.
- **Dòng 71:** Kiểm tra nếu có lỗi thiếu họ tên `$errors['fullname']`.
- **Dòng 72:** Hiển thị chữ báo lỗi màu đỏ ngay dưới ô họ tên.
- **Dòng 73:** Đóng khối `<?php endif; ?>`.
- **Dòng 74:** Dòng trống ngăn cách.
- **Dòng 75:** Nhãn `"Số điện thoại:"` trỏ tới `id="phone"`.
- **Dòng 76:** Ô nhập văn bản `name="phone"`, tự điền `$data['phone']` an toàn qua `htmlspecialchars()`.
- **Dòng 77:** Kiểm tra nếu có lỗi thiếu số điện thoại `$errors['phone']`.
- **Dòng 78:** Hiển thị chữ báo lỗi màu đỏ.
- **Dòng 79:** Đóng khối `<?php endif; ?>`.
- **Dòng 80:** Dòng trống ngăn cách.

---

#### Đoạn 5.3: Phần còn lại của Form Đặt tiệc (Dịch vụ, Suất ăn, Ngày, Địa điểm, Ghi chú) & Nhúng Layout (Dòng 81–114)
```php
81:             <label for="service">Chọn loại dịch vụ:</label>
82:             <select id="service" name="service">
83:                 <option value="">-- Chọn dịch vụ --</option>
84:                 <option value="sinh-nhat" <?= $data['service'] === 'sinh-nhat' ? 'selected' : '' ?>>Sinh nhật</option>
85:                 <option value="su-kien" <?= $data['service'] === 'su-kien' ? 'selected' : '' ?>>Sự kiện, hội nghị</option>
86:                 <option value="van-phong" <?= $data['service'] === 'van-phong' ? 'selected' : '' ?>>Suất ăn văn phòng</option>
87:             </select>
88:             <?php if (!empty($errors['service'])): ?>
89:                 <span style="color:red"><?= htmlspecialchars($errors['service']) ?></span>
90:             <?php endif; ?>
91: 
92:             <label for="meal-quanity">Số lượng suất ăn:</label>
93:             <input type="number" id="meal-quanity" name="meal-quanity" min="1" value="<?= (int)$data['meal_quantity'] ?>" placeholder="Nhập suất ăn">
94: 
95:             <label for="date">Ngày cần phục vụ:</label>
96:             <input type="date" id="date" name="date" value="<?= htmlspecialchars($data['date']) ?>">
97:             <?php if (!empty($errors['date'])): ?>
98:                 <span style="color:red"><?= htmlspecialchars($errors['date']) ?></span>
99:             <?php endif; ?>
100: 
101:             <label for="location">Địa điểm giao hàng:</label>
102:             <input type="text" id="location" name="location" value="<?= htmlspecialchars($data['location']) ?>" placeholder="Nhập địa chỉ giao hàng">
103: 
104:             <label for="note">Món ăn và yêu cầu thêm:</label>
105:             <textarea id="note" name="note" rows="4" placeholder="Nhập các món muốn đặt hoặc yêu cầu khác"><?= htmlspecialchars($data['note']) ?></textarea>
106: 
107:             <button type="submit">Gửi yêu cầu đặt tiệc</button>
108:         </form>
109:     </section>
110: </main>
111: <?php
112: $content = ob_get_clean();
113: include 'layouts/main.php';
114: ?>
```

**Giải thích từng dòng:**
- **Dòng 81:** Nhãn `"Chọn loại dịch vụ:"` trỏ tới `id="service"`.
- **Dòng 82:** Mở danh sách chọn thả xuống `<select id="service" name="service">`.
- **Dòng 83:** Tùy chọn mặc định rỗng `value=""` hiển thị `"-- Chọn dịch vụ --"`.
- **Dòng 84:** Tùy chọn `'sinh-nhat'` (`"Sinh nhật"`); giữ thuộc tính `selected` nếu lần gửi trước khách đã chọn mục này.
- **Dòng 85:** Tùy chọn `'su-kien'` (`"Sự kiện, hội nghị"`); giữ `selected` nếu khớp `$data['service']`.
- **Dòng 86:** Tùy chọn `'van-phong'` (`"Suất ăn văn phòng"`); giữ `selected` nếu khớp `$data['service']`.
- **Dòng 87:** Đóng thẻ `</select>`.
- **Dòng 88:** Kiểm tra lỗi chưa chọn dịch vụ `$errors['service']`.
- **Dòng 89:** Hiển thị lỗi màu đỏ.
- **Dòng 90:** Đóng khối `<?php endif; ?>`.
- **Dòng 91:** Dòng trống ngăn cách.
- **Dòng 92:** Nhãn `"Số lượng suất ăn:"` gắn với `id="meal-quanity"`.
- **Dòng 93:** Ô nhập số `<input type="number" id="meal-quanity" name="meal-quanity" min="1" ...>` cho phép nhập từ 1 suất trở lên, hiển thị giá trị `(int)$data['meal_quantity']` (khớp tên `meal-quanity` đọc ở dòng 22).
- **Dòng 94:** Dòng trống ngăn cách.
- **Dòng 95:** Nhãn `"Ngày cần phục vụ:"` gắn với `id="date"`.
- **Dòng 96:** Ô chọn lịch ngày `<input type="date" id="date" name="date">` trả về đúng định dạng `YYYY-MM-DD` tương thích cột `DATE` của MySQL, giữ giá trị cũ qua `htmlspecialchars($data['date'])`.
- **Dòng 97:** Kiểm tra lỗi chưa chọn ngày `$errors['date']`.
- **Dòng 98:** Hiển thị lỗi màu đỏ.
- **Dòng 99:** Đóng khối `<?php endif; ?>`.
- **Dòng 100:** Dòng trống ngăn cách.
- **Dòng 101:** Nhãn `"Địa điểm giao hàng:"` (trường tùy chọn, không bắt buộc).
- **Dòng 102:** Ô nhập văn bản `name="location"`, giữ lại giá trị `$data['location']` qua `htmlspecialchars()`.
- **Dòng 103:** Dòng trống ngăn cách.
- **Dòng 104:** Nhãn `"Món ăn và yêu cầu thêm:"` (trường tùy chọn).
- **Dòng 105:** Ô văn bản nhiều dòng `<textarea id="note" name="note" rows="4">` (cao 4 dòng). Lưu ý thẻ `<textarea>` không dùng thuộc tính `value="..."` mà đặt nội dung `$data['note']` nằm giữa cặp thẻ mở và đóng `<textarea>...</textarea>`, có lọc XSS bằng `htmlspecialchars()`.
- **Dòng 106:** Dòng trống ngăn cách.
- **Dòng 107:** Nút gửi form `"Gửi yêu cầu đặt tiệc"` (`type="submit"`).
- **Dòng 108:** Đóng thẻ `</form>`.
- **Dòng 109:** Đóng thẻ `</section>`.
- **Dòng 110:** Đóng thẻ `<main>`.
- **Dòng 111:** Mở khối PHP cuối trang.
- **Dòng 112:** Lấy toàn bộ mã HTML đặt tiệc từ bộ đệm gán vào `$content = ob_get_clean();`.
- **Dòng 113:** Nhúng khung giao diện dùng chung `layouts/main.php`.
- **Dòng 114:** Thẻ đóng PHP `?>`.

---

## PHẦN 4: BỘ CÂU HỎI BẢO VỆ GIẢNG VIÊN HAY HỎI CHO PHẦN QA & GỢI Ý TRẢ LỜI CHUẨN XÁC THEO CODE

> **Bí quyết bảo vệ điểm cao:** Giảng viên thường hỏi theo 2 nhóm: **(1) Hỏi hiểu code thực tế** (để kiểm tra xem bạn có thực sự hiểu từng dòng code không) và **(2) Hỏi xoáy vào điểm yếu / bảo mật / hướng cải tiến** (để chấm điểm tư duy kỹ sư phần mềm). Với nhóm 2, **tuyệt đối không chối quanh** — hãy thừa nhận thẳng thắn giới hạn hiện tại của phiên bản bài tập lớn và nêu rõ giải pháp nâng cấp chuẩn thực tế!

---

### Nhóm A: Câu hỏi về Kiến trúc CSDL & Nghiệp vụ Giỏ hàng – Đơn hàng

#### Câu 1: Vì sao phải tách đơn hàng thành 2 bảng `tb_orders` và `tb_order_items`? Sao không lưu chung vào 1 bảng?
- **Gợi ý trả lời:**
  - Một đơn hàng có thể gồm nhiều món ăn (quan hệ **1 – Nhiều**). Nếu lưu chung 1 bảng thì hoặc phải lặp lại thông tin khách hàng ở nhiều dòng (dư thừa dữ liệu), hoặc phải nhồi nhiều món vào 1 cột chuỗi (khó thống kê doanh thu từng món, vi phạm chuẩn 1NF).
  - Vì vậy em tách `tb_orders` lưu thông tin tổng quan đơn (mã đơn, người nhận, địa chỉ, thanh toán, tổng tiền, trạng thái) và `tb_order_items` lưu từng món, liên kết với nhau qua cột `order_id` lấy bằng `mysqli_insert_id($conn)` ngay sau lệnh `INSERT INTO tb_orders` (`includes/orders.php` dòng 29).

#### Câu 2: Trong `tb_order_items` đã có `food_id` rồi, tại sao em vẫn lưu thêm `food_name`, `food_option` và `price`? Như vậy có bị dư thừa không?
- **Gợi ý trả lời:**
  - Đây là chủ đích thiết kế chuẩn thương mại điện tử (**Snapshot — lưu bản chụp dữ liệu tại thời điểm giao dịch**).
  - Trong thực tế, món ăn trong `tb_foods` có thể bị quán thay đổi giá, sửa tên hoặc xóa đi sau vài tháng. Nếu chỉ lưu `food_id` rồi `JOIN` lại sang `tb_foods`, hóa đơn lịch sử của khách cũ sẽ bị nhảy sai giá tiền hoặc mất tên món. Lưu lại `food_name`, `food_option`, `price` vào `tb_order_items` đảm bảo hóa đơn cũ luôn chính xác tuyệt đối.

#### Câu 3: Khách chưa đăng nhập (khách vãng lai) có đặt hàng được không? Hệ thống xử lý cột `user_id` thế nào?
- **Gợi ý trả lời:**
  - Có ạ! Trong `database.sql` dòng 29, cột `user_id` của bảng `tb_orders` được khai báo `INT NULL`.
  - Ở `giohang.php` dòng 110: `$uid = isset($_SESSION['user']) ? $_SESSION['user']['user_id'] : null;`.
  - Sang `includes/orders.php` dòng 10: `$user_id_sql = $user_id ? (int)$user_id : 'NULL';`. Nếu khách chưa đăng nhập thì câu `INSERT` truyền giá trị `NULL` thật vào MySQL; khách vẫn đặt hàng và tra cứu bằng mã đơn ở `index.php` bình thường, chỉ khác là không được tự điền sẵn tên/SĐT và không có giảm giá thành viên (`$member_discount = 0`).

#### Câu 4: Phân hệ của em liên kết với phần của Hoàng Dũng (`thucdon.php`) và Đức Dũng (`auth.php`, `thanhvien.php`, `khuyenmai.php`) cụ thể ở đâu?
- **Gợi ý trả lời:**
  - **Liên kết với Hoàng Dũng:** `thucdon.php` của Hoàng Dũng thêm món vào mảng `$_SESSION['cart'][$key]` với 5 khóa (`food_id`, `food_name`, `food_option`, `price`, `quantity`), trong đó `$key = $food_id . '_' . md5($opt_label)`. Sang `giohang.php`, em đọc đúng cấu trúc mảng này để hiển thị, sửa số lượng, xóa món và đẩy vào `tb_order_items`.
  - **Liên kết với Đức Dũng:**
    1. `includes/auth.php` mở `session_start()` và sau khi đăng nhập sẽ lưu `$_SESSION['user']` gồm `user_id`, `fullname`, `phone`, `member_rank`.
    2. `giohang.php` đọc `$_SESSION['user']['member_rank']` (vốn có thể nâng cấp ở `thanhvien.php` của Đức Dũng) để tự động trừ chiết khấu **Bạc 5% / Vàng 10% / Kim Cương 15%** (dòng 45–54), đồng thời tự điền sẵn họ tên + SĐT ở cả `giohang.php` (dòng 82–83) và `dattiec.php` (dòng 9–10).
    3. Ba mã khuyến mãi `DOOF10`, `DOOF20`, `DOOF30` trưng bày ở `khuyenmai.php` của Đức Dũng được xử lý kiểm tra điều kiện và trừ tiền trực tiếp tại `giohang.php` dòng 57–70.

---

### Nhóm B: Câu hỏi về Kỹ thuật PHP, HTTP & Giao diện

#### Câu 5: Trong `giohang.php` có tới 3 thẻ `<form>` đều `method="post" action="giohang.php"`. Làm sao PHP biết khách vừa bấm chức năng nào?
- **Gợi ý trả lời:**
  - Em phân biệt bằng thuộc tính **`name` của từng nút `<button type="submit">`** gửi lên trong `$_POST`:
    1. Nút Xóa từng dòng: `name="remove_key"` (giá trị là `$key` của món) → xử lý ở dòng 11–16.
    2. Nút Cập nhật số lượng: `name="update_cart"` → xử lý ở dòng 18–31.
    3. Nút Áp dụng mã khuyến mãi: `name="apply_voucher"` → xử lý ở dòng 34–36.
    4. Nút Xác nhận đặt hàng trong popup: `name="place_order"` → xử lý ở dòng 89–140.

#### Câu 6: Tại sao ở nhánh xóa món và cập nhật số lượng (`giohang.php` dòng 14–15 và 29–30) em lại viết `header('Location: giohang.php'); exit;`? Nếu bỏ đi thì sao?
- **Gợi ý trả lời:**
  - Đó là mẫu thiết kế **PRG (Post – Redirect – Get)**. Sau khi xử lý `POST`, máy chủ điều hướng trình duyệt tải lại trang bằng `GET` rồi `exit;` dừng ngay code bên dưới.
  - Nếu bỏ đi: khi người dùng bấm **F5 (Refresh)**, trình duyệt sẽ hiện cảnh báo *"Confirm Form Resubmission"* và gửi lại yêu cầu `POST` cũ một lần nữa; đồng thời tránh tình trạng code chạy tiếp phía dưới làm sai luồng hiển thị.

#### Câu 7: Tại sao khi khách bấm đặt hàng trong popup mà quên nhập địa chỉ, trang tải lại mà popup không bị đóng mất?
- **Gợi ý trả lời:**
  - Nhờ biến cờ `$open_popup` (`giohang.php` dòng 79, 135, 138 và 247). Mặc định `$open_popup = false`. Khi kiểm tra dữ liệu thấy `$errors` không rỗng (hoặc lưu DB lỗi), PHP gán `$open_popup = true`.
  - Xuống dòng 247: `<div class="popup-overlay <?= $open_popup ? 'active' : '' ?>" id="popup-dathang">`. Khi `$open_popup` là `true`, thẻ `div` tự động có sẵn class `active`, giúp popup mở ngay khi tải lại trang kèm các thông báo lỗi màu đỏ và giữ nguyên dữ liệu khách vừa nhập trong mảng `$data`.

#### Câu 8: Tại sao form tra cứu đơn hàng ở `index.php` (dòng 56) dùng `method="get"` còn form đặt tiệc ở `dattiec.php` (dòng 68) lại dùng `method="post"`?
- **Gợi ý trả lời:**
  - `index.php` chỉ **truy vấn đọc dữ liệu** (không sửa đổi CSDL), dùng `GET` giúp mã đơn nằm trên URL (`index.php?order_code=DH...`), nhờ đó ở trang `giohang.php` dòng 154 sau khi đặt hàng xong em có thể gắn thẳng đường link `<a href="index.php?order_code=...">Tra cứu đơn hàng ngay</a>` để khách bấm 1 chạm là thấy ngay đơn vừa tạo, đồng thời dễ chia sẻ/bookmark link.
  - `dattiec.php` **ghi dữ liệu cá nhân vào CSDL** (họ tên, SĐT, địa chỉ, ghi chú dài), nên dùng `POST` để dữ liệu nằm trong thân gói tin HTTP, không bị lộ trên thanh URL hay lịch sử trình duyệt và không bị giới hạn độ dài URL.

#### Câu 9: Mục đích của `ob_start()`, `$content = ob_get_clean();` và `include 'layouts/main.php';` ở cuối mỗi trang là gì?
- **Gợi ý trả lời:**
  - Đây là kỹ thuật **Output Buffering** giúp tái sử dụng khung giao diện chung (`header`, menu, đếm số lượng giỏ hàng `$cart_count`, `footer`) trong `layouts/main.php` mà không phải copy-paste sang từng trang.
  - `ob_start()` gom toàn bộ HTML riêng của từng trang (`giohang.php` / `index.php` / `dattiec.php`) vào bộ đệm, `$content = ob_get_clean()` lấy ra lưu vào biến `$content`, rồi `include 'layouts/main.php'` in `$content` vào đúng vị trí giữa `<header>` và `<footer>`.

#### Câu 10: Trong `giohang.php`, JavaScript điều khiển mở/đóng popup và hiện mã QR hoạt động như thế nào?
- **Gợi ý trả lời:**
  - Em dùng JS inline rất gọn:
    - Mở popup (dòng 239): `document.getElementById('popup-dathang').classList.add('active')`.
    - Đóng popup (dòng 254 và 331): `document.getElementById('popup-dathang').classList.remove('active')`.
    - Chọn radio `COD` (dòng 291): `onchange="document.getElementById('qr-order-box').style.display='none'"` để ẩn khung QR.
    - Chọn radio `QR` (dòng 298): `onchange="document.getElementById('qr-order-box').style.display='block'"` để hiện khung ảnh QR `anh html/images/qr-thanhtoan.jpg`. Đồng thời dòng 305 có PHP kiểm tra `$data['thanhtoan'] === 'QR'` để nếu submit lỗi mở lại popup thì khung QR vẫn được giữ trạng thái hiển thị.

---

### Nhóm C: Câu hỏi xoáy vào điểm yếu thực tế trong code & Hướng cải tiến (CỰC QUAN TRỌNG!)

#### Câu 11: Trong `includes/orders.php`, tại sao hàm `create_order` và `get_order_by_code` dùng `mysqli_real_escape_string()`, còn hàm `add_catering` (dòng 88–94) lại dùng `addslashes()`? Có rủi ro gì không?
- **Gợi ý trả lời chuẩn:**
  - Thưa thầy/cô, đây là một **điểm chưa đồng nhất** trong code hiện tại của nhóm.
  - Hàm `addslashes()` chỉ thêm dấu `\` một cách máy móc theo PHP chứ không nhận biết bảng mã ký tự (character set) của kết nối MySQL như `mysqli_real_escape_string($conn, ...)`, nên về mặt bảo mật chống **SQL Injection** thì `addslashes()` yếu hơn.
  - **Hướng cải tiến:** Thay toàn bộ cả `addslashes()` và `mysqli_real_escape_string()` sang dùng **Prepared Statements (`mysqli_prepare` + `mysqli_stmt_bind_param`)** để tách biệt hoàn toàn cấu trúc câu lệnh SQL và dữ liệu người dùng — đây mới là chuẩn chống SQL Injection tuyệt đối.

#### Câu 12: Nếu lệnh `INSERT INTO tb_orders` thành công nhưng vòng lặp `INSERT INTO tb_order_items` bị lỗi giữa chừng (ví dụ mất kết nối ở món thứ 2/3) thì chuyện gì xảy ra? Cách khắc phục?
- **Gợi ý trả lời chuẩn:**
  - Trong code hiện tại (`includes/orders.php` dòng 24–42), em **chưa dùng Transaction** và chưa kiểm tra kết quả của từng câu `mysqli_query($conn, $sql_item)` ở dòng 41. Nếu lỗi xảy ra ở món thứ 2, bảng `tb_orders` vẫn tồn tại đơn với `total_amount` của 3 món nhưng `tb_order_items` chỉ lưu được 1 món → **dữ liệu bị mất toàn vẹn (inconsistent)**.
  - **Cách khắc phục:** Bọc cả 2 bước vào **MySQL Transaction**:
    1. Gọi `mysqli_begin_transaction($conn);` trước khi insert.
    2. Kiểm tra kết quả `INSERT INTO tb_orders` và từng lần `INSERT INTO tb_order_items`; nếu bất kỳ lệnh nào trả về `false` thì gọi `mysqli_rollback($conn);` để hoàn tác sạch sẽ (hủy cả đơn cha) và báo lỗi.
    3. Chỉ gọi `mysqli_commit($conn);` khi tất cả các dòng đều lưu thành công.

#### Câu 13: Trong `database.sql`, tại sao các bảng `tb_orders` và `tb_order_items` chưa khai báo khóa ngoại `FOREIGN KEY`?
- **Gợi ý trả lời chuẩn:**
  - Hiện tại nhóm liên kết `tb_orders.user_id → users.user_id`, `tb_order_items.order_id → tb_orders.order_id`, và `tb_order_items.food_id → tb_foods.food_id` ở **mức logic phần mềm (PHP)**, chưa khai báo ràng buộc cứng `FOREIGN KEY` ở mức MySQL để thuận tiện cho việc xóa món ăn ở trang quản trị `food-delete.php` mà không bị lỗi vướng ràng buộc tham chiếu.
  - **Hướng cải tiến chuẩn CSDL:** Bổ sung `FOREIGN KEY`:
    - `tb_orders(user_id)` tham chiếu `users(user_id)` với `ON DELETE SET NULL`.
    - `tb_order_items(order_id)` tham chiếu `tb_orders(order_id)` với `ON DELETE CASCADE` (xóa đơn cha tự xóa chi tiết con).
    - `tb_order_items(food_id)` cho phép `NULL` + `ON DELETE SET NULL` (hoặc dùng **xóa mềm** `is_deleted = 1` ở `tb_foods` thay vì `DELETE` cứng).

#### Câu 14: Trước khi tính tiền và lưu đơn ở `giohang.php`, hệ thống có đối chiếu lại giá món ăn từ CSDL `tb_foods` không? Nếu khách sửa giá trên trình duyệt (F12) thì sao?
- **Gợi ý trả lời chuẩn:**
  - **Thẳng thắn thừa nhận đúng theo code:** Hiện tại `giohang.php` đang tính `$subtotal` trực tiếp từ `$_SESSION['cart'][$key]['price']` (dòng 41) mà chưa truy vấn đối chiếu lại giá từ `tb_foods`. Đặc biệt ở `thucdon.php` (dòng 20–23), giá của tùy chọn món được cắt ra từ `$_POST['food_option']` dạng `Tên:Giá`, nên nếu kẻ xấu dùng DevTools (F12) sửa `value="Cỡ lớn:1000"` trước khi bấm "Thêm vào giỏ", `giohang.php` sẽ tin tưởng giá 1.000đ đó và lưu đơn với giá bị sửa!
  - **Cách khắc phục chuẩn bảo mật:** Không bao giờ tin giá gửi từ client hay lưu tạm trong session. Khi thêm vào giỏ và **ngay trước khi gọi `create_order()` ở `giohang.php`**, máy chủ bắt buộc phải truy vấn bảng `tb_foods` theo `food_id`, đối chiếu tên tùy chọn khớp với cột `food_options` trong CSDL để lấy đúng đơn giá gốc từ DB rồi mới tính lại `$subtotal` và `$total`.

#### Câu 15: Phương thức thanh toán QR của em hiện hoạt động thế nào? Làm sao biết khách đã chuyển khoản thật chưa?
- **Gợi ý trả lời chuẩn:**
  - Hiện tại ở mức bài tập lớn, `giohang.php` dòng 307 hiển thị **ảnh mã QR tĩnh** (`anh html/images/qr-thanhtoan.jpg`) khi khách chọn radio `QR`, rồi lưu `payment_method = 'QR'` vào `tb_orders` với trạng thái mặc định `'Đang chuẩn bị'`. Hệ thống **chưa tự động xác minh giao dịch ngân hàng**.
  - **Hướng nâng cấp thực tế:** Tích hợp **VietQR động** (truyền số tài khoản + `$total` + nội dung chuyển khoản chứa `$order_code` để tự sinh ảnh QR chính xác số tiền), đặt trạng thái ban đầu là `'Chờ thanh toán'`, và dùng **Webhook** từ dịch vụ cổng thanh toán (như SePay, Casso, PayOS, VNPay/MoMo) gọi ngược về server để tự động đổi trạng thái thành `'Đã thanh toán'` khi tiền vào tài khoản.

#### Câu 16: Có vấn đề nhỏ nào về mã voucher, mã đơn hàng hay tên input trong code QA mà em tự phát hiện ra không? *(Câu hỏi ăn điểm 10!)*
- **Gợi ý trả lời (nêu 4 điểm tinh tế chứng tỏ bạn đọc rất kỹ code):**
  1. **Lỗi chính tả nhỏ ở tên input `dattiec.php`:** Dòng 22 (`$_POST['meal-quanity']`) và dòng 92–93 (`id="meal-quanity" name="meal-quanity"`) viết thiếu chữ `t` so với tiếng Anh `meal-quantity`. Tuy nhiên vì cả HTML và PHP cùng khớp tên nên chức năng vẫn chạy đúng, em có thể đổi đồng bộ sang `meal-quantity` cho đẹp code.
  2. **Voucher hard-code & edge case khi chưa đủ điều kiện:** 3 mã `DOOF10`, `DOOF20`, `DOOF30` đang viết cứng bằng `if/elseif` trong `giohang.php` (dòng 58–66). Ngoài ra, nếu khách chọn `DOOF10` nhưng đơn dưới `100.000đ`, `$voucher_discount = 0` nhưng biến `$voucher_code` vẫn mang `'DOOF10'` và khi đặt hàng xong cột `voucher_code` trong `tb_orders` vẫn lưu `'DOOF10'`. Hướng sửa: chỉ truyền `$voucher_code` vào `create_order()` khi `$voucher_discount > 0`, và đưa danh sách mã giảm giá vào bảng `tb_vouchers` trong CSDL (có cột hạn sử dụng, số lượt dùng tối đa).
  3. **Khả năng trùng mã đơn hàng ở lưu lượng cực cao:** `order_code` sinh bằng `'DH' . date('YmdHis') . rand(10, 99)` (`includes/orders.php` dòng 9). Trong cùng 1 giây chỉ có 90 giá trị ngẫu nhiên (10–99), nếu nhiều người bấm đặt cùng 1 giây có thể đụng ràng buộc `UNIQUE`. Hướng sửa: dùng `random_bytes` / UUID ngắn hoặc kết hợp `order_id` sau khi insert.
  4. **Áp dụng PRG cho `place_order` và `dattiec.php`:** Hiện khi đặt hàng xong (`giohang.php` dòng 124–133) hoặc gửi đặt tiệc xong (`dattiec.php` dòng 41–43) chưa dùng `header('Location: ...')` + Flash Session. Ở `giohang.php`, bấm F5 sẽ không tạo đơn trùng vì giỏ đã bị xóa sạch nên bị chặn bởi `empty($_SESSION['cart'])`, nhưng ở `dattiec.php` nếu bấm F5 và xác nhận gửi lại form thì có thể chèn trùng 2 yêu cầu đặt tiệc giống hệt nhau. Dùng mẫu **PRG + Flash Session** sẽ triệt tiêu hoàn toàn tình trạng này.

---

### Checklist 5 phút tự kiểm tra trước khi bước vào phòng bảo vệ (Dành cho QA)
- [ ] Nhớ chính xác 5 tệp mình phụ trách: `database.sql` (3 bảng: `tb_orders`, `tb_order_items`, `tb_catering`), `includes/orders.php` (4 hàm), `giohang.php` (340 dòng), `index.php` (103 dòng), `dattiec.php` (114 dòng).
- [ ] Trình bày trôi chảy luồng **5 bước mua hàng**: `thucdon.php` (Hoàng Dũng) → `$_SESSION['cart']` → `giohang.php` (QA + chiết khấu từ `$_SESSION['user']['member_rank']` của Đức Dũng + voucher) → `create_order()` (`tb_orders` + `mysqli_insert_id` + `tb_order_items`) → tra cứu bằng `GET order_code` ở `index.php`.
- [ ] Nhớ rõ mức giảm giá: **Bạc 5%**, **Vàng 10%**, **Kim Cương 15%**; Voucher **DOOF10** (10% từ 100k), **DOOF20** (20k từ 150k), **DOOF30** (30% từ 250k) — cộng dồn trực tiếp trên `$subtotal`.
- [ ] Mở sẵn XAMPP (Apache + MySQL), test chạy trơn tru 1 lượt: đặt 2 món → sửa số lượng → áp mã → đặt hàng bằng QR/COD → bấm "Tra cứu đơn hàng ngay" → gửi 1 đơn đặt tiệc → mở phpMyAdmin kiểm tra 3 bảng `tb_orders`, `tb_order_items`, `tb_catering` đã có dữ liệu mới.
