<?php
declare(strict_types=1);
require_once __DIR__ . '/loan_common.php';

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['GET']);
    $pdo = auth_prepare_db(db());
    $user = require_user($pdo);
    LoanInput::keys($_GET, ['device_id']);
    $id = LoanInput::id($_GET['device_id'] ?? null, 'device_id');
    json_response(true, 'Đã tải thông tin mượn.', (new LoanModel($pdo, $user['id']))->options($id, $user['name']));
}
