# T4-C01 — No7: Sửa loại thiết bị

> **Hồ sơ lịch sử theo ngày/SHA bên dưới.** Nghiệm thu BB cộng dồn và trạng thái T5 mới xem [T5-ALL01](<t5-final-acceptance.md>), [PROGRESS](<../../PROGRESS.md>). No15/overview/CSV đã main; không suy test mới từ số liệu lịch sử, không rewrite checkbox/ảnh cũ. Nghiệm thu sau toàn NC theo [#81](https://github.com/Nanromii/team_16_no_1/issues/81).

> **C04 — cập nhật trạng thái02/01/2027:** PR72/main0005cb6 đã có code/CI/smoke65+15 ngày30/12; #67 Closed thủ công nhưng **live inbox chưa nghiệm thu**, không Completed hoặc bật lịch/gửi thật. [Nguồn](<t5-c04-overdue-reminder.md>); không đổi kết quả lịch sử dưới đây.

## Snapshot hiện hành ALL01 — 26/12/2026 (UTC+7)

**Chốt hiện hành:** T4 đã main qua PR56/02ba1db, #41 Closed; CI HEAD/main và smoke sau merge2641HTTP/49browser PASS. Chức năng cá nhân đã có đủ bằng chứng theo nguồn cuối tài liệu. PR56 không có review mới; tại snapshot26/12, T5 chưa triển khai. Tổng quan mới ở PR #70 được ghi riêng đầu tài liệu; No15/NC khác chưa làm; trạng thái T5 sau snapshot xem PROGRESS ở đầu tài liệu (C02 đã Completed qua PR71/main `8680a90`/#65 Closed). [Ma trận T4](<../../PROGRESS.md>).

> **Lưu trữ lịch sử C01/No7:** toàn bộ các mục đánh số bên dưới là snapshot triển khai/test/gate tại ngày và SHA được ghi (20–26/12 trước ALL01). Các câu chưa merge/Open/In Progress/Ready/disabled/B endpoint chưa có chỉ đúng khi ghi, không hiện hành; giữ nguyên số test và loại fixture/mock/real, không biến thành rerun mới. Phần “ALL01 bổ sung” cuối tài liệu tách riêng kết quả mới.


## 1. Nhận diện, gate và trạng thái

- [Issue #38](https://github.com/Nanromii/team_16_no_1/issues/38), C — **Nanromii**; reviewer đúng **A — tuan-hoang-le** (A → C). Không phải T2-C01 #10 API client.
- Branch `feat/t4-c01-device-type-edit`, tạo ngày **20/12/2026 UTC+7** từ main/origin-main **`e059219fb770861e40177c2e85af5362d93d70c6`**. Working tree sạch trước switch, không reset/ghi đè checkout/worktree khác. Không có index CodeGraph, đọc source trực tiếp.
- Kiểm trực tiếp GitHub trước bắt đầu: #13 **Closed** `2026-12-20T09:12:51Z`, checklist mục 11–13 đầy đủ, có test/demo tại [checkpoint T2](<t2-integration.md>) và PR; [PR #31](https://github.com/Nanromii/team_16_no_1/pull/31) **MERGED** lúc `09:12:50Z`, merge SHA `bde2f622611d6198efb2f64c79a83437779b7d9c` là ancestor main hiện hành; required PHP lint/Frontend build SUCCESS. Đủ **checklist + test bằng chứng + merged main + Closed**. Không tạo dependency B03/T4 mới.
- **Trạng thái lịch sử trước merge — In Progress / đã kiểm thử trên branch**, chưa Completed tại thời điểm20/12 và follow-up trước12:11Z21/12. Đã chia commit Conventional Commits: backend/test PHP **`4a25da2`**, Vue/browser/unit **`6ca4300`**; source feature khớp bản đã kiểm local. Chủ repo đã cho phép commit/push/mở PR ngày20/12; chưa cho phép merge/đóng issue. Đã push và mở [PR #43](https://github.com/Nanromii/team_16_no_1/pull/43) về main, có `Closes #38`, yêu cầu review A — `tuan-hoang-le`. Commit hồ sơ ban đầu `48677df`; CI chạy theo HEAD mới nhất trên PR, không dùng kết quả HEAD cũ thay thế. Khi mở PR chưa có review A; ngày21/12 đã có review COMMENTED và xử lý ở mục8. Chưa merge/smoke main/Closed, không tự nhận approval.
- Thời điểm kiểm: **20/12/2026 khoảng 16:50–17:23 UTC+7**. Các số T2 chỉ là lịch sử; bảng bên dưới là lần chạy mới của nhánh này.

## 2. Phạm vi và quyết định

- [Controller](<../../final-api/app/controller/device_types.php>) PUT JSON `step=validate|update`, query chỉ `id`; tái sử dụng auth/CSRF/PDO/JSON và validation No6. Body unknown/id/audit/device_count bị422; không đổi POST T2 vốn bỏ qua audit theo allowlist lưu.
- [Model](<../../final-api/app/model/device_types.php>) loại trừ chính ID khi unique; transaction parent `FOR UPDATE` → locking/current read devices → kiểm mã/count → unique → UPDATE → commit. No-op200, missing404, code-in-use409 `errors.code`, UNIQUE422 đúng field, lock timeout/deadlock409 + rollback. Không bulk sửa device prefix, không sửa transactions.
- [Vue No7](<../../final-frontend/src/views/DeviceTypeEditView.vue>) và [parser/guard](<../../final-frontend/src/utils/navigation.js>) dùng exact `#/device-types/{id}/edit`; GET detail, ba bước, Sửa lại/Hủy, reload chỉ đọc sau conflict/unknown write. Không retry PUT. Revision + identity + hash chặn response/focus cũ; shared `syncSession` kiểm chủ draft trước gửi.
- [App](<../../final-frontend/src/App.vue>) gắn route/Admin/key danh tính và thông báo404 về list. [No5](<../../final-frontend/src/views/DeviceTypeListView.vue>) bật Sửa, vẫn Sửa trước Xóa. **Sửa phòng vẫn disabled**.
- [No6](<../../final-frontend/src/views/DeviceTypeCreateView.vue>) chỉ chuyển kiểm phiên sang lifecycle chung và tách nguyên style sang [CSS form](<../../final-frontend/src/assets/device-type-form.css>); không refactor lớn hoặc đổi POST business.
- Không migration/seed/lockfile/runtime hệ thống/CI/protection/dependency mới. max_hours chỉ kiểm lượt mượn tương lai, không tái đánh giá lịch sử. Không triển khai mượn/trả hoặc B03.

## 3. Môi trường và dựng lại biệt lập

Đã đo executable: **PHP 8.6.0 NTS**, PDO MySQL/mbstring/curl/fileinfo/intl; **Node 26.14.0**, npm11.21.3, Vue **3.5.47**, Vite **8.4.1** theo lockfile; **MariaDB 10.4.32** (không phải Oracle MySQL), Chrome headless qua Playwright-core1.62.0 cài sẵn **ngoài dependency ứng dụng**. Node PATH toàn máy vẫn24.22.3, không thay runtime toàn máy.

Lần chạy dùng MariaDB riêng loopback **43338**, datadir/session/API copy ngoài Git; không chạm DB3306 của người dùng. Các DB mới: `final_course_c01` (No7/browser), `final_course_c02` (No5), `final_course_c03` (No6), `final_course_test_c01` (schema/auth). Khởi tạo mới bằng [schema](<../../database/schema.sql>) → [seed](<../../database/seed.sql>); kiểm tên chưa tồn tại trước CREATE, không DROP/import lại DB cần giữ.

### Các bước chạy lại

1. Chọn `$php`, `$phpIni`, Node26 portable chính thức đã có theo [setup](<../development-setup.md>), bật extension trên, timezone +07, ini/session directory riêng. Tạo `$run` **mới**, copy [API](<../../final-api/app/controller/device_types.php>) và các file cùng cây vào `$run/api`. Chỉ sửa **bản copy** của [db.php](<../../final-api/app/common/db.php>) thành port43338/database `final_course_c01`; giữ file tracked nguyên vẹn.
2. MariaDB riêng: dùng binary XAMPP, datadir mới từ backup hệ thống XAMPP, bind127.0.0.1/port43338. Import vào DB mới/rỗng, không dùng server của người khác. Tài khoản test cần thấy InnoDB lock waits/processlist và LOCK TABLES; không nới quyền server thật để chạy test.
3. Khởi động worker và frontend ở terminal riêng (kiểm cổng trống trước):

```powershell
& $php -c $phpIni -S 127.0.0.1:8000 -t "$run/api"
& $php -c $phpIni -S 127.0.0.1:18000 -t "$run/api"
# Terminal test, từ gốc repo
$env:NO1_TEST_DSN='mysql:host=127.0.0.1;port=43338;dbname=final_course_c01;charset=utf8mb4'
$env:NO1_TEST_USER='root' # chỉ local DB mới; password qua env riêng nếu có
& $php -c $phpIni tests/device_type_edit_check.php "$run/api"
# Node26 trong PATH chỉ terminal này
npm --prefix final-frontend ci --no-audit --no-fund
node --test final-frontend/tests/*.test.js
npm --prefix final-frontend run build
npm --prefix final-frontend run dev -- --host 127.0.0.1 --port 5173 --strictPort
```

4. Browser: đặt `NO1_PLAYWRIGHT_MODULE` là absolute path tới playwright-core/index.mjs ngoài repo, `NO1_CHROME_PATH` là Chrome; tùy chọn `NO1_SCREENSHOTS` trỏ thư mục ảnh. Dùng URL mặc định frontend5173/API8000, không preview4173:

```powershell
node final-frontend/tests/device-type-edit.browser.mjs
node final-frontend/tests/t2-ui-consistency.browser.mjs
# Suite cũ dùng PLAYWRIGHT_MODULE=file:///.../index.mjs và CHROME_PATH
node final-frontend/tests/header-home.browser.mjs
node final-frontend/tests/device-type-session.browser.mjs
node final-frontend/tests/t2-ux.browser.mjs
node final-frontend/tests/t2-ux-delete.browser.mjs
node tests/classroom_create_browser.mjs
$env:NO1_BROWSER_REAL='1'
node tests/classroom_create_browser.mjs
```

5. No6 HTTP dùng API copy riêng trỏ `final_course_c03`, hai worker8002/18002 và cùng session.save_path rồi chạy `php -c <ini> tests/device_type_create_check.php <api-c03>`. No5 đặt DSN `final_course_c02` chạy [suite No5](<../../tests/device_type_search_check.php>). Schema/auth/login/upload dùng DSN `final_course_test_c01`; [No2](<../../tests/classroom_check.php>) dùng DSN khớp API và `NO1_TEST_BASE_URL=http://127.0.0.1:8000/app/controller/classrooms.php`, truyền API copy.
6. Suite tự dọn bản ghi/cookie tạm và khôi phục seed đã sửa; không reset AUTO_INCREMENT. Dừng **chỉ process đã tạo**, dọn copy/session/datadir/log ngoài repo sau khi đóng server. Không đưa cookie/token/ini/log thô vào Git.

**Dọn cuối đã xác minh:** No7 DB còn21 loại/24 thiết bị/21 transactions, No6 DB21 loại, prefix_errors=0. MariaDB43338 shutdown bình thường; bốn worker PHP và Vite do phiên này tạo đã dừng, không còn listener các cổng thử. Đã xóa API copy/datadir/session/cookie/ini/log thô ngoài repo; chỉ giữ source, test, hồ sơ và ba ảnh dữ liệu giả. Không dừng DB3306 của người dùng.

## 4. Lần chạy mới: lệnh → expected → actual

| Nhóm / lệnh (từ gốc repo, runtime nêu trên) | Expected | Actual |
|---|---|---|
| `php -n -l` từng file trong API/tests và database/check | Không lỗi cú pháp | **25 PHP PASS**, gồm test No7; không dùng CI thay nghiệp vụ |
| `npm --prefix final-frontend ci --no-audit --no-fund` | Cài đúng lockfile | **PASS**, 36 packages, lockfile không đổi |
| `node --test final-frontend/tests/*.test.js` | Client/session/navigation/list/pagination không fail/skip | **55 PASS**, 0 fail/skip |
| `npm --prefix final-frontend run build` | Build Vue | **PASS**, 44 modules |
| `php tests/device_type_edit_check.php <api-copy>` | HTTP/DB thật + race + rollback, dọn seed | **644 assertions PASS** (không cộng các lần chạy 598/610/612/643 trước khi mở rộng) |
| `php tests/device_type_create_check.php <api-c03>` | Giữ No6, cả hai INSERT races | **553 assertions PASS**, chạy mới |
| `php tests/device_type_search_check.php` | No5 search/detail/count/options/delete/lock | **27 checks PASS**, chạy mới |
| `php database/check.php` | Schema/seed/fixture | **142 PASS** |
| `php tests/auth_check.php`, `login_logout_check.php`, `upload_check.php` | Helper/session/login/upload hồi quy | **46 / 54 / 48 PASS** |
| `php tests/classroom_check.php <api-copy>` | No2 GET/delete/cleanup không đổi | **52 PASS** |
| `node final-frontend/tests/device-type-edit.browser.mjs` | Login thật + No7/error/race UX | **34 checks PASS**, phân loại mock bên dưới |
| `node final-frontend/tests/t2-ui-consistency.browser.mjs` | Giữ màu/thứ tự/mobile; No7 enabled, No4 disabled | **14 PASS**, API mock, không skip/xóa test |
| Header / C02 session browser | Shell/login/token recovery | **39 / 6 PASS**, real PHP + injected race/fault |
| UX / UX-delete browser | Modal/focus/giữ filter/mobile | **20 / 4 PASS** |
| No3 browser, mock rồi `NO1_BROWSER_REAL=1` | Ba bước/File/late response/cleanup | **18 mock + 18 real PASS** |
| `git diff --check`, kiểm Markdown targets | Không whitespace/lỗi link local | **PASS**, 187 local targets/9 tài liệu; kiểm file tồn tại, không xác nhận mọi heading fragment/remote URL |

Bảng chỉ ghi các lần chạy đã quan sát; không nhận chạy lại No3 HTTP414/Apache CGI413 trong No7. No3 browser/No2/helper hồi quy đã chạy; giới hạn multipart SAPI giữ tài liệu T2.

## 5. Ma trận yêu cầu → test → expected/actual → bằng chứng

| Yêu cầu | Test / loại bằng chứng | Expected → actual |
|---|---|---|
| PUT/query/body/status/envelope | [HTTP No7](<../../tests/device_type_edit_check.php>) | Thiếu/sai ID, dư/trộn filter, body id/audit/count, step sai422; JSON400, type415, body lớn413, method405/OPTIONS204 → đúng, public error không SQL/index/trace |
| No6 validation nghiêm | HTTP raw JSON cả validate/update | code không trim/uppercase; name Unicode/collation; hours1/168, từ chối float8.0/8e0/chuỗi/bool/null/array; description500 sau trim, giữ newline → đúng field/status |
| Validate không ghi; update độc lập/no-op | Snapshot DB trước/sau, direct PUT | Bảng nghiệp vụ không đổi sau validate/lỗi; update không cần validate; no-op200; public đúng6 trường và number → đạt |
| Loại có thiết bị | HTTP raw + browser UI | Đổi mã409 errors.code, giữ mã sửa name/hours/description200 → đạt; UI code disabled không là bảo vệ duy nhất |
| Tồn tại/unique đổi sau validate | HTTP/DB thật + browser delete thật | Xóa sau validate404; duplicate mới422; thêm device sau validate409 → đạt, không báo thành công giả |
| max_hours/history | Snapshot toàn transactions | Đổi1 giờ không sửa hoặc xem lịch sử cũ là vi phạm → DB history y nguyên |
| Quyền/CSRF | HTTP login password thật Admin/User/guest; browser token rotation | Cả step403 với sai quyền/CSRF; không ghi. Shared lifecycle không replay write → đạt |
| Race parent lock | 4 cặp process/kết nối thật, barrier IPC, quan sát INNODB_LOCK_WAITS trước release | Insert/transfer writer-first: C01 chờ rồi409; C01-first: writer chờ, đọc lại prefix và422 với mã cũ. Không mismatch/partial transfer → đạt |
| UNIQUE/rollback | Hai model workers dừng sau precheck; thêm 2 PUT HTTP thật sau table barrier | Code/name collation: một winner200, loser422 đúng field; loser không cập nhật dở. HTTP200+422; timeout409 rollback, fault sau UPDATE rollback → đạt |
| Luồng Vue thật | [Browser No7](<../../final-frontend/tests/device-type-edit.browser.mjs>) | Admin No5→Sửa→validate→Sửa lại→update→done; GET/options/F5, double click1 update; No6 thật vẫn create được → đạt |
| Guest/User/logout/identity | Browser password login thật; riêng thay account mock session | Guest/User không mount; logout trong validate dọn protected data; đổi identity không gửi draft trước → đạt |
| UX lỗi/muộn | Browser interception rõ ràng (không phải DB outage) | 422 giữ input/focus field; GET500 không redirect404; mạng/500/envelope update báo chưa xác định và reload đọc; validate muộn sau rời/đổi ID, update muộn không đổi màn hình/focus → đạt |
| Cạnh tranh thiết bị UI | HTTP fixture thật kiểm server, browser mock409 kiểm trình bày | Không coi mock409 là endpoint B03 đã chạy; giao thức DB riêng ở trên, endpoint thật chờ ALL01 |
| Desktop/mobile/a11y | Browser 1440×1000 và390×844, keyboard/focus, xem ảnh | Không tràn ngang, readonly confirm, labels/aria/loading, không JS errors → đạt |

Ảnh dữ liệu giả không token/password: [xác nhận desktop](<t4-c01/01-confirm.png>) · [nhập mobile](<t4-c01/02-mobile.png>) · [hoàn tất](<t4-c01/03-done.png>).

Các lần thử đầu phát hiện lỗi **harness**: rotate login quá sớm làm thay identity trước PUT; tháo interception dùng nhầm overload unroute nên mock còn giữ; assertion chờ nút reload trong khi App remount đúng theo identity. Đã sửa fixture/assertion đúng hành vi, chạy lại full suite; không skip tiêu chí để xanh. Bỏ curl_close deprecated trong test mới thay vì che warning. Không nhận các lần fail là PASS.

## 6. Bàn giao B03 #37 và ALL01 #41

1. Parent type lock trước; transfer khóa type IDs tăng dần trước device. C01/DELETE cùng parent → child. B đọc lại prefix **sau khi có khóa**, không dùng request/cache/snapshot trước chờ; đọc lại source/state device khi chuyển loại.
2. Fixture đã kiểm **DB protocol**, không triển khai hộ B03, không endpoint bypass auth. ALL01 phải lặp với endpoint B03 thật ở cả hai thứ tự, stale source/DELETE, image rollback, auth/CSRF, lỗi khóa.
3. 1062 →422 field;1205/1213 →rollback409; không retry ghi. Client khi mất response chỉ đọc lại để xác minh kết quả.
4. max_hours mới dùng cho lượt mượn sau; history cũ y nguyên. Không mở rộng mượn/trả tại #38.
5. ALL01 vẫn blocked theo toàn bộ prerequisites; chưa tick dependency #38 trước đủ checklist/test/merge/Closed.

## 7. Checklist #38, PR và việc còn chờ

Đối chiếu từng dòng mục11/12/13 (không thay nội dung hay xóa tiêu chí khó); dòng3–4 cập nhật theo follow-up ngày21/12 ở mục8, các con số ngày20/12 bên dưới giữ làm lịch sử:

| Mục | Kết quả đủ bằng chứng trên branch | Còn chờ |
|---|---|---|
| 11 — 8 dòng | API/route;3 bước/validation;khóa;validate/update;max_hours/options;auth/PDO/envelope;UX/lifecycle;docs/bàn giao | Không đồng nghĩa merged/Completed |
| 12 — 6 dòng | HTTP biên/quyền;No7 fixture concurrency;browser/hồi quy;runtime/lint/build;DB/API riêng/cleanup | Endpoint B03 thật để ALL01, như yêu cầu dòng concurrency |
| 13 — dòng1–2 | No7 và hồi quy/bằng chứng/bàn giao khóa | Chờ review/tích hợp cuối |
| 13 — dòng3 | Test expected/actual và [review A thực sự](https://github.com/Nanromii/team_16_no_1/pull/43#pullrequestreview-6430974902) đã có; sửa/hồi quy theo mục8 | **Đủ bằng chứng để tick**; review là COMMENTED, không phải APPROVED |
| 13 — dòng4 | PR #43 đã mở, có Closes #38; xử lý đầy đủ các góp ý A trong lần follow-up | Chỉ tick trực tiếp GitHub sau push và xác minh required CI **HEAD cuối** xanh; xem phản hồi mới nhất trên PR |
| 13 — dòng5 | Chưa xảy ra | **Chưa tick**: merge/smoke main/Closed/Completed |

**Đã cập nhật trực tiếp GitHub #38 ngày 20/12/2026:** mục11 **8/8**, mục12 **6/6**, mục13 **2/5** (tổng11–13 **16/19**); ba acceptance cuối giữ chưa tick. Giữ nguyên cấu trúc/tiêu chí, chỉ đổi trạng thái In Progress, checkbox có bằng chứng và thêm ghi chú phân biệt local/chưa push. Không sửa #41 vì #38 chưa đủ merge/Closed; không tự tạo review A.

Chủ repo đã cho phép chia commit, push và mở PR; nội dung PR theo bản bên dưới. **Chưa được phép merge/close**; không bypass protection/auto-merge hoặc tự nhận reviewer approve. Chỉ sau ủy quyền merge, required CI HEAD cuối xanh, xử lý góp ý A, merge và smoke main/Closed mới cập nhật Completed.

### PR body chuẩn bị

```markdown
## T4-C01 — No7: Sửa loại thiết bị
Closes #38
Owner: C — Nanromii. Reviewer: A — tuan-hoang-le.

PUT JSON validate/update, unique loại trừ ID hiện tại, transaction parent/current-read
chặn đổi mã có device; no-op200, race422/409 an toàn. Route chính xác
#/device-types/{id}/edit dưới Header/Admin guard; GET detail, ba bước,
shared authSession, chống double submit/late response/cross-identity draft.
Không migration/seed/lockfile/CI/No4/B03/mượn–trả/T5.

Test mới: PHP8.6.0 / Node26.14.0 / Vue3.5.47 / MariaDB10.4.32.
No7 HTTP/DB644 assertions;4 lock-order races +2 UNIQUE model races +2 HTTP PUTs;
browser34 (real login + mock fault/delay tách riêng);unit55;build44 modules;
lint25 PHP. Hồi quy No5 27,No6 553,DB142,Auth46,Login54,Upload48,No2 52;
browser shell39/session6/UI14/UX20+4/No3 18 mock+18 real.
Expected/actual, ảnh và cách chạy: docs/checkpoints/t4-c01-device-type-edit.md.

Docs: contract/shell/handoff/PROGRESS/README/database/setup/client.
B03 #37 dùng cùng parent lock, transfer type IDs tăng dần trước device,
đọc lại prefix sau lock. Fixture DB không phải endpoint B03 thật;
ALL01 #41 kiểm endpoint-to-endpoint, không gỡ blocked sớm.
Chưa nhận Oracle MySQL, CGI multipart413 mới, review A/CI/main smoke là đã chạy.
```

### Rủi ro / owner / kế hoạch

| Việc | Owner | Ảnh hưởng / kế hoạch |
|---|---|---|
| B03 endpoint-to-endpoint chưa có | B + C, ALL01 #41 | Tích hợp cao; bắt buộc dùng giao thức khóa và test lại trước nghiệm thu T4 |
| Review/CI/merge/main smoke/Closed | A review C; chủ repo cho phép thao tác GitHub | Đã xử lý review COMMENTED ngày21/12 (mục8); CI HEAD cuối xác minh sau push, vẫn chờ merge/main smoke/Closed; giữ In Progress |
| Oracle MySQL và deadlock1213 riêng | C / ALL01 | Đã test MariaDB, lock timeout1205/rollback;1213 cùng mapping được review tĩnh, chưa ép tái hiện riêng |
| Multipart CGI413 No3 | B / ALL01 khi có thay đổi upload | Không sửa upload, chỉ chạy browser/No2/helper hồi quy; không nhận chạy lại HTTP414/CGI413 T2 |

Không có lỗi chức năng No7 còn mở được xác nhận sau lần chạy ngày20/12. Review A sau đó phát hiện các lỗi UI ở mục8; không dùng kết quả lịch sử này để phủ nhận góp ý hoặc thay nghiệm thu tích hợp ALL01.

## 8. Follow-up review PR #43 — 21/12/2026 (UTC+7)

Đã đọc [review của A — tuan-hoang-le](https://github.com/Nanromii/team_16_no_1/pull/43#pullrequestreview-6430974902) trên `d832927`, trạng thái **COMMENTED**, không có inline review thread. Cả hai lỗi chính và hai đề xuất UX nhỏ đều hợp lý khi đối chiếu source, No6, backend và [đặc tả No7](<../requirements/No1_muon_tra_thiet_bi.md#L680-L752>).

Theo yêu cầu chủ repo: working tree sạch → checkout `main` → fetch origin → pull `--ff-only` tới **`92efc8f`** → checkout/pull đúng `feat/t4-c01-device-type-edit` (`d832927`) rồi mới sửa. Commit sửa review độc lập được push trước tại `5a3d194`, không ghi đè phần C02 mới trên main hoặc push main. Sau push, GitHub xác nhận PR **CONFLICTING/DIRTY**, không tạo check run vì main đã nhận PR #44; do đó tiếp tục **merge main `92efc8f` vào đúng nhánh PR #43** để giải quyết conflict và mở lại CI (không rebase/force-push, không merge PR vào main). Giữ cả No7 và No16 ở App/navigation/tests/docs; giải quyết5 file docs conflict theo từng hunk, không chọn ours/theirs toàn bộ.

### Checklist xử lý review

- [x] `listNotice`: [App](<../../final-frontend/src/App.vue>) watch đồng bộ hash + `accountKey`, giữ thông báo khi vừa redirect404 về No5 và khi đọc lại cùng trang; xóa khi rời No5, logout/login hoặc thay identity ngay trên cùng hash. Bao phủ hash trực tiếp, Header, Back/Forward; không xóa sớm mất thông báo404.
- [x] [No7](<../../final-frontend/src/views/DeviceTypeEditView.vue>) tách lỗi rỗng code/max_hours trước regex, đúng “Hãy nhập mã loại.” / “Hãy nhập số giờ mượn tối đa.”. Giữ nguyên kiểm tra format/range, không trim/uppercase code hoặc chấp nhận `8.0`/`8e0`.
- [x] Link “Quay về tìm kiếm” chỉ hiện khi `needsReload && !busy`, không nháy trong GET đầu; counter mô tả dùng class error khi vượt500 Unicode code points sau trim, cùng style No6.
- [x] Thêm [browser regression review](<../../final-frontend/tests/device-type-edit-review.browser.mjs>), cập nhật shell/handoff/PROGRESS và trạng thái review/checklist. Không tự merge/close, không nhận approval A và không gỡ blocked ALL01 #41.

### Lần chạy mới của follow-up (không cộng vào số lịch sử mục4)

Node portable **26.14.0**, npm **11.21.3**, Vue **3.5.47**, Vite **8.4.1**, Chrome headless và Playwright-core có sẵn ngoài dependency app. Không đổi PATH toàn máy, lockfile, dependency, backend, schema hoặc seed. API/session/login/logout/PUT trong suite review được **intercept toàn bộ**; đây là test Vue thật trên browser, không phải chạy lại PHP/HTTP/DB644 hay browser No7 login thật34 của ngày20/12.

| Lệnh / trường hợp | Expected | Actual |
|---|---|---|
| Suite review trên code gốc trước fix | Phát hiện lỗi required message | **FAIL đúng** assertion blank code; đã tái hiện, không tính PASS |
| `npm --prefix final-frontend ci --no-audit --no-fund` | Cài đúng lockfile | **PASS**, 36 packages; lần đầu EPERM vì Vite giữ native binding, dừng đúng server do phiên tạo rồi chạy lại thành công |
| `node --test final-frontend/tests/*.test.js` | Không fail/skip | **55 PASS**, 0 fail/skip |
| `npm --prefix final-frontend run build` | Compile Vue production | **PASS**, 44 modules |
| `node final-frontend/tests/device-type-edit-review.browser.mjs` | Required/format/range, focus/no PUT khi invalid, hours1/168, Unicode500/501, loading link,404 notice + route/session/identity | **31 PASS**, mock API, không DB writes; đã chạy lại sau clean install |
| `node final-frontend/tests/t2-ui-consistency.browser.mjs` | Hồi quy palette/order/mobile No5/No6/No3 và No4 disabled | **14 PASS**, mock API |
| `git diff --check` và kiểm Markdown local targets trong4 docs sửa | Không whitespace/link file hỏng | **PASS**, 114 targets tồn tại; không xác minh remote URL/heading anchors |

### Xác minh lại sau đồng bộ main `92efc8f`

- **71/71 unit PASS**, 0 fail/skip (gồm No7 parser và No16 state/navigation từ main), production build **49 modules PASS**. Số55/44 bên trên là trước đồng bộ, không thay số thực tế của HEAD cuối.
- Thêm [No7/No16 shell merge regression](<../../final-frontend/tests/no7-no16-shell.browser.mjs>): **10 PASS**, Home/Header User vẫn vào No16, nút Mượn/Trả vẫn disabled đúng quyền, mobile không tràn, User không vào No7 và Admin không vào No16; Admin vẫn tải được No7. Mock API, không gọi PHP/DB hay ghi mượn–trả.
- Chạy lại browser review **31 PASS** và UI consistency **14 PASS** trên cây code đã ghép; `git diff --check` và **186 local Markdown targets/7 docs** PASS. Không thay code backend C02; source runtime No16 từ main được giữ nguyên, không triển khai thêm C03.
- Các status “branch chưa merge” trong hồ sơ C02 được giữ như snapshot gốc; các đoạn tài liệu tích hợp conflict đã phân biệt rõ PR #44 MERGED / #39 CLOSED với PR #43 còn Open. Không audit hoặc tự tick toàn bộ gate C02 thay nhóm.

Cách chạy lại suite mới: dùng Vite5173 và biến môi trường Playwright/Chrome như mục3, rồi chạy lệnh browser review trong bảng. Không cần khởi động PHP hay DB cho hai suite mock trên. Server Vite do phiên này tạo được dừng sau kiểm tra; không dừng service của người khác.

Checklist GitHub #38: mục11 **8/8**, mục12 **6/6** giữ nguyên; acceptance dòng3 đủ bằng chứng vì đã có review A thực sự + hồi quy. Dòng4 chỉ tick sau required CI HEAD mới xanh và đã phản hồi review trên PR; dòng5 **giữ chưa tick** tới merge/smoke main/Closed. Các tổng **16/19** ở mục7 và số kiểm thử ngày20/12 là snapshot lịch sử, không phải trạng thái sau follow-up. Tại lúc ghi mục8 vẫn **In Progress**, không Completed; trạng thái hiện hành xem mục9. CI mới/commit push được dẫn trong phản hồi PR để không ghi SHA/CI chưa tồn tại vào bản commit này.

## 9. Chốt trạng thái sau merge và bàn giao C03 — 21/12/2026

- [#38](https://github.com/Nanromii/team_16_no_1/issues/38) CLOSED, [PR43](https://github.com/Nanromii/team_16_no_1/pull/43) MERGED `2026-12-21T12:11:07Z` (19:11 UTC+7), SHA **`19a954f07c2ff1fbdd026a2799d1c648e2829a99`**, HEAD PR **`6ff3843aa70c0fbdc3f8cab66424459dc7944f10`**. Là ancestor main lúc C03 bắt đầu. Dependency GitHub gốc chỉ #13, không T4-C02 hoặc B03.
- Review A — tuan-hoang-le: [COMMENTED](https://github.com/Nanromii/team_16_no_1/pull/43#pullrequestreview-6430974902) trên d832927, đã sửa bằng5a3d194 và phản hồi [21/12](https://github.com/Nanromii/team_16_no_1/pull/43#issuecomment-7911518037), sync main6ff3843. Không tự nhận APPROVED.
- Required CI **HEAD PR6ff3843**: [PHP lint](https://github.com/Nanromii/team_16_no_1/actions/runs/50797245537/job/156762125205), [Frontend build](https://github.com/Nanromii/team_16_no_1/actions/runs/50797245537/job/156762124633) SUCCESS. Main **19a954f**: [PHP lint](https://github.com/Nanromii/team_16_no_1/actions/runs/50797691644/job/156763607891), [Frontend build](https://github.com/Nanromii/team_16_no_1/actions/runs/50797691644/job/156763607609) success. Đây là check GitHub lịch sử đúng SHA, không nhận CI C03 đã chạy.
- **Smoke bổ sung thật ngày21/12, sau merge:** git archive main19a954f ra thư mục tạm riêng, chỉ chỉnh DB config local ngoài Git; PHP8.6.0/Node26.14.0/Vue3.5.47/MariaDB10.4.32 riêng43340, schema/seed mới final_course_c01. Build bảnmain49 modules PASS; chạy nguyên [browser No7](<../../final-frontend/tests/device-type-edit.browser.mjs>) **34 checks PASS** (real login/GET/PUT/options/No6 và delay/error injections đã ghi rõ). Không coi injected network/403/409 là DB fault thật. Chạy lại [HTTP/DB No7](<../../tests/device_type_edit_check.php>) trên API **main19a954f**, hai worker8000/18000: **644 assertions PASS**, 4 lock-order/2 unique races; B03 writer vẫn **DB fixture**, chưa endpoint thật. Fixture/test transaction/type/device được suite dọn; login audit/AUTO_INCREMENT DB thử có thể tăng.

| Nhóm checkbox #38 | Bằng chứng đối chiếu | Hiện hành |
|---|---|---|
| Mục11, 8/8 | No7 implementation + test matrix mục2–8, source đã merge | [x] 8/8 |
| Mục12, 6/6 | PHP/DB644, browser34, regression/review31/UI14; phiên bản/runtime và cleanup có nguồn | [x] 6/6 |
| AC13.1–2 | No7 ba bước/khóa/No5/No6/options + main smoke mới | [x] |
| AC13.3 | Matrix lịch sử + review A COMMENTED và phản hồi xử lý, không giả approval | [x] |
| AC13.4 | Checklist + Closes#38 + required CI HEAD6ff3843 success + trao đổi đã xử lý | [x] |
| AC13.5 | Merge19a954f + smoke mới nói trên + #38 Closed; docs C03 cập nhật | [x] |

Chủ repo trực tiếp xác nhận trạng thái đã merge/Closed và yêu cầu đồng bộ toàn bộ checklist trong yêu cầu triển khai C03 ngày21/12/2026; đây là **nguồn xác nhận của chủ repo**, không tự nhận đã truy cập máy A/B/C hoặc có approval mới. GitHub API được đọc trực tiếp ngày21/12, không dùng snapshot người dùng thay dữ liệu. C03 chỉ phụ thuộc #13 + #39; ALL01 #41 vẫn blocked vì các phần A/B/C khác, không gỡ gate gộp T4/T5.

C03 có thể đọc max_hours sau khi khóa parent loại → device và recheck device_type_id hint; C01 update giữ cùng thứ tự, không cập nhật lịch sử khi đổi giới hạn. Đã có real C01 PUT vs borrow và DB protocol transfer/edit/delete trong [checkpoint C03](<t4-c03-borrow-return.md>); không thêm C01 thành dependency #40. Kết quả lịch sử mục1–8 giữ nguyên số liệu/ý nghĩa.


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
