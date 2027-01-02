# T5-B02 — NC No10: Thêm và xóa riêng từng ảnh thiết bị

> **Hiện trạng02/01/2027:** PR79 merged main `bd66fb1`, #63 Closed. Hồ sơ audit trước merge bên dưới giữ đúng ngày/SHA; không còn PR OPEN. Hồi quy mới trên source tích hợp và giới hạn nghiệm thu theo [T5-ALL01](<t5-final-acceptance.md>). Không tự nhận review độc lập hoặc smoke tại merge SHA cũ từ lượt test mới.

## 1. Trạng thái và nguồn đối chiếu

**01/01/2027 (UTC+7): In Progress — [Issue #63](https://github.com/Nanromii/team_16_no_1/issues/63) / [PR79](https://github.com/Nanromii/team_16_no_1/pull/79), chưa merge, chưa Completed.** Đã bổ sung implementation, hồi quy và hồ sơ theo yêu cầu chủ repo; kết quả mới, lệnh và giới hạn ở mục4. Không dùng CI thay kiểm thử nghiệp vụ.

- Branch `feat/t5-b02-device-multi-image-edit`; scope chỉ NC No10, mở rộng form/API hiện có, không thay BB T4-B03 hay tạo endpoint upload mới.
- Tiên quyết: **#41 Closed / PR56 merged**, **#62 Closed / PR73 approved và merged main `db79eeb`**. Label blocked của #63 đã gỡ; [ghi nhận dependency trên #63](https://github.com/Nanromii/team_16_no_1/issues/63#issuecomment-8272541494). Body #62 còn ô acceptance cuối chưa tick là metadata cũ cần đồng bộ có bằng chứng, không phủ nhận trạng thái approved/merged/Closed hoặc gọi B01 thiếu gate kỹ thuật. Chưa xác minh smoke B01 mới trong lượt này; không tự tick/gán Completed từ việc đóng issue.
- Nguồn yêu cầu: [phân công BB/NC](<../requirements/assigne_list.md>) → [No10](<../requirements/No1_muon_tra_thiet_bi.md#no10admin-thiết-bị--sửa>) → [contract B02](<../api-contract.md#17-t5-b02-63--nc-no10-thêmxóa-riêng-ảnh-thiết-bị-pr79>). Giữ nguyên requirements/HTML và các kết quả T2/T4/B01/C02/C03 theo đúng ngày/SHA; không coi chúng là rerun B02.
- Không schema/seed/starter/helper/auth/client/lockfile/runtime/CI/protection/XAMPP mới; không CSV #64, SH01, profile, SMTP/cron hoặc nghiệm thu toàn T5.

## 2. Contract PR79 (đã merge main)

### Request, no-op và giới hạn

- `POST /app/controller/devices.php?id=<positive-decimal-id>`, multipart, `step=validate|update`; Admin hoạt động + CSRF ở **cả hai bước**. ID chỉ nằm query; không nhận client audit, loan status, path, count hoặc sort order làm quyền ghi.
- NC nhận **`delete_image_ids[]`** là list index liên tiếp của ID decimal dương, không trùng, không scalar/nested/sparse/malformed. Từng ID phải đang tồn tại và thuộc đúng device đọc lại dưới khóa; ID giả/khác device/đã mất →422, không mutation. UI chỉ gửi ID, không gửi filename để unlink.
- **`images[]`** chỉ chứa file **mới**, thứ tự list là thứ tự append. File list phải liên tiếp, không nested/text giả file; kiểm mọi file bằng PHP trước ghi: jpg/jpeg/png/gif, MIME và cấu trúc ảnh thật, tối đa **2 MiB =2,097,152 bytes/file**. Không tin extension/content-type/multiple phía browser.
- Không thêm file thì bỏ key `images[]`; không xóa thì bỏ key `delete_image_ids[]`, không gửi `delete_image_ids[]=` làm mảng rỗng. Không file mới + không xóa = **no-op ảnh**, giữ mọi ID/tên/thứ tự; text no-op vẫn200, không dùng rowCount=0 làm404.
- **Số ảnh cuối = ảnh hiện hành được giữ + ảnh mới, phải1–10**. Delete-all chỉ hợp lệ nếu thêm mới để còn ít nhất1;0/11 →422. Server tính lại từ DB hiện hành, không tin số ảnh UI. Exact2MiB hợp lệ, quá2MiB →422 dù request dưới post limit; vượt post limit phải413 theo SAPI thực.
- **BB `image`** vẫn thay đúng ảnh đại diện, giữ ảnh phụ/ID/thứ tự theo baseline. Thay primary khi đã có10ảnh không phải thêm thành11 và phải hợp lệ ở validate **lẫn** update. Không trộn `image` với `images[]` hoặc `delete_image_ids[]`; hai bước phải từ chối nhất quán.

### Order và read-side

- Detail hiển thị mọi ảnh hợp lệ theo **`sort_order ASC,id ASC`**, mỗi ảnh có lựa chọn Xóa riêng. Ảnh giữ lại không renumber/reorder, có thể còn gap.
- Lấy **MAX(sort_order) của toàn bộ collection đọc current dưới khóa trước khi xóa**, kể cả row sẽ xóa; ảnh mới bắt đầu max cũ+1, tiếp theo thứ tự request. Không dùng count+1, không lấy max riêng tập retained; xóa cả tập rồi thêm vẫn nối sau max cũ.
- Xóa primary → row còn lại nhỏ nhất theo sort_order/id thành thumbnail; nếu thay toàn bộ, ảnh mới đầu là thumbnail. Không viết sort_order=1 để chọn primary. Quy tắc dữ liệu basename bẩn của B01 không đổi, không suy ảnh bị ẩn thành quyền unlink.
- Detail/update trả `image` + `images:[{id,file_name,sort_order},…]` ordered, không path máy. Admin/User list vẫn một thumbnail/thiết bị, borrow options ordered theo C02, History/loan giữ đúng phase/ảnh đầu; không JOIN nhiều ảnh làm nhân rows/count. Không tuyên bố CSV PASS khi CSV chưa triển khai.

### Security, transaction và outcome

- Validate200 `{valid:true}` hoàn toàn chỉ đọc: không move/unlink/INSERT/UPDATE; final update kiểm lại quyền, field/file, ownership, count và trạng thái dưới khóa, không tin validate trước là reservation.
- Giữ protocol hint source → begin → khóa source/target type IDs tăng dần → device → current-read source/open loan/images. Chỉ device đang rảnh được sửa; source/borrow/lock conflict409 yêu cầu tải lại, không retry writer hoặc lấy thêm type ngược thứ tự sau device.
- Text update + xóa image rows theo owned IDs + save/INSERT ảnh mới nằm trong **cùng DB transaction**. Public projection đọc trước COMMIT. Model sở hữu tên file mới ngay sau move và cleanup, controller không unlink lần hai.
- Lỗi trước COMMIT với rollback **known**: rollback rows và dọn toàn bộ basename mới thuộc request có refcheck; **ảnh cũ không unlink trước commit**. Lỗi file thứk/DB giữa chừng không để tập ảnh cập nhật nửa vời.
- COMMIT đã thử nhưng không ack, rollback throw/false/no-active hoặc outcome chưa rõ →500 an toàn, giữ file mới có thể đã được tham chiếu để đối soát, không tự unlink hoặc nói rollback chắc chắn. Sau **known commit** mới dọn file cũ đã xóa/thay với refcheck; lỗi unlink là nợ vận hành/log, không biến update đã commit thành thất bại hoặc yêu cầu POST lại. Không hứa DB+filesystem atomic qua crash/disconnect.
- UI ba bước giữ text/File/thứ tự/chọn xóa khi Sửa lại và known validation rejection; ảnh/File/preview chỉ memory. Busy trước await, revision+identity+dispose chống response cũ/double-submit; logout/mất quyền/rời component dọn protected draft/objectURL. Final network/500/malformed response là unknown: khóa resend, đọc lại/đối soát, không replay kể cả sau refresh CSRF.

## 3. Wiring đã đối chiếu

| Area | Yêu cầu | Nguồn |
|---|---|---|
| UI | 3-step edit, File/draft/delete selection, individual delete, multi-add | [DeviceEditView.vue](<../../final-frontend/src/views/DeviceEditView.vue>) |
| State/component | Read-only validate, same admission, no replay/lifecycle | [device-form.test.js](<../../final-frontend/tests/device-form.test.js>) |
| HTTP contract | Malformed/foreign/duplicate IDs, final0/11, BB mixed mode | [Controller](<../../final-api/app/controller/devices.php>) |
| Transaction/order | Parent→device/current image rows, pre-delete max, loan block | [Model](<../../final-api/app/model/devices.php>) |
| Cleanup/outcome | Known rollback new-only; old postcommit/refcheck; unknown preserve | [Model](<../../final-api/app/model/devices.php>) |
| Read compatibility | Ordered detail/options, one thumbnail, no count multiplication | [B01 read-side contract](<../api-contract.md#13-t5-b01-—-nc-no9-đăng-ký-thiết-bị-với-nhiều-ảnh-bàn-giao-cho-t5-b02-63--c02>) |

## 4. Test matrix — expected và actual ngày01/01/2027 UTC+7

Runtime mới: **PHP8.6.0 NTS, Node26.14.0, Vue3.5.47, Vite8.4.1, MariaDB10.4.32**. Datadir mới riêng port43378; DB `final_course_t4_b03` và `final_course_t4_c02`/API-copy/upload/session ngoài Git. API-copy đối chiếu hash mọi PHP trong app trừ private DB config. Apache2.4.58+PHP8.6CGI18080, workers8000/18000 cùng device DB; User18001 DB riêng. Device profile8M/file,24M/post,max_file_uploads20,Apache32MiB; không thay XAMPP/CI/lockfile. Source/test commit: **`bd45b6b2607717277bfec58372da6b1a00030638`** (base PR `d200304`, main `b12a902`). Các commit docs sau đó không thay code/tests; exact final HEAD/CI được ghi trên PR checks/comment hoàn tất.

| Case | Expected | Actual / nguồn kiểm thử |
|---|---|---|
| Keep all/no-op; add-only; delete-only; add+delete; replace all | 200, đúng collection/metadata; validate chỉ đọc | PASS HTTP/PDO + 197unit (18 test B02 mới), strict snapshot |
| Final1/10 hợp lệ;0/11 bị chặn | 200/422; rows/files/hash không đổi khi reject | PASS HTTP, có barrier thay count trong lúc request đang chờ parent lock |
| Scalar/nested/sparse/empty/leading-zero/duplicate/fake/foreign/stale delete ID | 422, không DB/file mutation | PASS HTTP993 cả validate/update, snapshot DB/files giữ nguyên |
| Delete primary/middle/highest/all+add; gap orders | Retained IDs/order nguyên; new bắt đầu **pre-delete max+1**; thumbnail đúng | PASS HTTP993: deleted max900→901/902, all-remove→4; browser34 xác minh File bytes/thumbnail |
| BB primary replacement khi có10ảnh | Cả validate/update hợp lệ, vẫn10; giữ secondary | PASS HTTP; legacy0 sửa được thành1, no-file0 bị422; writer BB vẫn giữ secondary |
| `image` trộn new/delete mode | Cả hai step từ chối nhất quán | PASS HTTP993 + controller admission |
| Exact2MiB/>2MiB; MIME/extension/error slot cuối;10×2MiB; over post limit | Exact nhận, invalid422 read-only; JSON413 qua CGI thật, không skip im lặng | PASS HTTP993/upload48: create và edit10×2MiB; cả hai endpoint create/edit over24MiB→JSON413 |
| Upload/DB/FS fail sau vài file/row; reference-shared old filename; unlink denied | Known rollback dọn mọi new; old giữ đến commit; refcheck giữ shared; postcommit không replay | PASS HTTP993/writer2781/edge378/outcome28; edit DB fault sau delete+2save, postcommit cleanup failure và deny-unlink thật |
| COMMIT ack lost; rollback throw/false/noactive | Unknown500, preserve/reconcile, no resend | PASS [outcome28](<../../tests/device_outcome_check.php>): create/edit, 2file mới + file cũ; đây là PDO injection, không physical disconnect |
| Borrow/edit hai thứ tự; stale type; concurrent edits/deletes | Current-state recheck; conflict/reload, không orphan hoặc order collision | PASS writer2781 hai HTTP workers/PROCESSLIST barrier; HTTP993 count/ownership stale, không gọi request tuần tự là race |
| Guest/User/inactive Admin/CSRF thiếu-sai/thu hồi phiên |403, không mutation/leak | PASS HTTP993/writer2781, auth46 (inactive/revoked), browser34+66 |
| Admin/User/loan/History/No9 BB | Một device/transaction mỗi row/count; thumbnail/phase đúng | PASS edge378/History135/User1248/writer2781, browser66 |
| Ba bước/Sửa lại/F5/422/403/404/409/double click/late response/unknown | File và delete selection theo lifecycle; reload/no replay, không success giả | PASS197unit + browser34B02/66No9-No10, desktop1440/mobile375/keyboard |

### Kết quả thực chạy

| Suite | Actual | Phạm vi / giới hạn |
|---|---|---|
| [HTTP nhiều ảnh](<../../tests/device_multi_image_check.php>) | **993 PASS** (cả create/edit10×2MiB và create/edit413, flags không skip) | Cả create/edit, strict snapshot, forged/foreign/stale IDs, sparse/high orders, shared file refs, DB fault, count recheck qua barrier; không skip flags |
| [Writer BB](<../../tests/device_create_edit_check.php>) | **2781 PASS** | CGI413 + hai HTTP workers, parent order, prefix/unique, borrow/edit hai thứ tự, create→borrow→return→History, DB/filesystem fault |
| [List/delete edge](<../../tests/b02_edge_check.php>) | **378 PASS** | Gồm218 base (không cộng hai lần), file handle deny-unlink thật, shared refs, History/count, borrow/delete race |
| [History](<../../tests/history_check.php>) | **135 PASS** | Auth/filter/projection/read-only |
| [User devices](<../../tests/user_device_search_check.php>) | **1248 PASS FINAL** | DB/API riêng, privacy/query/thumbnail/count + cleanup |
| [Device outcome](<../../tests/device_outcome_check.php>) | **28 PASS** | PDO injection + owned real files; unknown giữ mọi new/old, known rollback new-only, postcommit refcheck failure |
| [Loan outcome](<../../tests/loan_outcome_check.php>) / [upload](<../../tests/upload_check.php>) / [auth](<../../tests/auth_check.php>) | **70 / 48 / 46 PASS** | Hồi quy helper/outcome; không SMTP mới |
| Frontend unit | **197/197 PASS** | Có18 B02 mới, Vue reactivity/SFC script; không thay browser |
| Frontend build / PHP lint | **82 modules PASS / 72 files PASS** | Đúng Node26.14.0/PHP8.6.0; không npm lint/typecheck scripts trong repo |
| [B02 browser](<../../final-frontend/tests/device-multi-image-edit.browser.mjs>) | **34 PASS** | Real login/API/DB + desktop1440/mobile375/keyboard; lỗi422/403 và mất response là labelled probes, không outage thật |
| [No9/No10 browser](<../../final-frontend/tests/device-create-edit.browser.mjs>) | **66 PASS** | BB/common No9/No10 và B01 hồi quy; assertion append thay implicit replace theo B02 |
| `git diff --check` | **PASS** | Whitespace, không thay functional tests |

Intermediate failures không được tính PASS: fixture sparse chuyển order tăng dần va unique index đã sửa sang highest-first; raw BB fixture0image/no-file trước đây expected200 nay đúng final0→422; browser cùng hash không remount được sửa reload rõ ràng. Một lượt browser bị dừng do overlap harness snapshot, fixture riêng đã cleanup và rerun tuần tự. Không nới business assertions để che lỗi source.

**Cleanup cuối:** device DB còn24devices/21types/21transactions/24device_images/40transaction_images/21classrooms, **0triggers**. Mỗi API-copy giữ **105 seed file hashes** (avatar41/device24/borrow40), **0 generated files**; suites snapshot kiểm rows trước/sau, fixture browser cleanup qua owned ID. Login audit/session chỉ trong DB test, không reset AUTO_INCREMENT hoặc chạm DB3306/dữ liệu làm việc. Runtime/log/dump/cookie/private config không commit.

### Bằng chứng UI

[Desktop1440](<assets/t5-b02/desktop.png>) · [Mobile375](<assets/t5-b02/mobile.png>) · [Confirm mobile](<assets/t5-b02/confirm-mobile.png>). Chỉ account/seed/filename giả, không secret. Keyboard Enter/Space chọn xóa, Tab trap/Escape, lỗi focus file input đã kiểm bằng browser; ảnh không thay assertions.

![No10 xác nhận thêm/xóa ảnh trên mobile375](<assets/t5-b02/confirm-mobile.png>)

<a id="5-reproduction-an-toàn-hướng-dẫn-không-phải-đã-chạy"></a>

## 5. Reproduction an toàn

1. PHP **8.6.0**, Node **26.14.0**, dependency đúng lockfile, MariaDB compatible đã được dự án kiểm theo [setup](<../development-setup.md>). Không đổi global XAMPP/runtime/CI để né lỗi.
2. Instance/datadir, DB **mới/rỗng**, API-copy, session/upload/config/log riêng ngoài Git; không chạy suite writer vào DB làm việc hoặc repo `final-api`. Dùng tên DB theo guard suite (B03 `final_course_t4_b03`; User `final_course_t4_c02`), port non3306 riêng chỉ là một guard, không tự chứng minh an toàn. Config API copy trỏ đúng DSN và source hash khớp checkout trừ private DB config; import schema/seed/fixtures chỉ vào DB mới.
3. Suites snapshot và browser writer chạy **tuần tự**. Races dùng hai workers cùng API-copy/DB, không gọi hai request tuần tự là concurrency. CGI profile device upload8M/post24M/max_file_uploads20/Apache32M; nếu combined post32M/proxy40MiB thì đặt expected post limit theo profile thực. Built-in HTML413 không là JSON413 PASS.
4. Ví dụ từ repo root, thay mọi placeholder và kiểm config/guard trước chạy; credentials chỉ trong terminal private, không log secret:

```powershell
node --version
php --version
node --test final-frontend/tests/*.test.js
npm --prefix final-frontend run build
Get-ChildItem final-api,tests -Recurse -Filter *.php | ForEach-Object { php -n -l $_.FullName }
php -c <private-ini> tests/device_outcome_check.php

$env:NO1_TEST_DSN='mysql:host=127.0.0.1;port=<private-db-port>;dbname=final_course_t4_b03;charset=utf8mb4'
$env:NO1_TEST_USER='<private-disposable-db-user>'
# Đặt NO1_TEST_PASS riêng; config API-copy phải dùng cùng DB/credentials.
$env:NO1_TEST_BASE_URL='http://127.0.0.1:<cgi-port>/app/controller/devices.php'
$env:NO1_TEST_BASE_URL_2='http://127.0.0.1:<second-worker-port>/app/controller/devices.php'
$env:NO1_CHECK_10X2M='1'
$env:NO1_CHECK_413='1'
$env:NO1_TEST_POST_LIMIT_BYTES='25165824' # chỉ profile post24M
php -c <private-ini> tests/device_multi_image_check.php <api-copy>
php -c <private-ini> tests/device_create_edit_check.php <api-copy>
php -c <private-ini> tests/b02_edge_check.php <api-copy>
php -c <private-ini> tests/history_check.php <api-copy>
php -c <private-ini> tests/upload_check.php

# Sau khi chuẩn bị User DB/copy/server riêng đúng guard:
$env:NO1_TEST_DSN='mysql:host=127.0.0.1;port=<private-db-port>;dbname=final_course_t4_c02;charset=utf8mb4'
$env:NO1_TEST_API_URL='http://127.0.0.1:<user-worker-port>/app/controller'
php -c <private-ini> tests/user_device_search_check.php

$env:NO1_PLAYWRIGHT_MODULE='<external-playwright>/index.mjs'
$env:NO1_CHROME_PATH='<installed-chrome>/chrome.exe'
$env:NO1_BROWSER_URL='http://127.0.0.1:<frontend-port>'
$env:NO1_BROWSER_API='http://127.0.0.1:<device-api-port>/app/controller/'
$env:NO1_SCREENSHOTS='<private-evidence-dir>'
node final-frontend/tests/device-multi-image-edit.browser.mjs
node final-frontend/tests/device-create-edit.browser.mjs
```

5. Chụp desktop/mobile/keyboard chỉ seed giả, che cookies/token/password/path private. Cuối lượt đối chiếu baseline rows/seed file hashes, generated files/refs, fixture tags/triggers/session; cleanup chỉ thứ suite sở hữu, không reset AUTO_INCREMENT hoặc xóa dữ liệu người khác. Ghi riêng mọi skip/failure và giới hạn (PDO/mock injection không là physical crash/disconnect; MariaDB không là Oracle MySQL).

## Rà soát tài liệu — 01/01/2027 UTC+7

Đã đối chiếu inventory **45 Markdown tracked** và phân loại các tham chiếu No10/T5-B02/#63/No9/#62/PR73/delete IDs/NC chưa làm trên README, PROGRESS, DB/fixture, API/client/auth/upload/setup/shell/handoff, checkpoints T2/T4/T5 và requirements. Requirements MD/HTML/phân công, mail/reminder và fixture/starter guides không đổi yêu cầu hoặc nghiệp vụ B02 nên giữ nguyên; checkpoint T4/B01/C03 chỉ thêm boundary/cross-reference để bảo toàn lịch sử. Các thay đổi code/tests và GitHub metadata chỉ trong phạm vi B02; không đổi yêu cầu gốc hoặc trạng thái feature khác.

Validation docs-only: local-target/line-anchor checker trên 45 Markdown xác minh **1315 local targets,78 line anchors,0 failure** (six explicit B02 section-anchor references đã đối chiếu ở lượt docs trước); `git diff --check -- '*.md'` PASS. Đây là kiểm tra liên kết/whitespace tài liệu, **không** là test nghiệp vụ, CI HEAD, kiểm mọi heading lịch sử/link ngoài hoặc smoke mới B01/B02. Actual runtime/test có bằng chứng riêng tại mục4; review/CI/merge/Closed không suy từ kiểm tra links.

## 6. Checklist triển khai và remaining acceptance gates

- [x] No10 tải mọi ảnh hợp lệ đúng thứ tự; thêm/xóa riêng, no-op giữ ảnh, final1–10/2MiB.
- [x] Strict owned/current delete IDs và persisted count/order dưới khóa; không tin client, không mất invariant khi chờ lock.
- [x] Retained nguyên ID/order/gap, new nối original max+1; xóa primary chọn ảnh đầu còn lại; không thêm reorder.
- [x] Ba bước validate read-only/confirm/Sửa lại giữ draft/File/chọn xóa; text+ảnh transaction, borrowed409 và parent→device protocol.
- [x] Known rollback new-only/refcheck, unknown preserve/reconcile/no replay; old unlink sau known commit, read-side/BB tương thích.
- [x] Docs/checklist/handoff đồng bộ; #63 và lát cắt NC #69 đã cập nhật theo bằng chứng, `Closes #63` trong PR79. Không tick nghiệm thu ALL01 hoặc tự gỡ blocked #69.


- [x] Actual HTTP993/writer2781/edge378/History135/User1248/outcome28+70/upload48/auth46/unit197/browser34+66/build82/PHP72lint có source `bd45b6b`, runtime/profile/lệnh/giới hạn; không lấy số B01/T4 thay rerun.
- [x] Desktop/mobile/keyboard và fault/session/race/unknown có bằng chứng ở mục4; PDO injection và transport probes được ghi đúng giới hạn.
- [ ] Reviewer phản hồi thực tế được liên kết/xử lý; không biến COMMENTED thành APPROVED hoặc tự nhận review mới.
- [x] Required PHP lint + Frontend build **SUCCESS2/2 trên `8103896b9de31a68e33b0d3974b8ac0643234bda`**, [run53087381876](https://github.com/Nanromii/team_16_no_1/actions/runs/53087381876); GitHub nhận `Closes #63`. Commit chỉ cập nhật hồ sơ CI này phải kiểm riêng sau push: exact HEAD/run cuối ghi tại [PR79 checks](https://github.com/Nanromii/team_16_no_1/pull/79/checks) và comment hoàn tất, không suy từ xanh của8103896.
- [ ] PR79 merge → smoke **exact merged main** có nguồn → #63 Closed và checklist đủ mới Completed. Không tự merge/đóng issue trong yêu cầu commit/push này.
- [ ] Người sở hữu GitHub đối chiếu body #62 stale final acceptance theo evidence; không tự tạo số smoke hoặc thay lịch sử để tick ô.
