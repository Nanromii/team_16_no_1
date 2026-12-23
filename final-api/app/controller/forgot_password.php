<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../model/user.php';

const FORGOT_PASSWORD_MAX_ATTEMPTS = 5;
const FORGOT_PASSWORD_WINDOW_SECONDS = 600;
const FORGOT_PASSWORD_GENERIC_MESSAGE = 'Đã ghi nhận yêu cầu. Nếu email đã đăng ký, mật khẩu mới sẽ được gửi tới email sau khi quản trị viên xác nhận.';

/*
 * Validate the forgot-password JSON payload and return a trimmed valid email address.
 */
function forgot_password_validate_input(array $input): string
{
    $unsupported = array_diff(array_keys($input), ['email']);

    if ($unsupported !== []) {
        $errors = [];
        foreach ($unsupported as $field) {
            $errors[$field] = 'Không gửi trường ngoài hợp đồng.';
        }
        throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', $errors);
    }

    $rawEmail = $input['email'] ?? null;

    if (!is_string($rawEmail) || !mb_check_encoding($rawEmail, 'UTF-8')) {
        throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', [
            'email' => 'Hãy nhập email.',
        ]);
    }

    $email = trim($rawEmail);

    if ($email === '') {
        throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', [
            'email' => 'Hãy nhập email.',
        ]);
    }

    if (
        mb_strlen($email, 'UTF-8') > 100
        || preg_match('/[\r\n\0]/', $email) === 1
        || filter_var($email, FILTER_VALIDATE_EMAIL) === false
    ) {
        throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', [
            'email' => 'Email không đúng định dạng.',
        ]);
    }

    return $email;
}

/*
 * Enforce the session sliding-window rate limit (maximum 5 requests per 10 minutes).
 */
function forgot_password_enforce_rate_limit(?int $nowTimestamp = null): void
{
    auth_start_session();
    $now = $nowTimestamp ?? time();
    $cutoff = $now - FORGOT_PASSWORD_WINDOW_SECONDS;
    $existing = $_SESSION['forgot_password_attempts'] ?? [];
    $recent = [];

    if (is_array($existing)) {
        foreach ($existing as $timestamp) {
            if (is_int($timestamp) && $timestamp > $cutoff && $timestamp <= $now) {
                $recent[] = $timestamp;
            }
        }
    }

    if (count($recent) >= FORGOT_PASSWORD_MAX_ATTEMPTS) {
        $_SESSION['forgot_password_attempts'] = $recent;
        throw new ApiException(429, 'Vui lòng thử lại sau.');
    }

    $recent[] = $now;
    $_SESSION['forgot_password_attempts'] = $recent;
}

/*
 * Controller for POST /app/controller/forgot_password.php.
 * Never sends email and never reveals whether an email exists or its account status.
 */
class ForgotPasswordController
{
    private UserModel $model;

    public function __construct(UserModel $model)
    {
        $this->model = $model;
    }

    /*
     * Validate request input, apply session rate limiting, flag active accounts, and return a neutral response.
     */
    public function submit(array $input, ?int $nowTimestamp = null): array
    {
        $email = forgot_password_validate_input($input);
        forgot_password_enforce_rate_limit($nowTimestamp);
        $this->model->requestPasswordResetByEmail($email);

        return [
            'message' => FORGOT_PASSWORD_GENERIC_MESSAGE,
            'data' => null,
        ];
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['POST']);
    require_csrf();

    if ($_GET !== []) {
        throw new ApiException(422, 'Tham số truy vấn không được hỗ trợ.', [
            'query' => 'Endpoint quên mật khẩu không nhận tham số truy vấn.',
        ]);
    }

    $input = read_json_body();
    $pdo = auth_prepare_db(db());
    $controller = new ForgotPasswordController(new UserModel($pdo));
    $result = $controller->submit($input);

    json_response(true, $result['message'], $result['data'], 200);
}
