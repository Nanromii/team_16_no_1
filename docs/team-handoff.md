# Bàn giao nhóm và điểm tích hợp A/B/C

## 1. Trạng thái hiện tại — 21/12/2026 (UTC+7)

Đối chiếu `main` tại `c7f3d7f` sau [PR #29](https://github.com/Nanromii/team_16_no_1/pull/29): **9/9 Issue cá nhân T2 đã tested/merged/Closed**. [Ma trận gate và kiểm thử chạy lại](<checkpoints/t2-readiness-audit.md>) là hồ sơ chi tiết; [PROGRESS](<../PROGRESS.md>) là checklist chính.

| Mảng | Đã bàn giao trên main | Bằng chứng / điểm dùng chung |
|---|---|---|
| A01 #4 | Session, quyền server, CSRF | [Auth](<auth-integration.md>), [checkpoint](<checkpoints/t2-a01-auth-session.md>) |
| A02 #5 | Login/logout Admin–User thật, đổi phiên/token | [Checkpoint A02](<checkpoints/t2-a02-login-logout.md>) |
| A03 #6 | Header/avatar/menu, hai Home, route guard/lỗi phiên | [Điểm tích hợp shell](<home-shell-integration.md>), [checkpoint A03](<checkpoints/t2-a03-header-home.md>) |
| B01 #7 | Validate/lưu/dọn một ảnh | [Upload](<upload-integration.md>), [checkpoint](<checkpoints/t2-b01-image-upload.md>) |
| B02 #8 | No2 GET/DELETE, tìm/phân trang/ràng buộc phòng | [Checkpoint B02](<checkpoints/t2-b02-classroom-search.md>) |
| B03 #9 | No3 POST validate/create, ba bước/ảnh/rollback | [Checkpoint B03](<checkpoints/t2-b03-classroom-create.md>); A03 tách [ClassroomCreateView](<../final-frontend/src/views/ClassroomCreateView.vue>) khỏi App, giữ nghiệp vụ |
| C01 #10 | Fetch/cookie/CSRF/JSON/FormData/lỗi | [Client](<api-client.md>), [checkpoint](<checkpoints/t2-c01-api-client.md>) |
| C02 #11 | No5 GET/DELETE/options/count | [Checkpoint C02](<checkpoints/t2-c02-device-type-search.md>); B dùng options, không tạo API danh mục trùng |
| C03 #12 | No6 POST validate/create, code/name unique, 1–168 giờ | [Checkpoint C03](<checkpoints/t2-c03-device-type-create.md>) |

**ALL01 #13 — Hoàn thành nghiệm thu T2**, chốt tại [PR #31](https://github.com/Nanromii/team_16_no_1/pull/31). Chủ repo thực hiện 64 bước demo pass và xác nhận A/B/C đều đã nghiệm thu, kể cả chạy máy; không yêu cầu thêm ảnh/log riêng hoặc approval GitHub mới. Mười ba góp ý UI/UX được xử lý trong cùng PR, hồi quy trên DB/API riêng. Giảng viên chấm repo public/`main`, không có bước gửi riêng. Kết quả đầy đủ ở [biên bản ALL01](<checkpoints/t2-integration.md>).

**Trạng thái hiện hành — đối chiếu GitHub 21/12/2026 (UTC+7):** C01 [#38](https://github.com/Nanromii/team_16_no_1/issues/38) và C02 [#39](https://github.com/Nanromii/team_16_no_1/issues/39) đã **Completed / Closed**, lần lượt [PR #43](https://github.com/Nanromii/team_16_no_1/pull/43) → main `19a954f`, [PR #44](https://github.com/Nanromii/team_16_no_1/pull/44) → `92efc8f`. Chủ repo xác nhận C01/C02 hoàn tất trong yêu cầu C03; review A thực tế là **COMMENTED** (kể cả PR44 có lời đồng ý trong body), không giả GitHub APPROVED. Required CI feature/main đã kiểm trực tiếp; smoke mới trên **bản main chính xác `19a954f`**: No7 browser34 (real login/API + injection ghi riêng), No16 smoke6 thật, build49 modules. Chi tiết nguồn và checklist ở checkpoint C01/C02. C03 [#40](https://github.com/Nanromii/team_16_no_1/issues/40) **In Progress**, branch `feat/t4-c03-borrow-return` từ main trên; dependency trực tiếp **#13 + #39**, không C01/B02/B03. [PR #47](https://github.com/Nanromii/team_16_no_1/pull/47) Open theo ủy quyền20:43 UTC+7; CI HEAD cuối/review A/merge/smoke main/Closed C03 chưa đủ; ALL01 #41 vẫn blocked theo toàn bộ tiên quyết.

**Hồ sơ lịch sử:** các đoạn C01/C02 ghi In Progress/chưa merge tại ngày20/12 hoặc trước12:11Z21/12 là trạng thái thời điểm đó, không phải hiện tại. Giữ test cũ không đổi số/ý nghĩa; checkpoint đã bổ sung nguồn merge/review/CI và smoke mới riêng.

**T4-B01 #35 / No4 — Completed22/12:** [PR #46](https://github.com/Nanromii/team_16_no_1/pull/46) merged main `d5e0894`, #35 Closed; C review B **COMMENTED**, đủ7 góp ý, required CI HEAD `ebe7ac0`/main2/2 xanh, smoke exact-main mới No4 HTTP/DB212 + Chrome28 + unit72/build PASS. [Checkpoint No4](<checkpoints/t4-b01-classroom-edit.md>) có expected/actual/khóa/cleanup/File/lifecycle/mobile/lệnh chạy và checklist19/19. Khi ghép App/navigation/controller/model phải giữ cả route No4/No7/No16 và GET/DELETE/create T2, không đè file branch cũ. #41 chỉ cập nhật dependency #35 đủ4 điều kiện, còn #33/#34/#36/#37/#40 Open nên giữ blocked. Các nghiệp vụ khác theo issue riêng, không suy toàn T4/T5/NC đã hoàn tất.

**Ngoài phần C đã triển khai:** Admin thiết bị/user/lịch sử, đăng ký/kích hoạt/reset/profile/dashboard còn theo A/B/T5; helper email T4-A01 đã có trên main, không đồng nghĩa các luồng email nghiệp vụ đã xong. Không tuyên bố toàn T4 hoàn tất. C03 trên branch này có No17/18 BB, không NC.

### B02 #36 — bàn giao No8/No11 (23/12/2026)

[PR #50](https://github.com/Nanromii/team_16_no_1/pull/50), `feat/t4-b02-device-list-history`: đã xử lý review C COMMENTED và kiểm PHP8.6/Node26.14/Vue3.5.47/MariaDB riêng. [No8](<checkpoints/t4-b02-device-list.md>) / [No11](<checkpoints/t4-b02-history.md>) có expected/actual và lệnh tái lập; **Completed:** PR50 merged main7c0e67f, #36 Closed; CI feature/main2/2 SUCCESS, exact-main smoke edge377/history134/Chrome28/unit113/build67 PASS. Không lùi No4/PR46. Các đoạn C03/A02 “chưa merge” phía trên/dưới là snapshot trước khi PR47/main `e0cd39b` và PR49/main `ad3e305` đã merge; không suy C03 còn thiếu chỉ từ snapshot đó.

B03 #37 nhận **cùng** [devices controller](<../final-api/app/controller/devices.php>) / [model](<../final-api/app/model/devices.php>), ghép POST validate/create/update, giữ GET/DELETE/options; route Thêm/Sửa đã có trên **PR55 chưa merge** (placeholder là snapshot B02 ngày23/12). B03 khóa parent IDs tăng dần → device, recheck free/type; B02 DELETE chỉ khóa device→history, không lấy type ngược. Không tái sử dụng basename của ảnh thiết bị khác khi upload; generated filename mới, cleanup chỉ sau commit có kiểm tham chiếu. C03 borrow/return đã kiểm liên thông thật với History; ALL01 vẫn phải chạy full B03→borrow→return→history khi B03 đủ gate.

Đã gỡ `blocked` B03 vì #13/#36 đủ checklist/test/merge/Closed và smoke main đạt. **Cập nhật26/12:** #37 **In Progress**, [PR55](https://github.com/Nanromii/team_16_no_1/pull/55) có No9/No10 và đang hoàn thiện theo7 nhóm review C; [checkpoint B03](<checkpoints/t4-b03-device-create-edit.md>) ghi test mới, command/expected/actual và gate còn mở. Gợi ý GET dùng cùng devices controller; parent IDs tăng dần→device, validate chỉ đọc, model sở hữu upload/rollback/cleanup. Không thêm dependency B03→C03: C03 chỉ phụ thuộc #13/#39. Giữ ALL01/T4/T5 chưa nghiệm thu; không merge/close thay yêu cầu commit+push.

## 2. Mỗi thành viên làm một lần

1. Fetch/pull `main` và dùng đúng PHP **8.6.0**, Node **26.14.0**, Vue theo lockfile; xem [môi trường](<development-setup.md>). Không hạ version/đổi lockfile để né runtime.
2. Tạo database local **riêng/rỗng**, nạp [schema → seed → verify](<../database/README.md>), [cài ảnh fixture](<../database/fixtures/README.md>); không import lên dữ liệu cần giữ.
3. Chạy Vue/PHP cùng host `127.0.0.1`, Vue 5173; vào `#/login` bằng tài khoản demo local. Login đã có, **không cần fixture cookie/phiên CLI để demo**. API mẫu có thể smoke nhưng không thay nghiệm thu nghiệp vụ.
4. No3 cần `fileinfo` + `intl`; HTTP harness cần `curl`. Kiểm tra upload quá `post_max_size` trên SAPI phù hợp: Apache riêng + PHP 8.6 CGI trả JSON 413; built-in có giới hạn HTML 413 đã biết. Không sửa XAMPP/server của người khác.
5. Đọc [API contract](<api-contract.md>) và [phân công gốc](<requirements/assigne_list.md>); báo thay đổi phá tương thích trước khi ghép.
6. Các mục chạy máy của A/B/C đã ghi nhận theo xác nhận/quy ước chủ repo: hoàn tất issue cá nhân được tính đã chạy phần mình. Không cần thêm ảnh/log từng máy; nếu có lỗi môi trường mới thì báo tại PR ALL01. Không chia sẻ mật khẩu/token/SMTP qua source.

## 3. Bàn giao sau nghiệm thu — T2-ALL01 #13 hoàn thành

Điều kiện bắt đầu đã đủ: [bảng gate](<checkpoints/t2-readiness-audit.md>) chỉ rõ chín PR đã merge, Issue Closed, test và checklist hoàn tất. Nhánh `test/t2-integration` đã tạo sau gate; PR này nhận toàn bộ lỗi tính năng, docs và checklist trong đợt nghiệm thu T2. Người dùng đã hoàn tất [15 nhóm ca qua 64 bước nhỏ](<checkpoints/t2-integration.md#6-biên-bản-lần-demo-này>) và xác nhận nghiệm thu thay mặt A/B/C; hồ sơ T2 hoàn thành, không ghi đè công việc nhau. Các công việc nghiệp vụ tiếp theo thuộc T4/T5, không còn gate T2.

| Người | Trách nhiệm T2 đã hoàn tất | Hồ sơ kết quả |
|---|---|---|
| A — Tuấn | Phối hợp demo/review phần C, kiểm tra quyền/session/lỗi | Login/status/CSRF/Header; máy A đã được ghi nhận |
| B — Hằng | Review A, phối hợp No2/No3 và ảnh/rollback | Bộ lọc/phân trang/Cancel/409, ba bước/ảnh/draft; máy B đã được ghi nhận |
| C — Nam | Điều phối PR ALL01, review B, phối hợp No5/No6/options | Kịch bản, hồi quy, hồ sơ và CI; máy C đã được ghi nhận |
| Người dùng / nhóm | Đã thực hiện demo, xác nhận các ca và nghiệm thu A/B/C | 64 bước pass, 13 góp ý UX đã xử lý; giảng viên chấm repo public/main, không gửi hồ sơ riêng |

Các dòng A/B/C là phân công trách nhiệm đã hoàn tất cho T2 theo xác nhận chủ repo; không phải việc còn chờ. Review công khai của các PR cá nhân giữ nguyên nguồn, không tự tạo approval thay thành viên.

**Follow-up C02 trong PR audit:** góp ý PR #20 về refresh CSRF/focus đã được xử lý: `Tải lại danh sách` xác minh session/CSRF qua lifecycle chung trước GET, hai focus null-safe; không retry DELETE. [Regression mới](<../final-frontend/tests/device-type-session.browser.mjs>) **6/6 đạt** với login thật, rotate token ngoài SPA, 403 → reload thủ công → xác nhận xóa mới. Fix đã vào main qua PR #30 (`b1349fa`); [kết quả/gate](<checkpoints/t2-readiness-audit.md>) phân biệt với nghiệm thu chung.

## 4. Chủ sở hữu và quy tắc tích hợp

| Phần | Người chính | Quy tắc |
|---|---|---|
| PHP starter DB/JSON/CORS/sample | Bộ giảng viên | Không viết lại helper gốc để hợp thức hóa một màn hình. B03 đã **bổ sung** hàm validate phòng trong [controller common](<../final-api/app/controller/common.php>); không còn khẳng định cả 5 file nguyên hash 07/12. Các hàm mẫu và bốn file gốc còn lại giữ nguyên; baseline trong scaffold là lịch sử. |
| [Auth/session/CSRF](<auth-integration.md>) | A | B/C gọi quyền server; app dùng [authSession](<../final-frontend/src/services/authSession.js>) để tuần tự hóa refresh/login/logout, không lưu token/password vào browser storage |
| [Header/Home](<home-shell-integration.md>) | A | No2/No3/No5/No6 dưới shell; T5 C chỉ gắn tổng quan khi đến mốc |
| [Upload](<upload-integration.md>) | B | Preset avatar/device/borrow; controller lo quyền/transaction/rollback |
| [API client](<api-client.md>) | C | Singleton chung, không wrapper/helper trùng, không retry request ghi |
| SQL/thay đổi cấu trúc | C quản lý tích hợp | A/B chịu trách nhiệm phần mình; thay đổi phải có PR/tài liệu trước |
| Mail nghiệp vụ | A | T4; batch NC của C chỉ dùng lại sau khi chọn NC |

## Bàn giao khóa No7 → B03 #37 / ALL01 #41

- Không có dependency T4 mới: #38 bắt đầu độc lập sau #13 đủ bốn gate. Không triển khai hộ API thiết bị B03.
- C01 update và DELETE loại: transaction → khóa hàng `device_types` → đọc thiết bị bằng locking/current read → kiểm điều kiện → ghi/commit. Tuyệt đối không dùng count hoặc mã đã đọc trước khi đợi khóa.
- B03 create: khóa loại trước, đọc lại code sau khóa, kiểm prefix rồi INSERT device/ảnh trong transaction. Transfer: khóa các ID loại cũ/mới **tăng dần**, rồi khóa device, đọc lại trạng thái/prefix trước UPDATE. Nếu phát hiện source thay đổi trong khi chờ, rollback/409 và đọc lại; không đảo sang device → type.
- Giữ mã loại khi có device vẫn sửa field khác. Không bulk-update prefix thiết bị. `max_hours` mới chỉ áp dụng lần mượn sau; không sửa hoặc tái phán xét lịch sử.
- UNIQUE race → 422 đúng code/name, rollback; timeout/deadlock → rollback/409, client đọc lại và xác nhận mới. Kết quả ghi mất response không được retry mù.
- Đã kiểm bằng fixture DB hai process/kết nối với barrier IPC + quan sát INNODB_LOCK_WAITS: cả writer insert/transfer khóa trước và C01 khóa trước; không prefix sai/cập nhật dở. Fixture gọi model C01 thật, writer mô phỏng hợp đồng B03 trên DB riêng, **không phải endpoint-to-endpoint**. UNIQUE có barrier sau precheck và hai HTTP PUT thật đồng thời.
- ALL01 #41 phải chạy lại với endpoint B03 thật, gồm tạo/chuyển loại ở hai thứ tự, source thay đổi, DELETE loại, lock failure/rollback, login/CSRF; phần #38 đã đủ gate như mục1; không suy ra ALL01 đủ mọi tiên quyết. ALL01 vẫn blocked nếu còn bất kỳ prerequisite chưa đủ.

## 5. PR, checklist và tài liệu

- Một task/nhánh nhỏ, commit Conventional Commits, không tiền tố công cụ. PR nêu phạm vi, test thực tế/giới hạn, case lỗi/quyền và bằng chứng đã che bí mật.
- `PHP lint`/`Frontend build` xanh là điều kiện kỹ thuật, không thay test nghiệp vụ/review. B review A, C review B, A review C; approval không bắt buộc. Không tự nhận approval khi chỉ có COMMENTED hoặc phản hồi xử lý review.
- Completed chỉ sau checklist/test/merge main/Closed. Mục có cả T2/T4/T5 không được tích toàn bộ vì mới xong T2. Máy A/B/C đã ghi nhận theo chủ repo; giảng viên chấm GitHub trực tiếp, không đặt thêm điều kiện bằng chứng gửi bài. Demo/nghiệm thu T2 của A/B/C đã được chủ repo xác nhận hoàn tất ngày 20/12.
- **README mục Tài liệu dự án chỉ chứa tài liệu chính lâu dài** (thiết lập, database, contract, bàn giao, yêu cầu, phân công, tham khảo, tiến độ). Audit/test/checkpoint/ảnh/ghi nhận PR đặt trong [hồ sơ checkpoint](<checkpoints/t2-readiness-audit.md>) và liên kết qua PROGRESS/tài liệu mảng, không thêm vào bảng chính ở các giai đoạn sau.
- Không commit output build/dependency/upload thật/secret/dump thật. Không thêm framework/ORM/router/CI/deploy/SMTP/NC để hoàn tất T2.

## 6. T4-C02 #39 — No16 đã merge; C03 nhận bàn giao

**Completed / Closed** qua [PR44](https://github.com/Nanromii/team_16_no_1/pull/44) main `92efc8f`; C — Nanromii, reviewer A — tuan-hoang-le COMMENTED có lời đồng ý, không trạng thái APPROVED. Checklist và nguồn test/review/CI/smoke mới tại [checkpoint C02](<checkpoints/t4-c02-user-device-search.md>).

Bàn giao đã merge main qua PR44: [controller](<../final-api/app/controller/user_devices.php>), [UserDeviceSearchModel](<../final-api/app/model/user_device_search.php>) chỉ đọc riêng User; `#/user/devices` → [view](<../final-frontend/src/views/UserDeviceListView.vue>), Header/Home/guard chung. Không chiếm file devices của B, không mở API Admin cho User. Public item/422/403/404/filter/order/ảnh tại [contract mục 10](<api-contract.md#10-t4-c02-39--get-user-devices-đã-merge>); không migration/schema/seed mới.

### C03 #40 nhận gì

- Public item có id của **device**, device_type.max_hours, một ảnh hoặc null, loan_status, is_mine boolean, current_transaction_id chỉ cho chính chủ lượt mở; không tên/email/user ID/ID lượt người khác.
- [userDeviceAction](<../final-frontend/src/composables/userDeviceState.js>) giữ device_id vs own transaction_id. C03 đã gắn emit/handler và hai route thật trên branch, nút Mượn/Trả bật đúng điều kiện; server luôn recheck quyền/trạng thái. Nút disabled là snapshot lịch sử C02, không phải code hiện hành branch.
- Return state: `{q,loan_statuses,mine,page,per_page}` trong sessionStorage `no16.search.v1`, chỉ applied đã tải thành công, không rows/account/transaction ID. Khi C03 có trang thật, giữ key này, thành công hoặc Hủy quay `#/user/devices` để mount/reverify/reload; draft riêng C03 không thuộc C02. Thiết bị có thể biến mất khỏi mine/free, trang vượt cuối được sửa một lần; tải vẫn lỗi thì báo/Tải lại, không vòng lặp.
- Snapshot No16 không giữ chỗ, không chứng minh quyền trả hiện tại; C03 bắt buộc xác minh server/khóa/transaction/CSRF riêng theo contract. Không triển khai borrow.php/return.php/borrow_options.php/upload hoặc transaction mượn–trả trong C02.
- Tiêu chí bật: #39 đủ bốn gate, #40 đủ điều kiện bắt đầu và thực sự có API/route, cập nhật handler/allowlist/App/tests/docs, kiểm chứng endpoint thật No16 → Mượn → danh sách → Trả → danh sách. Test descriptor/nút disabled của C02 lịch sử **không phải** test No17/No18; C03 branch đã có browser/API thật riêng tại checkpoint C03.

### ALL01 #41 và phối hợp song song

ALL01 #41 **vẫn Blocked** theo mọi tiên quyết A/B/C; không tick/gỡ block toàn ALL01 hay checklist gộp T4/T5. #39 gate đã đủ theo nguồn, #40 đã In Progress sau dependency trực tiếp #13/#39. Không thêm C01/B02/B03 thành dependency C03.

C01/C02 đã merge cả hai trên main `19a954f`; các worktree/nhánh khác được bảo toàn, C03 không lấy mã chưa merge. Ngày23/12 C03 đã nhận review A COMMENTED, sửa ba nhóm góp ý và merge origin/main `d4d8638` vào branch; giữ cả route No4/No7/No16/No17/No18. Kết quả mới tại checkpoint C03, không nhận APPROVED hoặc PR đã merge vào main.

## 7. C03 #40 — bàn giao khóa, dữ liệu và gate còn lại

[Checkpoint C03](<checkpoints/t4-c03-borrow-return.md>) và [contract khóa](<api-contract.md#11-t4-c03-40--mượn-và-trả>) là nguồn. Borrow parent type → device → open loan → phòng/User shared; recheck type hint, duration/max_hours current. Return device → User shared → conditional transaction UPDATE, không type/history-duration lock. B create/transfer/edit/delete giữ type IDs tăng dần trước device, không đảo thứ tự; rollback409/read lại với source đổi/lock conflict. Không sửa lịch sử khi max_hours đổi.

B history đọc transactions/transaction_images type1/type2 đã commit theo shape/schema cũ; returned_date server UTC+7, loan gốc giữ nguyên. Chưa có history/devices B endpoint trên main, race sửa/xóa/chuyển dùng DB protocol fixture độc lập; ALL01 phải chạy endpoint-to-endpoint và chuỗi history, không nhận fixture là B thật.

C03 local test không thay review A/CI HEAD PR/merge/smoke bản ghép/Closed. Chủ repo đã ủy quyền push/tạo PR20:43 UTC+7 ngày21/12; đã mở [PR #47](https://github.com/Nanromii/team_16_no_1/pull/47) về main, có Closes #40 và links #38/#39. Giữ workflow thông báo/yêu cầu review A sau CI xanh; không tự nhận review/approval. Không auto-merge/push main/đổi protection. Mục checklist C03 chỉ tick đúng kết quả kỹ thuật; gate cuối giữ mở.
