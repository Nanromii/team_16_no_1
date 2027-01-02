# T5-B03 — NC No11: Export CSV toàn bộ lịch sử

> **Hiện trạng02/01/2027:** PR80 merged main `99ed16d`, #64 Closed. Hồ sơ audit trước merge bên dưới giữ đúng ngày/SHA; không còn PR OPEN. Hồi quy mới trên source tích hợp và giới hạn nghiệm thu theo [T5-ALL01](<t5-final-acceptance.md>). Không tự nhận review độc lập hoặc smoke tại merge SHA cũ từ lượt test mới.

## 1. Trạng thái và nguồn

**In Progress, chưa Completed — 02/01/2027 UTC+7.** [Issue #64](https://github.com/Nanromii/team_16_no_1/issues/64), owner B `Snowyn-856`, reviewer C `Nanromii`; [PR #80 OPEN](https://github.com/Nanromii/team_16_no_1/pull/80), đúng branch `feat/t5-b03-history-csv`, base main `1dfcb7ff07b283c755f01be688e27a22180f41ba`. Không merge/đóng issue hoặc nghiệm thu ALL01 thay yêu cầu audit+push.

- Bản gốc PR: `dd7d1e9482f3c9e9131cce2867c06d620c427702`; [CI53178799062](https://github.com/Nanromii/team_16_no_1/actions/runs/53178799062) PHP lint/Frontend build SUCCESS. PR body ban đầu trống, chưa link Closes; issue vẫn ghi Ready/chưa triển khai. CI cũ không chứng nhận HEAD sửa mới.
- Source audit/test mới: **`6563f9730ba4e54920f78540dd04c85d05dedcd4`**, commit `fix(history): align CSV exports with specification and session lifecycle`. Docs tiếp theo không đổi code/test. Runtime thực PHP **8.6.0**, Node **26.14.0**, Vue **3.5.47**, Vite **8.4.1**, MariaDB **10.4.32**; không cài/thay runtime toàn máy/lockfile/CI.
- Tiên quyết #41/T4 và BB B đã merge/Closed có hồ sơ trước khi B03; NC không thay BB hoặc chặn nghiệm thu BB/#69.

## 2. Đối chiếu yêu cầu và bổ sung

Nguồn ưu tiên: [phân công No11 NC](<../requirements/assigne_list.md#L48-L92>) → [đặc tả No11 §2.1](<../requirements/No1_muon_tra_thiet_bi.md#L1069-L1082>) → [contract CSV](<../api-contract.md#19-t5-b03-64--nc-no11-csv-pr80-merged>), issue64 §7/11–13.

| Thiếu trong PR gốc | Xử lý trong audit |
|---|---|
| Export dùng applied, trái câu “bộ lọc đang nhập” của đặc tả; test chỉ helper URL không phải nút tải | Export snapshot **draft tại lúc bấm**, không tự Search/thay page/total/storage; paging/reload vẫn applied. Xóa helper URL không dùng, test đường tải thật/state |
| Vue không đọc Content-Disposition qua CORS nên fallback tên không timestamp | Chỉ endpoint CSV expose header; client bắt buộc attachment filename đúng mẫu, không fallback tệp sai |
| Export403 chỉ hiện lỗi, giữ dữ liệu Admin; late response vẫn tải sau rời phiên/route | Dùng cùng đường clear rows/count/invalidate pending GET + retry-session; identity/logout/dispose chặn save; busy single-flight |
| Generator nhưng PDO vẫn buffer cả result | PDO unbuffered, execute trước headers, cursor/option phục hồi; đóng write-lock phiên sau guard để không chặn logout |
| Tên4 cột rút gọn không đúng nguyên văn spec; revoke URL ngay sau click | 13 header đúng spec, revoke trễ và cleanup khi click lỗi; giữ fputcsv/UTF-8/BOM/injection |
| Docs stale/PR body trống/issue Ready | Đồng bộ guides/checklist có bằng chứng và PR liên kết issue; không giả review APPROVED hoặc merge/main smoke |

### Hợp đồng tóm tắt

- `GET /app/controller/history_csv.php`, Admin hoạt động; guest/User/admin vô hiệu/logout403 JSON. Query chỉ `device_q,borrower_q,overdue`; cùng validation/SQL/sort History, không `page,per_page,id`. Field sai/thừa422, method405; SQL failure trước output500 JSON không attachment.
- Tất cả row khớp `ORDER BY t.id DESC`, STT1..N, không limit10/20/nhân row bởi ảnh;0row vẫn header. 13 cột đúng spec, UTC+7 `Y-m-d H:i`, chưa trả/note trả trống, count phase đúng.
- CSV attachment tên `borrow_history_YYYYmmdd_His.csv`, UTF-8 BOM, no-store/nosniff. `fputcsv` comma/double-quote/escape rỗng; text `=+-@` sau Unicode whitespace/control/BOM được thêm apostrophe, giữ tiếng Việt/CRLF/quote.
- Client include cookie/không GET CSRF/retry hoặc điều hướng trực tiếp. CSV metadata sai/HTML/JSON/network body ngắt không tạo download;403 xóa protected rows, lỗi khác giữ list và cho retry chủ động. Export dùng draft, không thay applied list và dashboard route.

## 3. Matrix expected / actual — lượt mới02/01

| Ca / bằng chứng | Expected | Actual |
|---|---|---|
| [CSV HTTP/PDO](<../../tests/history_csv_check.php>) | >20/all/device name+code/borrower/combined/overdue0+1/literal wildcards, DESC/STT/count khớp SQL/list,0row | **77/77 PASS**, 25transaction fixture +21seed, all rows/order khớp SQL; count ảnh3/2 và1/0, không nhân dòng |
| CSV serialization/security | BOM/13header/timestamp filename/ngày chính xác UTC+7; chưa trả trống; comma/quote/CRLF/Vietnamese roundtrip; =+-@ sau tab/CRLF/NBSP/NUL/BOM/Unicode separator | **PASS trong77**; date so sánh DATE_FORMAT DB, fgetcsv escape rỗng parse đúng một cell multiline. Tất cả user-controlled text đi csvSafe; không lấy test reflection làm Excel thật |
| Auth/error HTTP | Guest/User/admin disabled/logout403, POST405, query arrays/overlong/unknown/page/per_page/id422; SQL fault500 không BOM/attachment | **PASS trong77**; DDL rename bảng ảnh trên disposable DB tạo SQL failure **trước stream**, restore trong finally; không gọi là physical disconnect |
| Backend regression No11 | Không đổi list/detail/filters/per-page/first-image/overdue/role/errors | [History suite](<../../tests/history_check.php>) **135/135 PASS** mới, chạy sau CSV cleanup, không lấy số lịch sử thay rerun |
| Unit frontend đầy đủ | Draft snapshot vs applied paging; double-click;403 clears + late list; identity/dispose/late download; retry; metadata/HTML/JSON/body/network; delayed URL cleanup | **220/220 PASS**, không skip; [state tests](<../../final-frontend/tests/device-history-state.test.js>), [client tests](<../../final-frontend/tests/api.test.js>), [URL tests](<../../final-frontend/tests/save-download.test.js>). Node mocks, không browser/DB fault thật |
| [Browser Chrome](<../../final-frontend/tests/history-csv.browser.mjs>) | Login/cookie/API thật, tải tệp đúng server filename qua CORS/BOM;21row cả size10/20; draft+Enter/0row; dashboard overdue/F5; mobile390; forbidden+late lifecycle | **31/31 PASS** mới. 422/500 và held late response là route injection có nhãn; logout403 thật, User guard thật,0Vue runtime errors. Không nhận mock là DB/network failure thật |
| PHP syntax / Vite production | Đúng runtime pin, không hạ version hoặc thêm dependency export | **79 PHP files PASS**, **build85modules PASS** (Vue3.5.47); repo không có npm lint/typecheck scripts, không nhận đã chạy chúng |
| Cleanup/identity | API PHP hash khớp source trừ private db config; DB/files/session riêng, restore fixture | DB mới **port43380**, `final_course_t4_b03`, API-copy ngoài Git; sau77+135+browser: **24devices/21transactions/40images/0triggers**, không còn fixture CSV. Không đụng3306/DB cần giữ |

Ảnh fixture đã mở đối chiếu, không secret/cookie/token/email thật: [mobile](<assets/t5-b03/history-csv-mobile.png>) · [desktop với lỗi500 được inject có nhãn](<assets/t5-b03/history-csv-desktop.png>). Không coi screenshot đơn lẻ là bằng chứng tải tệp; browser suite đọc bytes từ download thực.

## 4. Tái lập an toàn

Chọn PHP8.6.0/Node26.14.0 đã kiểm version, `$php`, `$phpIni`, `$apiCopy` là cấu hình **ngoài Git**. Tạo instance MariaDB mới trên cổng riêng khác3306, schema→seed, fixture ảnh từ hướng dẫn DB. API copy toàn app phải hash-khớp source trừ db.php trỏ **đúng cùng DB/DSN**; web/device và web/borrow phải directory thật, không junction/symlink. Dùng tên DB allowlist `final_course_t4_b03` hoặc `final_course_t4_b02`, không DB làm việc. Private ini bật PDO/pdo_mysql/mbstring/curl/fileinfo/intl, UTC+7, session path riêng. Không sửa starter config hoặc runtime toàn máy.

```powershell
# Gốc repo; thay port/root/credentials local bằng môi trường disposable của bạn.
$env:NO1_TEST_DSN='mysql:host=127.0.0.1;port=43380;dbname=final_course_t4_b03;charset=utf8mb4'
$env:NO1_TEST_USER='root'
$env:NO1_TEST_PASS='' # Chỉ seed local; secret thật nhập qua môi trường riêng, không log/commit.
$env:NO1_TEST_BASE_URL='http://127.0.0.1:8000/app/controller/devices.php'
& $php -c $phpIni -S 127.0.0.1:8000 -t $apiCopy # Terminal riêng; không restart dịch vụ người khác.
# Terminal test: writers chạy tuần tự và kiểm exit code trước suite tiếp theo.
& $php -c $phpIni tests/history_csv_check.php $apiCopy
& $php -c $phpIni tests/history_check.php $apiCopy
# PHP lint trên toàn app/tests/database, không quét runtime/worktrees.
git ls-files '*.php' | ForEach-Object { & $php -c $phpIni -l $_ }

# Node26.14.0 trong PATH terminal hiện tại; từ gốc repo.
node --test final-frontend/tests/*.test.js
npm.cmd --prefix final-frontend run build
npm.cmd --prefix final-frontend run dev -- --host 127.0.0.1 --port 5173 --strictPort
```

Browser suite dùng seed nguyên vẹn21transactions, không chạy đồng thời writer. `NO1_PLAYWRIGHT_MODULE` là đường dẫn `playwright/index.mjs` của tooling ngoài repo, Chrome đã có; **không thêm dependency production/lockfile**. `NO1_BROWSER_URL` mặc định Vue5173, API8000 theo client; không đổi starter CORS chỉ để thử.

```powershell
$env:NO1_PLAYWRIGHT_MODULE='<EXTERNAL_PLAYWRIGHT_INDEX_MJS>'
$env:NO1_SCREENSHOTS='<PRIVATE_SCREENSHOT_DIRECTORY>' # Tùy chọn; chỉ fixture đã duyệt mới commit.
node final-frontend/tests/history-csv.browser.mjs
```

CSV fixture dùng finally restore seed user/admin và xóa đúng owned devices/transactions/images; nếu suite bị kill, kiểm lại fixture/DB schema trước chạy tiếp, không nhận cleanup thành công tự động. Dừng **chỉ** các server của lượt audit; tắt DB bằng mysqladmin trên đúng port riêng. Không commit runtime/log/DBdump/session/cookie/private config.

## 5. Checklist theo issue64

### Triển khai (§11)

- [x] Admin endpoint + Export No11; filters/sort/full result/overdue; draft/applied được chốt theo đặc tả.
- [x] Timestamp filename, headers, UTF-8 BOM/fputcsv/comma/escaping.
- [x] Đủ13 cột đúng tên/thứ tự, ngày UTC+7/chưa trả trống/header-only.
- [x] Chống injection mọi user-controlled text, Unicode/control prefixes; không mất tiếng Việt.
- [x] Không nhân row/count, PDO unbuffered; guards/session/error không fake download, không secret.
- [x] Docs/contract/checklist toàn dự án liên quan được đồng bộ, không nhận Completed từ push/CI.

### Kiểm thử (§12)

- [x] >20/filter/all/combined/overdue/order/count SQL/0row/1+nhiều ảnh.
- [x] BOM/13header/dates/filename/UTF-8/comma/quote/CRLF/=+-@/control. CSV bytes/parser đã kiểm; **chưa mở Excel thực**.
- [x] Guest/User/disabled admin/logout/error không CSV giả; browser download và History/dashboard preset regression.
- [x] Runtime pin/lint/build/regression; API/DB/files/session riêng; cleanup fixture, không secrets/dumps/runtime vào Git.

### Nghiệm thu (§13) — không tick giả gate chưa xảy ra

- [x] Phạm vi tính năng/matrix/source/lệnh/desktop/mobile/keyboard có bằng chứng phù hợp. Batch không áp dụng No11 CSV.
- [ ] Reviewer đúng người phản hồi đủ và mọi góp ý của reviewer đã giải quyết; không tự nhận GitHub APPROVED. Audit do agent theo yêu cầu chủ repo không thay review cá nhân mới.
- [x] PR80 đã liên kết `Closes #64`; required PHP lint/Frontend build ở delivery HEAD đều SUCCESS (xác minh lần cuối trên [PR80 checks](https://github.com/Nanromii/team_16_no_1/pull/80/checks)). [CI53240881280](https://github.com/Nanromii/team_16_no_1/actions/runs/53240881280) tại `5ec3623` là bằng chứng sau fix, không dùng CI gốc `dd7d1e9`; commit docs chốt được kiểm lại trước bàn giao.
- [ ] PR merged main, CI/smoke bản ghép và #64 Closed trước ghi Completed. Không làm merge/close trong yêu cầu audit+commit+push này.

## 6. Docs audit và giới hạn

Validator mới: **47 Markdown tracked, 1400 local targets, 80 line anchors, 0failure**; `git diff --check` PASS. Không nhận đã kiểm link ngoài hoặc mọi heading lịch sử từ validator file/line targets. Đã đối chiếu Markdown tracked, các tham chiếu CSV/T5-B03/#64/No11 và checklist tiến độ; cập nhật README/PROGRESS, API contract/client, auth/shell/upload/setup/team handoff, DB guide, đầu nối History/T4 và project-completion. Requirements MD/HTML/phân công/đề gốc giữ nguyên; snapshot T2/T4/C02/C03/B02 có ngày/SHA **không rewrite số test hoặc checkbox lịch sử**, thêm nguồn hiện hành để không hiểu CSV vẫn chưa làm. Không nghiệm thu No15/NC khác/C04 inbox/ALL01 #69 thay scope.

Giới hạn rõ: chưa Oracle MySQL/Excel thực/benchmark export rất lớn/physical network disconnect/OS crash, không test mới trên máy A/B. Server stream một row/lần nhưng browser Blob vẫn memory toàn tệp. Lỗi SQL trước output đã test JSON500; lỗi fetch/network sau output không thể đổi CSV đã gửi thành JSON nguyên tử, không hứa resume/complete trong disconnect. Test prefix là bytes/parser/reflection, không nhận đã mở spreadsheet thực. C04 không bật lịch/gửi SMTP. CI chỉ lint/build, không thay business tests hoặc merge/main smoke.
