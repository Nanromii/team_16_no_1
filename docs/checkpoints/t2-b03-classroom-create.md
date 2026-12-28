# T2-B03 — No3: đăng ký phòng học

> **Cập nhật hiện hành T4:** PR56 đã merged main02ba1db / #41 Closed, CI main xanh, postmerge HTTP2641/browser49 PASS. [Chốt T4 và phạm vi sửa docs](<project-completion.md>). Các phần mang ngày/SHA cũ bên dưới là lịch sử, không phải việc T4 còn chờ. **Cập nhật T5-C01 — 28/12:** Tổng quan Admin đã triển khai/test trên [PR #70](https://github.com/Nanromii/team_16_no_1/pull/70), A đã review COMMENTED; bổ sung phòng thủ response và cấu hình test theo góp ý, chờ CI HEAD mới/merge/smoke/Closed. [Hồ sơ T5-C01](<t5-c01-admin-overview.md>); No15/profile và NC chưa triển khai. Không dùng kết quả T2/T4 bên dưới làm test mới T5.

> **Trạng thái cuối T2 (20/12/2026): Hoàn thành.** A/B/C đã nghiệm thu theo xác nhận chủ repo; [ALL01 / PR #31](<t2-integration.md>) chốt demo, UI/UX và hồi quy. Các bước/ảnh/số test bên dưới giữ theo thời điểm lịch sử; không phải checklist T2 còn chờ.

B — Vũ Thu Hằng (`Snowyn-856`); review chéo — C — Vũ Quang Nam (`Nanromii`).
[Issue #9](https://github.com/Nanromii/team_16_no_1/issues/9) ·
[PR #28](https://github.com/Nanromii/team_16_no_1/pull/28) · nhánh
`feat/t2-b03-classroom-create`.

## Phạm vi và trạng thái

- [Controller](<../../final-api/app/controller/classrooms.php>) nhận POST multipart
  `step=validate/create`, `name`, `building`, `description`, một `avatar`;
  dùng A01 Admin/CSRF, upload B01, giữ GET/DELETE No2.
- [Model](<../../final-api/app/model/classroom.php>) dùng PDO/transaction; DB chỉ lưu
  basename ảnh mới, rollback lỗi sau INSERT, dọn đúng ảnh mới khi DB lỗi.
- [Vue No3](<../../final-frontend/src/views/ClassroomCreateView.vue>) dùng client C01, ba bước nhập → xác nhận
  chỉ đọc → hoàn tất. Sửa lại giữ text/File; lượt mới, logout, đổi identity và
  reload xóa draft. Không có temp-upload token hoặc endpoint cấp phiên thử.
- **Completed — đối chiếu 20/12/2026:** PR #28 merge `615ccc3`, #9 Closed, CI HEAD `aaf2ce2` xanh 2/2, cả 5 review thread đã resolved. A03/PR #29 tách form sẵn có khỏi App vào component No3 dưới Header chung, không đổi nghiệp vụ. Không đổi schema/API/CI/branch protection; B03 **bổ sung** hàm validate phòng trong controller common, không sửa hàm mẫu. Không còn khẳng định file common nguyên hash starter.

## Đối chiếu review ngày 19/12 và sửa bổ sung ngày 20/12/2026 (UTC+7)

| Review | Xử lý / bằng chứng chạy lại |
|---|---|
| Draft tồn tại qua route/logout/identity | Reset khi rời route; watch identity do server xác minh; xóa cả native file input và revoke object URL. Chrome: done → home → lượt 2 trống; đổi identity trên cùng route; logout/login; reload đều trống. |
| Validate race | Khóa toàn bộ input/file; snapshot dữ liệu; revision bỏ response cũ. Thêm guard đồng bộ ở validate/create để hai submit/click trong cùng tick chỉ gửi một request. Chrome trì hoãn response và rời/mở lại route đạt. |
| Unicode whitespace | NFC trước đếm `mb_strlen`; backend trim đúng tập whitespace ECMAScript như Vue `.trim()`. HTTP kiểm tra cả validate/create cho ASCII, NBSP, EM SPACE, IDEOGRAPHIC SPACE, BOM; trim hai đầu trước lưu. |
| Harness No3 include/array | Helper/model cùng API copy, giữ hash đối chiếu source. cURL gửi array bằng tên bracket thật, kể cả array rỗng. Chạy trực tiếp harness đã sửa trong repo, không dùng bản test tạm sửa riêng. |
| Hồi quy No2 | Test method không hỗ trợ dùng PUT; Allow `GET, DELETE, POST`. Thêm API-root tùy chọn để fixture ảnh và controller cùng API copy; strict-mode chỉ tắt tại CLI tạo fixture No2, HTTP A01 vẫn bật. Đạt 52/52. |

Bỏ HTML `maxlength` theo UTF-16 ở form No3 để không cắt nhầm chuỗi Unicode trước
NFC/code-point validation. Dùng thông báo tiếng Việt tại field, không dựa vào
native validation. Link hoàn tất về `#/admin`, không reload tới đường dẫn `/`.

## Kết quả kiểm thử chạy mới

Môi trường riêng ngoài Git, **20/12/2026**:

- PHP **8.6.0**, Node **26.14.0**, npm **11.21.3**, Chrome headless.
- MariaDB **10.4.32** trên loopback **43329**, database disposable `b03_finish`,
  import nguyên [schema](<../../database/schema.sql>)/[seed](<../../database/seed.sql>).
  API copy chỉ đổi cấu hình DB local; các file nghiệp vụ/helper được hash check.
- Apache **2.4.58** riêng trên **18329** + **PHP 8.6 CGI**, không sửa/khởi động lại
  Apache/XAMPP đang dùng của người khác. `post_max_size=12M`,
  `upload_max_filesize=8M`, `display_errors=Off`; bật `pdo_mysql`, `mbstring`,
  `fileinfo`, `curl`, `intl`; đường dẫn session/upload tạm riêng.
- Vue trên **5173**, `VITE_API_BASE_URL` trỏ PHP copy **18328** (PHP 8.6 built-in)
  cho các request thông thường; CORS và session cookie thật, không mock ở lượt E2E.

| Bộ kiểm tra | Expected | Actual |
|---|---|---|
| [No3 HTTP/DB](<../../tests/classroom_create_check.php>) qua Apache CGI | Đúng status + JSON envelope, không side effect ở validate/lỗi; 201/DB/ảnh đúng | **414 assertions PASS**, không bỏ ca 413 |
| [No2](<../../tests/classroom_check.php>) qua Apache CGI | GET/paging/filter/DELETE/history/FK race/shared-avatar/cleanup không hỏng | **52/52 PASS** |
| [B01](<../../tests/upload_check.php>) | MIME thật jpg/jpeg/png/gif, ngưỡng ảnh, cleanup helper | **48/48 PASS** |
| [Chrome mock](<../../tests/classroom_create_browser.mjs>) | Isolate race/lifecycle: khóa field, double-submit, stale response, identity/logout | **18 checks PASS**; không coi mock là DB evidence |
| Cùng script Chrome, `NO1_BROWSER_REAL=1` | Login thật → validate → Sửa lại → create → home → tạo lần 2, list No2/loại thiết bị, reload/logout/login | **18 checks PASS**, 2 phòng/ảnh tạo rồi xóa qua Admin+CSRF API |
| PHP lint | Tất cả file PHP tracked hợp lệ | **24/24 PASS** |
| Production build | Vue/Vite build trên runtime đúng mốc | **PASS** |
| `git diff --check` | Không whitespace error | **PASS** |

No3 còn kiểm tra: guest/user/thiếu và sai CSRF ở cả hai bước; missing/sai/array
step; id/query id/audit ngoài hợp đồng; array/null field; rỗng/100/101 và
1000/1001; NFC decomposed hợp lệ tại ngưỡng; file thiếu/giả MIME/sai đuôi,
đúng 2 MiB và vượt 2 MiB; 415 sai Content-Type. File đúng ngưỡng HTTP dùng PNG
hợp lệ có padding; JPG/JPEG/GIF được B01 kiểm riêng. Không tuyên bố đã thử mọi
định dạng ảnh qua Chrome.

- Validate không tăng record hay thêm avatar; các request bị từ chối cũng được
  so snapshot thư mục và số record.
- Lỗi đích upload (API copy): 500, không thêm record, giữ nguyên ảnh có sẵn.
- Trigger lỗi INSERT sau upload: 500 không lộ SQL, không record/ảnh mới còn lại.
- Model thật ném lỗi khi đọc lại sau INSERT: transaction rollback, không record.
- Create 201: đúng public shape 5 field, giá trị DB/ảnh, audit `created=updated`
  và SQL timezone +07:00; GET detail/list đọc đúng; DELETE dọn ảnh.
- Trigger dùng tên ngẫu nhiên của lượt chạy. Cuối suite snapshot avatar phục hồi;
  test chỉ xóa ID/file/namespace do chính lượt chạy tạo, không dùng DB thật.

### Ca request vượt trần: phân biệt server

**PHP 8.6 built-in trả HTML 413 trước controller** khi body lớn hơn
`post_max_size`; đã tái hiện lại, **không coi môi trường này đạt JSON contract**.
Không sửa starter, không bỏ test, không tăng/vô hiệu trần để né lỗi.

Cùng API source trên **Apache + PHP 8.6 CGI** nhận body `12 MiB + 1 byte`:
PHP bỏ POST/FILES, B01 kiểm Content-Length rồi trả **413 JSON chuẩn**, không bị
nhầm thành thiếu step/avatar; không record/ảnh mới. Đây là server dùng nghiệm thu
ca 413. Máy triển khai khác phải kiểm tra lại SAPI/front proxy và giới hạn body;
không suy từ Apache test rằng built-in/Nginx bất kỳ tự trả JSON.

## Chạy lại

Chỉ dùng DB/API copy riêng; không chạy song song các suite đang đổi fixture DB/ảnh.
API copy và CLI phải cùng session path và `post_max_size`. Bật `intl` để kiểm NFC.
Ví dụ sau khi thiết lập Apache CGI/PHP copy theo môi trường trên:

```powershell
$env:NO1_TEST_DSN = 'mysql:host=127.0.0.1;port=43329;dbname=b03_finish;charset=utf8mb4'
$env:NO1_TEST_BASE_URL = 'http://127.0.0.1:18329/app/controller/classrooms.php'
$env:NO1_TEST_USER = 'root' # Chỉ database disposable local không mật khẩu.
php -c <php-test.ini> tests/classroom_create_check.php <api-copy>
php -c <php-test.ini> tests/classroom_check.php <api-copy>
php -c <php-test.ini> tests/upload_check.php
```

Apache CGI: cấu hình **file riêng ngoài Git**, bind loopback, DocumentRoot là API
copy; load `authz_core`, `alias`, `actions`, `cgi`, `env`, `mime`; `ScriptAlias`
trỏ thư mục chứa `php-cgi.exe` **8.6.0**, `Action application/x-httpd-php`
trỏ alias đó, `AddHandler application/x-httpd-php .php` cho DocumentRoot.
Đặt `PHPRC` tới php-test.ini, `upload_tmp_dir`/`session.save_path` tường minh,
`Require all granted` trong đúng hai Directory, `Options +ExecCGI` cho CGI;
`LimitRequestBody` lớn hơn 12 MiB để PHP xử lý trần. Chạy `httpd -f <config-riêng>
-DFOREGROUND`, không sửa cấu hình toàn máy. Tuyệt đối không public bộ test này.

Browser harness không thêm dependency cho ứng dụng: dùng `playwright-core` cài
ngoài Git. Đặt URL Vue có `VITE_API_BASE_URL` đúng PHP copy trước khi khởi động:

```powershell
$env:NO1_PLAYWRIGHT_MODULE = '<absolute-path>/playwright-core/index.mjs'
$env:NO1_CHROME_PATH = '<absolute-path>/chrome.exe'
$env:NO1_BROWSER_URL = 'http://127.0.0.1:5173'
node tests/classroom_create_browser.mjs # Mock race/lifecycle.
$env:NO1_BROWSER_REAL = '1'
node tests/classroom_create_browser.mjs # Seed login thật; xóa phòng/ảnh mình tạo.
```

Session fixture CLI chỉ dùng HTTP harness No2/No3; Chrome real dùng login thật
A02 và CSRF thật, không gọi fixture endpoint. ALL01 vẫn cần nghiệm thu tích hợp
cả nhóm trên nhánh chung, không thêm A02 thành gate B03.

## Ảnh bằng chứng không chứa cookie/token/password

- [Xác nhận read-only và preview ảnh](<t2-b03/01-real-confirm.png>).
- [Hoàn tất sau create thật](<t2-b03/02-real-complete.png>).

## Checklist Completed — đồng bộ sau merge ngày 20/12/2026

- [x] Source và các ca review có test hồi quy; HTTP/DB và Chrome chạy mới đạt.
- [x] PHP lint/production build local đúng runtime; checkpoint nêu expected/actual.
- [x] CI HEAD `aaf2ce2` xanh 2/2; 5/5 thread review C resolved, đã trả lời xử lý.
- [x] PR #28 merge `615ccc3`, Issue #9 Closed; bổ sung ô merge còn sót của checklist nghiệm thu theo bằng chứng GitHub.
- [x] Chạy lại trên `main c7f3d7f`: **414 assertion HTTP/DB đạt** qua Apache riêng + PHP 8.6 CGI (gồm JSON 413), No2 52/52 và Chrome **18 mock + 18 real** đạt. DB/ảnh thử riêng, không chỉnh nghiệp vụ để né SAPI built-in.

Gate ALL01 chỉ mở sau khi đủ **tất cả chín** Issue; kết luận hiện tại ở [audit T2](<t2-readiness-audit.md>), nghiệm thu ALL01 hiện đã chốt tại [biên bản T2](<t2-integration.md>).
