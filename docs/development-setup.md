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

**Hiện hành26/12/2026:** PR56 đã merged `02ba1db`, #41 Closed; CI main [run51942550228](https://github.com/Nanromii/team_16_no_1/actions/runs/51942550228) SUCCESS. Không còn blocked/chờPR T4. No15 và Tổng quan Admin đã bổ sung/test trên `feat/project-completion-audit` / [#57](https://github.com/Nanromii/team_16_no_1/issues/57), chờ PR mới merge. 24/27BB đã main,27/27BB trên branch,NC0/8. [Kiểm chứng toàn dự án](<checkpoints/project-completion.md>); không giả review APPROVED hoặc mail live mới.

MúigiờPHPkhôngtựđổiSQL; mọiPDOnghiệpvụgọiauth_prepare_db. CấuhìnhAPIcopyphảiUTF8khôngBOM; không đổi runtimehoặcdịchvụngườikhác.

## 6. Server nghiệm thu upload và giới hạn PHP built-in

PHP 8.6 built-in (`php -S`) dùng được cho luồng thông thường, nhưng có thể trả **HTML 413 trước controller** khi multipart vượt `post_max_size`; không coi HTTP status 413 đơn lẻ là đạt hợp đồng JSON. Bộ B03 đã kiểm chứng đầy đủ bằng **Apache 2.4.58 riêng + PHP 8.6 CGI**, cùng source, `post_max_size=12M`, `upload_max_filesize=8M`, không tăng/vô hiệu trần PHP. Xem [cấu hình chạy lại](<checkpoints/t2-b03-classroom-create.md#chạy-lại>).

- Dùng cấu hình Apache riêng ngoài Git, bind loopback, DocumentRoot là API copy trỏ DB thử riêng; không sửa/restart Apache/XAMPP của người khác.
- Bật `actions`, `alias`, `cgi`, `env`, `mime`, `authz_core`; `ScriptAlias` tới PHP CGI 8.6, `Action`/`AddHandler` cho `.php`, `PHPRC` trỏ ini riêng. Trần body Apache phải lớn hơn trần PHP (ví dụ **16 MiB** so với PHP **12 MiB**) để PHP/controller trả envelope.
- Bật `intl` để NFC trước count/lưu giống Vue; `curl` cho harness HTTP. CLI và API copy dùng cùng `session.save_path`, trần request và DB. Không đưa ini/credentials thật vào Git.
- Kiểm tra `12 MiB + 1 byte` → **413 JSON chuẩn**, không có record/file mới; file vượt 2 MiB nhưng dưới trần request → **422 errors.avatar**. Máy triển khai khác phải kiểm lại SAPI/proxy, không suy từ môi trường này sang Nginx/built-in bất kỳ.

Tài khoản seed chỉ dùng local. Người mới clone đăng nhập bằng form `#/login`; không cần tạo cookie/phiên fixture để demo. Fixture CLI trong checkpoint cũ chỉ là lịch sử kiểm thử helper trước A02.


### Account browser ALL01 (fixture local, không gửi SMTP)

Sau khi đã dựng API copy/DB disposable theo guard B02/B03, chạy `php tests/t4_accounts_browser_fixture.php <apiCopy> create`, đưa JSON trả về vào `NO1_ACCOUNT_FIXTURE`; cấu hình `NO1_PLAYWRIGHT_MODULE`, `NO1_CHROME_PATH`, rồi `node final-frontend/tests/t4-accounts.browser.mjs`. Trong `finally`, chạy `php tests/t4_accounts_browser_fixture.php <apiCopy> cleanup <active.id> <pending.id>`. Không log token fixture lên GitHub. Test không gọi final register/reset SMTP, nên không phải bằng chứng live mail. Các snapshot suite phải chạy tuần tự, không tạo fixture browser trong khi suite đang kiểm snapshot DB/files.

## 7. Hoàn thiện BB toàn dự án — No15/dashboard

PHP8.6 phải hỗtrợ `argon2id` trong `password_algos()` (portableđãkiểm). Userhashmới dùng Argon2idcho32Unicode, verifybcryptcũgiữnguyên; Adminbcrypt/DBschema không đổi. Kiểm `php -r "print_r(password_algos());"`. Khôngtrim/truncatemật khẩu, khôngthaygiới hạnđề.

Sauclone/importmới/fixtures/login: User→menuHồsơ (`#/user/profile`) sửa name/introduction/avatar rồiF5; đổipassword,logout/loginmới. AdminHome4cards+top5, bấmQuáhạn→Historylọc1/F5. Khôngmailpublic/bypasslogin.

### Chạy bộ kiểm thử mới an toàn

1. TạoDB **mới** `final_course_project_bb` riêng, nạpschema→seed mộtlần; APIcopyngoàirepo cóPHPsourcehashkhớp,trừdb.php trỏDBmới. Khôngimportđèhoặcsửadữliệuthật.
2. DùngPHP8.6iniPDO/mysql/intl/mbstring/fileinfo/curl/openssl, UTC+7,upload8M/post12M,session/uploadtmp/logngoàiGit. StartAPIcopy8000vàVue5173cùnghost.
3. Đặt `NO1_PROJECT_TEST_DSN=mysql:host=127.0.0.1;port=PORT;dbname=final_course_project_bb;charset=utf8mb4`, `NO1_PROJECT_TEST_URL=http://127.0.0.1:8000/app/controller/`; chạy `php tests/project_completion_check.php <apiCopy>` và `php tests/profile_outcome_check.php`. Suitechecksource/DBidentity/HTTPmarker trướcghi,cleanupchỉownedIDs/files.
4. BrowserfixtureCLIhiệnkhóaDBprojectport43361đểtránhchạynhầmmáylàmviệc: `php tests/project_browser_fixture.php <apiCopy> create`; JSON→`NO1_PROJECT_BROWSER_FIXTURE`, cùng`NO1_PLAYWRIGHT_MODULE`/`NO1_CHROME_PATH`; `node final-frontend/tests/project-completion.browser.mjs`; `finally`cleanupđúngfixtureID. Khônglogpassword/cookie.
5. Unittoànfrontend `node --test final-frontend/tests/*.test.js`, `npm --prefix final-frontend ci`, `npm --prefix final-frontend run build`, PHP `-n -l` toànapp/tests/database. Khôngnpm lint/typecheckscriptvìrepoJSkhôngcóscriptsđó. Cácsnapshotsuitechạytuầntựkhôngsongwindowsbrowserwriter.

[Kết quả và giới hạn](<checkpoints/project-completion.md>). Hồi quyA02/A03bắt `NO1_TEST_DSN`, `NO1_TEST_EXPECT_DATABASE`, `NO1_TEST_API_ROOT`; CGI413vàthưloopbackkhôngthaymailinboxlive.

No15 CGI request-limit regression: trênApache/PHP8.6CGIriêng (post12M), đặt `NO1_PROJECT_CHECK_413=1` và `NO1_PROJECT_TEST_URL` tớiCGI, chạylạisuiteproject; optionaltestnàykhôngclaimchạynếukhôngbật. Dashboarddùngcùng `as_of` chocounts/top5kểcảkhivượtgiây/ngày giữa2statement.
