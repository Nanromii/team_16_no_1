# No1 — Quản lý mượn và trả thiết bị

> **Hiện trạng 02/01/2027 (UTC+7):** toàn bộ feature BB đã có trên main, gồm No15 qua PR77/main `1dfcb7f`/#59 Closed và Tổng quan qua PR70/#60 Closed. T5-ALL01 #69 đang kiểm chứng tích hợp/hồ sơ, **chưa Completed** trước review/CI/merge/smoke/Closed. CSV PR80 đã merged main `99ed16d`/#64 Closed; không còn PR77/80 OPEN. Batch #61 đã triển khai trên [PR84](https://github.com/Nanromii/team_16_no_1/pull/84), In Progress review/test/docs, chưa merge/smoke main/Closed; live inbox #67 vẫn thiếu (Closed thủ công không đủ nghiệm thu). Viewer PR83 đã merge main `ad473d7`, #68 Closed; không nhận smoke mới của viewer trong lượt batch này. [Ma trận trạng thái, kết quả mới và giới hạn](<docs/checkpoints/t5-final-acceptance.md>). Nghiệm thu sau toàn bộ NC theo [T5-ALL02 #81](https://github.com/Nanromii/team_16_no_1/issues/81), không chặn BB.

> **T5-B01 #62 — 30/12/2026:** [PR #73](https://github.com/Nanromii/team_16_no_1/pull/73) đã merge main `db79eeb`, #62 Closed. No9 tạo1–10ảnh giữ tương thích1ảnh; [matrix/bằng chứng](<docs/checkpoints/t5-b01-device-multi-image-create.md>) ghi kết quả trước merge trên runtime pin. Chưa ghi nhận smoke main mới trong lượt xử lý PR71, không tự nhận Completed.

> **Snapshot lịch sử 30/12/2026 UTC+7 (trạng thái mới xem đầu tài liệu):** [T5-C01 #60](<docs/checkpoints/t5-c01-admin-overview.md>) Completed/main1297af4, #60 Closed. [T5-C04 #67](<docs/checkpoints/t5-c04-overdue-reminder.md>) **đã merge kỹ thuật, In Progress nghiệm thu**: [PR #72](https://github.com/Nanromii/team_16_no_1/pull/72) merged main`0005cb6`; A review COMMENTED, CI HEAD/main SUCCESS2/2, smoke exact-main **65 reminder +15 CLI/HTTP PASS**. **Live inbox chưa nghiệm thu; #67 Closed thủ công, live acceptance chưa đủ/chưa Completed; không bật lịch/gửi thật.** [Runbook](<docs/overdue-reminder.md>). Các snapshot T2/T4/T5/B01, số test và checkbox lịch sử bên dưới giữ đúng thời điểm; không phải rerun hoặc trạng thái C04 hiện tại.

Đồ án cuối kỳ của **nhóm 16**, xây dựng ứng dụng web quản lý thiết bị phục vụ giảng dạy: từ quản lý danh mục, tra cứu thiết bị đến mượn–trả và theo dõi lịch sử sử dụng.

## 1. Thành viên nhóm 16

| Vai trò | Họ và tên | MSSV | Email | GitHub |
|---|---|---|---|---|
| A | Hoàng Lê Tuấn | 22001653 | hoangletuan031004@gmail.com | [tuan-hoang-le](https://github.com/tuan-hoang-le) |
| B | Vũ Thu Hằng | 24001998 | yukialie2006@gmail.com | [Snowyn-856](https://github.com/Snowyn-856) |
| C | Vũ Quang Nam | 23001908 | vuquangnam2005@gmail.com | [Nanromii](https://github.com/Nanromii) |

## 2. Phạm vi dự án

- **Quản trị viên (Admin):** quản lý tài khoản giáo viên, phòng học, loại thiết bị và thiết bị; tra cứu lịch sử mượn và số liệu tổng quan.
- **Giáo viên (User):** đăng ký tài khoản, quản lý hồ sơ, tìm thiết bị khả dụng và thực hiện mượn–trả.

| Nhóm chức năng | Nội dung chính | Phụ trách |
|---|---|---|
| Tài khoản và phân quyền | Đăng nhập/đăng xuất, đăng ký/kích hoạt, quên/reset mật khẩu, quản lý user và hồ sơ | A |
| Phòng học | Tìm kiếm, thêm, sửa và xóa theo ràng buộc | B |
| Thiết bị và lịch sử | Quản lý thiết bị, ảnh và lịch sử mượn–trả | B |
| Loại thiết bị | Quản lý mã loại, tên loại và giới hạn giờ mượn | C |
| Mượn–trả và tổng quan | Tra cứu, mượn/trả đúng chủ sở hữu, chống mượn trùng và tổng quan admin | C |

```text
Tra cứu thiết bị khả dụng → Mượn thiết bị → Trả thiết bị → Lịch sử và tổng quan
```

Các chức năng nâng cao như nhiều ảnh, popup, xuất CSV và tác vụ nhắc trả được thực hiện sau phần bắt buộc. Bảng trên mô tả **phạm vi dự án**, không phải danh sách tính năng đã hoàn tất; trạng thái triển khai và nghiệm thu được theo dõi tại [tiến độ dự án](<PROGRESS.md>).

## 3. Công nghệ và kiến trúc

| Thành phần | Công nghệ / phiên bản |
|---|---|
| Backend | PHP thuần **8.6.0**, Model–Controller, PDO |
| Frontend | Vue **3.5.47**, Vite **8.4.1** |
| Môi trường JavaScript | Node.js **26.14.0**, npm |
| Cơ sở dữ liệu | MySQL-compatible; đã kiểm thử MariaDB **10.4.32**, chưa kiểm thử Oracle MySQL |
| Quản lý mã nguồn và CI | Git, GitHub, GitHub Actions |

```text
Vue → HTTP / JSON API → PHP Controller → Model / PDO → MySQL
```

## 4. Cấu trúc repository

```text
team_16_no_1/
├── final-api/app/      # Backend: common, controller, model
├── final-frontend/    # Giao diện Vue và kiểm thử frontend
├── database/          # Schema, seed, ảnh fixture và hướng dẫn DB
├── tests/             # Kiểm thử backend và tích hợp
├── docs/              # Yêu cầu, hướng dẫn, hợp đồng API và checkpoint
├── .github/workflows/ # CI và thông báo review
├── PROGRESS.md        # Tiến độ và checklist nghiệm thu
└── README.md
```

## 5. Cài đặt và khởi chạy

**Yêu cầu:** PHP **8.6.0** với `PDO`, `pdo_mysql`, `mbstring`, `fileinfo`, `intl`; Node.js **26.14.0**, npm và MySQL-compatible.

1. Clone repository và vào thư mục dự án:

   ```bash
   git clone https://github.com/Nanromii/team_16_no_1.git
   cd team_16_no_1
   ```

2. Làm theo [hướng dẫn database](<database/README.md>) để tạo DB mới, nạp schema/seed, cài ảnh fixture và cấu hình kết nối local tại [db.php](<final-api/app/common/db.php>). **Không import đè dữ liệu cần giữ.**
3. Mở hai terminal tại gốc repository:

   ```bash
   # Terminal 1 — Backend
   php -S 127.0.0.1:8000 -t final-api
   ```

   ```bash
   # Terminal 2 — Frontend
   npm --prefix final-frontend ci
   npm --prefix final-frontend run dev -- --host 127.0.0.1 --port 5173 --strictPort
   ```

Truy cập **http://127.0.0.1:5173/#/login** bằng tài khoản demo trong hướng dẫn DB. Dùng cùng host `127.0.0.1` cho frontend và backend để phiên đăng nhập hoạt động nhất quán.

Thiết lập runtime, build, cấu hình Windows/XAMPP và giới hạn upload: xem [hướng dẫn môi trường phát triển](<docs/development-setup.md>).

Sau khi đăng nhập **Admin**, dùng menu Phòng học, Loại thiết bị, Thiết bị, Lịch sử mượn và Quản lý user. Home có **Tổng quan hôm nay** đọc DB:4thẻ,5lượt quá hạn lâu nhất và link History đã lọc. **User** có tìm thiết bị, mượn/trả và **Hồ sơ cá nhân** (No15, đã main qua PR77/#59 Closed); hai route BB một ảnh vẫn hoạt động bên cạnh popup NC. No9/No10 đã có nhiều ảnh và History đã có CSV toàn bộ kết quả theo **bộ lọc đang nhập**, không chỉ trang hiện tại. Không cần import lại DB để nhận các tính năng T5. [Ma trận BB/NC và hồ sơ nghiệm thu](<docs/checkpoints/t5-final-acceptance.md>) phân biệt feature đã merge với gate nghiệm thu còn mở; batch xóa user đã triển khai trên [PR84](https://github.com/Nanromii/team_16_no_1/pull/84) nhưng chưa merge/nghiệm thu; reminder chưa đủ live acceptance. [Runbook batch](<docs/inactive-user-cleanup.md>) chỉ CLI, không tự bật cron/Task Scheduler. Viewer ảnh lớn đã merge [PR83/#68](https://github.com/Nanromii/team_16_no_1/pull/83) vào main `ad473d7`, #68 Closed; [wiring, kiểm thử và giới hạn](<docs/checkpoints/t5-sh01-image-viewer.md>). Không tự bật lịch hoặc gửi mail thật.

**Baseline T4 — 26/12/2026 (lịch sử, không bao gồm T5-C01):** [PR #56](https://github.com/Nanromii/team_16_no_1/pull/56) đã merge main **`02ba1db`**, #41 **Closed**; CI HEAD6f03b6f và main/run51942550228 SUCCESS. Đã kiểm riêng exact-main02ba1db: **2641 HTTP/PDO +49 browser PASS**. Không còn blocked/chờ PR/merge T4. PR56 không có review mới (`reviews=[]`), không ghi giả A APPROVED. **Tại snapshot T4 ngày26/12, T5 chưa triển khai.** Tổng quan Admin sau đó đã merge PR70/main1297af4 và #60 Closed; popup mượn T5-C02 sau đó Completed qua PR71/main `8680a90`/#65 Closed; Tại snapshot này No15/NC khác chưa làm; trạng thái sau đó theo ma trận T5 ở đầu tài liệu. [Tiến độ và ma trận T4](<PROGRESS.md>) · [Đối chiếu T4/docs](<docs/checkpoints/project-completion.md>).

## 6. Quy trình phát triển và CI

- Mỗi công việc dùng nhánh riêng từ `main`, commit theo **Conventional Commits** và tích hợp qua **Pull Request**; không push trực tiếp hoặc force-push `main`.
- Review chéo: **B review A, C review B, A review C**. PR cần đồng bộ `main`, xử lý phản hồi và đạt hai check **PHP lint** / **Frontend build** trước khi merge; không bắt buộc GitHub approval và không auto-merge.
- CI kiểm tra cú pháp/build, không thay thế kiểm thử nghiệp vụ, DB hoặc nghiệm thu.

Quy tắc bàn giao và nghiệm thu: [bàn giao nhóm](<docs/team-handoff.md#5-pr-checklist-và-tài-liệu>). Cấu hình tự động: [CI](<.github/workflows/ci.yml>) và [thông báo review](<.github/workflows/review-notification.yml>).

## 7. Tài liệu dự án

| Tài liệu | Nội dung |
|---|---|
| [Batch xóa user chưa kích hoạt](<docs/inactive-user-cleanup.md>) | CLI, concurrency, log/outcome và lịch chạy tham khảo (PR84 chưa merge) |
| [Batch nhắc trả quá hạn](<docs/overdue-reminder.md>) | CLI/dry-run, config, cron/Task Scheduler và đối soát |
| [Thiết lập môi trường](<docs/development-setup.md>) | Runtime, cấu hình local và cách chạy |
| [Database dùng chung](<database/README.md>) | Schema, seed, fixture và tài khoản demo |
| [Hợp đồng API](<docs/api-contract.md>) | Endpoint, dữ liệu, quyền và xử lý lỗi |
| [Bàn giao nhóm](<docs/team-handoff.md>) | Điểm tích hợp, quy trình và điều kiện nghiệm thu |
| [Đặc tả No1](<docs/requirements/No1_muon_tra_thiet_bi.md>) | Yêu cầu nghiệp vụ chi tiết |
| [Bảng phân công](<docs/requirements/assigne_list.md>) | Phạm vi bắt buộc/nâng cao và trách nhiệm thành viên |
| [Giao diện tham khảo](<docs/requirements/No1_muon_tra_thiet_bi.html>) | Mẫu minh họa các màn hình |
| [Tiến độ dự án](<PROGRESS.md>) | Trạng thái, checklist và bằng chứng kiểm thử |
| [Nghiệm thu T5](<docs/checkpoints/t5-final-acceptance.md>) | Ma trận27BB/8NC, lệnh/kết quả/giới hạn, gate review/merge |
| [Nghiệm thu sau toàn NC](<docs/checkpoints/t5-full-project-acceptance-plan.md>) | Kế hoạch #81, dependencies và checklist chưa thực hiện |
| [Báo cáo cuối kỳ](<docs/final-report.md>) | Kiến trúc, nghiệp vụ, kết quả và hồ sơ bàn giao BB |
| [Đóng góp thành viên](<docs/contributions.md>) | Issue/PR/commit/review thật theo A/B/C |

**Runtime No13 (T4):** PHP8.6 phải có `argon2id` trong `password_algos()`. Đăng ký mới dùng Argon2id để giữ đủ32 ký tự Unicode vượt72byte bcrypt; bcrypt tài khoản cũ vẫn verify bình thường, Admin/reset không đổi. Đây là fix đăng ký T4, không triển khai đổi mật khẩu/profile T5.
