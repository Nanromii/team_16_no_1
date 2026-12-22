# T4-B02 — No11: Lịch sử mượn

## 1. Định danh, gate và trạng thái

- Chức năng: **No11 — `[Admin] Lịch sử mượn > Tra cứu` (BB T4)**.
- Owner: **B — Vũ Thu Hằng (`Snowyn-856`)**; reviewer theo phân công: **C — Vũ Quang Nam (`Nanromii`)** (C → B).
- Branch: **`feat/t4-b01-classroom-edit`** (làm việc trực tiếp, không mở worktree theo yêu cầu).
- Ngày kiểm thử: **22/12/2026 (UTC+7)**.
- **Trạng thái: In Progress — chưa đạt `Completed`**. Code và test đã viết, cần chạy lại trên máy có PHP 8.6.0 + Node 26.14.0.

## 2. Phạm vi thay đổi

### File tạo mới

- [`final-api/app/controller/history.php`](<../../final-api/app/controller/history.php>): `GET history.php` (list/detail). Chỉ admin. GET nhận `device_q`, `borrower_q`, `overdue`, `page`, `per_page`; trả `{items, pagination}` với `is_overdue` tính toán, `borrow_image`/`return_image` qua subquery LIMIT 1.
- [`final-api/app/model/history.php`](<../../final-api/app/model/history.php>): `HistoryModel::search()`, `::find()`. JOIN transaction → device/user/classroom một lần mỗi hàng, không nhân bản.
- [`tests/history_check.php`](<../../tests/history_check.php>): harness HTTP/DB kiểm tra No11 (auth, lọc, phân trang, chi tiết, validation, method).
- [`final-frontend/src/views/HistoryListView.vue`](<../../final-frontend/src/views/HistoryListView.vue>): Vue view lịch sử mượn, bộ lọc, phân trang.
- [`final-frontend/src/composables/historyState.js`](<../../final-frontend/src/composables/historyState.js>): state lịch sử mượn (filter áp/chưa áp, phân trang).

### File đã sửa (dùng chung)

- [`final-frontend/src/utils/navigation.js`](<../../final-frontend/src/utils/navigation.js>): thêm `#/history` vào `ADMIN_IMPLEMENTED_ROUTES`; header nav và admin menu hiển thị Lịch sử mượn.
- [`final-frontend/src/App.vue`](<../../final-frontend/src/App.vue>): import và render `HistoryListView`.

Không thay đổi database schema/seed, starter, lockfile, runtime hay CI.

## 3. Môi trường thực chạy và hướng dẫn chạy lại

| Thành phần | Mốc dự án / CI | Máy kiểm thử ngày 22/12/2026 |
|---|---|---|
| PHP | **8.6.0** | **8.0.30** (XAMPP local); chưa chạy `php -n -l` |
| Node / npm | **26.14.0** | **Chưa có trên máy** |
| Database | MySQL-compatible / PDO | MariaDB 10.4.32; DB test riêng, import `schema.sql` → `seed.sql` → `verify.sql` |
| API test server | PHP built-in / Apache + PHP 8.6 CGI | PHP 8.0.30 built-in; chưa chạy |
| Browser | Chrome + Playwright | **Chưa chạy** do thiếu Node/Playwright |

Lệnh chạy lại (môi trường đủ runtime):

```powershell
# Terminal 1 — PHP API copy
& $php -c $phpIni -S 127.0.0.1:18340 -t $apiCopy

# Terminal 2 — HTTP/DB suites
$env:NO1_TEST_DSN = 'mysql:host=127.0.0.1;port=43340;dbname=t4b02_test;charset=utf8mb4'
$env:NO1_TEST_BASE_URL = 'http://127.0.0.1:18340/app/controller/history.php'
& $php -c $phpIni tests/history_check.php $apiCopy
```

## 4. Ma trận kiểm thử — Expected / Actual

| ID | Hạng mục | Expected | Actual | Trạng thái |
|---|---|---|---|---|
| HS-01 | GET danh sách mặc định | 21 lượt, ID DESC, 10/trang, 3 trang | Chưa chạy | NOT TESTED |
| HS-02 | Phân trang trang 2, 20 dòng | 1 lượt, trang 2/2 | Chưa chạy | NOT TESTED |
| HS-03 | Lọc device_q (mã/tên) | Khớp thiết bị, literal `%_!` | Chưa chạy | NOT TESTED |
| HS-04 | Lọc borrower_q (tên/email) | Khớp người mượn | Chưa chạy | NOT TESTED |
| HS-05 | Lọc overdue=1/0 | Quá hạn / không quá hạn | Chưa chạy | NOT TESTED |
| HS-06 | Chi tiết ?id= | 200, shape đầy đủ bao gồm borrow_image/return_image | Chưa chạy | NOT TESTED |
| HS-07 | ID không tồn tại | 404 | Chưa chạy | NOT TESTED |
| HS-08 | Validation 422 (sai id, overdue, phân trang, query dư) | 422 đúng error field | Chưa chạy | NOT TESTED |
| HS-09 | Guest/user gọi GET | 403 | Chưa chạy | NOT TESTED |
| HS-10 | Method POST/PUT/DELETE/PATCH | 405 + Allow | Chưa chạy | NOT TESTED |
| HS-11 | returned_date NULL = Đang mượn; có giá trị = Đã trả | Hiển thị đúng | Chưa chạy | NOT TESTED |
| HS-12 | is_overdue tính đúng UTC+7 | 1 khi chưa trả và end < NOW | Chưa chạy | NOT TESTED |

## 5. Checklist theo Issue (đã đối chiếu chi tiết, chưa ghi PASS thực tế vì chưa chạy PHP 8.6.0/Node)

### 11. Checklist triển khai

- [x] **Code đã viết**: `GET history.php` list/detail; `device_q` theo mã/tên (device.code/name, literal `%_!`); `borrower_q` theo tên/email (user.name/email); `overdue` theo contract (0/1); `ORDER BY t.id DESC`; `per_page` 10/20; `count`/`total` + `STT` (`paginationOffset`).
- [x] **Code đã viết**: JOIN `transactions` → `devices`/`users`/`classrooms` một lần mỗi hàng, không nhân bản; `borrow_image`/`return_image` qua subquery `LIMIT 1` (dominant phase 1/2); `is_overdue` tính toán (`returned_date IS NULL AND end_transaction_plan < NOW()` theo múi giờ server UTC+7); `returned_date` NULL = Đang mượn; có giá trị = Đã trả; ảnh trả chưa có = null.
- [x] **Code đã viết**: Vue `HistoryListView` với bộ lọc `device_q`/`borrower_q`/`overdue`, phân trang, giữ `applied` filters sau tải lại (`applied`/`draftFilters`), ảnh lỗi fallback, mobile responsive (`@media max-width 760px`); không sửa lịch sử qua API đọc (chỉ `GET`).
- [x] **Code đã viết**: không thêm dependency UI mới; không tin client (server `require_admin`); JSON envelope chuẩn + HTTP status đúng contract; không tạo dashboard, không giả dữ liệu.
- [ ] **Chưa chạy thực tế**: CSS/lint, build frontend, test browser, chạy `tests/history_check.php` trên PHP 8.6.0 + MariaDB, hồi quy T2.

### 12. Checklist kiểm thử (mã đã viết, chưa chạy)

- [ ] Lọc thiết bị/người/kết hợp/overdue; ảnh phase 1 (mượn) và phase 2 (trả); chưa trả/đã trả/quá hạn; timezone UTC+7 và phân trang đúng.
- [ ] Không sửa lịch sử qua API đọc (chỉ GET có sẵn); không leak dữ liệu nhạy cảm.
- [ ] PHP 8.6.0, Node 26.14.0, Vue 3.5.47 theo lockfile; PHP lint + frontend build; không thay runtime hệ thống hoặc lockfile tùy tiện.
- [ ] Test ghi trên DB/API riêng; không import đè DB cần giữ; che secret/email/password/token/đường dẫn máy; dọn record/tệp thử.

### 13. Acceptance Criteria (chưa đạtCompleted)

- [ ] No11 đủ nhóm checklist riêng: lịch sử read-only, DB thật/không dữ liệu hardcode.
- [ ] Mọi nhóm chức năng có test expected/actual, dữ liệu/API/browser thật phù hợp; phản hồi reviewer đúng người (C), không tự nhận approval.
- [ ] PR có liên kết đóng issue, CI HEAD cuối xáng, mọi trao đổi đã giải quyết.
- [ ] PR merge `main` theo bảo vệ, smoke bản ghép đạt, Issue Closed rồi mới ghi `Completed`.
