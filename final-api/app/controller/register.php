<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/db.php';
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/../common/upload.php';
require_once __DIR__ . '/../common/mail.php';
require_once __DIR__ . '/../model/registration.php';

/*
 * Normalize Unicode text using NFC and ECMAScript-compatible whitespace trimming.
 */
function register_trim_unicode(string $value): string
{
    $normalized = $value;
    if (class_exists('Normalizer')) {
        $nfc = Normalizer::normalize($value, Normalizer::FORM_C);
        if ($nfc === false) {
            throw new ApiException(500, 'Không thể chuẩn hóa dữ liệu đăng ký.');
        }
        $normalized = $nfc;
    }

    $trimmed = preg_replace(
        '/^[\x{0009}-\x{000D}\x{0020}\x{00A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}\x{FEFF}]+'
        . '|[\x{0009}-\x{000D}\x{0020}\x{00A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}\x{FEFF}]+$/u',
        '',
        $normalized
    );

    if ($trimmed === null) {
        throw new ApiException(500, 'Không thể chuẩn hóa dữ liệu đăng ký.');
    }

    return $trimmed;
}

/*
 * Reject unexpected POST or FILES fields outside the No13 registration contract.
 */
function register_validate_allowed_fields(array $postInput, array $filesInput): void
{
    $allowedPost = ['step', 'email', 'password', 'password_confirmation', 'name', 'introduction'];
    $unsupportedPost = array_diff(array_keys($postInput), $allowedPost);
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
 * Validate and return the step parameter strictly as 'validate' or 'create'.
 */
function register_parse_step(array $input): string
{
    $step = $input['step'] ?? null;

    if (!is_string($step) || !in_array($step, ['validate', 'create'], true)) {
        throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', [
            'step' => 'Bước xử lý phải là validate hoặc create.',
        ]);
    }

    return $step;
}

/*
 * Validate all No13 registration text fields without trimming passwords.
 */
function register_validate_text_fields(array $input, RegistrationModel $model): array
{
    $errors = [];

    // Email: required, <= 100 chars, valid format, unique (allowing expired > 24h status=0 re-registration).
    $rawEmail = $input['email'] ?? null;
    $email = '';
    if (!is_string($rawEmail) || !mb_check_encoding($rawEmail, 'UTF-8')) {
        $errors['email'] = 'Hãy nhập email.';
    } else {
        $email = register_trim_unicode($rawEmail);
        if ($email === '') {
            $errors['email'] = 'Hãy nhập email.';
        } elseif (mb_strlen($email, 'UTF-8') > 100) {
            $errors['email'] = 'Không nhập quá 100 ký tự.';
        } elseif (preg_match('/[\r\n\0]/', $email) === 1 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Email không đúng định dạng.';
        } else {
            $availability = $model->inspectEmailAvailability($email);
            if (!$availability['available']) {
                $errors['email'] = 'Email đã được đăng ký.';
            }
        }
    }

    // Password: required, 8..32 chars, contains at least one letter and one digit, never trimmed.
    $rawPassword = $input['password'] ?? null;
    $password = '';
    if (!is_string($rawPassword) || !mb_check_encoding($rawPassword, 'UTF-8') || $rawPassword === '') {
        $errors['password'] = 'Hãy nhập mật khẩu.';
    } else {
        $password = $rawPassword;
        $passwordLength = mb_strlen($password, 'UTF-8');
        if ($passwordLength < 8 || $passwordLength > 32) {
            $errors['password'] = 'Mật khẩu từ 8 đến 32 ký tự.';
        } elseif (
            preg_match('/[\r\n\0]/', $password) === 1
            || preg_match('/\p{L}/u', $password) !== 1
            || preg_match('/[0-9]/', $password) !== 1
        ) {
            $errors['password'] = 'Mật khẩu phải có cả chữ và số.';
        }
    }

    // Password confirmation: required, exact match with untrimmed password.
    $rawConfirmation = $input['password_confirmation'] ?? null;
    if (!is_string($rawConfirmation) || !mb_check_encoding($rawConfirmation, 'UTF-8') || $rawConfirmation === '') {
        $errors['password_confirmation'] = 'Hãy nhập lại mật khẩu.';
    } elseif ($password !== '' && $rawConfirmation !== $password) {
        $errors['password_confirmation'] = 'Mật khẩu nhập lại không khớp.';
    } elseif ($password === '' && isset($errors['password']) && is_string($rawPassword) && $rawPassword !== '' && $rawConfirmation !== $rawPassword) {
        $errors['password_confirmation'] = 'Mật khẩu nhập lại không khớp.';
    }

    // Display name: required, Unicode-trimmed, 1..50 chars.
    $rawName = $input['name'] ?? null;
    $name = '';
    if (!is_string($rawName) || !mb_check_encoding($rawName, 'UTF-8')) {
        $errors['name'] = 'Hãy nhập tên hiển thị.';
    } else {
        $name = register_trim_unicode($rawName);
        if ($name === '') {
            $errors['name'] = 'Hãy nhập tên hiển thị.';
        } elseif (mb_strlen($name, 'UTF-8') > 50) {
            $errors['name'] = 'Không nhập quá 50 ký tự.';
        } elseif (preg_match('/[\r\n\0]/', $name) === 1) {
            $errors['name'] = 'Tên hiển thị chứa ký tự không hợp lệ.';
        }
    }

    // Introduction: optional, defaults to empty string, <= 1000 chars (normalizes CRLF/CR to LF for HTML FormData parity).
    $rawIntro = $input['introduction'] ?? '';
    $introduction = '';
    if (!is_string($rawIntro) || !mb_check_encoding($rawIntro, 'UTF-8')) {
        $errors['introduction'] = 'Tự giới thiệu không hợp lệ.';
    } else {
        $introduction = register_trim_unicode(str_replace(["\r\n", "\r"], "\n", $rawIntro));
        if (mb_strlen($introduction, 'UTF-8') > 1000) {
            $errors['introduction'] = 'Không nhập quá 1000 ký tự.';
        }
    }

    return [
        'values' => [
            'email' => $email,
            'password' => $password,
            'name' => $name,
            'introduction' => $introduction,
        ],
        'errors' => $errors,
    ];
}

/*
 * Check whether an optional avatar upload was supplied in the request.
 */
function register_has_avatar_file(?array $file): bool
{
    if ($file === null || $file === []) {
        return false;
    }

    return ($file['error'] ?? null) !== UPLOAD_ERR_NO_FILE;
}

/*
 * Validate an optional avatar upload using B01's shared upload helper and map messages to No13 wording.
 */
function register_validate_optional_avatar(?array $file): ?string
{
    if (!register_has_avatar_file($file)) {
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
 * Check whether an avatar file name matches the generated 32-hex uploaded file pattern (protecting seed files).
 */
function register_avatar_is_deletable(string $filename): bool
{
    return preg_match('/^[a-f0-9]{32}\.(?:jpg|jpeg|png|gif)$/D', $filename) === 1;
}

/*
 * Safely remove an expired unactivated user's replaced avatar after commit if no other record references it.
 */
function register_cleanup_replaced_avatar(
    string $filename,
    RegistrationModel $model,
    ?callable $removeAvatar = null
): void {
    if (!register_avatar_is_deletable($filename)) {
        return;
    }

    try {
        if ($model->avatarIsReferenced($filename)) {
            return;
        }

        ($removeAvatar ?? static fn (string $file) => upload_remove_image($file, 'avatar'))($filename);
    } catch (Throwable $exception) {
        error_log('[no1-register] old avatar cleanup failed: ' . $exception->getMessage());
    }
}

/*
 * Controller for POST /app/controller/register.php (multipart step=validate|create).
 */
class RegisterController
{
    private RegistrationModel $model;

    public function __construct(RegistrationModel $model)
    {
        $this->model = $model;
    }

    /*
     * Validate No13 registration inputs strictly read-only without DB writes, file saves, or email sending.
     */
    public function validateOnly(array $postInput, ?array $avatarFile = null): array
    {
        $checked = $this->validateAll($postInput, $avatarFile);

        return [
            'status' => 200,
            'message' => 'Dữ liệu đăng ký hợp lệ.',
            'data' => [
                'valid' => true,
            ],
            'validated' => $checked,
        ];
    }

    /*
     * Re-validate inputs, save optional avatar, insert pending user inside a transaction, and send activation email.
     * Cleans up newly saved avatar on proven failures (keeps it on unknown COMMIT outcome),
     * and removes replaced expired user's old avatar only after commit.
     */
    public function create(
        array $postInput,
        ?array $avatarFile = null,
        ?callable $sendActivationMail = null,
        ?callable $saveAvatar = null,
        ?callable $removeAvatar = null,
        ?callable $tokenGenerator = null,
        ?callable $commitTransaction = null
    ): array {
        $validated = $this->validateAll($postInput, $avatarFile);
        $savedAvatar = '';

        $saver = $saveAvatar ?? static fn (array $file): string => upload_save_image($file, 'avatar', 'avatar');
        $remover = $removeAvatar ?? static function (string $filename): void {
            upload_remove_image($filename, 'avatar');
        };
        $mailer = $sendActivationMail ?? static function (string $toEmail, string $userName, string $token): array {
            return mail_send_activation_email($toEmail, $userName, $token);
        };

        try {
            if (register_has_avatar_file($avatarFile)) {
                $savedAvatar = $saver($avatarFile);
            }

            $created = $this->model->createAccountWithMailer([
                'email' => $validated['email'],
                'password' => $validated['password'],
                'name' => $validated['name'],
                'introduction' => $validated['introduction'],
                'avatar' => $savedAvatar,
            ], $mailer, $tokenGenerator, $commitTransaction);
        } catch (Throwable $exception) {
            if ($savedAvatar !== '' && !($exception instanceof RegistrationCommitException && !$exception->avatarCleanupSafe)) {
                try {
                    // Rollback/connection failure can leave the write outcome
                    // unknown. Never unlink an avatar still referenced by a row;
                    // an unavailable reference check must preserve it as well.
                    if (!$this->model->avatarIsReferenced($savedAvatar)) {
                        $remover($savedAvatar);
                    }
                } catch (Throwable $cleanupException) {
                    error_log('[no1-register] new avatar cleanup pending; reconcile database references.');
                }
            }
            throw $exception;
        }

        if ($created['replaced_old_avatar'] !== '') {
            register_cleanup_replaced_avatar($created['replaced_old_avatar'], $this->model, $remover);
        }

        return [
            'status' => 201,
            'message' => 'Đăng ký thành công. Email kích hoạt đã được gửi tới '
                . $created['email']
                . '. Vui lòng bấm vào liên kết trong email trong vòng 24 giờ.',
            'data' => [
                'email' => $created['email'],
                'status' => 0,
            ],
        ];
    }

    /*
     * Validate text fields and optional avatar together and throw 422 with all field errors when invalid.
     */
    private function validateAll(array $postInput, ?array $avatarFile): array
    {
        $textResult = register_validate_text_fields($postInput, $this->model);
        $errors = $textResult['errors'];
        $avatarError = register_validate_optional_avatar($avatarFile);

        if ($avatarError !== null) {
            $errors['avatar'] = $avatarError;
        }

        if ($errors !== []) {
            throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', $errors);
        }

        return $textResult['values'];
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    api_init();
    require_method(['POST']);
    require_csrf();

    if ($_GET !== []) {
        throw new ApiException(422, 'Tham số truy vấn không được hỗ trợ.', [
            'query' => 'Endpoint đăng ký không nhận tham số truy vấn.',
        ]);
    }

    upload_require_request_within_post_limit();
    upload_require_multipart_request();
    register_validate_allowed_fields($_POST, $_FILES);

    $step = register_parse_step($_POST);
    $avatarFile = isset($_FILES['avatar']) && is_array($_FILES['avatar']) ? $_FILES['avatar'] : null;

    $pdo = auth_prepare_db(db());
    $controller = new RegisterController(new RegistrationModel($pdo));

    if ($step === 'validate') {
        $result = $controller->validateOnly($_POST, $avatarFile);
        json_response(true, $result['message'], $result['data'], $result['status']);
    }

    $result = $controller->create($_POST, $avatarFile);
    json_response(true, $result['message'], $result['data'], $result['status']);
}
