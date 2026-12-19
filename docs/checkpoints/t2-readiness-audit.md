# Rà soát T2 và điều kiện gỡ block · 19/12/2026

## 1. Mốc đối chiếu và kết luận

- Đối chiếu source local và `origin/main` cùng tại [`8e5935c`](https://github.com/Nanromii/team_16_no_1/commit/8e5935c0190198e935e5bb3ebc10ccfb74b27a31), sau PR #24. Kiểm tra trực tiếp GitHub Issues, mục 10–13, PR liên kết, CI và Issue Dependencies ngày **19/12/2026 (UTC+7)**.
- **6/10 Issue T2 Completed**, tương ứng **6/9 Issue cá nhân**; ALL01 là Issue thứ mười, chưa bắt đầu. Không diễn giải 60% số Issue thành 60% khối lượng hay nghiệm thu T2.
- **#5 Ready; #9 đủ gate và đã gỡ `blocked`. #6 và #13 tiếp tục Blocked.** Không triển khai thay A/B, không tạo branch nghiệp vụ hoặc branch tích hợp trong lần rà soát tài liệu này.
- Chỉ cập nhật phần gate/checklist phụ thuộc của Issue khi đủ bằng chứng; không chọn thêm checkbox triển khai, kiểm thử hoặc nghiệm thu của #5/#6/#9/#13. Không đóng thêm Issue, sửa quan hệ dependency, schema, starter, CI hoặc branch protection.

Nguồn phạm vi: [phân công BB/NC](<../requirements/assigne_list.md#L32-L92>), [đặc tả No1](<../requirements/No1_muon_tra_thiet_bi.md>), [quy ước Completed và gate](<../../PROGRESS.md#L23-L39>). Các kết quả DB/Chrome đã có trong checkpoint được giữ là **bằng chứng lịch sử**, không ghi thành lần chạy mới.

## 2. Ma trận chức năng: yêu cầu → code → bằng chứng

| Issue / trạng thái | Đối chiếu source đã vào `main` | Kiểm thử / giới hạn |
|---|---|---|
| [A01 #4 — Completed](https://github.com/Nanromii/team_16_no_1/issues/4) | [Auth helper](<../../final-api/app/common/auth.php>) tách vai trò, vòng đời phiên/CSRF, kiểm tra quyền; [AuthModel](<../../final-api/app/model/auth.php>) đọc lại trạng thái tài khoản và SQL +07:00; [GET session](<../../final-api/app/controller/session.php>) trả account public | [Checkpoint A01](<t2-a01-auth-session.md>): 46/46 CLI trên bản đã merge; HTTP local và xác nhận bàn giao được phân biệt rõ. Helper tạo phiên **không phải** kiểm tra mật khẩu/login. |
| [A02 #5 — Ready](https://github.com/Nanromii/team_16_no_1/issues/5) | Chưa có controller login/logout hoặc form login trên `main`; [AuthModel](<../../final-api/app/model/auth.php>) chỉ tìm theo ID, không có tra cứu credential | Checklist mục 11: **0/12**, mục 12: **0/7**, mục 13: **0/6**. Cần luồng users trước admins, `password_verify`, trạng thái tài khoản, last_login, đổi phiên/CSRF, Vue và test thật. |
| [A03 #6 — Blocked](https://github.com/Nanromii/team_16_no_1/issues/6) | [App](<../../final-frontend/src/App.vue>) chỉ dispatch ba route nghiệp vụ và trang mặc định; chưa có header/avatar/menu/logout/hai Home theo role | Chưa có bằng chứng nghiệm thu. Trang mặc định/điều hướng hash không thay khung Home theo phiên. Chờ **#5 Completed**. |
| [B01 #7 — Completed](https://github.com/Nanromii/team_16_no_1/issues/7) | [Upload helper](<../../final-api/app/common/upload.php>) có preset avatar/device/borrow, kiểm tra MIME/đuôi/cấu trúc/dung lượng, validate không lưu, lưu/dọn basename | [Checkpoint B01](<t2-b01-image-upload.md>): 48/48 CLI và báo cáo multipart local. Chạy lại CLI lần này 48/48; **không có endpoint upload riêng** và không chứng minh No3 đã có. |
| [B02 #8 — Completed](https://github.com/Nanromii/team_16_no_1/issues/8) | [Controller](<../../final-api/app/controller/classrooms.php>), [Model](<../../final-api/app/model/classroom.php>), [Vue](<../../final-frontend/src/views/ClassroomListView.vue>), [state](<../../final-frontend/src/composables/classroomState.js>): GET/DELETE, lọc tòa/từ khóa, 10/20 dòng, FK lịch sử, dọn ảnh có tham chiếu | [Checkpoint B02](<t2-b02-classroom-search.md>): 52/52 PHP HTTP/DB, 35/35 Node, Chrome; lỗi dọn ảnh trả 202 được ghi rõ. Nút Sửa chưa triển khai (T4). |
| [B03 #9 — Ready](https://github.com/Nanromii/team_16_no_1/issues/9) | [Controller phòng](<../../final-api/app/controller/classrooms.php#L189-L220>) hiện chỉ GET/DELETE, [Model](<../../final-api/app/model/classroom.php>) chưa có create; [App](<../../final-frontend/src/App.vue>) chưa có route đăng ký phòng | Mục 11: **0/13**, mục 12: **0/8**, mục 13: **0/6**. Chưa có No3 ba bước, POST multipart validate/create, rollback/cleanup ảnh ở luồng tạo phòng. Không suy ra từ upload helper. |
| [C01 #10 — Completed](https://github.com/Nanromii/team_16_no_1/issues/10) | [API client](<../../final-frontend/src/services/api.js>): native fetch, cookie phiên, CSRF trong bộ nhớ, JSON/FormData, envelope/errors; không retry mù request ghi | [Checkpoint C01](<t2-c01-api-client.md>): 26/26 test và smoke GET đã ghi nhận. Chạy lại 26/26 bằng Node 26.14.0 lần này; mock không thay login thật. |
| [C02 #11 — Completed](https://github.com/Nanromii/team_16_no_1/issues/11) | [Controller loại](<../../final-api/app/controller/device_types.php>), [Model](<../../final-api/app/model/device_types.php>), [options](<../../final-api/app/controller/device_type_options.php>), [Vue No5](<../../final-frontend/src/views/DeviceTypeListView.vue>): tìm/phân trang/count/xóa có khóa và FK/options | [Checkpoint C02](<t2-c02-device-type-search.md>): 27/27 CLI, HTTP và Chrome, hồi quy ghép C03. Refresh CSRF/focus danh sách còn là đầu việc tích hợp đã ghi nhận, không tuyên bố đã sửa. |
| [C03 #12 — Completed](https://github.com/Nanromii/team_16_no_1/issues/12) | POST `step=validate/create` trong [controller loại](<../../final-api/app/controller/device_types.php>), unique cạnh tranh trong [Model](<../../final-api/app/model/device_types.php>), [Vue No6](<../../final-frontend/src/views/DeviceTypeCreateView.vue>) ba bước, mã 2 chữ hoa, max_hours 1–168 | [Checkpoint C03](<t2-c03-device-type-create.md>): 553 assertion HTTP/DB, Chrome No5 ↔ No6. Chưa có PUT/No7; login/menu thật chưa kiểm thử. |
| [ALL01 #13 — Blocked](https://github.com/Nanromii/team_16_no_1/issues/13) | Đủ source của sáu Issue đã hoàn thành, chưa đủ A02/A03/B03; chưa có bản nghiệm thu toàn T2 | Gate **6/9**; mục 11–13 vẫn **0/27**. Không chọn checklist tích hợp vì vừa chạy unit/lint/build. Chưa có bằng chứng nộp T2-06. |

## 3. Kiểm chứng bốn điều kiện của các tiên quyết

Số bên dưới đếm riêng **mục 11–13** (triển khai + kiểm thử + nghiệm thu), **không tính mục 10** về dependency và không phải số test. Vì vậy #8 là **28/28** ở mục 11–13, hoặc **30/30** nếu tính cả hai ô dependency. C02/C03 tương ứng **27/27** và **26/26** ở mục 11–13; các tổng cũ 29/29 và 28/28 bao gồm dependency.

| Tiên quyết | Checklist mục 11 / 12 / 13 | PR đã merge `main` / commit merge | Kiểm thử, bàn giao | Issue |
|---|---|---|---|---|
| A01 #4 | 11/11 · 5/5 · 6/6 | [#16](https://github.com/Nanromii/team_16_no_1/pull/16) · `7ca0edc` | [A01](<t2-a01-auth-session.md>), gồm xác nhận chủ repo về review/bàn giao; không có approval công khai của B | Closed |
| B01 #7 | 11/11 · 6/6 · 6/6 | [#17](https://github.com/Nanromii/team_16_no_1/pull/17) · `36d264f` | [B01](<t2-b01-image-upload.md>), C review và chủ repo xác nhận A/C nhận hướng dẫn | Closed |
| B02 #8 | 14/14 · 8/8 · 6/6 | [#22](https://github.com/Nanromii/team_16_no_1/pull/22) · `71fac75` | [B02](<t2-b02-classroom-search.md>), C review và kiểm thử bản sửa | Closed |
| C01 #10 | 13/13 · 5/5 · 6/6 | [#15](https://github.com/Nanromii/team_16_no_1/pull/15) · `164687b` | [C01](<t2-c01-api-client.md>), A review và chủ repo xác nhận B nhận hướng dẫn | Closed |
| C02 #11 | 13/13 · 8/8 · 6/6 | [#20](https://github.com/Nanromii/team_16_no_1/pull/20) · `3e92f4c` | [C02](<t2-c02-device-type-search.md>), A review; hồi quy ghép C03 | Closed |
| C03 #12 | 12/12 · 8/8 · 6/6 | [#19](https://github.com/Nanromii/team_16_no_1/pull/19) · `74ff41a` | [C03](<t2-c03-device-type-create.md>), A review COMMENTED, không suy ra approval mới | Closed |

Đã xác minh sáu PR hướng vào `main`, liên kết đúng Issue đóng và hai required check đạt; sáu commit merge đều là ancestor của `8e5935c`. [CI trên main `8e5935c`](https://github.com/Nanromii/team_16_no_1/actions/runs/50475003850) cũng đạt `PHP lint` + `Frontend build`. CI này không chạy kiểm thử DB/nghiệp vụ.

### Quyết định gate và đồng bộ GitHub

| Issue | Tiên quyết đã đủ | Thao tác / kết quả |
|---|---|---|
| [#5](https://github.com/Nanromii/team_16_no_1/issues/5) | #4 + #10, **2/2** | Đã không còn label `blocked`, nhưng mục 10 vẫn ghi BLOCKED. Sửa thành **READY**, giữ hai ô dependency đã chọn; mục 11–13 vẫn chưa chọn. |
| [#9](https://github.com/Nanromii/team_16_no_1/issues/9) | #4 + #7 + #10, **3/3** | Chọn đúng ba ô dependency, đổi mục 10 thành **READY**, thêm bằng chứng và **gỡ label `blocked`**. Issue vẫn Open, chưa hoàn thành nghiệp vụ. Không cần chờ #5/#6/#8. |
| [#11](https://github.com/Nanromii/team_16_no_1/issues/11), [#12](https://github.com/Nanromii/team_16_no_1/issues/12) | #4 + #10, **2/2** mỗi Issue | Bỏ thông báo BLOCKED cũ ở mục 10, ghi gate đã đủ và công việc đã Completed. Giữ nguyên Closed, checklist nghiệp vụ, review và lịch sử. |
| [#6](https://github.com/Nanromii/team_16_no_1/issues/6) | **0/1**, #5 còn Open/chưa có PR nghiệp vụ | **Giữ Blocked** và ô #5 chưa chọn. Chỉ gỡ khi #5 đủ checklist + test + PR merged main + Closed. |
| [#13](https://github.com/Nanromii/team_16_no_1/issues/13) | #4/#7/#8/#10/#11/#12, **6/9** | **Giữ Blocked** và sáu ô đã chọn; chờ #5/#6/#9 đạt cả bốn điều kiện. Không bỏ dependency để làm ALL01 sớm. |

Quan hệ Issue Dependencies gốc của GitHub được giữ nguyên. Việc đọc code/kiểm tra hồi quy để cập nhật tài liệu **không phải bắt đầu ALL01** và không thay quy tắc tạo nhánh sau gate.

## 4. Kiểm tra chạy mới trong lần rà soát này

Chạy trên source `8e5935c`, chỉ dùng runtime portable có sẵn; không đổi runtime hệ thống, dependency, lockfile hoặc cấu hình DB.

| Kiểm tra | Kết quả mới |
|---|---|
| PHP 8.6.0, `php -n -l` cho PHP trong backend/tests/database | **20/20** file đạt: 14 backend, 5 test và 1 kiểm tra DB. Không thực thi truy vấn DB. |
| [Upload CLI](<../../tests/upload_check.php>) với PHP 8.6.0 + `fileinfo` | **48/48** đạt; các ảnh cleanup thử trong `web/avatar/` đã được dọn theo test. Lần gọi đầu lỗi nạp extension do quoting đường dẫn Windows; chạy lại từ thư mục runtime với `extension_dir=ext` đạt. Không sửa source để né lỗi. |
| Node 26.14.0, `node --test tests/api.test.js tests/classroom-state.test.js` trong frontend | **35/35** đạt: 26 client + 9 state phòng học, 0 fail/skipped. |
| `npm run build` bằng Node 26.14.0 | Vite 8.4.1 build thành công, **19 module**. Dùng dependency đã có; lần này **không chạy lại `npm ci`**. |
| DB/HTTP/Chrome, login và nộp checkpoint | **Không chạy mới** trong đợt audit tài liệu. Không dùng số liệu lịch sử làm kết quả mới; không sửa/xóa/import DB đang dùng, không tạo phiên hay endpoint test. |
| Tài liệu và đồng bộ GitHub | `git diff --check` đạt; **146** liên kết đường dẫn local trong 5 tài liệu tồn tại. Đọc lại #5/#9/#11/#12 xác minh mục 11–15 và trạng thái Open/Closed không đổi; #9 gate 3/3, không còn `blocked`; #6/#13 vẫn Open + `blocked`. |

Cách lặp lại kiểm tra frontend từ thư mục frontend:

```powershell
node --version # phải v26.14.0
node --test tests/api.test.js tests/classroom-state.test.js
npm run build
```

PHP: `php -n -l <file>` cho từng file; chạy `php tests/upload_check.php` khi runtime đã bật `fileinfo`. Nếu dùng PHP portable chưa có ini trên Windows, từ thư mục runtime có thể gọi `php.exe -n -d extension_dir=ext -d extension=fileinfo <đường-dẫn-tuyệt-đối-tới-test>`. Xem [thiết lập](<../development-setup.md>) và [hướng dẫn chạy lại từng checkpoint](<../../README.md#L224-L237>) trước test có DB.

## 5. Việc tiếp theo và checklist chưa được đóng

- [ ] **A / #5:** login/logout end-to-end theo Issue; B review. Đủ gate để bắt đầu, chưa phải In Progress chỉ từ audit này.
- [ ] **A / #6:** sau #5 Completed, xác minh lại bốn điều kiện rồi mới mở nhánh header/Home; B review.
- [ ] **B / #9:** bắt đầu từ main có B02; ghép POST vào cùng controller/model, giữ GET/DELETE, cập nhật `Allow` và test 405; C review. Không thêm gate B02 ↔ B03.
- [ ] **C:** hỗ trợ bàn giao No5/No6/options đã hoàn thành; theo dõi refresh CSRF/focus cùng A tại ALL01 sau gate, không tự đánh dấu đã khắc phục.
- [ ] **A/B/C / #13:** sau đủ 9/9 tiên quyết, kiểm tra login thật → header/menu → No2/No3/No5/No6 trên cùng bản `main`, thu hồi phiên, CSRF rotation, upload/rollback và hồi quy; không dùng fixture CLI làm bằng chứng login thật.
- [ ] **Môi trường / hồ sơ:** còn xác nhận chạy được trên máy từng thành viên, chuẩn bị demo và hồ sơ nộp; có SQL/fixture/CI không thay xác nhận này.
- [ ] **T2-06:** nhóm phải lưu bằng chứng gửi link repository + nhánh `main` cho giảng viên; audit không gửi thay và không xác nhận đã nộp.

Đã cập nhật CH-04 thành hoàn thành vì loại mẫu/max_hours đã được kiểm thử qua No5/No6 trong checkpoint được nghiệm thu; giữ các checkbox nghiệm thu/nộp toàn T2 chưa chọn. Xem [checklist chính](<../../PROGRESS.md>) và [bàn giao tiếp theo](<../team-handoff.md>).
