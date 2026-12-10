# T2-C01 — Bằng chứng API client Vue

Ngày kiểm tra **10/12/2026 (UTC+7)**. Issue [#10](https://github.com/Nanromii/team_16_no_1/issues/10), [PR #15](https://github.com/Nanromii/team_16_no_1/pull/15), C `Nanromii`; reviewer A `tuan-hoang-le`. Trạng thái **In Progress**, không phải Completed/checkpoint T2 hoàn tất.

## Gate và phạm vi

- Đã đối chiếu Issue Open, assignee C, A có quyền write, không có Issue tiên quyết (cả nội dung và GitHub Dependencies). `main` đồng bộ tại `844377e` trước khi tạo đúng branch `feat/t2-c01-api-client`.
- Chỉ thêm [native-fetch client](<../../final-frontend/src/services/api.js>), [tests](<../../final-frontend/tests/api.test.js>)/[fixtures](<../../final-frontend/tests/fixtures/api.js>)/[smoke GET](<../../final-frontend/tests/announcement.smoke.js>), [hướng dẫn](<../api-client.md>) và cập nhật tiến độ/bàn giao.
- Không sửa PHP starter, endpoint, schema/DB seed, API contract/CORS, dependency/lockfile/runtime hay CI/workflow/bảo vệ main. Không Auth/Login giả, UI giả, tự logout hoặc retry request ghi.

## Kết quả kiểm thử thực tế

| Kiểm tra | Expected | Actual |
|---|---|---|
| Runtime C | Node26.14.0/npm theo runtime, PHP8.6.0; không đổi runtime hệ thống | Node **26.14.0**, npm **11.21.3**, PHP **8.6.0** portable; PDO/pdo_mysql/mbstring/fileinfo có. PATH hệ thống vẫn Node24.22.3, không thay XAMPP |
| Dependency/build | Cài lockfile, build không sửa version | `npm ci --no-audit --no-fund`, `npm ls --depth=0`, `npm run build` exit0; Vue3.5.47/Vite8.4.1/plugin6.1.1; lockfile và cấu hình không đổi |
| Cú pháp | Client JS/PHP mẫu không lỗi | `node --check src/services/api.js` đạt; `php -n -l` **5/5** PHP gốc đạt, hash khớp [baseline](<../scaffold-check.md#L46-L54>) |
| Contract test | Không endpoint mới hoặc HTTP library | `node --test tests/api.test.js`: **22 passed, 0 failed/skipped**, native Node test runner/fetch mocks |
| Vite client/environment | Client được Vite xử lý, base URL lấy từ môi trường | Build riêng entry client trong bộ nhớ (`write: false`) đạt; bundle dùng `VITE_API_BASE_URL` thử nghiệm trên loopback, không đổi config/entry ứng dụng |
| GET sample + DB | HTTP200, đủ envelope, sample default5 | PHP8.6.0 trên `127.0.0.1:8000`, MariaDB **10.4.32**; page1: 5 items/per_page5/total12/total_pages3; page3: 2 items |
| Detail/query/error sample | Giữ dữ liệu/UTF-8/status/errors | GET detail khớp item, tìm title UTF-8 có item; page0 → 422 + errors.page; ID không tồn tại → 404; smoke exit0 |
| Không thay dữ liệu mẫu | Chỉ GET, không gọi session | Trước/sau smoke **12 announcement**, không import/ghi DB; không tạo/gọi session/login/logout endpoint; server test đã dừng |

Các lệnh frontend chạy từ thư mục frontend bằng runtime đúng mốc; lệnh PHP chạy từ gốc repo theo [thiết lập](<../development-setup.md>). Không đưa log chứa password/cookie/token thực hoặc đường dẫn máy vào bằng chứng. Token trong [fixtures](<../../final-frontend/tests/fixtures/api.js>) là giá trị giả công khai, chỉ dùng test client.

## Checklist theo Issue

### Triển khai

- [x] Kiểm tra môi trường/lockfile; native fetch, không thêm/nâng dependency.
- [x] Base URL môi trường `/app/controller`, endpoint `.php`, query snake_case, PHP array, không trộn host.
- [x] GET/POST/PUT/DELETE; query/filter/page encode; GET không body; không PATCH/override.
- [x] JSON object/Content-Type và FormData POST không đặt boundary/Content-Type.
- [x] Credentials include, không đọc cookie HttpOnly hoặc coi CSRF là auth.
- [x] Đọc session/CSRF vào bộ nhớ; header chỉ request ghi kể cả login; có refresh rõ ràng sau login/logout, không cần token từ login.
- [x] Đưa status/message/data/errors cho tầng gọi; 403 không tự logout/refresh/retry.
- [x] Giữ envelope, errors object, 201 tạo, 200/null xóa; JSON hỏng/rỗng/204 không thành công giả.
- [x] Mock HTTP422/403/404/409/405/413/415/500 và lỗi kết nối/response.
- [x] Test sample giữ method/envelope/default5; không sửa helper hoặc gắn login giả.
- [x] Fixtures cho session/CSRF/JSON/FormData/response chưa có endpoint; không thêm A01/A02 làm gate.
- [x] Có hướng dẫn A/B và cập nhật tiến độ/bằng chứng trong branch; chưa coi là A/B đã xác nhận bàn giao.
- [x] Smoke chỉ GET, import không fetch; fixtures guest/admin/user đủ authenticated/role/account/csrf_token, account public đúng role.

### Kiểm thử và nghiệm thu còn chờ

- [x] Test base/query/4 method/credentials/JSON/FormData/token chỉ request ghi.
- [x] Mock guest/admin/user; token đổi sau login/logout qua refreshSession; lỗi login/CSRF403 không retry/logout vòng lặp.
- [x] Mock200/201/null/errors422/các HTTP lỗi/network/JSON hỏng/rỗng/envelope sai.
- [x] Smoke announcement local + DB mẫu, không sửa endpoint/default5/DB hoặc deploy public.
- [x] Build đúng Node26.14.0, PHP8.6.0 lint và bằng chứng đã ghi.
- [ ] A review cách dùng và fixtures trên PR, phản hồi review được giải quyết.
- [ ] B xác nhận đã nhận hướng dẫn tích hợp.
- [ ] CI `PHP lint`/`Frontend build` của commit mới nhất xanh; PR cập nhật main và đã merge theo quy trình.
- [ ] Issue Closed sau merge; sau đó mới cập nhật Completed qua PR.

Các checkbox trên chỉ là bằng chứng local/triển khai, không thay review đúng người. Các Issue [#5](https://github.com/Nanromii/team_16_no_1/issues/5), [#8](https://github.com/Nanromii/team_16_no_1/issues/8), [#9](https://github.com/Nanromii/team_16_no_1/issues/9), [#11](https://github.com/Nanromii/team_16_no_1/issues/11), [#12](https://github.com/Nanromii/team_16_no_1/issues/12), [#13](https://github.com/Nanromii/team_16_no_1/issues/13) vẫn giữ blocked vì C01 chưa đủ checklist/review/merge/Closed và còn tiên quyết khác. Không tự mở khóa hoặc bắt đầu nghiệp vụ tiếp theo.
