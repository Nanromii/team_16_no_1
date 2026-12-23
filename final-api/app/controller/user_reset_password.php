<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../common/mail.php';
require_once __DIR__ . '/../model/user.php';

/*
 * Generate a cryptographically secure 10-character temporary password containing uppercase, lowercase, and digits.
 */
function user_generate_temp_password(): string
{
    $upper = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $lower = 'abcdefghijklmnopqrstuvwxyz';
    $digits = '0123456789';
    $all = $upper . $lower . $digits;

    $characters = [
        $upper[random_int(0, strlen($upper) - 1)],
        $lower[random_int(0, strlen($lower) - 1)],
        $digits[random_int(0, strlen($digits) - 1)],
    ];

    $allMaxIndex = strlen($all) - 1;
    for ($index = count($characters); $index < 10; $index++) {
        $characters[] = $all[random_int(0, $allMaxIndex)];
    }

    for ($index = count($characters) - 1; $index > 0; $index--) {
        $swapIndex = random_int(0, $index);
        $temp = $characters[$index];
        $characters[$index] = $characters[$swapIndex];
        $characters[$swapIndex] = $temp;
    }

    return implode('', $characters);
}

/*
 * Validate the JSON payload for POST /app/controller/user_reset_password.php (id only).
 */
function user_reset_validate_input(array $input): int
{
    $unsupported = array_diff(array_keys($input), ['id']);

    if ($unsupported !== []) {
        $errors = [];
        foreach ($unsupported as $field) {
            $errors[$field] = 'Không gửi trường ngoài hợp đồng.';
        }
        throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', $errors);
    }

    $id = $input['id'] ?? null;

    if (!is_int($id) || $id < 1) {
        throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', [
            'id' => 'Mã tài khoản phải là số nguyên dương.',
        ]);
    }

    return $id;
}

/*
 * Controller for POST /app/controller/user_reset_password.php (Admin password reset confirmation).
 */
class UserResetPasswordController
{
    private UserModel $model;

    public function __construct(UserModel $model)
    {
        $this->model = $model;
    }

    /*
     * Reset the user password inside a DB transaction and deliver it through T4-A01's shared mail helper.
     * Never exposes the generated plaintext password in responses or logs.
     */
    public function reset(
        array $input,
        ?callable $sendMail = null,
        ?callable $passwordGenerator = null
    ): array {
        $id = user_reset_validate_input($input);
        $newPassword = ($passwordGenerator ?? 'user_generate_temp_password')();
        $mailer = $sendMail ?? static function (string $toEmail, string $userName, string $tempPassword): array {
            return mail_send_reset_password($toEmail, $userName, $tempPassword);
        };

        $result = $this->model->resetPasswordWithMailer($id, $newPassword, $mailer);

        return [
            'message' => 'Đã gửi mật khẩu mới tới ' . $result['email'] . '.',
            'data' => null,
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
            'query' => 'Endpoint cấp lại mật khẩu không nhận tham số truy vấn.',
        ]);
    }

    $input = read_json_body();
    $controller = new UserResetPasswordController(new UserModel($pdo));
    $result = $controller->reset($input);

    json_response(true, $result['message'], $result['data'], 200);
}
