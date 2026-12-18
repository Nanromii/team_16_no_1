# T2-B02 — Bằng chứng No2 quản lý phòng học

B — Vũ Thu Hằng (`Snowyn-856`). Issue [#8](https://github.com/Nanromii/team_16_no_1/issues/8) chưa Closed; chưa có PR merge vào `main`. Tài liệu này ghi nhận bằng chứng local, không phải nghiệm thu cuối.

## Gate và phạm vi

- Gate: A01 Auth/Session/CSRF và C01 API client; không dùng B03 làm gate.
- [Controller](<../../final-api/app/controller/classrooms.php>): `GET` danh sách/chi tiết và `DELETE` xóa phòng.
- [Model](<../../final-api/app/model/classroom.php>): PDO prepared statements, lọc/đếm/phân trang, chi tiết, kiểm tra lịch sử và xóa.
- [Vue](<../../final-frontend/src/App.vue>): tòa nhà/từ khóa, số kết quả, STT offset, 10/20 dòng, phân trang và xác nhận xóa.
- Không POST tạo/sửa, không No4, không thêm UNIQUE tên phòng, không thêm login giả hoặc endpoint bypass quyền.

## Môi trường thực tế

- PHP local **8.0.30** cho HTTP; chưa chạy CI PHP 8.6.0 của commit/PR.
- Node **26.14.0**, npm **11.21.3**.
- MariaDB **10.4.32**, database local riêng `final_course`.
- Import `schema.sql` → `seed.sql` → `verify.sql`.
- Fixture Admin A01/CSRF chỉ dùng trong test harness local; không tạo route login/test mode.

## Kết quả kiểm thử thực tế

| Kiểm tra | Actual |
|---|---|
| Database | 21 phòng seed ban đầu; test dọn dữ liệu tạm, còn 20 phòng seed |
| Danh sách | Default 10, chọn 20, trang 2/STT 11–20, `total=20`, `total_pages=2` |
| Lọc | `building=A5&q=01` trả đúng phòng 01; kết hợp mô tả và tòa trả đúng |
| Literal | `q=100%_` dùng escape `%`, `_`, `!`; không coi wildcard |
| Trang vượt cuối | `page=100&per_page=10` trả `items=[]`, giữ `pagination.page=100` |
| Validate | building sai, `q[]=x`, `per_page=5`, `id[]=1` → 422; POST → 405 + `Allow: GET, DELETE` |
| Quyền/CSRF | Không session → 403; DELETE thiếu/sai CSRF → 403 |
| Xóa lịch sử | Phòng id 1 có transactions → 409, dữ liệu và avatar giữ nguyên |
| Xóa hợp lệ | Phòng không có lịch sử → 200 + `data:null`, DB/API không còn bản ghi |
| Avatar | Chỉ dọn basename server sinh khi không còn phòng khác tham chiếu; seed/mặc định không dọn |
| Vue/browser | Lọc, đổi 10/20, chuyển trang, Cancel không gửi DELETE, OK xóa/409, clamp trang sau xóa và 500 an toàn |
| Test CLI | [classroom_check.php](<../../tests/classroom_check.php>) **35/35**, HTTP GET/DELETE + DB + fixture A01/CSRF |
| Frontend | `node --test tests/api.test.js` **26/26 đạt**; `npm run build` exit 0 |
| PHP | `php -n -l` toàn bộ `final-api` đạt |

## Checklist theo Issue

### Triển khai

- [x] Model nhận PDO; không đọc `$_GET`/`$_POST` hoặc gửi JSON.
- [x] Controller dùng `api_init`, envelope chuẩn và prepared statements trong Model.
- [x] `GET classrooms.php` hỗ trợ danh sách hoặc chi tiết theo `id`.
- [x] [Test CLI](<../../tests/classroom_check.php>) chạy HTTP thật với DB và fixture session A01/CSRF.
- [x] `building` bỏ trống = không lọc; chỉ nhận `A5`, `T3`, `T4`, `T5`.
- [x] `q` trim, UTF-8, tối đa 100 ký tự; tìm `name` hoặc `description`.
- [x] LIKE escape literal `%`, `_`, `!`.
- [x] Bộ lọc kết hợp dùng `building = ... AND (name LIKE ... OR description LIKE ...)`.
- [x] Mặc định `page=1`, `per_page=10`; chỉ nhận 10 hoặc 20.
- [x] `page` nguyên dương <= 1,000,000; `LIMIT/OFFSET` bind integer.
- [x] `ORDER BY id DESC`; tổng đếm trước LIMIT và `total_pages >= 1`.
- [x] Trả `data.items`/`data.pagination` và phòng public `{id,name,building,description,avatar}`.
- [x] `GET?id` đúng kiểu trả chi tiết; ID sai kiểu → 422; ID không tồn tại → 404.
- [x] Vue có tòa nhà, từ khóa, số kết quả, STT `offset+index+1`, tên/tòa/mô tả/thao tác.
- [x] Đổi lọc/số dòng reset Vue về trang 1.
- [x] Trang vượt cuối backend trả `items=[]`, giữ `pagination.page`; Vue chủ động chọn trang hợp lệ.
- [x] Hộp thoại xác nhận tiếng Việt có tên/tòa phòng.
- [x] Cancel không gửi DELETE; browser thật xác nhận 0 request DELETE.
- [x] OK gửi DELETE qua C01 rồi tải lại danh sách.
- [x] Kiểm tra `transactions.classroom_id` trước xóa; có lịch sử → 409 đúng message.
- [x] FK RESTRICT giữ nguyên; lỗi cạnh tranh FK 1451 chuyển sang 409 nghiệp vụ.
- [x] GET/DELETE Admin-only bằng A01 phía server.
- [x] DELETE yêu cầu CSRF; trả 200 + `data:null`, không trả 204.
- [x] Không cho phiên user thao tác; controller dùng `require_admin`.
- [x] Không thêm UNIQUE tên phòng; không nhận `created`/`updated` từ client.
- [x] Không sửa helper/CI/schema/starter; không tự thêm dependency B01.
- [x] Không POST tạo/sửa và không triển khai No4.
- [x] DELETE hợp lệ dọn đúng avatar server sinh khi không còn phòng khác tham chiếu.
- [x] Không dọn avatar trước commit DB, khi 409/rollback hoặc ảnh seed/mặc định.

### Kiểm thử và nghiệm thu còn chờ

- [x] 21 phòng seed: default 10, chọn 20, trang 2/STT/total đúng.
- [x] Tìm name/description, kết hợp tòa, q rỗng và ký tự `%`, `_`, `!`.
- [x] Unicode, không có kết quả và mô tả-only với tòa không khớp có bằng chứng trong test CLI.
- [x] building sai, q array, per_page 5/100, ID array, sai method 405/Allow.
- [x] q > 100, page 0/float/array, ID 0/float có bằng chứng trong test CLI.
- [x] Cancel không đổi DB; browser thật xác nhận không phát sinh DELETE.
- [x] Xóa phòng local không có lịch sử thành công 200/null và reload đúng.
- [x] Phòng có lượt đã trả và đang mượn đều trả 409 trong test CLI.
- [x] Không session → 403; CSRF thiếu/sai → 403.
- [x] Sai role user bị 403 trong test CLI.
- [x] Lỗi 500 hiển thị message công khai an toàn, không lộ SQL/path/stack qua browser mock.
- [ ] C review trọn luồng và đối chiếu DB chưa có.
- [x] ID đúng kiểu không tồn tại → 404.
- [x] `page=100` trả items rỗng và giữ page 100.
- [x] Sau xóa dòng cuối trang, Vue tự tải trang hợp lệ; browser thật xác nhận page 2 → page 1.
- [x] Fixture session local dùng Auth A01/CSRF thật; không route HTTP tạo phiên.
- [ ] Login thật sẽ được ALL01 test sau A02/A03.
- [x] Test CLI `classroom_check.php` đạt **35/35**; PHP lint toàn bộ `final-api` đạt.
- [ ] Review theo phụ trách C, phản hồi review được giải quyết.
- [ ] CI `PHP lint`/`Frontend build` của commit PR đạt.
- [ ] PR liên kết Issue đã merge vào `main`.
- [ ] Issue #8 đã Closed.

## Acceptance Criteria — còn chờ

- [x] Danh sách/tìm/lọc/phân trang/xóa chạy thật Vue → PHP → MariaDB local.
- [x] JSON contract đúng, không hardcode dữ liệu UI.
- [x] Không thay schema/kiến trúc/API/starter/CI hoặc mở rộng T4/T5.
- [ ] C review trọn luồng và phản hồi review đã giải quyết.
- [ ] PR/CI/main/Issue Closed đủ điều kiện mới ghi Completed.

Checklist này ghi nhận bằng chứng trong tài liệu, không thay checklist trên GitHub. Xem [điều kiện bắt đầu các Issue phụ thuộc](<../../PROGRESS.md>).
