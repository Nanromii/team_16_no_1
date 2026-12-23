# No1 — Quản lý mượn và trả thiết bị

Đồ án cuối kỳ của **nhóm 16**, xây dựng ứng dụng web quản lý việc sử dụng thiết bị phục vụ giảng dạy. Hệ thống hỗ trợ quản lý phòng học, danh mục thiết bị và quá trình mượn–trả, đồng thời theo dõi lịch sử sử dụng và các lượt mượn quá hạn.

## 1. Thành viên nhóm 16

| Vai trò | Họ và tên | MSSV | Email | GitHub |
|---|---|---|---|---|
| A | Hoàng Lê Tuấn | 22001653 | hoangletuan031004@gmail.com | [tuan-hoang-le](https://github.com/tuan-hoang-le) |
| B | Vũ Thu Hằng | 24001998 | yukialie2006@gmail.com | [Snowyn-856](https://github.com/Snowyn-856) |
| C | Vũ Quang Nam | 23001908 | vuquangnam2005@gmail.com | [Nanromii](https://github.com/Nanromii) |

## 2. Phạm vi dự án

### Đối tượng sử dụng

- **Quản trị viên (Admin):** quản lý tài khoản giáo viên, phòng học, loại thiết bị và thiết bị; tra cứu lịch sử mượn và theo dõi số liệu tổng quan.
- **Giáo viên (User):** đăng ký tài khoản, quản lý hồ sơ, tìm thiết bị khả dụng và thực hiện mượn–trả.

### Chức năng bắt buộc

| Nhóm chức năng | Nội dung | Phụ trách |
|---|---|---|
| Tài khoản và phân quyền | Đăng nhập/đăng xuất, kiểm tra quyền phía server, đăng ký và kích hoạt qua email, quên/reset mật khẩu, quản lý user và hồ sơ cá nhân | A |
| Phòng học | Tìm kiếm, đăng ký, chỉnh sửa và kiểm tra ràng buộc khi xóa phòng học | B |
| Thiết bị và lịch sử | Tìm kiếm, đăng ký, chỉnh sửa thiết bị với mã theo loại và một ảnh; tra cứu, lọc và phân trang lịch sử mượn | B |
| Loại thiết bị | Quản lý mã loại, tên loại và thời gian mượn tối đa | C |
| Mượn–trả và tổng quan | Tìm thiết bị khả dụng, mượn theo phòng học và thời gian, trả thiết bị của chính người mượn, chống mượn trùng/trả lặp và hiển thị tổng quan admin | C |

Luồng nghiệp vụ chính:

```text
Tra cứu thiết bị khả dụng → Mượn thiết bị → Trả thiết bị → Lịch sử và tổng quan
```

Thông tin mượn–trả bao gồm phòng học, thời gian, ghi chú và ảnh ghi nhận tình trạng thiết bị. Nghiệp vụ kiểm tra giới hạn giờ mượn theo loại, quyền sở hữu lượt mượn và các thao tác đồng thời.

**Chức năng nâng cao:** nhiều ảnh, popup mượn–trả/xem ảnh lớn, xuất CSV lịch sử, tác vụ định kỳ xóa tài khoản chưa kích hoạt và gửi email nhắc trả quá hạn. Các mục này được thực hiện sau khi phần bắt buộc đã ổn định.

**T2 — Hoàn thành nghiệm thu · 20/12/2026:** chín Issue cá nhân và **[T2-ALL01 #13](https://github.com/Nanromii/team_16_no_1/issues/13)** đã chốt tại **[PR #31](https://github.com/Nanromii/team_16_no_1/pull/31)**: Auth/Session/CSRF, login/logout, Header/Home theo vai trò, upload/API client, No2/No3/No5/No6 và cải thiện UI/UX. Chủ repo thực hiện 64 bước demo pass, xác nhận máy/nghiệm thu cho A/B/C; hồi quy kỹ thuật và hồ sơ đã đồng bộ. Giảng viên chấm trực tiếp repo public/`main`, không cần gửi bài riêng. T4/T5/NC vẫn theo kế hoạch riêng. Xem [tiến độ](<PROGRESS.md>) và [bàn giao nhóm](<docs/team-handoff.md>).

## 3. Công nghệ và kiến trúc

| Thành phần | Công nghệ / phiên bản | Vai trò |
|---|---|---|
| Backend | PHP thuần **8.6.0** | Model–Controller, PDO; không dùng framework PHP |
| Frontend | Vue.js **3.5.47** | Giao diện ứng dụng |
| Môi trường JavaScript | Node.js **26.14.0 LTS**, npm | Cài đặt phụ thuộc và chạy công cụ frontend |
| Công cụ build | Vite **8.4.1**, plugin Vue **6.1.1** | Phát triển và biên dịch Vue |
| Cơ sở dữ liệu | MySQL-compatible, PDO (`pdo_mysql`) | Đã test MariaDB **10.4.32** trong XAMPP; SQL hướng tới MySQL **8.0.16+**, chưa kiểm thử Oracle MySQL |
| Quản lý mã nguồn và CI | Git, GitHub, GitHub Actions | Cộng tác qua Pull Request và kiểm tra tự động |

```text
Vue → HTTP / JSON API → PHP Controller → Model / PDO → MySQL
```

Model phụ trách truy cập dữ liệu; Controller tiếp nhận yêu cầu, kiểm tra dữ liệu/quyền và trả JSON. Giao diện Vue giao tiếp với backend thông qua API.

## 4. Cấu trúc repository

```text
team_16_no_1/
├── .github/workflows/
│   ├── ci.yml                    # Kiểm tra PHP và build Vue
│   └── review-notification.yml   # Yêu cầu review sau khi CI thành công
├── .gitattributes
├── .gitignore
├── database/
│   ├── schema.sql                # Bảng, quan hệ và ràng buộc
│   ├── seed.sql                  # Dữ liệu giả dùng phát triển
│   ├── verify.sql                # Kiểm tra seed bằng SQL
│   ├── check.php                 # Kiểm tra ràng buộc, chỉ PHP CLI
│   ├── fixtures/                 # Ảnh PNG giả và hướng dẫn cài
│   └── README.md                 # Import, quan hệ và quyết định DB
├── docs/
│   ├── requirements/             # Đặc tả gốc, giữ nguyên
│   ├── checkpoints/              # Bằng chứng kiểm tra/bàn giao
│   ├── development-setup.md      # Môi trường XAMPP và runtime
│   ├── api-contract.md           # Hợp đồng và phạm vi API đã triển khai
│   ├── auth-integration.md       # Session, phân quyền và CSRF
│   ├── upload-integration.md     # Helper upload một ảnh
│   ├── api-client.md             # Cách gọi API từ Vue
│   ├── team-handoff.md           # Bàn giao A/B/C
│   └── scaffold-check.md
├── final-api/
│   └── app/
│       ├── common/               # DB, JSON/CORS, auth/CSRF và upload ảnh
│       ├── controller/           # Tiếp nhận và xử lý yêu cầu
│       └── model/                # Truy cập dữ liệu
├── final-frontend/
│   ├── public/
│   ├── src/
│   │   ├── assets/
│   │   ├── components/
│   │   ├── services/             # API client Vue (api.js)
│   │   ├── views/
│   │   ├── App.vue
│   │   └── main.js
│   ├── .npmrc
│   ├── .nvmrc
│   ├── index.html
│   ├── package.json
│   ├── package-lock.json
│   └── vite.config.js
├── PROGRESS.md
└── README.md
```

## 5. Cài đặt và khởi chạy

### 5.1. Yêu cầu môi trường

- PHP **8.6.0**, bật `PDO`, `pdo_mysql`, `mbstring`, `fileinfo` và `intl` (chuẩn hóa Unicode NFC cho No3).
- Node.js **26.14.0** và npm.
- MySQL-compatible và Git; máy kiểm tra dùng MariaDB **10.4.32** của XAMPP.

Xem [thiết lập XAMPP/Windows](<docs/development-setup.md>) để dùng đường dẫn executable rõ ràng. XAMPP hiện tại của máy chuẩn bị chỉ có PHP **8.2.12**, Node mặc định **24.22.3**; kiểm tra đúng mốc đã dùng PHP8.6/Node26 portable riêng, không thay XAMPP hoặc runtime mặc định toàn máy.

Kiểm tra môi trường:

```bash
php --version
php -m
node --version
npm --version
mysql --version
```

Lấy mã nguồn:

```bash
git clone https://github.com/Nanromii/team_16_no_1.git
cd team_16_no_1
```

### 5.2. Frontend

Từ thư mục gốc repository:

```bash
cd final-frontend
npm ci
npm run dev
```

Frontend chạy tại **http://127.0.0.1:5173/**. Cài đặt phụ thuộc sử dụng [lockfile](<final-frontend/package-lock.json>); phiên bản Node được khai báo tại [.nvmrc](<final-frontend/.nvmrc>) và [package.json](<final-frontend/package.json>).

Build và xem thử bản biên dịch, chạy trong thư mục frontend:

```bash
npm run build
npm run preview -- --host 127.0.0.1 --port 4173 --strictPort
```

Bản preview chạy tại **http://127.0.0.1:4173/**.

### 5.3. Backend và cơ sở dữ liệu

Mở terminal khác tại thư mục gốc repository:

```bash
php -S 127.0.0.1:8000 -t final-api
```

- Địa chỉ backend: **http://127.0.0.1:8000**.
- Endpoint mẫu: **http://127.0.0.1:8000/app/controller/announcement.php**.
- Cấu hình kết nối MySQL tại [db.php](<final-api/app/common/db.php#L12-L19>): host `127.0.0.1`, port `3306`, database `final_course`, user `root`, mật khẩu rỗng cho môi trường phát triển.

Trước khi gọi API, làm theo [hướng dẫn database](<database/README.md>): tạo database **mới/trống**, import [schema](<database/schema.sql>) → [seed](<database/seed.sql>) → [verify](<database/verify.sql>), rồi [cài ảnh fixture](<database/fixtures/README.md>). Không import đè database có dữ liệu cần giữ. Tài khoản demo đã đăng nhập được tại `http://127.0.0.1:5173/#/login` qua A02; dùng tài khoản local trong hướng dẫn database. `GET session.php` chỉ mở/kiểm tra phiên; `POST login.php` mới xác thực mật khẩu.

API mẫu announcement đã đọc/ghi được database nhưng **chưa có auth**, chỉ dùng local smoke test. Nghiệp vụ T2 hiện có: `GET session.php`, `POST login.php/logout.php`, `classrooms.php` **GET/POST/DELETE**, `device_types.php` **GET/POST/DELETE** và `GET device_type_options.php`. Vue có login, hai Home/Admin–User và các route `#/classrooms`, `#/classrooms/create`, `#/device-types`, `#/device-types/create` dưới Header chung. Các API quản trị kiểm tra quyền phía server.

**No7/T4-C01 đã merge main:** [PR #43](https://github.com/Nanromii/team_16_no_1/pull/43) (`19a954f`), #38 Closed; `device_types.php` PUT validate/update, route `#/device-types/{id}/edit`, ba bước/transaction/khóa. [Checkpoint No7](<docs/checkpoints/t4-c01-device-type-edit.md>) phân biệt test lịch sử và smoke main mới21/12.

**No4/T4-B01 Completed — [PR #46](https://github.com/Nanromii/team_16_no_1/pull/46) merged main `d5e0894`, #35 Closed:** Admin → Phòng học → **Sửa**, route `#/classrooms/edit?id=<id>`; ba bước, avatar tùy chọn/giữ cũ, multipart validate/update, transaction và dọn ảnh sau commit. [Checkpoint No4](<docs/checkpoints/t4-b01-classroom-edit.md>) ghi review C COMMENTED, CI HEAD/main2/2 xanh và smoke exact-main22/12: HTTP/DB212 + Chrome28 + unit72/build; hồi quy No2/No3/khóa/rollback/cleanup/lifecycle/mobile PASS. Không suy ra toàn T4 đã nghiệm thu.

**No16/T4-C02 Completed:** [PR #44](https://github.com/Nanromii/team_16_no_1/pull/44) (`92efc8f`), #39 Closed; `GET user_devices.php` và `#/user/devices` chỉ User hoạt động, lọc rảnh/mượn/của tôi, 10/20 dòng, privacy server. [Checkpoint C02](<docs/checkpoints/t4-c02-user-device-search.md>) ghi test/review/CI/smoke theo nguồn.

**No17/No18 — C03 #40 đang triển khai trên branch này, chưa merge:** User → Thiết bị → Mượn dùng `#/user/devices/{device_id}/borrow`; Trả dùng `#/user/loans/{transaction_id}/return`. Hai trang riêng, một ảnh jpg/jpeg/png ≤5 MiB mỗi thao tác; API kiểm session/CSRF, thời lượng UTC+7/max_hours hiện hành và chủ sở hữu, transaction/khóa/rollback. Thành công/Hủy về No16 giữ applied filter/page/size rồi xác minh/tải lại. Không retry POST; mất response phải đọc lại trạng thái. [Checkpoint C03](<docs/checkpoints/t4-c03-borrow-return.md>) có expected/actual, lệnh chạy và giới hạn. Không triển khai Admin devices/history, email/profile/dashboard T4/T5 hoặc NC từ phần C này.

**Giới hạn server upload:** PHP 8.6 built-in có thể trả HTML 413 trước controller khi request vượt `post_max_size`. Ca này đã kiểm chứng JSON chuẩn bằng Apache riêng + PHP 8.6 CGI; không coi built-in là môi trường nghiệm thu đầy đủ lỗi upload. Xem cấu hình và cách kiểm tra trong [thiết lập môi trường](<docs/development-setup.md>).

CORS backend cho phép `http://127.0.0.1:5173` và `http://localhost:5173`. Khi tích hợp API, sử dụng frontend ở cổng **5173**; origin của bản preview cổng 4173 chưa nằm trong cấu hình CORS.

## 6. Quy trình phát triển và CI

### Nhánh và Pull Request

Mỗi công việc được thực hiện trên một nhánh tạo từ `main` mới nhất:

```bash
git switch main
git pull --ff-only origin main
git switch -c feat/a-login
```

Sau khi hoàn thành và kiểm thử cục bộ, tạo commit, push nhánh và mở Pull Request vào `main`. PR nêu rõ phạm vi thay đổi, công việc liên quan và cách kiểm thử.

**Review chéo:** B review phần A, C review phần B, A review phần C.

Nhánh `main` được bảo vệ:

- Thay đổi phải qua PR; không push trực tiếp, force-push hoặc xóa nhánh, kể cả quản trị viên.
- **Không bắt buộc approval** để merge. Review chéo được duy trì để kiểm tra chất lượng nhưng không khóa việc tích hợp.
- PR phải cập nhật với `main`, giải quyết các trao đổi review và vượt qua hai check bắt buộc **`PHP lint`**, **`Frontend build`**. Người có quyền chủ động merge; không tự động merge khi CI thành công.

### GitHub Actions

[Workflow CI](<.github/workflows/ci.yml>) chạy khi mở/cập nhật PR hướng vào `main` và sau mỗi lần merge vào `main`.

| Check | Nội dung |
|---|---|
| `PHP lint` | Xác minh PHP **8.6.0** và kiểm tra cú pháp các tệp backend bằng `php -n -l` |
| `Frontend build` | Xác minh Node **26.14.0**, cài phụ thuộc bằng `npm ci` và build Vue bằng `npm run build` |

CI hiện kiểm tra cú pháp và khả năng biên dịch; chưa bao gồm kiểm thử tích hợp cơ sở dữ liệu, kiểm thử nghiệp vụ hoặc triển khai ứng dụng.

### Thông báo công việc và review

[Workflow thông báo review](<.github/workflows/review-notification.yml>) xử lý PR đang mở, không phải bản nháp và hướng vào `main`, sau khi **cả hai check CI của commit mới nhất** thành công:

| Tác giả PR | Người được yêu cầu review |
|---|---|
| A — `tuan-hoang-le` | B — `Snowyn-856` |
| B — `Snowyn-856` | C — `Nanromii` |
| C — `Nanromii` | A — `tuan-hoang-le` |

Workflow tạo yêu cầu review và bình luận trên PR để thông báo cho tác giả/người review. Thông báo được đánh dấu theo commit để hạn chế lặp khi chạy lại CI; nếu reviewer đã review commit hiện tại thì không yêu cầu lại. PR chuyển từ Draft sang Ready for review sẽ chạy CI trước khi thông báo. Nếu chưa tạo được yêu cầu chính thức, bình luận ghi rõ trạng thái; sau khi người review có quyền phù hợp, có thể chạy lại CI để thử lại.

Issue được giao qua mục **Assignees**; GitHub sử dụng thông báo sẵn có để báo cho người nhận. Không cần workflow gửi email riêng cho issue.

Mỗi thành viên cần chấp nhận lời mời cộng tác và tự bật **Email** cho thông báo tham gia/được nhắc tên/yêu cầu review tại [Settings → Notifications](https://github.com/settings/notifications), dùng địa chỉ đã xác minh tại [Settings → Emails](https://github.com/settings/emails). Email được GitHub gửi theo cài đặt cá nhân, không lấy địa chỉ từ bảng thành viên. Yêu cầu review và bình luận có thể tạo các thông báo riêng; repository không kiểm soát số lượng hoặc việc giao email vào hộp thư.

## 7. Tài liệu dự án

Chỉ liệt kê tài liệu chính, dùng lâu dài. Hồ sơ kiểm thử, rà soát/gỡ block, ảnh và ghi nhận theo từng PR/checkpoint đặt tại `docs/checkpoints/`, được liên kết từ [tiến độ](<PROGRESS.md>) hoặc tài liệu bàn giao liên quan; không thêm từng hồ sơ phụ vào bảng này ở các giai đoạn sau.

| Tài liệu | Nội dung |
|---|---|
| [Thiết lập môi trường](<docs/development-setup.md>) | XAMPP, runtime đúng phiên bản và cách chạy |
| [Database dùng chung](<database/README.md>) | Import SQL, quan hệ, dữ liệu mẫu và tài khoản demo |
| [Hợp đồng API](<docs/api-contract.md>) | Endpoint, tham số, JSON, validate, phân trang và session/quyền |
| [Bàn giao nhóm](<docs/team-handoff.md>) | Chủ sở hữu, cách tích hợp và điều kiện bắt đầu các việc tiếp theo |
| [Đặc tả No1](<docs/requirements/No1_muon_tra_thiet_bi.md>) | Quy tắc nghiệp vụ, điều kiện kiểm tra và thao tác từng màn hình |
| [Bảng phân công và yêu cầu](<docs/requirements/assigne_list.md#L1-L92>) | Phạm vi bắt buộc/nâng cao và phân chia công việc theo đề tài |
| [Giao diện tham khảo](<docs/requirements/No1_muon_tra_thiet_bi.html>) | Mẫu minh họa các màn hình; tải về và mở bằng trình duyệt |
| [Tiến độ dự án](<PROGRESS.md>) | Checklist theo thành viên, kế hoạch 5 tuần và các checkpoint |
