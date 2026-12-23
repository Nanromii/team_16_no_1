# Hướng dẫn tích hợp helper upload ảnh dùng chung

## 1. Phạm vi

`final-api/app/common/upload.php` chỉ cung cấp helper kiểm tra/lưu/dọn một ảnh.
Không tạo endpoint upload công khai, token temp-upload, nhiều ảnh, resize hoặc cloud storage.

Helper dùng chung cho:

- Avatar phòng: preset `avatar`, field `avatar`, thư mục `final-api/web/avatar`.
- Thiết bị: preset `device`, field `image`, thư mục `final-api/web/device`.
- Mượn/trả: preset `borrow`, field `image`, thư mục `final-api/web/borrow`.

DB chỉ lưu tên file do helper trả về, không lưu đường dẫn tuyệt đối hoặc URL.

## 2. Preset và giới hạn

| Preset | Thư mục | Định dạng | Dung lượng tối đa |
|---|---|---|---|
| `avatar` | `web/avatar` | jpg/jpeg/png/gif | 2 MiB |
| `device` | `web/device` | jpg/jpeg/png/gif | 2 MiB |
| `borrow` | `web/borrow` | jpg/jpeg/png | 5 MiB |

Các preset chỉ là tham số dùng chung. B/C sử dụng preset tương ứng khi triển khai
nghiệp vụ; lần này không tạo màn hình hoặc endpoint nghiệp vụ.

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

Nếu validate nghiệp vụ thất bại sau khi đã lưu file, Controller phải dọn file bằng
`upload_remove_image($filename, $preset)` trước khi trả lỗi. Không xóa file cũ
cho tới khi transaction nghiệp vụ đã xác nhận thành công.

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

## 5. Kiểm thử CLI

Chạy `php tests/upload_check.php` từ gốc repo. Xem [kết quả T2-B01](<checkpoints/t2-b01-image-upload.md>).
[Script kiểm thử CLI](<../tests/upload_check.php>) tự tạo fixture PNG/GIF/JPEG/script tạm,
rồi dọn fixture và file tạo trong lúc test. Chỉ cần PHP 8.6.0 với fileinfo/PDO/mbstring
và cấu hình local `upload_max_filesize=8M`, `post_max_size=12M`.

Test kiểm tra multipart 415, post_max_size 413, MIME thật, cấu trúc ảnh,
extension/MIME không khớp, toàn bộ `UPLOAD_ERR_*`, preset 2/5 MiB, tên an toàn,
dọn file, hai ảnh cùng tên gốc, lỗi save và mô phỏng lỗi DB giữ ảnh cũ.
Không tạo endpoint upload công khai hoặc dữ liệu upload thật.

## 6. C03 sử dụng preset borrow (branch chưa merge)

[LoanModel](<../final-api/app/model/loan.php>) dùng nguyên helper trên: Controller validate một file image trước ghi, trong transaction sau INSERT mượn/UPDATE trả mới save file rồi INSERT transaction_images phase1/2. Lỗi save/DB rollback và xóa đúng basename mới; không xóa ảnh mượn cũ lúc trả. MIME client không đáng tin; ảnhpng nội dung script/GIF/quá5MiB/array/thiếu bị422.5MiB chính xác được nhận. [Ma trận C03](<checkpoints/t4-c03-borrow-return.md>) kiểm HTTP thật, DB fault sau file save và filesystem fault trong API copy; không tạo endpoint upload test. Cleanup filesystem cũng có thể bị OS từ chối: báo/log lỗi, cần vận hành kiểm, không bảo đảm atomic filesystem qua crash hay mất kết nối commit chưa xác định. Giới hạn SAPI413 lịch sử ở mục4 vẫn áp dụng, không tự nhận chạy lại CGI413 nếu chưa chạy.
