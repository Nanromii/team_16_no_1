<?php
declare(strict_types = 1);

require_once __DIR__ . '/api.php';

/*
 * Return the shared image rules for an upload preset.
 */
function upload_image_options(string $preset): array {
    $configs = [
        'avatar' => [
            'directory' => 'avatar',
            'max_bytes' => 2 * 1024 * 1024,
            'extensions' => [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
            ],
        ],
        'device' => [
            'directory' => 'device',
            'max_bytes' => 2 * 1024 * 1024,
            'extensions' => [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
            ],
        ],
        'borrow' => [
            'directory' => 'borrow',
            'max_bytes' => 5 * 1024 * 1024,
            'extensions' => [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
            ],
        ],
    ];

    if (!array_key_exists($preset, $configs)) {
        throw new InvalidArgumentException('Preset upload ảnh không hợp lệ.');
    }

    return $configs[$preset];
}

/*
 * Build a field-level ApiException for an invalid upload.
 */
function upload_field_error(string $field, string $message): ApiException {
    return new ApiException(422, 'Dữ liệu ảnh không hợp lệ.', [$field => $message]);
}

/*
 * Reject a request with a non-multipart Content-Type before reading $_POST/$_FILES.
 */
function upload_require_multipart_request(?string $contentType = null): void {
    $contentType ??= $_SERVER['CONTENT_TYPE'] ?? '';

    if (!is_string($contentType) || $contentType === '') {
        throw new ApiException(415, 'Send the request with Content-Type: multipart/form-data.');
    }

    $mediaType = strtolower(trim(explode(';', $contentType, 2)[0]));
    $boundary = null;

    if (preg_match('/(?:^|;)\s*boundary\s*=\s*(?:"([^"]*)"|([^;\s]+))/i', $contentType, $match) === 1) {
        $boundary = isset($match[1]) && $match[1] !== ''
            ? $match[1]
            : ($match[2] ?? '');
    }

    if (
        $mediaType !== 'multipart/form-data'
        || $boundary === null
        || $boundary === ''
        || preg_match('~^[0-9A-Za-z\'()+_,\-./:=? ]{1,70}$~', $boundary) !== 1
    ) {
        throw new ApiException(415, 'Send the request with Content-Type: multipart/form-data.');
    }
}

/*
 * Parse a PHP ini size such as 8M; zero or -1 means no limit.
 */
function upload_parse_ini_size(string $value): int {
    $value = trim($value);

    if ($value === '-1' || $value === '0') {
        return 0;
    }

    if (!preg_match('/^([0-9]+)([KMGT]?)$/i', $value, $match)) {
        throw new InvalidArgumentException('Giới hạn upload PHP không hợp lệ.');
    }

    $number = (int) $match[1];
    $unit = strtoupper($match[2]);
    $multipliers = [
        '' => 1,
        'K' => 1024,
        'M' => 1024 * 1024,
        'G' => 1024 * 1024 * 1024,
        'T' => 1024 * 1024 * 1024 * 1024,
    ];

    return $number * $multipliers[$unit];
}

/*
 * Check whether CONTENT_LENGTH exceeds PHP post_max_size.
 */
function upload_request_exceeds_post_limit(
    ?int $contentLength = null,
    ?string $postMaxSize = null
): bool {
    $contentLength ??= isset($_SERVER['CONTENT_LENGTH'])
        ? (int) $_SERVER['CONTENT_LENGTH']
        : 0;
    $postMaxSize ??= ini_get('post_max_size');

    if (!is_string($postMaxSize) || $postMaxSize === '') {
        throw new InvalidArgumentException('Không thể đọc giới hạn post_max_size.');
    }

    $limit = upload_parse_ini_size($postMaxSize);

    return $limit > 0 && $contentLength > $limit;
}

/*
 * Return HTTP 413 when PHP would discard POST/FILES because post_max_size was exceeded.
 */
function upload_require_request_within_post_limit(
    ?int $contentLength = null,
    ?string $postMaxSize = null
): void {
    if (upload_request_exceeds_post_limit($contentLength, $postMaxSize)) {
        throw new ApiException(413, 'Yêu cầu vượt giới hạn tải lên máy chủ.');
    }
}

/*
 * Validate one uploaded-image array without trusting client MIME or filename.
 */
function upload_validate_image_file(array $file, string $field, string $preset): array {
    $options = upload_image_options($preset);
    $error = $file['error'] ?? null;

    if (!is_int($error)) {
        throw upload_field_error($field, 'Tệp tải lên không hợp lệ.');
    }

    if ($error !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'Dung lượng ảnh vượt giới hạn tải lên.',
            UPLOAD_ERR_FORM_SIZE => 'Dung lượng ảnh vượt giới hạn biểu mẫu.',
            UPLOAD_ERR_PARTIAL => 'Tải ảnh lên chưa hoàn tất.',
            UPLOAD_ERR_NO_FILE => 'Hãy chọn ảnh.',
            UPLOAD_ERR_NO_TMP_DIR => 'Không thể tạo tệp tạm khi tải ảnh lên.',
            UPLOAD_ERR_CANT_WRITE => 'Không thể ghi tệp tải ảnh lên.',
            UPLOAD_ERR_EXTENSION => 'Tiện ích PHP đã chặn tải ảnh lên.',
        ];

        throw upload_field_error($field, $messages[$error] ?? 'Tải ảnh lên thất bại.');
    }

    $name = $file['name'] ?? null;
    $tmpName = $file['tmp_name'] ?? null;
    $reportedSize = $file['size'] ?? null;

    if (!is_string($name) || $name === '' || !is_string($tmpName) || $tmpName === '') {
        throw upload_field_error($field, 'Tệp tải lên không hợp lệ.');
    }

    if (!is_int($reportedSize) || $reportedSize < 1) {
        throw upload_field_error($field, 'Dung lượng ảnh không hợp lệ.');
    }

    if (!is_file($tmpName) || !is_readable($tmpName)) {
        throw upload_field_error($field, 'Tệp tải lên không hợp lệ.');
    }

    $actualSize = filesize($tmpName);

    if ($actualSize === false) {
        error_log('Upload image size check failed.');
        throw new ApiException(500, 'Không thể kiểm tra tệp ảnh.');
    }

    if ($reportedSize > $options['max_bytes'] || $actualSize > $options['max_bytes']) {
        throw upload_field_error($field, 'Ảnh không được vượt quá ' . ($options['max_bytes'] / 1024 / 1024) . ' MiB.');
    }

    $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

    if (!array_key_exists($extension, $options['extensions'])) {
        $allowed = array_keys($options['extensions']);
        throw upload_field_error($field, 'Ảnh phải có phần mở rộng ' . implode(', ', $allowed) . '.');
    }

    if (!function_exists('finfo_open')) {
        error_log('PHP fileinfo is unavailable for upload validation.');
        throw new ApiException(500, 'Không thể kiểm tra tệp ảnh.');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);

    if ($finfo === false) {
        error_log('PHP fileinfo initialization failed.');
        throw new ApiException(500, 'Không thể kiểm tra tệp ảnh.');
    }

    $mime = finfo_file($finfo, $tmpName);

    if ($mime === false) {
        error_log('PHP fileinfo MIME check failed.');
        throw new ApiException(500, 'Không thể kiểm tra tệp ảnh.');
    }

    if ($mime !== $options['extensions'][$extension]) {
        throw upload_field_error($field, 'Nội dung ảnh không khớp với phần mở rộng.');
    }

    $imageInfo = @getimagesize($tmpName);

    if (
        $imageInfo === false
        || !isset($imageInfo[0], $imageInfo[1], $imageInfo['mime'])
        || $imageInfo[0] < 1
        || $imageInfo[1] < 1
        || $imageInfo['mime'] !== $options['extensions'][$extension]
    ) {
        throw upload_field_error($field, 'Cấu trúc ảnh không hợp lệ hoặc bị hỏng.');
    }

    return [
        'tmp_name' => $tmpName,
        'extension' => $extension,
        'mime' => $mime,
        'size' => $actualSize,
    ];
}

/*
 * Return the absolute destination directory for a shared upload preset.
 */
function upload_destination_path(string $preset): string {
    $options = upload_image_options($preset);

    return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'web'
        . DIRECTORY_SEPARATOR . $options['directory'];
}

/*
 * Generate a collision-resistant filename that never uses the client filename.
 */
function upload_generate_image_filename(string $extension, string $preset): string {
    $options = upload_image_options($preset);
    $extension = strtolower($extension);

    if (!array_key_exists($extension, $options['extensions'])) {
        throw new InvalidArgumentException('Phần mở rộng ảnh không hợp lệ.');
    }

    $directory = upload_destination_path($preset);

    do {
        $filename = bin2hex(random_bytes(16)) . '.' . $extension;
        $target = $directory . DIRECTORY_SEPARATOR . $filename;
    } while (file_exists($target) || is_link($target));

    return $filename;
}

/*
 * Remove a temporary upload file after validation or storage failure.
 */
function upload_cleanup_temp_file(mixed $tmpName): void {
    if (!is_string($tmpName) || $tmpName === '' || !is_uploaded_file($tmpName)) {
        return;
    }

    if (!unlink($tmpName)) {
        error_log('Upload temporary file cleanup failed.');
    }
}

/*
 * Ensure the selected upload directory exists and is writable.
 */
function upload_prepare_destination(string $preset): string {
    $directory = upload_destination_path($preset);

    if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
        error_log('Upload destination directory creation failed.');
        throw new ApiException(500, 'Không thể lưu tệp ảnh.');
    }

    if (!is_writable($directory)) {
        error_log('Upload destination directory is not writable.');
        throw new ApiException(500, 'Không thể lưu tệp ảnh.');
    }

    return $directory;
}

/*
 * Save one PHP upload and return only the safe filename for database storage.
 */
function upload_save_image(array $file, string $field = 'avatar', string $preset = 'avatar'): string {
    try {
        $validated = upload_validate_image_file($file, $field, $preset);
    } catch (Throwable $exception) {
        upload_cleanup_temp_file($file['tmp_name'] ?? null);
        throw $exception;
    }

    $tmpName = $validated['tmp_name'];

    if (!is_uploaded_file($tmpName)) {
        upload_cleanup_temp_file($tmpName);
        throw upload_field_error($field, 'Tệp tải lên không hợp lệ.');
    }

    try {
        $directory = upload_prepare_destination($preset);
        $filename = upload_generate_image_filename($validated['extension'], $preset);
        $target = $directory . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmpName, $target)) {
            error_log('Uploaded image move failed.');
            throw new ApiException(500, 'Không thể lưu tệp ảnh.');
        }

        return $filename;
    } catch (Throwable $exception) {
        upload_cleanup_temp_file($tmpName);
        throw $exception;
    }
}

/*
 * Remove a previously stored image by its generated filename.
 */
function upload_remove_image(string $filename, string $preset = 'avatar'): void {
    $options = upload_image_options($preset);

    if (!preg_match('/^[a-f0-9]{32}\.[a-z0-9]+$/', $filename)) {
        throw new InvalidArgumentException('Tên tệp ảnh không hợp lệ.');
    }

    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    if (!array_key_exists($extension, $options['extensions'])) {
        throw new InvalidArgumentException('Tên tệp ảnh không hợp lệ.');
    }

    $target = upload_destination_path($preset) . DIRECTORY_SEPARATOR . $filename;

    if (!is_file($target)) {
        return;
    }

    if (!unlink($target)) {
        error_log('Stored upload cleanup failed.');
        throw new ApiException(500, 'Không thể xóa tệp ảnh.');
    }
}
