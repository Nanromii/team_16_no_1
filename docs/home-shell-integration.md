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

- **Admin T4 (A/B/C):** route tĩnh thêm vào `ADMIN_IMPLEMENTED_ROUTES`; route có tham số phải có parser **exact** dùng chung cho guard và mount, không thêm hash nguyên văn có placeholder vào Set hoặc allow bằng startsWith. Cập nhật menu nếu có entry mới và gắn component dưới nhánh Admin của App.
- **No7 / T4-C01 #38 đã merge PR43/main19a954f:** `#/device-types/{id}/edit` → [DeviceTypeEditView](<../final-frontend/src/views/DeviceTypeEditView.vue>). [parseDeviceTypeEditHash](<../final-frontend/src/utils/navigation.js>) chỉ nhận decimal dương không leading zero, safe integer, không suffix/query thừa; `isAdminRoute` và guard dùng chính parser, App truyền ID đã parse. No5 Sửa điều hướng chứa ID, không gắn nút sửa chung không ID trong Home.
- Component GET chi tiết, không dùng snapshot dòng list. ID404 phát `not-found`, App trở về tìm kiếm và truyền thông báo cho list; thông báo giữ trong lần ghé No5 đó (kể cả tìm kiếm lại), được xóa khi rời route hoặc đổi danh tính/phiên, kể cả logout/login không F5 và Back/Forward. Watch đồng bộ hash + `accountKey` không xóa mất thông báo ngay khi vừa redirect từ No7. GET mạng/500/sai envelope giữ trang với nút tải lại, không che lỗi bằng redirect404.
- Đổi prop ID xóa draft/tăng revision và GET mới; unmount hoặc thay role/id/logged_in_at xóa protected data, vô hiệu response/focus cũ. App key theo danh tính phiên; cả load/submit dùng lifecycle `syncSession` chung, kiểm chủ draft sau await trước PUT. Không storage token/draft, không refresh phiên độc lập. No6 cũng chuyển lần kiểm phiên sang lifecycle chung và dùng style form đã tách, không đổi POST nghiệp vụ.
- Ba bước Nhập → PUT validate → Xác nhận chỉ đọc → PUT update → Hoàn tất. 403/404/409 hoặc kết quả ghi chưa xác định yêu cầu đọc lại rõ ràng, không retry PUT. 422 giữ input; code disabled khi có thiết bị nhưng server vẫn kiểm lại. [Checkpoint No7](<checkpoints/t4-c01-device-type-edit.md>) phân biệt mock lỗi/delay với login/API thật.
- **User T4 / T5 (A/C):** thêm hash mới vào `USER_ALLOWED_ROUTES` trong `navigation.js`, cập nhật `getUserMenuGroups()` (và `getAccountMenuItems('user')` khi A triển khai Hồ sơ cá nhân `#/user/profile` ở T5) rồi gắn component vào nhánh `<template v-else-if="isUser">` của `App.vue`.

### No8/No11 — B02 #36 / PR50

- Admin `#/devices` → [DeviceListView](<../final-frontend/src/views/DeviceListView.vue>), `#/history` → [HistoryListView](<../final-frontend/src/views/HistoryListView.vue>), Header/Home có entry thật; giữ No4/No7/No16/No17/No18/user management đã ghép.
- **B03/PR55 đã merged/#37 Closed:** `#/devices/create` → [DeviceCreateView](<../final-frontend/src/views/DeviceCreateView.vue>), `#/devices/edit?id=...` → [DeviceEditView](<../final-frontend/src/views/DeviceEditView.vue>), ba bước và một ảnh, không còn placeholder trên main. Parser edit trả shape nhất quán, chỉ một ID decimal dương≤UINT32; URL sai hiển thị lỗi không gọi detail. App key theo identity+ID, guard Admin và reverify session mỗi điều hướng; gate smoke exact-main/AC cuối #37 còn đối chiếu, không suy Completed từ mount route.
- Hai list key theo `accountKey`; 403 xóa protected data và có nút kiểm tra phiên qua `refreshAndGuard`, remount sau session check; không retry DELETE. Options/list có revision độc lập nhưng mất quyền vô hiệu cả hai.
- F5/điều hướng về list giữ **applied** filters/size đã tải thành công trong sessionStorage theo identity, không rows/account/token/File. Mobile có data-label thực; History ảnh `/web/borrow/`, không dùng mặc định `/web/device/`.
- [Bằng chứng No8](<checkpoints/t4-b02-device-list.md>) / [No11](<checkpoints/t4-b02-history.md>) phân biệt login/API/DB/browser thật và status/image injections. **Completed:** PR50 merged main7c0e67f/#36 Closed/CI2+2 xanh, smoke exact-main PASS; B03 #37 đã qua gate #13/#36, PR55 đã merged/#37 Closed, xem [checkpoint](<checkpoints/t4-b03-device-create-edit.md>); gate smoke/AC cuối còn đối chiếu, chưa chứng nhận Completed.

## 5. Lưu ý bảo mật và phân quyền

- Kiểm tra route ở [App.vue](../final-frontend/src/App.vue) và [navigation.js](../final-frontend/src/utils/navigation.js) chỉ phục vụ trải nghiệm điều hướng giao diện, **không thay thế** kiểm tra quyền và trạng thái tài khoản phía server của [auth.php](../final-api/app/common/auth.php) (T2-A01).
- Mỗi lần tải trang hoặc đổi hash khi đã đăng nhập, `App.vue` đồng bộ lại với `GET /app/controller/session.php` qua client C01; nếu phiên hết hạn hoặc tài khoản bị khóa trong DB, người dùng được chuyển ngay về `#/login`.
- [authSession.js](../final-frontend/src/services/authSession.js) tuần tự hóa session/login/logout trong một hàng đợi để đồng bộ cả CSRF của C01; login/logout tăng generation để response trước đó không cập nhật state. Logout xóa ngay account/role local; lỗi mạng không được báo thành công đăng xuất server.
- Khi đang xác minh route, không mount màn hình nghiệp vụ mới. Nếu session refresh lỗi, xóa quyền local, guard về login và hiển thị lỗi cùng nút kiểm tra lại phiên; lỗi logout hiển thị cả ở màn hình T2, không chỉ Home.
- Không lưu token xác thực hoặc mật khẩu trong `localStorage` hay `sessionStorage`.

## 6. T4-C02 #39 — No16 dưới User shell (đã merge)

- Branch `feat/t4-c02-user-device-search`, owner C — Nanromii, review A — tuan-hoang-le. [Checkpoint](<checkpoints/t4-c02-user-device-search.md>) phân biệt local với main/CI.
- Route chính xác **`#/user/devices`** → [UserDeviceListView](<../final-frontend/src/views/UserDeviceListView.vue>), mount trong nhánh `isUser` của [App](<../final-frontend/src/App.vue>). Không parser query trên hash; không allow prefix. URL có query/key/đuôi chưa hỗ trợ bị guard về Home; route mượn/trả chỉ mở bằng parser C03 exact tại mục sau.
- [Navigation](<../final-frontend/src/utils/navigation.js>) kích hoạt Home User → Tìm kiếm thiết bị và quick link Header “Thiết bị”. Header User có đúng Home + No16, không Admin; Admin sửa hash không vào được No16. Profile T5 vẫn placeholder.
- [State No16](<../final-frontend/src/composables/userDeviceState.js>) tách draft/applied. Search/đổi size về page1; page/reload chỉ dùng applied; mọi lần đọc xác minh `syncSession()` rồi dùng singleton `api.get`. Lỗi/loading không để rows/count/actions cũ mô tả filter mới; 403 xóa protected data ngay, đồng bộ lại lifecycle chung, không retry request bị từ chối.
- Giữ **chỉ** `{q,loan_statuses,mine,page,per_page}` trong `sessionStorage['no16.search.v1']`, validate khi đọc; không account/rows/transaction ID/token. F5/Hủy/quay lại route phục hồi applied đã tải thành công; draft chưa gửi không lưu. Storage bị cấm/hỏng thì default 1/10, không chặn UI.
- Request revision + identity `account.id:logged_in_at`, watch đồng bộ và dispose khi unmount/logout/đổi User loại response cũ; không cache protected data. Nếu tập dữ liệu thay đổi, GET vượt trang cuối chỉ sửa trang **một lần**; tiếp tục co lại thì báo lỗi, người dùng Tải lại, không loop.

### Điểm tích hợp C03 — đã merge qua PR47

[userDeviceAction](<../final-frontend/src/composables/userDeviceState.js>) xuất descriptor: free → `{action:borrow,device_id:item.id}`; own borrowed → `{action:return,transaction_id:item.current_transaction_id}`; other →null. [No16](<../final-frontend/src/views/UserDeviceListView.vue>) đã emit `open-loan-action`; [App](<../final-frontend/src/App.vue>) dùng handler gắn hai route C03 thật. Snapshot C02 ngày20/12 chỉ có nút disabled, giữ như bằng chứng lịch sử tại checkpoint; không còn là hành vi main hiện hành.

C03 trên main: `#/user/devices/{id}/borrow` (device ID), `#/user/loans/{id}/return` (transaction ID) dùng [parseLoanHash](<../final-frontend/src/utils/navigation.js>) exact cho cả guard/mount, không startsWith/query/suffix/leadingzero/ID vượtUINT. [LoanActionView](<../final-frontend/src/views/LoanActionView.vue>) được key theo identity+hash, GET server không tin snapshot. Thành công và Hủy về No16 → reverify session → GET applied/page/size; thông báo success chỉ lần ghé list, xóa khi rời/đổi identity. Page vượt cuối được sửa một lần. [Checkpoint C03](<checkpoints/t4-c03-borrow-return.md>) ghi test thật/injection và giới hạn ALL01/history.

Lịch sử hướng dẫn trước merge C02/C01: fetch main, giữ đầy đủ hunk shell/tests/docs và không lấy mã chưa merge để tiện test. Hiện cả C01/C02/C03 đã main; hướng dẫn fetch/ff-only/regression trước PR bên trên là lịch sử cá nhân, ALL01 tiếp tục regression toàn hệ thống trước PR tích hợp.

## 7. C03 lifecycle và bàn giao hiện hành

**Hiện hành ALL01 — 26/12/2026:** main ban đầu `1f70f5e`, #32–40 Closed; PR43/44/45/46/47/49/50/53/55 merged theo điều phối. C03/B03/History và tài khoản T4 đã wired thật trên main, không stub/branch chưa merge. #37 thiếu smoke exact-main/AC cuối trong body còn đối chiếu; #41 vẫn blocked chờ audit/fix/test, `test/t4-integration` chưa PR. Không tick acceptance review/merge/Closed ALL01; review nguồn COMMENTED/comment không APPROVED. Test21–23/12 ở checkpoint là lịch sử, không rerun mới; [ma trận ALL01](<../PROGRESS.md>) giữ kết quả mới và phần đang chạy/chưa xác nhận. Profile/dashboard T5 và NC chưa done.

No16 chỉ lưu applied preferences ở key cũ, giữ qua No17/18/Hủy/thành công/F5. **Logout/đổi danh tính User xóa key** theo góp ý review C02; watch post-flush tránh nhầm các field hydration session cập nhật tuần tự với đổi User, không phá F5. Không lưu File/token/rows/ID lượt hoặc draft C03 vào storage. No17/18 giữ File trong memory, revoke objectURL khi đổi ảnh/unmount/mất quyền; revision+identity chặn late response, busy đặt trước await chống double submit. POST không retry, unknown outcome yêu cầu đọc lại;403 xóa data/draft rồi dùng syncSession chung.

**Frontend final ALL01 mới:** Register uncertain lock/no replay/strict200valid/create201matchedemailstatus0/clear password+File/Unicode guards đã có **153/153 unit PASS**, production **build79modules PASS**. Unit144 baseline/152 intermediate không cộng với153. Không browser A E2E/live Gmail mới; backend/browser pending khác theo [sổ ALL01](<../PROGRESS.md>).

**ALL01 kết quả cuối đã xác nhận thêm:** PHP8.6 lint **61 files PASS** (app+tests+database), frontend **153/153 PASS**, production **build79modules PASS**, **No7 HTTP644/browser34 PASS mới**, C03 **427 HTTP/assertions +28 browser PASS mới**. No16/B03fullfinal/Historybrowser/#37exact-main smoke vẫn **đang chạy/chưa xác nhận tại ALL01**, không nhận kết quả lịch sử thay mới; [sổ tổng](<../PROGRESS.md>). #41 chưa PR/review/merge/Closed, không tick nghiệm thu.
