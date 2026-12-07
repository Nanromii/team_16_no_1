# Nhóm 16 — No1: Quản lý mượn và trả thiết bị

Bộ khung ban đầu cho **nhóm 16, gồm 3 thành viên**, quản lý mã nguồn trên GitHub. Backend PHP Model–Controller do giảng viên cung cấp được giữ nguyên; frontend Vue chỉ có điểm khởi động và thông báo giữ chỗ.

| Vai trò | Họ và tên | MSSV | Email đã cung cấp | Tên tài khoản GitHub |
|---|---|---|---|---|
| **A** | Hoàng Lê Tuấn | `22001653` | Email: `hoangletuan031004@gmail.com` | tuan-hoang-le |
| **B** | Vũ Thu Hằng | `24001998` | Email: `yukialie2006@gmail.com` | Snowyn-856 |
| **C** | Vũ Quang Nam | `23001908` | Email: `vuquangnam2005@gmail.com` | `Nanromii` |

Repository: [**Nanromii/team_16_no_1**](https://github.com/Nanromii/team_16_no_1) — chủ sở hữu **Nanromii**, nhánh chính **`main`**. Tại thời điểm cấu hình CI ngày 07/12/2026, repository đang ở chế độ **public**; tác vụ CI không thay đổi chế độ này hoặc tự gửi lời mời cộng tác. Quyền đọc repo không đồng nghĩa quyền push hoặc duyệt PR: chủ sở hữu cần cấp quyền phù hợp cho thành viên. Không suy ra username GitHub từ email. Phân công chi tiết giữ ký hiệu **A/B/C** để đối chiếu tài liệu giảng viên trong [PROGRESS](<PROGRESS.md>).

**Chưa triển khai nghiệp vụ.** Không có thiết kế database, SQL, dữ liệu mẫu, đăng nhập/phân quyền, API/Model/Controller mới, màn hình chức năng, upload ảnh, gửi email hoặc tiện ích dùng chung mới. Các chức năng trong [PROGRESS](<PROGRESS.md>) chỉ là công việc để A/B/C thực hiện sau, tất cả mặc định **Chưa bắt đầu**.

## 1. Tài liệu và phạm vi

Đọc theo thứ tự:

1. [Bảng phân công và checkpoint](<docs/requirements/assigne_list.md#L1-L92>).
2. [Đặc tả No1](<docs/requirements/No1_muon_tra_thiet_bi.md>).
3. [HTML minh họa](<docs/requirements/No1_muon_tra_thiet_bi.html>) — mở trực tiếp trong trình duyệt để tham khảo, không phải giao diện ứng dụng đã làm.
4. [Phân công A/B/C, checklist BB/NC và timeline 5 tuần](<PROGRESS.md>).

Các tài liệu trong `docs/requirements/` là bản sao nguyên trạng. Thư mục tài liệu nhận ban đầu `cuoi ky/` vẫn được giữ trên máy nhưng được bỏ qua bởi Git để không đưa bản sao backend/ZIP và các đề không liên quan vào repo. Repository chỉ gồm mã nguồn, tài liệu dự án và cấu hình Git cần thiết.

Bộ khung [kết nối DB](<final-api/app/common/db.php>), [JSON/CORS](<final-api/app/common/api.php>), [validate/phân trang](<final-api/app/controller/common.php>) và [Controller mẫu](<final-api/app/controller/announcement.php>)/[Model mẫu](<final-api/app/model/announcement.php>) không được viết lại hoặc sửa trong lần khởi tạo này.

## 2. Phiên bản — đã đối chiếu nguồn chính thức

Kết quả kiểm tra ngày **07/12/2026 (UTC+7)**: **cả ba phiên bản mốc đều khả dụng**. Không tự hạ/nâng hoặc dùng `latest` thay cho yêu cầu.

| Thành phần | Yêu cầu / bản cố định | Bằng chứng khả dụng |
|---|---|---|
| PHP | **8.6.0**, thuộc 8.6.x | [PHP release JSON](https://www.php.net/releases/index.php?json&version=8.6.0): `version = 8.6.0`, phát hành **19/11/2026** |
| Vue.js | **3.5.47**, thuộc 3.5.x | [npm exact version](https://registry.npmjs.org/vue/3.5.47): `version = 3.5.47`, có tarball/integrity |
| Node.js | **26.14.0**, thuộc 26.x **LTS Lithium** | [Node release index](https://nodejs.org/dist/index.json): `v26.14.0`, **30/11/2026**, `lts = Lithium`, đi kèm npm `11.21.3` |
| Vite | **8.4.1** | [npm metadata](https://registry.npmjs.org/vite/8.4.1); đề không chỉ định bản Vite, chọn và cố định bản đã xác minh |
| Plugin Vue cho Vite | **6.1.1** | [npm metadata](https://registry.npmjs.org/@vitejs%2fplugin-vue/6.1.1); cần để biên dịch Vue SFC |
| MySQL | Đề chưa chỉ định phiên bản | Nhóm thống nhất phiên bản MySQL, dùng PDO và driver `pdo_mysql`; không tự chuyển sang hệ quản trị khác |
| Git | Không chỉ định phiên bản | Máy khởi tạo có Git `2.45.1.windows.1` |

[Lịch phát hành Node chính thức](https://raw.githubusercontent.com/nodejs/Release/main/schedule.json) cũng xác nhận nhánh v26 là LTS Lithium từ **28/10/2026**. Metadata của Vite/plugin cho phép Node `^20.19.0 || >=22.12.0`; peer của plugin chấp nhận Vue 3.5.47 và Vite 8.4.1. Đây là kiểm tra tương thích metadata, không thay cho kiểm thử chạy.

### Hiện trạng máy lúc khởi tạo

- Node mặc định: **24.22.3**, npm **11.19.1** — **không phải** phiên bản Node yêu cầu.
- Chưa tìm thấy `php`, `mysql` hoặc `composer` trong PATH; điều này không khẳng định chúng chưa được cài ở vị trí khác. Dự án hiện không cần Composer vì backend gốc không khai báo phụ thuộc Composer.
- Không đổi Node mặc định, không cài PHP/MySQL toàn máy. Kiểm tra bằng Node **26.14.0 portable** và PHP **8.6.0 portable** trong thư mục tạm riêng; cả hai archive được đối chiếu SHA-256 trước khi chạy.
- [Cấu hình Node](<final-frontend/.nvmrc>) và [engine trong package](<final-frontend/package.json>) ghi chính xác `26.14.0`; [cấu hình npm](<final-frontend/.npmrc>) bật `engine-strict` và lưu phiên bản chính xác.

## 3. Cấu trúc thư mục

```text
finalterm/                         # gốc repo độc lập, nhánh main
├── .github/workflows/ci.yml        # CI trên PR và sau merge vào main
├── .gitignore
├── .gitattributes                 # giữ byte gốc của backend khi Git checkout
├── README.md
├── PROGRESS.md
├── final-api/                     # sao chép nguyên trạng 5 tệp PHP giảng viên
│   └── app/
│       ├── common/                # api.php, db.php
│       ├── controller/            # common.php, announcement.php
│       └── model/                 # announcement.php
├── final-frontend/
│   ├── .npmrc
│   ├── .nvmrc
│   ├── package.json
│   ├── package-lock.json
│   ├── index.html
│   ├── vite.config.js
│   ├── public/.gitkeep
│   └── src/
│       ├── main.js
│       ├── App.vue                # thông báo giữ chỗ, không phải màn hình chức năng
│       ├── assets/.gitkeep
│       ├── components/.gitkeep
│       ├── views/.gitkeep
│       └── services/.gitkeep      # chưa có lớp gọi API
├── database/.gitkeep              # chưa có SQL / dữ liệu mẫu
└── docs/
    ├── requirements/             # tài liệu nguồn, không sửa nội dung
    └── checkpoints/.gitkeep      # chỗ để hồ sơ nộp ở các giai đoạn sau
```

Các thư mục trống chỉ dùng `.gitkeep` để Git theo dõi. Không tạo sẵn tệp nghiệp vụ cho A/B/C. Không cài Router, Pinia, Axios, UI framework, TypeScript, công cụ test/lint hoặc thư viện ngoài Vue + Vite + plugin Vue; nhóm chỉ bổ sung khi thực sự cần và thống nhất.

## 4. Cài đặt môi trường

### 4.1. Node.js 26.14.0

Tải đúng hệ điều hành/kiến trúc từ [thư mục phát hành Node 26.14.0](https://nodejs.org/dist/v26.14.0/) và đối chiếu [SHA-256 chính thức](https://nodejs.org/dist/v26.14.0/SHASUMS256.txt). Không cần thay môi trường hệ thống nếu dùng bản portable.

Nếu đã dùng nvm, có thể dùng các lệnh sau; đây là thao tác **thành viên tự thực hiện**, lần khởi tạo không chạy `nvm use`:

```text
nvm install 26.14.0
nvm use 26.14.0
node --version
npm --version
```

`node --version` phải in **v26.14.0**. [Cấu hình .nvmrc](<final-frontend/.nvmrc>) không tự chuyển Node khi dùng nvm-windows; cần chọn phiên bản rõ ràng hoặc dùng portable trong terminal riêng. npm đi kèm bản Node chính thức là 11.21.3; đề không ràng buộc riêng phiên bản npm.

### 4.2. PHP 8.6.0 và MySQL

- Cài đúng PHP **8.6.0** từ [PHP downloads](https://www.php.net/downloads.php) / [PHP for Windows](https://windows.php.net/download/) và kiểm tra checksum. Không mặc định dùng PHP đi kèm XAMPP/Laragon nếu khác bản yêu cầu.
- Xác minh các extension `PDO`, `pdo_mysql`, `mbstring` mà bộ khung gốc cần. Những phần nghiệp vụ khác do nhóm bổ sung sau sẽ tự ghi lại extension cần thêm.
- Cài MySQL theo phiên bản nhóm thống nhất, dùng [MySQL downloads](https://dev.mysql.com/downloads/). Không tạo schema, bảng hoặc dữ liệu mẫu trong bước scaffolding.

```text
php --version
php -m
mysql --version
```

Cấu hình hiện có trong [DB gốc](<final-api/app/common/db.php#L12-L19>): host `127.0.0.1`, port `3306`, database `final_course`, user `root`, password rỗng. **Giữ nguyên trong bộ khung**; đây không phải thông tin triển khai production. DB và bảng mẫu chưa được tạo nên chưa thể nghiệm thu API đọc/ghi. Nếu cần cấu hình khác, nhóm trao đổi với giảng viên về cách cấu hình được phép trước khi sửa; không giả định backend đọc biến môi trường từ tệp (hiện chưa có chức năng này), không commit mật khẩu thật.

## 5. Cài và chạy frontend

Mở terminal tại gốc repo, bảo đảm đang dùng **Node 26.14.0**:

```text
cd final-frontend
node --version
npm ci
npm run dev
```

- Truy cập **http://127.0.0.1:5173/**. Chỉ hiển thị tên dự án và thông báo chưa triển khai nghiệp vụ.
- Vite cố định host/port và `strictPort`; nếu cổng 5173 đang dùng, dừng tiến trình chiếm cổng hoặc thống nhất cấu hình sau, không tự chạy lệch cổng khiến CORS không khớp.
- Không mở trực tiếp entry HTML frontend bằng `file://`; phải dùng Vite.
- Không bỏ qua `engine-strict`, không dùng `--force` để cài với Node sai phiên bản.
- Giữ [lockfile npm](<final-frontend/package-lock.json>) trong Git; dùng `npm ci` để các máy nhận cùng cây phụ thuộc. Không chạy generator `latest` đè lên bộ khung.

Build và xem thử bản build:

```text
npm run build
npm run preview -- --host 127.0.0.1 --port 4173 --strictPort
```

Mở **http://127.0.0.1:4173/** để xem bản build. Cổng 4173 chỉ để xem frontend giữ chỗ; CORS backend gốc chưa cho phép origin 4173, không dùng preview này để nghiệm thu API nghiệp vụ. Dừng dev/preview bằng `Ctrl+C`.

## 6. Khởi chạy bộ khung backend

Ở **terminal khác tại gốc repo**, sau khi có PHP đúng bản và extension:

```text
php --version
php -S 127.0.0.1:8000 -t final-api
```

Đây là PHP development server, không dùng cho production. Controller mẫu sẵn có tại **http://127.0.0.1:8000/app/controller/announcement.php**. `/` có thể trả 404 vì bộ khung không có index/router; không thêm endpoint hoặc router mới chỉ để tạo trang chào.

- GET/POST/PUT/DELETE mẫu cần MySQL, database và bảng phù hợp: hiện chưa được chuẩn bị do giới hạn chỉ scaffolding. **Không coi lỗi thiếu DB là chức năng đã hoàn thiện.**
- Khi phát triển sau, Model xử lý dữ liệu/PDO, Controller nhận request/validate/trả JSON qua phần chung có sẵn; Vue gọi JSON API. Không tạo PHP View thay Vue, không viết lại DB/JSON/CORS/validate giảng viên đã cung cấp.
- CORS gốc cho `http://127.0.0.1:5173` và `http://localhost:5173`. Chưa tạo proxy, service API, session hay cơ chế xác thực mới trong frontend.
- Dừng server bằng `Ctrl+C`. Không tạo SQL/dữ liệu mẫu chỉ để ép API mẫu chạy trong lần khởi tạo.

## 7. Git và GitHub — cộng tác nhóm

Repository riêng ở **gốc `finalterm`**, nhánh chính **`main`**, remote **`origin`** là `https://github.com/Nanromii/team_16_no_1.git`. Thư mục cha đang có một repository khác; không đổi nhánh/cấu hình repo cha, không chạy lệnh Git ở thư mục cha cho dự án này.

Phạm vi theo dõi mã nguồn và cấu hình gồm:

- `database/`, `docs/`, `final-api/`, `final-frontend/`.
- [.gitattributes](<.gitattributes>), [.gitignore](<.gitignore>), [PROGRESS](<PROGRESS.md>) và [README](<README.md>).
- [Workflow CI](<.github/workflows/ci.yml>) trong `.github/workflows/`.

Các tệp chỉ dùng local, tài liệu nhận ban đầu không thuộc phạm vi bàn giao, phụ thuộc cài đặt và output build được bỏ qua. Không đưa thư mục metadata `.git/` lên GitHub như tệp dự án, không dùng `git add -f` để thêm tệp bị bỏ qua.

Thành viên đã được cấp quyền có thể clone bản riêng (không clone đè vào thư mục đang làm):

```text
git clone https://github.com/Nanromii/team_16_no_1.git
cd team_16_no_1
git switch main
```

Kiểm tra đúng repository trước mỗi lần commit/push:

```text
git rev-parse --show-toplevel
git branch --show-current
git status --short
git remote -v
```

Quy ước nhóm tối giản: mỗi việc một nhánh `feat/a-...`, `feat/b-...`, `feat/c-...`; PR vào `main`, review A → C, B → A, C → B theo [bảng tiến độ](<PROGRESS.md>). Ví dụ sau khi tự thực hiện và review một thay đổi tài liệu:

```text
git switch -c docs/update-progress
git add PROGRESS.md
git diff --cached --check
git diff --cached
git commit -m "docs: update project progress"
git push -u origin docs/update-progress
```

Ví dụ trên chỉ hướng dẫn cho thay đổi ở các giai đoạn sau, không phải lệnh để chạy lại khi vừa clone. Tệp dùng chung chốt một chủ sở hữu, trao đổi trước khi sửa để tránh xung đột. Chủ sở hữu tự cấp quyền cộng tác khi đã xác nhận đúng tài khoản; không tự gửi lời mời từ email hoặc đổi chế độ hiển thị repository.

### Bảo vệ `main` và CI

Theo yêu cầu bổ sung của nhóm, `main` chỉ nhận thay đổi qua Pull Request:

- Chặn push trực tiếp, force-push và xóa `main`; áp dụng cả quản trị viên, không đặt tài khoản bypass.
- PR cần **ít nhất 1 approval** của người khác có quyền phù hợp; khi commit nội dung mới được đẩy lên, approval cũ bị vô hiệu và cần review lại.
- Phải giải quyết các trao đổi review, cập nhật nhánh với `main` mới nhất và có hai check **`PHP lint`**, **`Frontend build`** thành công trước khi merge.
- GitHub không cho tác giả tự approve PR của mình. Khi chưa có thành viên khác được cấp quyền write, PR phải chờ; không tắt bảo vệ chỉ để tự merge.
- Cấu hình bảo vệ nằm trong GitHub Settings, không tự áp dụng khi clone/fork. Người có quyền quản lý vẫn có thể sửa chính sách; yêu cầu không push trực tiếp có hiệu lực khi chính sách còn bật.

[Workflow CI](<.github/workflows/ci.yml>) chạy khi mở/cập nhật/mở lại PR hướng vào `main`, khi chuyển PR sang sẵn sàng review, và trên **`push` vào `main` do merge PR**. Chạy `push` trên `main` là cách kiểm tra chính commit sau merge; không dùng `pull_request_target` hoặc tự merge PR. Không lọc đường dẫn để PR chỉ sửa tài liệu vẫn tạo đủ required checks. Sau khi workflow đã vào `main`, cũng có thể dùng **Run workflow** trong tab Actions.

| Check | Nội dung |
|---|---|
| `PHP lint` | Tải binary PHP **8.6.0** chính thức, đối chiếu SHA-256 và version trước khi lint mọi tệp PHP trong backend bằng `php -n -l`; không thực thi API |
| `Frontend build` | Cài Node **26.14.0** theo cấu hình phiên bản đã ghim, kiểm tra version, chạy `npm ci`, `npm ls --depth=0` và `npm run build` |

CI chỉ có quyền `contents: read`, checkout không giữ credential; action được ghim bằng commit SHA. Không thêm thư viện vào ứng dụng, không triển khai/deploy, không chạy MySQL, không tạo SQL/dữ liệu mẫu và chưa kiểm thử nghiệp vụ. Nếu không lấy được **đúng phiên bản** hoặc checksum không khớp, CI phải báo lỗi, không tự dùng bản khác. Không đổi tên hai job hoặc xóa workflow mà không cập nhật required checks tương ứng.

Quy trình mỗi việc: cập nhật `main` → tạo nhánh công việc → commit/push nhánh → mở PR → chờ CI và review chéo → merge trên GitHub → CI tự chạy lại trên `main`.

## 8. Bàn giao và checkpoint

Kết quả kỹ thuật riêng của bộ khung: [biên bản kiểm tra scaffolding](<docs/scaffold-check.md>) (cài sạch/build frontend đúng Node, HTTP smoke test, lint PHP 8.6.0 và mã băm backend). Kết quả này không đánh dấu hoàn thành bất kỳ nghiệp vụ hoặc checkpoint nào.

- Lịch làm việc của nhóm giữ đủ **5 tuần: 07/12/2026–10/01/2027**. T2: **Chủ nhật 20/12/2026**; T4: **Chủ nhật 03/01/2027**.
- **Mốc nộp cuối T5 của nhóm: Chủ nhật 10/01/2027**, cuối tuần ngay trước ngày thi, theo thông tin nhóm cung cấp. Các mốc này là kế hoạch của nhóm, **không ghi nhận là hạn nộp chính thức đã được giảng viên xác nhận**; chưa có giờ chốt nộp cụ thể.
- Thi vấn đáp: **14/01/2027** theo thông tin nhóm cung cấp; giờ và phòng thi cụ thể theo thông báo giảng viên.
- [PROGRESS](<PROGRESS.md#L1>) ghi phạm vi cộng dồn, hồ sơ phải nộp, điểm khối lượng, phụ thuộc và checklist chưa chọn. Chỉ người phụ trách cập nhật trạng thái sau khi thực hiện và có bằng chứng review/chạy.
- Lần tạo này không thực hiện bất kỳ nhiệm vụ nghiệp vụ hay sản phẩm SQL nào thuộc các checkpoint.
