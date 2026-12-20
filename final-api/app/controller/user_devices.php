<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/user_device_search.php';

class UserDeviceSearchController
{
    public function __construct(private UserDeviceSearchModel $model)
    {
    }

    /** Exposed for deterministic validation tests; no globals or business side effects. */
    public static function parseQuery(array $query): array
    {
        $detail = array_key_exists('id', $query);
        $allowed = $detail ? ['id'] : ['q', 'loan_statuses', 'mine', 'page', 'per_page'];
        if (array_diff(array_keys($query), $allowed)) {
            throw new ApiException(422, 'Tham số truy vấn không được hỗ trợ.');
        }
        if ($detail) {
            return ['id' => self::queryInteger($query['id'], 'id')];
        }
        // Trim like String.trim() before applying the shared UTF-8/100-codepoint rule.
        if (isset($query['q']) && is_string($query['q']) && mb_check_encoding($query['q'], 'UTF-8')) {
            $query['q'] = preg_replace('/\A[\p{Z}\x09-\x0D\x{FEFF}]+|[\p{Z}\x09-\x0D\x{FEFF}]+\z/u', '', $query['q']);
        }
        $keyword = search_keyword($query);
        $statuses = $query['loan_statuses'] ?? [];
        if (!is_array($statuses)) {
            throw new ApiException(422, 'Tình trạng phải là mảng.', ['loan_statuses' => 'Hãy chọn Đang rảnh hoặc Đang mượn.']);
        }
        foreach ($statuses as $status) {
            if (!is_string($status) || !in_array($status, ['free', 'borrowed'], true)) {
                throw new ApiException(422, 'Tình trạng không hợp lệ.', ['loan_statuses' => 'Chỉ nhận free hoặc borrowed.']);
            }
        }
        $mine = $query['mine'] ?? '';
        if (!in_array($mine, ['', '0', '1'], true)) {
            throw new ApiException(422, 'Bộ lọc của tôi không hợp lệ.', ['mine' => 'Chỉ nhận 0 hoặc 1.']);
        }
        $page = self::queryInteger($query['page'] ?? '1', 'page');
        $size = $query['per_page'] ?? '10';
        if (!in_array($size, ['10', '20'], true)) {
            throw new ApiException(422, 'Số dòng không hợp lệ.', ['per_page' => 'Hãy chọn 10 hoặc 20 dòng.']);
        }
        return [
            'keyword' => $keyword, 'statuses' => array_values(array_unique($statuses)), 'mine' => $mine === '1',
            'pagination' => pagination_params(['page' => $page, 'per_page' => $size]),
        ];
    }

    private static function queryInteger(mixed $value, string $field): int
    {
        if (!is_string($value) || !preg_match('/\A[1-9][0-9]*\z/', $value)
            || filter_var($value, FILTER_VALIDATE_INT) === false) {
            throw new ApiException(422, 'Tham số không hợp lệ.', [$field => 'Hãy nhập số nguyên dương.']);
        }
        return (int) $value;
    }

    public function get(array $query): never
    {
        $parsed = self::parseQuery($query);
        if (array_key_exists('id', $parsed)) {
            $item = $this->model->find($parsed['id']);
            if ($item === null) {
                throw new ApiException(404, 'Không tìm thấy thiết bị khả dụng.');
            }
            json_response(true, 'Đã tải thiết bị.', $item);
        }
        json_response(true, 'Đã tải danh sách thiết bị.', $this->model->search(
            $parsed['keyword'], $parsed['statuses'], $parsed['mine'], $parsed['pagination']
        ));
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['GET']);
    $pdo = auth_prepare_db(db());
    $user = require_user($pdo); // Revalidates users.status on every request, BEFORE query validation.
    (new UserDeviceSearchController(new UserDeviceSearchModel($pdo, $user['id'])))->get($_GET);
}
