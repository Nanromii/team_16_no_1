<?php
declare(strict_types=1);
require_once __DIR__ . '/loan_common.php';

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'POST']);
    require_csrf_for_write_methods();
    $pdo = auth_prepare_db(db());
    $user = require_user($pdo);
    $model = new LoanModel($pdo, $user['id']);
    if ($method === 'GET') {
        LoanInput::keys($_GET, ['transaction_id']);
        $id = LoanInput::id($_GET['transaction_id'] ?? null, 'transaction_id');
        json_response(true, 'Đã tải lượt mượn của bạn.', $model->findOpen($id));
    }
    LoanInput::keys($_GET, []);
    upload_require_multipart_request();
    upload_require_request_within_post_limit();
    LoanInput::keys($_POST, ['transaction_id', 'return_note']);
    $id = LoanInput::id($_POST['transaction_id'] ?? null, 'transaction_id');
    $note = LoanInput::note($_POST['return_note'] ?? '', 'return_note');
    $files = LoanInput::images($_FILES);
    json_response(true, 'Đã trả thiết bị.', $model->returnLoan($id, $note, $files));
}
