<?php
declare(strict_types = 1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Tập lệnh kiểm thử này chỉ được phép chạy từ dòng lệnh.';
    exit(1);
}

require_once __DIR__ . '/../final-api/app/common/upload.php';

function assert_check(bool $condition, string $label): void {
    if (!$condition) {
        throw new RuntimeException('LỖI: ' . $label);
    }

    echo 'ĐẠT: ' . $label . PHP_EOL;
}

function assert_api_status(callable $callback, int $expectedStatus, string $label): void {
    try {
        $callback();
    } catch (ApiException $exception) {
        assert_check($exception->status === $expectedStatus, $label);
        return;
    }

    throw new RuntimeException("LỖI: {$label} (kỳ vọng mã {$expectedStatus})");
}

function assert_field_error(callable $callback, string $field, string $label): void {
    try {
        $callback();
    } catch (ApiException $exception) {
        assert_check(
            $exception->status === 422
            && array_key_exists($field, $exception->errors)
            && is_string($exception->errors[$field]),
            $label
        );
        return;
    }

    throw new RuntimeException("LỖI: {$label} (kỳ vọng ApiException 422 errors.{$field})");
}

function assert_invalid_argument(callable $callback, string $label): void {
    try {
        $callback();
    } catch (InvalidArgumentException) {
        assert_check(true, $label);
        return;
    }

    throw new RuntimeException("LỖI: {$label} (kỳ vọng InvalidArgumentException)");
}

function assert_api_exception(callable $callback, int $expectedStatus, string $label): void {
    try {
        $callback();
    } catch (ApiException $exception) {
        assert_check($exception->status === $expectedStatus, $label);
        return;
    }

    throw new RuntimeException("LỖI: {$label} (kỳ vọng mã {$expectedStatus})");
}

function create_temp_fixture(string $bytes): string {
    $path = tempnam(sys_get_temp_dir(), 'no1-upload-');

    if ($path === false || file_put_contents($path, $bytes) === false) {
        throw new RuntimeException('Không thể tạo file fixture upload.');
    }

    return $path;
}

function image_file(string $path, string $name): array {
    return [
        'name' => $name,
        'tmp_name' => $path,
        'error' => UPLOAD_ERR_OK,
        'size' => filesize($path),
        'type' => 'application/octet-stream',
    ];
}

$temporaryFiles = [];

try {
    $pngBytes = base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
        true
    );
    $gifBytes = base64_decode(
        'R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==',
        true
    );
    $jpegBytes = base64_decode(
        '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9oADAMBAAIAAwAAABD/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAEFAP/EABQRBAAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAT8Q/8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//9oACAECAAEFAP/EABQQAQAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//2Q=='
    );

    if ($pngBytes === false || $gifBytes === false || $jpegBytes === false) {
        throw new RuntimeException('Không thể giải mã fixture ảnh.');
    }

    $pngPath = create_temp_fixture($pngBytes);
    $gifPath = create_temp_fixture($gifBytes);
    $jpegPath = create_temp_fixture($jpegBytes);
    $temporaryFiles = [$pngPath, $gifPath, $jpegPath];

    $avatarDirectory = upload_destination_path('avatar');
    $avatarEntriesBefore = scandir($avatarDirectory);

    if ($avatarEntriesBefore === false) {
        throw new RuntimeException('Không thể đọc thư mục avatar.');
    }

    foreach (
        [
            'multipart/form-data; boundary=abc',
            'multipart/form-data; boundary="abc"',
        ] as $validContentType
    ) {
        upload_require_multipart_request($validContentType);
        assert_check(true, "Chấp nhận Content-Type multipart hợp lệ: {$validContentType}");
    }

    foreach (
        [
            'multipart/form-data',
            'multipart/form-data; boundary=""',
            'multipart/form-data; boundary="',
            'multipart/form-data; boundary=',
        ] as $invalidContentType
    ) {
        assert_api_exception(
            static fn () => upload_require_multipart_request($invalidContentType),
            415,
            "Từ chối boundary không hợp lệ: {$invalidContentType}"
        );
    }

    assert_api_exception(
        static fn () => upload_require_multipart_request('application/json'),
        415,
        'Từ chối Content-Type không multipart bằng HTTP 415'
    );

    upload_require_request_within_post_limit(8 * 1024 * 1024, '8M');
    assert_check(true, 'Chấp nhận request bằng đúng post_max_size');
    assert_api_exception(
        static fn () => upload_require_request_within_post_limit(8 * 1024 * 1024 + 1, '8M'),
        413,
        'Từ chối request vượt post_max_size bằng HTTP 413'
    );

    $png = upload_validate_image_file(image_file($pngPath, 'room.PNG'), 'avatar', 'avatar');
    assert_check($png['extension'] === 'png' && $png['mime'] === 'image/png', 'Avatar PNG hợp lệ qua MIME thật');

    $jpg = upload_validate_image_file(image_file($jpegPath, 'room.jpg'), 'avatar', 'avatar');
    assert_check($jpg['extension'] === 'jpg' && $jpg['mime'] === 'image/jpeg', 'Avatar JPG hợp lệ qua MIME thật');

    $jpeg = upload_validate_image_file(image_file($jpegPath, 'room.jpeg'), 'avatar', 'avatar');
    assert_check($jpeg['extension'] === 'jpeg' && $jpeg['mime'] === 'image/jpeg', 'Avatar JPEG hợp lệ qua MIME thật');

    $gif = upload_validate_image_file(image_file($gifPath, 'room.gif'), 'avatar', 'avatar');
    assert_check($gif['extension'] === 'gif' && $gif['mime'] === 'image/gif', 'Avatar GIF hợp lệ qua MIME thật');

    $avatarEntriesAfterValidate = scandir($avatarDirectory);
    assert_check(
        $avatarEntriesAfterValidate === $avatarEntriesBefore,
        'Validate-only không tạo file avatar vĩnh viễn'
    );

    assert_field_error(
        static fn () => upload_validate_image_file(image_file($pngPath, 'room.jpg'), 'avatar', 'avatar'),
        'avatar',
        'Từ chối extension/MIME không khớp'
    );

    assert_field_error(
        static fn () => upload_validate_image_file(image_file($gifPath, 'room.gif'), 'image', 'borrow'),
        'image',
        'Preset borrow từ chối GIF'
    );

    $scriptPath = create_temp_fixture('<?php echo "script";');
    $temporaryFiles[] = $scriptPath;
    assert_field_error(
        static fn () => upload_validate_image_file(image_file($scriptPath, 'room.png'), 'avatar', 'avatar'),
        'avatar',
        'Từ chối script giả ảnh qua MIME thật'
    );

    $truncatedGifPath = create_temp_fixture(substr($gifBytes, 0, 6));
    $truncatedPngPath = create_temp_fixture(substr($pngBytes, 0, 16));
    $truncatedJpegPath = create_temp_fixture(substr($jpegBytes, 0, 20));
    $temporaryFiles = array_merge(
        $temporaryFiles,
        [$truncatedGifPath, $truncatedPngPath, $truncatedJpegPath]
    );

    foreach (
        [
            ['room.gif', $truncatedGifPath],
            ['room.png', $truncatedPngPath],
            ['room.jpg', $truncatedJpegPath],
        ] as [$name, $path]
    ) {
        assert_field_error(
            static fn () => upload_validate_image_file(
                image_file($path, $name),
                'avatar',
                'avatar'
            ),
            'avatar',
            "Từ chối ảnh hỏng {$name} sau khi MIME khớp"
        );
    }

    foreach (
        [
            ['room.gif', $truncatedGifPath],
            ['room.png', $truncatedPngPath],
            ['room.jpg', $truncatedJpegPath],
        ] as [$name, $path]
    ) {
        assert_field_error(
            static fn () => upload_save_image(
                image_file($path, $name),
                'avatar',
                'avatar'
            ),
            'avatar',
            "Không lưu ảnh hỏng {$name} qua save"
        );
    }

    $avatarEntriesAfterCorruptSave = scandir($avatarDirectory);
    assert_check(
        $avatarEntriesAfterCorruptSave === $avatarEntriesBefore,
        'Ảnh hỏng validate/save không để lại file trong web/avatar'
    );

    foreach (
        [
            UPLOAD_ERR_INI_SIZE,
            UPLOAD_ERR_FORM_SIZE,
            UPLOAD_ERR_PARTIAL,
            UPLOAD_ERR_NO_FILE,
            UPLOAD_ERR_NO_TMP_DIR,
            UPLOAD_ERR_CANT_WRITE,
            UPLOAD_ERR_EXTENSION,
        ] as $uploadError
    ) {
        $invalidFile = [
            'name' => '',
            'tmp_name' => '',
            'error' => $uploadError,
            'size' => 0,
            'type' => '',
        ];
        assert_field_error(
            static fn () => upload_validate_image_file($invalidFile, 'avatar', 'avatar'),
            'avatar',
            "Từ chối lỗi upload {$uploadError}"
        );
    }

    $oversizedPath = tempnam(sys_get_temp_dir(), 'no1-upload-size-');

    if ($oversizedPath === false) {
        throw new RuntimeException('Không thể tạo fixture dung lượng.');
    }

    $temporaryFiles[] = $oversizedPath;
    $oversizedHandle = fopen($oversizedPath, 'wb');

    if ($oversizedHandle === false) {
        throw new RuntimeException('Không thể tạo fixture vượt dung lượng.');
    }

    if (!ftruncate($oversizedHandle, 2 * 1024 * 1024 + 1)) {
        fclose($oversizedHandle);
        throw new RuntimeException('Không thể tạo fixture vượt dung lượng.');
    }

    fclose($oversizedHandle);
    assert_field_error(
        static fn () => upload_validate_image_file(
            image_file($oversizedPath, 'room.png'),
            'avatar',
            'avatar'
        ),
        'avatar',
        'Từ chối ảnh avatar vượt 2 MiB'
    );

    $thresholdPath = tempnam(sys_get_temp_dir(), 'no1-upload-limit-');

    if ($thresholdPath === false) {
        throw new RuntimeException('Không thể tạo fixture đúng ngưỡng.');
    }

    $temporaryFiles[] = $thresholdPath;
    file_put_contents($thresholdPath, $jpegBytes);
    $thresholdHandle = fopen($thresholdPath, 'rb+');

    if ($thresholdHandle === false || !ftruncate($thresholdHandle, 2 * 1024 * 1024)) {
        throw new RuntimeException('Không thể tạo fixture đúng ngưỡng 2 MiB.');
    }

    fclose($thresholdHandle);
    $threshold = upload_validate_image_file(
        image_file($thresholdPath, 'room.jpeg'),
        'avatar',
        'avatar'
    );
    assert_check(
        $threshold['size'] === 2 * 1024 * 1024 && $threshold['mime'] === 'image/jpeg',
        'Ảnh JPEG đúng ngưỡng 2×1024×1024 bytes được chấp nhận'
    );

    $avatarEntriesAfterErrors = scandir($avatarDirectory);
    assert_check(
        $avatarEntriesAfterErrors === $avatarEntriesBefore,
        'Các lỗi validate không để lại file avatar vĩnh viễn'
    );

    $avatarOptions = upload_image_options('avatar');
    $borrowOptions = upload_image_options('borrow');
    assert_check($avatarOptions['max_bytes'] === 2 * 1024 * 1024, 'Preset avatar giới hạn 2 MiB');
    assert_check($borrowOptions['max_bytes'] === 5 * 1024 * 1024, 'Preset borrow giới hạn 5 MiB');
    assert_check(!array_key_exists('gif', $borrowOptions['extensions']), 'Preset borrow không nhận GIF');

    $safeFilename = upload_generate_image_filename('png', 'avatar');
    $secondSafeFilename = upload_generate_image_filename('png', 'avatar');
    assert_check(
        preg_match('/^[a-f0-9]{32}\.png$/', $safeFilename) === 1,
        'Tên file an toàn không dùng tên client'
    );
    assert_check(
        $safeFilename !== $secondSafeFilename,
        'Hai ảnh cùng tên gốc tạo basename khác nhau không ghi đè'
    );

    $storedPath = upload_destination_path('avatar') . DIRECTORY_SEPARATOR . $safeFilename;
    $secondStoredPath = upload_destination_path('avatar') . DIRECTORY_SEPARATOR . $secondSafeFilename;
    if (file_put_contents($storedPath, $pngBytes) === false) {
        throw new RuntimeException('Không thể tạo file cleanup fixture.');
    }

    if (file_put_contents($secondStoredPath, $pngBytes . 'second') === false) {
        throw new RuntimeException('Không thể tạo file cleanup fixture thứ hai.');
    }

    assert_check(
        file_get_contents($storedPath) !== file_get_contents($secondStoredPath),
        'Hai basename khác nhau giữ nội dung riêng không ghi đè'
    );
    upload_remove_image($safeFilename, 'avatar');
    upload_remove_image($secondSafeFilename, 'avatar');
    assert_check(!is_file($storedPath), 'Dọn file ảnh đã lưu bằng helper');
    assert_check(!is_file($secondStoredPath), 'Dọn file ảnh mới sau thao tác bên gọi thất bại');

    $existingFilename = upload_generate_image_filename('png', 'avatar');
    $newFilename = upload_generate_image_filename('png', 'avatar');
    $existingPath = upload_destination_path('avatar') . DIRECTORY_SEPARATOR . $existingFilename;
    $newPath = upload_destination_path('avatar') . DIRECTORY_SEPARATOR . $newFilename;

    if (
        file_put_contents($existingPath, $pngBytes) === false
        || file_put_contents($newPath, $pngBytes . 'new') === false
    ) {
        throw new RuntimeException('Không thể tạo fixture mô phỏng lỗi DB.');
    }

    $existingBeforeFailure = file_get_contents($existingPath);
    $newBeforeFailure = file_get_contents($newPath);

    // Mô phỏng INSERT/transaction bên gọi thất bại: chỉ dọn file mới, giữ ảnh cũ.
    upload_remove_image($newFilename, 'avatar');

    assert_check(
        is_file($existingPath)
        && file_get_contents($existingPath) === $existingBeforeFailure,
        'Mô phỏng lỗi DB giữ nguyên ảnh cũ'
    );
    assert_check(
        !is_file($newPath)
        && $newBeforeFailure !== false,
        'Mô phỏng lỗi DB dọn đúng file mới'
    );
    upload_remove_image($existingFilename, 'avatar');

    assert_invalid_argument(
        static fn () => upload_remove_image('../outside.png', 'avatar'),
        'Từ chối tên file path traversal'
    );
    assert_invalid_argument(
        static fn () => upload_remove_image('seed-classroom-01.png', 'avatar'),
        'Không xóa fixture seed bằng helper'
    );

    $localFile = image_file($pngPath, 'room.png');
    assert_api_status(
        static fn () => upload_save_image($localFile, 'avatar', 'avatar'),
        422,
        'CLI local file bị từ chối vì không phải PHP upload'
    );
    assert_check(is_file($pngPath), 'Không xóa local file khi save upload từ chối');
    $temporaryFiles = [$pngPath, $gifPath, $jpegPath, $scriptPath, $oversizedPath, $thresholdPath];

    echo 'Hoàn tất kiểm thử helper upload ảnh.' . PHP_EOL;
} finally {
    foreach ($temporaryFiles as $temporaryFile) {
        if (is_file($temporaryFile)) {
            unlink($temporaryFile);
        }
    }
}
