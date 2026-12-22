# Checkpoint T4-A02 — Quên mật khẩu và quản lý user (#33)

- **Issue:** [T4-A02 — #33](https://github.com/Nanromii/team_16_no_1/issues/33)
- **Branch:** `feat/t4-a02-user-management-reset`
- **Người phụ trách:** A — Hoàng Lê Tuấn (`@tuan-hoang-le`)
- **Người review:** B — Vũ Thu Hằng (`@Snowyn-856`)
- **Trạng thái hiện tại:** `In Progress` *(chờ chạy đầy đủ kiểm thử CLI, unit test frontend, demo trình duyệt Vue → PHP → DB, gửi email thật khi reset, CI xanh, review và merge vào `main`)*

## 1. Phạm vi triển khai

- **Backend PHP 8.6.0 (PDO Model–Controller, `auth_prepare_db(db())`, không `SELECT *`):**
  - [final-api/app/model/user.php](<../../final-api/app/model/user.php>): `UserModel` cho No1 quên mật khẩu và No12 quản lý user (tìm kiếm/lọc kết hợp, escape ký tự LIKE, sort `created DESC, id DESC`, chuyển trạng thái nguyên tử `1 ↔ 2`, kiểm tra lượt mượn mở/lịch sử/tham chiếu avatar chéo bảng `users` + `classrooms`, transaction `FOR UPDATE` cấp lại mật khẩu kèm rollback khi gửi email lỗi).
  - [final-api/app/controller/forgot_password.php](<../../final-api/app/controller/forgot_password.php>): `POST` JSON công khai + CSRF; chỉ bật cờ `reset_requested=1` cho user hoạt động, thông báo chung không lộ tồn tại/trạng thái, không gửi mail, giới hạn 5 lần/10 phút cùng phiên (`429`).
  - [final-api/app/controller/users.php](<../../final-api/app/controller/users.php>): `GET` (danh sách `per_page` 10/20 + chi tiết `?id=...` không lộ bí mật) và `DELETE` (chặn user đang mượn/có lịch sử `409`, dọn avatar an toàn, `202 cleanup=pending` nếu lỗi unlink).
  - [final-api/app/controller/user_status.php](<../../final-api/app/controller/user_status.php>): `POST` JSON Admin + CSRF chuyển `1 ↔ 2`, chặn `status=0` và chống thao tác lặp (`409`); user bị khóa bị thu hồi phiên ở request kế tiếp qua `require_user($pdo)`.
  - [final-api/app/controller/user_reset_password.php](<../../final-api/app/controller/user_reset_password.php>): `POST` JSON Admin + CSRF chỉ xử lý khi `reset_requested=1`, sinh mật khẩu 10 ký tự hoa/thường/số bằng `random_int()`, gửi email qua `mail_send_reset_password()` của T4-A01, rollback & trả `502` nếu gửi lỗi, không lộ plaintext mật khẩu.
- **Frontend Vue 3.5.47 (đồng bộ `ui.css`, `AppDialog`, `AppPagination`, không thêm dependency):**
  - [final-frontend/src/views/ForgotPasswordView.vue](<../../final-frontend/src/views/ForgotPasswordView.vue>) + liên kết từ [LoginView.vue](<../../final-frontend/src/views/LoginView.vue>).
  - [final-frontend/src/views/UserListView.vue](<../../final-frontend/src/views/UserListView.vue>), [UserAvatar.vue](<../../final-frontend/src/components/UserAvatar.vue>) (kèm popup xem ảnh gốc), [userManagementState.js](<../../final-frontend/src/composables/userManagementState.js>).
  - Tích hợp route `#/forgot-password` và `#/users` vào [navigation.js](<../../final-frontend/src/utils/navigation.js>) và [App.vue](<../../final-frontend/src/App.vue>).
- **Kiểm thử tự động:**
  - [tests/user_management_reset_check.php](<../../tests/user_management_reset_check.php>)
  - [final-frontend/tests/navigation.test.js](<../../final-frontend/tests/navigation.test.js>) & [final-frontend/tests/user-management-state.test.js](<../../final-frontend/tests/user-management-state.test.js>)

**Ngoài phạm vi:** Không triển khai No13/No14 đăng ký/kích hoạt (T4-A03 `#34`), No15 hồ sơ (T5), dashboard (T5), CSV, cron hay sửa starter/DB/CI.

## 2. Lệnh kiểm chứng cục bộ

```powershell
$php = 'D:\duong-dan\php-8.6.0\php.exe'
$phpIni = 'D:\duong-dan\php-local.ini'

# 1. PHP 8.6.0 lint (khớp CI)
Get-ChildItem -LiteralPath 'final-api' -Filter '*.php' -Recurse -File | ForEach-Object { & $php -n -l $_.FullName }
& $php -n -l 'tests/user_management_reset_check.php'

# 2. Kiểm thử tự động backend T4-A02 và hồi quy T2/T4-A01 trên DB local riêng
$env:NO1_TEST_DSN = 'mysql:host=127.0.0.1;port=3306;dbname=final_course;charset=utf8mb4'
$env:NO1_TEST_USER = 'root'
& $php -c $phpIni tests/user_management_reset_check.php
& $php -c $phpIni tests/auth_check.php
& $php -c $phpIni tests/login_logout_check.php
& $php -c $phpIni tests/mail_check.php

# 3. Unit test frontend và build với Node 26.14.0
Set-Location final-frontend
node --test tests/api.test.js tests/classroom-state.test.js tests/navigation.test.js tests/user-management-state.test.js
npm run build
```

## 3. Bảng kết quả kiểm chứng thực tế

| Hạng mục kiểm thử | Lệnh / Cách kiểm tra | Kết quả | Bằng chứng (đã che bí mật) |
|---|---|---|---|
| PHP 8.6.0 lint toàn bộ `final-api/**/*.php` + `tests/user_management_reset_check.php` | `php -n -l` | **ĐẠT** (25/25 tệp) | Không có lỗi cú pháp ở toàn bộ 24 tệp trong `final-api` và `tests/user_management_reset_check.php` |
| Kiểm thử tự động backend T4-A02 (`tests/user_management_reset_check.php`) | PHP 8.6.0 CLI trên DB local | **ĐẠT** (45/45 ca) | `Hoàn tất xác minh 45 kiểm tra tự động cho T4-A02 (Quên mật khẩu & Quản lý user).` (gồm validate `422`, thông báo chung, rate limit 5/10 phút → `429`, tìm/lọc Unicode & escape `%_!`, khóa thu hồi phiên `require_user()` → `403`, chặn xóa có lượt mở/lịch sử `409`, dọn avatar riêng & bảo vệ ảnh seed, `202 cleanup=pending`, rollback DB thật khi gửi mail lỗi `502`, chống race condition `409`) |
| Hồi quy T2/T4-A01 (`auth_check.php`, `login_logout_check.php`, `mail_check.php`) | PHP 8.6.0 CLI trên DB local | **ĐẠT** | `tests/auth_check.php` đạt `46/46`; `tests/login_logout_check.php` đạt `54/54`; `tests/mail_check.php` đạt `67/67` |
| Unit test frontend + `vite build` (`Node 26.14.0`) | `node --test` + `npm run build` | **ĐẠT** | `49/49` unit test pass (`0 fail`, gồm `api.test.js`, `classroom-state.test.js`, `navigation.test.js`, `user-management-state.test.js`); `vite build` (`v8.4.1`) biên dịch `56 modules` thành công trong `388ms` |
| Demo trình duyệt thật Vue → PHP → DB (No1 quên mật khẩu + No12 tìm/lọc/khóa/mở khóa/xóa/reset email thật) | `127.0.0.1:5173` → `127.0.0.1:8000` | **ĐẠT** | Xác minh trọn vòng: `#/forgot-password` gửi cờ không gửi mail + chặn `429`; `#/users` đồng bộ giao diện T2, lọc kết hợp + `Yêu cầu reset`, hộp thoại xác nhận `AppDialog`, `POST user_reset_password.php` `200` gửi email thật qua Gmail lúc `22/12/2026 15:21 (UTC+7)`, đăng nhập thành công bằng mật khẩu mới 10 ký tự trên mobile (`375×667`), khóa/mở khóa thu hồi phiên ngay, chặn xóa user có mượn `409` và đã xóa sạch user thử nghiệm khỏi DB (6 ảnh bằng chứng đã che bí mật bên dưới) |
| CI trên PR (`PHP lint`, `Frontend build`) | GitHub Actions trên PR | *Chờ mở PR* | *Sẽ xác minh 2 job `PHP lint` và `Frontend build` xanh trên PR `Closes #33`* |

### Ảnh bằng chứng demo trình duyệt thật (đã che toàn bộ địa chỉ email cá nhân và mật khẩu mới)

1. **Màn hình Quên mật khẩu (`#/forgot-password`):**
   ![Màn hình quên mật khẩu](t4-a02/01-forgot-password.png)
2. **Danh sách Quản lý user (`#/users`) đồng bộ giao diện T2, hiển thị avatar, nhãn trạng thái & `Yêu cầu reset`:**
   ![Danh sách quản lý user](t4-a02/02-admin-users-list.png)
3. **Lọc kết hợp (`Trạng thái: Hoạt động` + `Từ khóa: thử` + `Yêu cầu reset`):**
   ![Lọc kết hợp quản lý user](t4-a02/03-admin-users-filtered-reset.png)
4. **Email cấp lại mật khẩu thật nhận qua Gmail (đã cắt gọn khung thư và che email/mật khẩu 10 ký tự):**
   ![Email cấp lại mật khẩu thật](t4-a02/04-reset-password-email-gmail.png)
5. **Hộp thoại xác nhận cấp lại mật khẩu (`AppDialog`) & log Network `user_reset_password.php 200`:**
   ![Hộp thoại xác nhận cấp lại mật khẩu](t4-a02/05-admin-reset-confirm-dialog.png)
6. **Đăng nhập thành công bằng mật khẩu mới 10 ký tự trên giao diện mobile (`iPhone SE 375×667`, `login.php 200`):**
   ![Đăng nhập thành công bằng mật khẩu mới trên mobile](t4-a02/06-user-login-after-reset-mobile.png)

## 4. Checklist bàn giao dự kiến (đối chiếu Issue #33)

- [x] No1 quên mật khẩu (`forgot_password.php` + `#/forgot-password`): validate, thông báo chung không lộ tồn tại/trạng thái, chỉ bật cờ user hoạt động, chặn lần thứ 6 trong 10 phút (`429`), không gửi mail ở bước yêu cầu.
- [x] No12 quản lý user (`users.php`, `user_status.php`, `user_reset_password.php` + `#/users`): lọc kết hợp, phân trang 10/20, khóa/mở khóa `1 ↔ 2` kèm thu hồi phiên ngay, chặn xóa user đang mượn/có lịch sử, cấp lại mật khẩu sinh 10 ký tự + gửi email thật + rollback khi lỗi + chống race condition.
- [x] PHP 8.6.0 lint (`25/25`), test tự động backend (`45/45`) & frontend (`49/49`), hồi quy T2/T4-A01 (`46/46` + `54/54` + `67/67`), `vite build` (`56 modules`) và demo trình duyệt thật Vue → PHP → DB đạt (đã che bí mật và dọn sạch dữ liệu thử).
- [ ] PR liên kết `Closes #33` có CI xanh, được B review và xử lý đầy đủ review, merge vào `main`, smoke `main` đạt và Issue `#33` chuyển `Closed`.
