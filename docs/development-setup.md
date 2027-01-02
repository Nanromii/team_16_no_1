# Thiết lập môi trường phát triển

> **Hiện trạng 02/01/2027 (UTC+7):** toàn bộ feature BB đã có trên main, gồm No15 qua PR77/main `1dfcb7f`/#59 Closed và Tổng quan qua PR70/#60 Closed. T5-ALL01 #69 đang kiểm chứng tích hợp/hồ sơ, **chưa Completed** trước review/CI/merge/smoke/Closed. CSV PR80 đã merged main `99ed16d`/#64 Closed; không còn PR77/80 OPEN. Batch #61 đã triển khai trên [PR84](https://github.com/Nanromii/team_16_no_1/pull/84), In Progress review/test/docs, chưa merge/smoke main/Closed; live inbox #67 vẫn thiếu (Closed thủ công không đủ nghiệm thu). Viewer PR83 đã merge main `ad473d7`, #68 Closed; không nhận smoke mới của viewer trong lượt batch này. [Ma trận trạng thái, kết quả mới và giới hạn](<checkpoints/t5-final-acceptance.md>). Nghiệm thu sau toàn bộ NC theo [T5-ALL02 #81](https://github.com/Nanromii/team_16_no_1/issues/81), không chặn BB.

> **T5-B01 — 30/12/2026:** profile NC post24M/max_file_uploads20/Apache32M dưới đây đã kiểm bằng PHP8.6CGI:10×2MiB thành công, quá24M trả JSON413. [Matrix/lệnh/cleanup](<checkpoints/t5-b01-device-multi-image-create.md>); giữ profile BB12M riêng, không thay XAMPP hay mốc runtime. B01 đã merge PR73/main `db79eeb` / #62 Closed.

> **Snapshot lịch sử 30/12/2026 UTC+7 (trạng thái mới xem đầu tài liệu):** [T5-C01 #60](<checkpoints/t5-c01-admin-overview.md>) Completed/main1297af4, #60 Closed. [T5-C04 #67](<checkpoints/t5-c04-overdue-reminder.md>) **đã merge kỹ thuật, In Progress nghiệm thu**: [PR #72](https://github.com/Nanromii/team_16_no_1/pull/72) merged main`0005cb6`; A review COMMENTED, CI HEAD/main SUCCESS2/2, smoke exact-main **65 reminder +15 CLI/HTTP PASS**. **Live inbox chưa nghiệm thu; #67 Closed thủ công, live acceptance chưa đủ/chưa Completed; không bật lịch/gửi thật.** [Runbook](<overdue-reminder.md>). Các snapshot T2/T4/T5/B01, số test và checkbox lịch sử bên dưới giữ đúng thời điểm; không phải rerun hoặc trạng thái C04 hiện tại.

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

PHP cần `PDO`, `pdo_mysql`, `mbstring`, `fileinfo` (upload) và `intl` (chuẩn hóa NFC, gồm No15 trên PR77); harness HTTP còn dùng `curl`. No15 đổi mật khẩu yêu cầu `argon2id` trong `password_algos()` như đăng ký No13; không đổi runtime/CI để né yêu cầu này. Chỉ kiểm tra và báo phần thiếu; không chép DLL từ phiên bản PHP khác vào XAMPP.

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
post_max_size=32M
max_file_uploads=20
max_input_time=120
max_execution_time=120
memory_limit=256M
display_errors=Off
log_errors=On
```

Profile mặc định ở trên là **NC kết hợp B01+C02**: `post_max_size=32M`, `max_file_uploads=20` (≥11 cho B01, ≥6 cho C02), proxy/Apache40MiB. Đủ cả10×2MiB thiết bị và5×5MiB mượn, không đổi giới hạn nghiệp vụ từng ảnh.

Nếu chỉ chạy **profile BB một ảnh**, có thể dùng `post_max_size=12M`; profile này không thay thế giới hạn `2 MiB`/`5 MiB` và MIME trong đặc tả.

Với **profile NC T5-B01 ([#62](https://github.com/Nanromii/team_16_no_1/issues/62) / [PR #73](https://github.com/Nanromii/team_16_no_1/pull/73), merged main `db79eeb` / #62 Closed — tạo thiết bị 1–10 ảnh × 2 MiB ≈ `20.04 MiB` worst-case)**, tạo file ini/conf **local riêng ngoài Git** (không sửa XAMPP toàn máy):

- `upload_max_filesize=8M` (giữ `≥ 2M`; ứng dụng vẫn kiểm chặt `2 MiB`/ảnh để trả JSON `422`).
- `max_file_uploads=20` (bắt buộc `≥ 11` để 11–20 ảnh vào được PHP và bị từ chối `422` thay vì PHP âm thầm cắt bớt).
- `post_max_size=24M` (`25,165,824` byte — đủ biên cho `10 × 2 MiB` mà vẫn giữ trần thực để kiểm `413`).
- Apache `LimitRequestBody=32M` (hoặc Nginx `client_max_body_size≥32M`) lớn hơn `post_max_size` để PHP/controller trả JSON `413`; lưu ý `php -S` built-in có thể trả HTML `413` trước PHP. Chi tiết ngân sách: [upload-integration.md](<upload-integration.md#đánh-giá-multipart-và-cấu-hình-local-cho-t5-b01-nc-no9-110-ảnh--2-mib>).

Trần hiện hành cho T5-C02 nhận tối đa **5×5 MiB =25 MiB** dữ liệu ảnh cộng multipart overhead/text: `upload_max_filesize=8M`, `post_max_size=32M`, `max_file_uploads=20` (bắt buộc ≥6 để yêu cầu6ảnh không bị PHP cắt im lặng thành5). Giới hạn nghiệp vụ vẫn2MiB avatar/device và5MiB mỗi ảnh borrow; không nhận GIF lúc mượn. Cấu hình reverse proxy/Apache phải lớn hơn32MiB, ví dụ `LimitRequestBody 41943040` (40MiB), để PHP có cơ hội trả413 JSON. Request vượt trần proxy vẫn có thể bị trả HTML trước ứng dụng; không hứa JSON ở lớp chưa cấu hình. Timeout/memory là ví dụ vận hành, không sửa runtime hoặc helper. Built-in Windows có giới hạn SAPI; bằng chứng413 phải qua Apache+PHP8.6 CGI thật, xem [checkpoint C02](<checkpoints/t5-c02-borrow-popup-multi-image.md>).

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

Các lượt bộ nền10/12 và snapshot21–23/12 là lịch sử đúng SHA, không rerun ALL01. **Hiện hành T4 — 26/12/2026:** [PR #56](https://github.com/Nanromii/team_16_no_1/pull/56) đã merge main **`02ba1db`**, #41 **Closed**; CI HEAD6f03b6f và main/run51942550228 SUCCESS. Đã kiểm riêng exact-main02ba1db: **2641 HTTP/PDO +49 browser PASS**. Không còn blocked/chờ PR/merge T4. PR56 không có review mới (`reviews=[]`), không ghi giả A APPROVED. **Tại snapshot T4 ngày26/12, T5 chưa triển khai.** Tổng quan Admin sau đó đã merge PR70/main1297af4 và #60 Closed; popup mượn T5-C02 sau đó Completed qua PR71/main `8680a90`/#65 Closed; Tại snapshot này No15/NC khác chưa làm; trạng thái sau đó theo ma trận T5 ở đầu tài liệu.

**Runtime/lượt ALL01:** PHP8.6.0, Node26.14.0, Vue3.5.47, MariaDB10.4.32; DB/API riêng43361, không đụngDB3306. Npm ci,153 unit/build79 và các suite final đã PASS; first2792 là intermediate, B03final2789 có CGI413 mới là lượt cuối trước merge. Không claim SMTP live mới.

Checker schema yêu cầu DB thử tên được allowlist (`final_course` hoặc `final_course_test*` theo source); lần ALL01 dùng DB **fresh final_course trong isolated43361**, không nới guard B03 hoặc dùng DB3306. Config API copy phải UTF-8 **không BOM** để tránh output trước header; lỗi BOM private config ban đầu đã xử lý là lỗi dựng harness, không kết luận app bug. Không cài runtime/harness vào dependency app hoặc ghi secret/config/cookie/log ra Git.

C03 dùng cùng PHP8.6.0/Node26.14.0/Vue3.5.47 theo lockfile, không migration/seed/extension/dependency mới. Dùng API/session/tệp/DB **riêng**; lần21/12 MariaDB10.4.32 riêng port43340, không chạm DB3306. Cách tái lập và cleanup: [checkpoint C03](<checkpoints/t4-c03-borrow-return.md>). Giới hạn JSON413 của SAPI ở mục6 vẫn áp dụng; không tăng trần PHP để né test.

### Tái lập Tổng quan Admin T5-C01

[HTTP/PDO suite](<../tests/admin_overview_check.php>) và [browser fixture CLI](<../tests/admin_overview_browser_fixture.php>) chỉ nhận API copy ngoài source và DB **`final_course_t5_c01` trên MariaDB riêng, cổng khác3306**. `43370` là ví dụ/lượt27/12, không bắt buộc; lượt review28/12 kiểm cổng43371 với user không phải root có mật khẩu. Không trỏ sang DB làm việc chỉ vì cổng khác3306. Cấu hình DB trong API copy phải cùng server/database với `NO1_TEST_DSN`; suite đối chiếu DATABASE/hostname/@@port trước ghi.

- `NO1_TEST_USER` / `NO1_TEST_PASS`: credentials cho hai kết nối PDO phụ của HTTP suite; mặc định root/mật khẩu rỗng chỉ dành local disposable. Nếu đặt mật khẩu, nhập qua môi trường riêng, không commit/log. Browser fixture lấy credentials từ config API copy, không tự dùng root.
- Tài khoản test cần quyền trên DB chính và **`final_course_t5_c01_empty`** (CREATE/DROP/DDL/DML) để thử schema rỗng; không cấp quyền toàn server nếu không cần. Suite không xóa/import đè seed để thử empty và chỉ DROP DB rỗng do chính lượt chạy tạo.
- HTTP API vẫn127.0.0.1:8000, Vue5173/CORS cũ; thay cổng DB không thay cổng API/browser. Cài fixture ảnh trong API copy và luôn cleanup tag/ID/tệp thử trong finally, chạy writer tuần tự. [Lệnh đầy đủ/kết quả/giới hạn](<checkpoints/t5-c01-admin-overview.md#5-tái-lập-an-toàn>).

## 6. Server nghiệm thu upload và giới hạn PHP built-in

PHP 8.6 built-in (`php -S`) dùng được cho luồng thông thường, nhưng có thể trả **HTML 413 trước controller** khi multipart vượt `post_max_size`; không coi HTTP status 413 đơn lẻ là đạt hợp đồng JSON. Bộ B03 đã kiểm chứng đầy đủ bằng **Apache 2.4.58 riêng + PHP 8.6 CGI**, cùng source, `post_max_size=12M`, `upload_max_filesize=8M`, không tăng/vô hiệu trần PHP. Xem [cấu hình chạy lại](<checkpoints/t2-b03-classroom-create.md#chạy-lại>).

- Dùng cấu hình Apache riêng ngoài Git, bind loopback, DocumentRoot là API copy trỏ DB thử riêng; không sửa/restart Apache/XAMPP của người khác.
- Bật `actions`, `alias`, `cgi`, `env`, `mime`, `authz_core`; `ScriptAlias` tới PHP CGI 8.6, `Action`/`AddHandler` cho `.php`, `PHPRC` trỏ ini riêng. Trần body Apache phải lớn hơn trần PHP (ví dụ **16 MiB** so với PHP **12 MiB**) để PHP/controller trả envelope.
- Bật `intl` để NFC trước count/lưu giống Vue; `curl` cho harness HTTP. CLI và API copy dùng cùng `session.save_path`, trần request và DB. Không đưa ini/credentials thật vào Git.
- Kiểm tra `12 MiB + 1 byte` → **413 JSON chuẩn**, không có record/file mới; file vượt 2 MiB nhưng dưới trần request → **422 errors.avatar**. Máy triển khai khác phải kiểm lại SAPI/proxy, không suy từ môi trường này sang Nginx/built-in bất kỳ.

Tài khoản seed chỉ dùng local. Người mới clone đăng nhập bằng form `#/login`; không cần tạo cookie/phiên fixture để demo. Fixture CLI trong checkpoint cũ chỉ là lịch sử kiểm thử helper trước A02.


**Sổ kết quả hiện hành:** T4 đã main qua PR56/#41 Closed và có postmerge smoke riêng. Kết quả trước merge giữ đúng lượt tại PROGRESS; không còn ghi các suite final đã đạt là đang chạy. Không suy ra review mới hoặc T5 hoàn tất.

**Frontend ALL01:** Register uncertain lock/no replay/strict response/Unicode guards đã có153/153 unit PASS, build79 modules PASS. Accounts13 browser thật đã kiểm (không final register/reset SMTP).144/152 là intermediate; Tại lượt T4 này, placeholder T5 còn nguyên; tổng quan mới theo hồ sơ T5-C01, không suy từ số test T4.

**Chốt kết quả ALL01 trước merge:** PHP62 lint, frontend153/153, build79 modules; A02101/A0390/mail71, No4230/fault42/browser36, No7644/browser34, No161248/browser39, C03427/browser28, B03final2789 có CGI413/browser49, History135/browser28 và Accounts13 đều PASS. Không cộng các lượt/intermediate; không gọi inbox21–23/12 là mail live mới26/12. Postmerge main02ba1db2641 HTTP/49 browser có nguồn riêng.

### Account browser ALL01 (fixture local, không gửi SMTP)

Sau khi đã dựng API copy/DB disposable theo guard B02/B03, chạy `php tests/t4_accounts_browser_fixture.php <apiCopy> create`, đưa JSON trả về vào `NO1_ACCOUNT_FIXTURE`; cấu hình `NO1_PLAYWRIGHT_MODULE`, `NO1_CHROME_PATH`, rồi `node final-frontend/tests/t4-accounts.browser.mjs`. Trong `finally`, chạy `php tests/t4_accounts_browser_fixture.php <apiCopy> cleanup <active.id> <pending.id>`. Không log token fixture lên GitHub. Test không gọi final register/reset SMTP, nên không phải bằng chứng live mail. Các snapshot suite phải chạy tuần tự, không tạo fixture browser trong khi suite đang kiểm snapshot DB/files.

**Runtime No13 (T4):** PHP8.6 phải có `argon2id` trong `password_algos()`. Đăng ký mới dùng Argon2id để giữ đủ32 ký tự Unicode vượt72byte bcrypt; bcrypt tài khoản cũ vẫn verify bình thường, Admin/reset không đổi. Đây là fix đăng ký T4, không triển khai đổi mật khẩu/profile T5.

## T5-A01 — chạy No15 trên PR77 merged main `1dfcb7f`

Trên `feat/t5-a01-user-profile`, User hoạt động mở `#/user/profile` qua Home/dropdown, không còn placeholder trên PR77. Dùng đúng PHP8.6.0 + PDO/mbstring/fileinfo/intl và hỗ trợ Argon2id; Node26.14.0 theo lockfile. Không thêm schema/seed/dependency hoặc import lại DB để nhận No15. Avatar tùy chọn2MiB dùng cấu hình BB một ảnh (hoặc cấu hình NC kết hợp hiện có); không tăng trần để né413. API/browser cùng host127.0.0.1; không SMTP/cron cho thao tác hồ sơ/đổi mật khẩu.

Lệnh tái lập, DB/API-copy riêng, CGI413 và **bằng chứng audit mới** theo [checkpoint No15](<checkpoints/t5-a01-user-profile.md>). Suite No15 yêu cầu rõ `NO1_TEST_DSN`, `NO1_TEST_EXPECT_DATABASE`, `NO1_TEST_API_ROOT` trỏ API copy cách ly cùng DB thử (không HTTP silent skip); helper/tệp được nạp từ API copy. Không chạy writer trên DB chứa dữ liệu cần giữ hoặc dùng số T4 thay kết quả No15. **Completed:** PR77 merged main `1dfcb7f`, #59 Closed; CI final HEAD `f9bc2bc` và main [53094297130](https://github.com/Nanromii/team_16_no_1/actions/runs/53094297130) SUCCESS2/2; smoke exact-main **87 profile +207 unit/build84 PASS** theo [bằng chứng hậu merge No15](https://github.com/Nanromii/team_16_no_1/issues/59#issuecomment-8275446133). B góp ý qua PR comment, đã xử lý whitespace và xác nhận runtime; không có submitted review/APPROVED mới.

## T5-C02 — tái lập kiểm thử sau chốt

PR71/main `8680a90`/#65 Closed/Completed; [checkpoint mục10](<checkpoints/t5-c02-borrow-popup-multi-image.md#10-chốt-sau-merge--30122026>) ghi CI HEAD/main và phân biệt full regression trước merge với smoke sau merge. Dùng profile kết hợp32M/20files/40MiB ở mục3, PHP8.6.0/Node26.14.0; không thay ini/XAMPP toàn máy. API copy phải hash-khớp source trừ DB config; DB `final_course_t4_c03` trên instance riêng không3306, cổng43374 chỉ là lượt30/12, không trỏ vào DB làm việc. Fixture browser/snapshot writer chạy tuần tự và cleanup đúng tag/ID/file.

Từ gốc repo, sau khi chọn runtime đúng phiên bản, smoke không DB:

```powershell
node --test final-frontend/tests/loan-action-view.test.js final-frontend/tests/loan-state.test.js
php -c $phpIni tests/loan_outcome_check.php
```

Test component compile/mount Vue custom renderer với API/session mock, outcome là PDO injection + owned files; không nhận là browser/DB disconnect thật. Lệnh495HTTP/6CGI/30popup/28BB và guard/cleanup nằm ở checkpoint mục3; không tự khởi động lại dịch vụ hoặc tái sử dụng DB chứa dữ liệu cần giữ. Full regression khi ALL01 đủ gate là lượt mới riêng, không dùng các con số C02 thay nghiệm thu toàn T5.

## T5-A02 — kiểm batch xóa user cách ly

[PR84](https://github.com/Nanromii/team_16_no_1/pull/84) In Progress, không migration/seed/runtime/dependency mới. [Runbook](<inactive-user-cleanup.md>) hướng dẫn CLI/log/exit và cron phút0 mỗi giờ/Task Scheduler **tham khảo, không tự bật**. [Harness](<../tests/inactive_user_cleanup_run.ps1>) nhận PHP8.6.0 + MariaDB binaries ngoài repo, tạo datadir mới trên loopback khác3306, DB `final_course_t5_a02_test`, API-copy/avatar/log/session riêng; fail-if-exists, không DROP/import đè. Test kiểm config copy/DSN trùng database/hostname/port/datadir và source identity trước mọi writer; negative mismatch/name guard phải không đổi checksum seed. Race dùng subprocess+observed InnoDB lock wait (cần quyền PROCESS **chỉ instance test**), không coi hai request tuần tự là concurrency. [Lệnh/kết quả/cleanup/giới hạn](<checkpoints/t5-a02-inactive-user-cleanup.md>); Node26.14.0 unit/build riêng, không gọi CI thay test nghiệp vụ.

## T5-C04 — chạy batch và kiểm thử riêng

[Runbook nhắc trả](<overdue-reminder.md>) hướng dẫn CLI/dry-run/state private/allowlist/SMTP/cron08:00+13:00 và Task Scheduler. Không tự bật lịch hoặc gửi live từ bước setup. DB schema đã có reminded_at, không migration. Môi trường test C04 chỉ schema, DB final_course_t5_c04 khác3306; regression A02/A03 cần DB seed mới riêng. [Checkpoint](<checkpoints/t5-c04-overdue-reminder.md>) phân biệt loopback/injection/live chưa chạy; Node dùng --test, repo không có npm test/lint/typecheck scripts.

## T5-C03 — chạy kiểm thử popup trả

Dùng nguyên profile loan C02 **8M/file,32M/post,max_file_uploads20(≥6),Apache40MiB**; không dùng profile B01post24M cho5×5MiB. PHP8.6.0/Node26.14.0/Vue3.5.47; CLI/API-copy/session/upload/log riêng ngoài Git. [Checkpoint C03](<checkpoints/t5-c03-return-popup-multi-image.md#4-tái-lập-an-toàn>) có lệnh556HTTP/10CGI/70outcome/36return-popup/30borrow-popup/28BB, History135/No161248 và guard/cleanup. Lượt30/12 dùng datadir mới43376, không tái dùng datadir B01 chỉ vì trùng số cổng lịch sử. Snapshot writers và browser fixtures chạy tuần tự, dọn đúng tag/ID/refcheck; không đụng3306/DB cần giữ. `node --test`177 và build82/PHP73lint không thay review/CI/nghiệm thu #66. Không SMTP/lịch OS/DSH hoặc CSV ở bước setup.

## T5-B02 — tái lập No10 multi-image edit (01/01/2027 UTC+7)

[#63/PR79](<checkpoints/t5-b02-device-multi-image-edit.md>) **đã triển khai/merge PR79/main `bd66fb1`; chưa xác minh smoke exact-main mới, không tự suy Completed**; không cần migration/import lại DB hay đổi runtime/lockfile. Dùng PHP8.6.0/Node26.14.0 và DB/API-copy/session/uploads/log **disposable ngoài Git**; suite guards/source identity/config phải khớp, không chạy writer vào DB làm việc hoặc repository API. Mở hai workers cùng DB cho race; suite snapshot/browser writer tuần tự. Device profile post24M/max_file_uploads20/Apache32M đủ10×2MiB cộng delete IDs/text; combined post32M/proxy40MiB cũng được nhưng expected413 phải theo profile thực. Built-in HTML413 không chứng minh envelope JSON. Lệnh đầy đủ, env DB B03/User riêng, frontend/browser runtime, actual/skip/cleanup đối chiếu tại [checkpoint B02 mục5](<checkpoints/t5-b02-device-multi-image-edit.md#5-reproduction-an-toàn-hướng-dẫn-không-phải-đã-chạy>); kết quả kiểm thử và giới hạn theo checkpoint B02, không suy smoke sau merge từ hướng dẫn tái lập.


## T5-B03 — chạy CSV trên môi trường cách ly

PR80 merged main `99ed16d`/#64 Closed; không migration/seed/dependency mới. Runtime PHP8.6.0 (pdo_mysql/mbstring/curl), Node26.14.0/Vue3.5.47 theo lockfile. CSV GET không upload/SMTP/cron; không đổi trần PHP. [Checkpoint B03](<checkpoints/t5-b03-history-csv.md>) ghi cách dựng API-copy/hash/DB mới cùng instance riêng khác3306, suite writer tuần tự và browser download thật trên Vue5173/API8000. Không tái dùng DB có dữ liệu cần giữ chỉ vì tên có suffix test. Credential/session/log/screenshot test chỉ fixture và ngoài Git trừ ảnh đã duyệt. Export lớn bị giới hạn bộ nhớ blob browser; chưa load test hoặc Oracle MySQL/Excel thật.

## T5-ALL01 — chạy hồi quy tích hợp từ clone mới

[Harness](<../tests/t5_acceptance.ps1>) nhận đường dẫn PHP8.6.0/Node26.14.0/MariaDB10.4.32/Apache/Playwright/Chromium ngoài repo, tạo datadir/API/DB/uploads/session/ini mới riêng; từ chối thư mục/cổng đã dùng, không import đè DB làm việc. Chạy npm ci/build/unit trước, xem [lệnh đầy đủ/kết quả/giới hạn](<checkpoints/t5-final-acceptance.md>). Device/loan profile kết hợp8Mfile/32Mpost/20files/Apache40MiB cho JSON413 thật; shared session giữa CLI/workers. Không SMTP Internet/cron, không gọi CI lint/build là business acceptance. Mặc định `-Phase all`; có thể chọn `accounts|catalog|devices|device-search|loans|overview|reminder|viewer` để tái lập một nhóm sau lỗi, mỗi phase vẫn tạo datadir mới, không reuse dữ liệu hoặc tự retry/skip assertion. Kết quả phase không được ghi thành full-run PASS. `node tests/docs_check.mjs` kiểm local targets/line/heading fragments của mọi Markdown tracked/new (không verify URL ngoài).

## T5-SH01 — kiểm viewer cách ly

Không đổi runtime/lockfile/API/CORS toàn máy. Dùng cùng runtime binaries ngoài repo như [harness T5](<../tests/t5_acceptance.ps1>), thêm `-Phase viewer -DatabasePort 43383 -OutputRoot <thu-muc-moi-ngoai-Git>` vào lệnh đầy đủ ở [checkpoint SH01](<checkpoints/t5-sh01-image-viewer.md>). Phase tạo DB/API/files/session riêng, cài seed PNG, chạy browser thực và dọn fixture/kiểm105hash/0trigger rồi dừng process owned trong finally. Không tái dùng datadir đã chạy hoặc dừng service người khác. Unit/build/docs validation chạy riêng, CI chỉ lint/build. Không gọi lỗi CORS của static server cũ là ảnh API PASS; phase mới kiểm PNG decode thật.
