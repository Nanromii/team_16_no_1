# Hồ sơ kiểm chứng T5-A02 — NC Batch xóa user chưa kích hoạt quá 1 ngày

- **Issue:** [T5-A02 #61](https://github.com/Nanromii/team_16_no_1/issues/61), NC1 điểm khối lượng, không gate ngược BB.
- **PR:** [#84](https://github.com/Nanromii/team_16_no_1/pull/84), `feat/t5-a02-inactive-user-cleanup` → `main`; baseline main `ad473d7`, commit triển khai A `16c5d1959a1e9fb4a97df07b2d6b1d5e247bffee`.
- **Owner/reviewer:** A `@tuan-hoang-le` / B `@Snowyn-856`; review kỹ thuật điều phối theo yêu cầu chủ repo **không thay B/APPROVED**.
- **Trạng thái:** **In Progress**. PR đã mở `Closes #61`; [CI baseline53313595379](https://github.com/Nanromii/team_16_no_1/actions/runs/53313595379) SUCCESS2/2 trên `16c5d19`. Không còn “chờ mở PR”. [CI53318246513](https://github.com/Nanromii/team_16_no_1/actions/runs/53318246513) của HEAD sửa `81ec08d` đã SUCCESS2/2. Nếu thêm docs commit sau đó, CI mới phải kiểm riêng trên PR; review B, merge/main smoke/#61 Closed vẫn là gate riêng chưa hoàn tất.

## 1. Yêu cầu → implementation → kiểm chứng

| Phạm vi issue11–12 | Implementation | Expected / actual |
|---|---|---|
| CLI-only, status0>24h UTC+7 | [CLI](<../../final-api/batch/delete_inactive_users.php>), [model](<../../final-api/app/model/inactive_user_cleanup.php>) | HTTP GET/POST404 trước DB/log; 25h xóa, đúng24h/<24h/status1/2 giữ, chạy lặp0. Clock SQL cố định cho biên; CLI process thật cho log/exit. |
| Activation/reregister, current read/FK | READ COMMITTED, database-scoped GET_LOCK, ordered FOR UPDATE, DELETE lặp status/tuổi, giữ FK | Worker cleanup thật chờ khóa activation/reregister rồi current-recheck; chiều cleanup trước thì activation400/reregister tạo mới sau chờ khóa. **Cả4race có barrier quan sát INNODB_LOCK_WAITS**, không sleep giả. Mailer reregister double có nhãn, không SMTP live. FK1451 rollback cả lượt; overlap không ghi DB. |
| Avatar sau known commit, seed/shared | Generated32hex allowlist, refcheck users+classrooms, unlink sau commit | Giữ seed/shared; unlink failure vẫn committed và tiếp tục tệp khác, pending trong success log. Refcheck lỗi sau commit giữ ảnh chưa xác minh, `post_commit_cleanup_failed outcome=committed deleted_count=N`, exit1. |
| Rollback/unknown/postcommit log | Explicit exception outcome/count, log preflight | COMMIT false khi transaction còn active → rolled_back/giữ row+ảnh; commit-thật-rồi-throw → unknown/giữ ảnh, không rollback giả. Log không open được → exit1 trước DELETE; log lỗi sau commit thật → STDERR/error_log committed/count đúng, không aborted giả. Fault injection ghi rõ, không physical crash/lost ACK. |
| Nhật ký/exit/HTTP | UTC+7 fixed log, LOCK_EX, sanitized reason codes | Success `Y-m-d H:i:s  deleted N users`, kể cả0; ERROR/exit1, help0/invalid64; không email/password/token/DB secret. HTTP không đổi record/avatar/log. |
| Test isolation và tương thích | [Suite](<../../tests/inactive_user_cleanup_check.php>), [harness](<../../tests/inactive_user_cleanup_run.ps1>) | Chỉ DB final_course_t5_a02_test khác3306, API-copy ngoài repo, source identity, DB copy/DSN trùng database/hostname/port/datadir **trước writer**. Negative mismatch/name guard giữ nguyên seed checksums. Seed user timestamps/files được phục hồi; T4-A03 chạy riêng cùng instance mới. |
| Docs/lịch chạy | [Runbook](<../inactive-user-cleanup.md>) | CLI, cron0 mỗi giờ, Windows Task Scheduler, quyền/log/reconcile. **Không tự bật lịch**, không cấu hình scheduler trong Git. Không UI/mobile cho CLI batch. |

## 2. Review tách riêng và cách sửa

[Review COMMENTED6590713333](https://github.com/Nanromii/team_16_no_1/pull/84#pullrequestreview-6590713333) trên `16c5d19`, không nhận review B:

1. **Code/P1:** catch refcheck sau COMMIT và log failure bảo toàn `committed/deleted_count`; preflight log trước writer. Thêm confirmed rollback và postcommit fault regressions.
2. **Test safety/P1:** đối chiếu PDO từ db() API-copy với DSN trước park fixture/CLI. Allowlist DB/port/API path/source; negative mismatch/name guards không mutation. Harness tạo datadir/DB mới fail-if-exists, không DROP/import đè.
3. **Concurrency/P2:** thay activation/reregister tuần tự bằng subprocess chờ row-lock thật; thêm chiều cleanup giữ khóa trước. Deadline/reap worker/finally cleanup, quyền PROCESS chỉ instance thử.
4. **Docs/checklist/P2:** cập nhật README/PROGRESS/A-NC-01, setup/DB/handoff/contracts/auth/upload/client/shell, report/contributions, matrixALL01/kế hoạchALL02 và checkpoint. Tách mục kỹ thuật khỏi review/CI/merge/smoke/Closed, giữ snapshot/spec lịch sử.

5. **MySQL compatibility/P1:** [comment bổ sung](https://github.com/Nanromii/team_16_no_1/pull/84#discussion_r5123031037) phát hiện tên advisory lock cũ66 ký tự (>64 MySQL, MariaDB cho phép). Rút digest còn32hex, tổng58, deterministic/database-scoped; thêm assertion58/≤64. Đây là sửa tương thích có static regression, không nhận đã chạy Oracle MySQL.

Sửa test phụ trong review: FK fixture tạo user xóa được **trước** user có lịch sử để chứng minh rollback phục hồi DELETE đã xảy ra; phục hồi seed `updated` cùng `created`; hồi quy [A03](<../../tests/register_activate_check.php>) nạp helpers/controller/avatar từ API-copy ngoài repo thay đường dẫn source để không tạo/xóa test uploads ở working API.

## 3. Tái lập an toàn

Chọn runtime/binaries đã có ngoài repo; không thay PATH toàn máy/XAMPP hoặc sửa db.php starter. Chạy từ gốc repo:

```powershell
./tests/inactive_user_cleanup_run.ps1 `
  -Php '<php8.6-directory>/php.exe' `
  -MariaDbBin '<mariadb10.4-directory>/bin' `
  -DatabasePort 43385 `
  -OutputRoot '<thu-muc-moi-ngoai-repo>'

$env:PATH = '<node26.14-directory>;' + $env:PATH
node --test final-frontend/tests/*.test.js
npm --prefix final-frontend run build
node tests/docs_check.mjs
git diff --check
```

Harness từ chối output/cổng đã dùng/3306; tạo instance loopback và database **mới** cùng seed fixture105ảnh, private API/config/avatar/log/session, không copy working uploads/live SMTP. Schema/seed không đổi. Export API source tracked rồi kiểm SHA-256 toàn API trừ private db.php sau suite; test có guard riêng cho model/entry/RegistrationModel/API helper trước writer. Hai negative tests kiểm checksum users ở DB đúng và DB mismatch; không lấy guard fail làm feature PASS. Hai suite writer chạy tuần tự; mỗi worker có deadline/observed lock wait, process reaped trong finally. Harness shutdown **chỉ PID/instance do nó tạo**, giữ evidence private ở output để xem, không commit raw logs/ini/credentials/datadir.

Suite phục hồi created **và updated** của seed pending đã park, dọn fixture IDs/tệp riêng; harness kiểm users checksums và105fixture filename/hash. Không gọi test cleanup là DROP toàn DB; datadir private đã shutdown được giữ làm evidence, không tái dùng cho lượt sau. Thư mục output chỉ được xóa thủ công sau đối chiếu đúng marker/đường dẫn sở hữu.

## 4. Kết quả và nguồn

### Baseline tác giả (lịch sử, không thay lượt review)

Ngày02/01 trên `16c5d19`:34batch/92A03/223unit/build88, PHP final-api46file và test, docs54file/1485targets/155fragments/0errors theo PR gốc. Hai ca activation/reregister cũ chạy tuần tự trên2PDO, **không phải concurrency thật**. CI53313595379 SUCCESS2/2 đúng baseline, không chứng nhận final HEAD sửa mới.

### Lượt review mới — 02/01/2027 UTC+7

Source baseline `16c5d19` + diff PR84 review đã chốt thành commit code/test **`0795bc0918cb34ff1ee7adcb7f44bcc2e30daa61`**; manifest run5 ghi baseline trước commit và source-sha256 private đối chiếu đúng các tệp code/test của commit này. Docs commit riêng sau đó không thay source chạy test.

| Nhóm | Expected | Actual mới |
|---|---|---|
| Harness negative guards | Mismatch API/DSN + DBname làm việc bị từ chối trước writer, seed checksums nguyên | PASS trên instance mới43385; không log batch do guard fail |
| Batch CLI/PDO/process/HTTP | Biên/races4/overlap/FK/shared/rollback/unknown/postcommit errors/log/exit/HTTP/cleanup | **41/41 PASS** run5 fresh43385, đủ4 observed-lock-wait races; negative guards2/2 riêng, seed checksums/105fixture hashes/source hashes PASS, private DB shutdown |
| Register/activate T4 | Suite đủ, không SMTP Internet | **92/92 PASS** run5; helpers/controller/avatar từ API-copy, users checksums +105fixture hashes nguyên sau suite |
| PHP lint | Mọi PHP tracked,0error | **83/83file PASS** PHP8.6.0 lượt cuối sau sửa suite; PowerShell harness parse PASS |
| Frontend | Unit không fail/skip, build thành công trên Node26.14.0/Vue3.5.47 | **223/223 PASS**,0skip, Vite8.4.1 **88modules PASS** |
| Markdown/diff | Không link local/fragment/range lỗi, whitespace sạch | **54 Markdown /1506 local targets/155fragments/0errors**, `git diff --check` PASS; chỉ kiểm links local, không URL ngoài |
| GitHub HEAD sửa | PHP lint/Frontend build2/2 | **81ec08d SUCCESS2/2 run53318246513**; docs follow-up sau đó cần CI riêng, kết quả chốt báo trên PR đúng SHA |

Lượt harness run1 dừng do câu SQL trong **harness mới** thiếu dấu quote identifier (MariaDB1064), đã sửa tạo DB allowlist cố định không cần quote; instance finally shutdown. Không gọi app lỗi hoặc fullPASS; run2 tạo datadir mới và hai suite PASS. Run3 thêm fingerprint/fixture guards: hai suite PASS nhưng harness file-hash guard phát hiện thư mục device chưa được tạo trước Copy-Item, khiến đích là file thay vì thư mục. Sửa mkdir cho cả3nhóm, không bypass hash guard; run4 fresh **40batch +92A03 PASS**, seed users checksums/105fixture hashes/source identity PASS, instance shutdown. Run5 fresh chốt thêm MySQL lock-length assertion và FK rollback có DELETE trước lỗi; kết quả final dưới đây. Mọi lượt giữ diagnostics private, không reuse datadir.

## 5. Checklist riêng #61

- [x] CLI-only/HTTP404, UTC+7/status0 strict>24h, DELETE lặp điều kiện, FK không bypass.
- [x] Transaction/current-read/overlap lock; test race thật activation/reregister hai thứ tự có observed lock wait.
- [x] Known COMMIT mới dọn generated avatar, refcheck users+classrooms; rollback/unknown/refcheck/log failure outcome đúng.
- [x] Log/exit0/1/64/help, no-secret, startup log preflight và postcommit disk-fault regression.
- [x] CLI/cron0mỗi giờ/Windows runbook; không tự bật task/lịch, không log/config/runtime trong Git.
- [x] Docs/checklist hiện hành đồng bộ PR84; T2/T4/requirements/spec/CI/lockfile/schema/seed không đổi.
- [x] Isolated DB/API/files, negative guards, PHP/runtime/frontend và hồi quy T4-A03 có nguồn, phân biệt real/injected/historical.
- [x] PR84 có `Closes #61`; review điều phối chia4comment +1comment MySQL và sửa tương ứng, **không thay B review A**.
- [ ] Reviewer B thực sự phản hồi/xử lý; không tự nhận APPROVED.
- [x] Required CI HEAD sửa `81ec08d` SUCCESS2/2 [run53318246513](https://github.com/Nanromii/team_16_no_1/actions/runs/53318246513); CI baseline xanh riêng. Docs follow-up không mượn CI này: kiểm final SHA và chốt trên PR trước bàn giao.
- [ ] Merge main theo quy trình → smoke exact merged-main/CI main → #61 Closed rồi mới Completed.

## 6. Giới hạn và bàn giao

MariaDB10.4.32, chưa Oracle MySQL/physical crash/network-lost ACK/máy A-B mới. Injection refcheck/COMMIT/log có nhãn, không là lỗi vật lý. READ COMMITTED/ordered locks không bảo đảm không bao giờ deadlock; lỗi lock/FK rollback và fail an toàn, không đổi constraint để né. SQL refcheck rồi unlink không atomic với writer SQL ngoài ứng dụng gán lại basename; endpoint hiện hành tạo basename mới, không nhận basename tùy ý. Giữ log private, Apache deny cần AllowOverride/cấu hình server phù hợp; built-in không đọc .htaccess.

Không bật OS/DSH scheduler, không gửi SMTP Internet, không merge/close thay user trong lượt review. #69 chỉ kiểm kê NC này theo evidence mới, không rewrite số suite ALL01 lịch sử; #81 chưa đủ gate trước merge/smoke/Closed các dependency và live inbox#67. [Runbook đối soát](<../inactive-user-cleanup.md>) là nguồn thao tác khi committed/unknown/pending.
