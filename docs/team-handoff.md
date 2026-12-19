# Bàn giao bộ nền và bắt đầu công việc A/B/C

## 1. Đã có và chưa có

**Đã chuẩn bị:** hướng dẫn chạy XAMPP/runtime đúng mốc; SQL 8 bảng nghiệp vụ + bảng API mẫu, dữ liệu giả và ảnh fixture; hợp đồng endpoint/JSON/lỗi/phân trang/session/quyền; kiểm tra kỹ thuật bộ nền. Xem [kết quả kiểm tra](<checkpoints/shared-foundation-check.md>).

**Completed:** [A01 · #4 — Auth/Session/CSRF](<checkpoints/t2-a01-auth-session.md>), [B01 · #7 — Upload ảnh](<checkpoints/t2-b01-image-upload.md>) và [C01 · #10 — API client Vue](<checkpoints/t2-c01-api-client.md>). Cả ba PR đã merge vào `main`, các Issue đã đóng và chủ repo đã xác nhận checklist, gồm cả bàn giao. Các hồ sơ trên phân biệt xác nhận này với kết quả local, review công khai và CI.

**Loại thiết bị — Completed:** [C02/No5](<checkpoints/t2-c02-device-type-search.md>) và [C03/No6](<checkpoints/t2-c03-device-type-create.md>) đã xử lý review A, ghép và kiểm thử lại ngày 19/12; PR #20/#19 đã merge, #11/#12 Closed, checklist lần lượt 29/29 và 28/28. Bản ghép `74ff41a` vào main sau required CI của `78600b2` xanh 2/2. Options của C dùng cho B; không tự tạo API danh mục trùng.

**Chưa nghiệm thu chung:** đăng nhập/đăng xuất, header và trang chủ theo vai trò, email nghiệp vụ, các API/màn hình còn lại và ALL01. `GET session.php` mở được phiên khách nhưng không xác thực mật khẩu.

## 2. Mỗi thành viên làm một lần

1. Đồng bộ `main` để lấy bộ nền, SQL, hợp đồng và ba phần dùng chung. Chỉ tạo nhánh công việc khi đủ điều kiện ở mục 3.
2. Làm theo [thiết lập môi trường](<development-setup.md>): đúng PHP/Node, XAMPP MySQL hoạt động, không tự hạ phiên bản để cài dependency.
3. Import [schema và seed](<../database/README.md>), chạy kiểm tra đọc và [cài ảnh fixture](<../database/fixtures/README.md>). Không import lên database có dữ liệu cần giữ.
4. Chạy frontend/PHP, gọi API mẫu; xác nhận bằng kết quả thực tế. Tài khoản demo chỉ có dữ liệu trong DB, **chưa đăng nhập được trước khi A làm login**.
5. Đọc [hợp đồng API](<api-contract.md>) và mảng phụ trách trong [phân công gốc](<requirements/assigne_list.md#L58-L92>). Báo ngay nếu thiếu trường/hợp đồng, không sửa API một mình rồi yêu cầu người khác đoán.
6. Bật email GitHub cho assignment/review và dùng đúng tài khoản; không chia sẻ password/token/SMTP với người khác qua source.

## 3. Việc tiếp theo sau khi đủ điều kiện

Đối chiếu từng tiên quyết trong [bảng Issue T2](<../PROGRESS.md>): hoàn tất checklist, có bằng chứng kiểm thử, PR đã merge vào `main` và Issue đã đóng. **Không tạo nhánh hay bắt đầu Model/form/validate khi còn thiếu điều kiện.**

**Ngày 19/12/2026:** #5, #8, #9 đủ tiên quyết. #11/#12 **Completed** sau review/test/merge/Closed, không thêm C02 làm gate bắt đầu của C03. #6 chờ #5; **#13 vẫn blocked** đến khi cả chín tiên quyết đủ checklist/test/merge/Closed.

| Người | Phạm vi tiếp theo | Đầu ra có thể kiểm tra |
|---|---|---|
| **A — Tuấn** | A02 #5 đăng nhập/đăng xuất, sau đó A03 #6 header/trang chủ theo vai trò | Login bằng admin/user seed, đổi token khi login/logout, chặn sai quyền và thu hồi phiên khi bị khóa |
| **B — Hằng** | B02 #8 và B03 #9: tìm kiếm, phân trang, đăng ký và xóa phòng học (No2/No3 T2) | Bộ lọc A5/T3/T4/T5, 10/20 dòng, 3 bước nhập/xác nhận/hoàn tất, ảnh đúng rule, chặn xóa phòng có lịch sử |
| **C — Nam** | C02 #11 và C03 #12: tìm kiếm/đăng ký/xóa loại (No5/No6 T2), dropdown loại | code/name unique, max_hours1–168, loại còn thiết bị không xóa; `device_type_options` dùng được cho B |

Mỗi người thực hiện trọn luồng Vue → PHP → DB, dùng chung kiểm tra quyền và CSRF; không tạo login giả hay bỏ quyền để demo. ALL01 #13 tích hợp sau khi đủ cả chín Issue cá nhân.

[B02 — No2](<checkpoints/t2-b02-classroom-search.md>) ([PR #22](https://github.com/Nanromii/team_16_no_1/pull/22)): `#/classrooms` dùng A01/C01. B03 cập nhật `main`, ghép POST validate/create bên cạnh GET/DELETE trong cùng controller/model, cập nhật `Allow` và test 405, chạy lại cả `#/classrooms` và `#/device-types`. Không đặt thêm gate B02 ↔ B03. ALL01 kiểm tra đăng nhập thật, menu và đổi phiên A02/A03.

## 4. Chủ sở hữu các phần dùng chung

| Phần | Người chính | Người sử dụng / lưu ý |
|---|---|---|
| PHP starter DB/JSON/CORS/validate mẫu | Giữ nguyên bộ giảng viên | Không viết lại hoặc sửa helper gốc để hợp thức hóa riêng một màn hình |
| [Auth, session và CSRF](<auth-integration.md>) | A | B/C dùng chung kiểm tra quyền phía server và cookie phiên. Login/logout thuộc A02 |
| Header/menu/avatar/logout/profile link Vue | A | Khung header thuộc A03; C ghép tổng quan admin ở T5 |
| [Upload một ảnh](<upload-integration.md>) | B | A/B dùng `avatar` cho user/phòng, B dùng `device` cho thiết bị, C dùng `borrow` cho mượn/trả |
| [API client Vue](<api-client.md>) | C | A/B dùng `fetch` qua client chung, gửi cookie, giữ CSRF trong bộ nhớ và đọc envelope/errors; A đã review, B đã nhận hướng dẫn theo xác nhận của chủ repo |
| Gửi mail nghiệp vụ | A | T4 mới cần; C batch NC dùng lại nếu chọn NC |
| SQL chung và thay đổi cấu trúc | C quản lý tích hợp, A/B chịu trách nhiệm phần mình | Thay đổi phá tương thích phải có PR/tài liệu trước khi ghép |

Đây là trách nhiệm nội bộ đã chốt cho phần dùng chung, không đổi điểm khối lượng/No màn hình của giảng viên. C chuẩn bị SQL không làm các chức năng của A/B được tính hoàn thành.

## 5. Nhánh, PR và điều kiện bàn giao

- Một task/nhánh nhỏ, ví dụ `feat/auth-session`, `feat/classroom-management`, `feat/device-type-management`; không cần ba nhánh cá nhân cố định.
- Commit theo Conventional Commits: `feat(auth): ...`, `feat(classrooms): ...`, `fix(...): ...`, `docs(...): ...`, `test(...): ...`; không tiền tố công cụ/assistant.
- PR nêu phạm vi/No màn hình, bước thử, case lỗi/quyền và ảnh hoặc kết quả kiểm tra. Không commit dependency build output, ảnh upload thật, secret hay dump database thật.
- `PHP lint`/`Frontend build` xanh là điều kiện kỹ thuật, không thay review/kiểm thử nghiệp vụ. Approval không bắt buộc; vẫn thực hiện review chéo **B review A, C review B, A review C**.
- Chỉ đánh dấu BB/NC hoàn thành khi chức năng đã chạy đúng và ghép nhánh chung; chuẩn bị schema/hợp đồng hoặc tạo nhánh không phải hoàn thành chức năng.

## 6. Những việc không cần làm ngay

Không framework PHP, ORM, Docker, CI mới, public deployment, chart, popup, nhiều ảnh, CSV, cron hay SMTP GitHub. Gửi email kích hoạt/reset thật thuộc nghiệp vụ T4 của A, không liên quan email thông báo GitHub đã cấu hình.
