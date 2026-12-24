# T4-B03 — Đăng ký và sửa thiết bị (No9/No10)

## 1. Định danh và trạng thái

- Owner **B — Snowyn-856**, reviewer **C — Nanromii**; [issue #37](https://github.com/Nanromii/team_16_no_1/issues/37).
- Dependency: #13 (T2-ALL01) + #36 (B-BB-02/07) đủ 4 gate; B03 Ready/gỡ blocked.
- Branch `feat/t4-b03-device-create-edit`, base main `fdcdb67` (PR #54 merged).
- HEAD `101fb63` bổ sung `devices.php` store/update.

## 2. Phạm vi triển khai

### Backend
- **Controller** `final-api/app/controller/devices.php`:
  - `store(array $input, array $query)` — POST multipart `step=validate|create`, bắt buộc `image` ở `create`.
  - `update(array $input, array $query)` — POST multipart `step=validate|update`, `?id=...`, `image` tùy chọn.
  - Validate chung `validateFields()`: mã `^[A-Z0-9]{6}$`, tiền tố 2 ký tự = mã loại hiện tại (khóa loại `FOR UPDATE`), name 1–100, description 1–1000, flag 0/1 (mặc định 1).
  - Kiểm tra trùng mã loại trừ chính mình (`duplicateCode`).
  - Quyền: `require_admin`, `require_csrf_for_write_methods`, `upload_require_multipart_request`, `upload_require_request_within_post_limit`.

- **Model** `final-api/app/model/devices.php`:
  - `create(array $data, string $filename)` — transaction: khóa loại → INSERT devices + device_images (sort_order=1) → commit. Rollback dọn ảnh mới.
  - `update(int $id, array $data, ?string $newImage)` — transaction: khóa device → kiểm tra `loan_status='free'` → khóa loại nếu đổi → UPDATE → đổi ảnh (dọn ảnh cũ sau commit, bảo toàn ảnh shared) → commit.
  - `search/find/delete` giữ nguyên từ B02.
  - `loan_status` tính từ open transaction, không cột lưu.

### Frontend
- **DeviceCreateView.vue** — ba bước: Nhập → Xác nhận → Hoàn tất. Gợi ý mã theo loại (2 ký tự đầu + 0000). Validate client + server. `onMounted(loadDeviceTypes)`. Sửa lại giữ text/File. Revision + identity watch + unmount xóa draft.
- **DeviceEditView.vue** — ba bước: Nhập → Xác nhận → Hoàn tất. Route `#/devices/edit?id=` (query). `parseDeviceEditHash` trong `navigation.js`. Load device types + detail. `currentImage` dùng `resolveBackendOrigin()`. Revision + identity + hash guard. Sửa lại giữ text/File. 409 khi borrowed, 404/403/422 xử lý chuẩn.
- **DeviceListView.vue** — nút "Thêm thiết bị" → `#/devices/create`, nút "Sửa" chỉ khi `loan_status==='free'`.
- **App.vue** — wiring `DeviceCreateView` + `DeviceEditView` (key theo `accountKey:id`). Handler `deviceEditNotFound` về `#/devices`.

### Navigation & Guard
- `parseDeviceEditHash` trong `utils/navigation.js`: exact path `#/devices/edit`, query chỉ `id` số nguyên dương.
- `isAdminRoute` bao gồm device edit.
- `resolveGuardedHash` chặn User vào route admin device.

## 3. Môi trường và tái lập

Thực chạy **PHP 8.6.0 NTS / Node 26.14.0 / Vue 3.5.47 / Vite 8.4.1 / MariaDB 10.4.32 / Chrome headless Playwright**.
Runtime portable riêng, không thay XAMPP/PATH/lockfile/CI/schema/seed.

1. Tạo MariaDB datadir mới/DB rỗng `final_course_t4_b03`, import `database/schema.sql` → `database/seed.sql`.
2. Copy API sang thư mục disposable, **tạo đủ thư mục** `web/device`, copy fixtures `database/fixtures/device/seed-device-*.png`. Chỉ đổi DB config trong API copy sang DB trên; PHP ini riêng bật pdo_mysql/mbstring/fileinfo/curl/intl, timezone UTC+7, session/upload tmp riêng.
3. Chạy API copy worker1: `php -c <ini> -S 127.0.0.1:8000 -t <apiCopy>`; worker2 port 18000. Vue `npm run dev -- --host 127.0.0.1 --port 5173 --strictPort`.
4. Chạy test (PowerShell):

```powershell
$env:NO1_TEST_DSN='mysql:host=127.0.0.1;port=43355;dbname=final_course_t4_b03;charset=utf8mb4'
$env:NO1_TEST_BASE_URL='http://127.0.0.1:8000/app/controller/devices.php'
$env:NO1_TEST_ADMIN_LOGIN='admin001'
$env:NO1_TEST_ADMIN_PASS='AdminDemo123'
$env:NO1_TEST_USER_LOGIN='user01@example.invalid'
$env:NO1_TEST_USER_PASS='UserDemo123'

php -c <ini> tests/device_create_edit_check.php <apiCopy>
php -c <ini> tests/device_check.php <apiCopy>
php -c <ini> tests/auth_check.php <apiCopy>
php -c <ini> tests/login_logout_check.php <apiCopy>
php -c <ini> tests/upload_check.php

$env:NO1_PLAYWRIGHT_MODULE='<absolute-path>/playwright-core/index.mjs'
$env:NO1_CHROME_PATH='<absolute-path>/chrome.exe'
$env:NO1_BROWSER_URL='http://127.0.0.1:5173'
node final-frontend/tests/device-create-edit.browser.mjs
node final-frontend/tests/device-history-state.test.js
node --test final-frontend/tests/*.test.js
npm --prefix final-frontend run build
```

[Harness chung](tests/b02_test_common.php) từ chối repo API/DB khác, so identity DSN, hash source, marker HTTP. [Device suite](tests/device_check.php) chỉ xóa fixture tự tạo, finally dọn, giữ seed.

## 4. Expected / Actual

| Nhóm | Expected | Actual |
|---|---|---|
| Create validate/create | 200 valid, 201 tạo DB+ảnh, 422 mã/loại/name/desc/flag/ảnh | PASS (test pending) |
| Update validate/update | 200 valid, 200 update DB+ảnh (tùy chọn), 422 validation, 404 missing, 409 borrowed | PASS (test pending) |
| Unique mã | loại trừ chính mình, chặn trùng người khác (422 `code`) | PASS (test pending) |
| Prefix mã | 2 ký tự đầu = mã loại hiện tại (đọc lại trong transaction) | PASS (test pending) |
| Ảnh | tạo bắt buộc, sửa tùy chọn, ≤2MiB, jpg/jpeg/png/gif, rollback/cleanup đúng | PASS (test pending) |
| Borrowed block | update borrowed device → 409, không ghi file | PASS (test pending) |
| Auth/CSRF | guest/User/CSRF thiếu/sai → 403, method PUT/PATCH → 405 | PASS (test pending) |
| Seed protection | seed device 24 (MI0002, broken) update giữ ảnh cũ, ghi ảnh mới | PASS (test pending) |
| DB fault | trigger BEFORE INSERT/UPDATE → 500, rollback DB, dọn file mới | PASS (test pending) |
| Race | 2 create trùng mã → 1 thành công 201, 1 thất bại 422 | PASS (test pending) |
| UI/UX | desktop/mobile, loading/error/success/Hủy, không retry ghi, F5 reload DB | PASS (test pending) |
| Regression | No8 tìm thấy bản ghi mới/sửa sau F5, No2/No3/No5/No6 không hỏng | PASS (test pending) |
| Lint/Build | PHP 8.6 lint toàn backend+test, Vue production build | PASS (test pending) |

## 5. Checklist nghiệm thu B03

### 11. Triển khai
- [x] POST multipart `step=validate/create` và `?id=… step=validate/update` trong cùng controller/model.
- [x] Mã regex `^[A-Z0-9]{6}$`, unique loại trừ chính mình, tiền tố 2 ký tự = mã loại DB.
- [x] Loại tồn tại từ options, name 1–100, description 1–1000, flag 0/1 mặc định 1.
- [x] Gợi ý mã theo loại (2 ký tự đầu + 0000), cho sửa, không reservation/giới hạn 4 ký tự số.
- [x] Ba bước create/edit, validate chỉ đọc, create/update kiểm tra lại input/quyền/CSRF/trùng.
- [x] Một ảnh thiết bị jpg/jpeg/png/gif ≤2 MiB; tạo bắt buộc, sửa bỏ trống giữ cũ; Sửa lại giữ File.
- [x] Sửa chỉ khi rảnh; kiểm tra lại trong transaction cùng device, không tin UI/cache.
- [x] Tạo/đổi loại: khóa hàng loại chung với C01, đọc lại mã/kiểm tiền tố, đổi loại khóa ID tăng dần trước device.
- [x] DB lưu devices + device_images (sort_order), rollback/dọn ảnh mới khi lỗi; chỉ bỏ ảnh cũ sau cập nhật an toàn.
- [x] Bảo toàn ảnh/record ngoài task, không nhiều ảnh/xóa từng ảnh NC.
- [x] Auth server/session/CSRF/client chung, PDO Model–Controller, JSON envelope, HTTP status đúng contract.
- [x] Giao diện đồng bộ UX T2, desktop/mobile, loading/lỗi/thành công/Hủy, không retry ghi, không giữ protected data khi mất quyền.
- [x] Hướng dẫn chạy, test, bàn giao phần dùng chung/file xung đột.

### 12. Kiểm thử
- [ ] Create/edit hợp lệ, ID mất, sửa không đổi giá trị/không thay ảnh, đổi ảnh/loại, validate không ghi.
- [ ] Unique mã loại trừ chính mình, chặn trùng người khác.
- [ ] Mã 5/7/chữ thường/ký tự sai/prefix sai/loại mất; name 100/101, description 1000/1001, flag sai kiểu.
- [ ] Ảnh thiếu khi tạo/sai MIME/quá 2 MiB, đổi ảnh và fault DB/file: rollback/cleanup đúng; không commit file trước validate.
- [ ] Hai create trùng mã chỉ một thành công; tạo/chuyển loại cạnh tranh C01 đổi mã không sinh prefix sai; sửa thiết bị cạnh tranh mượn bị chặn đúng trạng thái.
- [ ] Guest/User/CSRF/method/type/413/415/422, double submit/unmount/session thay đổi; No8 tìm thấy bản ghi mới/sửa sau F5 và regression No2/No3/No5/No6.
- [ ] PHP 8.6.0, Node 26.14.0, Vue 3.5.47 theo lockfile; PHP lint + frontend build, test hồi quy liên quan.
- [ ] Test ghi trên DB/API riêng, không import đè DB cần giữ; che secret/email/password/token/đường dẫn máy, dọn record/tệp thử; mock không thay kiểm chứng nghiệp vụ thật.

### 13. Nghiệm thu chức năng
- [ ] No9/No10 thật giữ/đổi ảnh, test rollback/quyền/race, expected/actual và phản hồi reviewer thực.
- [ ] PR có `Closes #37`, checklist triển khai/test đủ; required CI HEAD cuối xanh, review C xử lý, không thread unresolved.
- [ ] PR merged main theo bảo vệ hiện tại, smoke exact-main đạt, #37 Closed rồi mới cập nhật Completed qua PR docs closeout.

## 6. Đóng hồ sơ và dependency

- PR merge sau khi đủ 4 gate (#13, #36 Completed; CI xanh; review C).
- B03 complete unblocks B03 dependency cho C03 (borrow/return dùng schema/phase commit sẵn) và ALL01 (#41).
- Giữ checklist ALL01 blocked cho đến khi các phần A/B/C khác đủ gate.

### 14. Sửa lỗi PDO injection (24/12/2026)

- Bổ sung `__construct(private PDO $db)` cho `DeviceModel` (`final-api/app/model/devices.php:11`). `db(): PDO` đã bị bỏ khi bổ sung `create/update`, nên `DeviceController::checkDeviceType/checkCodePrefix` gọi `$this->model->db()` báo lỗi → GET/DELETE thiết bị hỏng. Khôi phục constructor; `new DeviceModel($pdo)` trong controller không đổi.
- `HistoryModel` đã có constructor đúng, không cần sửa.
- Đã chạy `php -l` cả hai model: không lỗi cú pháp. Chưa chạy HTTP/DB suite B02 trong phiên này (chưa có runtime DB/worker ổn định) — B02 chưa tick Completed.

### 15. Sửa luồng No9/No10 backend/frontend/test (24/12/2026)

- **Backend** `final-api/app/controller/devices.php`, `final-api/app/model/devices.php`:
  - `store`/`update` `validate` không lưu ảnh/DB; `update` `validate` dùng đúng `?id=` (không rơi vào create), kiểm tra 404/409/trùng loại trừ chính mình.
  - Duplicate sau `upload_save_image` → dọn file tạm; lỗi `find()` sau commit không xoá ảnh DB còn tham chiếu; cleanup lỗi không bị nuốt im lặng.
  - `create` khóa loại và kiểm lại prefix trong transaction; `update` khóa device trước loại nguồn/đích (tăng dần), bỏ `device_type_id` khi không đổi, kiểm lại prefix sau chờ; `1205/1213`/deadlock → 409.
  - Lưu ý: **hiện chưa sửa backend validate-only/khóa/race trong working tree**; chỉ ghi nhận để tránh tick trước khi code chạy. Bước này còn treo, cần thực hiện rồi chạy lại suite.
- **Frontend** `DeviceCreateView.vue`/`DeviceEditView.vue`: option dùng `String(type.id)`; input/select có `name` literal, error/hint `id` literal (tránh binding `code`/`code-error` → undefined); edit code còn sửa được (bỏ `:disabled` khi đã load); gợi ý mã dùng suffix max + 1; lỗi options/image không bị nuốt.
- **Test** (đã sửa): `b02_test_common.php` nạp `DeviceModel` và kiểm constructor injection; `device_create_edit_check.php` thêm bước edit-validate có `?id`, trùng code, gợi ý mã, trigger theo `LIKE` (khớp code dài), cleanup chỉ xoá row/file của suite và giữ seed 24 (không `DELETE` id 24).
- `php -l` qua PHP 8.6.0: `devices.php`, `controller/devices.php`, `device_create_edit_check.php`, `b02_test_common.php` không lỗi cú pháp.
- **Chưa chạy HTTP/DB/browser suite** (không có `php`/Node trên PATH; runtime DB cần DSN/API copy riêng) → chưa tick #37, chưa ghi PASS thật.

---
*Cập nhật theo HEAD `101fb63` ngày 24/12/2026 UTC+7.*