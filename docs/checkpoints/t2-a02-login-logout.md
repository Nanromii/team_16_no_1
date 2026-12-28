# T2-A02 — Bằng chứng Đăng nhập và Đăng xuất

> **Cập nhật hiện hành T4:** PR56 đã merged main02ba1db / #41 Closed, CI main xanh, postmerge HTTP2641/browser49 PASS. [Chốt T4 và phạm vi sửa docs](<project-completion.md>). Các phần mang ngày/SHA cũ bên dưới là lịch sử, không phải việc T4 còn chờ. **Cập nhật T5-C01 — 28/12:** Tổng quan Admin đã triển khai/test trên [PR #70](https://github.com/Nanromii/team_16_no_1/pull/70), A đã review COMMENTED; bổ sung phòng thủ response và cấu hình test theo góp ý, chờ CI HEAD mới/merge/smoke/Closed. [Hồ sơ T5-C01](<t5-c01-admin-overview.md>); No15/profile và NC chưa triển khai. Không dùng kết quả T2/T4 bên dưới làm test mới T5.

> **Trạng thái cuối T2 (20/12/2026): Hoàn thành.** A/B/C đã nghiệm thu theo xác nhận chủ repo; [ALL01 / PR #31](<t2-integration.md>) chốt demo, UI/UX và hồi quy. Các bước/ảnh/số test bên dưới giữ theo thời điểm lịch sử; không phải checklist T2 còn chờ.

[Issue #5](https://github.com/Nanromii/team_16_no_1/issues/5) · A — Hoàng Lê Tuấn (`tuan-hoang-le`) · reviewer được phân công B — Vũ Thu Hằng (`Snowyn-856`). **Completed**: [PR #26](https://github.com/Nanromii/team_16_no_1/pull/26) trên nhánh `feat/t2-a02-login-logout` (xuất phát từ `main` tại `5d0b355` sau khi [PR #21](https://github.com/Nanromii/team_16_no_1/pull/21) xác nhận đủ bốn điều kiện của [T2-A01 #4](t2-a01-auth-session.md) và [T2-C01 #10](t2-c01-api-client.md)) đã được B review và merge vào `main` ngày **19/12/2026 (UTC+7)** tại `e1e7442`; Issue #5 đã **Closed**.

## Phạm vi triển khai và bàn giao cho A03

- Backend PHP (không sửa starter `api.php`, `db.php`, `common.php`, `announcement.php` hoặc schema):
  - [AuthModel](../../final-api/app/model/auth.php): thêm `findUserForLogin()`, `findActiveAdminForLogin()`, `updateUserLastLogin()` (dùng PDO prepared statements, không dùng `SELECT *`, giữ SQL session `time_zone = '+07:00'`).
  - [login.php](../../final-api/app/controller/login.php): `POST /app/controller/login.php` JSON `{ login, password }`, yêu cầu `X-CSRF-Token`, validate `login` (UTF-8, trim, ≥ 4 ký tự) và `password` (UTF-8, không trim, ≥ 6 ký tự), tra `users` trước `admins` không fallback khi sai mật khẩu user, kiểm tra `users.status` và `admins.actived_flag`, cập nhật `users.last_login`, gọi helper A01 để `session_regenerate_id(true)`, xóa role còn lại và đổi CSRF token; trả `200` với `data: { role, account }` (không trả `csrf_token`).
  - [logout.php](../../final-api/app/controller/logout.php): `POST /app/controller/logout.php` JSON `{}`, yêu cầu phiên đang hoạt động và `X-CSRF-Token`, gọi `auth_logout_session()` và trả `200` với `data: null`.
- Frontend Vue (dùng trực tiếp singleton [api.js](../../final-frontend/src/services/api.js) của C01, không lưu mật khẩu/token vào `localStorage`/`sessionStorage`):
  - [authSession.js](../../final-frontend/src/services/authSession.js): trạng thái phiên phản ứng dùng chung (`syncSession`, `loginWithCredentials`, `logoutCurrentSession`, `resolveHomeHash`), làm mới `GET session.php` ngay sau khi đăng nhập/đăng xuất thành công.
  - [LoginView.vue](../../final-frontend/src/views/LoginView.vue): một màn hình đăng nhập dùng chung cho Admin và User, hiển thị lỗi ngay trên từng trường, không retry mù hoặc lặp logout khi gặp `403`.
  - [RoleHomePlaceholderView.vue ở commit A02](https://github.com/Nanromii/team_16_no_1/blob/e1e74424b37a982bb89210839f9651d997ffe825/final-frontend/src/views/RoleHomePlaceholderView.vue) (bằng chứng lịch sử, A03 đã thay bằng Home thật) và [App.vue](../../final-frontend/src/App.vue): điểm điều hướng theo vai trò từ server (`#/login`, `#/admin`, `#/user`), bảo toàn các route quản trị đã merge (`#/classrooms` của B02, `#/device-types` của C02, `#/device-types/create` của C03) để A03 tiếp tục hoàn thiện header/menu/trang chủ đầy đủ.
- Không thuộc phạm vi T2-A02: header/menu/home đầy đủ của A03, quên/đặt lại mật khẩu, đăng ký/kích hoạt, quản lý user, hồ sơ cá nhân, dashboard hoặc thay đổi API client C01.

## Cách chạy kiểm thử cục bộ trên DB riêng

Dùng PHP **8.6.0** (`pdo_mysql`, `mbstring`, `fileinfo`), MariaDB local riêng (`final_course` đã nạp `schema.sql` → `seed.sql` → `verify.sql`) và Node **26.14.0** theo [thiết lập môi trường](../development-setup.md):

```powershell
# 1. Kiểm tra cú pháp PHP 8.6.0 (khớp CI)
$php = 'D:\duong-dan\php-8.6.0\php.exe'
$phpIni = 'D:\duong-dan\php-local.ini'
Get-ChildItem -LiteralPath 'final-api' -Filter '*.php' -Recurse -File | ForEach-Object { & $php -n -l $_.FullName }
& $php -n -l 'tests/auth_check.php'
& $php -n -l 'tests/login_logout_check.php'

# 2. Kiểm thử hồi quy A01 và kiểm thử nghiệp vụ A02 qua CLI (rollback sạch transaction)
$env:NO1_TEST_DSN = 'mysql:host=127.0.0.1;port=3306;dbname=final_course;charset=utf8mb4'
$env:NO1_TEST_USER = 'root'
& $php -c $phpIni tests/auth_check.php
& $php -c $phpIni tests/login_logout_check.php

# 3. Kiểm thử hồi quy client C01 và build frontend với Node 26.14.0
Set-Location final-frontend
node --test tests/api.test.js
npm run build
Set-Location ..
```

Tài khoản mẫu cục bộ theo [database/README.md](../../database/README.md#L96-L108):
- Admin hoạt động: `admin001` / mật khẩu seed trong `database/README.md`; admin không hoạt động: `admin_inactive`.
- User hoạt động: `user01@example.invalid`; user bị khóa (`status = 2`): `user19@example.invalid`; user chưa kích hoạt (`status = 0`): `user20@example.invalid`.

## Kết quả kiểm thử thực tế (ngày 19/12/2026, UTC+7)

| Hạng mục kiểm thử | Expected | Actual |
|---|---|---|
| PHP 8.6.0 lint (`final-api` + `tests`) | Không lỗi cú pháp | **14/14** tệp trong `final-api` + `tests/auth_check.php` + `tests/login_logout_check.php` đều `No syntax errors detected` |
| CLI hồi quy A01 ([auth_check.php](../../tests/auth_check.php)) | 46/46 đạt | **46/46 đạt** trên DB local `final_course` |
| CLI nghiệp vụ A02 ([login_logout_check.php](../../tests/login_logout_check.php)) | Validate 422, không trim mật khẩu, status 0/2, admin/user, trùng `users.email`/`admins.login_id` không fallback, `last_login`, đổi role, khóa DB, logout đạt | **54/54 đạt**; toàn bộ thay đổi DB thử nghiệm được `rollBack()` sạch |
| Frontend hồi quy C01 & Vite build | 26/26 test client đạt, build xanh bằng Node 26.14.0 | `node --test tests/api.test.js`: **26/26 pass**; `npm run build` thành công (`dist/assets/*`, `1.03s`), không đổi lockfile |
| Trình duyệt Vue → PHP → DB: validate & lỗi 403 (`http://127.0.0.1:5173/#/login`) | Lỗi hiện ngay trên từng trường, giữ giá trị đã nhập, không retry mù | Đạt cả 7 ca (rỗng, `<4`/`<6`, sai mật khẩu `403`, mật khẩu có khoảng trắng `403`, `user19` khóa `403`, `user20` chưa kích hoạt `403`, `admin_inactive` `403`); Network chỉ gửi 1 request/lần bấm |
| Trình duyệt Vue → PHP → DB: luồng Admin + C02 + đăng xuất | Đăng nhập `admin001` → `#/admin`, giữ `logged_in_at` khi F5, vào `#/device-types` tải dữ liệu thật, đăng xuất → `#/login` | Đạt: `login.php 200` → `session.php 200` → `#/admin` (`2026-12-19 19:01:53`, giữ nguyên sau F5); `#/device-types` gọi `device_types.php 200` tải đủ **21 loại thiết bị**; `logout.php 200` → `session.php 200` → `#/login` |
| Trình duyệt Vue → PHP → DB: luồng User & chặn sai quyền | Đăng nhập `user01@example.invalid` → `#/user`; gõ `#/admin`/`#/device-types` bị chặn về `#/user` | Đạt: vào `#/user` (`Giáo viên mẫu 01`, `user01@example.invalid`, `2026-12-19 19:06:44`), không hiện liên kết quản trị; gõ route quản trị tự đưa về `#/user` kèm thông báo từ chối quyền |
| Trình duyệt: bảo mật & lỗi kết nối | Không lưu mật khẩu/token trong storage; tắt backend hiện lỗi mạng, không retry lặp | Đạt: `Local Storage`/`Session Storage` không lưu bí mật; khi tắt PHP server, `login.php` thất bại **1 lần duy nhất** và hiện banner lỗi kết nối mạng |
| CI trên PR #26 | `PHP lint` + `Frontend build` xanh ở commit cuối | [`c86a94d` đạt cả hai check (Run #50488665006)](https://github.com/Nanromii/team_16_no_1/actions/runs/50488665006) |

## Ảnh bằng chứng giao diện (chỉ dùng tài khoản mẫu local, không lộ cookie/token/mật khẩu)

- **Phần 1 — Validate & lỗi đăng nhập:**
  - [Rỗng cả hai trường](t2-a02/01-login-empty-validation.png) · [Độ dài dưới ngưỡng 4/6 ký tự](t2-a02/02-login-min-length-validation.png) · [Sai mật khẩu (403)](t2-a02/03-login-wrong-password-403.png) · [Mật khẩu có khoảng trắng ngoài không bị trim (403)](t2-a02/04-login-password-not-trimmed-403.png)
  - [User bị khóa status=2 (403)](t2-a02/05-login-locked-user-403.png) · [User chưa kích hoạt status=0 (403)](t2-a02/06-login-unactivated-user-403.png) · [Admin không hoạt động (403)](t2-a02/07-login-inactive-admin-403.png)
- **Phần 2 — Luồng Admin, C02 và đăng xuất:**
  - [Trang chủ quản trị sau đăng nhập](t2-a02/08-admin-home-after-login.png) · [Giữ nguyên phiên và thời điểm đăng nhập sau F5](t2-a02/09-admin-home-after-reload.png) · [Tích hợp danh sách loại thiết bị C02](t2-a02/10-admin-device-types-c02-integration.png) · [Đăng xuất thành công quay về đăng nhập](t2-a02/11-logout-back-to-login.png)
- **Phần 3 & 4 — Luồng User, chặn sai quyền và lỗi kết nối:**
  - [Trang chủ người dùng sau đăng nhập](t2-a02/12-user-home-after-login.png) · [Chặn người dùng truy cập route quản trị](t2-a02/13-user-blocked-admin-route.png) · [Xử lý lỗi mất kết nối không retry mù](t2-a02/14-login-network-error-no-retry.png)

Không đưa mật khẩu thật, cookie/token thực hoặc đường dẫn máy cá nhân vào hồ sơ này.
