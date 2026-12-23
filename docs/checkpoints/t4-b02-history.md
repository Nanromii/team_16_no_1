# T4-B02 — No11: Lịch sử mượn

## 1. Định danh và trạng thái

- Owner **B — Snowyn-856**, review **C — Nanromii**, [issue #36](https://github.com/Nanromii/team_16_no_1/issues/36), [PR #50](https://github.com/Nanromii/team_16_no_1/pull/50), branch `feat/t4-b02-device-list-history`.
- **Completed23/12/2026 UTC+7.** PR50 merged main **7c0e67f**, #36 Closed; required CI featurea3c646a/main2/2 SUCCESS, exact-main smoke edge377(gồmNo8 217)/history134/Chrome28/unit113/build67 PASS. [Chi tiết gate/CI](<t4-b02-device-list.md>) Review cũ COMMENTED ở `a69dfad`, không tự nhận APPROVED.
- Phạm vi No11 read-only, một ảnh đại diện mỗi phase; không CSV/nhiều ảnh/popup/dashboard NC. No8 cùng issue có [checklist riêng](<t4-b02-device-list.md>), phải hoàn tất cả hai mới đóng #36.

## 2. Contract và thực hiện

- [Controller](<../../final-api/app/controller/history.php>) chỉ GET Admin; list allowlist device_q,borrower_q,overdue,page,per_page; detail chỉ id; trộn mode/array/saiUTF8/quá100/ID lỗi422, missing404, guest/User403, method ngoài GET405. Không CSRF cho GET, không UPDATE lịch sử.
- [Model](<../../final-api/app/model/history.php>) JOIN transaction/device/user/classroom một hàng, bind đủ value/type, count chung điều kiện; mỗi phase chọn ảnh đầu sort_order/id bằng subquery không nhân bản. Projection không password/token/path máy.
- overdue thiếu/**rỗng/0 = không lọc**, chỉ1 → `returned_date IS NULL AND end_transaction_plan<NOW()` UTC+7. Checkbox dùng chuỗi `'1'`/`''` đúng state; bỏ tick trở về all, không biến thành lọc ngược.
- [View](<../../final-frontend/src/views/HistoryListView.vue>) hiển thị người/email/phòng, kế hoạch/thời điểm trả, hai ảnh **`web/borrow/`**; chưa trả ghi **Đang mượn**, ảnh trả **—**. Basename an toàn, ảnh404 fallback, mobile có nhãn thực.
- [State](<../../final-frontend/src/composables/historyState.js>) revision/latest wins, disposed/identity/session403 không tái hiện protected rows. Tải lại phiên qua App chung, chỉ GET lại, không ghi/retry writer. Applied search/size phục hồi F5 từ preferences theo identity, không storage rows/token/account/File; GET vượt cuối sửa một lần.

## 3. Expected / Actual — 23/12/2026

| Ca | Expected | Actual |
|---|---|---|
| Seed/list/detail |21 lượt, DESC ID,10 mặc định,20/trang, page2 còn1, detail shape | PASS — [history suite](<../../tests/history_check.php>) **134 assertions** |
| Filters | device mã/tên, borrower tên/email, kết hợp AND, Unicode/literal LIKE | PASS — history + [edge suite](<../../tests/b02_edge_check.php>), mỗi row đúng lọc |
| Overdue |1 chỉ open/end<NOW,0/rỗng/thiếu all | PASS — direct HTTP và Chrome all→overdue→all |
| Phases/null | phase1/2 đại diện, NULL return_date/image đúng | PASS — seed và C03 borrow/return thật→History đọc dữ liệu commit; không coi fixture UI là DB proof |
| Count | thêm ảnh phase khác không nhân total21 | PASS — fixture nhiều ảnh, finally dọn |
| Errors/quyền |403/404/405/422, không leak nhạy cảm, không ghi lịch sử | PASS — malformed UTF8/type/mode/array/key/perpage |
| Browser |ảnh hai phase tải file thật, UTC+7 text, fallback/null, mobile | PASS — bộ Chrome **28 checks** dùng chung No8+No11; network injections được ghi riêng |
| Async/F5 |applied không draft, stale không thắng, quyền mất clear, unmount clear | PASS — [unit mới](<../../final-frontend/tests/device-history-state.test.js>), bộ tổng113 |
| Regression | No4/T2/No7/No16, production build và lint | PASS — [checkpoint No8](<t4-b02-device-list.md>) |

Runtime thực **PHP8.6.0 / Node26.14.0 / Vue3.5.47 / MariaDB10.4.32 / Chrome**, API/DB/session/tệp biệt lập. Cách dựng sandbox, hash/HTTP identity proof, lệnh PHP/browser, cleanup/giới hạn tại [No8 mục3](<t4-b02-device-list.md#3-môi-trường-và-tái-lập-an-toàn>). Không sửa DB phát triển/schema/seed/CI/lockfile/runtime hệ thống.

## 4. Checklist No11 và bàn giao

- [x] GET list/detail read-only, filter AND/overdue đúng, DESC/10/20/count/STT và projection.
- [x] Ảnh phase1/2 đúng thư mục, null/fallback/ngày trả UTC+7/người/phòng, không dashboard giả.
- [x] Header/menu/guard/key identity, loading/error/retry/mobile; preferences đã áp không dữ liệu bảo vệ.
- [x] HTTP/DB/browser thật, stale/injection ghi rõ, hồi quy/lint/build đúng runtime, dữ liệu thử finally dọn.
- [x] C03 dùng schema/phase commit sẵn; B03 giữ cùng model/controller, ALL01 kiểm lại full create/edit→borrow→return→history khi B03 có endpoint.
- [x] CI HEAD cuối + PR50 merged main7c0e67f + smoke exact-main + #36 Closed đã xác minh; Completed. #37 Ready/gỡ blocked vì đủ4 gate, không chỉ test local; #41 còn tiên quyết khác nên giữ blocked.
