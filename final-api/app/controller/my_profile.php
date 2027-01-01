<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../common/upload.php';
require_once __DIR__ . '/../model/profile.php';

/*
 * Normalize Unicode text using NFC and ECMAScript-compatible whitespace trimming.
 */
function profile_trim_unicode(string $value): string
{
    if (!class_exists('Normalizer')) {
        throw new ApiException(500, 'Máy chủ chưa hỗ trợ chuẩn hóa Unicode NFC (intl).');
    }
    $normalized = Normalizer::normalize($value, Normalizer::FORM_C);
    if ($normalized === false) {
        throw new ApiException(500, 'Không thể chuẩn hóa dữ liệu hồ sơ.');
    }

    $trimmed = preg_replace(
        '/^[\x{0009}-\x{000D}\x{0020}\x{00A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}\x{FEFF}]+'
        . '|[\x{0009}-\x{000D}\x{0020}\x{00A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}\x{FEFF}]+$/u',
        '',
        $normalized
    );

    if ($trimmed === null) {
        throw new ApiException(500, 'Không thể chuẩn hóa dữ liệu hồ sơ.');
    }

    return $trimmed;
}

/*
 * Reject any URL query parameters on my_profile.php (never accepts id or other query keys).
 */
function profile_reject_query_params(array $query): void
{
    if ($query === []) {
        return;
    }

    $errors = [];
    foreach (array_keys($query) as $key) {
        $errors[$key] = 'Endpoint hồ sơ cá nhân không nhận tham số truy vấn.';
    }

    throw new ApiException(422, 'Tham số truy vấn không được hỗ trợ.', $errors);
}

/*
 * Reject unexpected POST or FILES fields outside the No15 self-profile update allowlist.
 */
function profile_validate_allowed_fields(array $postInput, array $filesInput): void
{
    $unsupportedPost = array_diff(array_keys($postInput), ['name', 'introduction']);
    $unsupportedFiles = array_diff(array_keys($filesInput), ['avatar']);

    if ($unsupportedPost === [] && $unsupportedFiles === []) {
        return;
    }

    $errors = [];
    foreach ($unsupportedPost as $field) {
        $errors[$field] = 'Không gửi trường ngoài hợp đồng.';
    }
    foreach ($unsupportedFiles as $field) {
        $errors[$field] = 'Không gửi tệp ngoài hợp đồng.';
    }

    throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', $errors);
}

/*
 * Check whether an optional avatar upload was supplied in the multipart request.
 */
function profile_has_avatar_file(?array $file): bool
{
    if ($file === null || $file === []) {
        return false;
    }

    return ($file['error'] ?? null) !== UPLOAD_ERR_NO_FILE;
}

/*
 * Validate an optional avatar upload using B01's shared upload helper and map errors to No15 wording.
 */
function profile_validate_optional_avatar(?array $file): ?string
{
    if (!profile_has_avatar_file($file)) {
        return null;
    }

    try {
        upload_validate_image_file($file, 'avatar', 'avatar');
        return null;
    } catch (ApiException $exception) {
        if ($exception->status !== 422) {
            throw $exception;
        }

        $detail = (string) ($exception->errors['avatar'] ?? '');
        if (str_contains($detail, 'vượt quá') || str_contains($detail, 'Dung lượng')) {
            return 'Avatar không vượt quá 2MB.';
        }

        return 'Avatar phải là ảnh jpg, jpeg, png hoặc gif.';
    }
}

/*
 * Validate No15 profile text fields (name required 1..50, introduction optional <= 1000) and optional avatar.
 */
function profile_validate_update_input(array $postInput, ?array $avatarFile): array
{
    $errors = [];

    $rawName = $postInput['name'] ?? null;
    $name = '';
    if (!is_string($rawName) || !mb_check_encoding($rawName, 'UTF-8')) {
        $errors['name'] = 'Hãy nhập tên hiển thị.';
    } else {
        $name = profile_trim_unicode($rawName);
        if ($name === '') {
            $errors['name'] = 'Hãy nhập tên hiển thị.';
        } elseif (mb_strlen($name, 'UTF-8') > 50) {
            $errors['name'] = 'Không nhập quá 50 ký tự.';
        } elseif (preg_match('/[\r\n\0]/', $name) === 1) {
            $errors['name'] = 'Tên hiển thị chứa ký tự không hợp lệ.';
        }
    }

    $rawIntro = $postInput['introduction'] ?? '';
    $introduction = '';
    if (!is_string($rawIntro) || !mb_check_encoding($rawIntro, 'UTF-8')) {
        $errors['introduction'] = 'Tự giới thiệu không hợp lệ.';
    } else {
        $introduction = profile_trim_unicode(str_replace(["\r\n", "\r"], "\n", $rawIntro));
        if (mb_strlen($introduction, 'UTF-8') > 1000) {
            $errors['introduction'] = 'Không nhập quá 1000 ký tự.';
        }
    }

    $avatarError = profile_validate_optional_avatar($avatarFile);
    if ($avatarError !== null) {
        $errors['avatar'] = $avatarError;
    }

    if ($errors !== []) {
        throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', $errors);
    }

    return [
        'name' => $name,
        'introduction' => $introduction,
    ];
}

/*
 * Check whether an avatar file name matches the generated 32-hex upload pattern (protecting seed files).
 */
function profile_avatar_is_deletable(string $filename): bool
{
    return preg_match('/^[a-f0-9]{32}\.(?:jpg|jpeg|png|gif)$/D', $filename) === 1;
}

/*
 * Clean up a replaced old avatar only after confirmed DB commit and shared-reference verification.
 * Logs cleanup errors safely without faking rollback or changing the committed HTTP 200 response.
 */
function profile_cleanup_replaced_avatar(
    string $filename,
    ProfileModel $model,
    ?callable $removeAvatar = null
): string {
    if ($filename === '' || !profile_avatar_is_deletable($filename)) {
        return 'protected';
    }

    try {
        if ($model->avatarIsReferenced($filename)) {
            return 'kept';
        }

        ($removeAvatar ?? static fn (string $file) => upload_remove_image($file, 'avatar'))($filename);
        return 'removed';
    } catch (Throwable $exception) {
        error_log('[no1-profile] old avatar cleanup failed: ' . $exception->getMessage());
        return 'pending';
    }
}

/*
 * Controller for GET and POST /app/controller/my_profile.php (active authenticated user only).
 */
class MyProfileController
{
    private ProfileModel $model;

    public function __construct(ProfileModel $model)
    {
        $this->model = $model;
    }

    /*
     * Return the authenticated user's own public profile projection.
     */
    public function show(int $userId, array $query = []): array
    {
        profile_reject_query_params($query);
        $profile = $this->model->findActiveProfileById($userId);

        if ($profile === null) {
            auth_invalidate_session();
            throw new ApiException(403, 'Tài khoản không còn hoạt động. Vui lòng đăng nhập lại.');
        }

        return [
            'status' => 200,
            'message' => 'Đã tải hồ sơ cá nhân.',
            'data' => $profile,
        ];
    }

    /*
     * Validate and update the authenticated user's name, introduction, and optional avatar,
     * keeping $_SESSION['user'] in sync without resetting logged_in_at.
     */
    public function update(
        int $userId,
        array $postInput,
        ?array $avatarFile = null,
        array $query = [],
        ?callable $saveAvatar = null,
        ?callable $removeAvatar = null,
        ?callable $commitTransaction = null
    ): array {
        profile_reject_query_params($query);
        profile_validate_allowed_fields($postInput, $avatarFile !== null ? ['avatar' => $avatarFile] : []);
        $validated = profile_validate_update_input($postInput, $avatarFile);

        $savedAvatar = '';
        $hasFile = profile_has_avatar_file($avatarFile);
        $saver = $saveAvatar ?? static fn (array $file): string => upload_save_image($file, 'avatar', 'avatar');
        $remover = $removeAvatar ?? static function (string $filename): void {
            upload_remove_image($filename, 'avatar');
        };

        $avatarSaveCallback = $hasFile
            ? static function () use ($saver, $avatarFile, &$savedAvatar): string {
                $savedAvatar = (string) $saver($avatarFile);
                return $savedAvatar;
            }
            : null;

        try {
            $result = $this->model->updateProfileAtomically(
                $userId,
                $validated,
                $avatarSaveCallback,
                $commitTransaction
            );
        } catch (ProfileWriteException $exception) {
            if ($exception->status === 403) {
                auth_invalidate_session();
            }

            if ($savedAvatar !== '' && $exception->avatarCleanupSafe) {
                try {
                    if (!$this->model->avatarIsReferenced($savedAvatar)) {
                        $remover($savedAvatar);
                    }
                } catch (Throwable $cleanupException) {
                    error_log('[no1-profile] new avatar rollback cleanup failed: ' . $cleanupException->getMessage());
                }
            }

            throw $exception;
        }

        auth_update_user_session_profile($result['profile']);

        if ($result['replaced_old_avatar'] !== '') {
            profile_cleanup_replaced_avatar($result['replaced_old_avatar'], $this->model, $remover);
        }

        return [
            'status' => 200,
            'message' => 'Đã cập nhật hồ sơ.',
            'data' => $result['profile'],
        ];
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    $method = require_method(['GET', 'POST']);
    require_csrf_for_write_methods();

    $pdo = auth_prepare_db(db());
    $user = require_user($pdo);
    $controller = new MyProfileController(new ProfileModel($pdo));

    if ($method === 'GET') {
        $result = $controller->show((int) $user['id'], $_GET);
        json_response(true, $result['message'], $result['data'], $result['status']);
    }

    profile_reject_query_params($_GET);
    upload_require_request_within_post_limit();
    upload_require_multipart_request();
    profile_validate_allowed_fields($_POST, $_FILES);

    $avatarFile = isset($_FILES['avatar']) && is_array($_FILES['avatar']) ? $_FILES['avatar'] : null;
    $result = $controller->update((int) $user['id'], $_POST, $avatarFile);

    json_response(true, $result['message'], $result['data'], $result['status']);
}
