# Báo cáo cuối kỳ — Nhóm 16, No1: Quản lý mượn và trả thiết bị

> **Bản hồ sơ BB ngày02/01/2027 (UTC+7), đang review trong T5-ALL01 [#69](https://github.com/Nanromii/team_16_no_1/issues/69).** Toàn bộ feature BB đã ghép main; chưa tự nhận buổi demo nhóm, nộp bài, review cuối, merge PR tích hợp hoặc nghiệm thu giảng viên. Nghiệm thu toàn bộ backlog nâng cao được tách thành [T5-ALL02 #81](https://github.com/Nanromii/team_16_no_1/issues/81). Trạng thái/test nguồn: [biên bản T5](<checkpoints/t5-final-acceptance.md>).

## 1. Mục tiêu và phạm vi

Ứng dụng phục vụ quản lý thiết bị giảng dạy: Admin quản lý tài khoản, phòng học, loại thiết bị, thiết bị và lịch sử; User đăng ký/kích hoạt, tra cứu, mượn/trả và cập nhật hồ sơ. Mọi nghiệp vụ dùng Vue gọi PHP và PDO/DB thật; không thay dữ liệu bằng mảng tĩnh ở giao diện.

Theo [phân công gốc](<requirements/assigne_list.md#L58-L92>), tổng **27 điểm khối lượng BB** (A10/B8/C9), **8 NC** (A1/B3/C4); không phải điểm thi, số testcase hoặc % tiến độ. Popup ảnh lớn không cộng riêng. Yêu cầu và mốc cộng dồn T2/T4/T5 giữ nguyên; 10/01/2027 là ngày kế hoạch nhóm, chưa xác nhận giờ/hạn chính thức giảng viên.

## 2. Kiến trúc và dữ liệu

```text
Vue 3 / Vite
  App + Header + lifecycle phiên/route theo vai trò
  Views + composable state/validation
  singleton api.js (fetch, cookie, CSRF, không tự retry writer)
                 ↓ HTTP JSON / multipart / CSV
PHP thuần: common helpers → controller → model (PDO injection)
                 ↓ prepared statements + transactions + row locks
MySQL-compatible DB (đã kiểm MariaDB10.4.32) + filesystem uploads
```

- Backend Model–Controller, không framework/ORM. Giữ starter JSON/CORS/pagination/db và dùng các helper Auth/Mail/Upload chung, không dựng wrapper cạnh tranh.
- Session cookie HttpOnly/SameSite/strict; quyền recheck DB phía server; CSRF cho ghi. Không lưu token/mật khẩu/File trong persistent browser storage. Frontend route guard chỉ UX, không cấp quyền.
- [Schema](<../database/schema.sql>) có `admins`, `users`, `classrooms`, `device_types`, `devices`, `device_images`, `transactions`, `transaction_images`; `announcements` giữ tương thích API mẫu. Unique/FK/CHECK là ràng buộc bổ sung, không thay validation nghiệp vụ.
- DB session UTC+7; giờ thực mượn/trả lấy server. Một lượt/thiết bị chưa trả được bảo vệ bằng transaction và khóa. History dùng projection/count riêng, không JOIN ảnh làm nhân số hàng.
- [SQL/seed/fixtures](<../database/README.md>) cung cấp 21user/21phòng/21loại/24thiết bị/21lượt, ảnh gắn nhãn seed; không import đè DB có dữ liệu cần giữ.
- Upload chỉ basename, kiểm MIME/cấu trúc/kích thước, validate trước move. DB và filesystem không atomic qua crash: rollback đã xác nhận dọn ảnh mới có refcheck; commit/rollback unknown giữ file để đối soát, không unlink/replay mù.

## 3. Luồng nghiệp vụ và quyết định thiết kế

| Nhóm | Luồng / điểm kiểm soát |
|---|---|
| Tài khoản | Login/logout, status/actived_flag, revoke session; Admin quản lý user/reset; User đăng ký3bước→email→kích hoạt; No15 chỉ chính User, đồng bộ Header và giữ logged_in_at, đổi mật khẩu xoay session/CSRF, Argon2id cho Unicode dài |
| Danh mục | Phòng/loại/thiết bị search/paging/CRUD; validation nhất quán hai bước; parent lock/order và constraints chống race; xóa có lịch sử/đang mượn bị chặn |
| Mượn | User chọn thiết bị còn sẵn, phòng, giờ kế hoạch, ảnh; current max_hours đọc lại dưới khóa; hai User cùng mượn một thiết bị chỉ1winner |
| Trả | Chỉ chủ lượt đang mở; conditional update/server time; trả hộ/trả lặp không thành công; ảnh trả type2 độc lập ảnh mượn type1 |
| History/tổng quan | Admin lọc/lưu preferences theo phiên, stable sort;4thẻ và oldest5 từ snapshot DB; deep link overdue bỏ filter cũ xung đột |
| Lỗi ghi | Known rejection giữ draft, unknown khóa resend và yêu cầu đối soát; response cũ sau logout/identity/unmount không phục hồi protected state |

Contract đầy đủ: [API](<api-contract.md>), [client](<api-client.md>), [auth](<auth-integration.md>), [upload](<upload-integration.md>), [mail](<mail-integration.md>), [shell](<home-shell-integration.md>). Quyết định additive từng NC có nguồn tại checkpoint tương ứng, không rewrite yêu cầu gốc.

## 4. Tiến độ, kết quả và chất lượng

- T2: bộ nền, Auth/Header, helper upload/client, phòng và loại tìm/tạo; issue/PR/checkpoint tại [PROGRESS](<../PROGRESS.md>).
- T4: toàn BB đến mốc T4 đã main qua PR56/#41; bổ sung docs và Unicode registration PR58/#57. [Hồ sơ T4](<checkpoints/project-completion.md>) giữ ngày/SHA cũ, không gọi kết quả đó là rerun T5.
- T5 BB: No15 PR77/#59 và tổng quan PR70/#60 đã main, Closed, CI/smoke có nguồn. T5-ALL01 chuẩn bị nghiệm thu gộp và hồ sơ; gate cuối vẫn mở theo biên bản.
- NC đã main: tạo/sửa nhiều ảnh, CSV, popup mượn/trả, reminder kỹ thuật. NC chưa đủ gate: batch xóa user/#61 đã triển khai trên [PR84](https://github.com/Nanromii/team_16_no_1/pull/84), [review/test/runbook](<checkpoints/t5-a02-inactive-user-cleanup.md>), chưa merge/smoke main/Closed; viewer/#68 đã triển khai trên [PR83](https://github.com/Nanromii/team_16_no_1/pull/83), [hồ sơ riêng](<checkpoints/t5-sh01-image-viewer.md>), PR83 đã merged main ad473d7/#68 Closed (không smoke mới trong lượt batch); reminder/#67 còn live inbox dù Closed thủ công. Tất cả được kiểm kê ở [ma trận BB/NC](<checkpoints/t5-final-acceptance.md>).
- Kiểm thử nhiều tầng: pure/unit/component, PDO, HTTP/2workers, CGI limits, browser Vue→PHP→DB, lint/build và docs links. Fault doubles và network interception có nhãn riêng; CI chỉ lint/build, không chứng nhận nghiệm thu nghiệp vụ hoặc live mail.
- Runtime pin PHP8.6.0/Node26.14.0/Vue3.5.47, lockfile nguyên trạng. Không thêm dependency hoặc đổi runtime/CI/protection để né kiểm thử.

## 5. Cài đặt, sử dụng và demo

Clone→runtime pin→DB mới/schema/seed/verify/fixtures→private DB/SMTP config→npm ci→API8000/Vue5173 cùng127.0.0.1. [README](<../README.md>), [setup](<development-setup.md>) và [DB guide](<../database/README.md>) là hướng dẫn vận hành chuẩn; demo credentials là seed công khai, không SMTP secret.

Kịch bản trình diễn: Admin tạo thiết bị→User tra cứu/mượn1ảnh→Admin History/overview xác nhận→User trả1ảnh→Admin History xác nhận returned/ảnh2phase→User đổi profile/password và re-login. Kèm negative cases concurrent borrow, max_hours/+1s, trả hộ/trả lặp, quyền/CSRF và lỗi mạng không replay. Browser có thể đi popup NC nhưng route BB vẫn kiểm riêng. Chạy tự động không đồng nghĩa đã có buổi demo trực tiếp của nhóm.

## 6. Đóng góp và kiểm chứng

[Đóng góp từng thành viên](<contributions.md>) dẫn issue, PR, Git author và review thật; không gán mọi code cho người điều phối hoặc suy tác giả từ assignee. Góp ý COMMENTED/conversation không được đổi thành APPROVED; chưa có review chéo cuối trên PR T5-ALL01.

## 7. Giới hạn, lỗi và hướng phát triển

- Chưa kiểm Oracle MySQL thực/OS crash/physical COMMIT disconnect; MariaDB/PDO, barrier và injected lost ACK không chứng minh các môi trường đó. DB+filesystem/SMTP+DB không phải distributed transaction.
- BB email reset/activation có inbox thật lịch sử21–23/12 trong checkpoint T4, không gửi Internet mới trong T5-ALL01. Live reminder NC chưa được nghiệm thu; không bật cron/Task Scheduler/deploy tự động.
- Chưa benchmark CSV cực lớn hoặc Excel thực; browser Blob cần memory toàn file, stream bị ngắt không bảo đảm file đầy đủ.
- Clone/runtime/browser chạy trên máy điều phối, không bịa kết quả máy A/B. Review/merge/smoke final-main vẫn cần quy trình hiện hành.
- Sau BB: hoàn tất #61/#68/live #67, đóng những gate còn thiếu của NC có evidence, rồi thực hiện #81; bổ sung production hosting/backup/observability/load testing chỉ theo phạm vi được giao sau.

## 8. Điều kiện chốt hồ sơ

Checklist, expected/actual, source SHA/lệnh/ảnh, CI/review và postmerge smoke nằm ở [T5-ALL01](<checkpoints/t5-final-acceptance.md>). Báo cáo này là bản trong PR chưa merge, không xác nhận đã nộp/được chấm. Giảng viên tự truy cập repo public/main theo quy ước; không thêm bước gửi riêng hoặc tự ghi nghiệm thu giảng viên.
