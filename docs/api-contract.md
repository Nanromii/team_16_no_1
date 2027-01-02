# Hợp đồng API dùng chung — No1

> **Hiện trạng 02/01/2027 (UTC+7):** toàn bộ feature BB đã có trên main, gồm No15 qua PR77/main `1dfcb7f`/#59 Closed và Tổng quan qua PR70/#60 Closed. T5-ALL01 #69 đang kiểm chứng tích hợp/hồ sơ, **chưa Completed** trước review/CI/merge/smoke/Closed. CSV PR80 đã merged main `99ed16d`/#64 Closed; không còn PR77/80 OPEN. Batch #61 đã triển khai trên [PR84](https://github.com/Nanromii/team_16_no_1/pull/84), In Progress review/test/docs, chưa merge/smoke main/Closed; live inbox #67 vẫn thiếu (Closed thủ công không đủ nghiệm thu). Viewer PR83 đã merge main `ad473d7`, #68 Closed; không nhận smoke mới của viewer trong lượt batch này. [Ma trận trạng thái, kết quả mới và giới hạn](<checkpoints/t5-final-acceptance.md>). Nghiệm thu sau toàn bộ NC theo [T5-ALL02 #81](https://github.com/Nanromii/team_16_no_1/issues/81), không chặn BB.

> **T5-B01 — 30/12/2026:** mục13 là hợp đồng No9 hiện hành trên PR73: `images[]`1–10ảnh hoặc `image`1ảnh; No10 nay có thêm/xóa riêng ảnh qua PR79/main `bd66fb1`, giữ BB tương thích; xem mục17. [Kết quả337HTTP/66browser và hồi quy](<checkpoints/t5-b01-device-multi-image-create.md>) đã chạy runtime pin. PR73 đã merge main `db79eeb` / #62 Closed; các snapshot T4/T5-C01 bên dưới không phủ nhận phần B01 này.

> **Snapshot lịch sử 30/12/2026 UTC+7 (trạng thái mới xem đầu tài liệu):** [T5-C01 #60](<checkpoints/t5-c01-admin-overview.md>) Completed/main1297af4, #60 Closed. [T5-C04 #67](<checkpoints/t5-c04-overdue-reminder.md>) **đã merge kỹ thuật, In Progress nghiệm thu**: [PR #72](https://github.com/Nanromii/team_16_no_1/pull/72) merged main`0005cb6`; A review COMMENTED, CI HEAD/main SUCCESS2/2, smoke exact-main **65 reminder +15 CLI/HTTP PASS**. **Live inbox chưa nghiệm thu; #67 Closed thủ công, live acceptance chưa đủ/chưa Completed; không bật lịch/gửi thật.** [Runbook](<overdue-reminder.md>). Các snapshot T2/T4/T5/B01, số test và checkbox lịch sử bên dưới giữ đúng thời điểm; không phải rerun hoặc trạng thái C04 hiện tại.

## 1. Phạm vi và quy ước nền

**Hiện hành T4 — 26/12/2026:** [PR #56](https://github.com/Nanromii/team_16_no_1/pull/56) đã merge main **`02ba1db`**, #41 **Closed**; CI HEAD6f03b6f và main/run51942550228 SUCCESS. Đã kiểm riêng exact-main02ba1db: **2641 HTTP/PDO +49 browser PASS**. Không còn blocked/chờ PR/merge T4. PR56 không có review mới (`reviews=[]`), không ghi giả A APPROVED. Đây là baseline T4. **T5-C01 #60 (28/12):** Tổng quan Admin đã triển khai/kiểm thử trên branch `feat/t5-c01-admin-overview`, đã có review A COMMENTED, đã merge PR70/main1297af4 và #60 Closed; xem [checkpoint](<checkpoints/t5-c01-admin-overview.md>). No15/profile và đổi mật khẩu đã main qua PR77/#59 Closed; contract tại mục18, [bằng chứng hậu merge No15](https://github.com/Nanromii/team_16_no_1/issues/59#issuecomment-8275446133). NC khác theo các mốc riêng bên dưới; `dashboard.php` đã có trên main qua PR70.

Nguồn ưu tiên: [phân công BB/NC](<requirements/assigne_list.md#L48-L92>) → [đặc tả No1](<requirements/No1_muon_tra_thiet_bi.md>) → [PHP starter](<../final-api/app/common/api.php>). Một ảnh và trang Vue riêng là đủ BB; popup/nhiều ảnh/CSV/cron là NC, không được biến thành điều kiện bắt đầu làm việc.

### URL và phân lớp

- Backend base local: `http://127.0.0.1:8000`.
- API base: `/app/controller`; endpoint là tệp `.php`, không giả định rewrite/REST router.
- Chi tiết bản ghi dùng query `?id=123`; tên query/body dùng `snake_case` khớp DB.
- Tên tệp được chốt trong bảng endpoint; tên lớp PHP `XxxController`, `XxxModel`, Model nhận PDO và không đọc `$_GET`/gửi JSON; Controller kiểm tra method/input/quyền và gọi Model theo starter.
- Không để browser truy cập trực tiếp Model/helper. Mỗi endpoint gọi `api_init()` trước output. Không HTML redirect trong JSON API: Vue xử lý chuyển trang theo HTTP status.
- GET chỉ đọc, POST tạo/hành động, PUT cập nhật JSON, DELETE xóa. Multipart dùng POST riêng cho tạo/sửa vì PHP không tự điền `$_FILES` cho PUT. Không dùng PATCH hoặc `X-HTTP-Method-Override`; CORS starter không khai báo chúng.

## 2. Kiểu dữ liệu và request

| Loại | Quy định |
|---|---|
| JSON request | `Content-Type: application/json`; object, tối đa 1 MiB theo `read_json_body()` |
| Multipart | `FormData`; browser tự đặt boundary, không tự set Content-Type; file gửi qua tên field quy định |
| ID | Số nguyên dương; `id`, khóa ngoại không nhận float/boolean/array. Query/form là chuỗi decimal; JSON là integer |
| Flag | JSON integer 0/1; query/form chuỗi `0`/`1`; status user là 0/1/2, không trộn boolean/nhãn tiếng Việt |
| Chuỗi | UTF-8, trim text (không trim mật khẩu), đếm ký tự bằng `mb_*`, validate theo màn hình; không tự đổi chữ thường của code thành mã hợp lệ |
| Ngày giờ | Chuỗi `YYYY-MM-DD HH:mm:ss`, thời gian địa phương UTC+7; Vue chuyển `datetime-local` sang định dạng này trước gửi; PHP parse nghiêm ngặt, không rollover ngày sai |
| NULL | JSON null tương ứng SQL NULL; chưa trả không gửi chuỗi `Đang mượn` hoặc chuỗi ngày rỗng |
| Audit/secret | Không nhận `created`, `updated`, `returned_date`, `user_id` người mượn từ client; không trả password/hash/activation_token/reset token trong API |

JSON response chuẩn hóa ID/flag/count thành number, `is_mine`/`is_overdue`/authenticated thành boolean, ngày giờ thành string hoặc null; không trả số dưới dạng chuỗi do PDO vô tình fetch. Type public `{id,code,name,max_hours,description,device_count}`; `device_count` là số đếm chỉ đọc, không nhận từ client.

Mỗi kết nối PDO nghiệp vụ đặt `SET time_zone = '+07:00'` trước query dùng ngày giờ. PHP timezone đã có trong `api_init()` nhưng không tự đặt timezone của SQL connection. Thêm lệnh trong Model/Controller phụ trách, **không viết lại starter DB**.

Query tìm kiếm không có/bằng chuỗi rỗng nghĩa là không lọc. Các query chuẩn phải kiểm tra kiểu trước dùng; không interpolate cột/order/limit từ client. Tham số lọc không được hỗ trợ hoặc giá trị không thuộc allowlist trả 422, không âm thầm mở rộng quyền. Từ khóa `q` tối đa 100 ký tự, dùng `search_keyword()`; `%`, `_`, `!` được escape như Model mẫu để tìm ký tự literal. Không `SELECT *` cho bảng tài khoản.

## 3. JSON response — giữ nguyên starter

Tất cả response JSON có đúng lớp vỏ từ `json_response()`; `code` khớp HTTP, `errors` luôn object:

```json
{
  "success": true,
  "code": 200,
  "message": "Đã tải danh sách.",
  "data": {
    "items": [],
    "pagination": {"page": 1, "per_page": 10, "total": 0, "total_pages": 1}
  },
  "errors": {}
}
```

```json
{
  "success": false,
  "code": 422,
  "message": "Vui lòng kiểm tra dữ liệu.",
  "data": null,
  "errors": {
    "name": "Hãy nhập tên phòng học.",
    "building": "Hãy chọn tòa nhà."
  }
}
```

- `data` chi tiết là object; tạo thành công trả 201 + bản ghi public; cập nhật trả 200 + bản ghi public; xóa/hành động không cần payload trả 200 + `data: null`.
- Không chuyển xóa sang 204 vì client đang dùng JSON envelope. Chỉ **OPTIONS preflight** trả 204/body rỗng theo starter.
- Thông báo nghiệp vụ/validate theo tiếng Việt của đề, lỗi hạ tầng starter có thể tiếng Anh. Vue dựa HTTP/`success`/tên field, không so sánh câu thông báo để quyết định quyền.
- Không lộ SQL, stack trace hoặc đường dẫn máy trong response. Không ghi mật khẩu/token vào response/log. Dùng `ApiException` cho lỗi dự kiến; handler gốc ghi đầy đủ Throwable vào log server rồi trả 500 an toàn, vì vậy giữ log local ngoài Git và không đưa ảnh chụp/log thô chứa thông tin nhạy cảm vào hồ sơ công khai.

| HTTP | Khi dùng |
|---|---|
| 200 / 201 | Đọc/cập nhật/hành động thành công / tạo bản ghi |
| 400 | JSON sai cú pháp/không phải object, request không hợp lệ về cấu trúc |
| 403 | Thiếu/sai session vai trò, user không hoạt động, CSRF sai; bám đặc tả user API trả 403 |
| 404 | ID đúng kiểu nhưng không tồn tại/không được phép xem bản ghi đó |
| 405 | Sai method, có `Allow` header từ `require_method()` |
| 409 | Xung đột trạng thái: đang mượn, đã trả, bản ghi có lịch sử không được xóa, thao tác đã được người khác xử lý |
| 410 | Link kích hoạt đã hết hạn; token không tồn tại/đã dùng trả 400 |
| 413 / 415 | Request vượt trần / sai Content-Type |
| 422 | Validate field/ID/phân trang, mã/email trùng, vượt giờ mượn |
| 429 | Chặn gửi quên mật khẩu quá 5 lần/10 phút trong cùng phiên |
| 500 | Lỗi bất ngờ; không hiện chi tiết |
| 502 | Gửi email nghiệp vụ thất bại; rollback/dọn bản ghi theo đặc tả, trả thông báo công khai an toàn |

Không dựa riêng `PDO::rowCount() === 0` để coi cập nhật không thay đổi giá trị là 404; đọc lại/kiểm tra tồn tại như Model mẫu. Với hành động cần thay trạng thái nguyên tử (trả/khóa/reset), rowCount là điều kiện cạnh tranh theo đề.

## 4. Danh sách, lọc và phân trang

- No1 mặc định `page=1`, **`per_page=10`**, chỉ cho **10 hoặc 20**.
- Starter `pagination_params()` mặc định **5**, tối đa **100**; giữ nguyên để API mẫu không đổi hành vi. Controller No1 cần đặt default 10 và kiểm tra allowlist trước/sau khi gọi helper. Không chỉ sửa giao diện trong khi backend vẫn trả 5.
- `page` nguyên dương <= 1,000,000 theo helper. `offset=(page-1)*per_page`; bind LIMIT/OFFSET bằng `PDO::PARAM_INT`.
- `total` đếm đúng bộ lọc trước LIMIT; `total_pages=max(1, ceil(total/per_page))`; trang vượt cuối trả `items: []`, giữ số trang yêu cầu để Vue chủ động quay về trang hợp lệ.
- Tìm/lọc/đổi số dòng reset Vue về page 1. STT=`offset+index+1`.
- Mặc định `id DESC`; quản lý user `created DESC, id DESC`; API mẫu `created_at DESC, id DESC` (không đổi).
- Bộ lọc nhiều lựa chọn: query PHP array, ví dụ `available_flags[]=1&available_flags[]=0`, `loan_statuses[]=free&loan_statuses[]=borrowed`. Không có/chọn cả hai = tất cả; từng phần tử kiểm tra allowlist và loại trùng. Không lấy query chuỗi đơn giả làm array.

Ví dụ danh sách phòng: `GET /app/controller/classrooms.php?building=A5&q=phong&page=1&per_page=10`.

## 5. Session, quyền và CSRF — nền T2 đã nghiệm thu

Không JWT/localStorage token hoặc cơ chế đăng nhập giả để B/C vượt kiểm tra quyền.

1. Đăng nhập dùng `login` (email user/login_id admin) và `password`; tìm user trước, không fallback admin nếu email user có nhưng sai mật khẩu. Chỉ user status 1/admin actived_flag 1 được vào đúng vai trò.
2. Session riêng `$_SESSION['admin']` và `$_SESSION['user']` theo đề. Login thành công regenerate ID; xóa session vai trò còn lại khi chuyển người/role để không giữ hai quyền vô ý. User mỗi request đọc status DB, sai thì hủy session.
3. Cookie PHP session `HttpOnly`, `SameSite=Lax`, strict mode; `Secure` bật khi HTTPS, không bật trên local HTTP khiến browser không gửi cookie. Vue dùng `credentials: 'include'`; không trộn `localhost` và `127.0.0.1` giữa hai dịch vụ.
4. `GET session.php` mở phiên và trả `data: {"authenticated": false, "role": null, "account": null, "csrf_token": "..."}` khi chưa đăng nhập; sau login là true + role/account public. Chỉ endpoint này trả CSRF token (không phải token xác thực), `Cache-Control: no-store` theo starter.
5. Tất cả POST/PUT/DELETE nghiệp vụ (kể cả login/register/quên mật khẩu) gửi header **`X-CSRF-Token`** khớp token session qua `hash_equals()`. Token được tạo bằng `random_bytes()` phía server, không ghi Git/log; đổi token khi login/logout, Vue đọc lại session. OPTIONS không đòi session/CSRF.
6. 403 không có nghĩa mọi lỗi phải logout: Vue đọc trạng thái session nếu cần; lỗi CSRF cần làm mới session token, không retry mù các request ghi.
7. Admin endpoint không nhận session user và ngược lại. `my_profile`, borrow/return lấy chủ thể từ session; ID ngoài quyền trả 404 khi cần tránh lộ dữ liệu.

Đăng nhập sai tài khoản/mật khẩu trả **403**, message chung “Tài khoản hoặc mật khẩu không đúng.”, `errors.login` cùng thông báo; user đúng mật khẩu nhưng chưa kích hoạt/bị khóa trả 403 với thông báo trạng thái theo đề. Thiếu/độ dài field sai trả 422 tại `errors.login`/`errors.password`. Không trả tên bảng, mật khẩu hoặc hash; Vue không coi mọi lỗi 403 của form login là yêu cầu retry/logout vòng lặp.

Hợp đồng bcrypt admin của nhóm ở [quyết định DB](<../database/README.md#L71-L80>); kiểm tra mật khẩu khi đăng nhập thuộc T2-A02, không phải `GET session.php`. Không dùng API mẫu announcement không có auth làm endpoint nghiệp vụ.

## 6. Danh mục endpoint bắt buộc

Tất cả đường dẫn dưới đây tương đối với `/app/controller/`. **Trạng thái triển khai xem mục 9; không suy ra đã chạy chỉ từ bảng hợp đồng.** Cột “trả về” là shape `data` bên trong envelope. Tạo file theo chức năng, không thêm router/framework.

### A — Tài khoản và quyền

| Endpoint / method | Quyền | Input | Trả về / mốc |
|---|---|---|---|
| `session.php` GET | Public | Không | authenticated, role, account, csrf_token; T2 |
| `login.php` POST JSON | Public + CSRF | login, password | role, account; regenerate session; T2 |
| `logout.php` POST JSON | Đã đăng nhập + CSRF | `{}` | null; xóa phiên, T2 |
| `forgot_password.php` POST JSON | Public + CSRF | email | null; cùng message dù email không có/khóa/chưa kích hoạt; chỉ ghi cờ, không gửi mail; T4 |
| `users.php` GET | Admin | id hoặc q, status, reset_requested, page, per_page | chi tiết public hoặc items/pagination; T4 |
| `users.php?id=…` DELETE | Admin + CSRF | Không | null; RESTRICT lịch sử, T4 |
| `user_status.php` POST JSON | Admin + CSRF | id, status (1 hoặc 2) | user public; chỉ đổi 1↔2, không kích hoạt status0; T4 |
| `user_reset_password.php` POST JSON | Admin + CSRF | id | null; chỉ cờ reset1; gửi mail thật, commit/rollback đúng đề; không trả mật khẩu mới; T4 |
| `register.php` POST multipart | Public + CSRF | step=validate hoặc create; email,password,password_confirmation,name,introduction, avatar tùy chọn | validate: `{ "valid": true }`; create: 201 + email/status0; T4 |
| `activate.php` GET | Public, ngoại lệ ghi từ link email | token 64 hex, một lần/hạn24h | `{ "activated": true }` hoặc lỗi 400/410 an toàn; T4 |
| `my_profile.php` GET | User hoạt động | Không có id | email,name,avatar,introduction; T5 |
| `my_profile.php` POST multipart | User + CSRF | name,introduction,avatar tùy chọn | profile public; giữ ảnh cũ khi bỏ trống; T5 |
| `change_password.php` POST JSON | User + CSRF | current_password,password,password_confirmation | null; regenerate session; T5 |

Account public: admin `{id,login_id,role,logged_in_at}`; user `{id,email,name,avatar,role,logged_in_at}`. `logged_in_at` là thời điểm login phiên hiện tại do A lưu trong session (UTC+7), không thay bằng thời gian mỗi request. Profile/admin user detail không có password/token; danh sách admin user có `id,email,name,avatar,status,reset_requested,created`. Có thể có các quyền thao tác được tính từ DB nhưng không trả bí mật hoặc lấy quyền từ body.

Email activation dùng URL frontend `http://127.0.0.1:5173/#/activate?token=...` làm trang hiển thị; Vue gọi GET `activate.php?token=...`. Đường dẫn email localhost trong đặc tả là minh họa; thống nhất base theo môi trường. Không ghi token vào log. Đây là ngoại lệ GET thay đổi trạng thái theo luồng link đề bài, không dùng GET cho khóa/xóa/reset/mượn/trả.

### B — Phòng học, thiết bị, lịch sử

| Endpoint / method | Quyền | Input | Trả về / mốc |
|---|---|---|---|
| `classrooms.php` GET | Admin | id hoặc building,q,page,per_page | phòng hoặc items/pagination; B02, không trộn `id` với lọc; trang vượt cuối giữ `page`, `items=[]` |
| `classrooms.php` POST multipart | Admin + CSRF | step=validate/create, name,building,description,avatar bắt buộc | valid hoặc 201 + phòng; B03 (không thuộc B02) |
| `classrooms.php?id=…` POST multipart | Admin + CSRF | step=validate/update, name,building,description,avatar tùy chọn | 200 `{valid:true}` hoặc phòng sau update; **T4-No4 Completed**, [PR #46](https://github.com/Nanromii/team_16_no_1/pull/46) merged main `d5e0894`, #35 Closed. [Checkpoint No4](<checkpoints/t4-b01-classroom-edit.md>): CI HEAD/main xanh + smoke exact-main22/12 HTTP/DB **212**/Chrome **28** PASS; hồi quy No3 **414**/No2 **52** đạt. Create kèm query ID →422 `errors.id`; no-op update200; ảnh bỏ trống giữ cũ, dọn ảnh cũ sau commit có kiểm tham chiếu, cleanup lỗi log nhưng vẫn200 bản ghi đã lưu (không retry POST). |
| `classrooms.php?id=…` DELETE | Admin + CSRF | Không | B02: 200 `data=null`; 409 nếu có lịch sử; 202 `data={"cleanup":"pending"}` nếu đã xóa nhưng lỗi dọn ảnh, không retry DELETE |
| `devices.php` GET | Admin | id hoặc q,device_type_id,available_flags[],loan_statuses[],page,per_page | thiết bị hoặc items/pagination; No8 GET/DELETE Completed qua PR50/main7c0e67f, #36 Closed, CI/smoke main đạt; [checkpoint](<checkpoints/t4-b02-device-list.md>) |
| `devices.php?suggest_code=1&device_type_id=…` GET | Admin | chỉ hai query trên; ID nguyên dương UINT | 200 `{code}`: prefix hiện tại + max suffix số + 1, không giữ chỗ; B03/PR55 merged, #37 Closed; đã có final ALL01 và smoke sau PR56 merge |
| `devices.php` POST multipart | Admin + CSRF | step=validate/create,code,device_type_id,name,description,available_flag tùy chọn; `image` (1 ảnh, tương thích cũ) **hoặc** `images[]` (1–10 ảnh, T5-B01 `#62`/PR `#73` — merged main `db79eeb`, #62 Closed), cấm gửi cả hai | 200 `{valid:true}` hoặc 201 + thiết bị (kèm `images[]`); BB B03/PR55 merged, #37 Closed; phần nhiều ảnh NC xem [mục 13](#13-t5-b01-—-nc-no9-đăng-ký-thiết-bị-với-nhiều-ảnh-bàn-giao-cho-t5-b02-63--c02) |
| `devices.php?id=…` POST multipart | Admin + CSRF | step=validate/update,code,name,description; type/flag bỏ trống giữ DB. BB tương thích: `image` 0/1 thay primary. PR79/T5-B02 đã merge main `bd66fb1`: `delete_image_ids[]` và/hoặc `images[]` mới, cuối 1–10; không trộn `image` với NC | 200 `{valid:true}` chỉ đọc hoặc thiết bị kèm ordered `images[]`; chỉ đang rảnh, no-op giữ ảnh. BB B03/PR55 merged/#37 Closed; **B02 #63/PR79 merged main `bd66fb1`**, [mục17](#17-t5-b02-63--nc-no10-thêmxóa-riêng-ảnh-thiết-bị-pr79) |
| `devices.php?id=…` DELETE | Admin + CSRF | Không | 200 null; chỉ đang rảnh và không có lịch sử; 202 `{cleanup:"pending"}` nếu DB đã xóa nhưng dọn ảnh lỗi; không retry DELETE. [No8](<checkpoints/t4-b02-device-list.md>) |
| `history.php` GET | Admin | id hoặc device_q,borrower_q,overdue,page,per_page | lượt hoặc items/pagination; No11 read-only Completed qua PR50/main7c0e67f, #36 Closed, CI/smoke main đạt; [checkpoint](<checkpoints/t4-b02-history.md>) |
| `history_csv.php` GET | Admin | device_q,borrower_q,overdue | CSV attachment toàn bộ kết quả khớp History, không nhận page/per_page/id; 13 cột, UTF-8 BOM, `borrow_history_YYYYmmdd_His.csv`, UTC+7; lỗi 403/422/405/500 trả JSON theo hợp đồng, không giả tải CSV. T5-B03 #64 NC No11, không đổi filter/sort History. |

Phòng public: `{id,name,building,description,avatar}`. Thiết bị admin: `{id,code,device_type_id,device_type:{id,code,name,max_hours},name,description,available_flag,loan_status,image}` trên list (không JOIN nhân số); detail/create/update trả thêm **`images: [{id,file_name,sort_order}, …]`** theo `sort_order ASC, id ASC` (T5-B01 `#62`/PR `#73`, merged main `db79eeb`, #62 Closed — xem [mục 13](#13-t5-b01-—-nc-no9-đăng-ký-thiết-bị-với-nhiều-ảnh-bàn-giao-cho-t5-b02-63--c02)); `image` là `{id,file_name,sort_order}` hoặc null, không có path máy. `loan_status` là `free`/`borrowed` suy từ lượt chưa trả, không phải cột trạng thái lưu thêm.

History item: `{id,device:{id,code,name},user:{id,email,name},classroom:{id,name,building},start_transaction_plan,end_transaction_plan,borrow_note,returned_date,return_note,borrow_image,return_image,is_overdue}`. Ảnh lúc trả null nếu chưa trả. Overdue thiếu/rỗng/0 = không lọc; 1 = chưa trả và end<NOW(); bộ lọc T4 này được tái sử dụng nguyên API trong T5-C01. Link `#/history?overdue=1` dùng parser exact cho guard/mount, xóa các từ khóa lưu cũ để count khớp thẻ; F5/back/forward áp lại URL. `#/history?overdue=0` là không lọc; bỏ chọn rồi tìm từ deep link cập nhật URL bằng replaceState, không thêm history entry. Route `#/history` không query giữ preferences cũ theo phiên. Không mở thêm báo cáo.

### C — Loại thiết bị, danh mục cho user, mượn–trả và tổng quan

| Endpoint / method | Quyền | Input | Trả về / mốc |
|---|---|---|---|
| `device_types.php` GET | Admin | id hoặc q,page,per_page | loại hoặc items/pagination; T2 |
| `device_types.php` POST JSON | Admin + CSRF | step=validate/create,code,name,max_hours,description | valid hoặc 201 + loại; T2 |
| `device_types.php?id=…` PUT JSON | Admin + CSRF | step=validate/update,các field như tạo | valid hoặc loại; khóa mã khi đã có thiết bị; T4 |
| `device_types.php?id=…` DELETE | Admin + CSRF | Không | null; chặn khi có thiết bị; T2 |
| `device_type_options.php` GET | Admin | Không | `{items:[{id,code,name,max_hours}]}` không phân trang, chỉ data dropdown; T2/T4 |
| `user_devices.php` GET | User hoạt động | id hoặc q,loan_statuses[],mine,page,per_page | thiết bị public user hoặc items/pagination; T4 |
| `borrow_options.php` GET | User hoạt động | device_id | device + max_hours + `{items:classrooms[]}` cho form, user public từ session; T4 |
| `borrow.php` POST multipart | User + CSRF | device_id,classroom_id,start_transaction_plan,end_transaction_plan,borrow_note; image đơn BB **hoặc** images[]1–5 T5-C02 | 201 + lượt public chính mình, thêm borrow_images/giữ borrow_image; mục14 |
| `return.php` GET | User hoạt động | transaction_id | chi tiết chính lượt chưa trả của mình; T4 |
| `return.php` POST multipart | User + CSRF | transaction_id,return_note,`image` hoặc `images[]`1–5 (T5-C03) | lượt của mình với returned_date server; BB một ảnh tương thích |
| `dashboard.php` GET | Admin hoạt động | Không; query thừa422 | 200 generated_at/timezone/summary/overdue_items tối đa5; T5-C01 #60 Completed, PR70 merged main1297af4/#60 Closed, review A COMMENTED, CI HEAD/main và postmerge smoke PASS. Guest/User403; method khác405/Allow:GET; OPTIONS204 theo starter; no-store |

`borrow_options.php` có shape `{device:{id,code,name,description,image,images,device_type:{id,code,name,max_hours}},user:{id,name},classrooms:{items:[{id,name,building}]}}` (images thêm tại T5-C02); user lấy từ session, classrooms không có avatar/mô tả hay quyền quản trị. Response borrow POST và return GET/POST dùng shape `{id,device:{id,code,name},classroom:{id,name,building},start_transaction_plan,end_transaction_plan,borrow_note,returned_date,return_note,borrow_image,borrow_images,return_image,return_images,is_overdue}` (borrow_images thêm tại T5-C02; return_images thêm tại T5-C03/PR76 đã merge main703efc4, mục16); không có user khác, bản thân người mượn được xác định từ session. `borrow_image`/`return_image` dùng `{id,file_name,sort_order}` hoặc null. Không trả cột generated/audit không cần thiết.

`device_type_options.php` do C bảo trì, B dùng thay vì tự tạo API loại trùng; `borrow_options.php` cung cấp phòng cho user với dữ liệu tối thiểu, **không mở quyền truy cập API quản trị phòng học**. Dropdown options là endpoint chỉ đọc riêng, không dùng per_page=1000 để vượt quy ước danh sách.

Thiết bị user không trả thông tin người khác đang mượn: `{id,code,name,description,device_type:{id,code,name,max_hours},image,loan_status,is_mine,current_transaction_id}`. `current_transaction_id` chỉ có giá trị với lượt của chính user, ngược lại null. `available_flag=1` luôn được áp dụng phía server; không cho user chọn flag để xem đồ hỏng.

Dashboard **T5-C01 #60 Completed, PR70 đã merge main1297af4/#60 Closed**:

```text
{generated_at:"Y-m-d H:i:s", timezone:"+07:00",
 summary:{devices_total,devices_available,devices_broken,open_loans,overdue_loans,loans_today},
 overdue_items:[{id,device:{code,name},user:{name},classroom:{name,building},
                 end_transaction_plan:"Y-m-d H:i:s",overdue_seconds}]}
```

- Tất cả count/id/seconds là JSON number nguyên; 0 thật khi rỗng, items là mảng. Không trả email/hash/token/ảnh hoặc cột nội bộ không cần cho tổng quan.
- Thiết bị khả dụng = `available_flag=1` (có thể đang mượn), đang hỏng =0; tổng hai số bằng `devices_total`. Không đánh đồng khả dụng với đang rảnh.
- Đang được mượn = `returned_date IS NULL`, gồm cả lượt chưa đến hạn. Quá hạn = chưa trả **và** `end_transaction_plan < generated_at`; bằng NOW chưa quá hạn, đã trả dù trễ không tính.
- “Hôm nay” = `transactions.created` trong khoảng [00:00 hôm nay,00:00 ngày mai) UTC+7, kể cả lượt đã trả; không dùng `start_transaction_plan` hay ngày dự kiến.
- Một read transaction REPEATABLE READ, một mốc `SELECT NOW()` từ DB và timezone kết nối `+07:00` cho toàn bộ cards/list. Không khóa ghi. Không JOIN ảnh trong count/list; ảnh nhiều không nhân số.
- Tối đa5 lượt quá hạn, `end_transaction_plan ASC,id ASC`, `overdue_seconds=TIMESTAMPDIFF(SECOND,end,generated_at)`. UI hiển thị dưới1giờ / giờ nguyên / ngày+giờ, làm tròn xuống; không dựa đồng hồ/múi giờ browser.
- Tái sử dụng index sẵn: `ix_devices_available`, `ix_transactions_overdue`, `ix_transactions_created`; không migration/seed mới. Home đọc khi mount/Tải lại, không polling/cache; lỗi hoặc403 xóa số cũ, không giả zero; dispose/đổi phiên chặn response muộn. Vue kiểm timestamp/UTC+7, sáu count nguyên không âm và mảng≤5 có đầy đủ nested fields/ID/duration trước render;200 sai projection thành `ApiError(kind:'response')`, báo lỗi/Tải lại chủ động, không tự retry hay đổi trạng thái quyền.
- Chỉ ghép dưới menu Home Admin hiện có. Không biểu đồ/Chart.js, không cron, không trang dashboard trùng. History API/filter của B không đổi; phần hash/deep link đã được A [review COMMENTED](<https://github.com/Nanromii/team_16_no_1/pull/70#pullrequestreview-6527214196>) trong PR #70; hai góp ý tùy chọn được tiếp thu trong follow-up28/12. Không coi đó là GitHub APPROVED hoặc Completed trước merge/smoke/Closed.

## 7. Validate và luồng xác nhận

Các endpoint tạo/sửa phòng, loại, thiết bị, đăng ký user dùng field **step** rõ ràng:

- `validate`: server kiểm tra nhưng **không INSERT/UPDATE/gửi email/lưu tệp vĩnh viễn**; trả `{valid:true}`. Vue giữ input/File trong bộ nhớ, chuyển sang màn hình xác nhận.
- `create`/`update`: Vue gửi lại toàn bộ input và File đã chọn; server **validate lại** cả format/quyền/trùng/ràng buộc cạnh tranh trước lưu. Không tin kết quả validate trước đó là quyền bỏ qua kiểm tra.
- Bỏ step hoặc step sai trả 422; tạo không nhận id; cập nhật yêu cầu id dương. Bấm “Sửa lại” giữ dữ liệu, mật khẩu che khi hiển thị, không trả plaintext password trong validate response hay lưu password vào browser storage.
- File input không thể tự điền lại sau reload: Vue giữ đối tượng File khi chuyển bước, nếu mất thì yêu cầu chọn lại. Không tạo cơ chế temp-upload/token riêng trong bộ nền.
- **Ngoại lệ email trùng khi đăng ký:** bản ghi status0 và `created < NOW() - INTERVAL 1 DAY` được đăng ký lại bằng cùng email, kể cả chưa làm cron NC. Bước validate chỉ đọc/xác nhận đủ điều kiện, không xóa dữ liệu; bước create kiểm tra lại nguyên tử rồi thay bản ghi cũ theo đề, dọn avatar cũ sau khi dữ liệu thay thế được xử lý an toàn. Email status1/2 hoặc status0 chưa quá24h vẫn trả422. Không xóa user vừa được kích hoạt trong lúc xử lý; không biến việc đăng ký lại thành tính năng NC.

| Nhóm | Rule chính cần giữ |
|---|---|
| Phòng | name1–100, building A5/T3/T4/T5, description1–1000; avatar khi tạo bắt buộc, sửa bỏ trống giữ cũ |
| Loại | code regex `^[A-Z]{2}$`, name1–50 unique, max_hours integer1–168, description<=500 tùy chọn |
| Thiết bị | code regex `^[A-Z0-9]{6}$`, unique, tiền tố khớp loại; name1–100, description1–1000, available_flag0/1; một ảnh BB |
| Đăng ký | email<=100 valid/unique; password8–32 có chữ+số và confirmation khớp; name1–50; introduction<=1000; avatar tùy chọn |
| Hồ sơ | Không đổi email/id; name1–50,introduction<=1000; avatar tùy chọn; đổi password khác cũ, kiểm tra mật khẩu cũ |
| Mượn | phòng/thiết bị tồn tại; user từ session; end>start và duration<=max_hours×3600; borrow_note<=1000; một ảnh bắt buộc |
| Trả | chỉ lượt của mình chưa trả; return_note<=1000; ảnh bắt buộc; không nhận device/user/returned_date tùy ý để sửa lịch sử |

### No7 — PUT loại thiết bị (T4-C01 #38)

Đã merge main qua [PR #43](https://github.com/Nanromii/team_16_no_1/pull/43) (`19a954f`), #38 Closed; [checkpoint No7](<checkpoints/t4-c01-device-type-edit.md>) giữ test lịch sử và bổ sung smoke main21/12. Không phải T2-C01 #10 (API client).

- `PUT device_types.php?id=21`, JSON `{step:"validate"|"update",code,name,max_hours,description?}`. Query **chỉ** `id` decimal nguyên dương, không dấu/leading zero/float/array; thiếu/sai ID, trộn bộ lọc hoặc query dư → 422. ID đúng kiểu nhưng đã xóa/không tồn tại → 404 với input hợp lệ.
- Cả hai step cần Admin + CSRF; body chỉ nhận các field trên. Body `id`, audit, `device_count` hay field dư → 422 đúng field, không ghi đè dữ liệu server. GET/POST/DELETE/options giữ hợp đồng T2.
- Cùng validation No6: code đúng hai A–Z, **không trim/uppercase**; name trim Unicode 1–50, unique theo collation DB; description tùy chọn thành `''`, trim Unicode ≤500, giữ newline nội bộ. `max_hours` là JSON integer 1–168; `8.0`, `8e0`, `"8"`, boolean/null/array đều 422. Trùng code/name loại khác → 422 `errors.code`/`errors.name`, loại trừ chính ID; giữ chính mã/tên hợp lệ.
- Validate **200 `{valid:true}`**, chỉ đọc, không tạo snapshot quyền cập nhật. Update kiểm tra lại toàn bộ, không yêu cầu validate trước, **200 `{id,code,name,max_hours,description,device_count}`** (ba trường số là number). No-op vẫn 200, không dùng rowCount=0 làm 404.
- Đổi code khi có thiết bị → **409** với `errors.code`; giữ code vẫn sửa name/max_hours/description được. Đây là chốt chi tiết xung đột trạng thái của No7, không thay lỗi format/unique 422 của No6.
- Update begin → `SELECT code ... device_types WHERE id=? FOR UPDATE` → đọc thiết bị **locking/current read** sau khóa → kiểm tra mã/count, unique → UPDATE allowlist → commit. Không đọc count từ snapshot trước lúc chờ khóa, không sửa prefix thiết bị hàng loạt. DELETE loại cùng thứ tự parent → device, không đảo khóa.
- UNIQUE 1062 cạnh tranh → rollback rồi 422 đúng field (chỉ ánh xạ index đã biết nội bộ); lock timeout/deadlock 1205/1213 → rollback và 409, yêu cầu đọc lại, không retry PUT tự động. Các Throwable khác rollback rồi handler 500 an toàn; không lộ SQL/index/trace.
- B03 #37 tạo/chuyển thiết bị phải khóa parent trước, **đọc lại code sau khóa** rồi kiểm prefix/ghi; chuyển loại khóa các ID loại tăng dần trước device. Fixture hai kết nối trong hồ sơ C01 cũ chỉ kiểm protocol, không phải endpoint B03 thật tại ngày đó. Hiện B03 đã có endpoint/real race suite; ALL01 #41 rerun endpoint-to-endpoint final, không sửa ý nghĩa lịch sử.
- Thay max_hours chỉ áp dụng kiểm tra lượt mượn **tương lai**; không sửa timestamp/duration/lịch sử transactions cũ và không coi lịch sử cũ thành lỗi mới. No7 không tự triển khai mượn–trả; writer thật đã được C03 cung cấp riêng.

POST `device_types.php` không nhận query: có `id` trả 400, khóa dư khác trả 422 (cả validate/create); `id` trong JSON trả 422. `name` và `description` trim khoảng trắng Unicode ở hai phía trước đếm độ dài/lưu; mã không tự đổi hoa/thường. Mô tả toàn khoảng trắng thành `''`, xuống dòng bên trong được giữ.

Text tùy chọn khi không có thì chuẩn hóa: description loại/introduction/borrow_note/return_note thành chuỗi rỗng khi ghi tương ứng (return_note vẫn SQL NULL khi chưa trả); không bỏ cột TEXT NOT NULL khỏi INSERT. `mine`, `reset_requested`, `overdue` là flag 0/1, bỏ trống/0 không lọc, 1 áp dụng bộ lọc. `status` quản lý user chỉ nhận 0/1/2. Login: `login` tối thiểu4, password tối thiểu6 theo màn hình; không áp rule đăng ký8–32 lên login tài khoản cũ.

### No9/No10 — POST thiết bị (T4-B03 #37 / PR #55 đã merged, đã có final ALL01 và smoke sau PR56 merge)

**Phân biệt phiên bản:** BB T4/B01 đã merge; các rule thêm/xóa riêng ảnh dưới đây là contract **T5-B02 #63 / PR79 đã merge main `bd66fb1` ngày01/01/2027 UTC+7**; xác nhận đã merge, nhưng không suy có smoke exact-main mới. Chi tiết tại [mục17](#17-t5-b02-63--nc-no10-thêmxóa-riêng-ảnh-thiết-bị-pr79).

- Tạo chỉ nhận query rỗng; sửa chỉ nhận `id` decimal dương không leading zero, trong UINT32. ID hợp lệ nhưng mất trả404; query dư/ID malformed422. Body cho sửa chỉ nhận `step,code,device_type_id,name,description,available_flag,delete_image_ids[]`; file nhận `image` BB hoặc `images[]` NC. Không nhận ID/audit/trạng thái mượn mới từ client.
- Sửa nhiều ảnh: `delete_image_ids[]` là danh sách index ID dương, không trùng, mỗi ID phải thuộc device dưới khóa; ID giả, device khác hoặc ID không tồn tại trả422. `images[]` chỉ chứa ảnh mới hợp lệ, 1–10 cuối cùng; không gửi ảnh và không xóa thì giữ nguyên. Server tự đọc số ảnh/độ lớn/row hiện hành, không tin count hay order từ client.
- Ảnh được giữ giữ nguyên `sort_order/id` hiện hành. Ảnh mới được ghi **trong cùng transaction trước COMMIT**, bắt đầu `max(sort_order)` của toàn bộ ảnh hiện hành đọc dưới khóa **trước xóa** `+1` (kể cả row sẽ xóa), tiếp theo thứ tự file gửi; không dùng count+1 hoặc max của riêng ảnh giữ lại. Reordering ảnh cũ là ngoài phạm vi. Xóa ảnh đại diện không renumber toàn bộ; row còn lại nhỏ nhất theo `sort_order ASC,id ASC` là thumbnail mới. Không cho kết quả cuối0 hoặc11.
- `code` đúng6 A–Z/0–9, không trim/uppercase; unique trừ chính ID. `device_type_id` phải tồn tại; prefix bằng mã loại **hiện tại**. Name1–100, description1–1000 sau NFC/trim Unicode; flag chỉ chuỗi multipart `0|1`, tạo bỏ qua mặc định1, sửa không gửi giữ giá trị DB. Sửa không gửi type giữ loại hiện tại nhưng vẫn kiểm prefix.
- Gợi ý **GET `?suggest_code=1&device_type_id=<id>`** dùng một snapshot đọc prefix và max hậu tố **bốn chữ số** hiện có +1, bắt đầu0001. Hậu tố chữ/số khác vẫn hợp lệ, không bị giới hạn thành số. Hết9999 trả409/`errors.code` để nhập mã chữ/số thủ công. Đây là gợi ý không reservation; hai client có thể nhận cùng mã, final submit kiểm unique lại. Không tạo endpoint/framework mới.
- Cả `validate` và final step đều kiểm Admin/CSRF/input/ảnh; tạo bắt buộc File ở cả hai bước, sửa không gửi File giữ ảnh cũ. Validate chỉ đọc, **không move/unlink/INSERT**, trả200 `{valid:true}`; không cấp quyền hay giữ chỗ cho final request.
- Ghi: đọc hint loại nguồn → begin → khóa source/target type IDs **tăng dần** → khóa device → current-read nguồn/lượt mở → kiểm free/prefix/unique → ghi text/ảnh → đọc public result → COMMIT. Source đổi sau chờ409, không đuổi theo khóa loại mới sau device. C01/create/transfer/borrow cạnh tranh được kiểm bằng HTTP thật trên PR55; không nhận đó là smoke main hay nghiệm thu ALL01.
- Tạo201; cập nhật/no-op200 cùng projection GET B02 (number IDs/flags, type/image/loan_status). Duplicate422 `errors.code`; prefix422; mượn/source đổi/1205/1213/1452 trả409 sau rollback. Không retry ghi khi lỗi hay mất response.
- Model sở hữu vòng đời File: chỉ lưu sau các kiểm tra có khóa, lỗi trước commit rollback/dọn ảnh mới có kiểm tham chiếu; kết quả COMMIT/rollback không rõ giữ ảnh để đối soát và trả500 an toàn; COMMIT đã thử mà không ack luôn unknown kể cả rollback sau đó thành công. Đọc response trước commit tránh xóa ảnh của row đã commit vì lỗi đọc sau đó. BB field `image` vẫn thay chỉ ảnh đầu và giữ các row phụ; NC field `images[]` cộng/xóa riêng từng row theo ID trong cùng transaction. Chỉ dọn ảnh đã xóa/cũ sau commit known và refcheck; lỗi dọn ghi log vận hành, không giả rollback hoặc yêu cầu gửi lại POST.

BB dùng field **image** một file (thiết bị/mượn/trả); **avatar** cho user/phòng. Field errors cùng tên field; ảnh lỗi nằm `errors.image`/`errors.avatar`.

- Avatar/thiết bị: jpg,jpeg,png,gif, tối đa 2 MiB mỗi ảnh.
- Mượn/trả: jpg,jpeg,png, tối đa 5 MiB, không nhận gif.
- Kiểm tra upload error, extension + MIME thật bằng fileinfo, không tin filename/content-type client. Sinh tên mới, không nhận đường dẫn/path traversal; DB chỉ tên file. Không cho thực thi script trong thư mục upload khi cấu hình server sau này.
- B đã bàn giao [upload helper](<upload-integration.md>) trong T2; A/C tái sử dụng, không endpoint upload công khai.

## 8. Điều kiện transaction và tích hợp

Đây là nghĩa vụ tích hợp: No7/C01, No16/C02 và C03 (PR47/main e0cd39b) đã merge; B02 GET/DELETE thiết bị + History đã merge PR50/main7c0e67f. B03 POST create/edit đã merge qua **PR55, #37 Closed**, đã kiểm HTTP thật create/transfer vs C01 và edit vs C03 borrow hai thứ tự trên DB/API riêng; fixture ở hồ sơ C01/C03 cũ vẫn chỉ là bằng chứng lịch sử, không đổi thành endpoint thật hồi tố. B02 đã kiểm C03 HTTP borrow/return→History và borrow vs committed DELETE; ALL01 tiếp tục chuỗi B03 đầy đủ trên bản ghép main.

- C mượn: đọc type hint → beginTransaction → khóa **type trước device `FOR UPDATE`**, recheck type/khả dụng/chưa có lượt mở/current max_hours → INSERT lượt + ảnh → commit; lỗi dọn file/rollback. Mismatch hint rollback409/read lại, không lấy thêm type sau device. UNIQUE generated là lớp bảo vệ thêm, không thay transaction; chi tiết mục11.
- C trả: UPDATE có `id`, `user_id` session và `returned_date IS NULL`, chỉ một dòng thành công; ảnh lỗi rollback/dọn file. Không trả hộ hoặc trả lặp.
- B sửa/xóa thiết bị phải khóa/kiểm tra lại cùng device trong transaction để không chạy song song với mượn. Kiểm tra lịch sử trước xóa; FK là lớp chặn cuối, đổi lỗi sang 409/422 phù hợp.
- B tạo/chuyển loại thiết bị và C sửa mã loại phải khóa cùng hàng `device_types ... FOR UPDATE`, rồi đọc lại tiền tố/kiểm tra có thiết bị trước ghi. Khi đổi từ loại này sang loại khác, khóa các id loại theo thứ tự tăng dần trước khóa device; không lấy mã cũ từ request/cache làm bằng chứng. C không đổi mã loại có thiết bị, kể cả kiểm tra ban đầu rỗng nhưng request khác vừa thêm thiết bị. Tránh tiền tố sai do hai thành viên dùng hai cơ chế khóa khác nhau.
- A khóa/reset/register/email theo đúng điều kiện và rollback của đề. Quên mật khẩu không gửi email ngay; reset chỉ admin xác nhận. Không gửi mail thật với địa chỉ seed `.invalid`.
- T2 A tích hợp login/logout và header, B phòng học, C loại + API options; B/C không thêm đăng nhập giả hay bỏ auth để ghép nhanh.

## 9. Phạm vi đã triển khai ở T2

- [A01](<auth-integration.md>): `auth.php`, `AuthModel` và `GET session.php`; phiên, quyền và CSRF được đọc lại từ server.
- [A02](<checkpoints/t2-a02-login-logout.md>): `POST login.php` JSON `{login,password}` và `POST logout.php` JSON `{}`, đều cần CSRF; Vue `#/login`, đọc lại session/CSRF sau login/logout. PR #26 merged `e1e7442`, #5 Closed.
- [A03](<home-shell-integration.md>): Header/avatar/menu/hai Home theo session/role và guard route; PR #29 merged `c7f3d7f`, #6 Closed. Không có dashboard/profile nghiệp vụ T5.
- [B01](<upload-integration.md>): helper PHP kiểm tra, lưu và dọn một ảnh; không phải endpoint upload độc lập.
- [B02](<checkpoints/t2-b02-classroom-search.md>): GET danh sách/chi tiết, DELETE phòng học và Vue `#/classrooms`; PR #22 đã merge tại `71fac75`, #8 Closed. Chỉ nhận query đúng mode; GET danh sách dùng `building`, `q`, `page`, `per_page`, chi tiết và DELETE chỉ dùng `id`. Khóa ngoài danh sách trả 422.
- [B03](<checkpoints/t2-b03-classroom-create.md>): POST multipart `classrooms.php`, `step=validate/create`, form No3 tại `#/classrooms/create`; PR #28 merged `615ccc3`, #9 Closed. Giữ GET/DELETE No2 và tích hợp Header qua A03. Câu No4 chưa có là trạng thái T2; hiện No4 đã Completed/PR46 như bảng mục6.
- [C01](<api-client.md>): `src/services/api.js` dùng native `fetch`, giữ cookie phiên qua `credentials: 'include'` và CSRF token trong bộ nhớ. Các ví dụ gọi API chưa triển khai không phải bằng chứng đã chạy nghiệp vụ.

- [C02](<checkpoints/t2-c02-device-type-search.md>): GET danh sách/chi tiết, DELETE loại thiết bị và GET options; PR #20 đã merge, #11 Closed.
- [C03](<checkpoints/t2-c03-device-type-create.md>): POST validate/create và Vue No6, đã ghép C02 và xử lý review A; PR #19 merge tại `74ff41a` sau required CI xanh, #12 Closed. PUT/No7 thuộc T4 riêng bên dưới, không tính vào nghiệm thu T2.

Snapshot T2 trước đây ghi `mail.php`/API T4 chưa có; trạng thái hiện hành theo PROGRESS và checkpoint T4 (mail/A02/C03/No4/B02 đã merge, không suy các phần còn lại). API mẫu giữ nguyên method/JSON/default pagination và **chưa có quyền**, chỉ dùng local smoke test. Không deploy public sample với tài khoản seed.

**Chốt 20/12/2026:** T2 đã hoàn thành nghiệm thu A/B/C và đợt UI/UX cuối tại [ALL01 / PR #31](<checkpoints/t2-integration.md>); [audit](<checkpoints/t2-readiness-audit.md>) giữ số liệu tiên quyết lịch sử. API/hợp đồng không đổi vì đợt UX. Upload vượt `post_max_size` được kiểm JSON 413 qua Apache + PHP 8.6 CGI; built-in có thể trả HTML trước controller, xem [môi trường](<development-setup.md>).

### T4-C01 đã merge main

- **T4-C01 #38 / No7 Completed**: PUT validate/update, transaction/khóa và Vue `#/device-types/{id}/edit`; [PR43](https://github.com/Nanromii/team_16_no_1/pull/43) merged `19a954f`, #38 Closed. Review A COMMENTED đã xử lý, feature/main CI xanh và smoke mới ở [checkpoint](<checkpoints/t4-c01-device-type-edit.md>). Không giả APPROVED, không hoàn tất toàn T4.

Mục1–8 là hợp đồng toàn dự án; mục9 nền T2 + C01, mục10 C02, mục11 C03, mục12 outcome/mail ALL01. Mỗi đoạn có ngày “lịch sử” chỉ mô tả thời điểm đó, không thay trạng thái hiện hành.

Người nhận việc có thể dựa hợp đồng này để viết phần mình sau khi đủ gate; mọi thay đổi phá tương thích cần sửa tài liệu và thông báo trong PR trước khi người khác tích hợp.

## 10. T4-C02 #39 — GET User devices (đã merge)

Owner **C — Nanromii**, reviewer **A — tuan-hoang-le**. [PR44](https://github.com/Nanromii/team_16_no_1/pull/44) merged `92efc8f`, #39 Closed; test/review COMMENTED/CI/smoke mới và xác nhận chủ repo tại [checkpoint C02](<checkpoints/t4-c02-user-device-search.md>). C02 không triển khai writer/options; C03 mục11 đã bổ sung và merge qua PR47, không thay public projection No16.

`GET /app/controller/user_devices.php` dùng `require_user($pdo)` đọc lại `users.status=1` **trước validate query**; guest/Admin/khóa/chưa kích hoạt/xóa trả **403** cho list và detail. GET không cần CSRF, không ghi dữ liệu nghiệp vụ; OPTIONS 204 theo starter. Method ngoài GET trả **405**, `Allow: GET` (không thêm hành động ghi).

| Mode / query allowlist | Quy định |
|---|---|
| Detail: chỉ `id` | Chọn mode theo **sự hiện diện key**. Chuỗi decimal dương theo T2 (`^[1-9][0-9]*$`, trong giới hạn integer); rỗng/array/float/0 trả 422, không rơi sang list. Trộn bất kỳ filter/key dư trả 422 |
| List: `q` | Chuỗi UTF-8, trim khoảng trắng hai phía, tối đa 100 ký tự sau trim; thiếu/rỗng không lọc. Gần đúng code/name/description; `%`, `_`, `!` tìm literal qua bind/escape. Mã ASCII tìm không phân biệt chữ hoa như No5, không ép Unicode sang ASCII |
| List: `loan_statuses[]` | Mảng chỉ `free`/`borrowed`, loại trùng; thiếu/mảng rỗng/cả hai = mọi tình trạng mượn. Scalar, phần tử rỗng/ngoài allowlist, array lồng trả 422. Query HTTP mảng rỗng được biểu diễn bằng **bỏ key**, không phải `loan_statuses[]=` |
| List: `mine` | Thiếu/chuỗi rỗng/`0` không lọc; chỉ chuỗi `1` áp dụng. `false`, boolean/array/giá trị khác không hợp lệ (422) |
| List: `page`, `per_page` | Default 1/10, page decimal dương ≤1.000.000, size chỉ 10/20; kiểu sai trả 422. DESC id, count trước LIMIT; total_pages=max(1,ceil(total/size)); vượt cuối giữ page yêu cầu + items=[] |

Mọi key không hỗ trợ trả **422**, bao gồm `available_flag`, `available_flags[]`, `user_id`, `role`, `is_mine`, `current_transaction_id`. User hợp lệ query sai nhận 422; người không có quyền vẫn 403 trước query, không nhập nhằng hai nhóm lỗi.

**List và detail luôn `devices.available_flag=1`**. Khả dụng nghĩa không hỏng, **không đồng nghĩa free**. Detail hỏng/không tồn tại trả **404**, không trả row để Vue tự ẩn. Borrowed chỉ khi có `transactions.returned_date IS NULL`; quá giờ dự kiến vẫn borrowed. Mine chỉ khi chính lượt **chưa trả** có user_id bằng session; lịch sử đã trả không tính. Các filter kết hợp AND, `mine=1 + free` rỗng.

List data `{items:[UserDevice],pagination:{page,per_page,total,total_pages}}`; detail data **một UserDevice**:

```json
{"id":1,"code":"MC0001","name":"Máy chiếu mẫu 01","description":"Thiết bị mẫu","device_type":{"id":1,"code":"MC","name":"Máy chiếu","max_hours":8},"image":{"id":1,"file_name":"seed-device-01.png","sort_order":1},"loan_status":"borrowed","is_mine":true,"current_transaction_id":1}
```

ID/count/max_hours/sort_order là number, is_mine boolean; image null nếu không có ảnh hoặc basename không an toàn. Đại diện là ảnh đầu theo sort_order ASC,id ASC, không đòi sort_order=1. Metadata ảnh chỉ `{id,file_name,sort_order}`; basename ảnh cho `/web/device/{encodeURIComponent(file_name)}`, không URL/path máy.

- Free: `is_mine=false,current_transaction_id=null`.
- Người khác đang mượn: `is_mine=false,current_transaction_id=null` (detail vẫn xem được thông tin thiết bị khả dụng).
- Chính mình đang mượn: `is_mine=true,current_transaction_id=<id lượt mở>`.
- Không trả user_id/tên/email người mượn, ghi chú/lịch sử, account/token/hash/audit/generated columns. Model projection riêng, không SELECT * rồi xuất row, không join toàn bộ lịch sử/ảnh làm nhân bản kết quả. Count/items dùng cùng điều kiện.
- Không migration, không đổi schema/seed/helper pagination mẫu. C03 phải đọc lại quyền và trạng thái server, snapshot No16 không cấp quyền mượn/trả.

## 11. T4-C03 #40 — Mượn và trả

**PR47 đã merged / #40 Closed**, C — Nanromii, reviewer A — tuan-hoang-le (nguồn COMMENTED, không APPROVED). ALL01 đã kiểm thử và merge PR56/#41 Closed; Giữ chính xác endpoint/input/public shape tại mục6C; không đổi schema/seed/contract response. Controller [borrow_options](<../final-api/app/controller/borrow_options.php>), [borrow](<../final-api/app/controller/borrow.php>), [return](<../final-api/app/controller/return.php>), [validation](<../final-api/app/controller/loan_common.php>), [LoanModel](<../final-api/app/model/loan.php>).

- Quyền User status1 trước validate/query, POST có CSRF phía server. Query options chỉ device_id; return GET chỉ transaction_id; POST không query. Multipart fields allowlist: borrow device_id/classroom_id/start_transaction_plan/end_transaction_plan/borrow_note, return transaction_id/return_note; BB một file image, NC C02/C03 lựa chọn images[]1–5 ở mục14/16. Dư user_id/returned_date/audit/field khác →422, không tin client.
- ID decimal dương không leading zero, tối đa INT UNSIGNED. Ngày đúng `YYYY-MM-DD HH:mm:ss`, UTC+7, năm1000–9999, parse/roundtrip nghiêm (không rollover); end>start, duration giây≤max_hours×3600 dưới khóa. Không có luật start≥now. Note UTF8 trim hai phía ≤1000 code points; optional thành chuỗi rỗng. Một ảnh borrow preset jpg/jpeg/png≤5MiB, MIME/cấu trúc thật; GIF/array/missing bị422.
- Options chỉ device public+loại/max_hours, user{id,name}, classrooms.items{id,name,building}; không mở classrooms Admin. Hỏng/mất404, đã mượn409; đây không phải reservation. Return GET chỉ lượt mở chính mình404 cho missing/other/returned như nhau. Borrow201, return200 theo shape mục6C, không user/audit/generated/path.

### Giao thức khóa dùng chung C01/B/C03

1. Borrow đọc device_type_id **hint ngoài transaction**, begin → khóa parent type FOR UPDATE → khóa device FOR UPDATE → **đọc lại** device_type_id/available_flag; mismatch hint → rollback409, không lấy thêm type lock sau device. Type bị xóa/đổi, missing hoặc borrowed không thể bỏ qua do snapshot No16/options.
2. Sau type/device: current read lượt mở FOR UPDATE, kiểm duration từ max_hours hàng type đã khóa, phòng LOCK IN SHARE MODE, User status LOCK IN SHARE MODE, INSERT transaction → save file → INSERT ảnh type1 → public result → commit. Type C01 update/DELETE và B transfer khóa type(s) tăng dần trước device; C01 không sửa lịch sử.
3. Return lookup own-open hint → begin → device FOR UPDATE → User shared/status recheck → UPDATE WHERE id AND user_id AND returned_date IS NULL → save file/ảnh type2 → commit. Không khóa type hoặc tái kiểm duration lịch sử. Đồng thời chỉ1 UPDATE thành công; loser404 để không lộ ownership.
4. B tạo/sửa/chuyển giữ parent(s) → device, kiểm lại free/lịch sử bằng current read dưới khóa; B transfer source khác sau chờ → rollback409/read again, không sửa device đang mượn. B02 DELETE chỉ khóa device→history, không lấy parent ngược sau đó; history409/FK, cleanup sau commit200/202. B02 đã có GET/DELETE/History trên main; POST B03 đã merge qua PR55, đã kiểm race HTTP thật trên DB riêng. Fixture transfer/edit trong hồ sơ C03 cũ chỉ xác minh protocol tại thời điểm đó; ALL01 chạy lại bản ghép main.
5. Với lỗi trước COMMIT có rollback được xác nhận, rollback cả record/image và chỉ dọn **basename mới thuộc request**; save lỗi sau INSERT/UPDATE cũng theo nhánh này nếu rollback known.1205/1213 hoặc FK race1452 →409 sau rollback known, open-device UNIQUE1062 đã biết →409; nếu rollback chưa rõ phải500 outcome unknown thay vì giả conflict an toàn. Không tự retry backend/client. Lỗi hạ tầng bất ngờ500 envelope an toàn. Lỗi filesystem cleanup không thể được bảo đảm nếu OS từ chối unlink: log an toàn/cần vận hành kiểm tra, không che thành success. Một khi đã thử COMMIT mà không nhận acknowledgement, luôn giữ ảnh/500 kể cả rollback sau đó trả thành công; rollback throw/false/noactive cũng unknown, không dùng inTransaction=false suy rollback. Trước COMMIT chỉ rollback xác nhận hoặc1213 auto rollback xác định mới cleanup/conflict. Log đối soát, client đọc lại, không tự retry.

[Ma trận/lệnh chạy/môi trường/cleanup/bằng chứng và giới hạn](<checkpoints/t4-c03-borrow-return.md>). Không NC popup/nhiều ảnh, dashboard/email/cron/CSV/profile hoặc triển khai hộ Admin/history.


## 12. ALL01 — outcome, mail và lifecycle theo source hiện hành

Các sửa integration đã lên main qua PR56/02ba1db, #41 Closed; không còn local/chờ merge. Contract ở đây mô tả source đã đọc, không báo test PASS khi chưa có kết quả; [PROGRESS](<../PROGRESS.md>) là sổ lần chạy mới.

- **Phòng create/update/delete:** [ClassroomModel](<../final-api/app/model/classroom.php>) theo dõi `writeOutcome` (`not_started/active/unknown/committed/rolled_back`). Projection đọc trước commit. Một khi COMMIT đã được thử mà không ack thì giữ `unknown` kể cả rollback callback trả thành công; rollback throw/false cũng không được coi rollback known. Controller giữ ảnh mới khi chưa xác định, chỉ dọn khi rollback known; không trả retry-able conflict thay unknown500. DELETE khóa row rồi lấy **avatar/history current** dưới khóa, tránh dọn avatar stale do update cạnh tranh; constraint/lock conflict known409. Cleanup ảnh cũ sau commit/refcheck là postcommit, không fake rollback.
- **Loan/device writers:** không dọn file chỉ vì `inTransaction()` false; outcome chưa xác định trả500 an toàn và preserve ảnh để đối soát. Loan ALL01 tách abort handler, COMMIT boundary không đảo ngược; rollback throw/false/noactive giữ file, confirmed rollback hoặc deadlock1213 auto rollback xác định mới cleanup/conflict. Loan outcome23 là **PDO injected + owned files thật**, không real network disconnect/crash. Device outcome6 PDO fault(không DB) PASS mới; Device writer cũng coi COMMITattempt là boundary irreversible, đọc public projection trước commit và giữ file khi rollback chưa xác nhận; chỉ thay primary image, giữ secondary row/order. Không đồng nhất các model thành bảo đảm distributed transaction.
- **Register:** mail success trước DB commit; `RegistrationCommitException.avatarCleanupSafe` chỉ true khi rollback của transaction còn active đã xác nhận. Unknown commit/rollback giữ avatar,500 nói chưa xác nhận, không hứa link vô hiệu hay yêu cầu đăng ký lại ngay. Rollback known có thể dọn avatar mới, thông báo link gửi không dùng được. Thay tài khoản status0 quá24h kiểm lại dưới khóa; dọn avatar cũ chỉ sau successful commit/refcheck. Reset password phân biệt rollback known với unknown trong message500; unknown yêu cầu đọc trạng thái/email trước khi cấp lại, không hứa reset_requested/hash đã rollback.
- **SMTP:** [transport](<../final-api/app/common/mail.php#L24-L55>) chỉ hoàn tất delivery sau DATA final250. QUIT lỗi sau250 là best-effort shutdown, không làm mail thất bại/rollback/reset credentials/resend. DATA trước ack có thể ambiguous delivery; không có outbox/queue/exactly-once guarantee. 502 chỉ là failure công khai an toàn theo helper/nghiệp vụ, không chứng minh người nhận chắc chắn chưa nhận. Không log password/token/SMTP secrets; test socket vs receipt inbox thật tách riêng.
- **Validation/lifecycle:** email FE/BE phải cùng whitespace/format contract, password không trim; Unicode text đếm code points/NFC theo từng form, không để native UTF16 maxlength cắt emoji trước validate. CSRF403 khi guest token rotate phải có recovery rõ bằng session refresh chung, **không replay create/reset/borrow/delete**. Identity/unmount vô hiệu callback cũ, dọn password/File/preview; Loan/Device/Classroom unknown final write khóa thao tác/đọc lại trước xác nhận mới. Follow-up Register ALL01 bổ sung uncertainty lock, không replay/manual submit lại từ draft cũ; dọn password/File/preview khi kết quả create chưa xác định. Validate phải code200 + valid=true; create phải code201 + email khớp + status0, sai shape/code là unknown chứ không báo success. RegisterView bỏ native maxlength32/50/1000 để không cắt Unicode UTF16 trước codepoint validation; backend rules không đổi. Follow-up FE đã có regression mới và **153/153 unit + build79modules PASS**; không nhận PASS từ unit152 cũ. Khi unknown không nhận prior success: khóa writer, dọn password/File/preview, đưa link login/kiểm email thay vì gửi lại draft cũ.

Không có migration/seed/trigger ứng dụng/cron/framework/dependency mới vì đợt ALL01. DB transaction + filesystem + SMTP không nguyên tử qua process crash/disconnect; log không secret và đối soát vận hành vẫn cần khi outcome chưa xác định. T5/NC không được đánh dấu done từ các thay đổi này.

<a id="13-t5-b01-—-nc-no9-đăng-ký-thiết-bị-với-nhiều-ảnh-bàn-giao-cho-t5-b02-63--c02"></a>

## 13. T5-B01 — NC No9: Đăng ký thiết bị với nhiều ảnh (bàn giao cho T5-B02 #63 / C02)

NC là tùy chọn theo đề, không thay thế hoặc chặn nghiệm thu BB. Không thay đổi schema (`device_images` đã có `UNIQUE KEY (device_id, sort_order)` và `CHECK (sort_order >= 1)`).

### Request (`POST /app/controller/devices.php`, không query)

- **Giữ tương thích ngược 1 ảnh:** field file `image` (single file, không phải array) vẫn hoạt động cho tạo 1 ảnh (`sort_order = 1`) và cho toàn bộ luồng sửa `?id=…` (T5-B02 ngoài phạm vi).
- **Nhiều ảnh khi tạo:** field file `images[]` nhận danh sách **1–10** file (`array_is_list`, khóa liên tiếp `0..n-1`, không nested array).
- Không cho phép gửi đồng thời `image` và `images[]` (trả `422 errors.images`). Không cho phép gửi `image`/`images` dưới dạng field text `$_POST` (`422`).
- **Snapshot B01/main trước PR79:** sửa thiết bị (`POST devices.php?id=…`) chỉ nhận field `image` (0 hoặc 1 file), `images[]` trả `422 errors.images`. **B02 #63 nay đã merge PR79/main `bd66fb1`**, mở rộng thêm/xóa riêng ảnh theo [mục17](#17-t5-b02-63--nc-no10-thêmxóa-riêng-ảnh-thiết-bị-pr79), không dùng câu snapshot này phủ nhận triển khai đã merge.
- PHP kiểm chặt số lượng (`1..10`), từng `UPLOAD_ERR_*`, kích thước (`1..2,097,152` byte/ảnh), phần mở rộng (`jpg/jpeg/png/gif`), MIME thật qua `finfo`, cấu trúc ảnh qua `getimagesize()` bằng helper dùng chung; không tin `multiple`, filename, hay MIME từ client. Một ảnh lỗi bất kỳ làm cả request thất bại `422` (`errors.images`, ghi rõ vị trí 1-based `"Ảnh thứ X: ..."`).
- `step=validate` hoàn toàn chỉ đọc (không `move_uploaded_file`, không `unlink`, không ghi DB). `step=create` validate lại toàn bộ dưới khóa cha tăng dần → mã loại/prefix/unique như T4.
- Mọi ảnh trong `device_images` được chèn theo thứ tự chọn (`sort_order = 1..N`) trong **cùng transaction** với `INSERT devices`. Lỗi giữa chừng:
  - Khi rollback đã xác nhận an toàn (`$rollbackKnown === true`): xóa **mọi** basename mới đã move trong request (có refcheck).
  - Khi outcome chưa xác định (lỗi ack `COMMIT`, rollback fail/throw/no-active): **không** unlink bất kỳ file mới nào, log danh sách basename để đối soát và trả `500` an toàn.

### Response & read-side handoff cho T5-B02 / C02

| Endpoint | Projection ảnh | Đếm / JOIN |
|---|---|---|
| `GET devices.php` (Admin list) | Giữ nguyên `image: {id, file_name, sort_order} \| null` (nhỏ nhất theo `sort_order ASC, id ASC`), không trả `images[]` để list gọn nhẹ. | Không JOIN `device_images`, không nhân số bản ghi/`total`. |
| `GET devices.php?id=…` (Admin detail), `POST` create (`201`), `POST` update (`200`) | Giữ `image` (thumbnail) **và bổ sung** `images: [{id, file_name, sort_order}, …]` sắp xếp **`sort_order ASC, id ASC`** (bỏ qua basename không an toàn; `[]` nếu chưa có ảnh). Lưu ý bàn giao B02: nếu dòng #1 có basename bẩn, `image` giữ `null` (không tự đẩy dòng #2 lên thay thế) để không che lỗi dữ liệu, trong khi `images[]` bỏ qua dòng bẩn đó. | Đọc tách câu lệnh trong cùng transaction trước `COMMIT` khi ghi. |
| `GET user_devices.php` (User list/detail) | Giữ nguyên allowlist và `image` (nhỏ nhất theo `sort_order ASC, id ASC`). | Dùng subquery/LEFT JOIN `LIMIT 1`, không nhân số thiết bị. |

`GET borrow_options.php` giữ `device.image` và bổ sung `device.images` theo mục14/C02; không nhân số thiết bị.

### Ngân sách multipart & giới hạn local

`10 × 2 MiB` worst-case ≈ `20.04 MiB`; xem bảng đánh giá `upload_max_filesize`, `max_file_uploads >= 11` (mặc định `20`), `post_max_size=24M`, `LimitRequestBody=32M` và lưu ý `php -S` built-in tại [upload-integration.md](<upload-integration.md>). Không sửa XAMPP toàn máy hay nâng trần vô hạn để né test `413`.

## 14. T5-C02 #65 — popup mượn và nhiều ảnh

Trạng thái: **Completed**; PR71 đã merge main `8680a90`/#65 Closed ngày30/12, review A COMMENTED đã xử lý, CI HEAD/main SUCCESS và smoke exact-main có nguồn ở checkpoint mục10. [Quyết định đề nghị A/B review](https://github.com/Nanromii/team_16_no_1/issues/65#issuecomment-8144279024), [checkpoint](<checkpoints/t5-c02-borrow-popup-multi-image.md>). Không endpoint/schema/helper mới.

| Giao diện | Contract bổ sung tương thích |
|---|---|
| `POST borrow.php` multipart | Field text BB giữ nguyên; **một trong** `image` (1file cũ) hoặc `images[]` (1–5file). Gửi cả hai422 `errors.images`; danh sách chỉ index0..N−1, không nested/sparse/scalar, không field file dư. Upload errors/MIME thật/cấu trúc/extension/size kiểm mọi file trước ghi; lỗi nhóm `images`, lỗi file `images.<index>` zero-based; nhánh BB `image` giữ `errors.image` cả validate đầu vào và save-time. jpg/jpeg/png≤5MiB mỗi ảnh, không GIF |
| Response201 borrow / GET+POST return chính chủ | Projection cũ giữ `borrow_image`, `return_image`; thêm `borrow_images:[{id,file_name,sort_order}]` theo sort_order,id, `borrow_image` bằng phần tử đầu hoặc null. C02 không thêm mảng ảnh trả; C03 bổ sung `return_images` tương thích ở mục16 |
| GET borrow_options.php | `device.images` chứa toàn bộ ảnh thiết bị an toàn theo sort_order,id, giữ `device.image` ảnh đầu. Đây là read-side, không triển khai quản lý nhiều ảnh Admin B01 |
| GET user_devices.php | Không đổi projection/privacy; không note/borrow_images/transaction ID của người khác |
| B History | Không thay projection/query: vẫn ảnh phase1 đầu sort_order,id và count theo transaction không JOIN toàn ảnh. CSV #64 đã có trên PR80 merged; giữ1transaction/row, kết quả riêng tại [checkpoint B03](<checkpoints/t5-b03-history-csv.md>), không lấy test C02 thay CSV |

Transaction giữ type→device→current max_hours/duration giây→room/User shared; không thêm start≥now. 1–5ảnh cùng transaction, type1, sort_order1..N theo thứ tự FileList. Mỗi basename được ghi nhận trước INSERT ảnh; fail ảnh thứk/DB rollback known dọn tất cả file đã lưu. Nếu cleanup file lỗi tiếp tục thử tên còn lại và log pending; unknown COMMIT/rollback giữ toàn bộ tên để đối soát. Không hứa atomic DB+filesystem qua crash hoặc exactly-once từ client.

SAPI: request5×5MiB=25MiB cộng overhead, cấu hình `upload_max_filesize=8M`, `post_max_size=32M`, `max_file_uploads=20` (**≥6**, nếu thấp hơn server500 fail-closed tránh PHP cắt6 thành5). Proxy/Apache ví dụ40MiB để ứng dụng trả413 JSON khi vượt32MiB. Đã kiểm thực qua CGI; request lớn hơn proxy có thể bị chặn trước PHP và không có JSON ứng dụng. [Setup](<development-setup.md>).

Vue dùng chung state/service/auth với route BB; mở Mượn từ No16 giữ hash và danh sách. Busy trước await, không enqueue double POST; lỗi known giữ draft/File, focus lỗi có label/describedby. Success đóng/notice/GET applied filters và page hợp lệ, action theo ownership; ảnh preview revoke khi thay/đóng/mất phiên. Unknown không cho Cancel/×/Escape/backdrop/options reload/retry; **Đối soát danh sách** là hành động riêng bỏ draft, GET trạng thái và không replay. Không coi đối soát là hủy transaction đã commit. Identity/logout/dispose bỏ protected state và late response không được hồi phục. Tại source C02 dùng một computed `multipleImages = modal && borrowing`; C03 mở rộng thành `multipleImages = modal` cho cả hai action, route BB vẫn một ảnh. [Ma trận C03](<checkpoints/t5-c03-return-popup-multi-image.md>) là test riêng, không lấy test return-modal C02 làm bằng chứng #66.

<a id="14-t5-c04--hợp-đồng-cli-không-http-api-mới"></a>

## 15. T5-C04 — hợp đồng CLI, không HTTP API mới

[Runbook](<overdue-reminder.md>) là contract vận hành: PHP CLI-only/default dry-run; --send yêu cầu SMTP/state-dir private/allowlist. UTC+7/status1/open/due<now/cooldown<now−24h, group user và marker đúng IDs, giữ transactions.updated. GET_LOCK theo DB + shared user/transaction current recheck; DATA250 accepted/QUIT best-effort, unknown journal chặn resend. Exit0/1fatal/2partial/3overlap/64args, log IDs/outcome không secret. Không thêm endpoint auth bypass/cron public/queue/migration. Mail result thêm delivery_outcome tương thích; A02/A03 không đổi contract HTTP. `RELEASE_LOCK` best-effort trong finally không che reconciliation exception khi DB disconnect; journal pending vẫn chặn resend. [Bằng chứng/checkbox](<checkpoints/t5-c04-overdue-reminder.md>): A đã review COMMENTED, PR72 merged main0005cb6, CI HEAD/main2/2 và smoke65+15 PASS; live inbox chưa nghiệm thu, #67 OPEN/In Progress, không bật lịch/Completed.

## 16. T5-C03 #66 — popup trả và nhiều ảnh phase2

**Completed / PR76 merged main703efc4 / #66 Closed**; A đã [review COMMENTED đồng ý merge](https://github.com/Nanromii/team_16_no_1/pull/76#pullrequestreview-6561719199), đổi class dialog dùng chung thành `loan-dialog`; CI exact HEAD/main SUCCESS và smoke mới29unit+70outcome+36return-popup PASS; [quyết định đề nghị A review](https://github.com/Nanromii/team_16_no_1/issues/66#issuecomment-8222669446), [matrix/source/lệnh/giới hạn](<checkpoints/t5-c03-return-popup-multi-image.md>). Không endpoint/schema/helper mới.

| Giao diện | Bổ sung tương thích |
|---|---|
| GET return.php?transaction_id=… | Vẫn User status1/own-open, missing/other/returned cùng404. Chỉ projection có quyền; trả `borrow_images` và `return_images` ordered theo sort_order,id (phase2 rỗng với lượt mở bình thường), giữ `borrow_image`/`return_image` phần tử đầu hoặc null |
| POST return.php multipart | Giữ `transaction_id`, `return_note` UTF8 trim≤1000codepoints. Chỉ một trong `image`1file cũ hoặc `images[]`1–5 contiguous; dùng cùng LoanInput.images với C02. jpg/jpeg/png≤5MiB/file, validate mọi file qua MIME/cấu trúc thật, không GIF/nested/sparse/mixed; lỗi nhóm `images`, file `images.<index>` zero-based, legacy `errors.image` kể cả save-time |
| Response200 return (và201 borrow principal projection dùng chung) | Thêm `return_images:[{id,file_name,sort_order}]`; alias `return_image` ảnh đầu; giữ `borrow_images`/`borrow_image` và cột mượn gốc. Không `user_id`, audit/path/token hoặc ảnh người khác |
| No16 / History / dashboard | No16 privacy không đổi. History API giữ đúng ảnh đầu từng phase/count một transaction, không JOIN toàn ảnh; dashboard không JOIN ảnh. CSV #64 đã triển khai/test riêng trên PR80 merged main `99ed16d`; giữ1transaction/row, xem [matrix B03](<checkpoints/t5-b03-history-csv.md>) |

Return giữ giao thức T4: own-open hint→begin→device FOR UPDATE→shared User current status→conditional UPDATE id+owner+returned_date NULL với NOW() UTC+7→save/INSERT type2/sort_order1..N→public projection→COMMIT. Không khóa type hoặc kiểm lại max_hours lịch sử. File lỗi/DB lỗi trước COMMIT và rollback known dọn mọi basename mới, không sửa/xóa type1. Hai return cạnh tranh chỉ1success200, loser404. Unknown COMMIT/rollback giữ ảnh và500 đối soát; cleanup lỗi log pending/thử tên tiếp theo, không hứa filesystem atomicity qua crash.

Budget/SAPI dùng nguyên C02:8M/file,32M/post,max_file_uploads20(≥6),proxy40MiB; CGI32MiB+1→413JSON đã kiểm cho cả endpoint. No16 mở popup cùng lifecycle C02 (key action:id), route BB deep link vẫn một ảnh; modal cả hai action1–5. Busy/unknown không resend/dismiss; đối soát bỏ draft rồi GET applied list, không cancel committed transaction. Thành công đóng/notice/refresh applied filters/page và nút Mượn theo server. Logout/đổi User/unmount invalidate và revoke objectURLs, không stale response.

<a id="17-t5-b02-63--nc-no10-thêmxóa-riêng-ảnh-thiết-bị-pr79"></a>

## 17. T5-B02 #63 — NC No10: thêm/xóa riêng ảnh thiết bị (PR79)

**01/01/2027 UTC+7: [PR79](https://github.com/Nanromii/team_16_no_1/pull/79) đã triển khai/merge main `bd66fb1`; chưa xác minh smoke exact-main mới, không tự suy Completed/#63 Closed.** #41 Closed/PR56 merged, #62 Closed/PR73 approved/merged main `db79eeb`; [dependency #63](https://github.com/Nanromii/team_16_no_1/issues/63#issuecomment-8272541494) đã ghi nhận/gỡ blocked. Body #62 còn ô acceptance cuối cũ chưa tick, không gọi là thiếu gate kỹ thuật B01; không suy smoke sau merge từ test trên PR. [Checkpoint/matrix/reproduction/gate](<checkpoints/t5-b02-device-multi-image-edit.md>) ghi kết quả kiểm thử thực tế và giới hạn, không suy PASS từ contract.

| Khía cạnh | Hợp đồng PR79 |
|---|---|
| Endpoint/quyền | Giữ `POST devices.php?id=…`, multipart `step=validate` hoặc `step=update`; Admin hoạt động + CSRF ở cả hai bước. ID chỉ query, không audit/path/count/order/loan state do client quyết định. |
| Xóa riêng | `delete_image_ids[]` là list index liên tiếp của ID decimal dương, không duplicate/scalar/nested/sparse. Mọi ID phải tồn tại và thuộc device **current dưới khóa**; fake/foreign/stale/malformed422, không mutation. Không gửi filename để unlink. |
| Thêm/no-op/count | `images[]` chỉ file mới; không file mới thì bỏ key, không xóa thì bỏ `delete_image_ids[]` (không gửi phần tử rỗng). Không cả hai = giữ nguyên tập ảnh/no-op ảnh. Cuối `retained+new` phải1–10; delete-all+add hợp lệ nếu cuối≥1,0/11 bị422. No-op text vẫn200. |
| File/BB | jpg/jpeg/png/gif≤2MiB/file, MIME/cấu trúc thật/UPLOAD_ERR và list shape kiểm PHP mọi slot. `image` cũ thay primary/giữ secondary, kể cả đang10ảnh phải qua validate lẫn update, không bị tính thành11. Cấm trộn `image` với `images[]` hoặc delete IDs ở cả hai bước. |
| Thứ tự | Retained giữ nguyên ID/sort_order/gaps; lấy max của **toàn bộ collection current trước xóa dưới khóa** kể cả row sẽ xóa, new bắt đầu max cũ+1 theo request order. Không count+1/renumber/reorder. Xóa primary thì row còn lại nhỏ nhất sort_order ASC,id ASC là thumbnail; thay toàn bộ dùng new đầu. |
| Validate/transaction | Validate200 `{valid:true}` chỉ đọc, không move/unlink/DB write. Final recheck parent IDs tăng dần→device→current source/open loan/images/ownership/count; device đang mượn/source stale/lock conflict409 đọc lại. Text/delete rows/new files+rows cùng DB transaction, public result trước COMMIT. |
| Outcome/cleanup | Known rollback dọn mọi basename **mới** có refcheck, không unlink old trước commit. COMMIT attempted không ack/rollback unknown→500 an toàn, giữ ảnh có thể referenced để đối soát. Old chỉ cleanup sau known commit/refcheck; unlink lỗi là operational debt, không fake rollback/replay. DB+filesystem không atomic qua crash. |
| Response/read-side | Update200 có `image` + ordered `images:[{id,file_name,sort_order}]`, không path. Detail/options ordered; Admin/User list một thumbnail/device, History/loan giữ phase/first-image, không JOIN nhân rows/count. CSV đã triển khai trên PR80 merged; kết quả riêng tại [checkpoint B03](<checkpoints/t5-b03-history-csv.md>), không suy từ B02. |
| Frontend | Ba bước giữ draft/File/chọn xóa/order khi Sửa lại/known rejection; identity/dispose/revision/busy chống stale/double submit; logout/mất quyền dọn protected draft/objectURL. Final network/500/malformed là unknown, khóa resend, chỉ đọc lại/đối soát, không replay sau refresh CSRF. |

**Kết quả thực tế và giới hạn:** xem [matrix kiểm thử tại checkpoint B02](<checkpoints/t5-b02-device-multi-image-edit.md>) cho HTTP/PDO owned-ID/no-op/0–11/order/pre-delete-max/BB10/mixed modes, hai-worker borrow/edit races, DB/FS/unknown faults, readonly validate, Admin/User/History/No9 regressions, unit/component và desktop/mobile/keyboard browser; đối chiếu exact SHA/runtime/SAPI/env/cleanup/skip của từng lượt disposable DB/API/files/session. T2/T4/B01 snapshots và test trên PR không chứng minh B02 đã smoke sau merge.

## 18. T5-A01 #59 — BB No15: Hồ sơ cá nhân và đổi mật khẩu

**Completed:** PR77 merged main `1dfcb7f`, #59 Closed; CI final HEAD `f9bc2bc` và main [53094297130](https://github.com/Nanromii/team_16_no_1/actions/runs/53094297130) SUCCESS2/2; smoke exact-main **87 profile +207 unit/build84 PASS** theo [bằng chứng hậu merge No15](https://github.com/Nanromii/team_16_no_1/issues/59#issuecomment-8275446133). B góp ý qua PR comment, đã xử lý whitespace và xác nhận runtime; không có submitted review/APPROVED mới. Không schema/seed/starter hoặc mở quyền Admin/khách.

| Endpoint | Quyền & CSRF | Contract đầu vào / đầu ra |
|---|---|---|
| `GET /app/controller/my_profile.php` | Active User (`require_user`, `status=1`); guest/Admin/tài khoản khóa/chưa kích hoạt `403` + hủy phiên nếu cần; `Cache-Control: no-store`. Không nhận bất kỳ query param nào (`422`). | `200`, `data: {email, name, avatar, introduction}` (đúng 4 trường công khai từ `users`, không lộ `password`/`activation_token`/`status`/`reset_requested`). |
| `POST /app/controller/my_profile.php` | Active User + `require_csrf_for_write_methods()`. `multipart/form-data` (sai Content-Type `415`; vượt `post_max_size` `413` JSON nếu SAPI cho controller chạy, proxy/built-in có thể chặn HTML trước PHP). Không nhận query param (`422`). Allowlist text: `name`, `introduction`; allowlist file: `avatar` (tùy chọn). Mọi khóa thừa (`email`, `id`, `status`, `password`, `reset_requested`, …) `422`. | `name` bắt buộc `1..50` ký tự Unicode sau NFC + trim, không CR/LF/NUL; `introduction` tối đa `1000` ký tự sau NFC + trim + CRLF→LF; `avatar` tùy chọn `jpg/jpeg/png/gif <= 2 MiB` qua helper B01 `upload.php`. Trả `200` + projection mới `{email, name, avatar, introduction}`; no-op vẫn `200`. Đồng bộ `$_SESSION['user']` (`name`, `avatar`) và **giữ nguyên `logged_in_at`**. |
| `POST /app/controller/change_password.php` | `POST` JSON only (`405` cho method khác, `415` sai Content-Type, `400` JSON không phải object/sai cú pháp), Active User + `require_csrf()`. Không nhận query param (`422`). Allowlist chặt: `current_password`, `password`, `password_confirmation`. | **Không trim** mật khẩu. `current_password` bắt buộc và khớp hash hiện tại (`password_verify()`, hỗ trợ `bcrypt` & `Argon2id`); `password` `8..32` ký tự Unicode (đếm code-point, phải có cả chữ và số, băm `PASSWORD_ARGON2ID` hỗ trợ > 72 byte không cắt cụt), phải khác mật khẩu hiện tại; `password_confirmation` khớp `password`. Sau commit gọi `session_regenerate_id(true)` + xoay CSRF token (giữ User đang đăng nhập và giữ nguyên `logged_in_at`). Trả `200` (`Đã đổi mật khẩu.`), `data: null` — không trả mật khẩu/hash/token. |

Write-outcome & dọn ảnh theo mục 12: mọi ghi dùng transaction + `SELECT ... FOR UPDATE`, kiểm lại `status=1` dưới khóa; khóa `1205`/`1213` trước COMMIT được xử lý xung đột → `409` (không chuyển unknown sau COMMIT thành conflict có thể retry); lỗi trước `COMMIT` đã rollback chắc chắn mới xóa ảnh mới tải lên; sau `COMMIT` không xác nhận → `unknown` (`500`) và **giữ ảnh mới**; chỉ xóa ảnh cũ dạng 32-hex sau commit xác nhận + refcheck trên cả `users` và `classrooms` (bảo vệ `seed-*.png` và ảnh dùng chung). Frontend dọn mật khẩu/File/preview khi `403`/unmount hoặc nhánh unknown tương ứng, gọi `syncSession()` ngay sau lưu hồ sơ và đổi mật khẩu. Khóa chéo cả hai form suốt ghi + session-refresh; unknown hoặc sync failure khóa cả hai writer, không tự retry/replay POST. GET profile chỉ đối soát profile, không mở khóa password-unknown hay phục hồi CSRF đã xoay; password-unknown cần full reload/đăng nhập lại, sync failure cũng yêu cầu reload.


## 19. T5-B03 #64 — NC No11: CSV (PR80 merged)

- `GET history_csv.php` chỉ Admin hoạt động; dùng nguyên auth/session, không CSRF cho GET. Sau guard đóng session write-lock để không chặn logout. Guest/User/Admin bị vô hiệu/logout trả403 JSON, method khác405; `device_q,borrower_q` UTF-8 trim≤100, `overdue` rỗng/0/1; field thừa kể cả `page,per_page,id` hoặc array trả422 JSON. Validation `filters()` và SQL conditions dùng chung History.
- **Draft/applied:** theo đặc tả No11 §2.1, Export snapshot **bộ lọc đang nhập** tại lúc bấm, không cần Search. Paging/reload/sessionStorage vẫn dùng applied filters; export không tự áp Search/thay total/page. Dashboard preset khởi tạo draft overdue1; người dùng có thể sửa trước export. Toàn bộ kết quả `ORDER BY t.id DESC`, STT1..N; không giới hạn10/20. Dữ liệu là snapshot thời điểm request, có thể đổi sau lần tải list.
- Thành công200: `text/csv; charset=UTF-8`, `Content-Disposition: attachment; filename="borrow_history_YYYYmmdd_His.csv"`, UTC+7; `Access-Control-Expose-Headers: Content-Disposition` **chỉ endpoint CSV**, không sửa starter CORS. No-store/nosniff, UTF-8 BOM rồi `fputcsv` delimiter comma/quote double/escape rỗng. 13 cột theo đúng thứ tự/tên đặc tả; ngày `Y-m-d H:i`, chưa trả trống,0row vẫn header. Không ID nội bộ/hash/token/password/path/ảnh binary.
- Mọi text thiết bị/người/phòng/note qua `csvSafe`: tiền tố apostrophe nếu sau Unicode separators/control/BOM là `=+-@`; giữ nguyên tiếng Việt/quote/CRLF. Count ảnh theo transaction và phase bằng subquery, không JOIN nhân row. PDO unbuffered + generator một row/lần, cursor/option được phục hồi khi dùng xong. Execute trước CSV headers để SQL failure ban đầu trả500 JSON, không attachment.
- `api.download()` dùng cookie include và kiểm CSV content-type + attachment filename timestamp; HTTP/HTML/JSON/malformed metadata/body interrupted không tạo file. UI403 xóa rows/count, vô hiệu GET cũ, yêu cầu kiểm phiên; lỗi khác hiển thị và chỉ retry khi bấm. Busy chống double-click; dispose/đổi identity/logout không lưu response cũ; objectURL dọn sau browser click. Không thêm thư viện export.
- Giới hạn: browser cần giữ blob đầy đủ trong memory; chưa benchmark export cực lớn/Oracle MySQL/Excel thực. Sau khi CSV đã bắt đầu truyền, lỗi fetch/transport giữa stream không thể đổi ngược thành JSON nguyên tử; không hứa file hoàn chỉnh qua physical disconnect. [Matrix/source/lệnh/checklist](<checkpoints/t5-b03-history-csv.md>); không đổi schema/seed/helper/CI/runtime/lockfile hoặc nghiệm thu BB/#69.

## 20. T5-SH01 #68 — viewer ảnh lớn, PR83 merged main ad473d7

Không endpoint/input/response/schema mới. Danh sách vẫn dùng thumbnail `image`, History `borrow_image`/`return_image` đúng phase; detail/options dùng ordered `images`/`borrow_images` có quyền, không JOIN ảnh làm nhân row/count. Vue dựng URL từ backend origin và basename đã kiểm, preview dùng objectURL do form quản lý; không lấy URL từ query/user input trực tiếp. Mở/đóng viewer không gọi writer/upload hoặc thay tập ảnh. Static ảnh hiện hành không phải authenticated streaming endpoint; UI cleanup không thay server access control. [Wiring/test/giới hạn](<checkpoints/t5-sh01-image-viewer.md>).

## 21. T5-A02 #61 — NC Batch xóa user chưa kích hoạt quá 1 ngày (In Progress trên branch)

Trạng thái: **In Progress** trên `feat/t5-a02-inactive-user-cleanup` (tạo từ `main` `ad473d7`, owner A — `@tuan-hoang-le`, reviewer B — `@Snowyn-856`). [Runbook vận hành](<inactive-user-cleanup.md>), [checkpoint](<checkpoints/t5-a02-inactive-user-cleanup.md>).

- **CLI-only, không HTTP endpoint hay UI mới:** `final-api/batch/delete_inactive_users.php` chặn mọi SAPI khác `cli` bằng HTTP `404` trước khi nạp DB hay ghi log.
- **Điều kiện xóa UTC+7:** `status = 0 AND created < NOW() - INTERVAL 1 DAY` (`READ COMMITTED` + `GET_LOCK` chống chạy chồng lấn + `SELECT id, avatar ... ORDER BY id ASC FOR UPDATE` + xóa từng ID lặp lại điều kiện `status = 0 AND created < NOW() - INTERVAL 1 DAY`), giữ nguyên ràng buộc FK `fk_transactions_user`, phối hợp an toàn với `activate.php`/`register.php` T4.
- **Dọn avatar & write-outcome:** chỉ xóa tệp 32-hex (`.jpg`/`.jpeg`/`.png`/`.gif`) sau khi `COMMIT` xác nhận và refcheck chéo không còn tham chiếu ở cả `users` và `classrooms` (bảo vệ `seed-*.png` và ảnh dùng chung). Lỗi mất ACK `COMMIT` ghi `outcome=unknown deleted_count=0 reconcile_required` (count chưa xác nhận, không phải khẳng định DB xóa0) và giữ tệp ảnh để đối soát; lỗi `unlink` sau commit không báo rollback giả. Refcheck DB lỗi sau commit ghi `ERROR reason=post_commit_cleanup_failed outcome=committed deleted_count=N`, giữ các ảnh chưa xác minh và exit1; lỗi success-log sau commit ghi `log_write_failed outcome=committed deleted_count=N` ra STDERR/error_log, không `aborted` giả. Kiểm log open trước DB writer, nhưng vẫn xử lý disk lỗi sau commit.
- **Nhật ký & exit code:** ghi vào `final-api/batch/log/delete_inactive_users.log` (gitignored qua `*.log`): `Y-m-d H:i:s  deleted N users` (`exit 0`) hoặc `Y-m-d H:i:s  ERROR reason=... outcome=...` (`exit 1`); sai tham số CLI trả `exit 64`; không ghi email/token/mật khẩu/secret. Không bật cron hay Windows Task Scheduler tự động.
