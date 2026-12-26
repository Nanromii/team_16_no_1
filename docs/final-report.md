# Báo cáo cuối kỳ — Nhóm 16, đề No1

## 1. Mục tiêu và phạm vi

Ứng dụng quản lý mượn/trả thiết bị giảng dạy, PHP thuần PDO Model–Controller và Vue3. Hai vai trò độc lập: Admin quản lý tài khoản/danh mục/lịch sử/tổng quan; User đăng ký/kích hoạt, quản lý hồ sơ, tìm/mượn/trả. [Bảng phân công gốc](<requirements/assigne_list.md#L58-L92>) là nguồn **27 điểm khối lượng BB +8 NC**, không phải điểm thi cam kết.

T2 cung cấp nền và danh mục; T4 cung cấp tài khoản/email/nghiệp vụ chính, tương đương24/27BB. Kiểm tra toàn dự án26/12 xác định No15(2BB) và Tổng quan Admin(1BB) thực sự còn thiếu; đã triển khai trong [issue57](https://github.com/Nanromii/team_16_no_1/issues/57), không tích giả từ việc T4 đã merge. Trạng thái **code/test hiện có trên branch** và **đã merge main** được tách tại [PROGRESS](<../PROGRESS.md>).

## 2. Kiến trúc và dữ liệu

- Vue dùng hash route exact, singleton fetch client, cookie PHP session và CSRF token trong memory. Route guard chỉ hỗ trợ UX; PHP kiểm role/status mỗi request.
- PDO prepared statements, timezone UTC+7, transaction và khóa row. Schema/seed không đổi trong đợt hoàn thiện cuối; FK RESTRICT lịch sử và generated unique one-open-device bảo vệ dữ liệu.
- Một ảnh BB: MIME thực, extension/size/dimensions, basename ngẫu nhiên; unknown COMMIT giữ file để đối soát, không tự replay. Không có endpoint upload/mail công khai.
- SMTP thuần PHP/TLS, không dependency mail ngoài; DATA250 là acceptance, QUIT best-effort. Không thể bảo đảm atomic DB+SMTP+filesystem qua crash/mất mạng; giữ giới hạn rõ thay hứa exactly-once.
- [Hợp đồng API](<api-contract.md>), [DB](<../database/README.md>), [auth](<auth-integration.md>), [upload](<upload-integration.md>), [client](<api-client.md>).

## 3. Đối chiếu toàn bộ chức năng BB

| Chủ mảng theo phân công | Chức năng | Điểm BB |
|---|---|---:|
| A | Login/Home/quên mật khẩu |3|
| A | No12 quản lý user/reset email |2|
| A | No13 đăng ký/email, No14 kích hoạt |3|
| A | No15 tên/avatar/tự giới thiệu/đổi mật khẩu |2|
| B | No2–4 phòng học |3|
| B | No8 tìm thiết bị; No9–10 tạo/sửa; No11 lịch sử |5|
| C | No5–7 loại thiết bị |3|
| C | No16 tìm; No17 mượn; No18 trả |5|
| C | Tổng quan Admin hôm nay |1|
| **Tổng** | **Không tính helper/review hai lần** |**27**|

Nguồn code/test từng mục nằm [ma trận BB và checklist](<../PROGRESS.md>). NC tùy chọn0/8: cron xóa pending1; nhiềuảnh device create/edit2; CSV1; popup/multiảnh borrow1; popup return1; cron nhắc trả2. Không thực hiện NC trong đợt này và không dùng NC bù BB.

## 4. Kiểm thử, cài đặt và demo

[Hướng dẫn cài/chạy](<development-setup.md>), [tài khoản demo + import mới an toàn](<../database/README.md>), [kiểm chứng toàn dự án](<checkpoints/project-completion.md>) ghi expected/actual/lệnh/môi trường. Runtime yêu cầu PHP8.6.0/Node26.14.0/Vue3.5.47; MariaDB10.4.32 đã kiểm, OracleMySQL chưa kiểm. CI chỉ PHP lint/Frontend build, không phải test nghiệp vụ.

Các suite PHP/HTTP/PDO/browser kiểm: session-role-CSRF/thu hồi, validate/Unicode/ảnh, register-activate-reset (mail injection + inbox thật lịch sử riêng), CRUD và ràng buộc, hai user mượn trùng, maxhours/returnowner/repeat, các race device/type/room, lịch sử, profile/password và dashboard. Không cộng số assertion giữa các lượt thành tỷ lệ hoàn thành.

Demo cuối: Admin tạo thiết bị → User tìm/mượn → Admin history/tổngquan thấy open/overdue phù hợp → đúng User trả → History thêm ảnh trả, overview không còn open. Tự sửa hồ sơ/ảnh → Header và F5 đồng bộ → đổi mật khẩu → login mới. Các ca concurrency/ownership được suite riêng xác minh, không gọi request tuần tự là race.

## 5. Đóng góp có thể truy vết

| Thành viên | Mảng theo phân công | Nguồn công khai |
|---|---|---|
| A — Hoàng Lê Tuấn | Auth/login/Header; mail/account/reset/register | PR16/26/29/45/49/53, issue4–6/32–34; [hồ sơ T2](<checkpoints/t2-integration.md>), [A02](<checkpoints/t4-a02-user-management-reset.md>), [A03](<checkpoints/t4-a03-register-activate.md>) |
| B — Vũ Thu Hằng | Upload; phòng; thiết bị/history | PR17/22/28/46/50/55, issue7–9/35–37; [No4](<checkpoints/t4-b01-classroom-edit.md>), [No9/10](<checkpoints/t4-b03-device-create-edit.md>) |
| C — Vũ Quang Nam | SQL/APIclient; loại; Usersearch/borrow/return; điều phối | PR3/15/19/20/43/44/47/56, issue10–13/38–41; [C03](<checkpoints/t4-c03-borrow-return.md>) |
| Chủ repo yêu cầu hoàn thiện chung26/12 | Audit toàn dự án; triển khai No15 và dashboard; docs/checklist/báo cáo/test | [Issue57](https://github.com/Nanromii/team_16_no_1/issues/57), branch `feat/project-completion-audit`; commit/PR cuối ở PROGRESS |

No15 theo phân công vẫn thuộc A, dashboard thuộc C; không ghi code mới do A tự viết hoặc review approval khi không có nguồn. Lịch sử actor/commit là nguồn đóng góp thực, không suy tỷ lệ cá nhân từ số dòng/chữ ký AI. Review B→A,C→B,A→C giữ theo quy trình; không giả review mới.

## 6. Giới hạn và bàn giao

- Không OracleMySQL/physical COMMIT disconnect/crash; injected faults ghi rõ. SMTP inbox21–23/12 có ảnh đã che, không nhận là gửi live mới26/12.
- Cấu hình SMTP/password/cookie local không commit. Demo seed chỉ local, không deploy public API mẫu chưa có auth.
- Chờ review/merge PR hoàn thiện cuối rồi smoke `main` và xác nhận nghiệm thu/nộp cuối. Báo cáo này là hồ sơ chuẩn bị có thật trên branch, không bằng chứng PR đã merge hoặc giảng viên đã chấm.
- NC0/8 để trống hợp lệ; ngày kế hoạch T5 10/01/2027, vấnđáp14/01/2027, giờ/phòng theo giảng viên; không tự tạo gate gửi mail nộp riêng.
