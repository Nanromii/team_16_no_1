<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../model/user.php';

/*
 * Validate the JSON payload for POST /app/controller/user_status.php (id and status 1 or 2).
 */
function user_status_validate_input(array $input): array
{
    $unsupported = array_diff(array_keys($input), ['id', 'status']);

    if ($unsupported !== []) {
        $errors = [];
        foreach ($unsupported as $field) {
            $errors[$field] = 'Không gửi trường ngoài hợp đồng.';
        }
        throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', $errors);
    }

    $errors = [];
    $id = $input['id'] ?? null;
    $status = $input['status'] ?? null;

    if (!is_int($id) || $id < 1) {
        $errors['id'] = 'Mã tài khoản phải là số nguyên dương.';
    }

    if (!is_int($status) || !in_array($status, [1, 2], true)) {
        $errors['status'] = 'Trạng thái đích chỉ nhận 1 (Hoạt động) hoặc 2 (Bị khóa).';
    }

    if ($errors !== []) {
        throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', $errors);
    }

    return [
        'id' => $id,
        'status' => $status,
    ];
}

/*
 * Controller for POST /app/controller/user_status.php (Admin lock/unlock 1 <-> 2).
 */
class UserStatusController
{
    private UserModel $model;

    public function __construct(UserModel $model)
    {
        $this->model = $model;
    }

    /*
     * Atomically lock (1 -> 2) or unlock (2 -> 1) a user account without allowing status 0 activation.
     */
    public function updateStatus(array $input): array
    {
        $validated = user_status_validate_input($input);
        $user = $this->model->findListItemById($validated['id']);

        if ($user === null) {
            throw new ApiException(404, 'Không tìm thấy tài khoản người dùng.');
        }

        if ($user['status'] === 0) {
            throw new ApiException(409, 'Không thể khóa hoặc mở khóa tài khoản chưa kích hoạt.');
        }

        $expectedCurrent = $validated['status'] === 2 ? 1 : 2;

        if ($user['status'] !== $expectedCurrent) {
            $conflictMessage = $validated['status'] === 2
                ? 'Tài khoản đã ở trạng thái bị khóa hoặc vừa được cập nhật.'
                : 'Tài khoản đang hoạt động hoặc vừa được cập nhật.';
            throw new ApiException(409, $conflictMessage);
        }

        $updated = $this->model->updateStatusAtomically(
            $validated['id'],
            $expectedCurrent,
            $validated['status']
        );

        if (!$updated) {
            throw new ApiException(409, 'Trạng thái tài khoản vừa thay đổi bởi quản trị viên khác. Vui lòng tải lại danh sách.');
        }

        $freshUser = $this->model->findListItemById($validated['id']);

        if ($freshUser === null) {
            throw new ApiException(404, 'Không tìm thấy tài khoản người dùng.');
        }

        $message = $validated['status'] === 2
            ? 'Đã khóa tài khoản ' . $freshUser['email'] . '.'
            : 'Đã mở khóa tài khoản ' . $freshUser['email'] . '.';

        return [
            'message' => $message,
            'data' => $freshUser,
        ];
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['POST']);
    require_csrf();

    $pdo = auth_prepare_db(db());
    require_admin($pdo);

    if ($_GET !== []) {
        throw new ApiException(422, 'Tham số truy vấn không được hỗ trợ.', [
            'query' => 'Endpoint cập nhật trạng thái không nhận tham số truy vấn.',
        ]);
    }

    $input = read_json_body();
    $controller = new UserStatusController(new UserModel($pdo));
    $result = $controller->updateStatus($input);

    json_response(true, $result['message'], $result['data'], 200);
}
