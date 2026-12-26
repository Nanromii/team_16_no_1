# Thiết lập môi trường phát triển

## 1. Phạm vi và phiên bản

Backend dùng **PHP thuần + PDO**, theo Model–Controller; frontend dùng Vue/Vite. Không cài framework PHP, ORM, router backend hoặc công cụ container để chạy bộ nền này.

| Thành phần | Mốc của dự án | Máy kiểm tra ngày 10/12/2026 |
|---|---|---|
| PHP | 8.6.0 | XAMPP 8.2.12; bản 8.6.0 portable chạy riêng |
| Node.js | 26.14.0 | PATH đang là 24.22.3; bản 26.14.0 portable chạy riêng |
| npm | Theo runtime Node | 11.21.3 với Node 26.14.0 |
| Vue / Vite / plugin Vue | 3.5.47 / 8.4.1 / 6.1.1 | Cài theo lockfile và build thành công |
| Database | MySQL qua PDO; đề không chốt phiên bản | XAMPP cung cấp **MariaDB 10.4.32**, không phải Oracle MySQL |

Chạy được trên PHP XAMPP 8.2 **không phải** xác nhận đạt mốc PHP 8.6.0 của đề. Không đổi mốc dự án, bỏ `engine-strict`, nâng/hạ dependency hoặc thay PHP trong XAMPP để né lỗi môi trường. CI vẫn kiểm tra PHP 8.6.0 và Node 26.14.0.

Mỗi thành viên cần tự chạy lại trên máy mình. Không đưa đường dẫn cài đặt riêng, mật khẩu MySQL thật hoặc thông tin SMTP lên Git.

## 2. Kiểm tra XAMPP trên Windows

Mở PowerShell ở gốc repository. Đặt `$xampp` theo thư mục chứa `php`, `mysql`, `apache` trên máy của bạn; máy kiểm tra dùng:

```powershell
$xampp = 'D:\Tools\xampp\data'
& "$xampp\php\php.exe" --version
& "$xampp\php\php.exe" --ini
& "$xampp\php\php.exe" -m
& "$xampp\mysql\bin\mysql.exe" --version
node --version
npm --version
```

PHP cần `PDO`, `pdo_mysql`, `mbstring`, `fileinfo` (upload No3) và `intl` (chuẩn hóa NFC No3); harness HTTP còn dùng `curl`. Chỉ kiểm tra và báo phần thiếu; không chép DLL từ phiên bản PHP khác vào XAMPP.

Trong XAMPP Control Panel, bật **MySQL**. `mysql.exe --version` là phiên bản **client**; xác nhận server bằng:

```powershell
& "$xampp\mysql\bin\mysql.exe" --protocol=TCP --host=127.0.0.1 --port=3306 --user=root --password --execute="SELECT VERSION(), @@version_comment;"
```

`--password` yêu cầu nhập tương tác; nếu MySQL local chưa đặt mật khẩu thì nhấn Enter. Không ghi mật khẩu thật vào lệnh hoặc tài liệu. Không khởi động thêm server khi cổng 3306 đã có dịch vụ, không reset mật khẩu/root hay xóa database để giải quyết lỗi kết nối.

## 3. Chọn đúng runtime mà không thay XAMPP

### PHP

- Có thể dùng PHP XAMPP để kiểm tra khả năng tương thích, nhưng bản chạy nghiệm thu phải đạt yêu cầu phiên bản.
- Để giữ nguyên XAMPP/Apache, dùng PHP 8.6.0 Windows portable ở thư mục riêng và chạy PHP built-in server. Database vẫn là MariaDB của XAMPP.
- Runtime portable phải lấy từ nguồn chính thức và kiểm tra checksum; tham khảo [bản kiểm tra bộ khung](<scaffold-check.md#L15-L27>). Không commit runtime vào repository.
- Dùng cấu hình riêng, không sửa cấu hình PHP/Apache toàn máy. Ví dụ tạo một cấu hình **local ngoài Git** với nội dung sau, thay đường dẫn extension bằng đường dẫn thực:

```ini
extension_dir="D:/duong-dan/php-8.6.0/ext"
extension=pdo_mysql
extension=mbstring
extension=fileinfo
extension=intl
; extension=curl ; Bật thêm khi chạy harness HTTP.
date.timezone=Asia/Ho_Chi_Minh
upload_max_filesize=8M
post_max_size=12M
display_errors=Off
log_errors=On
```

Đây là trần kỹ thuật cho phần BB một ảnh, không thay thế giới hạn 2 MB/5 MB và MIME trong đặc tả. NC nhiều ảnh chưa triển khai; chỉ điều chỉnh trần request sau khi có nhu cầu được nhóm xác nhận.

```powershell
$php = 'D:\duong-dan\php-8.6.0\php.exe'
$phpIni = 'D:\duong-dan\php-local.ini'
& $php -c $phpIni --version
& $php -c $phpIni -m
& $php -c $phpIni -S 127.0.0.1:8000 -t final-api
```

### Node và frontend

Dùng Node **26.14.0** bằng công cụ quản lý phiên bản hoặc runtime portable. Nếu dùng portable, thêm thư mục runtime vào PATH **chỉ trong terminal hiện tại**:

```powershell
$env:PATH = 'D:\duong-dan\node-v26.14.0-win-x64;' + $env:PATH
node --version
npm --version
Set-Location final-frontend
npm ci
npm ls --depth=0
npm run build
npm run dev
```

Không dùng `npm install` để cập nhật lockfile chỉ vì máy đang chạy sai Node. Không cần cài Vue/Vite toàn cục.

## 4. Chạy hai dịch vụ

Từ gốc repo, terminal backend cho kiểm tra XAMPP:

```powershell
& "$xampp\php\php.exe" -S 127.0.0.1:8000 -t final-api
```

Terminal frontend dùng Node 26.14.0:

```powershell
Set-Location final-frontend
npm run dev
```

- Frontend: `http://127.0.0.1:5173`.
- Backend: `http://127.0.0.1:8000`.
- API mẫu: `http://127.0.0.1:8000/app/controller/announcement.php`.
- Backend root trả 404 là bình thường: chưa có trang index/router ứng dụng.
- Không cần chép source vào `htdocs` hoặc đổi Apache VirtualHost; PHP CLI của XAMPP đủ để chạy smoke test. Apache hiện có không bị sửa hoặc khởi động lại.
- Dùng nhất quán `127.0.0.1` ở cả Vue/PHP để cookie cùng host. Port frontend **5173** nằm trong CORS của starter; preview 4173 không có trong allowlist.
- Sau khi có SQL của bộ nền, cần import trước khi thử API mẫu. HTTP 500 không được xem là kiểm tra kết nối thành công.
- Dừng dev server bằng Ctrl+C khi kiểm tra xong. Không dừng dịch vụ/tiến trình do người khác mở.

## 5. Múi giờ và giới hạn

Starter `api_init()` đặt PHP timezone `Asia/Ho_Chi_Minh`; cấu hình XAMPP mặc định của máy kiểm tra là `Europe/Berlin`. Không suy ra SQL session cũng tự chuyển theo PHP: mỗi kết nối PDO nghiệp vụ cần `SET time_zone = '+07:00'` trước khi dùng `NOW()`/ghi ngày giờ. Quyết định này phải được các Model/Controller tương lai dùng thống nhất, không sửa lại tệp starter.

Kết quả bộ nền ngày10/12 và các smoke19a954f/ngày21–23/12 tại checkpoint là **lịch sử đúng SHA**, không rerun ALL01. **Snapshot ALL0126/12:** main ban đầu `1f70f5e`, #32–40 Closed và PR43/44/45/46/47/49/50/53/55 merged theo điều phối; C03/B03/History/A02/A03 đã có thật trên main. #37 thiếu smoke exact-main/AC cuối trong body còn đối chiếu, #41 vẫn blocked chờ audit/fix/test, `test/t4-integration` chưa PR. Review nguồn COMMENTED/comment không APPROVED; T5/profile/dashboard/NC chưa done.

**Đo/runtime ALL01 mới:** PHP8.6.0/Node26.14.0/Vue3.5.47/MariaDB10.4.32, instance thử riêng43361, DB3306 không đụng. npm ci exact PASS, unit144 baseline trước fixes PASS; Auth46/login54/upload48 và database142 PASS mới. Loan outcome23 injected + tệp test thật PASS, **không real network disconnect**. B03 HTTP/PDO/CGI4132792 PASS lần đầu nhưng copy chưa đủ fixes A/Classroom song song nên chưa final toàn patch; B03 browser49 PASS mới (Unicode100emoji/101reject/NFC). Những suite/lint/build/final rerun khác **đang chạy/chưa xác nhận tại ALL01** theo [ma trận](<../PROGRESS.md>), không lấy số lịch sử thay mới. Không nhận SMTP live mới; receipt cũ giữ nhãn lịch sử.

Checker schema yêu cầu DB thử tên được allowlist (`final_course` hoặc `final_course_test*` theo source); lần ALL01 dùng DB **fresh final_course trong isolated43361**, không nới guard B03 hoặc dùng DB3306. Config API copy phải UTF-8 **không BOM** để tránh output trước header; lỗi BOM private config ban đầu đã xử lý là lỗi dựng harness, không kết luận app bug. Không cài runtime/harness vào dependency app hoặc ghi secret/config/cookie/log ra Git.

C03 dùng cùng PHP8.6.0/Node26.14.0/Vue3.5.47 theo lockfile, không migration/seed/extension/dependency mới. Dùng API/session/tệp/DB **riêng**; lần21/12 MariaDB10.4.32 riêng port43340, không chạm DB3306. Cách tái lập và cleanup: [checkpoint C03](<checkpoints/t4-c03-borrow-return.md>). Giới hạn JSON413 của SAPI ở mục6 vẫn áp dụng; không tăng trần PHP để né test.

## 6. Server nghiệm thu upload và giới hạn PHP built-in

PHP 8.6 built-in (`php -S`) dùng được cho luồng thông thường, nhưng có thể trả **HTML 413 trước controller** khi multipart vượt `post_max_size`; không coi HTTP status 413 đơn lẻ là đạt hợp đồng JSON. Bộ B03 đã kiểm chứng đầy đủ bằng **Apache 2.4.58 riêng + PHP 8.6 CGI**, cùng source, `post_max_size=12M`, `upload_max_filesize=8M`, không tăng/vô hiệu trần PHP. Xem [cấu hình chạy lại](<checkpoints/t2-b03-classroom-create.md#chạy-lại>).

- Dùng cấu hình Apache riêng ngoài Git, bind loopback, DocumentRoot là API copy trỏ DB thử riêng; không sửa/restart Apache/XAMPP của người khác.
- Bật `actions`, `alias`, `cgi`, `env`, `mime`, `authz_core`; `ScriptAlias` tới PHP CGI 8.6, `Action`/`AddHandler` cho `.php`, `PHPRC` trỏ ini riêng. Trần body Apache phải lớn hơn trần PHP (ví dụ **16 MiB** so với PHP **12 MiB**) để PHP/controller trả envelope.
- Bật `intl` để NFC trước count/lưu giống Vue; `curl` cho harness HTTP. CLI và API copy dùng cùng `session.save_path`, trần request và DB. Không đưa ini/credentials thật vào Git.
- Kiểm tra `12 MiB + 1 byte` → **413 JSON chuẩn**, không có record/file mới; file vượt 2 MiB nhưng dưới trần request → **422 errors.avatar**. Máy triển khai khác phải kiểm lại SAPI/proxy, không suy từ môi trường này sang Nginx/built-in bất kỳ.

Tài khoản seed chỉ dùng local. Người mới clone đăng nhập bằng form `#/login`; không cần tạo cookie/phiên fixture để demo. Fixture CLI trong checkpoint cũ chỉ là lịch sử kiểm thử helper trước A02.


**Sổ kết quả ALL01 hiện hành:** xem [ma trận và sổ rerun trong PROGRESS](<../PROGRESS.md>). Số test cũ ở checkpoint giữ đúng ngày/SHA; kết quả đang chạy không tự biến thành PASS. Technical local PASS không phải nghiệm thu/approval/merge/Closed ALL01.

**Frontend final ALL01 mới:** Register uncertain lock/no replay/strict200valid/create201matchedemailstatus0/clear password+File/Unicode guards đã có **153/153 unit PASS**, production **build79modules PASS**. Unit144 baseline/152 intermediate không cộng với153. Không browser A E2E/live Gmail mới; backend/browser pending khác theo [sổ ALL01](<../PROGRESS.md>).

**ALL01 kết quả cuối đã xác nhận thêm:** PHP8.6 lint **61 files PASS** (app+tests+database), frontend **153/153 PASS**, production **build79modules PASS**, **No7 HTTP644/browser34 PASS mới**, C03 **427 HTTP/assertions +28 browser PASS mới**. No16/B03fullfinal/Historybrowser/#37exact-main smoke vẫn **đang chạy/chưa xác nhận tại ALL01**, không nhận kết quả lịch sử thay mới; [sổ tổng](<../PROGRESS.md>). #41 chưa PR/review/merge/Closed, không tick nghiệm thu.

### Account browser ALL01 (fixture local, không gửi SMTP)

Sau khi đã dựng API copy/DB disposable theo guard B02/B03, chạy `php tests/t4_accounts_browser_fixture.php <apiCopy> create`, đưa JSON trả về vào `NO1_ACCOUNT_FIXTURE`; cấu hình `NO1_PLAYWRIGHT_MODULE`, `NO1_CHROME_PATH`, rồi `node final-frontend/tests/t4-accounts.browser.mjs`. Trong `finally`, chạy `php tests/t4_accounts_browser_fixture.php <apiCopy> cleanup <active.id> <pending.id>`. Không log token fixture lên GitHub. Test không gọi final register/reset SMTP, nên không phải bằng chứng live mail. Các snapshot suite phải chạy tuần tự, không tạo fixture browser trong khi suite đang kiểm snapshot DB/files.
