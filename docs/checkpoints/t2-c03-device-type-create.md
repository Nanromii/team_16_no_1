# T2-C03 · No6 — Đăng ký loại thiết bị

> **Cập nhật hiện hành T4:** PR56 đã merged main02ba1db / #41 Closed, CI main xanh, postmerge HTTP2641/browser49 PASS. [Chốt T4 và phạm vi sửa docs](<project-completion.md>). Các phần mang ngày/SHA cũ bên dưới là lịch sử, không phải việc T4 còn chờ. **Cập nhật T5-C01 — 28/12:** Tổng quan Admin đã triển khai/test trên [PR #70](https://github.com/Nanromii/team_16_no_1/pull/70), A đã review COMMENTED; bổ sung phòng thủ response và cấu hình test theo góp ý, chờ CI HEAD mới/merge/smoke/Closed. [Hồ sơ T5-C01](<t5-c01-admin-overview.md>); No15/profile và NC chưa triển khai. Không dùng kết quả T2/T4 bên dưới làm test mới T5.

> **Trạng thái cuối T2 (20/12/2026): Hoàn thành.** A/B/C đã nghiệm thu theo xác nhận chủ repo; [ALL01 / PR #31](<t2-integration.md>) chốt demo, UI/UX và hồi quy. Các bước/ảnh/số test bên dưới giữ theo thời điểm lịch sử; không phải checklist T2 còn chờ.

[Issue #12](https://github.com/Nanromii/team_16_no_1/issues/12) · [PR #19](https://github.com/Nanromii/team_16_no_1/pull/19) · C — Vũ Quang Nam · review: A — Hoàng Lê Tuấn · **Completed**: PR #19 merge vào `main` tại [`74ff41a`](https://github.com/Nanromii/team_16_no_1/commit/74ff41a733e51442b393a05308efe65d28bf91ac) ngày 19/12/2026 lúc 10:59 UTC+7; #12 Closed, checklist 28/28. Kiểm thử ban đầu 17/12/2026; xử lý review A ngày 18/12 và chạy lại bản kết hợp C02/C03 ngày **19/12/2026 (UTC+7)**. Nhánh tách từ `20d1d11` sau khi #4/#10 đủ gate, nay đã ghép `main` tại `5d0b355` (bao gồm PR #20). Chỉ ghi Completed sau khi đã xác nhận required CI, merge/Closed và đồng bộ checklist; nghiệm thu toàn T2 đã chốt tại [ALL01](<t2-integration.md>).

## Phạm vi và cách chạy

- [No6](../requirements/No1_muon_tra_thiet_bi.md#L605-L677), [hợp đồng](../api-contract.md#L185-L205), [Model](../../final-api/app/model/device_types.php), [Controller](../../final-api/app/controller/device_types.php), [Vue](../../final-frontend/src/views/DeviceTypeCreateView.vue). POST `/app/controller/device_types.php` nhận JSON `step`, `code`, `name`, `max_hours`, `description` (bỏ qua mô tả thì lưu chuỗi rỗng). Cả hai bước kiểm tra phiên admin A01 và `X-CSRF-Token` từ `GET session.php` qua C01.
- **Chỉ dùng bản sao tạm** của `final-api` ngoài repo. Tạo DB rỗng riêng `final_course_c03` theo [hướng dẫn seed](../../database/README.md), trỏ cấu hình DB của bản sao vào đó. Lần chạy này dùng MariaDB 10.4.32 trên loopback:3393, không sửa cấu hình starter. Dùng cùng PHP 8.6.0 với pdo_mysql, mbstring, curl và cùng `session.save_path` riêng cho CLI và cả hai worker. Không chạy song song với người dùng khác trên DB này: test khóa đọc bảng trong thời gian ngắn, ghi rồi dọn các mã ZA–ZF, không đặt lại AUTO_INCREMENT. Tài khoản test cần quyền LOCK TABLES và thấy các kết nối cùng tài khoản trong SHOW FULL PROCESSLIST.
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

## Xử lý review A và hồi quy bản ghép · 19/12/2026

[Review A ngày 18/12](https://github.com/Nanromii/team_16_no_1/pull/19#pullrequestreview-6411868740) đã xác nhận hợp đồng, quyền/CSRF, `draftOwner` và nhánh UNIQUE 1062. Đây là review trạng thái COMMENTED, không phải approval mới do công cụ tạo. Các góp ý được xử lý:

- [x] PR #20 đã merge trước; ghép từng phương thức vào một Model/controller, giữ `search/find/options/delete`, `index/show/destroy` cùng `duplicateFields/create/store`. Dispatcher GET/POST/DELETE chỉ khởi tạo A01 một lần; không thay schema/helper/CI hay làm No7.
- [x] POST `?id` vẫn 400 (kể cả rỗng/array); các query dư như `q`, `page`, `extra[]` trả 422 ở cả hai bước qua `allowOnly`. GET/DELETE có id vẫn hoạt động.
- [x] Trim Unicode `description` ở Vue và PHP trước đếm giới hạn/gửi/lưu. Xác nhận toàn khoảng trắng hiện “Không có mô tả”; 500 ký tự sau trim được chấp nhận, xuống dòng bên trong giữ nguyên. Sửa lại vẫn giữ raw input.
- [x] [App](../../final-frontend/src/App.vue) giữ cả hai route, đăng ký/hủy `hashchange` trong lifecycle. Form dùng template ref, cờ unmounted chặn xử lý POST muộn và focus vào trang đã rời.
- [x] PHP 8.6.0 lint **16/16 file** (12 API + 4 test); A01 **46/46**, B01 **48/48**, C02 **27/27**. C03 mở rộng từ 439 lên **553 assertion**, gồm query dư, trim Unicode/500, tạo → chi tiết/danh sách/options → xóa, 409 loại còn thiết bị, 403 và hai cặp INSERT cạnh tranh. Các test dùng DB riêng `final_course_c02`/`final_course_c03` trên MariaDB 10.4.32:3393, SQL +07:00.
- [x] Node 26.14.0 / npm 11.21.3: `npm ci --no-audit --no-fund`, C01 **26/26**, `npm run build` đạt. Chrome thật qua Vue → PHP → DB: No5 → No6 → No5, trim/rỗng/500 Unicode, Sửa lại, nhấn tạo hai lần chỉ một POST, tìm/options, Hủy/xóa; hai route không tràn ngang 360 px. Phản hồi validate 200/422 bị trì hoãn tới sau rời trang không đổi focus ở No5, không lỗi JavaScript. Hai phản hồi trễ là mô phỏng browser, không phải lỗi PHP thật.
- [x] Sau dọn: cả hai DB còn 21 loại, 24 thiết bị, **9/9 chỉ số vi phạm seed bằng 0**. Không thử Oracle MySQL hoặc tái hiện riêng DELETE sát 1062/admin thứ hai; hai nhánh này được A review tĩnh.
- [x] [Required CI](https://github.com/Nanromii/team_16_no_1/actions/runs/50440550959) của HEAD `78600b2` đạt `PHP lint` + `Frontend build`; PR #19 CLEAN, không có review thread chưa giải quyết, merge thường (không `--admin`/bypass) vào main tại `74ff41a`; #12 Closed. Checklist #11 29/29, #12 28/28 được đối chiếu sau merge; #13 chỉ chọn năm tiên quyết đã đủ và vẫn blocked.

Ảnh hồi quy bản ghép: [xác nhận mô tả rỗng](no6/review-confirm.png) · [loại vừa tạo xuất hiện trong No5](no6/review-list.png). Kết quả ngày 17/12 ở trên được giữ như lịch sử, không coi là lần chạy mới.

## Bàn giao còn lại

**Cập nhật 20/12:** A02/A03 đã có trên main `c7f3d7f`; No5/No6 chạy dưới Header và guard với login thật, Chrome shell 39/39 đạt. Chạy lại nguyên C03 HTTP/DB **553 assertions**, C02 **27/27** đạt trên DB mới, hai worker; follow-up CSRF/focus No5 được xử lý trong PR audit (6 browser regression), đã vào main qua PR #30. Fixture CLI lịch sử không thay login thật. **#13 đã hoàn thành nghiệm thu A/B/C**, xem [ALL01](<t2-integration.md>); số liệu audit là lịch sử.
