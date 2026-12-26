# T4-B02 — No11: Lịch sử mượn

## Snapshot hiện hành ALL01 — 26/12/2026 (UTC+7)

#36 Closed / PR50 merged; Completed cá nhân giữ theo nguồn23/12. History và B03 endpoints thật đã có, không chờ implementation; #37 đã merged/Closed nhưng gate smoke/AC cuối còn đối chiếu. **#41 In Progress, đã gỡ blocked theo bằng chứng dependency26/12**, branch `test/t4-integration` chưa PR. Không tick acceptance review/merge/Closed/nghiệm thu ALL01; T5/profile/dashboard và NC chưa done. Review đúng nguồn **COMMENTED hoặc issue comment**, không giả APPROVED. [Ma trận AC đầy đủ và kết quả mới ALL01](<../../PROGRESS.md>) là nguồn trạng thái tổng.

> **Lưu trữ lịch sử B02/No11:** toàn bộ các mục đánh số bên dưới là snapshot triển khai/test/gate tại ngày và SHA được ghi (20–26/12 trước ALL01). Các câu chưa merge/Open/In Progress/Ready/disabled/B endpoint chưa có chỉ đúng khi ghi, không hiện hành; giữ nguyên số test và loại fixture/mock/real, không biến thành rerun mới. Phần “ALL01 bổ sung” cuối tài liệu tách riêng kết quả mới.

## 1. Lịch sử định danh và trạng thái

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


## ALL01 bổ sung — kết quả mới, không cộng số lịch sử

- Runtime đo **PHP8.6.0 / Node26.14.0 / Vue3.5.47 / MariaDB10.4.32**; npm ci exact PASS. DB/API/session/tệp riêng loopback43361, DB3306 không đụng. Frontend144 là baseline trước fixes; **153/153 PASS sau Register FE guards, production build79modules PASS**;152 là intermediate, không cộng số.
- **Auth46/login54/upload48/schema142 PASS mới**. Schema trên DB fresh `final_course` cùng isolated43361, không nới guard/import đè DB cũ. **Mail71/A02backend101/A03backend90 PASS mới**, accounts+nav30 PASS. A03 actual HTTP/CGI413+exact-expiry SUT SQL clock+commit thật rồi throw giữ avatar; A concurrency là2PDO locks, không parallel HTTP, không browser A E2E/live Gmail mới.
- **Classroom update230/fault42/browser36 PASS mới**, actual PHP/DB/CGI413/COMMIT rồi throw; **No2 52/No3 414/B02edge378(gồm device218)/History135 PASS mới**. Không cộng count con hoặc số cũ.
- **Loan outcome23 PASS mới**: PDO injected + file owned thật, thay số9 baseline chứ không cộng. **Device outcome6 PASS mới**: PDO fault, không DB. COMMITattempt là boundary irreversible; rollback throw/false/noactive giữ ảnh và500, confirmed rollback hoặc deadlock1213 auto rollback xác định mới cleanup/conflict. Không real network disconnect/crash.
- **B03first2792 PASS** HTTP/PDO/CGI413 + real borrow/DELETE hai thứ tự; API copy lúc đó chưa gồm toàn fixes A/Classroom đang song song nên **chưa final toàn patch**. **B03 browser49 PASS mới**, gồm Unicode100emoji/101reject/NFC; fault/delay injection không là outage DB thật.
- Suite No16/B03 final cùng browser/regression khác **đang chạy/chưa xác nhận tại ALL01** tới khi điều phối gửi final; không kế thừa644/1248/427/2591/113 hoặc browser cũ thành lần mới. [Ma trận PROGRESS](<../../PROGRESS.md>) là nguồn cập nhật tổng.
- Receipt Gmail21–23/12 chỉ là artifact lịch sử. Chưa có credentials/recipient được ủy quyền cho live mới; không gọi loopback SMTP là inbox. Oracle MySQL/máy A-B mới/real disconnect chưa chứng minh.
- #37 smoke exact-main/AC cuối cần đối chiếu; #41 vẫn blocked, chưa PR/review/merge/Closed/nghiệm thu ALL01. Không commit trong đợt docs này, không suy T5/NC done.

**ALL01 kết quả cuối đã xác nhận thêm:** PHP8.6 lint **61 files PASS** (app+tests+database), frontend **153/153 PASS**, production **build79modules PASS**, **No7 HTTP644/browser34 PASS mới**, C03 **427 HTTP/assertions +28 browser PASS mới**. No16/B03fullfinal/Historybrowser/#37exact-main smoke vẫn **đang chạy/chưa xác nhận tại ALL01**, không nhận kết quả lịch sử thay mới; [sổ tổng](<../../PROGRESS.md>). #41 chưa PR/review/merge/Closed, không tick nghiệm thu.

ALL01 browser mới26/12: No8/No11 **28 PASS**, gồm real filter/ảnh hai phase/overdue/null/mobile/F5/delete/cancel và các fault mocks được ghi riêng; fixture được dọn.
