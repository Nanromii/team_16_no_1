<?php
declare(strict_types = 1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Tập lệnh kiểm thử này chỉ được phép chạy từ dòng lệnh.';
    exit(1);
}

require_once __DIR__ . '/../final-api/app/controller/login.php';
require_once __DIR__ . '/../final-api/app/controller/logout.php';

/* 
 * Record a passed assertion or abort immediately on failure.
 */
function assert_login_check(bool $condition, string $label, array &$results): void {
    if (!$condition) {
        throw new RuntimeException('LỖI: ' . $label);
    }

    $results[] = 'ĐẠT: ' . $label;
}

/* 
 * Assert that a callable throws ApiException with the expected HTTP status and optional field error.
 */
function assert_login_error(callable $callback, int $expectedStatus, string $label, array &$results, ?string $expectedErrorKey = null, ?string $expectedMessage = null): void {
    try {
        $callback();
    } catch (ApiException $exception) {
        assert_login_check($exception->status === $expectedStatus, "{$label} (mã {$expectedStatus})", $results);

        if ($expectedErrorKey !== null) {
            assert_login_check(
                isset($exception->errors[$expectedErrorKey]) && is_string($exception->errors[$expectedErrorKey]),
                "{$label} (có lỗi tại trường {$expectedErrorKey})",
                $results
            );
        }

        if ($expectedMessage !== null) {
            assert_login_check(
                $exception->getMessage() === $expectedMessage,
                "{$label} (khớp thông báo)",
                $results
            );
        }
        return;
    }

    throw new RuntimeException("LỖI: {$label} (kỳ vọng mã {$expectedStatus} nhưng không phát sinh ngoại lệ)");
}

/* 
 * Connect to the local seed database configured via environment variables.
 */
function open_login_test_pdo(): PDO {
    $dsn = getenv('NO1_TEST_DSN') ?: 'mysql:host=127.0.0.1;port=3306;dbname=final_course;charset=utf8mb4';
    $user = getenv('NO1_TEST_USER') ?: 'root';
    $pass = getenv('NO1_TEST_PASS') ?: '';

    return new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ]);
}

/* 
 * Verify that an array contains only the allowed public keys and no secret fields.
 */
function has_exact_public_keys(array $data, array $expectedKeys): bool {
    $actualKeys = array_keys($data);
    sort($actualKeys);
    sort($expectedKeys);

    return $actualKeys === $expectedKeys;
}

/* 
 * Execute all T2-A02 backend login/logout checks inside a rolled-back transaction so seed data stays intact.
 */
function run_login_logout_checks(): void {
    $results = [];
    $pdo = open_login_test_pdo();
    $model = new AuthModel($pdo);
    $loginController = new LoginController($model);
    $logoutController = new LogoutController($pdo);
    auth_start_session();
    auth_clear_role_slots();
    $genericError = 'Tài khoản hoặc mật khẩu không đúng.';
    $unactivatedError = 'Tài khoản chưa được kích hoạt. Vui lòng kiểm tra email.';
    $lockedError = 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.';

    // 1. Validate missing, empty, whitespace, short, and wrong-type fields (HTTP 422).
    assert_login_error(static fn () => $loginController->authenticate([]), 422, 'Thiếu cả hai trường đăng nhập', $results, 'login');
    assert_login_error(static fn () => $loginController->authenticate(['login' => '   ', 'password' => 'UserDemo123']), 422, 'Tên đăng nhập chỉ chứa khoảng trắng', $results, 'login');
    assert_login_error(static fn () => $loginController->authenticate(['login' => 'abc', 'password' => 'UserDemo123']), 422, 'Tên đăng nhập ngắn hơn 4 ký tự', $results, 'login');
    assert_login_error(static fn () => $loginController->authenticate(['login' => 'admin001', 'password' => '12345']), 422, 'Mật khẩu ngắn hơn 6 ký tự', $results, 'password');
    assert_login_error(static fn () => $loginController->authenticate(['login' => 12345, 'password' => 'AdminDemo123']), 422, 'Tên đăng nhập sai kiểu dữ liệu', $results, 'login');
    assert_login_error(static fn () => $loginController->authenticate(['login' => 'admin001', 'password' => ['AdminDemo123']]), 422, 'Mật khẩu sai kiểu dữ liệu', $results, 'password');

    // 2. Verify password is never trimmed while login text is trimmed.
    assert_login_error(
        static fn () => $loginController->authenticate(['login' => 'admin001', 'password' => ' AdminDemo123 ']),
        403,
        'Không cắt khoảng trắng ở mật khẩu quản trị',
        $results,
        'login',
        $genericError
    );

    // 3. Verify inactive admin, unknown login, and wrong passwords return the uniform HTTP 403 message.
    assert_login_error(
        static fn () => $loginController->authenticate(['login' => 'admin_inactive', 'password' => 'AdminDemo123']),
        403,
        'Quản trị không hoạt động bị từ chối đăng nhập',
        $results,
        'login',
        $genericError
    );
    assert_login_error(
        static fn () => $loginController->authenticate(['login' => 'khongtontai@example.invalid', 'password' => 'UserDemo123']),
        403,
        'Tài khoản không tồn tại bị từ chối đăng nhập',
        $results,
        'login',
        $genericError
    );
    assert_login_error(
        static fn () => $loginController->authenticate(['login' => 'user01@example.invalid', 'password' => 'SaiMatKhau99']),
        403,
        'Người dùng sai mật khẩu nhận lỗi chung',
        $results,
        'login',
        $genericError
    );

    // 4. Verify status = 0 and status = 2 users: wrong password gives generic error, correct password gives status error.
    assert_login_error(
        static fn () => $loginController->authenticate(['login' => 'user20@example.invalid', 'password' => 'SaiMatKhau99']),
        403,
        'Người dùng chưa kích hoạt nhập sai mật khẩu nhận lỗi chung',
        $results,
        'login',
        $genericError
    );
    assert_login_error(
        static fn () => $loginController->authenticate(['login' => 'user20@example.invalid', 'password' => 'UserDemo123']),
        403,
        'Người dùng chưa kích hoạt nhập đúng mật khẩu nhận thông báo chưa kích hoạt',
        $results,
        'login',
        $unactivatedError
    );
    assert_login_error(
        static fn () => $loginController->authenticate(['login' => 'user19@example.invalid', 'password' => 'SaiMatKhau99']),
        403,
        'Người dùng bị khóa nhập sai mật khẩu nhận lỗi chung',
        $results,
        'login',
        $genericError
    );
    assert_login_error(
        static fn () => $loginController->authenticate(['login' => 'user19@example.invalid', 'password' => 'UserDemo123']),
        403,
        'Người dùng bị khóa nhập đúng mật khẩu nhận thông báo bị khóa',
        $results,
        'login',
        $lockedError
    );

    // 5. Verify admin login with outer spaces trimmed, CSRF rotation, and clean public payload.
    $guestToken = auth_csrf_token();
    $adminResult = $loginController->authenticate(['login' => '  admin001  ', 'password' => 'AdminDemo123']);
    $adminToken = auth_csrf_token();
    assert_login_check($adminResult['role'] === 'admin', 'Đăng nhập quản trị mẫu thành công (cắt khoảng trắng ngoài)', $results);
    assert_login_check(!array_key_exists('csrf_token', $adminResult), 'Phản hồi đăng nhập không trả mã xác thực phiên', $results);
    assert_login_check(
        has_exact_public_keys($adminResult['account'], ['id', 'login_id', 'role', 'logged_in_at']),
        'Tài khoản công khai quản trị đúng hợp đồng và không lộ bí mật',
        $results
    );
    assert_login_check($adminToken !== $guestToken, 'Mã xác thực phiên được tạo mới sau khi quản trị đăng nhập', $results);

    // 6. Run database-mutating checks inside a transaction and roll back afterward.
    $pdo->beginTransaction();

    try {
        // 6a. User login clears admin slot, rotates CSRF token, and updates users.last_login
        $beforeLastLogin = $pdo->query("SELECT last_login FROM users WHERE email = 'user01@example.invalid' LIMIT 1")->fetchColumn();
        $userResult = $loginController->authenticate(['login' => '  user01@example.invalid  ', 'password' => 'UserDemo123']);
        $userToken = auth_csrf_token();
        $afterLastLogin = $pdo->query("SELECT last_login FROM users WHERE email = 'user01@example.invalid' LIMIT 1")->fetchColumn();
        assert_login_check($userResult['role'] === 'user', 'Đăng nhập người dùng mẫu thành công', $results);
        assert_login_check(!array_key_exists('csrf_token', $userResult), 'Phản hồi đăng nhập người dùng không trả mã xác thực phiên', $results);
        assert_login_check(
            has_exact_public_keys($userResult['account'], ['id', 'email', 'name', 'avatar', 'role', 'logged_in_at']),
            'Tài khoản công khai người dùng đúng hợp đồng và không lộ bí mật',
            $results
        );
        assert_login_check(!isset($_SESSION['admin']) && isset($_SESSION['user']), 'Chuyển từ quản trị sang người dùng đã xóa phiên quản trị cũ', $results);
        assert_login_check($userToken !== $adminToken, 'Mã xác thực phiên được tạo mới sau khi người dùng đăng nhập', $results);
        assert_login_check(is_string($afterLastLogin) && $afterLastLogin !== '' && $afterLastLogin !== $beforeLastLogin, 'Cập nhật users.last_login sau khi người dùng đăng nhập', $results);
        assert_login_error(static fn () => require_admin($pdo), 403, 'Sau khi đổi sang phiên người dùng không còn quyền quản trị', $results);

        // 6b. Collision test: users.email equals admins.login_id ('admin001'); admin password must NOT fall back to admins.
        $insertUser = $pdo->prepare(
            "INSERT INTO users (email, password, name, avatar, introduction, status)
             VALUES ('admin001', :password, 'Trùng mã quản trị', '', '', 1)"
        );
        $insertUser->execute(['password' => password_hash('OnlyUserPass99', PASSWORD_BCRYPT)]);
        assert_login_error(
            static fn () => $loginController->authenticate(['login' => 'admin001', 'password' => 'AdminDemo123']),
            403,
            'Khi users.email trùng admins.login_id và sai mật khẩu user thì không fallback sang admins',
            $results,
            'login',
            $genericError
        );

        // 6c. Live DB status lock revokes the active user session on the next request.
        $loginController->authenticate(['login' => 'user01@example.invalid', 'password' => 'UserDemo123']);
        $lockUser = $pdo->prepare("UPDATE users SET status = 2 WHERE email = 'user01@example.invalid'");
        $lockUser->execute();
        assert_login_error(static fn () => require_user($pdo), 403, 'Khóa tài khoản trong cơ sở dữ liệu có hiệu lực ở yêu cầu kế tiếp', $results);

        // 6d. Logout clears authenticated session, rotates CSRF token, and rejects repeated logout.
        $loginController->authenticate(['login' => 'admin001', 'password' => 'OnlyUserPass99']);
        $tokenBeforeLogout = auth_csrf_token();
        $logoutController->performLogout([]);
        $tokenAfterLogout = auth_csrf_token();
        $afterLogoutState = auth_current_session($pdo);
        assert_login_check($afterLogoutState['authenticated'] === false, 'Phiên sau đăng xuất có trạng thái chưa đăng nhập', $results);
        assert_login_check($tokenAfterLogout !== $tokenBeforeLogout, 'Đăng xuất tạo mới mã xác thực phiên', $results);
        assert_login_error(static fn () => $logoutController->performLogout([]), 403, 'Gọi đăng xuất lại khi đã thoát bị từ chối', $results);
    } finally {
        $pdo->rollBack();
    }

    foreach ($results as $line) {
        echo $line . PHP_EOL;
    }

    echo 'Hoàn tất xác minh ' . count($results) . ' kiểm tra đăng nhập và đăng xuất.' . PHP_EOL;
}

run_login_logout_checks();