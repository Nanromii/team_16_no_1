# Vận hành batch xóa user chưa kích hoạt quá 1 ngày — T5-A02

## 1. Phạm vi và an toàn

- **Issue:** [T5-A02 · #61](https://github.com/Nanromii/team_16_no_1/issues/61) (NC tùy chọn — 1 điểm khối lượng, owner A `@tuan-hoang-le`, reviewer B `@Snowyn-856`).
- **Tệp thực thi:** [delete_inactive_users.php](<../final-api/batch/delete_inactive_users.php>) (gọi [InactiveUserCleanupModel](<../final-api/app/model/inactive_user_cleanup.php>)).
- **Chỉ chạy bằng PHP CLI:** đầu tệp kiểm tra `PHP_SAPI !== 'cli'` và trả `404` ngay trước khi nạp DB hay tạo tệp log. Không tạo giao diện Vue hoặc HTTP endpoint.
- **Đối tượng xóa (UTC+7):** `users` có `status = 0 AND created < NOW() - INTERVAL 1 DAY` (nghiêm ngặt nhỏ hơn 24 giờ trước: bản ghi đúng 24 giờ, dưới 24 giờ, hoặc `status = 1 / 2` luôn được giữ nguyên).
- **Không tự cài/bật lịch chạy:** hướng dẫn cron và Windows Task Scheduler bên dưới chỉ phục vụ vận hành tham khảo; không bật lịch chạy lên môi trường cá nhân hoặc dữ liệu seed trong phạm vi Issue `#61`.

## 2. Chạy thủ công bằng PHP CLI

Thay `<duong-dan-...>` bằng đường dẫn thực tế trên máy vận hành (không đưa đường dẫn máy cá nhân hoặc mật khẩu vào Git):

```powershell
# Xem hướng dẫn tham số
& '<duong-dan-php-8.6.0>\php.exe' -c '<duong-dan-php-local.ini>' final-api/batch/delete_inactive_users.php --help

# Chạy 1 lượt dọn tài khoản chưa kích hoạt quá 24 giờ
& '<duong-dan-php-8.6.0>\php.exe' -c '<duong-dan-php-local.ini>' final-api/batch/delete_inactive_users.php
```

| Exit code | Ý nghĩa |
|---|---|
| `0` | Hoàn tất (`deleted N users`, kể cả `N = 0`). Nếu có tệp ảnh chưa xóa được sau khi DB đã commit, nhật ký ghi kèm `(avatar_cleanup_pending=K)` và `error_log()`. |
| `1` | Lỗi DB / khóa chồng lấn (`overlap_lock_busy`) / FK / log / refcheck sau commit / không xác nhận được `COMMIT`; ghi `ERROR reason=... outcome=... deleted_count=N` vào log nếu còn ghi được, luôn có STDERR/error_log. `outcome=committed` nghĩa DB đã xóa, **không replay để sửa log/ảnh**. |
| `64` | Sai tham số dòng lệnh; xem `--help`. |

## 3. Nhật ký và chính sách bảo mật

- Tệp log cố định tại `final-api/batch/log/delete_inactive_users.log` (đã được `.gitignore` loại trừ qua `*.log`; thư mục `final-api/batch/log/` có sẵn [.htaccess](<../final-api/batch/log/.htaccess>) chặn truy cập web trên Apache; với Nginx cần cấu hình `location ^~ /batch/ { deny all; }`).
- Định dạng dòng log (UTC+7):
  - Thành công: `Y-m-d H:i:s  deleted N users`
  - Lỗi: `Y-m-d H:i:s  ERROR reason=<ma_ly_do> outcome=<rolled_back|unknown|committed|not_started|aborted> deleted_count=N`
- Không ghi email, mật khẩu, `activation_token`, thông tin kết nối DB hay bí mật vào tệp log hoặc `error_log()`.

## 4. Đồng bộ concurrency, dọn avatar và đối soát lỗi

- **Chống chạy chồng lấn:** lấy khóa phiên MySQL `GET_LOCK('no1_delete_inactive_users:' + substr(sha1(DATABASE()), 0, 32), 0)` (58 ký tự, không vượt giới hạn64 của MySQL), giải phóng best-effort trong `finally`.
- **Phối hợp kích hoạt/đăng ký lại T4:** phiên dùng `READ COMMITTED` + `SELECT id, avatar ... ORDER BY id ASC FOR UPDATE` rồi xóa từng ID với điều kiện lặp lại `WHERE id = :id AND status = 0 AND created < NOW() - INTERVAL 1 DAY`. Tài khoản vừa được kích hoạt (`status = 1`) hoặc vừa đăng ký lại (`created` mới) không bao giờ bị xóa nhầm; khóa ngoại `fk_transactions_user` không bao giờ bị tắt.
- **Dọn ảnh đại diện sau commit xác nhận:** chỉ xóa tệp khớp đúng 32 ký tự hex (`.jpg`/`.jpeg`/`.png`/`.gif`) sau khi DB `COMMIT` thành công và kiểm tra chéo không còn tham chiếu ở cả `users` và `classrooms` (bảo vệ ảnh mẫu `seed-*.png` và ảnh dùng chung).
- **Trạng thái `outcome=unknown`:** nếu mất xác nhận `COMMIT`, batch ghi `ERROR reason=commit_failed outcome=unknown deleted_count=0 reconcile_required`, **không báo rollback giả** và **không xóa tệp ảnh** để người vận hành đối soát DB trước khi chạy lại.

### Đối soát vận hành

- Log được mở kiểm tra trước khi nạp DB: không ghi được ngay từ đầu thì dừng trước DELETE. Disk/permission vẫn có thể đổi sau đó; khi log không ghi được, xem STDERR/PHP error log của process, không suy từ thiếu success line rằng DB rollback.
- `outcome=committed deleted_count=N` với `post_commit_cleanup_failed` hoặc `log_write_failed`: DB đã xác nhận commit. Đối chiếu DB/backup và refcheck **cả users/classrooms** trước dọn ảnh thủ công; không chạy lại để hy vọng khôi phục danh sách avatar đã mất khỏi DB. `avatar_cleanup_pending=K` là nợ file sau commit, không là batch rollback.
- `outcome=unknown deleted_count=0`: số0 là số **chưa xác nhận**, không bằng chứng không xóa. Giữ ảnh, kiểm DB trên kết nối mới/backup và theo dõi lỗi trước khi chạy lại.
- Refcheck rồi unlink không phải distributed transaction: endpoint hiện hành tạo basename ngẫu nhiên mới, không nhận basename ảnh cũ từ client. Không có đảm bảo chống writer SQL ngoài ứng dụng gán lại cùng basename giữa refcheck/unlink; cần ngừng writer ngoài ứng dụng khi đối soát. Không tuyên bố crash-safe/DB+FS atomic.
- Lưu log private, giới hạn quyền đọc, rotation/retention theo vận hành local; không đưa scheduler XML/credentials/log vào Git. Apache phải cho phép `.htaccess` hoặc cấu hình deny tương đương; PHP built-in bỏ qua `.htaccess`, không expose log/dev server ra Internet.

## 5. Hướng dẫn cấu hình lịch chạy (tham khảo, không bật sẵn)

### Linux (crontab — mỗi giờ vào phút 0)

```cron
CRON_TZ=Asia/Ho_Chi_Minh
0 * * * * /duong-dan/php -c /duong-dan/php-local.ini /duong-dan/team_16_no_1/final-api/batch/delete_inactive_users.php
```

### Windows / XAMPP (Task Scheduler — lặp mỗi 1 giờ vào phút 0)

1. Mở **Task Scheduler** → **Create Task** (chạy bằng tài khoản hệ thống tối thiểu chỉ có quyền đọc mã nguồn và ghi `final-api/batch/log/` + `final-api/web/avatar/`).
2. Tab **Triggers** → **New** → chọn lặp **Daily**, đánh dấu **Repeat task every: `1 hour`** với **for a duration of: `Indefinitely`**, bắt đầu vào phút `00`.
3. Tab **Actions** → **New** → **Start a program**:
   - **Program/script:** `<duong-dan-php-8.6.0>\php.exe`
   - **Add arguments:** `-c "<duong-dan-php-local.ini>" "<duong-dan-repo>\final-api\batch\delete_inactive_users.php"`
   - **Start in:** `<duong-dan-repo>`
4. Không xuất hay commit tệp cấu hình XML của Task Scheduler hay tệp `.log` vào Git.
