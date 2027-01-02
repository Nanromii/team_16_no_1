# API client Vue dùng chung — T2-C01

> **Hiện trạng T5 — cập nhật CSV 02/01/2027 UTC+7:** [T5-B02 #63 / PR79](<checkpoints/t5-b02-device-multi-image-edit.md>) **đã triển khai và merge main `bd66fb1`**, không còn chờ merge; kết quả/giới hạn trước merge tại checkpoint B02, chưa xác minh smoke exact-main mới trong lượt docs này, không tự suy Completed/#63 Closed. [T5-C01 #60](<checkpoints/t5-c01-admin-overview.md>) Completed (PR70/main `1297af4`, #60 Closed). [T5-B01 #62](<checkpoints/t5-b01-device-multi-image-create.md>) đã merge PR73/main `db79eeb`, #62 Closed. [T5-C02 #65 / PR71](<checkpoints/t5-c02-borrow-popup-multi-image.md>) **Completed**: PR71 merged main `8680a90`, #65 Closed; review A COMMENTED đã xử lý, CI HEAD/main SUCCESS và smoke exact-main25unit+59outcome PASS. C04 đã merge kỹ thuật PR72/main `0005cb6`, nhưng live inbox/triển khai chưa nghiệm thu; #67 đã Closed thủ công (không đồng nghĩa Completed); không bật lịch/gửi thật. [T5-C03 #66](<checkpoints/t5-c03-return-popup-multi-image.md>) **Completed**: PR76 merged main `703efc4`, #66 Closed; A review COMMENTED đã xử lý. CI exact HEAD794c21f/main703efc4 SUCCESS2/2; smoke mới exact-main **29loan unit+70outcome+36return-popup PASS** (không lấy full regression trước merge làm smoke mới). No15/profile [#59 OPEN](https://github.com/Nanromii/team_16_no_1/issues/59) **In Progress**, đã triển khai trên [PR77 OPEN](https://github.com/Nanromii/team_16_no_1/pull/77), chưa có trên main. B đã nhận xét qua PR comment (không có GitHub review/APPROVED): không có blocker chức năng; yêu cầu dọn trailing whitespace và xác nhận runtime CI, không phải APPROVED. Còn chờ CI HEAD cuối, merge, CI/smoke main và #59 Closed; bằng chứng audit mới xem [checkpoint No15](<checkpoints/t5-a01-user-profile.md>). CSV **T5-B03 #64 đã triển khai trên [PR80 OPEN](https://github.com/Nanromii/team_16_no_1/pull/80), In Progress, chưa merge/Completed**; [audit và checklist](<checkpoints/t5-b03-history-csv.md>). NC khác giữ trạng thái riêng. Kết quả T2/T4 bên dưới là lịch sử, không phải rerun T5.

> **T5-B01 — 30/12/2026:** không đổi singleton client. No9 tạo `FormData`, `append("images[]", file)` theo thứ tự1–10ảnh (hoặc `image`1ảnh cũ), không tự đặt Content-Type; `errors.images` chứa vị trí1-based. Detail/create có `images[]`, list chỉ `image`. [Contract](<api-contract.md>) / [test337HTTP/66browser](<checkpoints/t5-b01-device-multi-image-create.md>);413/422 giữ draft, final unknown khóa writer/không replay. Đây là snapshot B01; No10 B02 nay đã merge PR79/main `bd66fb1`, xem mục B02 cuối guide; chưa xác minh smoke mới.

> **Hiện hành 30/12/2026 UTC+7:** [T5-C01 #60](<checkpoints/t5-c01-admin-overview.md>) Completed/main1297af4, #60 Closed. [T5-C04 #67](<checkpoints/t5-c04-overdue-reminder.md>) **đã merge kỹ thuật, In Progress nghiệm thu**: [PR #72](https://github.com/Nanromii/team_16_no_1/pull/72) merged main`0005cb6`; A review COMMENTED, CI HEAD/main SUCCESS2/2, smoke exact-main **65 reminder +15 CLI/HTTP PASS**. **Live inbox chưa nghiệm thu; #67 Closed thủ công, live acceptance chưa đủ/chưa Completed; không bật lịch/gửi thật.** [Runbook](<overdue-reminder.md>). Các snapshot T2/T4/T5/B01, số test và checkbox lịch sử bên dưới giữ đúng thời điểm; không phải rerun hoặc trạng thái C04 hiện tại.
Client: [api.js](<../final-frontend/src/services/api.js>), native `fetch`, không thêm dependency. Dùng singleton mặc định để A/B/C chia sẻ CSRF token trong bộ nhớ. Không tạo wrapper riêng, không lưu token/cookie/mật khẩu vào localStorage hoặc log.

## 1. Base URL, GET và query

Mặc định `http://127.0.0.1:8000/app/controller`. Có thể đặt `VITE_API_BASE_URL` trong môi trường Vite hiện tại rồi khởi động lại/build lại; giá trị là URL đầy đủ, kết thúc ở `/app/controller`, không phải một endpoint. Local dùng frontend `http://127.0.0.1:5173` và backend cùng host `127.0.0.1`, không trộn `localhost`; không đổi CORS.

```js
import api, { ApiError } from './services/api.js' // Điều chỉnh đường dẫn theo component.

const result = await api.get('announcement.php')
// result giữ đủ success, code, message, data, errors.
const { items, pagination } = result.data // Sample mặc định 5, client không tự đặt per_page.

await api.get('devices.php', {
  q: 'máy chiếu', page: 1, per_page: 10, available_flags: [1, 0],
  loan_statuses: ['free', 'borrowed'],
})
// available_flags[]=1&available_flags[]=0; loan_statuses[]=free&loan_statuses[]=borrowed

// No16 T4-C02 #39 đã merge PR44/main92efc8f; User hoạt động, không gửi user_id/available_flags.
await api.get('user_devices.php', {
  q: 'máy chiếu', loan_statuses: ['borrowed'], mine: 1, page: 1, per_page: 10,
})
// Mảng rỗng [] được serialize bằng bỏ key = mọi tình trạng. GET không cần CSRF.
```

Tên endpoint là tên tệp `.php`, không có `/` đầu, URL ngoài hoặc `?query` gắn sẵn. Truyền query bằng object riêng; giữ `snake_case`, dùng string/number hoặc array string/number; flag là `0`/`1`, không boolean. `null`/`undefined` được bỏ qua, chuỗi rỗng được giữ. GET không có body/CSRF và không tự mở session; module import không gọi mạng. Các endpoint ví dụ T2/T4 nay đã wired/main; ví dụ chỉ minh họa cách gọi, không chứng minh test mới/Completed. No15/profile T5 đã triển khai trên PR77 OPEN/#59 OPEN/In Progress, chưa merge; xem hướng dẫn No15 cuối tài liệu và [checkpoint](<checkpoints/t5-a01-user-profile.md>); `dashboard.php` đã được ghép vào Home Admin trên PR #70/T5-C01, đã merge main1297af4/#60 Closed. GET này không có query/CSRF; quyền do server kiểm tra.

## 2. JSON, FormData và xóa

```js
const input = { step: 'create', code: 'MC', name: 'Máy chiếu', max_hours: 8, description: '' }
await api.post('device_types.php', input)
await api.put('device_types.php', { ...input, step: 'validate' }, { id: 21 }) // No7: chỉ đọc
await api.put('device_types.php', { ...input, step: 'update' }, { id: 21 }) // No7: validate lại, no-op cũng 200
await api.delete('device_types.php', { id: 21 })

const form = new FormData()
form.set('step', 'create')
form.set('name', name)
form.set('building', building)
form.set('description', description)
form.set('avatar', selectedFile) // File do form của B giữ, không phải upload giả.
await api.post('classrooms.php', form)
form.set('step', 'update')
await api.post('classrooms.php', form, { id: 21 }) // Multipart sửa vẫn POST, không PUT.
```

- No7/T4-C01 đã merge PR43/main19a954f; ID chỉ nằm query, không gửi `id`/audit/`device_count` trong body. 409 khóa mã/lock conflict cần đọc lại; mất response update là kết quả chưa xác định, không retry PUT. Form dùng `syncSession` chung với App/login/logout, không gọi refresh song song riêng.
- JSON body phải là object; client đặt `Content-Type: application/json`, không tự đổi kiểu field.
- FormData chỉ nhận ở POST; client không đặt `Content-Type` để browser tự tạo boundary. Không method override/PATCH.
- Tất cả request gửi `credentials: 'include'`. DELETE không có body. POST không truyền body dùng `{}` (ví dụ logout).
- Tạo trả envelope 201, cập nhật/đọc trả 200, xóa có thể trả 200 + `data: null`. Body rỗng/204 của nghiệp vụ là lỗi, không giả thành công; OPTIONS 204 do browser/PHP xử lý.

## 3. Session/CSRF — A tích hợp

`api.refreshSession()` gọi GET `session.php`, giữ `data.csrf_token` trong bộ nhớ và trả **nguyên envelope** để tầng gọi dùng `authenticated`, `role`, `account`. Cookie HttpOnly do browser quản lý; CSRF không phải token xác thực. Nếu chưa có token, request ghi đầu tiên tự đọc session trước; GET bình thường không làm việc này.

`GET session.php` có từ [T2-A01](<auth-integration.md>); `login.php`/`logout.php` đã triển khai trong [A02](<checkpoints/t2-a02-login-logout.md>). Ví dụ mức thấp sau minh họa hợp đồng; trong app dùng [authSession.js](<../final-frontend/src/services/authSession.js>) để đồng bộ cả role/account/CSRF và tránh race:

```js
const session = await api.refreshSession() // Có thể chưa login: account/role null, vẫn có token.
// Sau khi người dùng nhập form:
await api.post('login.php', { login, password }) // Dùng token guest; login không phải trả token.
const signedIn = await api.refreshSession() // Đọc token mới sau login thành công.
// Khi người dùng yêu cầu logout:
await api.post('logout.php') // Dùng token hiện tại.
const signedOut = await api.refreshSession() // Đọc token guest mới sau logout thành công.
```

Client C01 không tự triển khai Auth/Login; A02/A03 hiện đã cung cấp lifecycle đó. Tầng gọi phải `await refreshSession()` sau login/logout trước khi gửi thao tác ghi tiếp theo; không lấy token từ response login. Reload trang làm mất token trong bộ nhớ; lần ghi tiếp theo sẽ đọc session lại. Refresh thất bại không giữ token cũ và không cho request ghi đang chờ đi tiếp. Lỗi login không tự đọc lại session, logout hoặc retry.

## 4. Lỗi cho UI

```js
try {
  await api.post('device_types.php', input)
} catch (error) {
  if (!(error instanceof ApiError)) throw error // Sai cách gọi client: TypeError.
  message.value = error.message
  fieldErrors.value = error.errors // Luôn object; 422 dùng đúng tên field.
  // error.status: HTTP thực tế (0 khi lỗi mạng); code/data giữ theo envelope hợp lệ.
  // error.kind: 'http', 'network' hoặc 'response' (JSON rỗng/hỏng/sai contract).
}
```

Client giữ message/field errors của HTTP 403/404/405/409/413/415/422/500 và các lỗi envelope hợp lệ khác. Tầng gọi phân biệt bằng status/field, **không so sánh câu thông báo để quyết định quyền**. Không tự logout mọi 403: đó có thể là sai quyền, phiên hết hiệu lực, CSRF hoặc sai thông tin login. Nếu cần xác minh phiên/token, tầng gọi chủ động `await api.refreshSession()`, dùng trạng thái session và lỗi theo contract; yêu cầu người dùng xác nhận lại thao tác ghi. Client **không retry** request ghi, không điều hướng hay thay đổi quyền.

### Tổng quan Admin — T5-C01 / PR #70

[State tổng quan](<../final-frontend/src/composables/adminOverviewState.js>) gọi `api.get('dashboard.php')` sau guard/session của shell. Client chung chỉ xác minh envelope; state kiểm projection trước render: timestamp/UTC+7, đủ sáu count nguyên không âm, `overdue_items` là mảng tối đa5 và đủ field lồng nhau/ID/duration. Response200 thiếu/sai field thành `ApiError` với `kind: 'response'`, ẩn toàn bộ KPI/bảng cũ, báo lỗi và cho **Tải lại** chủ động; không ép dữ liệu lỗi thành0, tự refresh phiên hay retry. 403 vẫn đi nhánh kiểm tra phiên riêng, dispose/latest-request không đổi. [Contract](<api-contract.md>) / [regression và giới hạn](<checkpoints/t5-c01-admin-overview.md>). Không thêm wrapper/dependency hoặc sửa client chung.

## 5. Kiểm thử và bàn giao

Dùng Node **26.14.0** theo [môi trường](<development-setup.md>), từ thư mục frontend:

```bash
node --test tests/api.test.js
npm ci --no-audit --no-fund
npm run build
```

[Tests](<../final-frontend/tests/api.test.js>) dùng native Node test runner, fetch mock và [response fixtures](<../final-frontend/tests/fixtures/api.js>) guest/admin/user đúng public account theo [contract](<api-contract.md#L101-L139>). Dữ liệu fixture không được gắn vào UI, không phải auth/server giả. `createApiClient({ baseUrl, fetchImpl })` chỉ giúp test cô lập; ứng dụng dùng singleton mặc định.

[Smoke announcement](<../final-frontend/tests/announcement.smoke.js>) chỉ GET, chạy với PHP local và DB seed 12 announcement có sẵn theo [thiết lập](<development-setup.md#L91-L113>):

```bash
node tests/announcement.smoke.js
```

Không gọi session trong smoke, không import lại/ghi DB, không đổi sample/default5 hoặc bỏ quyền để thử. A đã review cách dùng, vòng đời token và fixtures trên PR #15. Theo xác nhận của chủ repo tại checklist #10, B đã nhận hướng dẫn JSON/FormData. Xem [kết quả trước và sau review](<checkpoints/t2-c01-api-client.md>).

## 6. C03 — mượn/trả đã merge và hồi quy đạt

[State C03](<../final-frontend/src/composables/loanState.js>) dùng singleton client + `syncSession` chung trước GET/POST; không wrapper/network dependency mới. `GET borrow_options.php?device_id=…`, `GET return.php?transaction_id=…`; POST FormData một `image`, field theo [contract](<api-contract.md#11-t4-c03-40-—-mượn-và-trả>). Không gửi user_id/returned_date, không retry POST. 422 giữ draft/File trong bộ nhớ;403 dọn protected data/draft và kiểm phiên;404/409 yêu cầu đọc lại. Mạng/500/envelope sau POST = **kết quả chưa xác định**, khóa writer và cho đọc lại/list, không tự phát lại. Unmount/logout/đổi identity vô hiệu response cũ và revoke preview URL.


## 7. ALL01 — client không che kết quả ghi chưa xác định

**Hiện hành T4 — 26/12/2026:** [PR #56](https://github.com/Nanromii/team_16_no_1/pull/56) đã merge main **`02ba1db`**, #41 **Closed**; CI HEAD6f03b6f và main/run51942550228 SUCCESS. Đã kiểm riêng exact-main02ba1db: **2641 HTTP/PDO +49 browser PASS**. Không còn blocked/chờ PR/merge T4. PR56 không có review mới (`reviews=[]`), không ghi giả A APPROVED. **Tại snapshot T4 ngày26/12, T5 chưa triển khai.** Tổng quan Admin sau đó đã merge PR70/main1297af4 và #60 Closed; popup mượn T5-C02 sau đó Completed qua PR71/main `8680a90`/#65 Closed; No15/profile, đổi mật khẩu và NC khác chưa làm.

Native fetch client không tự retry POST/PUT/DELETE. Sau unknown final write, UI phải vô hiệu writer/đọc lại trước xác nhận mới, không chỉ thay câu báo lỗi rồi cho cùng action bấm lại vô hạn. Rollback DB không thể suy từ mất response,500 hoặc `inTransaction()` false. Các form Classroom/Device/Loan/Register phải xử lý lifecycle riêng theo source thực tế, dùng chung authSession để reverify; không phát lại writer tự động sau CSRF refresh.

Unit144 là baseline trước fixes; accounts+nav30/allfrontend152 là rerun snapshot ALL01 mới, không kế thừa số cũ; final frontend sau Register FE guards153/153 và build79modules đã PASS; backend/browser khác theo sổ PROGRESS. Browser injections fault/delay kiểm client behavior, không chứng minh network disconnect/DB outage thật.


**Sổ kết quả hiện hành:** T4 đã main qua PR56/#41 Closed và có postmerge smoke riêng. Kết quả trước merge giữ đúng lượt tại PROGRESS; không còn ghi các suite final đã đạt là đang chạy. Không suy ra review mới hoặc T5 hoàn tất.

**Chốt kết quả ALL01 trước merge:** PHP62 lint, frontend153/153, build79 modules; A02101/A0390/mail71, No4230/fault42/browser36, No7644/browser34, No161248/browser39, C03427/browser28, B03final2789 có CGI413/browser49, History135/browser28 và Accounts13 đều PASS. Không cộng các lượt/intermediate; không gọi inbox21–23/12 là mail live mới26/12. Postmerge main02ba1db2641 HTTP/49 browser có nguồn riêng.

## T5-C02 — gọi mượn nhiều ảnh, giữ API BB

Đã có trên main qua PR71/`8680a90`, #65 Closed/Completed; review A đã xử lý. Phạm vi C02 lúc chốt chỉ bật `multipleImages` cho modal mượn. C03 trên branch nay bật cho cả modal trả; **hai route BB** vẫn gửi `image`, giữ cả lỗi validate/save-time `errors.image`; [mở rộng C03](<checkpoints/t5-c03-return-popup-multi-image.md>). [CI/smoke/checklist](<checkpoints/t5-c02-borrow-popup-multi-image.md#10-chốt-sau-merge--30122026>).

```js
const form = new FormData()
for (const file of selectedFiles) form.append('images[]', file)
form.set('device_id', String(deviceId))
form.set('classroom_id', String(classroomId))
form.set('start_transaction_plan', startUtc7)
form.set('end_transaction_plan', endUtc7)
form.set('borrow_note', note)
await api.post('borrow.php', form) // Singleton/CSRF/credentials/boundary như cũ.
```

Không gửi `image` đồng thời, không gửi user_id/audit.1–5file≤5MiB, lỗi `images`/`images.<index>` giữ File/draft trong memory. API client không retry. Response201 principal projection thêm `borrow_images`, vẫn giữ `borrow_image` ảnh đầu cho BB. Popup dùng state chung với route BB; unknown khóa submit/Cancel/×/Escape/backdrop, chỉ có **Đối soát danh sách** bỏ draft và GET lại, không POST cũ. Logout/identity/unmount bỏ dữ liệu+objectURL, stale response không phục hồi form. [Contract](<api-contract.md#14-t5-c02-65--popup-mượn-và-nhiều-ảnh>) và [ma trận C02](<checkpoints/t5-c02-borrow-popup-multi-image.md>).

## T5-A01 — No15 trên PR77 OPEN (chưa merge main)

Dùng singleton client, không wrapper/endpoint upload mới. `api.get('my_profile.php')` **không query** trả `{email,name,avatar,introduction}`. Lưu trực tiếp bằng `api.post('my_profile.php', formData)` với `name`, `introduction` và tùy chọn `avatar`; không `step`, `id`, `email`, không tự đặt Content-Type. Đổi mật khẩu dùng `api.post('change_password.php', {current_password,password,password_confirmation})` JSON, không query/trim mật khẩu; thành công200 `data:null`.

[State No15](<../final-frontend/src/composables/profileState.js>) khóa chéo **cả hai form** trong toàn bộ write + session-refresh, vô hiệu response sau dispose/403. Sau lưu hồ sơ hoặc đổi mật khẩu gọi `syncSession()` chung để cập nhật Header/CSRF; server giữ `logged_in_at`, đổi mật khẩu xoay session ID + token nhưng giữ đăng nhập.422 giữ draft hợp lệ;403 dọn mật khẩu/File/preview và xác minh phiên; network/5xx/sai projection sau ghi khóa cả hai writer, bỏ File hoặc mật khẩu, **không replay POST**. GET tải lại hồ sơ chỉ đối soát profile, không mở khóa password-unknown hoặc phục hồi CSRF đã xoay; password-unknown cần full reload/đăng nhập lại. Session-refresh thất bại sau ghi cũng khóa cả hai writer, yêu cầu reload trước thao tác tiếp. Không lưu password/File/token vào browser storage. B đã nhận xét qua PR comment (không có GitHub review/APPROVED); final HEAD CI/merge/main CI+smoke/Closed còn chờ; [bằng chứng audit mới](<checkpoints/t5-a01-user-profile.md>).

## T5-C03 — multipart trả và đối soát

Không đổi singleton client, CSRF hoặc fetch retry. Modal Trả gửi `FormData`: `transaction_id`, `return_note`, `append('images[]', file)` theo thứ tự1–5; không `user_id/device_id/returned_date` và không trộn `image`. Route BB vẫn `image`. GET return chỉ own-open; response200 thêm `return_images` ordered bên cạnh alias `return_image`, giữ `borrow_images`. `errors.images`/`images.<index>` giữ Files/note khi known rejection;500/network/malformed sau POST khóa cả resend và đóng, đối soát chỉ GET list, không phát lại. Identity/unmount dọn File/objectURL, stale read/write không phục hồi; [C03 matrix](<checkpoints/t5-c03-return-popup-multi-image.md>).

## T5-B02 — No10 multi-image edit, PR79 đã merge main `bd66fb1` (01/01/2027 UTC+7)

Không đổi singleton/fetch/CSRF. Form sửa giữ `id` ở query; `FormData` text/step như BB, dùng `append('delete_image_ids[]', String(id))` cho từng ảnh chọn xóa và `append('images[]', file)` cho từng **file mới** theo thứ tự. Bỏ key khi không có mục; không gửi `delete_image_ids[]=` làm list rỗng, không gửi count/sort_order/path. Không cả hai = no-op ảnh, giữ collection; server tính retained+new1–10. Legacy `image` thay primary không trộn new/delete mode; replacement khi có10ảnh không phải thêm ảnh thứ11. Cả validate/update phải cùng admission.

Validate chỉ đọc200 `{valid:true}`; ba bước giữ File/delete selection/draft khi Sửa lại/known rejection. `403` dọn protected state và đồng bộ phiên; `404/409` yêu cầu đọc lại, không POST retry. Network/500/malformed sau final update khóa resend/đối soát; refresh CSRF không phát lại writer. Identity/unmount dọn File/objectURL, stale response không phục hồi draft. [Contract](<api-contract.md#17-t5-b02-63--nc-no10-thêmxóa-riêng-ảnh-thiết-bị-pr79>) / [matrix và lệnh](<checkpoints/t5-b02-device-multi-image-edit.md>): đã merge main `bd66fb1`, chưa xác minh smoke mới/Completed; kết quả kiểm thử và giới hạn theo checkpoint B02, không suy smoke sau merge từ test trên PR.


## T5-B03 — tải CSV qua client chung (PR80 OPEN)

Dùng `await api.download('history_csv.php', {device_q, borrower_q, overdue: '1'})`, không `api.get()` JSON và không điều hướng URL trực tiếp. Kết quả `{blob,filename}` chỉ hợp lệ khi content-type CSV và attachment filename timestamp đúng; cookie include, GET không CSRF/retry/bootstrap. CORS endpoint expose Content-Disposition để JS đọc đúng tên server (không fallback tên sai). Lỗi HTTP giữ status/message/errors cho UI; network/body bị ngắt là ApiError/network, HTML/JSON success/metadata sai là response error; không tạo blob download giả.

[History state](<../final-frontend/src/composables/historyState.js>) snapshot **draft filters** theo No11 §2.1, không gửi page/per_page và không thay applied preferences của list. 403 dùng chung đường xóa protected rows/count và chặn pending GET; nút kiểm phiên gọi shell. Đổi identity/logout/unmount bỏ kết quả pending. [saveDownload](<../final-frontend/src/services/saveDownload.js>) click anchor rồi dọn element/revoke URL trễ cho browser nhận file. [Tests/matrix/giới hạn](<checkpoints/t5-b03-history-csv.md>); PR80 chưa merge/Completed.
