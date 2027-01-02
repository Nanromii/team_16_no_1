# Hướng dẫn tích hợp Header, Menu và Khung Trang chủ (T2-A03)

> **Hiện trạng 02/01/2027 (UTC+7):** toàn bộ feature BB đã có trên main, gồm No15 qua PR77/main `1dfcb7f`/#59 Closed và Tổng quan qua PR70/#60 Closed. T5-ALL01 #69 đang kiểm chứng tích hợp/hồ sơ, **chưa Completed** trước review/CI/merge/smoke/Closed. CSV PR80 đã merged main `99ed16d`/#64 Closed; không còn PR77/80 OPEN. Batch #61 đã triển khai trên [PR84](https://github.com/Nanromii/team_16_no_1/pull/84), In Progress review/test/docs, chưa merge/smoke main/Closed; live inbox #67 vẫn thiếu (Closed thủ công không đủ nghiệm thu). Viewer PR83 đã merge main `ad473d7`, #68 Closed; không nhận smoke mới của viewer trong lượt batch này. [Ma trận trạng thái, kết quả mới và giới hạn](<checkpoints/t5-final-acceptance.md>). Nghiệm thu sau toàn bộ NC theo [T5-ALL02 #81](https://github.com/Nanromii/team_16_no_1/issues/81), không chặn BB.

> **T5-B01 — 30/12/2026:** giữ route Admin `#/devices/create`, mở rộng form hiện có1–10ảnh, không route/menu mới. Key identity/unmount/CSRF/no-replay không đổi; File/order/preview chỉ memory và bị dọn khi rời phiên. [Browser66/desktop/mobile/keyboard và hồi quy](<checkpoints/t5-b01-device-multi-image-create.md>) đã PASS ở snapshot B01; No10 đã có NC tương thích BB trên main qua PR79/`bd66fb1` theo mục cuối, SH01 ngoài phạm vi.

> **Snapshot lịch sử 30/12/2026 UTC+7 (trạng thái mới xem đầu tài liệu):** [T5-C01 #60](<checkpoints/t5-c01-admin-overview.md>) Completed/main1297af4, #60 Closed. [T5-C04 #67](<checkpoints/t5-c04-overdue-reminder.md>) **đã merge kỹ thuật, In Progress nghiệm thu**: [PR #72](https://github.com/Nanromii/team_16_no_1/pull/72) merged main`0005cb6`; A review COMMENTED, CI HEAD/main SUCCESS2/2, smoke exact-main **65 reminder +15 CLI/HTTP PASS**. **Live inbox chưa nghiệm thu; #67 Closed thủ công, live acceptance chưa đủ/chưa Completed; không bật lịch/gửi thật.** [Runbook](<overdue-reminder.md>). Các snapshot T2/T4/T5/B01, số test và checkbox lịch sử bên dưới giữ đúng thời điểm; không phải rerun hoặc trạng thái C04 hiện tại.
Tài liệu này mô tả cấu trúc khung giao diện dùng chung do thành viên **A (`tuan-hoang-le`)** bàn giao trong **T2-A03 (#6)** để thành viên **B (`Snowyn-856`)** và **C (`Nanromii`)** ghép các màn hình T2, T4 và Tổng quan quản trị T5 mà không phải viết lại Header, quản lý phiên hay cơ chế chặn route.

## 1. Các thành phần dùng chung

| Tệp | Vai trò |
|---|---|
| [navigation.js](../final-frontend/src/utils/navigation.js) | Cấu hình route/menu theo vai trò, hàm `resolveGuardedHash()`, định dạng thời điểm đăng nhập `Y-m-d H:i`, tạo URL avatar `web/avatar/{avatar}` |
| [AppHeader.vue](../final-frontend/src/components/AppHeader.vue) | Header dùng chung ở mọi màn hình đã đăng nhập: avatar tròn `32×32`, tên tài khoản (`login_id` với Admin, `name` với User), menu con toggle/bấm ngoài tự đóng, giờ đăng nhập, Đăng xuất |
| [AdminHomeView.vue](../final-frontend/src/views/AdminHomeView.vue) | Trang chủ quản trị với 5 nhóm chức năng và component **Tổng quan hôm nay** đọc DB thật (T5-C01 #60 Completed, PR70 merged/#60 Closed sau review A COMMENTED) |
| [UserHomeView.vue](../final-frontend/src/views/UserHomeView.vue) | Khung Trang chủ người dùng chỉ hiển thị 2 nhóm của User (*Mượn và trả thiết bị* T4, *Tài khoản* T5) |
| [UserProfileView.vue](<../final-frontend/src/views/UserProfileView.vue>) | No15 thật tại `#/user/profile` đã main qua PR77, thay placeholder; đọc/lưu hồ sơ và đổi mật khẩu qua PHP |
| [App.vue](../final-frontend/src/App.vue) | Lớp điều hướng hash tối thiểu dùng state phiên từ [authSession.js](../final-frontend/src/services/authSession.js) và [api.js](../final-frontend/src/services/api.js) |

## 2. Điểm gắn cho các màn hình T2 đã bàn giao

Các màn hình T2 đã merge vào `main` đã được kích hoạt trực tiếp dưới lớp kiểm tra vai trò Admin trong [App.vue](../final-frontend/src/App.vue):
- `#/classrooms` → `ClassroomListView.vue` (No2 — B02)
- `#/device-types` → `DeviceTypeListView.vue` (No5 — C02)
- `#/device-types/create` → `DeviceTypeCreateView.vue` (No6 — C03)

- `#/classrooms/create` → [ClassroomCreateView.vue](../final-frontend/src/views/ClassroomCreateView.vue) (No3 — B03).

**Cập nhật 20/12/2026:** [PR #28](https://github.com/Nanromii/team_16_no_1/pull/28) đã merge vào `main` (`615ccc3`) trong lúc xử lý review A03. Form ba bước, validate, File/preview và request revision của B được tách nguyên nghiệp vụ khỏi `App.vue` sang component trên để chạy dưới Header chung. Unmount/đổi danh tính hủy draft và response cũ; không sửa API/nghiệp vụ B03. Mục `Phòng học → Thêm mới` đã kích hoạt. Placeholder B03 trong ảnh ngày 19/12 chỉ là bằng chứng lịch sử, không còn là trạng thái hiện tại.

## 3. Điểm gắn cho Tổng quan quản trị (C — giai đoạn T5)

- **T5-C01 #60 — 27/12:** [AdminHomeView](<../final-frontend/src/views/AdminHomeView.vue>) ghép [AdminOverview](<../final-frontend/src/components/AdminOverview.vue>) ngay dưới menu cũ. Dùng singleton API `GET dashboard.php`; 4 thẻ và tối đa5 lượt quá hạn từ DB, thời điểm UTC+7 phía server. [Contract](<api-contract.md>) / [checkpoint](<checkpoints/t5-c01-admin-overview.md>).
- [State](<../final-frontend/src/composables/adminOverviewState.js>) chỉ đọc khi mount/Tải lại; kiểm timestamp/UTC+7/count/list và field lồng nhau trước render; response200 sai shape báo lỗi với `kind: 'response'`, cho Tải lại chủ động, không giả0/refresh phiên. Loading/error không giữ KPI cũ,403 xóa data và yêu cầu shell `retry-session`. App key Home theo accountKey, unmount/dispose chặn late response, không storage/polling. User không mount tổng quan, API vẫn require_admin.
- `parseHistoryRoute` dùng chung guard/mount, chỉ `#/history`, `#/history?overdue=1` và `#/history?overdue=0`. Deep link khởi tạo preset toàn bộ (không giao với từ khóa storage cũ); API History `overdue=1` đã có từ T4, không thay contract backend B. App key History theo identity+hash. F5/back/forward áp lại URL; bỏ chọn+tìm cập nhật URL0 không thêm entry.
- File phối hợp A/B: App, navigation, AdminHome, History view/state. Không sửa Header/auth/helper hay nghiệp vụ History/borrow/return. A đã [review COMMENTED trên 22b59ed](<https://github.com/Nanromii/team_16_no_1/pull/70#pullrequestreview-6527214196>) ngày28/12, không phải trạng thái GitHub APPROVED. Hai góp ý tùy chọn đã được tiếp thu trong follow-up; B có thể đối chiếu link/filter. CI HEAD6fb28f3/main1297af4 SUCCESS, PR70 merged/#60 Closed và postmerge202HTTP+34browser PASS; chưa nghiệm thu toàn T5.
- Vùng placeholder không KPI/API chỉ là hành vi **lịch sử T2/T4**, đã thay trên main qua PR70/T5-C01 Completed; popup mượn C02 đã Completed trên main qua PR71/`8680a90`/#65 Closed, No15 đã triển khai trên PR77 merged main `1dfcb7f`/#59 Closed/Completed; NC khác giữ trạng thái riêng. Bằng chứng merge/CI/smoke tại checkpoint C02, không suy từ T4.

## 4. Điểm gắn cho các màn hình T4 / T5 khác

- **Admin T4 (A/B/C):** route tĩnh thêm vào `ADMIN_IMPLEMENTED_ROUTES`; route có tham số phải có parser **exact** dùng chung cho guard và mount, không thêm hash nguyên văn có placeholder vào Set hoặc allow bằng startsWith. Cập nhật menu nếu có entry mới và gắn component dưới nhánh Admin của App.
- **No7 / T4-C01 #38 đã merge PR43/main19a954f:** `#/device-types/{id}/edit` → [DeviceTypeEditView](<../final-frontend/src/views/DeviceTypeEditView.vue>). [parseDeviceTypeEditHash](<../final-frontend/src/utils/navigation.js>) chỉ nhận decimal dương không leading zero, safe integer, không suffix/query thừa; `isAdminRoute` và guard dùng chính parser, App truyền ID đã parse. No5 Sửa điều hướng chứa ID, không gắn nút sửa chung không ID trong Home.
- Component GET chi tiết, không dùng snapshot dòng list. ID404 phát `not-found`, App trở về tìm kiếm và truyền thông báo cho list; thông báo giữ trong lần ghé No5 đó (kể cả tìm kiếm lại), được xóa khi rời route hoặc đổi danh tính/phiên, kể cả logout/login không F5 và Back/Forward. Watch đồng bộ hash + `accountKey` không xóa mất thông báo ngay khi vừa redirect từ No7. GET mạng/500/sai envelope giữ trang với nút tải lại, không che lỗi bằng redirect404.
- Đổi prop ID xóa draft/tăng revision và GET mới; unmount hoặc thay role/id/logged_in_at xóa protected data, vô hiệu response/focus cũ. App key theo danh tính phiên; cả load/submit dùng lifecycle `syncSession` chung, kiểm chủ draft sau await trước PUT. Không storage token/draft, không refresh phiên độc lập. No6 cũng chuyển lần kiểm phiên sang lifecycle chung và dùng style form đã tách, không đổi POST nghiệp vụ.
- Ba bước Nhập → PUT validate → Xác nhận chỉ đọc → PUT update → Hoàn tất. 403/404/409 hoặc kết quả ghi chưa xác định yêu cầu đọc lại rõ ràng, không retry PUT. 422 giữ input; code disabled khi có thiết bị nhưng server vẫn kiểm lại. [Checkpoint No7](<checkpoints/t4-c01-device-type-edit.md>) phân biệt mock lỗi/delay với login/API thật.
- **User T4 / T5 (A/C):** thêm hash mới vào `USER_ALLOWED_ROUTES` trong `navigation.js`, cập nhật `getUserMenuGroups()` (và `getAccountMenuItems('user')`; No15 `#/user/profile` đã được bật trên PR77 merged, xem mục T5-A01) rồi gắn component vào nhánh `<template v-else-if="isUser">` của `App.vue`.

### No8/No11 — B02 #36 / PR50

- Admin `#/devices` → [DeviceListView](<../final-frontend/src/views/DeviceListView.vue>), `#/history` → [HistoryListView](<../final-frontend/src/views/HistoryListView.vue>), Header/Home có entry thật; giữ No4/No7/No16/No17/No18/user management đã ghép.
- **B03/PR55 đã merged/#37 Closed:** `#/devices/create` → [DeviceCreateView](<../final-frontend/src/views/DeviceCreateView.vue>), `#/devices/edit?id=...` → [DeviceEditView](<../final-frontend/src/views/DeviceEditView.vue>), ba bước và một ảnh, không còn placeholder trên main. Parser edit trả shape nhất quán, chỉ một ID decimal dương≤UINT32; URL sai hiển thị lỗi không gọi detail. App key theo identity+ID, guard Admin và reverify session mỗi điều hướng; gate #37 đã đối chiếu bằng test/merge/Closed và smoke main02ba1db; không suy Completed chỉ từ mount route.
- Hai list key theo `accountKey`; 403 xóa protected data và có nút kiểm tra phiên qua `refreshAndGuard`, remount sau session check; không retry DELETE. Options/list có revision độc lập nhưng mất quyền vô hiệu cả hai.
- F5/điều hướng về list giữ **applied** filters/size đã tải thành công trong sessionStorage theo identity, không rows/account/token/File. Mobile có data-label thực; History ảnh `/web/borrow/`, không dùng mặc định `/web/device/`.
- [Bằng chứng No8](<checkpoints/t4-b02-device-list.md>) / [No11](<checkpoints/t4-b02-history.md>) phân biệt login/API/DB/browser thật và status/image injections. **Completed:** PR50 merged main7c0e67f/#36 Closed/CI2+2 xanh, smoke exact-main PASS; B03 #37 đã qua gate #13/#36, PR55 đã merged/#37 Closed, xem [checkpoint](<checkpoints/t4-b03-device-create-edit.md>); gate đã chốt bằng test/merge/Closed và smoke main02ba1db.

## 5. Lưu ý bảo mật và phân quyền

- Kiểm tra route ở [App.vue](../final-frontend/src/App.vue) và [navigation.js](../final-frontend/src/utils/navigation.js) chỉ phục vụ trải nghiệm điều hướng giao diện, **không thay thế** kiểm tra quyền và trạng thái tài khoản phía server của [auth.php](../final-api/app/common/auth.php) (T2-A01).
- Mỗi lần tải trang hoặc đổi hash khi đã đăng nhập, `App.vue` đồng bộ lại với `GET /app/controller/session.php` qua client C01; nếu phiên hết hạn hoặc tài khoản bị khóa trong DB, người dùng được chuyển ngay về `#/login`.
- [authSession.js](../final-frontend/src/services/authSession.js) tuần tự hóa session/login/logout trong một hàng đợi để đồng bộ cả CSRF của C01; login/logout tăng generation để response trước đó không cập nhật state. Logout xóa ngay account/role local; lỗi mạng không được báo thành công đăng xuất server.
- Khi đang xác minh route, không mount màn hình nghiệp vụ mới. Nếu session refresh lỗi, xóa quyền local, guard về login và hiển thị lỗi cùng nút kiểm tra lại phiên; lỗi logout hiển thị cả ở màn hình T2, không chỉ Home.
- Không lưu token xác thực hoặc mật khẩu trong `localStorage` hay `sessionStorage`.

## 6. T4-C02 #39 — No16 dưới User shell (đã merge)

- Branch `feat/t4-c02-user-device-search`, owner C — Nanromii, review A — tuan-hoang-le. [Checkpoint](<checkpoints/t4-c02-user-device-search.md>) phân biệt local với main/CI.
- Route chính xác **`#/user/devices`** → [UserDeviceListView](<../final-frontend/src/views/UserDeviceListView.vue>), mount trong nhánh `isUser` của [App](<../final-frontend/src/App.vue>). Không parser query trên hash; không allow prefix. URL có query/key/đuôi chưa hỗ trợ bị guard về Home; route mượn/trả chỉ mở bằng parser C03 exact tại mục sau.
- [Navigation](<../final-frontend/src/utils/navigation.js>) kích hoạt Home User → Tìm kiếm thiết bị và quick link Header “Thiết bị”. Header User có đúng Home + No16, không Admin; Admin sửa hash không vào được No16. Tại snapshot T4, Profile T5 vẫn placeholder; PR77 merged nay gắn No15 thật trên main theo mục T5-A01.
- [State No16](<../final-frontend/src/composables/userDeviceState.js>) tách draft/applied. Search/đổi size về page1; page/reload chỉ dùng applied; mọi lần đọc xác minh `syncSession()` rồi dùng singleton `api.get`. Lỗi/loading không để rows/count/actions cũ mô tả filter mới; 403 xóa protected data ngay, đồng bộ lại lifecycle chung, không retry request bị từ chối.
- Giữ **chỉ** `{q,loan_statuses,mine,page,per_page}` trong `sessionStorage['no16.search.v1']`, validate khi đọc; không account/rows/transaction ID/token. F5/Hủy/quay lại route phục hồi applied đã tải thành công; draft chưa gửi không lưu. Storage bị cấm/hỏng thì default 1/10, không chặn UI.
- Request revision + identity `account.id:logged_in_at`, watch đồng bộ và dispose khi unmount/logout/đổi User loại response cũ; không cache protected data. Nếu tập dữ liệu thay đổi, GET vượt trang cuối chỉ sửa trang **một lần**; tiếp tục co lại thì báo lỗi, người dùng Tải lại, không loop.

### Điểm tích hợp C03 — đã merge qua PR47

[userDeviceAction](<../final-frontend/src/composables/userDeviceState.js>) xuất descriptor: free → `{action:borrow,device_id:item.id}`; own borrowed → `{action:return,transaction_id:item.current_transaction_id}`; other →null. Tại snapshot T4, [No16](<../final-frontend/src/views/UserDeviceListView.vue>) emit `open-loan-action` và [App](<../final-frontend/src/App.vue>) dùng handler gắn hai route C03 thật. T5-C02/C03 thay bằng AppDialog tại No16 và bỏ handler đã hết dùng; hai deep-link BB vẫn giữ. Snapshot C02 ngày20/12 chỉ có nút disabled, giữ như bằng chứng lịch sử tại checkpoint; không còn là hành vi main hiện hành.

C03 trên main: `#/user/devices/{id}/borrow` (device ID), `#/user/loans/{id}/return` (transaction ID) dùng [parseLoanHash](<../final-frontend/src/utils/navigation.js>) exact cho cả guard/mount, không startsWith/query/suffix/leadingzero/ID vượtUINT. [LoanActionView](<../final-frontend/src/views/LoanActionView.vue>) được key theo identity+hash, GET server không tin snapshot. Thành công và Hủy về No16 → reverify session → GET applied/page/size; thông báo success chỉ lần ghé list, xóa khi rời/đổi identity. Page vượt cuối được sửa một lần. [Checkpoint C03](<checkpoints/t4-c03-borrow-return.md>) ghi test thật/injection và giới hạn ALL01/history.

Lịch sử hướng dẫn trước merge C02/C01: fetch main, giữ đầy đủ hunk shell/tests/docs và không lấy mã chưa merge để tiện test. Hiện cả C01/C02/C03 đã main; hướng dẫn fetch/ff-only/regression trước PR bên trên là lịch sử cá nhân, ALL01 đã regression và merge PR56/main02ba1db.

## 7. C03 lifecycle và bàn giao hiện hành

**Snapshot lịch sử T4 — 26/12/2026 (T5-C01 mới xem mục3):** [PR #56](https://github.com/Nanromii/team_16_no_1/pull/56) đã merge main **`02ba1db`**, #41 **Closed**; CI HEAD6f03b6f và main/run51942550228 SUCCESS. Đã kiểm riêng exact-main02ba1db: **2641 HTTP/PDO +49 browser PASS**. Không còn blocked/chờ PR/merge T4. PR56 không có review mới (`reviews=[]`), không ghi giả A APPROVED. **Tại snapshot T4 ngày26/12, T5 chưa triển khai.** Tổng quan Admin sau đó đã merge PR70/main1297af4 và #60 Closed; popup mượn T5-C02 sau đó Completed qua PR71/main `8680a90`/#65 Closed; Tại snapshot này No15/NC khác chưa làm; trạng thái sau đó theo ma trận T5 ở đầu tài liệu.

No16 chỉ lưu applied preferences ở key cũ, giữ qua No17/18/Hủy/thành công/F5. **Logout/đổi danh tính User xóa key** theo góp ý review C02; watch post-flush tránh nhầm các field hydration session cập nhật tuần tự với đổi User, không phá F5. Không lưu File/token/rows/ID lượt hoặc draft C03 vào storage. No17/18 giữ File trong memory, revoke objectURL khi đổi ảnh/unmount/mất quyền; revision+identity chặn late response, busy đặt trước await chống double submit. POST không retry, unknown outcome yêu cầu đọc lại;403 xóa data/draft rồi dùng syncSession chung.

**Frontend ALL01:** Register uncertain lock/no replay/strict response/Unicode guards đã có153/153 unit PASS, build79 modules PASS. Accounts13 browser thật đã kiểm (không final register/reset SMTP).144/152 là intermediate; Tại lượt T4 này, placeholder T5 còn nguyên; tổng quan mới theo hồ sơ T5-C01, không suy từ số test T4.

**Chốt kết quả ALL01 trước merge:** PHP62 lint, frontend153/153, build79 modules; A02101/A0390/mail71, No4230/fault42/browser36, No7644/browser34, No161248/browser39, C03427/browser28, B03final2789 có CGI413/browser49, History135/browser28 và Accounts13 đều PASS. Không cộng các lượt/intermediate; không gọi inbox21–23/12 là mail live mới26/12. Postmerge main02ba1db2641 HTTP/49 browser có nguồn riêng.

## T5-C02 — popup trên No16 và tương thích route

**Completed** qua PR71/main `8680a90`/#65 Closed; A review COMMENTED đã xử lý, CI HEAD/main2/2 và smoke exact-main25unit+59outcome có [bằng chứng chốt](<checkpoints/t5-c02-borrow-popup-multi-image.md#10-chốt-sau-merge--30122026>). Tại source C02, `multipleImages` dùng cùng computed `modal && borrowing` cho state/input/selection/preview/hint; bốn test component C02 không chứng minh C03. Phần mở rộng C03 đã merge PR76/main703efc4 và test riêng được ghi ngay bên dưới.

Ở phạm vi C02, [UserDeviceListView](<../final-frontend/src/views/UserDeviceListView.vue>) chặn riêng action Mượn để mở [AppDialog](<../final-frontend/src/components/AppDialog.vue>) tại chỗ, không đổi hash/reload/Header/auth/route guard. C02 lúc chốt chỉ dùng nhiều File trong modal mượn. C03 đã merge PR76/main703efc4 mở rộng [LoanActionView](<../final-frontend/src/views/LoanActionView.vue>) với `multipleImages = modal` cho cả mượn/trả; No16 mở Trả tại chỗ bằng own transaction ID, không navigate event cũ trong App. Route BB `#/user/devices/{id}/borrow` và `#/user/loans/{id}/return` vẫn trang riêng1ảnh. Return đọc đủ `borrow_images` có quyền; [C03 expected/actual](<checkpoints/t5-c03-return-popup-multi-image.md>).

AppDialog native modal giữ inert nền/trap focus/Escape/backdrop/return focus. Popup truyền busy cả khi POST và unknown; Hủy/×/ngoài/Escape chỉ đóng khi chưa gửi/known error. Unknown chỉ đối soát GET/dọn draft, không retry. Success đóng, notice và gọi state No16 load bằng **applied** filters/page (có sửa trang hợp lệ); focus tới action dòng sau refresh, fallback summary nếu dòng biến mất. Identity/dispose chặn focus/request cũ. [Test và ảnh desktop/mobile](<checkpoints/t5-c02-borrow-popup-multi-image.md>).

## T5-A01 — Kích hoạt Hồ sơ cá nhân No15 (đã main)

**Completed:** PR77 merged main `1dfcb7f`, #59 Closed; CI final HEAD `f9bc2bc` và main [53094297130](https://github.com/Nanromii/team_16_no_1/actions/runs/53094297130) SUCCESS2/2; smoke exact-main **87 profile +207 unit/build84 PASS** theo [bằng chứng hậu merge No15](https://github.com/Nanromii/team_16_no_1/issues/59#issuecomment-8275446133). B góp ý qua PR comment, đã xử lý whitespace và xác nhận runtime; không có submitted review/APPROVED mới. No15 gắn trực tiếp trong nhánh User của App, không còn placeholder.

- Route `#/user/profile` mount [UserProfileView.vue](<../final-frontend/src/views/UserProfileView.vue>) với `:key="accountKey"` (thay cho `PlaceholderFeatureView.vue`, vẫn giữ bảo vệ vai trò User trong `resolveGuardedHash()` — guest về `#/login`, Admin về `#/admin`).
- Mục `Hồ sơ cá nhân` trong `getAccountMenuItems('user')` và `getUserMenuGroups()` tại [navigation.js](<../final-frontend/src/utils/navigation.js>) được bật (`implemented: true`); toàn bộ menu và quyền Admin giữ nguyên.
- Khi cập nhật hồ sơ hoặc đổi mật khẩu thành công, `UserProfileView` gọi `syncSession()` để đồng bộ `AppHeader` (avatar/tên) và CSRF token mới; vì server giữ nguyên `logged_in_at`, `accountKey` không đổi nên màn hình không bị remount mất thông báo kết quả. Hai form khóa chéo xuyên suốt ghi + refresh phiên; unknown hoặc sync failure khóa cả hai writer, không replay POST. GET tải lại hồ sơ không mở khóa password-unknown/khôi phục CSRF đã xoay; phải full reload/đăng nhập lại, sync failure cũng yêu cầu reload. Khi `403`, mất quyền hoặc unmount, `createProfileState` xóa ngay mật khẩu/File khỏi bộ nhớ và thu hồi `objectURL` preview.

## T5-B02 — No10 trên route sửa hiện có, PR79 đã merge main `bd66fb1`

**01/01/2027 UTC+7:** [#63/PR79](<checkpoints/t5-b02-device-multi-image-edit.md>) mở rộng `#/devices/edit?id=…` và form ba bước hiện có, không menu/route mới, đã merge main `bd66fb1`; smoke exact-main mới chưa được xác minh. Detail tải ordered `images[]`; mỗi ảnh có lựa chọn Xóa, nhiều File mới append; Sửa lại giữ text/File/delete selection/order và preview chỉ memory. Count cuối retained+new1–10 server kiểm lại; không chọn xóa/không file là giữ nguyên. Guard/parser exact/Admin/session identity giữ baseline. Busy đặt trước await, response muộn không phục hồi form sau ID/identity/unmount;403 dọn protected state,409 đọc lại, unknown final khóa resend và đối soát không replay. Desktop/mobile/keyboard/F5/late response/BB single-image có kết quả và giới hạn riêng theo checkpoint, không lấy browser66 B01 làm PASS B02.


## T5-B03 — Export trong History hiện có

PR80 merged thêm nút CSV ngay `#/history`, không route/menu/guard mới. Theo No11, nút snapshot **bộ lọc đang nhập**; thông báo dưới nút phân biệt với list/paging applied. `#/history?overdue=1`/F5 khởi tạo đúng preset; export không thay URL/page/storage. Mobile controls wrap, Enter kích hoạt download; pending disable chống double-click, lỗi hiện role=alert. CSV403 xóa protected list và dùng retry-session của shell; unmount/đổi identity/logout bỏ late download. [Bằng chứng desktop/mobile/keyboard và checklist](<checkpoints/t5-b03-history-csv.md>); không giả nghiệm thu main.

## T5-SH01 — viewer Header và nested modal trên PR83

[ImageViewer](<../final-frontend/src/components/ImageViewer.vue>) bọc avatar Header/UserProfile/UserAvatar, ClassroomAvatar/DeviceImage và preview các form. Không thêm route/menu/quyền hoặc đổi logout. Auth identity/hash/src/unmount đóng viewer và invalidate late open; [scroll lease](<../final-frontend/src/utils/dialogScrollLock.js>) dùng chung AppDialog, cleanup idempotent theo ownership bất kể thứ tự teardown. Đóng viewer trả focus trigger còn kết nối/trong parent đang mở, không đóng popup mượn/trả hay xóa File/note. Parent dispose không focus trigger đã bị gỡ. [Wiring/matrix/lệnh SH01](<checkpoints/t5-sh01-image-viewer.md>); chưa merge/main smoke/Closed.
