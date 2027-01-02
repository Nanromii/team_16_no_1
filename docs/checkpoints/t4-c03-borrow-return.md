# T4-C03 — No17/No18: Mượn và trả thiết bị

> **Hồ sơ lịch sử theo ngày/SHA bên dưới.** Nghiệm thu BB cộng dồn và trạng thái T5 mới xem [T5-ALL01](<t5-final-acceptance.md>), [PROGRESS](<../../PROGRESS.md>). No15/overview/CSV đã main; không suy test mới từ số liệu lịch sử, không rewrite checkbox/ảnh cũ. Nghiệm thu sau toàn NC theo [#81](https://github.com/Nanromii/team_16_no_1/issues/81).

> **C04 — cập nhật trạng thái02/01/2027:** PR72/main0005cb6 đã có code/CI/smoke65+15 ngày30/12; #67 Closed thủ công nhưng **live inbox chưa nghiệm thu**, không Completed hoặc bật lịch/gửi thật. [Nguồn](<t5-c04-overdue-reminder.md>); không đổi kết quả lịch sử dưới đây.

## Snapshot hiện hành ALL01 — 26/12/2026 (UTC+7)

**Chốt hiện hành:** T4 đã main qua PR56/02ba1db, #41 Closed; CI HEAD/main và smoke sau merge2641HTTP/49browser PASS. Chức năng cá nhân đã có đủ bằng chứng theo nguồn cuối tài liệu. PR56 không có review mới; tại snapshot26/12, T5 chưa triển khai. Tổng quan mới ở PR #70 được ghi riêng đầu tài liệu; No15/NC khác chưa làm; trạng thái T5 sau snapshot xem PROGRESS ở đầu tài liệu (C02 đã Completed qua PR71/main `8680a90`/#65 Closed). [Ma trận T4](<../../PROGRESS.md>).

> **Lưu trữ lịch sử C03/No17–18:** toàn bộ các mục đánh số bên dưới là snapshot triển khai/test/gate tại ngày và SHA được ghi (20–26/12 trước ALL01). Các câu chưa merge/Open/In Progress/Ready/disabled/B endpoint chưa có chỉ đúng khi ghi, không hiện hành; giữ nguyên số test và loại fixture/mock/real, không biến thành rerun mới. Phần “ALL01 bổ sung” cuối tài liệu tách riêng kết quả mới.

## Liên thông mới với Tổng quan — T5-C01 / PR70

C03 writer/schema/khóa/ảnh không đổi. Tổng quan dùng `transactions.created` UTC+7 cho lượt hôm nay, `returned_date IS NULL` cho đang mượn và thêm end<DB clock cho đang quá hạn; trả trễ đã hoàn tất không còn overdue, nhưng vẫn là lượt phát sinh trong ngày tạo. [Suite T5-C01](<t5-c01-admin-overview.md>) kiểm create thiết bị API thật→User Vue mượn quá hạn→Admin tải lại→User Vue trả→Overview/History đổi số đúng. Đây là hồ sơ/test mới riêng T5, không tái gán số427/28 T4 bên dưới; không batch/email/NC mới.

## 1. Lịch sử định danh, trạng thái và nguồn

- Issue [#40](https://github.com/Nanromii/team_16_no_1/issues/40), owner **C — Nanromii**, reviewer **A — tuan-hoang-le**, giữ **A → C**. **In Progress**, không Completed. Chủ repo đã ủy quyền push/tạo PR lúc **20:43 UTC+7 ngày21/12**, đã mở [PR #47](https://github.com/Nanromii/team_16_no_1/pull/47) về main, có Closes #40 và links #38/#39. Giữ workflow thông báo/yêu cầu reviewer A sau CI xanh. Không tự merge/close, không auto-merge hoặc đổi CI/protection.
- Ngày thực hiện **21/12/2026 (UTC+7)**. Đọc trực tiếp GitHub #13/#38/#39/#40, PR43/44/review/required CI và **native blocked_by**. #40 đã Ready/gỡ blocked trước bắt đầu; native status được chuyển **In progress** khi triển khai (không chỉ sửa chữ trong docs). Dependency trực tiếp **#13 + #39**, cả hai Closed. **Không C01/B02/B03**; phối hợp khóa không phải dependency mới.
- Git fetch origin + main `--ff-only`, working tree sạch. Main **`19a954f07c2ff1fbdd026a2799d1c648e2829a99`** đã có C01 PR43 và C02 PR44 **`92efc8ff05e591797c32a6e53bae64031340594d`**. Tạo đúng branch **`feat/t4-c03-borrow-return`**. Worktree/branch khác giữ nguyên; không stash/reset/copy mã chưa merge. Không có CodeGraph index.
- Thứ tự nguồn: [phân công BB/NC](<../requirements/assigne_list.md>) → [No17/No18](<../requirements/No1_muon_tra_thiet_bi.md#no17user-thiết-bị--mượn-popup>) → [contract](<../api-contract.md#11-t4-c03-40--mượn-và-trả>). **Hai trang/route riêng, một ảnh mỗi thao tác là BB**. Không popup/nhiều ảnh/xem ảnh lớn NC; không dashboard T5/email/cron/CSV/profile/Admin nghiệp vụ mới. Không sửa đặc tả nguồn để hợp thức hóa code.
- [C01 checkpoint mục9](<t4-c01-device-type-edit.md#9-chốt-trạng-thái-sau-merge-và-bàn-giao-c03--21122026>), [C02 checkpoint mục9](<t4-c02-user-device-search.md#9-đồng-bộ-hiện-hành-39-và-bàn-giao-c03--21122026>) chốt trạng thái hiện hành/nguồn xác nhận chủ repo/review/CI/smoke. Những test20/12 là lịch sử riêng, không nhận đã chạy lại mọi máy A/B/C.

## 2. Phạm vi mã và tích hợp

| Lớp | Thành phần | Hành vi |
|---|---|---|
| DB | Schema/seed hiện hành, **không đổi** | transactions + transaction_images type1/2, UNIQUE open_device_id bổ sung |
| PHP | [LoanInput](<../../final-api/app/controller/loan_common.php>) | Allowlist, ID, UTF8 note, strict datetime UTC+7, một image preset borrow |
| PHP | [borrow_options](<../../final-api/app/controller/borrow_options.php>) | GET device_id, chỉ User status1; device/loại/max_hours, current user{id,name}, phòng{id,name,building}; không mở Admin classrooms |
| PHP | [borrow](<../../final-api/app/controller/borrow.php>) | POST multipart, session/CSRF; user_id từ session, current limit và khả dụng dưới khóa;201 |
| PHP | [return](<../../final-api/app/controller/return.php>) | GET transaction_id chính chủ chưa trả; POST conditional update/ảnh/server NOW();200 |
| PHP | [LoanModel](<../../final-api/app/model/loan.php>) | PDO, transaction/khóa/current read, public projection, rollback/file cleanup/conflict |
| Vue | [parser/guard](<../../final-frontend/src/utils/navigation.js>) | Exact `#/user/devices/{device_id}/borrow`, `#/user/loans/{transaction_id}/return`; User only |
| Vue | [LoanActionView](<../../final-frontend/src/views/LoanActionView.vue>), [state](<../../final-frontend/src/composables/loanState.js>) | Hai route/trang No17/18, loading/lỗi/read-only/preview/fallback/Hủy/success, không POST retry |
| Vue | [App](<../../final-frontend/src/App.vue>), [No16](<../../final-frontend/src/views/UserDeviceListView.vue>) | Bật action đúng điều kiện, descriptor không nhầm device vs own transaction ID, success/Hủy về No16 verify/reload applied/page/size |

Dùng auth/session/CSRF/upload/api client T2 nguyên tắc hiện hành; không thêm dependency app/lockfile/runtime/CI/schema/seed. Response đúng shape mục6C contract; không audit/path/token/user khác. Unknown user_id/returned_date/client audit →422; không dùng snapshot danh sách để cấp quyền ghi.

Note UTF8 trim hai phía, ≤1000 code points (emoji đếm1), optional rỗng. Ngày `YYYY-MM-DD HH:mm:ss`, năm1000–9999, parse rồi roundtrip; UTC+7, end>start và chênh lệch **giây**≤max_hours×3600. Không luật start≥now. Hỏng/mất/đã mượn bị chặn; phòng tồn tại được khóa shared tới commit.

File giữ trong bộ nhớ, không storage; selected preview objectURL revoke khi đổi file/unmount/mất quyền. No16 preferences giữ qua route hành động/thành công/Hủy/F5; **xóa khi logout/đổi User** (góp ý optional review44). Watch post-flush tránh hydration session nhiều field xóa nhầm F5. Revision+identity+dispose chặn late read/write. Busy trước await chống doubleclick; lỗi422 giữ draft,403 dọn protected data/draft và kiểm phiên. 404/409 yêu cầu đọc lại. Mất response/500/envelope sau POST = **chưa xác định**, không success/retry; cho quay list/đọc lại trước thao tác mới.

## 3. Lock protocol, conflict và tính nguyên tử

1. Borrow lấy device_type_id hint ngoài transaction, **không tin hint**. Begin → `device_types FOR UPDATE` → `devices FOR UPDATE` → kiểm lại type ID/available_flag. Type đã chuyển: rollback409/read lại, không khóa thêm type sau device. C01 update/delete đã dùng parent→device; B transfer phải khóa source/target type IDs tăng dần rồi device/recheck source.
2. Current read open transaction `FOR UPDATE`, kiểm current max_hours hàng type đã khóa. Room/User status shared lock; INSERT transaction → upload save → INSERT ảnh type1 → projection → commit. Hai borrowers chỉ1 open loan; UNIQUE không thay protocol.
3. Return lookup own-open hint → begin → device `FOR UPDATE` → User shared/status → `UPDATE ... WHERE id AND user_id AND returned_date IS NULL` → save file/ảnhtype2 → commit. Không đọc lại max_hours để phủ nhận lịch sử. Hai request chỉ1 conditional UPDATE thắng; loser404, cùng message missing/other/already returned.
4. B edit/delete/transfer phải current-check free/history dưới cùng type→device protocol, không sửa thiết bị đang mượn/xóa history, không đảo device→type. B endpoint **chưa có trên main**: fixture DB writer độc lập chỉ kiểm giao thức, ALL01 phải chạy endpoint thật.
5. Throwable rollback record/ảnh và dọn **chỉ file vừa lưu**. Lỗi lưu sau INSERT/UPDATE rollback luôn.1205/1213/1452→409 sau rollback; known UNIQUE open-device1062→409. Không auto retry backend hoặc client; infrastructure500 JSON an toàn. Không sửa transactions cũ khi C01 đổi max_hours.

**Giới hạn vật lý:** DB transaction không phải filesystem transaction/crash recovery. Nếu OS từ chối unlink thì helper log lỗi/trả lỗi, cần vận hành đối soát file; không tuyên bố bảo đảm cleanup qua crash hoặc mất kết nối commit chưa xác định. Test fault đồng bộ có thể kiểm rollback/cleanup hoàn chỉnh. Nếu COMMIT mất acknowledgement mà không xác nhận rollback, Model **giữ file** (không xóa nhầm ảnh của row có thể đã commit), log đối soát và trả lỗi an toàn; client yêu cầu đọc lại. Đây không phải auto retry. B03/Classroom DELETE đảo khóa có thể tạo deadlock ở FK, đã map409; không sửa nghiệp vụ B chưa merge để né lỗi.

## 4. Môi trường đo thật và an toàn

| Thành phần | Thực chạy21/12 |
|---|---|
| PHP | **8.6.0 NTS**, Windows portable, ini riêng: PDO/pdo_mysql/mbstring/fileinfo/curl/intl; session path riêng |
| Node / Vue / Vite | **26.14.0 / 3.5.47 / 8.4.1**, npm11.21.3, `npm ci` theo lockfile |
| DB | **MariaDB10.4.32**, instance riêng loopback **43340**, datadir mới từ XAMPP clean backup; không DB3306/không Oracle MySQL claim |
| API | Hai PHP workers thật **8000/18000** cùng API copy/session path/DB `final_course_t4_c03`; API18002/DB `final_course_t4_c02` riêng cho regression C02 |
| Browser | Chrome headless có sẵn, Playwright-core ngoài app dependency, desktop1440×1000/mobile390×844; real HTTP/PDO |
| Main smoke | `git archive main` chính xác **19a954f**, local DB config ngoàiGit, DB `final_course_c01` mới; frontend/API riêng; build49 modules |

Không đổi PHP/Node toàn máy, không đổi extension app/runtime/CI/protection/dependency. DB thử import schema/seed **một lần vào database mới**; config connection chỉnh chỉ API copy ngoàiGit, không sửa tracked starter. Không bật endpoint bypass/login fixture trong ứng dụng; real A02 password login. Test trigger fault chỉ DB thử, DROP trong finally.

## 5. Ma trận yêu cầu → test → expected → actual

Các “PASS” là test chạy **21/12/2026**, không số liệu sao từ checkpoint20/12. Mỗi assert HTTP còn kiểm envelope/status/public error; số assertion không phải số test nghiệp vụ độc lập.

| Yêu cầu | Test/nguồn | Expected | Actual21/12 |
|---|---|---|---|
| No17/18 DB/PHP | [loan_check](<../../tests/loan_check.php>) HTTP thật + PDO/file | Success201/200, projection contract | **PASS427 assertions**, cleanup verified |
| Duration đúng limit / +1s | HTTP limit1h, 08:00→09:00 /09:00:01 |201 /422 errors.end_transaction_plan | PASS, giữ start lịch sử2026-01-01 không thêm now rule |
| end≤start/datetime rollover | HTTP equal/earlier, Feb30/nonleap/13month/24hour/Tformat/year0000 |422 field, không ghi | PASS |
| Mất phòng/thiết bị/hỏng/borrowed | HTTP missing room/device, device24/1 |422 room /404 missing /409 unavailable | PASS |
| Note1000/1001 | HTTP Unicode/emoji borrow+return |1000 accepted,1001 rejected | PASS, original borrow columns giữ nguyên |
| Ảnh bắt buộc/loại/size/MIME | HTTP PNG exact5MiB,5MiB+1, GIF, script giảimage/png, thiếu/array | exact accepted; còn lại422 image | PASS, không orphan |
| File/DB lỗi sau ghi dở | Test trigger BEFORE image INSERT type1/2 sau loanINSERT/UPDATE+file save; thư mục borrow bị file chặn trong API copy |500 safe; transaction/images/files không đổi | PASS snapshots trước/sau; original borrow image còn |
| Auth/CSRF | Guest/Admin/Userstatus0/2 trên options/borrow/return GET+POST; thiếu/saiCSRF |403, không public secret | PASS; không mở Admin phòng cho User |
| Fake identity/time | raw user_id/returned_date/borrow_note đổi lúc trả |422 unknown; session/server authoritative | PASS |
| Privacy | exact public keys, own-user options, other return404 | Không người khác/audit/path; ID/int/boolean đúng | PASS |
| Borrow race2Users/2workers | curl_multi2 PHP workers, DB barrier quan sát PROCESSLIST hai SELECT FOR UPDATE đang chờ |201+409;1open/1phase1 image | PASS thật, không sequential giả concurrency |
| Return concurrent2requests |2sessions cùng User/2workers chờ device lock |200+404; chỉ1phase2 | PASS thật |
| C01 max_hours current | Borrow chờ parent; update limit trước release; real C01 PUT vs borrow |newlimit422 hoặc borrow trước PUT dùng oldlimit; không sửa history | PASS current-read + endpoint race thật |
| B sửa/hỏng/chuyển/xóa | DB writer độc lập theo parent(s)→device, B endpoints chưa có |waiting borrowers409, không SQL500 | PASS **protocol fixture**, không B endpoint pass |
| Lock timeout/deadlock handling | real lock timeout1s + code mapping1205/1213 |409 + rollback, không retry/SQL500 | real1205 PASS;1213 mapping reviewed, **chưa ép real deadlock C03** |
| Trả đúng chủ/mất/already/other | HTTP GET+POST, original columns snapshot |one success, others404; original giữ nguyên; NOW giữa trước/sau DB | PASS |
| Vue thật roundtrip | [loan.browser](<../../final-frontend/tests/loan.browser.mjs>) real A02→No16→No17→list→No18→list |đúng route ID, preview/read-only, success/refetch/Hủy/doubleclick/mobile/logout | **PASS23 checks**; network/422/delay sections injection ghi rõ; delayed native fetch response sau POST201 thật + Hủy/unmount không phục hồi form |
| Client lifecycle/duration/routes | [loan state unit](<../../final-frontend/tests/loan-state.test.js>) Node mock |exact routes, field boundary, doublePOST, unknown/read,403clear/422keep, late logout/identity/dispose | **PASS12 C03 tests**, tổng frontend**83/83** |
| No16 regression | [HTTP1248](<../../tests/user_device_search_check.php>), [browser](<../../final-frontend/tests/user-device-search.browser.mjs>) |privacy/filter/count/paging/search/F5/session/ảnh/mobile | **PASS1248 +39 browser** mới; C03 bật actions và xóa key logout theo review |
| C01 main regression/smoke | [HTTP644](<../../tests/device_type_edit_check.php>), [No7 browser](<../../final-frontend/tests/device-type-edit.browser.mjs>) trên exact main19a954f |No7 persisted/locks/options/No5/No6, không regression | **PASS644 +34 browser**, Bwriter DB fixture; main No16 smoke6, main build49 modules |
| Header/navigation/client/upload/T2 | [Header browser](<../../final-frontend/tests/header-home.browser.mjs>), shell/review/UI/session suites; DB/Auth/login/upload CLI |không mất session/guard/UI/CSRF/upload contract | **PASS39 Header +10 shell(mock)+31 review(mock)+14 UI(mock)+6 session**; database142/Auth46/login54/upload48 PASS |
| Lint/build | PHP8.6 lint mọiPHP; node tests; npm production build |0syntax errors, tests xanh, production assets | final **34PHP lint PASS**, frontend**83/83**, production **52 modules PASS** (PHP8.6/Node26.14) |
| Docs/gates | links/anchors/UTF8/diff/checklists #38/#39/#40 |current vs historical rõ, không tick toàn T4/T5 | kiểm cuối ghi mục8, không tự nhận PR/CI/merge/Closed C03 |

### Ảnh minh họa từ browser thật

- [No17 desktop](<t4-c03/01-borrow-desktop.png>): real options/current User, room/datetime/note/File preview.
- [No18 mobile](<t4-c03/02-return-mobile.png>): read-only original, phase1 image, note/File phase2. Header sticky có thể xuất hiện giữa full-page screenshot do browser chụp sau auto-scroll; kiểm viewport không horizontal overflow.
- [No16 sau trả](<t4-c03/03-list-after-return.png>): reload trạng thái/count và action về Mượn. Fixture có nhãn, không ảnh thật/cookie/secret.

## 6. Lệnh tái lập (không import đè dữ liệu)

Chuẩn bị đúng runtime ngoài hệ thống theo [development setup](<../development-setup.md>). Chọn thư mục test mới, datadir MariaDB mới và port rảnh; **không dùng lại DB cần giữ**. Tạo database `final_course_t4_c03` trên instance thử mới (script test có guard tên DB), import schema→seed một lần, install seed images vào **API copy**. API copy chứa source HEAD mới, chỉ local db config riêng43340/DB test; PHP ini riêng upload8M/post12M/session path riêng. Hai worker cùng copy/session directory:

```powershell
# $php/$ini/$node/$apiCopy trỏ runtime và API copy đã kiểm tra, không commit config/cookie.
& $php -c $ini -S 127.0.0.1:8000 -t $apiCopy
# Terminal khác:
& $php -c $ini -S 127.0.0.1:18000 -t $apiCopy
# Terminal test tại gốc repo: dùng cùng DB/credentials với cấu hình API copy.
# Thay port bằng port của instance thử; không dùng DB cần giữ.
$env:NO1_TEST_DSN = 'mysql:host=127.0.0.1;port=43340;dbname=final_course_t4_c03;charset=utf8mb4'
$env:NO1_TEST_USER = 'root' # Hoặc tài khoản riêng trên DB thử.
$env:NO1_TEST_PASS = '' # Điền local qua môi trường, không commit mật khẩu.
& $php -c $ini tests/loan_check.php $apiCopy
$env:NO1_TEST_DSN = 'mysql:host=127.0.0.1;port=43340;dbname=final_course_t4_c02;charset=utf8mb4'
$env:NO1_TEST_API_URL = 'http://127.0.0.1:18002/app/controller'
& $php -c $ini tests/user_device_search_check.php
& $node --test final-frontend/tests/*.test.js
# PATH chỉ process này trỏ Node26.14.0; không nvm use/runtime toàn máy.
npm --prefix final-frontend ci --no-audit --no-fund
npm --prefix final-frontend run build
npm --prefix final-frontend run dev -- --host 127.0.0.1 --port 5173 --strictPort
# NO1_PLAYWRIGHT_MODULE tới Playwright-core có sẵn ngoài app; NO1_CHROME_PATH tới Chrome.
& $node final-frontend/tests/loan.browser.mjs
& $node final-frontend/tests/user-device-search.browser.mjs
& $node final-frontend/tests/header-home.browser.mjs
& $node final-frontend/tests/no7-no16-shell.browser.mjs
& $node final-frontend/tests/device-type-edit-review.browser.mjs
& $node final-frontend/tests/t2-ui-consistency.browser.mjs
& $node final-frontend/tests/device-type-session.browser.mjs
# Header/No16 historical suites dùng PLAYWRIGHT_MODULE (file URI)/CHROME_PATH, xem đầu tệp.
git diff --check
```

C01 main smoke: `git archive --format=tar main` (verify SHA19a954f) ra thư mục tạm, install frontend lockfile, API copy DBfinal_course_c01; frontend5173 cùng CORS127.0.0.1, API8000/18000. Chạy nguyên644 suite với NO1_TEST_DSN tương ứng và34 browser; không trộn nguồn branch C03 rồi gọi đó là main. **Không chạy write suite trên DB dùng chung**.

## 7. Cleanup và giới hạn bàn giao

- HTTP suite `finally`: drain curl writes trước cleanup, rollback nếu còn transaction, DROP fault trigger, xóa chỉ known fixture transactions + ảnh generated do suite, restore max_hours/status/device, snapshot **transactions/image rows/file listing** khớp ban đầu. Không sửa DB/schema/seed3306, không reset AUTO_INCREMENT hoặc login audit cho đẹp số.
- Browser fixture: nhận transaction ID từ201, trên DB thử xóa **chỉ** row User3/note`C03 browser fixture`/returned-note`C03 browser return` và ảnh liên quan. Không cleanup mọi history. Hai lượt chạy browser đã dọn về21 seed transactions; file type1/type2 generated đã dọn. Các lần harness lỗi ban đầu chỉ cleanup known fixture id/marker sau khi drain worker.
- Cookie/session/config/log/dump/runtime nằm ngoàiGit. Khi kết thúc dừng các server/database job **do phiên này tạo**, không kill service/process người khác. Chi tiết cuối mục8.
- JSON413 trên PHP built-in có thể bị SAPI trả HTML trước controller (giới hạn lịch sử T2); không thay trần runtime/CI để né, không nhận vừa retest CGI413. OracleMySQL, OS crash/unlink denial, C03 forced real deadlock, B endpoints/history UI/email/dashboard chưa được nghiệm thu trong phiên này.
- Lần đầu suite lỗi do cookie jar chưa flush sau login; đã sửa harness rồi chạy lại. Quan sát INNODB_LOCK_WAITS trả rỗng dù workers đang chờ trên MariaDB này; chuyển barrier quan sát **hai PROCESSLIST SELECT FOR UPDATE cùng chờ≥1s** trước release, rồi kiểm outcome/DB. Không nhận các lần lỗi là PASS.
- Browser harness sửa locator đăng nhập/menuitem và datetime fill format; regression phát hiện lỗi F5 do watch synchronous, đã sửa post-flush và chạy lại No16 toàn39 PASS. Các suite mock vẫn được ghi rõ, không thay DB test thật.

## 8. Checklist bàn giao hiện hành

- [x] Đọc nguồn/issue/PR/native dependencies, branch từ main có C01/C02; giữ worktree khác, không đổi dependency.
- [x] DB→PHP→Vue No17/No18 BB, matrix/test/runtime/lock protocol và phối hợp C01/B có bằng chứng phân loại thật/fixture.
- [x] C01/C02 docs/checklist đối chiếu merge/Closed/review COMMENTED/CI và smoke exact-main mới, giữ test lịch sử. Đã cập nhật **issue body GitHub cả #38/#39/#40** ngày21/12 theo bằng chứng: #38 mục11–13 **19/19**, #39 **20/20**; #40 mục11 **9/9**, mục12 **8/8 trong phạm vi C và ngoại lệ B chưa sẵn đã ghi rõ**, mục13 **2/5**. Tổng C03 **19/22**; ba AC cuối giữ chưa tick: [PR #47](https://github.com/Nanromii/team_16_no_1/pull/47) đã có nhưng review A/CI HEAD cuối/merge/smokeC03main/Closed chưa đủ. Không chỉnh #41.
- [x] Review diff backend/frontend/tests/docs; PHP8.6 lint **34/34**, frontend unit **83/83**, production build **52 modules**, docs UTF8 **12 tài liệu /294 local links** (anchors đã sửa), git diff --check PASS. Backend commit **`f6d63ad`**, frontend **`d3c52e0`**, tests **`1e1f171`**; docs commit theo sau (xem git log). Đây là bằng chứng local tại187cdc1 trước mở PR, không thay required CI HEAD mới.
- [x] Push/tạo [PR #47](https://github.com/Nanromii/team_16_no_1/pull/47) về main theo ủy quyền20:43 UTC+7, có `Closes #40`, link #38/#39; reviewer đúng A — tuan-hoang-le qua workflow sẵn có sau CI xanh. Không suy từ request thành review/approval.
- [x] Required PHP lint/Frontend build HEAD PR47 đã xanh; A review COMMENTED và góp ý đã xử lý, PR47 merged/#40 Closed. Final ALL01 PR56/main02ba1db có kiểm chứng riêng; không giả review mới.
- [x] PR47 merged/main và #40 Closed; smoke C03/ALL01 có427HTTP/28browser và B03roundtrip; postmerge02ba1db2641HTTP/49browser ghi ở checkpoint bổ sung T4.

Không tick hoặc gỡ blocked các gate toàn T4/T5/ALL01#41; chỉ ghi đóng góp C01/C02/C03. C03 chưa Completed dù local tests xanh.

## 9. Push và PR — 21/12/2026

Chủ repo trực tiếp cho phép push/tạo PR lúc20:43 UTC+7. Trước push: working tree sạch, fetch origin/main vẫn19a954f (không có main commit mới), không lấy branch B chưa merge, kiểm required protection chỉ PHP lint/Frontend build, giữ nguyên mọi cấu hình. Đã push4commit ban đầu tới187cdc1 và tạo [PR #47](https://github.com/Nanromii/team_16_no_1/pull/47), base main/head feat/t4-c03-borrow-return, Closes #40 và links #38/#39, không auto-merge. Commit docs theo sau chỉ cập nhật trạng thái PR; feature/test không đổi. Required checks sẽ được đối chiếu **SHA cuối** trực tiếp trên GitHub, không dùng CI của187cdc1 thay SHA docs mới. Bằng chứng final/comment ở PR và #40; review A/merge/smoke main/Closed/Completed còn chờ đúng gate.

## 10. Xử lý review và đồng bộ main — 23/12/2026 (UTC+7)

A — `tuan-hoang-le` đã review **COMMENTED** trên `72cb2b7` ngày22/12, không phải APPROVED. Đã đối chiếu cả ba nhóm góp ý với #40/No17/No18 và chấp nhận vì không mở rộng BB/NC:

| Review | Sửa / commit | Bằng chứng mới |
|---|---|---|
| Không hardcode DB cho lock-timeout test | `ec74058`: lấy `NO1_TEST_DSN/USER/PASS`, mở kết nối thứ hai và xác minh cùng database/server/port với API copy **trước mọi ghi fixture**; cập nhật lệnh tái lập | Toàn suite **427 assertions PASS** với port **43347**, tài khoản thử riêng có mật khẩu; thiếu DSN hoặc trỏ nhầm DB đều fail sớm đúng message |
| Code success và miền năm | `8af0478`: borrow chỉ201/return chỉ200; mã thiếu/sai kiểu/sai endpoint thành kết quả chưa xác định, giữ draft và buộc đọc lại; năm1000–9999 | Thêm5 unit cases, cả biên1000/9999 và0000/0001/0999/10000; sai code không onSuccess/không POST replay |
| Ảnh lỗi, field error và a11y | `5514778`: reset ảnh lúc mượn theo URL; xóa đúng key lỗi khi sửa phòng/ngày/note/File; `aria-describedby` chỉ tham chiếu lỗi đang có, giữ hint/counter | Browser C03 **28 checks PASS**, gồm ảnh lỗi→409 injection→đọc lại cùng filename, clear field errors và không dangling ID |

Đã fetch và merge **origin/main `d4d8638f63ce2322e60141be58ab576627615824`** vào C03 bằng merge commit **`6e809e0`**. Xử lý5 conflict: App/navigation giữ route Admin No4/No7 và User No16/No17/No18; PROGRESS/README/team-handoff giữ bằng chứng A01/B01 mới và C01/C02/C03, không lấy nhánh A/B chưa merge. Không merge PR47 vào main, không đổi schema/runtime/dependency/CI/protection.

### Kiểm tra lại trên bản ghép `6e809e0`

- PHP **8.6.0**, Node **26.14.0**, MariaDB **10.4.32**, DB mới/datadir/API/session/files riêng; không chạm DB3306 hoặc dữ liệu cũ. Cấu hình tài khoản thử nằm ngoàiGit.
- **89/89 frontend unit PASS**, gồm test route No4 từ main và No7/No16/No17/No18; production build **54 modules PASS**.
- PHP lint **38/38 tracked PHP PASS** (backend25 + tests/database13), gồm mã main mới và suite C03.
- C03 HTTP/DB/upload/two-worker **427 assertions PASS** lần nữa sau merge; auth46/upload48/login54/mail helper67 PASS. Mail dùng test-double/socket loopback, **không gửi email thật**.
- Browser C03 **28/28 PASS** lần nữa; No4 **28/28 PASS** real API/DB sau ghép để kiểm route/chức năng main không mất. Những injection error/network/delay được ghi rõ trong suite, không thay kiểm chứng DB thật.
- Lần browser sau merge đầu tiên bị Vite overlay do watcher EBUSY ở tệp tạm khi sửa conflict; không coi là PASS. Đã dừng/chạy lại **server test do phiên tạo** rồi chạy lại cả hai suite đạt; không sửa app/runtime để né lỗi.
- Diff-check dùng `core.whitespace=cr-at-eol` riêng lệnh vì `/final-api/** -text` và các tệp PHP từ main giữ CRLF; không normalize lại mã người khác. Nội dung feature và conflict được review theo cả hai parent.
- Browser cleanup chỉ xóa các lượt có marker riêng của C03 và ảnh của chúng; No4 tự DELETE phòng fixture. Không commit cookie/config/log/runtime/screenshot mới. CI của HEAD cuối phải xác minh **sau push**, không dùng CI cũ thay thế.
- #40 vẫn **In Progress**, PR47 **Open**; không nhận APPROVED/Completed/Closed và không tick ALL01/T4/T5. Chủ repo chỉ yêu cầu merge **main vào nhánh**, không yêu cầu merge PR vào main.


## ALL01 bổ sung — kết quả mới, không cộng số lịch sử

- Runtime đo **PHP8.6.0 / Node26.14.0 / Vue3.5.47 / MariaDB10.4.32**; npm ci exact PASS. DB/API/session/tệp riêng loopback43361, DB3306 không đụng. Frontend144 là baseline trước fixes; **153/153 PASS sau Register FE guards, production build79modules PASS**;152 là intermediate, không cộng số.
- **Auth46/login54/upload48/schema142 PASS mới**. Schema trên DB fresh `final_course` cùng isolated43361, không nới guard/import đè DB cũ. **Mail71/A02backend101/A03backend90 PASS mới**, accounts+nav30 PASS. A03 actual HTTP/CGI413+exact-expiry SUT SQL clock+commit thật rồi throw giữ avatar; A concurrency là2PDO locks, không parallel HTTP, không browser A E2E/live Gmail mới.
- **Classroom update230/fault42/browser36 PASS mới**, actual PHP/DB/CGI413/COMMIT rồi throw; **No2 52/No3 414/B02edge378(gồm device218)/History135 PASS mới**. Không cộng count con hoặc số cũ.
- **Loan outcome23 PASS mới**: PDO injected + file owned thật, thay số9 baseline chứ không cộng. **Device outcome6 PASS mới**: PDO fault, không DB. COMMITattempt là boundary irreversible; rollback throw/false/noactive giữ ảnh và500, confirmed rollback hoặc deadlock1213 auto rollback xác định mới cleanup/conflict. Không real network disconnect/crash.
- **B03first2792 PASS** HTTP/PDO/CGI413 + real borrow/DELETE hai thứ tự; API copy lúc đó chưa gồm toàn fixes A/Classroom đang song song nên **chưa final toàn patch**. **B03 browser49 PASS mới**, gồm Unicode100emoji/101reject/NFC; fault/delay injection không là outage DB thật.
- Chốt ALL01: No16HTTP1248/browser39, B03final2789CGI413/browser49, Historybrowser28 PASS; PR56 đã main02ba1db/#41 Closed. Không cộng số intermediate.
- Receipt Gmail21–23/12 chỉ là artifact lịch sử. Chưa có credentials/recipient được ủy quyền cho live mới; không gọi loopback SMTP là inbox. Oracle MySQL/máy A-B mới/real disconnect chưa chứng minh.
- **Chốt sau ALL01:** #37 có smoke exact-main và final2789/browser49; PR56 đã merged main02ba1db, #41 Closed và postmerge2641HTTP/49browser PASS. Không còn blocker/chờ PR cũ. Tại snapshot26/12 chưa có T5; tổng quan mới theo [T5-C01/PR70](<t5-c01-admin-overview.md>), No15/NC khác chưa làm; trạng thái T5 sau snapshot xem PROGRESS ở đầu tài liệu (C02 đã Completed qua PR71/main `8680a90`/#65 Closed).

**C03 ALL01 chạy mới đã xác nhận:** `php … tests/loan_check.php <apiCopy>` **427 assertions PASS** và `node final-frontend/tests/loan.browser.mjs` **28 PASS**, runtime/copy/DB thử mới43361. Không lấy cùng số427/28 lịch sử làm bằng chứng mới; không real disconnect/crash. Register follow-up/rerun toàn patch vẫn riêng/chưa chốt.

**Chốt kết quả ALL01 trước merge:** PHP62 lint, frontend153/153, build79 modules; A02101/A0390/mail71, No4230/fault42/browser36, No7644/browser34, No161248/browser39, C03427/browser28, B03final2789 có CGI413/browser49, History135/browser28 và Accounts13 đều PASS. Không cộng các lượt/intermediate; không gọi inbox21–23/12 là mail live mới26/12. Postmerge main02ba1db2641 HTTP/49 browser có nguồn riêng.

## T5-C02 — bàn giao mới, không thay kết quả T4

[Popup mượn/1–5ảnh](<t5-c02-borrow-popup-multi-image.md>) đã Completed qua PR71/main `8680a90`/#65 Closed ([CI/smoke](<t5-c02-borrow-popup-multi-image.md#10-chốt-sau-merge--30122026>)), dùng cùng writer/khóa C03; image đơn/route BB giữ, thêm images[] và response borrow_images có quyền. Return BB vẫn trang1ảnh nhưng đọc/hiển thị đủ ảnh mượn; History first-image alias giữ nguyên. CSV/popup trả/xem ảnh lớn ngoài C02, C04 theo mục dưới. Kết quả427/28 T4 và495HTTP/51outcome/6CGI/30popup/28BB C02 ngày28/12 là lịch sử; lượt review30/12 của C02 giữ495HTTP/6CGI/30popup/28BB, outcome mở rộng59 và smoke sau merge25unit+59outcome có matrix/source riêng, không cộng dồn.

## T5-C04 — phối hợp khóa return và marker

[Batch](<t5-c04-overdue-reminder.md>) shared-lock user rồi transaction rows; không lấy device lock sau user. Return BB device→shared user→transaction không đổi. Return thắng trước thì recheck loại lượt đã trả, batch thắng trước thì return chờ SMTP/marker; test hai-process current recheck có bằng chứng. Chỉ marker thay đổi, không business updated/returned hoặc ảnh, không rewrite test427/28 lịch sử.

## T5-C03 — mở rộng No18 đã merge30/12/2026

[Issue66/checkpoint](<t5-c03-return-popup-multi-image.md>) đã triển khai/test riêng, A đã review COMMENTED đồng ý merge, góp ý hợp lệ đã xử lý; Completed qua PR76/main703efc4/#66Closed, CI HEAD/main SUCCESS và smoke mới29unit+70outcome+36return-popup PASS. No16 mở Trả popup, nhận1–5ảnh type2/order với cùng writer T4; giữ conditional UPDATE/owner/server time/no max_hours lịch sử/type1. Hai BB routes/image đơn giữ tương thích.556HTTP/10CGI/70outcome/36popup trả/30C02/28BB là lượt mới có source riêng;427/28 T4 và495/59 C02 lịch sử không đổi. CSV/SH01 ngoài phạm vi.
