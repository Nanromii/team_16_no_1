# T2-A03 — Bằng chứng Header, Menu và Khung Trang chủ

[Issue #6](https://github.com/Nanromii/team_16_no_1/issues/6) · A — Hoàng Lê Tuấn (`tuan-hoang-le`) · reviewer được phân công B — Vũ Thu Hằng (`Snowyn-856`). **In Progress** trên nhánh `feat/t2-a03-header-home` (xuất phát từ `main` tại `8728a8e` sau khi [PR #27](https://github.com/Nanromii/team_16_no_1/pull/27) xác nhận hoàn tất [T2-A02 #5](t2-a02-login-logout.md) và gỡ nhãn `blocked` cho `#6`); đã tự kiểm thử ngày **19/12/2026 (UTC+7)**, chưa tính review B hoặc merge vào `main`.

## Phạm vi triển khai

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
node --test tests/api.test.js tests/classroom-state.test.js tests/navigation.test.js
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
| CI trên PR | `PHP lint` + `Frontend build` xanh ở commit cuối | *Chờ mở PR* |

## Ảnh bằng chứng giao diện (chỉ dùng tài khoản mẫu local, không lộ cookie/token/mật khẩu)

- **Phần A — Luồng Admin & tích hợp T2:**
  - [Trang chủ quản trị & vùng giữ chỗ Tổng quan T5](t2-a03/01-admin-home-shell.png) · [Menu con góc phải Admin (chỉ có Đăng xuất, giờ Y-m-d H:i)](t2-a03/02-admin-header-dropdown.png)
  - [Tích hợp Quản lý phòng học B02 dưới Header chung](t2-a03/03-admin-classrooms-integration.png) · [Điểm gắn Đăng ký phòng học B03 (không gọi API)](t2-a03/04-admin-b03-placeholder-slot.png)
  - [Tích hợp Loại thiết bị C02/C03 dưới Header chung](t2-a03/05-admin-device-types-integration.png) · [Đăng xuất về màn hình đăng nhập](t2-a03/06-a-admin-user-logout.png) · [Bảo vệ route khi chưa đăng nhập / sau F5](t2-a03/06-b-guest-guard.png)
- **Phần B — Luồng User & chặn vượt quyền:**
  - [Trang chủ người dùng (không lộ mục Admin)](t2-a03/07-user-home-shell.png) · [Menu con góc phải User (Hồ sơ cá nhân T5 + Đăng xuất)](t2-a03/08-user-header-dropdown.png)
  - [Vị trí giữ chỗ Hồ sơ cá nhân T5](t2-a03/09-user-profile-placeholder.png) · [Chặn người dùng truy cập trực tiếp route quản trị](t2-a03/10-user-blocked-admin-routes.png)

Không đưa mật khẩu thật, cookie/token thực hoặc đường dẫn máy cá nhân vào hồ sơ này.
