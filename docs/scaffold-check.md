# Kiểm tra bàn giao bộ khung No1

> **Hiện trạng T5 — 28/12/2026 UTC+7:** [T5-C01 #60](<checkpoints/t5-c01-admin-overview.md>) **Completed**: PR70 merged main `1297af4`, #60 Closed, CI HEAD/main SUCCESS; postmerge mới202 HTTP/PDO +34 browser PASS. [T5-C02 #65](<checkpoints/t5-c02-borrow-popup-multi-image.md>) **In Progress** trên `feat/t5-c02-borrow-popup-multi-image`: popup mượn/1–5 ảnh đã triển khai và kiểm thử, chưa merge/Closed/Completed. No15/profile, popup trả C03, CSV, nhiều ảnh thiết bị và các NC khác chưa triển khai. Mọi kết quả/ngày/SHA T2/T4 bên dưới là lịch sử, không phải test mới T5.

Kiểm tra ngày **07/12/2026 (UTC+7)**. **Snapshot lịch sử**, không dùng số file/hash/trạng thái chưa có nghiệp vụ ở đây để suy ra trạng thái hiện tại; xem [audit T2 mới nhất](<checkpoints/t2-readiness-audit.md>). Đây là kết quả kiểm tra **scaffolding**, không phải nghiệm thu bất kỳ chức năng của A/B/C hoặc checkpoint T2/T4/T5. Không thay đổi checkbox nghiệp vụ trong [PROGRESS](<../PROGRESS.md>).

## Phiên bản và môi trường kiểm tra

| Thành phần | Đã kiểm chứng |
|---|---|
| PHP | **8.6.0**, metadata chính thức và thực thi `PHP_VERSION` của bản portable |
| Node.js | **26.14.0 LTS Lithium**, release index chính thức và thực thi portable `node --version` |
| npm kiểm tra | **11.21.3**, đi kèm Node portable |
| Vue | **3.5.47**, metadata npm và phụ thuộc cài thực tế |
| Vite / plugin Vue | **8.4.1 / 6.1.1**, metadata, phụ thuộc cài thực tế và build |

Nguồn: [PHP 8.6.0](https://www.php.net/releases/index.php?json&version=8.6.0), [PHP Windows metadata](https://downloads.php.net/~windows/releases/releases.json), [Node release index](https://nodejs.org/dist/index.json), [Node LTS schedule](https://raw.githubusercontent.com/nodejs/Release/main/schedule.json), [Vue](https://registry.npmjs.org/vue/3.5.47), [Vite](https://registry.npmjs.org/vite/8.4.1), [plugin Vue](https://registry.npmjs.org/@vitejs%2fplugin-vue/6.1.1).

Archive portable đã đối chiếu SHA-256 từ nguồn chính thức trước khi giải nén/chạy; không đưa runtime vào repo và không chuyển Node/PHP mặc định của máy:

```text
Node 26.14.0 Windows x64 ZIP
3a86e25cddbf8d669289f91130c59ba6b0d4a0f4726a5a1d85f26ea50806920c

PHP 8.6.0 Windows x64 NTS vs18 ZIP
d4783fffe1f4ab072600daff1622a7a2df936957a787a338c59e3dbd4d846d98
```

Đối chiếu: [Node SHA-256](https://nodejs.org/dist/v26.14.0/SHASUMS256.txt), [PHP Windows SHA-256](https://downloads.php.net/~windows/releases/sha256sum.txt).

## Kết quả kỹ thuật

| Kiểm tra | Kết quả / giới hạn |
|---|---|
| Cài phụ thuộc theo lockfile | `npm ci` thành công bằng Node **26.14.0**; lockfile không thay đổi sau cài sạch |
| Phiên bản trực tiếp | `npm ls --depth=0` xác nhận Vue **3.5.47**, Vite **8.4.1**, plugin Vue **6.1.1** |
| Build frontend | `npm run build` thành công sau `npm ci` |
| Cú pháp JS | `node --check` thành công cho [main](<../final-frontend/src/main.js>) và [Vite config](<../final-frontend/vite.config.js>) |
| HTTP frontend | Dev entry, biến đổi Vue SFC và preview bản build trả **HTTP 200** trên cổng tạm; các test server đã được đóng |
| Cú pháp backend | `php -n -l` bằng PHP **8.6.0**, **5/5 tệp PHP gốc không có lỗi cú pháp** |
| Toàn vẹn backend | **5/5 tệp ở gốc `final-api`** trùng SHA-256 với bản nhận từ giảng viên; không thêm tệp backend mới |
| Thư mục trống | **7 tệp .gitkeep**, đều **0 byte**; chưa có SQL hay tệp nghiệp vụ trong các thư mục giữ chỗ |
| Phân công/tài liệu | Đã review điểm BB/NC, mốc cộng dồn, hồ sơ nộp và timeline theo nguồn; mọi checkbox nghiệp vụ vẫn chưa chọn |
| Git | Lần kiểm tra bộ khung ban đầu: repo riêng ở gốc dự án, HEAD **main**, chưa có commit/remote; việc đưa lên GitHub là bước bàn giao riêng theo yêu cầu sau đó |

Sau kiểm tra đã dọn thư mục phụ thuộc cài đặt và output build, chỉ giữ mã nguồn cùng [lockfile](<../final-frontend/package-lock.json>). Nhóm chạy lại `npm ci` trước khi dùng. Phạm vi bàn giao GitHub hiện gồm **28 tệp** trong bốn thư mục dự án, hai cấu hình Git và hai tài liệu ở gốc. Cả **20 tệp đầu vào ban đầu** vẫn nguyên trạng; các tệp nguồn chỉ dùng local không thuộc phạm vi Git theo dõi.

## Mã băm backend gốc (SHA-256)

| Tệp | SHA-256 |
|---|---|
| [JSON/CORS](<../final-api/app/common/api.php>) | `84098aceb17aaa8609cd46e27c843de8eb1b49fea21840fdecb3f6864f14758b` |
| [DB](<../final-api/app/common/db.php>) | `65fd145e176823b67cb7114369ed68d7221030b5c4886d4aa1560ca09d6207a6` |
| [Controller mẫu](<../final-api/app/controller/announcement.php>) | `ac8e6cf19fd65fecfdb3abffa2116a4f675922b8616d57d7eaba4b8fdbf6f0db` |
| [Validate/phân trang](<../final-api/app/controller/common.php>) | `adb3cd9f8e33cf924ce872cfa36e7b1e918b04c95a8b98f416a7ee1379d1d948` |
| [Model mẫu](<../final-api/app/model/announcement.php>) | `d3af492079d3911849fea6e0760ee7b6e4090cd01deeb0df61eb97bff2cd09d4` |

## Không nằm trong kiểm tra này

- Chưa cài/xác minh MySQL, kết nối PDO tới DB hoặc chạy API đọc/ghi thực tế; không tạo schema, SQL hay dữ liệu mẫu để kiểm thử.
- PHP lint không phải xác nhận runtime nghiệp vụ/extension/DB đã sẵn sàng trên máy từng thành viên.
- HTTP smoke test không phải kiểm thử trình duyệt end-to-end; frontend chỉ là nội dung giữ chỗ.
- Chưa có đăng nhập, phân quyền, API/Model/Controller mới, giao diện chức năng, upload, email hoặc helper mới.
- Không có nghiệm thu nghiệp vụ hoặc sản phẩm checkpoint nào được xác nhận chỉ bởi việc tạo bộ khung hoặc đưa mã lên GitHub. Xem [README](<../README.md>) để cài/chạy và cộng tác trên repository của nhóm.
