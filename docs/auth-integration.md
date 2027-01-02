# Hướng dẫn tích hợp Auth, Session, CSRF và Phân quyền (T2-A01)

> **Hiện trạng T5 — cập nhật CSV 02/01/2027 UTC+7:** [T5-B02 #63 / PR79](<checkpoints/t5-b02-device-multi-image-edit.md>) **đã triển khai và merge main `bd66fb1`**, không còn chờ merge; kết quả/giới hạn trước merge tại checkpoint B02, chưa xác minh smoke exact-main mới trong lượt docs này, không tự suy Completed/#63 Closed. [T5-C01 #60](<checkpoints/t5-c01-admin-overview.md>) Completed (PR70/main `1297af4`, #60 Closed). [T5-B01 #62](<checkpoints/t5-b01-device-multi-image-create.md>) đã merge PR73/main `db79eeb`, #62 Closed. [T5-C02 #65 / PR71](<checkpoints/t5-c02-borrow-popup-multi-image.md>) **Completed**: PR71 merged main `8680a90`, #65 Closed; review A COMMENTED đã xử lý, CI HEAD/main SUCCESS và smoke exact-main25unit+59outcome PASS. C04 đã merge kỹ thuật PR72/main `0005cb6`, nhưng live inbox/triển khai chưa nghiệm thu; #67 đã Closed thủ công (không đồng nghĩa Completed); không bật lịch/gửi thật. [T5-C03 #66](<checkpoints/t5-c03-return-popup-multi-image.md>) **Completed**: PR76 merged main `703efc4`, #66 Closed; A review COMMENTED đã xử lý. CI exact HEAD794c21f/main703efc4 SUCCESS2/2; smoke mới exact-main **29loan unit+70outcome+36return-popup PASS** (không lấy full regression trước merge làm smoke mới). No15/profile [#59 OPEN](https://github.com/Nanromii/team_16_no_1/issues/59) **In Progress**, đã triển khai trên [PR77 OPEN](https://github.com/Nanromii/team_16_no_1/pull/77), chưa có trên main. B đã nhận xét qua PR comment (không có GitHub review/APPROVED): không có blocker chức năng; yêu cầu dọn trailing whitespace và xác nhận runtime CI, không phải APPROVED. Còn chờ CI HEAD cuối, merge, CI/smoke main và #59 Closed; bằng chứng audit mới xem [checkpoint No15](<checkpoints/t5-a01-user-profile.md>). CSV **T5-B03 #64 đã triển khai trên [PR80 OPEN](https://github.com/Nanromii/team_16_no_1/pull/80), In Progress, chưa merge/Completed**; [audit và checklist](<checkpoints/t5-b03-history-csv.md>). NC khác giữ trạng thái riêng. Kết quả T2/T4 bên dưới là lịch sử, không phải rerun T5.

> **T5-B01 — 30/12/2026:** No9 nhiều ảnh giữ nguyên Admin/CSRF/session helpers và guard route; không tin UI để cấp quyền. HTTP337 và browser66 đã kiểm guest/User/sai-CSRF/phiên bị thu hồi/no-replay/lifecycle. [Kết quả và source](<checkpoints/t5-b01-device-multi-image-create.md>); không auth feature mới hoặc thay hợp đồng session.

> **Hiện hành 30/12/2026 UTC+7:** [T5-C01 #60](<checkpoints/t5-c01-admin-overview.md>) Completed/main1297af4, #60 Closed. [T5-C04 #67](<checkpoints/t5-c04-overdue-reminder.md>) **đã merge kỹ thuật, In Progress nghiệm thu**: [PR #72](https://github.com/Nanromii/team_16_no_1/pull/72) merged main`0005cb6`; A review COMMENTED, CI HEAD/main SUCCESS2/2, smoke exact-main **65 reminder +15 CLI/HTTP PASS**. **Live inbox chưa nghiệm thu; #67 Closed thủ công, live acceptance chưa đủ/chưa Completed; không bật lịch/gửi thật.** [Runbook](<overdue-reminder.md>). Các snapshot T2/T4/T5/B01, số test và checkbox lịch sử bên dưới giữ đúng thời điểm; không phải rerun hoặc trạng thái C04 hiện tại.
## 1. Thành phần bàn giao

- [AuthModel](<../final-api/app/model/auth.php>): đọc trạng thái `admins.actived_flag` / `users.status` từ DB (không `SELECT *`) và đặt `SET time_zone = '+07:00'` trên kết nối PDO nghiệp vụ mà không sửa starter `db.php`.
- [auth.php](<../final-api/app/common/auth.php>): helper dùng chung cho vòng đời PHP session, cookie (`HttpOnly`, `SameSite=Lax`, strict mode, `Secure` khi HTTPS), CSRF token (`random_bytes` + `hash_equals`) và kiểm tra quyền phía server.
- [session.php](<../final-api/app/controller/session.php>): endpoint `GET /app/controller/session.php` mở phiên, kiểm tra lại trạng thái DB nếu đã đăng nhập và trả `csrf_token` kèm `Cache-Control: no-store`.

## 2. Danh sách hàm dùng chung trong `final-api/app/common/auth.php`

| Hàm | Dành cho | Mô tả |
|---|---|---|
| `auth_prepare_db(PDO $db): PDO` | A, B, C | Đặt SQL session `time_zone = '+07:00'` một lần trên mỗi kết nối PDO nghiệp vụ |
| `require_admin(PDO $db): array` | A, B, C | Yêu cầu phiên admin hợp lệ (`actived_flag = 1`); trả account public admin, ngược lại ném `ApiException(403)` |
| `require_user(PDO $db): array` | A, C | Yêu cầu phiên user hợp lệ (`status = 1`); đọc lại DB mỗi request, hủy phiên và ném `ApiException(403)` nếu bị khóa/chưa kích hoạt/xóa |
| `require_authenticated(PDO $db): array` | A02 | Yêu cầu đã đăng nhập admin hoặc user; trả `['role' => ..., 'account' => ...]`, ngược lại ném `ApiException(403)` |
| `require_csrf(): void` | A, B, C | Kiểm tra header `X-CSRF-Token` bằng `hash_equals()`; thiếu/sai ném `ApiException(403)`. Tự bỏ qua `OPTIONS` |
| `require_csrf_for_write_methods(): void` | A, B, C | Gọi `require_csrf()` khi method là `POST`, `PUT` hoặc `DELETE` |
| `auth_establish_admin_session(array $admin): array` | A02 | Dùng sau khi xác thực admin ở `login.php`: xóa slot user, `session_regenerate_id(true)`, lưu `logged_in_at` UTC+7 và đổi CSRF token |
| `auth_establish_user_session(array $user): array` | A02 | Dùng sau khi xác thực user ở `login.php`: xóa slot admin, `session_regenerate_id(true)`, lưu `logged_in_at` UTC+7 và đổi CSRF token |
| `auth_logout_session(): void` | A02 | Dùng ở `logout.php`: xóa cả hai slot vai trò, đổi session ID và đổi CSRF token |
| `auth_update_user_session_profile(array $profile): ?array` | A (T5-A01) | Dùng sau khi cập nhật hồ sơ ở `my_profile.php`: cập nhật `name` và `avatar` trong `$_SESSION['user']` mà giữ nguyên `id`, `email`, `role`, `logged_in_at` |
| `auth_rotate_session_after_password_change(): void` | A (T5-A01) | Dùng sau khi đổi mật khẩu ở `change_password.php`: gọi `session_regenerate_id(true)` và xoay CSRF token trong `$_SESSION`, giữ User đang đăng nhập và giữ nguyên `logged_in_at` |

## 3. Mẫu tích hợp cho Controller của B và C

```php
<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'POST', 'DELETE']);
    require_csrf_for_write_methods();

    $pdo = auth_prepare_db(db());
    $admin = require_admin($pdo); // hoặc require_user($pdo) cho endpoint của user
    // Tiếp tục validate input và gọi Model nhận $pdo
}
```

> Lưu ý:
> - Luôn gọi `api_init()` đầu tiên để xử lý `OPTIONS` preflight (HTTP `204`) trước khi kiểm tra auth/CSRF.
> - Frontend và backend phải dùng cùng host **`http://127.0.0.1`** (`5173` và `8000`) với `credentials: 'include'`.
> - Chỉ `GET /app/controller/session.php` trả `csrf_token`; không trả lại `csrf_token` ở các endpoint nghiệp vụ khác.

### Tổng quan Admin (T5-C01 / PR #70)

[Dashboard controller](<../final-api/app/controller/dashboard.php>) dùng `api_init()` → `require_method(['GET'])` → `auth_prepare_db(db())` → `require_admin($pdo)`, rồi chặn query thừa. Admin phải còn `actived_flag=1`; guest/User403 và `no-store`, không mở quyền dựa vào việc ẩn menu. GET không đòi CSRF, không trả token; method ghi405, OPTIONS204 do starter xử lý trước auth. Home key theo phiên,403 xóa protected projection và chỉ phục hồi qua `retry-session` của shell. Response200 sai shape là lỗi dữ liệu, không tự coi là mất quyền hoặc phát lại request. [Hồ sơ T5-C01](<checkpoints/t5-c01-admin-overview.md>); đã merge PR70/main1297af4/#60 Closed, không thay helper auth/session.

## 4. Cách kiểm thử cục bộ

[Kiểm thử helper](<../tests/auth_check.php>) chạy độc lập với login và giao diện Vue. Dùng DB local riêng đã import schema/seed; xem [kết quả và phạm vi T2-A01](<checkpoints/t2-a01-auth-session.md>).

```powershell
# Kiểm thử helper qua CLI trên DB local
$php = 'D:\duong-dan\php-8.6.0\php.exe'
$phpIni = 'D:\duong-dan\php-local.ini'
$env:NO1_TEST_DSN = 'mysql:host=127.0.0.1;port=3306;dbname=final_course;charset=utf8mb4'
$env:NO1_TEST_USER = 'root'
& $php -c $phpIni tests/auth_check.php
```

## 5. T4-ALL01 — trạng thái và quyền cộng dồn (26/12/2026)

T2 đã nghiệm thu; tài khoản T4 **#32–34 Closed, PR45/49/53 merged** trên main ban đầu ALL01 `1f70f5e` theo điều phối. [Register/activate](<checkpoints/t4-a03-register-activate.md>) và [quên/reset/quản lý user](<checkpoints/t4-a02-user-management-reset.md>) là luồng thật, không kế hoạch chưa bắt đầu. Profile/change-password T5 vẫn chưa done. PR56 đã merge main02ba1db/#41 Closed và có smoke sau merge; không có review/approval mới trên PR56.

- Public register/forgot/login vẫn bắt CSRF; activate GET là ngoại lệ link email đã chốt. 403 không tự logout/retry mọi ghi: phiên/role/token phải được đọc lại qua lifecycle chung; token quay vòng không cho create/reset/mượn/xóa phát lại tự động.
- User mỗi request recheck status; borrow/return còn recheck User dưới shared DB lock trong transaction. Lock0/2/delete account không thể bị vượt bằng session cũ hoặc sửa hash.
- Register giữ password/File trong memory qua validate/Sửa lại, không browser storage; unmount/identity/generation phải vô hiệu late response và giải phóng preview/sensitive state. Lỗi transport/500 ở final write có thể đã commit, không hứa rollback hay gửi lại ngay.
- Mail DATA final250 đã accepted không bị biến thành failure bởi QUIT; post-mail DB commit unknown phải thông báo/đối soát an toàn. Chi tiết [contract outcome](<api-contract.md#12-all01-—-outcome-mail-và-lifecycle-theo-source-hiện-hành>), [mail](<mail-integration.md>).

**Mới ALL01:** Auth46/login54 PASS, mail71/A02backend101/A03backend90 (CGI413+exact-expiry SUT) PASS do điều phối xác nhận; Node accounts+nav30 và all frontend152 PASS tại snapshot này, final frontend sau Register FE guards **153/153 + build79modules PASS**;152 là intermediate, không cộng số. Không dùng46/54/67/99/87 lịch sử thành lần mới. Email inbox artifacts là lịch sử, không có credentials/recipient được ủy quyền cho SMTP live mới, không tuyên bố gửi live mới. [Ma trận/kết quả](<../PROGRESS.md>) là nguồn tổng.

**Chốt kết quả ALL01 trước merge:** PHP62 lint, frontend153/153, build79 modules; A02101/A0390/mail71, No4230/fault42/browser36, No7644/browser34, No161248/browser39, C03427/browser28, B03final2789 có CGI413/browser49, History135/browser28 và Accounts13 đều PASS. Không cộng các lượt/intermediate; không gọi inbox21–23/12 là mail live mới26/12. Postmerge main02ba1db2641 HTTP/49 browser có nguồn riêng.

## T5-C02 — quyền và vòng đời popup mượn

**Completed** trên main PR71/`8680a90`/#65 Closed; [review A/CI/smoke chính xác](<checkpoints/t5-c02-borrow-popup-multi-image.md#10-chốt-sau-merge--30122026>). Không thêm auth/session/helper mới, không giả review B.

POST borrow nhiều ảnh vẫn `require_csrf_for_write_methods` + `require_user` và User current shared lock trong transaction, không endpoint/phiên giả mới. Options chỉ ảnh thiết bị public; `return.php` GET/response writer lọc transaction theo principal session trước đọc toàn bộ `borrow_images`; No16 không trả note/ảnh/ID transaction của người khác. `borrow_image` cũ giữ để không phá BB/History. [Contract C02](<api-contract.md#14-t5-c02-65--popup-mượn-và-nhiều-ảnh>).

Popup giữ File trong memory;403/identity/logout/unmount dọn state/preview và vô hiệu response cũ. `busy` không phải quyền, modal không thay auth server. Unknown POST không tự retry/refresh để gửi lại; khóa đóng thông thường và yêu cầu đối soát danh sách. [Hồ sơ kiểm thử](<checkpoints/t5-c02-borrow-popup-multi-image.md>).

## T5-C04 — CLI không phải endpoint bỏ qua auth

[Batch](<overdue-reminder.md>) guard PHP_SAPI trước DB/log, không session/CSRF vì không browser. Chạy bằng account OS/DB giới hạn và allowlist recipient owner cho phép; mỗi user vẫn current-check status1 dưới shared lock. User bị khóa trước khóa batch không được nhắc; batch thắng khóa thì status-change chờ. Không đổi auth helper/HTTP quyền. [Checkpoint](<checkpoints/t5-c04-overdue-reminder.md>).

## T5-C03 — chính chủ và vòng đời popup trả

Không thay auth/session/CSRF helper. GET return chỉ own-open từ server; POST vẫn require User status1+CSRF rồi conditional UPDATE id+server owner+returned_date NULL dưới device/shared User lock, không nhận user_id/returned_date client. Khóa/thu hồi phiên fail-closed; thông tin/ảnh type1 chỉ đọc, ảnh phase2 mới cùng transaction. Modal không là nguồn quyền. Identity/logout/unmount dọn File/URL/detail, response cũ không hồi sinh form; unknown khóa resend/đóng và chỉ GET đối soát. [HTTP/privacy/browser/lifecycle C03](<checkpoints/t5-c03-return-popup-multi-image.md>) đã kiểm riêng, không suy quyền từ các test C02/T4 cũ.

## T5-A01 — Chính sách phiên/CSRF cho No15 (In Progress trên branch)

Đã triển khai trên nhánh `feat/t5-a01-user-profile` ([PR77 OPEN](https://github.com/Nanromii/team_16_no_1/pull/77), [#59 OPEN/In Progress](https://github.com/Nanromii/team_16_no_1/issues/59), chưa merge; [checkpoint audit](<checkpoints/t5-a01-user-profile.md>)). B đã nhận xét qua PR comment (không có GitHub review/APPROVED): không blocker chức năng, yêu cầu dọn trailing whitespace và xác nhận runtime CI; không phải APPROVED. Còn CI HEAD cuối, merge, CI/smoke main và Closed.

Cả hai endpoint dùng `require_user($pdo)` và lấy chủ thể từ session. `my_profile.php` cho GET không CSRF, POST dùng `require_csrf_for_write_methods()`; `change_password.php` chỉ POST và gọi `require_csrf()` trực tiếp. Guest/Admin/tài khoản chưa kích hoạt/khóa bị `403`; trạng thái tài khoản User không hợp lệ bị thu hồi phiên, nhưng chỉ sai vai trò Admin không đồng nghĩa phải hủy phiên Admin. Mọi query param đều bị `422`; form không nhận ID/email/role/status từ client.

- Sau khi cập nhật hồ sơ, `auth_update_user_session_profile()` đồng bộ `name` và `avatar` trong `$_SESSION['user']` và giữ nguyên `logged_in_at`.
- Sau khi đổi mật khẩu, `auth_rotate_session_after_password_change()` gọi `session_regenerate_id(true)` và xoay CSRF token trong `$_SESSION`, giữ phiên đăng nhập hợp lệ (không buộc đăng xuất) và giữ nguyên `logged_in_at`. Endpoint trả `data: null` (không trả CSRF token); frontend gọi `syncSession()` (`GET /app/controller/session.php`) để đồng bộ token mới cho `api.js` và cập nhật Header tức thì.
- Cả hai form khóa chéo trong lúc ghi **và** đồng bộ session; lỗi mạng/`5xx`/response sai sau ghi đặt unknown, khóa cả hai writer và không phát lại POST. GET profile chỉ đối soát hồ sơ, không giải phóng password-unknown hoặc phục hồi CSRF đã xoay; password-unknown cần full reload/đăng nhập lại. Sync session sau ghi thất bại cũng khóa writer đến reload. `403` dọn mật khẩu/File/preview trong bộ nhớ và chuyển về lifecycle phiên chung.

## T5-B02 — quyền No10 multi-image edit (01/01/2027 UTC+7)

[#63/PR79](<checkpoints/t5-b02-device-multi-image-edit.md>) **đã triển khai/merge PR79/main `bd66fb1`; chưa xác minh smoke exact-main mới, không tự suy Completed**; không auth/session/helper mới. Cả POST multipart `step=validate` và `step=update` yêu cầu Admin hoạt động + CSRF, route Admin chỉ là UX. Server kiểm owned `delete_image_ids[]` dưới khóa device, không tin ID/filename/count UI; guest/User/inactive/thu hồi phiên/CSRF phải bị chặn không mutation. Không tạo upload endpoint công khai hoặc session giả để thử. Frontend dùng lifecycle phiên chung;403 bỏ protected draft/File/delete selection, identity/unmount vô hiệu response cũ. Final unknown không tự replay sau session refresh. Matrix quyền/CSRF/session/busy/late-response và giới hạn theo checkpoint B02 đúng PR79; số HTTP337/browser66 phía B01 là lịch sử, không là smoke B02 mới.


## T5-B03 — CSV read-only Admin

`history_csv.php` gọi api_init/GET/auth_prepare_db/require_admin trước xuất; **sau guard** gọi session_write_close để download dài không giữ khóa phiên. Không thay helpers/role/public account/CSRF. Cookie include từ api.download, không query token hoặc auth storage; server vẫn recheck actived_flag mỗi request. 403 ở export phải xóa History rows/count và vô hiệu pending GET như list, cho shell kiểm phiên; dispose/logout/identity chặn late blob. [Contract và bằng chứng](<checkpoints/t5-b03-history-csv.md>) trên PR80 OPEN, không Completed.
