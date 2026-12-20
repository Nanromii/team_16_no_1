# Hướng dẫn tích hợp Header, Menu và Khung Trang chủ (T2-A03)

Tài liệu này mô tả cấu trúc khung giao diện dùng chung do thành viên **A (`tuan-hoang-le`)** bàn giao trong **T2-A03 (#6)** để thành viên **B (`Snowyn-856`)** và **C (`Nanromii`)** ghép các màn hình T2, T4 và Tổng quan quản trị T5 mà không phải viết lại Header, quản lý phiên hay cơ chế chặn route.

## 1. Các thành phần dùng chung

| Tệp | Vai trò |
|---|---|
| [navigation.js](../final-frontend/src/utils/navigation.js) | Cấu hình route/menu theo vai trò, hàm `resolveGuardedHash()`, định dạng thời điểm đăng nhập `Y-m-d H:i`, tạo URL avatar `web/avatar/{avatar}` |
| [AppHeader.vue](../final-frontend/src/components/AppHeader.vue) | Header dùng chung ở mọi màn hình đã đăng nhập: avatar tròn `32×32`, tên tài khoản (`login_id` với Admin, `name` với User), menu con toggle/bấm ngoài tự đóng, giờ đăng nhập, Đăng xuất |
| [AdminHomeView.vue](../final-frontend/src/views/AdminHomeView.vue) | Khung Trang chủ quản trị với 5 nhóm chức năng và vùng chờ khối **Tổng quan hôm nay** (T5) |
| [UserHomeView.vue](../final-frontend/src/views/UserHomeView.vue) | Khung Trang chủ người dùng chỉ hiển thị 2 nhóm của User (*Mượn và trả thiết bị* T4, *Tài khoản* T5) |
| [PlaceholderFeatureView.vue](../final-frontend/src/views/PlaceholderFeatureView.vue) | Khung giữ chỗ cho route chưa triển khai `#/user/profile`, không gọi API |
| [App.vue](../final-frontend/src/App.vue) | Lớp điều hướng hash tối thiểu dùng state phiên từ [authSession.js](../final-frontend/src/services/authSession.js) và [api.js](../final-frontend/src/services/api.js) |

## 2. Điểm gắn cho các màn hình T2 đã bàn giao

Các màn hình T2 đã merge vào `main` đã được kích hoạt trực tiếp dưới lớp kiểm tra vai trò Admin trong [App.vue](../final-frontend/src/App.vue):
- `#/classrooms` → `ClassroomListView.vue` (No2 — B02)
- `#/device-types` → `DeviceTypeListView.vue` (No5 — C02)
- `#/device-types/create` → `DeviceTypeCreateView.vue` (No6 — C03)

- `#/classrooms/create` → [ClassroomCreateView.vue](../final-frontend/src/views/ClassroomCreateView.vue) (No3 — B03).

**Cập nhật 20/12/2026:** [PR #28](https://github.com/Nanromii/team_16_no_1/pull/28) đã merge vào `main` (`615ccc3`) trong lúc xử lý review A03. Form ba bước, validate, File/preview và request revision của B được tách nguyên nghiệp vụ khỏi `App.vue` sang component trên để chạy dưới Header chung. Unmount/đổi danh tính hủy draft và response cũ; không sửa API/nghiệp vụ B03. Mục `Phòng học → Thêm mới` đã kích hoạt. Placeholder B03 trong ảnh ngày 19/12 chỉ là bằng chứng lịch sử, không còn là trạng thái hiện tại.

## 3. Điểm gắn cho Tổng quan quản trị (C — giai đoạn T5)

- Trong [AdminHomeView.vue](../final-frontend/src/views/AdminHomeView.vue), khối `<section class="overview-slot">` ở cuối trang là vị trí dành riêng để thành viên **C** ghép component tổng quan (`dashboard.php` + 4 thẻ số liệu + bảng quá hạn tối đa 5 dòng) ở giai đoạn **T5**.
- Ở giai đoạn T2, vùng này chỉ hiển thị thông báo giữ chỗ, **không** gọi API và **không** chứa dữ liệu KPI giả.

## 4. Điểm gắn cho các màn hình T4 / T5 khác

- **Admin T4 (A/B/C):** thêm hash mới vào `ADMIN_IMPLEMENTED_ROUTES` trong `navigation.js`, cập nhật mục tương ứng trong `getAdminMenuGroups()` và gắn component vào nhánh `<template v-if="isAdmin">` của `App.vue`.
- **User T4 / T5 (A/C):** thêm hash mới vào `USER_ALLOWED_ROUTES` trong `navigation.js`, cập nhật `getUserMenuGroups()` (và `getAccountMenuItems('user')` khi A triển khai Hồ sơ cá nhân `#/user/profile` ở T5) rồi gắn component vào nhánh `<template v-else-if="isUser">` của `App.vue`.

## 5. Lưu ý bảo mật và phân quyền

- Kiểm tra route ở [App.vue](../final-frontend/src/App.vue) và [navigation.js](../final-frontend/src/utils/navigation.js) chỉ phục vụ trải nghiệm điều hướng giao diện, **không thay thế** kiểm tra quyền và trạng thái tài khoản phía server của [auth.php](../final-api/app/common/auth.php) (T2-A01).
- Mỗi lần tải trang hoặc đổi hash khi đã đăng nhập, `App.vue` đồng bộ lại với `GET /app/controller/session.php` qua client C01; nếu phiên hết hạn hoặc tài khoản bị khóa trong DB, người dùng được chuyển ngay về `#/login`.
- [authSession.js](../final-frontend/src/services/authSession.js) tuần tự hóa session/login/logout trong một hàng đợi để đồng bộ cả CSRF của C01; login/logout tăng generation để response trước đó không cập nhật state. Logout xóa ngay account/role local; lỗi mạng không được báo thành công đăng xuất server.
- Khi đang xác minh route, không mount màn hình nghiệp vụ mới. Nếu session refresh lỗi, xóa quyền local, guard về login và hiển thị lỗi cùng nút kiểm tra lại phiên; lỗi logout hiển thị cả ở màn hình T2, không chỉ Home.
- Không lưu token xác thực hoặc mật khẩu trong `localStorage` hay `sessionStorage`.
