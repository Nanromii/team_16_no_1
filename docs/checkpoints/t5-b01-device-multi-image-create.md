# T5-B01 — NC No9: Đăng ký thiết bị với nhiều ảnh

## 1. Trạng thái và phạm vi

- Issue [#62](https://github.com/Nanromii/team_16_no_1/issues/62), [PR #73](https://github.com/Nanromii/team_16_no_1/pull/73) (reviewer `@Nanromii` đã được request), branch `feat/t5-b01-device-multi-image-create` (từ main `1297af4`). HEAD đã review lần 1: `28b643cc177f91eaae3f4b5c58345738dfb5fa46` (CI PHP lint + Frontend build `run 52352457903` SUCCESS — chỉ là lịch sử tại `28b643c`, phải kiểm lại trên HEAD cuối sau khi push).
- **Trạng thái: In Progress (đã push nhánh/mở PR #73; đã sửa fixture `tests/device_outcome_check.php` và đồng bộ `PROGRESS`, `README`, `development-setup`, `team-handoff`, `api-contract`, `upload-integration` theo review trên `28b643c`. Còn chờ cập nhật mô tả PR thêm `Closes #62`, chạy đủ runtime nghiệm thu PHP 8.6.0 / Node 26.14.0 / MariaDB disposable / Apache CGI / browser E2E, kiểm CI HEAD cuối, merge `main`, smoke bản ghép và Closed `#62`).**
- NC là tùy chọn theo đề, không thay thế hoặc chặn nghiệm thu BB. Không sửa `schema.sql`, `seed.sql`, `upload.php`, `user_device_search.php`, `DeviceEditView.vue`, `DeviceListView.vue`, `UserDeviceListView.vue`, `package-lock.json`, CI hay cấu hình XAMPP.
- Ngoài phạm vi: thêm/xóa từng ảnh khi sửa (T5-B02 #63), popup ảnh lớn (SH01).

## 2. Hợp đồng và thiết kế bàn giao (B02 #63 / C02)

Chi tiết tại [API contract mục 13](<../api-contract.md#13-t5-b01-—-nc-no9-đăng-ký-thiết-bị-với-nhiều-ảnh-bàn-giao-cho-t5-b02-63--c02>) và [upload-integration.md](<../upload-integration.md>).

| Thành phần | Triển khai |
|---|---|
| [Controller `devices.php`](<../../final-api/app/controller/devices.php>) | `store()` nhận `images[]` (1–10 file liên tiếp, `array_is_list`, không nested) **hoặc** `image` cũ (1 file tương thích ngược); từ chối gửi cả hai, text `$_POST`, hoặc `images[]` khi `update()` (`?id=…`). Kiểm mọi slot bằng `upload_validate_image_file()`, lỗi gán `errors.images` kèm vị trí 1-based (`"Ảnh thứ X: ..."`). `step=validate` chỉ đọc. |
| [Model `devices.php`](<../../final-api/app/model/devices.php>) | `MAX_CREATE_IMAGES = 10`, `createMany()` dùng chung `write()` (giữ `create()` / `update()` / chữ ký `write()` cũ). Lưu `devices` + mọi `device_images` (`sort_order = 1..N`) trong cùng transaction dưới khóa cha tăng dần. Theo dõi `$newImages[]`: rollback xác nhận dọn toàn bộ file mới (không dừng sớm khi 1 file unlink lỗi); unknown outcome không unlink file nào, log đối soát và trả `500`. `find()` trả thêm `images[]` (`sort_order ASC, id ASC`); `search()` giữ gọn nhẹ không JOIN `device_images`. |
| [View `DeviceCreateView.vue`](<../../final-frontend/src/views/DeviceCreateView.vue>) | `<input id="image" name="images[]" type="file" multiple>`, hiển thị số lượng/tổng dung lượng, preview có thứ tự (`#1 · Ảnh đại diện`), nút **Lên / Xuống / Bỏ** (có fallback reset `value` khi xóa ảnh cuối mà không có `DataTransfer`), giữ text/`File`/thứ tự/preview khi `Sửa lại`, `422`, `413`; kiểm chặt response `201` (`images[]` khớp số lượng, `sort_order = 1..N`, `image.id === images[0].id`). |
| Read-side Admin/User | `DeviceModel::search()`, `UserDeviceSearchModel`, `LoanModel::options()` đều lấy `image` theo `ORDER BY sort_order ASC, id ASC LIMIT 1`, không nhân bản số thiết bị. Lưu ý bàn giao B02: nếu dòng #1 có basename bẩn, `image` là `null` trong khi `findImages()` bỏ qua dòng bẩn đó. |

### Ngân sách multipart `10 × 2 MiB`

Worst-case ≈ `21,008,520` byte (`~20.04 MiB`). Profile local khuyến nghị (file ini/conf riêng ngoài Git, **không sửa XAMPP**): `upload_max_filesize=8M`, `max_file_uploads=20` (bắt buộc `≥ 11`), `post_max_size=24M`, Apache `LimitRequestBody=32M`, Nginx `client_max_body_size≥32M`, `memory_limit≥128M`, `max_input_time≥60s`. `php -S` built-in có thể trả HTML `413` trước PHP; cần Apache + PHP CGI để kiểm JSON `413`.

## 3. Bộ test đã bổ sung / cập nhật

- [device-form.test.js](<../../final-frontend/tests/device-form.test.js>): unit test tạo 1/2/10 ảnh, từ chối 0/11 ảnh, lỗi vị trí 1-based, đổi thứ tự/xóa/revoke URL, giữ `File`/order khi `Sửa lại`, xử lý `413`/`422`/`403`, response `201` sai shape/thứ tự.
- [device_multi_image_check.php](<../../tests/device_multi_image_check.php>): HTTP/PDO suite trên DB/API disposable (`final_course_t4_b03` hoặc `_b02`): Auth/CSRF, 0/1/2/3/10/11 ảnh, `exact 2 MiB`, `UPLOAD_ERR_NO_FILE` (đơn lẻ và xen kẽ), sparse/string/nested/mixed/text fields, 1 file lỗi trong nhiều file, `validate` chỉ đọc, thumbnail & không nhân count trên Admin list/User list/User detail/`borrow_options.php`, tương thích `image` cũ, `update()` từ chối `images[]`/giữ ảnh phụ, DB trigger fault ảnh #3, FS fault dọn sạch rollback, `DELETE` dọn đủ file; tùy chọn `NO1_CHECK_10X2M=1` và `NO1_CHECK_413=1`.
- [device_outcome_check.php](<../../tests/device_outcome_check.php>): PDO fault injection + temp upload dir riêng kiểm 6 lỗi outcome cũ (không file), guard 0/11 ảnh, **6 unknown outcome giữ nguyên đúng 2 file đã lưu** (`commit-closed`, `commit-active`, `commit-false`, `rollback-throw`, `rollback-false`, `rollback-no-active` — với 3 case `rollback-*` inject lỗi `1205` ở `INSERT INTO device_images` #2 sau khi assert `$saveCall === 2` & `count($savedNames) === 2`), rollback xác nhận lỗi `INSERT` ảnh #2 xóa cả 2 file, lỗi save ảnh #2 xóa file #1, lỗi unlink từng phần trên file #1 vẫn xóa file #2.
- [device_create_edit_check.php](<../../tests/device_create_edit_check.php>): cập nhật `public_device()` kiểm `images[]` khớp `image`.
- [device-create-edit.browser.mjs](<../../final-frontend/tests/device-create-edit.browser.mjs>): bổ sung bước `26` E2E T5-B01 (chọn 3 ảnh, phím `Enter` đổi thứ tự, bỏ ảnh #3, mobile 375px không tràn, `validate` chỉ đọc, `Sửa lại` giữ text/2 Files/order/preview, double-click `Đăng ký`, xác nhận DB 2 dòng `sort_order 1..2`, Admin list không nhân số và đúng thumbnail).

## 4. Lệnh tái lập an toàn (cần PHP 8.6.0, Node 26.14.0, MariaDB riêng)

```powershell
# 1. Frontend unit & production build
node --test final-frontend/tests/*.test.js
npm --prefix final-frontend run build

# 2. PHP syntax lint & outcome fault test (no DB)
php -c <private-ini> -l final-api/app/controller/devices.php
php -c <private-ini> -l final-api/app/model/devices.php
php -c <private-ini> tests/device_outcome_check.php

# 3. HTTP/PDO suites trên DB disposable (final_course_t4_b03) & API copy ngoài repo
$env:NO1_TEST_DSN='mysql:host=127.0.0.1;port=<non-3306-port>;dbname=final_course_t4_b03;charset=utf8mb4'
$env:NO1_TEST_BASE_URL='http://127.0.0.1:18080/app/controller/devices.php' # Apache + PHP 8.6 CGI, post_max_size=24M, LimitRequestBody=32M
$env:NO1_TEST_BASE_URL_2='http://127.0.0.1:18000/app/controller/devices.php'
$env:NO1_CHECK_10X2M='1'
$env:NO1_CHECK_413='1'
$env:NO1_TEST_POST_LIMIT_BYTES='25165824'
php -c <private-ini> tests/device_multi_image_check.php <disposable-api-copy>
php -c <private-ini> tests/device_create_edit_check.php <disposable-api-copy>

# 4. Hồi quy B02 / User devices
$env:NO1_TEST_BASE_URL='http://127.0.0.1:8000/app/controller/devices.php'
php -c <private-ini> tests/b02_edge_check.php <disposable-api-copy>

# 5. Browser E2E (Playwright/Chrome ngoài repo)
$env:NO1_PLAYWRIGHT_MODULE='<external-playwright>/index.mjs'
$env:NO1_CHROME_PATH='<installed-chrome>/chrome.exe'
$env:NO1_BROWSER_URL='http://127.0.0.1:5173'
$env:NO1_SCREENSHOTS='<outside-git-dir>'
node final-frontend/tests/device-create-edit.browser.mjs
```

## 5. Ma trận Expected / Actual

| Kiểm tra | Expected | Actual | Ghi chú môi trường |
|---|---|---|---|
| `git diff --check` | Exit 0, không lỗi whitespace | **PASS** | Review `1297af4..28b643c` và lượt sửa hiện tại |
| Required CI tại HEAD `28b643c` ([run 52352457903](https://github.com/Nanromii/team_16_no_1/actions/runs/52352457903)) | PHP lint + Frontend build xanh | **SUCCESS (lịch sử `28b643c`)** | Phải chạy/kiểm lại trên HEAD cuối sau commit sửa; CI không chạy suite nghiệp vụ |
| `node --test final-frontend/tests/*.test.js` | Toàn bộ unit PASS | **165/165 PASS (tương thích Node 24.22.3)** | Review trên `28b643c`, Vue 3.5.47; **chưa** thay nghiệm thu Node 26.14.0 |
| `npm --prefix final-frontend run build` | Build production PASS | **PASS, 82 modules (tương thích Node 24.22.3)** | Review trên `28b643c`, Vite 8.4.1; **chưa** thay nghiệm thu Node 26.14.0 |
| PHP syntax lint (5 file PHP sửa/thêm) | Exit 0, không lỗi cú pháp | **PASS (PHP 8.2.12 review / 8.0.30 local)** | Cần đối chiếu lint PHP 8.6.0 qua CI HEAD cuối |
| `tests/device_outcome_check.php` | Toàn bộ 17 checks PASS | **17/17 PASS (shim PHP 8.0.30; cần chạy lại trực tiếp PHP 8.6.0)** | Trước sửa FAIL trên `28b643c` (exit 255, `kept=0`). Đã sửa inject ở `INSERT INTO device_images` #2 cho `rollback-throw`/`rollback-false` và thêm `rollback-no-active`, assert đủ 2 file đã save trước khi kiểm `500` + giữ đúng 2 basename. |
| `tests/device_multi_image_check.php` (bắt buộc bật `NO1_CHECK_10X2M=1` & `NO1_CHECK_413=1`) | Toàn bộ checks PASS (không skip), snapshot nguyên vẹn | **NOT RUN** | Chưa có MariaDB disposable + PHP 8.6.0 + Apache CGI; script đã gắn nhãn `PASS (PARTIAL)` nếu thiếu một trong hai cờ. |
| `tests/device_create_edit_check.php` / `b02_edge_check.php` / `user_device_search_check.php` | Hồi quy BB T4 PASS | **NOT RUN** | Chưa có DB/API copy disposable |
| `device-create-edit.browser.mjs` (gồm bước 26 T5-B01 + ảnh chụp desktop/mobile) | PASS, 0 pageerrors | **NOT RUN** | Chưa có Node 26.14.0 / API + DB disposable |

## 6. Checklist (11 / 12 / 13)

### 11. Checklist triển khai
- [x] Mở rộng đúng No9/API `devices.php` 1–10 ảnh; kiểm số lượng/MIME/extension/upload errors, không tin `multiple`.
- [x] Luồng 3 bước giữ text/`File`/thứ tự/preview khi `Sửa lại`; `validate` chỉ đọc; final create revalidate dưới khóa T4.
- [x] Mỗi ảnh 1 `device_images` row, `sort_order` theo thứ tự chọn; thumbnail nhỏ nhất ở Admin/User, không nhân số khi JOIN; tương thích 1 ảnh và contract rõ.
- [x] Device + mọi image rows trong transaction; cleanup theo known/unknown outcome T4, không unlink file có thể đã commit; không đổi schema.
- [x] Đánh giá multipart `10 × 2 MiB` & cấu hình SAPI/proxy trong guide, không tự sửa XAMPP; bàn giao shape/order/read-side cho B02/C02.
- [x] Đồng bộ contract/docs/PROGRESS/README/setup/handoff/checkpoint và bàn giao B02/C02; **không** đánh dấu done khi mới push/CI xanh (PR #73 vẫn **In Progress**, chờ `Closes #62` trong body, test thật, merge, smoke, Closed).

### 12. Checklist kiểm thử
- [ ] Tạo 1/2/10 ảnh thật, 0/11 ảnh, đúng/vượt 2 MiB, fake MIME/sai đuôi, 1 file lỗi trong nhiều file (script đã sẵn, chờ chạy PHP 8.6/DB thật).
- [ ] Xác nhận không ghi; `Sửa lại` giữ File/preview/order; double-click/CSRF/mất phiên/late response/mobile/keyboard; fail ảnh thứ k / DB rollback / FS fault / unknown outcome (script đã sẵn, chờ chạy).
- [ ] GET/list/options thiết bị 1/nhiều ảnh không nhân count; JSON `413` trên Apache+CGI; hồi quy T4 BB (script đã sẵn, chờ chạy).
- [ ] Thực chạy PHP 8.6.0, Node 26.14.0, Vue 3.5.47 lint/build/suite trên môi trường riêng, cleanup fixture và lưu ảnh chụp ngoài bí mật.

### 13. Acceptance Criteria
- [ ] Matrix expected/actual thực chạy, source SHA đã commit, lệnh tái lập và bằng chứng desktop/mobile/keyboard.
- [ ] Checklist triển khai & kiểm thử đủ; phản hồi reviewer đúng người đã giải quyết (không tự nhận review/approval).
- [ ] PR liên kết issue (`Closes #62` trong mô tả PR), required PHP lint / Frontend build ở HEAD cuối xanh.
- [ ] PR merged `main`, smoke bản ghép và Issue #62 Closed xác minh được rồi mới ghi Completed/bàn giao.

## 7. Giới hạn còn lại

- DB + filesystem không nguyên tử qua OS crash/disconnect thật; khi unknown outcome giữ file và ghi log để đối soát vận hành.
- PHP built-in (`php -S`) có thể trả HTML `413` trước PHP; cần Apache + PHP 8.6 CGI riêng để chứng minh JSON `413`.
- Máy kiểm tra hiện tại chỉ có XAMPP PHP 8.0.30 nên toàn bộ test thực chạy phải thực hiện lại trên môi trường PHP 8.6.0 / Node 26.14.0 / MariaDB disposable trước khi merge PR #73.
