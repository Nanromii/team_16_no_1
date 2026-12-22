<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
require_once __DIR__ . '/../model/user.php';

/*
 * Reject any query keys outside the explicit allowlist for the selected endpoint mode.
 */
function user_validate_query_keys(array $query, array $allowedKeys): void
{
    $unsupported = array_diff(array_keys($query), $allowedKeys);

    if ($unsupported !== []) {
        throw new ApiException(422, 'Tham số truy vấn không được hỗ trợ.', [
            'query' => 'Tham số không hợp lệ: ' . implode(', ', $unsupported) . '.',
        ]);
    }
}

/*
 * Parse a strict positive decimal integer ID from query parameters (no leading zero, sign, float, or array).
 */
function user_parse_query_id(mixed $value, string $field = 'id'): int
{
    if (!is_string($value) || preg_match('/^[1-9][0-9]*$/', $value) !== 1) {
        throw new ApiException(422, 'Dữ liệu đầu vào không hợp lệ.', [
            $field => 'Mã tài khoản phải là số nguyên dương.',
        ]);
    }

    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($id === false) {
        throw new ApiException(422, 'Dữ liệu đầu vào không hợp lệ.', [
            $field => 'Mã tài khoản vượt giới hạn cho phép.',
        ]);
    }

    return (int) $id;
}

/*
 * Parse the optional status filter strictly as null (all) or integer 0, 1, or 2.
 */
function user_parse_status_filter(array $query): ?int
{
    if (!array_key_exists('status', $query) || $query['status'] === '') {
        return null;
    }

    $raw = $query['status'];

    if (!is_string($raw) || !in_array($raw, ['0', '1', '2'], true)) {
        throw new ApiException(422, 'Bộ lọc trạng thái không hợp lệ.', [
            'status' => 'Trạng thái chỉ nhận 0, 1 hoặc 2.',
        ]);
    }

    return (int) $raw;
}

/*
 * Parse the optional reset_requested filter strictly as 0 (not filtered) or 1 (only reset requested).
 */
function user_parse_reset_filter(array $query): int
{
    if (!array_key_exists('reset_requested', $query) || $query['reset_requested'] === '' || $query['reset_requested'] === '0') {
        return 0;
    }

    if ($query['reset_requested'] === '1') {
        return 1;
    }

    throw new ApiException(422, 'Bộ lọc yêu cầu cấp lại mật khẩu không hợp lệ.', [
        'reset_requested' => 'Giá trị chỉ nhận 0 hoặc 1.',
    ]);
}

/*
 * Parse pagination parameters for No12 list requests (default page=1, per_page=10, allowlist 10 or 20).
 */
function user_parse_pagination(array $query): array
{
    $page = 1;
    if (array_key_exists('page', $query) && $query['page'] !== '') {
        $page = user_parse_query_id($query['page'], 'page');
        if ($page > 1000000) {
            throw new ApiException(422, 'Tham số phân trang vượt giới hạn cho phép.', [
                'page' => 'Số trang không vượt quá 1000000.',
            ]);
        }
    }

    $perPage = 10;
    if (array_key_exists('per_page', $query) && $query['per_page'] !== '') {
        $rawPerPage = $query['per_page'];
        if (!is_string($rawPerPage) || !in_array($rawPerPage, ['10', '20'], true)) {
            throw new ApiException(422, 'Số dòng mỗi trang không hợp lệ.', [
                'per_page' => 'Số dòng mỗi trang chỉ hỗ trợ 10 hoặc 20.',
            ]);
        }
        $perPage = (int) $rawPerPage;
    }

    return [
        'page' => $page,
        'per_page' => $perPage,
        'offset' => ($page - 1) * $perPage,
    ];
}

/*
 * Check whether an avatar file name matches the generated uploaded-file pattern (protecting seed files and paths).
 */
function user_avatar_filename_is_deletable(string $filename): bool
{
    return preg_match('/^[a-f0-9]{32}\.(?:jpg|jpeg|png|gif)$/D', $filename) === 1;
}

/*
 * Unlink one generated user avatar from final-api/web/avatar safely.
 */
function user_remove_avatar_file(string $filename): bool
{
    if (!user_avatar_filename_is_deletable($filename)) {
        return false;
    }

    $target = dirname(__DIR__, 2)
        . DIRECTORY_SEPARATOR . 'web'
        . DIRECTORY_SEPARATOR . 'avatar'
        . DIRECTORY_SEPARATOR . $filename;

    if (!is_file($target)) {
        return false;
    }

    if (!@unlink($target)) {
        throw new RuntimeException('Unable to unlink user avatar file.');
    }

    return true;
}

/*
 * Clean up a deleted user's uploaded avatar only when safe and no other record still references it.
 */
function user_cleanup_avatar_after_delete(
    string $filename,
    UserModel $model,
    ?callable $removeAvatar = null
): array {
    if (!user_avatar_filename_is_deletable($filename)) {
        return ['status' => 'protected'];
    }

    try {
        if ($model->avatarIsReferenced($filename)) {
            return ['status' => 'kept'];
        }
    } catch (Throwable $exception) {
        error_log('[no1-user-delete] avatar reference check failed: ' . $exception->getMessage());
        return ['status' => 'pending'];
    }

    try {
        ($removeAvatar ?? 'user_remove_avatar_file')($filename);
        return ['status' => 'removed'];
    } catch (Throwable $exception) {
        error_log('[no1-user-delete] avatar cleanup failed: ' . $exception->getMessage());
        return ['status' => 'pending'];
    }
}

/*
 * Controller for GET and DELETE /app/controller/users.php (Admin only).
 */
class UserController
{
    private UserModel $model;

    public function __construct(UserModel $model)
    {
        $this->model = $model;
    }

    /*
     * Return paginated, filtered user records for No12 search.
     */
    public function index(array $query): array
    {
        user_validate_query_keys($query, ['status', 'q', 'reset_requested', 'page', 'per_page']);
        $filters = [
            'status' => user_parse_status_filter($query),
            'q' => search_keyword($query),
            'reset_requested' => user_parse_reset_filter($query),
        ];
        $pagination = user_parse_pagination($query);

        return [
            'status' => 200,
            'message' => 'Đã tải danh sách người dùng.',
            'data' => $this->model->search($filters, $pagination),
        ];
    }

    /*
     * Return one public user detail record by ID.
     */
    public function show(array $query): array
    {
        user_validate_query_keys($query, ['id']);
        $id = user_parse_query_id($query['id'] ?? null);
        $user = $this->model->findPublicDetailById($id);

        if ($user === null) {
            throw new ApiException(404, 'Không tìm thấy tài khoản người dùng.');
        }

        return [
            'status' => 200,
            'message' => 'Đã tải thông tin người dùng.',
            'data' => $user,
        ];
    }

    /*
     * Delete a user account only when there are no open loans and no historical transactions.
     */
    public function destroy(array $query, ?callable $removeAvatar = null): array
    {
        user_validate_query_keys($query, ['id']);
        $id = user_parse_query_id($query['id'] ?? null);
        $user = $this->model->findListItemById($id);

        if ($user === null) {
            throw new ApiException(404, 'Không tìm thấy tài khoản người dùng.');
        }

        if ($this->model->hasOpenLoan($id)) {
            throw new ApiException(409, 'User đang mượn thiết bị, không thể xóa.');
        }

        if ($this->model->hasAnyLoanHistory($id)) {
            throw new ApiException(409, 'User đã có lịch sử mượn thiết bị, chỉ được khóa và không thể xóa.');
        }

        try {
            $deleted = $this->model->deleteById($id);
        } catch (PDOException $exception) {
            $driverCode = (int) ($exception->errorInfo[1] ?? 0);
            if ($driverCode === 1451) {
                throw new ApiException(409, 'User đã có lịch sử mượn thiết bị, chỉ được khóa và không thể xóa.');
            }
            throw $exception;
        }

        if (!$deleted) {
            throw new ApiException(404, 'Không tìm thấy tài khoản người dùng.');
        }

        $cleanup = user_cleanup_avatar_after_delete($user['avatar'], $this->model, $removeAvatar);

        if ($cleanup['status'] === 'pending') {
            return [
                'status' => 202,
                'message' => 'Tài khoản người dùng đã được xóa; ảnh đại diện đang chờ dọn.',
                'data' => ['cleanup' => 'pending'],
            ];
        }

        return [
            'status' => 200,
            'message' => 'Tài khoản người dùng đã được xóa.',
            'data' => null,
        ];
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'DELETE']);
    require_csrf_for_write_methods();

    $pdo = auth_prepare_db(db());
    require_admin($pdo);

    $controller = new UserController(new UserModel($pdo));

    if ($method === 'GET') {
        $result = array_key_exists('id', $_GET)
            ? $controller->show($_GET)
            : $controller->index($_GET);
    } else {
        $result = $controller->destroy($_GET);
    }

    json_response(true, $result['message'], $result['data'], $result['status']);
}
