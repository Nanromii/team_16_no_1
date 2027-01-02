# T4-B03 — Đăng ký và sửa thiết bị (No9/No10)

> **Hồ sơ lịch sử theo ngày/SHA bên dưới.** Nghiệm thu BB cộng dồn và trạng thái T5 mới xem [T5-ALL01](<t5-final-acceptance.md>), [PROGRESS](<../../PROGRESS.md>). No15/overview/CSV đã main; không suy test mới từ số liệu lịch sử, không rewrite checkbox/ảnh cũ. Nghiệm thu sau toàn NC theo [#81](https://github.com/Nanromii/team_16_no_1/issues/81).
>
> **No10 NC — cập nhật02/01/2027 UTC+7:** [T5-B02 #63/PR79](<t5-b02-device-multi-image-edit.md>) **đã merge main `bd66fb1`, #63 Closed**; mở rộng thêm/xóa riêng ảnh và giữ BB của hồ sơ này. #41 Closed/PR56 merged; #62 Closed/PR73 approved/merged `db79eeb`; body #62 có ô acceptance cũ chưa tick, không gọi thiếu gate kỹ thuật hoặc suy có smoke mới. Contract hiện hành PR79 ở checkpoint B02; mọi kết quả T4 phía dưới giữ nguyên.

> **C04 — cập nhật trạng thái02/01/2027:** PR72/main0005cb6 đã có code/CI/smoke65+15 ngày30/12; #67 Closed thủ công nhưng **live inbox chưa nghiệm thu**, không Completed hoặc bật lịch/gửi thật. [Nguồn](<t5-c04-overdue-reminder.md>); không đổi kết quả lịch sử dưới đây.

## Snapshot hiện hành ALL01 — 26/12/2026 (UTC+7)

**Chốt hiện hành:** T4 đã main qua PR56/02ba1db, #41 Closed; CI HEAD/main và smoke sau merge2641HTTP/49browser PASS. Chức năng cá nhân đã có đủ bằng chứng theo nguồn cuối tài liệu. PR56 không có review mới; tại snapshot26/12, T5 chưa triển khai. Tổng quan mới ở PR #70 được ghi riêng đầu tài liệu; No15/NC khác chưa làm; trạng thái T5 sau snapshot xem PROGRESS ở đầu tài liệu (C02 đã Completed qua PR71/main `8680a90`/#65 Closed). [Ma trận T4](<../../PROGRESS.md>).

> **Lưu trữ lịch sử B03/No9–10:** toàn bộ các mục đánh số bên dưới là snapshot triển khai/test/gate tại ngày và SHA được ghi (20–26/12 trước ALL01). Các câu chưa merge/Open/In Progress/Ready/disabled/B endpoint chưa có chỉ đúng khi ghi, không hiện hành; giữ nguyên số test và loại fixture/mock/real, không biến thành rerun mới. Phần “ALL01 bổ sung” cuối tài liệu tách riêng kết quả mới.

## 1. Lịch sử trước merge — 26/12/2026 (UTC+7)

- Owner **B — Snowyn-856**, reviewer **C — Nanromii**; [issue #37](https://github.com/Nanromii/team_16_no_1/issues/37), [PR #55](https://github.com/Nanromii/team_16_no_1/pull/55).
- **In Progress**, branch `feat/t4-b03-device-create-edit`; đợt hoàn thiện bắt đầu từ HEAD `3e63ef1`, đã chứa main `2787c40`. API/test tại `f6d7599`, Vue/test tại `b4283bf`; docs commit sau đó không đổi feature đã thử. Không thay tác giả các commit cũ, không force-push.
- Dependency trực tiếp chỉ **#13 + #36**, đều đủ checklist/test/merged main/Closed trước B03. Không có cạnh B03→C03; C03 có dependency riêng #13/#39.
- Review C ngày24/12 tại [comment PR55](https://github.com/Nanromii/team_16_no_1/pull/55#issuecomment-8025100966) gồm7 nhóm. Bản sửa24/12 chỉ xử lý một phần; tài liệu cũ “PASS (test pending)”/checkbox chưa kiểm là sai và được thay bằng bằng chứng thực chạy bên dưới.
- **Chưa merge PR, chưa smoke exact-main mới, chưa Closed #37, chưa Completed.** Required CI phải kiểm trên HEAD cuối sau push, không lấy CI `3e63ef1` thay cho commit mới. Không tự nhận GitHub APPROVED; hiện review nguồn là comment C, không phải formal approval.

## 2. Đối chiếu7 nhóm review → phần hoàn thiện

| Nhóm | Thực hiện | Bằng chứng |
|---|---|---|
| PDO/GET/DELETE | Giữ constructor PDO injection; POST ghép cùng model/controller, không thay projection/filter/delete | HTTP B03 + hồi quy No8/No11 |
| Create/edit chưa đi hết | Option ID nhất quán string; query ID cả validate/update; code cho sửa; literal field/error IDs; hiển thị errors.image; đủ3bước | Browser thật44 checks + unit form23 |
| Validate/cleanup ảnh | Cả hai validate chỉ đọc và kiểm File đúng luật; model sở hữu save/rollback/refcheck; đọc result trước COMMIT; postcommit cleanup không giả rollback | Snapshot toàn DB+hash ảnh; exact2MiB; SQL/file faults; ảnh shared/secondary/old cleanup |
| Khóa/prefix | Parent IDs tăng dần→device; đọc lại source/free/prefix/unique dưới khóa; omitted type vẫn kiểm prefix; planned race409 | HTTP thật C01/create/transfer, borrow/edit hai thứ tự; ordered-lock/source-stale barriers |
| Gợi ý/UX/session | GET gợi ý cùng controller, max numeric+1 không reservation; suffix chữ/số; options retry; shared session403/identity/unmount/no replay | Contract mục7, HTTP hint/concurrent duplicate, unit/browser lifecycle |
| Harness hỏng/seed | Nạp model, explicit GET marker; DB b02/b03 allowlist+identity+source hash; fixture tự tạo, trigger mã hợp lệ, finally cleanup | HTTP suite thực chạy; snapshot giữ nguyên seed/files, không DELETE seed24 |
| Docs/checklist | PR có Closes #37; In Progress/contract/route/handoff; expected/actual và giới hạn thật; không dependency vòng | Hồ sơ này + PROGRESS + issue/PR sau push |

## 3. Phạm vi và contract đã review

[Controller](<../../final-api/app/controller/devices.php>), [model](<../../final-api/app/model/devices.php>), [contract](<../api-contract.md>):

- POST multipart `step=validate|create`; `?id=…` `step=validate|update`; Admin và CSRF cả hai bước. Allowlist query/body/file, ID decimal UINT32. Giữ GET/DELETE B02.
- Mã đúng6 A–Z/0–9 **không trim/uppercase**, unique trừ chính ID, prefix bằng loại hiện tại DB; name1–100, description1–1000 NFC/trim Unicode; flag0/1, tạo bỏ qua mặc định1. Edit không gửi type/flag/image giữ DB.
- **Bổ sung tối thiểu đã đối chiếu review C:** GET `devices.php?suggest_code=1&device_type_id=<id>` →200 `{code}`. Prefix hiện tại + max hậu tố4chữ số +1 (bắt đầu0001), bỏ qua hậu tố chữ khi tính max. Hết9999→409/errors.code để nhập thủ công; không reservation/không giới hạn suffix chỉ số. Không thêm route/framework/schema.
- Tạo bắt buộc1ảnh cả validate/final; sửa optional1ảnh; jpg/jpeg/png/gif≤2MiB, MIME thật, generated basename. Validate không move/unlink/ghi DB.
- Write hint nguồn→begin→khóa source/target IDs tăng dần→device→current open loan/source/prefix/unique→ghi DB/ảnh→đọc response→commit. Borrowed/source đổi409; unique422/code;1205/1213/1452 rollback409. Không tự retry.
- Model dọn ảnh mới sau rollback biết chắc + refcheck; COMMIT/rollback không rõ giữ ảnh/log đối soát và500 an toàn. Chỉ thay primary image, giữ ID/order và row ảnh ngoài BB, không làm UI nhiều ảnh NC. Dọn ảnh cũ sau commit nếu không còn tham chiếu; cleanup lỗi log, không báo update thất bại hoặc gửi lại POST.
- Vue [create](<../../final-frontend/src/views/DeviceCreateView.vue>)/[edit](<../../final-frontend/src/views/DeviceEditView.vue>): `#/devices/create`, `#/devices/edit?id=…`, ba bước dưới Header; Sửa lại giữ File input thực/preview, F5 lấy DB; unknown write khóa submit/yêu cầu kiểm danh sách. URL sai không gọi API,404 về No8 kèm notice. Options/gợi ý retry; response muộn không ghi đè mã nhập tay hoặc khôi phục draft đã bỏ.

## 4. Môi trường và cách tái lập an toàn

Thực chạy **PHP8.6.0 NTS, Node26.14.0, Vue3.5.47, Vite8.4.1, MariaDB10.4.32**, Chrome/Playwright ngoài dependency app. Runtime portable riêng, không đổi XAMPP/PATH toàn máy/lockfile/CI/schema/seed. `npm ci` theo lockfile thành công, audit0 vulnerabilities.

1. Tạo MariaDB datadir mới, bind loopback; DB rỗng **`final_course_t4_b03`** (phiên này port43356). Import [schema](<../../database/schema.sql>)→[seed](<../../database/seed.sql>), không import đè DB cần giữ.
2. Copy API ra ngoài repo; chỉ đổi DB config trong copy. Tạo `web/device`, `web/borrow`, `web/avatar`, copy đủ [fixtures](<../../database/fixtures/README.md>). Session/upload tmp riêng; PHP bật pdo_mysql/mbstring/fileinfo/curl/intl, UTC+7, upload8M/post12M.
3. Hai PHP workers cùng API/DB/session tại8000/18000. Standalone Apache2.4.58 + PHP8.6CGI tại18080 dùng cùng API copy; `post_max_size=12M`, `LimitRequestBody=32MiB` để PHP trả JSON413. Không sửa helper/giới hạn để né test. Vue5173.
4. Chạy tuần tự, **không chạy suite snapshot B03 cùng browser fixture/writer khác**:

```powershell
$env:NO1_TEST_DSN='mysql:host=127.0.0.1;port=43356;dbname=final_course_t4_b03;charset=utf8mb4'
$env:NO1_TEST_BASE_URL='http://127.0.0.1:18080/app/controller/devices.php'
$env:NO1_TEST_BASE_URL_2='http://127.0.0.1:18000/app/controller/devices.php'
$env:NO1_CHECK_413='1'
$env:NO1_TEST_POST_LIMIT_BYTES='12582912'
php -c <ini> tests/device_create_edit_check.php <apiCopy>
# No8/No11 regression (same DB, after B03 finishes and cleans up)
$env:NO1_TEST_BASE_URL='http://127.0.0.1:8000/app/controller/devices.php'
php -c <ini> tests/b02_edge_check.php <apiCopy>
php -c <ini> tests/history_check.php <apiCopy>

$env:NO1_PLAYWRIGHT_MODULE='<external-playwright>/index.mjs'
$env:NO1_CHROME_PATH='<installed-chrome>/chrome.exe'
$env:NO1_BROWSER_URL='http://127.0.0.1:5173'
node final-frontend/tests/device-create-edit.browser.mjs
node --test final-frontend/tests/*.test.js
npm --prefix final-frontend run build
```

[Harness](<../../tests/b02_test_common.php>) từ chối repo API, sai tên DB, khác identity DSN/config, PHP source lệch hoặc upload symlink/junction. Marker **GET thật** chứng minh HTTP cùng DB trước mutation. [Suite](<../../tests/device_create_edit_check.php>) chỉ sở hữu type/device/user/room/file tự tạo, scoped triggers, finally chờ/drain writer→cleanup→so toàn bộ rows/hash ảnh với snapshot. Races dùng session riêng, curl_multi + PROCESSLIST barrier, không giả sleep/counter là concurrency.

No5 cũ yêu cầu DB `final_course_c02`, No6 `final_course_c03` và workers8002/18002; hồi quy dùng **DB/API copy riêng khác** cùng instance loopback, không sửa harness unrelated hoặc trỏ nhầm DB demo. No2/No3 dùng explicit DSN/URL riêng; No3 CGI413 dùng Apache riêng18082.

## 5. Expected / actual thực chạy26/12

| Nhóm | Expected | Actual |
|---|---|---|
| B03 HTTP/PDO/full CGI413 | Đủ create/edit/readonly validate/strict fields/ID/quyền/ảnh/rollback/khóa | **2591 assertions PASS**, gồm roundtrip B03create→borrow→history→return→history thật |
| Boundary | code5/7/lowercase/invalid/prefix/type; Unicode100/101,1000/1001; flag sai kiểu | PASS cả validate và final create/edit; snapshot không đổi |
| Upload | thiếu/fake/MIME-extension/empty/+1byte lỗi; exact2MiB/jpg/jpeg/png/gif đúng | PASS, tạo/đổi thật và File save fault rollback |
| DB faults | devices INSERT/UPDATE + image INSERT/UPDATE lỗi không ghi dở/rác ảnh | PASS4 scoped triggers bằng mã hợp lệ; seed nguyên |
| Cleanup | ảnh shared/secondary giữ; primary đổi; unlink cũ lỗi không fake rollback | PASS real DB/files + owned-directory fault, log operational pending |
| Cạnh tranh | duplicate1winner; C01/create/transfer2thứ tự; ascending parents→device; stale409; borrow/edit2thứ tự | PASS HTTP thật, observed DB wait; expected201+422/200+409/422/409 |
| Browser | form create/edit/validate/noop/ảnh/F5/ID/Hủy/doubleclick/mobile | **44/44 PASS**, real login/API/DB; fault/delay403/lostresponse injections ghi rõ trong suite;0 pageerrors |
| Unit | SFC form/lifecycle/routes/client/state hồi quy | **144/144 PASS**,23form tests mới +1route test |
| No8 / No11 | giữ GET/DELETE/lọc/ảnh/lịch sử và locks/cleanup | Edge **378** (gồm device218) / history **135** / browser **28 PASS**; count tăng do isolation constructor checks, không cộng trùng |
| No2 / No3 | tìm/xóa và form upload/rollback/JSON413 T2 giữ nguyên | **52 /414 PASS**, No3 CGI thật |
| No5 / No6 | tìm/options/model và validate/create/unique2HTTPworkers | **27 /553 PASS** (No5 model-only theo suite gốc) |
| Auth/login/upload | helper và login lifecycle/upload không hỏng | **46 /54 /48 PASS** PHP8.6 |
| Kỹ thuật | PHP lint, frontend build, diff/links | **58 PHP PASS**, build **79modules PASS**, **5docs/189 local links** + diff check PASS trước commit |

Số assertion không phải số checkbox hay tỷ lệ nghiệm thu. Test nhánh này không thay smoke exact-main hoặc ALL01. Browser interception chỉ mô phỏng transport/status/delay; nghiệp vụ create/edit/ảnh/DB và concurrency được chứng minh riêng bằng API thật.

### Ảnh fixture đã che bí mật

[Desktop](<t4-b03/edit-desktop.png>) · [Mobile375px](<t4-b03/edit-mobile.png>). Chỉ dữ liệu demo/giao diện, không cookie/token/password/đường dẫn máy.

## 6. Checklist issue và gate còn lại

- Mục11 triển khai9/9 và mục12 kiểm thử7/7 được đối chiếu source + kết quả trên; không dùng checkbox cũ chưa kiểm làm bằng chứng.
- AC No9/No10 và khóa/rollback/hồi quy: có bằng chứng chức năng. Review7nhóm đã sửa, có review lại nội bộ phát hiện2P2 frontend (NFC boundary, pending suggestion khi bỏ chọn) và regression mới đã xử lý; không giả formal approval.
- PR phải có `Closes #37`, CI **HEAD cuối** PHP lint/Frontend build xanh và trao đổi cần xử lý đã phản hồi. CI cũ không đủ; ghi nguồn chính xác trong PR sau push.
- **Chốt gate cá nhân:** PR55 đã merged/#37 Closed, smoke exact-main1f70f5e2483HTTP/44browser và final ALL01/main02ba1db có nguồn; không giữ AC đã xảy ra là chưa chọn. Không nhận T5/nghiệm thu nhóm mới.
- Không đụng schema/seed/starter/lockfile/runtime toàn máy/workflow/protection; không nhiều ảnh UI/CSV/popup/profile/dashboard/cron NC.

## 7. Bàn giao và giới hạn

- C01/C03 nhận cùng lock protocol/current prefix/free/source; B02 GET/DELETE giữ nguyên (DELETE device→history không khóa parent ngược). C03 không phụ thuộc B03.
- ALL01 #41 chạy lại chuỗi B03→borrow→return→history trên main sau merge và mọi tiên quyết đủ4gate; không gỡ blocked chỉ vì PR55 đủ test local.
- Chưa kiểm Oracle MySQL, chưa ép riêng real deadlock1213/unknown-COMMIT disconnect; mapping/keep-file path đã review, timeout/protocol thực có test. DB+filesystem không nguyên tử qua OS crash, không có worker cleanup mới. Dọn ảnh cũ lỗi ghi log để vận hành đối soát, UI không retry POST.
- Không nhận smoke/main/Closed hoặc test máy A/B mới khi không có sự kiện đó. Seed24/ảnh mẫu được bảo toàn, fixtures test tự tạo được dọn; logs/runtime/session/upload ở ngoài Git.


## ALL01 bổ sung — kết quả mới, không cộng số lịch sử

- Runtime đo **PHP8.6.0 / Node26.14.0 / Vue3.5.47 / MariaDB10.4.32**; npm ci exact PASS. DB/API/session/tệp riêng loopback43361, DB3306 không đụng. Frontend144 là baseline trước fixes; **153/153 PASS sau Register FE guards, production build79modules PASS**;152 là intermediate, không cộng số.
- **Auth46/login54/upload48/schema142 PASS mới**. Schema trên DB fresh `final_course` cùng isolated43361, không nới guard/import đè DB cũ. **Mail71/A02backend101/A03backend90 PASS mới**, accounts+nav30 PASS. A03 actual HTTP/CGI413+exact-expiry SUT SQL clock+commit thật rồi throw giữ avatar; A concurrency là2PDO locks, không parallel HTTP, không browser A E2E/live Gmail mới.
- **Classroom update230/fault42/browser36 PASS mới**, actual PHP/DB/CGI413/COMMIT rồi throw; **No2 52/No3 414/B02edge378(gồm device218)/History135 PASS mới**. Không cộng count con hoặc số cũ.
- **Loan outcome23 PASS mới**: PDO injected + file owned thật, thay số9 baseline chứ không cộng. **Device outcome6 PASS mới**: PDO fault, không DB. COMMITattempt là boundary irreversible; rollback throw/false/noactive giữ ảnh và500, confirmed rollback hoặc deadlock1213 auto rollback xác định mới cleanup/conflict. Không real network disconnect/crash.
- **B03first2792 PASS** HTTP/PDO/CGI413 + real borrow/DELETE hai thứ tự; API copy lúc đó chưa gồm toàn fixes A/Classroom đang song song nên **chưa final toàn patch**. **B03 browser49 PASS mới**, gồm Unicode100emoji/101reject/NFC; fault/delay injection không là outage DB thật.
- Chốt ALL01: No16HTTP1248/browser39, B03final2789CGI413/browser49, Historybrowser28 PASS; PR56 đã main02ba1db/#41 Closed. Không cộng số intermediate.
- Receipt Gmail21–23/12 chỉ là artifact lịch sử. Chưa có credentials/recipient được ủy quyền cho live mới; không gọi loopback SMTP là inbox. Oracle MySQL/máy A-B mới/real disconnect chưa chứng minh.
- **Chốt sau ALL01:** #37 có smoke exact-main và final2789/browser49; PR56 đã merged main02ba1db, #41 Closed và postmerge2641HTTP/49browser PASS. Không còn blocker/chờ PR cũ. Tại snapshot26/12 chưa có T5; tổng quan mới theo [T5-C01/PR70](<t5-c01-admin-overview.md>), No15/NC khác chưa làm; trạng thái T5 sau snapshot xem PROGRESS ở đầu tài liệu (C02 đã Completed qua PR71/main `8680a90`/#65 Closed).

**Chốt kết quả ALL01 trước merge:** PHP62 lint, frontend153/153, build79 modules; A02101/A0390/mail71, No4230/fault42/browser36, No7644/browser34, No161248/browser39, C03427/browser28, B03final2789 có CGI413/browser49, History135/browser28 và Accounts13 đều PASS. Không cộng các lượt/intermediate; không gọi inbox21–23/12 là mail live mới26/12. Postmerge main02ba1db2641 HTTP/49 browser có nguồn riêng.

## Chốt kiểm chứng ALL01 — 26/12/2026

- Exact-main `1f70f5e` (archive độc lập, executable code/hash nguyên bản) có HTTP2483 + Chrome44 PASS mới; không bật optional413 trong lượt exact-main. CI main run51929309913 SUCCESS. PR55 merged/#37 Closed được đối chiếu GitHub.
- Bản sửa ALL01: final2789 HTTP/PDO/CGI413 + browser49 PASS, thêm real DELETE/borrow hai thứ tự, native Unicode100/101 và outcome6 injected. Một lượt snapshot fail do browser fixture do điều phối tạo đồng thời đã dọn và chạy lại độc lập; không tính lượt fail là pass.
- Fixes ALL01 đã lên main qua PR56/02ba1db, có postmerge smoke riêng; không lấy smoke cá nhân cũ thay lượt này.
