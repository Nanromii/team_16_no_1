<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../model/registration.php';

/*
 * Validate query keys and parse the 64-character lowercase hex activation token.
 */
function activate_parse_token(array $query): string
{
    $unsupported = array_diff(array_keys($query), ['token']);

    if ($unsupported !== []) {
        throw new ApiException(422, 'Tham số truy vấn không được hỗ trợ.', [
            'query' => 'Tham số không hợp lệ: ' . implode(', ', $unsupported) . '.',
        ]);
    }

    $token = $query['token'] ?? null;

    if (!is_string($token) || preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
        throw new ApiException(400, 'Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.');
    }

    return $token;
}

/*
 * Controller for GET /app/controller/activate.php (documented GET state-change exception in api-contract.md).
 */
class ActivateController
{
    private RegistrationModel $model;

    public function __construct(RegistrationModel $model)
    {
        $this->model = $model;
    }

    /*
     * Validate the one-time activation token and activate the pending user account.
     */
    public function activate(array $query): array
    {
        $token = activate_parse_token($query);
        $data = $this->model->activateByToken($token);

        return [
            'status' => 200,
            'message' => 'Kích hoạt tài khoản thành công. Bạn có thể đăng nhập.',
            'data' => $data,
        ];
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['GET']);

    $pdo = auth_prepare_db(db());
    $controller = new ActivateController(new RegistrationModel($pdo));
    $result = $controller->activate($_GET);

    json_response(true, $result['message'], $result['data'], $result['status']);
}
