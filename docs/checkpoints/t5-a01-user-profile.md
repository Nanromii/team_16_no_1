# Hồ sơ kiểm chứng T5-A01 — BB No15: Hồ sơ cá nhân và đổi mật khẩu

- **Issue:** [T5-A01 · #59 — BB No15: Hồ sơ cá nhân và đổi mật khẩu](https://github.com/Nanromii/team_16_no_1/issues/59)
- **Milestone:** [T5 — 10/01/2027 (UTC+7)](https://github.com/Nanromii/team_16_no_1/milestone/3)
- **Nhánh:** `feat/t5-a01-user-profile` (tạo từ `main` `5251340`)
- **Người phụ trách:** A — Hoàng Lê Tuấn (`@tuan-hoang-le`)
- **Người review:** B — Vũ Thu Hằng (`@Snowyn-856`)
- **Completed:** PR77 merged main `1dfcb7f`, #59 Closed; CI final HEAD `f9bc2bc` và main [53094297130](https://github.com/Nanromii/team_16_no_1/actions/runs/53094297130) SUCCESS2/2; smoke exact-main **87 profile +207 unit/build84 PASS** theo [bằng chứng hậu merge No15](https://github.com/Nanromii/team_16_no_1/issues/59#issuecomment-8275446133). B góp ý qua PR comment, đã xử lý whitespace và xác nhận runtime; không có submitted review/APPROVED mới.

> Các mục có ngày/SHA cũ bên dưới giữ kết quả đúng lượt, không phải trạng thái mới. #69 đã bắt đầu sau xác minh gate; #61 hiện triển khai riêng trên [PR84](https://github.com/Nanromii/team_16_no_1/pull/84), [test/review/checklist batch](<t5-a02-inactive-user-cleanup.md>); #68 có hồ sơ riêng PR83. Không suy Completed từ gate đủ.

## 1. Phạm vi triển khai và giới hạn

### Đã triển khai trên nhánh `feat/t5-a01-user-profile`

| Thành phần | Tệp | Vai trò |
|---|---|---|
| Session & CSRF helpers | [auth.php](<../../final-api/app/common/auth.php>) | Bổ sung `auth_update_user_session_profile()` (đồng bộ `name`, `avatar` trong `$_SESSION['user']` mà **giữ nguyên `logged_in_at`**) và `auth_rotate_session_after_password_change()` (`session_regenerate_id(true)` + xoay CSRF token sau đổi mật khẩu, giữ user đang đăng nhập và giữ nguyên `logged_in_at`). |
| Model No15 | [profile.php](<../../final-api/app/model/profile.php>) | `ProfileModel` + `ProfileWriteException`: đọc projection hồ sơ `status = 1`, kiểm tra tham chiếu chéo `avatar` trên cả `users` và `classrooms`, cập nhật hồ sơ nguyên tử (`FOR UPDATE`, theo dõi trạng thái ghi `not_started` / `active` / `committed` / `rolled_back` / `unknown`, khóa `1205`/`1213` → `409`), đổi mật khẩu nguyên tử (`FOR UPDATE`, `password_verify()` tương thích `bcrypt` & `Argon2id`, băm mật khẩu mới bằng `PASSWORD_ARGON2ID` hỗ trợ đầy đủ 32 ký tự Unicode > 72 byte không cắt cụt). |
| Controller hồ sơ | [my_profile.php](<../../final-api/app/controller/my_profile.php>) | `GET`/`POST` multipart `/app/controller/my_profile.php`; chỉ Active User (`require_user`) + CSRF ở `POST`; chặn mọi query string (`422`), `413` JSON, `415` JSON, allowlist chặt `['name', 'introduction']` và `['avatar']` (chặn `email`, `id`, `status`, `password`, `reset_requested`); chuẩn hóa NFC + trim Unicode + CRLF→LF; upload avatar tùy chọn qua helper B01 `upload.php`; chỉ dọn ảnh mới khi rollback chắc chắn (`avatarCleanupSafe === true`) và chỉ dọn ảnh cũ 32-hex sau commit xác nhận + refcheck. |
| Controller đổi mật khẩu | [change_password.php](<../../final-api/app/controller/change_password.php>) | `POST` JSON `/app/controller/change_password.php` (`405` cho method khác); Active User + CSRF; chặn query string (`422`); allowlist chặt `['current_password', 'password', 'password_confirmation']`; **không trim** mật khẩu; thông báo lỗi tiếng Việt khớp đặc tả No15; xoay session ID + CSRF token sau commit; trả `200`, `data: null`, không trả mật khẩu/hash/token. |
| Validate frontend | [profileValidation.js](<../../final-frontend/src/utils/profileValidation.js>) | Chuẩn hóa text NFC/trim, đếm code-point Unicode, validate hồ sơ & đổi mật khẩu khớp 100% backend (gồm 32 ký tự Unicode > 72 byte và khoảng trắng đầu/cuối mật khẩu), dựng `FormData`. |
| State frontend | [profileState.js](<../../final-frontend/src/composables/profileState.js>) | `createProfileState()`: chống gửi lặp (single-flight), hủy response cũ bằng revision, khóa trạng thái không xác định (`profileUncertain` / `passwordUncertain`) khi lỗi mạng/`5xx` (không tự retry, xóa File/mật khẩu khỏi bộ nhớ), gọi `onSessionRefresh` (`syncSession()`) sau lưu hồ sơ và đổi mật khẩu để nhận CSRF mới và cập nhật Header tức thì, dọn toàn bộ dữ liệu nhạy cảm khi `403` hoặc `dispose()`. |
| Màn hình Hồ sơ | [UserProfileView.vue](<../../final-frontend/src/views/UserProfileView.vue>) | Giao diện tiếng Việt đồng bộ `ui.css` gồm 2 thẻ: `1. Thông tin tài khoản` (email chỉ đọc, tên hiển thị, giới thiệu, avatar hiện tại/preview) và `2. Đổi mật khẩu`; không dùng thuộc tính HTML `maxlength` UTF-16 để tránh cắt ký tự Unicode/emoji trước khi validate; hỗ trợ `aria-invalid`, `aria-describedby`, `role="alert"`, `role="status"`. |
| Tích hợp shell | [navigation.js](<../../final-frontend/src/utils/navigation.js>), [App.vue](<../../final-frontend/src/App.vue>) | Bật mục `Hồ sơ cá nhân` (`implemented: true`) cho User ở Header dropdown & Trang chủ User; gắn `UserProfileView` vào `#/user/profile` (thay `PlaceholderFeatureView`); giữ nguyên menu/quyền Admin. |
| Kiểm thử tự động | [user_profile_check.php](<../../tests/user_profile_check.php>), [user-profile.test.js](<../../final-frontend/tests/user-profile.test.js>), [navigation.test.js](<../../final-frontend/tests/navigation.test.js>) | Suite PHP CLI + HTTP loopback (`php -S`) + CGI JSON `413` (`php-cgi.exe`), kèm bộ unit test Node cho validation, state và navigation guard. |

### Ngoài phạm vi (không thay đổi)

- Không cho phép đổi `email` hoặc chỉnh sửa `status`, `reset_requested`, `id`.
- Không tạo hồ sơ Admin hay sửa quyền Admin.
- Snapshot phạm vi No15 ban đầu: không triển khai cron / nâng cao #61/#68 hoặc nghiệm thu #69 trong PR77. Trạng thái blocked tại thời điểm đó không còn hiện hành; xem banner đầu hồ sơ và checkpoint từng issue, không rewrite test No15 lịch sử.
- Không sửa `database/schema.sql`, `database/seed.sql`, `final-api/app/common/db.php`, `final-api/app/common/api.php`, lockfile hay workflow CI.

## 2. Quyết định kỹ thuật & chính sách đã chốt

1. **Chính sách phiên và CSRF sau khi đổi mật khẩu:**
   - Sau khi `ProfileModel::changePasswordAtomically()` commit thành công, server gọi `auth_rotate_session_after_password_change()` để đổi PHP session ID (`session_regenerate_id(true)`) và xoay CSRF token trong `$_SESSION`, **giữ người dùng ở trạng thái đăng nhập** và **giữ nguyên `logged_in_at`** (chỉ đổi mật khẩu không phải lần đăng nhập mới).
   - Ngay khi nhận `200`, frontend xóa sạch 3 trường mật khẩu trong bộ nhớ và gọi `syncSession()` (`GET /app/controller/session.php`) để đồng bộ CSRF token mới vào `api.js` mà không làm remount `UserProfileView` (`accountKey` giữ ổn định vì `logged_in_at` không đổi).
2. **Tương thích mật khẩu `bcrypt` và `Argon2id` (32 ký tự Unicode > 72 byte):**
   - `password_verify()` xác thực minh bạch cả hash `bcrypt` (`$2y$`) của seed hiện có lẫn hash `Argon2id` (`$argon2id$`).
   - Mật khẩu mới được băm bằng `PASSWORD_ARGON2ID` (đã xác nhận hỗ trợ trên PHP 8.6.0, thống nhất với `RegistrationModel` ở T4-ALL01/PR58), đảm bảo mật khẩu 32 ký tự tiếng Việt có dấu (> 72 byte UTF-8) không bị cắt cụt ở byte thứ 72.
3. **Hợp đồng write-outcome & dọn ảnh an toàn (T4-ALL01):**
   - Trước khi gọi `COMMIT`: mọi lỗi DB (`1205`/`1213` → `409` hoặc lỗi khác → `500`) có rollback xác nhận (`avatarCleanupSafe = true`) mới được xóa tệp avatar vừa tải lên.
   - Sau khi đã gọi `COMMIT` mà không có xác nhận: outcome chuyển vĩnh viễn sang `unknown` (`avatarCleanupSafe = false`), trả `500`, **không xóa tệp mới** để tránh mất dữ liệu nếu DB đã commit.
   - Chỉ xóa tệp avatar cũ khớp định dạng 32 ký tự hex sau khi commit xác nhận **và** không còn bản ghi nào trong `users` hoặc `classrooms` tham chiếu; ảnh mẫu `seed-*.png` luôn được bảo vệ.

## 3. Môi trường và lệnh kiểm thử cục bộ

**Từ audit 01/01/2027:** lệnh bên dưới thay hướng dẫn cũ mặc định DB làm việc. Suite No15 bắt buộc DSN + tên DB xác nhận + API copy cách ly, hash source khớp (trừ cấu hình DB), thư mục avatar không symlink/junction và `db()` của API copy phải trỏ cùng DB/server. Thiếu cấu hình/CGI phải fail, không silent skip HTTP. Không chạy trên dữ liệu cần giữ.

Dùng đúng bộ runtime đã chốt của nhóm (**PHP 8.6.0**, **Node 26.14.0**, **MariaDB/MySQL** đã nạp `database/schema.sql` + `database/seed.sql` và có bản sao ảnh mẫu `seed-*.png` trong `final-api/web/*`). Thay `D:\duong-dan\...` bằng đường dẫn runtime trên máy kiểm thử (không đưa đường dẫn cá nhân hay mật khẩu vào Git):

```powershell
$php = 'D:\duong-dan\php-8.6.0\php.exe'
$phpIni = 'D:\duong-dan\php-local.ini'
$env:PATH = 'D:\duong-dan\node-v26.14.0-win-x64;' + $env:PATH

# 1. PHP 8.6.0 lint toàn bộ final-api + tests/user_profile_check.php
Get-ChildItem -LiteralPath 'final-api' -Filter '*.php' -Recurse -File | ForEach-Object { & $php -n -l $_.FullName }
& $php -n -l 'tests/user_profile_check.php'

# 2. Dựng MariaDB instance/DB disposable MỚI, nạp schema/seed, không dùng DB làm việc.
# Copy API (không junction/symlink); CHỈ sửa db.php trong copy trỏ cùng DSN dưới đây.
# Cài database/fixtures vào web tương ứng trong copy, session.save_path riêng trong phpIni.
$apiCopy = Join-Path $env:TEMP ('no1-api-t5-a01-' + [guid]::NewGuid().ToString('N').Substring(0, 8))
Copy-Item -LiteralPath 'final-api' -Destination $apiCopy -Recurse
$env:NO1_TEST_DSN = 'mysql:host=127.0.0.1;port=3377;dbname=no1_t5_a01_audit;charset=utf8mb4'
$env:NO1_TEST_EXPECT_DATABASE = 'no1_t5_a01_audit'
$env:NO1_TEST_API_ROOT = $apiCopy
$env:NO1_TEST_USER = 'root'
# Sau khi cấu hình db.php trong API COPY (không sửa db.php repo):
& $php -c $phpIni tests/user_profile_check.php
if ($LASTEXITCODE -ne 0) { throw 'Profile suite failed' }

# 3. Hồi quy tuần tự trên cùng DB/API disposable; không SMTP live.
foreach ($suite in @('auth_check', 'login_logout_check', 'user_management_reset_check', 'register_activate_check', 'upload_check')) {
    & $php -c $phpIni "tests/$suite.php"
    if ($LASTEXITCODE -ne 0) { throw "Failed $suite" }
}
# Xác nhận fixture đã dọn, dừng server và dọn đúng đường dẫn copy sau khi hoàn tất.

# 4. Unit test frontend + production build (khớp CI)
node --test final-frontend/tests/*.test.js
npm --prefix final-frontend run build
```

## 4. Bảng kiểm chứng Dự kiến / Thực tế

| Hạng mục kiểm chứng | Nguồn / loại kiểm thử | Kết quả dự kiến | Kết quả thực tế |
|---|---|---|---|
| PHP 8.6.0 lint (`final-api/**/*.php` + `tests/user_profile_check.php`) | CLI tĩnh (khớp CI `PHP lint`) | `0` lỗi cú pháp trên toàn bộ tệp PHP | **ĐẠT (30/12/2026)** — `43/43` tệp `final-api/**/*.php` + `tests/user_profile_check.php` (`0` lỗi cú pháp) |
| Bộ kiểm thử tự động `tests/user_profile_check.php` (guest/Admin/locked-user `403`, sai method `405`, thiếu/sai CSRF `403`, JSON trên multipart `415`, query `?id=1` & mass assignment `422`, CGI JSON `413`, cập nhật hồ sơ + giữ `logged_in_at`, no-op `200`, bảo vệ `seed-*.png`/ảnh dùng chung, lock `409` vs `COMMIT` unknown `500`, `bcrypt` → `Argon2id` 32 ký tự Unicode > 72 byte, xoay `PHPSESSID` + CSRF, mật khẩu cũ bị từ chối & mới đăng nhập được, dọn DB/tệp sạch) | PHP 8.6.0 CLI + HTTP loopback `php -S` + `php-cgi.exe` + PDO fault injection có nhãn | Tất cả assertion đạt, DB/tệp trở về trạng thái ban đầu | **ĐẠT (30/12/2026)** — **75/75 PASS** (gồm PHP-CGI JSON `413`, 2-PDO lock `409`, `COMMIT` unknown `500` giữ ảnh mới, `Argon2id` 32 ký tự Unicode 94 byte, xoay `PHPSESSID`/CSRF, dọn DB/tệp về nguyên trạng) |
| Hồi quy backend Auth/Login (`auth_check.php`, `login_logout_check.php`) | PHP 8.6.0 CLI + DB local | Toàn bộ pass, không ảnh hưởng Auth/Session/Login | **ĐẠT (30/12/2026)** — `auth_check.php` **46/46 PASS**, `login_logout_check.php` **54/54 PASS** |
| Hồi quy backend A02/A03 (`user_management_reset_check.php`, `register_activate_check.php` với `NO1_TEST_API_ROOT` cách ly) | PHP 8.6.0 CLI + HTTP loopback cách ly | Toàn bộ pass, không ảnh hưởng A02/A03 | **Audit 01/01/2027 PASS: 101/101 A02 + 92/92 A03**, DB/API/session riêng; không SMTP thật |
| Unit test frontend (`node --test final-frontend/tests/*.test.js`, gồm `user-profile.test.js` & `navigation.test.js`) | Node 26.14.0 (`node:test`) | Toàn bộ pass, gồm kiểm tra FE/BE parity 32 ký tự Unicode, single-flight, unknown lock không retry, `403` xóa dữ liệu nhạy cảm, route guard `#/user/profile` | **ĐẠT (30/12/2026)** — **178/178 PASS** (`0 fail`, `0 skipped`, `2960.67ms`) |
| Production build (`npm --prefix final-frontend run build`) | Node 26.14.0 + Vite (khớp CI `Frontend build`) | Build thành công không lỗi/cảnh báo vỡ bundle | **ĐẠT (30/12/2026)** — `vite v8.4.1`, **84 modules transformed**, `built in 1.93s` |
| Demo trình duyệt thật Vue (`127.0.0.1:5173`) → PHP (`127.0.0.1:8000`) → DB (desktop + mobile + điều hướng bàn phím, cập nhật hồ sơ & Header đồng bộ tức thì giữ nguyên `logged_in_at`, F5 giữ dữ liệu mới, đổi mật khẩu + 32 ký tự Unicode, đăng xuất → mật khẩu cũ thất bại → mật khẩu mới thành công, Admin/guest bị chặn `#/user/profile`, khôi phục dữ liệu demo) | Trình duyệt thật end-to-end | Tất cả kịch bản đạt, ảnh minh chứng không lộ bí mật/đường dẫn cá nhân | **ĐẠT (30/12/2026)** — Đã kiểm chứng đầy đủ 4 phần với tài khoản thử nghiệm tạm `demo.no15@example.invalid` (10 ảnh sạch tại [t5-a01/](<t5-a01/>), không lộ bí mật/email thật; đã hướng dẫn dọn user & ảnh tạm sau demo) |
| CI GitHub (`PHP lint`, `Frontend build`) trên HEAD PR & sau merge `main` | GitHub Actions | `2/2` xanh trên HEAD PR cuối và sau merge `main` | PR77 đã mở; [HEAD cũ aff84f1 CI 2/2 SUCCESS](https://github.com/Nanromii/team_16_no_1/actions/runs/52880494444). HEAD audit mới phải xác minh riêng sau push; chưa merge/main smoke |

## 5. Bằng chứng ảnh demo trình duyệt thật (30/12/2026)

Toàn bộ ảnh chụp sử dụng tài khoản thử nghiệm giả (`demo.no15@example.invalid`), đã kiểm tra không chứa bí mật, mật khẩu dạng văn bản thuần, email cá nhân hay đường dẫn máy cá nhân:

| STT | Tệp minh chứng | Kịch bản xác minh |
|---|---|---|
| 1 | [01-user-home-profile-menu.png](<t5-a01/01-user-home-profile-menu.png>) | Trang chủ User & dropdown Header hiển thị `Đăng nhập lúc: 2026-12-30 22:08` và mục `Hồ sơ cá nhân` (`Đã sẵn sàng (T5 — No15)`). |
| 2 | [02-profile-loaded.png](<t5-a01/02-profile-loaded.png>) | Mở `#/user/profile` (`GET my_profile.php 200`): hiển thị email chỉ đọc, tên hiển thị, avatar hiện tại, tự giới thiệu và thẻ Đổi mật khẩu. |
| 3 | [03-profile-validation-empty-name.png](<t5-a01/03-profile-validation-empty-name.png>) | Validate client khi xóa trống `Tên hiển thị`: báo `Hãy nhập tên hiển thị.` ngay dưới trường, không gửi request thừa. |
| 4 | [04-profile-updated-header-sync.png](<t5-a01/04-profile-updated-header-sync.png>) | `POST my_profile.php 200` → `GET session.php 200`: hiện `Đã cập nhật hồ sơ.`, tên & avatar `GV2` đồng bộ tức thì trên Header mà **giữ nguyên** `Đăng nhập lúc: 2026-12-30 22:08`. |
| 5 | [05-profile-after-reload-f5.png](<t5-a01/05-profile-after-reload-f5.png>) | Tải lại trang bằng `F5` (`GET session.php 200`, `GET my_profile.php 200`): giữ nguyên tên, avatar `GV2` và tự giới thiệu nhiều dòng đã lưu trong DB. |
| 6 | [06-password-wrong-current-422.png](<t5-a01/06-password-wrong-current-422.png>) | `POST change_password.php 422`: nhập sai mật khẩu hiện tại trả `Mật khẩu hiện tại không đúng.` đúng dưới trường. |
| 7 | [07-password-confirmation-mismatch.png](<t5-a01/07-password-confirmation-mismatch.png>) | Kiểm tra nhập lại mật khẩu không khớp: hiển thị `Mật khẩu nhập lại không khớp.`. |
| 8 | [08-password-changed-session-sync.png](<t5-a01/08-password-changed-session-sync.png>) | `POST change_password.php 200` → `GET session.php 200`: hiện `Đã đổi mật khẩu.`, 3 ô mật khẩu tự xóa trắng, giữ phiên User và đồng bộ CSRF mới. |
| 9 | [09-relogin-new-password-success.png](<t5-a01/09-relogin-new-password-success.png>) | Chuỗi Network `logout.php 200` → mật khẩu cũ / sai ký tự thứ 32 `login.php 403` → mật khẩu mới 32 ký tự Unicode `login.php 200` → vào lại Trang chủ User. |
| 10 | [10-profile-mobile-responsive.png](<t5-a01/10-profile-mobile-responsive.png>) | Giao diện `#/user/profile` trên màn hình di động (`360×800`): bố cục 1 cột gọn gàng, không tràn ngang. |

## 6. Checklist bàn giao Issue #59

- [x] `GET/POST /app/controller/my_profile.php` và `POST /app/controller/change_password.php` vượt qua bộ kiểm thử `tests/user_profile_check.php` (`75/75`), PHP lint (`43/43` + test) và hồi quy Auth/Login (`46/46`, `54/54`).
- [x] `UserProfileView.vue`, `profileValidation.js`, `profileState.js`, `navigation.js`, `App.vue` vượt qua toàn bộ unit test Node (`178/178`) và `vite build` (`84 modules`).
- [x] Demo thực tế Vue → PHP → DB trên desktop, mobile và bàn phím hoàn tất, có 10 ảnh minh chứng sạch trong `docs/checkpoints/t5-a01/`.
- [x] Đã rà soát vệ sinh Git: không lọt bí mật, email/mật khẩu thật, tệp upload tạm hay đường dẫn máy cá nhân vào Git.
- [x] PR77 từ đúng nhánh có `Closes #59`; B đã nhận xét qua PR comment, không giả submitted review/APPROVED. Whitespace được sửa bằng LF chỉ ở phần PHP mới, giữ phần starter cũ.
- [x] Bổ sung code/test/docs cho race/unknown/session-sync, NFC và isolation; kết quả mới dưới mục7, không dùng số test lịch sử làm rerun.
- [x] Required CI final HEAD `f9bc2bc` SUCCESS2/2, run53091620815.
- [x] PR77 merged main `1dfcb7f`, CI main53094297130 SUCCESS; smoke87profile/207unit/build84 và #59 Closed theo nguồn hậu merge.

## 7. Audit bổ sung 01/01/2027 (UTC+7) — PR77

**Source trước audit:** `aff84f15760f16527a4e418cd44f4da01e1c377b`; phần bổ sung thuộc commit `fix(profile): harden session-safe updates and complete T5-A01 audit` trên cùng PR77. Các số mục4–6 ngày30/12 giữ là bằng chứng lịch sử, không cộng thành số test mới.

### Phát hiện và xử lý

1. Hai form chỉ khóa từng POST riêng nên có thể đua session/CSRF rotation. Nay khóa chéo cả hai form và profile GET đến hết POST **và** session refresh; test cả thứ tự profile→password/password→profile và response muộn/unmount.
2. GET profile từng xóa `passwordUncertain`, dù không xác minh mật khẩu/CSRF đã xoay. Nay GET chỉ đối soát profile; password unknown phải full reload/đăng nhập lại, không replay. Session sync thất bại/guest/admin/sai shape fail-closed, dọn password/File/preview và khóa cả hai writer đến reload. Password success sai `data:null` cũng vào unknown.
3. NFC backend không còn silently bỏ qua khi thiếu intl; fail `500` trước write. FE/BE có case 50 ký tự tổ hợp `A + U+0301` → 50 `Á`.
4. Suite cũ mặc định DB làm việc và bỏ qua HTTP nếu tên DB khác `final_course`; đã thay bằng guard DSN/tên DB/API-copy/source hash/DB identity/upload isolation rõ ràng, CGI bắt buộc. Test rollback cũ khóa trước saver nên chưa chứng minh dọn ảnh **đã lưu**; nay có fault injection sau save/trước COMMIT, kiểm DB và file thật.
5. Bổ sung test classroom-only shared-avatar, lỗi lưu tệp, COMMIT đã ghi nhưng mất ACK (hồ sơ và mật khẩu), cleanup/unlink sau commit lỗi vẫn `200`. Test unknown có nhãn injection; không tự nhận crash máy/DB+filesystem atomic.
6. Đồng bộ README, PROGRESS, DB guide, setup, API contract/client, auth, upload, Header, handoff và banner checkpoint T4. Giữ lịch sử/nguồn yêu cầu và các ô tổng T5 chưa tick. B feedback là PR comment, `reviews=[]`, không GitHub APPROVED.

### Matrix chạy mới và chạy lại sau đồng bộ main `bd66fb1`

Môi trường **PHP8.6.0 / Node26.14.0 / Vue3.5.47 / MariaDB10.4.32**. DB mới `no1_t5_a01_audit` trên instance loopback riêng port3377, không3306; API/session/upload copy riêng và schema/seed chỉ nạp vào DB disposable. Không gửi SMTP, không sửa config/runtime/CI toàn máy.

| Phạm vi | Expected | Actual mới |
|---|---|---|
| PHP lint toàn bộ API + tests | 0 lỗi | **76/76 PASS** |
| No15 CLI/HTTP/PDO + PHP-CGI413 | đủ nhánh, không skip HTTP/CGI, cleanup | **87/87 PASS** |
| Auth / Login / Upload | không hồi quy shared helpers | **46/46 + 54/54 + 48/48 PASS** |
| A02 quản lý user/reset / A03 đăng ký/kích hoạt | HTTP/DB isolated, không SMTP live | **101/101 + 92/92 PASS** |
| Node unit / production build | đúng runtime pin, không skip | Trước sync **187/187 PASS**; sau sync main/PR79 **207/207 PASS**, build **84 modules** |
| [Browser suite No15](<../../final-frontend/tests/user-profile.browser.mjs>) Vue→PHP→DB | own email, validate/accessibility/Tab, upload/File cleanup, Header/login-time/F5, mobile360, wrong current, Unicode32, cross-form disable, rotated CSRF next-write, unknown/no-replay, logout-draft | Trước sync **22/22 PASS**; sau sync và bổ sung kiểm native FileList **23/23 PASS**, Chromium cache local, không pageerror. Lost-response test gọi PHP thật commit rồi fault-inject abort response; không gọi là mạng rớt tự nhiên |
| Guard thiếu isolation config | fail trước ghi | **PASS** |

Browser fixture do người chạy sở hữu, riêng tài khoản `@example.invalid`; suite không in cookie/token/password/payload. Provision trên DB disposable, đặt `NO1_PROFILE_FIXTURE` JSON `{email,password}` trong environment, `NO1_PLAYWRIGHT_MODULE` tới Playwright có sẵn, `NO1_CHROME_PATH` tới Chromium cache tương thích; chạy `node final-frontend/tests/user-profile.browser.mjs` khi API copy port8000 và Vue port5173 cùng127.0.0.1. Không thêm dependency/lockfile. Sau chạy phải dọn user/avatar fixture và dừng server/DB thử. 10 ảnh mục5 là ảnh lịch sử30/12; audit mới dùng assertion trình duyệt tái lập, không sửa ảnh để giả evidence mới.

### Snapshot trước merge — gate lúc audit01/01

PR77 chưa merge; issue59 OPEN. Không tự giả review mới hoặc tick Completed. Đã đồng bộ main `bd66fb1` (PR79/T5-B02), giải quyết conflict docs giữ cả hai phạm vi; API contract B02 mục17, No15 mục18. Đã chạy lại sau sync: PHP lint76, No15 87, Auth46, Login54, Upload48, A02 101, A03 92, Node207, build84 và browser23 PASS. Watch reactive File state xóa cả native FileList khi auth lost/unknown/session-sync lỗi, không chỉ sau submit hồ sơ. Kết quả cuối và exact SHA/CI ghi trong comment PR/issue sau push. CI runtime pin trong workflow hiện có: PHP8.6.0/Node26.14.0, không đổi workflow. CI HEAD cũ không thay CI HEAD mới; merge/smoke main/Closed thuộc bước nghiệm thu sau, ngoài yêu cầu push PR lần này.
