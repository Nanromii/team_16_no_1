# Kết quả kiểm tra bộ nền chung

> **Cập nhật hiện hành T4:** PR56 đã merged main02ba1db / #41 Closed, CI main xanh, postmerge HTTP2641/browser49 PASS. [Chốt T4 và phạm vi sửa docs](<project-completion.md>). Các phần mang ngày/SHA cũ bên dưới là lịch sử, không phải việc T4 còn chờ. **Cập nhật T5-C01 — 28/12:** Tổng quan Admin đã triển khai/test trên [PR #70](https://github.com/Nanromii/team_16_no_1/pull/70), A đã review COMMENTED; bổ sung phòng thủ response và cấu hình test theo góp ý, chờ CI HEAD mới/merge/smoke/Closed. [Hồ sơ T5-C01](<t5-c01-admin-overview.md>); No15/profile và NC chưa triển khai. Không dùng kết quả T2/T4 bên dưới làm test mới T5.

Ngày kiểm tra: **10/12/2026, UTC+7**. Đây là **snapshot lịch sử của bộ nền**, không mô tả source hiện tại. Phạm vi: môi trường tại thời điểm đó, SQL/dữ liệu mẫu và hợp đồng API; không phải nghiệm thu checkpoint. Trạng thái mới nhất và test chạy lại 20/12 xem [audit T2](<t2-readiness-audit.md>) và [tiến độ](<../../PROGRESS.md>).

## 1. Môi trường thực tế

| Thành phần | Kết quả |
|---|---|
| XAMPP PHP CLI / built-in HTTP server | **8.2.12**; PDO mysql, mbstring, fileinfo có; chạy smoke test thành công nhưng **không đạt mốc PHP 8.6.0** |
| PHP đúng mốc, chạy riêng | **8.6.0 portable**, cấu hình ini riêng, pdo_mysql/mbstring/fileinfo bật, HTTP/PDO/lint/check SQL đạt |
| Apache XAMPP | 2.4.58 đang có; không sửa cấu hình/restart, không dùng để suy ra đã chạy PHP 8.6 trong Apache |
| Database server XAMPP | **MariaDB 10.4.32**, TCP loopback 127.0.0.1:3306; không phải Oracle MySQL |
| Node mặc định của máy | 24.22.3; không thay runtime mặc định |
| Node dùng test / npm | **26.14.0 / 11.21.3 portable**, chỉ thay PATH trong terminal test |
| Vue / Vite / plugin | **3.5.47 / 8.4.1 / 6.1.1** theo lockfile |

Không cài framework/dependency mới. Bộ nền giữ nguyên 5 PHP gốc theo hash ở [bản kiểm tra ban đầu](<../scaffold-check.md#L46-L54>). Không tự sửa XAMPP/php.ini/Apache/mysql.ini hoặc thay mật khẩu MySQL.

## 2. Các kiểm tra đã thực hiện

| Kiểm tra | Kết quả |
|---|---|
| `npm ci`, `npm ls --depth=0`, `npm run build` bằng Node 26.14.0 | Đạt; frontend vẫn là bộ khung, không phải UI nghiệp vụ |
| HTTP Vue dev entry + transformed App.vue | HTTP 200 trên 127.0.0.1:5173 |
| PHP lint | 5 tệp PHP gốc và CLI check không lỗi trên XAMPP 8.2.12 và PHP 8.6.0 |
| PDO gốc tới database | Kết nối thật tới `final_course` bằng cả hai PHP; session SQL gốc vẫn SYSTEM (quy ước mới yêu cầu các kết nối nghiệp vụ đặt +07:00) |
| SQL import | Kiểm tra `final_course` chưa tồn tại rồi mới tạo; schema/seed/verify đều exit 0, không ghi đè DB cũ |
| Seed read-only audit | Tất cả trường `_violations` bằng 0 khi vừa import |
| API mẫu GET | HTTP 200, đủ envelope `success,code,message,data,errors`; mặc định 5 dòng đúng starter |
| API mẫu CRUD | POST 201, PUT 200, DELETE 200, GET bản ghi đã xóa 404; bản ghi test tạm đã xóa |
| Lỗi API mẫu | HTTP 400 JSON sai, 403 origin sai, 404 ID không có, 405 method sai, 415 type sai, 422 input/ID sai |
| CORS | Origin frontend 5173 được cho phép với credentials, OPTIONS 204/body rỗng |
| PHP 8.6 HTTP | GET page2/per_page10 đọc đúng 2 bản ghi còn lại trên tổng12 |
| Ảnh fixture | PNG local tải HTTP200, không upload/gọi dịch vụ ảnh |
| [CLI check SQL](<../../database/check.php>) | **122 kiểm tra đạt** trên cả PHP 8.2/8.6, gồm số lượng/hash/ảnh, UNIQUE/FK/CHECK, chữ thường bị chặn, 1 lượt mở và rollback |

Seed sau kiểm tra vẫn có 2 admin, 21 user, 21 phòng, 21 loại, 24 thiết bị/24 ảnh, 21 lượt mượn/40 ảnh, 12 announcement. Các INSERT kiểm thử đã rollback/xóa nhưng AUTO_INCREMENT có thể có khoảng trống; không reset bộ đếm để làm đẹp id.

## 3. Giới hạn tại thời điểm 10/12 (lịch sử)

**Hiện tại:** T2 đã hoàn thành nghiệm thu A/B/C tại [ALL01 / PR #31](<t2-integration.md>); snapshot dưới đây không phải danh sách việc còn thiếu. Fixture hiện tại có 105 ảnh nhãn/icon, SQL check 142 thay cho 122 cũ.

- Chưa xác minh môi trường trên máy A/B; từng người phải cài/chạy và báo kết quả.
- XAMPP PHP hiện có chưa đúng phiên bản yêu cầu; chỉ portable đúng mốc đã được kiểm tra. Không ghi “cả nhóm đã đủ môi trường”.
- Chưa chạy SQL trên Oracle MySQL; chỉ nêu cú pháp mục tiêu MySQL 8.0.16+, không khẳng định đã test mọi phiên bản.
- Chưa có session/CSRF/auth nghiệp vụ, mail, upload, Model/Controller mới, lớp API Vue hay màn hình. Các endpoint trong [hợp đồng API](<../api-contract.md>) là tên/input/output đã chốt để triển khai tiếp, không phải endpoint đang chạy.
- Kiểm tra constraint không thay kiểm thử hai user mượn đồng thời, khóa phiên, trả hộ/trả lặp hoặc gửi email thật. Không đánh dấu các đầu việc BB/NC hoàn thành.
- Database seed chỉ để local; không public server API mẫu chưa có auth hoặc dùng mật khẩu demo cho môi trường thật.
