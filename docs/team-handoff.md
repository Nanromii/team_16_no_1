# Bàn giao nhóm và điểm tích hợp A/B/C

## 1. Trạng thái hiện tại — 20/12/2026 (UTC+7)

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

**T4-C01 #38 / No7 — In Progress trên `feat/t4-c01-device-type-edit`**: PUT validate/update và route `#/device-types/{id}/edit` đã có trên branch; đã push và mở [PR #43](https://github.com/Nanromii/team_16_no_1/pull/43), chưa merge main; đã yêu cầu reviewer đúng A — `tuan-hoang-le`, không tự nhận approval. [Checkpoint No7](<checkpoints/t4-c01-device-type-edit.md>) có test mới, gate #13 và checklist bàn giao. **Follow-up 21/12:** đã có review A COMMENTED, xử lý reset thông báo404 theo route/danh tính, lỗi required code/hours, loading link và counter mô tả; browser review31 + UI14 + unit55/build44 modules PASS. Hai suite browser follow-up mock API, không thay kết quả DB/HTTP thật ngày20/12. Sau đồng bộ main PR #44: unit71/build49 modules + shell No7/No16 10/10, browser review31/UI14 đều PASS. Chờ CI HEAD cuối trên PR, merge/smoke main/Closed; không coi COMMENTED là APPROVED. Không nhầm với client T2-C01 #10.

**Đồng bộ main 21/12:** No16/C02 đã merge qua [PR #44](https://github.com/Nanromii/team_16_no_1/pull/44) (`92efc8f`) và được giữ nguyên khi tích hợp vào nhánh No7 để giải quyết conflict/khởi chạy CI. Nội dung “branch chưa merge” ở mục6 là snapshot bàn giao C02 trước merge; không suy ra No7 đã vào main hoặc C02 đã Completed nếu chưa kiểm đủ checklist/smoke/Closed.

**Đang triển khai trong nhánh này:** sửa phòng học No4 (T4, PR #46), danh sách thiết bị No8 và lịch sử mượn No11 (T4-B02, code + test đã viết, chưa chạy PHP 8.6.0/Node, chưa merge `main`); quản lý user/lịch sử phía Admin (ngoài No11), email/đăng ký/kích hoạt/reset/profile/mượn–trả và dashboard T4/T5 chưa triển khai; NC chỉ sau BB. Profile/tổng quan trong shell là placeholder không API/KPI giả.
**T4-B01 #35 / No4 — Completed22/12:** [PR #46](https://github.com/Nanromii/team_16_no_1/pull/46) merged main `d5e0894`, #35 Closed; C review B **COMMENTED**, đủ7 góp ý, required CI HEAD `ebe7ac0`/main2/2 xanh, smoke exact-main mới No4 HTTP/DB212 + Chrome28 + unit72/build PASS. [Checkpoint No4](<checkpoints/t4-b01-classroom-edit.md>) có expected/actual/khóa/cleanup/File/lifecycle/mobile/lệnh chạy và checklist19/19. Khi ghép App/navigation/controller/model phải giữ cả route No4/No7/No16 và GET/DELETE/create T2, không đè file branch cũ. #41 chỉ cập nhật dependency #35 đủ4 điều kiện, còn #33/#34/#36/#37/#40 Open nên giữ blocked. Các nghiệp vụ khác theo issue riêng, không suy toàn T4/T5/NC đã hoàn tất.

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
- ALL01 #41 phải chạy lại với endpoint B03 thật, gồm tạo/chuyển loại ở hai thứ tự, source thay đổi, DELETE loại, lock failure/rollback, login/CSRF; không được tick phụ thuộc #38 cho đến checklist + test + merge main + Closed. ALL01 vẫn blocked nếu còn bất kỳ prerequisite chưa đủ.

## 5. PR, checklist và tài liệu

- Một task/nhánh nhỏ, commit Conventional Commits, không tiền tố công cụ. PR nêu phạm vi, test thực tế/giới hạn, case lỗi/quyền và bằng chứng đã che bí mật.
- `PHP lint`/`Frontend build` xanh là điều kiện kỹ thuật, không thay test nghiệp vụ/review. B review A, C review B, A review C; approval không bắt buộc. Không tự nhận approval khi chỉ có COMMENTED hoặc phản hồi xử lý review.
- Completed chỉ sau checklist/test/merge main/Closed. Mục có cả T2/T4/T5 không được tích toàn bộ vì mới xong T2. Máy A/B/C đã ghi nhận theo chủ repo; giảng viên chấm GitHub trực tiếp, không đặt thêm điều kiện bằng chứng gửi bài. Demo/nghiệm thu T2 của A/B/C đã được chủ repo xác nhận hoàn tất ngày 20/12.
- **README mục Tài liệu dự án chỉ chứa tài liệu chính lâu dài** (thiết lập, database, contract, bàn giao, yêu cầu, phân công, tham khảo, tiến độ). Audit/test/checkpoint/ảnh/ghi nhận PR đặt trong [hồ sơ checkpoint](<checkpoints/t2-readiness-audit.md>) và liên kết qua PROGRESS/tài liệu mảng, không thêm vào bảng chính ở các giai đoạn sau.
- Không commit output build/dependency/upload thật/secret/dump thật. Không thêm framework/ORM/router/CI/deploy/SMTP/NC để hoàn tất T2.

## 6. T4-C02 #39 — No16, riêng branch chưa merge

**In Progress — đã triển khai và kiểm thử local, chưa Completed.** Owner **C — Nanromii**, reviewer đúng phân công **A — tuan-hoang-le**. Branch `feat/t4-c02-user-device-search` tạo từ main `e059219` sau xác minh #13 checklist/test/PR31 merged/Closed. Đã được chủ repo ủy quyền chia commit/push/tạo PR ngày 20/12/2026; [PR/CI của branch](https://github.com/Nanromii/team_16_no_1/pulls?q=is%3Apr+head%3Afeat%2Ft4-c02-user-device-search). Chưa review/merge/Closed/smoke main, không nhận CI đã xanh trước khi thực chạy. [Checkpoint/bằng chứng/checklist và PR body](<checkpoints/t4-c02-user-device-search.md>).

Bàn giao mới trên branch: [controller](<../final-api/app/controller/user_devices.php>), [UserDeviceSearchModel](<../final-api/app/model/user_device_search.php>) chỉ đọc riêng User; `#/user/devices` → [view](<../final-frontend/src/views/UserDeviceListView.vue>), Header/Home/guard chung. Không chiếm file devices của B, không mở API Admin cho User. Public item/422/403/404/filter/order/ảnh tại [contract mục 10](<api-contract.md#10-t4-c02-39--get-user-devices-branch-chưa-merge>); không migration/schema/seed mới.

### C03 #40 nhận gì

- Public item có id của **device**, device_type.max_hours, một ảnh hoặc null, loan_status, is_mine boolean, current_transaction_id chỉ cho chính chủ lượt mở; không tên/email/user ID/ID lượt người khác.
- [userDeviceAction](<../final-frontend/src/composables/userDeviceState.js>): borrow dùng `device_id=item.id`; return dùng `transaction_id=item.current_transaction_id`, tuyệt đối không đổi chỗ hai ID. Descriptor để gắn event `open-loan-action` sau này; **C02 chưa emit event/chưa route hành động**, nút đúng điều kiện hiện disabled + ghi chú C03 chưa triển khai.
- Return state: `{q,loan_statuses,mine,page,per_page}` trong sessionStorage `no16.search.v1`, chỉ applied đã tải thành công, không rows/account/transaction ID. Khi C03 có trang thật, giữ key này, thành công hoặc Hủy quay `#/user/devices` để mount/reverify/reload; draft riêng C03 không thuộc C02. Thiết bị có thể biến mất khỏi mine/free, trang vượt cuối được sửa một lần; tải vẫn lỗi thì báo/Tải lại, không vòng lặp.
- Snapshot No16 không giữ chỗ, không chứng minh quyền trả hiện tại; C03 bắt buộc xác minh server/khóa/transaction/CSRF riêng theo contract. Không triển khai borrow.php/return.php/borrow_options.php/upload hoặc transaction mượn–trả trong C02.
- Tiêu chí bật: #39 đủ bốn gate, #40 đủ điều kiện bắt đầu và thực sự có API/route, cập nhật handler/allowlist/App/tests/docs, kiểm chứng endpoint thật No16 → Mượn → danh sách → Trả → danh sách. Test descriptor/nút disabled hiện tại **không phải** test thành công No17/No18.

### ALL01 #41 và phối hợp song song

ALL01 còn Blocked khi bất kỳ issue cá nhân nào chưa đủ gate. Giữ prerequisite #39 của #40/#41 chưa tích cho tới checklist + test + PR merged main + Issue Closed, kiểm **toàn bộ** tiên quyết trước Ready. C02 không phụ thuộc C01, B02/B03 hay C03; seed T2 đủ phát triển.

C01/C02 dùng worktree riêng. C02 chỉ sửa hunk App/navigation/tests/docs của No16; không nhận No7 đã có main, không cập nhật C-BB-03 hoặc bằng chứng C01 hộ. Trước merge fetch main, giữ thay đổi PR vào trước, review diff và chạy lại navigation/session/Header/No16 cùng No7 **nếu đã merge**. Review A → C chưa xảy ra ở local; không tự nhận approval. ALL01 chốt toàn luồng endpoint thật và lịch sử B, không suy từ fixture SQL của C02.
