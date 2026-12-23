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
    public static function image(array $files): array
    {
        self::keys($files, ['image']);
        $image = $files['image'] ?? ['error' => UPLOAD_ERR_NO_FILE];
        if (!is_array($image)) throw upload_field_error('image', 'Hãy chọn một ảnh.');
        upload_validate_image_file($image, 'image', 'borrow');
        return $image;
    }
}
