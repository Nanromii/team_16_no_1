# No1 — Quản lý mượn và trả thiết bị

> Đặc tả chức năng đề No1, sinh bởi `tools/no1_thiet_bi.py` (bản gốc: `excel/No1_muon_tra_thiet_bi_v1.0 (1).xlsx`, đã chỉnh theo nghiệp vụ mới). Mỗi mục `##` là một màn hình; tên màn hình có tiền tố **[Admin]** / **[User]** theo quyền được vào.
> Bản giao diện (màu sắc, bố cục màn hình): [No1_muon_tra_thiet_bi.html](No1_muon_tra_thiet_bi.html).

## folder

**QUẢN LÝ MƯỢN VÀ TRẢ THIẾT BỊ**

Đặc tả chức năng: giao diện, điều kiện kiểm tra, thao tác và ánh xạ dữ liệu.

Hai loại tài khoản:

- **Admin** (bảng `admins`): quản lý phòng học, thiết bị, xem lịch sử mượn (export CSV), quản lý user.
- **User** (bảng `users`) — chính là **giáo viên**: tự đăng ký (có phần tự giới thiệu), tìm thiết bị khả dụng, mượn / trả thiết bị bằng popup kèm ghi chú và ảnh chụp thiết bị.

Luồng nhập liệu nhiều bước: NHẬP THÔNG TIN → XÁC NHẬN THÔNG TIN → HOÀN TẤT. Mượn / trả: popup trên màn hình tìm kiếm, không chuyển trang.

**Danh mục nội dung:**

- DB — Cấu trúc dữ liệu và các điểm cần xác nhận
- No1.Login + Home
- No2.[Admin] Phòng học > tìm kiếm
- No3.[Admin] Phòng học > Đăng ký
- No4.[Admin] Phòng học > Sửa
- No5.[Admin] Loại thiết bị > tìm kiếm
- No6.[Admin] Loại thiết bị > Đăng ký
- No7.[Admin] Loại thiết bị > Sửa
- No8.[Admin] Thiết bị > tìm kiếm
- No9.[Admin] Thiết bị > Đăng ký
- No10.[Admin] Thiết bị > Sửa
- No11.[Admin] Thiết bị > Lịch sử mượn
- No12.[Admin] Quản lý user > tìm kiếm
- No13.[User] Đăng ký
- No14.[User] Kích hoạt email
- No15.[User] Hồ sơ
- No16.[User] Thiết bị > tìm kiếm
- No17.[User] Thiết bị > mượn (popup)
- No18.[User] Thiết bị > trả (popup)
- BATCH — Xóa user chưa kích hoạt (cron)
- BATCH — Nhắc trả thiết bị quá hạn (cron)

## DB

### CẤU TRÚC DỮ LIỆU — QUẢN LÝ MƯỢN VÀ TRẢ THIẾT BỊ

#### admins

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | login_id | varchar(20) |  |  | o |  |
| 3 | password | varchar(64) |  |  |  |  |
| 4 | actived_flag | int(1) | 1 |  |  | 0: Chưa kích hoạt; 1: Đã kích hoạt |
| 5 | reset_password_token | varchar(100) |  |  |  |  |
| 6 | updated | datetime |  |  |  |  |
| 7 | created | datetime |  |  |  |  |

#### classrooms

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | name | varchar(250) |  |  |  |  |
| 3 | avatar | varchar(250) |  |  |  | Tên tệp ảnh đại diện; không lưu đường dẫn trong DB. |
| 4 | description | text |  |  |  |  |
| 5 | building | char(10) |  |  |  | Mã tòa nhà |
| 6 | updated | datetime |  |  |  |  |
| 7 | created | datetime |  |  |  |  |

#### device_types

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | code | char(2) |  |  | o | Mã loại = 2 ký tự đầu của mã thiết bị |
| 3 | name | varchar(50) |  |  | o | Tên loại |
| 4 | max_hours | int(3) | 8 |  |  | Số giờ mượn tối đa của 1 lượt |
| 5 | description | varchar(500) |  |  |  |  |
| 6 | updated | datetime |  |  |  |  |
| 7 | created | datetime |  |  |  |  |

#### devices

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | code | char(6) |  |  | o | Mã thiết bị: 6 ký tự chữ in hoa / số, vd MC0001 |
| 3 | device_type_id | int(10) |  |  |  | device_types.id |
| 4 | name | varchar(250) |  |  |  |  |
| 5 | description | text |  |  |  |  |
| 6 | available_flag | int(1) | 1 |  |  | 1: Khả dụng (có thể sử dụng); 0: Đang hỏng (không cho mượn) |
| 7 | updated | datetime |  |  |  |  |
| 8 | created | datetime |  |  |  |  |

#### device_images

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | device_id | int(10) |  |  |  | devices.id |
| 3 | file_name | varchar(250) |  |  |  | Tên tệp trong web/device |
| 4 | sort_order | int(3) | 1 |  |  | Thứ tự ảnh; ảnh nhỏ nhất là ảnh đại diện |
| 5 | created | datetime |  |  |  |  |

#### transactions

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | device_id | int(10) |  |  |  | devices.id |
| 3 | user_id | int(10) |  |  |  | users.id — giáo viên mượn (thay cho teacher_id cũ) |
| 4 | classroom_id | int(10) |  |  |  | classrooms.id — phòng sử dụng thiết bị |
| 5 | start_transaction_plan | datetime |  |  |  | Bắt đầu dự kiến |
| 6 | end_transaction_plan | datetime |  |  |  | Kết thúc dự kiến |
| 7 | borrow_note | text |  |  |  | Ghi chú lúc mượn |
| 8 | returned_date | datetime |  |  |  | Thời điểm trả; NULL = đang mượn |
| 9 | return_note | text |  |  |  | Ghi chú lúc trả |
| 10 | reminded_at | datetime |  |  |  | Lần gần nhất batch gửi email nhắc trả (chống gửi lặp) |
| 11 | updated | datetime |  |  |  |  |
| 12 | created | datetime |  |  |  |  |

#### transaction_images

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | transaction_id | int(10) |  |  |  | transactions.id |
| 3 | type | int(1) |  |  |  | 1: Ảnh chụp lúc mượn; 2: Ảnh chụp lúc trả |
| 4 | file_name | varchar(250) |  |  |  | Tên tệp trong web/borrow |
| 5 | sort_order | int(3) | 1 |  |  | Thứ tự ảnh; ảnh nhỏ nhất là ảnh đầu tiên |
| 6 | created | datetime |  |  |  |  |

#### users

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | email | varchar(100) |  |  | o | Dùng để đăng nhập. User tự đăng ký: bắt buộc |
| 3 | password | varchar(255) |  |  |  | password_hash(); không lưu mật khẩu gốc |
| 4 | name | varchar(50) |  |  |  | Tên hiển thị |
| 5 | avatar | varchar(250) |  |  |  | Tên tệp ảnh trong web/avatar; rỗng = ảnh mặc định |
| 6 | introduction | text |  |  |  | Tự giới thiệu (user là giáo viên) |
| 7 | status | int(1) | 0 |  |  | 0: Chưa kích hoạt; 1: Hoạt động; 2: Bị khóa |
| 8 | activation_token | varchar(64) |  |  |  | bin2hex(random_bytes(32)); rỗng sau khi kích hoạt |
| 9 | token_expired | datetime |  |  |  | Hạn link kích hoạt = thời điểm đăng ký + 24 giờ |
| 10 | last_login | datetime |  |  |  | Lần đăng nhập gần nhất |
| 11 | reset_requested | int(1) | 0 |  |  | 1: user đang yêu cầu cấp lại mật khẩu; 0: không có yêu cầu |
| 12 | reset_requested_at | datetime |  |  |  | Thời điểm yêu cầu cấp lại mật khẩu gần nhất |
| 13 | updated | datetime |  |  |  |  |
| 14 | created | datetime |  |  |  | Thời điểm đăng ký (batch dùng trường này) |

### ĐỐI CHIẾU NGHIỆP VỤ

Các quyết định thiết kế đã chọn cho đề quản lý mượn và trả thiết bị:

- **Loại thiết bị**: Bảng device_types (admin quản lý): mã loại 2 chữ là tiền tố mã thiết bị; max_hours giới hạn độ dài 1 lượt mượn (end_transaction_plan − start_transaction_plan ≤ max_hours).
- **Quá hạn trả**: Lượt mượn chưa trả (returned_date IS NULL) và end_transaction_plan < NOW(). Hiển thị ở tổng quan trang chủ admin và được batch nhắc trả gửi email.
- **Bỏ bảng teachers**: User (giáo viên) tự đăng ký trong bảng users nên bỏ màn hình quản lý giáo viên và bảng teachers; transactions.teacher_id đổi thành transactions.user_id.
- **Trạng thái mượn**: Thiết bị Đang mượn khi có transactions của thiết bị với returned_date IS NULL; ngược lại Đang rảnh (thống nhất một quy tắc, thay cho điều kiện gốc có thể trả về cả hai).
- **Khả dụng**: devices.available_flag = 0 (đang hỏng): không hiển thị cho user, không cho mượn. Chỉ sửa được thiết bị đang rảnh nên không thể chuyển sang hỏng khi đang có người mượn.
- **Thời gian mượn**: Thời gian kết thúc phải sau thời gian bắt đầu. Chưa kiểm tra trùng lịch đặt trước (mỗi thiết bị chỉ có 1 lượt mượn đang mở).
- **Mượn đồng thời**: Khi mượn: beginTransaction, SELECT thiết bị … FOR UPDATE, kiểm tra còn khả dụng và đang rảnh rồi mới INSERT, tránh 2 người cùng mượn 1 thiết bị.
- **Ảnh**: Ảnh thiết bị lưu web/device, ảnh chụp lúc mượn / trả lưu web/borrow; DB chỉ lưu tên tệp. Kiểm tra phần mở rộng và kiểu MIME thật của từng tệp.
- **Phòng học**: Giữ quản lý phòng học (admin); user chọn phòng sử dụng thiết bị khi mượn.
- **Admin / user**: admin dùng bảng admins, tạo sẵn bằng SQL, không có màn hình đăng ký. User thường tự đăng ký, lưu ở bảng users. Session tách riêng: $_SESSION['admin'] và $_SESSION['user']; trang của admin không nhận session user và ngược lại.
- **Kích hoạt email**: user tự đăng ký có status = 0, chỉ đăng nhập được sau khi bấm link trong email (token dùng 1 lần, hạn 24 giờ). Batch mỗi giờ xóa user status = 0 đăng ký quá 1 ngày.
- **Mật khẩu user**: password_hash() / password_verify(). Bảng admins giữ cơ chế cũ của đề.
- **Quên mật khẩu**: user chỉ gửi yêu cầu (bật cờ users.reset_requested), hệ thống KHÔNG tự gửi email. Gửi yêu cầu bao nhiêu lần cũng chỉ là 1 cờ. Admin bấm Reset mật khẩu ở màn hình quản lý user thì mới sinh mật khẩu ngẫu nhiên, gửi email cho user và tắt cờ (nút Reset biến mất).
- **Xem ảnh trong danh sách**: ở mọi bảng danh sách có ảnh (avatar, ảnh sản phẩm / thiết bị...), bấm vào ảnh thì mở popup xem ảnh cỡ lớn ngay trên màn hình (không chuyển trang); popup có nút Đóng / × để đóng, bấm ra ngoài cũng đóng.
- **Khóa tài khoản**: status = 2. Mỗi request của user đọc lại status từ DB, bị khóa thì hủy session ngay (không đợi đăng xuất).

## No1.Login + Home

### LOGIN + HOME

### ĐĂNG NHẬP

> **Màn hình mẫu:** Người dùng · Mật khẩu · Quên mật khẩu

#### 1) Đặc tả giao diện

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Người dùng | Ô nhập văn bản |  | Bắt buộc<br>Tối thiểu 4 ký tự<br>Kiểm tra tồn tại | "Hãy nhập login id"<br>"Hãy nhập login id tối thiểu 4 ký tự"<br>"login id và password không đúng" | User nhập email, admin nhập login_id. Xem mục Phân quyền khi đăng nhập. |
| 2 | Mật khẩu | Ô nhập mật khẩu |  | Bắt buộc<br>Tối thiểu 6 ký tự | "Hãy nhập password"<br>"Hãy nhập mật khẩu tối thiểu 6 ký tự" |  |

#### 2) Đặc tả thao tác

##### 2.1) Quên mật khẩu

Di chuyển tới khối QUÊN MẬT KHẨU (nhập email) ngay dưới TRANG CHỦ của màn hình này.

##### 2.2) Đăng nhập

Khi nhấn vào đăng nhập, sẽ tiến hành gửi biểu mẫu. Sau khi gửi biểu mẫu, PHP tiến hành validate theo rule validation ở phần "Đặc tả giao diện".

Trường hợp không có lỗi nào, thì di chuyển sang TRANG CHỦ (USER) hoặc TRANG CHỦ (ADMIN) theo quyền

Trường hợp có lỗi, thì hiển thị nội dung lỗi bên trên item có lỗi & hiển thị lại giá trị đã input

#### Phân quyền khi đăng nhập

Hệ thống có 2 loại tài khoản nhưng dùng **chung một màn hình ĐĂNG NHẬP** (màn hình này):

| Loại | Bảng | Nhập ở ô Người dùng | Sau khi đăng nhập |
|---|---|---|---|
| User | users | email | Lưu $_SESSION['user'] (id, email, name, avatar, role = 'user'); chuyển sang TRANG CHỦ (USER) |
| Admin | admins | login_id | Lưu $_SESSION['admin'] (id, login_id, role = 'admin'); chuyển sang TRANG CHỦ (ADMIN) |

Thứ tự kiểm tra khi nhấn Đăng nhập (sau khi validate bắt buộc / độ dài):

| Bước | Xử lý | Kết quả |
|---|---|---|
| 1 | **Luôn tìm trong bảng users trước**: SELECT … FROM users WHERE email = :login | Có bản ghi → sang bước 2. Không có → bước 3 |
| 2 | password_verify(mật khẩu, users.password); đúng thì kiểm tra users.status | status = 1: đăng nhập với **quyền user**. status = 0: “Tài khoản chưa được kích hoạt. Vui lòng kiểm tra email.” status = 2: “Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.” Sai mật khẩu: “Tài khoản hoặc mật khẩu không đúng.” (không thử tiếp bảng admins) |
| 3 | Tìm trong bảng admins: WHERE login_id = :login AND actived_flag = 1, rồi kiểm tra mật khẩu theo cơ chế của bảng admins | Đúng: đăng nhập với **quyền admin**. Sai / không có: “Tài khoản hoặc mật khẩu không đúng.” |

- Đăng nhập thành công: session_regenerate_id(true); với user thì UPDATE users.last_login.
- Mọi màn hình kiểm tra quyền **phía server** ở đầu trang: màn hình của admin chỉ nhận $_SESSION['admin'], màn hình của user chỉ nhận $_SESSION['user']. Sai quyền hoặc chưa đăng nhập: chuyển về màn hình ĐĂNG NHẬP. Không dựa vào việc ẩn menu ở giao diện.
- Với user, mỗi request đọc lại users.status; khác 1 thì hủy session và chuyển về ĐĂNG NHẬP.
- Không để lộ tài khoản thuộc bảng nào: thông báo sai luôn là “Tài khoản hoặc mật khẩu không đúng.”

> **Ghi chú:** Trong thực tế, người ta **không gộp** màn hình đăng nhập của user và admin làm một vì lý do bảo mật (trang quản trị thường tách URL riêng, giới hạn IP / VPN, bật xác thực 2 bước, không để lộ đường vào trang quản trị cho người dùng thường, và tránh việc dò tài khoản admin qua form đăng nhập công khai). Ở đề này gộp chung một màn hình đăng nhập **để luyện phần phân quyền** (kiểm tra bảng nào trước, lưu quyền vào session, chặn truy cập sai quyền).

### TRANG CHỦ (ADMIN)

> **Màn hình mẫu:** [Header phải: avatar tròn · admin001 ▾ → Logout] · Phòng học · Loại thiết bị · Thiết bị · Lịch sử mượn · Tìm kiếm · Thêm mới · Xem lịch sử · [Tổng quan hôm nay]

#### 1) Đặc tả giao diện

Thông tin người đăng nhập nằm ở **góc phải header** của màn hình (không còn hiển thị trong thân trang):

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Diễn giải |
|---|---|---|---|---|
| 1 | Avatar | Hình ảnh tròn 32 × 32 px | Admin không có ảnh đại diện: luôn dùng icon mặc định | Chưa có ảnh: icon mặc định hình người màu xám mờ (kiểu Facebook) |
| 2 | Tên đăng nhập | Nút (mở menu con) | admins.login_id | Bấm vào tên: mở / đóng menu con; bấm ra ngoài thì đóng |
| 3 | Thời gian đăng nhập | Nhãn hiển thị (dòng đầu menu con) | Thời điểm đăng nhập thành công, định dạng Y-m-d H:i |  |
| 4 | Logout | Mục menu con |  | Xóa $_SESSION['admin'], chuyển về màn hình ĐĂNG NHẬP |

Menu con của admin chỉ có Logout (không có My Profile vì tài khoản admin được cấu hình trực tiếp trong DB).

#### 2) Đặc tả thao tác

Các link di chuyển đến các màn hình/chức năng tương ứng (Quản lý user, Phòng học, Loại thiết bị, Thiết bị, Lịch sử mượn).

**Tổng quan hôm nay** (dưới menu, chỉ trang chủ admin): 4 thẻ — Thiết bị (khả dụng / đang hỏng); Đang được mượn; **Quá hạn trả** (lượt mượn chưa trả có end_transaction_plan < NOW(), số là link sang Lịch sử mượn); Lượt mượn hôm nay. Bảng “Đang quá hạn trả” tối đa 5 dòng: mã + tên thiết bị, người mượn, phòng, hạn trả, quá hạn bao lâu (giờ / ngày), sắp quá hạn lâu nhất lên đầu.

Các màn hình nghiệp vụ yêu cầu người dùng đăng nhập trước khi truy cập.

Nếu truy cập trực tiếp URL khi chưa đăng nhập, chuyển về màn hình ĐĂNG NHẬP.

### TRANG CHỦ (USER)

> **Màn hình mẫu:** [Header phải: avatar tròn · user001 ▾ → My Profile / Logout] · Mượn / trả thiết bị · Tài khoản

#### 1) Đặc tả giao diện

Bố cục giống TRANG CHỦ (ADMIN). Khác biệt:

| STT | Mục | TRANG CHỦ (ADMIN) | TRANG CHỦ (USER) |
|---|---|---|---|
| 1 | Tên login ở header | admins.login_id (vd admin001) | users.name (vd user001) |
| 2 | Avatar ở header | icon mặc định | web/avatar/{users.avatar}; rỗng thì icon mặc định |
| 3 | Menu con ở header | Chỉ có Logout | My Profile (chuyển sang màn hình User > Hồ sơ) và Logout |
| 4 | Menu Quản lý user | Có | **Không có** |

Menu của TRANG CHỦ (USER) chỉ gồm các màn hình user được phép vào: [User] Thiết bị > tìm kiếm (mượn / trả bằng popup) và [User] Hồ sơ. Các màn hình [Admin] (phòng học, thiết bị, lịch sử mượn, quản lý user) không hiển thị và tự chặn quyền phía server.

#### 2) Đặc tả thao tác

Các link di chuyển đến màn hình tương ứng. Logout: xóa $_SESSION['user'], chuyển về màn hình ĐĂNG NHẬP.

### QUÊN MẬT KHẨU (USER)

> **Màn hình mẫu:** Email · Gửi yêu cầu · Đăng nhập

#### 0) Trạng thái khởi tạo

Không cần đăng nhập. Hiển thị biểu mẫu trống.

Màn hình này KHÔNG gửi email. Chỉ ghi nhận yêu cầu để admin xử lý ở màn hình quản lý user (admin bấm Reset mật khẩu thì hệ thống mới sinh mật khẩu ngẫu nhiên và gửi email).

#### 1) Đặc tả giao diện

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Email | Ô nhập văn bản |  | Bắt buộc<br>Đúng định dạng email | "Hãy nhập email."<br>"Email không đúng định dạng." |  |

#### 2) Đặc tả thao tác

##### 2.1) Gửi yêu cầu

Validate phía PHP. Hợp lệ thì tìm users theo email:

| STT | Trường hợp | Xử lý |
|---|---|---|
| 1 | Có user, status = 1 | UPDATE users SET reset_requested = 1, reset_requested_at = NOW(). Đã có yêu cầu trước đó thì chỉ cập nhật thời điểm — vẫn là 1 yêu cầu |
| 2 | Không có user / chưa kích hoạt / bị khóa | Không xử lý gì |

Cả 2 trường hợp đều hiển thị cùng một thông báo: “Đã ghi nhận yêu cầu. Nếu email đã đăng ký, mật khẩu mới sẽ được gửi tới email sau khi quản trị viên xác nhận.” (không để lộ email có tồn tại hay không).

Chống gửi liên tục: cùng phiên gửi quá 5 lần trong 10 phút thì báo “Vui lòng thử lại sau.”


## No2.[Admin] Phòng học > tìm kiếm

### PHÒNG HỌC > TÌM KIẾM

> **Màn hình mẫu:** Tòa nhà · Từ khóa

#### Số phòng học tìm thấy: XXX

**Màn hình mẫu — bảng danh sách:**

| STT | Tên phòng học | Tòa nhà | Mô tả chi tiết | Thao tác |
|---|---|---|---|---|
| 1 | Phòng thực hành 1 | A5 | Phòng 40 chỗ, có máy chiếu. |  |
| 2 | Phòng học 2 | T3 | Phòng 50 chỗ, có máy chiếu. |  |
| 3 | Phòng học 3 | T4 | Phòng 60 chỗ, có máy chiếu. |  |
| 4 | Phòng thực hành 4 | T5 | Phòng 70 chỗ, có máy chiếu. |  |

#### 0) Trạng thái khởi tạo

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

Lấy các bản ghi từ classrooms và hiển thị theo đặc tả kết quả tìm kiếm. Sắp xếp giảm dần theo ID bản ghi.

Có phân trang: mặc định 10 dòng / trang, cho chọn 10 hoặc 20 dòng / trang.

#### 1) Đặc tả giao diện

##### 1.1) Bộ lọc tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi |
|---|---|---|---|---|---|
| 1 | Tòa nhà | Danh sách chọn | {A5, T3, T4, T5} |  |  |
| 2 | Từ khóa | Ô nhập văn bản |  |  |  |

##### 1.2) Kết quả tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Diễn giải |
|---|---|---|---|---|
| 1 | Số kết quả tìm kiếm | Nhãn hiển thị | Số bản ghi thỏa mãn điều kiện tìm kiếm |  |
| 2 | STT | Nhãn hiển thị | Số thứ tự tăng dần của bản ghi |  |
| 3 | Tên phòng học | Nhãn hiển thị | classrooms.name |  |
| 4 | Tòa nhà | Nhãn hiển thị | classrooms.building |  |
| 5 | Mô tả chi tiết | Nhãn hiển thị | classrooms.description |  |
| 6 | Xóa | nút |  | Thực hiện chức năng xóa |
| 7 | Sửa | nút |  | Thực hiện chức năng edit |

#### 2) Đặc tả thao tác

##### 2.0) Tìm kiếm

Khi nhấn Tìm kiếm, gửi bộ lọc và truy vấn bảng classrooms cùng các bảng liên quan theo điều kiện bên dưới. Trường bỏ trống thì không lọc theo trường đó.

| STT | biểu mẫu search | Kiểu so sánh | trường tương ứng trong DB |
|---|---|---|---|
| 1 | Tòa nhà | chính xác ( = ) | classrooms.building |
| 2 | Từ khóa | gần đúng ( LIKE %% ) | classrooms.name hoặc classrooms.description |

##### 2.1) Xóa

Khi nhấn Xóa, hiển thị hộp thoại: “Bạn có chắc chắn muốn xóa phòng học {thông tin bản ghi được chọn}?”

Nếu nhấn Cancel: sẽ đóng hộp thoại và ko xử lý gì

Nếu chọn OK, xóa bản ghi được chọn trong DB và tải lại danh sách.

Không cho xóa phòng học đã có lượt mượn thiết bị (transactions.classroom_id): “Phòng học đã có lịch sử mượn thiết bị, không thể xóa.”

##### 2.2) Sửa

Khi nhấn Sửa, chuyển sang màn hình sửa phòng học. Truyền ID bản ghi được chọn trên URL để tải đúng dữ liệu.


## No3.[Admin] Phòng học > Đăng ký

### PHÒNG HỌC > ĐĂNG KÝ

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Tên phòng học · Tòa nhà · Mô tả chi tiết · Avatar

#### 0) Trạng thái khởi tạo

Hiển thị biểu mẫu trống.

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Tên phòng học | Ô nhập văn bản |  | Bắt buộc<br>Tối đa 100 ký tự | Hãy nhập tên phòng học.<br>Không nhập quá 100 ký tự. |  |
| 2 | Tòa nhà | Danh sách chọn | {A5, T3, T4, T5} | Bắt buộc | Hãy chọn tòa nhà. |  |
| 3 | Mô tả chi tiết | Ô nhập nhiều dòng |  | Bắt buộc<br>Tối đa 1000 ký tự | Hãy nhập mô tả chi tiết.<br>Không nhập quá 1000 ký tự. |  |
| 4 | Avatar | Chọn tệp |  | Bắt buộc khi đăng ký; khi sửa được bỏ trống (giữ ảnh cũ)<br>Định dạng jpg, jpeg, png, gif<br>Tối đa 2MB | Hãy chọn avatar.<br>Avatar phải là ảnh jpg, jpeg, png hoặc gif.<br>Avatar không vượt quá 2MB. |  |

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Khi nhấn Xác nhận, gửi biểu mẫu và kiểm tra dữ liệu phía server (PHP) theo các điều kiện trong phần Đặc tả giao diện.

Nếu dữ liệu không hợp lệ, hiển thị thông báo lỗi tại trường tương ứng và giữ lại giá trị đã nhập.

Nếu dữ liệu hợp lệ, chuyển sang bước XÁC NHẬN THÔNG TIN.

### 2) XÁC NHẬN THÔNG TIN

> **Màn hình mẫu:** Tên phòng học · Tòa nhà · Mô tả chi tiết · Avatar

#### 0) Trạng thái khởi tạo

Hiển thị các giá trị đã nhập ở bước NHẬP THÔNG TIN (chỉ đọc).

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Tên phòng học | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 2 | Tòa nhà | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 3 | Mô tả chi tiết | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 4 | Avatar | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |

#### 2) Đặc tả thao tác

##### 2.1) Đăng ký

Thêm bản ghi mới (INSERT). Trước khi lưu, kiểm tra lại các điều kiện không trùng; khi lưu thành công, chuyển sang bước HOÀN TẤT.

Quy tắc thêm dữ liệu (INSERT)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | classrooms | name | giá trị của item "Tên phòng học" |
| 2 | classrooms | building | giá trị của item "Tòa nhà" |
| 3 | classrooms | description | giá trị của item "Mô tả chi tiết" |
| 4 | classrooms | avatar | tên tệp mới trong web/avatar; khi sửa không chọn ảnh thì giữ ảnh cũ |

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN và giữ các giá trị đã nhập.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Bạn đã đăng ký thành công phòng học. · Trở về trang chủ


## No4.[Admin] Phòng học > Sửa

### PHÒNG HỌC > SỬA

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Tên phòng học · Tòa nhà · Mô tả chi tiết · Avatar

#### 0) Trạng thái khởi tạo

Hiển thị biểu mẫu với các giá trị tương ứng trong DB của bản ghi được chọn (ID truyền trên URL). Nếu ID không tồn tại, quay về màn hình tìm kiếm.

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Tên phòng học | Ô nhập văn bản | classrooms.name | Bắt buộc<br>Tối đa 100 ký tự | Hãy nhập tên phòng học.<br>Không nhập quá 100 ký tự. |  |
| 2 | Tòa nhà | Danh sách chọn | classrooms.building | Bắt buộc | Hãy chọn tòa nhà. |  |
| 3 | Mô tả chi tiết | Ô nhập nhiều dòng | classrooms.description | Bắt buộc<br>Tối đa 1000 ký tự | Hãy nhập mô tả chi tiết.<br>Không nhập quá 1000 ký tự. |  |
| 4 | Avatar | Chọn tệp | classrooms.avatar | Bắt buộc khi đăng ký; khi sửa được bỏ trống (giữ ảnh cũ)<br>Định dạng jpg, jpeg, png, gif<br>Tối đa 2MB | Hãy chọn avatar.<br>Avatar phải là ảnh jpg, jpeg, png hoặc gif.<br>Avatar không vượt quá 2MB. |  |

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Khi nhấn Xác nhận, gửi biểu mẫu và kiểm tra dữ liệu phía server (PHP) theo các điều kiện trong phần Đặc tả giao diện.

Nếu dữ liệu không hợp lệ, hiển thị thông báo lỗi tại trường tương ứng và giữ lại giá trị đã nhập.

Nếu dữ liệu hợp lệ, chuyển sang bước XÁC NHẬN THÔNG TIN.

### 2) XÁC NHẬN THÔNG TIN

> **Màn hình mẫu:** Tên phòng học · Tòa nhà · Mô tả chi tiết · Avatar

#### 0) Trạng thái khởi tạo

Hiển thị các giá trị đã nhập ở bước NHẬP THÔNG TIN (chỉ đọc).

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Tên phòng học | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 2 | Tòa nhà | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 3 | Mô tả chi tiết | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 4 | Avatar | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |

#### 2) Đặc tả thao tác

##### 2.1) Cập nhật

Cập nhật bản ghi được chọn (UPDATE). Trước khi lưu, kiểm tra lại các điều kiện không trùng; khi lưu thành công, chuyển sang bước HOÀN TẤT.

Quy tắc cập nhật dữ liệu (UPDATE)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | classrooms | name | giá trị của item "Tên phòng học" |
| 2 | classrooms | building | giá trị của item "Tòa nhà" |
| 3 | classrooms | description | giá trị của item "Mô tả chi tiết" |
| 4 | classrooms | avatar | tên tệp mới trong web/avatar; khi sửa không chọn ảnh thì giữ ảnh cũ |

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN và giữ các giá trị đã nhập.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Bạn đã cập nhật thành công phòng học. · Trở về trang chủ


## No5.[Admin] Loại thiết bị > tìm kiếm

### LOẠI THIẾT BỊ > TÌM KIẾM

> **Màn hình mẫu:** Từ khóa

#### Số loại thiết bị tìm thấy: XXX

**Màn hình mẫu — bảng danh sách:**

| STT | Mã loại | Tên loại | Giờ mượn tối đa | Số thiết bị | Thao tác |
|---|---|---|---|---|---|
| 1 | MC | Máy chiếu | 8 | 12 |  |
| 2 | LT | Laptop | 72 | 11 |  |
| 3 | LO | Loa | 8 | 10 |  |
| 4 | MI | Micro | 8 | 9 |  |

#### 0) Trạng thái khởi tạo

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

Lấy các bản ghi từ device_types và hiển thị theo đặc tả kết quả tìm kiếm. Sắp xếp giảm dần theo ID bản ghi.

Có phân trang: mặc định 10 dòng / trang, cho chọn 10 hoặc 20 dòng / trang.

#### 1) Đặc tả giao diện

##### 1.1) Bộ lọc tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi |
|---|---|---|---|---|---|
| 1 | Từ khóa | Ô nhập văn bản |  |  |  |

##### 1.2) Kết quả tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Diễn giải |
|---|---|---|---|---|
| 1 | Số kết quả tìm kiếm | Nhãn hiển thị | Số bản ghi thỏa mãn điều kiện tìm kiếm |  |
| 2 | STT | Nhãn hiển thị | Số thứ tự tăng dần của bản ghi |  |
| 3 | Mã loại | Nhãn hiển thị | device_types.code |  |
| 4 | Tên loại | Nhãn hiển thị | device_types.name |  |
| 5 | Giờ mượn tối đa | Nhãn hiển thị | device_types.max_hours |  |
| 6 | Số thiết bị | Nhãn hiển thị | COUNT devices thuộc loại |  |
| 7 | Xóa | nút |  | Thực hiện chức năng xóa |
| 8 | Sửa | nút |  | Thực hiện chức năng edit |

#### 2) Đặc tả thao tác

##### 2.0) Tìm kiếm

Khi nhấn Tìm kiếm, gửi bộ lọc và truy vấn bảng device_types cùng các bảng liên quan theo điều kiện bên dưới. Trường bỏ trống thì không lọc theo trường đó.

| STT | biểu mẫu search | Kiểu so sánh | trường tương ứng trong DB |
|---|---|---|---|
| 1 | Từ khóa | gần đúng ( LIKE %% ) | device_types.code hoặc device_types.name |

##### 2.1) Xóa

Khi nhấn Xóa, hiển thị hộp thoại: “Bạn có chắc chắn muốn xóa loại thiết bị {thông tin bản ghi được chọn}?”

Nếu nhấn Cancel: sẽ đóng hộp thoại và ko xử lý gì

Nếu chọn OK, xóa bản ghi được chọn trong DB và tải lại danh sách.

Không cho xóa loại còn thiết bị: “Loại thiết bị đang có thiết bị, không thể xóa.”

##### 2.2) Sửa

Khi nhấn Sửa, chuyển sang màn hình sửa loại thiết bị. Truyền ID bản ghi được chọn trên URL để tải đúng dữ liệu.


## No6.[Admin] Loại thiết bị > Đăng ký

### LOẠI THIẾT BỊ > ĐĂNG KÝ

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Mã loại · Tên loại · Số giờ mượn tối đa · Mô tả

#### 0) Trạng thái khởi tạo

Hiển thị biểu mẫu trống.

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Mã loại | Ô nhập văn bản |  | Bắt buộc<br>Đúng 2 chữ in hoa A–Z<br>Không trùng | Hãy nhập mã loại.<br>Mã loại phải gồm đúng 2 chữ in hoa.<br>Mã loại đã tồn tại. | Là 2 ký tự đầu của mã thiết bị (vd loại MC → thiết bị MC0001). Không cho sửa mã khi loại đã có thiết bị. |
| 2 | Tên loại | Ô nhập văn bản |  | Bắt buộc<br>Tối đa 50 ký tự<br>Không trùng | Hãy nhập tên loại.<br>Không nhập quá 50 ký tự.<br>Tên loại đã tồn tại. |  |
| 3 | Số giờ mượn tối đa | Ô nhập số |  | Bắt buộc<br>Số nguyên 1–168 | Hãy nhập số giờ mượn tối đa.<br>Số giờ phải là số nguyên từ 1 đến 168 (7 ngày). | Một lượt mượn thiết bị loại này không được dài hơn số giờ này (kiểm tra ở popup Mượn). Vd máy chiếu 8 giờ, laptop 72 giờ. |
| 4 | Mô tả | Ô nhập nhiều dòng |  | Không bắt buộc<br>Tối đa 500 ký tự | Không nhập quá 500 ký tự. |  |

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Khi nhấn Xác nhận, gửi biểu mẫu và kiểm tra dữ liệu phía server (PHP) theo các điều kiện trong phần Đặc tả giao diện.

Nếu dữ liệu không hợp lệ, hiển thị thông báo lỗi tại trường tương ứng và giữ lại giá trị đã nhập.

Nếu dữ liệu hợp lệ, chuyển sang bước XÁC NHẬN THÔNG TIN.

### 2) XÁC NHẬN THÔNG TIN

> **Màn hình mẫu:** Mã loại · Tên loại · Số giờ mượn tối đa · Mô tả

#### 0) Trạng thái khởi tạo

Hiển thị các giá trị đã nhập ở bước NHẬP THÔNG TIN (chỉ đọc).

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Mã loại | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 2 | Tên loại | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 3 | Số giờ mượn tối đa | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 4 | Mô tả | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |

#### 2) Đặc tả thao tác

##### 2.1) Đăng ký

Thêm bản ghi mới (INSERT). Trước khi lưu, kiểm tra lại các điều kiện không trùng; khi lưu thành công, chuyển sang bước HOÀN TẤT.

Quy tắc thêm dữ liệu (INSERT)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | device_types | code / name / max_hours / description | giá trị các item tương ứng |

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN và giữ các giá trị đã nhập.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Bạn đã đăng ký thành công loại thiết bị. · Trở về trang chủ


## No7.[Admin] Loại thiết bị > Sửa

### LOẠI THIẾT BỊ > SỬA

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Mã loại · Tên loại · Số giờ mượn tối đa · Mô tả

#### 0) Trạng thái khởi tạo

Hiển thị biểu mẫu với các giá trị tương ứng trong DB của bản ghi được chọn (ID truyền trên URL). Nếu ID không tồn tại, quay về màn hình tìm kiếm.

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Mã loại | Ô nhập văn bản | device_types.code | Bắt buộc<br>Đúng 2 chữ in hoa A–Z<br>Không trùng | Hãy nhập mã loại.<br>Mã loại phải gồm đúng 2 chữ in hoa.<br>Mã loại đã tồn tại. | Là 2 ký tự đầu của mã thiết bị (vd loại MC → thiết bị MC0001). Không cho sửa mã khi loại đã có thiết bị. |
| 2 | Tên loại | Ô nhập văn bản | device_types.name | Bắt buộc<br>Tối đa 50 ký tự<br>Không trùng | Hãy nhập tên loại.<br>Không nhập quá 50 ký tự.<br>Tên loại đã tồn tại. |  |
| 3 | Số giờ mượn tối đa | Ô nhập số | device_types.max_hours | Bắt buộc<br>Số nguyên 1–168 | Hãy nhập số giờ mượn tối đa.<br>Số giờ phải là số nguyên từ 1 đến 168 (7 ngày). | Một lượt mượn thiết bị loại này không được dài hơn số giờ này (kiểm tra ở popup Mượn). Vd máy chiếu 8 giờ, laptop 72 giờ. |
| 4 | Mô tả | Ô nhập nhiều dòng | device_types.description | Không bắt buộc<br>Tối đa 500 ký tự | Không nhập quá 500 ký tự. |  |

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Khi nhấn Xác nhận, gửi biểu mẫu và kiểm tra dữ liệu phía server (PHP) theo các điều kiện trong phần Đặc tả giao diện.

Nếu dữ liệu không hợp lệ, hiển thị thông báo lỗi tại trường tương ứng và giữ lại giá trị đã nhập.

Nếu dữ liệu hợp lệ, chuyển sang bước XÁC NHẬN THÔNG TIN.

### 2) XÁC NHẬN THÔNG TIN

> **Màn hình mẫu:** Mã loại · Tên loại · Số giờ mượn tối đa · Mô tả

#### 0) Trạng thái khởi tạo

Hiển thị các giá trị đã nhập ở bước NHẬP THÔNG TIN (chỉ đọc).

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Mã loại | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 2 | Tên loại | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 3 | Số giờ mượn tối đa | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 4 | Mô tả | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |

#### 2) Đặc tả thao tác

##### 2.1) Cập nhật

Cập nhật bản ghi được chọn (UPDATE). Trước khi lưu, kiểm tra lại các điều kiện không trùng; khi lưu thành công, chuyển sang bước HOÀN TẤT.

Quy tắc cập nhật dữ liệu (UPDATE)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | device_types | code / name / max_hours / description | giá trị các item tương ứng |

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN và giữ các giá trị đã nhập.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Bạn đã cập nhật thành công loại thiết bị. · Trở về trang chủ


## No8.[Admin] Thiết bị > tìm kiếm

### THIẾT BỊ > TÌM KIẾM

> **Màn hình mẫu:** Từ khóa · Loại thiết bị · Khả dụng · Tình trạng mượn

#### Số thiết bị tìm thấy: XXX

**Màn hình mẫu — bảng danh sách:**

| STT | Ảnh | Mã thiết bị | Tên thiết bị | Loại | Khả dụng | Tình trạng mượn | Thao tác |
|---|---|---|---|---|---|---|---|
| 1 | (ảnh) | MC0001 | Máy chiếu Epson 01 | Máy chiếu | Khả dụng | Đang rảnh |  |
| 2 | (ảnh) | LT0001 | Laptop Dell 01 | Laptop | Khả dụng | Đang mượn |  |
| 3 | (ảnh) | LO0001 | Loa kéo 01 | Loa | Khả dụng | Đang rảnh |  |
| 4 | (ảnh) | MI0001 | Micro không dây 01 | Micro | Khả dụng | Đang rảnh |  |

#### 0) Trạng thái khởi tạo

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

Lấy các bản ghi từ devices và hiển thị theo đặc tả kết quả tìm kiếm. Sắp xếp giảm dần theo ID bản ghi.

Có phân trang: mặc định 10 dòng / trang, cho chọn 10 hoặc 20 dòng / trang.

#### 1) Đặc tả giao diện

##### 1.1) Bộ lọc tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi |
|---|---|---|---|---|---|
| 1 | Từ khóa | Ô nhập văn bản |  |  |  |
| 2 | Loại thiết bị | Danh sách chọn | device_types |  |  |
| 3 | Khả dụng | Ô chọn (chọn nhiều) | Không chọn = tất cả |  |  |
| 4 | Tình trạng mượn | Ô chọn (chọn nhiều) | Không chọn = tất cả |  |  |

##### 1.2) Kết quả tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Diễn giải |
|---|---|---|---|---|
| 1 | Số kết quả tìm kiếm | Nhãn hiển thị | Số bản ghi thỏa mãn điều kiện tìm kiếm |  |
| 2 | STT | Nhãn hiển thị | Số thứ tự tăng dần của bản ghi |  |
| 3 | Ảnh | Nhãn hiển thị | ảnh đầu tiên trong device_images (sort_order nhỏ nhất) |  |
| 4 | Mã thiết bị | Nhãn hiển thị | devices.code |  |
| 5 | Tên thiết bị | Nhãn hiển thị | devices.name |  |
| 6 | Loại | Nhãn hiển thị | device_types.name |  |
| 7 | Khả dụng | Nhãn hiển thị | devices.available_flag: 1 → Khả dụng, 0 → Đang hỏng |  |
| 8 | Tình trạng mượn | Nhãn hiển thị | Đang mượn nếu có transactions của thiết bị với returned_date IS NULL; ngược lại Đang rảnh |  |
| 9 | Xóa | nút |  | Thực hiện chức năng xóa |
| 10 | Sửa | nút |  | Thực hiện chức năng edit |

#### 2) Đặc tả thao tác

##### 2.0) Tìm kiếm

Khi nhấn Tìm kiếm, gửi bộ lọc và truy vấn bảng devices cùng các bảng liên quan theo điều kiện bên dưới. Trường bỏ trống thì không lọc theo trường đó.

| STT | biểu mẫu search | Kiểu so sánh | trường tương ứng trong DB |
|---|---|---|---|
| 1 | Từ khóa | gần đúng ( LIKE %% ) | devices.code, devices.name hoặc devices.description |
| 2 | Loại thiết bị | chính xác ( = ) | devices.device_type_id |
| 3 | Khả dụng | IN (các ô được chọn) | devices.available_flag (Khả dụng = 1, Đang hỏng = 0) |
| 4 | Tình trạng mượn | theo các ô được chọn | Đang mượn: EXISTS transactions của thiết bị có returned_date IS NULL; Đang rảnh: NOT EXISTS |

##### 2.1) Xóa

Khi nhấn Xóa, hiển thị hộp thoại: “Bạn có chắc chắn muốn xóa thiết bị {thông tin bản ghi được chọn}?”

Nếu nhấn Cancel: sẽ đóng hộp thoại và ko xử lý gì

Nếu chọn OK, xóa bản ghi được chọn trong DB và tải lại danh sách.

Nút Sửa / Xóa chỉ hiển thị khi thiết bị Đang rảnh.

Không cho xóa thiết bị đã có lịch sử mượn: “Thiết bị đã có lịch sử mượn, không thể xóa. Hãy bỏ chọn Khả dụng để ngừng cho mượn.”

Khi xóa: xóa các bản ghi device_images và tệp ảnh trong web/device.

##### 2.2) Sửa

Khi nhấn Sửa, chuyển sang màn hình sửa thiết bị. Truyền ID bản ghi được chọn trên URL để tải đúng dữ liệu.


## No9.[Admin] Thiết bị > Đăng ký

### THIẾT BỊ > ĐĂNG KÝ

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Mã thiết bị · Loại thiết bị · Tên thiết bị · Mô tả thêm · Khả dụng · Ảnh thiết bị

#### 0) Trạng thái khởi tạo

Hiển thị biểu mẫu trống.

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

#### 1) Đặc tả giao diện

Bấm vào ảnh trong danh sách: mở popup XEM ẢNH hiển thị ảnh cỡ lớn (ảnh gốc, không phải ảnh thu nhỏ) ngay trên màn hình; popup có nút Đóng và nút × ở góc phải, bấm ra ngoài popup cũng đóng.

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Mã thiết bị | Ô nhập văn bản |  | Bắt buộc<br>Đúng 6 ký tự<br>Chỉ gồm chữ in hoa A–Z và số 0–9<br>Không trùng | Hãy nhập mã thiết bị.<br>Mã thiết bị phải đủ 6 ký tự.<br>Mã thiết bị chỉ gồm chữ in hoa và số.<br>Mã thiết bị đã tồn tại. | Kiểm tra bằng preg_match('/^[A-Z0-9]{6}$/'). Trùng: theo devices.code (khi sửa loại trừ chính bản ghi). |
| 2 | Loại thiết bị | Danh sách chọn | device_types, hiển thị “mã – tên” | Bắt buộc<br>Có trong device_types<br>2 ký tự đầu của Mã thiết bị = mã loại | Hãy chọn loại thiết bị.<br>Loại thiết bị không hợp lệ.<br>Mã thiết bị phải bắt đầu bằng mã loại {mã loại}. | Chọn loại xong, JavaScript gợi ý mã thiết bị tiếp theo (mã loại + số lớn nhất + 1), vẫn cho sửa. |
| 3 | Tên thiết bị | Ô nhập văn bản |  | Bắt buộc<br>Tối đa 100 ký tự | Hãy nhập tên thiết bị.<br>Không nhập quá 100 ký tự. |  |
| 4 | Mô tả thêm | Ô nhập nhiều dòng |  | Bắt buộc<br>Tối đa 1000 ký tự | Hãy nhập mô tả chi tiết.<br>Không nhập quá 1000 ký tự. |  |
| 5 | Khả dụng | Ô chọn (1 ô) | Mặc định: chọn | Không bắt buộc |  | Chọn: có thể sử dụng (available_flag = 1). Bỏ chọn: đang hỏng (0) — không cho mượn, user không nhìn thấy. |
| 6 | Ảnh thiết bị | Chọn nhiều tệp (ảnh) |  | Bắt buộc ít nhất 1 ảnh (khi sửa: số ảnh còn lại + ảnh mới ≥ 1)<br>Tối đa 10 ảnh<br>Mỗi ảnh: jpg, jpeg, png, gif; tối đa 2MB | Hãy chọn ít nhất 1 ảnh thiết bị.<br>Chỉ được tối đa 10 ảnh.<br>Ảnh phải là jpg, jpeg, png, gif và không quá 2MB. | Cho phép chọn nhiều ảnh cùng lúc (input multiple). Ảnh đầu tiên (sort_order nhỏ nhất) là ảnh đại diện ở danh sách. Màn hình sửa: hiện các ảnh đang có, mỗi ảnh có ô chọn Xóa. |

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Khi nhấn Xác nhận, gửi biểu mẫu và kiểm tra dữ liệu phía server (PHP) theo các điều kiện trong phần Đặc tả giao diện.

Nếu dữ liệu không hợp lệ, hiển thị thông báo lỗi tại trường tương ứng và giữ lại giá trị đã nhập.

Nếu dữ liệu hợp lệ, chuyển sang bước XÁC NHẬN THÔNG TIN.

### 2) XÁC NHẬN THÔNG TIN

> **Màn hình mẫu:** Mã thiết bị · Loại thiết bị · Tên thiết bị · Mô tả thêm · Khả dụng · Ảnh thiết bị

#### 0) Trạng thái khởi tạo

Hiển thị các giá trị đã nhập ở bước NHẬP THÔNG TIN (chỉ đọc).

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Mã thiết bị | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 2 | Loại thiết bị | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 3 | Tên thiết bị | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 4 | Mô tả thêm | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 5 | Khả dụng | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 6 | Ảnh thiết bị | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |

#### 2) Đặc tả thao tác

##### 2.1) Đăng ký

Thêm bản ghi mới (INSERT). Trước khi lưu, kiểm tra lại các điều kiện không trùng; khi lưu thành công, chuyển sang bước HOÀN TẤT.

Quy tắc thêm dữ liệu (INSERT)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | devices | code | giá trị của item "Mã thiết bị" |
| 2 | devices | device_type_id | ID loại được chọn |
| 3 | devices | name | giá trị của item "Tên thiết bị" |
| 4 | devices | description | giá trị của item "Mô tả thêm" |
| 5 | devices | available_flag | 1 nếu chọn "Đang khả dụng", ngược lại 0 |
| 6 | device_images | device_id, file_name, sort_order | mỗi ảnh 1 bản ghi; tệp lưu ở web/device với tên mới (uniqid()). Khi sửa: xóa bản ghi + tệp của ảnh được chọn Xóa, ảnh mới thêm vào cuối (sort_order lớn nhất + 1) |

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN và giữ các giá trị đã nhập.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Bạn đã đăng ký thành công thiết bị. · Trở về trang chủ


## No10.[Admin] Thiết bị > Sửa

### THIẾT BỊ > SỬA

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Mã thiết bị · Loại thiết bị · Tên thiết bị · Mô tả thêm · Khả dụng · Ảnh thiết bị

#### 0) Trạng thái khởi tạo

Hiển thị biểu mẫu với các giá trị tương ứng trong DB của bản ghi được chọn (ID truyền trên URL). Nếu ID không tồn tại, quay về màn hình tìm kiếm.

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

#### 1) Đặc tả giao diện

Bấm vào ảnh trong danh sách: mở popup XEM ẢNH hiển thị ảnh cỡ lớn (ảnh gốc, không phải ảnh thu nhỏ) ngay trên màn hình; popup có nút Đóng và nút × ở góc phải, bấm ra ngoài popup cũng đóng.

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Mã thiết bị | Ô nhập văn bản | devices.code | Bắt buộc<br>Đúng 6 ký tự<br>Chỉ gồm chữ in hoa A–Z và số 0–9<br>Không trùng | Hãy nhập mã thiết bị.<br>Mã thiết bị phải đủ 6 ký tự.<br>Mã thiết bị chỉ gồm chữ in hoa và số.<br>Mã thiết bị đã tồn tại. | Kiểm tra bằng preg_match('/^[A-Z0-9]{6}$/'). Trùng: theo devices.code (khi sửa loại trừ chính bản ghi). |
| 2 | Loại thiết bị | Danh sách chọn | devices.device_type_id | Bắt buộc<br>Có trong device_types<br>2 ký tự đầu của Mã thiết bị = mã loại | Hãy chọn loại thiết bị.<br>Loại thiết bị không hợp lệ.<br>Mã thiết bị phải bắt đầu bằng mã loại {mã loại}. | Chọn loại xong, JavaScript gợi ý mã thiết bị tiếp theo (mã loại + số lớn nhất + 1), vẫn cho sửa. |
| 3 | Tên thiết bị | Ô nhập văn bản | devices.name | Bắt buộc<br>Tối đa 100 ký tự | Hãy nhập tên thiết bị.<br>Không nhập quá 100 ký tự. |  |
| 4 | Mô tả thêm | Ô nhập nhiều dòng | devices.description | Bắt buộc<br>Tối đa 1000 ký tự | Hãy nhập mô tả chi tiết.<br>Không nhập quá 1000 ký tự. |  |
| 5 | Khả dụng | Ô chọn (1 ô) | devices.available_flag | Không bắt buộc |  | Chọn: có thể sử dụng (available_flag = 1). Bỏ chọn: đang hỏng (0) — không cho mượn, user không nhìn thấy. |
| 6 | Ảnh thiết bị | Chọn nhiều tệp (ảnh) |  | Bắt buộc ít nhất 1 ảnh (khi sửa: số ảnh còn lại + ảnh mới ≥ 1)<br>Tối đa 10 ảnh<br>Mỗi ảnh: jpg, jpeg, png, gif; tối đa 2MB | Hãy chọn ít nhất 1 ảnh thiết bị.<br>Chỉ được tối đa 10 ảnh.<br>Ảnh phải là jpg, jpeg, png, gif và không quá 2MB. | Cho phép chọn nhiều ảnh cùng lúc (input multiple). Ảnh đầu tiên (sort_order nhỏ nhất) là ảnh đại diện ở danh sách. Màn hình sửa: hiện các ảnh đang có, mỗi ảnh có ô chọn Xóa. |

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Khi nhấn Xác nhận, gửi biểu mẫu và kiểm tra dữ liệu phía server (PHP) theo các điều kiện trong phần Đặc tả giao diện.

Nếu dữ liệu không hợp lệ, hiển thị thông báo lỗi tại trường tương ứng và giữ lại giá trị đã nhập.

Nếu dữ liệu hợp lệ, chuyển sang bước XÁC NHẬN THÔNG TIN.

### 2) XÁC NHẬN THÔNG TIN

> **Màn hình mẫu:** Mã thiết bị · Loại thiết bị · Tên thiết bị · Mô tả thêm · Khả dụng · Ảnh thiết bị

#### 0) Trạng thái khởi tạo

Hiển thị các giá trị đã nhập ở bước NHẬP THÔNG TIN (chỉ đọc).

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Mã thiết bị | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 2 | Loại thiết bị | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 3 | Tên thiết bị | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 4 | Mô tả thêm | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 5 | Khả dụng | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 6 | Ảnh thiết bị | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |

#### 2) Đặc tả thao tác

##### 2.1) Cập nhật

Cập nhật bản ghi được chọn (UPDATE). Trước khi lưu, kiểm tra lại các điều kiện không trùng; khi lưu thành công, chuyển sang bước HOÀN TẤT.

Quy tắc cập nhật dữ liệu (UPDATE)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | devices | code | giá trị của item "Mã thiết bị" |
| 2 | devices | device_type_id | ID loại được chọn |
| 3 | devices | name | giá trị của item "Tên thiết bị" |
| 4 | devices | description | giá trị của item "Mô tả thêm" |
| 5 | devices | available_flag | 1 nếu chọn "Đang khả dụng", ngược lại 0 |
| 6 | device_images | device_id, file_name, sort_order | mỗi ảnh 1 bản ghi; tệp lưu ở web/device với tên mới (uniqid()). Khi sửa: xóa bản ghi + tệp của ảnh được chọn Xóa, ảnh mới thêm vào cuối (sort_order lớn nhất + 1) |

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN và giữ các giá trị đã nhập.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Bạn đã cập nhật thành công thiết bị. · Trở về trang chủ


## No11.[Admin] Thiết bị > Lịch sử mượn

### THIẾT BỊ > LỊCH SỬ MƯỢN

> **Màn hình mẫu:** Thiết bị · Người mượn · Tìm kiếm · Export CSV

#### Số lượt mượn tìm thấy: XXX

**Màn hình mẫu — bảng danh sách:**

| STT | Mã thiết bị | Tên thiết bị | Ảnh lúc mượn | Ảnh lúc trả | Người mượn | Phòng học | Thời gian dự kiến mượn | Thời điểm trả |
|---|---|---|---|---|---|---|---|---|
| 1 | MC0001 | Máy chiếu Epson 01 | (ảnh) | — | Nguyễn Văn An | Phòng học 1 | 2026-11-25 13:00 ~ 2026-11-25 15:00 | Đang mượn |
| 2 | BT0001 | Bảng tương tác 01 | (ảnh) | — | Trần Văn Hoa | Phòng học 2 | 2026-11-24 13:00 ~ 2026-11-24 15:00 | Đang mượn |
| 3 | LO0002 | Loa kéo 02 | (ảnh) | — | Lê Văn Dung | Phòng học 3 | 2026-11-23 13:00 ~ 2026-11-23 15:00 | Đang mượn |
| 4 | OC0002 | Ổ cắm kéo dài 02 | (ảnh) | (ảnh) | Phạm Thị Minh | Phòng học 4 | 2026-11-22 13:00 ~ 2026-11-22 15:00 | 2026-11-22 15:21 |

#### 0) Trạng thái khởi tạo

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

Lấy các bản ghi từ transactions, devices, users, classrooms và transaction_images; sắp xếp giảm dần theo ID bản ghi. Phân trang 10 / 20 dòng.

#### 1) Đặc tả giao diện

##### 1.1) Bộ lọc tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Thiết bị | Ô nhập văn bản |  |  |  | Mã hoặc tên thiết bị |
| 2 | Người mượn | Ô nhập văn bản |  |  |  | Tên hoặc email của user |

##### 1.2) Kết quả tìm kiếm

Bấm vào ảnh trong danh sách: mở popup XEM ẢNH hiển thị ảnh cỡ lớn (ảnh gốc, không phải ảnh thu nhỏ) ngay trên màn hình; popup có nút Đóng và nút × ở góc phải, bấm ra ngoài popup cũng đóng.

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Số kết quả tìm kiếm | Nhãn hiển thị | Số bản ghi thỏa mãn điều kiện tìm kiếm |
| 2 | STT | Nhãn hiển thị | Số thứ tự tăng dần |
| 3 | Mã thiết bị | Nhãn hiển thị | devices.code ứng với transactions.device_id |
| 4 | Tên thiết bị | Nhãn hiển thị | devices.name ứng với transactions.device_id |
| 5 | Ảnh lúc mượn | Hình ảnh | ảnh đầu tiên (sort_order nhỏ nhất) trong transaction_images type = 1 |
| 6 | Ảnh lúc trả | Hình ảnh | ảnh đầu tiên trong transaction_images type = 2; chưa trả hiển thị “—” |
| 7 | Người mượn | Nhãn hiển thị | users.name ứng với transactions.user_id |
| 8 | Phòng học | Nhãn hiển thị | classrooms.name ứng với transactions.classroom_id |
| 9 | Thời gian dự kiến mượn | Nhãn hiển thị | start_transaction_plan ~ end_transaction_plan |
| 10 | Thời điểm trả | Nhãn hiển thị | transactions.returned_date; NULL hiển thị “Đang mượn” |
| 11 | Export CSV | nút | Xuất các bản ghi thỏa mãn bộ lọc hiện tại |

#### 2) Đặc tả thao tác

##### 2.0) Tìm kiếm

| STT | biểu mẫu search | Kiểu so sánh | trường tương ứng trong DB |
|---|---|---|---|
| 1 | Thiết bị | gần đúng ( LIKE %% ) | devices.code hoặc devices.name |
| 2 | Người mượn | gần đúng ( LIKE %% ) | users.name hoặc users.email |

##### 2.1) Export CSV

Gửi cùng bộ lọc đang nhập tới history_csv.php (chỉ admin). Xuất **tất cả** bản ghi thỏa điều kiện (không chỉ trang đang xem), sắp xếp giống danh sách.

| STT | Mục | Quy định |
|---|---|---|
| 1 | Tên tệp | borrow_history_YYYYmmdd_His.csv |
| 2 | HTTP header | Content-Type: text/csv; charset=UTF-8 · Content-Disposition: attachment; filename="…" |
| 3 | Mã hóa | UTF-8 có BOM (\xEF\xBB\xBF ở đầu tệp) để Excel hiển thị đúng tiếng Việt |
| 4 | Cách ghi | fputcsv() ra php://output, dấu phân cách dấu phẩy; không tự ghép chuỗi |
| 5 | Cột | STT, Mã thiết bị, Tên thiết bị, Email người mượn, Tên người mượn, Phòng học, Bắt đầu dự kiến, Kết thúc dự kiến, Thời điểm trả, Ghi chú lúc mượn, Ghi chú lúc trả, Số ảnh lúc mượn, Số ảnh lúc trả |
| 6 | Định dạng ngày | Y-m-d H:i; chưa trả để trống |
| 7 | Chống CSV injection | Ô bắt đầu bằng = + - @ thì thêm dấu ' ở đầu (người dùng có thể nhập ghi chú tùy ý) |
| 8 | Không có dữ liệu | Vẫn xuất tệp chỉ có dòng tiêu đề |


## No12.[Admin] Quản lý user > tìm kiếm

### QUẢN LÝ USER > TÌM KIẾM (ADMIN)

> **Màn hình mẫu:** Trạng thái · Từ khóa · Yêu cầu reset · Tìm kiếm

#### Số user tìm thấy: XXX

**Màn hình mẫu — bảng danh sách:**

| STT | Avatar | Email | Tên hiển thị | Trạng thái | Ngày đăng ký | Thao tác |
|---|---|---|---|---|---|---|
| 1 | (ảnh) | user01@example.com | Nguyễn Văn An | Chưa kích hoạt | 2026-11-25 08:00 | Xóa |
| 2 | (ảnh) | user02@example.com | Trần Văn Hoa | Chưa kích hoạt | 2026-11-25 09:07 | Xóa |
| 3 | (ảnh) | user03@example.com | Lê Văn Dung | Chưa kích hoạt | 2026-11-25 10:14 | Xóa |
| 4 | (ảnh) | user04@example.com | Phạm Thị Minh | Chưa kích hoạt | 2026-11-25 11:21 | Xóa |
| 5 | (ảnh) | user05@example.com | Hoàng Thị Hải | Bị khóa | 2026-11-05 12:28 | Mở khóa / Xóa |
| 6 | (ảnh) | user06@example.com | Vũ Thị Cường | Hoạt động | 2026-11-06 13:35 | Khóa / Xóa |
| 7 | (ảnh) | user07@example.com | Đặng Minh Lan | Hoạt động | 2026-11-07 14:42 | Reset mật khẩu / Khóa / Xóa |

#### 0) Trạng thái khởi tạo

Bắt buộc đăng nhập admin. Lấy tất cả users, sắp xếp created giảm dần; phân trang 10 / 20 dòng.

#### 1) Đặc tả giao diện

##### 1.1) Bộ lọc tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Trạng thái | Danh sách chọn | {0: Chưa kích hoạt, 1: Hoạt động, 2: Bị khóa} |  |  | Bỏ trống = tất cả |
| 2 | Từ khóa | Ô nhập văn bản |  |  |  |  |
| 3 | Yêu cầu reset | Ô chọn | Không chọn |  |  | Chọn: chỉ lấy users có reset_requested = 1 |

##### 1.2) Kết quả tìm kiếm

Bấm vào ảnh trong danh sách: mở popup XEM ẢNH hiển thị ảnh cỡ lớn (ảnh gốc, không phải ảnh thu nhỏ) ngay trên màn hình; popup có nút Đóng và nút × ở góc phải, bấm ra ngoài popup cũng đóng.

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Số kết quả tìm kiếm | Nhãn hiển thị | Số bản ghi thỏa mãn điều kiện |
| 2 | Avatar | Hình ảnh | web/avatar/{users.avatar} |
| 3 | Email | Nhãn hiển thị | users.email |
| 4 | Tên hiển thị | Nhãn hiển thị | users.name |
| 5 | Trạng thái | Nhãn hiển thị | tên của users.status |
| 6 | Ngày đăng ký | Nhãn hiển thị | users.created, Y-m-d H:i |
| 7 | Reset mật khẩu | nút | Chỉ hiển thị khi users.reset_requested = 1 (user yêu cầu nhiều lần vẫn chỉ 1 nút) |
| 8 | Khóa / Mở khóa | nút | Hoạt động: Khóa; Bị khóa: Mở khóa; Chưa kích hoạt: không hiển thị |
| 9 | Xóa | nút |  |

#### 2) Đặc tả thao tác

##### 2.0) Tìm kiếm

| STT | biểu mẫu search | Kiểu so sánh | trường tương ứng trong DB |
|---|---|---|---|
| 1 | Trạng thái | chính xác ( = ) | users.status |
| 2 | Từ khóa | gần đúng ( LIKE %% ) | users.email hoặc users.name |
| 3 | Yêu cầu reset | chính xác ( = 1 ) khi được chọn | users.reset_requested |

##### 2.1) Khóa / Mở khóa

Khóa: hộp thoại “Bạn có chắc chắn muốn khóa tài khoản {email}?”; OK: UPDATE users.status = 2. User đang đăng nhập bị đăng xuất ở request kế tiếp và không đăng nhập lại được.

Mở khóa: hộp thoại “Mở khóa tài khoản {email}?”; OK: UPDATE users.status = 1.

Chỉ áp dụng cho user status 1 / 2; điều kiện UPDATE có kèm status hiện tại để tránh xử lý trùng.

##### 2.2) Xóa

Hộp thoại “Bạn có chắc chắn muốn xóa tài khoản {email}?”. Cancel: đóng hộp thoại. OK: kiểm tra ràng buộc bên dưới, xóa bản ghi users, xóa tệp avatar trong web/avatar, tải lại danh sách.

Không cho xóa user đang mượn thiết bị chưa trả (transactions.returned_date rỗng): “User đang mượn thiết bị, không thể xóa.” User đã có lịch sử mượn: chỉ khóa, không xóa, để giữ lịch sử.

##### 2.4) Reset mật khẩu

Chỉ hiển thị với user có reset_requested = 1. Hộp thoại “Cấp lại mật khẩu cho {email}? Mật khẩu mới sẽ được gửi qua email.”. OK: xử lý theo bảng dưới; xong tải lại danh sách — nút Reset mật khẩu không còn hiển thị.

| Bước | Xử lý |
|---|---|
| 1 | Sinh mật khẩu ngẫu nhiên 10 ký tự gồm chữ hoa, chữ thường, số (dùng random_int(), không dùng rand()) |
| 2 | beginTransaction; UPDATE users SET password = password_hash(mật khẩu mới), reset_requested = 0 WHERE id = :id AND reset_requested = 1 (không cập nhật được dòng nào = đã có admin khác xử lý: báo và dừng) |
| 3 | Gửi email mật khẩu mới (app/common/mail.php) |
| 4 | Gửi thành công: commit, báo “Đã gửi mật khẩu mới tới {email}.”. Gửi lỗi: rollBack (giữ nguyên mật khẩu cũ và cờ yêu cầu), ghi error_log(), báo “Không gửi được email, vui lòng thử lại.” |

Email mật khẩu mới

| STT | Mục | Nội dung |
|---|---|---|
| 1 | Người nhận | users.email |
| 2 | Tiêu đề | [Quản lý mượn trả thiết bị] Mật khẩu mới của bạn |
| 3 | Nội dung | Xin chào {name},<br>Theo yêu cầu của bạn, quản trị viên đã cấp lại mật khẩu.<br>Mật khẩu mới: {mật khẩu mới}<br>Hãy đăng nhập và đổi mật khẩu ngay tại màn hình Hồ sơ.<br>Nếu bạn không yêu cầu, hãy liên hệ quản trị viên. |

Mật khẩu gốc chỉ nằm trong biến tạm để gửi email; không lưu DB, không ghi log, không hiển thị cho admin.


## No13.[User] Đăng ký

### USER > ĐĂNG KÝ TÀI KHOẢN

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Email · Mật khẩu · Nhập lại mật khẩu · Tên hiển thị · Avatar · Tự giới thiệu

#### 0) Trạng thái khởi tạo

Hiển thị biểu mẫu trống.

Không cần đăng nhập. User đang đăng nhập thì chuyển sang màn hình Hồ sơ.

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Email | Ô nhập văn bản |  | Bắt buộc<br>Tối đa 100 ký tự<br>Đúng định dạng email<br>Không trùng | Hãy nhập email.<br>Không nhập quá 100 ký tự.<br>Email không đúng định dạng.<br>Email đã được đăng ký. | Kiểm tra định dạng bằng filter_var(FILTER_VALIDATE_EMAIL). |
| 2 | Mật khẩu | Ô nhập mật khẩu |  | Bắt buộc<br>Từ 8 đến 32 ký tự<br>Có ít nhất 1 chữ và 1 số | Hãy nhập mật khẩu.<br>Mật khẩu từ 8 đến 32 ký tự.<br>Mật khẩu phải có cả chữ và số. |  |
| 3 | Nhập lại mật khẩu | Ô nhập mật khẩu |  | Bắt buộc<br>Giống Mật khẩu | Hãy nhập lại mật khẩu.<br>Mật khẩu nhập lại không khớp. | Không lưu vào DB. |
| 4 | Tên hiển thị | Ô nhập văn bản |  | Bắt buộc<br>Tối đa 50 ký tự | Hãy nhập tên hiển thị.<br>Không nhập quá 50 ký tự. |  |
| 5 | Avatar | Chọn tệp |  | Không bắt buộc<br>Định dạng jpg, jpeg, png, gif<br>Dung lượng tối đa 2MB | Avatar phải là ảnh jpg, jpeg, png hoặc gif.<br>Avatar không vượt quá 2MB. | Kiểm tra cả phần mở rộng và kiểu MIME thật. Lưu web/avatar với tên mới (uniqid()), DB chỉ lưu tên tệp. |
| 6 | Tự giới thiệu | Ô nhập nhiều dòng |  | Không bắt buộc<br>Tối đa 1000 ký tự | Không nhập quá 1000 ký tự. | Giới thiệu ngắn về bản thân (chuyên môn, bộ môn phụ trách...). |

Trường hợp email đã tồn tại nhưng là tài khoản chưa kích hoạt và đã đăng ký quá 1 ngày (batch chưa kịp xóa): xóa bản ghi cũ (và tệp avatar cũ) rồi cho đăng ký lại, không báo trùng.

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Khi nhấn Xác nhận, gửi biểu mẫu và kiểm tra dữ liệu phía server (PHP) theo các điều kiện trong phần Đặc tả giao diện.

Nếu dữ liệu không hợp lệ, hiển thị thông báo lỗi tại trường tương ứng và giữ lại giá trị đã nhập.

Nếu dữ liệu hợp lệ, chuyển sang bước XÁC NHẬN THÔNG TIN.

### 2) XÁC NHẬN THÔNG TIN

> **Màn hình mẫu:** Email · Mật khẩu · Nhập lại mật khẩu · Tên hiển thị · Avatar · Tự giới thiệu

#### 0) Trạng thái khởi tạo

Hiển thị các giá trị đã nhập ở bước NHẬP THÔNG TIN (chỉ đọc).

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Email | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 2 | Mật khẩu | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 3 | Nhập lại mật khẩu | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 4 | Tên hiển thị | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 5 | Avatar | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 6 | Tự giới thiệu | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |

#### 2) Đặc tả thao tác

##### 2.1) Đăng ký

Thêm bản ghi mới (INSERT). Trước khi lưu, kiểm tra lại các điều kiện không trùng; khi lưu thành công, chuyển sang bước HOÀN TẤT.

Quy tắc thêm dữ liệu (INSERT)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | users | email | giá trị của item "Email" |
| 2 | users | password | password_hash() của item "Mật khẩu" |
| 3 | users | name | giá trị của item "Tên hiển thị" |
| 4 | users | avatar | tên tệp mới trong web/avatar, hoặc rỗng nếu không chọn |
| 5 | users | status | 0 (chưa kích hoạt) |
| 6 | users | activation_token | bin2hex(random_bytes(32)) |
| 7 | users | token_expired | thời điểm hiện tại + 24 giờ |
| 8 | users | introduction | giá trị của item "Tự giới thiệu" |

Gửi email kích hoạt (sau khi INSERT thành công)

| STT | Mục | Nội dung |
|---|---|---|
| 1 | Người nhận | users.email vừa đăng ký |
| 2 | Tiêu đề | [Quản lý mượn trả thiết bị] Kích hoạt tài khoản |
| 3 | Nội dung | Xin chào {name},<br>Bạn vừa đăng ký tài khoản bằng email này. Bấm vào liên kết sau để kích hoạt (hiệu lực 24 giờ; quá hạn tài khoản sẽ bị xóa):<br>http://localhost/final-api/user/activate.php?token={activation_token}<br>Nếu bạn không đăng ký, hãy bỏ qua email này. |

Gửi email dùng hàm chung trong app/common/mail.php. Gửi thất bại: xóa bản ghi vừa INSERT, ghi error_log() và báo “Không gửi được email kích hoạt, vui lòng thử lại sau.” (không in lỗi chi tiết ra màn hình).

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN và giữ các giá trị đã nhập.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Đăng ký thành công. Email kích hoạt đã được gửi tới {email}. Vui lòng bấm vào liên kết trong email trong vòng 24 giờ. · Đến trang đăng nhập


## No14.[User] Kích hoạt email

### USER > KÍCH HOẠT EMAIL

> **Màn hình mẫu:** Kích hoạt tài khoản thành công · Đăng nhập · Liên kết không hợp lệ · Liên kết đã hết hạn · Đăng ký lại

#### 0) Trạng thái khởi tạo

User mở link activate.php?token=... trong email. Lấy token từ $_GET['token'] và tìm users có activation_token = :token AND status = 0 (prepared statement). Không cần đăng nhập.

#### 1) Đặc tả giao diện

| STT | Trường hợp | Điều kiện | Hiển thị |
|---|---|---|---|
| 1 | Thành công | Tìm thấy bản ghi và token_expired ≥ thời điểm hiện tại | “Kích hoạt tài khoản thành công. Bạn có thể đăng nhập.” + link Đăng nhập |
| 2 | Không hợp lệ | Không có token, hoặc không tìm thấy (sai token / đã kích hoạt / đã bị batch xóa) | “Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.” |
| 3 | Hết hạn | Tìm thấy nhưng token_expired < thời điểm hiện tại | “Liên kết kích hoạt đã hết hạn. Vui lòng đăng ký lại.” + link Đăng ký |

#### 2) Đặc tả thao tác

##### 2.1) Kích hoạt (trường hợp 1)

Quy tắc cập nhật dữ liệu (UPDATE)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | users | status | 1 |
| 2 | users | activation_token | "" (token chỉ dùng 1 lần) |
| 3 | users | token_expired | NULL |

##### 2.2) Hết hạn (trường hợp 3)

Không gửi lại link: tài khoản chưa kích hoạt quá 1 ngày sẽ bị batch xóa; user đăng ký lại bằng cùng email (xem No13 — trường hợp email cũ chưa kích hoạt quá 1 ngày).


## No15.[User] Hồ sơ

### USER > HỒ SƠ

### 1) THÔNG TIN TÀI KHOẢN

> **Màn hình mẫu:** Email · Tên hiển thị · Avatar · Cập nhật

#### 0) Trạng thái khởi tạo

Bắt buộc đăng nhập user. Hiển thị thông tin của chính user đang đăng nhập (lấy id từ session, không nhận id trên URL).

Mở từ mục My Profile trong menu con ở góc phải header (bấm vào tên user).

Thông tin người đăng nhập nằm ở **góc phải header** của màn hình (không còn hiển thị trong thân trang):

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Diễn giải |
|---|---|---|---|---|
| 1 | Avatar | Hình ảnh tròn 32 × 32 px | web/avatar/{users.avatar} | Chưa có ảnh: icon mặc định hình người màu xám mờ (kiểu Facebook) |
| 2 | Tên đăng nhập | Nút (mở menu con) | users.name | Bấm vào tên: mở / đóng menu con; bấm ra ngoài thì đóng |
| 3 | Thời gian đăng nhập | Nhãn hiển thị (dòng đầu menu con) | Thời điểm đăng nhập thành công, định dạng Y-m-d H:i |  |
| 4 | My Profile | Mục menu con |  | Chuyển sang màn hình Hồ sơ (màn hình này) |
| 5 | Logout | Mục menu con |  | Xóa $_SESSION['user'], chuyển về màn hình ĐĂNG NHẬP (No1) |

#### 1) Đặc tả giao diện

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Email | Nhãn hiển thị | users.email |  |  | Không cho đổi email |
| 2 | Tên hiển thị | Ô nhập văn bản | users.name | Bắt buộc<br>Tối đa 50 ký tự | Hãy nhập tên hiển thị.<br>Không nhập quá 50 ký tự. |  |
| 3 | Avatar | Chọn tệp | users.avatar (hiển thị ảnh hiện tại) | Không bắt buộc (bỏ trống = giữ ảnh cũ)<br>Định dạng jpg, jpeg, png, gif<br>Tối đa 2MB | Avatar phải là ảnh jpg, jpeg, png hoặc gif.<br>Avatar không vượt quá 2MB. |  |
| 4 | Tự giới thiệu | Ô nhập nhiều dòng | users.introduction | Không bắt buộc<br>Tối đa 1000 ký tự | Không nhập quá 1000 ký tự. | Giới thiệu ngắn về bản thân (chuyên môn, bộ môn phụ trách...). |

#### 2) Đặc tả thao tác

##### 2.1) Cập nhật

Validate phía PHP. Hợp lệ: UPDATE users.name, users.introduction (và users.avatar nếu chọn ảnh mới, xóa tệp ảnh cũ), cập nhật lại $_SESSION['user'], hiển thị “Đã cập nhật hồ sơ.”

### 2) ĐỔI MẬT KHẨU

#### 1) Đặc tả giao diện

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Mật khẩu hiện tại | Ô nhập mật khẩu |  | Bắt buộc<br>Đúng mật khẩu hiện tại | "Hãy nhập mật khẩu hiện tại."<br>"Mật khẩu hiện tại không đúng." | password_verify() với users.password |
| 2 | Mật khẩu mới | Ô nhập mật khẩu |  | Bắt buộc<br>Từ 8 đến 32 ký tự<br>Có chữ và số<br>Khác mật khẩu hiện tại | "Hãy nhập mật khẩu mới."<br>"Mật khẩu từ 8 đến 32 ký tự."<br>"Mật khẩu phải có cả chữ và số."<br>"Mật khẩu mới phải khác mật khẩu hiện tại." |  |
| 3 | Nhập lại mật khẩu mới | Ô nhập mật khẩu |  | Bắt buộc<br>Giống Mật khẩu mới | "Hãy nhập lại mật khẩu mới."<br>"Mật khẩu nhập lại không khớp." |  |

#### 2) Đặc tả thao tác

##### 2.1) Đổi mật khẩu

Hợp lệ: UPDATE users.password = password_hash(mật khẩu mới), session_regenerate_id(true), hiển thị “Đã đổi mật khẩu.”


## No16.[User] Thiết bị > tìm kiếm

### THIẾT BỊ > TÌM KIẾM (MƯỢN / TRẢ)

> **Màn hình mẫu:** Từ khóa · Tình trạng: ☐ Đang rảnh ☐ Đang mượn · ☐ Thiết bị tôi đang mượn · Tìm kiếm

#### Số thiết bị tìm thấy: XXX

**Màn hình mẫu — bảng danh sách:**

| STT | Ảnh | Mã thiết bị | Tên thiết bị | Tình trạng | Thao tác |
|---|---|---|---|---|---|
| 1 | (ảnh) | MC0001 | Máy chiếu Epson 01 | Đang rảnh | Mượn |
| 2 | (ảnh) | LT0001 | Laptop Dell 01 | Đang mượn (tôi) | Trả |
| 3 | (ảnh) | LO0001 | Loa kéo 01 | Đang rảnh | Mượn |
| 4 | (ảnh) | MI0001 | Micro không dây 01 | Đang rảnh | Mượn |
| 5 | (ảnh) | DA0001 | Máy tạo độ ẩm 01 | Đang rảnh | Mượn |

#### 0) Trạng thái khởi tạo

**Quyền: chỉ user.** Kiểm tra $_SESSION['user'] và users.status = 1 ở đầu trang / API (phía server); admin hoặc chưa đăng nhập thì chuyển về màn hình ĐĂNG NHẬP (API trả lỗi 403).

Chỉ lấy thiết bị **khả dụng** (devices.available_flag = 1); thiết bị đang hỏng không hiển thị với user. Sắp xếp giảm dần theo ID. Phân trang 10 / 20 dòng.

#### 1) Đặc tả giao diện

##### 1.1) Bộ lọc tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Từ khóa | Ô nhập văn bản |  |  |  | Mã, tên hoặc mô tả thiết bị |
| 2 | Tình trạng | Ô chọn (chọn nhiều) | {Đang rảnh, Đang mượn} |  |  | Không chọn = tất cả |
| 3 | Thiết bị tôi đang mượn | Ô chọn (1 ô) |  |  |  | Chọn: chỉ lấy thiết bị mà user đang đăng nhập đang mượn (chưa trả) |

##### 1.2) Kết quả tìm kiếm

Bấm vào ảnh trong danh sách: mở popup XEM ẢNH hiển thị ảnh cỡ lớn (ảnh gốc, không phải ảnh thu nhỏ) ngay trên màn hình; popup có nút Đóng và nút × ở góc phải, bấm ra ngoài popup cũng đóng.

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Diễn giải |
|---|---|---|---|---|
| 1 | Số kết quả tìm kiếm | Nhãn hiển thị | Số bản ghi thỏa mãn điều kiện |  |
| 2 | STT | Nhãn hiển thị | Số thứ tự tăng dần |  |
| 3 | Ảnh | Hình ảnh | ảnh đầu tiên trong device_images |  |
| 4 | Mã thiết bị | Nhãn hiển thị | devices.code |  |
| 5 | Tên thiết bị | Nhãn hiển thị | devices.name |  |
| 6 | Tình trạng | Nhãn hiển thị | Đang rảnh / Đang mượn / Đang mượn (tôi) | “(tôi)” khi lượt mượn đang mở có user_id = user đang đăng nhập |
| 7 | Trả | nút |  | Chỉ hiển thị với thiết bị **tôi đang mượn**. Bấm: mở popup TRẢ THIẾT BỊ |
| 8 | Mượn | nút |  | Chỉ hiển thị với thiết bị **đang rảnh**. Bấm: mở popup MƯỢN THIẾT BỊ |
| 9 | (không có nút) |  |  | Thiết bị đang do người khác mượn |

#### 2) Đặc tả thao tác

##### 2.0) Tìm kiếm

| STT | biểu mẫu search | Kiểu so sánh | trường tương ứng trong DB |
|---|---|---|---|
| 1 | (luôn áp dụng) | chính xác ( = 1 ) | devices.available_flag |
| 2 | Từ khóa | gần đúng ( LIKE %% ) | devices.code, devices.name hoặc devices.description |
| 3 | Tình trạng | theo các ô được chọn | Đang mượn: EXISTS transactions returned_date IS NULL; Đang rảnh: NOT EXISTS |
| 4 | Thiết bị tôi đang mượn | khi được chọn | EXISTS transactions returned_date IS NULL AND user_id = :user_id (lấy từ session) |

##### 2.1) Mượn / Trả

Bấm Mượn / Trả mở **popup** ngay trên màn hình này (không chuyển trang, không tải lại trang). Popup gửi dữ liệu bằng fetch (FormData, có tệp ảnh) tới API borrow.php, nhận JSON {success, message, data}. Thành công: đóng popup, hiển thị thông báo và tải lại danh sách. Lỗi: hiển thị lỗi ngay trong popup, giữ giá trị đã nhập.


## No17.[User] Thiết bị > mượn (popup)

### THIẾT BỊ > MƯỢN (POPUP)

> **Màn hình mẫu:** Mã thiết bị · Tên thiết bị · Ảnh thiết bị · Người mượn · Phòng học · Thời gian bắt đầu · Thời gian kết thúc · Ghi chú · Ảnh chụp thiết bị · Hủy · Mượn

#### 0) Trạng thái khởi tạo

**Quyền: chỉ user.** Kiểm tra $_SESSION['user'] và users.status = 1 ở đầu trang / API (phía server); admin hoặc chưa đăng nhập thì chuyển về màn hình ĐĂNG NHẬP (API trả lỗi 403).

Mở dạng popup khi bấm Mượn ở màn hình [User] Thiết bị > tìm kiếm (truyền devices.id). Hiển thị thông tin thiết bị được chọn; người mượn là user đang đăng nhập (không cho chọn người khác).

#### 1) Đặc tả giao diện

Bấm vào ảnh trong danh sách: mở popup XEM ẢNH hiển thị ảnh cỡ lớn (ảnh gốc, không phải ảnh thu nhỏ) ngay trên màn hình; popup có nút Đóng và nút × ở góc phải, bấm ra ngoài popup cũng đóng.

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Mã thiết bị | Nhãn hiển thị | devices.code |  |  |  |
| 2 | Tên thiết bị | Nhãn hiển thị | devices.name | Bắt buộc | Không xác định được thiết bị được chọn. |  |
| 3 | Ảnh thiết bị | Hình ảnh | các ảnh trong device_images |  |  |  |
| 4 | Người mượn | Nhãn hiển thị | users.name của user đang đăng nhập |  |  | Lưu users.id lấy từ session |
| 5 | Phòng học | Danh sách chọn | Danh sách classrooms; giá trị gửi là classrooms.id | Bắt buộc<br>Tồn tại trong classrooms | Hãy chọn phòng học. |  |
| 6 | Thời gian bắt đầu | Ô nhập ngày giờ |  | Bắt buộc<br>Đúng định dạng ngày giờ | Hãy nhập thời gian bắt đầu. |  |
| 7 | Thời gian kết thúc | Ô nhập ngày giờ |  | Bắt buộc<br>Sau thời gian bắt đầu<br>Kết thúc − bắt đầu ≤ device_types.max_hours của loại thiết bị | Hãy nhập thời gian kết thúc.<br>Thời gian kết thúc phải sau thời gian bắt đầu.<br>{Tên loại} chỉ được mượn tối đa {n} giờ. | Popup hiển thị dòng “Mượn tối đa {n} giờ” |
| 8 | Ghi chú | Ô nhập nhiều dòng |  | Không bắt buộc<br>Tối đa 1000 ký tự | Không nhập quá 1000 ký tự. | Tình trạng thiết bị lúc nhận |
| 9 | Ảnh chụp thiết bị | Chọn nhiều tệp (ảnh) |  | Bắt buộc ít nhất 1 ảnh<br>Tối đa 5 ảnh<br>Mỗi ảnh: jpg, jpeg, png; tối đa 5MB | Hãy chụp / chọn ít nhất 1 ảnh thiết bị.<br>Chỉ được tối đa 5 ảnh.<br>Ảnh phải là jpg, jpeg, png và không quá 5MB. | input type=file multiple accept="image/*" (trên điện thoại cho phép chụp trực tiếp) |

#### 2) Đặc tả thao tác

##### 2.1) Mượn

Validate phía server. Hợp lệ thì xử lý trong 1 transaction:

| Bước | Xử lý | Lỗi |
|---|---|---|
| 1 | SELECT devices WHERE id = :id FOR UPDATE; kiểm tra available_flag = 1 và không có transactions returned_date IS NULL | “Thiết bị không còn khả dụng hoặc đã có người mượn.” (rollBack) |
| 2 | INSERT transactions (device_id, user_id = id trong session, classroom_id, start_transaction_plan, end_transaction_plan, borrow_note) |  |
| 3 | Lưu các ảnh vào web/borrow (tên mới) và INSERT transaction_images (type = 1, sort_order theo thứ tự chọn) | Lỗi lưu tệp: rollBack và xóa các tệp đã lưu |
| 4 | commit; trả JSON success; đóng popup, tải lại danh sách (nút đổi thành Trả) |  |

##### 2.2) Hủy / bấm × / bấm ra ngoài popup

Đóng popup, không lưu gì.


## No18.[User] Thiết bị > trả (popup)

### THIẾT BỊ > TRẢ (POPUP)

> **Màn hình mẫu:** (các thông tin lúc mượn — chỉ đọc) · Ghi chú lúc trả · Ảnh chụp khi trả · Hủy · Trả

#### 0) Trạng thái khởi tạo

**Quyền: chỉ user.** Kiểm tra $_SESSION['user'] và users.status = 1 ở đầu trang / API (phía server); admin hoặc chưa đăng nhập thì chuyển về màn hình ĐĂNG NHẬP (API trả lỗi 403).

Mở dạng popup khi bấm Trả ở màn hình [User] Thiết bị > tìm kiếm. Lấy lượt mượn đang mở của thiết bị (returned_date IS NULL) **và** transactions.user_id = user đang đăng nhập; không có thì báo “Không tìm thấy lượt mượn của bạn cho thiết bị này.”

#### 1) Đặc tả giao diện

Bấm vào ảnh trong danh sách: mở popup XEM ẢNH hiển thị ảnh cỡ lớn (ảnh gốc, không phải ảnh thu nhỏ) ngay trên màn hình; popup có nút Đóng và nút × ở góc phải, bấm ra ngoài popup cũng đóng.

##### 1.1) Thông tin lúc mượn (chỉ đọc, không cho sửa)

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Mã thiết bị / Tên thiết bị / Ảnh thiết bị / Người mượn | Nhãn hiển thị / Hình ảnh | Giống popup mượn |  |  |  |
| 2 | Phòng học | Nhãn hiển thị | classrooms.name |  |  |  |
| 3 | Thời gian bắt đầu / kết thúc | Nhãn hiển thị | start_transaction_plan / end_transaction_plan |  |  |  |
| 4 | Ghi chú lúc mượn | Ô nhập nhiều dòng (chỉ đọc) | transactions.borrow_note |  |  |  |
| 5 | Ảnh lúc mượn | Hình ảnh | transaction_images type = 1 |  |  |  |

##### 1.2) Thông tin khi trả

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Ghi chú lúc trả | Ô nhập nhiều dòng |  | Không bắt buộc<br>Tối đa 1000 ký tự | Không nhập quá 1000 ký tự. | Tình trạng thiết bị khi trả |
| 2 | Ảnh chụp khi trả | Chọn nhiều tệp (ảnh) |  | Bắt buộc ít nhất 1 ảnh<br>Tối đa 5 ảnh<br>Mỗi ảnh: jpg, jpeg, png; tối đa 5MB | Hãy chụp / chọn ít nhất 1 ảnh thiết bị.<br>Chỉ được tối đa 5 ảnh.<br>Ảnh phải là jpg, jpeg, png và không quá 5MB. |  |

#### 2) Đặc tả thao tác

##### 2.1) Trả

| Bước | Xử lý | Lỗi |
|---|---|---|
| 1 | beginTransaction; UPDATE transactions SET returned_date = NOW(), return_note = :note WHERE id = :id AND user_id = :user_id AND returned_date IS NULL | Không cập nhật được dòng nào: “Lượt mượn không tồn tại hoặc đã được trả.” (rollBack) |
| 2 | Lưu ảnh vào web/borrow, INSERT transaction_images (type = 2) | Lỗi lưu tệp: rollBack, xóa tệp đã lưu |
| 3 | commit; trả JSON success; đóng popup, tải lại danh sách (nút đổi thành Mượn) |  |

##### 2.2) Hủy / bấm × / bấm ra ngoài popup

Đóng popup, không lưu gì.


## BATCH.Xóa user chưa kích hoạt

### BATCH > XÓA USER CHƯA KÍCH HOẠT

Chương trình chạy nền (cron), không có giao diện.

| STT | Mục | Nội dung |
|---|---|---|
| 1 | Tệp | final-api/batch/delete_inactive_users.php |
| 2 | Lịch chạy | Mỗi giờ, phút 0. Linux: crontab `0 * * * * php /var/www/final-api/batch/delete_inactive_users.php`. Windows / XAMPP: Task Scheduler chạy `C:\xampp\php\php.exe C:\xampp\htdocs\final-api\batch\delete_inactive_users.php` mỗi 1 giờ |
| 3 | Cách chạy | Chỉ chạy bằng PHP CLI: đầu tệp kiểm tra php_sapi_name() !== 'cli' thì exit (không cho gọi qua trình duyệt) |
| 4 | Đối tượng | users có status = 0 AND created < NOW() - INTERVAL 1 DAY |
| 5 | Nhật ký | Ghi 1 dòng mỗi lần chạy vào final-api/batch/log/delete_inactive_users.log: “Y-m-d H:i:s  deleted N users” hoặc “Y-m-d H:i:s  ERROR …” |

#### Xử lý

| Bước | Xử lý |
|---|---|
| 1 | Kết nối DB (app/common/db.php), beginTransaction |
| 2 | SELECT id, email, avatar FROM users WHERE status = 0 AND created < NOW() - INTERVAL 1 DAY |
| 3 | DELETE FROM users WHERE status = 0 AND created < NOW() - INTERVAL 1 DAY |
| 4 | commit; sau đó xóa các tệp avatar (nếu có) trong web/avatar của những user vừa xóa |
| 5 | Ghi nhật ký số user đã xóa; exit(0) |
| 6 | Lỗi (try / catch PDOException): rollBack, ghi error_log() và nhật ký ERROR, exit(1) |

Điều kiện status = 0 nằm trong cả câu DELETE: user kích hoạt đúng lúc batch đang chạy không bị xóa nhầm.

Kiểm thử: tạo user status = 0 với created lùi 25 giờ, chạy `php delete_inactive_users.php` bằng tay, kiểm tra bản ghi đã bị xóa và nhật ký có dòng deleted 1 users.


## BATCH.Nhắc trả thiết bị quá hạn

### BATCH > NHẮC TRẢ THIẾT BỊ QUÁ HẠN

Chương trình chạy nền (cron), không có giao diện.

| STT | Mục | Nội dung |
|---|---|---|
| 1 | Tệp | final-api/batch/remind_overdue.php |
| 2 | Lịch chạy | Mỗi ngày 08:00 và 13:00. Linux: crontab `0 8,13 * * * php /var/www/final-api/batch/remind_overdue.php`. Windows / XAMPP: Task Scheduler |
| 3 | Cách chạy | Chỉ chạy bằng PHP CLI (php_sapi_name() !== 'cli' thì exit) |
| 4 | Đối tượng | transactions có returned_date IS NULL AND end_transaction_plan < NOW(), JOIN users (status = 1), devices, classrooms |
| 5 | Chống gửi lặp | Thêm cột transactions.reminded_at (datetime). Chỉ gửi khi reminded_at IS NULL hoặc reminded_at < NOW() - INTERVAL 1 DAY (mỗi lượt mượn tối đa 1 email / ngày); gửi xong UPDATE reminded_at = NOW() |
| 6 | Nhật ký | final-api/batch/log/remind_overdue.log: “Y-m-d H:i:s  sent N emails” hoặc “… ERROR …” |

#### Email nhắc trả (mỗi người mượn 1 email, gộp mọi thiết bị đang quá hạn của người đó)

| STT | Mục | Nội dung |
|---|---|---|
| 1 | Người nhận | users.email của người mượn |
| 2 | Tiêu đề | [Quản lý mượn trả thiết bị] Nhắc trả thiết bị quá hạn |
| 3 | Nội dung | Xin chào {name},<br>Các thiết bị sau đã quá thời gian trả:<br>Bảng: mã thiết bị, tên thiết bị, phòng học, hạn trả, quá hạn bao lâu<br>Vui lòng trả thiết bị (bấm Trả ở màn hình Thiết bị > tìm kiếm) hoặc liên hệ quản trị viên. |

#### Xử lý

| Bước | Xử lý |
|---|---|
| 1 | Lấy danh sách lượt mượn quá hạn thỏa điều kiện chống gửi lặp, nhóm theo user_id |
| 2 | Với từng người mượn: gửi email (app/common/mail.php); thành công thì UPDATE reminded_at = NOW() cho các lượt mượn trong email |
| 3 | Gửi 1 email lỗi: ghi nhật ký, chuyển sang người tiếp theo (không dừng cả batch) |
| 4 | Ghi nhật ký tổng số email đã gửi; exit(0) |

Kiểm thử: tạo lượt mượn có end_transaction_plan lùi 2 giờ, chạy `php remind_overdue.php` 2 lần liên tiếp — chỉ lần đầu có email.
