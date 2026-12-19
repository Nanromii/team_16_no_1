# T2-B03 — No3: đăng ký phòng học

B — Vũ Thu Hằng (`Snowyn-856`); review chéo — C — Vũ Quang Nam (`Nanromii`).
[Issue #9](https://github.com/Nanromii/team_16_no_1/issues/9) · nhánh
[`feat/t2-b03-classroom-create`](https://github.com/Nanromii/team_16_no_1/tree/feat/t2-b03-classroom-create).

## Phạm vi

- [Controller](<../../final-api/app/controller/classrooms.php>) nhận `POST multipart`
  `/app/controller/classrooms.php` với `step=validate/create`, `name`, `building`,
  `description` và một `avatar`.
- [Model](<../../final-api/app/model/classroom.php>) ghi `name`, `building`,
  `description`, `avatar` bằng PDO và transaction; không thêm UNIQUE tên phòng.
- [Vue](<../../final-frontend/src/App.vue>) giữ ba bước nhập → xác nhận → hoàn tất,
  giữ input/File khi Sửa lại, xem avatar và dùng client C01.
- `validate` chỉ kiểm tra, không INSERT hoặc lưu file vĩnh viễn. `create` validate
  lại toàn bộ dữ liệu trước khi lưu.
- Dùng Auth A01, upload B01, client C01 và giữ GET/DELETE No2 trong cùng
  controller/model; không thêm gate B02.

## Kiểm tra hiện tại

- PHP lint: controller, model và helper classroom đạt.
- Transaction model: INSERT thành công được commit; lỗi sau INSERT được rollback
  và không còn bản ghi nửa chừng.
- `git diff --check` đạt với cấu hình CRLF của repository.
- Frontend build chưa chạy vì Node/npm không có trong PATH của môi trường hiện tại.
- HTTP/DB đầy đủ chưa chạy vì máy hiện tại không có MySQL/MariaDB đang lắng nghe
  cổng 3306 và chưa có `NO1_TEST_DSN`/`NO1_TEST_BASE_URL`.

## Harness No3

[tests/classroom_create_check.php](<../../tests/classroom_create_check.php>)
dùng DB riêng, PHP built-in server, session fixture A01 và CSRF thật. Harness
kiểm tra:

- validate không INSERT hoặc lưu avatar; create 201 trả public shape;
- rỗng, Unicode 100/101, mô tả 1000/1001, tòa sai, array/null, avatar thiếu,
  MIME/đuôi giả, script và file vượt 2 MiB;
- guest/user/thiếu/sai CSRF ở cả hai bước;
- missing/sai step, query `id`, POST `id/audit`, Content-Type 415 và
  `post_max_size` 413;
- trigger DB lỗi sau upload: không có record/ảnh rác và lỗi 500 không lộ SQL;
- GET detail/list và DELETE No2 sau create, cùng snapshot thư mục avatar.

Chạy trên bản sao API ngoài Git, dùng DB riêng:

```powershell
$env:NO1_TEST_DSN = 'mysql:host=127.0.0.1;port=43322;dbname=b03_test_local;charset=utf8mb4'
$env:NO1_TEST_BASE_URL = 'http://127.0.0.1:18222/app/controller/classrooms.php'
$env:NO1_TEST_USER = '<user>'
$env:NO1_TEST_PASS = '<pass>'
php tests/classroom_create_check.php <duong-dan-ban-sao-final-api>
```

Fixture session chỉ dùng cho test CLI local. Không tạo route HTTP cấp phiên,
không bypass quyền/CSRF và không coi fixture là login thật; ALL01 kiểm thử
login/password thật.

## Nghiệm thu

- [ ] Chưa đánh dấu Completed: cần chạy harness HTTP/DB đầy đủ, frontend build,
  Chrome Vue → PHP → DB và review/merge/Closed theo checklist.
- [x] Không thay schema/API/starter/helper C01; không thêm UNIQUE; không sửa
  No4/T4; không triển khai nhiều ảnh/popup/temp-upload token.
