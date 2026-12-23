<?php
declare(strict_types = 1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Tập lệnh kiểm thử gửi email thật chỉ được phép chạy từ dòng lệnh.';
    exit(1);
}

require_once __DIR__ . '/../final-api/app/common/mail.php';

/*
 * Mask an email address before printing terminal evidence (for example, ho***@gmail.com).
 */
function mask_email_for_evidence(string $email): string {
    $atPos = strrpos($email, '@');

    if ($atPos === false || $atPos < 1) {
        return '[REDACTED]';
    }

    $local = substr($email, 0, $atPos);
    $domain = substr($email, $atPos);
    $prefix = substr($local, 0, min(2, strlen($local)));

    return $prefix . '***' . $domain;
}

/*
 * Run one controlled live SMTP send to an explicitly allowed mailbox configured locally.
 * Usage:
 *   $env:NO1_MAIL_LIVE_TO = 'your-allowed-mailbox@gmail.com'
 *   php -c php-local.ini tests/mail_live_smoke.php activation
 *   php -c php-local.ini tests/mail_live_smoke.php reset
 */
function run_live_mail_smoke(array $argv): void {
    $mode = $argv[1] ?? 'activation';

    if (!in_array($mode, ['activation', 'reset'], true)) {
        fwrite(STDERR, "Chế độ không hợp lệ. Chỉ chấp nhận 'activation' hoặc 'reset'." . PHP_EOL);
        exit(1);
    }

    $targetEmail = trim((string) getenv('NO1_MAIL_LIVE_TO'));

    if ($targetEmail === '') {
        fwrite(STDERR, 'Vui lòng đặt biến môi trường NO1_MAIL_LIVE_TO tới hộp thư thử được cho phép.' . PHP_EOL);
        exit(1);
    }

    $config = mail_load_config();
    $maskedTo = mask_email_for_evidence($targetEmail);

    if ($mode === 'activation') {
        $demoToken = bin2hex(random_bytes(32));
        $result = mail_send_activation_email($targetEmail, 'Giáo viên thử nghiệm T4-A01', $demoToken, $config);
    } else {
        $demoPassword = 'DemoReset' . random_int(10, 99);
        $result = mail_send_reset_password($targetEmail, 'Giáo viên thử nghiệm T4-A01', $demoPassword, $config);
    }

    echo 'Chế độ gửi thử: ' . $mode . PHP_EOL;
    echo 'Người nhận (đã che): ' . $maskedTo . PHP_EOL;
    echo 'Máy chủ SMTP: ' . ($config['host'] !== '' ? $config['host'] . ':' . $config['port'] . ' (' . $config['encryption'] . ')' : '[chưa cấu hình]') . PHP_EOL;
    echo 'Kết quả: ' . json_encode($result, JSON_UNESCAPED_UNICODE) . PHP_EOL;
    exit($result['ok'] ? 0 : 1);
}

run_live_mail_smoke($argv);