# T4-C02 — No16: Tìm kiếm thiết bị phía User

> **Hồ sơ lịch sử theo ngày/SHA bên dưới.** Nghiệm thu BB cộng dồn và trạng thái T5 mới xem [T5-ALL01](<t5-final-acceptance.md>), [PROGRESS](<../../PROGRESS.md>). No15/overview/CSV đã main; không suy test mới từ số liệu lịch sử, không rewrite checkbox/ảnh cũ. Nghiệm thu sau toàn NC theo [#81](https://github.com/Nanromii/team_16_no_1/issues/81).

> **C04 — cập nhật trạng thái02/01/2027:** PR72/main0005cb6 đã có code/CI/smoke65+15 ngày30/12; #67 Closed thủ công nhưng **live inbox chưa nghiệm thu**, không Completed hoặc bật lịch/gửi thật. [Nguồn](<t5-c04-overdue-reminder.md>); không đổi kết quả lịch sử dưới đây.

## Snapshot hiện hành ALL01 — 26/12/2026 (UTC+7)

**Chốt hiện hành:** T4 đã main qua PR56/02ba1db, #41 Closed; CI HEAD/main và smoke sau merge2641HTTP/49browser PASS. Chức năng cá nhân đã có đủ bằng chứng theo nguồn cuối tài liệu. PR56 không có review mới; tại snapshot26/12, T5 chưa triển khai. Tổng quan mới ở PR #70 được ghi riêng đầu tài liệu; No15/NC khác chưa làm; trạng thái T5 sau snapshot xem PROGRESS ở đầu tài liệu (C02 đã Completed qua PR71/main `8680a90`/#65 Closed). [Ma trận T4](<../../PROGRESS.md>).

> **Lưu trữ lịch sử C02/No16:** toàn bộ các mục đánh số bên dưới là snapshot triển khai/test/gate tại ngày và SHA được ghi (20–26/12 trước ALL01). Các câu chưa merge/Open/In Progress/Ready/disabled/B endpoint chưa có chỉ đúng khi ghi, không hiện hành; giữ nguyên số test và loại fixture/mock/real, không biến thành rerun mới. Phần “ALL01 bổ sung” cuối tài liệu tách riêng kết quả mới.


## 1. Định danh, gate và trạng thái

- Issue [#39](https://github.com/Nanromii/team_16_no_1/issues/39), **không phải T2-C02 #11 / No5 Admin loại thiết bị**.
- Owner **C — Nanromii**; reviewer **A — tuan-hoang-le** (A → C). Chưa có review/approval, không tự nhận thay A.
- Branch `feat/t4-c02-user-device-search`, base `e059219fb770861e40177c2e85af5362d93d70c6` (main sau PR #42). Chủ repo ủy quyền **chia commit, push và tạo PR** lúc 19:12 UTC+7 ngày 20/12/2026; không ủy quyền merge. Lịch sử local trước push được chia lại thành backend `8ebc4b7`, frontend `6da4455`, test `d5c6c7d` và docs (xem `git log origin/main..HEAD`). Nội dung code/test giữ nguyên so với bản đã kiểm chứng; SHA cũ ở mục 7 là lịch sử trước chia, không còn là HEAD PR.
- Ngày chạy: **20/12/2026, UTC+7**, bắt đầu 17:30. Môi trường và kết quả là lần chạy mới, không sao số liệu T2 thành T4.
- **Lịch sử trước merge — In Progress — triển khai/kiểm thử trên branch, chưa Completed tại ngày20/12**. Theo dõi PR/CI hiện hành tại [PR của branch C02](https://github.com/Nanromii/team_16_no_1/pulls?q=is%3Apr+head%3Afeat%2Ft4-c02-user-device-search). PR có `Closes #39`, yêu cầu reviewer A; chưa có review/merge/smoke main/Issue Closed tại lúc chuẩn bị push. CI chỉ được ghi nhận sau khi GitHub thực chạy.
- Đã đọc GitHub #39/#40/#41 và xác minh #13: checklist mục 11–13 hoàn tất, [biên bản/test T2](<t2-integration.md>), PR [#31](https://github.com/Nanromii/team_16_no_1/pull/31) MERGED vào main `bde2f622611d6198efb2f64c79a83437779b7d9c` lúc `2026-12-20T09:12:50Z`, CI PHP lint/Frontend build SUCCESS; #13 CLOSED lúc `09:12:51Z`. Xác minh PR31 là ancestor origin/main trước tạo branch.
- Worktree phiên sạch từ main; checkout C01 ở worktree khác được giữ nguyên, không reset/stash/commit hộ/copy mã. Không có CodeGraph index nên đọc nguồn trực tiếp. Không thêm dependency C02 vào C01/B02/B03/C03. #40/#41 lúc ghi20/12 vẫn **Blocked** (hiện hành xem mục9).

## 2. Phạm vi và quyết định

[Controller](<../../final-api/app/controller/user_devices.php>) GET riêng + [UserDeviceSearchModel](<../../final-api/app/model/user_device_search.php>) nhận PDO/user ID đã xác minh. `require_user` trước query, luôn available_flag=1 list/detail; borrowed/mine chỉ xét returned_date NULL, không xét quá hạn. Projection allowlist public, current_transaction_id chỉ chính chủ. JOIN một lượt mở duy nhất theo constraint hiện có; ảnh đại diện subquery sort_order,id; count không JOIN tập ảnh/lịch sử. Không SELECT * trả row, không schema/seed migration.

[View No16](<../../final-frontend/src/views/UserDeviceListView.vue>) tại `#/user/devices`, Home/Header/guard chung, [state](<../../final-frontend/src/composables/userDeviceState.js>) tách draft/applied; chỉ lưu search preferences, không protected rows/account. Read luôn syncSession, request revision + identity + dispose chống stale; lỗi xóa rows/count/actions. Vượt cuối sửa tối đa một lần, tránh loop. [DeviceImage](<../../final-frontend/src/components/DeviceImage.vue>) basename allowlist, backend origin `/web/device/`, alt/kích thước/fallback, không popup NC.

Rảnh có Mượn, của mình có Trả, người khác không có hành động; nút **disabled với ghi chú C03 chưa triển khai**, không route chết/POST/success giả. [Descriptor C03](<../../final-frontend/src/composables/userDeviceState.js>) borrow dùng device.id, return dùng own current_transaction_id. Event dự kiến `open-loan-action` chưa emit, route hành động chưa đăng ký. Chi tiết return state/reload/Hủy/server recheck ở [shell integration](<../home-shell-integration.md#6-t4-c02-39--no16-dưới-user-shell-đã-merge>) và [handoff](<../team-handoff.md#3-giao-thức-khóa-và-dữ-liệu-liên-thông>).

## 3. Môi trường thực chạy và dựng lại an toàn

| Thành phần | Thực đo |
|---|---|
| PHP | **8.6.0**, NTS Windows x64 portable; PDO/pdo_mysql/mbstring/fileinfo/curl/intl; ini riêng, session path riêng |
| Node / npm | **26.14.0** portable, npm theo runtime; không đổi PATH toàn máy |
| Vue / Vite / plugin | **3.5.47 / 8.4.1 / 6.1.1** theo lockfile, `npm ci` |
| DB | **MariaDB 10.4.32** qua PDO mysql, InnoDB, SQL timezone +07:00; không tuyên bố Oracle MySQL đã test |
| API | PHP built-in riêng loopback 8000, API **copy ngoài Git**, chỉ đổi tên DB trong copy, không sửa tracked db.php |
| Browser | Chrome **159.0.8154.108** headless, Playwright Core cài ngoài dependency ứng dụng |
| Frontend | Vite dev loopback **5173**, không preview 4173 để kiểm CORS |

Không nêu đường dẫn máy/secret trong hồ sơ công khai. DB `final_course` đang có được giữ nguyên. Tạo mới **final_course_t4_c02** sau SHOW DATABASES xác nhận chưa tồn tại, import schema → seed một lần qua PDO (dừng nếu lỗi), cài 105 ảnh fixture vào API copy. DB regression mới `final_course_test_t4c02` cho schema check và `final_course_c02` cho No5 (tên theo chốt an toàn harness cũ). Không import đè DB cần giữ, không sửa allowlist để chạy trên DB production/demo.

### Lệnh chạy lại

Chọn executable PHP/Node portable đúng mốc theo [môi trường](<../development-setup.md>). Tạo DB **mới/trống** theo [database](<../../database/README.md>), không reset DB cũ. Với test C02 tên DB bắt buộc `final_course_t4_c02`; nếu đã tồn tại, kiểm tra/dùng bản thử đã biết hoặc chọn instance MariaDB riêng, **không xóa/import đè tự động**. Copy toàn bộ [API](<../../final-api/app/controller/user_devices.php>) ra thư mục tạm riêng, chỉ cấu hình DB copy, cài ảnh từ [fixture](<../../database/fixtures/README.md>); giữ session.save_path CLI và server cùng thư mục riêng. Không commit ini/cookie/log.

```powershell
# Thay đường dẫn runtime/copy/ini theo máy. Không dùng PHP/Node mặc định nếu sai phiên bản.
& $php --version
& $node --version
& $php -c $phpIni -S 127.0.0.1:8000 -t $apiCopy
# Terminal khác, chỉ thêm Node portable vào PATH của terminal:
Set-Location final-frontend
npm ci --no-audit --no-fund
npm run build
npm run dev -- --host 127.0.0.1 --port 5173 --strictPort
# Terminal thứ ba, ở gốc repo; dừng browser suite trước HTTP snapshot suite:
$env:NO1_TEST_DSN='mysql:host=127.0.0.1;port=3306;dbname=final_course_t4_c02;charset=utf8mb4'
$env:NO1_TEST_API_URL='http://127.0.0.1:8000/app/controller'
& $php -c $phpIni tests/user_device_search_check.php
# Frontend native tests (không có script npm test):
Set-Location final-frontend
& $node --test tests/*.test.js
# Browser external harness, không npm install thêm vào ứng dụng:
$env:PLAYWRIGHT_MODULE='file:///absolute/path/to/playwright-core/index.mjs'
$env:CHROME_PATH='<absolute path to Chrome>'
$env:SCREENSHOT_DIR='<repo>/docs/checkpoints/t4-c02'
& $node tests/user-device-search.browser.mjs
& $node tests/header-home.browser.mjs
```

Regression: từ gốc chạy PHP `tests/auth_check.php`, `tests/login_logout_check.php`, `tests/classroom_check.php $apiCopy` (NO1_TEST_BASE_URL đầy đủ classrooms.php); schema check dùng DSN `final_course_test*`, No5 dùng DSN `final_course_c02`. Browser No3 dùng `NO1_PLAYWRIGHT_MODULE`, `NO1_CHROME_PATH`, `NO1_BROWSER_REAL=1`, `node tests/classroom_create_browser.mjs`; các browser T2 dùng biến như đầu tệp. Tài khoản seed local ở [DB](<../../database/README.md#6-dữ-liệu-mẫu-và-tài-khoản>), không chụp password/token/cookie.

## 4. Ma trận yêu cầu → test → expected → actual

| Yêu cầu / ca | Test và expected | Actual / bằng chứng |
|---|---|---|
| Guest/Admin/status0/status2/xóa | [HTTP suite](<../../tests/user_device_search_check.php>): list/detail403; đổi status sau login, mỗi mode bằng phiên còn hợp lệ trước đổi | Đạt; không dùng query sai để giả chứng minh quyền; valid User query sai422 riêng |
| Đồ hỏng/id mode | Cùng suite: id24/không tồn tại404; id rỗng/array/sai/trộn filter422; không thấy24 list | Đạt, cả list/detail lọc available_flag=1 server |
| Query giả phạm vi/quyền | available_flag(s),user_id,role,is_mine,current_transaction_id/key dư422; guest/Admin403 trước query | Đạt; API Admin vẫn403 với User |
| Chỉ đọc/method/cache | GET không CSRF200, POST/PUT/DELETE/PATCH405 Allow GET; OPTIONS204; snapshot bảng trước/sau nhóm GET không đổi | Đạt khi chạy suite độc quyền, no-store/envelope/type đúng |
| q | Mã riêng/tên riêng/mô tả riêng, Unicode/rỗng/100/101/sai UTF8/array; `% _ !` literal | Đạt; fixture tên/mô tả không chạm schema/seed |
| Tình trạng/mine | Không chọn/cả hai/từng trạng thái/lặp/scalar/lồng/sai; mine thiếu/0/1/sai; tổ hợp AND với q | Đạt; mine+free0, lịch sử User03 không mine, quá hạn vẫn borrowed |
| Pagination/count/order/STT | Default1/10, 10/20/trang cuối/trang1.000.000/empty/sai; idDESC; count trước LIMIT | Đạt, không nhân dòng khi nhiều ảnh/lịch sử |
| Hai User và privacy | Xác minh JSON exact keys/types/nested shape; User01 chỉ own1, User02 chỉ own2; người khác current_transaction_id=null; marker tên/email không xuất hiện toàn JSON list/detail | Đạt; [ảnh ba trạng thái](<t4-c02/02-other-borrower.png>), [mine](<t4-c02/03-mine.png>) |
| Ảnh | SQL sort3/5/6 chọn3 không đòi1; thiếu ảnh null; browser null/path/404 fallback | Đạt; [ảnh fallback (injection)](<t4-c02/06-image-fallback.png>), ảnh seed thật tải từ backend |
| Đọc lại trạng thái | SQL fixture lượt mở cho User03 device23 rồi returned_date, GET đổi borrowed/free và mine | Đạt; **không phải test borrow/return endpoint**; dọn fixture/ảnh phụ sau chạy |
| Home/Header/guard/placeholder | [No16 browser](<../../final-frontend/tests/user-device-search.browser.mjs>) login A02 thật → Home → No16; Admin/guest/User sai route bị chặn; profile T5 giữ placeholder ở suite shell | Đạt; [danh sách](<t4-c02/01-list.png>), shell39; Header test vẫn kiểm đúng quyền, không skip |
| Draft/applied/F5 | Search/filter/page10/20/reload dùng applied, không q đang gõ; F5 chỉ restore preferences | Đạt qua PHP/DB thật và [unit state](<../../final-frontend/tests/user-device-state.test.js>) |
| Lỗi/session/stale | network/500/envelope/403 clear protected content, retry verify; delayed filter/page/unmount/logout/đổi User không restore | Đạt unit + browser injections tách riêng; logout ngoài SPA là API thật; [lỗi mạng](<t4-c02/05-error-network.png>) |
| Mobile/a11y/text | 390px không overflow, keyboard Enter/focus, label/fieldset/aria, ảnh alt, Vue interpolation không v-html | Đạt; [mobile](<t4-c02/04-mobile.png>); chưa audit screen reader thủ công |
| C03 point-of-integration | Descriptor phân biệt device ID/transaction ID; nút đúng điều kiện disabled, không POST/success giả | Đạt unit/browser; chưa test endpoint No17/No18 vì #40 chưa đủ gate |

### Kết quả lệnh thực chạy

| Lệnh / nhóm | Kết quả lần này |
|---|---|
| `php -n -l` toàn bộ backend + PHP tests | **26 tệp đạt**, gồm controller/model/test C02 |
| `npm ci --no-audit --no-fund` | Đạt, 36 packages, không đổi lockfile/dependency/engine-strict |
| `npm run build` | Đạt Vite8.4.1/Vue3.5.47, không commit dist |
| `node --test tests/*.test.js` | **70/70**, không fail/skip; gồm API/authSession/navigation/pagination/state No2/No16 |
| `php … tests/user_device_search_check.php` | **1248/1248 assertions đạt** sau tăng cường full JSON marker, revocation từng mode bằng phiên còn hợp lệ trước đổi, unsafe basename; fixtures cleaned; không dùng bản lỗi concurrent làm pass |
| `node … user-device-search.browser.mjs` | **38/38** real login/API/DB + injection phân loại rõ, gồm delayed page/filter/unmount/logout/đổi User, không JS error |
| `node … header-home.browser.mjs` | **39/39**, Header User Home+No16, không quyền Admin; profile vẫn placeholder |
| `php … database/check.php` | **142/142** trên DB regression mới, rollback constraint fixtures |
| `php … tests/auth_check.php` / `login_logout_check.php` | **46/46 + 54/54** |
| `php … tests/classroom_check.php $apiCopy` | **52/52**, 2 stderr cleanup fault-injection mong đợi, exit0; không lỗi bị bỏ qua |
| `php … tests/device_type_search_check.php` | **27/27**, DB riêng final_course_c02 |
| Browser T2 UI consistency / UX / delete / session | **13 + 20 + 4 + 6 đạt**, UI consistency là mock; UX có injection pagination/ảnh, session/delete API thật |
| `NO1_BROWSER_REAL=1 node tests/classroom_create_browser.mjs` | **18/18**, No3 PHP/DB/upload thật, 2 phòng/ảnh mới được cleanup |
| `node … user-device-regression.browser.mjs` | **5/5 No6 real browser** validate/create201/Sửa lại/F5 → No5, cleanup loại thử; [harness chạy lại](<../../final-frontend/tests/user-device-regression.browser.mjs>) |
| `git diff --check` / link & UTF8 audit | Đạt; **9 tài liệu UTF8 / 197 đích link nội bộ tồn tại** tại lần rà trước commit; rà lại sau bổ sung checkpoint |

Không cộng tổng unit/assertion/browser thành một số test nghiệp vụ. Không chạy lại toàn suite upload CGI 413/No6 concurrency553: backend T2 không thay đổi, No3/No6 có browser/shared regression; số liệu lịch sử T2 không nhận là lần chạy mới. No7 chưa có trên origin/main lúc kiểm tra, không kéo C01 chưa merge vào test.

### Sai lệch/harness đã xử lý trung thực

1. Lần đầu schema checker từ chối tên DB C02 ngoài allowlist; tạo DB regression **mới** đúng tên `final_course_test*`, không sửa/bỏ guard, chạy lại142 đạt.
2. Lần tăng cường HTTP snapshot chạy đồng thời browser login trên cùng DB làm thay đổi users.last_login, assertion no-write thất bại; đây là nhiễu từ writer A02, không quy lỗi GET. Chạy lại HTTP suite **độc quyền**, giữ snapshot đầy đủ, không bỏ kiểm users hoặc giảm assertion.
3. PowerShell mặc định ghi suffix docs theo ANSI gây invalid UTF8; phát hiện bằng đọc/link audit, khôi phục **chỉ suffix vừa thêm** bằng UTF8, giữ phần gốc. Không thay đặc tả nguồn.

## 5. Checklist kỹ thuật local và đối chiếu #39 mục 11/12/13

Các ô dưới là **bản chuẩn bị local**, chưa chỉnh issue GitHub. Chỉ công bố/tick remote khi được phép; không xóa/giảm tiêu chí.

### Mục 11 — triển khai (9 mục theo đúng thứ tự issue)

- [x] 11.1 User GET list/detail, available_flag server.
- [x] 11.2 q/loan_statuses/mine/count/STT/order/10–20/empty.
- [x] 11.3 Public privacy/types/current_transaction_id chính chủ.
- [x] 11.4 Ảnh/loại/max_hours/ba trạng thái và nút đúng điều kiện, chưa sẵn thì disabled.
- [x] 11.5 Home/Header/route/client/pagination/fallback/responsive; C03 chưa có không link chết.
- [x] 11.6 Applied filters/session clear/stale responses/no retry ghi.
- [x] 11.7 Auth/PDO Model–Controller/starter/envelope/status/query server.
- [x] 11.8 UX/loading/error/empty/retry/mobile/keyboard; chưa có writer nên không có success/Hủy giả; ranh giới C03 ghi rõ.
- [x] 11.9 Docs/test/bàn giao/file conflict/checkpoint thực tế.

### Mục 12 — kiểm thử (6 mục)

- [x] 12.1 Quyền/phạm vi hỏng list/detail/query giả.
- [x] 12.2 Query literal/Unicode/flags/tổ hợp/pagination/count.
- [x] 12.3 Hai User/private JSON/chỉ lượt mở, User03 lịch sử.
- [x] 12.4 Ảnh/mobile/mạng/session/stale/điều hướng/PHP-DB-browser/hồi quy liên quan.
- [x] 12.5 Runtime đúng mốc/lint/build/test liên quan local; **không phải CI HEAD cuối đã xanh**.
- [x] 12.6 DB/API riêng/cleanup/không secret/mock tách thật.

### Mục 13 — nghiệm thu (5 mục)

- [x] 13.1 No16 tìm kiếm thật, quyền/privacy server.
- [x] 13.2 Filter/page/trạng thái/point C03 rõ, không bắt popup/Admin writer.
- [x] 13.3 Reviewer A đã review COMMENTED và phản hồi đã xử lý theo mục9; không giả APPROVED.
- [x] 13.4 PR44 liên kếtCloses39, CI HEADbe230ac/main SUCCESS và trao đổi đã chốt; nguồn mục9.
- [x] 13.5 PR44 đã merge main92efc8f, smoke main và #39 Closed theo mục9; Completed cá nhân, T4 tổng đã chốt riêng qua PR56.

Không tích C-BB-05/06/C-BB-03 hoặc các mục gộp T4/T5 từ C02. Prerequisite #39 tại #40/#41 còn chưa tích; ALL01 vẫn blocked bởi các issue cá nhân chưa gate.

## 6. Nội dung PR — push/tạo PR đã được chủ repo ủy quyền

```markdown
## T4-C02 — No16 User device search
Closes #39

Owner: C — @Nanromii. Reviewer: A — @tuan-hoang-le.

- GET user_devices.php list/detail riêng User status1, available_flag=1 server;
  q/loan_statuses/mine, pagination10/20; projection public không lộ borrower khác.
- Vue #/user/devices dưới Home/Header chung, applied/draft/session/stale-safe;
  ảnh fallback, responsive, nút Mượn/Trả đúng điều kiện nhưng disabled chờ #40.
- Không schema/seed migration; không Admin devices/C01/C03 writer/NC/CI changes.
- Test/runtime/expected/actual/ảnh/giới hạn: docs/checkpoints/t4-c02-user-device-search.md.
- C03 nhận device_id vs own transaction_id và return search state; endpoint thật
  No16 -> Mượn -> danh sách -> Trả -> lịch sử chốt ở #40/#41, chưa nhận pass.

Trước merge: cập nhật main, giữ C01 nếu PR đó merge trước, review hunk shell/docs,
chạy lại navigation/session/Header/No16 + No7 khi có, required CI HEAD cuối xanh.
Không auto-merge/bypass; sau merge smoke main + xác minh #39 Closed mới Completed.
```

## 7. Giới hạn / việc còn chờ có owner

| Mục | Owner / mức ảnh hưởng / kế hoạch |
|---|---|
| Review A và remote CI/merge/Closed | Đã được phép push/tạo PR; **A review** và CI GitHub còn phải thực chạy. Merge/smoke/Closed vẫn chờ quy trình và ủy quyền, không phải lỗi chức năng được bỏ qua |
| C03 borrow/return/options/routes | C, ngoài C02; #40 Blocked đến #39 đủ bốn gate; nút disabled có chủ đích |
| Chuỗi tích hợp toàn T4 / lịch sử B | ALL01 A/B/C, #41 vẫn Blocked; chạy endpoint thật sau mọi tiên quyết |
| Main thay đổi song song C01 | C phối hợp A, trước merge fetch/reconcile/test lại, không ghi đè hunk/tài liệu/bằng chứng của nhau |
| Oracle MySQL / screen reader / máy A-B | Chưa chạy, không suy từ MariaDB/headless Chrome hoặc CI; nhóm kiểm môi trường nhận bàn giao theo nhu cầu |
| Upload JSON413/concurrency writer T2 | Không thay backend writer, không chạy lại toàn bộ suite chuyên sâu lần này; không mượn bằng chứng cũ làm mới |

### Xác minh sau commit tính năng — 18:01–18:02 UTC+7

- Commit **`80decb34520f62c2fc5e20bd097e1615d7be2fe7`**, 30 file C02, không có C01/Admin writer/requirements/schema/seed/starter/CI/dependency. Working tree sạch ngay sau commit. Fetch lại origin/main vẫn `e059219` (No7 chưa merge); #39 OPEN, assignee Nanromii; #40/#41 OPEN + blocked. Không push/PR/chỉnh issue remote.
- Chạy lại trên HEAD này: **PHP lint26, unit70, frontend build, HTTP/DB/privacy1248, Header39, browser No1638, No6 thật5** đều exit0. API copy controller/model đối chiếu SHA256 trùng nguồn đã commit; không kiểm nhầm source cũ ở worktree C01. Rà **9 tài liệu UTF8 / 198 đích link nội bộ** đạt, git diff --check sạch.
- DB thử cuối: devices24 / images24 / transactions21 / users21 / open_loans2. Fixture nghiệp vụ/ảnh phụ/temporary account/No6 type được dọn; login audit/AUTO_INCREMENT của DB thử có thể tăng, không reset để làm đẹp số liệu. DB gốc giữ nguyên.
- Vite báo EBUSY khi theo dõi **tệp tạm atomic-edit của công cụ** trong thư mục tests; build và browser sau chỉnh sửa vẫn chạy đúng, không JS error. Không sửa watcher/CI hay dependency để né cảnh báo; dừng hai server do phiên này mở sau nghiệm thu.
- Bản docs follow-up ghi SHA/bằng chứng sau sự kiện; không thay code tính năng. Required lint/build được chạy lại trên HEAD docs cuối trước bàn giao, không nhận GitHub CI đã chạy.

Không phát hiện lỗi chặn No16 sau các lần test đạt nêu trên. **Không kết luận hoàn thành issue chỉ vì list/build xanh**.

## 9. Đồng bộ hiện hành #39 và bàn giao C03 — 21/12/2026

- [#39](https://github.com/Nanromii/team_16_no_1/issues/39) CLOSED, [PR44](https://github.com/Nanromii/team_16_no_1/pull/44) MERGED `2026-12-20T15:34:38Z` (22:34 UTC+7), SHA **`92efc8ff05e591797c32a6e53bae64031340594d`**, HEAD **`be230ac4c90f39bb1028eef0d68368668384cb14`**. Native dependency chỉ #13 Closed. Các câu “Ready/chưa bắt đầu” trên issue body cũ là hồ sơ sai cần đồng bộ, không trạng thái thật GitHub.
- Review A tuan-hoang-le [PR44 review](https://github.com/Nanromii/team_16_no_1/pull/44#pullrequestreview-6430999096) ngày20/12 có lời đồng ý/no blocker, **state COMMENTED**, không GitHub APPROVED. Góp ý optional xóa search preferences lúc đổi User được xử lý trong C03: watch post-flush ở App, không xóa F5; browser No16 thêm case không kế thừa bộ lọc người trước, C03 logout kiểm key đã dọn. Liên kết branch-search được thay PR44 tại docs hiện hành.
- Required CI **HEAD be230ac**: [PHP lint](https://github.com/Nanromii/team_16_no_1/actions/runs/50623883865/job/156207384256), [Frontend build](https://github.com/Nanromii/team_16_no_1/actions/runs/50623883865/job/156207384042) SUCCESS. Main **92efc8f**: [PHP lint](https://github.com/Nanromii/team_16_no_1/actions/runs/50644623000/job/156272297194), [Frontend build](https://github.com/Nanromii/team_16_no_1/actions/runs/50644623000/job/156272297420) success. Không dùng CI cũ thay C03 PR HEAD.
- **Smoke main bổ sung ngày21/12:** git archive **main19a954f** (chứa cả92efc8f/C01) ra bản tạm, chỉ config DB local ngoàiGit, đúng runtime và build49 modules PASS. Browser thật6 checks: real login → Home → No16 default10; mine đúng chủ; nút Trả disabled đúng hành vi **main C02 chưa có C03**; F5 giữ applied; other transaction ID null; User không mount No7. Không thao tác loan writer trong main smoke này.
- Regression mới trên C03 branch: [HTTP/DB/privacy suite](<../../tests/user_device_search_check.php>) **1248 assertions PASS**, dedicated API18002/DBfinal_course_t4_c02 riêng43340 (source C02 không đổi); [No16 browser](<../../final-frontend/tests/user-device-search.browser.mjs>) **39 PASS**, [Header](<../../final-frontend/tests/header-home.browser.mjs>)39, shell10/mock, session6. Đây là test mới21/12, không sửa số38 hoặc70/71 lịch sử. API/file/DB fixture cleanup; login audit/AUTO_INCREMENT không reset.

| Nhóm checkbox #39 | Đối chiếu | Hiện hành |
|---|---|---|
| Mục11, 9/9 | Source list/detail/privacy/filter/pagination/route/session; descriptor C03 chỉ bật khi C03 có route thật trên branch | [x] 9/9 |
| Mục12, 6/6 | Matrix mục4–8 + HTTP1248, No16 browser mới39, main smoke6, runtime đúng/cleanup | [x] 6/6 |
| AC13.1–2 | Search server/ownership/pagination/ảnh/BB route, không cần B devices | [x] |
| AC13.3 | Matrix + review A COMMENTED, optional góp ý có bàn giao/xử lý, không giả approval | [x] |
| AC13.4 | Closes#39/HEADbe230ac CI2 success + checklist đối chiếu nguồn | [x] |
| AC13.5 | PR44 merged92efc8f, smoke exact-main bổ sung, Issue Closed | [x] |

Chủ repo trực tiếp xác nhận trạng thái đã merge/Closed và yêu cầu đồng bộ toàn bộ checklist trong yêu cầu triển khai C03 ngày21/12/2026; đây là **nguồn xác nhận của chủ repo**, không tự nhận đã truy cập máy A/B/C hoặc có approval mới. GitHub API được đọc trực tiếp ngày21/12, không dùng snapshot người dùng thay dữ liệu. C03 chỉ phụ thuộc #13 + #39; ALL01 #41 vẫn blocked vì các phần A/B/C khác, không gỡ gate gộp T4/T5.

C03 branch đã emit open-loan-action, parser exact `#/user/devices/{device_id}/borrow` / `#/user/loans/{transaction_id}/return`. Thành công/Hủy giữ applied/page/size và reverify/reload. Không coi snapshot No16 là quyền ghi; server kiểm lại dưới khóa. Nút disabled/bộ lọc dùng chung User trong test lịch sử là hành vi tại SHA cũ; test hiện hành được cập nhật chỉ kỳ vọng bị C03 thay đổi, không rewrite lịch sử. [Checkpoint C03](<t4-c03-borrow-return.md>) ghi endpoint thật No17/18, lock protocol và giới hạn ALL01/B history.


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

## Kiểm chứng ALL01 mới — 26/12/2026

PHP HTTP/DB/privacy **1248 assertions PASS**, browser **39 checks PASS** trên API/DB disposable mới. Real role/ownership/filter/F5/mobile có kiểm; fault/delay mocks được phân biệt trong suite. Không dùng số lịch sử thay lần chạy mới.

## T5-C02 — điểm mở popup No16

[Popup C02](<t5-c02-borrow-popup-multi-image.md>) đã Completed qua PR71/main `8680a90`/#65 Closed; [CI/smoke](<t5-c02-borrow-popup-multi-image.md#10-chốt-sau-merge--30122026>). Feature chỉ đổi xử lý nút Mượn ở view để mở tại chỗ, không đổi endpoint/search projection/privacy. Thành công GET lại **applied** filters/page hợp lệ, focus action sau refresh; draft filter chưa gửi không bị áp nhầm. Identity/unmount bỏ modal/File/preview và stale response. Trả vẫn route BB.1248/39 cũ là lịch sử; C02 chạy lại No16 HTTP riêng và ghi số mới trong checkpoint C02.

## T5-C03 — No16 mở Trả tại chỗ30/12/2026

[Checkpoint C03](<t5-c03-return-popup-multi-image.md>) thay hành vi nút Trả từ route sang popup, dùng **own current_transaction_id**, không dùng device ID làm loan ID. Endpoint/projection/privacy No16 không đổi; success GET applied filter/page, focus nút Mượn hoặc summary nếu dòng biến mất. BB deep link còn.1248HTTP và36return-popup/30borrow-popup/28BB PASS mới trên DB riêng; không lấy1248/39 lịch sử thành rerun. C03 đã có A review COMMENTED đồng ý merge và xử lý góp ý, PR76 đã main703efc4/#66Closed; CI HEAD/main SUCCESS và smoke29unit+70outcome+36return-popup mới đạt, C03 Completed.
