<?php
declare(strict_types = 1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../model/auth.php';

/* 
 * Controller for GET /app/controller/session.php
 * Initialize the PHP session, re-verify any logged-in account, and return the CSRF token.
 */
class SessionController {
    private AuthModel $model;

    public function __construct(AuthModel $model) {
        $this->model = $model;
    }

    /* 
     * Return the current authentication state and session CSRF token inside the standard JSON envelope.
     */
    public function show(): void {
        $session = auth_current_session_with_model($this->model);
        $payload = [
            'authenticated' => $session['authenticated'],
            'role' => $session['role'],
            'account' => $session['account'],
            'csrf_token' => auth_csrf_token(),
        ];
        json_response(true, 'Đã tải trạng thái phiên.', $payload, 200);
    }
}

// Execute requests only when this controller is invoked directly.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['GET']);
    $controller = new SessionController(new AuthModel(db()));
    $controller->show();
}