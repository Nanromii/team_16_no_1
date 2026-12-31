# T5-C02 — No17: Popup mượn và nhiều ảnh lúc mượn

## 10. Chốt sau merge — 30/12/2026

**T5-C02 / C-NC-01 Completed.** [PR #71](https://github.com/Nanromii/team_16_no_1/pull/71) merged vào main lúc **17:12:46 ngày30/12/2026 UTC+7**, commit **`8680a901fff296b2ec1b0badb948d922462de2b6`**; [issue #65](https://github.com/Nanromii/team_16_no_1/issues/65) Closed với reason `completed` lúc17:12:48. [Bằng chứng sau merge trên PR](https://github.com/Nanromii/team_16_no_1/pull/71#issuecomment-8217573467) / [issue](https://github.com/Nanromii/team_16_no_1/issues/65#issuecomment-8217574520). Lượt cập nhật docs/checklist này không đổi executable source, không phải rerun test nghiệp vụ mới.

| Điều kiện chốt | Bằng chứng đã xác minh |
|---|---|
| Checklist triển khai/kiểm thử | Mục5; expected/actual theo đúng lượt28/12 ở mục4 và lượt30/12 ở mục9, không cộng các lượt hoặc biến assertion thành AC |
| Review đúng người | A — tuan-hoang-le [COMMENTED trên0368306](https://github.com/Nanromii/team_16_no_1/pull/71#pullrequestreview-6558230051); hai yêu cầu và góp ý nhỏ xử lý tại `bc16037`/`db26511`, [phản hồi](https://github.com/Nanromii/team_16_no_1/pull/71#issuecomment-8217520872). Không APPROVED hoặc review HEAD sửa mới |
| CI final PR HEAD | **`db265114f04acf6d603ba2d4eb3b0fdb4f86aedb`**, [run52728234245](https://github.com/Nanromii/team_16_no_1/actions/runs/52728234245): **PHP lint + Frontend build SUCCESS2/2**, kiểm MERGEABLE/CLEAN trước merge và match đúng HEAD, không bypass protection |
| Merge/main CI | PR71/main **`8680a90`**, [run52728437679](https://github.com/Nanromii/team_16_no_1/actions/runs/52728437679): **SUCCESS2/2**; tree giống hệt final PR HEADdb26511 (`git diff` rỗng) |
| Smoke mới sau merge | Sau checkout/pull exact-main8680a90: **25 loan component/state tests +59 loan outcome PASS**. Component là Vue custom renderer/API-session mock; outcome là PDO injection/owned files, không browser hoặc physical disconnect |
| Full regression trước merge trên cùng tree | **495HTTP/PDO +6CGI +30popup browser +28BB browser +173unit +337B01 +135History +1248No16 +71mail +72PHP lint/build82 PASS** theo mục9. Không gọi đây là full rerun sau merge |
| Cleanup | Browser tag và transaction/file fixture đã dọn, **24devices/21seedloans** khôi phục; DB43374 shutdown sạch, test services dừng; không3306/SMTP live/lịch OS/DSH |

### Checklist chốt và phần ngoài phạm vi

- [x] Triển khai/test C02 đủ bằng chứng; giữ route BB, legacy `image`, ordered `images[]`, privacy/transaction/outcome/lifecycle.
- [x] Review A đã xử lý đúng nguồn; final-HEAD CI/main CI xanh, PR merged/main smoke/#65 Closed đã xác minh.
- [x] C-NC-01 trong PROGRESS và checklist issue65 đồng bộ **Completed**; #66 chỉ **Ready/chưa bắt đầu** sau gate #41/#60/#65, không tạo feature branch/code hay tick test C03 từ C02.
- Chưa có phản hồi **B — Snowyn-856** mới trên PR71/issue65. History135 + kiểm first-image/count là bằng chứng tương thích kỹ thuật, **không phải B review/approval**; không biến phối hợp tùy có thành review bắt buộc mới sau merge.
- CSV #64, popup/nhiều ảnh trả #66, viewer SH01, live inbox C04 và nghiệm thu toàn T5/#69 không được hoàn thành bởi C02. NC không là hard dependency của ALL01 BB.

### Đồng bộ docs/checklist sau chốt

Lượt docs riêng trên `docs/t5-c02-closeout` đối chiếu PR71/issue65/CI bằng GitHub, cập nhật PROGRESS (C-NC-01/KT-C02-T5), README, DB, contract/client/auth/upload/setup/shell/handoff, checkpoint C01 và các cross-reference T4 có C02. Không sửa requirements/HTML/phân công, source PHP/Vue/tests, schema/seed/helper/CI/lockfile hoặc số test lịch sử. Banner hiện hành và acceptance được cập nhật, còn sổ28/12/premerge30/12 giữ nhãn snapshot. Issue65 Closed/Completed checklist đã đồng bộ; #66 OPEN/Ready với3dependency checked,14ô triển khai/test/acceptance trống và bỏ blocked; #69 vẫn OPEN/nghiệm thu gộp chưa hoàn tất. Chưa có B review mới hoặc nhận chốt toàn T5.

Validation lượt docs: toàn bộ43Markdown tracked, **1138localtargets/76lineanchors/24B01-C02-closeout heading-links/0failures** ở lượt cuối trước commit; kết quả và scope được ghi lại trong PR docs. Đây là kiểm tra local target/range và các heading mới liên quan, không xác minh mọi link ngoài/heading lịch sử hoặc rerun suite nghiệp vụ. PR docs riêng chỉ cập nhật hồ sơ của feature đã merge; không giả thay đổi docs mới đã lên main trước khi PR docs được tích hợp.

Các mục1/7/8 dưới đây giữ snapshot28/12; mục9 giữ lượt xử lý review trước merge30/12. Câu Open/chờ merge trong các snapshot không còn là trạng thái hiện hành; nguồn chốt là mục10 này, không sửa hồi tố số test/ngày/SHA.

## 9. Xử lý review và conflict ngày30/12/2026 (snapshot trước merge, chốt ở mục10)

Chủ repo yêu cầu đọc review Tuấn, sửa góp ý hợp lệ, resolve conflict và merge sau CI đạt. Đã checkout/fetch/pull đúng `feat/t5-c02-borrow-popup-multi-image`, không force-push. [Review A](https://github.com/Nanromii/team_16_no_1/pull/71#pullrequestreview-6558230051) là **COMMENTED**, không APPROVED; chưa có phản hồi B mới trên PR/issue.

- **multipleImages:** dùng một computed `modal && borrowing` cho state, chọn File, preview, hint và thuộc tính `multiple`. Return vẫn dùng `draft.image` ngay cả khi modal; không triển khai popup return C03. [Test component thật](<../../final-frontend/tests/loan-action-view.test.js>) compile/mount SFC bằng Vue custom renderer, mock API/session trong memory, kiểm4 tổ hợp borrow/return × modal/route, preview, submit field, success/revoke; không phải browser/DB.
- **Góp ý nhỏ legacy field:** `LoanInput::borrowImages` giữ shape file đơn cho `image`, list cho `images[]` kể cả1file. Writer giữ `image` cho BB save-time errors, `images.0` cho NC. [Outcome suite](<../../tests/loan_outcome_check.php>) thêm shape/save-time/rollback tests, không sửa shared upload helper.
- **Conflict:** merge main `db79eeb`/PR73 vào `bc16037`, giữ nguyên executable B01. Khi PR72 đồng thời merge main `0005cb6`, đồng bộ tiếp và giữ nguyên mail/batch/tests C04; không bật lịch hoặc gửi SMTP live. Docs giữ cả B01/C02/C04, mục13 B01 /14 C02 /15 C04 có alias anchor cũ; banner lịch sử rút gọn về PROGRESS, không viết lại số test T2/T4. Profile kết hợp32M/post/20files/40MiB proxy đáp ứng cả10×2MiB device và5×5MiB borrow.

### Lượt chạy mới30/12, không cộng kết quả28/12

PHP8.6.0, Node26.14.0, MariaDB10.4.32; DB/API/files/session **mới riêng cổng43374**, không dùng3306 hay dữ liệu làm việc. API-copy source hash guard khớp toàn bộ PHP trừ private db config. Logs/config/runtime ngoài Git.

| Kiểm tra | Actual |
|---|---|
| Loan HTTP/PDO/two-worker/upload/rollback/History count | **495 PASS**, đã chạy lại sau khi nhập main0005cb6 |
| Apache+PHP8.6 CGI borrow32MiB+1/per-file | **6 PASS**, đã chạy lại sau main0005cb6 |
| Loan outcome / device outcome / upload helper | **59 /17 /48 PASS**, injection/owned files, không real disconnect |
| Vue popup / legacy BB browser | **30 /28 PASS**,0pageerrors; run trên source UI cuối, main72 không đổi UI |
| Toàn bộ frontend unit / production build | **173 PASS /82modules PASS**, gồm4test component mới |
| PHP lint sau main72 | **72files PASS** app+tests |
| B01 multi-image trên bản ghép cuối | **337 PASS**,10×2MiB +JSON413 đều bật trên CGI (profile32M kết hợp), snapshot cleanup PASS |
| History / User No16 / mail helper sau main72 | **135 /1248 /71 PASS**, không SMTP live |
| Local Markdown targets & B01/C02 heading/alias links | Validator tất cả tracked Markdown,0failures; Git index có nhiều stage khi merge nên số file/target tạm không phải số file duy nhất |

Test harness ban đầu thiếu DOM-host methods cho Vue v-model:4test đỏ, sửa **test host**, không giảm assert; sau đó4/4 và toàn173PASS. B01 lần đầu bị runner cắt sau10s nên không dùng làm PASS, xác minh process đã dừng, dọn đúng tag/trigger/owned files trên DB43374 rồi chạy full background:331partial(skip413), tiếp theo337fullCGI PASS. Preview ban đầu chạy sai cwd, dừng lỗi dist-not-found; khởi động lại từ frontend directory. Các lỗi harness không được tính là feature PASS. Browser fixture đã cleanup, seed24devices/21loans khôi phục; các suite độc lập tự xác minh snapshot cleanup.

CI **phải** kiểm đúng HEAD sau push tại [PR71 checks](https://github.com/Nanromii/team_16_no_1/pull/71/checks), không lấy xanh của0368306 hoặc main72 thay thế. Merge chỉ sau check thành công và HEAD/main không đổi; bằng chứng merge/main được ghi trên PR/issue để không tạo vòng commit docs chỉ cập nhật chính SHA của nó. Chưa tự nhận nghiệm thu toàn T5, B review, popup trả, CSV, live inbox C04 hoặc smoke toàn bộ trên máy A/B.

## 1. Trạng thái, gate và phạm vi (snapshot28/12)

- Issue [#65](https://github.com/Nanromii/team_16_no_1/issues/65), owner **C — Nanromii**, reviewer **A — tuan-hoang-le**; phối hợp B — Snowyn-856 về History. **In Progress**, đã triển khai/kiểm thử trên branch, chưa merge/#65Closed/Completed. Không tự nhận review/approval hoặc nghiệm thu toàn T5.
- Kiểm trực tiếp GitHub #41/#60/native dependencies: PR56/58 và PR70 đã merged, #41/#57/#60 Closed. #60 còn hai ô nghiệm thu chưa đồng bộ: chạy mới exact-main **1297af4ccdf33feebffa1cf641ff5b90ab99c8d4**, **202 overview HTTP/PDO +34 browser PASS**, fixture cleanup; [CI HEAD6fb28f3](https://github.com/Nanromii/team_16_no_1/actions/runs/52253838344) và [CI main1297af4](https://github.com/Nanromii/team_16_no_1/actions/runs/52254432539) SUCCESS2/2. Review A **COMMENTED**, không blocker; hai gợi ý tùy chọn đã xử lý, không biến thành GitHub APPROVED. Đồng bộ #60 theo bằng chứng, [ghi gate trên #65](https://github.com/Nanromii/team_16_no_1/issues/65#issuecomment-8144131433).
- **Thứ tự đã thực hiện:** xác minh đủ gate → gỡ label `blocked` khỏi #65 → tạo `feat/t5-c02-borrow-popup-multi-image` từ origin/main1297af4 (Git sạch) → code/test/docs. Không prefix codex, không force-push hoặc thay nhánh khác. Không có CodeGraph index.
- Nguồn: [phân công BB/NC](<../requirements/assigne_list.md#L7-L46>), [No16/17](<../requirements/No1_muon_tra_thiet_bi.md#L1370-L1479>), issue65, [contract bổ sung](<../api-contract.md#14-t5-c02-65--popup-mượn-và-nhiều-ảnh>). [Quyết định tối thiểu gửi A/B review](https://github.com/Nanromii/team_16_no_1/issues/65#issuecomment-8144279024) giữ tương thích; chưa nhận đó là A/B đã review.
- Chỉ popup Mượn NC và1–5ảnh phase1; **không** popup trả C03/#66, nhiều ảnh trả, quản lý nhiều ảnh thiết bị Admin B01, xem ảnh lớn SH01, CSV, batch/email/profile hoặc nghiệm thu/nộp toàn T5. Không đổi requirements/HTML mẫu/phân công, schema/seed, starter/helper/auth/CI/runtime/lockfile/bảo vệ main.

## 2. Wiring và quyết định tương thích

| Thành phần | Kết quả |
|---|---|
| [No16 view](<../../final-frontend/src/views/UserDeviceListView.vue>) | Action Mượn mở modal tại dòng, không đổi hash/reload; state danh sách vẫn mount. Success notice+GET bằng applied filters/page, clamp trang hợp lệ sẵn có; focus action dòng mới hoặc summary nếu biến mất. Identity/dispose chặn focus cũ |
| [LoanActionView](<../../final-frontend/src/views/LoanActionView.vue>) / [state](<../../final-frontend/src/composables/loanState.js>) | Dùng cùng component/state/api/auth; mode modal dùng images[], route BB vẫn image đơn. Đúng device/user chỉ đọc/room/time/current max_hours, duration giây không start≥now. Native dialog trap/inert/label/Escape/backdrop/return-focus, responsive800px/mobile |
| [AppDialog](<../../final-frontend/src/components/AppDialog.vue>) | Tái dùng **không sửa helper**; busy từ child bao gồm loading/POST/unknown. Cancel/×/Escape/backdrop không ghi; busy/unknown không đóng/retry. Unknown có nút riêng Đối soát danh sách (bỏ draft+GET, không replay hay giả hủy commit) |
| [Borrow controller](<../../final-api/app/controller/borrow.php>) / [LoanInput](<../../final-api/app/controller/loan_common.php>) | POST endpoint cũ; image đơn hoặc images[]1–5, không cả hai. Cấu trúc liên tiếp0..N−1; từng file MIME thật/extension/size/image-structure/error kiểm trước move/transaction. errors.images hoặc images.index; image legacy giữ lỗi riêng |
| [LoanModel](<../../final-api/app/model/loan.php>) | Giao thức khóa T4 nguyên: type→device→open/current max_hours→room/User shared. Lưu phase1/sort_order1..N; sở hữu từng basename ngay sau move. Rollback known dọn toàn bộ file; cleanup lỗi tiếp tục tên khác/log pending; COMMIT/rollback unknown giữ tất cả để đối soát |
| GET options / return chính chủ | options thêm device.images; return/writer thêm borrow_images theo sort_order,id, giữ borrow_image đầu/return_image alias. Return BB hiển thị đủ ảnh mượn, không biến thành popup/multi-upload |
| B History / C01 dashboard | Query/projection B không đổi: phase1 đầu theo sort_order,id, count không JOIN ảnh; KPI không JOIN ảnh. CSV #64 chưa có, **không tuyên bố CSV đã kiểm**; bàn giao B giữ1transaction/row khi triển khai |

User No16 vẫn projection allowlist không note/ảnh/lịch sử/transaction ID của người khác. Owner filter chạy trước đọc mảng ảnh; trả hộ/missing cùng404. Không endpoint upload công khai/test bypass/storage File/password/token. ObjectURL revoke lúc thay file/đóng/unmount/identity; late GET/POST không phục hồi draft hoặc gọi success.

## 3. Môi trường, trần request và lệnh tái lập

Thực chạy28/12/2026 UTC+7, **PHP8.6.0**, **Node26.14.0**, **Vue3.5.47/Vite8.4.1** theo lockfile, **MariaDB10.4.32**, Chrome headless qua Playwright cài ngoài app. DB/API/session/upload/config/log riêng ở instance **43372**, không3306, không đổi XAMPP hoặc runtime hệ thống. Config API copy là UTF-8 không BOM; suite hash source trừ db.php và kiểm identity/DB allowlist. Snapshot writers/browser chạy tuần tự.

5×5MiB=25MiB + multipart/text: `upload_max_filesize=8M`, `post_max_size=32M`, `max_file_uploads=20` (≥6 bắt buộc, tránh PHP cắt request6 thành5). Apache riêng18080/PHP8.6CGI, `LimitRequestBody 41943040`40MiB để32MiB+1 đến controller trả JSON413. PHP built-in8000/18000 dùng kiểm multipart/race, không lấy HTML/status413 built-in thay CGI JSON. Trần proxy lớn hơn có thể cần handler413 riêng khi request vượt40MiB; không hứa app JSON ngoài lớp mình kiểm. [Setup](<../development-setup.md>) không tự sửa config production.

Dùng DB **mới/rỗng**, schema→seed→fixture, [DB guide](<../../database/README.md>); không import đè. API copy trỏ `final_course_t4_c03` trên cổng riêng không3306, cùng session.save_path/ini cho hai worker. Từ gốc repo (php/node đã đúng runtime):

```powershell
php -c $phpIni -S 127.0.0.1:8000 -t $apiCopy
# terminal2, cùng copy/DB/ini
php -c $phpIni -S 127.0.0.1:18000 -t $apiCopy
# terminal3
$env:NO1_TEST_DSN='mysql:host=127.0.0.1;port=<isolatedPort>;dbname=final_course_t4_c03;charset=utf8mb4'
php -c $phpIni tests/loan_check.php $apiCopy
php -c $phpIni tests/loan_outcome_check.php
# Apache riêng18080/CGI dùng cùng copy/ini, post32M/proxy40MiB
php -c $phpIni tests/borrow_upload_limit_check.php $apiCopy
node --test final-frontend/tests/*.test.js
npm --prefix final-frontend run build
```

Browser: Vue5173/cùng host127.0.0.1; `NO1_PLAYWRIGHT_MODULE` trỏ module Playwright ngoài app, `NO1_CHROME_PATH` trỏ Chrome. Không thêm dependency/lockfile.

```powershell
$tag='t5-borrow-'+[guid]::NewGuid().ToString('N').Substring(0,16)
try {
  $env:NO1_BORROW_FIXTURE=(php -c $phpIni tests/borrow_popup_fixture.php $apiCopy create $tag)
  if($LASTEXITCODE){throw 'fixture failed'}
  node final-frontend/tests/borrow-popup.browser.mjs
  if($LASTEXITCODE){throw 'browser failed'}
} finally { php -c $phpIni tests/borrow_popup_fixture.php $apiCopy cleanup $tag }
```

Fixture CLI chỉ tạo device có tag/multi-device-image, không phiên giả; login bằng form thật. Cleanup đúng tag và generated image không còn reference, không xóa seed hoặc reset AUTO_INCREMENT. Suite BB [loan.browser.mjs](<../../final-frontend/tests/loan.browser.mjs>) vẫn kiểm route đơn/1ảnh, dùng device23/seed DB riêng và yêu cầu caller dọn transaction fixture có chữ ký (không chạy DB demo).

## 4. Ma trận expected / actual — lần chạy mới C02

| Kiểm tra / nguồn | Expected | Actual |
|---|---|---|
| [Loan HTTP/PDO](<../../tests/loan_check.php>) | Auth/CSRF/input/time/currentmax/exact/+1s/room/status;1/5file, jpg/jpeg/png,0/6/GIF/MIME/quá5MiB;5×5MiB; lỗi ảnh cuối/DB ảnh3; ownership/History/dashboard; hai User/hai worker cùng5ảnh chỉ1open; return/C01/protocol B races; snapshot cleanup | **495 assertions PASS**, không cộng lần intermediate492. Query/count/photo-order/filesize có đối chiếu DB/bytes |
| [Outcome fault](<../../tests/loan_outcome_check.php>) | Rollback throw/false/ack và COMMIT boundary giữ/dọn **cả5file** an toàn | **51 PASS**, PDO injection/owned files; không giả real disconnect |
| [CGI limit](<../../tests/borrow_upload_limit_check.php>) | Actual Apache+PHP8.6CGI:32MiB+1→413 JSON; per-file>8M→422 indexed; DB/files nguyên | **6 PASS** |
| [Popup browser](<../../final-frontend/tests/borrow-popup.browser.mjs>) | Đúng dòng/in-place/options đủ ảnh/read-only user/5previews; Tab/ShiftTab; Cancel/×/backdrop/Escape không POST/focus/revoke;0/6/local errors; mobile;422 giữ5File; double click1POST; actual committed response delay khóa đóng; success applied filter/ownership/focus; byte order; own return5ảnh; unknown locks/reconcile; session loss/new User | **30 PASS**,0 browser runtime errors, tagged fixture cleanup thành công |
| [BB route browser](<../../final-frontend/tests/loan.browser.mjs>) | Direct route vẫn1ảnh, BB roundtrip/reload broken-image/mobile/errors/stale GET/committed response/logout | **28 PASS**, exact fixture transactions/files đã dọn |
| [Toàn bộ unit](<../../final-frontend/tests/loan-state.test.js>) | Hồi quy shared client/auth/forms, thêm4tests multi/order/422/unknown/read+write stale identity | **165/165 PASS** (loan21) |
| PHP lint / production build | Đúng runtime, không syntax/build error | **68 PHP PASS**, **82 modules build PASS** |
| [No16](<../../tests/user_device_search_check.php>) / [History](<../../tests/history_check.php>) / [Overview](<../../tests/admin_overview_check.php>) hồi quy riêng | Đọc/quyền/privacy/count không hỏng; DB/API copy đúng guard và source mới | **1248 No16 +135 History +206 Overview PASS mới**. Overview có số assertion biến thiên theo số seed đang quá hạn tại lúc chạy;202 smoke exact-main trước branch là lượt khác, không cộng |

Ảnh kết quả (dữ liệu giả, native input theo locale Chrome): [Desktop](<assets/t5-c02/desktop.png>) · [Mobile](<assets/t5-c02/mobile.png>). Dialog scroll nội bộ để tới ảnh và nút cuối, nền inert; không dùng ảnh này làm bằng chứng upload5×5MiB (nguồn là HTTP suite).

### Giới hạn và các lượt lỗi đã xử lý minh bạch

- cURL tự Expect:100-continue + timeout15s không phù hợp25MiB trên Windows built-in: đổi **harness** `Expect:`/timeout60s, không đổi app. Race request đầu dùng25MiB khiến6s barrier chưa nhìn đủ worker: tách payload race5ảnh nhỏ,25MiB vẫn kiểm riêng; rerun PASS. Không gọi lượt fail317/457assertions là pass.
- Browser harness từng dùng datetime-local giây0 không được Playwright fill, đổi về phút; đọc body response khi native fetch đang cố ý hold gây deadlock test, chuyển release trước body. Một lượt HMR khi sửa source được dừng/dọn tag/rerun source frozen. Không giảm assertion UI/DB hoặc sửa app theo kết quả giả.
- Browser422/network/response-delay là injection **có nhãn**; actual saved bytes/real borrow-return/session/logout và backend fault rollback/races dùng PHP/DB thật. PDO outcome là injected acknowledgements, không bằng chứng process crash/DB network disconnect thực.
- DB+filesystem không atomic qua crash/disconnect. Unknown giữ files/log để đối soát; lỗi dọn pending cần vận hành, không hứa xóa chắc chắn. Chưa test Oracle MySQL/máy A-B mới/load lớn/SMTP live/CSV; không auto-merge/close/#66gate.

## 5. Checklist triển khai và kiểm thử (issue65)

- [x] Popup No16 tại chỗ, dùng chung service/state/auth/CSRF/khóa, giữ route BB.
- [x] Đúng device/session user chỉ đọc, room/time/currentmax/duration giây, không start≥now.
- [x]1–5ảnh≤5MiB, kiểm mọi file, phase1/sort_order, rollback/unknown giữ an toàn.
- [x] Success notice/đóng/applied filters/page/ownership; known error giữ File; Cancel/×/backdrop không ghi; busy/unknown không close/retry.
- [x] Keyboard/focus/mobile/revoke/stale response/logout/đổiUser; read-side đủ ảnh có quyền, privacy giữ.
- [x]25MiB/trần SAPI/413JSON thật; History ảnh đầu/count không nhân; phối hợp B/CSV chưa làm ghi rõ.
- [x] Docs/contract/handoff và tương thích BB được cập nhật; không tick Completed do push/CI.
- [x] Popup/error/File/mobile/focus/late/doubleclick/session bằng browser/unit mới.
- [x]1/5/0/6/MIME/GIF/size/ảnhthứk/DB/unknown/413 bằng HTTP+PDO+CGI.
- [x] Hai User/haiworker1open/current max/room/status/routeBB/No16/History/dashboard có kiểm theo ma trận.
- [x] Runtime/lint/build/DB/API/files/session riêng và cleanup; không secret/runtime/log/dump committed.

## 6. Acceptance hiện hành (đã chốt30/12, chi tiết mục10)

- [x] Có ma trận expected/actual, source/lệnh/giới hạn/UI ảnh; chỉ scope C02 (batch ngoài phạm vi).
- [x] A đã [review COMMENTED ngày30/12](https://github.com/Nanromii/team_16_no_1/pull/71#pullrequestreview-6558230051); cả hai yêu cầu và góp ý nhỏ đã xử lý ở mục9. Không gọi đó là APPROVED hoặc review mới trên HEAD sửa.
- Chưa có phản hồi B mới trên PR71/issue65; History tương thích bằng kiểm thử riêng, không tự review thay B. Đây là ghi chú bàn giao, không checkbox review A bắt buộc còn thiếu.
- [x] [PR71](https://github.com/Nanromii/team_16_no_1/pull/71) liên kết #65; required CI **final HEADdb26511** [SUCCESS2/2](https://github.com/Nanromii/team_16_no_1/actions/runs/52728234245), không lấy CI b284728/0368306 cũ thay thế. CI main8680a90 cũng SUCCESS2/2.
- [x] PR71 merged main8680a90, smoke exact-main25unit+59outcome PASS, #65 Closed/completed; **C02 Completed** theo mục10. Không suy nghiệm thu toàn T5 hoặc B review.

Source SHA và PR/CI sau chia commit/push được ghi bằng bằng chứng thực bên dưới; chưa có SHA không dùng placeholder như kết quả đã commit.

## 7. Source đã chia commit và rà soát tài liệu

- Backend: **9a3d3f36f2468821482a561c9971c6a41417e207** — `feat(borrow): support ordered multi-image loans with safe rollback`.
- Vue: **9261b5b46c406bc940a73834a0e0fca37c80a6db** — `feat(borrow): open accessible multi-image popup from device search`.
- Tests và ảnh: **20a24137f29b5db55565c4d33f461c92bc0490e2** — `test(borrow): cover popup lifecycle multi-image races and CGI limits`.
- Lượt495HTTP/51outcome/6CGI/30popup/28BB/165unit/68lint/82modules ở mục4 kiểm executable source này; commit test/docs tiếp theo không đổi feature. Test-source guard/fixture source hashes được kiểm trước ghi.
- Đọc rà toàn bộ40Markdown dự án (root, DB/fixtures, integration guides, scaffold/foundation, T2/T4/T5, requirements/phân công) và HTML mẫu. Cập nhật35docs hiện có +checkpoint C02 mới: trạng thái C01 đã merge/Closed, C02 đang branch; nội dung cụ thể ở contract/client/auth/upload/setup/DB/shell/No16/C03/History/handoff/PROGRESS. Requirements/HTML/phân công, mail và fixtures giữ nguyên vì không đổi yêu cầu/SMTP/bộảnh. Không viết lại checkbox/test lịch sử thành T5 mới.
- Validator local: **40Markdown,1048targets,76lineanchors,5headinganchors C02,0failure** sau nội dung tích hợp; lượt1040/4 là intermediate, không cộng. Không xác minh external links hoặc toàn bộ heading lịch sử. `git diff --check` PASS; không runtime/config/log/dump/secret/lockfile/schema/helper/CI thay đổi.

## 8. PR và CI trước bàn giao (snapshot28/12, trạng thái mới ở mục9)

Đã push4commit riêng backend/Vue/test/docs, tạo [PR71](https://github.com/Nanromii/team_16_no_1/pull/71) vào main, `Closes #65`; reviewer **tuan-hoang-le** đã được request. HEAD **b2847283e75b8e0bafdd750520320090ccf20752** và origin branch khớp, Git sạch; [CI52266132151](https://github.com/Nanromii/team_16_no_1/actions/runs/52266132151) **PHP lint +Frontend build SUCCESS2/2**. Đây là CI tại SHA ghi rõ, không tự suy CI commit khác. Commit docs bàn giao kế tiếp chỉ ghi bằng chứng này; CI HEAD sau cùng xác minh trực tiếp tại PR/issue65, không tạo vòng commit chỉ để ghi SHA của chính nó. Review A/B C02 chưa xảy ra; #65 OPEN/In Progress và PR71 OPEN, không merge/close/Completed hoặc tự mở gate #66.

## Bàn giao tiếp C03 —30/12/2026 sau chốt C02

Trạng thái #66 Ready/chưa bắt đầu ở mục10/mục1 là snapshot lúc closeout C02/PR75. Sau yêu cầu chủ repo mới, C03 đã tạo branch từ local main5251340 đã pull, triển khai/test riêng; [matrix hiện hành C03](<t5-c03-return-popup-multi-image.md>). `multipleImages = modal` nay dùng cho cả action, BB routes giữ image đơn; AppDialog/state/writer/auth/client tái sử dụng. Return phase2/order/return_images additive; type1/borrow_image/borrow_images không đổi. C02 browser30 và BB28 rerun PASS, locator submit Trả scoped dialog và BB test dùng deep link để đúng mục tiêu. Không sửa các số C02 lịch sử hoặc nhận test C02 là C03 acceptance. #66 đã có A review COMMENTED đồng ý merge và xử lý góp ý; đã Completed qua PR76/main703efc4/#66Closed, CI HEAD/main SUCCESS và smoke mới29unit+70outcome+36return-popup PASS; CSV/SH01/#69 chưa done.
