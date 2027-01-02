# Hồ sơ kiểm chứng T5-A02 — NC Batch xóa user chưa kích hoạt quá 1 ngày

- **Issue:** [T5-A02 · #61 — NC Batch xóa user chưa kích hoạt quá 1 ngày](https://github.com/Nanromii/team_16_no_1/issues/61)
- **Milestone:** [T5 — 10/01/2027 (UTC+7)](https://github.com/Nanromii/team_16_no_1/milestone/3)
- **Nhánh:** `feat/t5-a02-inactive-user-cleanup` (đồng bộ từ `main` `ad473d7` sau khi đủ 4/4 điều kiện gate `#41` và `#59`)
- **Người phụ trách:** A — Hoàng Lê Tuấn (`@tuan-hoang-le`)
- **Người review:** B — Vũ Thu Hằng (`@Snowyn-856`)
- **Trạng thái hiện hành:** **In Progress** — đã hoàn tất mã nguồn, kiểm thử cục bộ trên DB dùng một lần (`34/34` T5-A02, `46/46` PHP lint `final-api` + test, `92/92` hồi quy T4-A03, `54` tệp Markdown `0 errors`, `223/223` Node unit, `88 modules` Vite build) và runbook vận hành; chờ mở PR `Closes #61`, CI `2/2` xanh, review B, merge `main` và smoke sau merge.

## 1. Phạm vi triển khai

| Thành phần | Tệp | Vai trò |
|---|---|---|
| Model dọn user | [inactive_user_cleanup.php](<../../final-api/app/model/inactive_user_cleanup.php>) | Transaction UTC+7 + `READ COMMITTED`, `GET_LOCK` chống chồng lấn, `SELECT ... ORDER BY id ASC FOR UPDATE`, xóa từng ID lặp lại điều kiện `status = 0 AND created < NOW() - INTERVAL 1 DAY`, giữ nguyên FK, theo dõi `committed` / `rolled_back` / `unknown`, dọn ảnh 32-hex sau commit xác nhận + refcheck chéo `users`/`classrooms`. |
| CLI Batch | [delete_inactive_users.php](<../../final-api/batch/delete_inactive_users.php>) | Chặn mọi SAPI ngoài `cli` (`404` trước DB/log), hỗ trợ `--help` (`0`), sai tham số (`64`), ghi log `final-api/batch/log/delete_inactive_users.log` (gitignored qua `*.log`), thành công `exit(0)`, lỗi `error_log()` + `ERROR` + `exit(1)`. |
| Bộ kiểm thử cách ly | [inactive_user_cleanup_check.php](<../../tests/inactive_user_cleanup_check.php>) | Kiểm tra biên `25h` / đúng `24h` / `<24h` / `status 1, 2`, chạy lặp, 2-PDO activation/reregister/overlap lock, FK `1451`, bảo vệ `seed-*.png`/ảnh dùng chung `users` & `classrooms`, fault injection `unlink` & `COMMIT` unknown, CLI thật và HTTP `404`. |
| Tài liệu vận hành | [inactive-user-cleanup.md](<../inactive-user-cleanup.md>) | Hướng dẫn CLI, cron Linux (`0 * * * *`), Windows Task Scheduler (không tự bật lịch trên máy/seed). |

## 2. Lệnh kiểm thử cục bộ tái lập (cách ly DB/API/log)

```powershell
$php = 'D:\duong-dan\php-8.6.0\php.exe'
$phpIni = 'D:\duong-dan\php-local.ini'
$env:PATH = 'D:\duong-dan\php-8.6.0;D:\duong-dan\node-v26.14.0-win-x64;' + $env:PATH

# 1. PHP 8.6.0 lint toàn bộ final-api + tests/inactive_user_cleanup_check.php
Get-ChildItem -LiteralPath 'final-api' -Filter '*.php' -Recurse -File | ForEach-Object { & $php -n -l $_.FullName }
& $php -n -l 'tests/inactive_user_cleanup_check.php'

# 2. Tạo DB dùng một lần (không chạm final_course) và bản sao final-api cách ly
$testDb = 'final_course_t5_a02_test'
$mysql = 'D:\duong-dan\mysql.exe'
& $mysql -h 127.0.0.1 -P 3306 -u root --default-character-set=utf8mb4 -e "DROP DATABASE IF EXISTS $testDb; CREATE DATABASE $testDb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
& $mysql -h 127.0.0.1 -P 3306 -u root --default-character-set=utf8mb4 $testDb -e "SOURCE database/schema.sql; SOURCE database/seed.sql;"

$apiCopy = Join-Path $env:TEMP ('no1-api-t5-a02-' + [guid]::NewGuid().ToString('N').Substring(0, 8))
Copy-Item -LiteralPath 'final-api' -Destination $apiCopy -Recurse -Force
$dbCopyPath = Join-Path $apiCopy 'app\common\db.php'
$dbCopyContent = (Get-Content -LiteralPath $dbCopyPath -Raw) -replace "'name'\s*=>\s*'final_course'", "'name' => '$testDb'"
[IO.File]::WriteAllText($dbCopyPath, $dbCopyContent, [Text.UTF8Encoding]::new($false))

try {
    $env:NO1_TEST_DSN = "mysql:host=127.0.0.1;port=3306;dbname=$testDb;charset=utf8mb4"
    $env:NO1_TEST_USER = 'root'
    $env:NO1_TEST_EXPECT_DATABASE = $testDb
    $env:NO1_TEST_API_ROOT = $apiCopy
    & $php -c $phpIni tests/inactive_user_cleanup_check.php
    & $php -c $phpIni tests/register_activate_check.php
} finally {
    Remove-Item -LiteralPath $apiCopy -Recurse -Force -ErrorAction SilentlyContinue
    & $mysql -h 127.0.0.1 -P 3306 -u root -e "DROP DATABASE IF EXISTS $testDb;"
}

# 3. Kiểm tra liên kết tài liệu, unit test frontend và production build (khớp CI)
node tests/docs_check.mjs
node --test final-frontend/tests/*.test.js
npm --prefix final-frontend run build
```

## 3. Bảng kiểm chứng Dự kiến / Thực tế

| Hạng mục kiểm chứng | Nguồn / loại kiểm thử | Kết quả dự kiến | Kết quả thực tế |
|---|---|---|---|
| PHP 8.6.0 lint (`final-api/**/*.php` + `tests/inactive_user_cleanup_check.php`) | CLI tĩnh (khớp CI `PHP lint`) | `0` lỗi cú pháp | **ĐẠT (02/01/2027)** — `46/46` tệp `final-api/**/*.php` + `tests/inactive_user_cleanup_check.php` (`0` lỗi cú pháp) |
| `tests/inactive_user_cleanup_check.php` (biên 25h / đúng 24h / <24h / `status 1, 2`, lặp `0`, 2-PDO activation/reregister/overlap lock, FK `1451`, bảo vệ `seed-*.png`/ảnh dùng chung `users` & `classrooms`, fault injection `unlink` & `COMMIT` unknown, CLI thật `0/1/64`, HTTP `404`, dọn sạch DB/tệp) | PHP 8.6.0 CLI + 2-PDO + CLI subprocess + HTTP loopback `php -S` + fault injection có nhãn trên DB dùng một lần `final_course_t5_a02_test` & `NO1_TEST_API_ROOT` cách ly | Toàn bộ assertion đạt, DB/tệp trở về nguyên trạng | **ĐẠT (02/01/2027)** — **34/34 PASS** (gồm CLI thật `2027-01-02 21:49:57  deleted 1 users`, `deleted 0 users`, `ERROR` exit `1`, HTTP `GET`/`POST` `404`, dọn sạch DB tạm & thư mục copy) |
| Hồi quy `tests/register_activate_check.php` (T4-A03) | PHP 8.6.0 CLI + HTTP loopback cách ly | Toàn bộ pass, không ảnh hưởng đăng ký/kích hoạt T4 | **ĐẠT (02/01/2027)** — **92/92 PASS** |
| Kiểm tra liên kết Markdown (`node tests/docs_check.mjs`) | Node 26.14.0 | `0 errors` trên toàn bộ tệp `.md` | **ĐẠT (02/01/2027)** — `54 Markdown files; 1485 local targets; 155 fragments; 0 errors` |
| Unit test frontend + production build (`node --test`, `vite build`) | Node 26.14.0 (khớp CI `Frontend build`) | Toàn bộ pass, build sạch không lỗi | **ĐẠT (02/01/2027)** — **223/223 PASS** (`0 fail`, `0 skipped`), Vite build **88 modules transformed** (`2.06s`) |
| CI GitHub (`PHP lint`, `Frontend build`) trên HEAD PR & sau merge `main` | GitHub Actions | `2/2` xanh | *Chờ mở PR* |

## 4. Giới hạn đã ghi nhận

- Kiểm thử cạnh tranh sử dụng 2 kết nối PDO và tiến trình con cục bộ trên MariaDB 10.4; chưa kiểm thử trên Oracle MySQL hay mô phỏng rút điện/ngắt mạng vật lý khi `COMMIT`.
- Không tự cài hoặc bật cron/Windows Task Scheduler trên máy kiểm thử; chỉ xác minh lệnh CLI tay và đường dẫn hướng dẫn.

## 5. Checklist bàn giao Issue #61

- [x] `final-api/batch/delete_inactive_users.php` và `final-api/app/model/inactive_user_cleanup.php` vượt qua toàn bộ `tests/inactive_user_cleanup_check.php` (`34/34`), PHP lint (`46/46` + test) và hồi quy T4-A03 (`92/92`).
- [x] Runbook [inactive-user-cleanup.md](<../inactive-user-cleanup.md>) ghi đầy đủ CLI, cron mỗi giờ phút 0, Windows Task Scheduler (không tự bật lịch, không commit log/config) và vượt qua `node tests/docs_check.mjs` (`0 errors`).
- [x] Không lọt bí mật, đường dẫn cá nhân hay tệp `.log` vào Git.
- [ ] PR từ `feat/t5-a02-inactive-user-cleanup` có `Closes #61`, CI `2/2` xanh trên HEAD cuối, nhận review từ B (`@Snowyn-856`), xử lý góp ý (nếu có), merge `main` và smoke sau merge đạt.
