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
require_once __DIR__ . '/../final-api/app/model/user.php';
require_once __DIR__ . '/../final-api/app/controller/forgot_password.php';
require_once __DIR__ . '/../final-api/app/controller/users.php';
require_once __DIR__ . '/../final-api/app/controller/user_status.php';
require_once __DIR__ . '/../final-api/app/controller/user_reset_password.php';

/*
 * Record one passed assertion or abort immediately on failure.
 */
function assert_a02(bool $condition, string $label, array &$results): void
{
    if (!$condition) {
        throw new RuntimeException('LỖI: ' . $label);
    }

    $results[] = 'ĐẠT: ' . $label;
}

/*
 * Assert that a callable throws ApiException with the expected HTTP status and optional field error key.
 */
function assert_api_error(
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
        assert_a02($exception->status === $expectedStatus, $label . ' (mã ' . $expectedStatus . ')', $results);

        if ($expectedField !== null) {
            assert_a02(array_key_exists($expectedField, $exception->errors), $label . ' (có lỗi tại trường ' . $expectedField . ')', $results);
        }

        if ($expectedMessage !== null) {
            assert_a02($exception->getMessage() === $expectedMessage, $label . ' (đúng thông báo đặc tả)', $results);
        }
    }
}

/*
 * Connect to the local test database with SQL session time_zone = '+07:00'.
 */
function connect_test_db(): PDO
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
 * Insert one temporary test user row and return its integer ID.
 */
function insert_temp_user(
    PDO $pdo,
    string $email,
    string $name,
    string $plainPassword,
    int $status,
    string $avatar = '',
    int $resetRequested = 0
): int {
    $statement = $pdo->prepare(
        'INSERT INTO users (email, password, name, avatar, introduction, status, activation_token, reset_requested, reset_requested_at) '
        . 'VALUES (:email, :password, :name, :avatar, :introduction, :status, :token, :reset_requested, :reset_requested_at)'
    );
    $statement->execute([
        'email' => $email,
        'password' => password_hash($plainPassword, PASSWORD_DEFAULT),
        'name' => $name,
        'avatar' => $avatar,
        'introduction' => 'Tài khoản tạm kiểm thử T4-A02',
        'status' => $status,
        'token' => $status === 0 ? bin2hex(random_bytes(32)) : '',
        'reset_requested' => $resetRequested,
        'reset_requested_at' => $resetRequested === 1 ? auth_now_vietnam() : null,
    ]);

    return (int) $pdo->lastInsertId();
}

/*
 * Execute end-to-end automated backend checks for T4-A02 (No1 forgot password + No12 user management).
 */
function run_a02_checks(): void
{
    $results = [];
    $pdo = connect_test_db();
    $model = new UserModel($pdo);
    $forgotController = new ForgotPasswordController($model);
    $userController = new UserController($model);
    $statusController = new UserStatusController($model);
    $resetController = new UserResetPasswordController($model);

    $suffix = bin2hex(random_bytes(4));
    $createdUserIds = [];
    $createdAvatarPaths = [];
    $avatarDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'final-api' . DIRECTORY_SEPARATOR . 'web' . DIRECTORY_SEPARATOR . 'avatar';
    $originalSession = $_SESSION ?? [];

    try {
        // Prepare isolated temporary users across all 3 statuses (0, 1, 2) and special LIKE characters.
        $activeEmail = "a02.active.{$suffix}@example.com";
        $inactiveEmail = "a02.inactive.{$suffix}@example.com";
        $lockedEmail = "a02.locked.{$suffix}@example.com";
        $likeEmail = "a02.like.{$suffix}@example.com";
        $deleteCleanEmail = "a02.delclean.{$suffix}@example.com";
        $deleteSharedEmail = "a02.delshared.{$suffix}@example.com";
        $deletePendingEmail = "a02.delpending.{$suffix}@example.com";

        $oldPassword = 'OldPass123';
        $activeId = insert_temp_user($pdo, $activeEmail, "Nguyễn A02 {$suffix}", $oldPassword, 1);
        $inactiveId = insert_temp_user($pdo, $inactiveEmail, "Chưa Kích Hoạt {$suffix}", $oldPassword, 0);
        $lockedId = insert_temp_user($pdo, $lockedEmail, "Bị Khóa {$suffix}", $oldPassword, 2);
        $likeId = insert_temp_user($pdo, $likeEmail, "Giáo viên 100%_! {$suffix}", $oldPassword, 1);

        $tempAvatarFile = bin2hex(random_bytes(16)) . '.png';
        $tempAvatarPath = $avatarDir . DIRECTORY_SEPARATOR . $tempAvatarFile;
        if (!is_dir($avatarDir)) {
            mkdir($avatarDir, 0775, true);
        }
        file_put_contents($tempAvatarPath, 'temp-avatar-test');
        $createdAvatarPaths[] = $tempAvatarPath;

        $pendingAvatarFile = bin2hex(random_bytes(16)) . '.png';
        $pendingAvatarPath = $avatarDir . DIRECTORY_SEPARATOR . $pendingAvatarFile;
        file_put_contents($pendingAvatarPath, 'pending-avatar-test');
        $createdAvatarPaths[] = $pendingAvatarPath;

        $deleteCleanId = insert_temp_user($pdo, $deleteCleanEmail, "Xóa Sạch {$suffix}", $oldPassword, 0, $tempAvatarFile);
        $deleteSharedId = insert_temp_user($pdo, $deleteSharedEmail, "Xóa Ảnh Seed {$suffix}", $oldPassword, 0, 'seed-user-02.png');
        $deletePendingId = insert_temp_user($pdo, $deletePendingEmail, "Xóa Chờ Dọn {$suffix}", $oldPassword, 0, $pendingAvatarFile);

        $createdUserIds = [$activeId, $inactiveId, $lockedId, $likeId, $deleteCleanId, $deleteSharedId, $deletePendingId];

        // 1. No1 Forgot Password: validation, neutral message, active-only flag, no mail, rate limit 5/10m -> 429.
        $_SESSION['forgot_password_attempts'] = [];
        assert_api_error(
            static fn () => $forgotController->submit(['email' => '   ']),
            422,
            'Quên mật khẩu từ chối email trống',
            $results,
            'email'
        );
        assert_api_error(
            static fn () => $forgotController->submit(['email' => 'not-an-email']),
            422,
            'Quên mật khẩu từ chối email sai định dạng',
            $results,
            'email'
        );
        assert_api_error(
            static fn () => $forgotController->submit(['email' => $activeEmail, 'extra' => 1]),
            422,
            'Quên mật khẩu từ chối trường ngoài hợp đồng',
            $results,
            'extra'
        );

        $baseTime = 1766380000;
        $respActive1 = $forgotController->submit(['email' => $activeEmail], $baseTime);
        $respActive2 = $forgotController->submit(['email' => $activeEmail], $baseTime + 10);
        $respInactive = $forgotController->submit(['email' => $inactiveEmail], $baseTime + 20);
        $respLocked = $forgotController->submit(['email' => $lockedEmail], $baseTime + 30);
        $respMissing = $forgotController->submit(['email' => "missing.{$suffix}@example.com"], $baseTime + 40);

        assert_a02(
            $respActive1['message'] === FORGOT_PASSWORD_GENERIC_MESSAGE
            && $respActive2['message'] === FORGOT_PASSWORD_GENERIC_MESSAGE
            && $respInactive['message'] === FORGOT_PASSWORD_GENERIC_MESSAGE
            && $respLocked['message'] === FORGOT_PASSWORD_GENERIC_MESSAGE
            && $respMissing['message'] === FORGOT_PASSWORD_GENERIC_MESSAGE
            && $respActive1['data'] === null,
            'Quên mật khẩu trả cùng thông báo chung cho mọi trạng thái và email không tồn tại',
            $results
        );

        $activeDetail = $model->findPublicDetailById($activeId);
        $inactiveDetail = $model->findPublicDetailById($inactiveId);
        $lockedDetail = $model->findPublicDetailById($lockedId);
        assert_a02(
            $activeDetail !== null && $activeDetail['reset_requested'] === 1 && $activeDetail['reset_requested_at'] !== null,
            'Quên mật khẩu ghi cờ reset_requested = 1 và thời điểm cho user hoạt động',
            $results
        );
        assert_a02(
            $inactiveDetail !== null && $inactiveDetail['reset_requested'] === 0
            && $lockedDetail !== null && $lockedDetail['reset_requested'] === 0,
            'Quên mật khẩu không ghi cờ cho user chưa kích hoạt hoặc bị khóa',
            $results
        );

        // 6th request within 10 minutes in the same session must return HTTP 429.
        assert_api_error(
            static fn () => $forgotController->submit(['email' => $activeEmail], $baseTime + 50),
            429,
            'Quên mật khẩu chặn lần thứ 6 trong 10 phút cùng phiên',
            $results,
            null,
            'Vui lòng thử lại sau.'
        );

        // After 10 minutes window expires, submitting works again.
        $respAfterWindow = $forgotController->submit(['email' => $activeEmail], $baseTime + 601);
        assert_a02($respAfterWindow['message'] === FORGOT_PASSWORD_GENERIC_MESSAGE, 'Quên mật khẩu cho phép gửi lại sau khi qua cửa sổ 10 phút', $results);

        // 2. No12 Users List & Detail: filters, Unicode + LIKE escaping, pagination, allowlist, no secrets.
        $likeSearch = $userController->index(['q' => "100%_! {$suffix}", 'status' => '1', 'per_page' => '10']);
        assert_a02(
            $likeSearch['data']['pagination']['total'] === 1
            && count($likeSearch['data']['items']) === 1
            && $likeSearch['data']['items'][0]['id'] === $likeId,
            'Tìm kiếm No12 thoát ký tự LIKE (%, _, !) và hỗ trợ tiếng Việt Unicode chính xác',
            $results
        );

        $resetSearch = $userController->index(['q' => $suffix, 'reset_requested' => '1', 'per_page' => '20']);
        assert_a02(
            $resetSearch['data']['pagination']['total'] === 1
            && $resetSearch['data']['items'][0]['id'] === $activeId
            && $resetSearch['data']['pagination']['per_page'] === 20,
            'Lọc kết hợp từ khóa + reset_requested=1 và per_page=20 trả đúng kết quả',
            $results
        );

        $detailResp = $userController->show(['id' => (string) $activeId]);
        $detailData = $detailResp['data'];
        assert_a02(
            !array_key_exists('password', $detailData)
            && !array_key_exists('activation_token', $detailData)
            && !array_key_exists('token_expired', $detailData),
            'Chi tiết user công khai không trả password, activation_token hoặc token_expired',
            $results
        );

        assert_api_error(
            static fn () => $userController->index(['per_page' => '15']),
            422,
            'Từ chối per_page ngoài danh sách 10/20',
            $results,
            'per_page'
        );
        assert_api_error(
            static fn () => $userController->index(['status' => '9']),
            422,
            'Từ chối bộ lọc status ngoài 0/1/2',
            $results,
            'status'
        );
        assert_api_error(
            static fn () => $userController->index(['unknown_key' => '1']),
            422,
            'Từ chối tham số truy vấn không hỗ trợ ở users.php',
            $results,
            'query'
        );
        assert_api_error(
            static fn () => $userController->show(['id' => '999999999']),
            404,
            'Chi tiết user không tồn tại trả 404',
            $results
        );

        // 3. Lock / Unlock (user_status.php) + immediate session revocation through require_user($pdo).
        $established = auth_establish_user_session([
            'id' => $activeId,
            'email' => $activeEmail,
            'name' => "Nguyễn A02 {$suffix}",
            'avatar' => '',
            'status' => 1,
        ]);
        assert_a02($established['id'] === $activeId, 'Thiết lập phiên user hoạt động trước khi khóa', $results);
        $verifiedBeforeLock = require_user($pdo);
        assert_a02($verifiedBeforeLock['id'] === $activeId, 'Phiên user hoạt động hợp lệ trước khi bị khóa', $results);

        $lockResp = $statusController->updateStatus(['id' => $activeId, 'status' => 2]);
        assert_a02($lockResp['data']['status'] === 2, 'Khóa tài khoản hoạt động chuyển status từ 1 sang 2', $results);

        assert_api_error(
            static fn () => require_user($pdo),
            403,
            'Phiên user vừa bị khóa bị thu hồi ngay ở yêu cầu kế tiếp',
            $results
        );
        assert_a02(!isset($_SESSION['user']), 'Phiên user bị khóa đã được xóa sạch khỏi session', $results);

        assert_api_error(
            static fn () => $statusController->updateStatus(['id' => $activeId, 'status' => 2]),
            409,
            'Khóa lặp tài khoản đã bị khóa trả xung đột 409',
            $results
        );
        assert_api_error(
            static fn () => $statusController->updateStatus(['id' => $inactiveId, 'status' => 1]),
            409,
            'Chặn mở khóa/kích hoạt tài khoản chưa kích hoạt (status = 0)',
            $results
        );

        $unlockResp = $statusController->updateStatus(['id' => $activeId, 'status' => 1]);
        assert_a02($unlockResp['data']['status'] === 1, 'Mở khóa tài khoản bị khóa chuyển status từ 2 sang 1', $results);

        // 4. Delete User: open loan blocked (409), returned history blocked (409), unconstrained delete + avatar cleanup/protection.
        $openLoanUserId = (int) $pdo->query('SELECT user_id FROM transactions WHERE returned_date IS NULL LIMIT 1')->fetchColumn();
        assert_a02($openLoanUserId > 0, 'Tồn tại user mẫu đang có lượt mượn mở trong DB seed', $results);
        assert_api_error(
            static fn () => $userController->destroy(['id' => (string) $openLoanUserId]),
            409,
            'Chặn xóa user đang mượn thiết bị chưa trả',
            $results,
            null,
            'User đang mượn thiết bị, không thể xóa.'
        );

        $returnedHistoryUserId = (int) $pdo->query(
            'SELECT t.user_id FROM transactions t '
            . 'WHERE t.returned_date IS NOT NULL '
            . 'AND NOT EXISTS (SELECT 1 FROM transactions o WHERE o.user_id = t.user_id AND o.returned_date IS NULL) '
            . 'LIMIT 1'
        )->fetchColumn();
        if ($returnedHistoryUserId > 0) {
            assert_api_error(
                static fn () => $userController->destroy(['id' => (string) $returnedHistoryUserId]),
                409,
                'Chặn xóa user đã có lịch sử mượn đã trả để giữ khóa ngoại',
                $results
            );
        }

        $deleteCleanResp = $userController->destroy(['id' => (string) $deleteCleanId]);
        assert_a02(
            $deleteCleanResp['status'] === 200
            && $deleteCleanResp['data'] === null
            && $model->findListItemById($deleteCleanId) === null
            && !is_file($tempAvatarPath),
            'Xóa user không ràng buộc xóa đúng bản ghi và tệp avatar sinh ngẫu nhiên riêng',
            $results
        );

        $seedAvatarPath = $avatarDir . DIRECTORY_SEPARATOR . 'seed-user-02.png';
        $seedAvatarExistedBefore = is_file($seedAvatarPath);
        $deleteSharedResp = $userController->destroy(['id' => (string) $deleteSharedId]);
        assert_a02(
            $deleteSharedResp['status'] === 200
            && $model->findListItemById($deleteSharedId) === null
            && (!$seedAvatarExistedBefore || is_file($seedAvatarPath)),
            'Xóa user dùng ảnh seed/dùng chung không xóa mất tệp ảnh mẫu',
            $results
        );

        $deletePendingResp = $userController->destroy(
            ['id' => (string) $deletePendingId],
            static function (): bool {
                throw new RuntimeException('Simulated unlink failure.');
            }
        );
        assert_a02(
            $deletePendingResp['status'] === 202
            && ($deletePendingResp['data']['cleanup'] ?? null) === 'pending',
            'Lỗi dọn tệp avatar sau xóa bản ghi trả 202 cleanup=pending rõ ràng',
            $results
        );

        assert_api_error(
            static fn () => $userController->destroy(['id' => (string) $deleteCleanId]),
            404,
            'Xóa lại user đã bị xóa trả 404',
            $results
        );

        // 5. Reset Password: 10-char format, rollback on mail failure, commit on mail success, race/duplicate -> 409, no plaintext leak.
        $generated = user_generate_temp_password();
        assert_a02(
            strlen($generated) === 10
            && preg_match('/[A-Z]/', $generated) === 1
            && preg_match('/[a-z]/', $generated) === 1
            && preg_match('/[0-9]/', $generated) === 1
            && preg_match('/^[A-Za-z0-9]{10}$/', $generated) === 1,
            'Mật khẩu tạm sinh bằng random_int đủ 10 ký tự gồm chữ hoa, chữ thường và chữ số',
            $results
        );

        $hashBeforeFail = (string) $pdo->query('SELECT password FROM users WHERE id = ' . $activeId)->fetchColumn();
        assert_api_error(
            static fn () => $resetController->reset(
                ['id' => $activeId],
                static fn (): array => ['ok' => false, 'error_code' => 'timeout', 'message' => 'Timeout']
            ),
            502,
            'Lỗi gửi email khi cấp lại mật khẩu trả 502 và rollback transaction',
            $results,
            null,
            'Không gửi được email, vui lòng thử lại.'
        );

        $rowAfterFail = $pdo->query('SELECT password, reset_requested FROM users WHERE id = ' . $activeId)->fetch();
        assert_a02(
            $rowAfterFail !== false
            && $rowAfterFail['password'] === $hashBeforeFail
            && (int) $rowAfterFail['reset_requested'] === 1,
            'Rollback thực tế trong DB giữ nguyên password_hash cũ và cờ reset_requested = 1 khi gửi mail lỗi',
            $results
        );

        $capturedNewPassword = '';
        $resetOkResp = $resetController->reset(
            ['id' => $activeId],
            static function (string $toEmail, string $userName, string $tempPassword) use (&$capturedNewPassword): array {
                $capturedNewPassword = $tempPassword;
                return ['ok' => true, 'error_code' => null, 'message' => 'Đã gửi email thành công.'];
            }
        );

        assert_a02(
            $resetOkResp['data'] === null
            && $resetOkResp['message'] === 'Đã gửi mật khẩu mới tới ' . $activeEmail . '.'
            && !str_contains($resetOkResp['message'], $capturedNewPassword),
            'Cấp lại mật khẩu thành công trả thông báo đúng đặc tả và không lộ mật khẩu mới',
            $results
        );

        $rowAfterOk = $pdo->query('SELECT password, reset_requested, reset_requested_at FROM users WHERE id = ' . $activeId)->fetch();
        assert_a02(
            $rowAfterOk !== false
            && (int) $rowAfterOk['reset_requested'] === 0
            && $rowAfterOk['reset_requested_at'] === null
            && !password_verify($oldPassword, (string) $rowAfterOk['password'])
            && password_verify($capturedNewPassword, (string) $rowAfterOk['password']),
            'Sau cấp lại thành công: xóa cờ reset, mật khẩu cũ hết hiệu lực và mật khẩu mới khớp password_verify()',
            $results
        );

        assert_api_error(
            static fn () => $resetController->reset(
                ['id' => $activeId],
                static fn (): array => ['ok' => true, 'error_code' => null, 'message' => 'OK']
            ),
            409,
            'Admin thứ hai cấp lại trên cùng yêu cầu đã xử lý bị chặn 409',
            $results
        );

        foreach ($results as $line) {
            echo $line . PHP_EOL;
        }
        echo 'Hoàn tất xác minh ' . count($results) . ' kiểm tra tự động cho T4-A02 (Quên mật khẩu & Quản lý user).' . PHP_EOL;
    } finally {
        $_SESSION = $originalSession;

        if ($createdUserIds !== []) {
            $placeholders = implode(', ', array_fill(0, count($createdUserIds), '?'));
            $cleanupStmt = $pdo->prepare('DELETE FROM users WHERE id IN (' . $placeholders . ')');
            $cleanupStmt->execute($createdUserIds);
        }

        foreach ($createdAvatarPaths as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }
}

run_a02_checks();
