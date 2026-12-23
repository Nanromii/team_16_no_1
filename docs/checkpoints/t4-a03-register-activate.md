# Checkpoint T4-A03 — Đăng ký và kích hoạt tài khoản (#34)

- **Issue:** [T4-A03 — #34](https://github.com/Nanromii/team_16_no_1/issues/34)
- **Branch:** `feat/t4-a03-register-activate` *(tách sạch từ `main` `d4d8638`, không mang code chưa merge của T4-A02)*
- **Người phụ trách:** A — Hoàng Lê Tuấn (`@tuan-hoang-le`)
- **Người review:** B — Vũ Thu Hằng (`@Snowyn-856`)
- **Trạng thái hiện tại:** `In Progress` *(đã hoàn tất kiểm thử CLI, unit test frontend, build Vite và demo trình duyệt thật Vue → PHP → DB kèm gửi email kích hoạt thật qua Gmail; chờ mở PR `Closes #34`, CI xanh, review của B và merge vào `main`)*

## 1. Phạm vi triển khai

- **Backend PHP 8.6.0 (PDO Model–Controller, `auth_prepare_db(db())`, không `SELECT *`, tái sử dụng `upload.php` & `mail.php`):**
  - [final-api/app/model/registration.php](<../../final-api/app/model/registration.php>): `RegistrationModel` kiểm tra email chỉ đọc cho `step=validate`, tạo tài khoản `status = 0` + token 64 hex ngẫu nhiên + hạn 24h trong transaction `FOR UPDATE` (thay thế nguyên tử bản ghi `status = 0` quá 24h mà không xóa user vừa kích hoạt, bắt PDO `1062` → `422`), rollback khi gửi email thất bại (`502`), và kích hoạt một lần `activateByToken()` (`200` / `400` / `410`).
  - [final-api/app/controller/register.php](<../../final-api/app/controller/register.php>): `POST` multipart `step=validate|create` (Public + CSRF + kiểm tra `413`/`415`/`422`), không trim mật khẩu, avatar tùy chọn qua B01 `upload.php`, gửi email kích hoạt thật qua T4-A01 `mail_send_activation_email()`, dọn tệp avatar mới nếu lỗi và dọn avatar cũ sau commit (bảo vệ ảnh seed/dùng chung).
  - [final-api/app/controller/activate.php](<../../final-api/app/controller/activate.php>): `GET ?token=...` (ngoại lệ GET đổi trạng thái theo `api-contract.md`), trả `200 { "activated": true }`, `400` khi thiếu/sai/đã dùng, `410` khi hết hạn 24h.
- **Frontend Vue 3.5.47 (đồng bộ `ui.css` & `device-type-form.css`, không thêm dependency):**
  - [final-frontend/src/views/RegisterView.vue](<../../final-frontend/src/views/RegisterView.vue>): biểu mẫu 3 bước `Nhập thông tin → Xác nhận thông tin → Hoàn tất`, che mật khẩu ở xác nhận, nút `Sửa lại` giữ nguyên input và `File` avatar, xóa mật khẩu khỏi bộ nhớ khi xong.
  - [final-frontend/src/views/ActivateView.vue](<../../final-frontend/src/views/ActivateView.vue>): đọc token từ `#/activate?token=...`, gọi `GET activate.php`, hiển thị trạng thái thành công / hết hạn (`Đăng ký lại`) / không hợp lệ (`Đăng nhập` / `Đăng ký`).
  - [final-frontend/src/utils/registerValidation.js](<../../final-frontend/src/utils/registerValidation.js>), cập nhật [navigation.js](<../../final-frontend/src/utils/navigation.js>) (User đã đăng nhập vào `#/register` chuyển về `#/user/profile`), [App.vue](<../../final-frontend/src/App.vue>) và [LoginView.vue](<../../final-frontend/src/views/LoginView.vue>).
- **Kiểm thử tự động:**
  - [tests/register_activate_check.php](<../../tests/register_activate_check.php>)
  - [final-frontend/tests/navigation.test.js](<../../final-frontend/tests/navigation.test.js>) & [final-frontend/tests/register-activate.test.js](<../../final-frontend/tests/register-activate.test.js>)

**Ngoài phạm vi:** Không triển khai No15 hồ sơ cá nhân (T5), cron xóa user quá hạn (NC), gửi lại link kích hoạt, dashboard T5 hay mang mã chưa merge của T4-A02 vào nhánh này.

## 2. Lệnh kiểm chứng cục bộ

```powershell
$php = 'D:\duong-dan\php-8.6.0\php.exe'
$phpIni = 'D:\duong-dan\php-local.ini'

# 1. PHP 8.6.0 lint (khớp CI)
Get-ChildItem -LiteralPath 'final-api' -Filter '*.php' -Recurse -File | ForEach-Object { & $php -n -l $_.FullName }
& $php -n -l 'tests/register_activate_check.php'

# 2. Kiểm thử tự động backend T4-A03 và hồi quy T2/T4-A01 trên DB local riêng
$env:NO1_TEST_DSN = 'mysql:host=127.0.0.1;port=3306;dbname=final_course;charset=utf8mb4'
$env:NO1_TEST_USER = 'root'
& $php -c $phpIni tests/register_activate_check.php
& $php -c $phpIni tests/auth_check.php
& $php -c $phpIni tests/login_logout_check.php
& $php -c $phpIni tests/mail_check.php

# 3. Unit test frontend và build với Node 26.14.0
Set-Location final-frontend
node --test tests/api.test.js tests/classroom-state.test.js tests/navigation.test.js tests/register-activate.test.js
npm run build
```

## 3. Bảng kết quả kiểm chứng thực tế

| Hạng mục kiểm thử | Lệnh / Cách kiểm tra | Kết quả | Bằng chứng (đã che bí mật) |
|---|---|---|---|
| PHP 8.6.0 lint toàn bộ `final-api/**/*.php` + `tests/register_activate_check.php` | `php -n -l` | **ĐẠT (23/23 tệp)** | `No syntax errors detected` trên 22 tệp trong `final-api` và `tests/register_activate_check.php`. |
| Kiểm thử tự động backend T4-A03 (`tests/register_activate_check.php`) | PHP 8.6.0 CLI trên DB local | **ĐẠT (36/36 ca)** | Đủ nhánh `register.php` (`validate` chỉ đọc / `422` / `415` / `413` / CSRF / giữ nguyên khoảng trắng mật khẩu / avatar tùy chọn / thay thế nguyên tử `status=0` quá 24h / rollback + dọn avatar khi mail lỗi `502`) và `activate.php` (`200` / `400` / `410` / token dùng 1 lần). Log lỗi chỉ ghi `[no1-register] mail delivery failed error_code=timeout`, không lộ bí mật. |
| Hồi quy T2/T4-A01 (`auth_check.php`, `login_logout_check.php`, `mail_check.php`) | PHP 8.6.0 CLI trên DB local | **ĐẠT (167/167 ca)** | `auth_check.php`: `46/46`; `login_logout_check.php`: `54/54`; `mail_check.php`: `67/67`. |
| Unit test frontend + `vite build` (`Node 26.14.0`) | `node --test` + `npm run build` | **ĐẠT (49/49 test + build xanh)** | `api.test.js`, `classroom-state.test.js`, `navigation.test.js`, `register-activate.test.js`: `49 pass, 0 fail`; `vite v8.4.1`: `57 modules transformed`, `built in 470ms`. |
| Demo trình duyệt thật Vue → PHP → DB (No13 đăng ký 3 bước → email kích hoạt thật → No14 kích hoạt → đăng nhập thật + dọn dữ liệu thử) | `127.0.0.1:5173` → `127.0.0.1:8000` (23/12/2026, UTC+7) | **ĐẠT** | Đăng ký 3 bước kèm avatar `seed-user-03.png` (`register.php 200` → `Sửa lại` giữ input/File → `200` → `201`), thử đăng nhập trước kích hoạt bị chặn (`403`), nhận email Gmail thật lúc `15:34`, mở link kích hoạt (`activate.php 200`), tải lại link cũ bị từ chối (`400`), đăng nhập thành công (`login.php 200`) hiển thị avatar mới trên Header, User đã đăng nhập vào `#/register` tự chuyển `#/user/profile`, kiểm tra mobile `375×667`. Đã xóa user thử (`ID=44`) và tệp avatar tạm sau demo (`total_users = 21`). |
| CI trên PR (`PHP lint`, `Frontend build`) | GitHub Actions trên PR | *Chờ mở PR* | *Sẽ cập nhật sau khi mở PR `Closes #34`* |

## 4. Ảnh bằng chứng giao diện & email thật (đã che email cá nhân và token)

| STT | Kịch bản kiểm chứng | Ảnh bằng chứng |
|---|---|---|
| 1 | Bước 1 — Form nhập thông tin đăng ký `#/register` (đồng bộ `device-type-form.css`) | ![Bước 1 form đăng ký](<t4-a03/01-register-step1-form.png>) |
| 2 | Bước 2 — Xác nhận thông tin (`register.php 200`, che mật khẩu `••••••••••`, xem trước avatar `GV3`) | ![Bước 2 xác nhận đăng ký](<t4-a03/02-register-step2-confirm.png>) |
| 3 | Bước 3 — Hoàn tất sau `Sửa lại` và xác nhận (`register.php 200` → `200` → `201`) | ![Bước 3 hoàn tất đăng ký](<t4-a03/03-register-step3-complete.png>) |
| 4 | Email kích hoạt thật nhận tại Gmail lúc `15:34` (tiếng Việt UTF-8, đã che email & token 64 hex) | ![Email kích hoạt thật trên Gmail](<t4-a03/04-activation-email-gmail.png>) |
| 5 | Kích hoạt tài khoản thành công qua `#/activate?token=...` (`activate.php 200`) | ![Kích hoạt thành công 200](<t4-a03/05-activate-success-200.png>) |
| 6 | Tải lại liên kết kích hoạt đã sử dụng — bị từ chối một lần (`activate.php 400`) | ![Token đã dùng bị từ chối 400](<t4-a03/06-activate-reused-400.png>) |
| 7 | Đăng nhập bằng tài khoản vừa kích hoạt (`login.php 200`, hiển thị avatar `GV3` trên Header) | ![Đăng nhập sau kích hoạt](<t4-a03/07-user-login-after-activate.png>) |
| 8 | User đã đăng nhập truy cập `#/register` tự điều hướng về `#/user/profile` | ![Chuyển hướng về hồ sơ cá nhân](<t4-a03/08-logged-in-user-register-redirect-profile.png>) |
| 9 | Giao diện mobile (`375×667`) màn hình đăng nhập có liên kết `Đăng ký tài khoản` | ![Giao diện mobile đăng nhập và đăng ký](<t4-a03/09-mobile-login-register-link.png>) |

## 5. Checklist bàn giao dự kiến (đối chiếu Issue #34)

- [x] No13 đăng ký (`register.php` + `#/register`): 3 bước Nhập → Xác nhận (che mật khẩu, `Sửa lại` giữ input/File) → Hoàn tất; validate không side effect; thay thế nguyên tử `status=0` quá 24h; gửi email kích hoạt thật và rollback/dọn tệp khi gửi lỗi.
- [x] No14 kích hoạt (`activate.php` + `#/activate?token=...`): token 64 hex một lần, thành công đổi `status=1` xóa token/hạn và đăng nhập được; thiếu/sai/đã dùng trả `400`, hết hạn trả `410` kèm link đăng ký lại.
- [x] PHP 8.6.0 lint, test tự động backend/frontend, hồi quy T2/T4-A01, `vite build` và demo trình duyệt thật Vue → PHP → DB đạt (đã che bí mật và dọn sạch dữ liệu thử).
- [ ] PR liên kết `Closes #34` có CI xanh, được B review và xử lý đầy đủ review, merge vào `main`, smoke `main` đạt và Issue `#34` chuyển `Closed`.
