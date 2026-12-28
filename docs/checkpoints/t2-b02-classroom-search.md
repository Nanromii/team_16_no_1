# T2-B02 — No2: tìm kiếm và quản lý danh sách phòng học

> **Cập nhật hiện hành T4:** PR56 đã merged main02ba1db / #41 Closed, CI main xanh, postmerge HTTP2641/browser49 PASS. [Chốt T4 và phạm vi sửa docs](<project-completion.md>). Các phần mang ngày/SHA cũ bên dưới là lịch sử, không phải việc T4 còn chờ. **Cập nhật T5-C01 — 28/12:** Tổng quan Admin đã triển khai/test trên [PR #70](https://github.com/Nanromii/team_16_no_1/pull/70), A đã review COMMENTED; bổ sung phòng thủ response và cấu hình test theo góp ý, chờ CI HEAD mới/merge/smoke/Closed. [Hồ sơ T5-C01](<t5-c01-admin-overview.md>); No15/profile và NC chưa triển khai. Không dùng kết quả T2/T4 bên dưới làm test mới T5.

> **Trạng thái cuối T2 (20/12/2026): Hoàn thành.** A/B/C đã nghiệm thu theo xác nhận chủ repo; [ALL01 / PR #31](<t2-integration.md>) chốt demo, UI/UX và hồi quy. Các bước/ảnh/số test bên dưới giữ theo thời điểm lịch sử; không phải checklist T2 còn chờ.

B — Vũ Thu Hằng (`Snowyn-856`); C review — Vũ Quang Nam (`Nanromii`). [Issue #8](https://github.com/Nanromii/team_16_no_1/issues/8) · [PR #22](https://github.com/Nanromii/team_16_no_1/pull/22) · [đặc tả No2](<../requirements/No1_muon_tra_thiet_bi.md#L306-L375>).

## Phạm vi và checklist triển khai

- [x] [Model](<../../final-api/app/model/classroom.php>) nhận PDO, prepared statements, đếm trước LIMIT, bind số nguyên, `id DESC`, không đọc request hay gửi JSON.
- [x] [Controller](<../../final-api/app/controller/classrooms.php>) dùng A01, envelope và allowlist theo method/mode; GET danh sách hoặc chi tiết, DELETE bắt buộc admin + CSRF. Xem [hợp đồng API](<../api-contract.md#L147-L157>).
- [x] Chặn mọi lịch sử mượn kể cả đã trả, giữ FK RESTRICT. Chỉ dọn basename upload sau khi xóa thành công và không còn tham chiếu từ phòng hoặc user.
- [x] [Vue No2](<../../final-frontend/src/views/ClassroomListView.vue>) tại `#/classrooms`, dùng client C01. [State](<../../final-frontend/src/composables/classroomState.js>) tách bộ lọc đang nhập/đã áp dụng, giữ trang và số dòng khớp dữ liệu, hủy hiệu lực request khi rời màn hình, xóa dữ liệu khi mất quyền.
- [x] Rà diff với `main` (`0d6407c`): chưa có POST B03 để ghép. B03 #9 thêm POST validate/create vào cùng controller/model, cập nhật `Allow` và ca sai method khi ghép, giữ GET/DELETE. Không thêm gate, đổi schema/UNIQUE, starter hay CI. Nút Sửa chỉ dành chỗ cho No4/T4.

## Bằng chứng kiểm thử ngày 19/12/2026 (UTC+7)

C kiểm tra trên bản sửa sau `b1914df`, Windows, PHP 8.2.12, MariaDB 10.4.32 riêng, Node 26.14.0, Vite 8.4.1 và Chrome 159 (Playwright). PHP lint local đạt; `npm ci` và `npm run build` đạt. CI chỉ lint/build, không thay các ca nghiệp vụ bên dưới.

| Ca kiểm tra | Kỳ vọng | Kết quả thực tế |
|---|---|---|
| [Harness CLI](<../../tests/classroom_check.php>) | Không có DSN/URL phải dừng; khi cấu hình đúng, CLI và HTTP cùng thấy marker trước DELETE | Đạt cả hai; **52/52** gồm HTTP/DB và probe helper. Sau dọn: 21 phòng, 21 giao dịch, không còn trigger test. |
| Seed, phân trang và chi tiết | 10/20 dòng, STT theo offset, phòng public đúng kiểu; API không tự đổi trang | 10+10+1 hoặc 20+1; Chrome trang 2 bắt đầu STT 11/21. `page=100` trả 200, `items=[]`, page 100. |
| Tìm kiếm | Tòa AND (tên OR mô tả), Unicode, q trống, ký tự literal, không có kết quả | Đạt cả `%`, `_`, `!`; không lọt mô tả khác tòa. Chrome `A5` + `phân trang` có 6 phòng, từ khóa không khớp có 0. |
| Validate / HTTP | 422 sai kiểu, tòa, q >100, phân trang, query lạ; 404 ID không tồn tại | Đạt GET/DELETE; POST 405 `Allow: GET, DELETE`, OPTIONS 204 rỗng. |
| Quyền và CSRF | Guest/user bị chặn; thiếu/sai token không được xóa | 403, giữ DB/ảnh. Chrome mất phiên ở GET hoặc DELETE: ẩn dữ liệu admin, khóa thao tác. |
| Hủy / đồng ý | Hủy không gửi DELETE; đồng ý tải lại đúng bộ lọc và trang | Chrome hủy giữ 21 phòng, 0 DELETE. Với 11 phòng tạm, xóa dòng duy nhất trang 2 trả 200 `data=null`, DB còn 10; Vue về trang 1, STT 1, không áp từ khóa nháp. |
| Đang mượn, đã trả, phát sinh lịch sử sau kiểm tra | 409, giữ phòng và ảnh | Đạt với phòng 1 và 3, đúng thông báo No2; trigger `BEFORE DELETE` kiểm tra nhánh FK 1451. |
| Dọn ảnh | Giữ seed/default, tên không hợp lệ, ảnh dùng chung; chỉ xóa ảnh riêng | Đạt cả tham chiếu user và phòng. Probe lỗi lookup/unlink ghi log và trả pending. Thử HTTP riêng khi khóa tệp trên Windows: **202**, `data.cleanup=pending`, DB mất phòng, tệp còn; mở khóa và dọn fixture sau kiểm tra. |
| Lỗi kết nối | Không lộ SQL, đường dẫn, stack | Đổi tạm cổng DB trên bản sao: Chrome nhận 500 JSON, chỉ hiển thị thông báo chung; khôi phục cổng và tải lại thành công. |
| [Test client](<../../final-frontend/tests/api.test.js>) + [state](<../../final-frontend/tests/classroom-state.test.js>) | Không ghi đè bằng GET cũ, không xóa lặp, không tải lại khi rời màn hình; phân biệt xóa thành công nhưng reload lỗi | **35/35** (26 + 9), gồm rollback bộ lọc/số dòng khi GET thất bại, 403 CSRF và cảnh báo cleanup. |
| Chrome Vue → PHP → DB | Không tràn cả trang ở 375 px, chuyển màn hình không giữ dữ liệu cũ | Bảng cuộn ngang riêng ở 375×812; `#/classrooms` → `#/device-types` (10 dòng) → `#/classrooms` tải mới, không lỗi JS. |

**Xử lý 202:** không gửi lại DELETE. Dùng log server xác định basename upload, kiểm tra lại cả `users.avatar` và `classrooms.avatar` trước khi dọn thủ công trong `web/avatar/`. Nếu còn tham chiếu, chưa xác minh được hoặc không phải tên upload hợp lệ thì giữ tệp. Không có tác vụ dọn tự động.

## Chạy lại trên môi trường riêng

1. Cần PHP CLI có `pdo_mysql`, `mbstring`, JSON, session, HTTP stream và DB hỗ trợ trigger. Tạo **DB trống riêng** `b02_test_local` trên MariaDB local tách biệt (ví dụ cổng 43322); không dùng DB làm việc. Từ gốc repo chạy PowerShell, thay user local và nhập mật khẩu khi được hỏi:

```powershell
$dbargs = @('-h127.0.0.1','-P43322','-u<user>','-p','--default-character-set=utf8mb4','b02_test_local')
mysql @dbargs -e 'source database/schema.sql'
mysql @dbargs -e 'source database/seed.sql'
mysql @dbargs -e 'source database/verify.sql'
```

2. Sao chép `final-api/` và `tests/` thành hai thư mục ngang hàng ngoài Git. **Chỉ trong bản sao** cấu hình [db.php](<../../final-api/app/common/db.php>) đúng host/cổng/DB/tài khoản test; starter không đọc `NO1_TEST_DSN`. Server và CLI dùng chung `web/avatar/` của bản sao và cùng `session.save_path` riêng có quyền ghi. Từ thư mục chứa hai bản sao, chạy ở hai terminal:

```powershell
# Terminal 1
php -S 127.0.0.1:18222 -t final-api

# Terminal 2: đặt NO1_TEST_USER và NO1_TEST_PASS cục bộ nếu cần
$env:NO1_TEST_DSN = 'mysql:host=127.0.0.1;port=43322;dbname=b02_test_local;charset=utf8mb4'
$env:NO1_TEST_BASE_URL = 'http://127.0.0.1:18222/app/controller/classrooms.php'
php tests/classroom_check.php
```

3. Trong `final-frontend/` của repo, dùng Node 26.14.0:

```powershell
npm ci
node --test tests/api.test.js tests/classroom-state.test.js
npm run build
$env:VITE_API_BASE_URL = 'http://127.0.0.1:18222/app/controller'
npm run dev -- --host 127.0.0.1 --port 5173 --strictPort
```

4. Mở `http://127.0.0.1:5173/#/classrooms`. Kiểm tra guest trước. Khi chưa có A02, dùng CLI ngoài web root gọi `auth_establish_admin_session` với admin seed từ DB test, dùng phiên sau khi đổi ID trong trình duyệt thử riêng. C01 lấy CSRF thật qua `session.php`. Không tạo endpoint cấp phiên, không chia sẻ cookie/token/log thô. Chạy các ca Chrome trong bảng, dọn phiên, bản ghi, tệp và DB thử sau khi xong.

## Nghiệm thu

- [x] C review, đối chiếu DB, quyền, validation, lịch sử, ảnh và kết quả Vue → PHP → DB trên bản sửa.
- [x] [CI `23a4f33`](https://github.com/Nanromii/team_16_no_1/actions/runs/50473433775): PHP lint và Frontend build đạt; 6/6 thảo luận đã giải quyết, C approved.
- [x] **Completed** ngày 19/12/2026: PR #22 đã merge vào `main` tại [`71fac75`](https://github.com/Nanromii/team_16_no_1/commit/71fac75f3a10d9e44d51bdd82b103a50b4b80309), cùng nội dung với head đã kiểm tra; #8 tự đóng. Xem [tiến độ và điều kiện ALL01](<../../PROGRESS.md#L190-L202>).

**Cập nhật 20/12:** B03 và A02/A03 đã merge; No2 dưới Header dùng login thật, không cần phiên fixture cho demo. Chạy lại **52/52 HTTP/DB**, Chrome No3 login thật tạo hai phòng và No2 tìm thấy DB, shell 39/39 đạt. Fixture CLI ở hướng dẫn cũ chỉ là lịch sử trước A02. **ALL01 #13 đã hoàn thành nghiệm thu A/B/C**, có kết quả demo và UX cuối ở [biên bản](<t2-integration.md>); [audit](<t2-readiness-audit.md>) giữ test lịch sử.
