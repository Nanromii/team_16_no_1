# T2-B02 — Bằng chứng No2 quản lý phòng học

B — Vũ Thu Hằng (`Snowyn-856`). Issue [#8](https://github.com/Nanromii/team_16_no_1/issues/8) vẫn mở; PR [#22](https://github.com/Nanromii/team_16_no_1/pull/22) chưa merge. Tài liệu này phân biệt bằng chứng commit cũ, code hiện tại và ca chưa chạy.

## Phạm vi và trạng thái

- [Controller](<../../final-api/app/controller/classrooms.php>): `GET` danh sách/chi tiết, `DELETE`, allowlist query, cleanup sau commit.
- [Model](<../../final-api/app/model/classroom.php>): PDO prepared statements, lọc/phân trang, lịch sử, xóa và tham chiếu avatar `users` + `classrooms`.
- [Vue](<../../final-frontend/src/App.vue>) + [classroomState](<../../final-frontend/src/composables/classroomState.js>): filter draft/applied, snapshot request, 403, pagination, xác nhận xóa.
- [Harness CLI](<../../tests/classroom_check.php>): opt-in DB/base URL, namespace/session/file riêng, 52 checks.
- Không POST tạo/sửa, không No4, không thêm B01 gate, schema, login giả hoặc endpoint bypass.

## Môi trường và bằng chứng thực tế

| Kết quả | Actual |
|---|---|
| PHP local | `PHP 8.0.30`; lint controller/model/test đạt. Không tuyên bố runtime CI 8.6.0. |
| Node | Không có `node` trong môi trường hiện tại; chưa chạy test frontend/build. |
| DB/API HTTP | Chưa chạy vì chưa có `NO1_TEST_DSN` và `NO1_TEST_BASE_URL`; harness từ chối mặc định. |
| Reviewer commit cũ | Trên commit `b84c047`, reviewer ghi 35/35 HTTP/DB, PHP 8.2.12 và Node 24.22.3; không dùng làm CI/code hiện tại. |
| Code hiện tại | PHP lint/probe cleanup lookup/unlink đạt; chưa chạy HTTP/DB hoặc Node. |
| CI head code mới nhất | [Run 50461190442](https://github.com/Nanromii/team_16_no_1/actions/runs/50461190442) tại SHA `8f4a447`: `PHP lint` + `Frontend build` success. Không chạy HTTP/DB hoặc Node test. |

## Chạy lại đầy đủ

### 1. PHP và database

```powershell
php -v
php -m
php -n -l final-api/app/controller/classrooms.php
php -n -l final-api/app/model/classroom.php
php -n -l tests/classroom_check.php
```

`pdo_mysql`, `mbstring`, `json` phải có; `session.save_path` của server và CLI phải cùng một thư mục có quyền ghi. Tạo database trống riêng, không dùng `final_course`:

```sql
CREATE DATABASE b02_test_<run_id>
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Import theo thứ tự:

```powershell
mysql -u <user> -p b02_test_<run_id> < database/schema.sql
mysql -u <user> -p b02_test_<run_id> < database/seed.sql
mysql -u <user> -p b02_test_<run_id> < database/verify.sql
```

Chỉ copy ảnh fixture vào `final-api/web/avatar/` khi API dùng đúng thư mục. Không dọn ảnh fixture có sẵn; harness chỉ dọn file tạo theo namespace run.

### 2. API local ngoài Git

Không commit secret. Chạy server với biến môi trường local; `NO1_DB_DSN` phải trỏ đúng DB test:

```powershell
$env:NO1_DB_DSN = 'mysql:host=127.0.0.1;port=3306;dbname=b02_test_<run_id>;charset=utf8mb4'
$env:NO1_DB_USER = '<local-user>'
$env:NO1_DB_PASS = '<local-password>'
php -S 127.0.0.1:8000 -t final-api
```

Nếu dùng Apache/XAMPP, đặt cùng ba biến trong cấu hình local ngoài Git. `NO1_TEST_DSN` của CLI phải cùng database:

```powershell
$env:NO1_TEST_DSN = $env:NO1_DB_DSN
$env:NO1_TEST_USER = $env:NO1_DB_USER
$env:NO1_TEST_PASS = $env:NO1_DB_PASS
$env:NO1_TEST_BASE_URL = 'http://127.0.0.1:8000/app/controller/classrooms.php'
php tests/classroom_check.php
```

Harness từ chối khi thiếu `NO1_TEST_DSN`/`NO1_TEST_BASE_URL`. Nó tạo namespace, id, file, session riêng và chỉ dọn tài nguyên lần chạy đó. Chạy HTTP phải được xác nhận cùng DB bằng marker namespace; không dựa vào tên DB ở log.

### 3. Frontend

```powershell
Set-Location final-frontend
$env:VITE_API_BASE_URL = 'http://127.0.0.1:8000/app/controller'
npm ci
node --test tests/api.test.js tests/classroom-state.test.js
npm run build
```

`VITE_API_BASE_URL` chỉ dùng cho local; không commit `.env`/secret. Browser thật cần mở `http://127.0.0.1:5173/#/classrooms`, login admin thật ở ALL01.

## Bước thử / expected / actual

| Bước thử | Expected | Actual |
|---|---|---|
| Chạy harness không opt-in | Từ chối, không nối DB/default URL | Đạt: error yêu cầu `NO1_TEST_DSN` + `NO1_TEST_BASE_URL` |
| `GET page=100` | 200, `items=[]`, giữ page 100 | Chưa chạy trên code hiện tại; đã bổ sung request |
| GET list/detail query lạ | 422 trước side effect | Chưa chạy HTTP; code allowlist đã bổ sung |
| DELETE query lạ/id sai | 422/404, DB/avatar giữ | Chưa chạy HTTP; regression đã bổ sung |
| OPTIONS | 204, body rỗng | Chưa chạy HTTP; regression đã bổ sung |
| POST | 405 + `Allow: GET, DELETE` | Chưa chạy HTTP; helper trả headers đã bổ sung |
| Guest/user DELETE | 403, DB/avatar giữ | Chưa chạy HTTP; regression đã bổ sung |
| Avatar user+phòng/shared | Chỉ dọn khi không còn tham chiếu | Chưa chạy HTTP; regression đã bổ sung |
| Lookup/unlink sau DELETE | 202 cleanup pending, không trả 500 thuần túy | Probe helper đạt; chưa chạy HTTP |
| FK race sau confirm | 409, DB/avatar giữ | Chưa chạy HTTP; trigger regression đã bổ sung |
| Stale response / loading | Response mới nhất thắng; loading đúng | Test mới chưa chạy vì Node unavailable |
| Draft filter → page/delete | Không áp draft; search reset page 1 | Test mới chưa chạy vì Node unavailable |
| Reload/DELETE 403 | Xóa data admin, chặn thao tác, hướng dẫn phiên | Test mới chưa chạy vì Node unavailable |
| Browser Cancel/đổi trang/500/clamp | Không phát DELETE khi Cancel; UI an toàn | Chưa có browser thật/log; giữ `[ ]` |

## Checklist theo Issue

### Triển khai

- [x] Model nhận PDO; không đọc request hoặc gửi JSON.
- [x] Controller `GET` list/detail và `DELETE`, envelope, prepared statements.
- [x] Allowlist theo method/mode trước auth/side effect.
- [x] Avatar bảo vệ tham chiếu `users`/`classrooms`, basename server và seed/default.
- [x] Cleanup sau DELETE trả recovery pending; UI reload và không retry blind.
- [x] Vue tách draft/applied, revision snapshot, 403 ẩn data admin.
- [x] Không POST tạo/sửa, No4, schema, login giả hoặc B01 gate.

### Kiểm thử và nghiệm thu còn chờ

- [ ] Harness 52/52 chạy HTTP → PHP → MariaDB trên DB riêng.
- [ ] Frontend `api.test.js` + `classroom-state.test.js` chạy Node.
- [ ] Frontend build chạy trên Node 26.14.0.
- [ ] Browser thật: Cancel, đổi trang, 500, clamp, 403, mobile.
- [ ] Login thật admin/user qua ALL01.
- [ ] C review trọn luồng và đối chiếu DB.
- [x] CI của head code mới nhất: [run 50461190442](https://github.com/Nanromii/team_16_no_1/actions/runs/50461190442), SHA `8f4a447`; `PHP lint` + `Frontend build` success. Không dùng CI `b84c047`.
- [ ] PR merge vào `main`, Issue #8 Closed.

## Kết luận

Code/test hiện tại đã bổ sung các finding, nhưng chưa phải nghiệm thu. Hãy ghi `actual` sau khi chạy từng lệnh; không suy ra từ code hoặc CI. B02 vẫn **In Progress**. B03 sẽ ghép POST vào cùng controller/model sau khi cập nhật `main` và chạy hồi quy `#/classrooms` + `#/device-types`; A03/ALL01 chịu trách nhiệm login thật/header.
