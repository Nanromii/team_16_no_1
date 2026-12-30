# Bàn giao nhóm và điểm tích hợp A/B/C

> **Hiện trạng T5 — 30/12/2026 UTC+7:** [T5-C01 #60](<checkpoints/t5-c01-admin-overview.md>) Completed (PR70/main `1297af4`, #60 Closed). [T5-B01 #62](<checkpoints/t5-b01-device-multi-image-create.md>) đã merge PR73/main `db79eeb`, #62 Closed. [T5-C02 #65 / PR71](<checkpoints/t5-c02-borrow-popup-multi-image.md>) **Completed**: PR71 merged main `8680a90`, #65 Closed; review A COMMENTED đã xử lý, CI HEAD/main SUCCESS và smoke exact-main25unit+59outcome PASS. C04 đã merge kỹ thuật PR72/main `0005cb6`, nhưng live inbox/triển khai và #67 còn mở; không bật lịch/gửi thật. No15/profile, popup trả C03, CSV và NC khác chưa triển khai. Kết quả T2/T4 bên dưới là lịch sử, không phải rerun T5.

> **Bàn giao B01 — 30/12/2026:** [#62/PR73](https://github.com/Nanromii/team_16_no_1/pull/73) đã có runtime pin + HTTP337/writer2774/outcome17/browser66 PASS; [matrix/checklist](<checkpoints/t5-b01-device-multi-image-create.md>). B02/C02 dùng shape/order ở cuối guide, chưa tự mở gate trước merge/Closed. Mọi câu toàn bộ NC chưa làm trong snapshot28/12 bên dưới không còn áp dụng cho B01 trên PR.
>
> **Baseline chốt T4 (lịch sử, không gồm T5-C01):** PR56 đã merged main02ba1db / #41 Closed, CI HEAD/main SUCCESS và smoke exact-main2641 HTTP/49 browser PASS. [Đối chiếu T4 và docs](<checkpoints/project-completion.md>). Tại snapshot26/12, T5 chưa triển khai; tổng quan mới theo T5-C01 ở đầu tài liệu, No15/NC khác chưa làm; trạng thái T5 sau snapshot xem PROGRESS ở đầu tài liệu (C02 đã Completed qua PR71/main `8680a90`/#65 Closed).

> **Hiện hành 30/12/2026 UTC+7:** [T5-C01 #60](<checkpoints/t5-c01-admin-overview.md>) Completed/main1297af4, #60 Closed. [T5-C04 #67](<checkpoints/t5-c04-overdue-reminder.md>) **đã merge kỹ thuật, In Progress nghiệm thu**: [PR #72](https://github.com/Nanromii/team_16_no_1/pull/72) merged main`0005cb6`; A review COMMENTED, CI HEAD/main SUCCESS2/2, smoke exact-main **65 reminder +15 CLI/HTTP PASS**. **Live inbox chưa nghiệm thu; #67 OPEN, chưa Completed; không bật lịch/gửi thật.** [Runbook](<overdue-reminder.md>). Các snapshot T2/T4/T5/B01, số test và checkbox lịch sử bên dưới giữ đúng thời điểm; không phải rerun hoặc trạng thái C04 hiện tại.

## 1. Snapshot hiện hành — T4-ALL01, 26/12/2026 (UTC+7)

Main hiện hành T4 **02ba1db** có toàn bộ phần BB đến T4 và fixes integration qua PR56. Chín issue cá nhân #32–40 và ALL01#41 đều Closed, các PR nghiệp vụ đã merge. #37 có smoke riêng exact-main1f70f5e2483HTTP/44browser lịch sử và sau PR56 có2641HTTP/49browser. Không còn blocker cũ/chờ PR. Không có review mới trên PR56, không ghi giả approval. PR58/#57 chỉ bổ sung rà soát/chốt docs và checklist T4; không T5-ALL.

Nguồn checklist/gate và ma trận **yêu cầu → spec/issues → wiring → lệnh/kết quả → trạng thái → thiếu**: [PROGRESS phần T4](<../PROGRESS.md>). Review thực tế giữ đúng **COMMENTED hoặc issue comment**, không giả APPROVED. Tại snapshot T4 này chưa có T5. Trạng thái sau snapshot: C01 đã merge/Completed; B01 đã merge PR73/#62 Closed; C02 theo banner hiện trạng, No15 và NC khác chưa làm.

| Mảng trên main | Bàn giao | Hồ sơ |
|---|---|---|
| A / T2 | Session, CSRF, login/logout, Header/menu/Home/guard | [Auth](<auth-integration.md>), [shell](<home-shell-integration.md>), [T2](<checkpoints/t2-integration.md>) |
| A / #32–34 | SMTP mail, quên/reset và user Admin; đăng ký/kích hoạt | [Mail](<mail-integration.md>), [A01](<checkpoints/t4-a01-shared-mail.md>), [A02](<checkpoints/t4-a02-user-management-reset.md>), [A03](<checkpoints/t4-a03-register-activate.md>) |
| B / T2 + #35 | Phòng list/create/edit/delete, một avatar, ba bước | [No2](<checkpoints/t2-b02-classroom-search.md>), [No3](<checkpoints/t2-b03-classroom-create.md>), [No4](<checkpoints/t4-b01-classroom-edit.md>) |
| B / #36–37 | Devices GET/DELETE/suggest/create/edit và History thật | [No8](<checkpoints/t4-b02-device-list.md>), [No11](<checkpoints/t4-b02-history.md>), [No9/10](<checkpoints/t4-b03-device-create-edit.md>) |
| C / T2 + #38 | API client, loại list/options/create/edit/delete | [Client](<api-client.md>), [No7](<checkpoints/t4-c01-device-type-edit.md>) |
| C / #39–40 | User devices/privacy và routes/options/borrow/return thật | [No16](<checkpoints/t4-c02-user-device-search.md>), [No17/18](<checkpoints/t4-c03-borrow-return.md>) |

T2 đã nghiệm thu ngày20/12, 9/9 issue cá nhân + #13/PR31, chủ repo thực hiện64 bước demo và xác nhận A/B/C. Đây là **lịch sử T2**, không tỷ lệ hoàn thành T4/T5. Các checkpoint giữ test tại đúng ngày/SHA; không chuyển số lịch sử thành test mới ALL01.

## 2. Môi trường, cài đặt và bằng chứng mới

1. Giữ PHP **8.6.0**, Node **26.14.0**, Vue **3.5.47** theo lockfile; [setup](<development-setup.md>). Không hạ version/engine-strict/lockfile để né runtime, không đổi XAMPP/runtime toàn máy.
2. Tạo DB local **mới/rỗng**, schema → seed → verify và [fixtures](<../database/fixtures/README.md>); [DB guide](<../database/README.md>). Không import đè DB cần giữ. Tài khoản seed `.invalid` chỉ local, không gửi email thật tới seed.
3. Vue/PHP cùng host127.0.0.1, frontend5173/backend8000 mặc định; login thật bằng form, không tạo bypass auth/fixture cookie trong ứng dụng. Config API copy/SMTP/cookie/log/test session phải ngoài Git.
4. Upload trần8M/post12M không thay giới hạn nghiệp vụ2/5MiB. Built-in có thể trả HTML413 trước PHP; JSON413 phải xác nhận trên SAPI/CGI thực, không chỉ status. Không restart server người khác.
5. Các suite snapshot và browser writer phải chạy tuần tự trên DB tương ứng. Harness B02/B03 xác minh DSN/config/source hash/HTTP marker trước ghi; real races phải có hai workers/kết nối và barrier quan sát khóa, không gọi request tuần tự là concurrency.

**Kết quả ALL01 đã chốt:** unit153/build79, PHP62 lint; auth46/login54/upload48/schema142; mail71/A02101/A0390; No4230/fault42/browser36; No252/No3414/B02edge378/History135; No7644/browser34, No161248/browser39, C03427/browser28; B03final2789 cóCGI413/browser49, Accounts13. Lượt trước2792 và unit144/152 là intermediate, không cộng. Các kết quả được ghi theo đúng source/ngày tại PROGRESS; không gọi test socket là inbox live.

## 3. Giao thức khóa và dữ liệu liên thông

- **Loại No7/DELETE:** parent `device_types FOR UPDATE` → current/locking read child devices → kiểm mã/count/unique → update/delete. Không lấy count/prefix từ snapshot trước chờ. Đổi mã khi có child409; unique422; timeout/deadlock409 sau rollback. `max_hours` mới chỉ áp lần mượn sau, history cũ không đổi.
- **Thiết bị create/edit/transfer:** hint source → begin → khóa các type IDs source/target **tăng dần** → device → current-read source/free/openloan/prefix/unique. Source đổi409/read lại, không đuổi theo type khác sau device. Giữ GET/DELETE/options của cùng [devices controller](<../final-api/app/controller/devices.php>) và [model](<../final-api/app/model/devices.php>), không tạo API trùng.
- **Thiết bị DELETE:** device → current-read history, không lấy parent type ngược. Có mọi lịch sử đều409; commit rồi dọn ảnh không tham chiếu, cleanup lỗi202/pending, không replay DELETE. Borrow sau delete phải bị chặn, không orphan.
- **Borrow:** type hint → parent type → device/recheck type/available → openloan current → current max_hours/duration giây → phòng/User shared → transaction + ảnh phase1 → public result → commit. Chỉ1 lượt mở; generated UNIQUE là lớp bảo vệ bổ sung, không thay khóa.
- **Return:** own-open hint → device → User shared → conditional UPDATE id+owner+returned_date NULL → phase2 → commit. Loser/missing/other/already404 cùng nghĩa riêng tư; returned_date server UTC+7, không sửa dữ liệu mượn gốc hay recheck max_hours lịch sử.
- **Phòng:** update/delete khóa room; DELETE đọc avatar/history sau khóa để không xóa nhầm avatar stale hoặc bỏ qua history, map conflict409. Borrow shared room lock serialize FK/reference. Chi tiết source và outcome ở [ClassroomModel](<../final-api/app/model/classroom.php>); fixes ALL01 đã main PR56 và có kiểm chứng; không giả buổi demo nhóm mới.
- **A:** status mỗi request; user delete có khóa/FK lịch sử; register cùng email khóa/thay status0 quá24h nguyên tử, không xóa user vừa activate. Forgot chỉ bật cờ; chỉ Admin reset khi cờ1, gửi mail trước commit đúng nghiệp vụ; SMTP/DB không phải một atomic transaction.

**Test lịch sử:** các fixture DB writer ở C01/C03 chỉ chứng minh protocol tại lúc đó, không endpoint B thật. Hiện endpoint B03/History đã main, suite [B03 integration](<../tests/device_create_edit_check.php>) có C01create/transfer hai thứ tự, source stale/ordered parents, borrow/edit và full create→borrow→History→return→History; ALL01 đã kiểm borrow/delete endpoint thật hai thứ tự trong final2789. Không sửa ý nghĩa số test cũ hồi tố.

## 4. File, uncertainty và frontend lifecycle

[Upload helper](<upload-integration.md>) chỉ validate/save/remove một ảnh; **Model/Controller nghiệp vụ sở hữu transaction và file**, không unlink lần hai sau model đã quản lý. Validate không move/unlink/ghi DB/gửi mail. Cleanup chỉ basename mới thuộc request và khi rollback xác nhận an toàn; commit/rollback chưa xác định phải bảo toàn ảnh để đối soát, trả500 an toàn/đọc lại, không khẳng định rollback hoặc tự gửi lại. Ảnh cũ chỉ dọn sau commit known và refcheck (user/phòng có thể dùng chung avatar; device giữ primary ID/order và extra rows). Cleanup postcommit lỗi là nợ vận hành, không biến thành update thất bại; DELETE dùng202 pending đúng contract. Không tuyên bố filesystem+DB atomic qua crash/unlink denial/disconnect.

SMTP **DATA final250** là chấp nhận vào queue, QUIT thất bại sau đó không làm gửi thất bại/rollback credentials và không resend. Không có outbox/queue/cron mới. Inbox nhận thật và test socket phải ghi riêng.

Client singleton [api.js](<../final-frontend/src/services/api.js>) và [authSession](<../final-frontend/src/services/authSession.js>) chia sẻ cookie/CSRF trong memory, tuần tự hóa refresh/login/logout; không wrapper trùng/token/password browser storage. Không tự retry writer. Lỗi422 giữ dữ liệu hợp lệ/File theo form;403 xóa protected state/draft và reverify session;404/409 đọc lại; network/500/sai envelope sau final POST/PUT/DELETE có thể là outcome chưa xác định. Loan/Device/Classroom có chặn writer/đọc lại theo implementation; Register follow-up ALL01 bổ sung uncertain lock/no manual replay, strict code/shape validate200/create201+matchedemail/status0 và dọn password/File; unit153/153 PASS mới, build79modules PASS, backend Registration có reference-safe cleanup regression trong test90; active rollback confirmed vs closed ack-lost đã kiểm, không gộp bảo đảm mạnh giống Loan/Device/Classroom. Không dùng152 trước follow-up chứng nhận thay đổi mới. Busy trước await; revision+identity+dispose ngăn response/focus cũ, revoke objectURL khi đổi File/rời/mất quyền. No16 lưu applied preferences, không rows/transaction IDs/File/token; xóa khi logout/đổi User, giữ qua thành công/Hủy/F5 đúng identity.

## 5. PR, checklist và tài liệu

- Review chéo **B review A, C review B, A review C**, nguồn COMMENTED/comment giữ nguyên, không biến lời đồng ý thành APPROVED. Required PHP lint/Frontend build tại HEAD cuối không thay test nghiệp vụ hoặc nghiệm thu.
- **Completed** cần checklist/test/PR merged main/Issue Closed có nguồn. T4 đã có đủ bằng chứng kỹ thuật và main/smoke; các ô đã làm được tích. PR58/#57 đã merged/Closed26/12 tại main2a256c0; không dùng câu pending trong snapshot cũ làm trạng thái hiện hành. Xác nhận nhóm/review mới chưa xảy ra không được giả.
- Không tick T4/T5/NC chỉ vì các issue cá nhân Closed; không đẩy nghiệp vụ BB khó T4 sang T5. Tổng quan T5-C01 Completed/PR70 merged/#60 Closed có smoke riêng; popup mượn C02 Completed/PR71 merged main `8680a90`/#65 Closed; B01 đã merge PR73/main `db79eeb`/#62 Closed; profile và NC khác chưa làm.
- README bảng tài liệu chỉ giữ tài liệu lâu dài; checkpoint/audit/ảnh qua PROGRESS/tài liệu mảng. Không commit dependency/build/upload thật/secret/config/log/dump/runtime. Mỗi thành viên sở hữu trọn DB→PHP→Vue theo [phân công](<requirements/assigne_list.md>).
- Lịch sử T2 và máy A/B/C theo xác nhận chủ repo ngày20/12, giảng viên tự truy cập repo public/main, không thêm điều kiện gửi riêng hoặc giả có log máy mới. Starter giữ mẫu, ngoại lệ bổ sung validation [controller common](<../final-api/app/controller/common.php>) đã ghi từ B03 T2; không dùng hash lịch sử để khẳng định mọi file nguyên vẹn hiện tại.

**Bàn giao T5-C01 (28/12, Completed/PR70 merged main1297af4/#60 Closed, postmerge202HTTP+34browser PASS):** C ghép component tổng quan vào Home của A, dùng `GET dashboard.php` theo contract đã dự kiến; B giữ nguyên History API `overdue=1`. App/navigation/History view+state hỗ trợ URL exact `#/history?overdue=1` và0, preset xóa từ khóa storage cũ, F5/back/forward đúng lọc. [Hướng dẫn shell mục3](<home-shell-integration.md#3-điểm-gắn-cho-tổng-quan-quản-trị-c--giai-đoạn-t5>) và [checkpoint](<checkpoints/t5-c01-admin-overview.md>) ghi file phối hợp, UTC+7/count/index/snapshot, test thật/injection. A đã [review COMMENTED](<https://github.com/Nanromii/team_16_no_1/pull/70#pullrequestreview-6527214196>) phần C, kết luận không blocker. Tiếp thu cả hai góp ý tùy chọn: state kiểm projection trước render (sai shape không giả0, không tự retry/refresh phiên), HTTP suite nhận credentials từ NO1_TEST_USER/PASS, cả hai script cho cổng DB riêng khác3306 nhưng giữ tên DB/API-copy/source-identity/tag/cleanup guards. Browser fixture dùng credentials API copy. Hướng dẫn quyền DB rỗng và tái lập trong setup/DB/checkpoint; CI của22b59ed chỉ là lịch sử, HEAD mới phải kiểm riêng. Không thay schema/seed/helper/CI/runtime/lockfile; không No15/profile/password API, biểu đồ, NC hay hồ sơ nghiệm thu toàn T5. Đã đủ merge/smoke/Closed và chốt C-BB-07; C02 đã kiểm thêm #41 trước gỡ blocked/tạo branch, không tự mở gate việc khác.

**Bàn giao T5-B01 (`#62` / [PR #73](https://github.com/Nanromii/team_16_no_1/pull/73), merged PR73/main `db79eeb`, #62 Closed — cho `#63` B02 / C02):**

- **Request create (`POST devices.php` không query):** chấp nhận `image` (1 file, tương thích ngược T4) **hoặc** `images[]` (1–10 file liên tiếp, `array_is_list`, không nested); cấm gửi cả hai (`422 errors.images`). Sửa (`?id=…`) vẫn chỉ nhận `image` (0 hoặc 1 file); `images[]` bị `422` cho tới khi `#63` (T5-B02) triển khai.
- **Response & thứ tự đọc:** `GET devices.php` (list Admin), `user_devices.php` giữ gọn nhẹ chỉ trả `image` (thumbnail nhỏ nhất theo `sort_order ASC, id ASC`), không JOIN nhân bản số thiết bị. `GET devices.php?id=…`, `POST` create (`201`), `POST` update (`200`) giữ `image` và trả thêm **`images: [{id, file_name, sort_order}, …]`** theo `sort_order ASC, id ASC`. `borrow_options.php` theo C02 còn trả `device.images` đầy đủ có quyền, không thay list No16. Nếu dòng #1 có basename bẩn, `image` là `null` trong khi `images[]` bỏ qua dòng bẩn để không che lỗi dữ liệu.
- **Multipart profile & giới hạn:** tách biệt profile BB (`post_max_size=12M`) với profile NC 10×2 MiB (`post_max_size=24M`, `max_file_uploads=20 ≥ 11`, Apache `LimitRequestBody=32M`), xem [upload-integration.md](<upload-integration.md>) và [development-setup.md](<development-setup.md#3-chọn-đúng-runtime-mà-không-thay-xampp>). Chi tiết & gate còn mở tại [checkpoint T5-B01](<checkpoints/t5-b01-device-multi-image-create.md>) và [API contract mục 13](<api-contract.md#13-t5-b01-—-nc-no9-đăng-ký-thiết-bị-với-nhiều-ảnh-bàn-giao-cho-t5-b02-63--c02>).

**Chốt kết quả ALL01 trước merge:** PHP62 lint, frontend153/153, build79 modules; A02101/A0390/mail71, No4230/fault42/browser36, No7644/browser34, No161248/browser39, C03427/browser28, B03final2789 có CGI413/browser49, History135/browser28 và Accounts13 đều PASS. Không cộng các lượt/intermediate; không gọi inbox21–23/12 là mail live mới26/12. Postmerge main02ba1db2641 HTTP/49 browser có nguồn riêng.

## Bàn giao T5-C02 — popup mượn, Completed30/12/2026

C giữ No16/route BB và writer chung, thêm lựa chọn `images[]`1–5file vào borrow.php; tương thích image đơn và first-image alias. A đã review COMMENTED PR71 ngày30/12, góp ý xử lý tại `bc16037`/`db26511`; PR71 đã merge main `8680a90`/#65 Closed; chưa có phản hồi B mới, B đối chiếu History chọn phase1 đầu/count; [contract additive](<api-contract.md#14-t5-c02-65--popup-mượn-và-nhiều-ảnh>) và [hồ sơ/checklist](<checkpoints/t5-c02-borrow-popup-multi-image.md>). Đã báo A/B quyết định tối thiểu trên issue65; chỉ xác nhận review A đã có, không tự nhận B đã review. CSV B03/64 chưa triển khai, không claim CSV pass; popup trả C03/66 không làm trong task này; Admin multi-image B01 đã merge riêng PR73, được giữ nguyên khi đồng bộ main. Schema/seed/starter/helper/auth/CI/runtime/lockfile không đổi.

Upload hiện hành C02 cần8M/file,32M/post,max_file_uploads20 (≥6), proxy40MiB; trần12M ở snapshot T4 chỉ cho BB một ảnh. Success popup giữ applied filters/page/ownership; busy/unknown khóa đóng và retry, đối soát GET riêng không phát lại POST; logout/identity bỏ File/preview. C-NC-01 đã Completed sau checklist/test/review A/CI HEAD+main/merge/smoke/#65 Closed, không chỉ nhờ push/CI. [Bằng chứng chốt](<checkpoints/t5-c02-borrow-popup-multi-image.md#10-chốt-sau-merge--30122026>).

### Gate C03 #66 sau C02

- [x] #41/T4-ALL01: checklist/test/PR56 merged/#41 Closed; không mở lại T4.
- [x] #60/C01: checklist/test/PR70 main `1297af4`/#60 Closed, CI và postmerge202HTTP+34browser đã có nguồn.
- [x] #65/C02: checklist/test/review A xử lý/PR71 main `8680a90`/#65 Closed, CI HEAD+main2/2 và postmerge25unit+59outcome PASS.
- **#66 Ready, chưa bắt đầu**: chỉ đồng bộ dependency checklist và gỡ blocked sau kiểm đủ gate; không tạo feature branch/code, không tick triển khai/test/acceptance C03. Tiếp tục dùng chung component/state/auth và điều kiện `multipleImages = modal && borrowing`; thêm nhiều ảnh trả là phạm vi #66, không tính từ4test tổ hợp của C02.
- Chưa có review B mới cho C02; History135 và kiểm ảnh đầu/count là bằng chứng tương thích kỹ thuật, không giả review B. C02 không thay CSV #64/SH01 hoặc nghiệm thu ALL01 #69, NC không là hard dependency BB.

## Bàn giao T5-C04 — đã merge kỹ thuật, còn live acceptance

[CLI/runbook](<overdue-reminder.md>) và [checkpoint](<checkpoints/t5-c04-overdue-reminder.md>) đã có trên main`0005cb6` qua [PR72](https://github.com/Nanromii/team_16_no_1/pull/72), merged30/12/2026 16:59:51UTC+7. A đã [review COMMENTED trên2391ed3](https://github.com/Nanromii/team_16_no_1/pull/72#pullrequestreview-6558181367); fix969227d bọc RELEASE_LOCK để giữ reconciliation cause, thêm regression DB session disconnect thật với SMTP double. Không ghi A APPROVED/review lại HEAD sửa mới.

- [x] Additive delivery_outcome giữ A02/A03 HTTP contracts; khóa status tương thích return; marker không đổi business updated/History/overview. Không schema/seed/CI/lockfile mới.
- [x] [CI HEAD969227d](https://github.com/Nanromii/team_16_no_1/actions/runs/52726165712) và [CI main0005cb6](https://github.com/Nanromii/team_16_no_1/actions/runs/52726307815) SUCCESS2/2. Smoke exact-main65reminder+15CLI/HTTP PASS, fixture0/trigger0 và DB thử riêng đã dừng; [biên bản](https://github.com/Nanromii/team_16_no_1/issues/67#issuecomment-8217249644).
- [ ] C/owner phối hợp A nhận SMTP/recipient được phép, kiểm live inbox subject/bảng/UTF-8 và rerun0mail; lưu bằng chứng che secret, nghiệm thu đầy đủ rồi mới đóng #67/Completed.

#67 vẫn OPEN/In Progress; không lịch OS/DSH/live SMTP hoặc coi merge kỹ thuật là nghiệm thu vận hành. Khi T5-ALL01/#69 đối chiếu NC: ghi **đã có code trên main nhưng live acceptance còn thiếu**, không ghi chưa merge/Completed và không đặt NC này thành hard gate BB.
