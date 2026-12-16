# Bàn giao bộ nền và bắt đầu công việc A/B/C

## 1. Đã có và chưa có

**Đã chuẩn bị:** hướng dẫn chạy XAMPP/runtime đúng mốc; SQL 8 bảng nghiệp vụ + bảng API mẫu, dữ liệu giả và ảnh fixture; hợp đồng endpoint/JSON/lỗi/phân trang/session/quyền; kiểm tra kỹ thuật bộ nền. Xem [kết quả kiểm tra](<checkpoints/shared-foundation-check.md>).

**Chưa triển khai:** đăng nhập, auth/CSRF phía server, email nghiệp vụ, upload, API CRUD No1 và các màn hình. Lớp gọi API Vue đang bàn giao qua T2-C01: [cách dùng cho A/B](<api-client.md>), [kết quả kiểm thử và phần còn chờ](<checkpoints/t2-c01-api-client.md>); chưa nghiệm thu/merge. Các endpoint trong tài liệu hợp đồng là tên đã chốt để thành viên thực hiện, không phải tính năng đã chạy. Không cần thành viên tự thiết kế lại database hoặc tự đặt JSON khác.

## 2. Mỗi thành viên làm một lần

1. Lấy nhánh bộ nền được bàn giao; sau khi PR bộ nền được merge, đồng bộ `main` rồi tạo nhánh task từ main mới nhất. Khi chưa merge, không giả định clone main đã có SQL/hợp đồng.
2. Làm theo [thiết lập môi trường](<development-setup.md>): đúng PHP/Node, XAMPP MySQL hoạt động, không tự hạ phiên bản để cài dependency.
3. Import [schema và seed](<../database/README.md>), chạy kiểm tra đọc và [cài ảnh fixture](<../database/fixtures/README.md>). Không import lên database có dữ liệu cần giữ.
4. Chạy frontend/PHP, gọi API mẫu; xác nhận bằng kết quả thực tế. Tài khoản demo chỉ có dữ liệu trong DB, **chưa đăng nhập được trước khi A làm login**.
5. Đọc [hợp đồng API](<api-contract.md>) và mảng phụ trách trong [phân công gốc](<requirements/assigne_list.md#L58-L92>). Báo ngay nếu thiếu trường/hợp đồng, không sửa API một mình rồi yêu cầu người khác đoán.
6. Bật email GitHub cho assignment/review và dùng đúng tài khoản; không chia sẻ password/token/SMTP với người khác qua source.

## 3. Phân việc đầu tiên có thể giao

Mỗi người thực hiện trọn luồng Model/PHP/Vue của mảng mình, không chia một người chỉ frontend và một người chỉ backend.

| Người | Việc đầu tiên | Đầu ra có thể kiểm tra |
|---|---|---|
| **A — Tuấn** | Session/login/logout và kiểm tra quyền dùng chung; khung header/trang chủ theo role | Login bằng admin/user seed; sai role bị chặn phía server; status khóa có hiệu lực request sau; session/CSRF khớp hợp đồng |
| **B — Hằng** | Tìm kiếm, phân trang, đăng ký và xóa phòng học (No2/No3 T2); phần upload BB dùng chung | Bộ lọc A5/T3/T4/T5, 10/20 dòng, 3 bước nhập/xác nhận/hoàn tất, ảnh đúng rule, chặn xóa phòng có lịch sử |
| **C — Nam** | Tìm kiếm/đăng ký/xóa loại (No5/No6 T2), dropdown loại và lớp API Vue dùng chung | code/name unique, max_hours1–168, loại còn thiết bị không xóa; `device_type_options` dùng được cho B; wrapper giữ envelope/credentials/CSRF |

Khi A chưa xong auth, B/C có thể làm Model/validate/form dựa dữ liệu local và test hàm, nhưng **không merge endpoint công khai bỏ quyền hoặc tạo login giả**. Tích hợp auth ngay khi A bàn giao; demo T2 phải chạy thật Vue→PHP→DB.

## 4. Chủ sở hữu các phần dùng chung

| Phần | Người chính | Người sử dụng / lưu ý |
|---|---|---|
| PHP starter DB/JSON/CORS/validate mẫu | Giữ nguyên bộ giảng viên | Không viết lại hoặc sửa helper gốc để hợp thức hóa riêng một màn hình |
| `auth.php`, session/CSRF/login/logout | A | B/C dùng cùng kiểm tra quyền và cookie session |
| Header/menu/avatar/logout/profile link Vue | A | C ghép tổng quan admin ở T5 |
| Upload ảnh | B | A avatar; B phòng/thiết bị; C mượn/trả; giới hạn ảnh theo từng mảng |
| [api.js](<../final-frontend/src/services/api.js>) | C | Native fetch, credentials include, CSRF trong bộ nhớ, giữ envelope/errors; [hướng dẫn T2-C01](<api-client.md>), chờ A review/B tiếp nhận |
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
