# T5-C01 — Tổng quan hôm nay trên Home Admin

> **Hồ sơ theo ngày/SHA bên dưới.** Trạng thái hiện hành và các mốc T5 xem [PROGRESS](<../../PROGRESS.md>); không suy kết quả kiểm thử mới từ hồ sơ lịch sử.

> **Đối chiếu C04 sau merge30/12:** PR72/main0005cb6 đã review/CI/smoke65+15 PASS; live inbox chưa nghiệm thu, #67 Closed thủ công nhưng live acceptance còn thiếu, không bật lịch/gửi thật. [Nguồn/checklist hiện hành](<t5-c04-overdue-reminder.md>); không đổi kết quả lịch sử dưới đây.

## 1. Trạng thái và phạm vi

- Issue [#60](https://github.com/Nanromii/team_16_no_1/issues/60), owner C — Nanromii, reviewer A — tuan-hoang-le. Branch `feat/t5-c01-admin-overview` từ exact-main `2a256c05bf572a04f23421cc760ef3f2437b6ecb` (Git sạch).
- **Lịch sử trước merge ngày28/12/2026 UTC+7: In Progress; A đã [review COMMENTED trên22b59ed](https://github.com/Nanromii/team_16_no_1/pull/70#pullrequestreview-6527214196), kết luận không blocker.** Hai góp ý tùy chọn đều hợp lý và được tiếp thu: phòng thủ response200 sai shape và linh hoạt credentials/cổng DB test. Chưa có review lại trên follow-up; không biến chữ “Approve” trong body thành trạng thái GitHub APPROVED. Chờ CI HEAD mới/merge/smoke/Closed, không tự đóng issue hoặc mở gate NC. CI `22b59ed` [SUCCESS2/2](https://github.com/Nanromii/team_16_no_1/actions/runs/52085139883) là lịch sử, không thay CI commit bổ sung.
- Tiên quyết #41 Closed/PR56 merged `02ba1db`; #57 Closed/PR58 merged `2a256c0` đã xác minh trên GitHub trước tạo branch. Không rewrite kết quả lịch sử T4.
- Source/test ban đầu27/12: **`ac6b2d40cad9e9884d144ea86f28dbe460a06a0a`** / **`4ca7219e773e9b42fbcb0483282898ea103c99ac`**. Follow-up28/12 thay state/test/harness theo review tại **`57ce034b97ba48454f83066c20950a729cff3973`**; kết quả mới ở mục8, không dùng source/SHA cũ chứng nhận thay đổi mới. Commit docs kế tiếp chỉ đồng bộ tài liệu.
- Chỉ BB Tổng quan Admin. Không profile/đổi mật khẩu, biểu đồ, cron, CSV, nhiều ảnh hoặc báo cáo nghiệm thu toàn T5; không thay schema/seed/lockfile/runtime/helper/CI/bảo vệ main.

## 2. Wiring và quyết định contract

| Thành phần | Triển khai / phối hợp |
|---|---|
| [Controller](<../../final-api/app/controller/dashboard.php>) | Endpoint dự kiến trong contract cũ được giữ tên `dashboard.php`; GET/no query/Admin hoạt động, auth DB UTC+7, JSON/no-store; guest/User403, method405, query thừa422 |
| [Model](<../../final-api/app/model/admin_overview.php>) | PDO được inject; một snapshot REPEATABLE READ và một `SELECT NOW()`; count riêng không JOIN ảnh, oldest5 endASC/idASC, duration giây |
| [Component](<../../final-frontend/src/components/AdminOverview.vue>) / [state](<../../final-frontend/src/composables/adminOverviewState.js>) | Gắn dưới menu [Home Admin của A](<../../final-frontend/src/views/AdminHomeView.vue>); 4 thẻ, bảng/empty, timestamp UTC+7, loading/error/retry,403 recovery và dispose/revision; không cache/storage/polling |
| [App](<../../final-frontend/src/App.vue>) / [navigation](<../../final-frontend/src/utils/navigation.js>) | Key Home theo accountKey; exact History parser chung guard/mount, key History theo identity+hash, không allow prefix tùy ý |
| [History view](<../../final-frontend/src/views/HistoryListView.vue>) / [state](<../../final-frontend/src/composables/historyState.js>) của B | API/filter backend B không đổi. Deep link `#/history?overdue=1` đặt preset, bỏ từ khóa cũ để không lệch count. F5/back/forward giữ lọc; bỏ chọn+tìm đổi URL0 bằng replaceState. Route không query giữ preferences cũ |

Contract đầy đủ tại [API contract](<../api-contract.md>), tích hợp shell tại [hướng dẫn mục3](<../home-shell-integration.md#3-điểm-gắn-cho-tổng-quan-quản-trị-c--giai-đoạn-t5>); A đã review các file chung trong PR70 trên22b59ed (COMMENTED); follow-up giữ contract và backend History/Loan, chưa tự nhận A/B đã review commit mới.

- `devices_available` = flag1, kể cả đang mượn; `devices_broken` = flag0. “Đang rảnh” là khái niệm riêng; UI giải thích để tránh hiểu nhầm.
- `open_loans` = chưa trả; `overdue_loans` = chưa trả và end **<** DB clock (không ≤). Đã trả trễ không còn đang quá hạn.
- `loans_today` = `created` trong [00:00 hôm nay,00:00 ngày mai) UTC+7, không lịch bắt đầu dự kiến; trả xong vẫn là một lượt phát sinh hôm nay.
- Tối đa5 dòng, hạn sớm nhất rồi ID tăng dần; giờ/ngày làm tròn xuống, dưới3600giây hiển thị “Dưới 1 giờ”. Browser không tự tính theo timezone máy.
- EXPLAIN xác nhận covering indexes hiện có cho flag/open-overdue/created, không migration: `ix_devices_available`, `ix_transactions_overdue`, `ix_transactions_created`. Không JOIN ảnh/nhân row/count. Không write lock từ tổng quan.

## 3. Môi trường và kết quả ban đầu — 27/12 (lịch sử; follow-up mới ở mục8)

Chạy mới **27/12/2026 khoảng15:43–16:00 UTC+7**, không dùng số lịch sử T4 thay rerun. PHP **8.6.0** portable + PDO/mysql/mbstring/fileinfo/curl/intl, Node **26.14.0**, Vue **3.5.47** theo lockfile, MariaDB **10.4.32** riêng **43370**. Không truy cập/ghi DB3306; không thay runtime toàn máy. API copies, sessions, uploads, cookies, ini, logs nằm ngoài Git; Chrome headless/Playwright ngoài dependency app.

| Suite / nguồn | Expected | Actual |
|---|---|---|
| [Overview HTTP/PDO](<../../tests/admin_overview_check.php>) | Quyền/method/query/envelope/no-store; SQL KPI thật, nhiều ảnh không nhân count, midnight UTC+7, NOW chính xác, late return, oldest5/tie, History/count, zero DB/index/cleanup | **202 PASS** |
| [Overview unit](<../../final-frontend/tests/admin-overview.test.js>) + toàn bộ unit | Lazy load/retry, clear dữ liệu, latest wins/dispose/403, duration boundaries, exact role guard, preset thắng storage/paging; hồi quy client/Auth/forms | **159/159 PASS** toàn bộ, gồm6 test mới |
| [Overview browser](<../../final-frontend/tests/admin-overview.browser.mjs>) | Real Admin login/4cards/oldest5, keyboard link/filter/count/F5/back, mobile390, create device API→User UI borrow→Admin reload→UI return→History; failure states | **30 PASS**, không browser runtime error |
| [History HTTP](<../../tests/history_check.php>) trên DB seed riêng | No11 search/filter/pagination/detail/method/auth không hỏng | **135 PASS** |
| [Header/Home browser](<../../final-frontend/tests/header-home.browser.mjs>) | Header/avatar/logout/menu/role/route/session late-response + lỗi | **39 PASS** |
| [Loan HTTP/PDO](<../../tests/loan_check.php>) | Borrow/return/validation/quyền/CSRF/upload/cleanup và hai worker race thật | **427 PASS**, snapshot cleanup verified |
| [Loan browser](<../../final-frontend/tests/loan.browser.mjs>) | No17/18 roundtrip, desktop/mobile/File/late response/no replay | **28 PASS** |
| PHP lint / Vite build | Đúng runtime, không lỗi syntax/build | **66 PHP files PASS / 82 modules build PASS** |
| `git diff --check` / docs local links | Không lỗi whitespace; các target local mới tồn tại | PASS; **398 local targets / 8 docs** đã kiểm trước push |

### Ma trận dữ liệu/biên

- **DB rỗng thật:** schema mới không seed, mọi count0/list[], transaction đọc kết thúc; không DELETE/TRUNCATE seed để giả empty. DB rỗng thử tạo/xóa duy nhất `final_course_t5_c01_empty` sau guard.
- **9 thiết bị fixture:** 8 flag1+1 flag0; 7 lượt quá hạn,1 đúng hạn NOW,1 trả trễ; cùng hạn có tie ID. 3 ảnh thiết bị+3 ảnh mượn trên cùng dòng không nhân số.
- **Clock SUT:** `SET timestamp` trên PDO test duy nhất, gọi model thật tại00:00:00/23:59:59/ngày sau00:00:00. Clock reset trong finally; không có endpoint cho client chọn ngày và không chỉnh giờ server/toàn máy. SQL tham chiếu riêng dùng DATE(created), không sao chép query SUT.
- **Browser thật:**7 overdue fixture mới + seed, card count đối chiếu API; tạo thiết bị qua validate/create API thật, User đi form Vue mượn lịch quá khứ trong max_hours, KPI tăng theo created; User trả qua form, KPI và History giảm open/overdue nhưng giữ today.
- **Injection minh bạch:** browser network abort, empty response, delayed response và403 chỉ để kiểm UI state, không gọi đó là lỗi DB/quyền thật. Quyền thật và empty DB có suite HTTP/PDO riêng. Header/Loan suites cũng giữ nhãn injection của chúng.

## 4. Ảnh fixture (không dữ liệu người thật)

[Desktop1440](<assets/t5-c01/desktop.png>) · [Mobile390](<assets/t5-c01/mobile.png>). Ảnh chụp Vue→PHP→DB thật với tag fixture; chỉ tên seed `.invalid`/tag, không cookie/token/password/email thật hoặc đường dẫn máy. Đã xem ảnh và kiểm không horizontal overflow.

## 5. Tái lập an toàn

1. Dùng runtime đúng mốc theo [setup](<../development-setup.md>). Tạo MariaDB **riêng**, bind127.0.0.1 trên cổng **khác3306** (ví dụ43370), data directory mới ngoài Git; không dùng DB3306 hoặc import đè DB cần giữ. Cổng43370 không còn bị cố định trong hai script; cổng khác3306 tự nó không bảo đảm DB disposable.
2. Tạo DB mới `final_course_t5_c01`, import [schema](<../../database/schema.sql>) rồi [seed](<../../database/seed.sql>), cài [fixtures](<../../database/fixtures/README.md>). Copy toàn bộ API ra ngoài repo, chỉ sửa config kết nối của bản copy tới DB này; session.save_path/upload_tmp_dir riêng. App source của copy phải hash trùng repo (trừ config DB).
3. Chạy API copy8000 và Vue5173, không preview4173 để né CORS. Dùng cùng127.0.0.1, tài khoản seed qua login thật. Không tạo cookie/bypass public trong app.
4. Từ repo root, CLI:

```powershell
$env:NO1_TEST_DSN='mysql:host=127.0.0.1;port=43370;dbname=final_course_t5_c01;charset=utf8mb4'
$env:NO1_TEST_USER='<local-disposable-user>' # Mặc định root nếu không đặt.
# Đặt NO1_TEST_PASS trong terminal riêng (mặc định rỗng), không ghi mật khẩu vào Git/log.
$env:NO1_TEST_BASE_URL='http://127.0.0.1:8000/app/controller/devices.php'
php -c <private-ini> tests/admin_overview_check.php <disposable-api-copy>
node --test final-frontend/tests/*.test.js
npm --prefix final-frontend run build
```

5. Browser (Playwright/Chrome có sẵn ngoài app; không thêm dependency): đặt `NO1_PLAYWRIGHT_MODULE` tới entry module tuyệt đối, `NO1_CHROME_PATH`, `NO1_OVERVIEW_TAG=t5-overview-<16hex>`, optional `NO1_SCREENSHOTS` ngoài Git. Tạo fixture rồi **luôn cleanup trong finally**:

```powershell
try {
  php -c <private-ini> tests/admin_overview_browser_fixture.php <api-copy> create $env:NO1_OVERVIEW_TAG
  if ($LASTEXITCODE -ne 0) { throw 'fixture failed' }
  node final-frontend/tests/admin-overview.browser.mjs
  if ($LASTEXITCODE -ne 0) { throw 'browser failed' }
} finally {
  php -c <private-ini> tests/admin_overview_browser_fixture.php <api-copy> cleanup $env:NO1_OVERVIEW_TAG
}
```

HTTP suite dùng `NO1_TEST_USER/PASS` cho cả PDO đối chiếu và PDO DB rỗng; config API copy phải cùng server/database/credentials, suite đối chiếu DATABASE/hostname/@@port trước ghi. Browser fixture chỉ dùng credentials config API copy, không có root hardcode để thay. User thử cần quyền CREATE/DROP/DDL/DML trên `final_course_t5_c01` và `final_course_t5_c01_empty`, không cần quyền toàn server. Guard cả hai script giữ tên DB chính xác và từ chối3306, API root không phải source; browser còn yêu cầu tag chính xác; chỉ xóa transaction/device có tag, ảnh do fixture tạo không còn tham chiếu và không phải seed. Overview HTTP cleanup ID sở hữu, cookie tạm và DB rỗng riêng. Không commit logs/dump/runtime/config/ảnh upload.

6. Hồi quy trên DB seed mới riêng theo guard suite, không writer song song trên cùng snapshot. History: `final_course_t4_b02`/API18002; loan: `final_course_t4_c03`/hai API workers8000+18000. Chạy `php tests/history_check.php <history-api-copy>`, `php tests/loan_check.php <loan-api-copy>` với DSN tương ứng; browser Header/Loan như hướng dẫn trong suite. Loan browser tạo bản ghi và ảnh thử: giữ trong DB/API disposable rồi dọn fixture hoặc xóa môi trường riêng sau khi dừng server; không dùng DB cần giữ.

## 6. Checklist theo bằng chứng

### Triển khai (#60 mục11)

- [x] API Admin/DB thật và component trong Home có sẵn, không KPI hardcode/trang trùng/User.
- [x] Đủ4 thẻ, định nghĩa open/overdue/late returned chính xác.
- [x] UTC+7/created today/snapshot/index/no-image multiplication đã ghi contract và test.
- [x] Link History áp dụng filter thật, URL exact và F5/back/forward; không sửa backend B khi không cần.
- [x] Bảng≤5, đủ trường, stable ordering, duration; responsive/loading/error/retry/403/dispose.
- [x] Contract/docs/file bàn giao cập nhật; chỉ ghi In Progress trước merge.

### Kiểm thử (#60 mục12)

- [x] SQL/0/nhiều ảnh/hỏng/trả trễ/chưa đến hạn/NOW/midnight qua SUT thật.
- [x] >5/tie/duration/link filter/count/F5/back.
- [x] Real create→borrow overdue→return→overview/History, guest/User/API; desktop/mobile/keyboard và lỗi mạng.
- [x] Hồi quy Header/Home/menu, History và borrow/return T4.
- [x] Exact runtime/lint/build/unit; DB/API/files/session riêng, không secret/cleanup fixture, không log/dump/runtime vào Git.

### Nghiệm thu (#60 mục13)

- [x] Phạm vi kỹ thuật/matrix/source SHA/lệnh tái lập/giới hạn và ảnh UI có bằng chứng; batch không thuộc issue này.
- [x] Reviewer A đã phản hồi COMMENTED trên22b59ed, không có blocker; hai góp ý tùy chọn đã tiếp thu và kiểm thử follow-up (mục8). Chưa có review lại trên commit bổ sung, không ghi GitHub APPROVED.
- [x] [PR #70](https://github.com/Nanromii/team_16_no_1/pull/70) đã liên kết `Closes #60`; CI source/docs `074488a` đạt2/2.
- [x] CI sau đồng bộ liên kết docs `de5bc4d` đã [SUCCESS2/2](https://github.com/Nanromii/team_16_no_1/actions/runs/52084950115); lần cập nhật checkbox này chỉ đổi docs. Trạng thái HEAD cuối luôn đối chiếu trực tiếp [checks PR #70](https://github.com/Nanromii/team_16_no_1/pull/70/checks), không suy từ SHA trước.
- [x] PR70 merged main1297af4, #60 Closed; postmerge mới202 HTTP/PDO +34 browser PASS, CI HEAD/main SUCCESS. Chỉ xác nhận gate #60; gate khác của mỗi issue vẫn phải kiểm riêng.

## 7. Giới hạn còn lại

- Chưa kiểm Oracle MySQL hoặc tải production lớn; EXPLAIN trên MariaDB10.4.32/dữ liệu fixture không phải benchmark. Có covering index từ schema, không cần đổi schema tùy tiện.
- Cards/list là snapshot tại generated_at, không realtime. History tải sau có thể khác nếu có mượn/trả hoặc thời gian qua hạn giữa hai request; không khóa dữ liệu chỉ để cố định navigation.
- Scope chỉ Tổng quan BB; không gửi SMTP/batch, không tuyên bố test mail mới/No15/NC/toàn T5, không tự nhận nghiệm thu nhóm.
- CI chỉ lint/build, không thay test nghiệp vụ. A đã review bản22b59ed; follow-up phải có CI HEAD mới, merge theo quy trình hiện hữu, postmerge smoke/Closed. Yêu cầu hiện tại chỉ sửa/commit/push, không tự merge.

## 8. Tiếp thu review PR70 và rà soát docs — 28/12/2026

### Đánh giá so với #60

| Góp ý A (tùy chọn, không blocker) | Đánh giá / xử lý |
|---|---|
| Kiểm `response.data` trước gán state | **Hợp lý, cần cho lỗi response trong AC UI**: envelope200 hợp lệ không bảo đảm projection đủ field; summary/list/nested null có thể làm render throw hoặc hiện KPI thiếu. State kiểm timestamp/UTC+7, sáu count nguyên không âm, list≤5 và nested fields/ID/duration; sai shape ném `ApiError(kind:'response')`, không render dữ liệu cũ/giả0, không tự retry/refresh phiên. Kiểm sau guard active/revision, giữ latest-wins/dispose/403. Không sửa client/helper hoặc schema. |
| Cho test đổi cổng/credentials DB | **Hợp lý cho A/B tái lập T5-ALL**: HTTP suite dùng NO1_TEST_USER/PASS cho cả hai PDO phụ, mặc định root/rỗng tương thích cũ; hai script chặn @@port3306 thay vì buộc43370. Giữ đúng DB name, API copy, source-hash/identity guard HTTP, tag/cleanup fixture. Browser fixture vốn dùng config API copy nên không thêm nguồn credentials thứ hai. Không nới guard sang DB tùy ý/DB làm việc. |

### Kiểm thử thực chạy mới

PHP **8.6.0**, Node **26.14.0**, Vue **3.5.47**, MariaDB **10.4.32**; instance/datadir/API/files/session mới ngoài Git, **port43371**, tài khoản **không-root có mật khẩu**, quyền chỉ trên hai DB thử. Không kết nối/ghi3306; không sửa runtime toàn máy. Source PHP copy trùng repo trừ cấu hình DB, suite tự hash trước chạy.

| Suite | Expected → Actual28/12 |
|---|---|
| Toàn bộ frontend unit | **161/161 PASS**, gồm8 test overview (thêm2), ma trận19 payload sai shape, retry/zero/latest/dispose/403/History |
| Overview HTTP/PDO | **202 PASS mới** với credentials có mật khẩu/cổng43371, gồm DB rỗng thật/biên NOW/midnight/index/quyền/History và cleanup |
| Overview Chrome thật | **34 PASS mới** (30 cũ+4 kiểm malformed200/retry), create→Vue borrow→Vue return→Overview/History, mobile390/keyboard/F5/Back/Forward; không runtime error. Malformed200/network/empty/delay/403 là injections có nhãn, không DB outage thật |
| PHP lint / frontend build | **66 files PASS /82 modules PASS**, đúng runtime |

Browser fixture create/cleanup chạy thành công bằng config không-root trên43371; record/tệp tagged đã dọn trong finally, DB rỗng đã được HTTP suite dọn. Rerun riêng HTTP suite không đặt NO1_TEST_USER/PASS cũng **202 PASS** (kiểm tương thích mặc định, không cộng dồn với lượt không-root); API vẫn dùng user riêng. Sau cleanup xác minh DB về **24 thiết bị/21 lượt seed,0 thiết bị tagged,0 DB empty**. History135/Header39/Loan427+28 ở mục3 vẫn là lượt27/12, không tuyên bố rerun riêng ngày28/12; luồng liên thông mới nằm trong34 browser checks. Oracle MySQL/production/SMTP live/nghiệm thu nhóm không được nhận thêm.

### Rà soát toàn bộ tài liệu dự án

Đối chiếu danh mục **39 Markdown tracked** cùng HTML đặc tả: README/PROGRESS; DB/fixture; API contract/client, auth/shell/setup/mail/upload/handoff; scaffold/foundation; toàn bộ checkpoint T2/T4/T5 và requirements. Cập nhật **35 tài liệu liên quan** về response guard, credentials/port/quyền DB rỗng, review source/trạng thái và tích hợp History/Loan; không chỉ đổi overview checkpoint. Validator trên toàn39Markdown: **978 local targets và74 line anchors PASS**, `git diff --check` PASS (không xác minh link ngoài hay toàn bộ heading anchors). Các banner cũ nói toàn bộ dashboard chưa làm được tách khỏi snapshot T4 và dẫn sang PR70. Nội dung/kết quả/checkbox lịch sử không được biến thành test T5 mới.

Requirements/HTML mẫu, phân công BB/NC, mail và fixture guide giữ nguyên vì không đổi yêu cầu gốc, SMTP hoặc bộ ảnh; không sửa đề để hợp thức hóa code. PR58/#57 đã merged/Closed là baseline, không T5-ALL. Tại snapshot follow-up trước merge, C-BB-07/T5-C01 còn In Progress; trạng thái sau merge xem mục9. No15/NC khác và nghiệm thu/nộp cuối toàn T5 chưa hoàn tất; C02 sau đó đã Completed qua PR71/main `8680a90`/#65 Closed, [chốt CI/smoke riêng](<t5-c02-borrow-popup-multi-image.md#10-chốt-sau-merge--30122026>), không dùng số test C01 thay C02. CI mới/commit sau push đối chiếu trực tiếp PR70, không lấy xanh22b59ed thay HEAD mới.

## 9. Chốt sau merge và mở gate C02 — 28/12/2026 UTC+7

PR70 merged main **1297af4ccdf33feebffa1cf641ff5b90ab99c8d4**, #60 Closed. [CI HEAD6fb28f3](https://github.com/Nanromii/team_16_no_1/actions/runs/52253838344) và [main1297af4](https://github.com/Nanromii/team_16_no_1/actions/runs/52254432539) đều PHP lint/Frontend build SUCCESS. Trước tạo branch C02, Git sạch và suite kiểm source API copy khớp exact-main1297af4; chạy mới **202 HTTP/PDO +34 browser PASS**, gồm create→Vue borrow→Vue return→Overview/History, runtime PHP8.6.0/Node26.14.0/Vue3.5.47/MariaDB10.4.32, DB/API/files/session riêng43372. Fixture được dọn. Hai ô nghiệm thu GitHub còn sót đã đồng bộ theo bằng chứng này; review A giữ **COMMENTED**, không tự tạo approval mới. C-BB-07/#60 **Completed**, không đồng nghĩa toàn T5 hoàn tất. #65 đã kiểm thêm #41, gỡ blocked trước tạo branch; không tự mở gate C03 hoặc các issue khác.

## Liên thông T5-C03 —30/12/2026

[Popup trả C03](<t5-c03-return-popup-multi-image.md>) dùng writer hiện có, không đổi overview model/count query. Lượt HTTP556/browser36 mới kiểm sau trả5ảnh: open/overdue giảm đúng1, History đúng phase; ảnh không nhân count, lượt today vẫn theo created. Đây là regression liên thông trên branch C03, không rerun202/34C01 hoặc postmerge smoke mới. C03 đã có A review COMMENTED đồng ý merge, PR76 đã main703efc4/#66Closed, CI HEAD/main SUCCESS và smoke mới29unit+70outcome+36return-popup PASS, C03 Completed, C01 Completed không đổi.
