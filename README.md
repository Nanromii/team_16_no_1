# No1 — Quản lý mượn và trả thiết bị

> **Hiện trạng T5 — cập nhật CSV 02/01/2027 UTC+7:** [T5-B02 #63 / PR79](<docs/checkpoints/t5-b02-device-multi-image-edit.md>) **đã triển khai và merge main `bd66fb1`**, không còn chờ merge; kết quả/giới hạn trước merge tại checkpoint B02, chưa xác minh smoke exact-main mới trong lượt docs này, không tự suy Completed/#63 Closed. [T5-C01 #60](<docs/checkpoints/t5-c01-admin-overview.md>) Completed (PR70/main `1297af4`, #60 Closed). [T5-B01 #62](<docs/checkpoints/t5-b01-device-multi-image-create.md>) đã merge PR73/main `db79eeb`, #62 Closed. [T5-C02 #65 / PR71](<docs/checkpoints/t5-c02-borrow-popup-multi-image.md>) **Completed**: PR71 merged main `8680a90`, #65 Closed; review A COMMENTED đã xử lý, CI HEAD/main SUCCESS và smoke exact-main25unit+59outcome PASS. C04 đã merge kỹ thuật PR72/main `0005cb6`, nhưng live inbox/triển khai chưa nghiệm thu; #67 đã Closed thủ công (không đồng nghĩa Completed); không bật lịch/gửi thật. [T5-C03 #66](<docs/checkpoints/t5-c03-return-popup-multi-image.md>) **Completed**: PR76 merged main `703efc4`, #66 Closed; A review COMMENTED đã xử lý. CI exact HEAD794c21f/main703efc4 SUCCESS2/2; smoke mới exact-main **29loan unit+70outcome+36return-popup PASS** (không lấy full regression trước merge làm smoke mới). No15/profile [#59 OPEN](https://github.com/Nanromii/team_16_no_1/issues/59) **In Progress**, đã triển khai trên [PR77 OPEN](https://github.com/Nanromii/team_16_no_1/pull/77), chưa có trên main. B đã nhận xét qua PR comment (không có GitHub review/APPROVED): không có blocker chức năng; yêu cầu dọn trailing whitespace và xác nhận runtime CI, không phải APPROVED. Còn chờ CI HEAD cuối, merge, CI/smoke main và #59 Closed; bằng chứng audit mới xem [checkpoint No15](<docs/checkpoints/t5-a01-user-profile.md>). CSV **T5-B03 #64 đã triển khai trên [PR80 OPEN](https://github.com/Nanromii/team_16_no_1/pull/80), In Progress, chưa merge/Completed**; [audit và checklist](<docs/checkpoints/t5-b03-history-csv.md>). NC khác giữ trạng thái riêng. Kết quả T2/T4 bên dưới là lịch sử, không phải rerun T5.

> **T5-B01 #62 — 30/12/2026:** [PR #73](https://github.com/Nanromii/team_16_no_1/pull/73) đã merge main `db79eeb`, #62 Closed. No9 tạo1–10ảnh giữ tương thích1ảnh; [matrix/bằng chứng](<docs/checkpoints/t5-b01-device-multi-image-create.md>) ghi kết quả trước merge trên runtime pin. Chưa ghi nhận smoke main mới trong lượt xử lý PR71, không tự nhận Completed.

> **Hiện hành 30/12/2026 UTC+7:** [T5-C01 #60](<docs/checkpoints/t5-c01-admin-overview.md>) Completed/main1297af4, #60 Closed. [T5-C04 #67](<docs/checkpoints/t5-c04-overdue-reminder.md>) **đã merge kỹ thuật, In Progress nghiệm thu**: [PR #72](https://github.com/Nanromii/team_16_no_1/pull/72) merged main`0005cb6`; A review COMMENTED, CI HEAD/main SUCCESS2/2, smoke exact-main **65 reminder +15 CLI/HTTP PASS**. **Live inbox chưa nghiệm thu; #67 Closed thủ công, live acceptance chưa đủ/chưa Completed; không bật lịch/gửi thật.** [Runbook](<docs/overdue-reminder.md>). Các snapshot T2/T4/T5/B01, số test và checkbox lịch sử bên dưới giữ đúng thời điểm; không phải rerun hoặc trạng thái C04 hiện tại.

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

Sau khi đăng nhập Admin, menu **Thiết bị** (`#/devices`) và **Lịch sử mượn** (`#/history`) mở No8/No11; No11 có nút Export CSV, export toàn bộ kết quả theo bộ lọc **đang nhập** (không cần bấm Tìm kiếm), qua `history_csv.php` trên PR80; còn CI HEAD cuối/merge/smoke main/#64 Closed. **Thêm** (`#/devices/create`) và **Sửa** (`#/devices/edit?id=…`) là form No9/No10 thật, không placeholder. User có No16 → popup Mượn NC (T5-C02 Completed, đã merge PR71/main `8680a90`/#65 Closed) → popup Trả NC đã Completed qua PR76/main `703efc4`/#66 Closed; hai route BB một ảnh vẫn tương thích. Review A COMMENTED đã xử lý, CI HEAD/main và smoke sau merge đạt theo checkpoint C03. Quản lý user, quên/reset và đăng ký/kích hoạt cũng đã wired/main; **No15/profile và đổi mật khẩu đã triển khai trên PR77 OPEN, #59 OPEN/In Progress, chưa merge; B đã nhận xét qua PR comment (không có GitHub review/APPROVED), còn CI HEAD cuối/merge/CI và smoke main/Closed; CSV đã triển khai trên PR80 OPEN (chưa merge); NC còn lại theo tiến độ** (chi tiết audit tại [checkpoint No15](<docs/checkpoints/t5-a01-user-profile.md>)). C04 đã merge kỹ thuật PR72/main `0005cb6`; [runbook](<docs/overdue-reminder.md>) chỉ CLI, live inbox chưa nghiệm thu dù #67 đã Closed thủ công, không bật lịch/gửi thật. No9 đã có tạo1–10ảnh qua PR73/main `db79eeb` (#62 Closed), xem [checkpoint B01](<docs/checkpoints/t5-b01-device-multi-image-create.md>); No10 đã thêm/xóa riêng ảnh qua [PR79/#63](<docs/checkpoints/t5-b02-device-multi-image-edit.md>) và merge main `bd66fb1`; giữ tương thích BB một ảnh, không suy smoke sau merge từ test trên PR. T5-C01 #60 bổ sung Tổng quan hôm nay ngay dưới menu Admin: 4 thẻ từ DB, bảng5 lượt quá hạn lâu nhất, link số quá hạn tới History đã lọc; A đã [review COMMENTED](<https://github.com/Nanromii/team_16_no_1/pull/70#pullrequestreview-6527214196>), hai góp ý tùy chọn đã xử lý; PR70 merged main1297af4/#60 Closed, CI HEAD/main và postmerge202HTTP+34browser PASS — **Completed**. Xem [hồ sơ T5-C01](<docs/checkpoints/t5-c01-admin-overview.md>).

**Baseline T4 — 26/12/2026 (lịch sử, không bao gồm T5-C01):** [PR #56](https://github.com/Nanromii/team_16_no_1/pull/56) đã merge main **`02ba1db`**, #41 **Closed**; CI HEAD6f03b6f và main/run51942550228 SUCCESS. Đã kiểm riêng exact-main02ba1db: **2641 HTTP/PDO +49 browser PASS**. Không còn blocked/chờ PR/merge T4. PR56 không có review mới (`reviews=[]`), không ghi giả A APPROVED. **Tại snapshot T4 ngày26/12, T5 chưa triển khai.** Tổng quan Admin sau đó đã merge PR70/main1297af4 và #60 Closed; popup mượn T5-C02 sau đó Completed qua PR71/main `8680a90`/#65 Closed; No15/profile, đổi mật khẩu và NC khác chưa làm. [Tiến độ và ma trận T4](<PROGRESS.md>) · [Đối chiếu T4/docs](<docs/checkpoints/project-completion.md>).

## 6. Quy trình phát triển và CI

- Mỗi công việc dùng nhánh riêng từ `main`, commit theo **Conventional Commits** và tích hợp qua **Pull Request**; không push trực tiếp hoặc force-push `main`.
- Review chéo: **B review A, C review B, A review C**. PR cần đồng bộ `main`, xử lý phản hồi và đạt hai check **PHP lint** / **Frontend build** trước khi merge; không bắt buộc GitHub approval và không auto-merge.
- CI kiểm tra cú pháp/build, không thay thế kiểm thử nghiệp vụ, DB hoặc nghiệm thu.

Quy tắc bàn giao và nghiệm thu: [bàn giao nhóm](<docs/team-handoff.md#5-pr-checklist-và-tài-liệu>). Cấu hình tự động: [CI](<.github/workflows/ci.yml>) và [thông báo review](<.github/workflows/review-notification.yml>).

## 7. Tài liệu dự án

| Tài liệu | Nội dung |
|---|---|
| [Batch nhắc trả quá hạn](<docs/overdue-reminder.md>) | CLI/dry-run, config, cron/Task Scheduler và đối soát |
| [Thiết lập môi trường](<docs/development-setup.md>) | Runtime, cấu hình local và cách chạy |
| [Database dùng chung](<database/README.md>) | Schema, seed, fixture và tài khoản demo |
| [Hợp đồng API](<docs/api-contract.md>) | Endpoint, dữ liệu, quyền và xử lý lỗi |
| [Bàn giao nhóm](<docs/team-handoff.md>) | Điểm tích hợp, quy trình và điều kiện nghiệm thu |
| [Đặc tả No1](<docs/requirements/No1_muon_tra_thiet_bi.md>) | Yêu cầu nghiệp vụ chi tiết |
| [Bảng phân công](<docs/requirements/assigne_list.md>) | Phạm vi bắt buộc/nâng cao và trách nhiệm thành viên |
| [Giao diện tham khảo](<docs/requirements/No1_muon_tra_thiet_bi.html>) | Mẫu minh họa các màn hình |
| [Tiến độ dự án](<PROGRESS.md>) | Trạng thái, checklist và bằng chứng kiểm thử |

**Runtime No13 (T4):** PHP8.6 phải có `argon2id` trong `password_algos()`. Đăng ký mới dùng Argon2id để giữ đủ32 ký tự Unicode vượt72byte bcrypt; bcrypt tài khoản cũ vẫn verify bình thường, Admin/reset không đổi. Đây là fix đăng ký T4, không triển khai đổi mật khẩu/profile T5.
