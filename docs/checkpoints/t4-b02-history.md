# T4-B02 — No11: Lịch sử mượn

> **Hồ sơ lịch sử theo ngày/SHA bên dưới.** Nghiệm thu BB cộng dồn và trạng thái T5 mới xem [T5-ALL01](<t5-final-acceptance.md>), [PROGRESS](<../../PROGRESS.md>). No15/overview/CSV đã main; không suy test mới từ số liệu lịch sử, không rewrite checkbox/ảnh cũ. Nghiệm thu sau toàn NC theo [#81](https://github.com/Nanromii/team_16_no_1/issues/81).

> **C04 — cập nhật trạng thái02/01/2027:** PR72/main0005cb6 đã có code/CI/smoke65+15 ngày30/12; #67 Closed thủ công nhưng **live inbox chưa nghiệm thu**, không Completed hoặc bật lịch/gửi thật. [Nguồn](<t5-c04-overdue-reminder.md>); không đổi kết quả lịch sử dưới đây.

## Snapshot hiện hành ALL01 — 26/12/2026 (UTC+7)

**Hiện hành T4 — 26/12/2026:** [PR #56](https://github.com/Nanromii/team_16_no_1/pull/56) đã merge main **`02ba1db`**, #41 **Closed**; CI HEAD6f03b6f và main/run51942550228 SUCCESS. Đã kiểm riêng exact-main02ba1db: **2641 HTTP/PDO +49 browser PASS**. Không còn blocked/chờ PR/merge T4. PR56 không có review mới (`reviews=[]`), không ghi giả A APPROVED. **Tại snapshot T4 này, T5 chưa triển khai**; tổng quan mới ở PR #70 được ghi riêng đầu tài liệu, No15/NC khác chưa làm; trạng thái T5 sau snapshot xem PROGRESS ở đầu tài liệu (C02 đã Completed qua PR71/main `8680a90`/#65 Closed). No8/No11 và No9/No10 có đầy đủ luồng thật; hồ sơ cũ phía dưới giữ nhãn lịch sử.

> **Lưu trữ lịch sử B02/No11:** toàn bộ các mục đánh số bên dưới là snapshot triển khai/test/gate tại ngày và SHA được ghi (20–26/12 trước ALL01). Các câu chưa merge/Open/In Progress/Ready/disabled/B endpoint chưa có chỉ đúng khi ghi, không hiện hành; giữ nguyên số test và loại fixture/mock/real, không biến thành rerun mới. Phần “ALL01 bổ sung” cuối tài liệu tách riêng kết quả mới.

## Bàn giao History cho Tổng quan — T5-C01 / PR70

API No11 giữ nguyên: `overdue=1` chỉ lượt chưa trả/end<NOW(), không endpoint mới. Hash exact `#/history?overdue=1` từ thẻ quá hạn áp preset và xóa từ khóa device/borrower lưu cũ để không thu hẹp count; F5/Back/Forward giữ URL. Bỏ lọc+tìm dùng `#/history?overdue=0` với replaceState; route `#/history` không query vẫn dùng preferences cũ. Key History theo identity+hash, không lưu protected rows. Cards/list là snapshot `generated_at`; dữ liệu/thời gian có thể đổi trước GET History tiếp theo, không hứa count luôn bằng nhau qua hai request. [Contract/shell](<../home-shell-integration.md#3-điểm-gắn-cho-tổng-quan-quản-trị-c--giai-đoạn-t5>) / [test và review T5-C01](<t5-c01-admin-overview.md>); không đổi số test lịch sử23–26/12 dưới đây.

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
- Chốt ALL01: No16HTTP1248/browser39, B03final2789CGI413/browser49, Historybrowser28 PASS; PR56 đã main02ba1db/#41 Closed. Không cộng số intermediate.
- Receipt Gmail21–23/12 chỉ là artifact lịch sử. Chưa có credentials/recipient được ủy quyền cho live mới; không gọi loopback SMTP là inbox. Oracle MySQL/máy A-B mới/real disconnect chưa chứng minh.
- **Chốt sau ALL01:** #37 có smoke exact-main và final2789/browser49; PR56 đã merged main02ba1db, #41 Closed và postmerge2641HTTP/49browser PASS. Không còn blocker/chờ PR cũ. Tại snapshot26/12 chưa có T5; tổng quan mới theo [T5-C01/PR70](<t5-c01-admin-overview.md>), No15/NC khác chưa làm; trạng thái T5 sau snapshot xem PROGRESS ở đầu tài liệu (C02 đã Completed qua PR71/main `8680a90`/#65 Closed).

**Chốt kết quả ALL01 trước merge:** PHP62 lint, frontend153/153, build79 modules; A02101/A0390/mail71, No4230/fault42/browser36, No7644/browser34, No161248/browser39, C03427/browser28, B03final2789 có CGI413/browser49, History135/browser28 và Accounts13 đều PASS. Không cộng các lượt/intermediate; không gọi inbox21–23/12 là mail live mới26/12. Postmerge main02ba1db2641 HTTP/49 browser có nguồn riêng.

ALL01 browser mới26/12: No8/No11 **28 PASS**, gồm real filter/ảnh hai phase/overdue/null/mobile/F5/delete/cancel và các fault mocks được ghi riêng; fixture được dọn.

## T5-C02 — phối hợp ảnh phase1

**C02 Completed**, PR71/main `8680a90`/#65 Closed ([CI/smoke](<t5-c02-borrow-popup-multi-image.md#10-chốt-sau-merge--30122026>)). C02 thêm images[]1–5file vào borrow.php, response principal thêm borrow_images; [contract](<../api-contract.md#14-t5-c02-65--popup-mượn-và-nhiều-ảnh>) giữ borrow_image ảnh đầu. **History B không đổi API/model**: subquery phase1 sort_order,id LIMIT1; count/items không nhân5. C02 HTTP kiểm actual5ảnh và1dòng/count, hồi quy History riêng; [kết quả mới](<t5-c02-borrow-popup-multi-image.md>). CSV #64 chưa triển khai/test, B cần giữ1transaction/row khi làm; không đánh dấu CSV done vì C02. Không tự nhận B đã review.

## Liên thông C04

[Batch reminder](<t5-c04-overdue-reminder.md>) chỉ tăng reminded_at cho IDs đã email, giữ returned_date/business updated, không thêm ảnh/row nên không đổi History projection/total. Suite C04 snapshot toàn transaction ngoại trừ marker xác minh invariant; không gọi đó là rerun135/28History hoặc UI mới.

## Liên thông C03 — nhiều ảnh trả30/12/2026

[C03](<t5-c03-return-popup-multi-image.md>) ghi1–5ảnh phase2 đã merge PR76/main703efc4, không sửa History model/API. Phase1/phase2 đều chọn ảnh đầu sort_order,id;10ảnh vẫn1transaction/row/count. HTTP556 và real popup roundtrip36 kiểm returned_date/alias/counters trước/sau trả; History135 rerun riêng PASS. **CSV #64 chưa triển khai/test**, B cần tránh JOIN nhiều ảnh nhân dòng khi làm; không nhận B đã review C03. A đã review COMMENTED đồng ý merge; góp ý đã xử lý, PR76 merged/main703efc4/CI HEAD+main SUCCESS/smoke29unit+70outcome+36return-popup/#66Closed; C03 Completed.


## T5-B03 — bổ sung CSV02/01/2027, không thay kết quả T4

Các câu CSV chưa làm trong snapshot C02/C03 ở trên đúng tại30/12. Hiện CSV đã triển khai trên [PR80 OPEN](https://github.com/Nanromii/team_16_no_1/pull/80)/#64 In Progress. Dùng cùng filters()/SQL/sort, **draft export theo No11**, list vẫn applied; count phase đúng và1transaction/row. [Matrix/test mới/checklist](<t5-b03-history-csv.md>) tách khỏi135/28 lịch sử; không suy merge/Completed từ test hoặc thay nghiệm thu No11 BB đã xong.
