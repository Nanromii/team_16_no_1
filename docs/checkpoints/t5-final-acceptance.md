# T5-ALL01 — Nghiệm thu BB cộng dồn và hồ sơ cuối kỳ

## 1. Trạng thái, phạm vi và baseline

**In Progress — 02/01/2027 UTC+7**, [issue #69](https://github.com/Nanromii/team_16_no_1/issues/69), C điều phối/A-B-C phối hợp, A review PR tích hợp. Không tự nhận review chéo cuối, buổi demo nhóm, nộp bài hoặc giảng viên nghiệm thu. [PR tích hợp #82](https://github.com/Nanromii/team_16_no_1/pull/82) đã mở và request A, chưa merge/chưa có smoke exact merged-main của PR này/Closed; **chưa Completed**.

- Git sạch trước thao tác; `git fetch origin --prune` → `git switch main` → `git pull --ff-only origin main` → **`test/t5-final-acceptance`** từ main **`99ed16d1305183bd6d4975379bf40f41ac66c81a`**. Không lấy nhánh chưa merge, không push thẳng/force-push main.
- Tiên quyết #41/PR56, #59/PR77, #60/PR70 đã đủ checklist/test/merged/Closed. [No15 hậu merge](https://github.com/Nanromii/team_16_no_1/issues/59#issuecomment-8275446133) có87profile/207unit/build84, [CI main53094297130](https://github.com/Nanromii/team_16_no_1/actions/runs/53094297130) SUCCESS2/2. `blocked` của #69 đã gỡ [bằng comment](https://github.com/Nanromii/team_16_no_1/issues/69#issuecomment-8298554717), không phải Completed.
- Baseline main99ed16d có [CI53245081110](https://github.com/Nanromii/team_16_no_1/actions/runs/53245081110) SUCCESS; không dùng thay required CI HEAD PR mới. Code ứng dụng/schema/seed/lockfile/runtime/CI/protection không thay đổi trong issue tích hợp này; test-only barrier C01 tăng thời gian chờ host Windows nhưng giữ kiểm actual InnoDB wait.
- Phạm vi **27 điểm khối lượng BB**, không phải27testcase/điểm thi. NC8điểm + viewer không cộng riêng chỉ kiểm kê/hồi quy phần đã main, không là hard dependency/điều kiện pass BB. [#81/T5-ALL02](https://github.com/Nanromii/team_16_no_1/issues/81) mới là nghiệm thu sau toàn bộ NC.

## 2. Ma trận toàn bộ BB — yêu cầu → nguồn → nghiệm thu

| Chủ / điểm BB | Nghiệp vụ cộng dồn | Nguồn issue/PR/checkpoint | Expected / actual và gate |
|---|---|---|---|
| A /3 | No1 Login/Home/quên mật khẩu | #4–6, #33; PR26/29/49/56; [Auth](<t2-a01-auth-session.md>), [quản lý user](<t4-a02-user-management-reset.md>) | Cookie/CSRF/role/status/neutral reset request, Vue→PHP→DB; đã main/Closed. Lượt T5 mới tại mục4. |
| A /2 | No12 User search/delete/reset, mail thật | #33/PR49/56; [checkpoint A02](<t4-a02-user-management-reset.md>) | Quyền Admin, lọc/paging, xóa/ràng buộc/avatar refcheck, SMTP reset; inbox thật lịch sử T4, không claim live mới T5. |
| A /2 | No13 đăng ký3bước + email | #34/PR53/56/58; [A03](<t4-a03-register-activate.md>) | Unicode/ảnh/email/expired replacement/transaction; Argon2id đủ32Unicode>72byte; đã main/Closed. |
| A /1 | No14 kích hoạt | Cùng #34/PR53/56; [A03](<t4-a03-register-activate.md>) | Token1lần/hạn24h/status/login/replay; không nhận email hỏng là success. |
| A /2 | No15 profile/password | #59/PR77/main1dfcb7f; [No15](<t5-a01-user-profile.md>) | Chính User, projection4field, NFC/trim text, không trim password, avatar optional/Argon2id, Header/session rotate; Completed có CI/main smoke/Closed. |
| B /1+1+1 | No2 search/delete; No3 create; No4 edit phòng | #8/#9/#35, PR28/46/56; [No2](<t2-b02-classroom-search.md>), [No3](<t2-b03-classroom-create.md>), [No4](<t4-b01-classroom-edit.md>) | Search/paging/collation/ba bước/upload, room history guard/rollback/unknown/shared avatar, current locks; đã main/Closed. |
| B /2+1+1 | No8 search/delete; No9 create1ảnh; No10 edit1ảnh | #36/#37, PR50/55/56; [No8](<t4-b02-device-list.md>), [No9/10](<t4-b03-device-create-edit.md>) | Type prefix/unique/current source/device/openloan locks; validate readonly/final recheck; BB replacement ảnh vẫn hợp lệ cùng NC. |
| B /1 | No11 History | #36/PR50/56; [History](<t4-b02-history.md>) | Filter literal/paging/stable sort/overdue/phase ảnh,1transaction/row; đã main/Closed; CSV là NC riêng. |
| C /1+1+1 | No5 search/delete; No6 create; No7 edit loại | #11/#12/#38, PR19/20/43/56; [No5](<t2-c02-device-type-search.md>), [No6](<t2-c03-device-type-create.md>), [No7](<t4-c01-device-type-edit.md>) | Code/name/max_hours1–168/current parent lock, code change khi có device bị chặn, race unique và rollback. |
| C /2 | No16 User search | #39/PR44/56; [No16](<t4-c02-user-device-search.md>) | Sẵn/hỏng/mine/other, GET quyền, room/type/options/paging/thumbnail/không lộ PII; đã main/Closed. |
| C /2+1 | No17 borrow1ảnh; No18 return1ảnh | #40/PR47/56; [Loan](<t4-c03-borrow-return.md>) | Server current max_hours/+1s,2User/2workers1winner,trả hộ/lặp, conditional return, rollback/unknown; route BB song song popup NC. |
| C /1 | Tổng quan Admin | #60/PR70/main1297af4; [Overview](<t5-c01-admin-overview.md>) | 4cards/oldest5/SQL snapshot/UTC+7/deep-link overdue/403/refresh/empty; Completed/CI/smoke/Closed. |
| **27** | **A10+B8+C9** | [Phân công nguyên bản](<../requirements/assigne_list.md#L58-L92>) | Feature BB đã main; gate nghiệm thu gộp/review/merge/smoke final-main còn mở. |

## 3. Kiểm kê toàn bộ NC và issue nghiệm thu tiếp theo

| Issue / điểm | Code/main/Closed | Kết luận đúng phạm vi |
|---|---|---|
| [#61](https://github.com/Nanromii/team_16_no_1/issues/61) /A1 | OPEN/In Progress, [PR84](https://github.com/Nanromii/team_16_no_1/pull/84), chưa merge | Batch CLI xóa status0>24h đã triển khai; [review/test/outcome/guard/races](<t5-a02-inactive-user-cleanup.md>). Không nằm trong baseline regression ALL01 lịch sử; chờ final CI/review B/merge/smoke/Closed, không Completed hoặc bật lịch. |
| [#62](https://github.com/Nanromii/team_16_no_1/issues/62) /B1 | PR73/main db79eeb, Closed; C APPROVED eb66c96 | Tạo1–10ảnh có [hồ sơ](<t5-b01-device-multi-image-create.md>). Rerun tích hợp mới mục4, không claim smoke tại SHA cũ. |
| [#63](https://github.com/Nanromii/team_16_no_1/issues/63) /B1 | PR79/main bd66fb1, Closed; reviews=[] | Sửa/xóa riêng ảnh đã main; audit/test ở [B02](<t5-b02-device-multi-image-edit.md>), không tự bịa formal review hoặc smoke cũ. |
| [#64](https://github.com/Nanromii/team_16_no_1/issues/64) /B1 | PR80/main99ed16d, Closed; reviews=[] | CSV draft/all/13cột/BOM/CORS đã main; [B03](<t5-b03-history-csv.md>), chưa Excel thực/large-load. |
| [#65](https://github.com/Nanromii/team_16_no_1/issues/65) /C1 | PR71/main8680a90, Closed/Completed | Popup mượn1–5ảnh, [C02](<t5-c02-borrow-popup-multi-image.md>); review A COMMENTED đã xử lý/CI/smoke. |
| [#66](https://github.com/Nanromii/team_16_no_1/issues/66) /C1 | PR76/main703efc4, Closed/Completed | Popup trả1–5ảnh/type2, [C03](<t5-c03-return-popup-multi-image.md>); review A COMMENTED đã xử lý/CI/smoke. |
| [#67](https://github.com/Nanromii/team_16_no_1/issues/67) /C2 | PR72/main0005cb6, Closed thủ công | **Chưa đủ live acceptance**, không Completed vận hành. Socket/injection/CLI không là receipt Internet; [runbook](<../overdue-reminder.md>). Không scheduler/live SMTP mới. |
| [#68](https://github.com/Nanromii/team_16_no_1/issues/68) /0 | [PR83](https://github.com/Nanromii/team_16_no_1/pull/83) MERGED main ad473d7, #68 CLOSED | [Wiring/matrix/review/test](<t5-sh01-image-viewer.md>). Xác minh GitHub trong lượt PR84, không nhận smoke viewer mới; baseline ALL01 lịch sử không có viewer, không rewrite số regression ALL01. |
| [#81](https://github.com/Nanromii/team_16_no_1/issues/81) /0 | OPEN/Blocked, [kế hoạch mới](<t5-full-project-acceptance-plan.md>) | Nghiệm thu sau đủ9gate #69/#61–68. Native dependencies đã thêm, checklist/test/merge/Closed phải đối chiếu riêng; không hard-dependency ngược của BB. |

## 4. Kiểm chứng mới trên baseline tích hợp

### Môi trường và cách ly

PHP **8.6.0** có PDO mysql/mbstring/fileinfo/curl/intl/Argon2id, Node **26.14.0**, Vue **3.5.47**, Vite **8.4.1**; MariaDB **10.4.32** (không tự gọi Oracle MySQL). Chromium1234/Playwright ngoài repo. Không đổi PATH toàn máy/XAMPP/lockfile.

[Harness PowerShell](<../../tests/t5_acceptance.ps1>) tạo **datadir mới riêng** trên loopback43382 (không3306), API-copy/files/session/ini/log riêng ngoài Git; từ chối thư mục/cổng đã có. Schema/seed import vào các DB mới allowlist; không DROP/TRUNCATE/import đè. Hash guard suite so source-copy trừ private db.php, DB identity trước writer; snapshot/writer/browser chạy tuần tự, race dùng worker/barrier thật. [Fixture helper](<../../tests/t5_acceptance_fixture.php>) kiểm counts/0trigger và dọn đúng profile tag/refcheck. Combined profile **8M/file/32M post/20files/Apache40MiB** cho cả loan5×5MiB/device10×2MiB; JSON413 CGI phải đúng limit thực.

### Kết quả và bằng chứng

Các giá trị được chốt theo **suite/phase hoàn tất**, không cộng các lần chạy hay lấy test chưa chạy làm PASS. Run8 đã PASS account/catalog nhưng dừng trước CGI vì PowerShell5.1 coi stderr `Syntax OK` là lỗi dù Apache exit0; sửa config-check dùng process exit code, chuyển sang chạy phase còn lại trên datadir mới. **Không có tuyên bố một full-run all PASS** nếu thực tế bằng chứng được ghép theo phase. Lỗi run thất bại giữ ở mục5.

- `npm ci --no-audit --no-fund` trên exact Node26.14.0: PASS; không đổi lockfile.
- `node --test final-frontend/tests/*.test.js`: **220/220 PASS**,0fail/0skip (lượt mới02/01).
- Production `npm run build`: **PASS,85modules**; không có script npm lint/typecheck/test để giả đã chạy.
- PHP lint toàn API/tests/DB: **80files PASS** gồm helper fixture mới; PowerShell harness parse PASS. Clone baseline chưa có helper mới kiểm79files riêng; không cộng hai lượt.

| Suite hoàn tất run8 | Expected | Actual mới02/01 |
|---|---|---|
| Auth/Login/Upload/Mail | Quyền/phiên/CSRF/validation/outcome, không SMTP Internet | **46/54/48/71 PASS** |
| A02/A03/No15 | Account reset/register/activate/Unicode/profile/password/HTTP/CGI413, fixture sạch | **101/92/87 PASS** |
| No15 browser | Vue→PHP→DB/Header/F5/mobile360/session rotate/lost-response không replay | **23 PASS**, labelled abort sau COMMIT thật |
| Schema/seed | Constraints/seed counts/105fixture hashes | **142 PASS**,2admin/21user/21room/21type/24device/21loan/0trigger |
| No5 search | Seed/options/filter/paging/delete guards | **27 PASS** (26dòng `Đạt:` và1dòng đầu có BOM; không dùng số lịch sử thay lần đếm mới) |
| No6 create | Validation/unique2pairs/hai HTTP worker/barrier | **553 PASS** |
| No7 edit | HTTP/PDO4lock-order+2UNIQUE races/current parent prefix | **644 PASS** sau test-only wait fix, không bypass barrier |
| No7 browser | Login/3bước/keyboard/mobile/403/unknown/lifecycle | **34 PASS**; lỗi/delay injected có nhãn |
| No16 | User privacy/search/mine/status/options | **1248 PASS** |

| Suite hoàn tất devices2 | Expected | Actual mới02/01 |
|---|---|---|
| No2/No3/No4 | Real search/create/edit/validation/locks/upload/rollback, CGI32M413 | **52/414/230 PASS**; No4 dùng payload theo postlimit thực, không skip413 |
| Classroom outcome probes | Known/unknown COMMIT/ROLLBACK không replay hoặc unlink mù | **42 PASS**, doubles không DB/HTTP |
| No4 browser |3bước/real update/403/lifecycle/File/mobile | **36 PASS**, delayed/error probes gắn nhãn |
| No3 browser | Native form/login/validate/create/clean2ownedrooms | **18 PASS** Vue/PHP/DB thật, `NO1_BROWSER_REAL=1`, không chạy mặc định mock;2rooms/avatar fixture đã dọn |
| Device create/edit BB regression | Real HTTP/DB/concurrency/cleanup, CGI413 | **2800 PASS**, seed preservation verified; không cộng phủ với suite khác |
| Multi-image + B02edge | Owned deletion/count/order/concurrency/10×2MiB/CGI413/rollback/BBcompat | **989 +378 PASS**, test phase files/DB cleaned |
| History/CSV | Filter/paging/literal/privacy/projection/CSVall13columns/BOM/formula/read-only | **135 +77 PASS**, không nhận Excel thực/large-load |
| Device/loan outcome probes | Known/unknown COMMIT/ROLLBACK/file retention/refcheck | **28 +70 PASS**, PDO doubles/tempfiles, không physical disconnect |
| No9/No10+B01 browser | Real login/CRUD/ba bước/File/order/keyboard/mobile/lifecycle | **66 PASS**, delayed/error transport có nhãn |
| B02/CSV browser | Real edit/ownedFile/order/draft export/allpages/Blob/403/dispose | **34 +31 PASS**, transport probes có nhãn |
| T4account browser | Real forgot flag/lock/unlock/Unicode/activate1lần/login/mobile | **13 PASS**; final registerSMTP không gọi, fixture2users đã dọn |

**Phase devices2 PASS đủ17suites**, exit0, final check seed counts/**105hash**/0triggers PASS. Apache console owned parent/child/frontend/DB đã dừng trong finally; phase tiếp dùng datadir mới, không chạy writer cùng instance song song.

| Suite hoàn tất loans1 | Expected | Actual mới02/01 |
|---|---|---|
| No17/18 HTTP/DB/races | Hai User/hai workers/1winner/current max_hours+1s/trả hộ/lặp/parent writer lock/rollback | **556 PASS**, cleanup verified;2workers thực được quan sát cùng đợi FOR UPDATE qua PROCESSLIST |
| CGI borrow/return |32MiB+1 JSON413 và per-file8M overflow422indexed/no mutation | **10 PASS**, actual Apache/PHP8.6CGI, không built-inHTML hoặc helper-only |
| Popup mượn/trả NC browser |Focus trap/Escape/backdrop/File1–5/own-open/privacy/reload/unknown | **30 +36 PASS**; tagged fixture cleanup tại caller |
| Route BB No17/18 browser |Real roundtrip1ảnh/User list/borrow/return/History/read-after-write/no replay | **28 PASS**, network/422/delayedGET/committedPOSTresponse injected có nhãn; transaction34 fixture được dọn đúng signature |

**Phase loans1 PASS đủ5suites**, exit0, final seed counts/105hash/0trigger PASS; tagged popup và BB loan fixture được dọn, private services dừng trước overview.

| Phase overview1 hoàn tất | Expected | Actual mới02/01 |
|---|---|---|
| Dashboard HTTP/PDO |4counts/oldest5/snapshot/UTC+7/zero/role/privacy/limits | **202 PASS** |
| Overview browser |Real device→borrow→AdminKPI/Historyfilter→return→counts,403/refresh/desktop/mobile | **34 PASS**; malformed/zero/transport có nhãn |

**Overview1 PASS đủ2suites**, exit0, fixture records/files removed và counts/105hash/0trigger PASS; [ảnh overview mới đã nhìn](<assets/t5-all01/overview-desktop.png>) hiển thị4cards/oldest5/UTC+7 đúng fixture, không suy A review mới.

| Phase reminder1 hoàn tất | Expected | Actual mới02/01 |
|---|---|---|
| Reminder PDO/process/TCP |Window/ownership/races/idempotence/journal/unknownDATA/marker | **65 PASS**, loopback/doubles **không inbox Internet** |
| CLI/HTTP |Default dry-run/flags/exit64/safety/allowlist/HTTP404/UTC+7log | **15 PASS**, loopbackSMTP only |

**Reminder1 PASS2suites**, exit0, final DB0rows/0trigger/105seedhash PASS; fixture cleanup complete. Không bật cron/scheduler/gửi thật và không đổi tình trạng thiếu live acceptance #67.

**No8 phase device-search1 PASS218checks**, exit0: real Admin list/filter/options/suggestion/delete/guard/history/cleanup trên final_course_t4_b03 riêng; counts/105hash/0trigger PASS. Sau cùng không còn listener43382/8000–8003/18000/18002/18074/18080/5173 hoặc processPHP/CGI/Apache/MariaDB mang outputrootT5. Final Markdown **51files/1437localtargets/155fragments/0errors**; negative validator bắt đúng missingfile/heading/linerange3lỗi rồi dọn probe. Guard3306 fail trước DB/output đã kiểm.

Account/catalog boundaries run8 đã kiểm seed counts/**105hash**/0triggers, dịch vụ finally dừng trước phase tiếp. Logs private trong `no1-t5-all01-20270102-run8`, source app main99ed16d + C01 test-only wait fix; không gọi số B03DB fixture trong No7 là endpoint-to-endpoint device acceptance. Harness còn hỗ trợ `-Phase accounts|catalog|devices|device-search|loans|overview|reminder` (mặc địnhall), mỗi phase tạo datadir mới và chỉ báo tên phase, không tự retry/skip hoặc dùng phase PASS thay full-run.

## 5. Lượt chưa đạt và giới hạn

- Run1 dừng ngay ở harness vì Windows PowerShell5.1 không có encoding `utf8NoBOM`; sửa writer UTF-8 no BOM tương thích5.1/7, không đổi ứng dụng/runtime yêu cầu.
- Run2 dừng C03-create vì thiếu worker hardcoded18002; account/profile/seed/search trước đó PASS, không tính run2 là full PASS. Bổ sung listener đúng suite, không sửa test bỏ race.
- Run3 dừng C01-edit vì thiếu worker hardcoded18000; account/create/search trước đó PASS, không gọi suite edit PASS hoặc bỏ barrier. Harness bổ sung18000 (CGI cũng dùng cho loan races).
- Run4 dừng trước HTTP phòng vì XAMPP đã compile MPM WinNT, không có mod_mpm_winnt.so; bỏ LoadModule thừa, không đổi Apache toàn máy. Run5 CGI create-room422 vì SAPI không có upload temp ghi được; thêm upload_tmp_dir/sys_temp_dir riêng. Console Apache không là serviceApache2.4 nên lệnh -k shutdown sai; đã kiểm PID/config và dừng đúng2httpd/Vite/DB run5, sửa finally dừng owned process tree và vẫn cleanup DB khi stop API lỗi. Run6 dừng trước DB vì tracked export không có thư mục web/device: tạo directory trước cài105fixtures.
- Run7 C01 race timeout quan sát lock trên host Windows bận dù run4/5 cùng test đã PASS644; tăng worker wait5→20s và quan sát4→15s, **giữ nguyên kiểm actual InnoDB wait**, không sleep giả/skip/retry assertion. Đây là sửa test-only, application không đổi; run8 đã rerun644PASS sau sửa.
- Devices1: No2/No3 PASS nhưng No4CGI gửi12MiB dưới post32M nên422 thay413; sửa **test-only** cho payload đọc `NO1_TEST_POST_LIMIT_BYTES` (giữ default12MiB của suite độc lập). Devices2 đã chạy lại32M+1/230No4PASS, không hạ server limit làm hỏng NC multi-image.
- Mọi run dùng datadir mới và giữ log ngoài Git. Không xóa log thất bại để giả không có lỗi; final harness có nested finally dừng private API/frontend/DB, xác minh ownedPID/config/cổng trước kết luận cleanup.
- Đã nhìn ảnh mới devices2: [No3 hoàn tất desktop1280×720](<assets/t5-all01/classroom-created-desktop.png>), [No4mobile375×1184](<assets/t5-all01/classroom-edit-mobile.png>), [No9/10mobile375×1721](<assets/t5-all01/device-edit-mobile.png>), không lộ secret; form/ảnh/nút hiển thị trong viewport. Đây là visual review của điều phối, không phải reviewer A/B approve.
- Chưa Oracle MySQL/OS crash/physical lost COMMIT ACK/Excel thực/load lớn/máy A-B mới; fault doubles/Playwright network injection không chứng minh physical failure. DB+FS/SMTP+DB không atomic/exactly-once.
- BB mail có inbox thật **lịch sử21–23/12**, xem [T4 mail](<t4-a01-shared-mail.md>), [A02](<t4-a02-user-management-reset.md>), [A03](<t4-a03-register-activate.md>). Không gửi lại mail thật khi thiếu recipient/quyền hiện hành; loopback không thay receipt mới. NC C04 thiếu live là ngoài gate BB.

## 6. Tái lập

Từ clone sạch, runtime/DB binaries/Apache/browser sẵn ngoài Git; `npm ci` theo [setup](<../development-setup.md>), không dùng Node PATH24 để nghiệm thu:

```powershell
$env:PATH = '<node-26.14.0-directory>;' + $env:PATH
npm --prefix final-frontend ci --no-audit --no-fund
node --test final-frontend/tests/*.test.js
npm --prefix final-frontend run build
./tests/t5_acceptance.ps1 -Php '<php8.6/php.exe>' `
  -NodeDirectory '<node26.14-directory>' -MariaDbBin '<mariadb/bin>' `
  -ApacheRoot '<apache-root>' -PlaywrightModule '<playwright/index.mjs>' `
  -Chrome '<chromium/chrome.exe>' -DatabasePort 43382
node tests/docs_check.mjs
git diff --check
```

Harness tự sinh output mới dưới TEMP; không truyền DB làm việc hoặc reuse datadir/copy/secret. Lệnh này là hướng dẫn, không tự chứng nhận các máy chưa chạy. Xem private results/logs của từng lượt, không commit raw cookie/token/request body/private config/dump/runtime.

## 7. Hồ sơ và gate chốt

- [x] Đối chiếu feature BB đã main/#41/#59/#60 đủ gate; fetch/pull main và nhánh đúng quy ước.
- [x] Ma trận27BB/8NC+viewer, trạng thái thật/giới hạn/bằng chứng; #81 tạo riêng sau nâng cao.
- [x] [Báo cáo cuối kỳ](<../final-report.md>), [đóng góp A/B/C](<../contributions.md>), README/setup/DB/demo/contract/client/auth/upload/mail/shell/handoff đồng bộ; yêu cầu gốc giữ nguyên.
- [x] Ma trận regression BB/NCđãmerge theo suite/phase ở mục4 hoàn chỉnh; CGI/browser/cleanup thực, không gọi là một uninterrupted full-all run. Final local80PHP lint/220unit/build85/PowerShell parse/Markdown links/diff PASS; xác minh không còn process/cổng test owned.
- [x] Clone sạch local main99ed16d bằng `git clone --no-hardlinks --single-branch --branch main` vào thư mục mới: npm ci/220unit/build85/PHP79lint/105seedfixtures PASS, tracked Git sạch; không copy private config. Application tree không đổi trong PR này. Browser/DB automated của source tương ứng ghi riêng mục4; không suy buổi demo nhóm hoặc máy A/B.
- [ ] Review chéo cuối A→C/B→A/C→B đã thực sự phản hồi/xử lý, không giả APPROVED.
- [x] PR82 liên kết `Closes #69`, reviewer A request; commit tách test/docs/báo cáo/evidence, đã push. CI [53271307971](https://github.com/Nanromii/team_16_no_1/actions/runs/53271307971) **SUCCESS2/2 trên5d8e69f**, không dùng thay HEAD sau cập nhật evidence.
- [ ] Required PHP lint/Frontend build SUCCESS đúng **final** HEAD sau mọi evidence/commit.
- [ ] Merge theo quy trình, chạy smoke **exact merged-main mới**, CI main và #69 Closed rồi mới Completed.

Giảng viên truy cập repo public/main theo quy ước; không thêm gửi riêng/khẳng định đã nộp. Lượt trước merge này không tự merge/close issue hoặc tạo thành tích nhóm.
