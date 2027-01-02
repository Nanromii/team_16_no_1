# T5-B01 — NC No9: Đăng ký thiết bị với nhiều ảnh

> **Đối chiếu02/01/2027:** PR79/B02 đã merged main `bd66fb1`/#63 Closed; PR80/CSV đã merged main `99ed16d`/#64 Closed; No15 PR77/#59 đã chốt. Các đoạn trạng thái01/01/before-merge dưới đây là lịch sử, không phủ nhận sự kiện mới; [ma trận tích hợp T5](<t5-final-acceptance.md>).

> **Cập nhật 01/01/2027 UTC+7:** PR73 đã **approved/merged main `db79eeb`**, #62 Closed; [B02 #63/PR79](<t5-b02-device-multi-image-edit.md>) hiện **In Progress**, label blocked đã gỡ và [dependency được ghi nhận](https://github.com/Nanromii/team_16_no_1/issues/63#issuecomment-8272541494). Body #62 còn ô acceptance cuối chưa tick là metadata cũ cần đối chiếu bằng chứng, không gọi B01 thiếu gate kỹ thuật. Không suy smoke B01 mới từ kết quả lịch sử hoặc tự tick Completed; kết quả kiểm thử và giới hạn B02 theo checkpoint được dẫn.
>
> **Lưu trữ snapshot B01 trước merge:** toàn bộ mục1–6 bên dưới, kể cả In Progress/chờ merge/gate/checkbox cuối, giữ đúng lượt30/12 và SHA ghi trong hồ sơ; không phải trạng thái PR73 hiện tại và không được biến kết quả đó thành rerun B02.

## 1. Trạng thái và nguồn đối chiếu

**30/12/2026 (UTC+7): In Progress — code, hồi quy nghiệp vụ và hồ sơ trên PR đã hoàn thiện; chưa merge/smoke main/Closed.**

- Issue [#62](https://github.com/Nanromii/team_16_no_1/issues/62), [PR #73](https://github.com/Nanromii/team_16_no_1/pull/73), branch `feat/t5-b01-device-multi-image-create`, base main `1297af4`.
- Source ứng dụng `a26d72b0efe89596e73a465d0cc1ff46da330645`; browser test cuối `3a5506df4e088260600f3475991888c79e7771b4`. Các commit docs sau đó không thay application/tests. Required CI phải đối chiếu đúng HEAD cuối trên [PR](https://github.com/Nanromii/team_16_no_1/pull/73/checks), không lấy xanh của source cũ thay thế.
- Hằng triển khai `28b643c`, sửa fixture outcome/docs tại `a26d72b`. [Review C ngày29/12](https://github.com/Nanromii/team_16_no_1/pull/73#pullrequestreview-6542907644) là **CHANGES_REQUESTED**, không APPROVED. Ngày30/12 chủ repo yêu cầu hoàn thiện tiếp trên chính PR; đã tái lập và xử lý bốn nhóm góp ý, không tự nhận một review độc lập mới.
- Nguồn: [phân công BB/NC](<../requirements/assigne_list.md>) → [No9](<../requirements/No1_muon_tra_thiet_bi.md#no9admin-thiết-bị--đăng-ký>) → [contract mục13](<../api-contract.md#13-t5-b01-—-nc-no9-đăng-ký-thiết-bị-với-nhiều-ảnh-bàn-giao-cho-t5-b02-63--c02>). Gate #41 đã Closed/PR56 merged, hồ sơ T4 #57/PR58 đã Closed/merged trước branch này.
- Chỉ NC No9. Không B02 #63 (thêm/xóa ảnh khi sửa), SH01 (popup ảnh lớn), SMTP/cron/profile hay nghiệm thu toàn T5. Không đổi schema/seed/starter/helper/lockfile/runtime/CI/protection/XAMPP.

## 2. Ma trận yêu cầu → triển khai → bằng chứng

| Issue #62 | Triển khai | Bằng chứng mới 30/12 |
|---|---|---|
| 1–10 ảnh jpg/jpeg/png/gif ≤2 MiB; không tin multiple | [Controller](<../../final-api/app/controller/devices.php>) kiểm mọi slot, shape/list/count/error/type/size qua helper; nhận `images[]` hoặc `image` cũ, không cả hai | HTTP337: 0/1/2/3/10/11, exact/vượt2MiB, giả MIME/sai đuôi/nested/sparse/text/empty slot/file lỗi thứk; lỗi422 không ghi |
| Ba bước, giữ File/thứ tự/preview, validate chỉ đọc, create recheck | [View](<../../final-frontend/src/views/DeviceCreateView.vue>) giữ File trong memory; validate không save, Model recheck dưới khóa cha tăng dần | Unit165 + browser66; HTTP snapshot rows/hashes trước/sau validate; hồi quy writer2774 có prefix/unique/concurrency |
| Mỗi ảnh một row, thứ tự chọn, thumbnail nhỏ nhất, không nhân count, tương thích BB | [Model](<../../final-api/app/model/devices.php>) `createMany()`, `sort_order=1..N`; detail có `images[]`, list giữ `image`; không JOIN làm nhân devices | HTTP337 kiểm DB/file/order/Admin/User/options/update giữ ảnh phụ; browser so sánh bytes sau reorder và thumbnail Admin/User; B02edge378/User1248 |
| Device+ảnh cùng transaction, rollback/unknown an toàn | Model sở hữu `$newImages[]`, known rollback refcheck/dọn tất cả; unknown giữ tất cả, trả500 và log đối soát | HTTP fault ảnh#3 + filesystem rollback; outcome17 PDO injection + owned files; không nhận là OS crash/disconnect thật |
| Tổng multipart10×2MiB, cấu hình SAPI/proxy, bàn giao B02/C02 | [Upload guide](<../upload-integration.md#đánh-giá-multipart-và-cấu-hình-local-cho-t5-b01-nc-no9-110-ảnh--2-mib>) / [setup](<../development-setup.md>) / [handoff](<../team-handoff.md>) | Cả `NO1_CHECK_10X2M=1` và `NO1_CHECK_413=1` đã bật; Apache+PHP8.6CGI nhận10×2MiB và trả envelope JSON413 trên post24M |
| Docs/checklist liên quan, không Completed giả | [PROGRESS](<../../PROGRESS.md>), [README](<../../README.md>), DB/auth/client/shell/upload/contract/setup/handoff và issue/PR | Checklist kỹ thuật có kết quả mới bên dưới; merge/smoke main/Closed vẫn mở |

### Thiết kế và bàn giao

- `POST devices.php` nhận `images[]` dạng list liên tiếp0..N−1 hoặc `image` một file, không mixed/nested/text. `errors.images` ghi vị trí1-based. `step=validate` không move/unlink/ghi DB; `create` kiểm lại từng file/prefix/unique trong transaction.
- Detail/create/update có `image:{id,file_name,sort_order}|null` và `images[]` theo `sort_order ASC,id ASC`; Admin/User list và borrow options chỉ cần thumbnail `image`. B02 tiếp tục dùng row ID/order hiện có; không renumber/xóa ảnh phụ bằng update BB. Nếu DB có basename bẩn, detail bỏ row bẩn nhưng thumbnail có thể null; không suy ảnh bị loại là permission để unlink.
- Budget10×2MiB ≈21,008,520byte (~20.04MiB), profile riêng: upload8M/post24M/max_file_uploads20 (≥11 để PHP không cắt11file thành10), Apache32M, memory≥128M; lượt chạy dùng256M và max_input_time120s. Không sửa XAMPP. `php -S` không chứng minh JSON413 nếu chặn trước controller; dùng CGI.

## 3. Môi trường và kết quả thực chạy

PHP **8.6.0 NTS**, Node **26.14.0**, Vue **3.5.47**, Vite **8.4.1**, MariaDB **10.4.32**; Chrome/Playwright ngoài dependency app. Runtime portable đã có, không thay PATH/global PHP hoặc lockfile. DB mới riêng cổng43376; API-copy/upload/session ngoài Git. Apache CGI18080 và worker PHP8000/18000 dùng cùng DB `final_course_t4_b03`; User suite dùng API18001/DB `final_course_t4_c02` riêng.

| Kiểm tra | Expected | Actual 30/12 |
|---|---|---|
| [Multi-image HTTP/PDO](<../../tests/device_multi_image_check.php>) | Đủ boundary/order/privacy/rollback,10×2MiB+JSON413 không skip, snapshot nguyên vẹn | **337 PASS** |
| [Writer BB/concurrency](<../../tests/device_create_edit_check.php>) | Prefix/unique/parent-lock/edit-borrow/races/errors/upload/no-op đều giữ BB | **2774 PASS**, có CGI413 |
| [Outcome](<../../tests/device_outcome_check.php>) | Unknown giữ đúng2file đã save; known rollback dọn hết; cleanup lỗi một file không bỏ file còn lại | **17 PASS** trực tiếp PHP8.6, không shim |
| [B02 edge](<../../tests/b02_edge_check.php>) | List/count/delete/read-history/ảnh phụ không hồi quy | **378 PASS** (đã gồm218 base, không cộng hai lần) |
| [History](<../../tests/history_check.php>) | Quyền/filter/projection/read-only | **135 PASS** |
| [User devices](<../../tests/user_device_search_check.php>) | Query/privacy/thumbnail/count/fixtures | **1248 PASS FINAL** |
| [Upload helper](<../../tests/upload_check.php>) | Giữ preset/validate/save/cleanup cũ | **48 PASS** |
| Frontend unit | Toàn bộ tests cùng Vue pin | **165/165 PASS** |
| Frontend build | Build production đúng Node pin | **PASS,82modules** |
| PHP lint app+tests | Không lỗi cú pháp | **66files PASS** |
| [Browser No9/No10+B01](<../../final-frontend/tests/device-create-edit.browser.mjs>) | Real login/API/DB; desktop/mobile375px/keyboard; không pageerrors, không retry ghi | **66 PASS**, ảnh dưới đây |
| `git diff --check` | Exit0 | **PASS** |
| Required CI | PHP lint + Frontend build SUCCESS | **SUCCESS trên `723cb37`**, [run52698107307](https://github.com/Nanromii/team_16_no_1/actions/runs/52698107307). Commit cập nhật hồ sơ CI này cần kiểm riêng sau push; exact HEAD cuối ghi tại [PR checks](https://github.com/Nanromii/team_16_no_1/pull/73/checks) / comment hoàn tất, không suy từ CI cũ |

Cleanup kiểm riêng sau browser/suites: toàn bộ business seed rows còn nguyên (so baseline có chuẩn hóa đúng offset NOW giữa hai lần import); **105 seed files** giữ hash (avatar41/device24/borrow40); không còn device/type/transaction fixture, generated upload hay trigger test. Login audit/session chỉ trong DB test, không đụng dữ liệu làm việc. Logs/raw cookies/runtime/DB dumps không commit.

### Sửa thêm khi chạy browser thật

Test cũ chờ row đã có trong list trước lúc lọc nên có thể đếm trang cũ và FAIL giả. Đã chờ đúng GET theo `q` và DOM đã render kết quả lọc, không nới assertion. Ảnh fixture có bytes riêng để chứng minh reorder lưu đúng nội dung, kiểm validate không sinh device, User API và UI chỉ một row/thumbnail đúng. Ảnh chụp scroll về đầu để sticky Header không đè trường trong full-page capture. Không cần đổi source nghiệp vụ để làm test xanh.

### Bằng chứng giao diện

[Desktop1440](<assets/t5-b01/desktop.png>) · [Mobile375](<assets/t5-b01/mobile.png>). Chỉ seed giả/filename giả, không token, password hoặc email thật.

![No9 nhiều ảnh — desktop](<assets/t5-b01/desktop.png>)

![No9 nhiều ảnh — mobile375px](<assets/t5-b01/mobile.png>)

## 4. Tái lập an toàn

Chuẩn bị runtime pin và cấu hình riêng theo [setup](<../development-setup.md>), DB **mới/rỗng** → schema/seed/fixtures; API copy có đúng hash toàn bộ source, chỉ DB config được khác. Không chạy vào DB làm việc; không chạy các suite snapshot cùng lúc. Apache+CGI post24M/LimitRequestBody32M, thêm worker18000 phục vụ cùng copy/DB để kiểm concurrency. Browser frontend5173/backend8000 cùng127.0.0.1.

```powershell
# node/php/npm trỏ runtime portable đúng mốc, không đổi lockfile/engine-strict.
node --test final-frontend/tests/*.test.js
npm --prefix final-frontend run build
Get-ChildItem final-api,tests -Recurse -Filter *.php | ForEach-Object { php -n -l $_.FullName }
php -c <private-ini> tests/device_outcome_check.php

$env:NO1_TEST_DSN='mysql:host=127.0.0.1;port=<private-db-port>;dbname=final_course_t4_b03;charset=utf8mb4'
$env:NO1_TEST_BASE_URL='http://127.0.0.1:18080/app/controller/devices.php'
$env:NO1_TEST_BASE_URL_2='http://127.0.0.1:18000/app/controller/devices.php'
$env:NO1_CHECK_10X2M='1'
$env:NO1_CHECK_413='1'
$env:NO1_TEST_POST_LIMIT_BYTES='25165824'
php -c <private-ini> tests/device_multi_image_check.php <api-copy>
php -c <private-ini> tests/device_create_edit_check.php <api-copy>
$env:NO1_TEST_BASE_URL='http://127.0.0.1:8000/app/controller/devices.php'
php -c <private-ini> tests/b02_edge_check.php <api-copy>
php -c <private-ini> tests/history_check.php <api-copy>
php -c <private-ini> tests/upload_check.php

# User suite: DB/copy riêng, không đổi tên DB guard để tái dùng bản làm việc.
$env:NO1_TEST_DSN='mysql:host=127.0.0.1;port=<private-db-port>;dbname=final_course_t4_c02;charset=utf8mb4'
$env:NO1_TEST_API_URL='http://127.0.0.1:18001/app/controller'
php -c <private-ini> tests/user_device_search_check.php

$env:NO1_PLAYWRIGHT_MODULE='<external-playwright>/index.mjs'
$env:NO1_CHROME_PATH='<installed-chrome>/chrome.exe'
$env:NO1_BROWSER_URL='http://127.0.0.1:5173'
$env:NO1_BROWSER_API='http://127.0.0.1:8000/app/controller/'
$env:NO1_SCREENSHOTS='<private-evidence-dir>'
node final-frontend/tests/device-create-edit.browser.mjs
```

## 5. Checklist issue11/12/13 và review

### Triển khai

- [x] No9/API1–10ảnh, kiểm PHP đầy đủ, tương thích `image` cũ, không mixed shape.
- [x] Ba bước giữ text/File/order/preview, validate chỉ đọc, create recheck dưới khóa T4.
- [x] Mỗi ảnh1row/order/thumbnail/Admin+User/count, không đổi schema.
- [x] Device+ảnh transaction; known rollback cleanup, unknown giữ file/500/log đối soát.
- [x] Budget multipart/SAPI/proxy và handoff B02/C02, không sửa XAMPP/helper.
- [x] Docs/checklist toàn dự án trong phạm vi B01 đồng bộ theo kết quả thật, không Completed vì push/CI.

### Kiểm thử

- [x] 1/2/10ảnh;0/11;exact/vượt2MiB;fakeMIME/đuôi/error/file thứk;DB/file/order.
- [x] Read-only validate;Sửa lại;doubleclick;CSRF/phiên/late response/mobile/keyboard;DB/FS rollback;unknown injection.
- [x] GET/list/options1/nhiều ảnh không nhân count;10×2MiB+JSON413CGI;prefix/unique/concurrencyBB.
- [x] Runtime pin/lint/build/suites riêng, cleanup/hash seed, bằng chứng không secret.

### Nghiệm thu và review

- [x] Matrix actual/source SHA/lệnh/giới hạn và ảnh desktop/mobile/keyboard mới.
- [x] Bốn nhóm góp ý review đã có sửa/test/docs hoặc PR/issue metadata tương ứng; không giả approval độc lập.
- [x] PR liên kết `Closes #62` trên GitHub; required PHP lint/Frontend build của `723cb37` SUCCESS, checkpoint ghi run ở trên. Mọi commit tiếp theo phải kiểm CI riêng; comment kết thúc PR ghi exact HEAD/run, không tick dựa trên run cũ.
- [ ] PR merged main, smoke exact-main và IssueClosed rồi mới Completed. **Không tự merge/close trong đợt này.**

## 6. Giới hạn

Không Oracle MySQL/new A-B machines/load/SMTP live; không crash/disconnect COMMIT thật. PDO fault là injection, browser delay/lost-response probe có chủ đích, không nhận là outage thật. DB+filesystem không atomic qua OS crash; unknown giữ file để đối soát, không replay. JSON413 chỉ được chứng minh trên ApacheCGI profile trên; proxy chặn sớm có thể trả HTML. Không mở gate B02/#69 bằng một PR chưa merge/Closed, không biến NC thành điều kiện BB.
