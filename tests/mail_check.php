<?php
declare(strict_types = 1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Tập lệnh kiểm thử này chỉ được phép chạy từ dòng lệnh.';
    exit(1);
}

require_once __DIR__ . '/../final-api/app/common/mail.php';

/*
 * Record one passed assertion or abort immediately on failure.
 */
function assert_mail_check(bool $condition, string $label, array &$results): void {
    if (!$condition) {
        throw new RuntimeException('LỖI: ' . $label);
    }

    $results[] = 'ĐẠT: ' . $label;
}

/*
 * Build a synthetic non-secret SMTP configuration strictly for automated test-double runs.
 */
function sample_test_mail_config(array $overrides = []): array {
    return array_merge([
        'host' => 'smtp.example.test',
        'port' => 587,
        'encryption' => 'tls',
        'username' => 'sender@example.test',
        'password' => 'SecretAppPass9999',
        'from_email' => 'sender@example.test',
        'from_name' => 'Quản lý mượn trả thiết bị',
        'timeout' => 10,
        'frontend_base_url' => 'http://127.0.0.1:5173',
        'cafile' => '',
    ], $overrides);
}

/*
 * Verify that an error result never leaks credentials, temporary passwords, or activation tokens.
 */
function assert_result_hides_secrets(array $result, array $secrets, string $label, array &$results): void {
    $serialized = json_encode($result, JSON_UNESCAPED_UNICODE);
    assert_mail_check(is_string($serialized), $label . ' (chuyển JSON an toàn)', $results);

    foreach ($secrets as $secret) {
        assert_mail_check(!str_contains($serialized, $secret), $label . ' (không lộ dữ liệu nhạy cảm)', $results);
    }
}

/*
 * Execute all automated unit and integration-pattern checks for T4-A01.
 */
function run_mail_checks(): void {
    $results = [];
    $baseConfig = sample_test_mail_config();
    $sampleToken = str_repeat('a1b2c3d4', 8);
    $samplePassword = 'TempPass98';

    // 1. Verify reset-password email payload, UTF-8 MIME, HTML escaping, and single-attempt delivery.
    $capturedReset = [];
    $resetCalls = 0;
    $resetTransport = static function (array $config, array $envelope) use (&$capturedReset, &$resetCalls): void {
        $resetCalls++;
        $capturedReset = $envelope;
    };
    $resetResult = mail_send_reset_password(
        'teacher.demo@example.com',
        'Nguyễn <script>alert(1)</script> Văn A',
        $samplePassword,
        $baseConfig,
        $resetTransport
    );
    assert_mail_check($resetResult['ok'] === true && $resetResult['error_code'] === null, 'Gửi email cấp lại mật khẩu qua test double thành công', $results);
    assert_mail_check($resetCalls === 1, 'Không tự gửi lặp khi gọi gửi email cấp lại mật khẩu', $results);
    assert_mail_check(($capturedReset['subject'] ?? '') === '[Quản lý mượn trả thiết bị] Mật khẩu mới của bạn', 'Tiêu đề email cấp lại mật khẩu đúng đặc tả', $results);
    assert_mail_check(str_contains($capturedReset['text'] ?? '', $samplePassword), 'Nội dung văn bản chứa mật khẩu mới tạm thời', $results);
    assert_mail_check(!str_contains($capturedReset['html'] ?? '', '<script>'), 'Dữ liệu HTML động trong email cấp lại mật khẩu đã được thoát ký tự', $results);
    assert_mail_check(str_contains($capturedReset['html'] ?? '', '&lt;script&gt;'), 'Ký tự đặc biệt HTML được mã hóa đúng trong email cấp lại mật khẩu', $results);
    assert_mail_check(str_contains($capturedReset['mime'] ?? '', 'Subject: =?UTF-8?B?'), 'Tiêu đề MIME được mã hóa UTF-8 Base64', $results);

    // 2. Verify activation email payload, configured frontend base URL, and HTML escaping.
    $capturedActivation = [];
    $activationTransport = static function (array $config, array $envelope) use (&$capturedActivation): void {
        $capturedActivation = $envelope;
    };
    $activationConfig = sample_test_mail_config(['frontend_base_url' => 'http://127.0.0.1:5173/']);
    $activationResult = mail_send_activation_email(
        'teacher.demo@example.com',
        'Trần "Thị" <b>Bình</b>',
        $sampleToken,
        $activationConfig,
        $activationTransport
    );
    $expectedLink = 'http://127.0.0.1:5173/#/activate?token=' . $sampleToken;
    assert_mail_check($activationResult['ok'] === true, 'Gửi email kích hoạt qua test double thành công', $results);
    assert_mail_check(($capturedActivation['subject'] ?? '') === '[Quản lý mượn trả thiết bị] Kích hoạt tài khoản', 'Tiêu đề email kích hoạt đúng đặc tả', $results);
    assert_mail_check(str_contains($capturedActivation['text'] ?? '', $expectedLink), 'Liên kết kích hoạt dựng đúng từ NO1_FRONTEND_BASE_URL', $results);
    assert_mail_check(!str_contains($capturedActivation['html'] ?? '', '<b>Bình</b>'), 'Tên hiển thị trong HTML email kích hoạt đã được thoát ký tự', $results);
    assert_mail_check(str_contains($capturedActivation['html'] ?? '', '&quot;Thị&quot;'), 'Dấu ngoặc kép trong tên người nhận được thoát an toàn', $results);

    // 3. Verify header injection, invalid recipients, invalid tokens, and .invalid seed domain are rejected.
    $neverCalled = static function (): void {
        throw new RuntimeException('Transport must not run when input validation fails.');
    };
    $seedResult = mail_send_activation_email('user01@example.invalid', 'Giáo viên', $sampleToken, $baseConfig, $neverCalled);
    assert_mail_check($seedResult['ok'] === false && $seedResult['error_code'] === 'invalid_input', 'Chặn gửi email tới địa chỉ seed .invalid', $results);
    $crlfRecipient = mail_send_reset_password("user@example.com\r\nBcc: evil@example.com", 'Giáo viên', $samplePassword, $baseConfig, $neverCalled);
    assert_mail_check($crlfRecipient['ok'] === false && $crlfRecipient['error_code'] === 'invalid_input', 'Chặn chèn header CRLF ở địa chỉ người nhận', $results);
    $crlfSubject = mail_send(
        ['to' => 'user@example.com', 'subject' => "Tiêu đề\nBcc: evil@example.com", 'text' => 'Nội dung'],
        $baseConfig,
        $neverCalled
    );
    assert_mail_check($crlfSubject['ok'] === false && $crlfSubject['error_code'] === 'invalid_input', 'Chặn chèn header LF ở tiêu đề email', $results);
    $badToken = mail_send_activation_email('user@example.com', 'Giáo viên', 'not-a-valid-hex-token', $baseConfig, $neverCalled);
    assert_mail_check($badToken['ok'] === false && $badToken['error_code'] === 'invalid_input', 'Từ chối activation token sai định dạng 64 ký tự hex', $results);

    // 4. Verify missing/invalid configuration, auth failure, timeout, and transport failure return explicit errors without secret leaks.
    $missingHost = mail_send_reset_password('user@example.com', 'Giáo viên', $samplePassword, sample_test_mail_config(['host' => '']), $neverCalled);
    assert_mail_check($missingHost['ok'] === false && $missingHost['error_code'] === 'config_error', 'Thiếu SMTP host trả lỗi config_error', $results);
    $missingPass = mail_send_reset_password('user@example.com', 'Giáo viên', $samplePassword, sample_test_mail_config(['password' => '']), $neverCalled);
    assert_mail_check($missingPass['ok'] === false && $missingPass['error_code'] === 'config_error', 'Thiếu mật khẩu SMTP trả lỗi config_error', $results);
    $badBaseUrl = mail_send_activation_email('user@example.com', 'Giáo viên', $sampleToken, sample_test_mail_config(['frontend_base_url' => 'javascript:alert(1)']), $neverCalled);
    assert_mail_check($badBaseUrl['ok'] === false && $badBaseUrl['error_code'] === 'config_error', 'Chặn FRONTEND_BASE_URL không phải http/https', $results);
    $authFailCalls = 0;
    $authFailResult = mail_send_reset_password(
        'user@example.com',
        'Giáo viên',
        $samplePassword,
        $baseConfig,
        static function () use (&$authFailCalls): void {
            $authFailCalls++;
            throw new MailDeliveryException('auth_failed', 'SMTP 535 rejected.');
        }
    );
    assert_mail_check($authFailResult['ok'] === false && $authFailResult['error_code'] === 'auth_failed', 'Lỗi xác thực SMTP trả auth_failed rõ ràng', $results);
    assert_mail_check($authFailCalls === 1, 'Không tự retry khi xác thực SMTP thất bại', $results);
    assert_result_hides_secrets($authFailResult, [$baseConfig['password'], $samplePassword], 'Kết quả lỗi xác thực', $results);
    $timeoutResult = mail_send_activation_email(
        'user@example.com',
        'Giáo viên',
        $sampleToken,
        $baseConfig,
        static function (): void {
            throw new MailDeliveryException('timeout', 'Connection timed out.');
        }
    );
    assert_mail_check($timeoutResult['ok'] === false && $timeoutResult['error_code'] === 'timeout', 'Lỗi timeout SMTP trả timeout rõ ràng', $results);
    assert_result_hides_secrets($timeoutResult, [$baseConfig['password'], $sampleToken], 'Kết quả lỗi timeout', $results);
    $transportErrorResult = mail_send_reset_password(
        'user@example.com',
        'Giáo viên',
        $samplePassword,
        $baseConfig,
        static function (): void {
            throw new RuntimeException('Socket reset by peer');
        }
    );
    assert_mail_check($transportErrorResult['ok'] === false && $transportErrorResult['error_code'] === 'transport_error', 'Lỗi transport bất ngờ trả transport_error an toàn', $results);
    assert_result_hides_secrets($transportErrorResult, [$baseConfig['password'], $samplePassword, 'Socket reset'], 'Kết quả lỗi transport', $results);

    // 5. Verify .env.mail parser reads UTF-8 values and skips comments safely.
    $tempEnv = tempnam(sys_get_temp_dir(), 'no1_mail_env_');
    assert_mail_check(is_string($tempEnv), 'Tạo tệp cấu hình tạm ngoài repo để kiểm thử bộ đọc env', $results);

    try {
        file_put_contents(
            $tempEnv,
            "\xEF\xBB\xBF# Comment line\nNO1_MAIL_HOST=smtp.local.test\nNO1_MAIL_FROM_NAME=\"Quản lý mượn trả thiết bị\"\n"
        );
        $parsed = mail_parse_env_file($tempEnv);
        assert_mail_check(($parsed['NO1_MAIL_HOST'] ?? '') === 'smtp.local.test', 'Đọc đúng giá trị NO1_MAIL_HOST có UTF-8 BOM', $results);
        assert_mail_check(($parsed['NO1_MAIL_FROM_NAME'] ?? '') === 'Quản lý mượn trả thiết bị', 'Đọc đúng tên người gửi tiếng Việt trong dấu ngoặc kép', $results);
    } finally {
        @unlink($tempEnv);
    }

    // 6. Verify A02 rollback integration pattern and A03 cleanup integration pattern when mail delivery fails.
    $a02RolledBack = false;
    $a02Send = mail_send_reset_password(
        'user@example.com',
        'Giáo viên A02',
        $samplePassword,
        $baseConfig,
        static function (): void {
            throw new MailDeliveryException('transport_error', 'Simulated outage.');
        }
    );

    if (!$a02Send['ok']) {
        $a02RolledBack = true;
    }

    assert_mail_check($a02RolledBack === true, 'Mẫu tích hợp T4-A02 nhận biết gửi lỗi để rollback transaction', $results);
    $a03CleanedUp = false;
    $a03Send = mail_send_activation_email(
        'user@example.com',
        'Giáo viên A03',
        $sampleToken,
        $baseConfig,
        static function (): void {
            throw new MailDeliveryException('timeout', 'Simulated timeout.');
        }
    );

    if (!$a03Send['ok']) {
        $a03CleanedUp = true;
    }

    assert_mail_check($a03CleanedUp === true, 'Mẫu tích hợp T4-A03 nhận biết gửi lỗi để dọn bản ghi và ảnh tạm', $results);

    foreach ($results as $line) {
        echo $line . PHP_EOL;
    }

    echo 'Hoàn tất xác minh ' . count($results) . ' kiểm tra tự động cho helper email dùng chung.' . PHP_EOL;
}

run_mail_checks();