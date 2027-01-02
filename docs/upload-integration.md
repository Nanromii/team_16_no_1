# Hướng dẫn tích hợp helper upload ảnh dùng chung

> **Hiện trạng T5 — cập nhật CSV 02/01/2027 UTC+7:** [T5-B02 #63 / PR79](<checkpoints/t5-b02-device-multi-image-edit.md>) **đã triển khai và merge main `bd66fb1`**, không còn chờ merge; kết quả/giới hạn trước merge tại checkpoint B02, chưa xác minh smoke exact-main mới trong lượt docs này, không tự suy Completed/#63 Closed. [T5-C01 #60](<checkpoints/t5-c01-admin-overview.md>) Completed (PR70/main `1297af4`, #60 Closed). [T5-B01 #62](<checkpoints/t5-b01-device-multi-image-create.md>) đã merge PR73/main `db79eeb`, #62 Closed. [T5-C02 #65 / PR71](<checkpoints/t5-c02-borrow-popup-multi-image.md>) **Completed**: PR71 merged main `8680a90`, #65 Closed; review A COMMENTED đã xử lý, CI HEAD/main SUCCESS và smoke exact-main25unit+59outcome PASS. C04 đã merge kỹ thuật PR72/main `0005cb6`, nhưng live inbox/triển khai chưa nghiệm thu; #67 đã Closed thủ công (không đồng nghĩa Completed); không bật lịch/gửi thật. [T5-C03 #66](<checkpoints/t5-c03-return-popup-multi-image.md>) **Completed**: PR76 merged main `703efc4`, #66 Closed; A review COMMENTED đã xử lý. CI exact HEAD794c21f/main703efc4 SUCCESS2/2; smoke mới exact-main **29loan unit+70outcome+36return-popup PASS** (không lấy full regression trước merge làm smoke mới). No15/profile [#59 OPEN](https://github.com/Nanromii/team_16_no_1/issues/59) **In Progress**, đã triển khai trên [PR77 OPEN](https://github.com/Nanromii/team_16_no_1/pull/77), chưa có trên main. B đã nhận xét qua PR comment (không có GitHub review/APPROVED): không có blocker chức năng; yêu cầu dọn trailing whitespace và xác nhận runtime CI, không phải APPROVED. Còn chờ CI HEAD cuối, merge, CI/smoke main và #59 Closed; bằng chứng audit mới xem [checkpoint No15](<checkpoints/t5-a01-user-profile.md>). CSV **T5-B03 #64 đã triển khai trên [PR80 OPEN](https://github.com/Nanromii/team_16_no_1/pull/80), In Progress, chưa merge/Completed**; [audit và checklist](<checkpoints/t5-b03-history-csv.md>). NC khác giữ trạng thái riêng. Kết quả T2/T4 bên dưới là lịch sử, không phải rerun T5.

> **T5-B01 — 30/12/2026:** orchestration No9 nhiều ảnh ở Controller/Model, helper dưới đây vẫn chỉ1file/lần. [HTTP337/outcome17/browser66](<checkpoints/t5-b01-device-multi-image-create.md>) đã PASS trên runtime pin;10×2MiB và JSON413CGI đều bật. Field create `images[]` hoặc `image` cũ; No10 chỉ `image` là snapshot B01/main trước PR79, B02 đã merge PR79/main `bd66fb1`, xem mục cuối. DB/files chưa atomic qua crash, unknown giữ file đối soát.

> **Hiện hành 30/12/2026 UTC+7:** [T5-C01 #60](<checkpoints/t5-c01-admin-overview.md>) Completed/main1297af4, #60 Closed. [T5-C04 #67](<checkpoints/t5-c04-overdue-reminder.md>) **đã merge kỹ thuật, In Progress nghiệm thu**: [PR #72](https://github.com/Nanromii/team_16_no_1/pull/72) merged main`0005cb6`; A review COMMENTED, CI HEAD/main SUCCESS2/2, smoke exact-main **65 reminder +15 CLI/HTTP PASS**. **Live inbox chưa nghiệm thu; #67 Closed thủ công, live acceptance chưa đủ/chưa Completed; không bật lịch/gửi thật.** [Runbook](<overdue-reminder.md>). Các snapshot T2/T4/T5/B01, số test và checkbox lịch sử bên dưới giữ đúng thời điểm; không phải rerun hoặc trạng thái C04 hiện tại.
## 1. Phạm vi

`final-api/app/common/upload.php` chỉ cung cấp helper kiểm tra/lưu/dọn một ảnh.
Helper không tự gom nhiều ảnh và không tạo endpoint upload công khai, token temp-upload, resize hoặc cloud storage. **T5-B01** gom1–10ảnh thiết bị khi tạo; **T5-B02 PR79/main `bd66fb1`** đã điều phối thêm/xóa riêng ảnh khi sửa; **T5-C02/C03** gom1–5ảnh ở controller/model mượn/trả, gọi nguyên helper cho từng file; helper gốc không thay đổi.

Helper dùng chung cho:

- Avatar phòng và User: preset `avatar`, field `avatar`, thư mục `final-api/web/avatar`; No15 `POST my_profile.php` trên PR77 OPEN nhận avatar tùy chọn (không chọn giữ ảnh cũ), không endpoint upload riêng.
- Thiết bị: preset `device`, field `image` hoặc `images[]`1–10 khi tạo (B01); PR79/B02 thêm/xóa riêng khi sửa với retained+new1–10, thư mục `final-api/web/device`.
- Mượn/trả BB: preset `borrow`, field `image`, thư mục `final-api/web/borrow`. NC mượn/trả T5-C02/C03 dùng lựa chọn `images[]`1–5file trên **cùng** `borrow.php`/`return.php`; không gửi cả `image` và `images[]`. Hai route BB vẫn1ảnh.

DB chỉ lưu tên file do helper trả về, không lưu đường dẫn tuyệt đối hoặc URL.

## 2. Preset và giới hạn

| Preset | Thư mục | Định dạng | Dung lượng tối đa |
|---|---|---|---|
| `avatar` | `web/avatar` | jpg/jpeg/png/gif | 2 MiB |
| `device` | `web/device` | jpg/jpeg/png/gif | 2 MiB |
| `borrow` | `web/borrow` | jpg/jpeg/png | 5 MiB |

Các preset chỉ là tham số dùng chung. B/C sử dụng preset tương ứng khi triển khai
nghiệp vụ. Helper T2 không tự tạo endpoint; hiện form/API nghiệp vụ T4 đã dùng thật trên main, xem PROGRESS (không suy tổng T4 Completed).

## 3. API helper

| Hàm | Dùng cho | Mô tả |
|---|---|---|
| `upload_image_options(string $preset): array` | B/C | Trả quy tắc preset; preset sai ném `InvalidArgumentException` |
| `upload_require_multipart_request(?string $contentType): void` | B03 | Kiểm tra multipart/form-data có boundary không rỗng/hợp lệ; sai Content-Type ném `ApiException(415)` |
| `upload_require_request_within_post_limit(?int $contentLength, ?string $postMaxSize): void` | B03 | Khi request vượt `post_max_size`, ném `ApiException(413)` trước khi đọc `$_POST`/`$_FILES` |
| `upload_validate_image_file(array $file, string $field, string $preset): array` | B/C/test | Kiểm tra error, extension, MIME thật, cấu trúc ảnh/kích thước, dung lượng; trả metadata hợp lệ |
| `upload_save_image(array $file, string $field, string $preset): string` | B/C | Kiểm tra `$_FILES`, lưu bằng `move_uploaded_file`, trả tên file an toàn |
| `upload_remove_image(string $filename, string $preset): void` | B/C | Xóa file đã lưu theo tên sinh an toàn; không nhận path traversal |

`upload_save_image()` ném `ApiException(422)` có `errors[$field]` khi file không hợp lệ.
Lỗi hạ tầng ném `ApiException(500)` với message công khai chung.

Sau khi `fileinfo` khớp extension/MIME, helper dùng `getimagesize()` để xác nhận
cấu trúc ảnh đọc được, kích thước chiều rộng/cao dương và MIME ảnh khớp.
Không thay `fileinfo`, không resize hoặc thêm cloud storage.

## 4. Mẫu tích hợp Controller

```php
<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/upload.php';

upload_require_multipart_request(); // Sai Content-Type => 415.
upload_require_request_within_post_limit(); // Vượt post_max_size => 413.

$file = $_FILES['avatar'] ?? [];
$filename = upload_save_image($file, 'avatar', 'avatar');
// Lưu $filename vào DB sau khi transaction/validate nghiệp vụ thành công.
```

Không gọi helper từ browser trực tiếp. Controller nghiệp vụ phải giữ quyền/CSRF,
validate input và xử lý transaction; helper chỉ xử lý một file ảnh.

Nếu nghiệp vụ thất bại sau lưu file, lớp sở hữu transaction chỉ được dọn basename mới **khi rollback đã xác nhận an toàn**. Không dùng catch chung/inTransaction=false để suy rollback sau COMMIT mất acknowledgement; unknown giữ file để đối soát và500 an toàn. Không xóa file cũ tới commit known/refcheck; model đã sở hữu cleanup thì controller không unlink thêm lần nữa.

Luồng B03:

1. `validate`: gọi `upload_require_multipart_request()`,
   `upload_require_request_within_post_limit()` rồi
   `upload_validate_image_file($_FILES['avatar'] ?? [], 'avatar', 'avatar')`.
   Không gọi `upload_save_image()` và không tạo DB.
2. `create`: validate lại toàn bộ input và file, sau đó
   `upload_save_image()` chỉ ở bước create. Lưu tên file trong transaction;
   nếu INSERT/transaction thất bại, dọn đúng file vừa tạo bằng
   `upload_remove_image($filename, 'avatar')`.

Mô phỏng lỗi DB: tạo ảnh cũ, lưu file mới, giả lập INSERT/transaction thất bại,
sau đó chỉ gọi `upload_remove_image($filenameMoi, 'avatar')`. Không gọi remove
cho ảnh cũ; kiểm tra ảnh cũ còn nguyên và file mới biến mất.

Ảnh lớn hơn 2 MiB (`2 * 1024 * 1024` bytes) nhưng request dưới `post_max_size`
trả 422 với `errors.avatar`; đúng 2,097,152 byte vẫn hợp lệ. Request vượt
`post_max_size` khiến PHP mất `$_POST`/`$_FILES`; helper trả 413 trước khi ánh xạ thiếu step/file **nếu SAPI cho controller chạy**. PHP 8.6 built-in có thể chặn bằng HTML 413 trước PHP; Apache riêng + PHP CGI đã kiểm chứng envelope JSON chuẩn. Xem [cấu hình và giới hạn server](<development-setup.md#6-server-nghiệm-thu-upload-và-giới-hạn-php-built-in>), không coi status 413 một mình là đạt contract.

Ví dụ bàn giao:

- A: avatar user là tùy chọn. Khi không chọn file, bỏ qua helper và giữ avatar
  cũ khi cập nhật; khi có file mới, dùng `field='avatar'`, preset `avatar`.
- C: ảnh mượn/trả dùng `field='image'`, preset `borrow`; giới hạn 5 MiB,
  chỉ jpg/jpeg/png, không gif.

Không trả nguyên metadata của `upload_validate_image_file()` trong JSON vì
metadata có `tmp_name` là đường dẫn máy. Chỉ truyền basename do
`upload_save_image()` trả về trong thao tác hiện tại cho cleanup khi rollback.

### No15 T5-A01 — avatar trên PR77 OPEN, chưa merge main

[Controller No15](<../final-api/app/controller/my_profile.php>) dùng nguyên preset `avatar`: jpg/jpeg/png/gif≤2MiB, kiểm MIME/cấu trúc thật. Multipart chỉ `name`, `introduction`, tùy chọn `avatar`; không `step`/ID/email hoặc nhiều ảnh. `ProfileModel` khóa User/status1 trước lưu; controller chỉ dọn basename mới khi `ProfileWriteException.avatarCleanupSafe` xác nhận rollback và refcheck không còn tham chiếu. COMMIT đã thử nhưng không ack hoặc rollback chưa rõ phải giữ file để đối soát/500, không hứa DB+filesystem atomic.

Ảnh cũ chỉ dọn sau commit xác nhận, đúng tên generated32hex và không còn tham chiếu trong **users hoặc classrooms**; `seed-*.png` được bảo vệ. Cleanup postcommit lỗi ghi log vận hành, không đổi bản ghi đã lưu thành thất bại/retry POST. PHP built-in/proxy có thể chặn413 trước controller, xem setup; không lấy CGI của chức năng khác làm evidence No15. B đã nhận xét qua PR comment (không có GitHub review/APPROVED) không blocker chức năng, yêu cầu trailing whitespace/runtime CI; chưa APPROVED/Completed, CI HEAD cuối/merge/main CI+smoke/Closed còn chờ. [Audit/test mới](<checkpoints/t5-a01-user-profile.md>).

### Tổng quan Admin T5-C01 không tải hoặc ghi ảnh

`dashboard.php` chỉ đọc projection số liệu/tối đa5 lượt; không JOIN bảng ảnh, không gọi upload helper và không đổi preset/cleanup nghiệp vụ. Trường hợp nhiều ảnh không nhân count/list đã được [suite T5-C01](<checkpoints/t5-c01-admin-overview.md>) kiểm trên DB/API copy riêng. Ảnh/tệp tạo trong browser create→borrow→return là fixture của luồng T4; cleanup theo tag chỉ dọn file hết tham chiếu, không seed/upload người dùng. Không suy từ overview rằng NC nhiều ảnh đã làm.

### Đánh giá multipart và cấu hình local cho T5-B01 (NC No9: 1–10 ảnh × 2 MiB)

Luồng tạo thiết bị nhiều ảnh (`POST devices.php`, field `images[]`) giữ nguyên giới hạn mỗi ảnh `2 MiB` (`2,097,152` byte), `jpg/jpeg/png/gif`, và **không sửa helper `upload.php` hay XAMPP toàn máy**. Ngân sách request multipart trường hợp xấu nhất:

- 10 ảnh × `2,097,152` byte = `20,971,520` byte (`20.00 MiB`).
- Text fields UTF-8 tối đa (`step`, `code`, `device_type_id`, `name` 100 ký tự, `description` 1000 ký tự, `available_flag`) ≈ `4.4 KiB`.
- Multipart boundaries & headers (16 parts, tên file Unicode dài, boundary tối đa 70 ký tự) ≈ `16–32 KiB`.
- **Tổng worst-case ≈ `21,008,520` byte (`~20.04 MiB`)**.

| Tham số | Mức T4 BB | Profile local cho T5-B01 (ngoài Git) | Lý do / lưu ý |
|---|---|---|---|
| `upload_max_filesize` | `8M` | `8M` (tối thiểu `≥ 2M`) | PHP vẫn để ứng dụng kiểm chặt `2 MiB` nhằm trả JSON `422` cho ảnh `2 MiB + 1 byte`. |
| `max_file_uploads` | mặc định PHP `20` | `20` (bắt buộc `≥ 11`) | Nếu `< 11`, PHP âm thầm cắt bớt file trước khi vào controller thay vì để PHP trả `422` khi gửi 11–20 ảnh. |
| `post_max_size` | `12M` | `24M` (`25,165,824` byte) | Đủ biên cho `10 × 2 MiB` (~20.04 MiB) + ~4 MiB dự phòng mà vẫn giữ trần thực để kiểm `413` (`24M + 1 byte`). Không đặt `0`/`-1` để né test. |
| Apache `LimitRequestBody` | `16M` / `32M` | `32M` (`> post_max_size`) | Cho phép body `24M + 1 byte` đi tới PHP/controller để trả JSON `413` thay vì HTML 413 của Apache. |
| Nginx `client_max_body_size` | N/A local | `≥ 32M` (`> post_max_size`) | Tương tự Apache khi chạy sau proxy. |
| `memory_limit` / `max_input_time` | `128M` / `60s` | Giữ `≥ 128M` / `60s` | `finfo`/`getimagesize` kiểm trên temp file đĩa, không decode đồng thời cả 10 bitmap vào RAM. |

Không tự sửa `php.ini`/`httpd.conf` của XAMPP. Cấu hình `post_max_size=24M` chỉ dùng trong file ini riêng ngoài Git khi chạy profile test `10 × 2 MiB` (`NO1_CHECK_10X2M=1`); với `php -S` built-in, request vượt `post_max_size` vẫn có thể trả HTML 413 trước PHP — cần Apache + PHP CGI riêng để kiểm envelope JSON `413`.

## 5. Kiểm thử CLI

Chạy `php tests/upload_check.php` từ gốc repo. Xem [kết quả T2-B01](<checkpoints/t2-b01-image-upload.md>).
[Script kiểm thử CLI](<../tests/upload_check.php>) tự tạo fixture PNG/GIF/JPEG/script tạm,
rồi dọn fixture và file tạo trong lúc test. Chỉ cần PHP 8.6.0 với fileinfo/PDO/mbstring
và cấu hình local `upload_max_filesize=8M`, `post_max_size=12M`.

Test kiểm tra multipart 415, post_max_size 413, MIME thật, cấu trúc ảnh,
extension/MIME không khớp, toàn bộ `UPLOAD_ERR_*`, preset 2/5 MiB, tên an toàn,
dọn file, hai ảnh cùng tên gốc, lỗi save và mô phỏng lỗi DB giữ ảnh cũ.
Không tạo endpoint upload công khai hoặc dữ liệu upload thật.

## 6. C03 sử dụng preset borrow (PR47/PR56 đã merge và kiểm hồi quy)

[LoanModel](<../final-api/app/model/loan.php>) dùng nguyên helper trên: Controller validate một file image trước ghi, trong transaction sau INSERT mượn/UPDATE trả mới save file rồi INSERT transaction_images phase1/2. Lỗi save/DB rollback và xóa đúng basename mới; không xóa ảnh mượn cũ lúc trả. MIME client không đáng tin; ảnhpng nội dung script/GIF/quá5MiB/array/thiếu bị422.5MiB chính xác được nhận. [Ma trận C03](<checkpoints/t4-c03-borrow-return.md>) kiểm HTTP thật, DB fault sau file save và filesystem fault trong API copy; không tạo endpoint upload test. Cleanup filesystem cũng có thể bị OS từ chối: báo/log lỗi, cần vận hành kiểm, không bảo đảm atomic filesystem qua crash hay mất kết nối commit chưa xác định. Giới hạn SAPI413 lịch sử ở mục4 vẫn áp dụng, không tự nhận chạy lại CGI413 nếu chưa chạy.


## 7. ALL01 — ownership/outcome và bằng chứng mới

**Hiện hành T4 — 26/12/2026:** [PR #56](https://github.com/Nanromii/team_16_no_1/pull/56) đã merge main **`02ba1db`**, #41 **Closed**; CI HEAD6f03b6f và main/run51942550228 SUCCESS. Đã kiểm riêng exact-main02ba1db: **2641 HTTP/PDO +49 browser PASS**. Không còn blocked/chờ PR/merge T4. PR56 không có review mới (`reviews=[]`), không ghi giả A APPROVED. **Tại snapshot T4 ngày26/12, T5 chưa triển khai.** Tổng quan Admin sau đó đã merge PR70/main1297af4 và #60 Closed; popup mượn T5-C02 sau đó Completed qua PR71/main `8680a90`/#65 Closed; No15/profile, đổi mật khẩu và NC khác chưa làm. Các ví dụ helper T2 không tự chứng minh mọi writer T4 đã kiểm; dùng ma trận kết quả cuối.

- Classroom đọc projection trước commit và theo dõi outcome; COMMIT attempted rồi mất ack luôn unknown, không dọn ảnh mới hoặc báo rollback chắc chắn. DELETE lấy avatar/history sau room lock, refcheck ảnh giữa users/classrooms để tránh stale/shared unlink.
- Loan/Device writer đọc response trước commit; abort unknown giữ generated filename, không lộ path/secret và không replay. Loan outcome23 mới kiểm PDO injection + file owned thật, **không real disconnect/crash**; Device outcome6 PDO fault (không DB) PASS mới, cùng COMMIT irreversible boundary; không real disconnect. Phase1 giữ nguyên lúc thêm phase2; Device chỉ thay primary, giữ extra rows/order (không làm NC UI nhiều ảnh).
- Register post-mail commit unknown giữ avatar theo exception flag; SMTP DATA250 rồi QUIT lỗi không làm coi mail thất bại. Ảnh cũ chỉ dọn sau commit/refcheck; postcommit cleanup failure là log/operational debt, không fake rollback. DELETE đã commit cleanup lỗi202 pending, UI không retry DELETE.
- Upload helper48 PASS **mới ALL01**; B03final2789 đã PASS toàn source có CGI413;2792 chỉ là intermediate; không kế thừa CGI413 lịch sử thành test mới form khác. Built-in HTML413 không là envelope PASS. DB+filesystem không atomic qua OS crash/unlink denial/mất kết nối.

Xem [ma trận](<../PROGRESS.md>) và [contract outcome](<api-contract.md#12-all01-—-outcome-mail-và-lifecycle-theo-source-hiện-hành>); final results đã chốt tại ma trận T4; không dùng kết quả cũ thay lượt mới.


**Sổ kết quả hiện hành:** T4 đã main qua PR56/#41 Closed và có postmerge smoke riêng. Kết quả trước merge giữ đúng lượt tại PROGRESS; không còn ghi các suite final đã đạt là đang chạy. Không suy ra review mới hoặc T5 hoàn tất.

**Frontend ALL01:** Register uncertain lock/no replay/strict response/Unicode guards đã có153/153 unit PASS, build79 modules PASS. Accounts13 browser thật đã kiểm (không final register/reset SMTP).144/152 là intermediate; Tại lượt T4 này, placeholder T5 còn nguyên; tổng quan mới theo hồ sơ T5-C01, không suy từ số test T4.

**Chốt kết quả ALL01 trước merge:** PHP62 lint, frontend153/153, build79 modules; A02101/A0390/mail71, No4230/fault42/browser36, No7644/browser34, No161248/browser39, C03427/browser28, B03final2789 có CGI413/browser49, History135/browser28 và Accounts13 đều PASS. Không cộng các lượt/intermediate; không gọi inbox21–23/12 là mail live mới26/12. Postmerge main02ba1db2641 HTTP/49 browser có nguồn riêng.

## T5-C02 — bộ ảnh mượn (không sửa helper)

**Completed:** PR71 merged main `8680a90`/#65 Closed; review A đã xử lý. BB `image` giữ key lỗi `image` cả save-time, NC một ảnh vẫn key `images.0`. [Bằng chứng CI HEAD/main và smoke sau merge](<checkpoints/t5-c02-borrow-popup-multi-image.md#10-chốt-sau-merge--30122026>).

[LoanInput](<../final-api/app/controller/loan_common.php>) kiểm cấu trúc danh sách liên tiếp,1–5file và validate **mọi file trước transaction/move**; field lỗi `images` hoặc `images.<index>` (zero-based), field `image` cũ giữ lỗi riêng. [LoanModel](<../final-api/app/model/loan.php>) dùng nguyên giao thức khóa T4; mỗi file sinh basename riêng, lưu phase1/sort_order1..N; danh sách tên được sở hữu ngay sau move trước INSERT ảnh. Fail ảnh thứk rollback known dọn toàn bộ tên đã lưu; cleanup từng file best-effort để lỗi một file không bỏ qua phần còn lại, log vận hành nếu pending. COMMIT/rollback unknown giữ **tất cả** ảnh để đối soát, không xóa ảnh có thể committed, không retry writer. Đây không phải atomic filesystem+DB qua crash/disconnect.

Trần mới và giới hạn CGI/proxy tại [setup](<development-setup.md>); [suite HTTP/DB](<../tests/loan_check.php>) kiểm5×5MiB, ảnh cuối lỗi/DB ảnh3/race/cleanup; [suite CGI](<../tests/borrow_upload_limit_check.php>) kiểm413 JSON thực, không chỉ helper. [Hồ sơ C02](<checkpoints/t5-c02-borrow-popup-multi-image.md>) ghi kết quả theo source. Avatar/device/Admin nhiều ảnh và popup trả không được mở rộng vì task này.

## T5-C03 — ảnh trả phase2

C03 tái sử dụng LoanInput.images (borrowImages giữ compatibility wrapper), helper từng file không đổi. `return.php` nhận images[]1–5 như C02,5MiB/file jpg/jpeg/png, lỗi indexed; legacy image giữ lỗi riêng. Writer chỉ mở rộng batch type2/sort_order1..N, cùng conditional UPDATE own-open; không unlink/type1 hoặc sửa max_hours lịch sử. Known rollback/unknown/cleanup best-effort giữ giao thức C02. Cấu hình combined32M/20files/proxy40MiB áp cho cả hai endpoint; actual CGI413/per-file overflow của return có trong [10CGI+556HTTP+70outcome](<checkpoints/t5-c03-return-popup-multi-image.md>). Không nâng trần runtime/helper/schema hoặc biến PDO injection thành bằng chứng OS crash.

## T5-B02 — thêm/xóa riêng ảnh No10 (PR79 merged main `bd66fb1`)

**01/01/2027 UTC+7: In Progress.** Helper từng file/preset `device` không đổi; Controller/Model điều phối `images[]` mới và `delete_image_ids[]` owned IDs, retained+new1–10, không trộn `image` BB. MIME thật/cấu trúc/đuôi/error/≤2MiB kiểm mọi file ở validate lẫn update; validate không move/unlink/ghi DB. No new file + no delete là giữ tập ảnh, không save lại file cũ. Gửi ID không phải path/tên file để unlink.

Model giữ current rows dưới parent→device lock; append sau **pre-delete max sort_order+1**, không renumber ảnh giữ. Text/xóa rows/INSERT ảnh mới chung transaction; rollback known dọn mọi basename mới có refcheck, old chỉ unlink sau known commit/refcheck. COMMIT ack lost/rollback unknown giữ file,500/đối soát/no replay; postcommit unlink lỗi log nợ vận hành không giả rollback. Không bảo đảm DB+filesystem atomic qua crash. [Contract/matrix](<checkpoints/t5-b02-device-multi-image-edit.md>) yêu cầu fault nhiều file, shared ref/cleanup, boundary/order/BB10 và CGI413 riêng; B01 PASS không tự là kết quả B02. Profile device post24M/20files/Apache32M hoặc combined32M/proxy40MiB phải ghi đúng limit thực khi chạy; không nâng trần runtime toàn máy.


## Liên thông T5-B03 — CSV không upload ảnh

PR80 OPEN/#64 đọc số ảnh phase1/2 bằng subquery COUNT theo transaction, không JOIN ảnh nhân rows và không tải ảnh/file binary vào CSV. Không sửa helper, budgets, ordering hoặc quyền ảnh của B01/B02/C02/C03. Kết quả CSV riêng tại [checkpoint B03](<checkpoints/t5-b03-history-csv.md>), không lấy số test upload cũ làm CSV PASS.
