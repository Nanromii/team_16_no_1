# Hướng dẫn cấu hình và tích hợp Email dùng chung (T4-A01)

## 1. Thành phần bàn giao

- [mail.php](<../final-api/app/common/mail.php>): helper gửi email SMTP thuần PHP (không thêm Composer hay thư viện ngoài), hỗ trợ `STARTTLS` (`587`), `SSL` (`465`) và relay nội bộ (`none`), kèm bộ dựng nội dung tiếng Việt UTF-8 (`multipart/alternative` gồm `text/plain` + `text/html`) cho email cấp lại mật khẩu (No12) và email kích hoạt tài khoản (No13/No14).
- [.env.mail.example](<../.env.mail.example>): tệp mẫu biến cấu hình SMTP và URL frontend không chứa thông tin nhạy cảm.
- [mail_check.php](<../tests/mail_check.php>): bộ kiểm thử tự động qua CLI dùng test double (không gửi mạng thật).
- [mail_live_smoke.php](<../tests/mail_live_smoke.php>): tập lệnh CLI gửi email thử có kiểm soát tới hộp thư được phép và che địa chỉ người nhận khi in kết quả.

> Phạm vi T4-A01 **không** tạo endpoint HTTP gửi email công khai, **không** ghi DB bên trong `mail.php` và **không** chỉnh sửa starter/DB/CI.

## 2. Thiết lập SMTP cục bộ

1. Bật extension `openssl` trong tệp `php-local.ini` (ngoài Git) để hỗ trợ `STARTTLS`/`SSL`:

```ini
extension=openssl
```

2. Sao chép [.env.mail.example](<../.env.mail.example>) thành `.env.mail` tại thư mục gốc repository (`.env.mail` đã được chặn bởi `.gitignore`, tuyệt đối không commit):

```powershell
Copy-Item -LiteralPath '.env.mail.example' -Destination '.env.mail'
```

3. Điền thông số SMTP thật (ví dụ Gmail SMTP dùng App Password hoặc tài khoản Mailtrap/SMTP thử của nhóm) vào `.env.mail`, hoặc truyền trực tiếp qua biến môi trường tiến trình (`NO1_MAIL_*`, `NO1_FRONTEND_BASE_URL`). Biến môi trường tiến trình luôn được ưu tiên hơn tệp `.env.mail`.

| Biến cấu hình | Mặc định | Ý nghĩa |
|---|---|---|
| `NO1_MAIL_HOST` | *(rỗng — bắt buộc)* | Máy chủ SMTP hợp lệ (chỉ chấp nhận DNS hostname RFC 1123, IPv4 hoặc IPv6; từ chối scheme `tcp://`, đường dẫn socket, `host:port`, khoảng trắng hoặc nhãn sai định dạng) |
| `NO1_MAIL_PORT` | `587` | Cổng SMTP (`587` với `tls`, `465` với `ssl`) |
| `NO1_MAIL_ENCRYPTION` | `tls` | Kiểu mã hóa: `tls` (STARTTLS), `ssl`, hoặc `none` |
| `NO1_MAIL_USERNAME` | *(rỗng)* | Tài khoản SMTP (bắt buộc khi dùng `tls`/`ssl`) |
| `NO1_MAIL_PASSWORD` | *(rỗng)* | Mật khẩu / App Password SMTP (không bao giờ lưu Git) |
| `NO1_MAIL_FROM_EMAIL` | *(rỗng — bắt buộc)* | Địa chỉ người gửi hợp lệ (không dùng đuôi `.invalid`) |
| `NO1_MAIL_FROM_NAME` | `Quản lý mượn trả thiết bị` | Tên hiển thị người gửi (mã hóa RFC 2047 UTF-8 Base64) |
| `NO1_MAIL_TIMEOUT` | `15` | Thời gian chờ (1–60 giây) áp dụng **cho từng thao tác socket** (kết nối, từng lần đọc/ghi), **không phải** tổng thời gian tối đa của cả phiên gửi email |
| `NO1_FRONTEND_BASE_URL` | `http://127.0.0.1:5173` | Gốc URL frontend để dựng liên kết `#/activate?token=...` |
| `NO1_MAIL_CAFILE` | *(rỗng)* | Đường dẫn tệp CA bundle tùy chọn nếu máy cần xác minh chứng chỉ TLS riêng |

## 3. Hợp đồng hàm dùng chung trong `final-api/app/common/mail.php`

| Hàm | Dành cho | Mô tả |
|---|---|---|
| `mail_load_config(?string $envFilePath = null): array` | A02, A03 | Đọc cấu hình thô từ biến môi trường và tệp `.env.mail` cục bộ |
| `mail_validate_config(array $rawConfig): array` | A02, A03 | Kiểm tra cấu hình SMTP và `NO1_FRONTEND_BASE_URL` trước khi mở kết nối mạng |
| `mail_build_activation_url(string $activationToken, string $frontendBaseUrl): string` | A03 | Dựng liên kết kích hoạt `{base}/#/activate?token={64-hex-lowercase}` khớp `docs/api-contract.md` |
| `mail_build_reset_password_message(string $toEmail, string $userName, string $newPassword): array` | A02 | Dựng tiêu đề và nội dung tiếng Việt (`text` + `html` đã escape) cho No12 |
| `mail_build_activation_message(string $toEmail, string $userName, string $activationToken, string $frontendBaseUrl): array` | A03 | Dựng tiêu đề và nội dung tiếng Việt (`text` + `html` đã escape) cho No13/No14 |
| `mail_send_reset_password(string $toEmail, string $userName, string $newPassword, ?array $configOverride = null, ?callable $transport = null): array` | A02 | Gửi 1 lần email cấp lại mật khẩu; trả kết quả có cấu trúc |
| `mail_send_activation_email(string $toEmail, string $userName, string $activationToken, ?array $configOverride = null, ?callable $transport = null): array` | A03 | Gửi 1 lần email kích hoạt tài khoản; trả kết quả có cấu trúc |
| `mail_send(array $message, ?array $configOverride = null, ?callable $transport = null, string $operation = 'generic'): array` | Nội bộ / dùng chung | Hàm gửi tổng quát cho phép truyền test double `$transport` khi kiểm thử tự động |

### Cấu trúc kết quả trả về

Mọi hàm gửi (`mail_send*`) **không ném ngoại lệ ra ngoài controller** và luôn trả mảng:

```php
[
    'ok' => true | false,
    'error_code' => null | 'invalid_input' | 'config_error' | 'auth_failed' | 'timeout' | 'transport_error',
    'delivery_outcome' => 'accepted' | 'not_sent' | 'rejected' | 'unknown',
    'message' => 'Thông báo tiếng Việt an toàn cho người dùng',
]
```

### Quy ước an toàn bắt buộc

- **Không tự retry ngầm**: mỗi lần gọi chỉ gửi đúng 1 lần để controller chủ động rollback/dọn dẹp.
- **Ranh giới SMTP đã nhận thư:** phản hồi `250` cuối `DATA` là xác nhận SMTP đã xếp thư vào hàng đợi. Sau mốc này, lỗi đóng phiên `QUIT` (EOF/từ chối/timeout) chỉ là lỗi kết thúc kết nối, không biến kết quả gửi thành thất bại và không khiến A02/A03 rollback dữ liệu đã gửi qua email. Mất phản hồi ngay tại `DATA` vẫn là kết quả vận chuyển chưa thể bảo đảm; helper không tự gửi lại.
- **Không lộ bí mật**: kết quả trả về và `error_log` (`[no1-mail] operation=... error_code=...`) không bao giờ chứa mật khẩu SMTP, App Password, mật khẩu tạm, activation token hay địa chỉ email thật.
- **Chống lạm dụng và lỗi định dạng**: chặn ký tự điều khiển `\r`, `\n`, `\0` (header injection), chặn mọi địa chỉ thuộc miền seed `.invalid`, escape HTML bằng `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.

## 4. Mẫu tích hợp cho T4-A02 và T4-A03

> **Ranh giới trách nhiệm & kiểm thử:** `final-api/app/common/mail.php` không mở transaction DB và không xóa tệp. Việc kiểm chứng **rollback DB thực tế** khi gửi email reset thất bại và **xóa bản ghi user + ảnh đại diện tạm thực tế** khi gửi email kích hoạt thất bại đã được triển khai/kiểm thử trong T4-A02 (#33, PR49) và T4-A03 (#34, PR53), cùng fixes ALL01 đã main qua PR56.

### 4.1. T4-A02 (#33 — No12: Admin xác nhận cấp lại mật khẩu)

Không copy transaction rút gọn sang controller khác. [UserModel](<../final-api/app/model/user.php>) là transaction owner: khóa User row, kiểm cờ reset hiện tại, sinh mật khẩu, băm bằng `password_hash(..., PASSWORD_DEFAULT)`, cập nhật hash/cờ rồi gửi email trước commit.

- Mail lỗi và rollback được xác nhận: trả502, dữ liệu cũ được giữ.
- COMMIT mất acknowledgement hoặc rollback chưa xác định: trả lỗi an toàn/đối soát, không hứa hash/cờ chắc chắn còn cũ, không tự reset/gửi lại. SMTP có thể đã nhận thư trước lỗi DB.
- Không dùng `inTransaction() === false` làm bằng chứng rollback; không để rollback throw che kết quả chưa xác định. [Hồi quy A02](<checkpoints/t4-a02-user-management-reset.md>) kiểm success/failure/commit outcome.

### 4.2. T4-A03 (#34 — No13/No14: Đăng ký tài khoản và gửi email kích hoạt)

Khi gửi email kích hoạt thất bại (`!$mailResult['ok']`), rollback bản ghi `users` vừa tạo và dọn tệp ảnh đại diện mới (nếu có) trước khi trả HTTP `502`. Khi `COMMIT` thất bại/mất acknowledgement sau gửi mail, **không** coi đó là bằng chứng rollback: nếu không rollback xác nhận được thì giữ avatar để tránh xóa tệp của tài khoản có thể đã commit, trả `500` hướng dẫn kiểm tra email/liên hệ quản trị viên. Đường cleanup/đối soát này không tự gửi lại mail hay triển khai outbox/schema mới. Dùng [RegistrationModel](<../final-api/app/model/registration.php>) và [controller register](<../final-api/app/controller/register.php>) hiện có: rollback được xác nhận mới cho phép dọn avatar mới; refcheck trước unlink; ảnh cũ dọn sau successful commit. Không gọi helper `deletePendingUser`/`upload_delete_file` vì không có trong ứng dụng.

## 5. Cách kiểm thử cục bộ

```powershell
$php = 'D:\duong-dan\php-8.6.0\php.exe'
$phpIni = 'D:\duong-dan\php-local.ini'

# 1. Test double + SMTP TCP loopback local; không Internet/inbox live
& $php -c $phpIni tests/mail_check.php

# 2. Gửi thử có kiểm soát qua SMTP thật tới hộp thư được phép (dùng .env.mail cục bộ)
$env:NO1_MAIL_LIVE_TO = 'hop-thu-thu-cua-ban@example.com'
& $php -c $phpIni tests/mail_live_smoke.php activation
& $php -c $phpIni tests/mail_live_smoke.php reset
```

Xem hồ sơ kiểm chứng tại [docs/checkpoints/t4-a01-shared-mail.md](<checkpoints/t4-a01-shared-mail.md>).

## 6. T5-C04 — contract bổ sung tương thích cho batch

[Batch nhắc trả](<overdue-reminder.md>) tái sử dụng mail_send, builder riêng trong model batch, không DB trong helper. Result thêm `delivery_outcome`, không bỏ/đổi `ok,error_code,message`: accepted khi DATA250 (kể cả QUIT lỗi), rejected khi có4xx/5xx rõ, not_sent khi fail trước payload/validation, unknown khi ghi payload/mất ACK/timeout hoặc transport exception bất ngờ. `MailDeliveryException` giữ3tham số cũ, optional tham số4 outcome; callback tùy chỉnh có lỗi sau side effect phải báo unknown hoặc throw Throwable, không giả not_sent. Không tự retry. A02/A03 caller giữ nguyên; lượt28/12 ghi71mail/101A02/92A03 PASS, lượt30/12 chạy lại71mail PASS (không rerun A02/A03, không inbox mới). A đã [review COMMENTED trên2391ed3](https://github.com/Nanromii/team_16_no_1/pull/72#pullrequestreview-6558181367), đánh giá contract tương thích; không formal APPROVED/review lại HEAD sửa mới. PR72 đã merge main0005cb6 sau CI HEAD969227d2/2; CI main2/2 + smoke65reminder/15CLI PASS. #67 Closed thủ công nhưng live inbox reminder chưa nghiệm thu, chưa Completed. Batch giữ journal pending đối với unknown/marker failure, không hứa exactly-once; [checkpoint](<checkpoints/t5-c04-overdue-reminder.md>).
