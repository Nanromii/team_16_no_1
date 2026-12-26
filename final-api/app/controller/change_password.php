<?php
declare(strict_types=1);
require_once __DIR__ . '/my_profile.php';

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['POST']);
    require_csrf();
    $pdo = auth_prepare_db(db());
    $user = require_user($pdo);
    profile_keys($_GET, []);
    [$current, $password] = profile_passwords(read_json_body());
    (new ProfileModel($pdo))->changePassword($user['id'], $current, $password);
    auth_regenerate_session_id();
    auth_rotate_csrf_token();
    json_response(true, 'Đã đổi mật khẩu.', ['changed' => true]);
}
