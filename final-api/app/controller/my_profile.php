<?php
declare(strict_types=1);
require_once __DIR__ . '/register.php';
require_once __DIR__ . '/../model/profile.php';

function profile_keys(array $input, array $allowed): void
{
    $errors = [];
    foreach (array_diff(array_keys($input), $allowed) as $key) $errors[$key] = 'Không gửi trường ngoài hợp đồng.';
    if ($errors) throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', $errors);
}

function profile_text(mixed $raw, string $field, int $max, bool $required): string
{
    if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8')) throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', [$field => 'Hãy nhập văn bản UTF-8 hợp lệ.']);
    $value = register_trim_unicode(str_replace(["\r\n", "\r"], "\n", $raw));
    if (($required && $value === '') || mb_strlen($value, 'UTF-8') > $max || str_contains($value, "\0") || ($field === 'name' && str_contains($value, "\n"))) {
        throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', [$field => $required && $value === '' ? 'Hãy nhập tên hiển thị.' : "Không nhập quá $max ký tự hoặc ký tự điều khiển."]);
    }
    return $value;
}

function profile_passwords(array $input): array
{
    profile_keys($input, ['current_password','password','password_confirmation']);
    $errors = [];
    foreach (['current_password','password','password_confirmation'] as $field) {
        $value = $input[$field] ?? null;
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || $value === '' || str_contains($value, "\0")) $errors[$field] = 'Hãy nhập mật khẩu hợp lệ.';
    }
    $password = $input['password'] ?? '';
    if (!isset($errors['password']) && (mb_strlen($password, 'UTF-8') < 8 || mb_strlen($password, 'UTF-8') > 32 || preg_match('/[\r\n]/', $password) || !preg_match('/\p{L}/u', $password) || !preg_match('/[0-9]/', $password))) $errors['password'] = 'Mật khẩu từ 8 đến 32 ký tự, có cả chữ và số.';
    if (!isset($errors['password_confirmation']) && $input['password_confirmation'] !== $password) $errors['password_confirmation'] = 'Mật khẩu nhập lại không khớp.';
    if ($errors) throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', $errors);
    return [$input['current_password'], $password];
}

/** Never remove seed/shared files; failed reference checks preserve the file. */
function profile_cleanup_avatar(string $file, ProfileModel $model): bool
{
    if (!register_avatar_is_deletable($file)) return true;
    try {
        if (!$model->avatarReferenced($file)) upload_remove_image($file, 'avatar');
        return true;
    } catch (Throwable) {
        error_log('[no1-profile] avatar cleanup pending; reconcile references.');
        return false;
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET','POST']);
    require_csrf_for_write_methods();
    $pdo = auth_prepare_db(db());
    $user = require_user($pdo);
    profile_keys($_GET, []);
    $model = new ProfileModel($pdo);
    if ($method === 'GET') json_response(true, 'Đã tải hồ sơ.', $model->find($user['id']));
    upload_require_request_within_post_limit();
    upload_require_multipart_request();
    profile_keys($_POST, ['name','introduction']);
    profile_keys($_FILES, ['avatar']);
    $name = profile_text($_POST['name'] ?? null, 'name', 50, true);
    $intro = profile_text($_POST['introduction'] ?? '', 'introduction', 1000, false);
    $file = $_FILES['avatar'] ?? null;
    if ($file !== null && !is_array($file)) throw upload_field_error('avatar', 'Tệp không hợp lệ.');
    $avatarError = register_validate_optional_avatar($file);
    if ($avatarError !== null) throw upload_field_error('avatar', $avatarError);
    $saved = null;
    try {
        if (register_has_avatar_file($file)) $saved = upload_save_image($file, 'avatar', 'avatar');
        $result = $model->update($user['id'], $name, $intro, $saved);
    } catch (Throwable $e) {
        if ($saved !== null && $model->cleanupSafe()) profile_cleanup_avatar($saved, $model);
        throw $e;
    }
    $_SESSION['user'] = auth_build_public_user($result['profile'], $user['logged_in_at']);
    $clean = $saved === null || $saved === $result['old_avatar'] || profile_cleanup_avatar($result['old_avatar'], $model);
    json_response(true, 'Đã cập nhật hồ sơ.', ['profile' => $result['profile'], 'cleanup_pending' => !$clean]);
}
