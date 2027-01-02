# T5-C03 — NC No18: Popup trả và nhiều ảnh khi trả

> **Đối chiếu02/01/2027:** PR79/B02 đã merged main `bd66fb1`/#63 Closed; PR80/CSV đã merged main `99ed16d`/#64 Closed; No15 PR77/#59 đã chốt. Các đoạn trạng thái01/01/before-merge dưới đây là lịch sử, không phủ nhận sự kiện mới; [ma trận tích hợp T5](<t5-final-acceptance.md>).

> **Đối chiếu B02 — 01/01/2027 UTC+7:** [#63/PR79](<t5-b02-device-multi-image-edit.md>) nay **In Progress, chưa merge/Completed**, [dependency đã ghi/gỡ blocked](https://github.com/Nanromii/team_16_no_1/issues/63#issuecomment-8272541494). #41 Closed/PR56 merged; #62 Closed/PR73 approved/merged main `db79eeb`; ô acceptance cuối body #62 còn stale không phải thiếu gate kỹ thuật B01. Các câu #63 còn blocked/thiếu smoke ở audit30/12 mục8–9 là snapshot khi đó, không phải trạng thái01/01; không sửa số test/checklist C03 hoặc bịa smoke B01/B02 mới.

## 1. Trạng thái, nguồn và phạm vi

**30/12/2026 UTC+7 — Completed: A review COMMENTED đã xử lý; PR76 merged main703efc4/#66Closed, CI exact HEAD/main SUCCESS2/2 và smoke mới29loan unit+70outcome+36return-popup PASS. Xem mục9; full regression trước merge giữ đúng source/ngày.**

- Issue [#66](https://github.com/Nanromii/team_16_no_1/issues/66), owner **C — Nanromii**, reviewer **A — tuan-hoang-le**, giữ A→C; không thêm reviewer vào assignee, không tự nhận review/approval. B nhận bàn giao History/CSV, không biến phối hợp thành B đã review.
- Đã `git fetch origin` → `git switch main` → `git pull --ff-only origin main` → tạo **`feat/t5-c03-return-popup-multi-image` từ local main `5251340`** với Git sạch. Không prefix codex, không lấy code từ nhánh chưa merge. #41/#60/#65 đều Closed; checklist/test/PR56/70/71 merged/main và C02 postmerge smoke đã đối chiếu trước tạo branch; PR75 docs là baseline mới nhất.
- Source backend **`6c74f76`**, Vue **`a053a7b`**, tests **`c4d2594`**; **`72c1c018ec0050c2c9198a9b260d455249081b84`** chỉ bổ sung chụp bằng chứng đầu popup/vùng file, cùng application tree. Các lượt PASS cuối dưới đây dùng application/tests này; commit docs tiếp theo không thay source.
- Nguồn ưu tiên: [phân công](<../requirements/assigne_list.md#L58-L92>) → [No18](<../requirements/No1_muon_tra_thiet_bi.md#L1482-L1527>) và [HTML No18](<../requirements/No1_muon_tra_thiet_bi.html#L284-L285>) → [contract](<../api-contract.md#16-t5-c03-66--popup-trả-và-nhiều-ảnh-phase2>). [Quyết định tối thiểu gửi A review trước triển khai](https://github.com/Nanromii/team_16_no_1/issues/66#issuecomment-8222669446); đây không phải phản hồi đồng ý của A.
- Chỉ NC No18 **1 điểm khối lượng**. Không đổi schema/seed/helper/starter/runtime/lockfile/CI/protection, không cron/SMTP/profile/Admin images/CSV #64 hoặc viewer SH01. Không cộng nhiều ảnh trả thành NC thứ9, không dùng NC chặn nghiệm thu BB/#69.

## 2. Ma trận yêu cầu → wiring → expected/actual

| Nhóm yêu cầu #66 | Wiring | Expected | Actual / bằng chứng mới |
|---|---|---|---|
| Popup từ No16, đúng transaction của mình | [UserDeviceListView](<../../final-frontend/src/views/UserDeviceListView.vue>), [userDeviceAction](<../../final-frontend/src/composables/userDeviceState.js>), [LoanActionView](<../../final-frontend/src/views/LoanActionView.vue>) + [AppDialog](<../../final-frontend/src/components/AppDialog.vue>) C02 | Borrow dùng device ID; return dùng own current_transaction_id; không đổi hash/reload; chỉ server own-open cấp detail | Browser36: real login/popup roundtrip, người khác không có action và GET404; HTTP556 kiểm guest/Admin/User/CSRF/ID/owner. Model không tin client user_id/returned_date |
| Thông tin/ảnh mượn read-only | GET [return.php](<../../final-api/app/controller/return.php>), [LoanModel.findOpen](<../../final-api/app/model/loan.php>) | Room/time/note/5 ảnh phase1 không bị sửa/xóa khi trả | Browser kiểm read-only, bytes cả5phase1 trước/sau; HTTP snapshot tất cả cột mượn và ảnh gốc |
| 1–5 jpg/jpeg/png ≤5MiB/file, phase2 order | [LoanInput.images](<../../final-api/app/controller/loan_common.php>) dùng chung C02; [LoanModel.write](<../../final-api/app/model/loan.php>) | Validate tất cả trước ghi; `images[]` contiguous, không mixed/nested/sparse; type2/sort_order1..N | HTTP:1/5,5×exact5MiB,0/6,đuôi/MIME/GIF/quá5MiB/shape; response/DB/file order đúng. Unit177/bộ parser/outcome70 kiểm shape/save-time indexed error |
| Transaction/owner/server time/concurrency | Writer T4 giữ nguyên device→shared User→conditional UPDATE id+owner+returned_date NULL, NOW()+07:00 | Trả một lần, không max_hours lịch sử; ảnh/cột trả cùng transaction; phase1 nguyên vẹn | HTTP556: trả hộ/lặp/hai request thật5ảnh đồng thời →200+404, đúng5phase2rows; server time trong khoảng DB NOW; known rollback ảnh3 giữ lượt mở và không file mới |
| Rollback/cleanup/unknown | C02 ownership list + abortWrite, không viết lại writer | Known rollback dọn toàn bộ ảnh request; unknown giữ ảnh/khóa resend, cleanup lỗi một tên không bỏ qua tên sau | HTTP trigger thứ3 phase2 + thiếu upload dir thật; outcome70 **PDO injection/owned files**, gồm rollback throw/false/noactive/COMMIT boundary và lỗi cleanup. Không phải physical network disconnect/OS crash |
| Hủy/×/ngoài/Escape, error giữ draft | AppDialog, LoanActionView, [loanState](<../../final-frontend/src/composables/loanState.js>) | Trước gửi không POST; busy/unknown chặn đóng/gửi lặp; đối soát chỉ GET bỏ draft cũ | Browser36:4cách đóng zero POST;422indexed giữ5Files/note; injected lost request không replay; delayed response sau actual commit vẫn khóa đóng/double click1POST; đối soát list không POST |
| Refresh/filter/focus/responsive/lifecycle | No16 applied state, identity+action:id key, File/objectURL dispose | Thành công đóng/read lại applied filters/page, nút Mượn hợp lệ; Tab/ShiftTab trap/return focus; không stale khi đổi User/logout/unmount | Browser36 trên1440×1000/390×844: applied filter20rows không lấy draft chưa gửi, focus nút dòng refreshed; URLs revoke; real session loss và late GET/POST không hồi sinh form. Unit có User-switch riêng cả read/write |
| History/dashboard/BB | [HistoryModel](<../../final-api/app/model/history.php>), [AdminOverviewModel](<../../final-api/app/model/admin_overview.php>), route BB trong [App](<../../final-frontend/src/App.vue>) | Một transaction/row, alias ảnh đầu đúng phase; open/overdue giảm1; BB một ảnh còn chạy | HTTP556 và browser36: History trước/sau popup,10ảnh vẫn1row/count, đúng ảnh đầu; dashboard giảm đúng1. History135/No161248/BB browser28/C02 browser30 PASS. **CSV chưa triển khai nên không có CSV PASS**; bàn giao B không JOIN ảnh làm nhân dòng |

## 3. Môi trường và kết quả thực chạy

PHP **8.6.0 NTS**, Node **26.14.0**, Vue **3.5.47**, Vite **8.4.1**, MariaDB **10.4.32**; Chrome/Playwright có sẵn ngoài dependency app. Không dùng PATH Node24 để build hoặc đổi mốc. Datadir/API copy/config/session/upload/log ngoài Git, **instance mới loopback43376**, không3306/DB làm việc.

API loan8000/18000 cùng DB **final_course_t4_c03**; Apache/PHP8.6CGI18080 cùng bản copy/DB; History18001/DB **final_course_t4_b02**, No1618002/DB **final_course_t4_c02** riêng. Các API copy khớp hash toàn bộ app PHP trừ private DB config. Snapshot loan và browser writers chạy **tuần tự**. Frontend production build preview5173 dùng backend8000; đây là server test dự án, không thay GUI DSH.

Profile: `upload_max_filesize=8M`, `post_max_size=32M`, `max_file_uploads=20` (≥6), Apache `LimitRequestBody=41943040`; budget5×5MiB+overhead <32MiB. Không đổi XAMPP/global config. Proxy chặn trước PHP có thể trả HTML; JSON413 chỉ chứng minh ở SAPI dưới đây.

| Suite / lệnh từ gốc repo, runtime pin | Kết quả cuối30/12 |
|---|---|
| `php -c $phpIni tests/loan_check.php $loanApiCopy` | **556 assertions PASS**, gồm cleanup cuối; HTTP/PDO/upload và hai worker thật, C01 endpoint/protocol B fixture có nhãn |
| `php -c $phpIni tests/borrow_upload_limit_check.php $loanApiCopy` | **10 PASS**, actual ApacheCGI32MiB+1→413JSON và per-file SAPI overflow→indexed422 cho borrow/return, không DB/file mutation |
| `php -c $phpIni tests/loan_outcome_check.php` | **70 PASS**, parser + PDO fault injection/owned files, không real disconnect |
| `node final-frontend/tests/return-popup.browser.mjs` | **36 PASS**, real Vue/PHP/DB + injections422/network/delayed responses có nhãn; không pageerror. Chạy lại cùng source sau dọn handler App và cải thiện ảnh evidence vẫn36PASS, không cộng các lượt |
| `node final-frontend/tests/borrow-popup.browser.mjs` | **30 PASS**, hồi quy C02; locator trả scoped trong dialog vì No16 nay mở popup, không xóa assertion |
| `node final-frontend/tests/loan.browser.mjs` | **28 PASS**, giữ kiểm route BB borrow/return một ảnh bằng deep link; popup đã có suite riêng |
| `php -c $phpIni tests/history_check.php $historyApiCopy` | **135 PASS**, DB/source/HTTP identity guards, không đổi History code |
| `php -c $phpIni tests/user_device_search_check.php` | **1248 PASS FINAL**, quyền/privacy/query/count/fixture cleanup |
| `php -c $phpIni tests/auth_check.php` / `tests/upload_check.php` / `tests/mail_check.php` | **46 /48 /71 PASS**; mail test double/local socket, **không SMTP live** |
| `node --test final-frontend/tests/*.test.js` | **177/177 PASS**, component thật Vue custom renderer/API-session mock, gồm return modal1–5 và route single, không nhận là browser |
| `npm --prefix final-frontend run build` | **PASS82modules**, Node26.14.0/lockfile giữ nguyên |
| PHP lint toàn bộ tracked app/batch/tests/database | **73files PASS**, PHP8.6.0 |

### Lượt chưa đạt và cách sửa, không tính thành PASS

- Lần HTTP đầu cURL status0 ở request6×5MiB, worker vẫn trả422; rerun độc lập đi tiếp. Không nới timeout/giới hạn nghiệp vụ hoặc suy nguyên nhân outage; thêm `curl_error()` vào assertion để chẩn đoán transport lần sau.
- Fixture return lỗi file cuối ban đầu dùng PHP array union đưa key4 lên đầu multipart nên lỗi đúng theo thứ tự nhận thành slot0; sửa fixture thay value giữ vị trí key4. Full rerun556PASS, không đổi parser để né lỗi.
- C02 browser ban đầu trùng locator Trả ở row và dialog sau thay UI; scope submit trong dialog, full rerun30PASS. Unit lượt đầu173 là intermediate trước thêm4return lifecycle tests; final177.
- Script khởi tạo runtime ngoài Git ban đầu dùng option mysql_install_db không hỗ trợ; bỏ option sau kiểm lỗi, init datadir mới thành công. Không sửa app/schema vì lỗi setup.

### Cleanup và giới hạn

Fixture popup dùng [CLI create/cleanup](<../../tests/borrow_popup_fixture.php>) tag `t5-borrow-<16hex>`, chỉ xóa rows tag và basename generated không còn tham chiếu. CLI không tạo phiên/bypass auth. BB browser không dùng tagged device nên đã dọn riêng **hai** transaction device23/User3/date/note/returned identity khớp, refcheck từng file trước unlink. Loan/History/No16 sau cleanup về **24devices/21seedloans/0triggers**; không reset AUTO_INCREMENT hoặc xóa DB người dùng. Source/config/log/raw cookie/token/dump/runtime không commit. Sau kiểm cuối đã shutdown MariaDB43376 sạch và dừng toàn bộ worker/CGI/preview test riêng; không để dịch vụ test chạy nền.

Không test Oracle MySQL/máy A-B mới/load lớn/OS crash/physical disconnect hoặc CSV/SMTP live; không giả exactly-once/atomic DB+filesystem. Unknown giữ ảnh và cần đọc/đối soát; unlink bị OS từ chối có thể cần vận hành. Không lấy số regression cũ của C02/T4 hoặc run CI thay nghiệp vụ mới.

## 4. Tái lập an toàn

1. Chọn runtime đúng mốc theo [setup](<../development-setup.md>); tạo instance/datadir mới ngoài Git/non3306. Tạo từng DB mới/rỗng đúng tên guard, import [schema](<../../database/schema.sql>) → [seed](<../../database/seed.sql>) và copy [fixture PNG](<../../database/fixtures/README.md>). Không import đè DB làm việc.
2. Copy app API sang private directory, chỉ thay config DB của copy; CLI/API dùng cùng ini/session path riêng. Hai worker8000/18000 và CGI18080 phục vụ loan copy; không dùng các suite snapshot đồng thời với browser/fixtures.
3. Chọn `$phpIni`, `$loanApiCopy`, `$historyApiCopy` ở ngoài Git; credentials test riêng qua môi trường, không đưa vào log/PR.

```powershell
# Lệnh php/node/npm phải là runtime pin; không thay engine-strict/lockfile.
$env:NO1_TEST_DSN='mysql:host=127.0.0.1;port=<isolated-port>;dbname=final_course_t4_c03;charset=utf8mb4'
php -c $phpIni tests/loan_check.php $loanApiCopy
php -c $phpIni tests/borrow_upload_limit_check.php $loanApiCopy
php -c $phpIni tests/loan_outcome_check.php
node --test final-frontend/tests/*.test.js
npm --prefix final-frontend run build

# Frontend preview5173/backend8000; Playwright không thêm dependency app.
$env:NO1_PLAYWRIGHT_MODULE='<external-playwright>/index.mjs'
$env:NO1_CHROME_PATH='<installed-chrome>/chrome.exe'
$env:NO1_BROWSER_URL='http://127.0.0.1:5173'
$env:NO1_SCREENSHOTS='<private-evidence-dir>'
$tag='t5-borrow-'+[guid]::NewGuid().ToString('N').Substring(0,16)
try {
  $env:NO1_BORROW_FIXTURE=php -c $phpIni tests/borrow_popup_fixture.php $loanApiCopy create $tag
  if ($LASTEXITCODE) { throw 'fixture failed' }
  node final-frontend/tests/return-popup.browser.mjs
  if ($LASTEXITCODE) { throw 'browser failed' }
} finally { php -c $phpIni tests/borrow_popup_fixture.php $loanApiCopy cleanup $tag }
# C02 regression dùng cùng create/finally wrapper, thay tên browser suite.
# BB suite ghi device23: sau chạy dọn đúng transaction IDs/note đã xác minh, không xóa theo date đơn độc.

# History copy/DB riêng ở18001, không đổi guard để tái dùng DB loan.
$env:NO1_TEST_DSN='mysql:host=127.0.0.1;port=<isolated-port>;dbname=final_course_t4_b02;charset=utf8mb4'
$env:NO1_TEST_BASE_URL='http://127.0.0.1:18001/app/controller/devices.php'
php -c $phpIni tests/history_check.php $historyApiCopy
# No16 copy/DB riêng ở18002.
$env:NO1_TEST_DSN='mysql:host=127.0.0.1;port=<isolated-port>;dbname=final_course_t4_c02;charset=utf8mb4'
$env:NO1_TEST_API_URL='http://127.0.0.1:18002/app/controller'
php -c $phpIni tests/user_device_search_check.php
```

## 5. Bằng chứng giao diện

Ảnh chỉ tài khoản/dữ liệu fixture giả; không token/password/cookie/email thật. Dialog cuộn nội bộ; mỗi viewport có ảnh đầu (thông tin chỉ đọc) và cuối (Files/nút); không chụp fullPage mobile kéo dài ngoài viewport.

- [Desktop1440 — thông tin](<assets/t5-c03/desktop.png>) · [Desktop — ảnh trả](<assets/t5-c03/desktop-files.png>).
- [Mobile390 — thông tin](<assets/t5-c03/mobile.png>) · [Mobile — ảnh trả](<assets/t5-c03/mobile-files.png>).

## 6. Checklist và bàn giao

### Triển khai

- [x] Popup No16 đúng own-open transaction, read-only mượn/ảnh, dùng C02 component/state/AppDialog.
- [x] Phase2 từ1–5file/order/sort_order, giữ phase1 và legacy image/BB routes.
- [x] Conditional UPDATE/giờ server/quyền/trả lặp/concurrent/no max_hours lịch sử giữ nguyên T4.
- [x] Success/known errors/filter/focus/busy/unknown/đối soát không replay và cancel không ghi.
- [x] Desktop/mobile/keyboard/File/objectURL/identity/unmount; History/dashboard đúng phase/count; **CSV ngoài phạm vi/chưa test**, đã bàn giao B.
- [x] Contract/client/auth/upload/DB/setup/shell/handoff/PROGRESS và cross-checkpoint liên quan cập nhật sau triển khai; không sửa yêu cầu gốc.

### Kiểm thử

- [x] Quyền/own-open/ID/server time/trả hộ/lặp/hai request/ảnh gốc — HTTP556 và real browser.
- [x] Boundary/order/last-file/DB rollback/cleanup/unknown + actual CGI413 —10CGI/70outcome; injection phân biệt rõ.
- [x] Hủy/×/ngoài/Escape/error/doubleclick/phiên/focus/mobile và popup→History→popup return→History/dashboard36, BB28/C0230.
- [x] Runtime pin/lint/build/regression/fixture cleanup, không ghi dữ liệu cần giữ hoặc commit secret/runtime.

### Nghiệm thu

- [x] Ma trận expected/actual, source SHA/lệnh/giới hạn và ảnh UI/keyboard có bằng chứng.
- [x] A đã [review COMMENTED trên1bdb13f](https://github.com/Nanromii/team_16_no_1/pull/76#pullrequestreview-6561719199) đồng ý merge; đổi class dùng chung `borrow-dialog` → `loan-dialog` cả template/CSS. Bàn giao History/CSV giữ một transaction/row, first-image đúng phase; không giả B review hoặc A APPROVED.
- [x] [PR76](https://github.com/Nanromii/team_16_no_1/pull/76) liên kết `Closes #66`, reviewer A request. HEAD **`12986138e1fb8d7e526fc633476115b0daba36b1`** có [CI52766672411](https://github.com/Nanromii/team_16_no_1/actions/runs/52766672411) **PHP lint + Frontend build SUCCESS2/2**, match headSha trực tiếp; PR MERGEABLE/CLEAN tại snapshot CI này, lúc đó chưa review; A đã review sau đó trên1bdb13f (mục8). Commit docs follow-up sau đó phải kiểm CI riêng; final-HEAD/run bàn giao ghi trực tiếp trên PR/issue, không dùng run1298613 thay HEAD mới.
- [x] PR76 merged main703efc4/CI exact HEAD+main SUCCESS/smoke mới29unit+70outcome+36return-popup/#66Closed; C-NC-02 Completed (mục9). Snapshot tạo PR ban đầu không merge; yêu cầu mới của chủ repo cho phép merge sau CI xanh, không bật auto-merge/bypass protection.

## 7. Rà soát docs toàn dự án

Đã rà danh mục43Markdown tracked trước task, requirements HTML và các tham chiếu T5-C03/#66/No18/popup trả trên toàn repo (không quét worktree/runtime/node_modules thành docs dự án). Cập nhật tài liệu hiện hành và các đầu nối C02/T4/History/No16/overview/reminder; giữ nguyên số test/date/SHA/checkbox lịch sử. Requirements MD/HTML/phân công/đề gốc archive, fixture guide và checkpoint không đổi contract không cần sửa để tạo diff. CSV/SH01/No15/C04 live/#69 acceptance không tick nhầm. Cập nhật18Markdown (17guide/checkpoint cũ + checkpoint C03 mới) và4ảnh; validator toàn44Markdown: **1252local targets,78line anchors,26selected heading links,0failure**, `git diff --check` PASS. Link ngoài và mọi heading lịch sử không được coi đã kiểm chỉ vì local-target validator PASS.


## 8. Tiếp thu review PR76 —30/12/2026 UTC+7

- Đã fetch origin, checkout đúng `feat/t5-c03-return-popup-multi-image`, pull `--ff-only origin feat/t5-c03-return-popup-multi-image`; local/remote cùng1bdb13f và sạch trước sửa. Không checkout nhánh profile của A hoặc lấy code chưa merge.
- Tuấn [review trên1bdb13f](https://github.com/Nanromii/team_16_no_1/pull/76#pullrequestreview-6561719199) lúc21:33:51UTC+7: không blocker, đồng ý merge. Trạng thái API **COMMENTED**, không APPROVED và không có inline thread cần resolve. Góp ý tên class hợp lệ: đổi template và selector `.borrow-dialog` thành `.loan-dialog`, giữ nguyên width800px/responsive/lifecycle/logic. Handoff cho B giữ1transaction/row, first-image theo phase, không JOIN ảnh nhân dòng; không triển khai/test CSV #64 hoặc giả B review.
- Lượt mới sau sửa trên PHP8.6.0/Node26.14.0: **177/177 frontend unit,70 parser/PDO-outcome,73 PHP lint,production build82modules PASS**. Browser thực Vue→PHP→MariaDB43376 chạy tuần tự **36 return-popup +30 borrow-popup PASS** sau rename; fixture tagged và file không còn tham chiếu được dọn trong `finally`. Lượt đầu mở preview sai cwd nên báo thiếu dist, sửa cwd về frontend rồi chạy đạt; không tính lượt lỗi setup là PASS. Bằng chứng CI/merge cập nhật theo kết quả riêng, không coi full HTTP556/CGI10 trước đó là rerun trong lượt review. Không đổi backend/schema/seed/helper/lockfile/runtime/CI/protection.
- Rà toàn bộ44Markdown tracked cùng requirements MD/HTML và đầu nối No16/Loan/History/overview/C02/handoff. Sửa banner/acceptance còn nói chưa review; README bổ sung popup Trả và shell phân biệt event điều hướng T4 lịch sử với AppDialog hiện tại. Giữ yêu cầu gốc và số test/date/SHA lịch sử. CI final HEAD mới phải kiểm sau push trực tiếp trên PR, không dùng run1bdb13f thay cho commit mới.
- Audit issue chỉ tick khi có bằng chứng: #59 In Progress trên nhánh riêng, chưa đủ gate cho #61/#68/#69. #63 có dependency62 được tick sẵn nhưng #62 còn ô acceptance merge+smoke+Closed chưa đủ (không tìm thấy smoke exact-main sau PR73); không gỡ blocked chỉ vì #62 Closed. #67 thực tế đã Closed thủ công lúc17:21:45UTC+7 nhưng không có bằng chứng live mới; không tick live/Completed, không reopen hoặc gửi mail trong task này. #69 còn ô dependency60 sót dù C01 đã Completed; chỉ đồng bộ ô đó, không thực hiện ALL01. #64 chưa triển khai, không tick các mục CSV.


## 9. Chốt sau merge PR76 —30/12/2026

| Gate | Bằng chứng |
|---|---|
| Review/phản hồi | A COMMENTED trên1bdb13f, đồng ý merge; rename dùng chung67dd86c, docs794c21f; [phản hồi xử lý](https://github.com/Nanromii/team_16_no_1/pull/76#issuecomment-8227464842). Không giả APPROVED hoặc B review. |
| CI exact final HEAD | **794c21fea7214f30f5b68822e9008765af460d57**, PHP lint+Frontend build **SUCCESS2/2**, [run52791942866](https://github.com/Nanromii/team_16_no_1/actions/runs/52791942866). |
| Merge/Closed | PR76 merged **703efc46f19ab1644d05a5b0b1932897d92ce6c6** lúc **23:31:56UTC+7**; #66 Closed lúc23:31:57. Merge thường có match-head-commit, không force/admin bypass/auto-merge. |
| CI exact-main | **703efc4**, CI SUCCESS; [run52792456558](https://github.com/Nanromii/team_16_no_1/actions/runs/52792456558), khác run HEAD. |
| Smoke mới sau merge | Checkout local main/pull --ff-only, tree app/tests/schema giống final PRHEAD. **29/29 loan component/state**, **70/70 parser/PDO-outcome**, **36/36 return-popup browser** PASS trên PHP8.6.0/Node26.14.0/Vue3.5.47/MariaDB10.4.32 riêng43376. Browser có actual borrow→History→return5ảnh→History/dashboard và labeled fault/lifecycle/mobile/keyboard. Không nhận HTTP556/CGI10/full177unit trước merge là rerun sau merge. |
| Cleanup | DB24devices/21transactions/0tagged devices/0triggers; tagged fixture và unreferenced files dọn trong finally. MariaDB43376 shutdown sạch; PHP API/frontend preview thử đã dừng. Không SMTP/CSV/feature issue khác. |

- [x] C-NC-02 và acceptance #66 đủ checklist/test/review/CI/merge/smoke/Closed; **Completed** riêng C03, không toàn T5/#69.
- Audit các issue hiện tại: #59/PR77 có source+checkpoint/test do A công bố trên nhánh riêng, tick7triển khai+3kiểm thử (success/boundaries/quyền/password) và1ô CI HEADfc9eb7e đã xanh; **không** tick fault/mobile/logout/regression đầy đủ, acceptance tổng/reviewer/merge/smoke/Closed. Không chạy/sửa tính năng profile. #69 chỉ tick dependency60 đã Completed; C03 record tick sau có đủ gate, không tick hồi quy ALL01 chưa chạy. #61/#68/#69 vẫn blocked bởi #59; #63 không gỡ blocked vì #62 thiếu xác minh smoke exact-main, dù dependency62 được tick từ trước. #64 không tick CSV chưa làm. Không đổi body/labels/state issue khác ngoài các checkbox có bằng chứng.
- Body GitHub #66/#69 đã bị lỗi mã hóa từ trước; thao tác checklist bảo toàn chính xác mọi ký tự không phải `[ ]`→`[x]`, không tự rewrite issue khác. Bằng chứng UTF-8 hiện hành nằm trong checkpoint/PR comment, không nhận body lỗi là thay đổi yêu cầu.
- Docs hậu merge chỉ cập nhật trạng thái có sự kiện thật, không thay source/tests/requirements/schema/CI/lockfile; qua PR docs riêng về main để không push thẳng main. Các snapshot tạo PR/triển khai trước merge và số test lịch sử ở mục3/7/8 được giữ đúng thời điểm.
