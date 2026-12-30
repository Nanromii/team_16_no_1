<?php
declare(strict_types = 1);

require_once __DIR__ . '/api.php';
require_once __DIR__ . '/../model/auth.php';

/* 
 * Configure the SQL session timezone (+07:00) on a business PDO connection.
 */
function auth_prepare_db(PDO $db): PDO {
    return AuthModel::configureConnectionTimezone($db);
}

/* 
 * Determine whether the current HTTP request was received over HTTPS.
 */
function auth_is_https_request(): bool {
    $https = $_SERVER['HTTPS'] ?? '';

    if (is_string($https) && $https !== '' && strtolower($https) !== 'off') {
        return true;
    }

    return (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

/* 
 * Build secure session cookie parameters compatible with local HTTP (127.0.0.1) and HTTPS.
 */
function auth_session_cookie_options(): array {
    return [
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => auth_is_https_request(),
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

/* 
 * Start the PHP session with strict mode and hardened cookie attributes.
 */
function auth_start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $cookieOptions = auth_session_cookie_options();
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', $cookieOptions['samesite']);
    ini_set('session.cookie_secure', $cookieOptions['secure'] ? '1' : '0');
    session_set_cookie_params($cookieOptions);
    session_start();
}

/* 
 * Safely regenerate the PHP session identifier and delete the previous session storage.
 */
function auth_regenerate_session_id(): void {
    if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
        session_regenerate_id(true);
    }
}

/* 
 * Return the current local timestamp in Asia/Ho_Chi_Minh (UTC+7) formatted for the API contract.
 */
function auth_now_vietnam(): string {
    $timezone = new DateTimeZone('Asia/Ho_Chi_Minh');

    return (new DateTimeImmutable('now', $timezone))->format('Y-m-d H:i:s');
}

/* 
 * Generate a cryptographically secure 64-character hexadecimal token.
 */
function auth_generate_token(): string {
    return bin2hex(random_bytes(32));
}

/* 
 * Check whether a value is a valid 64-character lowercase hexadecimal CSRF token.
 */
function auth_is_valid_csrf_token(mixed $token): bool {
    return is_string($token) && preg_match('/^[a-f0-9]{64}$/', $token) === 1;
}

/* 
 * Return the current session CSRF token, initializing one if absent or malformed.
 */
function auth_csrf_token(): string {
    auth_start_session();

    if (!auth_is_valid_csrf_token($_SESSION['csrf_token'] ?? null)) {
        $_SESSION['csrf_token'] = auth_generate_token();
    }

    return $_SESSION['csrf_token'];
}

/* 
 * Replace the session CSRF token with a newly generated value (used on login and logout).
 */
function auth_rotate_csrf_token(): string {
    auth_start_session();
    $_SESSION['csrf_token'] = auth_generate_token();

    return $_SESSION['csrf_token'];
}

/* 
 * Read the X-CSRF-Token header from the incoming HTTP request.
 */
function auth_read_csrf_header(): string {
    $header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    return is_string($header) ? $header : '';
}

/* 
 * Verify the request X-CSRF-Token header against the session token using constant-time comparison.
 */
function require_csrf(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
        return;
    }

    auth_start_session();
    $expected = $_SESSION['csrf_token'] ?? null;
    $provided = auth_read_csrf_header();

    if (!auth_is_valid_csrf_token($expected) || $provided === '' || !hash_equals($expected, $provided)) {
        throw new ApiException(403, 'Mã xác thực phiên không hợp lệ hoặc đã hết hạn.');
    }
}

/* 
 * Enforce CSRF validation automatically for state-changing HTTP methods (POST, PUT, DELETE).
 */
function require_csrf_for_write_methods(): void {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if (in_array($method, ['POST', 'PUT', 'DELETE'], true)) {
        require_csrf();
    }
}

/* 
 * Remove both admin and user identity slots from the active session.
 */
function auth_clear_role_slots(): void {
    unset($_SESSION['admin'], $_SESSION['user']);
}

/* 
 * Invalidate any authenticated identity, rotate the session ID, and rotate the CSRF token.
 */
function auth_invalidate_session(): void {
    auth_start_session();
    auth_clear_role_slots();
    auth_regenerate_session_id();
    auth_rotate_csrf_token();
}

/* 
 * Build the public admin account shape defined by the shared API contract.
 */
function auth_build_public_admin(array $admin, string $loggedInAt): array {
    return [
        'id' => (int) $admin['id'],
        'login_id' => (string) $admin['login_id'],
        'role' => 'admin',
        'logged_in_at' => $loggedInAt,
    ];
}

/* 
 * Build the public user account shape defined by the shared API contract.
 */
function auth_build_public_user(array $user, string $loggedInAt): array {
    return [
        'id' => (int) $user['id'],
        'email' => (string) $user['email'],
        'name' => (string) $user['name'],
        'avatar' => (string) $user['avatar'],
        'role' => 'user',
        'logged_in_at' => $loggedInAt,
    ];
}

/* 
 * Establish an authenticated admin session after credential verification (called by A02 login).
 * Clear any previous user slot, regenerate the session ID, and rotate the CSRF token.
 */
function auth_establish_admin_session(array $admin, ?string $loggedInAt = null): array {
    auth_start_session();
    auth_clear_role_slots();
    auth_regenerate_session_id();
    $timestamp = $loggedInAt ?? auth_now_vietnam();
    $account = auth_build_public_admin($admin, $timestamp);
    $_SESSION['admin'] = $account;
    auth_rotate_csrf_token();

    return $account;
}

/* 
 * Establish an authenticated user session after credential verification (called by A02 login).
 * Clear any previous admin slot, regenerate the session ID, and rotate the CSRF token.
 */
function auth_establish_user_session(array $user, ?string $loggedInAt = null): array {
    auth_start_session();
    auth_clear_role_slots();
    auth_regenerate_session_id();
    $timestamp = $loggedInAt ?? auth_now_vietnam();
    $account = auth_build_public_user($user, $timestamp);
    $_SESSION['user'] = $account;
    auth_rotate_csrf_token();

    return $account;
}

/*
 * Update the cached public name and avatar inside $_SESSION['user'] after a profile edit
 * while strictly preserving the original id, email, role, and logged_in_at timestamp.
 */
function auth_update_user_session_profile(array $profile): ?array {
    auth_start_session();
    $identity = auth_extract_session_identity($_SESSION['user'] ?? null);

    if ($identity === null) {
        return null;
    }

    $account = auth_build_public_user([
        'id' => $identity['id'],
        'email' => (string) ($profile['email'] ?? ($_SESSION['user']['email'] ?? '')),
        'name' => (string) ($profile['name'] ?? ($_SESSION['user']['name'] ?? '')),
        'avatar' => (string) ($profile['avatar'] ?? ($_SESSION['user']['avatar'] ?? '')),
    ], $identity['logged_in_at']);
    $_SESSION['user'] = $account;

    return $account;
}

/*
 * Regenerate the PHP session identifier and rotate the CSRF token after a user password change
 * while keeping the authenticated user session and original logged_in_at timestamp intact.
 */
function auth_rotate_session_after_password_change(): void {
    auth_start_session();
    auth_regenerate_session_id();
    auth_rotate_csrf_token();
}

/* 
 * Terminate the authenticated session on logout (called by A02 logout).
 * Clear both roles, regenerate the session ID, and rotate the CSRF token.
 */
function auth_logout_session(): void {
    auth_invalidate_session();
}

/* 
 * Extract the single active role slot from $_SESSION, invalidating if both slots coexist.
 */
function auth_extract_session_role(): ?string {
    $hasAdmin = array_key_exists('admin', $_SESSION);
    $hasUser = array_key_exists('user', $_SESSION);

    if ($hasAdmin && $hasUser) {
        auth_invalidate_session();

        return null;
    }

    if ($hasAdmin) {
        return 'admin';
    }

    if ($hasUser) {
        return 'user';
    }

    return null;
}

/* 
 * Validate the minimal structure stored inside an auth session slot.
 */
function auth_extract_session_identity(mixed $slot): ?array {
    if (!is_array($slot)) {
        return null;
    }

    $id = $slot['id'] ?? null;
    $loggedInAt = $slot['logged_in_at'] ?? null;

    if (!is_int($id) || $id < 1 || !is_string($loggedInAt) || $loggedInAt === '') {
        return null;
    }

    return [
        'id' => $id,
        'logged_in_at' => $loggedInAt,
    ];
}

/* 
 * Re-verify the stored admin identity against the database (actived_flag must equal 1).
 */
function auth_resolve_admin_session(AuthModel $model): ?array {
    $identity = auth_extract_session_identity($_SESSION['admin'] ?? null);

    if ($identity === null) {
        auth_invalidate_session();

        return null;
    }

    $admin = $model->findAdminById($identity['id']);

    if ($admin === null || $admin['actived_flag'] !== 1) {
        auth_invalidate_session();

        return null;
    }

    $account = auth_build_public_admin($admin, $identity['logged_in_at']);
    $_SESSION['admin'] = $account;

    return $account;
}

/* 
 * Re-verify the stored user identity against the database (status must equal 1).
 */
function auth_resolve_user_session(AuthModel $model): ?array {
    $identity = auth_extract_session_identity($_SESSION['user'] ?? null);

    if ($identity === null) {
        auth_invalidate_session();

        return null;
    }

    $user = $model->findUserById($identity['id']);

    if ($user === null || $user['status'] !== 1) {
        auth_invalidate_session();

        return null;
    }

    $account = auth_build_public_user($user, $identity['logged_in_at']);
    $_SESSION['user'] = $account;

    return $account;
}

/* 
 * Resolve the current session authentication state using an AuthModel instance.
 */
function auth_current_session_with_model(AuthModel $model): array {
    auth_start_session();
    $role = auth_extract_session_role();

    if ($role === 'admin') {
        $account = auth_resolve_admin_session($model);

        if ($account !== null) {
            return [
                'authenticated' => true,
                'role' => 'admin',
                'account' => $account,
            ];
        }
    } elseif ($role === 'user') {
        $account = auth_resolve_user_session($model);

        if ($account !== null) {
            return [
                'authenticated' => true,
                'role' => 'user',
                'account' => $account,
            ];
        }
    }

    return [
        'authenticated' => false,
        'role' => null,
        'account' => null,
    ];
}

/* 
 * Resolve the current session authentication state using a PDO connection.
 */
function auth_current_session(PDO $db): array {
    return auth_current_session_with_model(new AuthModel($db));
}

/* 
 * Require an active admin session on the server; reject unauthenticated or user sessions with HTTP 403.
 */
function require_admin(PDO $db): array {
    $session = auth_current_session($db);

    if (!$session['authenticated'] || $session['role'] !== 'admin') {
        throw new ApiException(403, 'Bạn không có quyền truy cập chức năng quản trị.');
    }

    return $session['account'];
}

/* 
 * Require an active user session on the server; reject unauthenticated, inactive, or admin sessions with HTTP 403.
 */
function require_user(PDO $db): array {
    $session = auth_current_session($db);

    if (!$session['authenticated'] || $session['role'] !== 'user') {
        throw new ApiException(403, 'Bạn không có quyền truy cập chức năng người dùng.');
    }

    return $session['account'];
}

/* 
 * Require any active authenticated session (admin or user); useful for logout and shared authenticated actions.
 */
function require_authenticated(PDO $db): array {
    $session = auth_current_session($db);

    if (!$session['authenticated']) {
        throw new ApiException(403, 'Vui lòng đăng nhập để tiếp tục.');
    }

    return [
        'role' => $session['role'],
        'account' => $session['account'],
    ];
}