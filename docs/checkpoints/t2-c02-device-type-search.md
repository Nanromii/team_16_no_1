# T2-C02 · No5 — Tìm kiếm và quản lý danh sách loại thiết bị

> **Cập nhật hiện hành T4:** PR56 đã merged main02ba1db / #41 Closed, CI main xanh, postmerge HTTP2641/browser49 PASS. [Chốt T4 và phạm vi sửa docs](<project-completion.md>). Các phần mang ngày/SHA cũ bên dưới là lịch sử, không phải việc T4 còn chờ. **Cập nhật T5-C01 — 28/12:** Tổng quan Admin đã triển khai/test trên [PR #70](https://github.com/Nanromii/team_16_no_1/pull/70), A đã review COMMENTED; bổ sung phòng thủ response và cấu hình test theo góp ý, chờ CI HEAD mới/merge/smoke/Closed. [Hồ sơ T5-C01](<t5-c01-admin-overview.md>); No15/profile và NC chưa triển khai. Không dùng kết quả T2/T4 bên dưới làm test mới T5.

> **Trạng thái cuối T2 (20/12/2026): Hoàn thành.** A/B/C đã nghiệm thu theo xác nhận chủ repo; [ALL01 / PR #31](<t2-integration.md>) chốt demo, UI/UX và hồi quy. Các bước/ảnh/số test bên dưới giữ theo thời điểm lịch sử; không phải checklist T2 còn chờ.

[Issue #11](https://github.com/Nanromii/team_16_no_1/issues/11) · C: Vũ Quang Nam · reviewer A: Hoàng Lê Tuấn. **Completed** (checklist 29/29, đã tested/merged/Closed): [PR #20](https://github.com/Nanromii/team_16_no_1/pull/20) đã merge ngày 18/12/2026 sau review A; kết quả tự kiểm thử 17/12 được giữ bên dưới. Ngày 19/12 đã ghép/hồi quy C02+C03 trong [PR #19](https://github.com/Nanromii/team_16_no_1/pull/19), đã merge `74ff41a` và đồng bộ checklist sau required CI xanh 2/2. Xuất phát từ `main` tại `20d1d11` sau khi đối chiếu bốn điều kiện của [A01](t2-a01-auth-session.md) và [C01](t2-c01-api-client.md).

## Đường chạy và bàn giao

- Mở `http://127.0.0.1:5173/#/device-types`. Admin tìm theo mã hoặc tên, chọn 10/20 dòng. Giá trị hiển thị và phân trang dùng bộ lọc đã gửi, không dùng chữ đang gõ. GET vượt cuối giữ số trang; sau xóa, Vue gọi lại trang hợp lệ nếu tổng giảm.
- [Model](../../final-api/app/model/device_types.php) nhận PDO, đếm riêng tổng loại và đếm toàn bộ thiết bị theo chỉ mục `ix_devices_type`. [Controller](../../final-api/app/controller/device_types.php) xử lý `GET` danh sách, `GET ?id=…` chi tiết và `DELETE ?id=…`. A01 kiểm tra quyền, CSRF cho thao tác ghi. Khi xóa, khóa loại rồi kiểm tra tham chiếu trong cùng transaction; giữ FK RESTRICT, không tin count do client gửi.
- **B — dropdown:** dùng [options](../../final-api/app/controller/device_type_options.php) qua [client C01](../api-client.md) với phiên Admin. Không thêm `per_page`, không dùng API danh sách hay tạo endpoint khác. Mỗi phần tử có đúng `id`, `code`, `name`, `max_hours`. Ví dụ trong một view:

```js
import api from '../services/api.js'
const { data } = await api.get('device_type_options.php')
const options = data.items.map(t => ({ value: t.id, label: `${t.code} – ${t.name}` }))
```

Dùng ID dạng số làm giá trị; xử lý 403 theo phiên thay vì coi là danh sách trống. Đã thử dựng `select` trên Chrome bằng phản hồi thật, chưa làm màn T4 của B.

- **C03 (#12), kế hoạch ban đầu đã thực hiện ngày 19/12:** đã đối chiếu [PR #19](https://github.com/Nanromii/team_16_no_1/pull/19). Khi cập nhật theo `main`, ghép theo phương thức, không lấy nguyên một phiên bản của hai file PHP dùng chung. Giữ `search/find/options/delete` và `index/show/destroy` của C02; ghép `duplicateFields/create` và `store` cùng dispatch POST `step=validate/create` của C03, giữ một lần khởi tạo A01. Chỉ cấm `id` ở POST, không chặn chi tiết và xóa. Giữ unique mã/tên và `max_hours` 1–168. Ghép hai hash `#/device-types` và `#/device-types/create` trong [App](../../final-frontend/src/App.vue); chạy lại cả No5 và No6. Riêng C02 không có POST, nút Thêm chỉ là liên kết, Sửa chưa bật (T4).
- **A/ALL01 — cập nhật 20/12:** A02/A03 đã merge, No5 chạy dưới Header/guard với login thật Admin/User. Audit có 39 browser shell và [6 regression CSRF](<../../final-frontend/tests/device-type-session.browser.mjs>): 403 không phát lại DELETE; nút tải lại xác minh session/token trước GET, người dùng xác nhận thao tác xóa mới. Follow-up đã vào main qua PR #30; ALL01 hoàn tất nghiệm thu và UX cuối qua PR #31, xem [biên bản](<t2-integration.md>). Modal xóa thay confirm mặc định; sau 200/404/409 tự tải lại GET cùng bộ lọc, lỗi quyền/mạng vẫn khôi phục thủ công và không retry DELETE.

## Chạy lại trên DB riêng

PHP 8.6.0 (`pdo_mysql`, `mbstring`, `fileinfo`), MariaDB 10.4.32, Node 26.14.0, npm 11.21.3. Dùng [hướng dẫn môi trường](../development-setup.md) và [quy trình DB](../../database/README.md) để tạo `final_course_c02` rỗng trên instance local riêng, nạp schema → seed → verify một lần. Chạy trước khi xóa. Không dùng DB chung.

```powershell
$env:NO1_TEST_DSN='mysql:host=127.0.0.1;port=3392;dbname=final_course_c02;charset=utf8mb4'
# Đặt NO1_TEST_USER / NO1_TEST_PASS trong tiến trình nếu cần.
php tests/auth_check.php
php tests/device_type_search_check.php
cd final-frontend
npm ci --no-audit --no-fund
npm ls --depth=0
node --test tests/api.test.js
npm run build
```

[Kiểm thử CLI](../../tests/device_type_search_check.php) dùng hai kết nối; thay đổi tên tạm và giữ khóa được rollback. Các ca HTTP/Chrome dưới đây là kiểm thử local riêng, không chạy trong CI. Dùng bản sao `final-api` ngoài repo, chỉ đổi cấu hình DB trong bản sao. Chạy PHP `-S 127.0.0.1:8001` với document root bản sao, đặt `VITE_API_BASE_URL=http://127.0.0.1:8001/app/controller` khi chạy `npm run dev`. CLI và PHP server dùng cùng `session.save_path` riêng. CLI gọi `auth_establish_admin_session` hoặc `auth_establish_user_session` với bản ghi active từ `AuthModel` (ID 1); chuyển cookie sang context trình duyệt riêng, lấy CSRF thật qua GET session. Không có route tạo phiên, token trong repo hay thay đổi quyền. Đây **không phải** thử đăng nhập A02.

## Đối chiếu kết quả local

| Ca thử | Mong đợi | Thực tế |
|---|---|---|
| Lint, hồi quy và build | Không lỗi | `php -n -l` 12 file API và 3 test; A01 46/46, C01 26/26, C02 27/27, Vite build đạt |
| HTTP trước xóa | Đúng status, envelope, CORS, không lộ SQL/trace | 95 yêu cầu đạt gồm cả session và OPTIONS 204; guest/User, CSRF thiếu/sai/khác phiên 403; sai method 405; sai kiểu, khóa lạ, q 101 ký tự, `per_page=1000` 422; không tồn tại 404 |
| 21 loại, 24 thiết bị | ID giảm, tổng không nhân; đếm cả thiết bị hỏng | Trang 1/2/3 cỡ 10 có 10/10/1 dòng; cỡ 20 trang 2 STT 21; trang 100 giữ `page=100`, `items=[]`, `total_pages=3`. Chi tiết khớp danh sách; DH 0, QD 1, MI 2 (1 hỏng) |
| Tìm và options | Trim, LIKE mã/tên, ký tự đặc biệt nguyên văn; options đủ bốn trường | ` mc ` → MC, `Máy` → 4, trống → 21, không khớp → 0 và 1 trang; `%`, `_`, `!` chỉ khớp khi có thật; dropdown đủ 21, chọn `1` → MC – Máy chiếu |
| Hủy, xóa và bảo vệ FK | Hủy không request; từ chối loại còn thiết bị; xóa loại trống | Chrome Hủy DH không request, DB giữ nguyên. MI 409 “Loại thiết bị đang có thiết bị, không thể xóa.”; khóa chờ timeout → Conflict và rollback. OK DH (id 21) gửi một DELETE 200 `data=null`, còn 20 loại và 24 thiết bị; GET/DELETE lại 404 |
| Xóa dòng cuối trang 3 | Tự lùi đúng trang mà vẫn giữ lọc | Seed xếp DESC nên trang 3 là MC đang được tham chiếu. Sau ca DH, thêm riêng 21 loại trống mã ZA…ZU tên cùng tiền tố `C02fixture`, lọc tiền tố, xóa dòng duy nhất trang 3. Quan sát GET 3 → DELETE → GET 3 → GET 2; tổng 20, STT cuối 20 |
| Vue khi chậm/mất mạng | Không ghi đè kết quả mới, không phát lại DELETE | Chrome trì hoãn GET cũ, thay query để PHP trả 422/404, ngắt mạng một DELETE và bỏ cookie để nhận 403. Kết quả mới giữ nguyên, có báo lỗi, không tự gửi lại. Không tràn ngang ở 320/390/768 px |

Hồi quy bản ghép ngày **19/12/2026**: C02 27/27, C03 553 assertion HTTP/DB, Chrome No5 → tạo No6 → tìm/options/xóa ở No5 đạt; chi tiết và giới hạn xem [hồ sơ C03](t2-c03-device-type-create.md#xử-lý-review-a-và-hồi-quy-bản-ghép--19122026). Góp ý không chặn merge của A về refresh CSRF/focus được xử lý trong PR audit ngày 20/12, có 6/6 regression nêu trên; kết quả 19/12 vẫn giữ là lịch sử. Không coi COMMENTED là approval mới.

Ảnh chỉ dùng dữ liệu mẫu: [danh sách desktop](t2-c02/list.png) · [mobile khi gặp 409](t2-c02/mobile.png). Chưa mô phỏng deadlock thật hoặc đo tải lớn; test cạnh tranh dùng lock timeout, không thay cho review của A.
