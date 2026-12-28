# T2-A01 — Bằng chứng Auth, Session, CSRF

> **Cập nhật hiện hành T4:** PR56 đã merged main02ba1db / #41 Closed, CI main xanh, postmerge HTTP2641/browser49 PASS. [Chốt T4 và phạm vi sửa docs](<project-completion.md>). Các phần mang ngày/SHA cũ bên dưới là lịch sử, không phải việc T4 còn chờ. **Cập nhật T5-C01 — 28/12:** Tổng quan Admin đã triển khai/test trên [PR #70](https://github.com/Nanromii/team_16_no_1/pull/70), A đã review COMMENTED; bổ sung phòng thủ response và cấu hình test theo góp ý, chờ CI HEAD mới/merge/smoke/Closed. [Hồ sơ T5-C01](<t5-c01-admin-overview.md>); No15/profile và NC chưa triển khai. Không dùng kết quả T2/T4 bên dưới làm test mới T5.

> **Trạng thái cuối T2 (20/12/2026): Hoàn thành.** A/B/C đã nghiệm thu theo xác nhận chủ repo; [ALL01 / PR #31](<t2-integration.md>) chốt demo, UI/UX và hồi quy. Các bước/ảnh/số test bên dưới giữ theo thời điểm lịch sử; không phải checklist T2 còn chờ.

A — Hoàng Lê Tuấn (`tuan-hoang-le`), reviewer được phân công B (`Snowyn-856`). [Issue #4](https://github.com/Nanromii/team_16_no_1/issues/4) đã đóng; [PR #16](https://github.com/Nanromii/team_16_no_1/pull/16) đã merge vào `main` ngày **17/12/2026 (UTC+7)** tại `7ca0edc`.

## Gate và phạm vi

- Issue #4 không có Issue tiên quyết; phạm vi chỉ helper auth/session/CSRF, AuthModel và GET session.
- PR #16 trên nhánh `feat/t2-a01-auth-session` có [auth helper](../../final-api/app/common/auth.php), [AuthModel](../../final-api/app/model/auth.php), [session controller](../../final-api/app/controller/session.php) và [hướng dẫn tích hợp](../auth-integration.md).
- [Script CLI](<../../tests/auth_check.php>) và checkpoint này đã vào `main`. Các số liệu HTTP bên dưới là kết quả local do A ghi nhận, không có script HTTP riêng trong PR.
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
| Kiểm thử helper trên PR | Guest/admin/user, sai vai trò, quyền và vòng đời phiên | **46/46 đạt** theo mô tả PR #16 |
| Kiểm thử helper local | Phân biệt với bộ kiểm thử trong PR | A ghi nhận **56/56 đạt** trên bản local; không có bản 56 kiểm tra trong PR |
| Session guest HTTP local | HTTP200, envelope đủ, guest null, token/cookie đúng | A ghi nhận local: **28/28 đạt**; không có file riêng trên GitHub |
| Session gọi lại    | Cookie giữ cùng phiên/token                         | HTTP200, cùng `csrf_token`, không cấp lại cookie                              |
| CSRF write         | POST/PUT/DELETE thiếu/sai/đúng                      | Thiếu/sai →403, đúng → qua                                                    |
| OPTIONS/method     | OPTIONS không bị auth/CSRF; method sai405           | OPTIONS204/body rỗng; POST session →405/`Allow: GET`                          |
| Revoke DB          | User status0/2/xóa và admin inactive                | Request kế tiếp403, session role bị hủy                                       |
| Account public     | Không có password/hash/token                        | Admin/user chỉ trả field public đúng hợp đồng                                 |
| JSON lỗi           | Không HTML/stack trace/path máy                     | JSON envelope chuẩn, không lộ HTML/stack/path                                 |
| CI trên PR #16 | PHP lint + Frontend build của commit cuối | [`7ca0edc` đạt cả hai check](https://github.com/Nanromii/team_16_no_1/actions/runs/50027814053) |

Không đưa log chứa password/cookie/token thực hoặc đường dẫn máy cá nhân vào bằng chứng. Token/cookie trong bằng chứng công khai đã che:

```text
Set-Cookie: PHPSESSID=<redacted>; path=/; HttpOnly; SameSite=Lax
csrf_token=<redacted>
```

## Checklist theo Issue

### Triển khai

- [x] Kiểm tra PHP8.6.0 + PDO/pdo_mysql/mbstring/fileinfo/session trên cấu hình local riêng.
- [x] Node 26.14.0, Vue theo lockfile và API mẫu trên DB local riêng: chủ repo xác nhận qua checklist #4; không có log local riêng cho mục này trong checkpoint. CI chỉ chứng minh build trên runner.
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

### Kiểm thử và nghiệm thu

- [x] Guest: HTTP200, envelope đủ, authenticated false, role/account null, token/cookie đúng.
- [x] Gọi lại bằng cookie giữ phiên/token.
- [x] Fixture/CLI cục bộ cho guest/admin/user/sai role, không tạo login giả hoặc endpoint bypass.
- [x] User status2/status0/xóa khỏi DB; admin inactive; request kế tiếp403/session bị hủy.
- [x] POST/PUT/DELETE thiếu/sai/đúng CSRF; token đổi theo lifecycle.
- [x] OPTIONS không chặn auth; method sai405/Allow.
- [x] Account public không chứa bí mật; JSON không chứa HTML/stack/path.
- [x] Ghi bằng chứng đã che token/cookie.
- [x] B/C đã nhận hướng dẫn helper và có thể test độc lập với A02/C01 theo xác nhận của chủ repo.
- [x] Chủ repo xác nhận hoàn tất mục review trong checklist #4. PR #16 không hiển thị review công khai của B; không ghi nhận approval trên GitHub.
- [x] CI `PHP lint`/`Frontend build` đạt trên commit cuối; PR #16 đã merge vào `main`.
- [x] Issue #4 đã đóng.

**Completed · 17/12/2026:** checklist #4 trên GitHub đạt **22/22** ở mục 11–13, trong đó **16/16** ở mục 11–12. Các ô trên diễn giải theo nhóm kiểm tra, không phải số test chạy. Xem [điều kiện bắt đầu các Issue phụ thuộc](<../../PROGRESS.md>).
