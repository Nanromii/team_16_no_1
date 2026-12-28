# T2-A03 — Bằng chứng Header, Menu và Khung Trang chủ

> **Cập nhật hiện hành T4:** PR56 đã merged main02ba1db / #41 Closed, CI main xanh, postmerge HTTP2641/browser49 PASS. [Chốt T4 và phạm vi sửa docs](<project-completion.md>). Các phần mang ngày/SHA cũ bên dưới là lịch sử, không phải việc T4 còn chờ. **Cập nhật T5-C01 — 28/12:** Tổng quan Admin đã triển khai/test trên [PR #70](https://github.com/Nanromii/team_16_no_1/pull/70), A đã review COMMENTED; bổ sung phòng thủ response và cấu hình test theo góp ý, chờ CI HEAD mới/merge/smoke/Closed. [Hồ sơ T5-C01](<t5-c01-admin-overview.md>); No15/profile và NC chưa triển khai. Không dùng kết quả T2/T4 bên dưới làm test mới T5.

> **Trạng thái cuối T2 (20/12/2026): Hoàn thành.** A/B/C đã nghiệm thu theo xác nhận chủ repo; [ALL01 / PR #31](<t2-integration.md>) chốt demo, UI/UX và hồi quy. Các bước/ảnh/số test bên dưới giữ theo thời điểm lịch sử; không phải checklist T2 còn chờ.

[Issue #6](https://github.com/Nanromii/team_16_no_1/issues/6) · A — Hoàng Lê Tuấn (`tuan-hoang-le`) · reviewer được phân công B — Vũ Thu Hằng (`Snowyn-856`). **Completed — cập nhật sau merge 20/12/2026:** [PR #29](https://github.com/Nanromii/team_16_no_1/pull/29) merge `c7f3d7f`, #6 Closed; CI `652c5d4` và main xanh 2/2. B có review công khai, đã sửa và trả lời, không tự nhận approval mới. Lịch sử ban đầu: trên nhánh `feat/t2-a03-header-home` (xuất phát từ `main` tại `8728a8e` sau khi [PR #27](https://github.com/Nanromii/team_16_no_1/pull/27) xác nhận hoàn tất [T2-A02 #5](t2-a02-login-logout.md) và gỡ nhãn `blocked` cho `#6`); đã tự kiểm thử ngày **19/12/2026 (UTC+7)**, chưa tính review B hoặc merge vào `main`.

## Phạm vi triển khai (snapshot T2)

**Điểm gắn đã được sử dụng ở T5-C01:** vùng chờ Tổng quan trong snapshot/ảnh T2 bên dưới đã thay bằng [AdminOverview](<../../final-frontend/src/components/AdminOverview.vue>) trên PR70, đọc DB qua `dashboard.php`; Header/menu/session của A giữ nguyên. [Shell mục3](<../home-shell-integration.md#3-điểm-gắn-cho-tổng-quan-quản-trị-c--giai-đoạn-t5>) và [hồ sơ mới](<t5-c01-admin-overview.md>) ghi response guard, History deep link, review và test T5. Không gọi ảnh/số test T2 là bằng chứng T5 mới; profile vẫn placeholder.

- [navigation.js](../../final-frontend/src/utils/navigation.js): chuẩn hóa URL avatar (`web/avatar/{avatar}` cho User, rỗng cho Admin), tên hiển thị theo vai trò, định dạng `logged_in_at` theo `Y-m-d H:i`, danh mục menu Admin/User và hàm bảo vệ route `resolveGuardedHash()`.
- [AppHeader.vue](../../final-frontend/src/components/AppHeader.vue): Header Vue dùng chung với avatar tròn `32×32`, tên đăng nhập/họ tên, menu con mở/đóng khi bấm tên và tự đóng khi bấm ngoài hoặc nhấn `Escape`, hiển thị thời điểm đăng nhập `Y-m-d H:i`; Admin chỉ có Đăng xuất, User có Hồ sơ cá nhân (T5 — chưa triển khai) và Đăng xuất.
- [AdminHomeView.vue](../../final-frontend/src/views/AdminHomeView.vue), [UserHomeView.vue](../../final-frontend/src/views/UserHomeView.vue), [PlaceholderFeatureView.vue](../../final-frontend/src/views/PlaceholderFeatureView.vue) và [App.vue](../../final-frontend/src/App.vue): hai khung trang chủ theo vai trò, kích hoạt các màn hình T2 đã merge (`#/classrooms`, `#/device-types`, `#/device-types/create`), giữ điểm gắn rõ ràng cho B03 (`#/classrooms/create`), Hồ sơ cá nhân T5 (`#/user/profile`) và vùng Tổng quan hôm nay T5 cho C (không gọi API, không số liệu giả).
- [home-shell-integration.md](../home-shell-integration.md): hướng dẫn điểm tích hợp T2/T4/T5 bàn giao cho B và C.
- [navigation.test.js](../../final-frontend/tests/navigation.test.js): unit test chạy bằng Node test runner gốc (`node --test`).
- Không triển khai `dashboard.php`, KPI/bảng quá hạn, quản lý user/thiết bị/lịch sử/hồ sơ/mượn-trả, không thêm thư viện router hay sửa bộ starter/DB/CI.

## Cách chạy kiểm thử cục bộ

Dùng PHP **8.6.0** (`pdo_mysql`, `mbstring`, `fileinfo`), MariaDB local riêng (`final_course`) và Node **26.14.0** theo [thiết lập môi trường](../development-setup.md):

```powershell
# 1. Kiểm tra cú pháp PHP 8.6.0 (khớp CI)
$php = 'D:\duong-dan\php-8.6.0\php.exe'
Get-ChildItem -LiteralPath 'final-api' -Filter '*.php' -Recurse -File | ForEach-Object { & $php -n -l $_.FullName }

# 2. Chạy unit test frontend (C01 + B02 + A03) và build bằng Node 26.14.0
Set-Location final-frontend
node --test tests/*.test.js
npm run build
Set-Location ..
```

## Kết quả kiểm thử thực tế (ngày 19/12/2026, UTC+7)

| Hạng mục kiểm thử | Expected | Actual |
|---|---|---|
| PHP 8.6.0 lint (`final-api`) | Không lỗi cú pháp | **16/16** tệp trong `final-api` đều `No syntax errors detected` |
| Frontend unit test (`api.test.js`, `classroom-state.test.js`, `navigation.test.js`) | Toàn bộ pass bằng Node 26.14.0 | **41/41 pass** (`26` C01 + `9` B02 + `6` A03), `0 fail` |
| Frontend build (`npm run build`) | Build xanh, không đổi lockfile | `32 modules transformed`, build thành công (`300ms`), lockfile giữ nguyên |
| Trình duyệt Admin (`admin001`): Header, avatar mặc định `32×32`, menu con chỉ có Đăng xuất, `logged_in_at` dạng `Y-m-d H:i`, bấm ngoài tự đóng | Hiển thị và hoạt động đúng đặc tả | Đạt: hiển thị đúng avatar tròn mặc định, `admin001 ▾`, `Đăng nhập lúc: 2026-12-19 22:38`, chỉ có `Đăng xuất`, bấm ngoài/Esc tự đóng, F5 giữ nguyên giờ đăng nhập |
| Trình duyệt Admin: Home Admin, điều hướng `#/classrooms`, `#/device-types`, `#/device-types/create`, điểm gắn B03 và vùng chờ Tổng quan T5 | Không có số liệu KPI giả, điều hướng mượt | Đạt: đủ 5 nhóm menu + khung giữ chỗ T5 không số liệu giả; `#/classrooms` (B02 tải 21 phòng), `#/classrooms/create` (điểm gắn B03 không gọi API), `#/device-types` & `#/device-types/create` (C02/C03) chạy mượt dưới `AppHeader` |
| Trình duyệt User (`user01@example.invalid`): Header, fallback avatar mặc định, menu con có Hồ sơ cá nhân (T5) + Đăng xuất, Home User không có mục Admin | Hiển thị đúng vai trò User | Đạt: Header chỉ có `Trang chủ`, avatar mặc định `32×32`, `Giáo viên mẫu 01 ▾`, `Đăng nhập lúc: 2026-12-19 22:47`, menu con có `Hồ sơ cá nhân (T5 — Chưa triển khai)` và `Đăng xuất`; Home User chỉ hiện 2 nhóm của User, `#/user/profile` không gọi API |
| Chặn vượt quyền & đăng xuất: User mở `#/admin`/`#/classrooms`/`#/device-types`, khách mở `#/admin`, đăng xuất rồi F5 | Bị chặn về đúng trang; F5 sau đăng xuất không phục hồi quyền cũ | Đạt: đăng xuất gọi `logout.php 200` → `session.php 200` về `#/login`; F5 hoặc gõ `#/admin` khi chưa login bị giữ tại `#/login`; User mở route quản trị bị chặn về `#/user` kèm thông báo từ chối quyền |
| CI trên PR ban đầu | `PHP lint` + `Frontend build` | [CI commit `3af1dd5`](https://github.com/Nanromii/team_16_no_1/actions/runs/50509358376) xanh 2/2; không dùng kết quả cũ để xác nhận commit sửa review |

## Ảnh bằng chứng giao diện (chỉ dùng tài khoản mẫu local, không lộ cookie/token/mật khẩu)

- **Phần A — Luồng Admin & tích hợp T2:**
  - [Trang chủ quản trị & vùng giữ chỗ Tổng quan T5](t2-a03/01-admin-home-shell.png) · [Menu con góc phải Admin (chỉ có Đăng xuất, giờ Y-m-d H:i)](t2-a03/02-admin-header-dropdown.png)
  - [Tích hợp Quản lý phòng học B02 dưới Header chung](t2-a03/03-admin-classrooms-integration.png) · [Điểm gắn Đăng ký phòng học B03 (không gọi API)](t2-a03/04-admin-b03-placeholder-slot.png)
  - [Tích hợp Loại thiết bị C02/C03 dưới Header chung](t2-a03/05-admin-device-types-integration.png) · [Đăng xuất về màn hình đăng nhập](t2-a03/06-a-admin-user-logout.png) · [Bảo vệ route khi chưa đăng nhập / sau F5](t2-a03/06-b-guest-guard.png)
- **Phần B — Luồng User & chặn vượt quyền:**
  - [Trang chủ người dùng (không lộ mục Admin)](t2-a03/07-user-home-shell.png) · [Menu con góc phải User (Hồ sơ cá nhân T5 + Đăng xuất)](t2-a03/08-user-header-dropdown.png)
  - [Vị trí giữ chỗ Hồ sơ cá nhân T5](t2-a03/09-user-profile-placeholder.png) · [Chặn người dùng truy cập trực tiếp route quản trị](t2-a03/10-user-blocked-admin-routes.png)

Không đưa mật khẩu thật, cookie/token thực hoặc đường dẫn máy cá nhân vào hồ sơ này.

## Xử lý review PR #29 — 20/12/2026 (UTC+7)

Đã đối chiếu [review của B](https://github.com/Nanromii/team_16_no_1/pull/29#issuecomment-7871487646) và toàn bộ mục 11–13 của [issue #6](https://github.com/Nanromii/team_16_no_1/issues/6). Đây là cập nhật sau ảnh/kết quả ngày 19/12 ở trên.

### Thay đổi theo review

- [x] **High — race session:** [authSession.js](../../final-frontend/src/services/authSession.js) tuần tự hóa refresh/login/logout, vô hiệu response trước login/logout bằng generation, không để request cũ tắt loading mới hoặc ghi lỗi cũ; logout xóa quyền/account local ngay. C01 tiếp tục đọc CSRF sau login/logout, không retry POST tự động.
- [x] **Medium — session error:** [App.vue](../../final-frontend/src/App.vue) guard lại khi refresh thất bại, ẩn màn hình nghiệp vụ trong lúc xác minh route, hiển thị lỗi tại login kèm kiểm tra lại phiên. Lỗi logout xuất hiện trên mọi màn hình T2, không mất khi rời Home; không báo thành công logout khi lỗi mạng.
- [x] **Không mất B03 vừa merge:** cập nhật `main` tại `615ccc3` ([PR #28](https://github.com/Nanromii/team_16_no_1/pull/28)); tách form B03 sẵn có sang [ClassroomCreateView.vue](../../final-frontend/src/views/ClassroomCreateView.vue) và kích hoạt dưới Header chung. Giữ nguyên validate, ba bước, upload, snapshot/revision và xóa draft khi đổi danh tính/rời màn hình. Không viết lại nghiệp vụ/backend B03. Ảnh placeholder B03 ngày 19/12 là lịch sử, không mô tả bản mới.
- [x] **Phạm vi issue #6:** Header lấy tên/login time từ session thật; avatar đúng vai trò, dropdown toggle/bấm ngoài/Escape; menu/route Admin–User tách biệt; No2/No3/No5/No6 chạy dưới shell. T4 và profile/tổng quan T5 vẫn chỉ placeholder/nhãn chờ, không API/KPI giả, không thêm router/dependency, không sửa schema/starter/CI.

### Kết quả chạy lại trên bản tích hợp

| Kiểm tra | Kết quả thực tế |
|---|---|
| Node 26.14.0, `node --test final-frontend/tests/*.test.js` | **51/51 pass**: C01 26 + B02 9 + navigation 6 + session regression mới 10 |
| `npm ci --no-audit --no-fund`, `npm run build` | Cài từ lockfile và build đạt; bản ghép B03 **34 modules**, không đổi lockfile |
| PHP 8.6.0 `-n -l` toàn `final-api` | **16/16 pass** |
| [login_logout_check.php](../../tests/login_logout_check.php), [auth_check.php](../../tests/auth_check.php) trên DB mẫu biệt lập | **54/54 + 46/46 pass** |
| [Header/Home browser suite](../../final-frontend/tests/header-home.browser.mjs), Chrome headless | **39/39 pass**: Admin/User thật, 32×32, dropdown/time/F5, tất cả route T2, guest/user API 403, logout ngoài SPA/mất phiên, avatar rỗng; thêm avatar tồn tại/lỗi, mất mạng/500, startup retry, logout HTTP lỗi trên C02 và response trước logout bị giữ rồi trả muộn bằng interception |
| [B03 browser regression](../../tests/classroom_create_browser.mjs) đã đổi selector theo Header chung | **18/18 mock + 18/18 real Vue → PHP → DB pass**; tạo hai phòng liên tiếp, No2 nhìn thấy DB, C02 vẫn tải, rời form/logout không giữ draft; đã dọn hai phòng/ảnh do test tạo |
| [B02 HTTP/DB regression](../../tests/classroom_check.php) | **52/52 pass**, chạy từ bản copy test cạnh API/upload biệt lập để kiểm dọn ảnh đúng thư mục |

**Môi trường và giới hạn:** Vue từ worktree hiện tại; PHP/API copy ngoài Git chỉ đổi cổng DB local; MariaDB seed mới ở cổng riêng, không dùng/sửa DB làm việc. B03 HTTP suite đầy đủ đã được chạy thử nhưng PHP built-in trả **HTML 413 trước controller** ở ca body quá `post_max_size`, đúng giới hạn SAPI đã ghi ở [checkpoint B03](t2-b03-classroom-create.md#L79-L88); **không nhận là 414/414 pass** trong lần A03 này. Test browser thật/B02/auth ở bảng trên đạt; không sửa backend hay bỏ ca 413 để né lỗi. Interception chỉ dùng cho ca lỗi/race/avatar, không thay bằng chứng luồng thật.

### Chạy lại browser suite (tùy chọn, không thêm dependency vào app)

Chạy frontend ở `127.0.0.1:5173`, PHP 8.6.0 ở `127.0.0.1:8000` và DB seed **biệt lập**; PHP cần `pdo_mysql`, `mbstring`, `fileinfo`, `intl` (NFC B03). Dùng bản Playwright ngoài ứng dụng hiện có:

```powershell
$env:PLAYWRIGHT_MODULE = 'file:///duong-dan/playwright-core/index.mjs'
$env:CHROME_PATH = 'C:\duong-dan\chrome.exe'
# Tùy chọn SCREENSHOT_DIR để lưu ảnh không có secret.
node final-frontend/tests/header-home.browser.mjs
$env:NO1_PLAYWRIGHT_MODULE = $env:PLAYWRIGHT_MODULE
$env:NO1_CHROME_PATH = $env:CHROME_PATH
node tests/classroom_create_browser.mjs
$env:NO1_BROWSER_REAL = '1'
node tests/classroom_create_browser.mjs
```

Ảnh mới: [lỗi session hiển thị ở login](t2-a03/11-review-session-network-error.png) · [logout không khôi phục user sau response cũ](t2-a03/12-review-logout-race-guard.png) · [lỗi logout hiển thị trên C02](t2-a03/13-review-feature-logout-error.png) · [B03 đã ghép Header chung](t2-a03/14-review-b03-shared-header.png). Chỉ tài khoản mẫu, không cookie/token/mật khẩu.

### Checklist nghiệm thu — cập nhật sau merge 20/12/2026

- [x] Header/Home dùng dữ liệu phiên thật, điều hướng/logout đúng quyền; test và bằng chứng đã che secret ở trên.
- [x] Có điểm tích hợp B/C, No2/No3/No5/No6 dưới shell; không triển khai dashboard/profile/T4/T5 nghiệp vụ.
- [x] Hai góp ý B về race/lỗi session đã xử lý và [phản hồi kèm commit/test](https://github.com/Nanromii/team_16_no_1/pull/29#issuecomment-7881274205). Không có thread unresolved; không tự nhận approval mới thay B.
- [x] [CI commit `652c5d4`](https://github.com/Nanromii/team_16_no_1/actions/runs/50586706000) xanh 2/2; PR #29 merge `c7f3d7f` lúc 12:40 UTC+7, #6 Closed; [CI main](https://github.com/Nanromii/team_16_no_1/actions/runs/50587146308) xanh.
- [x] Đồng bộ checklist nghiệm thu #6 còn sót sau merge và [tiến độ](<../../PROGRESS.md>); **Completed**; nghiệm thu chung T2 được chốt riêng tại [ALL01](<t2-integration.md>).

Lần rà soát sau merge chạy lại Node 51/51, Chrome shell 39/39 và B03 18 mock + 18 real đạt trên `main c7f3d7f`. B03 HTTP 414 assertion cũng đã chạy lại đầy đủ với Apache riêng + PHP 8.6 CGI, gồm JSON 413; kết quả thử thất bại trên built-in ở trên giữ nguyên như bằng chứng giới hạn SAPI. Gate #13 xem [audit cập nhật](<t2-readiness-audit.md>); chưa đóng issue tích hợp.
