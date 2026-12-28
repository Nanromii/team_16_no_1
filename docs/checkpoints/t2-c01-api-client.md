# T2-C01 — Bằng chứng API client Vue

> **Cập nhật hiện hành T4:** PR56 đã merged main02ba1db / #41 Closed, CI main xanh, postmerge HTTP2641/browser49 PASS. [Chốt T4 và phạm vi sửa docs](<project-completion.md>). Các phần mang ngày/SHA cũ bên dưới là lịch sử, không phải việc T4 còn chờ. **Cập nhật T5-C01 — 28/12:** Tổng quan Admin đã triển khai/test trên [PR #70](https://github.com/Nanromii/team_16_no_1/pull/70), A đã review COMMENTED; bổ sung phòng thủ response và cấu hình test theo góp ý, chờ CI HEAD mới/merge/smoke/Closed. [Hồ sơ T5-C01](<t5-c01-admin-overview.md>); No15/profile và NC chưa triển khai. Không dùng kết quả T2/T4 bên dưới làm test mới T5.

> **Trạng thái cuối T2 (20/12/2026): Hoàn thành.** A/B/C đã nghiệm thu theo xác nhận chủ repo; [ALL01 / PR #31](<t2-integration.md>) chốt demo, UI/UX và hồi quy. Các bước/ảnh/số test bên dưới giữ theo thời điểm lịch sử; không phải checklist T2 còn chờ.

C — Vũ Quang Nam (`Nanromii`), reviewer A (`tuan-hoang-le`). [Issue #10](https://github.com/Nanromii/team_16_no_1/issues/10) đã đóng; [PR #15](https://github.com/Nanromii/team_16_no_1/pull/15) đã merge vào `main` ngày **15/12/2026 (UTC+7)** tại `164687b`.

## Gate và phạm vi

- Khi bắt đầu ngày 10/12/2026, Issue còn mở, assignee C, A có quyền write, không có Issue tiên quyết (cả nội dung và GitHub Dependencies). `main` đồng bộ tại `844377e` trước khi tạo đúng branch `feat/t2-c01-api-client`.
- Chỉ thêm [native-fetch client](<../../final-frontend/src/services/api.js>), [tests](<../../final-frontend/tests/api.test.js>)/[fixtures](<../../final-frontend/tests/fixtures/api.js>)/[smoke GET](<../../final-frontend/tests/announcement.smoke.js>), [hướng dẫn](<../api-client.md>) và cập nhật tiến độ/bàn giao.
- Không sửa PHP starter, endpoint, schema/DB seed, API contract/CORS, dependency/lockfile/runtime hay CI/workflow/bảo vệ main. Không Auth/Login giả, UI giả, tự logout hoặc retry request ghi.

## Kết quả kiểm thử ban đầu — 10/12/2026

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

## Sau review — kiểm tra lại ngày 17/12/2026

[Commit `2382776`](https://github.com/Nanromii/team_16_no_1/commit/2382776ef0d3ddccc9af6fe9a688b5fe0baa1dbf) thêm 4 test về token cho từng request ghi, refresh CSRF đồng thời, phân loại lỗi HTTP và kiểm tra query/body PUT. Chạy lại `node --test tests/api.test.js` trong frontend trên bản đã merge: **26/26 đạt** với Node **24.22.3**. Đây là kiểm tra bổ sung, không thay đổi yêu cầu Node 26.14.0 hay chạy lại smoke DB.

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
- [x] Fixtures cho session/CSRF/JSON/FormData khi chưa có endpoint trong lần thử ban đầu; không thêm A01/A02 làm tiên quyết.
- [x] Có hướng dẫn A/B và cập nhật tiến độ/bằng chứng trong branch.
- [x] Smoke chỉ GET, import không fetch; fixtures guest/admin/user đủ authenticated/role/account/csrf_token, account public đúng role.

### Kiểm thử và nghiệm thu

- [x] Test base/query/4 method/credentials/JSON/FormData/token chỉ request ghi.
- [x] Mock guest/admin/user; token đổi sau login/logout qua refreshSession; lỗi login/CSRF403 không retry/logout vòng lặp.
- [x] Mock200/201/null/errors422/các HTTP lỗi/network/JSON hỏng/rỗng/envelope sai.
- [x] Smoke announcement local + DB mẫu, không sửa endpoint/default5/DB hoặc deploy public.
- [x] Build đúng Node26.14.0, PHP8.6.0 lint và bằng chứng đã ghi.
- [x] [A review cách dùng và fixtures](https://github.com/Nanromii/team_16_no_1/pull/15#pullrequestreview-6347479542); C cập nhật client và test ở `2382776`.
- [x] B đã nhận hướng dẫn tích hợp theo xác nhận của chủ repo trong checklist #10; đây không phải review của B trên PR.
- [x] [CI `PHP lint` và `Frontend build`](https://github.com/Nanromii/team_16_no_1/actions/runs/49503978626) đạt ở `2382776`; PR #15 đã merge vào `main`.
- [x] Issue #10 đã đóng.

**Completed · 17/12/2026:** checklist #10 trên GitHub đạt **24/24** ở mục 11–13, trong đó **18/18** ở mục 11–12. Các số này khác với số test của từng lần chạy. Xem [điều kiện bắt đầu các Issue phụ thuộc](<../../PROGRESS.md>).
