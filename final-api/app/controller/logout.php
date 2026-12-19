<?php
declare(strict_types = 1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';

/* 
 * Controller for POST /app/controller/logout.php
 * Require an active authenticated session and a valid CSRF token, then clear the session.
 */
class LogoutController {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = auth_prepare_db($db);
    }

    /* 
     * Handle an HTTP logout request and return HTTP 200 with data set to null.
     */
    public function logout(array $input): void {
        $this->performLogout($input);
        json_response(true, 'Đăng xuất thành công.', null, 200);
    }

    /* 
     * Verify the active session against the database, clear both role slots, and rotate CSRF state.
     */
    public function performLogout(array $input): void {
        if ($input !== []) {
            throw new ApiException(400, 'Yêu cầu đăng xuất không chấp nhận tham số bổ sung.');
        }

        require_authenticated($this->db);
        auth_logout_session();
    }
}

// Execute requests only when this controller is invoked directly.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['POST']);
    require_csrf();
    $input = read_json_body();
    $controller = new LogoutController(db());
    $controller->logout($input);
}