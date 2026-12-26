# Bàn giao nhóm và điểm tích hợp A/B/C

> **Bàn giao ALL01:** [PR #56](https://github.com/Nanromii/team_16_no_1/pull/56), reviewer A đã được yêu cầu, không đồng nghĩa approval. #41 đã gỡ blocked dependency, vẫn Open/In Progress. Gate review/CI HEAD/merge/smoke main sau merge/Closed giữ mở.

## 1. Snapshot hiện hành — T4-ALL01, 26/12/2026 (UTC+7)

Main ban đầu **`1f70f5e`**, issue cá nhân **#32–#40 Closed**; PR **#43/#44/#45/#46/#47/#49/#50/#53/#55 merged** theo đối chiếu điều phối/chủ repo. Không còn coi C03/B03/A02/A03 là branch chưa merge hoặc History chưa có. **#41 In Progress, đã gỡ blocked theo bằng chứng dependency26/12**, `test/t4-integration` chưa PR; local technical progress không phải Completed/review/merge/Closed/nghiệm thu ALL01. Riêng #37 đã merged/Closed nhưng còn thiếu smoke exact-main/AC cuối trong body, phải đối chiếu trước chứng nhận Completed. Không thao tác Git/GitHub trong đợt đồng bộ docs này.

Nguồn checklist/gate và ma trận **yêu cầu → spec/issues → wiring → lệnh/kết quả → trạng thái → thiếu**: [PROGRESS phần T4](<../PROGRESS.md>). Review thực tế giữ đúng **COMMENTED hoặc issue comment**, không giả APPROVED. T5 (No15/profile, dashboard) và toàn bộ NC vẫn chưa done.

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

**ALL01 mới đã xác nhận:** npm ci exact PASS; unit144 baseline trước fixes, **153/153 PASS frontend sau Register FE guards, build79modules PASS** (152 intermediate). Auth46/login54/upload48/schema142; mail71/A02backend101/A03backend90; accounts+nav30; Classroom update230/fault42/browser36; No2 52/No3 414/B02edge378(gồm218)/History135 **PASS mới**. Loan outcome23 injected+owned files và Device outcome6 PDO fault(không DB) PASS, **không real disconnect/crash**. B03first2792 HTTP/PDO/CGI413+borrow/delete hai thứ tự PASS nhưng copy chưa toàn fixes song song nên không final toàn patch; B03browser49 mới PASS gồm100emoji/101reject/NFC. Runtime PHP8.6/Node26.14/Vue3.5.47/MariaDB10.4.32, instance riêng43361, DB3306 không đụng. No16/B03final/browser khác đang chạy/chưa xác nhận tại ALL01 theo [PROGRESS](<../PROGRESS.md>). A concurrency2PDO không parallelHTTP; chưa browser A E2E/live Gmail mới, receipt21–23/12 giữ lịch sử. Không có credentials/recipient được ủy quyền cho SMTP live mới.

## 3. Giao thức khóa và dữ liệu liên thông

- **Loại No7/DELETE:** parent `device_types FOR UPDATE` → current/locking read child devices → kiểm mã/count/unique → update/delete. Không lấy count/prefix từ snapshot trước chờ. Đổi mã khi có child409; unique422; timeout/deadlock409 sau rollback. `max_hours` mới chỉ áp lần mượn sau, history cũ không đổi.
- **Thiết bị create/edit/transfer:** hint source → begin → khóa các type IDs source/target **tăng dần** → device → current-read source/free/openloan/prefix/unique. Source đổi409/read lại, không đuổi theo type khác sau device. Giữ GET/DELETE/options của cùng [devices controller](<../final-api/app/controller/devices.php>) và [model](<../final-api/app/model/devices.php>), không tạo API trùng.
- **Thiết bị DELETE:** device → current-read history, không lấy parent type ngược. Có mọi lịch sử đều409; commit rồi dọn ảnh không tham chiếu, cleanup lỗi202/pending, không replay DELETE. Borrow sau delete phải bị chặn, không orphan.
- **Borrow:** type hint → parent type → device/recheck type/available → openloan current → current max_hours/duration giây → phòng/User shared → transaction + ảnh phase1 → public result → commit. Chỉ1 lượt mở; generated UNIQUE là lớp bảo vệ bổ sung, không thay khóa.
- **Return:** own-open hint → device → User shared → conditional UPDATE id+owner+returned_date NULL → phase2 → commit. Loser/missing/other/already404 cùng nghĩa riêng tư; returned_date server UTC+7, không sửa dữ liệu mượn gốc hay recheck max_hours lịch sử.
- **Phòng:** update/delete khóa room; DELETE đọc avatar/history sau khóa để không xóa nhầm avatar stale hoặc bỏ qua history, map conflict409. Borrow shared room lock serialize FK/reference. Chi tiết source và outcome ở [ClassroomModel](<../final-api/app/model/classroom.php>); fixes ALL01 chưa phải kết quả nghiệm thu.
- **A:** status mỗi request; user delete có khóa/FK lịch sử; register cùng email khóa/thay status0 quá24h nguyên tử, không xóa user vừa activate. Forgot chỉ bật cờ; chỉ Admin reset khi cờ1, gửi mail trước commit đúng nghiệp vụ; SMTP/DB không phải một atomic transaction.

**Test lịch sử:** các fixture DB writer ở C01/C03 chỉ chứng minh protocol tại lúc đó, không endpoint B thật. Hiện endpoint B03/History đã main, suite [B03 integration](<../tests/device_create_edit_check.php>) có C01create/transfer hai thứ tự, source stale/ordered parents, borrow/edit và full create→borrow→History→return→History; ALL01 bổ sung borrow/delete thật hai thứ tự và phải rerun final. Không sửa ý nghĩa số test cũ hồi tố.

## 4. File, uncertainty và frontend lifecycle

[Upload helper](<upload-integration.md>) chỉ validate/save/remove một ảnh; **Model/Controller nghiệp vụ sở hữu transaction và file**, không unlink lần hai sau model đã quản lý. Validate không move/unlink/ghi DB/gửi mail. Cleanup chỉ basename mới thuộc request và khi rollback xác nhận an toàn; commit/rollback chưa xác định phải bảo toàn ảnh để đối soát, trả500 an toàn/đọc lại, không khẳng định rollback hoặc tự gửi lại. Ảnh cũ chỉ dọn sau commit known và refcheck (user/phòng có thể dùng chung avatar; device giữ primary ID/order và extra rows). Cleanup postcommit lỗi là nợ vận hành, không biến thành update thất bại; DELETE dùng202 pending đúng contract. Không tuyên bố filesystem+DB atomic qua crash/unlink denial/disconnect.

SMTP **DATA final250** là chấp nhận vào queue, QUIT thất bại sau đó không làm gửi thất bại/rollback credentials và không resend. Không có outbox/queue/cron mới. Inbox nhận thật và test socket phải ghi riêng.

Client singleton [api.js](<../final-frontend/src/services/api.js>) và [authSession](<../final-frontend/src/services/authSession.js>) chia sẻ cookie/CSRF trong memory, tuần tự hóa refresh/login/logout; không wrapper trùng/token/password browser storage. Không tự retry writer. Lỗi422 giữ dữ liệu hợp lệ/File theo form;403 xóa protected state/draft và reverify session;404/409 đọc lại; network/500/sai envelope sau final POST/PUT/DELETE có thể là outcome chưa xác định. Loan/Device/Classroom có chặn writer/đọc lại theo implementation; Register follow-up ALL01 bổ sung uncertain lock/no manual replay, strict code/shape validate200/create201+matchedemail/status0 và dọn password/File; unit153/153 PASS mới, build79modules PASS, backend Registration không sửa thêm; test89 active rollback confirmed vs closed ack-lost đã PASS, không gộp bảo đảm mạnh giống Loan/Device/Classroom. Không dùng152 trước follow-up chứng nhận thay đổi mới. Busy trước await; revision+identity+dispose ngăn response/focus cũ, revoke objectURL khi đổi File/rời/mất quyền. No16 lưu applied preferences, không rows/transaction IDs/File/token; xóa khi logout/đổi User, giữ qua thành công/Hủy/F5 đúng identity.

## 5. PR, checklist và tài liệu

- Review chéo **B review A, C review B, A review C**, nguồn COMMENTED/comment giữ nguyên, không biến lời đồng ý thành APPROVED. Required PHP lint/Frontend build tại HEAD cuối không thay test nghiệp vụ hoặc nghiệm thu.
- **Completed** chỉ khi checklist+test bằng chứng+PR merged main+Issue Closed đủ. #37 còn phải đối chiếu smoke/AC cuối; #41 không tích acceptance review/merge/Closed khi mới local test.
- Không tick T4/T5/NC chỉ vì các issue cá nhân Closed; không đẩy nghiệp vụ BB khó T4 sang T5. T5 profile/dashboard và mọi NC vẫn chưa done.
- README bảng tài liệu chỉ giữ tài liệu lâu dài; checkpoint/audit/ảnh qua PROGRESS/tài liệu mảng. Không commit dependency/build/upload thật/secret/config/log/dump/runtime. Mỗi thành viên sở hữu trọn DB→PHP→Vue theo [phân công](<requirements/assigne_list.md>).
- Lịch sử T2 và máy A/B/C theo xác nhận chủ repo ngày20/12, giảng viên tự truy cập repo public/main, không thêm điều kiện gửi riêng hoặc giả có log máy mới. Starter giữ mẫu, ngoại lệ bổ sung validation [controller common](<../final-api/app/controller/common.php>) đã ghi từ B03 T2; không dùng hash lịch sử để khẳng định mọi file nguyên vẹn hiện tại.

**Follow-up cuối đang xác minh:** C03 fresh427 HTTP/assertions +28 browser PASS mới. Register uncertain lock/strict response/Unicode native maxlength đã fix và rerun frontend PASS; backend Registration không sửa thêm (test89 đã kiểm active rollback confirmed/closed acklost); unit153/153 và build79modules đã PASS do điều phối xác nhận.

**ALL01 kết quả cuối đã xác nhận thêm:** PHP8.6 lint **61 files PASS** (app+tests+database), frontend **153/153 PASS**, production **build79modules PASS**, **No7 HTTP644/browser34 PASS mới**, C03 **427 HTTP/assertions +28 browser PASS mới**. No16/B03fullfinal/Historybrowser/#37exact-main smoke vẫn **đang chạy/chưa xác nhận tại ALL01**, không nhận kết quả lịch sử thay mới; [sổ tổng](<../PROGRESS.md>). #41 PR56 đã mở; review/merge/Closed chưa đủ, không tick nghiệm thu.
