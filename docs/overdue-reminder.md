# Vận hành batch nhắc trả quá hạn — T5-C04

> **Đối chiếu GitHub30/12 sau PR76:** #67 đã Closed thủ công lúc17:21:45UTC+7; không có bằng chứng live mới. Các câu OPEN ở snapshot dưới là trạng thái trước thao tác đó; live inbox/Completed vẫn chưa đủ, không tự reopen/tick/gửi mail trong audit C03.

## 1. Phạm vi và an toàn mặc định

Issue [#67](https://github.com/Nanromii/team_16_no_1/issues/67), owner C, reviewer A. NC tùy chọn sau C-BB hoàn tất, không chặn nghiệm thu BB. [CLI](<../final-api/batch/remind_overdue.php>) không có UI/endpoint HTTP; GET/POST qua web trả404 trước DB/log. Mặc định **dry-run**. Không chạy lệnh `--send` hoặc bật scheduler chỉ vì đọc hướng dẫn này; cần owner xác nhận SMTP và từng recipient.

Điều kiện DB UTC+7: user `status=1`, lượt `returned_date IS NULL`, `end_transaction_plan < NOW()` và `reminded_at IS NULL OR reminded_at < NOW()-INTERVAL 1 DAY`. Đây là **cửa sổ trượt24h**, không reset theo ngày lịch: gửi08:00 thì13:00 cùng ngày không gửi lại; đúng24h vẫn chưa đủ, phải lớn hơn24h. Chỉ gộp các lượt đủ điều kiện của cùng user thành1email/lần chạy. Không lọc `available_flag`: thiết bị đang hỏng nhưng có lượt mở quá hạn vẫn phải nhắc theo spec.

Không migration: dùng `transactions.reminded_at` đã có trong [schema](<../database/schema.sql>). Email có mã/tên thiết bị, tên phòng/tòa, hạn trả UTC+7 và số ngày/giờ/phút/giây quá hạn; HTML escape mọi dữ liệu, text/plain đi kèm. Chặn địa chỉ `.invalid` và header injection bằng helper mail A. Không sửa ảnh hoặc business `updated` của lượt mượn.

## 2. Cấu hình local

- PHP8.6.0 CLI, `pdo_mysql`, `mbstring`; `openssl` cho TLS/SSL. Dùng cùng [DB local](<../database/README.md>) và [SMTP ngoài Git](<mail-integration.md>). Không sửa schema/seed/runtime toàn máy.
- Tạo **thư mục state riêng ngoài repo và ngoài mọi webroot**, chỉ tài khoản batch được đọc/ghi; Linux quyền0700, Windows ACL giới hạn đúng service account. Operator tự tạo, batch không âm thầm chọn thư mục tạm. Không xóa/rotate journal pending khi dọn log.
- `NO1_REMINDER_STATE_DIR`: đường dẫn tuyệt đối tới thư mục state đó. Mọi lần chạy/các host cùng DB **phải dùng cùng state storage bền vững**; không đổi sang thư mục rỗng để né pending. Khuyến nghị một host vận hành; nếu nhiều host thì cần filesystem chia sẻ có exclusive-create/fsync đáng tin cậy và cùng ACL. Chưa chứng minh power-loss/NFS durability.
- `NO1_REMINDER_ALLOWED_RECIPIENTS`: danh sách địa chỉ được owner cho phép, phân cách dấu phẩy; không wildcard. Mỗi địa chỉ được validate trước chạy. User đủ điều kiện nhưng không trong allowlist: log ID `recipient_not_allowed`, không SMTP/marker, exit2; vẫn tiếp tục user khác. Không in email thật lên terminal/log/GitHub.
- `NO1_MAIL_*` như [mail guide](<mail-integration.md>); process environment ưu tiên hơn cấu hình local. Không chép secret vào cron args/Git. Test trên DB/API disposable, không đổi email seed trong DB cần giữ chỉ để gửi thử.
- Runtime log cố định tại [batch/log](<../final-api/batch/log/.htaccess>): `remind_overdue.log` (Git ignore). Cho batch account quyền ghi; **deny toàn bộ `/batch/` và log ở web server**. Apache có `.htaccess` deny log nhưng cần `AllowOverride AuthConfig`; Nginx cần `location ^~ /batch/ { deny all; }`. PHP built-in không đọc `.htaccess`, chỉ dùng loopback phát triển, không public hoặc coi nó là production protection.

## 3. Chạy tay và exit code

Từ gốc repository, runtime/ini đúng theo [setup](<development-setup.md>):

```powershell
& $php -c $phpIni final-api/batch/remind_overdue.php --help
& $php -c $phpIni final-api/batch/remind_overdue.php
& $php -c $phpIni final-api/batch/remind_overdue.php --dry-run
# Chỉ sau khi owner xác nhận cấu hình và recipient, đặt env cục bộ trong terminal riêng:
$env:NO1_REMINDER_STATE_DIR = '<private-state-directory-outside-webroots>'
$env:NO1_REMINDER_ALLOWED_RECIPIENTS = '<owner-authorized-address>'
& $php -c $phpIni final-api/batch/remind_overdue.php --send
```

Dry-run quét/recheck dưới khóa, log user ID/transaction IDs/số lượt đủ điều kiện, **không mở SMTP, không marker/journal**, không chứng minh recipient được phép hoặc inbox hoạt động. Nó vẫn có thể tạo log và giữ khóa DB ngắn hạn.

| Exit | Ý nghĩa / hành động |
|---|---|
| `0` | Hoàn tất (kể cả0email); dry-run không tương đương đã gửi |
| `1` | Fatal DB/log/state/SMTP-config; log `reason` theo phase, dừng và đối soát, không tự retry |
| `2` | Partial: ít nhất1user invalid/not-allowed/SMTP lỗi/pending; tiếp tục các user khác; xem ID/outcome |
| `3` | Batch khác đang giữ GET_LOCK; không gửi; chờ người vận hành xem run đang chạy, không kill tùy tiện |
| `64` | Sai CLI argument; xem `--help` |

Log `Y-m-d H:i:s  sent N emails` hoặc `ERROR ...`, UTC+7; có `ATTEMPT`, `SMTP accepted marker_pending`, `SENT accepted marker_committed` và IDs để đối soát, không địa chỉ/body/secret/SQL exception. `N` là số **SMTP accepted**, không cam kết đã tới inbox; lỗi DB sau DATA250 vẫn có thể ghi `sent 1 emails` cùng fatal/marker uncertain. Nếu file log không ghi được, stderr+exit1; tuyệt đối không tiếp tục gửi không có journal/log chuẩn bị.

## 4. Chống overlap, cạnh tranh và giới hạn atomicity

[Model batch](<../final-api/app/model/overdue_reminder.php>) lấy MySQL `GET_LOCK` tên theo DB, timeout0, giữ trên cùng PDO tới `finally`/connection close. `RELEASE_LOCK` trong `finally` là best-effort: lỗi disconnect không được che ngoại lệ gốc cần đối soát; server tự giải phóng session lock khi connection đóng. Không dùng file-lock local để giả ngăn overlap nhiều host. MariaDB10.4 đã kiểm; Oracle MySQL chưa kiểm.

Mỗi user: transaction READ COMMITTED → shared lock user → kiểm status → khóa các transaction IDs → câu đọc mới recheck returned/due/cooldown sau mọi chờ khóa → dựng email → allowlist → tạo journal bằng exclusive-create + fflush/fsync → SMTP một lần → chỉ UPDATE IDs có trong email → COMMIT → mới gỡ journal. Metadata thiết bị/phòng dùng nonlocking read, không lấy device lock sau user để tránh đảo thứ tự khóa của BB return. Return/status thắng khóa trước thì bị loại; nếu batch thắng khóa thì thao tác return/lock-account chờ tới SMTP/marker kết thúc, không tuyên bố dữ liệu bất biến ngoài transaction. SMTP timeout áp từng socket operation, không deadline toàn phiên: batch lớn/máy SMTP chậm có thể giữ khóa lâu và làm BB chờ. Vận hành chọn timeout hợp lý, quan sát log, dừng điều tra nếu kéo dài; không tự nới DB timeout hay kill dịch vụ dùng chung.

SMTP và DB/filesystem **không atomic, không exactly-once**:

| Outcome | Marker / journal | Xử lý |
|---|---|---|
| Validation/config/connect trước DATA hoặc SMTP explicit4xx/5xx | Không marker; journal được gỡ sau known rejection/rollback | Ghi lỗi, tiếp tục user khác; sửa nguyên nhân rồi operator chạy lại có chủ đích |
| DATA250, QUIT EOF/reject/timeout | Marker commit bình thường, gỡ journal | Không resend chỉ vì QUIT |
| Ghi payload/mất DATA ACK/timeout ACK/exception transport không rõ | Không marker; **giữ pending journal** | Không tự gửi lại; user đó bị chặn cả lần chạy kế tiếp |
| DATA250 rồi SQL/COMMIT/log/journal cleanup lỗi | Marker có thể đã commit hoặc chưa; **giữ journal nếu còn** | Fatal/log accepted-marker-uncertain; đối chiếu DB/SMTP trước hành động |
| Crash sau exclusive-create trước SMTP/marker | Journal có thể không đầy đủ, vẫn tồn tại/chặn | Bảo thủ dừng gửi user đó; không suy rằng file hỏng là chưa gửi |

Mất DB connection có thể giải phóng GET_LOCK trước khi SMTP kết thúc; shared journal là lớp fail-closed cần giữ giữa các runner. Không chạy hai bản deploy khác state storage. `fsync` file không chứng minh directory entry hoặc disk/controller đã bền vững qua mất điện; backup/journal retention/quy trình đối soát là trách nhiệm vận hành, không tự bảo đảm distributed exactly-once.

### Đối soát rồi chạy lại

1. Tạm dừng **lịch batch này**, xác nhận không runner đang gửi/giữ lock; không kill MySQL/web/app.
2. Tra log UTC+7 theo user ID, transaction IDs, attempted_at trong journal; xem SMTP relay/provider delivery trace và inbox được cho phép. Không upload secret/email/body lên GitHub.
3. Đọc marker/returned/status hiện hành. **Không đủ bằng chứng thì giữ journal** và xử lý thủ công, không bấm retry/đổi state-dir để gửi lại.
4. Nếu chứng minh SMTP đã accepted nhưng marker chưa lưu: operator có quyền DB đối chiếu đúng IDs trong journal rồi quyết định đặt `reminded_at` theo thời điểm accepted (không đánh dấu cả các lượt mới). Không sửa returned/business data; ghi biên bản. Nếu chứng minh chưa gửi/rejected thì không tăng marker.
5. Sau khi quyết định có chứng cứ và không runner còn chạy, operator lưu archive journal an toàn rồi mới gỡ đúng file pending của user. Không có `--force`/`--retry-unknown` hoặc script SQL reset hàng loạt.
6. Dry-run kiểm tra lại rồi chạy `--send` có chủ đích. Lần chạy sau tự recheck current user/returned/due/cooldown, không replay email cũ.

## 5. Lịch 08:00 và13:00 (chỉ hướng dẫn, chưa bật)

### Linux cron

Operator review, cấu hình OS timezone `Asia/Ho_Chi_Minh` hoặc dùng `CRON_TZ` **chỉ khi cron implementation hỗ trợ**. Cron không tự đọc terminal profile: env SMTP/allowlist/state phải được nạp trong wrapper/config private của service account. Dùng đường dẫn PHP/ini/script tuyệt đối và cwd cố định; không truyền password trong command line.

```cron
CRON_TZ=Asia/Ho_Chi_Minh
0 8,13 * * * /private/no1-reminder-wrapper
```

Wrapper private (điền đường dẫn, quyền0700; config env0600 do operator tạo):

```sh
#!/bin/sh
set -eu
. /private/no1-reminder.env
cd /srv/no1
exec /opt/php86/bin/php -c /private/php-cli.ini /srv/no1/final-api/batch/remind_overdue.php --send
```

Config phải `export` các biến đã duyệt. Khi rehearsal thay `--send` bằng `--dry-run`, không tự cài crontab trong tác vụ này. Journal tồn đọng phải alert/operator xem; không cấu hình tự retry exit1/2.

### Windows Task Scheduler / XAMPP

Tạo task thủ công dưới account giới hạn, hai daily trigger **08:00** và **13:00**, Windows timezone UTC+7. Program là PHP8.6 CLI portable (không vô tình PHP8.2 XAMPP); Arguments `-c "<private-ini>" "<absolute-repo>/final-api/batch/remind_overdue.php" --send`; Start in là repo root. Nạp env private đúng task account (hoặc wrapper PowerShell private), không đưa SMTP password vào arguments/history. Chọn **Do not start a new instance**, bỏ automatic restart-on-failure, không bật missed-run/retry tùy tiện. GET_LOCK/journal vẫn cần ngay cả có setting này. Chạy dry-run thủ công trước, xem Last Run Result/log và quyền file; chỉ owner bật lịch sau review/live acceptance.

## 6. Kiểm thử và live inbox acceptance

[PDO/process/TCP suite](<../tests/overdue_reminder_check.php>) cần DB **mới/rỗng** `final_course_t5_c04`, chỉ schema (không seed), loopback port khác3306. Set `NO1_TEST_DSN`, optional `NO1_TEST_USER/PASS`. Test user cần DML/DDL trigger trên đúng DB và `PROCESS` để quan sát `INNODB_LOCK_WAITS` trong instance **thử riêng**. Không cấp PROCESS toàn production để chạy test. Suite còn ngắt đúng session test bằng `KILL CONNECTION` sau SMTP double accepted để kiểm exception/journal/no-resend; chỉ chạy trên instance riêng và account có quyền ngắt connection của chính mình, không kill dịch vụ hoặc session ứng dụng. API/DB/ini/session/state ngoài repo, không writer khác trên cùng fixture. [CLI/HTTP suite](<../tests/overdue_reminder_cli_check.php>) nhận API-copy root, hash3file source trước chạy, config DB copy trỏ đúng DB đó; HTTP18074 phải trống. Cả hai suite cleanup đúng IDs/file của fixture, không reset AUTO_INCREMENT. Loopback SMTP chỉ `.test`, không Internet/inbox.

```powershell
$env:NO1_TEST_DSN = 'mysql:host=127.0.0.1;port=<private-port>;dbname=final_course_t5_c04;charset=utf8mb4'
& $php -c $phpIni tests/overdue_reminder_check.php
& $php -c $phpIni tests/overdue_reminder_cli_check.php '<disposable-api-copy>'
& $php -c $phpIni tests/mail_check.php
node --test final-frontend/tests/*.test.js
npm --prefix final-frontend run build
```

**Trạng thái30/12/2026:** [PR72](https://github.com/Nanromii/team_16_no_1/pull/72) đã merge code/test/runbook vào main`0005cb6` lúc16:59:51UTC+7, A review COMMENTED và fix RELEASE_LOCK/regression969227d đã xử lý. [CI HEAD PR](https://github.com/Nanromii/team_16_no_1/actions/runs/52726165712) + [CI exact-main](https://github.com/Nanromii/team_16_no_1/actions/runs/52726307815) đều SUCCESS2/2; smoke exact-main **65reminder+15CLI/HTTP PASS**, fixture sạch/DB thử riêng đã dừng. Lượt trước merge30/12 còn có71mail/165unit/build82/PHP70lint PASS; không cộng thành kết quả smoke mới hoặc nhận rerun A02/A03. [Nguồn/matrix](<checkpoints/t5-c04-overdue-reminder.md>).

Merge kỹ thuật **không** nghiệm thu gửi nhận thật: #67 Closed thủ công nhưng live acceptance còn thiếu, không Completed, không bật lịch hoặc gửi SMTP Internet. Lượt docs hậu merge chỉ đồng bộ bằng chứng, không chạy live.

Live receipt **chưa chạy**: owner cung cấp recipient được phép + SMTP private; dùng DB disposable với1user hoạt động và2lượt quá hạn2giờ, allowlist đúng người, `--send`1lần rồi mở inbox xác minh subject/bảng/UTF-8. Chạy lại ngay phải0mail; đổi1lượt returned/khóa user không gửi; không ép resend bằng reset marker trên dữ liệu thật. Lưu kết quả đã che địa chỉ/secret và source SHA, không ghi receipt trước khi thật sự mở inbox. Kết quả/checkbox hiện hành tại [checkpoint](<checkpoints/t5-c04-overdue-reminder.md>).
