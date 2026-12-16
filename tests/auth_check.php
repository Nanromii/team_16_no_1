<?php
declare(strict_types = 1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Tập lệnh kiểm thử này chỉ được phép chạy từ dòng lệnh.';
    exit(1);
}

require_once __DIR__ . '/../final-api/app/common/auth.php';

/* 
 * Run a single assertion and record its outcome without printing before session operations finish.
 */
function assert_check(bool $condition, string $label, array &$results): void {
    if (!$condition) {
        throw new RuntimeException('LỖI: ' . $label);
    }

    $results[] = 'ĐẠT: ' . $label;
}

/* 
 * Assert that a callable throws ApiException with the expected HTTP status code.
 */
function assert_api_status(callable $callback, int $expectedStatus, string $label, array &$results): void {
    try {
        $callback();
    } catch (ApiException $exception) {
        assert_check($exception->status === $expectedStatus, $label . " (mã {$expectedStatus})", $results);
        return;
    }

    throw new RuntimeException("LỖI: {$label} (kỳ vọng mã {$expectedStatus} nhưng không phát sinh ngoại lệ)");
}

/* 
 * Connect to the local test database configured via environment variables.
 */
function open_test_pdo(): PDO {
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
 * Verify that a public account array contains only allowed keys and no secrets.
 */
function has_exact_keys(array $data, array $expectedKeys): bool {
    $actualKeys = array_keys($data);
    sort($actualKeys);
    sort($expectedKeys);

    return $actualKeys === $expectedKeys;
}

/* 
 * Execute all T2-A01 helper checks against the local seed database and roll back all temporary writes.
 */
function run_auth_checks(): void {
    $results = [];
    $pdo = open_test_pdo();
    auth_prepare_db($pdo);

    // 1. Verify SQL session timezone is +07:00 on the business connection.
    $sqlTz = (string) $pdo->query('SELECT @@session.time_zone')->fetchColumn();
    assert_check($sqlTz === '+07:00', 'Múi giờ phiên cơ sở dữ liệu là +07:00', $results);

    // 2. Verify anonymous session state and initial CSRF token.
    auth_start_session();
    auth_clear_role_slots();
    $initialToken = auth_csrf_token();
    $anonState = auth_current_session($pdo);
    assert_check($anonState['authenticated'] === false, 'Phiên chưa đăng nhập có trạng thái chưa xác thực', $results);
    assert_check($anonState['role'] === null && $anonState['account'] === null, 'Phiên chưa đăng nhập có vai trò và tài khoản rỗng', $results);
    assert_check(auth_is_valid_csrf_token($initialToken), 'Mã xác thực phiên ban đầu đúng định dạng 64 ký tự hệ thập lục phân', $results);
    assert_api_status(static fn () => require_admin($pdo), 403, 'Chưa đăng nhập bị chặn quyền quản trị', $results);
    assert_api_status(static fn () => require_user($pdo), 403, 'Chưa đăng nhập bị chặn quyền người dùng', $results);

    // 3. Verify CSRF validation for POST, PUT, DELETE (missing, invalid, valid), plus GET and OPTIONS bypass.
    foreach (['POST', 'PUT', 'DELETE'] as $writeMethod) {
        $_SERVER['REQUEST_METHOD'] = $writeMethod;
        unset($_SERVER['HTTP_X_CSRF_TOKEN']);
        assert_api_status(
            static fn () => require_csrf_for_write_methods(),
            403,
            "Từ chối yêu cầu {$writeMethod} khi thiếu mã xác thực phiên",
            $results
        );

        $_SERVER['HTTP_X_CSRF_TOKEN'] = str_repeat('0', 64);
        assert_api_status(
            static fn () => require_csrf_for_write_methods(),
            403,
            "Từ chối yêu cầu {$writeMethod} khi sai mã xác thực phiên",
            $results
        );

        $_SERVER['HTTP_X_CSRF_TOKEN'] = $initialToken;
        require_csrf_for_write_methods();
        assert_check(true, "Chấp nhận yêu cầu {$writeMethod} khi đúng mã xác thực phiên", $results);
    }

    foreach (['GET', 'OPTIONS'] as $safeMethod) {
        $_SERVER['REQUEST_METHOD'] = $safeMethod;
        unset($_SERVER['HTTP_X_CSRF_TOKEN']);
        require_csrf_for_write_methods();
        assert_check(true, "Yêu cầu {$safeMethod} không bị chặn mã xác thực phiên", $results);
    }

    // 4. Verify active admin session (seed admin001, actived_flag = 1).
    $fixedAdminLoginTime = '2026-12-15 09:00:00';
    $adminSeed = $pdo->query("SELECT id, login_id FROM admins WHERE login_id = 'admin001' LIMIT 1")->fetch();
    assert_check(is_array($adminSeed), 'Tồn tại tài khoản quản trị mẫu đang hoạt động', $results);
    auth_establish_admin_session($adminSeed, $fixedAdminLoginTime);
    $adminToken = auth_csrf_token();
    assert_check($adminToken !== $initialToken, 'Đổi mã xác thực phiên khi thiết lập phiên quản trị', $results);
    assert_check(isset($_SESSION['admin']) && !isset($_SESSION['user']), 'Thiết lập phiên quản trị đã xóa phiên người dùng còn lại', $results);
    $adminAccount = require_admin($pdo);
    assert_check(has_exact_keys($adminAccount, ['id', 'login_id', 'role', 'logged_in_at']), 'Dữ liệu công khai quản trị không chứa bí mật', $results);
    assert_check(is_int($adminAccount['id']) && $adminAccount['role'] === 'admin', 'Mã định danh quản trị là số nguyên và đúng vai trò', $results);
    assert_check($adminAccount['logged_in_at'] === $fixedAdminLoginTime, 'Thời điểm đăng nhập quản trị được giữ cố định giữa các yêu cầu', $results);
    assert_api_status(static fn () => require_user($pdo), 403, 'Phiên quản trị bị chặn ở quyền người dùng', $results);

    // 5. Verify inactive admin session (seed admin_inactive, actived_flag = 0).
    $inactiveAdmin = $pdo->query("SELECT id, login_id FROM admins WHERE login_id = 'admin_inactive' LIMIT 1")->fetch();
    assert_check(is_array($inactiveAdmin), 'Tồn tại tài khoản quản trị mẫu không hoạt động', $results);
    auth_establish_admin_session($inactiveAdmin, $fixedAdminLoginTime);
    assert_api_status(static fn () => require_admin($pdo), 403, 'Quản trị không hoạt động bị từ chối quyền', $results);
    assert_check(!isset($_SESSION['admin']), 'Phiên quản trị không hoạt động đã bị hủy', $results);

    // 6. Verify active user session (seed user01@example.invalid, status = 1).
    $fixedUserLoginTime = '2026-12-15 10:30:00';
    $activeUser = $pdo->query("SELECT id, email, name, avatar FROM users WHERE email = 'user01@example.invalid' LIMIT 1")->fetch();
    assert_check(is_array($activeUser), 'Tồn tại tài khoản người dùng mẫu đang hoạt động', $results);
    auth_establish_user_session($activeUser, $fixedUserLoginTime);
    $userToken = auth_csrf_token();
    assert_check($userToken !== $adminToken, 'Đổi mã xác thực phiên khi thiết lập phiên người dùng', $results);
    assert_check(isset($_SESSION['user']) && !isset($_SESSION['admin']), 'Thiết lập phiên người dùng đã xóa phiên quản trị còn lại', $results);
    $userAccount = require_user($pdo);
    assert_check(has_exact_keys($userAccount, ['id', 'email', 'name', 'avatar', 'role', 'logged_in_at']), 'Dữ liệu công khai người dùng không chứa bí mật', $results);
    assert_check(is_int($userAccount['id']) && $userAccount['role'] === 'user', 'Mã định danh người dùng là số nguyên và đúng vai trò', $results);
    assert_check($userAccount['logged_in_at'] === $fixedUserLoginTime, 'Thời điểm đăng nhập người dùng được giữ cố định giữa các yêu cầu', $results);
    assert_api_status(static fn () => require_admin($pdo), 403, 'Phiên người dùng bị chặn ở quyền quản trị', $results);

    // 7. Verify locked user (user19, status = 2) and unactivated user (user20, status = 0).
    $lockedUser = $pdo->query("SELECT id, email, name, avatar FROM users WHERE email = 'user19@example.invalid' LIMIT 1")->fetch();
    auth_establish_user_session($lockedUser, $fixedUserLoginTime);
    assert_api_status(static fn () => require_user($pdo), 403, 'Người dùng bị khóa bị từ chối quyền', $results);
    assert_check(!isset($_SESSION['user']), 'Phiên người dùng bị khóa đã bị hủy', $results);
    $unactivatedUser = $pdo->query("SELECT id, email, name, avatar FROM users WHERE email = 'user20@example.invalid' LIMIT 1")->fetch();
    auth_establish_user_session($unactivatedUser, $fixedUserLoginTime);
    assert_api_status(static fn () => require_user($pdo), 403, 'Người dùng chưa kích hoạt bị từ chối quyền', $results);
    assert_check(!isset($_SESSION['user']), 'Phiên người dùng chưa kích hoạt đã bị hủy', $results);

    // 8. Verify live DB status revocation and deletion inside a rolled-back transaction.
    $pdo->beginTransaction();

    try {
        auth_establish_user_session($activeUser, $fixedUserLoginTime);
        assert_check(require_user($pdo)['id'] === (int) $activeUser['id'], 'Người dùng hợp lệ trước khi thay đổi trạng thái', $results);
        $lockStmt = $pdo->prepare('UPDATE users SET status = 2 WHERE id = :id');
        $lockStmt->execute(['id' => (int) $activeUser['id']]);
        assert_api_status(static fn () => require_user($pdo), 403, 'Người dùng mất quyền ngay ở yêu cầu kế tiếp khi bị khóa', $results);
        assert_check(!isset($_SESSION['user']), 'Phiên người dùng vừa bị khóa đã được xóa sạch', $results);

        // Simulate a session pointing to a deleted user ID.
        $_SESSION['user'] = [
            'id' => 99999999,
            'email' => 'da-xoa@example.invalid',
            'name' => 'Người dùng đã xóa',
            'avatar' => '',
            'role' => 'user',
            'logged_in_at' => $fixedUserLoginTime,
        ];
        assert_api_status(static fn () => require_user($pdo), 403, 'Người dùng không còn trong cơ sở dữ liệu bị từ chối quyền', $results);
        assert_check(!isset($_SESSION['user']), 'Phiên người dùng đã bị xóa khỏi cơ sở dữ liệu được hủy sạch', $results);
    } finally {
        $pdo->rollBack();
    }

    // 9. Verify dual-role session anomaly is automatically invalidated.
    $_SESSION['admin'] = auth_build_public_admin($adminSeed, $fixedAdminLoginTime);
    $_SESSION['user'] = auth_build_public_user($activeUser, $fixedUserLoginTime);
    $dualState = auth_current_session($pdo);
    assert_check(
        $dualState['authenticated'] === false && !isset($_SESSION['admin']) && !isset($_SESSION['user']),
        'Tự động hủy phiên khi tồn tại đồng thời cả hai vai trò',
        $results
    );

    // 10. Verify logout clears roles and rotates CSRF token.
    auth_establish_admin_session($adminSeed, $fixedAdminLoginTime);
    $tokenBeforeLogout = auth_csrf_token();
    auth_logout_session();
    $tokenAfterLogout = auth_csrf_token();
    assert_check(!isset($_SESSION['admin']) && !isset($_SESSION['user']), 'Đăng xuất xóa sạch cả hai vai trò trong phiên', $results);
    assert_check($tokenAfterLogout !== $tokenBeforeLogout, 'Đăng xuất tạo mới mã xác thực phiên', $results);

    foreach ($results as $line) {
        echo $line . PHP_EOL;
    }

    echo 'Hoàn tất xác minh ' . count($results) . ' kiểm tra xác thực, phiên và mã chống giả mạo.' . PHP_EOL;
}

run_auth_checks();