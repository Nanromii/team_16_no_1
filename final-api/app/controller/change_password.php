<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../model/profile.php';

/*
 * Reject any URL query parameters on change_password.php.
 */
function change_password_reject_query_params(array $query): void
{
    if ($query === []) {
        return;
    }

    $errors = [];
    foreach (array_keys($query) as $key) {
        $errors[$key] = 'Endpoint đổi mật khẩu không nhận tham số truy vấn.';
    }

    throw new ApiException(422, 'Tham số truy vấn không được hỗ trợ.', $errors);
}

/*
 * Validate the JSON payload for POST /app/controller/change_password.php without trimming passwords.
 */
function change_password_validate_input(array $input): array
{
    $allowedFields = ['current_password', 'password', 'password_confirmation'];
    $unsupported = array_diff(array_keys($input), $allowedFields);

    if ($unsupported !== []) {
        $errors = [];
        foreach ($unsupported as $field) {
            $errors[$field] = 'Không gửi trường ngoài hợp đồng.';
        }
        throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', $errors);
    }

    $errors = [];
    $rawCurrent = $input['current_password'] ?? null;
    $rawNew = $input['password'] ?? null;
    $rawConfirm = $input['password_confirmation'] ?? null;

    $currentPassword = '';
    if (!is_string($rawCurrent) || !mb_check_encoding($rawCurrent, 'UTF-8') || $rawCurrent === '') {
        $errors['current_password'] = 'Hãy nhập mật khẩu hiện tại.';
    } elseif (preg_match('/[\r\n\0]/', $rawCurrent) === 1) {
        $errors['current_password'] = 'Mật khẩu hiện tại không đúng.';
    } else {
        $currentPassword = $rawCurrent;
    }

    $newPassword = '';
    if (!is_string($rawNew) || !mb_check_encoding($rawNew, 'UTF-8') || $rawNew === '') {
        $errors['password'] = 'Hãy nhập mật khẩu mới.';
    } else {
        $newPassword = $rawNew;
        $newLength = mb_strlen($newPassword, 'UTF-8');
        if ($newLength < 8 || $newLength > 32) {
            $errors['password'] = 'Mật khẩu từ 8 đến 32 ký tự.';
        } elseif (
            preg_match('/[\r\n\0]/', $newPassword) === 1
            || preg_match('/\p{L}/u', $newPassword) !== 1
            || preg_match('/[0-9]/', $newPassword) !== 1
        ) {
            $errors['password'] = 'Mật khẩu phải có cả chữ và số.';
        } elseif ($currentPassword !== '' && $newPassword === $currentPassword) {
            $errors['password'] = 'Mật khẩu mới phải khác mật khẩu hiện tại.';
        }
    }

    if (!is_string($rawConfirm) || !mb_check_encoding($rawConfirm, 'UTF-8') || $rawConfirm === '') {
        $errors['password_confirmation'] = 'Hãy nhập lại mật khẩu mới.';
    } elseif ($newPassword !== '' && $rawConfirm !== $newPassword) {
        $errors['password_confirmation'] = 'Mật khẩu nhập lại không khớp.';
    }

    if ($errors !== []) {
        throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', $errors);
    }

    return [
        'current_password' => $currentPassword,
        'password' => $newPassword,
    ];
}

/*
 * Controller for POST /app/controller/change_password.php (active authenticated user only).
 */
class ChangePasswordController
{
    private ProfileModel $model;

    public function __construct(ProfileModel $model)
    {
        $this->model = $model;
    }

    /*
     * Validate passwords, update the database hash using Argon2id, and rotate session ID + CSRF token.
     */
    public function change(
        int $userId,
        array $input,
        array $query = [],
        ?callable $commitTransaction = null
    ): array {
        change_password_reject_query_params($query);
        $validated = change_password_validate_input($input);

        try {
            $this->model->changePasswordAtomically(
                $userId,
                $validated['current_password'],
                $validated['password'],
                $commitTransaction
            );
        } catch (ApiException $exception) {
            if ($exception->status === 403) {
                auth_invalidate_session();
            }
            throw $exception;
        }

        auth_rotate_session_after_password_change();

        return [
            'status' => 200,
            'message' => 'Đã đổi mật khẩu.',
            'data' => null,
        ];
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['POST']);
    require_csrf();

    $pdo = auth_prepare_db(db());
    $user = require_user($pdo);

    change_password_reject_query_params($_GET);
    $input = read_json_body();
    $controller = new ChangePasswordController(new ProfileModel($pdo));
    $result = $controller->change((int) $user['id'], $input);

    json_response(true, $result['message'], $result['data'], $result['status']);
}
