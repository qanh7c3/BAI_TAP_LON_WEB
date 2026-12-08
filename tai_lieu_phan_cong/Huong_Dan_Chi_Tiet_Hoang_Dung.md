# TÀI LIỆU HƯỚNG DẪN CHI TIẾT TỪNG DÒNG CODE — PHÂN HỆ THÀNH VIÊN HOÀNG DŨNG

> **Dự án:** Website đặt đồ ăn đặc sản Hải Phòng — **Doof Food**  
> **Đối tượng đọc:** Thành viên **Hoàng Dũng** (viết theo phong cách dễ hiểu cho người mới tiếp cận dự án và mới làm quen với PHP/MySQL)  
> **Phạm vi:** Lớp kết nối Cơ sở dữ liệu (CSDL), Lớp thao tác dữ liệu món ăn, Trang Thực đơn động và Toàn bộ phân hệ Quản trị CRUD Món ăn (**8 tệp**).

---

## PHẦN 1: TỔNG QUAN DỰ ÁN DOOF FOOD & BỨC TRANH TOÀN CẢNH PHÂN HỆ CỦA HOÀNG DŨNG

### 1.1. Dự án Doof Food làm gì?
**Doof Food** là một website thương mại điện tử mini chuyên giới thiệu và bán các món ăn đặc sản Hải Phòng (như Bánh đa cua, Bún cá cay, Nem cua bể, Bánh mì que cay, Cà phê cốt dừa, Cháo cay...).

Website được xây dựng theo kiến trúc **Server-Side Rendering bằng PHP thuần** kết hợp **CSDL MySQL/MariaDB** (chạy trên XAMPP/Laragon), không dùng framework ngoài, gồm các chức năng chính:
- **Khách hàng:** Xem trang chủ, duyệt thực đơn theo danh mục, tìm kiếm món ăn, chọn biến thể (size/phần, độ cay), thêm vào giỏ hàng, áp dụng mã giảm giá/hạng thành viên, đặt hàng và đặt tiệc.
- **Tài khoản:** Đăng ký, đăng nhập, đăng xuất, xem và nâng hạng thành viên.
- **Quản trị:** Quản lý danh sách món ăn (Xem, Tìm kiếm, Thêm mới, Chỉnh sửa, Xóa món).

### 1.2. Hoàng Dũng phụ trách những mảng nào trong dự án?
Trong dự án, **Hoàng Dũng nắm giữ "xương sống dữ liệu" và phần cốt lõi nhất của cửa hàng ăn uống**, gồm 4 khối công việc lớn:
1. **Nền tảng Cơ sở dữ liệu (`database.sql` & `includes/db.php`):**
   - Tạo CSDL `doof_food` hỗ trợ đầy đủ tiếng Việt (`utf8mb4`).
   - Định nghĩa bảng `tb_foods` lưu thông tin món ăn và nạp sẵn **10 món ăn mẫu**.
   - Viết 2 hàm dùng chung cho toàn dự án: `connect_db()` (mở kết nối MySQL) và `disconnect_db()` (đóng kết nối MySQL).
2. **Lớp truy xuất dữ liệu món ăn — Data Access Layer (`includes/foods.php`):**
   - Viết đủ 5 hàm làm việc trực tiếp với bảng `tb_foods`: `get_all_foods()`, `get_food($food_id)`, `add_food(...)`, `edit_food(...)`, `delete_food($food_id)`.
3. **Trang Thực đơn động cho khách hàng (`thucdon.php`):**
   - Lấy toàn bộ món ăn từ MySQL để hiển thị thành các thẻ món ăn (food card).
   - Hỗ trợ **lọc theo danh mục** (`Tất cả`, `Món nước`, `Món chiên`, `Đồ uống`, `Đồ ăn vặt`) và **tìm kiếm theo tên**.
   - Tách chuỗi biến thể `food_options` (ví dụ: `Phần thường:45000|Phần đặc biệt:65000`) thành menu chọn `<select>`, tự động hiển thị thêm mục chọn **Độ cay** cho nhóm `mon-nuoc`.
   - Xử lý nút **"+ Thêm vào giỏ hàng"**: lưu món vào `$_SESSION['cart']` và chuyển hướng chống gửi trùng form.
4. **Phân hệ Quản trị CRUD món ăn (`food-list.php`, `food-add.php`, `food-edit.php`, `food-delete.php`):**
   - **Read (Xem & Tìm kiếm):** `food-list.php` liệt kê bảng món ăn, tìm theo ID hoặc tên.
   - **Create (Thêm mới):** `food-add.php` hiển thị form nhập, kiểm tra dữ liệu (validate) và chèn vào CSDL.
   - **Update (Chỉnh sửa):** `food-edit.php` nạp dữ liệu cũ của món theo `?id=...`, cho sửa, validate và cập nhật CSDL.
   - **Delete (Xóa):** `food-delete.php` nhận `POST['id']` và xóa món khỏi CSDL.

### 1.3. Kiến thức PHP/MySQL nền tảng cần nắm trước khi đọc code
Nếu bạn còn mới với PHP/MySQL, hãy nhớ nhanh 9 khái niệm này — chúng xuất hiện xuyên suốt trong 8 tệp của bạn:

| Khái niệm / Hàm | Ý nghĩa dễ hiểu | Ví dụ trong code của Hoàng Dũng |
|---|---|---|
| `mysqli_connect(host, user, pass, db)` | Mở "đường ống" kết nối từ PHP sang máy chủ MySQL. | `mysqli_connect('localhost', 'root', '', 'doof_food')` trong `includes/db.php`. |
| `global $conn;` | Biến khai báo ngoài hàm không tự dùng được bên trong hàm PHP. Viết `global $conn;` để mượn chung 1 biến kết nối `$conn` duy nhất trong suốt lần tải trang. | Dùng ở tất cả các hàm trong `db.php` và `foods.php`. |
| `utf8mb4` | Bộ mã ký tự Unicode đầy đủ (4 byte/ký tự), lưu và hiển thị chuẩn tiếng Việt có dấu (và cả emoji) mà không bị lỗi chữ `???`. | `mysqli_set_charset($conn, 'utf8mb4');` và `CHARACTER SET utf8mb4`. |
| `$_GET` & `$_POST` | Hai mảng siêu toàn cục nhận dữ liệu từ trình duyệt gửi lên. `$_GET` lấy tham số trên thanh địa chỉ URL (`?cat=mon-nuoc&q=bun`), `$_POST` lấy dữ liệu gửi ngầm từ `<form method="post">`. | Lọc món dùng `$_GET`; thêm giỏ hàng, thêm/sửa/xóa món dùng `$_POST`. |
| `$_SESSION` | Bộ nhớ tạm trên máy chủ gắn với từng trình duyệt người dùng, giữ được dữ liệu khi chuyển qua lại giữa nhiều trang (`thucdon.php` → `giohang.php`). Phải chạy `session_start()` trước khi dùng. | `$_SESSION['cart']` (giỏ hàng) và `$_SESSION['user']` (người đang đăng nhập). |
| `explode('ký_tự', $chuỗi)` | Cắt 1 chuỗi văn bản thành một mảng dựa vào dấu phân cách. | `explode('\|', $food['food_options'])` tách từng lựa chọn; `explode(':', $opt)` tách Tên và Giá. |
| `md5($chuỗi)` | Hàm băm biến một chuỗi bất kỳ thành chuỗi 32 ký tự chữ+số cố định (duy nhất cho từng nội dung). | `$key = $food_id . '_' . md5($opt_label);` tạo mã khóa riêng cho từng biến thể món trong giỏ. |
| **PRG (Post → Redirect → Get)** | Sau khi xử lý `POST` xong, gọi `header('Location: ...'); exit;` để trình duyệt tải lại trang bằng `GET`. Nhờ đó khi người dùng nhấn **F5**, trình duyệt không gửi lại lệnh thêm món/xóa món lần thứ 2. | `header('Location: thucdon.php?added=1'); exit;` trong `thucdon.php`. |
| `ob_start()` & `ob_get_clean()` | Kỹ thuật **Output Buffering** (bộ đệm xuất): thay vì in HTML ra màn hình ngay lập tức, PHP "hứng" toàn bộ đoạn HTML vào biến `$content`, rồi nạp khung giao diện chung `layouts/main.php` để chèn `$content` vào giữa Header và Footer. | Cuối các trang `thucdon.php`, `food-list.php`, `food-add.php`, `food-edit.php`. |
| `htmlspecialchars($str)` | Chuyển các ký tự đặc biệt HTML (`<`, `>`, `"`, `&`) thành mã thực thể an toàn (`&lt;`, `&gt;`...) để chống lỗi vỡ giao diện và chống tấn công chèn mã độc **XSS**. | `<?= htmlspecialchars($food['food_name']) ?>`. |

### 1.4. Phân hệ của Hoàng Dũng kết nối với QA và Đức Dũng như thế nào?
Dự án chia nhóm nhưng chạy thành một khối thống nhất. Dưới đây là 3 "điểm nối" quan trọng bạn cần nhớ để giải thích khi bảo vệ:

```text
                  ┌──────────────────────────────────────────────┐
                  │      PHÂN HỆ Đức Dũng (Auth & Layout)        │
                  │  • includes/auth.php:                        │
                  │    - Gọi session_start()                     │
                  │    - Cung cấp redirect_if_not_logged_in()    │
                  │    - Gọi includes/db.php (của Hoàng Dũng)    │
                  │  • layouts/main.php:                         │
                  │    - Hiển thị Header/Nav/Footer chung        │
                  │    - Nhận $page_title & echo $content        │
                  │    - Đếm $cart_count từ $_SESSION['cart']    │
                  │    - Hiện link "Quản lý món" khi login       │
                  └────────────────▲──────────────┬──────────────┘
            include layout &       │              │ bảo vệ 4 trang
            require auth.php       │              ▼ food-*.php
┌──────────────────────────────────┴───────────────────────────────┐
│          PHÂN HỆ Hoàng Dũng (DB + Thực đơn + CRUD Món)           │
│  database.sql → includes/db.php → includes/foods.php             │
│       ├─► thucdon.php (khách xem món & thêm vào giỏ)             │
│       └─► food-list.php / food-add.php / food-edit.php /         │
│           food-delete.php (quản trị thêm/sửa/xóa món)            │
└──────────────────────────────────┬───────────────────────────────┘
                                   │ Ghi dữ liệu vào $_SESSION['cart'][$key]
                                   │ + Cung cấp includes/db.php cho orders.php
                                   ▼
                  ┌──────────────────────────────────────────────┐
                  │        PHÂN HỆ QA (Giỏ hàng & Đơn hàng)      │
                  │  • giohang.php:                              │
                  │    - Đọc $_SESSION['cart'] do Hoàng Dũng tạo │
                  │    - Cập nhật số lượng, xóa theo $key        │
                  │    - Tính tiền, áp voucher/hạng thành viên   │
                  │    - Lưu xuống tb_orders & tb_order_items    │
                  └──────────────────────────────────────────────┘
```

1. **Kết nối với QA (`giohang.php` & `includes/orders.php`):**
   - Khi khách bấm **"+ Thêm vào giỏ hàng"** ở `thucdon.php`, code của Hoàng Dũng ghi vào mảng `$_SESSION['cart'][$key]` đúng **5 trường cố định**:
     - `food_id`: mã món trong `tb_foods`
     - `food_name`: tên món
     - `food_option`: tên biến thể đã chọn (có thể ghép thêm độ cay, ví dụ `"Phần đặc biệt - Cay vừa"`)
     - `price`: đơn giá (kiểu số nguyên `int`)
     - `quantity`: số lượng
   - Trang `giohang.php` của QA đọc chính mảng `$_SESSION['cart']` này để hiển thị giỏ hàng, tính tổng tiền (`$item['price'] * $item['quantity']`), xóa/cập nhật từng dòng theo `$key`, và khi đặt hàng sẽ lưu 5 trường đó vào bảng `tb_order_items`.
   - Ngoài ra, `includes/orders.php` của QA cũng `require_once 'db.php'` (tệp của Hoàng Dũng) để kết nối vào MySQL.

2. **Kết nối với Đức Dũng (`includes/auth.php` & `layouts/main.php`):**
   - Mọi trang giao diện của Hoàng Dũng (`thucdon.php`, `food-list.php`, `food-add.php`, `food-edit.php`, `food-delete.php`) đều gọi `require_once 'includes/auth.php';` ở đầu file. Việc này mang lại 2 tác dụng:
     - Tự động gọi `session_start()` (ở dòng 2–4 của `includes/auth.php`) để PHP đọc/ghi được `$_SESSION['cart']` và `$_SESSION['user']`.
     - Cung cấp hàm `redirect_if_not_logged_in()` (ở dòng 7–13 của `includes/auth.php`): nếu chưa có `$_SESSION['user']` thì đẩy người dùng về `login.php` và `exit;`. Hoàng Dũng gọi hàm này ở đầu cả 4 trang quản trị `food-*.php`.
   - Ngược lại, `includes/auth.php` của Đức Dũng cũng phụ thuộc vào `includes/db.php` của Hoàng Dũng để truy vấn bảng `users`.
   - Cuối các trang hiển thị của Hoàng Dũng đều chạy `$content = ob_get_clean(); include 'layouts/main.php';`. Tệp `layouts/main.php` của Đức Dũng sẽ:
     - Dùng biến `$page_title` của Hoàng Dũng cho thẻ `<title>`.
     - Tự động cộng dồn số lượng từ `$_SESSION['cart']` (do `thucdon.php` của Hoàng Dũng thêm vào) để hiển thị huy hiệu số lượng `<span id="cart-count">` trên thanh menu.
     - Kiểm tra `if ($current_user)` (dòng 46–48 của `layouts/main.php`) để hiện mục **"Quản lý món"** dẫn tới `food-list.php`.
     - In toàn bộ nội dung HTML của Hoàng Dũng tại dòng 62 (`<?php echo $content; ?>`).

---

## PHẦN 2: GIẢI THÍCH TỔNG THỂ TỪNG TỆP CỦA HOÀNG DŨNG

### 2.1. Bảng tổng hợp 8 tệp Hoàng Dũng phụ trách

| STT | Tệp | Phạm vi dòng | Vai trò chính | Dữ liệu vào (Input) | Kết quả ra (Output) | Liên kết trực tiếp |
|---|---|---|---|---|---|---|
| 1 | `database.sql` | Dòng 1–2, 14–24, 68–78 | Khởi tạo CSDL `doof_food`, tạo bảng `tb_foods` và chèn 10 món ăn mẫu. | Chạy import 1 lần trong phpMyAdmin/MySQL. | Database `doof_food` + bảng `tb_foods` có sẵn 10 bản ghi. | Là kho dữ liệu cho toàn bộ hệ thống. |
| 2 | `includes/db.php` | Dòng 1–21 (21 dòng) | Quản lý kết nối MySQL dùng chung (`connect_db`, `disconnect_db`). | Thông số host/user/pass/db (`localhost`, `root`, `''`, `doof_food`). | Biến toàn cục `$conn` (đối tượng `mysqli`) thiết lập `utf8mb4`. | Được `includes/foods.php`, `includes/auth.php`, `includes/orders.php` gọi. |
| 3 | `includes/foods.php` | Dòng 1–106 (106 dòng) | Cung cấp 5 hàm CRUD thao tác trực tiếp trên bảng `tb_foods`. | Tham số `$food_id` và 8 cột thông tin món ăn. | Mảng danh sách món, mảng 1 món, hoặc `true/false` khi Thêm/Sửa/Xóa. | Gọi `includes/db.php`; được `thucdon.php` và 4 tệp `food-*.php` gọi. |
| 4 | `thucdon.php` | Dòng 1–162 (162 dòng) | Trang Thực đơn cho khách: lọc danh mục, tìm kiếm, chọn phần/độ cay, thêm vào giỏ hàng. | `$_GET['cat']`, `$_GET['q']`, `$_GET['added']`; `$_POST` khi bấm thêm giỏ. | HTML danh sách thẻ món ăn hoặc cập nhật `$_SESSION['cart']` rồi chuyển hướng. | Gọi `auth.php`, `foods.php`, `layouts/main.php`; đẩy giỏ sang `giohang.php`. |
| 5 | `food-list.php` | Dòng 1–57 (57 dòng) | Trang quản trị liệt kê toàn bộ món ăn dạng bảng, tìm theo ID/tên, có nút Thêm/Sửa/Xóa. | `$_GET['q']` (từ khóa tìm kiếm), kiểm tra `$_SESSION['user']`. | Bảng HTML danh sách món ăn đặt trong `layouts/main.php`. | Dẫn sang `food-add.php`, `food-edit.php?id=...`, `food-delete.php`. |
| 6 | `food-add.php` | Dòng 1–112 (112 dòng) | Trang quản trị thêm món ăn mới có kiểm tra hợp lệ dữ liệu (validation). | `$_POST` gồm 8 trường thông tin món ăn. | Hiển thị form (kèm lỗi nếu thiếu) hoặc chèn vào DB rồi chuyển về `food-list.php`. | Gọi `auth.php`, `foods.php` (`add_food`), `layouts/main.php`. |
| 7 | `food-edit.php` | Dòng 1–111 (111 dòng) | Trang quản trị chỉnh sửa thông tin món ăn đã tồn tại. | `$_GET['id']` để nạp món cũ; `$_POST` 8 trường để cập nhật. | Form điền sẵn giá trị cũ hoặc cập nhật DB rồi chuyển về `food-list.php`. | Gọi `auth.php`, `foods.php` (`get_food`, `edit_food`), `layouts/main.php`. |
| 8 | `food-delete.php` | Dòng 1–15 (15 dòng) | Script xử lý ngầm việc xóa món ăn (không có giao diện HTML). | `$_POST['id']` gửi từ nút Xóa ở `food-list.php`. | Xóa bản ghi trong `tb_foods` rồi chuyển hướng ngay về `food-list.php`. | Gọi `auth.php`, `foods.php` (`delete_food`). |

---

### 2.2. Sơ đồ luồng xử lý Trang Thực đơn (`thucdon.php`)

```mermaid
flowchart TD
    A["Khách truy cập thucdon.php"] --> B{"Request là POST và có add_to_cart?"}
    B -- "Có (Nhấn + Thêm vào giỏ hàng)" --> C["Lấy food_id & quantity (ép int, >= 1)"]
    C --> D["Gọi get_food(food_id) từ MySQL"]
    D --> E{"Tìm thấy món?"}
    E -- "Có" --> F["Tách food_option bằng explode(':') -> tên & giá\nNếu có spice_level -> nối thêm ' - Độ cay'"]
    F --> G["Tạo khóa: $key = food_id . '_' . md5(opt_label)"]
    G --> H{"$_SESSION['cart'][$key] đã tồn tại?"}
    H -- "Đã có" --> I["Cộng dồn quantity"]
    H -- "Chưa có" --> J["Tạo phần tử mới với 5 khóa:\nfood_id, food_name, food_option, price, quantity"]
    E -- "Không" --> K["Bỏ qua thêm giỏ"]
    I --> K
    J --> K
    K --> L["disconnect_db() & PRG Redirect:\nLocation: thucdon.php?added=1&cat=..."]
    L --> M["Trình duyệt tải lại bằng GET"]

    B -- "Không (GET bình thường)" --> N["Gọi get_all_foods() lấy toàn bộ món -> disconnect_db()"]
    M --> N
    N --> O["Đọc bộ lọc $_GET['cat'] (mặc định 'all') và $_GET['q']"]
    O --> P["ob_start(): Render thông báo ?added=1, ô tìm kiếm, nút danh mục"]
    P --> Q["Duyệt foreach($foods): lọc theo cat & q,\ntách food_options bằng explode('|') và explode(':')"]
    Q --> R["Nếu food_category === 'mon-nuoc' -> hiện thêm select Độ cay"]
    R --> S["$content = ob_get_clean() -> include 'layouts/main.php'"]
```

### 2.3. Sơ đồ vòng đời CRUD Quản trị món ăn (`food-*.php`)

```mermaid
flowchart LR
    U["Người dùng truy cập\nfood-list / add / edit / delete"] --> AUTH{"redirect_if_not_logged_in()\nCó $_SESSION['user']?"}
    AUTH -- "Chưa đăng nhập" --> LOGIN["Chuyển về login.php & exit"]
    AUTH -- "Đã đăng nhập" --> LIST["food-list.php\nget_all_foods() + Lọc theo $_GET['q']"]

    LIST -- "Bấm 'Thêm món ăn mới'\n(GET)" --> ADD["food-add.php\nForm trống -> POST -> Validate\n-> add_food() -> INSERT tb_foods"]
    ADD -- "Thành công:\nRedirect" --> LIST

    LIST -- "Bấm 'Sửa'\n(GET ?id=X)" --> EDIT["food-edit.php\nget_food(id) -> Điền sẵn form\n-> POST -> Validate\n-> edit_food() -> UPDATE tb_foods"]
    EDIT -- "Không thấy ID\nhoặc cập nhật xong" --> LIST

    LIST -- "Bấm 'Xóa' + Confirm OK\n(POST id=X)" --> DEL["food-delete.php\ndelete_food(id) -> DELETE tb_foods"]
    DEL -- "Redirect" --> LIST
```

---
## PHẦN 3: LIỆT KÊ TOÀN BỘ MÃ NGUỒN & GIẢI THÍCH CHI TIẾT CẶN KẼ TỪNG DÒNG

> **Lưu ý cách đọc:** Toàn bộ mã nguồn bên dưới được trích **nguyên văn 100%** từ dự án kèm số dòng chính xác. Ngay dưới mỗi đoạn code là phần giải thích **từng dòng một**, không bỏ sót dòng nào.

---

### 3.1. Tệp 1: `database.sql` (Phần Hoàng Dũng phụ trách: Dòng 1–2, Dòng 14–24, Dòng 68–78)

#### Đoạn 1 (Dòng 1–2): Khởi tạo Cơ sở dữ liệu `doof_food`

```sql
1: CREATE DATABASE IF NOT EXISTS doof_food CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
2: USE doof_food;
```

- **Dòng 1:** Tạo mới Cơ sở dữ liệu có tên `doof_food` nếu nó chưa tồn tại (`IF NOT EXISTS` giúp chạy lại file SQL không bị báo lỗi trùng database). `CHARACTER SET utf8mb4` chọn bộ mã Unicode 4 byte để lưu trọn vẹn tiếng Việt có dấu và ký tự đặc biệt/emoji. `COLLATE utf8mb4_unicode_ci` quy định luật sắp xếp và so sánh chuỗi theo chuẩn Unicode không phân biệt chữ hoa/chữ thường (`ci` = Case-Insensitive).
- **Dòng 2:** Chọn `doof_food` làm Cơ sở dữ liệu đang hoạt động để toàn bộ các lệnh `CREATE TABLE` và `INSERT INTO` chạy phía sau đều được thực thi bên trong `doof_food`.

#### Đoạn 2 (Dòng 14–24): Định nghĩa cấu trúc bảng món ăn `tb_foods`

```sql
14: CREATE TABLE IF NOT EXISTS tb_foods (
15:     food_id INT AUTO_INCREMENT PRIMARY KEY,
16:     food_name VARCHAR(255) NOT NULL,
17:     food_category VARCHAR(50) NOT NULL,
18:     food_tag VARCHAR(100) DEFAULT '',
19:     food_desc TEXT,
20:     food_address VARCHAR(255) DEFAULT '',
21:     food_price INT NOT NULL DEFAULT 0,
22:     food_image VARCHAR(255) DEFAULT '',
23:     food_options VARCHAR(255) DEFAULT ''
24: );
```

- **Dòng 14:** Bắt đầu tạo bảng `tb_foods` (nếu chưa có) dùng để lưu toàn bộ danh mục món ăn của cửa hàng Doof Food.
- **Dòng 15:** Cột `food_id` kiểu số nguyên (`INT`), tự động tăng giá trị `1, 2, 3...` mỗi khi thêm món mới (`AUTO_INCREMENT`), và là khóa chính (`PRIMARY KEY` — duy nhất, không được rỗng) để định danh từng món ăn.
- **Dòng 16:** Cột `food_name` kiểu chuỗi độ dài tối đa 255 ký tự (`VARCHAR(255)`), bắt buộc phải có giá trị (`NOT NULL`), lưu tên món ăn.
- **Dòng 17:** Cột `food_category` kiểu chuỗi tối đa 50 ký tự, bắt buộc nhập (`NOT NULL`), lưu mã danh mục dạng không dấu (slug) gồm 4 giá trị chuẩn: `mon-nuoc`, `mon-chien`, `do-uong`, `do-an-vat`.
- **Dòng 18:** Cột `food_tag` kiểu chuỗi tối đa 100 ký tự, mặc định là chuỗi rỗng `''` nếu không nhập (`DEFAULT ''`), lưu nhãn nổi bật hiển thị trên thẻ món (ví dụ: `"Đặc sản Hải Phòng"`, `"Best seller của quán"`).
- **Dòng 19:** Cột `food_desc` kiểu văn bản dài (`TEXT`, lưu được hàng chục nghìn ký tự), dùng để chứa đoạn mô tả chi tiết thành phần/hương vị của món ăn.
- **Dòng 20:** Cột `food_address` kiểu chuỗi tối đa 255 ký tự, mặc định rỗng `''`, lưu địa chỉ quán bán món ăn đó.
- **Dòng 21:** Cột `food_price` kiểu số nguyên (`INT`), không được `NULL`, mặc định bằng `0`, lưu giá cơ bản của món tính theo đơn vị VNĐ (ví dụ `45000`).
- **Dòng 22:** Cột `food_image` kiểu chuỗi tối đa 255 ký tự, mặc định rỗng `''`, lưu đường dẫn tương đối tới tệp ảnh của món (ví dụ `anh html/images/images.jpg`).
- **Dòng 23:** Cột `food_options` kiểu chuỗi tối đa 255 ký tự, mặc định rỗng `''`, lưu danh sách các tùy chọn cỡ/phần kèm giá theo quy ước riêng của dự án: `Tên1:Giá1|Tên2:Giá2`. Nếu món chỉ có 1 mức giá cố định thì để rỗng `''`.
- **Dòng 24:** Kết thúc định nghĩa bảng `tb_foods` bằng dấu đóng ngoặc và dấu chấm phẩy `;`.

#### Đoạn 3 (Dòng 68–78): Chèn dữ liệu mẫu 10 món ăn đặc sản Hải Phòng

```sql
68: INSERT INTO tb_foods (food_name, food_category, food_tag, food_desc, food_address, food_price, food_image, food_options) VALUES
69: ('Hamburger bò phô mai', 'do-an-vat', 'Best seller của quán', 'Thịt bò, phô mai cheddar, rau xà lách, cà chua và sốt đặc biệt.', '27 Minh Khai, Quận Hồng Bàng, Hải Phòng', 65000, 'anh html/images/59-620x620-3.jpg', 'Tiêu chuẩn:65000|Cỡ lớn:85000|Cỡ nhỏ:45000'),
70: ('Bánh đa cua Hải Phòng', 'mon-nuoc', 'Đặc sản Hải Phòng', 'Bánh đa đỏ kết hợp cùng riêu cua, chả lá lốt, các loại chả, hành lá và nước dùng đậm đà.', 'Bánh đa cua 48 Lạch Tray - Số 48 Lạch Tray, Ngô Quyền, TP Hải Phòng', 45000, 'anh html/images/images.jpg', 'Phần thường:45000|Phần đặc biệt:65000'),
71: ('Nem cua bể Bà Cụ', 'mon-chien', 'Đặc sản Hải Phòng', 'Chả nem giòn rụm, nhân thịt cua đậm đà, ăn kèm rau sống và nước chấm chua ngọt.', '179 P. Cầu Đất, Gia Viên, Hải Phòng, Việt Nam', 25000, 'anh html/images/nem-cua-be.jpg', ''),
72: ('Bún cá cay', 'mon-nuoc', 'Món ăn bình dân', 'Tô bún cá hấp dẫn cả sắc, hương, vị với phi lê cá chiên giòn bên trong mềm ngọt. Món ăn này dễ chiều vị giác trong tiết thu se lạnh.', '66 P. Lê Lợi, Gia Viên, Hải Phòng, Việt Nam', 35000, 'anh html/images/bun-ca-cay-hai-phong-o-ha-noi-12.jpg', 'Phần thường:35000|Phần đặc biệt:65000'),
73: ('Bánh mì que cay Hải Phòng', 'do-an-vat', 'Đặc sản Hải Phòng', 'Từ một món ăn dân dã, bánh mì que Hải Phòng hiện nay đã trở thành món ăn nổi tiếng hấp dẫn thực khách bốn phương.', 'Tiệm Bánh Mì Cay Ông Cuông - 184 P. Hàng Kênh, Lê Chân, Hải Phòng, Việt Nam', 5000, 'anh html/images/banh-mi-que-hai-phong-o-ha-noi-2.jpg', ''),
74: ('Sủi dìn, chè vừng', 'do-an-vat', 'Giải pháp cho mùa đông', 'Một bát sủi dìn, chè vừng nóng hổi có mùi thơm của gừng, vị bùi của lạc, dừa tươi, rất thích hợp để thưởng thức vào những ngày gió lạnh.', 'Quán Đông Dung - Số 163 Cầu Đất, Ngô Quyền', 20000, 'anh html/images/sui-din-thumb.jpg', ''),
75: ('Bánh bèo Hải Phòng', 'do-an-vat', 'Đặc sản Hải Phòng', 'Bánh bèo được bọc trong lá chuối, mềm dẻo, nhân đẫm thịt và có nước chấm độc đáo làm từ nước xương ninh nhừ.', 'Bánh bèo Lạch Tray - Số 294 Lạch Tray, Ngô Quyền', 30000, 'anh html/images/mon-ngon-hai-phong-6.jpg', ''),
76: ('Cà phê cốt dừa', 'do-uong', 'Thức uống mới lạ', 'Cà phê cốt dừa được đánh đều quyện cùng cốt dừa đặc sệt, thêm trân châu, thạch đen, dừa khô và dừa tươi nạo sợi.', 'Quán cô Hạnh - Số 130 Lam Sơn, Lê Chân', 15000, 'anh html/images/cach-pha-ca-phe-cot-dua.jpg', 'Cỡ nhỏ:15000|Cỡ to:60000'),
77: ('Cháo cay Hải Phòng', 'mon-nuoc', 'Cháo cay vừa miệng', 'Cháo cay Hải Phòng sánh mịn, nóng hổi, kết hợp cùng các loại topping thơm ngon và vị cay nồng đặc trưng.', 'Quán cháo Trần Bình Trọng: Số 17 Trần Bình Trọng, Ngô Quyền', 15000, 'anh html/images/mon-ngon-hai-phong-14.jpg', 'Cháo truyền thống:5000|Quẩy + ruốc:15000|Mộc nhĩ + thịt:25000|Tiết + lòng:30000'),
78: ('Nem chua An Thọ', 'do-an-vat', 'Đặc sản Hải Phòng', 'Nem chua An Thọ làm từ thịt và bì heo tươi ngon, lên men tự nhiên giòn sừn sựt, ăn kèm sung muối, dưa chuột muối.', 'Cửa hàng Thanh Thủy - Số 311 Phủ Thượng Đoạn, Hải An', 30000, 'anh html/images/mon-ngon-hai-phong-16.jpg', '');
```

- **Dòng 68:** Khai báo lệnh chèn nhiều dòng dữ liệu cùng lúc vào bảng `tb_foods`, chỉ rõ 8 cột sẽ nhận giá trị (bỏ qua `food_id` vì MySQL tự đánh số từ 1 đến 10 nhờ `AUTO_INCREMENT`).
- **Dòng 69:** Món mẫu #1 — **Hamburger bò phô mai**, thuộc danh mục `do-an-vat`, tag `'Best seller của quán'`, giá cơ bản `65000`, có 3 biến thể cỡ: `Tiêu chuẩn:65000`, `Cỡ lớn:85000`, `Cỡ nhỏ:45000`.
- **Dòng 70:** Món mẫu #2 — **Bánh đa cua Hải Phòng**, thuộc danh mục `mon-nuoc` (nên ra trang `thucdon.php` sẽ tự có thêm mục chọn Độ cay), giá cơ bản `45000`, có 2 biến thể: `Phần thường:45000`, `Phần đặc biệt:65000`.
- **Dòng 71:** Món mẫu #3 — **Nem cua bể Bà Cụ**, thuộc danh mục `mon-chien`, giá cơ bản `25000`, cột `food_options` là chuỗi rỗng `''` (không có menu chọn phần/cỡ).
- **Dòng 72:** Món mẫu #4 — **Bún cá cay**, thuộc danh mục `mon-nuoc` (có chọn Độ cay), giá cơ bản `35000`, có 2 biến thể: `Phần thường:35000`, `Phần đặc biệt:65000`.
- **Dòng 73:** Món mẫu #5 — **Bánh mì que cay Hải Phòng**, thuộc danh mục `do-an-vat`, giá cơ bản `5000`, không có tùy chọn biến thể (`''`).
- **Dòng 74:** Món mẫu #6 — **Sủi dìn, chè vừng**, thuộc danh mục `do-an-vat`, tag `'Giải pháp cho mùa đông'`, giá cơ bản `20000`, không có biến thể (`''`).
- **Dòng 75:** Món mẫu #7 — **Bánh bèo Hải Phòng**, thuộc danh mục `do-an-vat`, giá cơ bản `30000`, không có biến thể (`''`).
- **Dòng 76:** Món mẫu #8 — **Cà phê cốt dừa**, thuộc danh mục `do-uong`, tag `'Thức uống mới lạ'`, giá cơ bản `15000`, có 2 cỡ: `Cỡ nhỏ:15000`, `Cỡ to:60000`.
- **Dòng 77:** Món mẫu #9 — **Cháo cay Hải Phòng**, thuộc danh mục `mon-nuoc` (có chọn Độ cay), giá cơ bản `15000`, có tới 4 tùy chọn topping khác nhau cách nhau bởi dấu `|`: `Cháo truyền thống:5000`, `Quẩy + ruốc:15000`, `Mộc nhĩ + thịt:25000`, `Tiết + lòng:30000`.
- **Dòng 78:** Món mẫu #10 — **Nem chua An Thọ**, thuộc danh mục `do-an-vat`, giá cơ bản `30000`, không có biến thể (`''`), kết thúc câu lệnh `INSERT` bằng dấu chấm phẩy `;`.

---

### 3.2. Tệp 2: `includes/db.php` (Toàn bộ 21 dòng)

Tệp này là **cầu nối duy nhất giữa toàn bộ website PHP và máy chủ MySQL**. Tất cả các module (Hoàng Dũng, Đức Dũng, QA) đều gọi gián tiếp hoặc trực tiếp tới tệp này.

```php
1: <?php
2: global $conn;
3: 
4: function connect_db()
5: {
6:     global $conn;
7:     if (!$conn) {
8:         $conn = mysqli_connect('localhost', 'root', '', 'doof_food') or die('Can not connect to database');
9:         mysqli_set_charset($conn, 'utf8mb4');
10:     }
11: }
12: 
13: function disconnect_db()
14: {
15:     global $conn;
16:     if ($conn) {
17:         mysqli_close($conn);
18:         $conn = null;
19:     }
20: }
21: ?>
```

- **Dòng 1:** Thẻ mở mã nguồn PHP (`<?php`), báo cho máy chủ Apache/PHP bắt đầu biên dịch mã PHP.
- **Dòng 2:** Khai báo biến `$conn` ở phạm vi toàn cục (`global`), dùng để giữ đối tượng kết nối MySQL chia sẻ xuyên suốt giữa các hàm và các tệp trong cùng một lượt truy cập trang.
- **Dòng 3:** Dòng trống phân tách cho mã nguồn dễ đọc.
- **Dòng 4:** Khai báo hàm `connect_db()` (không cần tham số đầu vào) dùng để mở kết nối tới CSDL MySQL.
- **Dòng 5:** Dấu ngoặc nhọn mở thân hàm `connect_db()`.
- **Dòng 6:** Từ khóa `global $conn;` cho phép bên trong hàm `connect_db()` truy cập và thay đổi trực tiếp biến toàn cục `$conn` ở bên ngoài (nếu thiếu dòng này, PHP sẽ coi `$conn` là biến cục bộ riêng của hàm và biến ngoài hàm vẫn bị rỗng).
- **Dòng 7:** Kiểm tra `if (!$conn)`: chỉ mở kết nối mới khi `$conn` đang rỗng (`null`/chưa kết nối). Đây là cách tái sử dụng kết nối kiểu **Singleton đơn giản** — nếu trong 1 trang gọi `connect_db()` nhiều lần, nó sẽ không mở thừa nhiều kết nối tốn tài nguyên MySQL.
- **Dòng 8:** Gọi hàm `mysqli_connect('localhost', 'root', '', 'doof_food')` để kết nối tới MySQL cục bộ (`localhost`), tài khoản mặc định XAMPP (`root`), mật khẩu rỗng (`''`), vào CSDL `doof_food`. Nếu kết nối thất bại (ví dụ quên bật MySQL trong XAMPP), vế `or die('Can not connect to database')` sẽ dừng ngay chương trình và in thông báo lỗi ra trình duyệt.
- **Dòng 9:** Thiết lập bảng mã đường truyền giữa PHP và MySQL là `utf8mb4` để đọc/ghi dữ liệu tiếng Việt có dấu (như *"Bánh đa cua Hải Phòng"*) không bị lỗi font chữ.
- **Dòng 10:** Đóng khối lệnh `if (!$conn)`.
- **Dòng 11:** Đóng thân hàm `connect_db()`.
- **Dòng 12:** Dòng trống ngăn cách hai hàm.
- **Dòng 13:** Khai báo hàm `disconnect_db()` dùng để đóng kết nối MySQL và giải phóng tài nguyên sau khi truy vấn xong.
- **Dòng 14:** Dấu ngoặc nhọn mở thân hàm `disconnect_db()`.
- **Dòng 15:** Lấy quyền truy cập biến toàn cục `$conn` bên trong hàm.
- **Dòng 16:** Kiểm tra `if ($conn)`: chỉ tiến hành đóng nếu hiện đang có một kết nối mở hợp lệ (tránh lỗi đóng kết nối đã rỗng).
- **Dòng 17:** Gọi `mysqli_close($conn)` để chính thức đóng kết nối với máy chủ MySQL.
- **Dòng 18:** Gán lại `$conn = null;` để xóa tham chiếu kết nối cũ. Bước này rất quan trọng vì nếu về sau trong cùng request có hàm khác gọi lại `connect_db()`, điều kiện `if (!$conn)` ở dòng 7 sẽ đúng và mở lại kết nối mới trơn tru (nếu không đặt về `null`, `$conn` vẫn giữ đối tượng đã đóng và truy vấn sau sẽ lỗi).
- **Dòng 19:** Đóng khối lệnh `if ($conn)`.
- **Dòng 20:** Đóng thân hàm `disconnect_db()`.
- **Dòng 21:** Thẻ đóng mã nguồn PHP (`?>`).

---

### 3.3. Tệp 3: `includes/foods.php` (Toàn bộ 106 dòng)

Tệp này đóng vai trò **Data Access Layer (Lớp truy xuất dữ liệu)** cho bảng `tb_foods`, gom gọn 5 thao tác CRUD thành 5 hàm riêng biệt để `thucdon.php` và 4 trang `food-*.php` chỉ việc gọi hàm mà không phải viết lặp lại câu lệnh SQL.

#### Đoạn 1 (Dòng 1–20): Nạp kết nối DB & Hàm `get_all_foods()` (Lấy toàn bộ món ăn)

```php
1: <?php
2: require_once __DIR__ . '/db.php';
3: 
4: function get_all_foods()
5: {
6:     global $conn;
7:     connect_db();
8: 
9:     $sql = "select * from tb_foods";
10:     $query = mysqli_query($conn, $sql);
11:     $result = array();
12: 
13:     if ($query) {
14:         while ($row = mysqli_fetch_assoc($query)) {
15:             $result[] = $row;
16:         }
17:     }
18: 
19:     return $result;
20: }
```

- **Dòng 1:** Mở thẻ PHP.
- **Dòng 2:** Nạp tệp `db.php` đúng 1 lần duy nhất (`require_once`). Hằng số `__DIR__` luôn trả về đường dẫn tuyệt đối của thư mục chứa tệp hiện tại (`.../includes`), giúp đường dẫn `/db.php` không bao giờ bị lỗi dù `foods.php` được gọi từ thư mục nào.
- **Dòng 3:** Dòng trống ngăn cách.
- **Dòng 4:** Khai báo hàm `get_all_foods()` để lấy danh sách tất cả món ăn có trong bảng `tb_foods`.
- **Dòng 5:** Mở thân hàm `get_all_foods()`.
- **Dòng 6:** Truy cập biến kết nối toàn cục `$conn`.
- **Dòng 7:** Gọi `connect_db()` đảm bảo kết nối MySQL đã sẵn sàng trước khi gửi câu truy vấn.
- **Dòng 8:** Dòng trống ngăn cách phần kết nối với phần truy vấn.
- **Dòng 9:** Chuẩn bị câu lệnh SQL `"select * from tb_foods"` lấy toàn bộ các cột (`*`) và toàn bộ các dòng của bảng `tb_foods`.
- **Dòng 10:** Thực thi câu lệnh SQL qua `mysqli_query($conn, $sql)` và lưu đối tượng kết quả vào biến `$query`.
- **Dòng 11:** Khởi tạo sẵn một mảng rỗng `$result = array();` để chứa danh sách món ăn trả về (nếu bảng chưa có món nào, hàm vẫn trả về mảng rỗng `[]` an toàn thay vì `null`).
- **Dòng 12:** Dòng trống ngăn cách.
- **Dòng 13:** Kiểm tra `if ($query)` xem câu lệnh truy vấn có thực thi thành công hay không.
- **Dòng 14:** Vòng lặp `while ($row = mysqli_fetch_assoc($query))` đọc từng dòng bản ghi trong kết quả MySQL dưới dạng **mảng kết hợp (associative array)** — trong đó tên cột là khóa (ví dụ `$row['food_name']`, `$row['food_price']`). Khi hết dòng, hàm trả về `null` và vòng lặp tự dừng.
- **Dòng 15:** Đẩy từng bản ghi `$row` vào cuối mảng `$result` (cú pháp `$result[] = $row` tương đương `array_push`).
- **Dòng 16:** Đóng vòng lặp `while`.
- **Dòng 17:** Đóng khối lệnh `if ($query)`.
- **Dòng 18:** Dòng trống ngăn cách.
- **Dòng 19:** Trả mảng 2 chiều `$result` (danh sách toàn bộ món ăn) về cho nơi đã gọi hàm.
- **Dòng 20:** Đóng thân hàm `get_all_foods()`.

#### Đoạn 2 (Dòng 21–38): Hàm `get_food($food_id)` (Lấy chi tiết 1 món theo ID)

```php
21: 
22: function get_food($food_id)
23: {
24:     global $conn;
25:     connect_db();
26: 
27:     $food_id = (int)$food_id;
28:     $sql = "select * from tb_foods where food_id = {$food_id}";
29:     $query = mysqli_query($conn, $sql);
30:     $result = array();
31: 
32:     if ($query && mysqli_num_rows($query) > 0) {
33:         $row = mysqli_fetch_assoc($query);
34:         $result = $row;
35:     }
36: 
37:     return $result;
38: }
```

- **Dòng 21:** Dòng trống ngăn cách với hàm trên.
- **Dòng 22:** Khai báo hàm `get_food($food_id)` nhận vào mã món `$food_id` để lấy thông tin chi tiết của đúng 1 món ăn (dùng khi thêm giỏ hàng ở `thucdon.php` và khi mở trang sửa món `food-edit.php`).
- **Dòng 23:** Mở thân hàm `get_food()`.
- **Dòng 24:** Dùng biến kết nối toàn cục `$conn`.
- **Dòng 25:** Đảm bảo kết nối MySQL đã được mở.
- **Dòng 26:** Dòng trống ngăn cách.
- **Dòng 27:** Ép kiểu `(int)$food_id` sang số nguyên. Đây là bước lọc cực kỳ hữu ích giúp ngăn SQL Injection trên tham số số (nếu ai đó truyền `1 OR 1=1`, `(int)` sẽ ép về số nguyên `1`).
- **Dòng 28:** Tạo câu lệnh SQL tìm dòng có `food_id` khớp với `$food_id` vừa ép kiểu. Cặp ngoặc `{$food_id}` giúp chèn rõ ràng giá trị biến vào trong chuỗi ngoặc kép.
- **Dòng 29:** Chạy câu lệnh SQL qua `mysqli_query($conn, $sql)`.
- **Dòng 30:** Khởi tạo `$result = array();` (nếu không tìm thấy ID này trong DB, hàm sẽ trả về mảng rỗng, giúp bên gọi dễ kiểm tra bằng `empty($data)`).
- **Dòng 31:** Dòng trống ngăn cách.
- **Dòng 32:** Kiểm tra đồng thời 2 điều kiện: truy vấn thành công (`$query`) VÀ số bản ghi tìm được lớn hơn 0 (`mysqli_num_rows($query) > 0`).
- **Dòng 33:** Lấy dòng dữ liệu duy nhất đó dưới dạng mảng kết hợp lưu vào `$row`.
- **Dòng 34:** Gán mảng thông tin 1 món `$row` cho `$result`.
- **Dòng 35:** Đóng khối lệnh `if`.
- **Dòng 36:** Dòng trống ngăn cách.
- **Dòng 37:** Trả về mảng thông tin 1 món `$result` (hoặc mảng rỗng `[]` nếu không tồn tại).
- **Dòng 38:** Đóng thân hàm `get_food()`.

#### Đoạn 3 (Dòng 39–60): Hàm `add_food(...)` (Thêm món ăn mới vào CSDL)

```php
39: 
40: function add_food($food_name, $food_category, $food_tag, $food_desc, $food_address, $food_price, $food_image, $food_options)
41: {
42:     global $conn;
43:     connect_db();
44: 
45:     $food_name = addslashes($food_name);
46:     $food_category = addslashes($food_category);
47:     $food_tag = addslashes($food_tag);
48:     $food_desc = addslashes($food_desc);
49:     $food_address = addslashes($food_address);
50:     $food_price = (int)$food_price;
51:     $food_image = addslashes($food_image);
52:     $food_options = addslashes($food_options);
53: 
54:     $sql = "
55:         INSERT INTO tb_foods(food_name, food_category, food_tag, food_desc, food_address, food_price, food_image, food_options) VALUES
56:         ('$food_name', '$food_category', '$food_tag', '$food_desc', '$food_address', $food_price, '$food_image', '$food_options')
57:     ";
58:     $query = mysqli_query($conn, $sql);
59:     return $query;
60: }
```

- **Dòng 39:** Dòng trống ngăn cách.
- **Dòng 40:** Khai báo hàm `add_food(...)` nhận đủ 8 tham số tương ứng với 8 cột dữ liệu của bảng `tb_foods` (trừ `food_id` tự tăng).
- **Dòng 41:** Mở thân hàm `add_food()`.
- **Dòng 42:** Khai báo dùng biến kết nối toàn cục `$conn`.
- **Dòng 43:** Gọi `connect_db()` mở kết nối MySQL.
- **Dòng 44:** Dòng trống ngăn cách.
- **Dòng 45:** Dùng `addslashes()` thêm dấu gạch chéo ngược `\` trước các ký tự nháy đơn `'`, nháy kép `"` hoặc `\` trong `$food_name` để tránh vỡ cú pháp chuỗi SQL khi tên món có dấu nháy.
- **Dòng 46:** Tương tự, thoát ký tự đặc biệt cho `$food_category` bằng `addslashes()`.
- **Dòng 47:** Thoát ký tự đặc biệt cho `$food_tag` bằng `addslashes()`.
- **Dòng 48:** Thoát ký tự đặc biệt cho `$food_desc` (mô tả món thường dài, dễ chứa dấu nháy đơn/nháy kép) bằng `addslashes()`.
- **Dòng 49:** Thoát ký tự đặc biệt cho `$food_address` bằng `addslashes()`.
- **Dòng 50:** Ép kiểu `(int)$food_price` để bảo đảm giá cơ bản luôn là một số nguyên trước khi đưa vào cột `INT` của MySQL.
- **Dòng 51:** Thoát ký tự đặc biệt cho đường dẫn ảnh `$food_image` bằng `addslashes()`.
- **Dòng 52:** Thoát ký tự đặc biệt cho chuỗi tùy chọn `$food_options` bằng `addslashes()`.
- **Dòng 53:** Dòng trống ngăn cách.
- **Dòng 54:** Bắt đầu xây dựng chuỗi câu lệnh SQL nhiều dòng `$sql = "`.
- **Dòng 55:** Câu lệnh `INSERT INTO tb_foods(...) VALUES` liệt kê đúng 8 cột cần chèn dữ liệu.
- **Dòng 56:** Các giá trị tương ứng được nội suy vào chuỗi: 7 cột kiểu chuỗi đặt trong dấu nháy đơn `'...'`, riêng `$food_price` là số nguyên nên không bọc nháy đơn.
- **Dòng 57:** Đóng chuỗi câu lệnh SQL `";`.
- **Dòng 58:** Thực thi lệnh `INSERT` bằng `mysqli_query($conn, $sql)` — trả về `true` nếu thêm thành công, `false` nếu lỗi.
- **Dòng 59:** Trả kết quả boolean `$query` về cho nơi gọi hàm (`food-add.php`).
- **Dòng 60:** Đóng thân hàm `add_food()`.

#### Đoạn 4 (Dòng 61–91): Hàm `edit_food(...)` (Cập nhật thông tin 1 món ăn)

```php
61: 
62: function edit_food($food_id, $food_name, $food_category, $food_tag, $food_desc, $food_address, $food_price, $food_image, $food_options)
63: {
64:     global $conn;
65:     connect_db();
66: 
67:     $food_id = (int)$food_id;
68:     $food_name = addslashes($food_name);
69:     $food_category = addslashes($food_category);
70:     $food_tag = addslashes($food_tag);
71:     $food_desc = addslashes($food_desc);
72:     $food_address = addslashes($food_address);
73:     $food_price = (int)$food_price;
74:     $food_image = addslashes($food_image);
75:     $food_options = addslashes($food_options);
76: 
77:     $sql = "
78:         UPDATE tb_foods SET
79:         food_name = '$food_name',
80:         food_category = '$food_category',
81:         food_tag = '$food_tag',
82:         food_desc = '$food_desc',
83:         food_address = '$food_address',
84:         food_price = $food_price,
85:         food_image = '$food_image',
86:         food_options = '$food_options'
87:         WHERE food_id = $food_id
88:     ";
89:     $query = mysqli_query($conn, $sql);
90:     return $query;
91: }
```

- **Dòng 61:** Dòng trống ngăn cách.
- **Dòng 62:** Khai báo hàm `edit_food(...)` nhận 9 tham số: mã món `$food_id` cần sửa cộng với 8 cột giá trị mới.
- **Dòng 63:** Mở thân hàm `edit_food()`.
- **Dòng 64:** Truy cập biến toàn cục `$conn`.
- **Dòng 65:** Gọi `connect_db()` đảm bảo kết nối MySQL đang mở.
- **Dòng 66:** Dòng trống ngăn cách.
- **Dòng 67:** Ép kiểu `(int)$food_id` sang số nguyên để an toàn khi ghép vào mệnh đề `WHERE`.
- **Dòng 68:** Xử lý ký tự nháy trong `$food_name` bằng `addslashes()`.
- **Dòng 69:** Xử lý ký tự nháy trong `$food_category` bằng `addslashes()`.
- **Dòng 70:** Xử lý ký tự nháy trong `$food_tag` bằng `addslashes()`.
- **Dòng 71:** Xử lý ký tự nháy trong `$food_desc` bằng `addslashes()`.
- **Dòng 72:** Xử lý ký tự nháy trong `$food_address` bằng `addslashes()`.
- **Dòng 73:** Ép kiểu `$food_price` sang số nguyên `(int)`.
- **Dòng 74:** Xử lý ký tự nháy trong `$food_image` bằng `addslashes()`.
- **Dòng 75:** Xử lý ký tự nháy trong `$food_options` bằng `addslashes()`.
- **Dòng 76:** Dòng trống ngăn cách.
- **Dòng 77:** Bắt đầu chuỗi lệnh SQL `$sql = "`.
- **Dòng 78:** Khai báo lệnh cập nhật bảng `UPDATE tb_foods SET`.
- **Dòng 79:** Gán cột `food_name` bằng giá trị mới `'$food_name'`.
- **Dòng 80:** Gán cột `food_category` bằng giá trị mới `'$food_category'`.
- **Dòng 81:** Gán cột `food_tag` bằng giá trị mới `'$food_tag'`.
- **Dòng 82:** Gán cột `food_desc` bằng giá trị mới `'$food_desc'`.
- **Dòng 83:** Gán cột `food_address` bằng giá trị mới `'$food_address'`.
- **Dòng 84:** Gán cột `food_price` bằng số nguyên `$food_price` (không có dấu nháy).
- **Dòng 85:** Gán cột `food_image` bằng giá trị mới `'$food_image'`.
- **Dòng 86:** Gán cột `food_options` bằng giá trị mới `'$food_options'` (dòng cuối phần `SET` không có dấu phẩy).
- **Dòng 87:** Mệnh đề điều kiện `WHERE food_id = $food_id` cực kỳ quan trọng: chỉ cập nhật đúng 1 món có mã `$food_id` (nếu quên `WHERE`, toàn bộ món trong bảng sẽ bị ghi đè giống hệt nhau).
- **Dòng 88:** Kết thúc chuỗi SQL `";`.
- **Dòng 89:** Gửi lệnh `UPDATE` lên MySQL bằng `mysqli_query($conn, $sql)`.
- **Dòng 90:** Trả kết quả `true`/`false` về cho trang `food-edit.php`.
- **Dòng 91:** Đóng thân hàm `edit_food()`.

#### Đoạn 5 (Dòng 92–106): Hàm `delete_food($food_id)` (Xóa món ăn khỏi CSDL)

```php
92: 
93: function delete_food($food_id)
94: {
95:     global $conn;
96:     connect_db();
97: 
98:     $food_id = (int)$food_id;
99:     $sql = "
100:         DELETE FROM tb_foods
101:         WHERE food_id = $food_id
102:     ";
103:     $query = mysqli_query($conn, $sql);
104:     return $query;
105: }
106: ?>
```

- **Dòng 92:** Dòng trống ngăn cách.
- **Dòng 93:** Khai báo hàm `delete_food($food_id)` nhận mã món cần xóa.
- **Dòng 94:** Mở thân hàm `delete_food()`.
- **Dòng 95:** Lấy biến toàn cục `$conn`.
- **Dòng 96:** Mở kết nối MySQL nếu chưa kết nối.
- **Dòng 97:** Dòng trống ngăn cách.
- **Dòng 98:** Ép kiểu `$food_id` thành số nguyên `(int)` để phòng ngừa truyền chuỗi phá hoại vào `WHERE`.
- **Dòng 99:** Mở chuỗi SQL `$sql = "`.
- **Dòng 100:** Khai báo lệnh xóa bản ghi từ bảng `tb_foods` (`DELETE FROM tb_foods`).
- **Dòng 101:** Điều kiện `WHERE food_id = $food_id` giới hạn chỉ xóa duy nhất dòng có ID khớp.
- **Dòng 102:** Đóng chuỗi SQL `";`.
- **Dòng 103:** Thực thi lệnh `DELETE` qua `mysqli_query($conn, $sql)`.
- **Dòng 104:** Trả kết quả `true`/`false` về cho `food-delete.php`.
- **Dòng 105:** Đóng thân hàm `delete_food()`.
- **Dòng 106:** Thẻ đóng mã PHP (`?>`).

---
### 3.4. Tệp 4: `thucdon.php` (Toàn bộ 162 dòng)

Đây là trang quan trọng và phức tạp nhất của Hoàng Dũng — vừa đóng vai trò **hiển thị thực đơn động từ MySQL**, vừa **lọc/tìm kiếm**, vừa **xử lý thêm món (kèm size/độ cay) vào giỏ hàng `$_SESSION['cart']`** để chuyển dữ liệu sang cho trang `giohang.php` của QA.

#### Đoạn 1 (Dòng 1–30): Khởi tạo, kiểm tra POST thêm vào giỏ, tách biến thể và độ cay

```php
1: <?php
2: require_once 'includes/auth.php';
3: require_once 'includes/foods.php';
4: 
5: $page_title = 'Thực đơn - Doof Food';
6: 
7: if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['add_to_cart'])) {
8:     $food_id = isset($_POST['food_id']) ? (int)$_POST['food_id'] : 0;
9:     $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
10:     if ($quantity < 1) {
11:         $quantity = 1;
12:     }
13: 
14:     $food = get_food($food_id);
15:     if (!empty($food)) {
16:         $opt_label = 'Mặc định';
17:         $price = (int)$food['food_price'];
18: 
19:         if (!empty($_POST['food_option'])) {
20:             $parts = explode(':', $_POST['food_option']);
21:             if (count($parts) === 2) {
22:                 $opt_label = $parts[0];
23:                 $price = (int)$parts[1];
24:             }
25:         }
26: 
27:         if (!empty($_POST['spice_level'])) {
28:             $opt_label .= ' - ' . $_POST['spice_level'];
29:         }
30: 
```

- **Dòng 1:** Mở thẻ PHP.
- **Dòng 2:** Nạp `includes/auth.php` (của Đức Dũng) để tự động gọi `session_start()` ngay từ đầu — điều kiện bắt buộc để đọc và ghi mảng `$_SESSION['cart']`. (Lưu ý: trang thực đơn công khai cho mọi khách xem nên **không** gọi `redirect_if_not_logged_in()`).
- **Dòng 3:** Nạp `includes/foods.php` (của Hoàng Dũng) để sử dụng hai hàm `get_food()` và `get_all_foods()`.
- **Dòng 4:** Dòng trống ngăn cách.
- **Dòng 5:** Gán tiêu đề tab trình duyệt `$page_title = 'Thực đơn - Doof Food';` — biến này sẽ được `layouts/main.php` in vào thẻ `<title>` ở cuối trang.
- **Dòng 6:** Dòng trống ngăn cách.
- **Dòng 7:** Kiểm tra xem người dùng có vừa nhấn nút **"+ Thêm vào giỏ hàng"** không: yêu cầu phương thức HTTP phải là `POST` (`$_SERVER['REQUEST_METHOD'] === 'POST'`) VÀ có gửi kèm trường `add_to_cart` không rỗng (`!empty($_POST['add_to_cart'])`).
- **Dòng 8:** Lấy `food_id` từ dữ liệu form `$_POST`: nếu có thì ép sang số nguyên `(int)`, ngược lại gán mặc định `0`.
- **Dòng 9:** Lấy số lượng `quantity` từ form: nếu có thì ép sang `(int)`, nếu thiếu thì gán mặc định `1`.
- **Dòng 10:** Kiểm tra nếu người dùng cố nhập số lượng nhỏ hơn 1 (ví dụ `0` hoặc `-5`).
- **Dòng 11:** Ép `$quantity = 1;` để không bao giờ thêm món có số lượng âm hoặc bằng 0 vào giỏ.
- **Dòng 12:** Đóng khối `if ($quantity < 1)`.
- **Dòng 13:** Dòng trống ngăn cách.
- **Dòng 14:** Gọi hàm `get_food($food_id)` truy vấn MySQL để kiểm tra món ăn có thực sự tồn tại trong bảng `tb_foods` hay không và lấy thông tin gốc (`food_name`, `food_price`...).
- **Dòng 15:** Kiểm tra `if (!empty($food))`: chỉ xử lý thêm vào giỏ khi tìm thấy món hợp lệ trong CSDL.
- **Dòng 16:** Đặt nhãn tùy chọn mặc định là `'Mặc định'` (dùng cho những món không có biến thể như Nem cua bể, Bánh mì que cay...).
- **Dòng 17:** Đặt giá mặc định bằng giá cơ bản `food_price` lấy từ CSDL (ép kiểu `int`).
- **Dòng 18:** Dòng trống ngăn cách.
- **Dòng 19:** Kiểm tra xem người dùng có chọn biến thể cỡ/phần không (`!empty($_POST['food_option'])`, ví dụ chuỗi gửi lên là `"Phần đặc biệt:65000"`).
- **Dòng 20:** Dùng `explode(':', $_POST['food_option'])` để tách chuỗi theo dấu hai chấm `:` thành mảng `$parts` gồm 2 phần tử (`$parts[0] = "Phần đặc biệt"`, `$parts[1] = "65000"`).
- **Dòng 21:** Kiểm tra `if (count($parts) === 2)` để bảo đảm chuỗi đúng định dạng gồm đúng 2 vế (Tên và Giá) rồi mới lấy.
- **Dòng 22:** Ghi đè nhãn tùy chọn `$opt_label` bằng tên biến thể `$parts[0]` (ví dụ `"Phần đặc biệt"`).
- **Dòng 23:** Ghi đè giá `$price` bằng giá biến thể `$parts[1]` đã ép sang số nguyên (ví dụ `65000`).
- **Dòng 24:** Đóng khối `if (count($parts) === 2)`.
- **Dòng 25:** Đóng khối `if (!empty($_POST['food_option']))`.
- **Dòng 26:** Dòng trống ngăn cách.
- **Dòng 27:** Kiểm tra xem món đó có gửi kèm lựa chọn độ cay `spice_level` không (dành riêng cho danh mục `mon-nuoc` như Bánh đa cua, Bún cá cay, Cháo cay).
- **Dòng 28:** Nối thêm `' - '` và mức độ cay vào cuối `$opt_label` bằng toán tử `.=` (ví dụ: `"Phần đặc biệt - Cay vừa"` hoặc `"Mặc định - Ít cay"`).
- **Dòng 29:** Đóng khối `if (!empty($_POST['spice_level']))`.
- **Dòng 30:** Dòng trống ngăn cách trước đoạn lưu vào Session.

#### Đoạn 2 (Dòng 31–65): Ghi `$_SESSION['cart']`, Chuyển hướng PRG, Lấy danh sách món & Mở bộ đệm HTML

```php
31:         if (!isset($_SESSION['cart'])) {
32:             $_SESSION['cart'] = array();
33:         }
34: 
35:         $key = $food_id . '_' . md5($opt_label);
36:         if (isset($_SESSION['cart'][$key])) {
37:             $_SESSION['cart'][$key]['quantity'] += $quantity;
38:         } else {
39:             $_SESSION['cart'][$key] = array(
40:                 'food_id' => $food['food_id'],
41:                 'food_name' => $food['food_name'],
42:                 'food_option' => $opt_label,
43:                 'price' => $price,
44:                 'quantity' => $quantity
45:             );
46:         }
47:     }
48: 
49:     $redirect_url = 'thucdon.php?added=1';
50:     if (!empty($_POST['current_cat'])) {
51:         $redirect_url .= '&cat=' . urlencode($_POST['current_cat']);
52:     }
53:     disconnect_db();
54:     header('Location: ' . $redirect_url);
55:     exit;
56: }
57: 
58: $foods = get_all_foods();
59: disconnect_db();
60: 
61: $cat = isset($_GET['cat']) ? $_GET['cat'] : 'all';
62: $q = trim($_GET['q'] ?? '');
63: 
64: ob_start();
65: ?>
```

- **Dòng 31:** Kiểm tra xem giỏ hàng `$_SESSION['cart']` đã được khởi tạo trong phiên làm việc hiện tại chưa.
- **Dòng 32:** Nếu chưa tồn tại, khởi tạo `$_SESSION['cart']` là một mảng rỗng `array()`.
- **Dòng 33:** Đóng khối `if (!isset($_SESSION['cart']))`.
- **Dòng 34:** Dòng trống ngăn cách.
- **Dòng 35:** Tạo **khóa duy nhất `$key`** cho dòng hàng trong giỏ bằng cách ghép `$food_id`, dấu gạch dưới `_`, và mã băm `md5($opt_label)`. **Ý nghĩa cực hay:** Cùng một món Bún cá cay (`food_id = 4`), nếu khách đặt 1 tô *"Phần thường - Ít cay"* và 1 tô *"Phần đặc biệt - Nhiều cay"*, hai chuỗi `$opt_label` khác nhau → tạo ra 2 mã `md5` khác nhau → tách thành **2 dòng riêng biệt** trong giỏ hàng; còn nếu đặt trùng y hệt cả món lẫn tùy chọn → ra cùng 1 `$key` để cộng dồn số lượng!
- **Dòng 36:** Kiểm tra xem khóa `$key` (cùng món + cùng y hệt biến thể & độ cay) đã có trong giỏ hàng chưa.
- **Dòng 37:** Nếu đã có rồi thì **cộng dồn** số lượng mới vào `$_SESSION['cart'][$key]['quantity'] += $quantity;` thay vì tạo dòng trùng lặp.
- **Dòng 38:** Ngược lại (`else`), nếu đây là tổ hợp món + biến thể lần đầu thêm vào giỏ:
- **Dòng 39:** Gán cho `$_SESSION['cart'][$key]` một mảng kết hợp gồm đúng 5 trường thống nhất với trang `giohang.php` (của QA):
- **Dòng 40:** `'food_id' => $food['food_id']` — lưu mã ID món ăn từ CSDL.
- **Dòng 41:** `'food_name' => $food['food_name']` — lưu tên món để hiển thị ở giỏ hàng và lưu vào đơn hàng.
- **Dòng 42:** `'food_option' => $opt_label` — lưu chuỗi mô tả biến thể + độ cay đã chọn.
- **Dòng 43:** `'price' => $price` — lưu đơn giá của biến thể đó.
- **Dòng 44:** `'quantity' => $quantity` — lưu số lượng đặt mua.
- **Dòng 45:** Đóng khai báo mảng phần tử giỏ hàng `);`.
- **Dòng 46:** Đóng khối `else`.
- **Dòng 47:** Đóng khối `if (!empty($food))` (mở ở dòng 15).
- **Dòng 48:** Dòng trống ngăn cách.
- **Dòng 49:** Bắt đầu chuẩn bị đường dẫn chuyển hướng theo mẫu **PRG (Post-Redirect-Get)**: `'thucdon.php?added=1'` (tham số `added=1` dùng để hiển thị dòng thông báo xanh *"Đã thêm món vào giỏ hàng!"* sau khi tải lại trang).
- **Dòng 50:** Kiểm tra xem trước lúc bấm thêm giỏ, người dùng có đang lọc theo một danh mục nào đó không (truyền qua input ẩn `current_cat`).
- **Dòng 51:** Nếu có thì nối thêm `&cat=...` vào URL chuyển hướng, dùng `urlencode()` để mã hóa an toàn cho URL — giúp khách sau khi bấm thêm giỏ vẫn **ở nguyên tab danh mục đang xem** chứ không bị nhảy về tab "Tất cả".
- **Dòng 52:** Đóng khối `if (!empty($_POST['current_cat']))`.
- **Dòng 53:** Đóng kết nối MySQL bằng `disconnect_db()` trước khi chuyển hướng.
- **Dòng 54:** Gửi HTTP Header `Location:` yêu cầu trình duyệt chuyển hướng (GET) sang `$redirect_url`.
- **Dòng 55:** Gọi `exit;` để dừng ngay kịch bản PHP hiện tại, tránh chạy thừa code truy vấn ở phía dưới sau khi đã chuyển hướng.
- **Dòng 56:** Đóng toàn bộ khối xử lý `POST` (mở từ dòng 7).
- **Dòng 57:** Dòng trống ngăn cách giữa luồng `POST` và luồng hiển thị `GET`.
- **Dòng 58:** Gọi hàm `get_all_foods()` lấy toàn bộ danh sách món ăn từ bảng `tb_foods` lưu vào mảng `$foods`.
- **Dòng 59:** Đóng ngay kết nối MySQL bằng `disconnect_db()` vì toàn bộ dữ liệu đã lấy xong về biến PHP `$foods`.
- **Dòng 60:** Dòng trống ngăn cách.
- **Dòng 61:** Lấy danh mục đang chọn trên URL `$_GET['cat']`; nếu không có trên URL thì mặc định là `'all'` (hiển thị tất cả món).
- **Dòng 62:** Lấy từ khóa tìm kiếm trên URL `$_GET['q']` (toán tử `?? ''` trả về rỗng nếu chưa có `q`), đồng thời dùng `trim()` cắt bỏ khoảng trắng thừa hai đầu.
- **Dòng 63:** Dòng trống ngăn cách.
- **Dòng 64:** Gọi `ob_start();` bật bộ đệm xuất (Output Buffering) — mọi đoạn HTML từ dòng 66 đến dòng 158 sẽ được gom vào bộ nhớ tạm chứ chưa gửi thẳng ra trình duyệt.
- **Dòng 65:** Đóng thẻ PHP `?>` để chuyển sang viết mã HTML trộn PHP.

#### Đoạn 3 (Dòng 66–98): Tiêu đề, Thông báo thêm giỏ, Form tìm kiếm, Nút lọc danh mục & Lọc vòng lặp

```php
66: <section id="menu" class="food-menu">
67:     <h2>Thực đơn của chúng tôi</h2>
68:     <p>Khám phá những món ăn tươi ngon của Hải Phòng</p>
69: 
70:     <?php if (!empty($_GET['added'])): ?>
71:         <p style="color:green; font-weight:bold;">Đã thêm món vào giỏ hàng! <a href="giohang.php">Xem giỏ hàng</a></p>
72:     <?php endif; ?>
73: 
74:     <form method="get" action="thucdon.php" style="margin: 10px 0 14px;">
75:         <input type="hidden" name="cat" value="<?= htmlspecialchars($cat) ?>">
76:         <input type="text" name="q" placeholder="Tìm món ăn..." value="<?= htmlspecialchars($q) ?>">
77:         <button type="submit">Tìm kiếm</button>
78:     </form>
79: 
80:     <div>
81:         <a href="thucdon.php?cat=all" class="category-btn <?= $cat === 'all' ? 'active' : '' ?>">Tất cả</a>
82:         <a href="thucdon.php?cat=mon-nuoc" class="category-btn <?= $cat === 'mon-nuoc' ? 'active' : '' ?>">Món nước</a>
83:         <a href="thucdon.php?cat=mon-chien" class="category-btn <?= $cat === 'mon-chien' ? 'active' : '' ?>">Món chiên</a>
84:         <a href="thucdon.php?cat=do-uong" class="category-btn <?= $cat === 'do-uong' ? 'active' : '' ?>">Đồ uống</a>
85:         <a href="thucdon.php?cat=do-an-vat" class="category-btn <?= $cat === 'do-an-vat' ? 'active' : '' ?>">Đồ ăn vặt</a>
86:     </div>
87: 
88:     <div class="food-list">
89:         <?php foreach ($foods as $food):
90:             if ($cat !== 'all' && $food['food_category'] !== $cat) continue;
91:             if ($q !== '') {
92:                 if (strpos(strtolower($food['food_name']), strtolower($q)) === false) continue;
93:             }
94:             $options = array();
95:             if (!empty($food['food_options'])) {
96:                 $options = explode('|', $food['food_options']);
97:             }
98:         ?>
```

- **Dòng 66:** Mở thẻ `<section id="menu" class="food-menu">` bao bọc toàn bộ khu vực thực đơn (áp dụng CSS từ `style.css`).
- **Dòng 67:** In tiêu đề chính `<h2>Thực đơn của chúng tôi</h2>`.
- **Dòng 68:** In câu mô tả phụ dưới tiêu đề.
- **Dòng 69:** Dòng trống phân tách.
- **Dòng 70:** Kiểm tra nếu URL có tham số `?added=1` (sau khi vừa chuyển hướng từ dòng 54) thì hiển thị thông báo bên dưới.
- **Dòng 71:** In dòng chữ màu xanh đậm *"Đã thêm món vào giỏ hàng!"* kèm liên kết `<a href="giohang.php">Xem giỏ hàng</a>` dẫn thẳng sang trang giỏ hàng của QA.
- **Dòng 72:** Kết thúc điều kiện `if` theo cú pháp xen kẽ HTML (`endif;`).
- **Dòng 73:** Dòng trống phân tách.
- **Dòng 74:** Mở form tìm kiếm gửi bằng phương thức `GET` về chính `thucdon.php` (để tham số `?cat=...&q=...` hiện rõ trên thanh địa chỉ URL, dễ chia sẻ hoặc F5).
- **Dòng 75:** Trường ẩn `<input type="hidden" name="cat">` giữ nguyên danh mục đang chọn khi người dùng bấm nút Tìm kiếm (tìm trong phạm vi danh mục đang chọn), dùng `htmlspecialchars()` chống XSS.
- **Dòng 76:** Ô nhập từ khóa tìm kiếm `name="q"`, giữ lại giá trị vừa tìm qua thuộc tính `value="<?= htmlspecialchars($q) ?>"` (thẻ `<?= ... ?>` là viết tắt của `<?php echo ... ?>`).
- **Dòng 77:** Nút gửi form tìm kiếm `<button type="submit">Tìm kiếm</button>`.
- **Dòng 78:** Đóng form tìm kiếm `</form>`.
- **Dòng 79:** Dòng trống phân tách.
- **Dòng 80:** Mở thẻ `<div>` chứa thanh 5 nút lọc danh mục.
- **Dòng 81:** Nút lọc **Tất cả** trỏ tới `thucdon.php?cat=all`. Toán tử ba ngôi `$cat === 'all' ? 'active' : ''` tự động gắn class CSS `active` làm nổi bật nút nếu đang chọn `all`.
- **Dòng 82:** Nút lọc **Món nước** trỏ tới `thucdon.php?cat=mon-nuoc`, gắn class `active` khi `$cat === 'mon-nuoc'`.
- **Dòng 83:** Nút lọc **Món chiên** trỏ tới `thucdon.php?cat=mon-chien`, gắn class `active` khi `$cat === 'mon-chien'`.
- **Dòng 84:** Nút lọc **Đồ uống** trỏ tới `thucdon.php?cat=do-uong`, gắn class `active` khi `$cat === 'do-uong'`.
- **Dòng 85:** Nút lọc **Đồ ăn vặt** trỏ tới `thucdon.php?cat=do-an-vat`, gắn class `active` khi `$cat === 'do-an-vat'`.
- **Dòng 86:** Đóng thẻ `</div>` của thanh danh mục.
- **Dòng 87:** Dòng trống phân tách.
- **Dòng 88:** Mở vùng lưới `<div class="food-list">` chứa tất cả các thẻ món ăn.
- **Dòng 89:** Bắt đầu vòng lặp `foreach ($foods as $food):` duyệt lần lượt từng món ăn trong mảng `$foods` lấy từ CSDL.
- **Dòng 90:** **Bộ lọc danh mục:** Nếu người dùng không chọn `'all'` VÀ danh mục của món hiện tại khác `$cat`, gọi `continue;` để bỏ qua món này và sang món tiếp theo.
- **Dòng 91:** **Bộ lọc tìm kiếm:** Kiểm tra nếu người dùng có nhập từ khóa tìm kiếm (`$q !== ''`).
- **Dòng 92:** Chuyển cả tên món và từ khóa về chữ thường bằng `strtolower()` rồi dùng `strpos(...)` tìm vị trí xuất hiện của `$q` trong tên món. Phải so sánh chặt `=== false` (vì nếu tìm thấy ở ngay ký tự đầu tiên, `strpos` trả về vị trí `0`, dễ bị hiểu nhầm là `false` nếu dùng `==`). Nếu không chứa từ khóa thì `continue;` bỏ qua món này.
- **Dòng 93:** Đóng khối `if ($q !== '')`.
- **Dòng 94:** Khởi tạo mảng rỗng `$options = array();` để chứa danh sách các tùy chọn cỡ/phần của riêng món đang duyệt.
- **Dòng 95:** Kiểm tra xem cột `food_options` của món này có dữ liệu hay không.
- **Dòng 96:** Nếu có, dùng `explode('|', $food['food_options'])` tách chuỗi theo dấu gạch đứng `|` (ví dụ `"Phần thường:45000|Phần đặc biệt:65000"` → `["Phần thường:45000", "Phần đặc biệt:65000"]`).
- **Dòng 97:** Đóng khối `if (!empty($food['food_options']))`.
- **Dòng 98:** Đóng thẻ PHP `?>` để bắt đầu in HTML cho thẻ món ăn hiện tại.

#### Đoạn 4 (Dòng 99–132): Hiển thị thẻ món ăn `<article class="food-card">` & Dropdown chọn phần/size

```php
99:             <article class="food-card">
100:                 <form method="post" action="thucdon.php" style="display:flex; flex-direction:column; height:100%;">
101:                     <input type="hidden" name="food_id" value="<?= $food['food_id'] ?>">
102:                     <input type="hidden" name="current_cat" value="<?= htmlspecialchars($cat) ?>">
103:                     <div class="food-image">
104:                         <img width="400px" src="<?= htmlspecialchars($food['food_image']) ?>" alt="<?= htmlspecialchars($food['food_name']) ?>">
105:                     </div>
106:                     <div class="food-info">
107:                         <?php if (!empty($food['food_tag'])): ?>
108:                             <span class="food-tag"><?= htmlspecialchars($food['food_tag']) ?></span>
109:                         <?php endif; ?>
110:                         <h3><?= htmlspecialchars($food['food_name']) ?></h3>
111:                         <p class="food-description"><?= htmlspecialchars($food['food_desc']) ?></p>
112:                         <p class="food-address">
113:                             <strong>Địa chỉ: </strong>
114:                             <span><?= htmlspecialchars($food['food_address']) ?></span>
115:                         </p>
116: 
117:                         <?php if (!empty($options)): ?>
118:                             <div class="food-option">
119:                                 <label>Chọn phần:</label>
120:                                 <select name="food_option">
121:                                     <?php foreach ($options as $opt):
122:                                         $p = explode(':', $opt);
123:                                         if (count($p) === 2):
124:                                     ?>
125:                                         <option value="<?= htmlspecialchars($opt) ?>">
126:                                             <?= htmlspecialchars($p[0]) ?> - <?= number_format((int)$p[1], 0, ',', '.') ?>đ
127:                                         </option>
128:                                     <?php endif; endforeach; ?>
129:                                 </select>
130:                             </div>
131:                         <?php endif; ?>
132: 
```

- **Dòng 99:** Mở thẻ `<article class="food-card">` đại diện cho 1 ô sản phẩm món ăn.
- **Dòng 100:** Mỗi thẻ món ăn là **1 biểu mẫu `<form method="post" action="thucdon.php">` độc lập** (nhờ đó bấm thêm món nào chỉ gửi đúng dữ liệu của món đó). CSS inline `display:flex; flex-direction:column; height:100%;` giúp phần giá và nút ở đáy thẻ luôn căn thẳng hàng nhau.
- **Dòng 101:** Trường ẩn gửi kèm `food_id` của món hiện tại để đoạn xử lý POST ở dòng 8 biết khách đang thêm món nào.
- **Dòng 102:** Trường ẩn gửi kèm `current_cat` (danh mục đang lọc) để sau khi thêm giỏ, dòng 50–52 chuyển hướng quay lại đúng danh mục đó.
- **Dòng 103:** Mở hộp chứa ảnh `<div class="food-image">`.
- **Dòng 104:** In thẻ hình ảnh `<img>` với `src` là đường dẫn ảnh `food_image` và `alt` là tên món `food_name` (đều bọc `htmlspecialchars()` để an toàn HTML).
- **Dòng 105:** Đóng thẻ `<div class="food-image">`.
- **Dòng 106:** Mở vùng thông tin chi tiết món `<div class="food-info">`.
- **Dòng 107:** Kiểm tra nếu món có nhãn nổi bật (`food_tag` không rỗng) thì mới vẽ thẻ tag.
- **Dòng 108:** In nhãn tag nổi bật trong `<span class="food-tag">` (ví dụ: *"Đặc sản Hải Phòng"*).
- **Dòng 109:** Đóng điều kiện `if` cho `food_tag`.
- **Dòng 110:** In tên món ăn bằng thẻ tiêu đề `<h3>`.
- **Dòng 111:** In mô tả món ăn trong đoạn `<p class="food-description">`.
- **Dòng 112:** Mở đoạn hiển thị địa chỉ quán `<p class="food-address">`.
- **Dòng 113:** In chữ đậm `Địa chỉ: `.
- **Dòng 114:** In địa chỉ quán `food_address` đã xử lý `htmlspecialchars()`.
- **Dòng 115:** Đóng thẻ `</p>` địa chỉ.
- **Dòng 116:** Dòng trống phân tách.
- **Dòng 117:** Kiểm tra `if (!empty($options))`: chỉ hiển thị ô chọn phần/cỡ đối với những món có dữ liệu `food_options` (ví dụ Hamburger, Bánh đa cua, Bún cá cay, Cà phê cốt dừa, Cháo cay).
- **Dòng 118:** Mở khung `<div class="food-option">`.
- **Dòng 119:** In nhãn `<label>Chọn phần:</label>`.
- **Dòng 120:** Mở danh sách thả xuống `<select name="food_option">` (giá trị người dùng chọn sẽ gửi về `$_POST['food_option']` ở dòng 19).
- **Dòng 121:** Duyệt từng chuỗi con `$opt` trong mảng `$options` (ví dụ `"Phần thường:45000"`).
- **Dòng 122:** Dùng `explode(':', $opt)` tách `$opt` thành mảng `$p` gồm tên biến thể `$p[0]` và giá `$p[1]`.
- **Dòng 123:** Kiểm tra `if (count($p) === 2)` để bỏ qua các chuỗi bị nhập sai định dạng (thiếu dấu `:`).
- **Dòng 124:** Đóng thẻ PHP `?>` để in thẻ `<option>`.
- **Dòng 125:** Tạo thẻ `<option>` có thuộc tính `value` chứa nguyên chuỗi `"Tên:Giá"` (ví dụ `value="Phần thường:45000"`).
- **Dòng 126:** Văn bản hiển thị đẹp mắt cho người dùng thấy: Tên biến thể + dấu `-` + giá định dạng kiểu Việt Nam ngăn cách hàng nghìn bằng dấu chấm (`number_format((int)$p[1], 0, ',', '.')` biến `45000` thành `45.000`) + chữ `đ`.
- **Dòng 127:** Đóng thẻ `</option>`.
- **Dòng 128:** Kết thúc đồng thời `endif;` (của dòng 123) và `endforeach;` (của dòng 121).
- **Dòng 129:** Đóng thẻ `</select>`.
- **Dòng 130:** Đóng thẻ `<div class="food-option">`.
- **Dòng 131:** Đóng khối `if (!empty($options))`.
- **Dòng 132:** Dòng trống phân tách.

#### Đoạn 5 (Dòng 133–162): Chọn độ cay (`mon-nuoc`), Số lượng, Giá, Nút thêm giỏ & Gắn vào Layout

```php
133:                         <?php if ($food['food_category'] === 'mon-nuoc'): ?>
134:                             <div class="food-option">
135:                                 <label>Độ cay:</label>
136:                                 <select name="spice_level">
137:                                     <option value="Không cay">Không cay</option>
138:                                     <option value="Ít cay">Ít cay</option>
139:                                     <option value="Cay vừa">Cay vừa</option>
140:                                     <option value="Nhiều cay">Nhiều cay</option>
141:                                 </select>
142:                             </div>
143:                         <?php endif; ?>
144: 
145:                         <div class="food-option">
146:                             <label>Số lượng:</label>
147:                             <input type="number" name="quantity" min="1" value="1">
148:                         </div>
149:                     </div>
150:                     <div class="food-bottom">
151:                         <p class="food-price"><?= number_format($food['food_price'], 0, ',', '.') ?>đ</p>
152:                         <button type="submit" name="add_to_cart" value="1" class="btn-add">+ Thêm vào giỏ hàng</button>
153:                     </div>
154:                 </form>
155:             </article>
156:         <?php endforeach; ?>
157:     </div>
158: </section>
159: <?php
160: $content = ob_get_clean();
161: include 'layouts/main.php';
162: ?>
```

- **Dòng 133:** Kiểm tra nếu món hiện tại thuộc danh mục `'mon-nuoc'` thì tự động hiển thị thêm tùy chọn **Độ cay** (logic nghiệp vụ riêng cho món nước Hải Phòng như Bún cá cay, Bánh đa cua, Cháo cay).
- **Dòng 134:** Mở khung `<div class="food-option">`.
- **Dòng 135:** In nhãn `<label>Độ cay:</label>`.
- **Dòng 136:** Mở danh sách chọn `<select name="spice_level">` (giá trị sẽ được gửi về `$_POST['spice_level']` ở dòng 27).
- **Dòng 137:** Lựa chọn 1: `Không cay`.
- **Dòng 138:** Lựa chọn 2: `Ít cay`.
- **Dòng 139:** Lựa chọn 3: `Cay vừa`.
- **Dòng 140:** Lựa chọn 4: `Nhiều cay`.
- **Dòng 141:** Đóng thẻ `</select>`.
- **Dòng 142:** Đóng thẻ `</div>` của tùy chọn độ cay.
- **Dòng 143:** Đóng điều kiện `if ($food['food_category'] === 'mon-nuoc')`.
- **Dòng 144:** Dòng trống phân tách.
- **Dòng 145:** Mở khung `<div class="food-option">` cho ô nhập số lượng.
- **Dòng 146:** In nhãn `<label>Số lượng:</label>`.
- **Dòng 147:** Ô nhập số `<input type="number" name="quantity" min="1" value="1">` cho phép chọn số lượng đặt mua tối thiểu là 1 (gửi về `$_POST['quantity']` ở dòng 9).
- **Dòng 148:** Đóng thẻ `</div>` của ô số lượng.
- **Dòng 149:** Đóng thẻ `<div class="food-info">` (mở từ dòng 106).
- **Dòng 150:** Mở phần đáy thẻ `<div class="food-bottom">` chứa giá và nút bấm.
- **Dòng 151:** In giá cơ bản của món với định dạng tiền Việt Nam (`number_format($food['food_price'], 0, ',', '.')` + `đ`).
- **Dòng 152:** Nút gửi form `<button type="submit" name="add_to_cart" value="1" class="btn-add">`: chính thuộc tính `name="add_to_cart" value="1"` này làm cho điều kiện `!empty($_POST['add_to_cart'])` ở dòng 7 trở thành `true` khi nhấn nút.
- **Dòng 153:** Đóng `<div class="food-bottom">`.
- **Dòng 154:** Đóng thẻ `</form>` của món ăn hiện tại.
- **Dòng 155:** Đóng thẻ `<article class="food-card">`.
- **Dòng 156:** Kết thúc vòng lặp `foreach ($foods as $food)` (mở từ dòng 89).
- **Dòng 157:** Đóng `<div class="food-list">`.
- **Dòng 158:** Đóng `<section id="menu" class="food-menu">`.
- **Dòng 159:** Mở lại thẻ PHP `<?php`.
- **Dòng 160:** Gọi `ob_get_clean()` để lấy toàn bộ chuỗi HTML vừa gom từ dòng 66–158 gán vào biến `$content`, đồng thời tắt và xóa bộ đệm xuất.
- **Dòng 161:** Nhúng khung giao diện dùng chung `layouts/main.php` (của Đức Dũng) — tệp này sẽ in Header, Menu điều hướng (kèm số lượng giỏ hàng mới nhất), in `$content` ở giữa, và in Footer ở cuối.
- **Dòng 162:** Thẻ đóng PHP `?>`.

---
### 3.5. Tệp 5: `food-list.php` (Toàn bộ 57 dòng)

Đây là **trang trung tâm của phân hệ Quản trị món ăn (Read trong CRUD)** — hiển thị toàn bộ bảng `tb_foods`, cho phép tìm theo ID hoặc tên món, và cung cấp các nút dẫn sang `food-add.php`, `food-edit.php`, `food-delete.php`.

#### Đoạn 1 (Dòng 1–30): Kiểm tra đăng nhập, Lấy danh sách món, Form tìm kiếm & Tiêu đề bảng

```php
1: <?php
2: require_once 'includes/auth.php';
3: require_once 'includes/foods.php';
4: 
5: redirect_if_not_logged_in();
6: 
7: $page_title = 'Quản lý món ăn - Doof Food';
8: $foods = get_all_foods();
9: disconnect_db();
10: 
11: ob_start();
12: ?>
13: <main>
14:     <h2>Danh sách món ăn</h2>
15:     <a href="food-add.php">Thêm món ăn mới</a>
16: 
17:     <form method="GET" action="" style="margin: 12px 0;">
18:         <input type="text" name="q" placeholder="Tìm theo ID hoặc tên món..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
19:         <button type="submit">Tìm</button>
20:     </form>
21: 
22:     <table border="1" cellpadding="8" style="width:100%; border-collapse: collapse; background:#fff;">
23:         <tr>
24:             <th>ID</th>
25:             <th>Tên món</th>
26:             <th>Danh mục</th>
27:             <th>Giá cơ bản</th>
28:             <th>Địa chỉ quán</th>
29:             <th>Thao tác</th>
30:         </tr>
```

- **Dòng 1:** Mở thẻ PHP.
- **Dòng 2:** Nạp `includes/auth.php` (của Đức Dũng) để khởi động session và lấy hàm `redirect_if_not_logged_in()`.
- **Dòng 3:** Nạp `includes/foods.php` để sử dụng hàm `get_all_foods()` và `disconnect_db()`.
- **Dòng 4:** Dòng trống ngăn cách.
- **Dòng 5:** Gọi `redirect_if_not_logged_in()` để chặn người chưa đăng nhập truy cập trang quản lý (nếu chưa có `$_SESSION['user']` sẽ lập tức chuyển hướng về `login.php` và dừng thực thi).
- **Dòng 6:** Dòng trống ngăn cách.
- **Dòng 7:** Đặt tiêu đề trang `$page_title = 'Quản lý món ăn - Doof Food';` cho `layouts/main.php`.
- **Dòng 8:** Gọi `get_all_foods()` đọc toàn bộ các món ăn trong `tb_foods` về mảng `$foods`.
- **Dòng 9:** Đóng kết nối MySQL ngay bằng `disconnect_db()` sau khi đã tải xong dữ liệu.
- **Dòng 10:** Dòng trống ngăn cách.
- **Dòng 11:** Bắt đầu bộ đệm xuất `ob_start();` để gom nội dung HTML vào biến `$content` ở cuối tệp.
- **Dòng 12:** Đóng thẻ PHP `?>` chuyển sang HTML.
- **Dòng 13:** Mở thẻ `<main>` bao nội dung chính của trang quản trị.
- **Dòng 14:** Tiêu đề trang `<h2>Danh sách món ăn</h2>`.
- **Dòng 15:** Đường dẫn `<a href="food-add.php">Thêm món ăn mới</a>` chuyển sang trang tạo mới (Create).
- **Dòng 16:** Dòng trống phân tách.
- **Dòng 17:** Form tìm kiếm bằng phương thức `GET`, `action=""` nghĩa là gửi về chính URL hiện tại (`food-list.php?q=...`).
- **Dòng 18:** Ô nhập từ khóa `name="q"`, giữ lại giá trị vừa gõ thông qua `$_GET['q'] ?? ''` và lọc XSS bằng `htmlspecialchars()`.
- **Dòng 19:** Nút submit `<button type="submit">Tìm</button>`.
- **Dòng 20:** Đóng thẻ `</form>`.
- **Dòng 21:** Dòng trống phân tách.
- **Dòng 22:** Mở thẻ bảng `<table>` có viền `border="1"`, đệm ô `8px`, chiều rộng 100%, gộp viền (`border-collapse: collapse`) và nền trắng (`#fff`).
- **Dòng 23:** Mở hàng tiêu đề đầu tiên `<tr>` của bảng.
- **Dòng 24:** Cột tiêu đề 1: `ID` (mã `food_id`).
- **Dòng 25:** Cột tiêu đề 2: `Tên món`.
- **Dòng 26:** Cột tiêu đề 3: `Danh mục`.
- **Dòng 27:** Cột tiêu đề 4: `Giá cơ bản`.
- **Dòng 28:** Cột tiêu đề 5: `Địa chỉ quán`.
- **Dòng 29:** Cột tiêu đề 6: `Thao tác` (chứa nút Sửa và nút Xóa).
- **Dòng 30:** Đóng hàng tiêu đề `</tr>`.

#### Đoạn 2 (Dòng 31–57): Vòng lặp in từng món ăn, Lọc tìm kiếm, Nút Sửa/Xóa & Nhúng Layout

```php
31:         <?php foreach ($foods as $item):
32:             if (!empty($_GET['q'])) {
33:                 $q = strtolower($_GET['q']);
34:                 if (strpos(strtolower($item['food_name']), $q) === false && $item['food_id'] != ($_GET['q'] ?? '')) continue;
35:             }
36:         ?>
37:             <tr>
38:                 <td><?= $item['food_id'] ?></td>
39:                 <td><?= htmlspecialchars($item['food_name']) ?></td>
40:                 <td><?= htmlspecialchars($item['food_category']) ?></td>
41:                 <td><?= number_format($item['food_price'], 0, ',', '.') ?>đ</td>
42:                 <td><?= htmlspecialchars($item['food_address']) ?></td>
43:                 <td>
44:                     <form method="post" action="food-delete.php">
45:                         <input onclick="window.location = 'food-edit.php?id=<?= $item['food_id'] ?>'" type="button" value="Sửa"/>
46:                         <input type="hidden" name="id" value="<?= $item['food_id'] ?>"/>
47:                         <input onclick="return confirm('Bạn có chắc muốn xóa không?');" type="submit" name="delete" value="Xóa"/>
48:                     </form>
49:                 </td>
50:             </tr>
51:         <?php endforeach; ?>
52:     </table>
53: </main>
54: <?php
55: $content = ob_get_clean();
56: include 'layouts/main.php';
57: ?>
```

- **Dòng 31:** Mở vòng lặp `foreach ($foods as $item):` duyệt từng dòng món ăn trong mảng `$foods`.
- **Dòng 32:** Kiểm tra nếu người dùng có nhập từ khóa tìm kiếm trong `$_GET['q']`.
- **Dòng 33:** Chuyển từ khóa tìm kiếm về chữ thường bằng `strtolower()` gán vào `$q`.
- **Dòng 34:** Điều kiện bỏ qua (`continue`): nếu tên món KHÔNG chứa từ khóa `$q` (`strpos(...) === false`) **VÀ** mã `food_id` cũng KHÔNG bằng từ khóa gõ vào (`$item['food_id'] != ($_GET['q'] ?? '')`), thì ẩn dòng này đi. Nhờ điều kiện `&&` này, quản trị viên gõ `4` sẽ tìm ra món có ID = 4, hoặc gõ `bún` sẽ tìm ra món có tên chứa `bún`.
- **Dòng 35:** Đóng khối `if (!empty($_GET['q']))`.
- **Dòng 36:** Đóng thẻ PHP `?>` chuyển sang in hàng dữ liệu HTML.
- **Dòng 37:** Mở hàng dữ liệu `<tr>` cho 1 món ăn.
- **Dòng 38:** Ô 1: in mã ID món ăn (`food_id`).
- **Dòng 39:** Ô 2: in tên món ăn (bọc `htmlspecialchars()` chống XSS).
- **Dòng 40:** Ô 3: in mã danh mục (`mon-nuoc`, `mon-chien`, `do-uong`, `do-an-vat`).
- **Dòng 41:** Ô 4: in giá cơ bản đã định dạng phân tách hàng nghìn bằng dấu chấm kèm `đ` (ví dụ `45.000đ`).
- **Dòng 42:** Ô 5: in địa chỉ quán (bọc `htmlspecialchars()`).
- **Dòng 43:** Mở Ô 6: cột `Thao tác`.
- **Dòng 44:** Mở `<form method="post" action="food-delete.php">` riêng cho từng dòng món ăn — dùng phương thức `POST` để thực hiện thao tác Xóa an toàn hơn `GET`.
- **Dòng 45:** Nút **Sửa** có `type="button"` (không submit form xóa!) kết hợp sự kiện JavaScript `onclick="window.location = 'food-edit.php?id=...'"` để điều hướng trình duyệt sang trang sửa món kèm tham số `id` của đúng dòng đó.
- **Dòng 46:** Trường ẩn `<input type="hidden" name="id" value="<?= $item['food_id'] ?>"/>` gửi ngầm mã `food_id` sang `food-delete.php` khi nút Xóa được bấm.
- **Dòng 47:** Nút **Xóa** có `type="submit"` kết hợp hộp thoại xác nhận JavaScript `onclick="return confirm('Bạn có chắc muốn xóa không?');"` — nếu người dùng bấm **Cancel**, hàm `confirm()` trả về `false` nên trình duyệt **hủy** việc gửi form; nếu bấm **OK**, form mới được POST sang `food-delete.php`.
- **Dòng 48:** Đóng thẻ `</form>`.
- **Dòng 49:** Đóng ô `</td>` của cột Thao tác.
- **Dòng 50:** Đóng hàng `</tr>`.
- **Dòng 51:** Kết thúc vòng lặp `foreach ($foods as $item)`.
- **Dòng 52:** Đóng thẻ `</table>`.
- **Dòng 53:** Đóng thẻ `</main>`.
- **Dòng 54:** Mở thẻ PHP `<?php`.
- **Dòng 55:** Lấy toàn bộ HTML trong bộ đệm xuất gán vào `$content` và giải phóng bộ đệm (`ob_get_clean()`).
- **Dòng 56:** Nhúng khung giao diện chung `layouts/main.php`.
- **Dòng 57:** Đóng thẻ PHP `?>`.

---

### 3.6. Tệp 6: `food-add.php` (Toàn bộ 112 dòng)

Trang thực hiện chức năng **Create (Thêm mới món ăn)**: hiển thị form nhập 8 thông tin, kiểm tra dữ liệu bắt buộc (Tên, Danh mục, Giá hợp lệ), giữ lại các ô đã nhập nếu bị lỗi (sticky form), và lưu vào MySQL rồi chuyển về `food-list.php`.

#### Đoạn 1 (Dòng 1–31): Khởi tạo biến dữ liệu mẫu & Đọc dữ liệu khi người dùng nhấn Submit (POST)

```php
1: <?php
2: require_once 'includes/auth.php';
3: require_once 'includes/foods.php';
4: 
5: redirect_if_not_logged_in();
6: 
7: $page_title = 'Thêm món ăn - Doof Food';
8: $errors = [];
9: $data = [
10:     'food_name' => '',
11:     'food_category' => '',
12:     'food_tag' => '',
13:     'food_desc' => '',
14:     'food_address' => '',
15:     'food_price' => '',
16:     'food_image' => '',
17:     'food_options' => ''
18: ];
19: 
20: if ($_SERVER['REQUEST_METHOD'] === 'POST') {
21:     $data = [
22:         'food_name' => trim($_POST['food_name'] ?? ''),
23:         'food_category' => $_POST['food_category'] ?? '',
24:         'food_tag' => trim($_POST['food_tag'] ?? ''),
25:         'food_desc' => trim($_POST['food_desc'] ?? ''),
26:         'food_address' => trim($_POST['food_address'] ?? ''),
27:         'food_price' => trim($_POST['food_price'] ?? ''),
28:         'food_image' => trim($_POST['food_image'] ?? ''),
29:         'food_options' => trim($_POST['food_options'] ?? '')
30:     ];
31: 
```

- **Dòng 1:** Mở thẻ PHP.
- **Dòng 2:** Nạp `includes/auth.php` (khởi tạo session và hàm kiểm tra đăng nhập).
- **Dòng 3:** Nạp `includes/foods.php` (cung cấp hàm `add_food()` và `disconnect_db()`).
- **Dòng 4:** Dòng trống ngăn cách.
- **Dòng 5:** Gọi `redirect_if_not_logged_in()` để chặn truy cập trái phép nếu chưa đăng nhập.
- **Dòng 6:** Dòng trống ngăn cách.
- **Dòng 7:** Đặt tiêu đề trang `$page_title = 'Thêm món ăn - Doof Food';`.
- **Dòng 8:** Khởi tạo mảng rỗng `$errors = [];` dùng để gom các thông báo lỗi validation theo từng tên trường (ví dụ `$errors['food_name']`).
- **Dòng 9:** Bắt đầu khởi tạo mảng `$data` chứa giá trị mặc định ban đầu cho 8 ô nhập của form (khi mới mở trang bằng GET, tất cả đều rỗng để tránh lỗi `Undefined array key`).
- **Dòng 10:** Khởi tạo `'food_name' => ''`.
- **Dòng 11:** Khởi tạo `'food_category' => ''`.
- **Dòng 12:** Khởi tạo `'food_tag' => ''`.
- **Dòng 13:** Khởi tạo `'food_desc' => ''`.
- **Dòng 14:** Khởi tạo `'food_address' => ''`.
- **Dòng 15:** Khởi tạo `'food_price' => ''`.
- **Dòng 16:** Khởi tạo `'food_image' => ''`.
- **Dòng 17:** Khởi tạo `'food_options' => ''`.
- **Dòng 18:** Kết thúc khai báo mảng `$data`.
- **Dòng 19:** Dòng trống ngăn cách.
- **Dòng 20:** Kiểm tra `if ($_SERVER['REQUEST_METHOD'] === 'POST')`: chỉ chạy đoạn nhận dữ liệu và lưu CSDL khi người dùng bấm nút **"Lưu món ăn"**.
- **Dòng 21:** Ghi đè lại mảng `$data` bằng toàn bộ giá trị vừa gửi lên từ `$_POST` (việc lưu ngay vào `$data` còn có tác dụng **giữ nguyên dữ liệu đã gõ** trên form nếu có trường khác bị báo lỗi).
- **Dòng 22:** Lấy `food_name` từ `$_POST` (mặc định `''` nếu thiếu) và cắt khoảng trắng thừa hai đầu bằng `trim()`.
- **Dòng 23:** Lấy `food_category` từ dropdown `<select>` (không cần `trim` vì là giá trị chọn sẵn).
- **Dòng 24:** Lấy và `trim()` giá trị `food_tag`.
- **Dòng 25:** Lấy và `trim()` mô tả món `food_desc`.
- **Dòng 26:** Lấy và `trim()` địa chỉ quán `food_address`.
- **Dòng 27:** Lấy và `trim()` giá cơ bản `food_price`.
- **Dòng 28:** Lấy và `trim()` đường dẫn ảnh `food_image`.
- **Dòng 29:** Lấy và `trim()` chuỗi tùy chọn phần/size `food_options`.
- **Dòng 30:** Đóng mảng `$data`.
- **Dòng 31:** Dòng trống ngăn cách trước đoạn kiểm tra hợp lệ (validation).

#### Đoạn 2 (Dòng 32–60): Kiểm tra hợp lệ dữ liệu (Validation), Chèn vào CSDL & Chuyển hướng

```php
32:     if (empty($data['food_name'])) {
33:         $errors['food_name'] = 'Chưa nhập tên món ăn';
34:     }
35:     if (empty($data['food_category'])) {
36:         $errors['food_category'] = 'Chưa chọn danh mục';
37:     }
38:     if (empty($data['food_price']) || !is_numeric($data['food_price'])) {
39:         $errors['food_price'] = 'Chưa nhập giá hợp lệ';
40:     }
41: 
42:     if (empty($errors)) {
43:         add_food(
44:             $data['food_name'],
45:             $data['food_category'],
46:             $data['food_tag'],
47:             $data['food_desc'],
48:             $data['food_address'],
49:             $data['food_price'],
50:             $data['food_image'],
51:             $data['food_options']
52:         );
53:         disconnect_db();
54:         header('Location: food-list.php');
55:         exit;
56:     }
57: }
58: 
59: ob_start();
60: ?>
```

- **Dòng 32:** Kiểm tra nếu tên món bị bỏ trống (`empty($data['food_name'])`).
- **Dòng 33:** Ghi lỗi `'Chưa nhập tên món ăn'` vào `$errors['food_name']`.
- **Dòng 34:** Đóng khối `if` kiểm tra tên món.
- **Dòng 35:** Kiểm tra nếu chưa chọn danh mục (`$data['food_category']` rỗng).
- **Dòng 36:** Ghi lỗi `'Chưa chọn danh mục'` vào `$errors['food_category']`.
- **Dòng 37:** Đóng khối `if` kiểm tra danh mục.
- **Dòng 38:** Kiểm tra giá cơ bản: báo lỗi nếu bị bỏ trống (`empty(...)`) HOẶC không phải giá trị số (`!is_numeric(...)`).
- **Dòng 39:** Ghi lỗi `'Chưa nhập giá hợp lệ'` vào `$errors['food_price']`.
- **Dòng 40:** Đóng khối `if` kiểm tra giá.
- **Dòng 41:** Dòng trống ngăn cách.
- **Dòng 42:** Kiểm tra `if (empty($errors))`: chỉ khi **không có bất kỳ lỗi nào** thì mới tiến hành ghi xuống CSDL MySQL.
- **Dòng 43:** Gọi hàm `add_food(...)` (định nghĩa trong `includes/foods.php`) để chạy lệnh `INSERT INTO tb_foods`, truyền lần lượt đủ 8 tham số:
- **Dòng 44:** Tham số 1: `$data['food_name']` (tên món).
- **Dòng 45:** Tham số 2: `$data['food_category']` (danh mục).
- **Dòng 46:** Tham số 3: `$data['food_tag']` (tag nổi bật).
- **Dòng 47:** Tham số 4: `$data['food_desc']` (mô tả món).
- **Dòng 48:** Tham số 5: `$data['food_address']` (địa chỉ quán).
- **Dòng 49:** Tham số 6: `$data['food_price']` (giá cơ bản).
- **Dòng 50:** Tham số 7: `$data['food_image']` (đường dẫn ảnh).
- **Dòng 51:** Tham số 8: `$data['food_options']` (tùy chọn size/phần).
- **Dòng 52:** Kết thúc lời gọi hàm `add_food(...)`.
- **Dòng 53:** Đóng kết nối MySQL bằng `disconnect_db()`.
- **Dòng 54:** Chuyển hướng theo mô hình PRG về trang danh sách `food-list.php` để người dùng thấy ngay món mới vừa thêm.
- **Dòng 55:** Dừng thực thi script bằng `exit;`.
- **Dòng 56:** Đóng khối `if (empty($errors))`.
- **Dòng 57:** Đóng khối `if ($_SERVER['REQUEST_METHOD'] === 'POST')`.
- **Dòng 58:** Dòng trống ngăn cách.
- **Dòng 59:** Bật bộ đệm xuất `ob_start();` chuẩn bị render form HTML.
- **Dòng 60:** Đóng thẻ PHP `?>`.

#### Đoạn 3 (Dòng 61–86): Giao diện Form — Tên món, Danh mục (kèm hiển thị lỗi) & Tag nổi bật

```php
61: <main>
62:     <section class="booking-section">
63:         <h2>Thêm món ăn</h2>
64:         <p><a href="food-list.php">Trở về danh sách</a></p>
65:         <form method="post">
66:             <label>Tên món ăn:</label>
67:             <input type="text" name="food_name" value="<?= htmlspecialchars($data['food_name']) ?>">
68:             <?php if (!empty($errors['food_name'])): ?>
69:                 <span style="color:red"><?= htmlspecialchars($errors['food_name']) ?></span>
70:             <?php endif; ?>
71: 
72:             <label>Danh mục:</label>
73:             <select name="food_category">
74:                 <option value="">-- Chọn danh mục --</option>
75:                 <option value="mon-nuoc" <?= $data['food_category'] === 'mon-nuoc' ? 'selected' : '' ?>>Món nước</option>
76:                 <option value="mon-chien" <?= $data['food_category'] === 'mon-chien' ? 'selected' : '' ?>>Món chiên</option>
77:                 <option value="do-uong" <?= $data['food_category'] === 'do-uong' ? 'selected' : '' ?>>Đồ uống</option>
78:                 <option value="do-an-vat" <?= $data['food_category'] === 'do-an-vat' ? 'selected' : '' ?>>Đồ ăn vặt</option>
79:             </select>
80:             <?php if (!empty($errors['food_category'])): ?>
81:                 <span style="color:red"><?= htmlspecialchars($errors['food_category']) ?></span>
82:             <?php endif; ?>
83: 
84:             <label>Tag nổi bật:</label>
85:             <input type="text" name="food_tag" value="<?= htmlspecialchars($data['food_tag']) ?>" placeholder="VD: Đặc sản Hải Phòng">
86: 
```

- **Dòng 61:** Mở thẻ `<main>`.
- **Dòng 62:** Mở `<section class="booking-section">` (tái sử dụng class CSS form đẹp có sẵn trong `style.css`).
- **Dòng 63:** Tiêu đề `<h2>Thêm món ăn</h2>`.
- **Dòng 64:** Liên kết `<a href="food-list.php">Trở về danh sách</a>` cho phép quay lại bảng quản lý nếu không muốn thêm nữa.
- **Dòng 65:** Mở `<form method="post">` (không cần `action` vì mặc định gửi POST về chính tệp `food-add.php`).
- **Dòng 66:** Nhãn cho ô tên món.
- **Dòng 67:** Ô nhập văn bản `name="food_name"`, giữ lại giá trị đã gõ qua `value="<?= htmlspecialchars($data['food_name']) ?>"`.
- **Dòng 68:** Kiểm tra nếu `$errors['food_name']` có lỗi thì hiển thị thông báo đỏ ngay bên dưới ô nhập.
- **Dòng 69:** In dòng báo lỗi màu đỏ (`<span style="color:red">`).
- **Dòng 70:** Kết thúc `if` báo lỗi tên món.
- **Dòng 71:** Dòng trống phân tách.
- **Dòng 72:** Nhãn cho ô chọn danh mục.
- **Dòng 73:** Mở danh sách chọn `<select name="food_category">`.
- **Dòng 74:** Lựa chọn mặc định rỗng `-- Chọn danh mục --` (nếu giữ nguyên sẽ bị báo lỗi ở dòng 35).
- **Dòng 75:** Lựa chọn `mon-nuoc` (*Món nước*); nếu `$data['food_category'] === 'mon-nuoc'` thì tự in thuộc tính `selected` để giữ nguyên lựa chọn khi form báo lỗi.
- **Dòng 76:** Lựa chọn `mon-chien` (*Món chiên*), tự gắn `selected` nếu khớp.
- **Dòng 77:** Lựa chọn `do-uong` (*Đồ uống*), tự gắn `selected` nếu khớp.
- **Dòng 78:** Lựa chọn `do-an-vat` (*Đồ ăn vặt*), tự gắn `selected` nếu khớp.
- **Dòng 79:** Đóng thẻ `</select>`.
- **Dòng 80:** Kiểm tra nếu có lỗi `$errors['food_category']`.
- **Dòng 81:** In thông báo lỗi màu đỏ ngay dưới ô chọn danh mục.
- **Dòng 82:** Kết thúc `if` báo lỗi danh mục.
- **Dòng 83:** Dòng trống phân tách.
- **Dòng 84:** Nhãn cho ô `Tag nổi bật`.
- **Dòng 85:** Ô nhập `name="food_tag"` có gợi ý mẫu `placeholder="VD: Đặc sản Hải Phòng"` (trường tùy chọn, không bắt buộc).
- **Dòng 86:** Dòng trống phân tách.

#### Đoạn 4 (Dòng 87–112): Các ô Giá, Địa chỉ, Đường dẫn ảnh, Tùy chọn size, Mô tả, Nút Lưu & Layout

```php
87:             <label>Giá cơ bản (VNĐ):</label>
88:             <input type="number" name="food_price" value="<?= htmlspecialchars($data['food_price']) ?>">
89:             <?php if (!empty($errors['food_price'])): ?>
90:                 <span style="color:red"><?= htmlspecialchars($errors['food_price']) ?></span>
91:             <?php endif; ?>
92: 
93:             <label>Địa chỉ quán:</label>
94:             <input type="text" name="food_address" value="<?= htmlspecialchars($data['food_address']) ?>">
95: 
96:             <label>Đường dẫn ảnh:</label>
97:             <input type="text" name="food_image" value="<?= htmlspecialchars($data['food_image']) ?>" placeholder="anh html/images/ten-anh.jpg">
98: 
99:             <label>Tùy chọn phần/size (VD: Phần thường:35000|Phần đặc biệt:65000):</label>
100:             <input type="text" name="food_options" value="<?= htmlspecialchars($data['food_options']) ?>">
101: 
102:             <label>Mô tả món:</label>
103:             <textarea name="food_desc" rows="3"><?= htmlspecialchars($data['food_desc']) ?></textarea>
104: 
105:             <button type="submit">Lưu món ăn</button>
106:         </form>
107:     </section>
108: </main>
109: <?php
110: $content = ob_get_clean();
111: include 'layouts/main.php';
112: ?>
```

- **Dòng 87:** Nhãn cho ô giá cơ bản (VNĐ).
- **Dòng 88:** Ô nhập số `<input type="number" name="food_price">` giữ lại giá trị `$data['food_price']`.
- **Dòng 89:** Kiểm tra nếu `$errors['food_price']` có lỗi.
- **Dòng 90:** In thông báo lỗi màu đỏ `'Chưa nhập giá hợp lệ'`.
- **Dòng 91:** Kết thúc `if` báo lỗi giá.
- **Dòng 92:** Dòng trống phân tách.
- **Dòng 93:** Nhãn cho ô địa chỉ quán.
- **Dòng 94:** Ô nhập văn bản `name="food_address"` giữ lại giá trị `$data['food_address']`.
- **Dòng 95:** Dòng trống phân tách.
- **Dòng 96:** Nhãn cho ô đường dẫn ảnh.
- **Dòng 97:** Ô nhập văn bản `name="food_image"` có `placeholder="anh html/images/ten-anh.jpg"` hướng dẫn quản trị viên nhập đúng cấu trúc thư mục ảnh của dự án.
- **Dòng 98:** Dòng trống phân tách.
- **Dòng 99:** Nhãn cho ô tùy chọn phần/size, ghi rõ cú pháp ví dụ `(VD: Phần thường:35000|Phần đặc biệt:65000)` để khớp với logic `explode('|')` và `explode(':')` trong `thucdon.php`.
- **Dòng 100:** Ô nhập văn bản `name="food_options"` giữ lại giá trị `$data['food_options']`.
- **Dòng 101:** Dòng trống phân tách.
- **Dòng 102:** Nhãn cho ô mô tả món.
- **Dòng 103:** Vùng nhập văn bản nhiều dòng `<textarea name="food_desc" rows="3">` (lưu ý: thẻ `<textarea>` không dùng thuộc tính `value=""` mà đặt dữ liệu nằm giữa thẻ mở và thẻ đóng).
- **Dòng 104:** Dòng trống phân tách.
- **Dòng 105:** Nút gửi form `<button type="submit">Lưu món ăn</button>`.
- **Dòng 106:** Đóng thẻ `</form>`.
- **Dòng 107:** Đóng thẻ `</section>`.
- **Dòng 108:** Đóng thẻ `</main>`.
- **Dòng 109:** Mở thẻ PHP `<?php`.
- **Dòng 110:** Thu toàn bộ HTML form vào biến `$content` bằng `ob_get_clean()`.
- **Dòng 111:** Nhúng khung giao diện `layouts/main.php`.
- **Dòng 112:** Đóng thẻ PHP `?>`.

---
### 3.7. Tệp 7: `food-edit.php` (Toàn bộ 111 dòng)

Trang thực hiện chức năng **Update (Chỉnh sửa món ăn đã tồn tại)**: lấy `id` từ URL (`food-edit.php?id=2`), truy vấn món gốc từ MySQL để điền sẵn vào form, nhận dữ liệu sửa qua `POST`, kiểm tra hợp lệ và gọi `edit_food(...)` để cập nhật lại bảng `tb_foods`.

#### Đoạn 1 (Dòng 1–27): Kiểm tra đăng nhập, Tải dữ liệu món cũ theo `?id=` & Đọc dữ liệu sửa từ `POST`

```php
1: <?php
2: require_once 'includes/auth.php';
3: require_once 'includes/foods.php';
4: 
5: redirect_if_not_logged_in();
6: 
7: $page_title = 'Sửa món ăn - Doof Food';
8: $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
9: $data = get_food($id);
10: if (empty($data)) {
11:     disconnect_db();
12:     header('Location: food-list.php');
13:     exit;
14: }
15: 
16: $errors = [];
17: 
18: if ($_SERVER['REQUEST_METHOD'] === 'POST') {
19:     $data['food_name'] = trim($_POST['food_name'] ?? '');
20:     $data['food_category'] = $_POST['food_category'] ?? '';
21:     $data['food_tag'] = trim($_POST['food_tag'] ?? '');
22:     $data['food_desc'] = trim($_POST['food_desc'] ?? '');
23:     $data['food_address'] = trim($_POST['food_address'] ?? '');
24:     $data['food_price'] = trim($_POST['food_price'] ?? '');
25:     $data['food_image'] = trim($_POST['food_image'] ?? '');
26:     $data['food_options'] = trim($_POST['food_options'] ?? '');
27: 
```

- **Dòng 1:** Mở thẻ PHP.
- **Dòng 2:** Nạp `includes/auth.php` để bật session và dùng `redirect_if_not_logged_in()`.
- **Dòng 3:** Nạp `includes/foods.php` để dùng `get_food()`, `edit_food()`, `disconnect_db()`.
- **Dòng 4:** Dòng trống ngăn cách.
- **Dòng 5:** Gọi `redirect_if_not_logged_in()` để chặn người chưa đăng nhập vào trang sửa món.
- **Dòng 6:** Dòng trống ngăn cách.
- **Dòng 7:** Đặt tiêu đề trang `$page_title = 'Sửa món ăn - Doof Food';`.
- **Dòng 8:** Lấy mã món ăn `id` từ thanh địa chỉ URL `$_GET['id']` (ví dụ `food-edit.php?id=4` → `$id = 4`), ép sang kiểu số nguyên `(int)`; nếu không truyền `id` thì mặc định bằng `0`.
- **Dòng 9:** Gọi `get_food($id)` truy vấn MySQL lấy toàn bộ thông tin hiện tại của món đó đưa vào mảng `$data` (nhờ vậy khi mở trang bằng GET, mọi ô nhập đã được điền sẵn thông tin cũ).
- **Dòng 10:** Kiểm tra `if (empty($data))`: nếu `$id` không tồn tại trong bảng `tb_foods` (hoặc người dùng gõ bừa `?id=9999` / không truyền `id`).
- **Dòng 11:** Đóng kết nối MySQL bằng `disconnect_db()`.
- **Dòng 12:** Chuyển hướng người dùng quay về trang danh sách `food-list.php`.
- **Dòng 13:** Dừng ngay chương trình bằng `exit;` để không hiển thị form rỗng/lỗi.
- **Dòng 14:** Đóng khối `if (empty($data))`.
- **Dòng 15:** Dòng trống ngăn cách.
- **Dòng 16:** Khởi tạo mảng `$errors = [];` chứa các lỗi kiểm tra dữ liệu (nếu có).
- **Dòng 17:** Dòng trống ngăn cách.
- **Dòng 18:** Kiểm tra `if ($_SERVER['REQUEST_METHOD'] === 'POST')`: chạy khi quản trị viên bấm nút **"Cập nhật"** (vì form ở dòng 64 không ghi `action`, trình duyệt vẫn giữ nguyên URL hiện tại có chứa `?id=...`, nên `$id` ở dòng 8 vẫn giữ đúng mã món đang sửa!).
- **Dòng 19:** Cập nhật phần tử `$data['food_name']` bằng giá trị mới từ `$_POST['food_name']` đã cắt khoảng trắng thừa (`trim`).
- **Dòng 20:** Cập nhật `$data['food_category']` bằng danh mục mới từ `$_POST['food_category']`.
- **Dòng 21:** Cập nhật `$data['food_tag']` bằng tag mới đã `trim()`.
- **Dòng 22:** Cập nhật `$data['food_desc']` bằng mô tả mới đã `trim()`.
- **Dòng 23:** Cập nhật `$data['food_address']` bằng địa chỉ quán mới đã `trim()`.
- **Dòng 24:** Cập nhật `$data['food_price']` bằng giá mới đã `trim()`.
- **Dòng 25:** Cập nhật `$data['food_image']` bằng đường dẫn ảnh mới đã `trim()`.
- **Dòng 26:** Cập nhật `$data['food_options']` bằng chuỗi tùy chọn mới đã `trim()`.
- **Dòng 27:** Dòng trống ngăn cách trước khối kiểm tra hợp lệ dữ liệu.

#### Đoạn 2 (Dòng 28–59): Kiểm tra hợp lệ dữ liệu (Validation), Lưu cập nhật `edit_food()`, Đóng DB & Mở bộ đệm

```php
28:     if (empty($data['food_name'])) {
29:         $errors['food_name'] = 'Chưa nhập tên món ăn';
30:     }
31:     if (empty($data['food_category'])) {
32:         $errors['food_category'] = 'Chưa chọn danh mục';
33:     }
34:     if (empty($data['food_price']) || !is_numeric($data['food_price'])) {
35:         $errors['food_price'] = 'Chưa nhập giá hợp lệ';
36:     }
37: 
38:     if (empty($errors)) {
39:         edit_food(
40:             $id,
41:             $data['food_name'],
42:             $data['food_category'],
43:             $data['food_tag'],
44:             $data['food_desc'],
45:             $data['food_address'],
46:             $data['food_price'],
47:             $data['food_image'],
48:             $data['food_options']
49:         );
50:         disconnect_db();
51:         header('Location: food-list.php');
52:         exit;
53:     }
54: }
55: 
56: disconnect_db();
57: 
58: ob_start();
59: ?>
```

- **Dòng 28:** Kiểm tra tên món ăn có bị xóa trắng không (`empty($data['food_name'])`).
- **Dòng 29:** Nếu rỗng, lưu thông báo lỗi `'Chưa nhập tên món ăn'` vào `$errors['food_name']`.
- **Dòng 30:** Đóng khối `if` kiểm tra tên món.
- **Dòng 31:** Kiểm tra danh mục có bị để trống không (`empty($data['food_category'])`).
- **Dòng 32:** Nếu rỗng, lưu lỗi `'Chưa chọn danh mục'` vào `$errors['food_category']`.
- **Dòng 33:** Đóng khối `if` kiểm tra danh mục.
- **Dòng 34:** Kiểm tra giá cơ bản có bị bỏ trống hoặc không phải dạng số không (`empty(...) || !is_numeric(...)`).
- **Dòng 35:** Nếu sai, lưu lỗi `'Chưa nhập giá hợp lệ'` vào `$errors['food_price']`.
- **Dòng 36:** Đóng khối `if` kiểm tra giá.
- **Dòng 37:** Dòng trống ngăn cách.
- **Dòng 38:** Kiểm tra `if (empty($errors))`: chỉ ghi đè vào CSDL khi toàn bộ dữ liệu sửa đều hợp lệ.
- **Dòng 39:** Gọi hàm `edit_food(...)` (từ `includes/foods.php`) để chạy lệnh `UPDATE tb_foods SET ... WHERE food_id = $id`, truyền đủ 9 tham số:
- **Dòng 40:** Tham số 1: `$id` (mã món đang sửa, dùng trong mệnh đề `WHERE`).
- **Dòng 41:** Tham số 2: `$data['food_name']` (tên món mới).
- **Dòng 42:** Tham số 3: `$data['food_category']` (danh mục mới).
- **Dòng 43:** Tham số 4: `$data['food_tag']` (tag mới).
- **Dòng 44:** Tham số 5: `$data['food_desc']` (mô tả mới).
- **Dòng 45:** Tham số 6: `$data['food_address']` (địa chỉ mới).
- **Dòng 46:** Tham số 7: `$data['food_price']` (giá cơ bản mới).
- **Dòng 47:** Tham số 8: `$data['food_image']` (đường dẫn ảnh mới).
- **Dòng 48:** Tham số 9: `$data['food_options']` (chuỗi tùy chọn phần/size mới).
- **Dòng 49:** Kết thúc lời gọi hàm `edit_food(...)`.
- **Dòng 50:** Đóng kết nối CSDL bằng `disconnect_db()`.
- **Dòng 51:** Chuyển hướng người dùng về `food-list.php` sau khi cập nhật thành công.
- **Dòng 52:** Kết thúc kịch bản bằng `exit;`.
- **Dòng 53:** Đóng khối `if (empty($errors))`.
- **Dòng 54:** Đóng khối `if ($_SERVER['REQUEST_METHOD'] === 'POST')`.
- **Dòng 55:** Dòng trống ngăn cách.
- **Dòng 56:** Gọi `disconnect_db();` cho trường hợp mở trang bằng `GET` (hoặc `POST` có lỗi validation) — vì dòng 9 đã mở kết nối MySQL khi gọi `get_food($id)` nên cần đóng kết nối sạch sẽ trước khi render HTML.
- **Dòng 57:** Dòng trống ngăn cách.
- **Dòng 58:** Bật bộ đệm xuất `ob_start();` để hứng mã HTML form sửa món.
- **Dòng 59:** Đóng thẻ PHP `?>`.

#### Đoạn 3 (Dòng 60–85): Giao diện Form sửa — Tên món, Danh mục & Tag nổi bật

```php
60: <main>
61:     <section class="booking-section">
62:         <h2>Sửa món ăn</h2>
63:         <p><a href="food-list.php">Trở về danh sách</a></p>
64:         <form method="post">
65:             <label>Tên món ăn:</label>
66:             <input type="text" name="food_name" value="<?= htmlspecialchars($data['food_name']) ?>">
67:             <?php if (!empty($errors['food_name'])): ?>
68:                 <span style="color:red"><?= htmlspecialchars($errors['food_name']) ?></span>
69:             <?php endif; ?>
70: 
71:             <label>Danh mục:</label>
72:             <select name="food_category">
73:                 <option value="">-- Chọn danh mục --</option>
74:                 <option value="mon-nuoc" <?= $data['food_category'] === 'mon-nuoc' ? 'selected' : '' ?>>Món nước</option>
75:                 <option value="mon-chien" <?= $data['food_category'] === 'mon-chien' ? 'selected' : '' ?>>Món chiên</option>
76:                 <option value="do-uong" <?= $data['food_category'] === 'do-uong' ? 'selected' : '' ?>>Đồ uống</option>
77:                 <option value="do-an-vat" <?= $data['food_category'] === 'do-an-vat' ? 'selected' : '' ?>>Đồ ăn vặt</option>
78:             </select>
79:             <?php if (!empty($errors['food_category'])): ?>
80:                 <span style="color:red"><?= htmlspecialchars($errors['food_category']) ?></span>
81:             <?php endif; ?>
82: 
83:             <label>Tag nổi bật:</label>
84:             <input type="text" name="food_tag" value="<?= htmlspecialchars($data['food_tag']) ?>">
85: 
```

- **Dòng 60:** Mở thẻ `<main>` chứa nội dung trang.
- **Dòng 61:** Mở `<section class="booking-section">` áp dụng định dạng khung biểu mẫu của hệ thống.
- **Dòng 62:** Tiêu đề `<h2>Sửa món ăn</h2>`.
- **Dòng 63:** Link `<a href="food-list.php">Trở về danh sách</a>` giúp quay về bảng quản lý.
- **Dòng 64:** Mở `<form method="post">` — không ghi thuộc tính `action` để trình duyệt tự động gửi POST về đúng URL hiện tại (giữ nguyên chuỗi truy vấn `?id=...` trên URL).
- **Dòng 65:** Nhãn `<label>Tên món ăn:</label>`.
- **Dòng 66:** Ô nhập tên món `name="food_name"`, điền sẵn giá trị hiện tại `$data['food_name']` (đã xử lý `htmlspecialchars`).
- **Dòng 67:** Kiểm tra có lỗi `$errors['food_name']` hay không.
- **Dòng 68:** Hiển thị dòng chữ đỏ thông báo lỗi tên món.
- **Dòng 69:** Kết thúc `if` báo lỗi tên món.
- **Dòng 70:** Dòng trống phân tách.
- **Dòng 71:** Nhãn `<label>Danh mục:</label>`.
- **Dòng 72:** Mở danh sách chọn `<select name="food_category">`.
- **Dòng 73:** Tùy chọn rỗng `-- Chọn danh mục --`.
- **Dòng 74:** Tùy chọn `mon-nuoc` (*Món nước*); tự động thêm thuộc tính `selected` nếu danh mục hiện tại của món là `'mon-nuoc'`.
- **Dòng 75:** Tùy chọn `mon-chien` (*Món chiên*); tự động `selected` nếu khớp.
- **Dòng 76:** Tùy chọn `do-uong` (*Đồ uống*); tự động `selected` nếu khớp.
- **Dòng 77:** Tùy chọn `do-an-vat` (*Đồ ăn vặt*); tự động `selected` nếu khớp.
- **Dòng 78:** Đóng thẻ `</select>`.
- **Dòng 79:** Kiểm tra có lỗi `$errors['food_category']` hay không.
- **Dòng 80:** Hiển thị dòng chữ đỏ thông báo lỗi danh mục.
- **Dòng 81:** Kết thúc `if` báo lỗi danh mục.
- **Dòng 82:** Dòng trống phân tách.
- **Dòng 83:** Nhãn `<label>Tag nổi bật:</label>`.
- **Dòng 84:** Ô nhập tag `name="food_tag"` điền sẵn giá trị cũ `$data['food_tag']`.
- **Dòng 85:** Dòng trống phân tách.

#### Đoạn 4 (Dòng 86–111): Giao diện Form sửa — Giá, Địa chỉ, Đường dẫn ảnh, Tùy chọn size, Mô tả, Nút Cập nhật & Layout

```php
86:             <label>Giá cơ bản (VNĐ):</label>
87:             <input type="number" name="food_price" value="<?= htmlspecialchars($data['food_price']) ?>">
88:             <?php if (!empty($errors['food_price'])): ?>
89:                 <span style="color:red"><?= htmlspecialchars($errors['food_price']) ?></span>
90:             <?php endif; ?>
91: 
92:             <label>Địa chỉ quán:</label>
93:             <input type="text" name="food_address" value="<?= htmlspecialchars($data['food_address']) ?>">
94: 
95:             <label>Đường dẫn ảnh:</label>
96:             <input type="text" name="food_image" value="<?= htmlspecialchars($data['food_image']) ?>">
97: 
98:             <label>Tùy chọn phần/size (VD: Phần thường:35000|Phần đặc biệt:65000):</label>
99:             <input type="text" name="food_options" value="<?= htmlspecialchars($data['food_options']) ?>">
100: 
101:             <label>Mô tả món:</label>
102:             <textarea name="food_desc" rows="3"><?= htmlspecialchars($data['food_desc']) ?></textarea>
103: 
104:             <button type="submit">Cập nhật</button>
105:         </form>
106:     </section>
107: </main>
108: <?php
109: $content = ob_get_clean();
110: include 'layouts/main.php';
111: ?>
```

- **Dòng 86:** Nhãn `<label>Giá cơ bản (VNĐ):</label>`.
- **Dòng 87:** Ô nhập số `name="food_price"` điền sẵn giá hiện tại `$data['food_price']`.
- **Dòng 88:** Kiểm tra có lỗi `$errors['food_price']` hay không.
- **Dòng 89:** Hiển thị lỗi giá màu đỏ ngay dưới ô giá.
- **Dòng 90:** Kết thúc `if` báo lỗi giá.
- **Dòng 91:** Dòng trống phân tách.
- **Dòng 92:** Nhãn `<label>Địa chỉ quán:</label>`.
- **Dòng 93:** Ô nhập địa chỉ `name="food_address"` điền sẵn giá trị `$data['food_address']`.
- **Dòng 94:** Dòng trống phân tách.
- **Dòng 95:** Nhãn `<label>Đường dẫn ảnh:</label>`.
- **Dòng 96:** Ô nhập đường dẫn ảnh `name="food_image"` điền sẵn đường dẫn cũ `$data['food_image']`.
- **Dòng 97:** Dòng trống phân tách.
- **Dòng 98:** Nhãn `<label>` nhắc lại định dạng chuỗi tùy chọn `Tên:Giá|Tên:Giá` để người sửa không nhập sai quy ước.
- **Dòng 99:** Ô nhập chuỗi tùy chọn `name="food_options"` điền sẵn `$data['food_options']`.
- **Dòng 100:** Dòng trống phân tách.
- **Dòng 101:** Nhãn `<label>Mô tả món:</label>`.
- **Dòng 102:** Khung nhập văn bản nhiều dòng `<textarea name="food_desc" rows="3">` chứa sẵn nội dung mô tả hiện tại `$data['food_desc']`.
- **Dòng 103:** Dòng trống phân tách.
- **Dòng 104:** Nút gửi form `<button type="submit">Cập nhật</button>` kích hoạt luồng `POST` ở dòng 18.
- **Dòng 105:** Đóng thẻ `</form>`.
- **Dòng 106:** Đóng thẻ `</section>`.
- **Dòng 107:** Đóng thẻ `</main>`.
- **Dòng 108:** Mở thẻ PHP `<?php`.
- **Dòng 109:** Gọi `ob_get_clean()` lấy toàn bộ HTML form sửa món vào biến `$content` và đóng bộ đệm.
- **Dòng 110:** Nhúng khung giao diện chung `layouts/main.php`.
- **Dòng 111:** Đóng thẻ PHP `?>`.

---

### 3.8. Tệp 8: `food-delete.php` (Toàn bộ 15 dòng)

Đây là **endpoint xử lý xóa món ăn (Delete trong CRUD)**. Tệp hoàn toàn **không có giao diện HTML** — chỉ nhận `POST['id']` từ nút Xóa bên `food-list.php`, gọi hàm xóa trong MySQL rồi lập tức chuyển hướng về danh sách.

```php
1: <?php
2: require_once 'includes/auth.php';
3: require_once 'includes/foods.php';
4: 
5: redirect_if_not_logged_in();
6: 
7: $id = isset($_POST['id']) ? (int)$_POST['id'] : '';
8: if ($id) {
9:     delete_food($id);
10: }
11: disconnect_db();
12: 
13: header("location: food-list.php");
14: exit;
15: ?>
```

- **Dòng 1:** Mở thẻ PHP.
- **Dòng 2:** Nạp `includes/auth.php` để khởi động session và có hàm `redirect_if_not_logged_in()`.
- **Dòng 3:** Nạp `includes/foods.php` để sử dụng hàm `delete_food()` và `disconnect_db()`.
- **Dòng 4:** Dòng trống ngăn cách.
- **Dòng 5:** Gọi `redirect_if_not_logged_in()` để chặn người chưa đăng nhập gửi request POST trực tiếp vào `food-delete.php` nhằm xóa dữ liệu trái phép.
- **Dòng 6:** Dòng trống ngăn cách.
- **Dòng 7:** Kiểm tra xem form có gửi `$_POST['id']` lên không: nếu có thì ép kiểu sang số nguyên `(int)$_POST['id']`, nếu không có thì gán chuỗi rỗng `''`. (Nhờ chỉ đọc từ `$_POST`, nếu ai đó vô tình gõ thẳng URL `food-delete.php?id=1` bằng `GET` thì `$id` sẽ là `''` và không xóa gì cả!).
- **Dòng 8:** Kiểm tra `if ($id)`: trong PHP, cả chuỗi rỗng `''` lẫn số `0` đều được đánh giá là `false`, nên điều kiện chỉ đúng khi `$id` là một số nguyên khác `0` hợp lệ.
- **Dòng 9:** Gọi hàm `delete_food($id)` thực thi câu lệnh `DELETE FROM tb_foods WHERE food_id = $id` trong MySQL.
- **Dòng 10:** Đóng khối `if ($id)`.
- **Dòng 11:** Gọi `disconnect_db()` đóng kết nối MySQL (nếu dòng 9 không chạy thì `$conn` đang `null`, hàm `disconnect_db()` tự bỏ qua an toàn).
- **Dòng 12:** Dòng trống ngăn cách.
- **Dòng 13:** Gửi HTTP Header chuyển hướng trình duyệt quay về trang danh sách `food-list.php` (chú ý HTTP header không phân biệt hoa thường tên khóa `location:` hay `Location:`).
- **Dòng 14:** Dừng ngay chương trình bằng `exit;`.
- **Dòng 15:** Đóng thẻ PHP `?>`.

---
## PHẦN 4: BỘ CÂU HỎI BẢO VỆ GIẢNG VIÊN HAY HỎI CHO PHẦN HOÀNG DŨNG & GỢI Ý TRẢ LỜI CHUẨN XÁC THEO CODE

> **Mẹo bảo vệ đạt điểm cao:** Khi giảng viên hỏi về một hạn chế có thật trong code, **tuyệt đối không chối hay trả lời sai sự thật**. Hãy thừa nhận thẳng thắn đúng theo những gì code đang làm, giải thích vì sao nhóm chọn cách đơn giản trong phạm vi bài tập lớn, rồi nêu ngay cách nâng cấp chuẩn công nghiệp — giảng viên sẽ đánh giá rất cao sự hiểu sâu code của bạn!

---

### Nhóm A: Câu hỏi về CSDL & Kết nối (`database.sql`, `includes/db.php`, `includes/foods.php`)

#### Câu 1: Trong `includes/db.php`, tại sao phải viết `global $conn;` và kiểm tra `if (!$conn)` trước khi gọi `mysqli_connect`? Tại sao sau `mysqli_close($conn)` lại phải gán `$conn = null;`?
- **Gợi ý trả lời:**
  - Trong PHP, biến khai báo ở ngoài hàm không tự động truy cập được bên trong hàm. Viết `global $conn;` (dòng 6 và 15) giúp các hàm `connect_db()`, `disconnect_db()` và các hàm trong `includes/foods.php` dùng chung **duy nhất 1 biến kết nối `$conn`**.
  - Kiểm tra `if (!$conn)` (dòng 7) áp dụng ý tưởng tái sử dụng kết nối (**Singleton đơn giản**): nếu 1 trang gọi nhiều hàm truy vấn liên tiếp (ví dụ `food-edit.php` gọi `get_food()` rồi gọi tiếp `edit_food()`), PHP sẽ dùng lại kết nối đang mở chứ không mở nhiều kết nối thừa gây tốn tài nguyên MySQL.
  - Sau khi đóng kết nối bằng `mysqli_close($conn)` (dòng 17), bắt buộc phải gán `$conn = null;` (dòng 18) vì nếu không đặt về `null`, `$conn` vẫn là một đối tượng đã đóng (khác `false`); nếu về sau gọi lại `connect_db()`, điều kiện `if (!$conn)` sẽ sai và không mở lại kết nối được nữa.

#### Câu 2: Tại sao trong `database.sql` và `includes/db.php` em chọn `utf8mb4` thay vì `utf8`?
- **Gợi ý trả lời:**
  - Trong MySQL, `utf8` cũ thực chất là `utf8mb3` (chỉ hỗ trợ tối đa 3 byte/ký tự), còn `utf8mb4` là chuẩn Unicode đầy đủ 4 byte/ký tự. Dùng `utf8mb4` ở cả CSDL (`database.sql` dòng 1) và đường truyền kết nối (`includes/db.php` dòng 9) đảm bảo lưu trữ và hiển thị 100% tiếng Việt có dấu (như *"Bánh đa cua Hải Phòng"*, *"Sủi dìn, chè vừng"*) và cả ký tự đặc biệt/emoji mà không bị lỗi thành dấu `???`.

#### Câu 3: Vì sao em thiết kế cột `food_options` lưu chuỗi `'Phần thường:45000|Phần đặc biệt:65000'` thay vì tách thành bảng riêng `tb_food_options`? Ưu và nhược điểm là gì?
- **Gợi ý trả lời:**
  - **Lý do chọn:** Trong phạm vi bài tập lớn web bán đồ ăn nhỏ, lưu chung vào 1 cột `VARCHAR(255)` giúp cấu trúc CSDL gọn nhẹ (không cần `JOIN` nhiều bảng), trang quản trị `food-add.php` / `food-edit.php` chỉ cần 1 ô `<input>` là nhập được ngay nhiều cỡ/giá, còn `thucdon.php` chỉ cần 2 hàm `explode('|')` (dòng 96) và `explode(':')` (dòng 122) để hiển thị.
  - **Nhược điểm (theo lý thuyết CSDL):** Cách này vi phạm dạng chuẩn thứ nhất (**1NF** — một ô chứa nhiều giá trị), khó thống kê/lọc theo giá từng size bằng SQL, và dễ lỗi nếu người quản trị gõ sai dấu `|` hoặc `:`. Nếu mở rộng thành hệ thống thực tế, nên tách bảng `tb_food_options(option_id, food_id, option_name, option_price)` có khóa ngoại `food_id` tham chiếu `tb_foods`.

---

### Nhóm B: Câu hỏi về Trang Thực đơn & Giỏ hàng (`thucdon.php`)

#### Câu 4: Tại sao ở dòng 35 của `thucdon.php`, em phải tạo khóa giỏ hàng là `$key = $food_id . '_' . md5($opt_label);` mà không dùng luôn `$_SESSION['cart'][$food_id]`?
- **Gợi ý trả lời:**
  - Nếu chỉ dùng `$food_id` làm khóa mảng, khi khách đặt 1 tô **Bún cá cay — Phần thường — Ít cay** rồi đặt thêm 1 tô **Bún cá cay — Phần đặc biệt — Nhiều cay**, cả 2 đều có cùng `food_id = 4` nên tô thứ 2 sẽ **ghi đè hoặc cộng dồn sai giá** vào tô thứ 1.
  - Khi ghép thêm `md5($opt_label)` (trong đó `$opt_label` đã gồm cả tên phần ăn lẫn độ cay ghép ở dòng 28), hai biến thể khác nhau sẽ cho ra 2 mã băm MD5 khác nhau → tách thành **2 dòng riêng biệt** trong `giohang.php`. Ngược lại, nếu khách chọn trùng y hệt món + phần + độ cay → tạo ra đúng `$key` cũ và dòng 37 tự động cộng dồn `quantity`.

#### Câu 5: Sau khi thêm vào giỏ hàng (dòng 49–55 của `thucdon.php`), tại sao em không hiển thị trang luôn mà lại `header('Location: thucdon.php?added=1&cat=...')` rồi `exit;`?
- **Gợi ý trả lời:**
  - Đây là mẫu thiết kế **PRG (Post → Redirect → Get)**:
    1. Tránh lỗi **gửi trùng form khi nhấn F5 (Refresh)**: nếu không chuyển hướng, trình duyệt vẫn giữ request `POST`, mỗi lần khách bấm F5 món sẽ bị tự động thêm thêm 1 lần nữa vào giỏ.
    2. Tham số `?added=1` cho phép dòng 70–72 hiển thị thông báo xanh *"Đã thêm món vào giỏ hàng! Xem giỏ hàng"* ngay sau khi tải lại trang.
    3. Tham số `&cat=...` (lấy từ `<input type="hidden" name="current_cat">` ở dòng 102) giữ nguyên danh mục khách đang xem (ví dụ đang lọc `mon-nuoc` thì thêm xong vẫn đứng ở `mon-nuoc`).
    4. Gọi `exit;` sau `header()` là bắt buộc để PHP dừng ngay, không chạy tiếp phần `get_all_foods()` bên dưới gây lãng phí truy vấn.

#### Câu 6: Em giải thích cách `ob_start()` và `$content = ob_get_clean(); include 'layouts/main.php';` hoạt động ở cuối các trang của em?
- **Gợi ý trả lời:**
  - Để tránh phải copy-paste phần `<head>`, thanh menu `<header>` và `<footer>` vào từng trang, nhóm tách khung dùng chung ra tệp `layouts/main.php` (do Đức Dũng phụ trách).
  - Trong các trang của Hoàng Dũng (`thucdon.php`, `food-list.php`, `food-add.php`, `food-edit.php`), `ob_start()` bật bộ đệm xuất để toàn bộ HTML riêng của trang được lưu tạm vào bộ nhớ; đến cuối trang `ob_get_clean()` gom toàn bộ đoạn HTML đó gán vào biến `$content` rồi nạp `layouts/main.php`. Bên trong `layouts/main.php` (dòng 62) chỉ cần gọi `<?php echo $content; ?>` để in phần thân trang vào đúng giữa Header và Footer, đồng thời dùng `$page_title` cho thẻ `<title>`.

---

### Nhóm C: Câu hỏi về Quản trị CRUD (`food-list.php`, `food-add.php`, `food-edit.php`, `food-delete.php`)

#### Câu 7: Ở `food-list.php` (dòng 44–48), tại sao nút Sửa lại dùng `type="button"` với `window.location` còn nút Xóa lại dùng `<form method="post">` trỏ sang `food-delete.php`? Tại sao không dùng thẻ `<a href="food-delete.php?id=...">` cho gọn?
- **Gợi ý trả lời:**
  - **Nút Sửa** chỉ mở trang xem/chỉnh sửa (chưa làm thay đổi dữ liệu) nên dùng `GET` qua `window.location = 'food-edit.php?id=...'`, và phải đặt `type="button"` để khi bấm vào nó **không vô tình submit** cái form Xóa đang bọc bên ngoài.
  - **Nút Xóa** làm thay đổi/xóa dữ liệu trong CSDL nên **không nên dùng `GET`** (vì URL `GET` dễ bị nhấp nhầm, bị lưu trong lịch sử trình duyệt, bị trình duyệt tải trước/bot quét gây xóa dữ liệu ngoài ý muốn). Dùng `<form method="post">` kết hợp `onclick="return confirm(...)"` giúp bắt buộc người dùng xác nhận trước khi gửi `$_POST['id']` sang `food-delete.php`. Ở `food-delete.php` dòng 7 cũng chỉ nhận `$_POST['id']`, nên gõ thẳng URL `food-delete.php?id=1` sẽ không xóa được gì.

#### Câu 8: So sánh điểm giống và khác nhau giữa `food-add.php` và `food-edit.php`?
- **Gợi ý trả lời:**
  - **Giống nhau:** Đều gọi `redirect_if_not_logged_in()`, dùng cùng bộ form 8 trường, cùng 3 luật kiểm tra dữ liệu (`food_name` không rỗng, `food_category` không rỗng, `food_price` không rỗng và `is_numeric`), giữ lại dữ liệu khi báo lỗi, xong việc đều `disconnect_db()` và chuyển về `food-list.php`.
  - **Khác nhau:**
    1. `food-add.php` khởi tạo `$data` gồm 8 chuỗi rỗng (dòng 9–18); còn `food-edit.php` đọc `$id = (int)$_GET['id']` (dòng 8) rồi gọi `get_food($id)` để nạp sẵn dữ liệu cũ từ MySQL; nếu không tìm thấy món (`empty($data)`) thì đá ngay về `food-list.php` (dòng 10–14).
    2. Khi không có lỗi, `food-add.php` gọi `add_food(...)` (lệnh `INSERT`), còn `food-edit.php` gọi `edit_food($id, ...)` (lệnh `UPDATE ... WHERE food_id = $id`).
    3. `food-edit.php` có thêm 1 dòng `disconnect_db();` ở dòng 56 (ngoài nhánh POST) vì trang này mở kết nối DB ngay lúc tải trang (GET) để chạy `get_food($id)`, còn `food-add.php` chỉ mở DB khi submit POST hợp lệ.

---

### Nhóm D: Câu hỏi "xoáy" về Bảo mật & Hạn chế thực tế trong code (Rất hay gặp khi bảo vệ!)

#### Câu 9 (Hạn chế thực tế #1 — Phân quyền): Hiện tại nếu em đăng nhập bằng tài khoản khách (`khach` — `role = 'user'`) thì có vào được `food-list.php` để xóa hết món ăn của quán không?
- **Gợi ý trả lời thẳng thắn & chuẩn xác:**
  - **Thực tế trong code hiện tại: CÓ thể vào được.** Lý do là cả 4 tệp `food-list.php`, `food-add.php`, `food-edit.php`, `food-delete.php` (dòng 5) mới chỉ gọi `redirect_if_not_logged_in()` trong `includes/auth.php` (dòng 7–13) — hàm này chỉ kiểm tra `if (!isset($_SESSION['user']))` (đã đăng nhập hay chưa) chứ **chưa kiểm tra cột `role`**. Tương tự ở `layouts/main.php` dòng 46 cũng hiện link *"Quản lý món"* cho mọi tài khoản đã đăng nhập.
  - **Cách khắc phục ngay:** Tạo thêm hàm `redirect_if_not_admin()` trong `includes/auth.php` kiểm tra `if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin')` rồi gọi ở đầu 4 tệp `food-*.php`, đồng thời chỉ hiện link *"Quản lý món"* trong `layouts/main.php` khi `$_SESSION['user']['role'] === 'admin'`.

#### Câu 10 (Hạn chế thực tế #2 — SQL Injection): Trong `includes/foods.php`, em dùng `addslashes()` nối trực tiếp biến vào chuỗi SQL (dòng 45–56, 68–88). Cách này có an toàn tuyệt đối chống SQL Injection không?
- **Gợi ý trả lời thẳng thắn & chuẩn xác:**
  - **Chưa an toàn tuyệt đối.** Đối với số nguyên (`$food_id`, `$food_price`) em đã ép kiểu `(int)` nên rất an toàn. Tuy nhiên với các cột chuỗi (`$food_name`, `$food_desc`...), `addslashes()` chỉ thêm dấu `\` một cách máy móc mà không hiểu bộ mã ký tự của kết nối MySQL (nên kém an toàn hơn `mysqli_real_escape_string()` và không thể bằng **Prepared Statements**).
  - **Cách nâng cấp chuẩn:** Chuyển sang dùng **Prepared Statements** (`mysqli_prepare`, `mysqli_stmt_bind_param`, `mysqli_stmt_execute`) — tách hoàn toàn câu lệnh SQL và dữ liệu tham số, loại bỏ 100% nguy cơ SQL Injection:
    ```php
    $stmt = mysqli_prepare($conn, "INSERT INTO tb_foods(food_name, food_category, food_tag, food_desc, food_address, food_price, food_image, food_options) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sssssiss", $food_name, $food_category, $food_tag, $food_desc, $food_address, $food_price, $food_image, $food_options);
    $ok = mysqli_stmt_execute($stmt);
    ```

#### Câu 11 (Hạn chế thực tế #3 — Giả mạo giá ở phía Client): Ở `thucdon.php` dòng 19–25, nếu khách bật F12 (DevTools) sửa `<option value="Cỡ lớn:85000">` thành `<option value="Cỡ lớn:1000">` rồi bấm Thêm vào giỏ, hệ thống tính giá bao nhiêu?
- **Gợi ý trả lời thẳng thắn & chuẩn xác:**
  - **Thực tế trong code hiện tại:** Hệ thống sẽ lấy luôn giá `1000` đ! Vì dòng 20–23 đang tin tưởng và tách trực tiếp `$parts = explode(':', $_POST['food_option']); $price = (int)$parts[1];` từ dữ liệu trình duyệt gửi lên mà **chưa đối chiếu lại** với danh sách tùy chọn gốc lưu trong `$food['food_options']` của CSDL.
  - **Cách khắc phục chuẩn (Nguyên tắc "Never trust client input"):** Sau khi gọi `$food = get_food($food_id);`, phía server tự tách `$valid_options = explode('|', $food['food_options']);`, kiểm tra xem `$_POST['food_option']` có nằm đúng trong mảng `$valid_options` bằng `in_array()` hay không; chỉ khi khớp mới lấy nhãn và giá tương ứng từ dữ liệu DB (hoặc chỉ gửi tên/chỉ số biến thể lên rồi server tự tra giá trong DB).

#### Câu 12 (Hạn chế thực tế #4 — Tìm kiếm tiếng Việt & Hiệu năng lọc): Ở `thucdon.php` dòng 92 và `food-list.php` dòng 34, em tải toàn bộ `get_all_foods()` rồi mới lọc bằng `strpos(strtolower(...))`. Có vấn đề gì khi tìm tiếng Việt có dấu hoặc khi quán có 10.000 món?
- **Gợi ý trả lời thẳng thắn & chuẩn xác:**
  - Có **2 hạn chế** cần lưu ý:
    1. **Lỗi chữ hoa tiếng Việt có dấu:** Hàm `strtolower()` của PHP chỉ hạ chữ thường cho bảng mã ASCII (`A–Z`), không hạ được chữ hoa tiếng Việt như `Đ`, `Á`, `Ố`, `Ư` (ví dụ gõ `"đặc sản"` hoặc `"bánh đa"` vẫn khớp `"Bánh đa"`, nhưng nếu tên có chữ `"Đậu"` mà gõ `"đậu"` sẽ không khớp). Giải pháp: dùng `mb_strtolower(..., 'UTF-8')` và `mb_strpos(..., 'UTF-8')`.
    2. **Hiệu năng khi dữ liệu lớn:** Hiện tại chỉ có 10 món nên lọc bằng PHP rất nhanh; nhưng nếu quán có hàng nghìn món, tải toàn bộ bảng về PHP rồi mới lọc sẽ tốn RAM. Giải pháp: đẩy bộ lọc `WHERE food_category = ? AND food_name LIKE ?` xuống cho MySQL xử lý trực tiếp (kèm `LIMIT/OFFSET` để phân trang) — MySQL `utf8mb4_unicode_ci` còn tự hỗ trợ so sánh tiếng Việt không phân biệt hoa/thường rất chuẩn.

#### Câu 13 (Hạn chế nhỏ khác để ghi điểm cộng): Còn điểm nào có thể cải thiện thêm ở phần Validate & Xóa món không?
- **Gợi ý trả lời:**
  - **Validate giá (`food-add.php` dòng 38 & `food-edit.php` dòng 34):** Đang dùng `empty($data['food_price']) || !is_numeric($data['food_price'])` nên cho phép nhập số âm (ví dụ `-5000` vẫn là `is_numeric` và khác `empty`). Nên đổi thành `!is_numeric($data['food_price']) || (int)$data['food_price'] < 0`.
  - **Xóa món & toàn vẹn lịch sử đơn hàng:** Khi xóa 1 món ở `food-delete.php`, bảng `tb_order_items` cũ vẫn giữ nguyên lịch sử đơn hàng vì QA đã lưu bản sao `food_name` và `price` lúc đặt. Tuy nhiên trong thực tế nên dùng **xóa mềm (Soft Delete)** — thêm cột `is_active = 0` thay vì `DELETE` cứng để tránh mất dữ liệu báo cáo doanh thu, và bổ sung **CSRF Token** trong các form `POST` quản trị.

---

### Gợi ý Kịch bản Demo 3 phút cho Hoàng Dũng khi bảo vệ

1. **Phút 1 — Giới thiệu CSDL & Thực đơn động (`database.sql`, `db.php`, `thucdon.php`):**
   - Mở phpMyAdmin cho giảng viên xem nhanh bảng `tb_foods` với 10 món mẫu và định dạng cột `food_options`.
   - Mở `thucdon.php`: bấm lọc danh mục **Món nước** (chỉ rõ nút `active` đổi màu và chỉ món nước mới hiện ô **Độ cay**), gõ từ khóa tìm kiếm `"bún"`.
   - Chọn **Bún cá cay — Phần đặc biệt — Nhiều cay — Số lượng 2** → bấm **"+ Thêm vào giỏ hàng"** → chỉ rõ URL chuyển về `?added=1&cat=mon-nuoc`, huy hiệu giỏ hàng trên Header tăng lên `2`, bấm F5 để chứng minh PRG không bị thêm trùng.
2. **Phút 2 — Demo luồng nối sang QA (`giohang.php`) & Bảo vệ trang quản trị (`food-list.php`):**
   - Bấm **"Xem giỏ hàng"** để thấy món vừa thêm kèm biến thể `"Phần đặc biệt - Nhiều cay"` đã nằm gọn trong giỏ của QA.
   - Khi chưa đăng nhập, gõ thẳng `food-list.php` lên thanh địa chỉ → bị đẩy về `login.php` (chứng minh liên kết `redirect_if_not_logged_in()` với Đức Dũng).
3. **Phút 3 — Demo đủ 4 thao tác CRUD (`food-list` → `food-add` → `food-edit` → `food-delete`):**
   - Đăng nhập bằng `admin`, vào **Quản lý món** (`food-list.php`), thử tìm theo ID (`4`) và theo tên (`cháo`).
   - Bấm **Thêm món ăn mới** (`food-add.php`): cố tình bấm Lưu khi để trống để hiện thông báo lỗi đỏ Validation → sau đó nhập đủ món mới kèm `food_options` → bấm Lưu → quay ra `thucdon.php` thấy món mới xuất hiện ngay.
   - Bấm **Sửa** (`food-edit.php?id=...`): đổi giá → bấm Cập nhật → thấy giá đổi ngay.
   - Bấm **Xóa** → thấy hộp thoại `confirm` hiện lên → bấm OK → món biến mất khỏi bảng và CSDL (`food-delete.php`).
