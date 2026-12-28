# Rà soát tiên quyết T2 — hồ sơ kiểm thử lịch sử, T2 đã hoàn thành

> **Cập nhật hiện hành T4:** PR56 đã merged main02ba1db / #41 Closed, CI main xanh, postmerge HTTP2641/browser49 PASS. [Chốt T4 và phạm vi sửa docs](<project-completion.md>). Các phần mang ngày/SHA cũ bên dưới là lịch sử, không phải việc T4 còn chờ. **Cập nhật T5-C01 — 28/12:** Tổng quan Admin đã triển khai/test trên [PR #70](https://github.com/Nanromii/team_16_no_1/pull/70), A đã review COMMENTED; bổ sung phòng thủ response và cấu hình test theo góp ý, chờ CI HEAD mới/merge/smoke/Closed. [Hồ sơ T5-C01](<t5-c01-admin-overview.md>); No15/profile và NC chưa triển khai. Không dùng kết quả T2/T4 bên dưới làm test mới T5.

## 1. Mốc và kết luận

- Đã **fetch + pull --ff-only main** trước audit; bản nghiệp vụ `main` tại [`c7f3d7f`](https://github.com/Nanromii/team_16_no_1/commit/c7f3d7f6ade9d966508b04ecff62087c739ed495), sau PR #28/#29. Không sửa trực tiếp main, không tạo nhánh `test/t2-integration` trong audit.
- **Hiện hành: T2 hoàn thành nghiệm thu A/B/C**, chốt tại [PR #31](https://github.com/Nanromii/team_16_no_1/pull/31) và [biên bản ALL01](<t2-integration.md>). Ma trận dưới đây ghi chín tiên quyết cá nhân trước đợt tích hợp; không phải việc còn thiếu.
- Gate tiên quyết đã được đáp ứng; kết quả test lịch sử dưới đây được giữ nguyên số liệu/thời điểm. Chủ repo đã xác nhận máy và nghiệm thu A/B/C, giảng viên chấm GitHub trực tiếp.
- [CI main `c7f3d7f`](https://github.com/Nanromii/team_16_no_1/actions/runs/50587146308) **2/2 SUCCESS**. Chín merge commit đều là ancestor của main; required CI ở HEAD từng PR đều xanh. Không sửa CI/branch protection/dependency graph.

Nguồn: [phân công BB/NC](<../requirements/assigne_list.md>), [đặc tả No1](<../requirements/No1_muon_tra_thiet_bi.md>), [gate/checklist chính](<../../PROGRESS.md>), API và từng checkpoint bên dưới. Đây là **audit tiên quyết** theo yêu cầu chủ repo trước ALL01, không phải thay xác nhận ba máy hoặc gửi bài.

## 2. Ma trận đủ bốn điều kiện

Số ô là mục **11/12/13** của Issue, không gồm dependency và không phải số test. #6/#9 được đồng bộ các ô nghiệm thu còn sót sau merge; các ô trước đó không được coi là thiếu code nếu đã có bằng chứng.

| Issue | Triển khai / test / nghiệm thu | PR merged / commit | Bằng chứng và phạm vi |
|---|---|---|---|
| [A01 #4 Closed](https://github.com/Nanromii/team_16_no_1/issues/4) | 11/11 · 5/5 · 6/6 | [#16](https://github.com/Nanromii/team_16_no_1/pull/16) · `7ca0edc` | [A01](<t2-a01-auth-session.md>): helper quyền/session/CSRF, đọc lại trạng thái DB; 46 CLI chạy lại đạt |
| [A02 #5 Closed](https://github.com/Nanromii/team_16_no_1/issues/5) | 12/12 · 7/7 · 6/6 | [#26](https://github.com/Nanromii/team_16_no_1/pull/26) · `e1e7442` | [A02](<t2-a02-login-logout.md>): login/logout thật, đổi token/last_login, 54 CLI + bằng chứng browser |
| [A03 #6 Closed](https://github.com/Nanromii/team_16_no_1/issues/6) | 10/10 · 4/4 · 6/6 | [#29](https://github.com/Nanromii/team_16_no_1/pull/29) · `c7f3d7f` | [A03](<t2-a03-header-home.md>): Header/Home/role/avatar/time, race và lỗi session, 39 browser + 10 unit session |
| [B01 #7 Closed](https://github.com/Nanromii/team_16_no_1/issues/7) | 11/11 · 6/6 · 6/6 | [#17](https://github.com/Nanromii/team_16_no_1/pull/17) · `36d264f` | [B01](<t2-b01-image-upload.md>): một ảnh/validate/save/cleanup; 48 CLI, tích hợp B03 HTTP |
| [B02 #8 Closed](https://github.com/Nanromii/team_16_no_1/issues/8) | 14/14 · 8/8 · 6/6 | [#22](https://github.com/Nanromii/team_16_no_1/pull/22) · `71fac75` | [B02](<t2-b02-classroom-search.md>): GET/DELETE/tìm/filter/page/FK/cleanup; 52 HTTP/DB |
| [B03 #9 Closed](https://github.com/Nanromii/team_16_no_1/issues/9) | 13/13 · 8/8 · 6/6 | [#28](https://github.com/Nanromii/team_16_no_1/pull/28) · `615ccc3` | [B03](<t2-b03-classroom-create.md>): POST multipart ba bước/ảnh/rollback; 414 HTTP/DB, 18 mock + 18 real browser |
| [C01 #10 Closed](https://github.com/Nanromii/team_16_no_1/issues/10) | 13/13 · 5/5 · 6/6 | [#15](https://github.com/Nanromii/team_16_no_1/pull/15) · `164687b` | [C01](<t2-c01-api-client.md>): fetch/cookie/CSRF/JSON/FormData/error; 26 unit |
| [C02 #11 Closed](https://github.com/Nanromii/team_16_no_1/issues/11) | 13/13 · 8/8 · 6/6 | [#20](https://github.com/Nanromii/team_16_no_1/pull/20) · `3e92f4c` | [C02](<t2-c02-device-type-search.md>): GET/DELETE/options/count/FK; 27 CLI; follow-up CSRF/focus dưới đây |
| [C03 #12 Closed](https://github.com/Nanromii/team_16_no_1/issues/12) | 12/12 · 8/8 · 6/6 | [#19](https://github.com/Nanromii/team_16_no_1/pull/19) · `74ff41a` | [C03](<t2-c03-device-type-create.md>): No6 unique/code/name/hour/ba bước; 553 HTTP/DB assertions, hai cặp INSERT đồng thời |

### Review và tính trung thực của checklist

- GraphQL kiểm tra PR #15/#16/#17/#19/#20/#22/#26/#28/#29: **không có review thread unresolved**. #17 có 5, #22 có 6, #28 có 5 thread, đều resolved.
- #29 có review B dạng **issue comment**, không phải approval: [góp ý](https://github.com/Nanromii/team_16_no_1/pull/29#issuecomment-7871487646) đã được xử lý ở `652c5d4` và [phản hồi kèm test/CI](https://github.com/Nanromii/team_16_no_1/pull/29#issuecomment-7881274205). Không sửa checklist trong comment thuộc reviewer, không tự nhận B đã approve lại.
- #16/#26 không có GitHub review công khai của B; checklist hoàn tất do chủ repo xác nhận được giữ đúng nguồn, **không đổi thành approval công khai**. ALL01 đã tổng hợp nghiệm thu/review A/B/C theo xác nhận chủ repo; không tạo approval công khai mới.
- #6 còn 6 ô mục 13, #9 còn 1 ô merge, #13 thiếu ô dependency #5/#6 khi bắt đầu audit. Đối chiếu merge/Closed/test để sửa; ô cuối #6 về tiến độ được dẫn bằng PR audit này, không tự nhận tài liệu mới đã merge main.

## 3. Source đã có / chưa có

- **A:** [login](<../../final-api/app/controller/login.php>), [logout](<../../final-api/app/controller/logout.php>), [session](<../../final-api/app/controller/session.php>), [auth model](<../../final-api/app/model/auth.php>)/[helper](<../../final-api/app/common/auth.php>), [LoginView](<../../final-frontend/src/views/LoginView.vue>), [session store](<../../final-frontend/src/services/authSession.js>), [Header](<../../final-frontend/src/components/AppHeader.vue>), [AdminHome](<../../final-frontend/src/views/AdminHomeView.vue>)/[UserHome](<../../final-frontend/src/views/UserHomeView.vue>)/[navigation](<../../final-frontend/src/utils/navigation.js>).
- **B:** [classrooms controller](<../../final-api/app/controller/classrooms.php>)/[model](<../../final-api/app/model/classroom.php>), [No2](<../../final-frontend/src/views/ClassroomListView.vue>)/[state](<../../final-frontend/src/composables/classroomState.js>), [No3](<../../final-frontend/src/views/ClassroomCreateView.vue>), [upload helper](<../../final-api/app/common/upload.php>).
- **C:** [client](<../../final-frontend/src/services/api.js>), [device type controller](<../../final-api/app/controller/device_types.php>)/[model](<../../final-api/app/model/device_types.php>)/[options](<../../final-api/app/controller/device_type_options.php>), [No5](<../../final-frontend/src/views/DeviceTypeListView.vue>)/[No6](<../../final-frontend/src/views/DeviceTypeCreateView.vue>).
- Không có mail/profile/dashboard/loan hoặc sửa phòng/loại T4/T5 nghiệp vụ; các nhãn/placeholder không được tích là đã làm. Hợp đồng API toàn dự án không phải danh sách endpoint chạy.
- **Starter:** bốn file gốc api/db/announcement controller/model giữ hash baseline; B03 **bổ sung** hàm normalize/validate phòng ở controller common (hàm mẫu không đổi). Không tiếp tục ghi “5/5 nguyên hash” cho trạng thái hiện tại; [scaffold](<../scaffold-check.md>) và [bộ nền](<shared-foundation-check.md>) giữ số liệu **lịch sử**.

## 4. Kiểm thử chạy mới trên merged main — 20/12/2026

**Cô lập:** MariaDB **10.4.32** mới ở loopback 43330, schema/seed/verify từ repo, ba DB riêng đúng safety guard của harness (`final_course_test_audit`, `final_course_c02`, `final_course_c03`), 85 ảnh fixture copy vào API ngoài Git. Không sửa database làm việc hoặc cấu hình hệ thống. PHP **8.6.0** + pdo_mysql/mbstring/fileinfo/intl/curl; session/upload/ini riêng. Apache **2.4.58** riêng + PHP CGI cho body lớn; hai worker PHP 8002/18002 cho race C03. Vue hiện tại ở 5173, Node **26.14.0**, Vue theo lockfile.

| Bộ kiểm tra | Kết quả chạy mới |
|---|---|
| [Schema/seed check](<../../database/check.php>) | **122/122**, count/hash ảnh/FK/CHECK/UNIQUE/rollback; verify mọi `_violations=0` |
| [Auth helper](<../../tests/auth_check.php>) | **46/46** |
| [Login/logout](<../../tests/login_logout_check.php>) | **54/54** |
| [Upload helper](<../../tests/upload_check.php>) | **48/48** |
| [No2 HTTP/DB](<../../tests/classroom_check.php>) | **52/52** |
| [No3 HTTP/DB](<../../tests/classroom_create_check.php>) | **414 assertions PASS**, gồm JSON **413** qua Apache CGI, validate không ghi, rollback/dọn ảnh |
| [No5 model/lock](<../../tests/device_type_search_check.php>) | **27/27** |
| [No6 HTTP/DB](<../../tests/device_type_create_check.php>) | **553 assertions PASS**, gồm hai cặp INSERT đồng thời |
| `node --test final-frontend/tests/*.test.js` | **51/51**, C01 26 + B02 9 + navigation 6 + session 10 |
| Frontend production build | **34 modules**, build đạt, không đổi lockfile |
| [Header/Home browser](<../../final-frontend/tests/header-home.browser.mjs>) | **39/39**, login/route/API thật, thêm interception cho lỗi/race/avatar |
| [No3 browser](<../../tests/classroom_create_browser.mjs>) | **18/18 mock + 18/18 real**, hai lượt tạo liên tiếp, No2/C02 còn hoạt động; đã dọn hai record/ảnh do test tạo |

**Phân biệt SAPI:** lần A03 trước chỉ built-in nên HTTP No3 đầy đủ dừng ở HTML 413; lần này chạy nguyên harness qua Apache CGI với **trần Apache 16 MiB > PHP 12 MiB**, không bỏ test/đổi nghiệp vụ. 414 assertions đạt khép lại **kiểm chứng môi trường nghiệm thu** còn thiếu, không làm built-in tự hết giới hạn. Xem [thiết lập](<../development-setup.md>) và [B03](<t2-b03-classroom-create.md>).

### Follow-up C02 trong đợt audit

Góp ý không chặn merge PR #20 về refresh CSRF/focus được xử lý nhỏ tại [No5](<../../final-frontend/src/views/DeviceTypeListView.vue>): nút **Tải lại danh sách** gọi lifecycle session chung trước GET, xác minh Admin và lấy token mới; không tự retry DELETE. Hai chỗ focus dùng optional chaining. [Browser regression](<../../final-frontend/tests/device-type-session.browser.mjs>) dùng login thật, rotate token qua HTTP ngoài SPA, DELETE 403 xóa rows, reload thủ công rồi **xác nhận xóa mới**; không đụng seed, chỉ tạo/dọn loại test riêng. **6/6 browser regression đạt**, không lỗi runtime/focus; loại test đã dọn. Thay đổi chỉ được tính đã vào main sau PR audit merge, không giả là thuộc commit `c7f3d7f`.

## 5. Docs/checklist đã đồng bộ

- [x] README bỏ audit/kiểm thử/bộ nền khỏi bảng tài liệu chính; có quy tắc không thêm hồ sơ phụ vào bảng ở các giai đoạn sau. Tài liệu phụ vẫn được truy cập qua [PROGRESS](<../../PROGRESS.md>)/[bàn giao](<../team-handoff.md>), không xóa bằng chứng.
- [x] Sửa mô tả lỗi thời “chưa có login/Header/POST No3” ở README, contract, môi trường, bàn giao, tiến độ; cập nhật A03/B03 Completed và link component No3; link RoleHome bị xóa trỏ snapshot A02 lịch sử.
- [x] Tích A-BB-01, A-CH-01, B-BB-02 và tách B-CH-01 T2 đã làm khỏi T4 chưa làm. Trong audit cũ đã tách chuẩn bị mã/SQL khỏi bước gửi bài; chủ repo sau đó xác nhận giảng viên chấm GitHub trực tiếp nên các mục truy cập chấm đã hoàn tất, không yêu cầu bằng chứng gửi riêng. Checklist đa giai đoạn đã tách T2 khỏi T4/T5.
- [x] Giữ nguyên đặc tả/phân công gốc; snapshot test cũ ghi rõ lịch sử, không viết lại số test/nguồn review thành kết quả mới.
- [x] Kiểm tra toàn bộ **25 tài liệu Markdown / 369 link local**: không link tệp hỏng; diff không whitespace error. PHP lint **16/16** và build/test frontend chạy lại đạt sau follow-up C02.
CI/checklist của đợt audit nằm tại PR #30. Hồ sơ nghiệm thu cuối đã chốt tại [ALL01](<t2-integration.md>), không còn ô công việc T2 chờ xác nhận.

## 6. Bàn giao sang ALL01 — cập nhật theo chủ repo ngày 20/12

Kết quả test trên là **snapshot trước ALL01**, không sửa số liệu thành lần kiểm thử mới. Trạng thái hiện hành **T2 hoàn thành** ở [hồ sơ tích hợp](<t2-integration.md>) và [PROGRESS](<../../PROGRESS.md>).

- [x] **CH-02/CH-03/T2-01:** theo xác nhận/quy ước chủ repo, issue cá nhân hoàn tất được tính đã chạy trên máy người phụ trách; tích A/B/C, không yêu cầu ảnh/log riêng. Không tuyên bố công cụ vừa kiểm tra trực tiếp ba máy.
- [x] **Hồ sơ trên GitHub:** repo public, mã nguồn/SQL/docs nền đã có trên main; giảng viên tự truy cập chấm, **không cần gửi bài riêng hoặc bằng chứng đã gửi**. Hồ sơ ALL01 được chốt qua PR #31.
- [x] **T2-02/ALL01:** chủ repo thực hiện 64 bước demo pass, xác nhận A/B/C đã nghiệm thu; 13 góp ý UX được xử lý, hồi quy/docs/checklist đồng bộ tại PR #31.
- [x] **ALL01 Completed:** chốt nghiệm thu, kiểm thử, hồ sơ và tích hợp tại PR #31 theo ủy quyền chủ repo; không triển khai T4/T5/NC.

## 7. Lịch sử audit

Các trạng thái tại audit ngày 19/12 đã hết hiệu lực; xem [snapshot lịch sử](https://github.com/Nanromii/team_16_no_1/blob/8a0cefa/docs/checkpoints/t2-readiness-audit.md) nếu cần đối chiếu. Hiện T2 đã hoàn thành nghiệm thu theo hồ sơ ALL01.
