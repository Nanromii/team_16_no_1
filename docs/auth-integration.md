# Hướng dẫn tích hợp Auth, Session, CSRF và Phân quyền (T2-A01)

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

## 5. Tài khoản cộng dồn T4/T5 — trạng thái hiện hành

**Hiện hành26/12/2026:** PR56 đã merged `02ba1db`, #41 Closed; CI main [run51942550228](https://github.com/Nanromii/team_16_no_1/actions/runs/51942550228) SUCCESS. Không còn blocked/chờPR T4. No15 và Tổng quan Admin đã bổ sung/test trên `feat/project-completion-audit` / [#57](https://github.com/Nanromii/team_16_no_1/issues/57), chờ PR mới merge. 24/27BB đã main,27/27BB trên branch,NC0/8. [Kiểm chứng toàn dự án](<checkpoints/project-completion.md>); không giả review APPROVED hoặc mail live mới.

- T4 register/forgot/login vẫn CSRF; activateGET là ngoại lệ link email đã chốt. User recheck status mỗi request; lỗi403 kiểm phiên rõ ràng, không phát lại requestghi.
- No15 `my_profile.php` lấy duy nhấtUserIDtừsession; update/name/avatar/introduction đồng bộ publicsession/Header. `change_password.php` kiểm current dướiUserlock, update hash, regenerateID(true)+rotateCSRF; client syncSession, khôngtựretry.
- Userhashmới dùng Argon2id để bảo toàn32Unicode(≤128byte), password_verify vẫnđọcbcryptseed/cũ. Adminbcryptgiữnguyêncột64. Kiểm runtime `password_algos()` cóargon2id, không giảmsốUnicodeđềcho.
- ProfileUserlock serializevớiAdminstatus/reset/delete; avatarunknowncommitgiữfile+đốisoát, khôngdùnginTransactionfalse làmrollbackproof.403xóaprotectedform/File/password,lateunmountkhôngrestore.
- DashboardAdminonly; User khôngđượclấyborrower/top5haycounts quaAPI.

## 6. Bằng chứng

ALL01 trướcmerge:auth46/login54/mail71/A02101/A0390,frontend153/build79; inbox21–23/12cóảnh, khôngmaillivemới. Đợttoàn dự án: [No15/dashboard/checklist](<checkpoints/project-completion.md>) và [PROGRESS](<../PROGRESS.md>). Khôngcopy sốlịch sử thànhlượtmới, không giảreviewmáyA/B.
