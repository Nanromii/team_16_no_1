# T2-C03 · No6 — Đăng ký loại thiết bị

[Issue #12](https://github.com/Nanromii/team_16_no_1/issues/12) · C — Vũ Quang Nam · review: A — Hoàng Lê Tuấn · **In Progress**. Kiểm thử local 17/12/2026 trên nhánh `feat/t2-c03-device-type-create`, tách từ `20d1d11` sau khi #4 và #10 đủ điều kiện. Chưa nghiệm thu chung với C02, chưa có review của A hoặc merge.

## Phạm vi và cách chạy

- [No6](../requirements/No1_muon_tra_thiet_bi.md#L605-L677), [hợp đồng](../api-contract.md#L185-L205), [Model](../../final-api/app/model/device_types.php), [Controller](../../final-api/app/controller/device_types.php), [Vue](../../final-frontend/src/views/DeviceTypeCreateView.vue). POST `/app/controller/device_types.php` nhận JSON `step`, `code`, `name`, `max_hours`, `description` (bỏ qua mô tả thì lưu chuỗi rỗng). Cả hai bước kiểm tra phiên admin A01 và `X-CSRF-Token` từ `GET session.php` qua C01.
- **Chỉ dùng bản sao tạm** của `final-api` ngoài repo. Tạo DB rỗng riêng `final_course_c03` theo [hướng dẫn seed](../../database/README.md), trỏ cấu hình DB của bản sao vào đó. Lần chạy này dùng MariaDB 10.4.32 trên loopback:3393, không sửa cấu hình starter. Dùng cùng PHP 8.6.0 với pdo_mysql, mbstring, curl và cùng `session.save_path` riêng cho CLI và cả hai worker. Không chạy song song với người dùng khác trên DB này: test khóa đọc bảng trong thời gian ngắn, ghi rồi dọn các mã ZA–ZE, không đặt lại AUTO_INCREMENT. Tài khoản test cần quyền LOCK TABLES và thấy các kết nối cùng tài khoản trong SHOW FULL PROCESSLIST.
- Từ thư mục gốc, đặt `$api` là đường dẫn tuyệt đối tới bản sao. Chạy mỗi worker ở một terminal, rồi [bộ kiểm tra CLI](../../tests/device_type_create_check.php) ở terminal thứ ba:

```powershell
php -S 127.0.0.1:8002 -t $api
php -S 127.0.0.1:18002 -t $api
php tests/device_type_create_check.php $api
```

- Với giao diện, chạy từ `final-frontend` khi cổng 5173 trống:

```powershell
npm ci
node --test tests/api.test.js
npm run build
$env:VITE_API_BASE_URL='http://127.0.0.1:8002/app/controller'
npm run dev
```

Mở `http://127.0.0.1:5173/#/device-types/create` trong browser context riêng. Khi chưa có A02, dùng cách tạo phiên của `fixture()` trong test: CLI lấy admin seed đang hoạt động qua `AuthModel`, gọi `auth_establish_admin_session`, chuyển cookie phiên vào context local trong bộ nhớ rồi `session_write_close()` trước request. Vue tự lấy CSRF từ session; không ghi cookie/token vào repo, không mở route tạo phiên. Đây **không phải** kiểm thử đăng nhập bằng mật khẩu.

## Đối chiếu kỳ vọng và kết quả

PHP lint 11/11 file API và 1 file test; **439 assertion đạt** trong bài HTTP/DB. Node 26.14.0, npm 11.21.3, Vue 3.5.47, Vite 8.4.1: `npm ci`, 26/26 test C01 và build 14 module đạt. Đã chạy Chrome headless với Playwright ngoài repo trên cùng API và DB.

| Ca thử | Kỳ vọng | Quan sát |
|---|---|---|
| Khách, user, thiếu/sai CSRF ở mỗi bước | 403, không ghi | Đạt cả hai bước; phép so sánh toàn bảng không thấy thay đổi |
| OPTIONS, PATCH, JSON lỗi/không phải object, nội dung quá lớn, sai Content-Type | 204, 405 kèm Allow, 400, 413, 415 | Đúng mã; lỗi theo envelope; `?id` 400, body `id` hoặc thiếu/sai `step` 422 |
| Mã trống/sai độ dài/chữ thường/số/Unicode/xuống dòng/trùng; tên rỗng, 51 ký tự, trùng | 422 đúng trường | Đạt; `Máy chiếu`, `MÁY CHIẾU`, `may chieu` đều xung đột theo collation DB |
| Giờ thiếu, 0, 169, 1.2, `8.0`, `8e0`, `"8"`, true, null, [], {}; mô tả 501 hoặc sai kiểu | 422 đúng trường, không ép kiểu | Đạt cả hai bước bằng JSON gửi trực tiếp, kể cả literal float và số mũ |
| `validate` với 1/8/168 | 200, `data={valid:true}`, không ghi | Đạt; snapshot bằng trước khi thử |
| `create` với tên 1/50 ký tự, giờ 1/168, mô tả thiếu/500 ký tự Unicode | 201, đúng bốn giá trị + id số, device_count = 0 | Đạt cả tạo trực tiếp; DB đúng giá trị, timestamp do server cấp, SQL +07:00 |
| Hai phiên cùng mã, rồi hai phiên cùng tên khác hoa/thường | Mỗi cặp chỉ tạo 1 bản ghi, không lộ lỗi SQL | Cả hai đã validate và có 2 INSERT đang chờ trước khi mở khóa; mỗi cặp 201 + 422 tương ứng `errors.code` hoặc `errors.name` |
| Chrome: vào form, xác nhận, sửa 8 → 168, đổi phiên cùng admin, kiểm tra lại, nhấn đăng ký hai lần | Giữ dữ liệu, không tự gửi lại, chỉ tạo 1 bản ghi | 403 khi token cũ; phục hồi form, xác nhận lại, một POST tạo 201; DB có đúng một YX, 168 giờ. Thông báo đúng và về `#/` |
| Chrome: phiên khác chiếm mã sau xác nhận | 422, quay về form với lỗi, không mất tên | Đạt. Ở 360 px không tràn ngang; văn bản chứa thẻ HTML không được thực thi |
| Chrome: mô phỏng mất mạng khi validate và response 200 khi create | Không báo thành công, giữ bản nháp | Đạt; hai ca này giả lập ở trình duyệt, không phải lỗi máy chủ thật |

Sau khi dọn các dòng test, [verify.sql](../../database/verify.sql) trả 21 loại, tất cả 9 chỉ số vi phạm bằng 0. Ảnh không chứa thông tin phiên: [nhập](no6/edit.png) · [xác nhận](no6/confirm.png) · [hoàn tất](no6/done.png) · [di động](no6/mobile.png).

## Bàn giao trước merge

- Review tĩnh độc lập đã dẫn đến hai sửa đổi: không khôi phục bản nháp cho admin khác và nhận diện đúng chỉ mục UNIQUE khi dòng gây lỗi 1062 vừa bị xóa. Đã chạy lại test; không tuyên bố đã tái hiện riêng việc xóa ngay sau INSERT hay đăng nhập admin thứ hai. Review này không thay review của A.
- **C02 (#11) dự kiến merge trước.** Cập nhật từ `main`, ghép hai file PHP cùng tên vào một Model và một dispatcher; giữ GET danh sách/chi tiết, DELETE và options của C02. Chỉ kiểm tra `id` như trên trong nhánh POST. Giữ cả hai view trong [App](../../final-frontend/src/App.vue), nối `#/device-types` với No5 và `#/device-types/create` với No6. Chạy lại test C02/C03, GET sau tạo, options, DELETE, build và CI trên commit đã ghép. Không lấy nguyên một phía khi xử lý conflict.
- A02/A03 chưa có trên base: khách/user hiện thấy thông báo quyền và nút kiểm tra lại phiên, breadcrumb danh sách về khung starter. ALL01 cần kiểm thử chuyển về đăng nhập, đăng nhập thật, menu và trang chủ đúng vai trò. Không mở khóa #13 chỉ vì C03 có PR.
