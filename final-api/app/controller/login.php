<?php
declare(strict_types = 1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../model/auth.php';

/* 
 * Controller for POST /app/controller/login.php
 * Authenticate users first and admins second, enforce account status rules, rotate session and CSRF state, and return only public account fields.
 */
class LoginController {
    private const INVALID_CREDENTIALS_MESSAGE = 'Tài khoản hoặc mật khẩu không đúng.';
    private const UNACTIVATED_USER_MESSAGE = 'Tài khoản chưa được kích hoạt. Vui lòng kiểm tra email.';
    private const LOCKED_USER_MESSAGE = 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.';

    private AuthModel $model;

    public function __construct(AuthModel $model) {
        $this->model = $model;
    }

    /* 
     * Handle an HTTP login request and output the standard JSON envelope.
     */
    public function login(array $input): void {
        $result = $this->authenticate($input);
        json_response(true, 'Đăng nhập thành công.', $result, 200);
    }

    /* 
     * Validate credentials, verify users before admins without fallback, and establish the session.
     */
    public function authenticate(array $input): array {
        $credentials = $this->validateInput($input);
        $user = $this->model->findUserForLogin($credentials['login']);

        if ($user !== null) {
            return $this->authenticateUser($user, $credentials['password']);
        }

        return $this->authenticateAdmin($credentials['login'], $credentials['password']);
    }

    /* 
     * Validate the login and password fields according to the shared API contract.
     * Login text is trimmed; password is never trimmed.
     */
    private function validateInput(array $input): array {
        $errors = [];
        $login = $this->validateLoginField($input, $errors);
        $password = $this->validatePasswordField($input, $errors);

        if ($errors !== []) {
            throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', $errors);
        }

        return [
            'login' => $login,
            'password' => $password,
        ];
    }

    /* 
     * Validate that login is a valid UTF-8 string and at least 4 characters after trimming.
     */
    private function validateLoginField(array $input, array &$errors): string {
        if (!array_key_exists('login', $input)) {
            $errors['login'] = 'Hãy nhập tên đăng nhập.';

            return '';
        }

        $raw = $input['login'];

        if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8')) {
            $errors['login'] = 'Tên đăng nhập phải là chuỗi ký tự hợp lệ.';

            return '';
        }

        $trimmed = trim($raw);

        if ($trimmed === '') {
            $errors['login'] = 'Hãy nhập tên đăng nhập.';
        } elseif (mb_strlen($trimmed, 'UTF-8') < 4) {
            $errors['login'] = 'Hãy nhập tên đăng nhập tối thiểu 4 ký tự.';
        }

        return $trimmed;
    }

    /* 
     * Validate that password is a valid UTF-8 string and at least 6 characters without trimming.
     */
    private function validatePasswordField(array $input, array &$errors): string {
        if (!array_key_exists('password', $input)) {
            $errors['password'] = 'Hãy nhập mật khẩu.';

            return '';
        }

        $raw = $input['password'];

        if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8')) {
            $errors['password'] = 'Mật khẩu phải là chuỗi ký tự hợp lệ.';

            return '';
        }

        if ($raw === '') {
            $errors['password'] = 'Hãy nhập mật khẩu.';
        } elseif (mb_strlen($raw, 'UTF-8') < 6) {
            $errors['password'] = 'Hãy nhập mật khẩu tối thiểu 6 ký tự.';
        }

        return $raw;
    }

    /* 
     * Verify a matched user record; stop immediately on wrong password and never fall back to admins.
     */
    private function authenticateUser(array $user, string $password): array {
        if (!password_verify($password, $user['password'])) {
            $this->throwInvalidCredentials();
        }

        $this->assertUserIsActive($user['status']);
        $this->model->updateUserLastLogin($user['id']);
        $account = auth_establish_user_session($user);

        return [
            'role' => 'user',
            'account' => $account,
        ];
    }

    /* 
     * Enforce user account status rules after the password has been verified.
     */
    private function assertUserIsActive(int $status): void {
        if ($status === 0) {
            throw new ApiException(403, self::UNACTIVATED_USER_MESSAGE, [
                'login' => self::UNACTIVATED_USER_MESSAGE,
            ]);
        }

        if ($status === 2) {
            throw new ApiException(403, self::LOCKED_USER_MESSAGE, [
                'login' => self::LOCKED_USER_MESSAGE,
            ]);
        }

        if ($status !== 1) {
            $this->throwInvalidCredentials();
        }
    }

    /* 
     * Verify an active admin record when no user account matches the submitted login identifier.
     */
    private function authenticateAdmin(string $loginId, string $password): array {
        $admin = $this->model->findActiveAdminForLogin($loginId);

        if ($admin === null || !password_verify($password, $admin['password'])) {
            $this->throwInvalidCredentials();
        }

        $account = auth_establish_admin_session($admin);

        return [
            'role' => 'admin',
            'account' => $account,
        ];
    }

    /* 
     * Throw the uniform HTTP 403 error without revealing which table or field failed.
     */
    private function throwInvalidCredentials(): never {
        throw new ApiException(403, self::INVALID_CREDENTIALS_MESSAGE, [
            'login' => self::INVALID_CREDENTIALS_MESSAGE,
        ]);
    }
}

// Execute requests only when this controller is invoked directly.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['POST']);
    require_csrf();
    $input = read_json_body();
    $controller = new LoginController(new AuthModel(db()));
    $controller->login($input);
}