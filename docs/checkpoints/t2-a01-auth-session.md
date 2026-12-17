# T2-A01 — Bằng chứng Auth, Session, CSRF

Ngày kiểm tra **17/12/2026 (UTC+7)**. Issue [#4](https://github.com/Nanromii/team_16_no_1/issues/4), [PR #16](https://github.com/Nanromii/team_16_no_1/pull/16), A `tuan-hoang-le`; reviewer B `Snowyn-856`. Trạng thái **In Progress**, không phải Completed/checkpoint T2 hoàn tất.

## Gate và phạm vi

- Issue #4 không có Issue tiên quyết; phạm vi chỉ helper auth/session/CSRF, AuthModel và GET session.
- PR #16 trên nhánh `feat/t2-a01-auth-session` có [auth helper](../../final-api/app/common/auth.php), [AuthModel](../../final-api/app/model/auth.php), [session controller](../../final-api/app/controller/session.php) và [hướng dẫn tích hợp](../auth-integration.md).
- Kết quả HTTP local được ghi ở checkpoint này nhưng không có file riêng trên GitHub.
- [Checkpoint này](t2-a01-auth-session.md) chỉ tồn tại workspace local; GitHub không có file này trên nhánh PR hoặc `main`.
- Không triển khai `login.php`/`logout.php`, login giả, endpoint bypass public, API client Vue, schema/database mới hoặc thay starter/CI.
- A02 chịu trách nhiệm gọi thao tác session sau login/logout; helper này không chứng minh login/logout nghiệp vụ đã hoàn thành.

## Môi trường thực tế

- PHP **8.6.0** portable, cấu hình local ngoài Git.
- Modules: `PDO`, `pdo_mysql`, `mbstring`, `fileinfo`, `session`.
- MariaDB **10.4.32** local riêng, port 3306, database `final_course`.
- DB local được tạo từ `database/schema.sql` và `database/seed.sql`.
- Không thay runtime/lockfile/database dùng chung.

## Kết quả kiểm thử thực tế

| Kiểm tra           | Expected                                            | Actual                                                                        |
| ------------------ | --------------------------------------------------- | ----------------------------------------------------------------------------- |
| Runtime PHP        | PHP8.6.0 + PDO/pdo_mysql/mbstring/fileinfo/session  | PHP **8.6.0**; modules đủ; cấu hình local ngoài Git                           |
| Database local     | DB riêng, schema/seed local, không dùng DB chung    | MariaDB **10.4.32**, port 3306, `final_course`; import schema/seed thành công |
| Kiểm thử helper local | Guest/admin/user/sai role, quyền và lifecycle       | Workspace hiện tại: **56/56 đạt**                     |
| Kiểm thử helper trên PR | Bằng chứng PR/commit hiện có                       | GitHub branch `feat/t2-a01-auth-session` ghi **46/46** theo PR description |
| Session guest HTTP local | HTTP200, envelope đủ, guest null, token/cookie đúng | Workspace hiện tại: **28/28 đạt**; không có file riêng trên GitHub |
| Session gọi lại    | Cookie giữ cùng phiên/token                         | HTTP200, cùng `csrf_token`, không cấp lại cookie                              |
| CSRF write         | POST/PUT/DELETE thiếu/sai/đúng                      | Thiếu/sai →403, đúng → qua                                                    |
| OPTIONS/method     | OPTIONS không bị auth/CSRF; method sai405           | OPTIONS204/body rỗng; POST session →405/`Allow: GET`                          |
| Revoke DB          | User status0/2/xóa và admin inactive                | Request kế tiếp403, session role bị hủy                                       |
| Account public     | Không có password/hash/token                        | Admin/user chỉ trả field public đúng hợp đồng                                 |
| JSON lỗi           | Không HTML/stack trace/path máy                     | JSON envelope chuẩn, không lộ HTML/stack/path                                 |
| CI commit mới nhất | PHP lint + Frontend build của commit mới nhất       | Commit `36ece7f` đạt cả hai check                                             |

Không đưa log chứa password/cookie/token thực hoặc đường dẫn máy cá nhân vào bằng chứng. Token/cookie trong bằng chứng công khai đã che:

```text
Set-Cookie: PHPSESSID=<redacted>; path=/; HttpOnly; SameSite=Lax
csrf_token=<redacted>
```

## Checklist theo Issue

### Triển khai

- [x] Kiểm tra PHP8.6.0 + PDO/pdo_mysql/mbstring/fileinfo/session trên cấu hình local riêng.
- [ ] Kiểm tra Node26.14.0 + Vue theo lockfile và chạy API mẫu trên DB local riêng; CI có frontend build nhưng chưa có bằng chứng local này trong checkpoint.
- [x] Helper dùng chung cho session, account public, require admin/user/authenticated và CSRF.
- [x] Tách `$_SESSION['admin']`/`$_SESSION['user']`; xóa role còn lại và regenerate ID.
- [x] Strict mode, cookie HttpOnly, SameSite=Lax, Secure chỉ khi HTTPS.
- [x] Kiểm tra quyền phía server; admin không nhận user và ngược lại.
- [x] User đọc `users.status` ở mỗi request; admin đọc `actived_flag`.
- [x] GET session guest/authenticated trả shape và kiểu đúng hợp đồng.
- [x] CSRF `random_bytes` + `hash_equals`; token chỉ trả tại session.php.
- [x] POST/PUT/DELETE cần CSRF; OPTIONS không bị chặn; lỗi API là JSON envelope.
- [x] Không trả password/hash/token ngoài hợp đồng; lỗi hạ tầng không lộ SQL/stack/path.
- [x] [Hướng dẫn tích hợp](../auth-integration.md) cho B/C, cách test CLI/HTTP và trách nhiệm A02.

### Kiểm thử và nghiệm thu còn chờ

- [x] Guest: HTTP200, envelope đủ, authenticated false, role/account null, token/cookie đúng.
- [x] Gọi lại bằng cookie giữ phiên/token.
- [x] Fixture/CLI cục bộ cho guest/admin/user/sai role, không tạo login giả hoặc endpoint bypass.
- [x] User status2/status0/xóa khỏi DB; admin inactive; request kế tiếp403/session bị hủy.
- [x] POST/PUT/DELETE thiếu/sai/đúng CSRF; token đổi theo lifecycle.
- [x] OPTIONS không chặn auth; method sai405/Allow.
- [x] Account public không chứa bí mật; JSON không chứa HTML/stack/path.
- [x] Ghi bằng chứng đã che token/cookie.
- [ ] B xác nhận đã nhận hướng dẫn helper và có thể test không cần chờ A02/C01.
- [ ] C xác nhận đã nhận hướng dẫn helper và có thể test không cần chờ A02/C01.
- [ ] Review theo phụ trách B trên PR, phản hồi review được giải quyết.
- [ ] CI `PHP lint`/`Frontend build` của commit mới nhất xanh; PR cập nhật main và đã merge theo quy trình.
- [ ] Issue Closed sau merge; sau đó mới cập nhật Completed qua PR.

Các checkbox trên chỉ là bằng chứng local/triển khai, không thay review đúng người. PR #16 đang mở và Issue #4 đang mở; chưa ghi Completed.

Lưu ý GitHub:

- Bản kiểm thử helper trên PR branch ghi 46 kiểm tra, không phải bản local 56 kiểm tra hiện tại.
- Không có file HTTP riêng trên PR branch hoặc `main`.
- Không được coi kết quả 56/56 hoặc 28/28 là bằng chứng của PR chưa commit/push file đó.

Các Issue [#5](https://github.com/Nanromii/team_16_no_1/issues/5), [#8](https://github.com/Nanromii/team_16_no_1/issues/8), [#9](https://github.com/Nanromii/team_16_no_1/issues/9), [#11](https://github.com/Nanromii/team_16_no_1/issues/11), [#12](https://github.com/Nanromii/team_16_no_1/issues/12), [#13](https://github.com/Nanromii/team_16_no_1/issues/13) vẫn giữ blocked. Không tự mở khóa hoặc bắt đầu nghiệp vụ tiếp theo.
