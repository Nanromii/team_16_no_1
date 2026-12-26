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
 * Exercise the real SMTP dialogue against an isolated loopback subprocess.
 * The server accepts DATA exactly once, then closes/rejects/times out on QUIT.
 */
function check_smtp_acceptance_boundary(string $quitMode, array &$results): void {
    $serverCode = <<<'PHP'
$server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
if ($server === false) { exit(2); }
echo stream_socket_get_name($server, false) . "\n";
flush();
$socket = stream_socket_accept($server, 10);
if ($socket === false) { exit(3); }
stream_set_timeout($socket, 5);
fwrite($socket, "220 loopback ESMTP\r\n");
$inData = false;
$accepted = 0;
while (($line = fgets($socket)) !== false) {
    if ($inData) {
        if ($line === ".\r\n") {
            $inData = false;
            if ($argv[1] === 'reject_data') {
                fwrite($socket, "550 message rejected\r\n");
                break;
            }
            ++$accepted;
            fwrite($socket, "250 message accepted\r\n");
        }
        continue;
    }
    if (str_starts_with($line, 'EHLO ')) { fwrite($socket, "250 loopback\r\n"); }
    elseif (str_starts_with($line, 'MAIL FROM:') || str_starts_with($line, 'RCPT TO:')) { fwrite($socket, "250 OK\r\n"); }
    elseif ($line === "DATA\r\n") { fwrite($socket, "354 send data\r\n"); $inData = true; }
    elseif ($line === "QUIT\r\n") {
        if ($argv[1] === 'reject') { fwrite($socket, "500 QUIT rejected\r\n"); }
        elseif ($argv[1] === 'timeout') { sleep(2); }
        break;
    } else { break; }
}
fclose($socket);
fclose($server);
echo 'accepted=' . $accepted . "\n";
PHP;
    $command = [PHP_BINARY];
    $ini = php_ini_loaded_file();
    if (is_string($ini) && $ini !== '') {
        $command[] = '-c';
        $command[] = $ini;
    }
    array_push($command, '-r', $serverCode, $quitMode);
    $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) {
        throw new RuntimeException('Cannot start loopback SMTP test server.');
    }
    fclose($pipes[0]);
    try {
        stream_set_timeout($pipes[1], 10);
        $address = trim((string) fgets($pipes[1]));
        if (preg_match('/^127\.0\.0\.1:([0-9]+)$/D', $address, $match) !== 1) {
            throw new RuntimeException('Loopback SMTP test server did not publish a port.');
        }
        $result = mail_send_reset_password('user@example.com', 'SMTP boundary', 'SamplePass1', sample_test_mail_config([
            'host' => '127.0.0.1', 'port' => (int) $match[1],
            'encryption' => 'none', 'username' => '', 'password' => '', 'timeout' => 1,
        ]));
        $serverResult = stream_get_contents($pipes[1]);
        $rejected = $quitMode === 'reject_data';
        assert_mail_check(
            $result['ok'] === !$rejected
            && str_contains((string) $serverResult, 'accepted=' . ($rejected ? '0' : '1')),
            $rejected
                ? 'SMTP DATA bị từ chối vẫn trả thất bại (không báo thành công giả)'
                : 'SMTP DATA 250 đã nhận thư: QUIT ' . $quitMode . ' vẫn thành công, không gửi lặp',
            $results
        );
    } finally {
        foreach ($pipes as $pipe) {
            if (is_resource($pipe)) fclose($pipe);
        }
        proc_terminate($process);
        proc_close($process);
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
    /** @var array<string, string> $capturedReset */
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
    /** @var array<string, string> $capturedActivation */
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

    // 6. Verify strict SMTP host validation (DNS hostname, IPv4, IPv6 vs malformed/socket-injection hosts).
    $validHosts = [
        'smtp.gmail.com' => 'smtp.gmail.com',
        'localhost' => 'localhost',
        '127.0.0.1' => '127.0.0.1',
        '::1' => '::1',
        '[::1]' => '::1',
    ];

    foreach ($validHosts as $rawHost => $expectedHost) {
        $validated = mail_validate_config(sample_test_mail_config(['host' => $rawHost]));
        assert_mail_check($validated['host'] === $expectedHost, 'Chấp nhận SMTP host hợp lệ: ' . $rawHost, $results);
    }

    $invalidHosts = [
        'tcp://127.0.0.1',
        'unix:///tmp/smtp.sock',
        'smtp.gmail.com:587',
        'smtp.gmail.com/path',
        'user@smtp.gmail.com',
        '-bad.example.com',
        'bad..example.com',
        '999.999.999.999',
        'bad_host.test',
    ];

    foreach ($invalidHosts as $badHost) {
        $badHostResult = mail_send_reset_password(
            'user@example.com',
            'Giáo viên',
            $samplePassword,
            sample_test_mail_config(['host' => $badHost]),
            $neverCalled
        );
        assert_mail_check(
            $badHostResult['ok'] === false && $badHostResult['error_code'] === 'config_error',
            'Từ chối SMTP host không hợp lệ (' . $badHost . ') với mã config_error',
            $results
        );
    }

    // 7. Verify RFC 5321 multiline SMTP response parsing and error detection on stream responses.
    $smtpTransport = new SmtpMailTransport();
    $openMemoryStream = static function (string $payload) {
        $stream = fopen('php://memory', 'r+');

        if (!is_resource($stream)) {
            throw new RuntimeException('Unable to open php://memory stream for SMTP response tests.');
        }

        fwrite($stream, $payload);
        rewind($stream);

        return $stream;
    };

    $singleLineStream = $openMemoryStream("220 smtp.example.test ESMTP ready\r\n");
    try {
        assert_mail_check($smtpTransport->readResponse($singleLineStream, [220], 'transport_error') === 220, 'Đọc đúng phản hồi SMTP đơn dòng 220', $results);
    } finally {
        fclose($singleLineStream);
    }

    $multiLineStream = $openMemoryStream("250-smtp.example.test\r\n250-STARTTLS\r\n250 AUTH LOGIN\r\n");
    try {
        assert_mail_check($smtpTransport->readResponse($multiLineStream, [250], 'transport_error') === 250, 'Đọc đúng phản hồi SMTP nhiều dòng (multiline) cùng mã 250', $results);
    } finally {
        fclose($multiLineStream);
    }

    $codeOnlyStream = $openMemoryStream("250\r\n");
    try {
        assert_mail_check($smtpTransport->readResponse($codeOnlyStream, [250], 'transport_error') === 250, 'Đọc đúng phản hồi SMTP chỉ có mã trạng thái 250 không kèm văn bản', $results);
    } finally {
        fclose($codeOnlyStream);
    }

    $mismatchCodeCaught = false;
    $mismatchStream = $openMemoryStream("250-smtp.example.test\r\n220 mismatched\r\n");
    try {
        $smtpTransport->readResponse($mismatchStream, [250], 'transport_error');
    } catch (MailDeliveryException $exception) {
        $mismatchCodeCaught = $exception->errorCode === 'transport_error';
    } finally {
        fclose($mismatchStream);
    }
    assert_mail_check($mismatchCodeCaught, 'Từ chối phản hồi SMTP multiline lệch mã giữa các dòng (transport_error)', $results);

    $badSeparatorCaught = false;
    $badSeparatorStream = $openMemoryStream("250Xinvalid\r\n");
    try {
        $smtpTransport->readResponse($badSeparatorStream, [250], 'transport_error');
    } catch (MailDeliveryException $exception) {
        $badSeparatorCaught = $exception->errorCode === 'transport_error';
    } finally {
        fclose($badSeparatorStream);
    }
    assert_mail_check($badSeparatorCaught, 'Từ chối phản hồi SMTP sai ký tự phân tách ở vị trí thứ 4 (transport_error)', $results);

    $eofMultilineCaught = false;
    $eofMultilineStream = $openMemoryStream("250-smtp.example.test\r\n");
    try {
        $smtpTransport->readResponse($eofMultilineStream, [250], 'transport_error');
    } catch (MailDeliveryException $exception) {
        $eofMultilineCaught = $exception->errorCode === 'transport_error';
    } finally {
        fclose($eofMultilineStream);
    }
    assert_mail_check($eofMultilineCaught, 'Phát hiện EOF giữa chừng trong phản hồi SMTP multiline (transport_error)', $results);

    $authRejectedCaught = false;
    $authRejectedStream = $openMemoryStream("535-5.7.8 Username and Password not accepted.\r\n535 5.7.8 Invalid credentials.\r\n");
    try {
        $smtpTransport->readResponse($authRejectedStream, [235], 'transport_error');
    } catch (MailDeliveryException $exception) {
        $authRejectedCaught = $exception->errorCode === 'auth_failed';
    } finally {
        fclose($authRejectedStream);
    }
    assert_mail_check($authRejectedCaught, 'Phân loại phản hồi SMTP multiline 535 sang mã auth_failed', $results);

    // 8. Verify real local loopback socket-layer transport_error and read timeout without external network.
    $closedServer = @stream_socket_server('tcp://127.0.0.1:0', $closedErrno, $closedErrstr);
    assert_mail_check(is_resource($closedServer), 'Tạo socket cục bộ tạm để lấy cổng đóng cho kiểm thử lỗi kết nối', $results);
    $closedAddr = (string) stream_socket_get_name($closedServer, false);
    $closedPort = (int) substr($closedAddr, (int) strrpos($closedAddr, ':') + 1);
    fclose($closedServer);

    // Use a 5s connect timeout so Windows loopback SYN retries complete and report WSAECONNREFUSED as transport_error.
    $socketRefusedResult = mail_send_reset_password(
        'user@example.com',
        'Giáo viên Socket',
        $samplePassword,
        sample_test_mail_config([
            'host' => '127.0.0.1',
            'port' => $closedPort,
            'encryption' => 'none',
            'username' => '',
            'password' => '',
            'timeout' => 5,
        ])
    );
    assert_mail_check(
        $socketRefusedResult['ok'] === false && $socketRefusedResult['error_code'] === 'transport_error',
        'Kết nối socket thật tới cổng cục bộ đã đóng trả transport_error',
        $results
    );
    assert_result_hides_secrets($socketRefusedResult, [$samplePassword], 'Kết quả lỗi kết nối socket thật', $results);

    $silentServer = @stream_socket_server('tcp://127.0.0.1:0', $silentErrno, $silentErrstr);
    assert_mail_check(is_resource($silentServer), 'Tạo socket cục bộ im lặng để kiểm thử timeout đọc tầng socket thật', $results);

    try {
        $silentAddr = (string) stream_socket_get_name($silentServer, false);
        $silentPort = (int) substr($silentAddr, (int) strrpos($silentAddr, ':') + 1);
        $socketTimeoutResult = mail_send_activation_email(
            'user@example.com',
            'Giáo viên Timeout',
            $sampleToken,
            sample_test_mail_config([
                'host' => '127.0.0.1',
                'port' => $silentPort,
                'encryption' => 'none',
                'username' => '',
                'password' => '',
                'timeout' => 1,
            ])
        );
        assert_mail_check(
            $socketTimeoutResult['ok'] === false && $socketTimeoutResult['error_code'] === 'timeout',
            'Socket thật vượt quá NO1_MAIL_TIMEOUT=1s ở thao tác đọc trả timeout',
            $results
        );
        assert_result_hides_secrets($socketTimeoutResult, [$sampleToken], 'Kết quả lỗi timeout socket thật', $results);
    } finally {
        fclose($silentServer);
    }

    // 9. Simulate caller error-branch handling for T4-A02 and T4-A03 using boolean flags (real DB rollback and file cleanup are tested in PR T4-A02 / PR T4-A03).
    $a02FailureBranchTriggered = false;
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
        $a02FailureBranchTriggered = true;
    }

    assert_mail_check(
        $a02FailureBranchTriggered === true,
        'Mô phỏng nhánh gọi T4-A02 nhận tín hiệu ok=false từ helper (rollback DB thực tế kiểm thử tại PR T4-A02)',
        $results
    );

    $a03FailureBranchTriggered = false;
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
        $a03FailureBranchTriggered = true;
    }

    assert_mail_check(
        $a03FailureBranchTriggered === true,
        'Mô phỏng nhánh gọi T4-A03 nhận tín hiệu ok=false từ helper (xóa bản ghi và ảnh tạm thực tế kiểm thử tại PR T4-A03)',
        $results
    );

    foreach (['close', 'reject', 'timeout', 'reject_data'] as $quitMode) {
        check_smtp_acceptance_boundary($quitMode, $results);
    }

    foreach ($results as $line) {
        echo $line . PHP_EOL;
    }

    echo 'Hoàn tất xác minh ' . count($results) . ' kiểm tra tự động cho helper email dùng chung.' . PHP_EOL;
}

run_mail_checks();