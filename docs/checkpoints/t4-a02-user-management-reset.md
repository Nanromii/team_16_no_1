# Checkpoint T4-A02 — Quên mật khẩu và quản lý user (#33)

> **Cập nhật hiện hành T4:** PR56 đã merged main02ba1db / #41 Closed, CI main xanh, postmerge HTTP2641/browser49 PASS. [Chốt T4 và phạm vi sửa docs](<project-completion.md>). Các phần mang ngày/SHA cũ bên dưới là lịch sử, không phải việc T4 còn chờ. **Cập nhật T5-C01 — 28/12:** Tổng quan Admin đã triển khai/test trên [PR #70](https://github.com/Nanromii/team_16_no_1/pull/70), A đã review COMMENTED; bổ sung phòng thủ response và cấu hình test theo góp ý, chờ CI HEAD mới/merge/smoke/Closed. [Hồ sơ T5-C01](<t5-c01-admin-overview.md>); No15/profile và NC chưa triển khai. Không dùng kết quả T2/T4 bên dưới làm test mới T5.

- **Issue:** [T4-A02 — #33](https://github.com/Nanromii/team_16_no_1/issues/33)
- **Branch:** `feat/t4-a02-user-management-reset`
- **Người phụ trách:** A — Hoàng Lê Tuấn (`@tuan-hoang-le`)
- **Người review:** B — Vũ Thu Hằng (`@Snowyn-856`)
- **Trạng thái hiện hành 26/12:** PR [#49](https://github.com/Nanromii/team_16_no_1/pull/49) đã merged tại `ad3e305`, #33 Closed. Các kết quả30 lint/99 backend/167 hồi quy/72 unit/build61 và câu chờ push/review/merge bên dưới là lịch sử ngày23/12. Sửa lỗi ALL01 đã main qua PR56/02ba1db; bộ số ngày23/12 vẫn là lịch sử, không thay bằng kết quả26/12.

## 1. Phạm vi triển khai

- **Backend PHP 8.6.0 (PDO Model–Controller, `auth_prepare_db(db())`, không `SELECT *`):**
  - [final-api/app/model/user.php](<../../final-api/app/model/user.php>): `UserModel` cho No1 quên mật khẩu và No12 quản lý user (tìm kiếm/lọc kết hợp, escape ký tự LIKE, sort `created DESC, id DESC`, chuyển trạng thái nguyên tử `1 ↔ 2`, xóa nguyên tử `deleteUnreferencedUserAtomically()` trong transaction `FOR UPDATE` + locking read `LOCK IN SHARE MODE` kết hợp khóa ngoại InnoDB `fk_transactions_user ON DELETE RESTRICT`, kiểm tra tham chiếu avatar chéo bảng `users` + `classrooms`, và transaction `FOR UPDATE` cấp lại mật khẩu kèm rollback khi gửi email lỗi `502` cùng cơ chế xử lý/ghi log an toàn nếu `commit()` thất bại sau khi email đã gửi `500`).
  - [final-api/app/controller/forgot_password.php](<../../final-api/app/controller/forgot_password.php>): `POST` JSON công khai + CSRF; chỉ bật cờ `reset_requested=1` cho user hoạt động, thông báo chung không lộ tồn tại/trạng thái, không gửi mail, giới hạn 5 lần/10 phút cùng phiên (`429`).
  - [final-api/app/controller/users.php](<../../final-api/app/controller/users.php>): `GET` (danh sách `per_page` 10/20 + chi tiết `?id=...` không lộ bí mật) và `DELETE` (xóa nguyên tử chặn user đang mượn/có lịch sử `409`, dọn avatar phân biệt rõ `none` / `protected` / `kept` / `missing` / `removed` / `pending`, trả `202 cleanup=pending` nếu hàm xóa trả `false` hoặc lỗi unlink).
  - [final-api/app/controller/user_status.php](<../../final-api/app/controller/user_status.php>): `POST` JSON Admin + CSRF chuyển `1 ↔ 2`, chặn `status=0` và chống thao tác lặp (`409`); user bị khóa bị thu hồi phiên ở request kế tiếp qua `require_user($pdo)`.
  - [final-api/app/controller/user_reset_password.php](<../../final-api/app/controller/user_reset_password.php>): `POST` JSON Admin + CSRF chỉ xử lý khi `reset_requested=1`, sinh mật khẩu 10 ký tự hoa/thường/số bằng `random_int()`, gửi email qua `mail_send_reset_password()` của T4-A01, rollback & trả `502` nếu gửi lỗi, không lộ plaintext mật khẩu.
- **Frontend Vue 3.5.47 (đồng bộ `ui.css`, `AppDialog`, `AppPagination`, không thêm dependency):**
  - [final-frontend/src/views/ForgotPasswordView.vue](<../../final-frontend/src/views/ForgotPasswordView.vue>) + liên kết từ [LoginView.vue](<../../final-frontend/src/views/LoginView.vue>).
  - [final-frontend/src/views/UserListView.vue](<../../final-frontend/src/views/UserListView.vue>), [UserAvatar.vue](<../../final-frontend/src/components/UserAvatar.vue>) (hiển thị ảnh đại diện gọn trong bảng, đã gỡ bỏ popup xem ảnh lớn ngoài phạm vi T4-A02 theo góp ý review), [userManagementState.js](<../../final-frontend/src/composables/userManagementState.js>) (chống stale GET response sau khi mất quyền `403`, không tự retry request ghi).
  - Tích hợp route `#/forgot-password` và `#/users` vào [navigation.js](<../../final-frontend/src/utils/navigation.js>) và [App.vue](<../../final-frontend/src/App.vue>).
- **Kiểm thử tự động:**
  - [tests/user_management_reset_check.php](<../../tests/user_management_reset_check.php>)
  - [final-frontend/tests/navigation.test.js](<../../final-frontend/tests/navigation.test.js>) & [final-frontend/tests/user-management-state.test.js](<../../final-frontend/tests/user-management-state.test.js>)

**Ngoài phạm vi:** Không triển khai No13/No14 đăng ký/kích hoạt (T4-A03 `#34`), No15 hồ sơ (T5), dashboard (T5), CSV, cron hay sửa starter/DB/CI.

## Rà soát tích hợp T4 — 26/12/2026 (UTC+7)

- Sửa kết quả `COMMIT` không chắc chắn: mất acknowledgement không chứng minh rollback. Nếu rollback transaction còn mở thành công, giữ hướng dẫn cấp lại; nếu kết quả chưa xác định, thông báo đọc lại/đối soát thay vì khẳng định mật khẩu cũ/cờ chắc chắn được phục hồi. Log chỉ mã outcome, không chép raw exception vào nhánh commit.
- Giao diện No12 có nút **Kiểm tra lại phiên** qua session singleton T2: sau `403` xóa dữ liệu bảo vệ, người dùng chủ động làm mới session/CSRF rồi chỉ tải GET; không tự phát lại lock/delete/reset. Nếu không còn Admin vẫn fail closed; response sau unmount bị bỏ.
- Suite không còn mặc định DB3306 hoặc âm thầm bỏ HTTP vì tên DB khác `final_course`: bắt buộc `NO1_TEST_DSN`, `NO1_TEST_EXPECT_DATABASE`, `NO1_TEST_API_ROOT` (API copy riêng); kiểm đúng tên DB trước ghi.
- Trên PHP **8.6.0**, MariaDB **10.4.32** disposable port riêng: `tests/user_management_reset_check.php` **101/101 PASS** (bao gồm 2 ca COMMIT-lost-ack mới; HTTP guest/User/Admin thực và cleanup số dòng đạt). Các suite state/navigation/register chạy Node **26.14.0**: **30/30 PASS**, gồm 2 ca recovery mới. Không gửi email ngoài; bằng chứng Gmail phía dưới là lịch sử.
- Kết quả local mới không tự xác nhận đã push/CI/merge. Dòng trạng thái 23/12 ở đầu là snapshot trước merge PR #49; GitHub hiện báo PR merged và issue closed nhưng checklist issue đã được đối chiếu và đồng bộ sau merge.

## 2. Lệnh kiểm chứng cục bộ

```powershell
$php = 'D:\duong-dan\php-8.6.0\php.exe'
$phpIni = 'D:\duong-dan\php-local.ini'

# 1. PHP 8.6.0 lint (khớp CI)
Get-ChildItem -LiteralPath 'final-api' -Filter '*.php' -Recurse -File | ForEach-Object { & $php -n -l $_.FullName }
& $php -n -l 'tests/user_management_reset_check.php'

# 2. Kiểm thử tự động backend T4-A02 và hồi quy T2/T4-A01 trên DB local riêng
$env:NO1_TEST_DSN = 'mysql:host=127.0.0.1;port=PORT_DISPOSABLE;dbname=ten_db_disposable;charset=utf8mb4'
$env:NO1_TEST_USER = 'root'
# Bắt buộc DB disposable đã tạo riêng; thay DSN ở trên, không dùng DB làm việc.
$env:NO1_TEST_EXPECT_DATABASE = 'ten_db_disposable'
$env:NO1_TEST_API_ROOT = 'D:\duong-dan\api-copy-disposable' # cấu hình copy phải trỏ cùng DB; không trỏ API source
& $php -c $phpIni tests/user_management_reset_check.php
& $php -c $phpIni tests/auth_check.php
& $php -c $phpIni tests/login_logout_check.php
& $php -c $phpIni tests/mail_check.php

# 3. Unit test frontend và build với Node 26.14.0
Set-Location final-frontend
node --test tests/api.test.js tests/classroom-state.test.js tests/loan-state.test.js tests/navigation.test.js tests/user-management-state.test.js
npm run build
```

## 3. Ghi chú thiết kế & xử lý review PR #49 (23/12/2026)

1. **Email gửi thành công nhưng DB `commit()` thất bại (`final-api/app/model/user.php`):**
   - Hợp đồng T4-A02 quy định gửi email trong transaction trước `commit()` để bảo đảm nhánh lỗi phổ biến nhất (lỗi SMTP/timeout) rollback sạch mật khẩu cũ và cờ `reset_requested = 1` (không thêm bảng outbox/queue ngoài phạm vi schema).
   - Bổ sung phương thức `commitAfterMailDelivery()`: nếu `commit()` ném lỗi hoặc trả `false` sau khi SMTP đã trả `ok: true`, hệ thống rollback an toàn (giữ nguyên mật khẩu cũ và giữ `reset_requested = 1`), ghi log vận hành không lộ mật khẩu (`[no1-user-reset] post_mail_commit_failed user_id=...`) và trả HTTP `500` hướng dẫn quản trị viên thực hiện cấp lại thêm một lần nữa để đồng bộ mật khẩu mới.
2. **Chống race condition khi xóa user (`final-api/app/model/user.php`, `users.php`):**
   - Gộp kiểm tra tồn tại + lượt mượn mở + lịch sử mượn + `DELETE` vào một transaction duy nhất (`deleteUnreferencedUserAtomically()`) khóa hàng `users(id) FOR UPDATE`, kiểm tra `transactions` bằng locking read (`LOCK IN SHARE MODE`), kết hợp khóa ngoại thực tế `fk_transactions_user ON DELETE RESTRICT` (`database/schema.sql`) và ánh xạ `1451` / `1205` / `1213` → `409`.
3. **Phản ánh đúng kết quả dọn avatar (`final-api/app/controller/users.php`):**
   - Phân biệt tường minh 6 trạng thái: `none` (rỗng), `protected` (ảnh seed/tên không khớp 32 hex), `kept` (đang được bản ghi khác tham chiếu), `missing` (tệp đã không tồn tại trên đĩa), `removed` (đã unlink thành công), và `pending` (khi callback xóa trả `false` hoặc ném ngoại lệ → HTTP `202 { "cleanup": "pending" }`).
4. **Chống stale GET response sau khi mất quyền Admin (`userManagementState.js`):**
   - Khi nhận `403` (kể cả từ request ghi lẫn GET), tăng ngay `requestRevision`, đặt `permissionDenied = true`, `loading = false` và xóa sạch danh sách; mọi GET cũ hoàn tất sau đó đều bị bỏ qua. Không tự retry request ghi.
5. **Đồng bộ phạm vi giao diện (`UserListView.vue`, `UserAvatar.vue`):**
   - Đã gỡ bỏ hoàn toàn popup xem ảnh đại diện kích thước lớn để bám đúng phạm vi T4-A02.
6. **Đồng bộ nhánh với `main` (`ea72157`) & mở rộng bộ kiểm thử tự động:**
   - Đã merge `origin/main` (`ea72157`) vào nhánh `feat/t4-a02-user-management-reset` không có conflict.
   - Đã mở rộng `tests/user_management_reset_check.php` (thêm phân trang trang cuối/rỗng/trùng `created`, xóa user có lịch sử bằng dữ liệu thử độc lập, kiểm tra `fk_transactions_user = RESTRICT`, race condition 2 kết nối DB mượn đồng thời với `DELETE`, concurrency 2 kết nối DB hai Admin reset đồng thời, lỗi `commit()` sau gửi mail `500`, ma trận cleanup avatar, kiểm thử HTTP thực tế guest/User/Admin + sai method `405` + thiếu CSRF `403` + thu hồi phiên + JSON envelope, và đối chiếu số dòng 4 bảng trước/sau để xác nhận dọn sạch) và `user-management-state.test.js` (out-of-order GET, stale GET sau `403`, không auto-retry, clamp trang cuối).

## 4. Bảng kết quả kiểm chứng thực tế (kèm đối chiếu sau sửa review PR #49)

| Hạng mục kiểm thử | Lệnh / Cách kiểm tra | Kết quả | Bằng chứng (đã che bí mật) |
|---|---|---|---|
| PHP 8.6.0 lint toàn bộ `final-api/**/*.php` + `tests/user_management_reset_check.php` | `php -n -l` | **ĐẠT (30/30 tệp)** | `No syntax errors detected` trên toàn bộ 29 tệp trong `final-api` (sau merge `main` `ea72157`) và `tests/user_management_reset_check.php` |
| Kiểm thử tự động backend T4-A02 (`tests/user_management_reset_check.php`) | PHP 8.6.0 CLI trên DB local (kèm 2 kết nối concurrency & HTTP loopback thật) | **ĐẠT (99/99 ca)** | `Hoàn tất xác minh 99 kiểm tra tự động cho T4-A02 (Quên mật khẩu, Quản lý user, Concurrency & HTTP thực tế).` Bao phủ validate `422`, thông báo trung tính, rate limit `429`, Unicode + thoát `%_!`, danh sách rỗng/trang cuối/trùng `created` (`id DESC`), khóa thu hồi phiên `403`, kiểm tra `fk_transactions_user = RESTRICT`, xóa user có lịch sử bằng dữ liệu thử độc lập, race condition 2 kết nối mượn đồng thời với DELETE (`409`), ma trận 6 trạng thái cleanup avatar (`none`/`protected`/`kept`/`missing`/`removed`/`pending` kể cả callback trả `false` → `202`), rollback DB khi mail lỗi (`502`), lỗi `commit()` sau gửi mail (`500` + giữ `reset_requested=1`), concurrency 2 kết nối 2 Admin reset đồng thời (`409` + 0 mail trùng), kiểm thử HTTP thật qua máy chủ PHP cục bộ (guest `403`, User `403`, Admin `405` sai method / `403` thiếu CSRF / `200` GET–khóa–thu hồi phiên HTTP–mở khóa–DELETE, xoay vòng CSRF, JSON envelope chuẩn) và đối chiếu 4 bảng (`users`, `admins`, `devices`, `transactions`) sạch về số dòng ban đầu |
| Hồi quy T2/T4-A01 (`auth_check.php`, `login_logout_check.php`, `mail_check.php`) | PHP 8.6.0 CLI trên DB local | **ĐẠT (167/167 ca)** | `tests/auth_check.php`: `46/46`; `tests/login_logout_check.php`: `54/54`; `tests/mail_check.php`: `67/67` |
| Unit test frontend + `vite build` (`Node 26.14.0`) | `node --test` + `npm run build` | **ĐẠT (72/72 test + build xanh)** | `api.test.js`, `classroom-state.test.js`, `loan-state.test.js`, `navigation.test.js`, `user-management-state.test.js`: `72 pass, 0 fail` (gồm 5 ca mới chống stale GET, stale GET sau write `403`, không auto-retry, clamp trang cuối); `vite v8.4.1`: `61 modules transformed`, `built in 638ms` |
| Demo trình duyệt thật Vue → PHP → DB (No1 quên mật khẩu + No12 tìm/lọc/khóa/mở khóa/xóa/reset email thật) | `127.0.0.1:5173` → `127.0.0.1:8000` | **ĐẠT** | Đã xác minh trọn vòng No1 + No12 + gửi email thật qua Gmail lúc `22/12/2026 15:21 (UTC+7)` + đăng nhập mobile `375×667` + dọn sạch user thử (6 ảnh bằng chứng đã che bí mật bên dưới); đã gỡ bỏ popup xem ảnh lớn khỏi `UserListView.vue` / `UserAvatar.vue` đúng phạm vi |
| CI trên PR `#49` (`PHP lint`, `Frontend build`) | GitHub Actions trên PR `#49` | *Chờ push commit sửa review* | Đã xanh ở lần push trước; sẽ kiểm lại 2 job xanh trên commit HEAD cuối cùng |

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

## 5. Checklist bàn giao dự kiến (đối chiếu Issue #33)

- [x] No1 quên mật khẩu (`forgot_password.php` + `#/forgot-password`): validate, thông báo chung không lộ tồn tại/trạng thái, chỉ bật cờ user hoạt động, chặn lần thứ 6 trong 10 phút (`429`), không gửi mail ở bước yêu cầu.
- [x] No12 quản lý user (`users.php`, `user_status.php`, `user_reset_password.php` + `#/users`): lọc kết hợp, phân trang 10/20, khóa/mở khóa `1 ↔ 2` kèm thu hồi phiên ngay, xóa nguyên tử chặn user đang mượn/có lịch sử (`FOR UPDATE` + `fk_transactions_user RESTRICT`), cleanup avatar phản ánh đúng trạng thái, cấp lại mật khẩu sinh 10 ký tự + gửi email thật + rollback khi lỗi + chống race condition 2 kết nối.
- [x] Chạy lại đầy đủ PHP 8.6.0 lint (`30/30`), test tự động backend/concurrency/HTTP (`99/99`), hồi quy T2/T4-A01 (`167/167`), unit test frontend (`72/72`) và `vite build` (`61 modules`) sau bản sửa review PR `#49`.
- [x] PR `#49` liên kết `Closes #33` có CI xanh trên HEAD cuối, được B xác nhận lại sau sửa review, merge vào `main`, smoke `main` đạt và Issue `#33` chuyển `Closed`. **Chốt26/12:** PR đã merge, issue Closed, phản hồi B COMMENTED/comment đã xử lý; CI/test/smoke và sửa ALL01/main02ba1db có nguồn. Đây không phải approval mới.

## Browser ALL01 mới — 26/12/2026

[Suite account browser](<../../final-frontend/tests/t4-accounts.browser.mjs>) cùng [fixture CLI biệt lập](<../../tests/t4_accounts_browser_fixture.php>) **13 checks PASS**: quên mật khẩu ghi cờ → Admin tìm/khóa/Hủy/mở khóa/mobile; register validate thật với50 Unicode/Sửa lại/che password; fixture token activate → F5 replay bị từ chối → login thật. Fixture có chữ ký riêng, cleanup đúng2ID về DB ban đầu. Không gửi final register/reset email; không thay bằng chứng inbox Gmail lịch sử. Một lượt script đầu dùng sai nhãn nút dialog đã sửa selector theo UI và rerun PASS.
