<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../common/upload.php';
require_once __DIR__ . '/../model/loan.php';

final class LoanInput
{
    public static function keys(array $input, array $allowed): void
    {
        $errors = [];
        foreach (array_diff(array_keys($input), $allowed) as $key) $errors[$key] = 'Trường không được hỗ trợ.';
        if ($errors) throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', $errors);
    }
    public static function id(mixed $value, string $field): int
    {
        if (!is_string($value) || !preg_match('/\A[1-9][0-9]*\z/', $value)
            || filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value > 4294967295) {
            throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', [$field => 'Hãy chọn ID nguyên dương hợp lệ.']);
        }
        return (int) $value;
    }
    public static function note(mixed $value, string $field): string
    {
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', [$field => 'Ghi chú phải là văn bản UTF-8.']);
        }
        $value = preg_replace('/\A[\p{Z}\x09-\x0D\x{FEFF}]+|[\p{Z}\x09-\x0D\x{FEFF}]+\z/u', '', $value);
        if (mb_strlen($value, 'UTF-8') > 1000) throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', [$field => 'Không nhập quá 1000 ký tự.']);
        return $value;
    }
    public static function date(mixed $value, string $field): DateTimeImmutable
    {
        $date = is_string($value) && preg_match('/\A[1-9][0-9]{3}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}\z/', $value)
            ? DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone('+07:00')) : false;
        $errors = DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] || $errors['error_count'])) || $date->format('Y-m-d H:i:s') !== $value) {
            throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', [$field => 'Hãy nhập ngày giờ hợp lệ (UTC+7).']);
        }
        return $date;
    }
    public static function borrow(array $input): array
    {
        self::keys($input, ['device_id','classroom_id','start_transaction_plan','end_transaction_plan','borrow_note']);
        $device = self::id($input['device_id'] ?? null, 'device_id');
        $room = self::id($input['classroom_id'] ?? null, 'classroom_id');
        $start = self::date($input['start_transaction_plan'] ?? null, 'start_transaction_plan');
        $end = self::date($input['end_transaction_plan'] ?? null, 'end_transaction_plan');
        $seconds = $end->getTimestamp() - $start->getTimestamp();
        if ($seconds <= 0) throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', ['end_transaction_plan' => 'Thời gian kết thúc phải sau thời gian bắt đầu.']);
        return ['device_id' => $device, 'classroom_id' => $room, 'start_transaction_plan' => $start->format('Y-m-d H:i:s'),
            'end_transaction_plan' => $end->format('Y-m-d H:i:s'), 'duration_seconds' => $seconds,
            'borrow_note' => self::note($input['borrow_note'] ?? '', 'borrow_note')];
    }
    /** Compatibility entry point for C02 callers. Both loan phases use the same rules. */
    public static function borrowImages(array $files): array
    {
        return self::images($files);
    }
    /** NC borrow/return accepts images[]; legacy image remains a single-file alternative. */
    public static function images(array $files): array
    {
        self::keys($files, ['image', 'images']);
        if (array_key_exists('image', $files) && array_key_exists('images', $files)) {
            throw upload_field_error('images', 'Chỉ gửi image hoặc images[], không gửi cả hai.');
        }
        if (!array_key_exists('images', $files)) return self::image($files);
        // PHP silently truncates at max_file_uploads. Keep a sixth slot so an
        // over-limit selection cannot turn into a successful five-file request.
        if ((int) ini_get('max_file_uploads') < 6) throw new ApiException(500, 'Cấu hình tải nhiều ảnh chưa sẵn sàng.');
        $group = $files['images'];
        $columns = ['name', 'type', 'tmp_name', 'error', 'size'];
        if (!is_array($group)) throw upload_field_error('images', 'Hãy chọn từ 1 đến 5 ảnh.');
        foreach ($columns as $column) {
            if (!isset($group[$column]) || !is_array($group[$column]) || !array_is_list($group[$column])) {
                throw upload_field_error('images', 'Danh sách ảnh không hợp lệ.');
            }
        }
        $count = count($group['name']);
        if ($count < 1 || $count > 5) throw upload_field_error('images', 'Hãy chọn từ 1 đến 5 ảnh.');
        foreach ($columns as $column) {
            if (count($group[$column]) !== $count) throw upload_field_error('images', 'Danh sách ảnh không hợp lệ.');
        }
        $result = [];
        for ($i = 0; $i < $count; $i++) {
            $file = [];
            foreach ($columns as $column) $file[$column] = $group[$column][$i];
            // Validate ALL files before opening a transaction or moving any file.
            upload_validate_image_file($file, 'images.' . $i, 'borrow');
            $result[] = $file;
        }
        return $result;
    }
    public static function image(array $files): array
    {
        self::keys($files, ['image']);
        $image = $files['image'] ?? ['error' => UPLOAD_ERR_NO_FILE];
        if (!is_array($image)) throw upload_field_error('image', 'Hãy chọn một ảnh.');
        upload_validate_image_file($image, 'image', 'borrow');
        return $image;
    }
}
