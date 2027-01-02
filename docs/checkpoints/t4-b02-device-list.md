# T4-B02 — No8: Danh sách thiết bị

> **Hồ sơ lịch sử theo ngày/SHA bên dưới.** Nghiệm thu BB cộng dồn và trạng thái T5 mới xem [T5-ALL01](<t5-final-acceptance.md>), [PROGRESS](<../../PROGRESS.md>). No15/overview/CSV đã main; không suy test mới từ số liệu lịch sử, không rewrite checkbox/ảnh cũ. Nghiệm thu sau toàn NC theo [#81](https://github.com/Nanromii/team_16_no_1/issues/81).

> **C04 — cập nhật trạng thái02/01/2027:** PR72/main0005cb6 đã có code/CI/smoke65+15 ngày30/12; #67 Closed thủ công nhưng **live inbox chưa nghiệm thu**, không Completed hoặc bật lịch/gửi thật. [Nguồn](<t5-c04-overdue-reminder.md>); không đổi kết quả lịch sử dưới đây.

## Snapshot hiện hành ALL01 — 26/12/2026 (UTC+7)

**Hiện hành T4 — 26/12/2026:** [PR #56](https://github.com/Nanromii/team_16_no_1/pull/56) đã merge main **`02ba1db`**, #41 **Closed**; CI HEAD6f03b6f và main/run51942550228 SUCCESS. Đã kiểm riêng exact-main02ba1db: **2641 HTTP/PDO +49 browser PASS**. Không còn blocked/chờ PR/merge T4. PR56 không có review mới (`reviews=[]`), không ghi giả A APPROVED. **Tại snapshot T4 này, T5 chưa triển khai**; tổng quan mới ở PR #70 được ghi riêng đầu tài liệu, No15/NC khác chưa làm; trạng thái T5 sau snapshot xem PROGRESS ở đầu tài liệu (C02 đã Completed qua PR71/main `8680a90`/#65 Closed). No8/No11 và No9/No10 có đầy đủ luồng thật; hồ sơ cũ phía dưới giữ nhãn lịch sử.

> **Lưu trữ lịch sử B02/No8:** toàn bộ các mục đánh số bên dưới là snapshot triển khai/test/gate tại ngày và SHA được ghi (20–26/12 trước ALL01). Các câu chưa merge/Open/In Progress/Ready/disabled/B endpoint chưa có chỉ đúng khi ghi, không hiện hành; giữ nguyên số test và loại fixture/mock/real, không biến thành rerun mới. Phần “ALL01 bổ sung” cuối tài liệu tách riêng kết quả mới.

## 1. Lịch sử định danh và trạng thái

- Owner **B — Snowyn-856**, reviewer **C — Nanromii**; [issue #36](https://github.com/Nanromii/team_16_no_1/issues/36), [PR #50](https://github.com/Nanromii/team_16_no_1/pull/50), branch `feat/t4-b02-device-list-history`.
- **Completed23/12/2026 (UTC+7)** — PR50 merged main **7c0e67f**, #36 Closed; feature HEAD **a3c646a** CI2/2 SUCCESS ([run51346553129](https://github.com/Nanromii/team_16_no_1/actions/runs/51346553129)), main CI2/2 SUCCESS ([run51347025517](https://github.com/Nanromii/team_16_no_1/actions/runs/51347025517)). Smoke exact-main7c0e67f đã chạy lại edge377(gồm217)/history134/Chrome28/unit113/build67 PASS, tree khớp feature; không suy từ CI. Không tự nhận APPROVED. Review C COMMENTED tại `a69dfad` là nguồn phát hiện ban đầu, không phải kết quả của HEAD mới.
- Rà lại HEAD `2024931`: SQL separator/bind/import dialog/route/nhãn mobile đã sửa; vẫn còn options revision dùng chung làm mất dropdown, checkbox number/string, ảnh history sai directory, cleanup seed gọi helper generated-only, thiếu test/lifecycle/docs. Đợt hoàn thiện này xử lý các điểm còn lại. PR có `Closes #36` khi cập nhật hồ sơ.
- Giữ nguyên No4 đã Completed qua PR46/main `d5e0894`; không lùi checklist việc khác. No9/No10 vẫn là B03, không triển khai trong B02.

## 2. Phạm vi và bàn giao

- [Controller](<../../final-api/app/controller/devices.php>) GET list/detail, DELETE; Admin đọc lại server, CSRF ghi; query allowlist, UTF-8/ID/type/array strict, lỗi JSON chuẩn.
- [Model](<../../final-api/app/model/devices.php>) cùng điều kiện count/items, bind đủ value/type, ID DESC, 10/20, ảnh đầu sort_order/id; unique open-device của schema bảo đảm JOIN lượt mở tối đa một hàng. Không JOIN toàn ảnh/lịch sử nhân total.
- DELETE khóa device rồi current-read lịch sử trong transaction, 409 cả lịch sử đã trả/lượt mở; FK giữ lớp chặn cuối. Không cần khóa type vì DELETE không lấy/đổi type sau đó; borrow/transfer giữ type(s) → device, không đảo khóa. B03 ghép POST vào **cùng** controller/model, giữ GET/DELETE. C03 thật đã có trên main; ALL01 tiếp tục kiểm chuỗi đầy đủ với B03.
- Sau commit dọn basename an toàn trong `web/device`, giữ ảnh còn tham chiếu. Không nới helper upload chung; lỗi basename/symlink/unlink/reference query → **202 `{cleanup:"pending"}`**, DB đã xóa, log an toàn, UI báo chờ dọn/không gửi lại DELETE. Không giả rollback sau commit.
- [View](<../../final-frontend/src/views/DeviceListView.vue>) dùng Header/client/pagination/dialog chung; Sửa/Xóa chỉ `loan_status==='free'` kể cả hỏng; loại có tên, khả dụng và trạng thái mượn độc lập. B03 Thêm/Sửa là placeholder rõ ràng.
- [State](<../../final-frontend/src/composables/deviceState.js>): revision riêng options/list, 403 vô hiệu cả hai và xóa protected data, dispose/đổi identity ngăn response muộn; recovery xác minh session qua App, không retry DELETE. Reload sau xóa giữ options, applied filters và size; trang co lại sửa tối đa một lần. Chỉ preferences đã GET thành công lưu sessionStorage theo identity; không rows/token/ảnh/account/File.

## 3. Môi trường và tái lập an toàn

Thực chạy **PHP8.6.0 NTS VS18 / Node26.14.0 / Vue3.5.47 / Vite8.4.1 / MariaDB10.4.32 / Chrome headless Playwright**. Runtime portable riêng, không thay XAMPP/PATH toàn máy/lockfile/CI/schema/seed. DB riêng loopback **43352**, tên **`final_course_t4_b02`**, PHP hai worker **8000/18000**, Vue5173; API/session/upload tách khỏi source và DB phát triển. Built-in dùng được cho GET/DELETE; không claim kiểm JSON413 mới.

1. Tạo MariaDB datadir mới/DB rỗng, import [schema](<../../database/schema.sql>) → [seed](<../../database/seed.sql>), không import đè DB cần giữ.
2. Copy API sang thư mục disposable, **tạo đủ thư mục** `web/device`, `web/borrow`, `web/avatar`, copy [fixtures](<../../database/fixtures/README.md>). Chỉ đổi DB config trong API copy sang DB trên; PHP ini riêng bật pdo_mysql/mbstring/fileinfo/curl/intl, timezone UTC+7, session và upload tmp riêng.
3. Chạy API copy worker1: `php -c <ini> -S 127.0.0.1:8000 -t <apiCopy>`; worker2 cùng cấu hình port18000. Vue theo hướng dẫn [môi trường](<../development-setup.md>).
4. Chạy lệnh dưới bằng runtime đúng phiên bản:

```powershell
$env:NO1_TEST_DSN='mysql:host=127.0.0.1;port=43352;dbname=final_course_t4_b02;charset=utf8mb4'
$env:NO1_TEST_BASE_URL='http://127.0.0.1:8000/app/controller/devices.php'
php -c <ini> tests/device_check.php <apiCopy>
php -c <ini> tests/history_check.php <apiCopy>
php -c <ini> tests/b02_edge_check.php <apiCopy>
node --test final-frontend/tests/*.test.js
npm --prefix final-frontend run build
```

[Harness chung](<../../tests/b02_test_common.php>) từ chối repo API/DB khác, so identity DSN với config copy, so hash source và marker HTTP trước DELETE. [Device suite](<../../tests/device_check.php>) chỉ xóa fixture tự tạo, finally dọn, giữ seed. [Edge suite](<../../tests/b02_edge_check.php>) finally dọn rows/files/trigger, hai kết nối và quan sát PROCESSLIST làm barrier, không chỉ sleep/đếm request.

Browser: đặt `NO1_PLAYWRIGHT_MODULE` tới Playwright cài **ngoài repo**, `NO1_BROWSER_URL` nếu không5173. Tạo fixture bằng `php tests/b02_browser_fixture.php <apiCopy> create`, lấy ID vào `NO1_B02_DEVICE_ID`; chạy `node final-frontend/tests/device-history.browser.mjs`, finally gọi helper `cleanup`. Optional `NO1_SCREENSHOTS` là thư mục ngoài Git. Browser login mật khẩu seed thật; phần mock status/ảnh lỗi được ghi rõ trong test, không thay bằng chứng HTTP/DB.

## 4. Expected / actual — chạy mới 23/12

| Nhóm | Expected | Actual |
|---|---|---|
| Default/list/detail | seed24, DESC,10/20, total không nhân ảnh/lịch sử | PASS; device suite217 assertions |
| Filters | type/q Unicode, literal `%_!`, available/loan từng/cả hai/none/kết hợp | PASS; kiểm từng row type, empty type/all, missing type/empty result |
| Query/quyền | malformed/nested/invalid UTF8/ID/page/key, guest/User403, CSRF403, method405 | PASS; safe envelope, không lộ secrets |
| DELETE | fixture200, history409, missing404, cascade + file thật | PASS; seed24 nguyên vẹn, chạy lại được |
| Cleanup | seed/generated/shared + DB fault + filesystem fault | PASS; rollback giữ row/file; shared giữ đến tham chiếu cuối; real Windows no-delete-sharing handle →202, row đã xóa/file còn |
| Concurrency | chờ khóa rồi recheck current history; borrow sau committed delete không orphan | PASS; DELETE HTTP vs protocol commit; C03 borrow HTTP thật vs DELETE commit, observed FOR UPDATE wait |
| UI | real login/Home/options/filter/ảnh/Cancel/Esc/double confirm/refresh | PASS; Chrome28 checks, đúng1 DELETE fixture, recovery403 không phát lại ghi |
| UI edge/mobile | bốn flag×loan, broken image, protected clear,390px | PASS; injection ghi rõ, không overflow, data-label thực render |
| Regression | No4/T2/No7/No16 còn hoạt động | PASS; No4 browser28 + HTTP209, No2 PHP52, upload48/auth46/login54; No7/No16 shell10 |
| Unit/build/lint | runtime đề, không sửa dependency/CI | PASS; unit113 (14 ca mới state), build67 modules; PHP backend+tests lint |

Chi tiết No11/phase/overdue tại [checkpoint lịch sử](<t4-b02-history.md>). Edge suite **377 assertions**, bao gồm device217, không cộng hai lần. Số kiểm thử không phải số checkbox.

## 5. Checklist nghiệm thu B02

- [x] GET list/detail/lọc/count/ảnh/status/size/ID và JSON/auth server.
- [x] DELETE free/history/FK/transaction/current read/cleanup rõ kết quả; dialog Cancel/Esc/double click/unmount.
- [x] Options lifecycle/permission/error/retry; applied filters/F5, protected data disposal, mobile/fallback.
- [x] Kiểm PHP/DB/browser thật trên môi trường riêng; fault/race và hồi quy có expected/actual.
- [x] Giữ No4; bàn giao cùng file B03/C03, contract/Header/README/PROGRESS đồng bộ theo phạm vi.
- [x] Required CI **HEAD cuối a3c646a** và main7c0e67f thành công, PR50 merge main, smoke exact merged main PASS, #36 Closed; Completed. #37 Ready/gỡ blocked (dependency #13/#36 đều đủ4 gate); không code/branch B03. #41 còn #34/#37 chưa hoàn tất nên giữ blocked.

## 6. Đóng hồ sơ và dependency

PR50 merge23/12/2026 lúc20:43 UTC+7; issue36 tự Closed cùng PR. Rà 22/22 checkbox #36 (gồm dependency; mục11–13 là21/21), không đồng nghĩa số test. PR docs closeout chỉ ghi kết quả đã xảy ra, không thay code nghiệp vụ. B03 #37 Open/Ready, nghiệp vụ11–13 chưa chọn; giữ cạnh dependency lịch sử vì hai issue tiên quyết đều Closed, không xóa graph để giả unblocked. ALL01 #41 còn blocked, không tự nghiệm thu toàn T4.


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
