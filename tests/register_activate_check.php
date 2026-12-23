<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Tập lệnh kiểm thử này chỉ được phép chạy từ dòng lệnh.';
    exit(1);
}

require_once __DIR__ . '/../final-api/app/common/api.php';
require_once __DIR__ . '/../final-api/app/common/auth.php';
require_once __DIR__ . '/../final-api/app/model/registration.php';
require_once __DIR__ . '/../final-api/app/controller/register.php';
require_once __DIR__ . '/../final-api/app/controller/activate.php';

/*
 * Record one passed assertion or abort immediately on failure.
 */
function assert_a03(bool $condition, string $label, array &$results): void
{
    if (!$condition) {
        throw new RuntimeException('LỖI: ' . $label);
    }

    $results[] = 'ĐẠT: ' . $label;
}

/*
 * Assert that a callable throws ApiException with the expected status and optional field/message checks.
 */
function assert_a03_api_error(
    callable $callback,
    int $expectedStatus,
    string $label,
    array &$results,
    ?string $expectedField = null,
    ?string $expectedMessage = null
): void {
    try {
        $callback();
        throw new RuntimeException('LỖI: Không ném ApiException cho ' . $label);
    } catch (ApiException $exception) {
        assert_a03($exception->status === $expectedStatus, $label . ' (mã ' . $expectedStatus . ')', $results);

        if ($expectedField !== null) {
            assert_a03(array_key_exists($expectedField, $exception->errors), $label . ' (có lỗi tại trường ' . $expectedField . ')', $results);
        }

        if ($expectedMessage !== null) {
            assert_a03($exception->getMessage() === $expectedMessage, $label . ' (đúng thông báo đặc tả)', $results);
        }
    }
}

/*
 * Connect to the local test database with SQL session time_zone = '+07:00'.
 */
function connect_a03_test_db(): PDO
{
    $dsn = getenv('NO1_TEST_DSN') ?: 'mysql:host=127.0.0.1;port=3306;dbname=final_course;charset=utf8mb4';
    $user = getenv('NO1_TEST_USER') ?: 'root';
    $pass = getenv('NO1_TEST_PASS');
    $pass = $pass === false ? '' : $pass;

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return auth_prepare_db($pdo);
}

/*
 * Create a tiny valid 1x1 PNG temporary file for upload validation tests.
 */
function create_temp_png_file(string $path): void
{
    $pngBytes = base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
        true
    );
    if (!is_string($pngBytes)) {
        throw new RuntimeException('Unable to decode sample PNG bytes.');
    }
    file_put_contents($path, $pngBytes);
}

/*
 * Execute end-to-end automated backend checks for T4-A03 (No13 register + No14 activate).
 */
function run_a03_checks(): void
{
    $results = [];
    $pdo = connect_a03_test_db();
    $model = new RegistrationModel($pdo);
    $registerController = new RegisterController($model);
    $activateController = new ActivateController($model);

    $suffix = bin2hex(random_bytes(4));
    $avatarDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'final-api' . DIRECTORY_SEPARATOR . 'web' . DIRECTORY_SEPARATOR . 'avatar';
    if (!is_dir($avatarDir)) {
        mkdir($avatarDir, 0775, true);
    }

    $trackedEmails = [];
    $trackedFiles = [];

    try {
        // 1. Field validation rules: empty, lengths, password rules, untrimmed passwords, extra fields, bad step.
        assert_a03_api_error(
            static fn () => register_validate_allowed_fields(['step' => 'validate', 'id' => '1'], []),
            422,
            'Từ chối trường thừa id trong register.php',
            $results,
            'id'
        );
        assert_a03_api_error(
            static fn () => register_parse_step(['step' => 'invalid']),
            422,
            'Từ chối step không hợp lệ',
            $results,
            'step'
        );

        assert_a03_api_error(
            static fn () => $registerController->validateOnly([
                'email' => '',
                'password' => '',
                'password_confirmation' => '',
                'name' => '',
                'introduction' => '',
            ]),
            422,
            'Validate báo lỗi khi biểu mẫu đăng ký trống',
            $results,
            'email'
        );

        assert_a03_api_error(
            static fn () => $registerController->validateOnly([
                'email' => 'bad-email',
                'password' => 'short1',
                'password_confirmation' => 'mismatch',
                'name' => str_repeat('a', 51),
                'introduction' => str_repeat('b', 1001),
            ]),
            422,
            'Validate chặn email sai định dạng, mật khẩu ngắn, không khớp và vượt độ dài',
            $results,
            'password'
        );

        assert_a03_api_error(
            static fn () => $registerController->validateOnly([
                'email' => "onlyletters.{$suffix}@example.com",
                'password' => 'OnlyLetters',
                'password_confirmation' => 'OnlyLetters',
                'name' => 'Giáo viên A',
                'introduction' => '',
            ]),
            422,
            'Validate yêu cầu mật khẩu phải có cả chữ và số',
            $results,
            'password'
        );

        // Invalid avatar extension & MIME rejected cleanly.
        $fakeTxt = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "a03_bad_{$suffix}.txt";
        file_put_contents($fakeTxt, 'not an image');
        $trackedFiles[] = $fakeTxt;
        assert_a03_api_error(
            static fn () => $registerController->validateOnly([
                'email' => "badavatar.{$suffix}@example.com",
                'password' => 'Pass1234',
                'password_confirmation' => 'Pass1234',
                'name' => 'Giáo viên Avatar',
                'introduction' => '',
            ], [
                'name' => 'bad.txt',
                'tmp_name' => $fakeTxt,
                'size' => filesize($fakeTxt),
                'error' => UPLOAD_ERR_OK,
            ]),
            422,
            'Validate từ chối tệp avatar không phải ảnh hợp lệ',
            $results,
            'avatar'
        );

        // 2. step=validate is strictly read-only (no DB insert, no file save, no email) and preserves untrimmed password spaces.
        $freshEmail = "a03.fresh.{$suffix}@example.com";
        $trackedEmails[] = $freshEmail;
        $untrimmedPassword = ' Pass1234 ';

        $validateResp = $registerController->validateOnly([
            'email' => '  ' . $freshEmail . '  ',
            'password' => $untrimmedPassword,
            'password_confirmation' => $untrimmedPassword,
            'name' => '  Nguyễn Văn Đăng Ký  ',
            'introduction' => "  Bộ môn Tin học\nPhụ trách phòng máy  ",
        ]);
        assert_a03(
            $validateResp['status'] === 200
            && ($validateResp['data']['valid'] ?? false) === true,
            'step=validate trả 200 {valid: true} cho dữ liệu hợp lệ kể cả khoảng trắng mật khẩu',
            $results
        );
        $countAfterValidate = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE email = " . $pdo->quote($freshEmail))->fetchColumn();
        assert_a03($countAfterValidate === 0, 'step=validate chỉ đọc, không ghi bản ghi vào bảng users', $results);

        // 3. step=create mail failure: rolls back DB insert AND deletes newly saved avatar file (zero orphans).
        $failEmail = "a03.mailfail.{$suffix}@example.com";
        $trackedEmails[] = $failEmail;
        $failAvatarFile = bin2hex(random_bytes(16)) . '.png';
        $failAvatarPath = $avatarDir . DIRECTORY_SEPARATOR . $failAvatarFile;
        $trackedFiles[] = $failAvatarPath;

        $sampleUploadTmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "a03_ok_{$suffix}.png";
        create_temp_png_file($sampleUploadTmp);
        $trackedFiles[] = $sampleUploadTmp;

        assert_a03_api_error(
            static fn () => $registerController->create(
                [
                    'email' => $failEmail,
                    'password' => 'Pass1234',
                    'password_confirmation' => 'Pass1234',
                    'name' => 'Giáo viên Lỗi Mail',
                    'introduction' => '',
                ],
                [
                    'name' => 'avatar.png',
                    'tmp_name' => $sampleUploadTmp,
                    'size' => filesize($sampleUploadTmp),
                    'error' => UPLOAD_ERR_OK,
                ],
                static fn (): array => ['ok' => false, 'error_code' => 'timeout', 'message' => 'Timeout'],
                static function () use ($failAvatarFile, $failAvatarPath, $sampleUploadTmp): string {
                    copy($sampleUploadTmp, $failAvatarPath);
                    return $failAvatarFile;
                }
            ),
            502,
            'Lỗi gửi email kích hoạt trả 502 đúng đặc tả',
            $results,
            null,
            'Không gửi được email kích hoạt, vui lòng thử lại sau.'
        );
        $countAfterFail = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE email = " . $pdo->quote($failEmail))->fetchColumn();
        assert_a03(
            $countAfterFail === 0 && !is_file($failAvatarPath),
            'Khi gửi mail kích hoạt thất bại: rollback sạch bản ghi mới và xóa sạch tệp avatar mới',
            $results
        );

        // 4. step=create success: 201, no secret/token in response, status=0, 64-hex token, 24h expiry.
        $capturedToken = '';
        $createResp = $registerController->create(
            [
                'email' => $freshEmail,
                'password' => $untrimmedPassword,
                'password_confirmation' => $untrimmedPassword,
                'name' => 'Nguyễn Văn Đăng Ký',
                'introduction' => 'Bộ môn Tin học',
            ],
            null,
            static function (string $to, string $name, string $token) use (&$capturedToken): array {
                $capturedToken = $token;
                return ['ok' => true, 'error_code' => null, 'message' => 'OK'];
            }
        );

        assert_a03(
            $createResp['status'] === 201
            && $createResp['data']['email'] === $freshEmail
            && $createResp['data']['status'] === 0
            && !array_key_exists('password', $createResp['data'])
            && !array_key_exists('activation_token', $createResp['data'])
            && preg_match('/^[a-f0-9]{64}$/', $capturedToken) === 1,
            'step=create trả 201 {email, status: 0}, không lộ bí mật/token và sinh token 64 ký tự hex',
            $results
        );

        // Duplicate registration while status=0 within 24 hours must be rejected (422).
        assert_a03_api_error(
            static fn () => $registerController->validateOnly([
                'email' => $freshEmail,
                'password' => 'OtherPass1',
                'password_confirmation' => 'OtherPass1',
                'name' => 'Trùng Email',
                'introduction' => '',
            ]),
            422,
            'Từ chối đăng ký trùng email status=0 chưa quá 24 giờ',
            $results,
            'email'
        );

        // 5. No14 Activation: missing/malformed/unknown -> 400, valid -> 200 (one-time), reuse -> 400, expired -> 410.
        assert_a03_api_error(
            static fn () => $activateController->activate([]),
            400,
            'Kích hoạt thiếu token trả 400',
            $results,
            null,
            'Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.'
        );
        assert_a03_api_error(
            static fn () => $activateController->activate(['token' => 'not-64-hex']),
            400,
            'Kích hoạt token sai định dạng trả 400',
            $results
        );
        assert_a03_api_error(
            static fn () => $activateController->activate(['token' => str_repeat('0', 64)]),
            400,
            'Kích hoạt token không tồn tại trả 400',
            $results
        );
        assert_a03_api_error(
            static fn () => $activateController->activate(['token' => $capturedToken, 'extra' => '1']),
            422,
            'Kích hoạt từ chối tham số truy vấn thừa',
            $results,
            'query'
        );

        $activateOk = $activateController->activate(['token' => $capturedToken]);
        assert_a03(
            $activateOk['status'] === 200
            && ($activateOk['data']['activated'] ?? false) === true,
            'Kích hoạt bằng token hợp lệ trong hạn 24 giờ trả 200 {activated: true}',
            $results
        );

        $activatedRow = $pdo->query(
            'SELECT password, status, activation_token, token_expired FROM users WHERE email = ' . $pdo->quote($freshEmail)
        )->fetch();
        assert_a03(
            $activatedRow !== false
            && (int) $activatedRow['status'] === 1
            && $activatedRow['activation_token'] === ''
            && $activatedRow['token_expired'] === null
            && password_verify($untrimmedPassword, (string) $activatedRow['password']),
            'Sau kích hoạt: status=1, xóa token/hạn và mật khẩu (không trim) khớp password_verify()',
            $results
        );

        // Reusing the same token must fail with 400 (one-time token).
        assert_a03_api_error(
            static fn () => $activateController->activate(['token' => $capturedToken]),
            400,
            'Dùng lại token đã kích hoạt trả 400 (token chỉ dùng 1 lần)',
            $results
        );

        // Duplicate registration on already active user must fail with 422 and never overwrite active user.
        assert_a03_api_error(
            static fn () => $registerController->create([
                'email' => $freshEmail,
                'password' => 'AnotherPass9',
                'password_confirmation' => 'AnotherPass9',
                'name' => 'Ghi đè bất hợp lệ',
                'introduction' => '',
            ], null, static fn (): array => ['ok' => true, 'error_code' => null, 'message' => 'OK']),
            422,
            'Từ chối đăng ký trùng email đã kích hoạt (status=1) và không ghi đè tài khoản đang hoạt động',
            $results,
            'email'
        );

        // 6. Expired unactivated account (> 24h): activate returns 410; re-registration replaces cleanly and cleans up old avatar.
        $expiredEmail = "a03.expired.{$suffix}@example.com";
        $trackedEmails[] = $expiredEmail;
        $expiredToken = bin2hex(random_bytes(32));
        $oldExpiredAvatar = bin2hex(random_bytes(16)) . '.png';
        $oldExpiredAvatarPath = $avatarDir . DIRECTORY_SEPARATOR . $oldExpiredAvatar;
        create_temp_png_file($oldExpiredAvatarPath);
        $trackedFiles[] = $oldExpiredAvatarPath;

        $insertExpired = $pdo->prepare(
            'INSERT INTO users (email, password, name, avatar, introduction, status, activation_token, token_expired, created) '
            . 'VALUES (:email, :password, :name, :avatar, :intro, 0, :token, NOW() - INTERVAL 2 HOUR, NOW() - INTERVAL 26 HOUR)'
        );
        $insertExpired->execute([
            'email' => $expiredEmail,
            'password' => password_hash('OldExpired1', PASSWORD_DEFAULT),
            'name' => 'Tài khoản quá hạn',
            'avatar' => $oldExpiredAvatar,
            'intro' => '',
            'token' => $expiredToken,
        ]);

        assert_a03_api_error(
            static fn () => $activateController->activate(['token' => $expiredToken]),
            410,
            'Token kích hoạt đã hết hạn trả 410 đúng đặc tả',
            $results,
            null,
            'Liên kết kích hoạt đã hết hạn. Vui lòng đăng ký lại.'
        );

        // validateOnly allows expired unactivated email WITHOUT deleting the old row or old avatar.
        $reValidate = $registerController->validateOnly([
            'email' => $expiredEmail,
            'password' => 'NewPass1234',
            'password_confirmation' => 'NewPass1234',
            'name' => 'Đăng ký lại thành công',
            'introduction' => '',
        ]);
        assert_a03(
            $reValidate['status'] === 200 && is_file($oldExpiredAvatarPath),
            'step=validate cho qua email status=0 quá 24h nhưng chưa xóa bản ghi/ảnh cũ',
            $results
        );

        // create atomically replaces the expired row and removes old generated avatar after commit.
        $replacementToken = '';
        $reCreate = $registerController->create(
            [
                'email' => $expiredEmail,
                'password' => 'NewPass1234',
                'password_confirmation' => 'NewPass1234',
                'name' => 'Đăng ký lại thành công',
                'introduction' => 'Đã đăng ký lại',
            ],
            null,
            static function (string $to, string $name, string $token) use (&$replacementToken): array {
                $replacementToken = $token;
                return ['ok' => true, 'error_code' => null, 'message' => 'OK'];
            }
        );
        assert_a03(
            $reCreate['status'] === 201
            && $replacementToken !== ''
            && $replacementToken !== $expiredToken
            && !is_file($oldExpiredAvatarPath),
            'step=create thay thế nguyên tử tài khoản status=0 quá 24h và dọn sạch ảnh cũ sau commit',
            $results
        );

        $reActivate = $activateController->activate(['token' => $replacementToken]);
        assert_a03(
            $reActivate['status'] === 200 && ($reActivate['data']['activated'] ?? false) === true,
            'Tài khoản đăng ký lại kích hoạt thành công bằng token mới',
            $results
        );

        foreach ($results as $line) {
            echo $line . PHP_EOL;
        }
        echo 'Hoàn tất xác minh ' . count($results) . ' kiểm tra tự động cho T4-A03 (Đăng ký & Kích hoạt tài khoản).' . PHP_EOL;
    } finally {
        if ($trackedEmails !== []) {
            $placeholders = implode(', ', array_fill(0, count($trackedEmails), '?'));
            $cleanup = $pdo->prepare('DELETE FROM users WHERE email IN (' . $placeholders . ')');
            $cleanup->execute($trackedEmails);
        }

        foreach ($trackedFiles as $filePath) {
            if (is_file($filePath)) {
                @unlink($filePath);
            }
        }
    }
}

run_a03_checks();
