# T4-B02 — No8: Danh sách thiết bị

## 1. Định danh, gate và trạng thái

- Chức năng: **No8 — `[Admin] Thiết bị > Tìm kiếm` (BB T4)**.
- Owner: **B — Vũ Thu Hằng (`Snowyn-856`)**; reviewer theo phân công: **C — Vũ Quang Nam (`Nanromii`)** (C → B).
- Branch: **`feat/t4-b02-device-list-history`**.
- Ngày kiểm thử: **22/12/2026 (UTC+7)**.
- **Trạng thái: In Progress — chưa đạt `Completed`**. Code và test đã viết, cần chạy lại trên máy có PHP 8.6.0 + Node 26.14.0.

## 2. Phạm vi thay đổi

### File tạo mới

- [`final-api/app/controller/devices.php`](<../../final-api/app/controller/devices.php>): `GET devices.php` (list/detail) và `DELETE devices.php?id=…`. Chỉ admin + CSRF. GET nhận `q`, `device_type_id`, `available_flags[]`, `loan_statuses[]`, `page`, `per_page`; trả `{items, pagination}` với `loan_status` suy từ lượt chưa trả, `image` qua subquery LIMIT 1 (không nhân bản hàng). DELETE chỉ nhận `id`; chặn nếu thiết bị đã có lịch sử (FK RESTRICT) hoặc đang mượn; sau xóa DB, dọn tệp ảnh thiết bị trên đĩa.
- [`final-api/app/model/devices.php`](<../../final-api/app/model/devices.php>): `DeviceModel::search()`, `::find()`, `::delete()`. Transaction + `FOR UPDATE` khi xóa; rollback an toàn. Dùng `device_type_options.php` cho dropdown (không tự tạo API loại trùng).
- [`tests/device_check.php`](<../../tests/device_check.php>): harness HTTP/DB kiểm tra No8 (auth, lọc, phân trang, chi tiết, validation, method, xóa).
- [`final-frontend/src/views/DeviceListView.vue`](<../../final-frontend/src/views/DeviceListView.vue>): Vue view danh sách thiết bị, bộ lọc, phân trang, nút Sửa (nối B03), nút Xóa (confirm dialog).
- [`final-frontend/src/composables/deviceState.js`](<../../final-frontend/src/composables/deviceState.js>): state danh sách thiết bị (filter áp/chưa áp, phân trang, xóa, load types).

### File đã sửa (dùng chung)

- [`final-frontend/src/utils/navigation.js`](<../../final-frontend/src/utils/navigation.js>): thêm `#/devices`, `#/history` vào `ADMIN_IMPLEMENTED_ROUTES`; `#/devices/create` vào `ADMIN_RESERVED_ROUTES`; bổ sung `parseDeviceEditHash()` (trả shape nhất quán với `parseClassroomEditRoute`); `isAdminRoute()` nhận route sửa thiết bị; header nav và admin menu hiển thị Thiết bị / Lịch sử mượn.
- [`final-frontend/src/App.vue`](<../../final-frontend/src/App.vue>): import và render `DeviceListView`, `HistoryListView`; placeholder `PlaceholderFeatureView` cho `#/devices/edit` (B03).
- [`final-frontend/src/composables/historyState.js`](<../../final-frontend/src/composables/historyState.js>): state lịch sử mượn (filter, phân trang).
- [`final-frontend/src/views/HistoryListView.vue`](<../../final-frontend/src/views/HistoryListView.vue>): Vue view lịch sử mượn.

Không thay đổi database schema/seed, starter, lockfile, runtime hay CI.

## 3. Môi trường thực chạy và hướng dẫn chạy lại

| Thành phần | Mốc dự án / CI | Máy kiểm thử ngày 22/12/2026 |
|---|---|---|
| PHP | **8.6.0** | **8.0.30** (XAMPP local); chưa chạy `php -n -l` |
| Node / npm | **26.14.0** | **Chưa có trên máy** — chưa chạy `node --test`, `npm run build` |
| Database | MySQL-compatible / PDO | MariaDB 10.4.32; DB test riêng, import `schema.sql` → `seed.sql` → `verify.sql` |
| API test server | PHP built-in / Apache + PHP 8.6 CGI | PHP 8.0.30 built-in; chưa chạy |
| Browser | Chrome + Playwright | **Chưa chạy** do thiếu Node/Playwright |

Lệnh chạy lại (môi trường đủ runtime):

```powershell
# Terminal 1 — PHP API copy
& $php -c $phpIni -S 127.0.0.1:18340 -t $apiCopy

# Terminal 2 — HTTP/DB suites
$env:NO1_TEST_DSN = 'mysql:host=127.0.0.1;port=43340;dbname=t4b02_test;charset=utf8mb4'
$env:NO1_TEST_BASE_URL = 'http://127.0.0.1:18340/app/controller/devices.php'
& $php -c $phpIni tests/device_check.php $apiCopy
$env:NO1_TEST_BASE_URL = 'http://127.0.0.1:18340/app/controller/history.php'
& $php -c $phpIni tests/history_check.php $apiCopy
```

## 4. Ma trận kiểm thử — Expected / Actual

| ID | Hạng mục | Expected | Actual | Trạng thái |
|---|---|---|---|---|
| DV-01 | GET danh sách mặc định | 24 thiết bị, ID DESC, 10/trang, 3 trang | Chưa chạy | NOT TESTED |
| DV-02 | Phân trang trang 2, 20 dòng | 4 thiết bị, trang 2/2 | Chưa chạy | NOT TESTED |
| DV-03 | Lọc q theo mã/tên/mô tả | Khớp mã/tên, literal `%_!` | Chưa chạy | NOT TESTED |
| DV-04 | Lọc device_type_id | Chỉ thiết bị của loại đó | Chưa chạy | NOT TESTED |
| DV-05 | Lọc available_flags[] (0/1) | Khả dụng / hỏng | Chưa chạy | NOT TESTED |
| DV-06 | Lọc loan_statuses[] (free/borrowed) | Đang rảnh / đang mượn | Chưa chạy | NOT TESTED |
| DV-07 | Chi tiết ?id= | 200, shape đầy đủ bao gồm image | Chưa chạy | NOT TESTED |
| DV-08 | ID không tồn tại | 404 | Chưa chạy | NOT TESTED |
| DV-09 | Validation 422 (sai id, type, flags, statuses, phân trang, query dư) | 422 đúng error field | Chưa chạy | NOT TESTED |
| DV-10 | Xóa thiết bị không có lịch sử | 200, DB xóa, ảnh dọn, device_images cascade | Chưa chạy | NOT TESTED |
| DV-11 | Xóa thiết bị đã có lịch sử | 409, giữ DB và ảnh | Chưa chạy | NOT TESTED |
| DV-12 | Xóa ID không tồn tại | 404 | Chưa chạy | NOT TESTED |
| DV-13 | Guest/user gọi GET/DELETE | 403 | Chưa chạy | NOT TESTED |
| DV-14 | CSRF thiếu/sai trên DELETE | 403 | Chưa chạy | NOT TESTED |
| DV-15 | Method PUT/POST/PATCH | 405 + Allow | Chưa chạy | NOT TESTED |
| DV-16 | Hồi quy: không phá No2/No3/No4 | Các suite cũ vẫn đạt | Chưa chạy | NOT TESTED |

## 5. Checklist theo Issue (đã đối chiếu chi tiết, chưa ghi PASS thực tế vì chưa chạy PHP 8.6.0/Node)

### 11. Checklist triển khai

- [x] **Code đã viết**: `GET devices.php` list/detail; `q` tìm mã/tên/mô tả (code/name/description, literal `%_!`); `device_type_id` từ `device_type_options.php`; `available_flags[]` (0/1) và `loan_statuses[]` (free/borrowed) đúng contract; `ORDER BY d.id DESC`; `per_page` 10/20; `count`/`total` + `STT` (`paginationOffset`); ảnh đại diện qua subquery `LIMIT 1` (không nhân bản hàng); `loan_status` suy từ `transactions.returned_date IS NULL`.
- [x] **Code đã viết**: `DELETE devices.php?id=…` chỉ nhận `id`; chặn nếu thiết bị đã có lịch sử (`transactions` có `device_id`) hoặc đang mượn → 409; giữ FK RESTRICT; `FOR UPDATE` + transaction; rollback an toàn; sau commit DB dọn `device_images` (cascade DB) và tệp ảnh trên đĩa (`upload_remove_image`).
- [x] **Code đã viết**: Vue `DeviceListView` chỉ hiện nút **Sửa/Xóa** khi `loan_status === 'free'` (đang rảnh); confirm dialog Hủy không ghi; xác nhận xóa gửi DELETE rồi kiểm tra lại server; ảnh lỗi fallback (`DeviceImage`); mobile responsive (`@media max-width 760px` với `data-label`); link **Sửa** `#/devices/edit?id=` và **Thêm** `#/devices/create` nối sang B03; giữ `applied` filters sau tải lại (`applied`/`draftFilters` tách biệt).
- [x] **Code đã viết**: không thêm dependency UI mới (tái sử dụng `AppDialog`, `AppPagination`, `DeviceImage`, `useConfirmDialog`); không tin quyền/ID/trạng thái client (server `require_admin` + `require_csrf_for_write_methods`); JSON envelope chuẩn + HTTP status đúng contract.
- [ ] **Chưa chạy thực tế**: CSS/lint, build frontend, test browser desktop/mobile, chạy `tests/device_check.php` trên PHP 8.6.0 + MariaDB, hồi quy No2/No3/No4.

### 12. Checklist kiểm thử (mã đã viết, chưa chạy)

- [ ] Danh sách: từng lọc/kết hợp/chọn cả hai/không chọn/loại không tồn tại, `q` Unicode/LIKE, page 10/20/trang cuối/vượt cuối/empty, `count` không nhân vì nhiều ảnh/lịch sử.
- [ ] Xóa: Cancel/đúng/quyền/CSRF/404; thiết bị có lịch sử hoặc lượt mở 409; chỉ xóa bản ghi/ảnh tương ứng; lỗi DB/cleanup không thành công giả (log, không rollback DB).
- [ ] Cạnh tranh xóa với mượn trên hai kết nối: dùng fixture giao dịch trong DB riêng khi C03 chưa sẵn; sau ghép chạy lại endpoint thật, không bỏ server checks vì nút bị ẩn.
- [ ] Guest/User/API trực tiếp 403; query/type/method lỗi; không leak tài khoản nhạy cảm; hồi quy T2; kiểm responsive/async stale response.
- [ ] PHP 8.6.0, Node 26.14.0, Vue 3.5.47 theo lockfile; PHP lint + frontend build; không thay runtime hệ thống hoặc lockfile tùy tiện.
- [ ] Test ghi trên DB/API riêng; không import đè DB cần giữ; che secret/email/password/token/đường dẫn máy; dọn record/tệp thử; mock không thay kiểm chứng nghiệp vụ thật.

### 13. Acceptance Criteria (chưa đạtCompleted)

- [ ] No8 đủ nhóm checklist riêng: danh sách/xóa thiết bị, DB thật/không dữ liệu hardcode.
- [ ] Giữ ràng buộc lịch sử/đang mượn, khóa server, bộ lọc/phân trang đúng; không kéo CSV/popup xem ảnh lớn NC vào nghiệm thu.
- [ ] Mọi nhóm chức năng có test expected/actual, dữ liệu/API/browser thật phù hợp; phản hồi reviewer đúng người (C), không tự nhận approval.
- [ ] PR có liên kết đóng issue, CI HEAD cuối xáng, mọi trao đổi đã giải quyết.
- [ ] PR merge `main` theo bảo vệ, smoke bản ghép đạt, Issue Closed rồi mới ghi `Completed`.
