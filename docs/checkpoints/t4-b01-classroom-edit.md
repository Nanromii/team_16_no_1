# T4-B01 — No4: Sửa phòng học

> **Hồ sơ lịch sử theo ngày/SHA bên dưới.** Nghiệm thu BB cộng dồn và trạng thái T5 mới xem [T5-ALL01](<t5-final-acceptance.md>), [PROGRESS](<../../PROGRESS.md>). No15/overview/CSV đã main; không suy test mới từ số liệu lịch sử, không rewrite checkbox/ảnh cũ. Nghiệm thu sau toàn NC theo [#81](https://github.com/Nanromii/team_16_no_1/issues/81).

> **C04 — cập nhật trạng thái02/01/2027:** PR72/main0005cb6 đã có code/CI/smoke65+15 ngày30/12; #67 Closed thủ công nhưng **live inbox chưa nghiệm thu**, không Completed hoặc bật lịch/gửi thật. [Nguồn](<t5-c04-overdue-reminder.md>); không đổi kết quả lịch sử dưới đây.

## 1. Định danh, nguồn và trạng thái hiện hành

- [Issue #35](https://github.com/Nanromii/team_16_no_1/issues/35), owner **B — Snowyn-856**, reviewer **C — Nanromii** (C → B). Giữ chủ sở hữu; lượt bổ sung theo yêu cầu chủ repo không phải đóng góp/approval giả của B.
- [PR #46](https://github.com/Nanromii/team_16_no_1/pull/46), branch `feat/t4-b01-classroom-edit`, base `main`; gate [T2-ALL01 #13](https://github.com/Nanromii/team_16_no_1/issues/13) đã Completed trước khi bắt đầu. HEAD trước bổ sung `c2d6145` chứa main `854f1da` (gồm mail A01); không lấy nhánh C03/B02/A02 chưa merge.
- **22/12/2026 (UTC+7): Completed** — [PR #46](https://github.com/Nanromii/team_16_no_1/pull/46) merged main **`d5e0894` lúc19:21:29**, #35 tự Closed19:21:30. [CI PR HEAD `ebe7ac0`](https://github.com/Nanromii/team_16_no_1/actions/runs/51055956806) và [CI main `d5e0894`](https://github.com/Nanromii/team_16_no_1/actions/runs/51056128726) đều PHP lint + Frontend build xanh; C review **COMMENTED** đã chốt, không có inline thread unresolved. Smoke exact-main mới sau merge: **No4 HTTP/DB212 + Chrome28 + unit72 + build51 modules PASS**, không khác source đã test. Mục8 ghi chốt/bàn giao; mọi câu chờ trước merge trong lịch sử không phải trạng thái hiện hành.
- Nguồn đối chiếu: [phân công BB/NC](<../requirements/assigne_list.md>), [đặc tả No4](<../requirements/No1_muon_tra_thiet_bi.md#L456-L531>), [contract](<../api-contract.md>), mục 11–13 của Issue. Không mở rộng thiết bị/history/profile/NC.

## 2. Phạm vi và tích hợp file chung

- [Controller](<../../final-api/app/controller/classrooms.php>): `POST multipart classrooms.php?id=…`, `step=validate/update`; Admin + CSRF thật. Validate chỉ đọc; update kiểm tra lại ID/input/File. Giữ GET/DELETE/POST create T2, đặc biệt `step=create` kèm query ID trả **422 errors.id**. 404 khi ID hợp lệ nhưng không có phòng; 422 ID/query/field sai; 415 sai Content-Type; 405 sai method; 200 public room sau update.
- [Model](<../../final-api/app/model/classroom.php>): transaction + `SELECT id,avatar … FOR UPDATE`; đọc avatar hiện hành dưới khóa, bỏ avatar giữ cột cũ, không dùng `rowCount=0` làm 404; đọc lại bản ghi rồi commit. DELETE cũng khóa row trước khi đọc avatar/history và chỉ trả avatar hiện hành sau commit để controller dọn. Có ảnh mới thì lưu trước DB; chỉ dọn ảnh mới qua refcheck sau rollback đã xác nhận/transaction chưa bắt đầu. **COMMIT không được xác nhận hoặc rollback không chắc chắn: giữ ảnh mới, log để đối chiếu**, không coi `inTransaction=false` là bằng chứng rollback. Chỉ dọn ảnh cũ sau commit, qua kiểm basename + tham chiếu classrooms/users. Seed/default/path tùy ý không bị xóa; cleanup sau commit lỗi được log và vẫn trả **200 bản ghi đã lưu**, không giả rollback. Lock timeout/deadlock1205/1213 và FK1451 trả409.
- [Edit view](<../../final-frontend/src/views/ClassroomEditView.vue>): ba bước nhập → xác nhận modal chỉ đọc → hoàn tất; Sửa lại giữ text/File, bỏ chọn ảnh mới, Hủy; không storage/temp-upload/dependency mới. Revision/unmount/identity/ID chặn response cũ và xóa draft/preview khi mất quyền. Không tự retry POST; mất response/JSON/shape sai/5xx khóa cả Cập nhật, Sửa lại và đóng modal đến GET đối chiếu hợp lệ; GET lỗi vẫn khóa. GET đối chiếu thay draft bằng DB hiện tại, bỏ File/preview, về bước nhập và không báo thành công giả. GET/update chỉ nhận code200 + đầy đủ public classroom đúng integer ID; validate chỉ nhận code200 + valid=true.
- [Danh sách](<../../final-frontend/src/views/ClassroomListView.vue>), [navigation](<../../final-frontend/src/utils/navigation.js>), [App](<../../final-frontend/src/App.vue>): link `#/classrooms/edit?id=<id>`, exact route/query, Admin guard/Header dùng chung; ID sai/404 hiển thị thông báo với link về tìm kiếm, không giữ form lỗi. Hành vi này theo yêu cầu Issue “Vue thông báo/quay về danh sách hợp lý”. No7/No16 giữ nguyên.
- [HTTP/DB harness](<../../tests/classroom_update_check.php>), [browser No4](<../../final-frontend/tests/classroom-edit.browser.mjs>), [navigation tests](<../../final-frontend/tests/navigation.test.js>) và [UI consistency](<../../final-frontend/tests/t2-ui-consistency.browser.mjs>) có ca hồi quy tương ứng.

**Bàn giao khi ghép:** App/navigation là điểm dễ conflict với A/B/C; giữ cả No4, No7 và No16, không chép toàn file phiên bản cũ đè route mới. Model/controller classroom dùng chung No2/No3/No4; không đổi luật unique tên phòng/schema/helper/starter/CI/lockfile/runtime. Khóa phòng không phải dependency mới của B02 hay C03; kiểm tích hợp liên tính năng cuối ở ALL01 #41.

## 3. Môi trường và kết quả chạy mới — 22/12/2026

| Thành phần | Actual |
|---|---|
| PHP / extensions | **8.6.0 portable**, pdo_mysql/mbstring/fileinfo/intl/curl, ini/session/upload temp riêng; không thay XAMPP/runtime toàn máy |
| Node / Vue / Vite | **26.14.0 / 3.5.47 / 8.4.1**, `npm ci` theo lockfile; build **51 modules** |
| DB | **MariaDB 10.4.32**, instance loopback riêng `43350`, DB trống riêng tạo mới rồi import schema/seed; không import đè DB người dùng |
| API / browser | **Apache 2.4.58 riêng + PHP 8.6 CGI**, loopback8000, Vue5173, Chrome headless + Playwright-core có sẵn ngoài app; session thật qua login T2 |
| Trần upload | `upload_max_filesize=8M`, `post_max_size=12M`, Apache16MiB; test file2MiB/2MiB+ và request12MiB+1 JSON413, không nâng trần để né lỗi |

| Suite mới | Kết quả |
|---|---:|
| No4 HTTP/DB, gồm khóa/cleanup/JSON413 | **212/212 checks PASS** |
| No3 create HTTP/DB, gồm JSON413 | **414 assertions PASS** |
| No2 search/delete HTTP/DB + helper cleanup | **52/52 PASS** |
| B01 upload / A01 auth / A02 login/logout | **48/48 / 46/46 / 54/54 PASS** |
| Node unit toàn bộ | **72/72 PASS** |
| PHP lint app + tests | **31/31 PASS**, `php -n -l` |
| Vue production build | **PASS, 51 modules** |
| No4 Chrome → PHP → DB | **28/28 PASS** |
| Header/Home browser | **39/39 PASS**, thật + ca lỗi/race interception có đánh dấu |
| UI consistency / No7–No16 shell | **16/16 + 10/10 PASS**, mock API chỉ cho hồi quy UI/route; không tính là DB acceptance |

Ảnh desktop1440/mobile375 được xem trực tiếp trong lượt review; form/confirmation không tràn ngang. Không commit ảnh cá nhân/token/cookie/log chứa đường dẫn máy. Harness dọn phòng/ảnh/trigger tạo thử và khôi phục users.avatar; DB/API test không trỏ môi trường sử dụng thật.

## 4. Ma trận expected / actual hiện hành

| Nhóm / ca | Expected | Actual 22/12 |
|---|---|---|
| Tải đúng ID / 404 / ID sai / field thừa / kiểu | Đúng room number, 404 hoặc422 đúng field, không ghi nhầm | PASS HTTP/DB + Chrome; `01` bị chặn, 404 ẩn form/có link danh sách |
| Giữ nguyên giá trị / ảnh không chọn | 200 kể cả UPDATE không đổi dữ liệu, giữ basename/file | PASS API + browser no-op |
| Name1/100/101, description1/1000/1001, NFC/Unicode/whitespace | Biên hợp lệ được lưu, vượt/rỗng/building sai trả422; direct update cũng chặn | PASS; NFC decomposed và Unicode trim kiểm backend, không chỉ frontend |
| validate có/không File | valid=true, không thay DB/tệp | PASS snapshot DB/thư mục + browser đọc lại API trước update |
| Đổi ảnh / MIME giả / exact2MiB / quá2MiB | Basename mới; sai422; exact đạt; không lộ path | PASS HTTP; frontend/File/thumbnail mới tải thật PASS |
| DB BEFORE UPDATE trigger lỗi | 500 envelope an toàn, rollback text/avatar, dọn ảnh mới | PASS snapshot DB/tệp |
| Ảnh seed/shared classroom/users.avatar | Không xóa ảnh được bảo vệ hoặc còn tham chiếu | PASS API/DB/file |
| Cleanup ảnh cũ không unlink được sau commit | Không rollback/không báo DB thất bại, giữ ảnh mới/DB mới; log cleanup | PASS trực tiếp HTTP update trên Windows: handle OS không cho delete, response200, DB/new file đã commit; old file còn pending rồi test dọn sau release. Không chỉ mock helper |
| Khóa cạnh tranh 2 kết nối thật | HTTP chờ FOR UPDATE; sau commit đọc avatar mới nhất; replace chỉ dọn ảnh cũ theo locked row | PASS PDO transaction + HTTP curl_multi trên Apache; có/không ảnh mới, shared image khác được giữ |
| Guest/User/CSRF thiếu-sai, method/type | 403/405/415 theo contract, không ghi | PASS; login thật cho No4/User/403 trên Chrome |
| Sửa lại / Cancel | Text + File/preview giữ khi Sửa lại; Cancel không POST | PASS browser thật |
| Refresh / đổi ID / rời route / delayed GET | Bỏ draft cũ, chỉ hiện đúng phòng, response muộn không phục hồi dữ liệu | PASS browser; delayed response lấy từ API thật, chỉ trì hoãn delivery |
| Logout / phiên bị thu hồi | Ẩn form/xóa File/preview; relogin không phục hồi draft | PASS logout thật qua Header và logout API ngoài SPA → validate403 |
| Double click validate/update | Một POST mỗi bước | PASS đếm request thật, trì hoãn response để quan sát nút busy |
| Mất response POST update | Không retry/không báo thành công giả; GET mới đối chiếu DB | PASS forward request thật rồi abort delivery; reload đọc đúng DB |
| Filtered list / thumbnails / mobile | Link đúng ID, dữ liệu mới/ảnh thật, 375px không tràn | PASS real list→edit→list, image.decode/naturalWidth>0, screenshot reviewed |
| No2/No3/T2 regression | Không phá create/search/delete/errors.id; Header/No7/No16 giữ nguyên | PASS suites trong mục3 |

## 5. Review follow-up và lịch sử

[Review C ngày21/12](https://github.com/Nanromii/team_16_no_1/pull/46#issuecomment-7914918422) là **issue comment công khai**, không phải APPROVED. Không có review thread inline cần resolve ở snapshot22/12. Đối chiếu đủ 7 ý:

1. `errors.id` cho create kèm query ID: B đã sửa trước lượt này; No3 **414 PASS** và No4 chạy lại đúng runtime xác nhận.
2. Selector Edit cũ: B đã đổi link enabled/đúng ID/đứng trước Xóa; browser UI consistency **16 PASS**.
3. Bổ sung browser thật đủ lifecycle/File/ID/double submit/list/thumbnail/mobile và HTTP update unlink failure/khóa; có harness chạy lại, không thêm framework ứng dụng.
4. Checkpoint cũ bị thay bằng kết quả hiện hành, không còn mô tả chưa commit/push hoặc FAIL No3 đã sửa như lỗi đang tồn tại.
5. Đồng bộ [PROGRESS](<../../PROGRESS.md>), [handoff](<../team-handoff.md>), [contract](<../api-contract.md>) và [README](<../../README.md>); ghi rõ branch/main và gate cuối.
6. PR body bổ sung phạm vi/kết quả/giới hạn + `Closes #35`; Issue checklist được cập nhật theo từng gate thật, không tick merge trước merge/smoke.
7. `$initialAvatars` không dùng và điều kiện `!is_array` thừa đã được bỏ trước lượt này; không tái cấu trúc ngoài phạm vi.

**Lịch sử 21/12:** test đầu của B dùng PHP8.0.30, 121 No4/13 probe bổ sung/52 No2/48 upload, No3 từng FAIL trường errors.id; browser/runtime chuẩn/cleanup/race chưa thử. Đây là kết quả lịch sử, đã được thay bằng lượt chạy22/12 trên PHP8.6/Node26 và không dùng nó để tick các gate chưa đạt. CI `c2d6145` 2/2 xanh chỉ là trước bổ sung; CI commit cuối phải xác minh riêng.

## 6. Checklist Issue mục 11–13

Số ô không phải số assertions. Chi tiết từng yêu cầu giữ nguyên trong [Issue #35](https://github.com/Nanromii/team_16_no_1/issues/35).

- [x] **11.1–11.8 triển khai (8/8):** link/tải/404, multipart tương thích T2, validate/ảnh, ba bước/File/anti-repeat, transaction/cleanup/lifecycle, auth/client/JSON/PDO, UX desktop/mobile/lỗi/Hủy, docs/chia sẻ file đã kiểm chứng.
- [x] **12.1–12.6 kiểm thử (6/6):** ID/no-op; biên/lifecycle; ảnh/rollback/cleanup; quyền/hồi quy/list/mobile; đúng runtime/lint/build; DB/API riêng/che bí mật/cleanup.
- [x] **13.1–13.3 nghiệm thu chức năng (3/3):** No4 thật giữ/đổi ảnh, test rollback/quyền/race, expected/actual và phản hồi C công khai; không giả approval.
- [x] **13.4:** PR có `Closes #35`, checklist triển khai/test đủ; required CI **HEAD cuối ebe7ac0 2/2 xanh**, C review COMMENTED công khai, không thread unresolved.
- [x] **13.5:** PR46 merged main `d5e0894` theo bảo vệ hiện tại, smoke exact-main đạt, #35 Closed rồi mới cập nhật Completed qua PR docs closeout; không push main trực tiếp.

## 7. Chạy lại và giới hạn

1. Tạo DB/API copy **riêng**, schema → seed → verify và avatar fixtures. Chỉ cấu hình DB trong API copy ngoài Git; bật extensions mục3; cùng session path cho CLI/API. Với Apache CGI/Windows cần `upload_tmp_dir` riêng tồn tại/ghi được, tránh lỗi temp-file startup; không sửa app/helper để che lỗi môi trường.
2. Dùng PHP8.6/Node26.14 portable, không thay runtime hệ thống. Xem [thiết lập](<../development-setup.md#6-server-nghiệm-thu-upload-và-giới-hạn-php-built-in>).

```powershell
$env:NO1_TEST_DSN = 'mysql:host=127.0.0.1;port=43350;dbname=<DB-test-rieng>;charset=utf8mb4'
$env:NO1_TEST_BASE_URL = 'http://127.0.0.1:8000/app/controller/classrooms.php'
$env:NO1_CHECK_413 = '1' # Apache + PHP CGI, post_max_size=12M
& $php -c $ini tests/classroom_update_check.php $apiCopy
& $php -c $ini tests/classroom_create_check.php $apiCopy
& $php -c $ini tests/classroom_check.php $apiCopy
& $php -c $ini tests/upload_check.php
& $php -c $ini tests/auth_check.php $apiCopy
& $php -c $ini tests/login_logout_check.php $apiCopy
# Node26 + external Playwright-core/Chrome; tài khoản seed chỉ local, không credentials thật.
$env:NO1_PLAYWRIGHT_MODULE = '<external-playwright-core>/index.mjs'
$env:NO1_CHROME_PATH = '<chrome-executable>'
node final-frontend/tests/classroom-edit.browser.mjs
node final-frontend/tests/t2-ui-consistency.browser.mjs
# Header suite dùng PLAYWRIGHT_MODULE=file URI và CHROME_PATH tương ứng.
node --test final-frontend/tests/*.test.js
npm --prefix final-frontend run build
```

Probe unlink thất bại dùng OS Windows `FileShare.Read` (không Delete); PHP `fopen` hiện cho delete-sharing nên không dùng nó làm bằng chứng unlink thất bại. Ca này chỉ chạy Windows; nền Unix cần tái hiện bằng quyền thư mục trong DB/API test riêng. Không có test mode/bypass/route fixture trong production. Các lỗi File/DB/race có chủ đích không được coi là lỗi dịch vụ thật.

**Lịch sử sau B01:** khi đó các dependency khác chưa đủ nên #41 blocked. T4 đã main PR56/#41 Closed; tại snapshot này chưa có T5. Tổng quan mới theo [T5-C01/PR70](<t5-c01-admin-overview.md>), No15/NC khác chưa làm; trạng thái T5 sau snapshot xem PROGRESS ở đầu tài liệu (C02 đã Completed qua PR71/main `8680a90`/#65 Closed).

## Bổ sung audit T4 — 26/12/2026 (chưa thay thế kết quả runtime lịch sử)

- Đã sửa race DELETE với edit avatar: transaction khóa row trước avatar/history; cleanup dùng avatar trả từ transaction đã commit, không dùng snapshot controller bên ngoài khóa. [HTTP/DB harness](<../../tests/classroom_update_check.php>) bổ sung PDO giữ khóa + HTTP DELETE chờ, rồi commit ảnh mới; kiểm row mất, ảnh hiện hành được dọn và ảnh shared cũ được giữ.
- [Fault suite độc lập DB](<../../tests/classroom_write_check.php>) kiểm create/update lost COMMIT acknowledgement, COMMIT còn báo transaction rồi rollback thành công, rollback lỗi, rollback chắc chắn; chỉ trường hợp chắc chắn được refcheck/unlink. Suite cũng kiểm thứ tự lock/history/delete/commit và map409. Harness DB có thêm fault PDO COMMIT thật trước khi throw để kiểm ảnh đã referenced vẫn tồn tại.
- [Unit view](<../../final-frontend/tests/classroom-edit.test.js>) chạy logic script-setup thực, kiểm strict GET/validate/update, retry bị khóa, GET lỗi/sai ID không mở khóa và GET hợp lệ bỏ draft, không kết luận thành công. [Browser](<../../final-frontend/tests/classroom-edit.browser.mjs>) bổ sung click retry/Escape/Sửa lại sau lost response, GET thất bại rồi GET thật đối chiếu, malformed validate/update codes/shapes. Không chỉ reload để bỏ qua trạng thái uncertain.
- Kiểm tại lượt patch: PHP lint model/controller/harness PASS; fault suite **42/42** và unit view **5/5 PASS**; frontend build PASS79 modules. **HTTP/DB concurrency và Chrome mới đang chờ lượt chạy full từ lead trên runtime riêng**; số212/28 ở các mục lịch sử bên trên không được tính là kết quả cho patch này.

```powershell
& $php -c $ini tests/classroom_write_check.php # không DB/HTTP
node --test final-frontend/tests/classroom-edit.test.js
& $php -c $ini tests/classroom_update_check.php $apiCopy # DB/API disposable, env mục7
node final-frontend/tests/classroom-edit.browser.mjs # browser + API thật, env mục7
```

## 8. Chốt sau merge và bàn giao — 22/12/2026

- [PR46](https://github.com/Nanromii/team_16_no_1/pull/46) HEAD `ebe7ac0`, [C review COMMENTED](https://github.com/Nanromii/team_16_no_1/pull/46#pullrequestreview-6459721286), [CI PR2/2](https://github.com/Nanromii/team_16_no_1/actions/runs/51055956806); merge commit `d5e0894679a2989f39ee52afc78763ecb6455208`, #35 Closed. Branch protection enforce_admins=true/checks2/approval0 giữ nguyên; không `--admin`, không auto-merge/force-push.
- Checkout exact-main `d5e0894` vào nhánh tài liệu, đối chiếu source app/tests trùng HEAD được test, chạy mới HTTP/DB **212**, browser **28**, unit **72** và build **51 modules** đều PASS; [CI main2/2](https://github.com/Nanromii/team_16_no_1/actions/runs/51056128726). Không gọi test trước merge là smoke main.
- Checklist Issue mục11 **8/8**, mục12 **6/6**, mục13 **5/5** (tổng19/19, cộng dependency20/20) đã đủ theo bằng chứng thật. Đây là số checkbox, không phải test count. PROGRESS/README/contract/handoff được đồng bộ Completed **sau** merge/smoke/Closed qua PR docs liên quan.
- Kiểm dependency #41: #35 đã đủ4 điều kiện, cập nhật đúng dòng #35 và dẫn bằng chứng; ở lượt lịch sử đó #33/#34/#36/#37/#40 còn Open. Hiện các issue đã Closed và T4 chốt qua PR56; không giữ blocker cũ làm hiện trạng.
- Không còn blocker No4 từ review; cleanup cũ lỗi vẫn cần vận hành dọn file pending theo log an toàn, không tự retry POST đã commit. Không nhận phần T4 khác/NC đã hoàn tất. Test services/DB/sessions/upload scratch thuộc lượt này được dừng/dọn riêng, không đụng dịch vụ hoặc DB người khác.
