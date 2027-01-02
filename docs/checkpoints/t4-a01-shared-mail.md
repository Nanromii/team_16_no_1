# Checkpoint T4-A01 — Email dùng chung (#32)

> **Hồ sơ lịch sử theo ngày/SHA bên dưới.** Nghiệm thu BB cộng dồn và trạng thái T5 mới xem [T5-ALL01](<t5-final-acceptance.md>), [PROGRESS](<../../PROGRESS.md>). No15/overview/CSV đã main; không suy test mới từ số liệu lịch sử, không rewrite checkbox/ảnh cũ. Nghiệm thu sau toàn NC theo [#81](https://github.com/Nanromii/team_16_no_1/issues/81).

> **C04 — cập nhật trạng thái02/01/2027:** PR72/main0005cb6 đã có code/CI/smoke65+15 ngày30/12; #67 Closed thủ công nhưng **live inbox chưa nghiệm thu**, không Completed hoặc bật lịch/gửi thật. [Nguồn](<t5-c04-overdue-reminder.md>); không đổi kết quả lịch sử dưới đây.

- **Issue:** [T4-A01 — #32](https://github.com/Nanromii/team_16_no_1/issues/32)
- **Pull Request:** [PR #45](https://github.com/Nanromii/team_16_no_1/pull/45)
- **Branch:** `feat/t4-a01-shared-mail`
- **Người phụ trách:** A — Hoàng Lê Tuấn (`@tuan-hoang-le`)
- **Người review:** B — Vũ Thu Hằng (`@Snowyn-856`)
- **Trạng thái hiện tại:** `Completed` *(PR #45 đã được B review, sửa theo review, merge vào `main` tại `54008be`, CI `main` xanh, smoke bản ghép đạt và Issue #32 đã `Closed`)*

## 1. Phạm vi bàn giao

- [final-api/app/common/mail.php](<../../final-api/app/common/mail.php>): helper SMTP thuần PHP 8.6.0 (`STARTTLS`/`SSL`/`none`), tải cấu hình ngoài Git, kiểm tra đầu vào, dựng email UTF-8 (`text/plain` + `text/html`) cho cấp lại mật khẩu (No12) và kích hoạt tài khoản (No13/No14), trả kết quả có cấu trúc và ghi log lỗi an toàn không chứa bí mật.
- [.env.mail.example](<../../.env.mail.example>): mẫu biến cấu hình SMTP/URL frontend sạch, không chứa thông tin thật.
- [tests/mail_check.php](<../../tests/mail_check.php>): kiểm thử tự động CLI cho cả đường gửi thành công qua test double, kiểm tra chặt `NO1_MAIL_HOST` (DNS/IPv4/IPv6 vs URI/socket sai), xử lý phản hồi SMTP multiline RFC 5321, lỗi kết nối & đọc `timeout` ở tầng socket TCP cục bộ (`127.0.0.1`), chống header injection, chặn `.invalid`, thoát HTML, không tự retry, không lộ bí mật và mô phỏng nhánh gọi xử lý lỗi (boolean) của A02/A03.
- [tests/mail_live_smoke.php](<../../tests/mail_live_smoke.php>): tập lệnh CLI gửi email thật có kiểm soát tới hộp thư thử được phép, che địa chỉ email khi in kết quả.
- [docs/mail-integration.md](<../mail-integration.md>): tài liệu cấu hình cục bộ và hợp đồng tích hợp cho T4-A02 (#33) và T4-A03 (#34).

**Ngoài phạm vi (giữ đúng ranh giới T4-A01):**
- Không tạo endpoint HTTP gửi email công khai trong `final-api/app/controller/`.
- Không ghi DB trong `mail.php`; không triển khai nghiệp vụ No12/No13/No14.
- Không sửa starter DB/API/CI, không thêm Composer/thư viện ngoài, không đưa tệp `.env.mail`, mật khẩu SMTP, App Password hay hộp thư thật vào Git.

**Giới hạn kiểm thử và ranh giới nghiệp vụ T4-A01:**
- `NO1_MAIL_TIMEOUT` áp dụng **cho từng thao tác socket** (connect, từng lần đọc/ghi), không phải tổng thời gian tối đa của cả phiên gửi email.
- Các ca mô phỏng T4-A02/T4-A03 trong `tests/mail_check.php` chỉ xác minh bên gọi nhận đúng tín hiệu `ok === false` (bằng cờ boolean); kiểm chứng **rollback DB thực tế** (No12) và **xóa bản ghi `users` + ảnh đại diện tạm thực tế** (No13/No14) thuộc phạm vi và sẽ được kiểm thử trực tiếp tại **PR T4-A02 (#33)** và **PR T4-A03 (#34)**.
- Kiểm thử tầng socket trong `tests/mail_check.php` chạy trên loopback `127.0.0.1` (`encryption=none`) cho cổng đóng (`transport_error`) và socket im lặng (`timeout`); kết nối TLS/STARTTLS thật được kiểm chứng bằng `tests/mail_live_smoke.php` tới `smtp.gmail.com:587 (tls)`.
- Hoàn thành helper T4-A01 **không** đồng nghĩa T4-A02 hoặc T4-A03 đã hoàn thành.

## Rà soát tích hợp T4 — 26/12/2026 (UTC+7)

- Phát hiện và sửa lỗi thực: SMTP đã trả `250` nhận `DATA` nhưng `QUIT` lỗi khiến helper báo thất bại, có thể làm A02/A03 rollback dù thư đã được SMTP nhận. `QUIT` nay chỉ đóng phiên best-effort sau mốc `DATA 250`; không resend.
- Bổ sung 4 regression qua tiến trình SMTP loopback thật: nhận `DATA` rồi đóng socket / trả lỗi `QUIT` / timeout `QUIT` đều thành công, và từ chối `DATA` vẫn thất bại.
- Chạy PHP **8.6.0**: `tests/mail_check.php` **71/71 PASS** (67 cũ + 4 mới). Không gửi SMTP bên ngoài, không đọc/in cấu hình mail cá nhân; bằng chứng Gmail cũ bên dưới vẫn là bằng chứng lịch sử, không phải thư mới ngày 26/12.
- Tệp helper và test mới lint đạt. Lượt local bên dưới là lịch sử; hiện PR45/mail và PR56/fixes đã main, #32/#41 Closed, CI/test có nguồn ở đầu tài liệu. Không gọi local test là review hoặc inbox mới.

## 2. Lệnh kiểm chứng cục bộ

```powershell
$php = 'D:\duong-dan\php-8.6.0\php.exe'
$phpIni = 'D:\duong-dan\php-local.ini'

# 1. PHP 8.6.0 lint (khớp CI)
Get-ChildItem -LiteralPath 'final-api' -Filter '*.php' -Recurse -File | ForEach-Object { & $php -n -l $_.FullName }
& $php -n -l 'tests/mail_check.php'
& $php -n -l 'tests/mail_live_smoke.php'

# 2. Kiểm thử tự động bằng test double
& $php -c $phpIni tests/mail_check.php

# 3. Kiểm thử gửi email thật qua SMTP tới hộp thư được phép (cần .env.mail cục bộ và extension=openssl)
$env:NO1_MAIL_LIVE_TO = 'hop-thu-thu-cua-ban@example.com'
& $php -c $phpIni tests/mail_live_smoke.php activation
& $php -c $phpIni tests/mail_live_smoke.php reset

# 4. Hồi quy T2 auth/login và build frontend với Node 26.14.0
$env:NO1_TEST_DSN = 'mysql:host=127.0.0.1;port=3306;dbname=final_course;charset=utf8mb4'
$env:NO1_TEST_USER = 'root'
& $php -c $phpIni tests/auth_check.php
& $php -c $phpIni tests/login_logout_check.php
npm --prefix final-frontend run build
```

## 3. Bảng kết quả kiểm chứng thực tế

| Hạng mục kiểm thử | Lệnh / Cách kiểm tra | Kết quả | Bằng chứng (đã che bí mật) |
|---|---|---|---|
| PHP 8.6.0 lint toàn bộ `final-api/**/*.php` và `tests/mail*.php` | `php -n -l` | **ĐẠT** (21/21 tệp) | Không có lỗi cú pháp ở toàn bộ 19 tệp trong `final-api` cùng `tests/mail_check.php` và `tests/mail_live_smoke.php` trên commit sửa review |
| Kiểm thử tự động helper email (`tests/mail_check.php`) | `php -c php-local.ini tests/mail_check.php` | **ĐẠT** (67/67 ca) | `Hoàn tất xác minh 67 kiểm tra tự động cho helper email dùng chung.` (gồm test double, 14 ca kiểm tra chặt SMTP host, 7 ca phản hồi SMTP multiline RFC 5321, lỗi kết nối cổng đóng `transport_error` và `timeout` đọc 1s tầng socket TCP cục bộ `127.0.0.1`, không lộ bí mật, mô phỏng nhánh gọi boolean của A02/A03) |
| Gửi email thật — mẫu kích hoạt tài khoản (`activation`) | `php -c php-local.ini tests/mail_live_smoke.php activation` | **ĐẠT** | Gửi qua `smtp.gmail.com:587 (tls)` tới `ho***@gmail.com` trả `{"ok":true,"error_code":null,"message":"Đã gửi email thành công."}` (đã nhận thư thật trong Gmail lúc `21/12/2026 16:11 (UTC+7)` — [ảnh đã che](<t4-a01/01-activation-email.png>) — và chạy lại đạt sau khi nâng cấp `mail_validate_smtp_host()` + `readResponse()` ngày `22/12/2026`) |
| Gửi email thật — mẫu cấp lại mật khẩu (`reset`) | `php -c php-local.ini tests/mail_live_smoke.php reset` | **ĐẠT** | Gửi qua `smtp.gmail.com:587 (tls)` tới `ho***@gmail.com` trả `{"ok":true,"error_code":null,"message":"Đã gửi email thành công."}`; đã xác nhận nhận thư thật trong Gmail lúc `21/12/2026 16:11 (UTC+7)` với tiêu đề UTF-8 `[Quản lý mượn trả thiết bị] Mật khẩu mới của bạn`, mật khẩu tạm thử nghiệm `[đã che]` và nhắc đổi mật khẩu tại màn hình Hồ sơ ([ảnh đã che](<t4-a01/02-reset-password-email.png>)) |
| Kiểm tra không rò rỉ tệp bí mật trong Git | `git status --short`, `git check-ignore -v .env.mail` & `git diff origin/main...HEAD --stat` | **ĐẠT** | `.gitignore:10:.env.*` chặn `.env.mail`; không có credentials SMTP thật trong diff PR; 2 ảnh bằng chứng đã cắt gọn và che toàn bộ địa chỉ email, token, mật khẩu thử nghiệm |
| Hồi quy T2 (`auth_check.php`, `login_logout_check.php`) & `npm run build` | PHP 8.6.0 CLI + Node 26.14.0 | **ĐẠT** | `tests/auth_check.php` đạt `46/46`; `tests/login_logout_check.php` đạt `54/54`; `vite build` (`v8.4.1`) biên dịch `49 modules` thành công trong `1.25s` |
| CI trên PR & `main` (`PHP lint`, `Frontend build`) | GitHub Actions trên [PR #45](https://github.com/Nanromii/team_16_no_1/pull/45) & `main` (`54008be`) | **ĐẠT** | CI xanh sau khi merge vào `main` ([Actions run #50974797943](https://github.com/Nanromii/team_16_no_1/actions/runs/50974797943)); smoke cục bộ trên `main` (`54008be`): `19/19` PHP lint `final-api`, `67/67` `tests/mail_check.php`, `vite build` `49 modules` trong `569ms` |

### Ảnh bằng chứng nhận thư thật qua Gmail (đã cắt gọn và che thông tin nhạy cảm)

- **Mẫu kích hoạt tài khoản (No13/No14):**
  ![Email kích hoạt tài khoản đã che thông tin cá nhân](t4-a01/01-activation-email.png)
- **Mẫu cấp lại mật khẩu (No12):**
  ![Email cấp lại mật khẩu đã che thông tin cá nhân](t4-a01/02-reset-password-email.png)

## 4. Checklist bàn giao dự kiến (đối chiếu Issue #32)

- [x] Helper [final-api/app/common/mail.php](<../../final-api/app/common/mail.php>) hoàn thiện, không tạo endpoint HTTP gửi email công khai và không ghi DB.
- [x] Mẫu cấu hình [.env.mail.example](<../../.env.mail.example>) và tài liệu [docs/mail-integration.md](<../mail-integration.md>) đầy đủ cho T4-A02 (#33) và T4-A03 (#34).
- [x] Toàn bộ kiểm tra tự động trong [tests/mail_check.php](<../../tests/mail_check.php>) đạt (`67/67`), PHP 8.6.0 lint đạt (`21/21`), hồi quy T2 (`46/46` + `54/54`) và frontend build (`49 modules`) đạt trên commit sửa review.
- [x] Gửi email thật thành công cho cả 2 mẫu (`activation`, `reset`) tới hộp thư thử được phép qua `smtp.gmail.com:587 (tls)`, đã xác nhận hiển thị tiếng Việt UTF-8 trong hộp thư đến, che toàn bộ thông tin nhạy cảm và không commit bí mật vào Git.
- [x] PR liên kết `Closes #32` ([PR #45](https://github.com/Nanromii/team_16_no_1/pull/45)) có CI xanh, được B review và xử lý đầy đủ review, merge vào `main` (`54008be`), smoke bản ghép `main` đạt và Issue `#32` chuyển `Closed`.

## Bổ sung tương thích ở T5-C04

Helper A được batch tái dùng, result thêm delivery_outcome phân biệt DATA rejection/unknown ACK; không viết lại helper hoặc DB trong mail. Hồi quy28/12:71mail/101A02/92A03 PASS;30/12 chạy lại71mail PASS, không rerun A02/A03. Receipt T4 vẫn lịch sử, không inbox reminder mới. A đã review COMMENTED trên2391ed3; PR72/main0005cb6 đã merge, CI HEAD/main2/2 và smoke65+15 PASS. [Contract](<../mail-integration.md>) / [C04](<t5-c04-overdue-reminder.md>); #67 OPEN/In Progress cho live acceptance, không APPROVED/Completed giả.
