# T4-B01 — No4: Sửa phòng học

## 1. Định danh, gate và trạng thái

- Chức năng: **No4 — `[Admin] Phòng học > Sửa` (BB T4, mục `B-BB-03` trong [PROGRESS](<../../PROGRESS.md>))**.
- Owner: **B — Vũ Thu Hằng (`Snowyn-856`)**; reviewer theo phân công: **C — Vũ Quang Nam (`Nanromii`)** (C → B). Chưa có review/approval công khai, không tự nhận thay C.
- Branch hiện tại: **`feat/t4-b01-classroom-edit`**, tạo từ `main` **`92efc8f`** (sau PR #44). Thay đổi đã được mở ở [PR #46](https://github.com/Nanromii/team_16_no_1/pull/46) (`feat(t4-b01): sửa phòng học #46`) kèm `Closes #35`; CI và C review chéo đang chờ, chưa merge `main`.
- Ngày kiểm thử: **21/12/2026 (UTC+7)**.
- **Trạng thái: In Progress — chưa đạt `Completed`**. Lỗi tương thích hồi quy No3 đã được sửa tại `final-api/app/controller/classrooms.php:399-403` (`step=create` kèm `?id=` → `422 errors.id`) và kỳ vọng test mới đã đồng bộ (`tests/classroom_update_check.php:311-312` → `errors.id`); hai suite (`classroom_update_check.php`, `classroom_create_check.php`) cần chạy lại trên máy có PHP 8.6.0. Chưa kiểm thử frontend/browser (máy thiếu Node 26.14.0/Playwright), chưa chạy trên PHP 8.6.0/Apache CGI, chưa merge `main`/smoke/Closed.

## 2. Phạm vi thay đổi và file dùng chung

### File đã sửa (dùng chung)

- [`final-api/app/model/classroom.php`](<../../final-api/app/model/classroom.php>) *(rủi ro thấp)*: bổ sung `ClassroomModel::update(int $id, array $data): ?array` dùng transaction + `SELECT id, avatar FROM classrooms WHERE id = :id LIMIT 1 FOR UPDATE`, không ghi đè cột `avatar` khi không đổi ảnh, đọc lại bản ghi sau `UPDATE` (không nhầm `rowCount() === 0` thành `404`), trả `['classroom' => ..., 'previous_avatar' => ...]`, rollback an toàn nếu lỗi. Giữ nguyên các hàm T2.
- [`final-api/app/controller/classrooms.php`](<../../final-api/app/controller/classrooms.php>) *(rủi ro thấp)*: bổ sung nhánh `POST classrooms.php?id=<id>` (`step=validate|update`), `validateUpdate()`, `update()`, `validateFieldsAndAvatar()`, `cleanupNewAvatarOrThrow()`; cho `validateAvatar($file, bool $required)` hỗ trợ avatar tùy chọn khi sửa; ánh xạ `vượt giới hạn` (`UPLOAD_ERR_INI_SIZE`/`UPLOAD_ERR_FORM_SIZE`) về thông báo 2MB; mở rộng `classroom_validate_post_fields($input, $isUpdate)` phân biệt thông báo khi gửi `id` trong body POST.
- [`final-frontend/src/utils/navigation.js`](<../../final-frontend/src/utils/navigation.js>) *(rủi ro cao — nhiều nhánh T4 cùng sửa)*: thêm `parseClassroomEditRoute()` (khớp exact path `#/classrooms/edit`, duy nhất `id` nguyên dương không số `0` đầu) và `buildClassroomEditHash()`; mở rộng `isAdminRoute()` / `resolveGuardedHash()` chặn guest và user, vẫn cho phép admin vào route kèm query sai để hiển thị thông báo rõ ràng.
- [`final-frontend/src/App.vue`](<../../final-frontend/src/App.vue>) *(rủi ro cao — nhiều nhánh T4 thêm route)*: thêm `classroomEditRoute` computed và render `<ClassroomEditView>` dưới Header/guard chung.
- [`final-frontend/src/views/ClassroomListView.vue`](<../../final-frontend/src/views/ClassroomListView.vue>) *(rủi ro thấp)*: kích hoạt nút **Sửa** thành link `#/classrooms/edit?id=<id>`.
- [`final-frontend/tests/navigation.test.js`](<../../final-frontend/tests/navigation.test.js>) *(rủi ro trung bình)*: thêm unit test guard cho `#/classrooms/edit`.

### File tạo mới

- [`final-frontend/src/views/ClassroomEditView.vue`](<../../final-frontend/src/views/ClassroomEditView.vue>): luồng 3 bước đồng bộ UX T2 (`ClassroomCreateView.vue` + `AppDialog` + `ClassroomAvatar`), tải chi tiết `GET ?id=`, xử lý ID sai kiểu/`404`/`403`, giữ ảnh cũ khi bỏ trống, preview ảnh mới + `Bỏ chọn ảnh mới`, `Sửa lại` giữ draft/`File`, nút `Hủy`, reset khi đổi identity/unmount/đổi ID, không dùng `localStorage`/`sessionStorage`, không retry request ghi, không thêm dependency.
- [`tests/classroom_update_check.php`](<../../tests/classroom_update_check.php>): harness HTTP/DB kiểm tra No4 trên DB/API tách biệt.

Không thay đổi database schema/seed, starter (`api.php`, `db.php`, `auth.php`, `upload.php`, `controller/common.php`), lockfile, runtime hay CI.

## 3. Môi trường thực chạy và hướng dẫn chạy lại

| Thành phần | Mốc dự án / CI | Máy kiểm thử ngày 21/12/2026 |
|---|---|---|
| PHP | **8.6.0** | **8.0.30** (XAMPP local); bật tạm `extension=intl` qua file ini test riêng, không sửa `php.ini` hệ thống |
| Node / npm | **26.14.0** | **Chưa có trên máy** — chưa chạy được `node --test`, `npm run build` |
| Vue / Vite | **3.5.47 / 8.4.1** theo lockfile | Chưa build/chạy dev server do thiếu Node |
| Database | MySQL-compatible / PDO | **MariaDB 10.4.32** khởi tạo tạm ở loopback cổng riêng (`43340`), DB `no4_iso_test`, import `schema.sql` → `seed.sql` → `verify.sql` (0 vi phạm) |
| API test server | PHP built-in / Apache + PHP 8.6 CGI | PHP 8.0.30 built-in tại `127.0.0.1:18340` trên API copy ngoài Git; `upload_max_filesize=8M`, `post_max_size=12M`, session/temp riêng |
| Browser | Chrome + Playwright (ngoài Git) | **Chưa chạy** do thiếu Node/Playwright |

Không ghi đường dẫn máy cá nhân, password, cookie hoặc CSRF token vào tài liệu. Đã dừng cả PHP server, MariaDB tạm và dọn toàn bộ thư mục scratch sau khi test.

### Lệnh chạy lại trên môi trường đủ runtime (PHP 8.6.0 + Node 26.14.0)

1. Tạo **DB trống riêng** (không import đè DB hiện có), nạp `database/schema.sql` → `database/seed.sql` → `database/verify.sql`.
2. Sao chép `final-api/` ra thư mục ngoài Git, cài ảnh fixture `database/fixtures/avatar/*` vào `web/avatar/` của bản sao và chỉ sửa `app/common/db.php` trong bản sao trỏ DB thử.
3. Chạy API copy (ưu tiên Apache riêng + PHP 8.6 CGI cho ca JSON `413` theo [hướng dẫn môi trường](<../development-setup.md#6-server-nghiệm-thu-upload-và-giới-hạn-php-built-in>)), dùng cùng `session.save_path`, `upload_max_filesize=8M`, `post_max_size=12M`, bật `pdo_mysql`, `mbstring`, `fileinfo`, `curl`, `intl`:

```powershell
# Terminal 1 — PHP API copy (hoặc Apache CGI riêng)
& $php -c $phpIni -S 127.0.0.1:18340 -t $apiCopy

# Terminal 2 — HTTP/DB suites (ở gốc repo; dùng DB test riêng)
$env:NO1_TEST_DSN = 'mysql:host=127.0.0.1;port=43340;dbname=no4_iso_test;charset=utf8mb4'
$env:NO1_TEST_BASE_URL = 'http://127.0.0.1:18340/app/controller/classrooms.php'
$env:NO1_TEST_USER = 'root'
& $php -c $phpIni tests/classroom_update_check.php $apiCopy
& $php -c $phpIni tests/classroom_check.php $apiCopy
& $php -c $phpIni tests/classroom_create_check.php $apiCopy
& $php -c $phpIni tests/upload_check.php

# Terminal 3 — Frontend (Node 26.14.0)
Set-Location final-frontend
npm ci --no-audit --no-fund
node --test tests/navigation.test.js tests/classroom-state.test.js tests/api.test.js
npm run build
```

Để kiểm tra JSON `413` trong `classroom_update_check.php` trên Apache + PHP 8.6 CGI, đặt thêm `$env:NO1_CHECK_413 = '1'`. Tài khoản seed local xem tại [database/README.md](<../../database/README.md#6-dữ-liệu-mẫu-và-tài-khoản>); không đưa secret/token/cookie thật lên Git.

## 4. Ma trận kiểm thử — Expected / Actual

### Môi trường & công cụ

| ID | Hạng mục | Expected | Actual | Trạng thái |
|---|---|---|---|---|
| ENV-01 | `php -n -l` toàn bộ `final-api/**/*.php` + `tests/classroom_update_check.php` | Đạt trên PHP 8.6.0 | Trên **PHP 8.0.30**: 17/18 file `final-api` đạt (gồm toàn bộ file No4/auth/upload/common) + `classroom_update_check.php` đạt; 1 lỗi parse tại `final-api/app/model/device_types.php:4` (`enum` cần PHP 8.1+, ngoài No4) | **FAIL (sai runtime)** |
| ENV-02 | `tests/upload_check.php` (B01) | Toàn bộ đạt | **48/48 PASS** (exit 0) | **PASS** *(PHP 8.0.30)* |
| ENV-03 | `npm run build` (Node 26.14.0, Vue 3.5.47) | Build sạch | Không chạy được (máy thiếu Node/npm) | **NOT TESTED** |
| ENV-04 | `node --test` (`navigation.test.js`...) | Toàn bộ đạt | Không chạy được (máy thiếu Node) | **NOT TESTED** |

### Nhóm 1 — Classroom

| ID | Test case | Expected | Actual | Trạng thái |
|---|---|---|---|---|
| CL-01 | Tải đúng ID (`GET classrooms.php?id=<id>`) | 200, khớp dữ liệu phòng | 200, khớp `id` và `name` | **PASS** |
| CL-02 | ID không tồn tại (`?id=99999999`) | 404 ở cả `validate` và `update` | 404 + JSON envelope đúng cả hai bước | **PASS** |
| CL-03 | ID sai kiểu (`0`, `-1`, `abc`, `01`, `1.5`, query dư) | 422 đúng error field | 422 `errors.id` / `errors.query` | **PASS** |
| CL-04 | Sửa giữ nguyên dữ liệu | 200, giữ nguyên dữ liệu & ảnh | 200, trả đúng `id` và `avatar` | **PASS** |
| CL-05 | `rowCount() === 0` không bị nhầm `404` | 200, đọc lại bản ghi sau `UPDATE` | 200 | **PASS** |

### Nhóm 2 — Validation

| ID | Test case | Expected | Actual | Trạng thái |
|---|---|---|---|---|
| VL-01 | `name` 1 và 100 ký tự; 101 ký tự | 200 / 200 / 422 `errors.name` | `'A'` và `'ệ'×100` → 200; `'ệ'×101` → 422 | **PASS** |
| VL-02 | `description` 1 và 1000 ký tự; 1001 ký tự | 200 / 200 / 422 `errors.description` | `'B'` và `'ắ'×1000` → 200; `'ắ'×1001` → 422 | **PASS** |
| VL-03 | Unicode UTF-8 / NFC decomposed | Đếm theo ký tự Unicode | `'ệ'×100`/`'ắ'×1000` và `e\u{0323}\u{0302}`×100/1000 đạt 200 (khi bật `intl`) | **PASS** |
| VL-04 | Whitespace ASCII, NBSP, `\u{3000}` | Trim hai đầu; toàn khoảng trắng → 422 | Trim đúng trước lưu; `'   '` → 422 `errors.name` | **PASS** |
| VL-05 | `building` sai (`Z9`, `B9`) | 422 `errors.building` | 422 `errors.building` | **PASS** |
| VL-06 | Bypass frontend validation (gửi trực tiếp cURL) | Server tự kiểm và trả 422 | Chặn đầy đủ các case rỗng/quá dài/building sai/field dư/ảnh lỗi | **PASS** |

### Nhóm 3 — Avatar & Database

| ID | Test case | Expected | Actual | Trạng thái |
|---|---|---|---|---|
| AV-01 | Không chọn ảnh mới | 200, giữ basename và file cũ | 200, file cũ còn trên đĩa | **PASS** |
| AV-02 | Đổi ảnh hợp lệ | 200, basename 32-hex mới, chỉ lưu basename DB, xóa ảnh cũ không tham chiếu | Đạt cả 3 điều kiện | **PASS** |
| AV-03 | File sai MIME (fake PNG) | 422 `errors.avatar`, không lưu file | 422, snapshot thư mục ảnh không đổi | **PASS** |
| AV-04 | File > 2 MiB (và body > 12 MiB) | File > 2 MiB → 422 `errors.avatar`; body > 12 MiB → JSON 413 | 422 đạt; body `> 12 MiB` trả `413 application/json` trên PHP 8.0.30 built-in *(chưa kiểm Apache + PHP 8.6 CGI)* | **PASS** *(cần xác nhận lại trên Apache/PHP 8.6 CGI)* |
| AV-05 | DB update lỗi (trigger `BEFORE UPDATE`) | 500 không lộ SQL, rollback DB, xóa ảnh mới, giữ ảnh cũ | 500 JSON sạch, DB giữ tên/avatar cũ, snapshot thư mục ảnh không đổi; chi tiết SQL chỉ ở log server | **PASS** |
| AV-06 | Cleanup ảnh cũ thất bại sau update | Không rollback/lỗi DB, ghi log an toàn | Helper `classroom_cleanup_after_delete()` đã đạt lookup/unlink lỗi trả `pending` (unit + No2); **chưa chạy probe khóa file HTTP trực tiếp trên `POST ?id=… step=update`** | **NOT TESTED** *(một phần)* |
| AV-07 | `step=validate` không đổi DB/file | 200 `data.valid=true`, giữ nguyên DB & thư mục ảnh | Đạt cả khi không gửi file và gửi PNG hợp lệ | **PASS** |
| AV-08 | Không xóa ảnh đang tham chiếu | Giữ ảnh seed, shared giữa 2 phòng, và `users.avatar` | Đạt cả 3 (`seed-classroom-01.png`, shared classroom, `users.id=1`) | **PASS** |

### Nhóm 4 — Security

| ID | Test case | Expected | Actual | Trạng thái |
|---|---|---|---|---|
| SC-01 | Guest gọi `POST ?id=<id>` | 403 | 403 JSON envelope | **PASS** |
| SC-02 | User thường gọi `POST ?id=<id>` | 403 | 403 JSON envelope | **PASS** |
| SC-03 | Thiếu `X-CSRF-Token` | 403 | 403 JSON envelope | **PASS** |
| SC-04 | Sai `X-CSRF-Token` | 403 | 403 JSON envelope | **PASS** |
| SC-05 | HTTP method sai (`PUT`, `PATCH`) | 405 + `Allow: GET, DELETE, POST` | 405 + `Allow: GET, DELETE, POST` cả hai method | **PASS** |
| SC-06 | Content-Type sai (`application/json`) | 415 | 415 JSON envelope | **PASS** |
| SC-07 | Giả mạo field quyền/ID (`id`, `role`, `avatar` dạng text trong POST) | 422 từ chối | 422 `errors.id` / `errors.role` / `errors.avatar` | **PASS** |

### Nhóm 5 — Vue Lifecycle

| ID | Test case | Expected | Actual | Trạng thái |
|---|---|---|---|---|
| VU-01 | **Sửa lại** giữ draft & `File` | Giữ nguyên text + preview `File` | Chưa chạy được (thiếu Node/Playwright) | **NOT TESTED** |
| VU-02 | Refresh trang | Tải mới từ server, không giữ draft cũ | Chưa chạy được | **NOT TESTED** |
| VU-03 | Rời route / response trễ | Reset draft, revoke object URL, bỏ response cũ | Chưa chạy được | **NOT TESTED** |
| VU-04 | Session đổi / mất quyền `403` | Xóa protected data, ẩn form | Chưa chạy được | **NOT TESTED** |
| VU-05 | Logout | Reset draft, quay về `#/login` | Chưa chạy được | **NOT TESTED** |
| VU-06 | Submit lặp (double click) | Chỉ gửi 1 request mỗi bước | Chưa chạy được | **NOT TESTED** |
| VU-07 | Không ghi nhầm classroom khi đổi ID URL | Reset & tải đúng phòng mới | Chưa chạy được | **NOT TESTED** |

### Nhóm 6 — Regression

| ID | Test case | Expected | Actual | Trạng thái |
|---|---|---|---|---|
| RG-01 | No2 T2 (`tests/classroom_check.php`) | 52/52 PASS | **52/52 PASS** (`NO2_EXIT=0`) | **PASS** *(PHP 8.0.30)* |
| RG-02 | No3 T2 (`tests/classroom_create_check.php`) | Toàn bộ PASS | **FAIL tại dòng 307–308** (`Missing errors.id`): `POST classrooms.php?id=1` kèm `step=create` trả `422 errors.step` thay vì `422 errors.id` | **FAIL** |
| RG-03 | GET / DELETE / POST create | Giữ nguyên hành vi T2 | GET/DELETE 52/52 PASS; POST create `201` hoạt động, nhưng lệch error field tại RG-02 | **FAIL** *(riêng RG-02)* |
| RG-04 | Filtered list trên UI Vue | Hiển thị đúng lọc + nút Sửa | API lọc PASS (RG-01); UI chưa chạy | **NOT TESTED** |
| RG-05 | Thumbnails trên UI Vue | Hiển thị `ClassroomAvatar` đúng | Chưa chạy trên trình duyệt | **NOT TESTED** |
| RG-06 | Mobile responsive (375px) | Không tràn ngang | Chưa chạy trên trình duyệt | **NOT TESTED** |

### Tổng hợp số lượng kiểm tra thực chạy
- `tests/classroom_update_check.php`: **121 checks PASS** (`NO4_EXIT=0`).
- Script bổ sung biên & bảo mật HTTP/DB: **13 checks PASS** (`EXTRA_EXIT=0`).
- `tests/classroom_check.php`: **52/52 PASS** (`NO2_EXIT=0`).
- `tests/upload_check.php`: **48/48 PASS** (`UPLOAD_CHECK_EXIT=0`).
- PHP unit check qua Reflection (lượt triển khai): **20/20 PASS**.
- `tests/classroom_create_check.php`: **FAIL** tại dòng 308 (`Missing errors.id`).

## 5. Checklist theo Issue (mục 11, 12, 13)

Chỉ tích `[x]` cho mục đã có bằng chứng thực chạy đầy đủ; không tự nhận hoàn thành cho phần chưa test hoặc đang FAIL.

### 11. Checklist triển khai

- [ ] Kích hoạt Sửa trên danh sách phòng; tải đúng phòng bằng ID, API 404 khi không tồn tại và Vue thông báo/quay về danh sách hợp lý. *(Code đã viết, API 404 PASS; chờ kiểm chứng trên trình duyệt Vue)*
- [ ] Bổ sung POST multipart `classrooms.php?id=…` với `step=validate/update`, giữ nguyên GET/DELETE/POST create T2; Model PDO/Controller theo kiến trúc hiện có. *(GET/DELETE 52/52 PASS, No4 121/121 PASS; chờ sửa lỗi tương thích `step=create` kèm `?id=1` ở RG-02)*
- [x] Tên 1–100, building A5/T3/T4/T5, description 1–1000; avatar tùy chọn, bỏ trống giữ ảnh cũ, có ảnh mới dùng preset avatar ≤ 2 MiB và kiểm MIME thật.
- [ ] Ba bước nhập/xác nhận/hoàn tất đồng bộ UX T2, Sửa lại giữ draft/File; validate không ghi, update kiểm tra lại quyền/CSRF/input/ID và chống submit lặp. *(Backend PASS; chờ kiểm chứng UI 3 bước & double-submit trên trình duyệt)*
- [ ] Ảnh mới chỉ thay khi DB cập nhật an toàn; lỗi DB dọn ảnh mới/giữ ảnh cũ, không xóa ảnh đang được tham chiếu, chỉ DB lưu basename; session/logout/unmount không phục hồi draft cũ. *(Backend/DB/avatar PASS; chờ kiểm chứng session/logout/unmount trên trình duyệt)*
- [x] Tích hợp auth server/session/CSRF/client chung, PDO Model–Controller, JSON envelope và kiểu dữ liệu/HTTP status đúng contract; không tin quyền/ID/trạng thái client.
- [ ] Giao diện đồng bộ UX T2, desktop/mobile, trạng thái loading/lỗi/thành công/Hủy, không retry thao tác ghi hoặc giữ protected data khi mất quyền; không thêm dependency UI không cần thiết. *(Chưa build/kiểm thử visual desktop & mobile)*
- [ ] Có hướng dẫn chạy, test và bàn giao phần dùng chung/file có thể xung đột; chỉ cập nhật checklist khi có kết quả thật, không để docs mô tả sai trạng thái T2/T4/T5. *(Đã có checkpoint này; còn chờ đồng bộ trạng thái `In Progress` ở `PROGRESS.md` và `docs/api-contract.md`)*

### 12. Checklist kiểm thử

- [x] Tải dữ liệu đúng ID, không tồn tại/sai kiểu; sửa giữ nguyên giá trị vẫn thành công chứ không nhầm 404 do `rowCount=0`.
- [ ] Biên 1/100 và 1/1000/Unicode/whitespace, building sai, bypass validate frontend; Sửa lại/refresh/rời route/session đổi không ghi nhầm phòng. *(Phần API/DB PASS; thiếu browser test `Sửa lại`/refresh/rời route/session đổi)*
- [ ] Bỏ ảnh giữ cũ; đổi ảnh hợp lệ; file sai/quá 2 MiB, DB lỗi/cleanup lỗi xử lý đúng, validate không đổi DB/tệp. *(Thiếu probe HTTP khóa file ảnh cũ trực tiếp trên `POST ?id=… step=update`)*
- [ ] Guest/User/CSRF thiếu-sai 403, method/type lỗi; hồi quy No2/No3 T2, filtered list/thumbnails sau sửa và mobile. *(403/405/415/No2 PASS; No3 FAIL RG-02; UI filtered list/thumbnails/mobile chưa test)*
- [ ] PHP 8.6.0, Node 26.14.0, Vue 3.5.47 theo lockfile; PHP lint + frontend build, test hồi quy liên quan, không thay runtime hệ thống hoặc lockfile tùy tiện. *(Chưa có PHP 8.6.0 / Node 26.14.0 trên máy test này)*
- [x] Test ghi trên DB/API riêng, không import đè DB cần giữ; che secret/email/password/token/đường dẫn máy, dọn record/tệp thử; mock không thay kiểm chứng nghiệp vụ thật.

### 13. Acceptance Criteria

- [ ] No4 ba bước hoạt động trên DB thật, giữ/đổi ảnh đúng và không phá No2/No3 T2.
- [ ] Có test quyền/biên/rollback/ảnh/race lifecycle và bằng chứng Vue → PHP → DB.
- [ ] Mọi nhóm chức năng của issue có test expected/actual, dữ liệu/API/browser thật phù hợp và phản hồi reviewer đúng người; không tự nhận approval công khai.
- [ ] Checklist triển khai/kiểm thử đầy đủ; PR có liên kết đóng issue, required CI HEAD cuối xanh và mọi trao đổi cần xử lý đã giải quyết.
- [ ] PR đã merge `main` theo bảo vệ hiện tại, smoke bản ghép đạt, Issue Closed rồi mới ghi `Completed`; cập nhật tiến độ/bàn giao qua PR liên quan.

## 6. Việc còn lại & lỗi cần xử lý

| Vấn đề | Mức ảnh hưởng / kế hoạch |
|---|---|
| `RG-02`: `POST classrooms.php?id=1` kèm `step=create` trả `422 errors.step` thay vì `422 errors.id` | **Đã sửa** tại `final-api/app/controller/classrooms.php:399-403` (`errors.id`) và test mới đã đồng bộ (`tests/classroom_update_check.php:311-312` → `errors.id`); cần chạy lại `classroom_create_check.php` trên PHP 8.6.0 để xác nhận hồi quy No3. |
| Thiếu test **race condition** 2 kết nối song song & HTTP unlink failure trên `step=update` | Bổ sung ca kiểm thử 2 kết nối DB song song cho `FOR UPDATE` và ca khóa file ảnh cũ trên `step=update`. |
| Thiếu chạy trên **PHP 8.6.0 + Node 26.14.0 + Playwright + Apache CGI** | Chạy lại `php -n -l`, `npm run build`, `node --test`, `classroom_create_check.php` (kèm JSON `413` Apache CGI), và viết/chạy browser E2E `tests/classroom_update_browser.mjs` cho Nhóm 5 & UI Nhóm 6. |
| Đồng bộ docs & quy trình GitHub | Đã cập nhật trạng thái `In Progress` tại [`PROGRESS.md`](<../../PROGRESS.md>) / [`docs/api-contract.md`](<../api-contract.md>); [PR #46](https://github.com/Nanromii/team_16_no_1/pull/46) kèm `Closes #35` đã mở, nội dung phạm vi/cách thử/kết quả/giới hạn cần bổ sung vào body PR; chờ CI HEAD cuối xanh 2/2 và **C review chéo**, rồi mới merge `main`/smoke/Closed và ghi `Completed`. |
