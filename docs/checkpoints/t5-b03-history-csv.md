# T5-B03 — NC No11: Export CSV toàn bộ lịch sử

## 1. Trạng thái

**In Progress — chưa Completed.** Issue [#64](https://github.com/Nanromii/team_16_no_1/issues/64), branch `feat/t5-b03-history-csv`. Tiên quyết BB/seed/auth/History đã có; PR, CI, smoke main, reviewer và Issue Closed chưa kết luận.

Base source quan sát ngày 02/01/2027 UTC+7: `1dfcb7ff07b283c755f01be688e27a22180f41ba`. Các thay đổi trong working tree chưa tạo commit/PR nên không coi đã merge hoặc đã có trên main.

## 2. Contract

- `GET /app/controller/history_csv.php` chỉ Admin; guest/User/phiên hết hạn trả `403` JSON.
- Query allowlist chỉ `device_q`, `borrower_q`, `overdue`; ngoài danh sách hoặc filter lỗi trả `422` JSON.
- Không nhận `page`/`per_page`; query dùng đúng điều kiện và `ORDER BY t.id DESC` của History.
- Xuất toàn bộ row khớp SQL, không giới hạn 10/20 và không nhân row khi có nhiều ảnh.
- Đầu ra: BOM UTF-8, `text/csv; charset=UTF-8`, `Content-Disposition: attachment`, tên `borrow_history_YYYYmmdd_His.csv`.
- 13 cột: STT, mã thiết bị, tên thiết bị, email người mượn, tên người mượn, phòng học, bắt đầu dự kiến, kết thúc dự kiến, thời điểm trả, ghi chú mượn, ghi chú trả, số ảnh mượn, số ảnh trả.
- Ngày: `Y-m-d H:i` UTC+7; chưa trả để trống.
- Nước ngoài ô do người dùng kiểm soát bắt đầu bằng ký tự formula sau whitespace/control được tiền tố apostrophe bằng xử lý server. `fputcsv` vẫn đảm nhiệm dấu phẩy, quote và newline.

## 3. Thực hiện

- [HistoryModel](<../../final-api/app/model/history.php>) thêm export stream; statement execute trước khi headers CSV và generator chỉ lấy từng row.
- [HistoryController](<../../final-api/app/controller/history.php>) thêm endpoint export, validation dùng chung `filters()`, định dạng ngày UTC+7 và `csvSafe()`.
- [history_csv.php](<../../final-api/app/controller/history_csv.php>) chỉ gọi `GET` + guard Admin.
- [HistoryListView](<../../final-frontend/src/views/HistoryListView.vue>) nút Export và tải bằng `api.download()`; không điều hướng thẳng tới URL nên 403/500 không tạo blob giả.
- [api.js](<../../final-frontend/src/services/api.js>) GET download dùng cookie `credentials: include`, kiểm `text/csv` và `Content-Disposition` trước tải browser.

## 4. Matrix expected / actual

| Ca | Expected | Actual |
|---|---|---|
| Filter/all/combined/overdue | Điều kiện SQL giống History, DESC ID, không giới hạn trang | Cần chạy suite HTTP disposable DB |
| >20 rows | Số dòng dữ liệu khớp COUNT SQL | PASS — suite disposable DB 48 checks |
| 1/nhiều ảnh | Một transaction/row; count phase đúng | PASS — borrow=3/return=2 không nhân row |
| Header/BOM/13cột | BOM + 13 header + tên file/datetime | PASS — suite HTTP kiểm header, filename, UTC+7 |
| Injection | `=+-@` và whitespace/control không thành công thức | PASS — suite CSV và reflection kiểm `= + - @`, tab/CRLF/NBSP |
| Quyền/error | Guest/User/logout 403; POST405; filter422; lỗi không thành CSV | PASS — HTTP 403/405/422 JSON, không CSV |
| Frontend | Applied filters, no draft leak, download success/error, 403 không blob | PASS — 42 unit frontend/API; browser thật chưa chạy |

## 5. Lệnh tái lập

```powershell
& "$xampp\php\php.exe" -l final-api/app/model/history.php
& "$xampp\php\php.exe" -l final-api/app/controller/history.php
& "$xampp\php\php.exe" -l final-api/app/controller/history_csv.php
& "$xampp\php\php.exe" -l tests/history_csv_check.php

$runtime='C:\Users\Admin\.copilot\session-state\e39821d4-22e8-4d3e-94f7-45ffecb229cc\files\node-runtime\node-v26.14.0-win-x64'
$env:PATH=$runtime+';'+$env:PATH
Set-Location final-frontend
node --test tests/device-history-state.test.js tests/api.test.js
npm.cmd run build
```

Suite nghiệp vụ:

```powershell
$env:NO1_TEST_DSN='mysql:host=127.0.0.1;port=3306;dbname=final_course_t4_b03;charset=utf8mb4'
$env:NO1_TEST_USER='root'
$env:NO1_TEST_PASS=''
$env:NO1_TEST_BASE_URL='http://127.0.0.1:8000/app/controller/devices.php'
& "$xampp\php\php.exe" tests/history_csv_check.php <DISPOSABLE_API_ROOT>
```

## 6. Checklist

- [x] Endpoint/model/UI cơ bản đã triển khai.
- [x] Suite disposable DB/API hoàn chỉnh đã chạy thật: 48 checks PASS.
- [ ] Matrix browser desktop/mobile/keyboard có bằng chứng.
- [ ] Contract/docs/checklist đồng bộ ở HEAD cuối.
- [ ] PR/CI/reviewer/merge/smoke main/Issue Closed đạt.
