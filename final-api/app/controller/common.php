<?php
declare(strict_types=1);

function positive_integer(mixed $value, string $field): int
{
    if ((!is_int($value) && !is_string($value))
        || filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
        throw new ApiException(422, 'Invalid input.', [$field => 'Must be a positive integer.']);
    }
    return (int) $value;
}

function pagination_params(array $query): array
{
    $page = positive_integer($query['page'] ?? 1, 'page');
    $perPage = positive_integer($query['per_page'] ?? 5, 'per_page');
    if ($perPage > 100 || $page > 1000000) {
        throw new ApiException(422, 'Pagination parameters exceed the allowed limits.', [
            'pagination' => 'page must not exceed 1000000; per_page must not exceed 100.',
        ]);
    }
    return ['page' => $page, 'per_page' => $perPage, 'offset' => ($page - 1) * $perPage];
}

function search_keyword(array $query): string
{
    $value = $query['q'] ?? '';
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || mb_strlen($value, 'UTF-8') > 100) {
        throw new ApiException(422, 'Invalid search keyword.', ['q' => 'Must be valid UTF-8 and not exceed 100 characters.']);
    }
    return trim($value);
}

function validate_announcement(array $input): array
{
    $errors = [];
    $values = [];
    $rules = ['title' => ['Title', 150], 'content' => ['Content', 5000]];

    foreach ($rules as $field => [$label, $maxLength]) {
        $value = $input[$field] ?? '';
        if (!is_string($value)) {
            $errors[$field] = $label . ' must be a string.';
            continue;
        }
        $value = trim($value);
        if ($value === '') {
            $errors[$field] = 'Please enter the ' . mb_strtolower($label, 'UTF-8') . '.';
        } elseif (mb_strlen($value, 'UTF-8') > $maxLength) {
            $errors[$field] = $label . ' must not exceed ' . $maxLength . ' characters.';
        }
        $values[$field] = $value;
    }

    if ($errors !== []) {
        throw new ApiException(422, 'Please check your input.', $errors);
    }
    return $values;
}

function classroom_normalize_text(mixed $value, string $field, int $maxLength): string
{
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        throw new ApiException(422, 'Dữ liệu phòng học không hợp lệ.', [
            $field => $field === 'name'
                ? 'Hãy nhập tên phòng học.'
                : 'Hãy nhập mô tả chi tiết.',
        ]);
    }

    $normalized = $value;
    if (class_exists('Normalizer')) {
        $normalized = Normalizer::normalize($value, Normalizer::FORM_C);
        if ($normalized === false) {
            throw new ApiException(500, 'Không thể chuẩn hóa dữ liệu phòng học.');
        }
    }

    $normalized = preg_replace(
        // ECMAScript String.trim whitespace, identical to the Vue draft rule.
        '/^[\x{0009}-\x{000D}\x{0020}\x{00A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}\x{FEFF}]+'
        . '|[\x{0009}-\x{000D}\x{0020}\x{00A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}\x{FEFF}]+$/u',
        '',
        $normalized
    );
    if ($normalized === null) {
        throw new ApiException(500, 'Không thể chuẩn hóa dữ liệu phòng học.');
    }
    if ($normalized === '') {
        throw new ApiException(422, 'Dữ liệu phòng học không hợp lệ.', [
            $field => $field === 'name'
                ? 'Hãy nhập tên phòng học.'
                : 'Hãy nhập mô tả chi tiết.',
        ]);
    }

    if (mb_strlen($normalized, 'UTF-8') > $maxLength) {
        throw new ApiException(422, 'Dữ liệu phòng học không hợp lệ.', [
            $field => $field === 'name'
                ? 'Không nhập quá 100 ký tự.'
                : 'Không nhập quá 1000 ký tự.',
        ]);
    }

    return $normalized;
}

function validate_classroom_input(array $input): array
{
    $errors = [];
    $values = [];

    try {
        $values['name'] = classroom_normalize_text($input['name'] ?? null, 'name', 100);
    } catch (ApiException $exception) {
        if ($exception->status !== 422) {
            throw $exception;
        }
        $errors = array_merge($errors, $exception->errors);
    }

    try {
        $values['description'] = classroom_normalize_text($input['description'] ?? null, 'description', 1000);
    } catch (ApiException $exception) {
        if ($exception->status !== 422) {
            throw $exception;
        }
        $errors = array_merge($errors, $exception->errors);
    }

    $building = $input['building'] ?? null;
    if (!is_string($building) || !in_array(trim($building), ['A5', 'T3', 'T4', 'T5'], true)) {
        $errors['building'] = 'Hãy chọn tòa nhà.';
    } else {
        $values['building'] = trim($building);
    }

    if ($errors !== []) {
        throw new ApiException(422, 'Dữ liệu phòng học không hợp lệ.', $errors);
    }

    return $values;
}
