# T5-C04 — Batch email nhắc trả quá hạn

> **Đối chiếu GitHub30/12 sau PR76:** #67 đã Closed thủ công lúc17:21:45UTC+7; không có bằng chứng live mới. Các câu OPEN ở snapshot dưới là trạng thái trước thao tác đó; live inbox/Completed vẫn chưa đủ, không tự reopen/tick/gửi mail trong audit C03.

## Hiện hành sau merge 30/12/2026 — In Progress nghiệm thu, chưa Completed

| Gate / phạm vi | Trạng thái có bằng chứng |
|---|---|
| Review đúng người | A — Tuấn [COMMENTED trên `2391ed3`](https://github.com/Nanromii/team_16_no_1/pull/72#pullrequestreview-6558181367); góp ý `RELEASE_LOCK` đã sửa + regression tại `969227d`. Không phải APPROVED hoặc A review lại HEAD sửa mới. |
| CI HEAD PR cuối | `969227dbe9f182b0c07f5c01edbae1e3ba4fdb65`: **PHP lint + Frontend build SUCCESS2/2**, [run52726165712](https://github.com/Nanromii/team_16_no_1/actions/runs/52726165712). |
| Merge | [PR #72](https://github.com/Nanromii/team_16_no_1/pull/72) **MERGED 30/12/2026 16:59:51 UTC+7** vào main `0005cb62df5ec4c8c8ef8f479ef46e2892e78f28`; không bypass/force-push/auto-merge. Cây mã khớp bản PR đã test, giữ B01 từ main. |
| CI main sau merge | Exact `0005cb6`: **PHP lint + Frontend build SUCCESS2/2**, [run52726307815](https://github.com/Nanromii/team_16_no_1/actions/runs/52726307815). Không lấy CI main thay CI HEAD PR. |
| Smoke exact-main | Chạy lại trên `0005cb6`: **65/65 reminder PDO/process/TCP +15/15 CLI/HTTP PASS**; API-copy hash guard khớp source. DB thử43384 về0users/devices/transactions/types/classrooms,0trigger; instance riêng shutdown sạch. [Biên bản PR](https://github.com/Nanromii/team_16_no_1/pull/72#issuecomment-8217248825) / [issue](https://github.com/Nanromii/team_16_no_1/issues/67#issuecomment-8217249644). |
| Nghiệm thu còn mở | [#67 **Closed thủ công / chưa đủ live acceptance**](https://github.com/Nanromii/team_16_no_1/issues/67). Live inbox reminder (subject/bảng/UTF-8/rerun) chưa chạy; SMTP/recipient cần owner cho phép. Merge code/test/runbook **không** là nghiệm thu gửi nhận thật/triển khai/bật lịch hoặc Completed. |

### Checklist hậu merge hiện hành

- [x] Implementation + test tự động + runbook có trên main qua PR72; xung đột đã xử lý, giữ thay đổi B01 đã merge.
- [x] Review A có nguồn và góp ý hợp lệ đã xử lý; không ghi formal approval giả.
- [x] CI exact HEAD PR cuối và CI exact-main đều SUCCESS2/2, có run/SHA riêng.
- [x] Smoke exact-main65+15 đạt, fixture dọn sạch và dịch vụ test riêng đã dừng.
- [ ] Owner cấp quyền SMTP/recipient cho lượt live; xác minh hộp thư thật subject/bảng/UTF-8 và chạy lại0mail, lưu bằng chứng che dữ liệu nhạy cảm.
- [ ] Chốt nghiệm thu đầy đủ, đóng #67 rồi mới đánh dấu C-NC-03 Completed. Không chặn nghiệm thu BB/T5-ALL01 bằng NC còn thiếu này.

Lượt cập nhật docs/checklist hậu merge chỉ đối chiếu bằng chứng trên; **không chạy lại nghiệp vụ hoặc gửi mail live**. Số test28/12 và30/12 dưới đây giữ đúng source/ngày, không cộng dồn.

## Xử lý review 30/12/2026 — phạm vi merge kỹ thuật

- Chủ repo yêu cầu đọc review của Tuấn, sửa góp ý hợp lệ, resolve conflict và merge sau khi CI đạt. Lượt này dùng worktree riêng, checkout đúng `feat/t5-c04-overdue-reminder`, fetch/pull fast-forward trước khi merge `origin/main@db79eeb` (PR73). Giữ nguyên toàn bộ source/test B01 từ main, hợp nhất docs của hai phía; B01 tại thời điểm đồng bộ đã merged, các câu chờ merge B01 bên dưới/guide là snapshot trước merge, không phải kết quả smoke mới.
- A đã [review COMMENTED](https://github.com/Nanromii/team_16_no_1/pull/72#pullrequestreview-6558181367) trên `2391ed3`: đánh giá thay đổi shared-mail tương thích, không yêu cầu sửa contract. Tiếp thu `try/catch` quanh `RELEASE_LOCK` trong `finally` để không che `batch_requires_reconciliation` và PDO cause khi DB disconnect. Không ghi A APPROVED hoặc A đã review HEAD sửa mới.
- **Chốt phạm vi theo phương án “chốt rõ phạm vi nghiệm thu” trong review:** merge code + test tự động + runbook, **không** nghiệm thu triển khai/gửi nhận mail thật. Live inbox/UTF-8/table vẫn chưa chạy; không SMTP Internet, không bật cron/Task Scheduler. Issue #67 giữ OPEN/In Progress, bỏ closing keyword trên PR để merge kỹ thuật không tự đóng issue hoặc báo Completed. Live inbox phải có SMTP/recipient được owner cho phép và bằng chứng riêng trước nghiệm thu đầy đủ.
- Test mới thực chạy trên PHP8.6.0/Node26.14.0/MariaDB10.4.32, instance/datadir/API/ini riêng ngoài Git, loopback43384 (không3306): **65/65 reminder PDO/process/TCP**, **15/15 CLI/HTTP**, **71/71 mail**, **165/165 frontend unit**, **build82modules**, **70file PHP lint PASS**. Đây là lượt mới sau hợp nhất B01, không lấy số A02/A03 lịch sử thành rerun mới.
- Regression red→green: thêm ca `KILL CONNECTION` đúng session test ngay sau SMTP test-double accepted. Code cũ fail assertion giữ reconciliation exception; code sửa PASS cả5 assertion mới: giữ exception/cause, journal pending+marker rollback, log uncertainty, session lock tự giải phóng, connection mới không resend. Đây là DB session disconnect thật với SMTP double, không power loss/TLS/live inbox.
- Validator sau hợp nhất: **42Markdown/1127local targets/74line anchors, 0 lỗi**; whitespace diff/check PASS. Sau test: DB C04 về0 users/devices/transactions/types/classrooms, không test trigger; không sửa config nguồn hoặc bật lịch/dịch vụ dùng chung.
- CI HEAD cuối `969227d` và main `0005cb6` đã đối chiếu SUCCESS2/2 ở bảng hậu merge; yêu cầu chờ CI/merge trong snapshot cũ đã hoàn tất. Các số test ngày28/12 bên dưới vẫn là lịch sử trước review, không phải rerun30/12 hoặc nghiệm thu inbox.

## 1. Định danh, gate và trạng thái

- Issue [#67](https://github.com/Nanromii/team_16_no_1/issues/67), NC2điểm, owner C — Nanromii, reviewer A — tuan-hoang-le. Branch **`feat/t5-c04-overdue-reminder`**, không prefix codex, tạo từ `origin/main@1297af4ccdf33feebffa1cf641ff5b90ab99c8d4` với working tree sạch. Không lấy code T5-C02 chưa merge ở branch khác.
- **Hiện hành30/12/2026: đã merge kỹ thuật, In Progress nghiệm thu.** PR72/main`0005cb6` đã có code/test/runbook; A review và CI/smoke đã đạt như bảng đầu hồ sơ. #67 OPEN do live inbox chưa nghiệm thu; không gọi loopback là inbox hoặc đánh dấu Completed.
- Đã kiểm native blocked_by **#41 và#60**, cả hai đủ checklist + test có bằng chứng + PR merged main + issue Closed. #41/PR56 main02ba1db; #60/PR70 merged14:12:32 UTC+7 ngày28/12 tại1297af4, #60 Closed14:12:33. [Issue60](https://github.com/Nanromii/team_16_no_1/issues/60) ghi postmerge202HTTP/PDO+34browser PASS; đây là bằng chứng dependency lịch sử, **không phải rerun của C04**. CI HEAD6fb28f3 và main1297af4 SUCCESS.
- Thứ tự theo yêu cầu: [gỡ label blocked và ghi evidence](https://github.com/Nanromii/team_16_no_1/issues/67#issuecomment-8146234701) → fetch main → tạo branch → triển khai. Không giữ nhãn blocked cũ khi gate đã mở; không suy Ready là Completed.
- [Proposal contract tối thiểu cho A review](https://github.com/Nanromii/team_16_no_1/issues/67#issuecomment-8146328710) ghi trước triển khai: GET_LOCK, row/current recheck, durable journal, additive delivery outcome, dry-run/allowlist. Không tự nhận A đã chấp thuận.

Lịch sử source: **`1fb1700`** feature, **`70ae2f1`** tests, **`b9b5fb3`/`e0f2c2a`/`2391ed3`** docs; **`969227d`** sửa review + regression + merge main có B01; PR72 merged **`0005cb6`**. Test/CI gắn đúng SHA ở bảng đầu; không dùng CI main thay HEAD branch hoặc số test28/12 thay lượt30/12.

## 2. Wiring và ranh giới

| Thành phần | Thực hiện |
|---|---|
| [CLI](<../../final-api/batch/remind_overdue.php>) | Guard PHP_SAPI trước DB/log; default dry-run; --send có state ngoài webroot/allowlist/SMTP; exit0/1/2/3/64, log an toàn UTC+7 |
| [Model/service](<../../final-api/app/model/overdue_reminder.php>) | PDO injection, status1/open/due/cooldown24h strict, group user, GET_LOCK cùng DB, shared user+transaction locks/current recheck; marker chỉ IDs trong email, giữ business updated |
| [Mail A](<../../final-api/app/common/mail.php>) | Không viết lại helper; thêm `delivery_outcome` accepted/not_sent/rejected/unknown tương thích ok/error_code/message hiện hữu; phân biệt explicit DATA rejection và mất ACK. A02/A03 không đổi caller/behavior; hồi quy101/92 |
| [Runbook](<../overdue-reminder.md>) | Config private, cron08:00/13:00/Task Scheduler, test/live strategy, manual reconciliation, giới hạn filesystem/SMTP/DB và không exactly-once |
| [Log protection](<../../final-api/batch/log/.htaccess>) | Apache deny log; các web server khác và deny /batch cần operator cấu hình; không tự deploy |
| Tests | [PDO/process/TCP](<../../tests/overdue_reminder_check.php>), [CLI/HTTP](<../../tests/overdue_reminder_cli_check.php>); không production bypass/dependency mới |

Không migration/seed/lockfile/runtime/CI/protection/framework/outbox/queue mới. Không UI/profile/CSV/popup/NC khác. NC không chặn BB toàn nhóm; C-BB đã main là gate bắt đầu, không yêu cầu A hoàn tất No15 để làm thay công việc A.

## 3. Expected → Actual kiểm thử mới28/12

PHP **8.6.0**, Node **26.14.0**, Vue **3.5.47**, MariaDB **10.4.32**, instance/datadir/DB/API/ini/session/state mới ngoài Git, loopback **43374**, không dùng3306 hoặc SMTP Internet. C04 DB mới chỉ schema; regression DB mới riêng có schema+seed cho A02/A03. Không sửa config DB của source. Lệnh tái lập và quyền/guards ở [runbook mục6](<../overdue-reminder.md#6-kiểm-thử-và-live-inbox-acceptance>).

| Suite / expectation | Actual |
|---|---|
| PDO/process/TCP reminder | **60/60 PASS**: empty/dry,1user nhiều lượt/2user, status0/2, returned, due=N0W/future, cooldown=N0W−24h strict/+1s, seed.invalid/allowlist, HTML tiếng Việt, marker đúng IDs, toàn business row invariant |
| Overlap/race | Hai PHP process thật: worker1 giữ SMTP, worker2 GET_LOCK exit3; return/status/due/recent-marker đổi trong lúc worker đợi user lock → recheck không gửi; lock wait quan sát qua connection riêng đồng hồ thực |
| SMTP TCP loopback | DATA250 + QUIT close/reject/timeout vẫn1mail+marker; DATA550 không marker; EOF/timeout DATA ACK giữ journal+không retry. Mỗi ca DATA chỉ1lần; không inbox/TLS Internet |
| Marker/outcome | SQL trigger **chỉ trên DB thử**, gây lỗi marker sau accepted → fatal+pending/no resend. COMMIT trước/sau và rollback ACK loss inject quanh PDO thật → journal giữ cả khi marker đã commit. Persisted pending mô phỏng crash, không physical crash/power-loss |
| Actual CLI/HTTP | **15/15 PASS**: --help/default/argument64/safety config1/state under webroot/invalid allowlist; --send tới loopback + rerun0mail; HTTP GET/POST404, không DB/log work |
| Shared mail helper | **71/71 PASS** mới, gồm socket validation, DATA250/QUIT, không tự retry/secret; không tái gán receipt inbox T4 |
| A02 / A03 hồi quy mail callers | **101/101 +92/92 PASS** mới trên DB seed/API copy riêng, có HTTP/CGI413/Unicode32/concurrency2PDO; không SMTP Internet |
| Frontend | **161/161 Node unit PASS**, build **82modules PASS**, không đổi Vue code/dependency. Không tuyên bố browser UI mới cho batch không UI |
| PHP lint / docs | **70files PASS** PHP8.6; validator **41Markdown/1071local targets/74line anchors,0missing** trước link PR cuối. Whitespace `git -c core.whitespace=cr-at-eol diff --check` PASS; giữ CRLF byte convention của mail helper theo .gitattributes, không normalize toàn file. Không kiểm link ngoài/toàn heading anchors |

Hai lượt phát triển concurrency harness ban đầu fail do query `INNODB_LOCK_WAITS` dùng connection có clock đóng băng trong transaction; chuyển observer riêng/time DEFAULT rồi chạy đầy đủ PASS, không bỏ assertion. Lượt A02 đầu trên DB schema-only thiếu seed-type bị dừng; cấp DB regression mới có seed rồi101/92PASS, không sửa production code để né test. Lệnh npm test không tồn tại; dùng Node test runner gốc theo repo. Các lượt fail không tính PASS và không cộng dồn số intermediate46thành60.

Fixture cleanup trong finally: C04 về0loans/devices/users/rooms/types và không trigger test; regression về seed, file tạm thuộc test dọn đúng chủ sở hữu, không reset AUTO_INCREMENT. Không commit logs/dump/private config/runtime/state/secret. Test services riêng được dừng cuối tác vụ.

## 4. Checklist bám issue

### Triển khai (#67 mục11)

- [x] CLI-only đúng file, query UTC+7/status1/open/due/cooldown từ marker sẵn; không schema trùng.
- [x] Group theo user, email đủ fields/subject/text+escaped HTML, dùng helper A, seed.invalid bị chặn.
- [x] Marker chỉ cho các lượt trong email, known mail fail không marker, tiếp tục người khác; business data/updated giữ nguyên.
- [x] GET_LOCK overlap + fresh recheck; DATA250 không resend vì QUIT; unknown ACK/DB marker/journal giữ đối soát, không exactly-once/retry mù.
- [x] Log tổng sent/ERROR/IDs/outcome, fatal exit/lý do; runbook cron/Task Scheduler/config/test/rerun/giới hạn và không bật lịch.
- [x] Docs/checklist liên quan được đồng bộ, giữ lịch sử T2/T4, không mở rộng feature.

### Kiểm thử (#67 mục12)

- [x] PDO/process/TCP và CLI/HTTP guard, group/rerun/cooldown/fail/continue/overlap/returned/status/seed/secret, expected/actual/lệnh có nguồn.
- [ ] **Live inbox reminder tới recipient được phép**, UTF-8/table, rerun không gửi lại: chưa có recipient/SMTP authorization cho lượt này. Không gửi thật hoặc tự lấy credentials từ môi trường cũ.
- [x] Hồi quy28/12 mail71/A02101/A0392/frontend161/build82; lượt30/12 HEAD969227d mail71/frontend165/build82/PHP70lint. Không rerun A02/A03 ngày30/12; reminder65 chứng minh business invariant/UTC+7/boundaries/marker không đổi History/dashboard data.
- [x] Injected/loopback/realPDO tách rõ;30/12 đã có **DB session disconnect thật bằng KILL CONNECTION** (SMTP double), giữ cause/journal/no-resend. Physical crash/power loss/TLS live/Oracle MySQL và network partition chưa chứng minh.

### Acceptance / bàn giao

- [x] Implementation/test/runbook/checklist có nguồn và scope NC đúng; phần live còn thiếu được nêu, không tick giả.
- [x] A đã review COMMENTED trên `2391ed3` ngày30/12 (link và phạm vi tiếp thu ở đầu hồ sơ); không phải APPROVED hoặc review HEAD sửa mới.
- [x] CI **HEAD PR cuối969227d** SUCCESS2/2 ([run52726165712](https://github.com/Nanromii/team_16_no_1/actions/runs/52726165712)); CI **main0005cb6** SUCCESS2/2 ([run52726307815](https://github.com/Nanromii/team_16_no_1/actions/runs/52726307815)). CI e0f2c2a/run52274448971 là lịch sử28/12, không thay chứng cứ HEAD cuối.
- [x] PR72 merged main0005cb6 và smoke exact-main65reminder+15CLI/HTTP PASS; nguồn ở đầu hồ sơ.
- [ ] Live inbox/nghiệm thu đầy đủ → #67 Closed → mới Completed. Không chốt toàn T5 từ merge kỹ thuật.

## 5. Audit docs toàn dự án

Đọc/rà **39Markdown tracked baseline cùng HTML No1**: README/PROGRESS, DB/fixtures, các guide contract/client/auth/shell/setup/mail/upload/handoff, scaffold/foundation, mọi checkpoint T2/T4/T5 và requirements/phân công. Thêm runbook/checkpoint này; không sửa nguồn yêu cầu/phân công/HTML hoặc fixtures không liên quan. Các bản `cuoi ky` được ignore là tài liệu giảng viên gốc/đề khác, không thay yêu cầu No1 chuẩn trong docs.

Các banner “C01 chờ merge/toàn NC chưa triển khai” trên main đã lỗi thời: đồng bộ trạng thái dependency theo GitHub #60/PR70, và dẫn C04 In Progress riêng; giữ số test/date/SHA/checkbox lịch sử không thành rerun mới. Bổ sung contract CLI/mail outcome/DB locks, setup vận hành, auth distinction CLI-vs-web, History/Loan/overview invariants, checklist C-NC-03 và các gate chưa đạt. Không đánh dấu T5-ALL/No15/NC khác done. Link/line-anchor/whitespace validator chạy lại trước commit docs.

### Đồng bộ docs/checklist hậu merge30/12

- Rà và cập nhật38Markdown liên quan C04: README/PROGRESS/DB, contract/client/auth/shell/setup/upload/mail/handoff/runbook, checkpoint C04 và ghi chú dẫn nguồn trong các hồ sơ T2/T4/C01. Không sửa yêu cầu/phân công gốc, source/tests/schema/lockfile/CI hoặc tự chạy lại nghiệp vụ/live.
- Checklist GitHub #67 đã tách và tick review/CI/merge/smoke có bằng chứng; live inbox và Closed/Completed vẫn để trống, issue OPEN. #69 chỉ bổ sung bàn giao NC C04 và phần thiếu, giữ nguyên body/checklist/gate BB và công việc khác.
- Trong lúc cập nhật, PR71 được merge main8680a90. Đã rebase nhánh docs lên main này, xử lý conflict giữ nguyên source/tests/checkpoint và phần bàn giao C02; không nhận số test C04 tại0005cb6 là smoke mới8680a90.
- Validator hậu rebase: **43Markdown/1180local targets/75line anchors,0lỗi**; whitespace PASS. Kiểm riêng38file đều docs-only,24hồ sơ lịch sử giữ nguyên nội dung ngoài ghi chú C04; PR71 source/tests/checkpoint/bàn giao C02 không đổi. Không dùng kiểm link local thay xác minh mọi heading/link ngoài hoặc CI PR docs.

## Phối hợp C03 —30/12/2026

[C03](<t5-c03-return-popup-multi-image.md>) mở rộng ảnh phase2/popup, giữ return device→shared User→conditional UPDATE và returned_date server, không đổi reminded_at/business created/lock order. Batch vẫn current-recheck own transaction returned_date NULL, nên lượt trả xong không được nhắc ở lượt đọc sau. C03 không gửi SMTP/bật lịch hoặc hoàn thành live inbox C04; không nhận rerun reminder65 từ các suite HTTP/browser C03. #67 giữ Open/In Progress nghiệm thu theo đầu tài liệu.
