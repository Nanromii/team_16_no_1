# Bổ sung chốt T4 — toàn bộ BB đến T4 và mọi docs liên quan

> **Hiện trạng T5 — cập nhật CSV 02/01/2027 UTC+7:** [T5-B02 #63 / PR79](<t5-b02-device-multi-image-edit.md>) **đã triển khai và merge main `bd66fb1`**, không còn chờ merge; kết quả/giới hạn trước merge tại checkpoint B02, chưa xác minh smoke exact-main mới trong lượt docs này, không tự suy Completed/#63 Closed. [T5-C01 #60](<t5-c01-admin-overview.md>) Completed (PR70/main `1297af4`, #60 Closed). [T5-B01 #62](<t5-b01-device-multi-image-create.md>) đã merge PR73/main `db79eeb`, #62 Closed. [T5-C02 #65 / PR71](<t5-c02-borrow-popup-multi-image.md>) **Completed**: PR71 merged main `8680a90`, #65 Closed; review A COMMENTED đã xử lý, CI HEAD/main SUCCESS và smoke exact-main25unit+59outcome PASS. C04 đã merge kỹ thuật PR72/main `0005cb6`, nhưng live inbox/triển khai chưa nghiệm thu; #67 đã Closed thủ công (không đồng nghĩa Completed); không bật lịch/gửi thật. [T5-C03 #66](<t5-c03-return-popup-multi-image.md>) **Completed**: PR76 merged main `703efc4`, #66 Closed; A review COMMENTED đã xử lý. CI exact HEAD794c21f/main703efc4 SUCCESS2/2; smoke mới exact-main **29loan unit+70outcome+36return-popup PASS** (không lấy full regression trước merge làm smoke mới). No15/profile [#59 OPEN](https://github.com/Nanromii/team_16_no_1/issues/59) **In Progress**, đã triển khai trên [PR77 OPEN](https://github.com/Nanromii/team_16_no_1/pull/77), chưa có trên main. B đã nhận xét qua PR comment (không có GitHub review/APPROVED): không có blocker chức năng; yêu cầu dọn trailing whitespace và xác nhận runtime CI, không phải APPROVED. Còn chờ CI HEAD cuối, merge, CI/smoke main và #59 Closed; bằng chứng audit mới xem [checkpoint No15](<t5-a01-user-profile.md>). CSV **T5-B03 #64 đã triển khai trên [PR80 OPEN](https://github.com/Nanromii/team_16_no_1/pull/80), In Progress, chưa merge/Completed**; [audit và checklist](<t5-b03-history-csv.md>). NC khác giữ trạng thái riêng. Kết quả T2/T4 bên dưới là lịch sử, không phải rerun T5.

> **Lưu ý B01 ngày30/12/2026:** đây vẫn là hồ sơ lịch sử T4. NC No9 đã triển khai/test riêng trên [PR73/T5-B01](<t5-b01-device-multi-image-create.md>), PR73 đã merge main `db79eeb` / #62 Closed; không đổi checkbox/số test T4 hay suy hoàn tất toàn T5 từ B01.

> **Hiện hành 30/12/2026 UTC+7:** [T5-C01 #60](<t5-c01-admin-overview.md>) Completed/main1297af4, #60 Closed. [T5-C04 #67](<t5-c04-overdue-reminder.md>) **đã merge kỹ thuật, In Progress nghiệm thu**: [PR #72](https://github.com/Nanromii/team_16_no_1/pull/72) merged main`0005cb6`; A review COMMENTED, CI HEAD/main SUCCESS2/2, smoke exact-main **65 reminder +15 CLI/HTTP PASS**. **Live inbox chưa nghiệm thu; #67 Closed thủ công, live acceptance chưa đủ/chưa Completed; không bật lịch/gửi thật.** [Runbook](<../overdue-reminder.md>). Các snapshot T2/T4/T5/B01, số test và checkbox lịch sử bên dưới giữ đúng thời điểm; không phải rerun hoặc trạng thái C04 hiện tại.

## 1. Phạm vi được chủ repo xác nhận

[Issue #57](https://github.com/Nanromii/team_16_no_1/issues/57) và [PR #58](https://github.com/Nanromii/team_16_no_1/pull/58) là **bổ sung rà soát/hoàn thiện T4 và đồng bộ mọi docs/checklist liên quan**, không phải T5-ALL hoặc hoàn thiện sớm toàn đồ án. Giữ tên nhánh đã public `feat/project-completion-audit` để không viết lại lịch sử; commit sửa tiếp, không force-push.

Đợt trước trợ lý đã hiểu sai và triển khai No15/profile/password, Tổng quan Admin, tests và báo cáo cuối T5. **Toàn bộ phần làm dư đã gỡ khỏi kết quả PR58**; code ứng dụng và tests không còn T5; ngoài main T4 `02ba1db` chỉ có fix/regression No13 Unicode nêu dưới. Những comment/commit cũ nói27/27 BB toàn dự án hoặc T5 đã triển khai là lịch sử bị thay thế, không phải trạng thái hiện hành.

- **T4:** phần BB đến mốc này đã có trên main qua PR56; không trì hoãn nghiệp vụ khó sang T5.
- **T5:** No15/hồ sơ/đổi mật khẩu và Tổng quan Admin **chưa triển khai**, giữ placeholder không gọi API/không KPI giả. Các checkbox T5 và NC để trống.
- Không thay yêu cầu gốc, phân công, schema/seed/starter/CI/protection/lockfile hoặc giảm test để đổi trạng thái.

## 2. Trạng thái GitHub T4 và nguồn

[PR #56](https://github.com/Nanromii/team_16_no_1/pull/56) merged ngày26/12/2026 lúc18:40:57 UTC+7, main **`02ba1db45db3a9a06355474058f2d1a0c0cb19a2`**; #41 Closed. Required CI HEAD6f03b6f và [main run51942550228](https://github.com/Nanromii/team_16_no_1/actions/runs/51942550228) SUCCESS. Chín issue cá nhân #32–40 và PR43/44/45/46/47/49/50/53/55 đã Closed/merged.

Review cá nhân theo đúng nguồn **COMMENTED hoặc issue comment** và phản hồi được xử lý; PR56 không có review mới (`reviews=[]`). Không biến lời đồng ý thành GitHub APPROVED hoặc tự xác nhận có buổi demo nhóm mới. Phân biệt hoàn thành kỹ thuật/test/merge T4 với review PR58 docs bổ sung và nghiệm thu/nộp cuối T5 chưa diễn ra.

## 3. Đối chiếu toàn bộ phần bắt buộc T4 cộng dồn

| Phần | Bằng chứng code/test đã có | Chốt |
|---|---|---|
| T2 cộng dồn: auth/login/Header, phòng No2/3, loại No5/6, SQL/upload/client | [T2](<t2-integration.md>), [audit](<t2-readiness-audit.md>); giữ xác nhận chủ repo20/12 và các lượt hồi quy riêng | Đã main/nghiệm thu T2; không mở lại hoặc gọi lịch sử là mới |
| A: mail/forgot/users/reset | [A01](<t4-a01-shared-mail.md>), [A02](<t4-a02-user-management-reset.md>); mail71/backend101/Accounts13, inbox reset lịch sử có ảnh | Main PR45/49/56, #32/#33 Closed |
| A: register/activate No13/14 | [A03](<t4-a03-register-activate.md>); backend90/CGI413/expiry/rollback/refcheck, Accounts13 browser | Main PR53/56, #34 Closed |
| B: No4 sửa phòng | [No4](<t4-b01-classroom-edit.md>); HTTP230/fault42/browser36, room lock/current avatar/history | Main PR46/56, #35 Closed |
| B: No8/9/10 thiết bị, No11 History | [Thiết bị](<t4-b03-device-create-edit.md>), [History](<t4-b02-history.md>); B02edge378, History135/browser28, B03final2789 cóCGI413/browser49 | Main PR50/55/56, #36/#37 Closed |
| C: No7 loại | [No7](<t4-c01-device-type-edit.md>); HTTP644/browser34, current locks/child/max_hours | Main PR43/56, #38 Closed |
| C: No16 tìm User; No17/18 mượn/trả | [No16](<t4-c02-user-device-search.md>), [C03](<t4-c03-borrow-return.md>);1248/427HTTP,39/28browser; hai User/hai workers, own-open/maxhours/photos/history | Main PR44/47/56, #39/#40 Closed |
| Liên thông/ca khó/outcome | [Ma trận50 nhóm AC](<../../PROGRESS.md>); real type/create/transfer/borrow/edit/delete races, create→borrow→history→return→history; Loan outcome23/Device6 injection | Đã test và main PR56; không gọi injection là physical disconnect |

Số trong bảng là các lượt ALL01 trước merge26/12, giữ ngày/source/phạm vi. Không cộng intermediate hoặc assertion thành số AC/tỷ lệ. No15 và dashboard không nằm trong ma trận T4; hợp đồng T5 chỉ là kế hoạch.

## 4. Smoke exact-main và hồi quy sau khi thu gọn

**Lượt postmerge đã thực chạy trước khi sửa phạm vi:** git archive main02ba1db, API copy có source hash toàn PHP khớp trừ private db.php, Vue archive cài đúng Node26.14. **2641 HTTP/PDO +49 browser PASS** riêng trên exact-main; optional413 không bật ở lượt này. Không dùng code branch có T5 hoặc main cũ1f70f5e thay bằng chứng sau PR56.

**Lượt sau khi gỡ T5:** trước fix No13 bên dưới, application/tests có diff rỗng so với main02ba1db. PHP8.6.0/Node26.14.0/Vue3.5.47/MariaDB10.4.32, DB/API/files/session/log biệt lập43361, không đụng DB3306. [Suite B03](<../../tests/device_create_edit_check.php>) source-hashed chạy lại **2649 HTTP/PDO PASS**, gồm actual endpoint concurrency và luồng mượn/trả/history. Optional413 không bật lượt này; không biến bằng chứng CGI413 ALL01 thành rerun mới.

Hồi quy **sau khi thu gọn** đã chạy, không dùng test No15/dashboard đã xóa làm bằng chứng T4:

| Kiểm tra | Kết quả |
|---|---|
| PHP8.6 lint app/tests/database | **62 files PASS** |
| Frontend unit / Vite production build | **153/153 PASS /79 modules PASS** |
| Auth / login / mail / upload | **46 /54 /71 /48 PASS** |
| Classroom write / Loan outcome / Device outcome | **42 /23 /6 PASS**, injection có nhãn, không physical disconnect |
| Header/Home browser | **39 PASS**, gồm xác minh No15 vẫn placeholder **không form** |
| No9/No10 browser | **49 PASS** real API/DB; failure/delay injections ghi riêng |
| Full B03 HTTP/PDO/concurrency | **2647 PASS** source cuối có fixNo13, chạy tuần tự; lượt2649 trước fix giữ riêng. Optional413 không bật |
| Docs local links/heading fragments | **38 Markdown,888 local targets,21 heading fragments,0 lỗi** ở lượt chốt |
| Diff application/tests so với merged T4 main02ba1db | Chỉ model đăng ký No13 và2 assertion Unicode trong suite A03; không code/tests T5 |

Lượt auth đầu thiếu biến DSN đã dừng lỗi harness; đặt rõ DB test43361 rồi chạy lại46/54 PASS, không đổi code/test để né lỗi. Một lượt final integration chạy trùng account writer đã fail snapshot cleanup; không nhận PASS. Sau khi account suite xong, chạy lại tuần tự cùng assertion/timeout đạt **2647 PASS**, source hash khớp cả model đăng ký mới. Không import đè DB3306 hoặc ghi secret/config/runtime artifact vào Git.

## 5. Docs và checklist đã sửa

- Rà toàn bộ37 Markdown cũ: README/PROGRESS/DB/setup/API/auth/client/shell/mail/upload/handoff và các checkpoint T2/T4. Requirements gốc và fixture guide đã đúng giữ nguyên; không rewrite đề khác hoặc worktree cũ.
- Cập nhật không chỉ banner: owner/status tables, T4 gates, pending final-suite paragraphs, contract implementation state, chỉ dẫn mail/transaction lỗi thời và checkbox cá nhân còn sót.
- Tích các mục BB/KT **T4** có code/test/main/Closed; tách CH/RV/KT gộp T4/T5 để không giữ việc T4 đã xong vẫn trống. **T5/No15/dashboard/NC giữ chưa bắt đầu.** Không tự nhận báo cáo/nộp cuối đã hoàn thành.
- Snapshot lịch sử giữ ngày/SHA và loại mock/fixture/real; chốt hiện hành ở đầu hoặc phần kết tương ứng. Không lấy review/CI cũ thay PR58 HEAD mới.
- Sửa tên/nội dung #57 và title/body PR58 về T4; các comment sai phạm vi cũ có đính chính rõ, không xóa lịch sử.

## 6. Giới hạn và gate PR bổ sung

Không SMTP/Gmail live mới26/12; receipt21–23/12 là lịch sử đã đối chiếu, mail loopback không thay inbox. Không Oracle MySQL/physical COMMIT disconnect/OS crash; SQL+SMTP+filesystem không nguyên tử qua crash. Unknown outcome giữ file/đọc lại/đối soát, không hứa rollback hoặc tự replay.

- [x] Gỡ phần T5 làm dư, khôi phục ứng dụng/tests T4 và checklist T5 chưa triển khai.
- [x] Đối chiếu T4 đã main, kết quả cuối và postmerge smoke; sửa docs/checklist T4 bị bỏ sót.
- [ ] PR58 bổ sung docs/sửa phạm vi: CI HEAD cuối, reviewer A, merge theo quy trình; không tự merge/close. Kết quả commit/push/CI ghi bằng comment sau khi xảy ra, không giả trước.

T5/nghiệm thu/nộp cuối giữ kế hoạch riêng và **chưa bắt đầu**, không phải blocker để bỏ trống các ô T4 đã làm.

### Sửa lỗi BB T4 No13 — mật khẩu Unicode

Sau khi gỡ T5, đối chiếu lại No13 cho phép8–32 ký tự có chữ/số.32 ký tự Unicode có thể vượt72byte khiến bcryptPHP8.6 lỗi khi `create` dù validate đã nhận. Sửa **chỉ RegistrationModel T4** dùng `PASSWORD_ARGON2ID` cho tài khoản đăng ký mới, kiểm runtime hỗ trợ; `password_verify` vẫn đọc bcrypt cũ. Không thay Admin/reset/T5, không helper password mới, không schema. Bổ sung2 assertion trong suite A03: create thực32Unicode>72byte và verify nguyên mật khẩu; khác phần cuối sau72byte phải bị từ chối. **A03 mới92/92 PASS**, gồm HTTP/CGI và2PDO của suite; **A02 hồi quy101 PASS** với reset/Admin không đổi. Mail callback injection, không inbox live.
