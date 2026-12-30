<?php
declare(strict_types=1);
require_once __DIR__ . '/loan_common.php';

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['POST']);
    require_csrf_for_write_methods();
    $pdo = auth_prepare_db(db());
    $user = require_user($pdo);
    LoanInput::keys($_GET, []);
    upload_require_multipart_request();
    upload_require_request_within_post_limit();
    $data = LoanInput::borrow($_POST);
    $files = LoanInput::borrowImages($_FILES);
    $result = (new LoanModel($pdo, $user['id']))->borrow($data, $files);
    json_response(true, 'Đã mượn thiết bị.', $result, 201);
}
