# Checkpoint T4-A03 — Đăng ký và kích hoạt tài khoản (#34)

> **Cập nhật hiện hành T4:** PR56 đã merged main02ba1db / #41 Closed, CI main xanh, postmerge HTTP2641/browser49 PASS. [Chốt T4 và phạm vi sửa docs](<project-completion.md>). Các phần mang ngày/SHA cũ bên dưới là lịch sử, không phải việc T4 còn chờ. **Cập nhật T5-C01 — 28/12:** Tổng quan Admin đã triển khai/test trên [PR #70](https://github.com/Nanromii/team_16_no_1/pull/70), A đã review COMMENTED; bổ sung phòng thủ response và cấu hình test theo góp ý, chờ CI HEAD mới/merge/smoke/Closed. [Hồ sơ T5-C01](<t5-c01-admin-overview.md>); No15/profile và NC chưa triển khai. Không dùng kết quả T2/T4 bên dưới làm test mới T5.

- **Issue:** [T4-A03 — #34](https://github.com/Nanromii/team_16_no_1/issues/34)
- **Branch:** `feat/t4-a03-register-activate` *(đã đồng bộ mới nhất với `main` `fdcdb67` sau khi T4-A02 `#49` và T4-B02 `#50` merge)*
- **Người phụ trách:** A — Hoàng Lê Tuấn (`@tuan-hoang-le`)
- **Người review:** B — Vũ Thu Hằng (`@Snowyn-856`)
- **Trạng thái hiện hành 26/12:** PR [#53](https://github.com/Nanromii/team_16_no_1/pull/53) đã merged tại `2787c40`, #34 Closed; câu In Progress/chờ push/review/merge của ngày23/12 là lịch sử. Các sửa lỗi ALL01 đã main qua PR56/02ba1db, #41 Closed; không nhận T5 đã làm.

## 1. Phạm vi triển khai

- **Backend PHP 8.6.0 (PDO Model–Controller, `auth_prepare_db(db())`, không `SELECT *`, tái sử dụng `upload.php` & `mail.php`):**
  - [final-api/app/model/registration.php](<../../final-api/app/model/registration.php>): `RegistrationModel` kiểm tra email chỉ đọc cho `step=validate`, tạo tài khoản `status = 0` + token 64 hex ngẫu nhiên + hạn 24h trong transaction `FOR UPDATE` (thay thế nguyên tử bản ghi `status = 0` quá 24h mà không xóa user vừa kích hoạt, bắt PDO `1062` → `422`), rollback khi gửi email thất bại (`502`), và kích hoạt một lần `activateByToken()` (`200` / `400` / `410`).
  - [final-api/app/controller/register.php](<../../final-api/app/controller/register.php>): `POST` multipart `step=validate|create` (Public + CSRF + kiểm tra `413`/`415`/`422`), không trim mật khẩu, avatar tùy chọn qua B01 `upload.php`, gửi email kích hoạt thật qua T4-A01 `mail_send_activation_email()`, dọn tệp avatar mới nếu lỗi và dọn avatar cũ sau commit (bảo vệ ảnh seed/dùng chung).
  - [final-api/app/controller/activate.php](<../../final-api/app/controller/activate.php>): `GET ?token=...` (ngoại lệ GET đổi trạng thái theo `api-contract.md`), trả `200 { "activated": true }`, `400` khi thiếu/sai/đã dùng, `410` khi hết hạn 24h.
- **Frontend Vue 3.5.47 (đồng bộ `ui.css` & `device-type-form.css`, không thêm dependency):**
  - [final-frontend/src/views/RegisterView.vue](<../../final-frontend/src/views/RegisterView.vue>) & [registerState.js](<../../final-frontend/src/composables/registerState.js>): biểu mẫu 3 bước `Nhập thông tin → Xác nhận thông tin → Hoàn tất`, che mật khẩu ở xác nhận, nút `Sửa lại` giữ nguyên input và `File` avatar, chống submit lặp, không tự retry request ghi, xóa mật khẩu khỏi bộ nhớ khi xong/rời trang.
  - [final-frontend/src/views/ActivateView.vue](<../../final-frontend/src/views/ActivateView.vue>) & [activateState.js](<../../final-frontend/src/composables/activateState.js>): đọc token từ `#/activate?token=...`, gọi `GET activate.php`, hủy phản hồi cũ khi đổi token hoặc rời trang, hiển thị trạng thái thành công / hết hạn (`Đăng ký lại`) / không hợp lệ (`Đăng nhập` / `Đăng ký`) / lỗi (`409` hoặc mạng).
  - [final-frontend/src/utils/registerValidation.js](<../../final-frontend/src/utils/registerValidation.js>) (đồng nhất quy tắc email, khoảng trắng Unicode, chuẩn hóa `\r\n`→`\n` và ký tự điều khiển với backend), cập nhật [navigation.js](<../../final-frontend/src/utils/navigation.js>) (User đã đăng nhập vào `#/register` chuyển về `#/user/profile`), [App.vue](<../../final-frontend/src/App.vue>) và [LoginView.vue](<../../final-frontend/src/views/LoginView.vue>).
- **Kiểm thử tự động:**
  - [tests/register_activate_check.php](<../../tests/register_activate_check.php>)
  - [final-frontend/tests/navigation.test.js](<../../final-frontend/tests/navigation.test.js>) & [final-frontend/tests/register-activate.test.js](<../../final-frontend/tests/register-activate.test.js>)

**Ngoài phạm vi:** Không triển khai No15 hồ sơ cá nhân (T5), cron xóa user quá hạn (NC), gửi lại link kích hoạt, dashboard T5 hay mang mã chưa merge của T4-A02 vào nhánh này.

## Rà soát tích hợp T4 — 26/12/2026 (UTC+7)

- Sửa lỗi `COMMIT` mất acknowledgement: chỉ dọn avatar mới nếu rollback transaction còn mở đã được xác nhận thành công. Nếu COMMIT thực tế đã lưu nhưng mất phản hồi, giữ avatar để không làm hỏng tài khoản đã commit, trả `500` hướng dẫn kiểm tra email/đối soát; không tuyên bố link chắc chắn vô hiệu/đăng ký lại ngay. Log nhánh commit chỉ outcome an toàn.
- Bổ sung regression commit-thật-rồi-ném-lỗi: row còn tồn tại và avatar vẫn còn. Giữ test lỗi trước commit rollback sạch row/file.
- Thay kiểm chứng biên giả `SELECT NOW() >= NOW()` bằng test gọi **controller/model thật** khi `token_expired = NOW()` trên clock SQL session cố định, trả `200`.
- Sửa validation email frontend: kiểm local-part ASCII dot-atom/quoted, không cho `a(b)@example.com` hoặc local Unicode lọt frontend rồi backend từ chối; không chặn sai TLD 1 ký tự hay address literal hợp lệ theo `FILTER_VALIDATE_EMAIL`.
- Suite bắt buộc DSN/tên DB kỳ vọng/API copy ngoài source; không mặc định DB3306 hoặc silently skip HTTP. PHP **8.6.0**, MariaDB **10.4.32** DB/API disposable: **90/90 PASS** (HTTP + CGI JSON413 thực, concurrency 2 PDO connections, rollback và cleanup); Node **26.14.0** account/navigation suites: **30/30 PASS**. Không gửi email ngoài; Gmail và browser ngày 23/12 bên dưới giữ nguyên là lịch sử.
- Follow-up ALL01: state đăng ký kiểm đúng `200/valid=true` ở validate và `201/email khớp/status=0` ở create. Lỗi mạng/response/5xx ở create khóa gửi lại và Sửa lại, xóa password/File/preview, yêu cầu kiểm email/đối soát thay vì báo thành công giả. Không có GET công khai dò email. Bỏ native maxlength đếm UTF-16 ở password/name/introduction; luật Unicode hiện hành vẫn được kiểm ở state/server. Toàn frontend sau follow-up **153/153 PASS**, build **79 modules PASS**.
- Kết quả test cũ không tự chứng minh CI/merge; hiện sửa ALL01 đã mainPR56/#41 Closed theo bằng chứng ở đầu tài liệu. Các số kiểm thử ở phần ngày23/12 bên dưới là lịch sử, không phải chạy lại ngày26/12.

## 2. Lệnh kiểm chứng cục bộ

```powershell
$php = 'D:\duong-dan\php-8.6.0\php.exe'
$phpIni = 'D:\duong-dan\php-local.ini'

# 1. PHP 8.6.0 lint (khớp CI)
Get-ChildItem -LiteralPath 'final-api' -Filter '*.php' -Recurse -File | ForEach-Object { & $php -n -l $_.FullName }
& $php -n -l 'tests/register_activate_check.php'

# 2. Kiểm thử tự động backend T4-A03 và hồi quy T2/T4-A01 trên DB local riêng
$env:NO1_TEST_DSN = 'mysql:host=127.0.0.1;port=PORT_DISPOSABLE;dbname=ten_db_disposable;charset=utf8mb4'
$env:NO1_TEST_USER = 'root'
# Bắt buộc DB disposable đã tạo riêng; thay DSN ở trên, không dùng DB làm việc.
$env:NO1_TEST_EXPECT_DATABASE = 'ten_db_disposable'
$env:NO1_TEST_API_ROOT = 'D:\duong-dan\api-copy-disposable' # cấu hình copy phải trỏ cùng DB; không trỏ API source
& $php -c $phpIni tests/register_activate_check.php
& $php -c $phpIni tests/auth_check.php
& $php -c $phpIni tests/login_logout_check.php
& $php -c $phpIni tests/mail_check.php

# 3. Unit test frontend và build với Node 26.14.0
Set-Location final-frontend
node --test tests/api.test.js tests/classroom-state.test.js tests/device-history-state.test.js tests/loan-state.test.js tests/navigation.test.js tests/user-management-state.test.js tests/register-activate.test.js
npm run build
```

## 3. Ghi chú thiết kế & xử lý review PR #53 (23/12/2026)

1. **Email kích hoạt gửi thành công nhưng DB `commit()` thất bại (`final-api/app/model/registration.php`, `register.php`):**
   - Giữ đúng hợp đồng gửi email kích hoạt trước `commit()` để nhánh lỗi phổ biến nhất (SMTP/timeout) rollback sạch tài khoản và xóa tệp avatar mới (`502`, không thêm bảng outbox/queue ngoài schema).
   - Bổ sung `commitAfterMailDelivery()`: nếu `commit()` thất bại sau khi email đã gửi thành công, hệ thống rollback an toàn (không giữ bản ghi hỏng, email vẫn đăng ký lại được), tự động xóa tệp avatar mới (không để file mồ côi), ghi log vận hành không lộ mật khẩu/token (`[no1-register] post_mail_commit_failed`) và trả HTTP `500` thông báo rõ liên kết vừa gửi sẽ không dùng được và hướng dẫn người dùng đăng ký lại.
2. **Đồng nhất validation FE/BE & dữ liệu biên (`register.php`, `registerValidation.js`):**
   - Chuẩn hóa xuống dòng `\r\n`/`\r` → `\n` ở cả frontend và backend cho trường `introduction` để giới hạn 1000 ký tự luôn khớp khi gửi `multipart/form-data`; bổ sung kiểm tra ký tự điều khiển `\r\n\0` cho `password`/`name` và kiểm tra dấu chấm liên tiếp/biên tên miền email trên frontend để khớp chặt `FILTER_VALIDATE_EMAIL`.
3. **Tách composable kiểm thử cho luồng 3 bước & kích hoạt (`registerState.js`, `activateState.js`):**
   - Tách logic state ra khỏi `RegisterView.vue` và `ActivateView.vue` theo đúng mẫu chung của repo, cho phép kiểm thử tự động trực tiếp submit lặp (double-click), quay lại `Sửa lại` giữ `File`, lỗi `422` quay về Bước 1, lỗi mạng không auto-retry, hủy phản hồi cũ khi đổi token hoặc rời trang.
4. **Mở rộng bộ kiểm thử concurrency, rollback, boundary & HTTP thực tế (`tests/register_activate_check.php`):**
   - Kiểm chứng 2 kết nối DB thật cho: (a) hai đăng ký đồng thời cùng email (`409`/`422`, 0 mail trùng, 1 bản ghi duy nhất), (b) đăng ký lại tài khoản quá hạn đồng thời kích hoạt token cũ, (c) hai kích hoạt đồng thời cùng token (`409` → `200` → `400`).
   - Kiểm chứng rollback khi `INSERT` lỗi sau khi lưu avatar, lỗi mail khi thay thế bản ghi quá hạn (khôi phục bản ghi cũ + ảnh cũ), lỗi `commit()` sau gửi mail (`500` + xóa ảnh mới), bảo vệ ảnh seed/ảnh dùng chung và ngoại lệ cleanup ảnh cũ sau commit.
   - Kiểm chứng đầy đủ biên dữ liệu (`status=0/1/2`, email 100/101, password 7/8/32/33 + khoảng trắng đầu/cuối, name 1/50/51, intro 1000/1001 + Unicode/CRLF, avatar đúng 2 MiB / vượt 2 MiB / MIME mismatch, token trước/đúng/sau 24h) và kiểm thử HTTP loopback thật (`405`/`403` CSRF/`415`/`413`/`422`/`200`/`400`/`410`, JSON envelope, không lộ mật khẩu/token) kèm đối chiếu số dòng `users` sạch sau khi chạy.

## 4. Bảng kết quả kiểm chứng thực tế (kèm đối chiếu sau sửa review PR #53)

| Hạng mục kiểm thử | Lệnh / Cách kiểm tra | Kết quả | Bằng chứng (đã che bí mật) |
|---|---|---|---|
| PHP 8.6.0 lint toàn bộ `final-api/**/*.php` + `tests/register_activate_check.php` | `php -n -l` | **ĐẠT (37/37 tệp)** | `No syntax errors detected` trên toàn bộ 36 tệp trong `final-api` (sau khi đồng bộ `main` `fdcdb67`) và `tests/register_activate_check.php`. |
| Kiểm thử tự động backend T4-A03 (`tests/register_activate_check.php`) | PHP 8.6.0 CLI + `php-cgi.exe` trên DB local (kèm 2 kết nối concurrency & HTTP loopback thật) | **ĐẠT (87/87 ca)** | `Hoàn tất xác minh 87 kiểm tra tự động cho T4-A03 (Đăng ký, Kích hoạt, Concurrency & HTTP thực tế).` Bao phủ: concurrency 2 kết nối DB (register/register cùng email → 1 bản ghi + `409`/`422` + 0 mail trùng; thay thế quá hạn đồng thời kích hoạt token cũ; activate/activate cùng token → `409` → `200` → `400`), rollback đầy đủ (lỗi mail `502` xóa ảnh mới, lỗi `commit()` sau gửi mail `500` rollback DB + xóa ảnh mới không lộ bí mật, lỗi `INSERT` sau lưu ảnh xóa ảnh mới, lỗi mail khi thay thế quá hạn khôi phục bản ghi + ảnh cũ, bảo vệ ảnh seed/dùng chung, ngoại lệ cleanup sau commit), biên dữ liệu (`status=0/1/2`, email 100/101, password 7/8/32/33 + khoảng trắng không trim, name 1/50/51, intro 1000/1001 + Unicode/CRLF, avatar `.txt`/MIME mismatch/2 MiB/`2 MiB + 1`, token trước/đúng/sau 24h), kiểm thử HTTP loopback thật (`405`, `403` thiếu/sai CSRF, `415` JSON, `422` trường thừa, `413` trên built-in + **JSON envelope HTTP 413 thật qua `php-cgi.exe`**, `200` validate, `activate.php 405/400/422/200/400/410`, không lộ mật khẩu/token) và đối chiếu bảng `users` + tệp tạm sạch về trạng thái ban đầu. |
| Hồi quy T2/T4-A01/T4-A02 (`auth_check.php`, `login_logout_check.php`, `mail_check.php`, `user_management_reset_check.php`) | PHP 8.6.0 CLI trên DB local | **ĐẠT (266/266 ca)** | `auth_check.php`: `46/46`; `login_logout_check.php`: `54/54`; `mail_check.php`: `67/67`; `user_management_reset_check.php`: `99/99`. |
| Unit test frontend + `vite build` (`Node 26.14.0`) | `node --test` + `npm run build` | **ĐẠT (93/93 test + build xanh)** | Toàn bộ 7 bộ test (`api`, `classroom-state`, `device-history-state`, `loan-state`, `navigation`, `user-management-state`, `register-activate`): `93 pass, 0 fail` (gồm biên validation, 3 bước + `Sửa lại` giữ `File` + xóa mật khẩu khi xong, double-click, `422` về Bước 1, mất mạng không auto-retry, token trùng/tham số thừa, đổi token hủy phản hồi cũ, rời trang `dispose`); `vite v8.4.1`: `75 modules transformed`, `built in 490ms`. |
| Demo trình duyệt thật Vue → PHP → DB (No13 đăng ký 3 bước → email kích hoạt thật → No14 kích hoạt → đăng nhập thật + dọn dữ liệu thử) | `127.0.0.1:5173` → `127.0.0.1:8000` (23/12/2026, UTC+7) | **ĐẠT** | Đăng ký 3 bước kèm avatar `seed-user-03.png` (`register.php 200` → `Sửa lại` giữ input/File → `200` → `201`), thử đăng nhập trước kích hoạt bị chặn (`403`), nhận email Gmail thật lúc `15:34` dựng đúng `NO1_FRONTEND_BASE_URL=http://127.0.0.1:5173`, mở link kích hoạt (`activate.php 200`), tải lại link cũ bị từ chối (`400`), đăng nhập thành công (`login.php 200`) hiển thị avatar mới trên Header, User đã đăng nhập vào `#/register` tự chuyển `#/user/profile`, kiểm tra mobile `375×667`. Đã xóa user thử (`ID=44`) và tệp avatar tạm sau demo (`total_users = 21`). |
| CI trên PR `#53` (`PHP lint`, `Frontend build`) | GitHub Actions trên PR `#53` | *Chờ push commit sửa review* | Đã xanh ở commit `aa297f2`; sẽ xác minh 2 job xanh trên commit HEAD cuối cùng sau khi push. |

## 5. Ảnh bằng chứng giao diện & email thật (đã che email cá nhân và token)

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

## 6. Checklist bàn giao dự kiến (đối chiếu Issue #34)

- [x] No13 đăng ký (`register.php` + `#/register`): 3 bước Nhập → Xác nhận (che mật khẩu, `Sửa lại` giữ input/File) → Hoàn tất; validate không side effect; thay thế nguyên tử `status=0` quá 24h; gửi email kích hoạt thật, rollback/dọn tệp khi gửi lỗi hoặc lỗi commit.
- [x] No14 kích hoạt (`activate.php` + `#/activate?token=...`): token 64 hex một lần, thành công đổi `status=1` xóa token/hạn và đăng nhập được; thiếu/sai/đã dùng trả `400`, hết hạn trả `410` kèm link đăng ký lại; chống race condition (`409`) và hủy phản hồi cũ trên frontend.
- [x] Chạy lại đầy đủ PHP 8.6.0 lint (`37/37`), test tự động backend/concurrency/HTTP+CGI (`87/87`), hồi quy T2/T4-A01/T4-A02 (`266/266`), unit test frontend (`93/93`) và `vite build` (`75 modules`) sau bản sửa review PR `#53`.
- [x] PR `#53` liên kết `Closes #34` có CI xanh trên HEAD cuối, được B xác nhận lại sau sửa review, merge vào `main`, smoke `main` đạt và Issue `#34` chuyển `Closed`. **Chốt26/12:** PR đã merge, issue Closed, phản hồi B COMMENTED/comment đã xử lý; CI/test/smoke và sửa ALL01/main02ba1db có nguồn. Đây không phải approval mới.

Bổ sung guard cleanup26/12: trước khi unlink avatar mới ở nhánh lỗi bất ngờ, đọc lại tham chiếu DB; còn reference hoặc không đọc được thì giữ ảnh/log để đối soát. Regression model lỗi bất ngờ với avatar đã được tài khoản khác tham chiếu PASS; tổng A03 backend90.

## Browser ALL01 mới — 26/12/2026

[Suite account browser](<../../final-frontend/tests/t4-accounts.browser.mjs>) cùng [fixture CLI biệt lập](<../../tests/t4_accounts_browser_fixture.php>) **13 checks PASS**: quên mật khẩu ghi cờ → Admin tìm/khóa/Hủy/mở khóa/mobile; register validate thật với50 Unicode/Sửa lại/che password; fixture token activate → F5 replay bị từ chối → login thật. Fixture có chữ ký riêng, cleanup đúng2ID về DB ban đầu. Không gửi final register/reset email; không thay bằng chứng inbox Gmail lịch sử. Một lượt script đầu dùng sai nhãn nút dialog đã sửa selector theo UI và rerun PASS.

### Sửa lỗi BB T4 No13 — mật khẩu Unicode

Sau khi gỡ T5, đối chiếu lại No13 cho phép8–32 ký tự có chữ/số.32 ký tự Unicode có thể vượt72byte khiến bcryptPHP8.6 lỗi khi `create` dù validate đã nhận. Sửa **chỉ RegistrationModel T4** dùng `PASSWORD_ARGON2ID` cho tài khoản đăng ký mới, kiểm runtime hỗ trợ; `password_verify` vẫn đọc bcrypt cũ. Không thay Admin/reset/T5, không helper password mới, không schema. Bổ sung2 assertion trong suite A03: create thực32Unicode>72byte và verify nguyên mật khẩu; khác phần cuối sau72byte phải bị từ chối. Mail callback injection, không inbox live.
