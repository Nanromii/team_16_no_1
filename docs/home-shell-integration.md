# Hướng dẫn tích hợp Header, Menu và Khung Trang chủ (T2-A03)

Tài liệu này mô tả cấu trúc khung giao diện dùng chung do thành viên **A (`tuan-hoang-le`)** bàn giao trong **T2-A03 (#6)** để thành viên **B (`Snowyn-856`)** và **C (`Nanromii`)** ghép tiếp các màn hình T2 (B03), T4 và Tổng quan quản trị T5 mà không phải viết lại Header, quản lý phiên hay cơ chế chặn route.

## 1. Các thành phần dùng chung

| Tệp | Vai trò |
|---|---|
| [navigation.js](../final-frontend/src/utils/navigation.js) | Cấu hình route/menu theo vai trò, hàm `resolveGuardedHash()`, định dạng thời điểm đăng nhập `Y-m-d H:i`, tạo URL avatar `web/avatar/{avatar}` |
| [AppHeader.vue](../final-frontend/src/components/AppHeader.vue) | Header dùng chung ở mọi màn hình đã đăng nhập: avatar tròn `32×32`, tên tài khoản (`login_id` với Admin, `name` với User), menu con toggle/bấm ngoài tự đóng, giờ đăng nhập, Đăng xuất |
| [AdminHomeView.vue](../final-frontend/src/views/AdminHomeView.vue) | Khung Trang chủ quản trị với 5 nhóm chức năng và vùng chờ khối **Tổng quan hôm nay** (T5) |
| [UserHomeView.vue](../final-frontend/src/views/UserHomeView.vue) | Khung Trang chủ người dùng chỉ hiển thị 2 nhóm của User (*Mượn và trả thiết bị* T4, *Tài khoản* T5) |
| [PlaceholderFeatureView.vue](../final-frontend/src/views/PlaceholderFeatureView.vue) | Khung giữ chỗ cho các route chưa triển khai (`#/classrooms/create` và `#/user/profile`), không gọi API |
| [App.vue](../final-frontend/src/App.vue) | Lớp điều hướng hash tối thiểu dùng state phiên từ [authSession.js](../final-frontend/src/services/authSession.js) và [api.js](../final-frontend/src/services/api.js) |

## 2. Điểm gắn cho các màn hình T2 đã có và T2-B03

Các màn hình T2 đã merge vào `main` đã được kích hoạt trực tiếp dưới lớp kiểm tra vai trò Admin trong [App.vue](../final-frontend/src/App.vue):
- `#/classrooms` → `ClassroomListView.vue` (No2 — B02)
- `#/device-types` → `DeviceTypeListView.vue` (No5 — C02)
- `#/device-types/create` → `DeviceTypeCreateView.vue` (No6 — C03)

**Hướng dẫn B ghép T2-B03 (No3 — Đăng ký phòng học):**
1. Trong [App.vue](../final-frontend/src/App.vue), import `ClassroomCreateView.vue` và thay khối `<PlaceholderFeatureView v-else-if="hash === '#/classrooms/create'" ... />` bằng `<ClassroomCreateView />`.
2. Trong [navigation.js](../final-frontend/src/utils/navigation.js):
   - Di chuyển `'#/classrooms/create'` từ `ADMIN_RESERVED_ROUTES` sang `ADMIN_IMPLEMENTED_ROUTES`.
   - Trong `getAdminMenuGroups()`, đổi mục `Phòng học → Thêm mới` sang `implemented: true` và `statusLabel: 'Đã sẵn sàng (T2)'`.

## 3. Điểm gắn cho Tổng quan quản trị (C — giai đoạn T5)

- Trong [AdminHomeView.vue](../final-frontend/src/views/AdminHomeView.vue), khối `<section class="overview-slot">` ở cuối trang là vị trí dành riêng để thành viên **C** ghép component tổng quan (`dashboard.php` + 4 thẻ số liệu + bảng quá hạn tối đa 5 dòng) ở giai đoạn **T5**.
- Ở giai đoạn T2, vùng này chỉ hiển thị thông báo giữ chỗ, **không** gọi API và **không** chứa dữ liệu KPI giả.

## 4. Điểm gắn cho các màn hình T4 / T5 khác

- **Admin T4 (A/B/C):** thêm hash mới vào `ADMIN_IMPLEMENTED_ROUTES` trong `navigation.js`, cập nhật mục tương ứng trong `getAdminMenuGroups()` và gắn component vào nhánh `<template v-if="isAdmin">` của `App.vue`.
- **User T4 / T5 (A/C):** thêm hash mới vào `USER_ALLOWED_ROUTES` trong `navigation.js`, cập nhật `getUserMenuGroups()` (và `getAccountMenuItems('user')` khi A triển khai Hồ sơ cá nhân `#/user/profile` ở T5) rồi gắn component vào nhánh `<template v-else-if="isUser">` của `App.vue`.

## 5. Lưu ý bảo mật và phân quyền

- Kiểm tra route ở [App.vue](../final-frontend/src/App.vue) và [navigation.js](../final-frontend/src/utils/navigation.js) chỉ phục vụ trải nghiệm điều hướng giao diện, **không thay thế** kiểm tra quyền và trạng thái tài khoản phía server của [auth.php](../final-api/app/common/auth.php) (T2-A01).
- Mỗi lần tải trang hoặc đổi hash khi đã đăng nhập, `App.vue` đồng bộ lại với `GET /app/controller/session.php` qua client C01; nếu phiên hết hạn hoặc tài khoản bị khóa trong DB, người dùng được chuyển ngay về `#/login`.
- Không lưu token xác thực hoặc mật khẩu trong `localStorage` hay `sessionStorage`.
