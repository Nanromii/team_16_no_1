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
| `upload_require_multipart_request(?string $contentType): void` | B03 | Kiểm tra multipart/form-data có boundary; sai Content-Type ném `ApiException(415)` |
| `upload_require_request_within_post_limit(?int $contentLength, ?string $postMaxSize): void` | B03 | Khi request vượt `post_max_size`, ném `ApiException(413)` trước khi đọc `$_POST`/`$_FILES` |
| `upload_validate_image_file(array $file, string $field, string $preset): array` | B/C/test | Kiểm tra error, extension, MIME thật, dung lượng; trả metadata hợp lệ |
| `upload_save_image(array $file, string $field, string $preset): string` | B/C | Kiểm tra `$_FILES`, lưu bằng `move_uploaded_file`, trả tên file an toàn |
| `upload_remove_image(string $filename, string $preset): void` | B/C | Xóa file đã lưu theo tên sinh an toàn; không nhận path traversal |

`upload_save_image()` ném `ApiException(422)` có `errors[$field]` khi file không hợp lệ.
Lỗi hạ tầng ném `ApiException(500)` với message công khai chung.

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

Ảnh 2 MiB vượt rule nhưng request dưới `post_max_size` trả 422 với
`errors.avatar`; request vượt `post_max_size` khiến PHP mất `$_POST`/`$_FILES`
trả 413 an toàn trước khi ánh xạ thiếu step/file.

## 5. Kiểm thử CLI

```powershell
$php = 'D:\duong-dan\php-8.6.0\php.exe'
$phpIni = 'D:\duong-dan\php-local.ini'
& $php -c $phpIni tests/upload_check.php
```

Test CLI dùng fixture PNG/GIF/script cục bộ, kiểm tra multipart 415,
post_max_size 413, MIME thật, extension/MIME không khớp, toàn bộ `UPLOAD_ERR_*`,
preset 2/5 MiB, tên an toàn, dọn file và từ chối local file không phải PHP upload.
Không tạo endpoint upload công khai hoặc dữ liệu upload thật.
