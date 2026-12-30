<?php
declare(strict_types = 1);

/*
 * Structured exception used internally by the mail helper to classify delivery failures without exposing SMTP credentials, temporary passwords, or activation tokens.
 */
class MailDeliveryException extends RuntimeException {
    public readonly string $errorCode;
    public readonly string $deliveryOutcome;

    public function __construct(string $errorCode, string $message, ?Throwable $previous = null, string $deliveryOutcome = 'not_sent') {
        parent::__construct($message, 0, $previous);
        $this->errorCode = $errorCode;
        $this->deliveryOutcome = $deliveryOutcome;
    }
}

/*
 * Pure-PHP SMTP transport supporting STARTTLS (587), implicit SSL (465), and plain TCP relays.
 * Never retry automatically and never include credentials in thrown exceptions.
 */
class SmtpMailTransport {
    /*
     * Deliver one prepared MIME message over SMTP using the validated configuration.
     */
    public function send(array $config, array $envelope): void {
        $socket = $this->openSocket($config);

        try {
            $this->readResponse($socket, [220], 'transport_error');
            $ehloHost = $this->resolveEhloHost();
            $this->sendCommand($socket, 'EHLO ' . $ehloHost, [250], 'transport_error');

            if ($config['encryption'] === 'tls') {
                $this->enableStartTls($socket, $ehloHost);
            }

            if ($config['username'] !== '') {
                $this->authenticateLogin($socket, $config['username'], $config['password']);
            }

            $this->sendCommand($socket, 'MAIL FROM:<' . $config['from_email'] . '>', [250], 'transport_error');
            $this->sendCommand($socket, 'RCPT TO:<' . $envelope['to'] . '>', [250, 251], 'transport_error');
            $this->sendCommand($socket, 'DATA', [354], 'transport_error');
            $this->transmitPayload($socket, $envelope['mime']);
            // DATA's final 250 is the delivery acceptance boundary. A broken QUIT
            // handshake cannot retract that acceptance or make callers roll back
            // credentials/account data for a message already queued by the server.
            try {
                $this->sendCommand($socket, 'QUIT', [221], 'transport_error');
            } catch (MailDeliveryException) {
                // Best-effort session shutdown only; never resend the message.
            }
        } finally {
            fclose($socket);
        }
    }

    /**
     * Open a TCP or SSL stream socket with explicit per-operation timeout and TLS peer verification.
     * Note: $config['timeout'] applies per socket operation (connect, read, write), not as a total SMTP session deadline.
     *
     * @param array<string, mixed> $config
     * @return resource
     */
    private function openSocket(array $config) {
        if (in_array($config['encryption'], ['tls', 'ssl'], true) && !extension_loaded('openssl')) {
            throw new MailDeliveryException('config_error', 'OpenSSL extension is required for encrypted SMTP.');
        }

        $scheme = $config['encryption'] === 'ssl' ? 'ssl' : 'tcp';
        $socketHost = str_contains($config['host'], ':') ? '[' . $config['host'] . ']' : $config['host'];
        $remote = sprintf('%s://%s:%d', $scheme, $socketHost, $config['port']);
        $sslContext = [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
            'peer_name' => $config['host'],
        ];

        if ($config['cafile'] !== '') {
            $sslContext['cafile'] = $config['cafile'];
        }

        $context = stream_context_create(['ssl' => $sslContext]);
        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client(
            $remote,
            $errno,
            $errstr,
            $config['timeout'],
            STREAM_CLIENT_CONNECT,
            $context
        );

        if (!is_resource($socket)) {
            $code = $this->isTimeoutError($errno, $errstr) ? 'timeout' : 'transport_error';
            throw new MailDeliveryException($code, 'Unable to connect to the SMTP server.');
        }

        stream_set_timeout($socket, $config['timeout']);

        return $socket;
    }

    /**
     * Upgrade an active TCP connection via STARTTLS and repeat EHLO.
     *
     * @param resource $socket
     */
    private function enableStartTls($socket, string $ehloHost): void {
        $this->sendCommand($socket, 'STARTTLS', [220], 'transport_error');
        $cryptoMethod = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
        $enabled = @stream_socket_enable_crypto($socket, true, $cryptoMethod);

        if ($enabled !== true) {
            throw new MailDeliveryException('transport_error', 'Failed to negotiate STARTTLS encryption.');
        }

        $this->sendCommand($socket, 'EHLO ' . $ehloHost, [250], 'transport_error');
    }

    /**
     * Authenticate with the SMTP server using AUTH LOGIN without exposing credentials on failure.
     *
     * @param resource $socket
     */
    private function authenticateLogin($socket, string $username, string $password): void {
        $this->sendCommand($socket, 'AUTH LOGIN', [334], 'auth_failed');
        $this->sendCommand($socket, base64_encode($username), [334], 'auth_failed');
        $this->sendCommand($socket, base64_encode($password), [235], 'auth_failed');
    }

    /**
     * Send the dot-stuffed MIME payload and wait for SMTP queue acceptance.
     *
     * @param resource $socket
     */
    private function transmitPayload($socket, string $mime): void {
        $normalized = str_replace(["\r\n", "\r"], "\n", $mime);
        $normalized = str_replace("\n", "\r\n", $normalized);
        $stuffed = preg_replace('/^\./m', '..', $normalized);

        if (!is_string($stuffed)) {
            throw new MailDeliveryException('transport_error', 'Unable to prepare SMTP message payload.');
        }

        try {
            // Once any payload bytes are attempted, a lost acknowledgement is
            // ambiguous. Only an explicit negative DATA response proves rejection.
            $this->writeRaw($socket, $stuffed . "\r\n.\r\n");
            $this->readResponse($socket, [250], 'transport_error');
        } catch (MailDeliveryException $error) {
            throw new MailDeliveryException($error->errorCode, 'SMTP DATA outcome requires reconciliation.', $error,
                $error->deliveryOutcome === 'rejected' ? 'rejected' : 'unknown');
        }
    }

    /**
     * Write one SMTP command line and validate the server reply code.
     *
     * @param resource $socket
     * @param array<int, int> $expectedCodes
     */
    private function sendCommand($socket, string $command, array $expectedCodes, string $failureCode): void {
        $this->writeRaw($socket, $command . "\r\n");
        $this->readResponse($socket, $expectedCodes, $failureCode);
    }

    /**
     * Write raw bytes to the socket and detect per-operation write timeout or broken pipe failures.
     *
     * @param resource $socket
     */
    private function writeRaw($socket, string $data): void {
        $length = strlen($data);
        $writtenTotal = 0;

        while ($writtenTotal < $length) {
            $written = @fwrite($socket, substr($data, $writtenTotal));
            $meta = stream_get_meta_data($socket);

            if ($meta['timed_out']) {
                throw new MailDeliveryException('timeout', 'SMTP write operation timed out.');
            }

            if ($written === false || $written === 0) {
                throw new MailDeliveryException('transport_error', 'Failed to write to the SMTP connection.');
            }

            $writtenTotal += $written;
        }
    }

    /**
     * Read one complete LF-terminated SMTP reply line with a hard length cap to prevent buffer desynchronization.
     *
     * @param resource $socket
     */
    private function readLine($socket): string {
        $maxLineBytes = 8192;
        $buffer = '';

        while (true) {
            $chunk = @fgets($socket, 2048);
            $meta = stream_get_meta_data($socket);

            if ($meta['timed_out']) {
                throw new MailDeliveryException('timeout', 'SMTP read operation timed out.');
            }

            if ($chunk === false) {
                throw new MailDeliveryException('transport_error', 'Unexpected EOF from the SMTP server.');
            }

            $buffer .= $chunk;

            if (strlen($buffer) > $maxLineBytes) {
                throw new MailDeliveryException('transport_error', 'SMTP server response line exceeded maximum length.');
            }

            if (str_ends_with($buffer, "\n")) {
                return $buffer;
            }
        }
    }

    /**
     * Read a single-line or RFC 5321 multiline SMTP response and verify consistent numeric status codes.
     *
     * @param resource $socket
     * @param array<int, int> $expectedCodes
     */
    public function readResponse($socket, array $expectedCodes, string $failureCode): int {
        $maxReplyLines = 100;
        $lineCount = 0;
        $firstCode = null;
        $statusCode = 0;

        while (true) {
            $lineCount++;

            if ($lineCount > $maxReplyLines) {
                throw new MailDeliveryException('transport_error', 'SMTP multiline response exceeded maximum line limit.');
            }

            $line = $this->readLine($socket);

            if (strlen($line) < 3 || !ctype_digit(substr($line, 0, 3))) {
                throw new MailDeliveryException('transport_error', 'Malformed SMTP server response.');
            }

            $statusCode = (int) substr($line, 0, 3);

            if ($firstCode === null) {
                $firstCode = $statusCode;
            } elseif ($statusCode !== $firstCode) {
                throw new MailDeliveryException('transport_error', 'Inconsistent status codes in SMTP multiline response.');
            }

            $separator = strlen($line) >= 4 ? $line[3] : '';

            if ($separator === '-') {
                continue;
            }

            if ($separator === ' ' || $separator === "\r" || $separator === "\n" || $separator === '') {
                break;
            }

            throw new MailDeliveryException('transport_error', 'Malformed separator in SMTP server response.');
        }

        if (!in_array($statusCode, $expectedCodes, true)) {
            $code = in_array($statusCode, [530, 534, 535], true) ? 'auth_failed' : $failureCode;
            throw new MailDeliveryException($code, 'SMTP server rejected command with status ' . $statusCode . '.', null,
                $statusCode >= 400 && $statusCode <= 599 ? 'rejected' : 'unknown');
        }

        return $statusCode;
    }

    /*
     * Determine whether a socket connect error corresponds to a connection timeout.
     */
    private function isTimeoutError(int $errno, string $errstr): bool {
        return $errno === 110 || $errno === 10060 || stripos($errstr, 'timed out') !== false;
    }

    /*
     * Return a safe ASCII hostname for the SMTP EHLO greeting.
     */
    private function resolveEhloHost(): string {
        $host = gethostname();

        if (is_string($host) && preg_match('/^[A-Za-z0-9.-]+$/', $host) === 1) {
            return $host;
        }

        return 'localhost';
    }
}

/*
 * Return the default path to the gitignored local mail configuration file at the repository root.
 */
function mail_default_env_file(): string {
    return dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . '.env.mail';
}

/*
 * Parse a simple KEY=VALUE dotenv file without mutating global environment variables.
 */
function mail_parse_env_file(string $filePath): array {
    if (!is_file($filePath) || !is_readable($filePath)) {
        return [];
    }

    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    if ($lines === false) {
        return [];
    }

    $values = [];

    foreach ($lines as $index => $rawLine) {
        $line = $index === 0 ? preg_replace('/^\xEF\xBB\xBF/', '', $rawLine) : $rawLine;

        if (!is_string($line)) {
            continue;
        }

        $trimmed = trim($line);

        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        $separatorPos = strpos($trimmed, '=');

        if ($separatorPos === false) {
            continue;
        }

        $key = trim(substr($trimmed, 0, $separatorPos));
        $value = trim(substr($trimmed, $separatorPos + 1));

        if ($key === '') {
            continue;
        }

        if (strlen($value) >= 2) {
            $first = $value[0];
            $last = $value[strlen($value) - 1];

            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        $values[$key] = $value;
    }

    return $values;
}

/*
 * Read one configuration value from process environment first, falling back to the local .env.mail file.
 */
function mail_read_setting(string $key, array $fileValues, string $default = ''): string {
    $envValue = getenv($key);

    if (is_string($envValue) && $envValue !== '') {
        return $envValue;
    }

    if (array_key_exists($key, $fileValues) && $fileValues[$key] !== '') {
        return $fileValues[$key];
    }

    return $default;
}

/*
 * Load raw mail configuration from environment variables and the optional gitignored .env.mail file.
 */
function mail_load_config(?string $envFilePath = null): array {
    $fileValues = mail_parse_env_file($envFilePath ?? mail_default_env_file());

    return [
        'host' => trim(mail_read_setting('NO1_MAIL_HOST', $fileValues)),
        'port' => mail_read_setting('NO1_MAIL_PORT', $fileValues, '587'),
        'encryption' => strtolower(trim(mail_read_setting('NO1_MAIL_ENCRYPTION', $fileValues, 'tls'))),
        'username' => trim(mail_read_setting('NO1_MAIL_USERNAME', $fileValues)),
        'password' => mail_read_setting('NO1_MAIL_PASSWORD', $fileValues),
        'from_email' => trim(mail_read_setting('NO1_MAIL_FROM_EMAIL', $fileValues)),
        'from_name' => trim(mail_read_setting('NO1_MAIL_FROM_NAME', $fileValues, 'Quản lý mượn trả thiết bị')),
        'timeout' => mail_read_setting('NO1_MAIL_TIMEOUT', $fileValues, '15'),
        'frontend_base_url' => trim(mail_read_setting('NO1_FRONTEND_BASE_URL', $fileValues, 'http://127.0.0.1:5173')),
        'cafile' => trim(mail_read_setting('NO1_MAIL_CAFILE', $fileValues)),
    ];
}

/*
 * Reject control characters (CR, LF, NUL) to prevent SMTP and MIME header injection.
 */
function mail_assert_no_header_injection(string $value, string $fieldLabel): void {
    if (!mb_check_encoding($value, 'UTF-8') || preg_match('/[\r\n\0]/', $value) === 1) {
        throw new MailDeliveryException('invalid_input', 'Header injection detected in ' . $fieldLabel . '.');
    }
}

/*
 * Check whether an email address belongs to the reserved .invalid seed domain.
 */
function mail_is_seed_invalid_domain(string $email): bool {
    $atPos = strrpos($email, '@');

    if ($atPos === false) {
        return false;
    }

    $domain = strtolower(substr($email, $atPos + 1));

    return $domain === 'invalid' || str_ends_with($domain, '.invalid');
}

/*
 * Validate an email address for syntax, control characters, and blocked .invalid seed domains.
 */
function mail_validate_email_address(string $email, string $fieldLabel, bool $blockInvalidDomain = true): string {
    mail_assert_no_header_injection($email, $fieldLabel);
    $trimmed = trim($email);

    if ($trimmed === '' || strlen($trimmed) > 254 || filter_var($trimmed, FILTER_VALIDATE_EMAIL) === false) {
        throw new MailDeliveryException('invalid_input', 'Invalid email address in ' . $fieldLabel . '.');
    }

    if ($blockInvalidDomain && mail_is_seed_invalid_domain($trimmed)) {
        throw new MailDeliveryException('invalid_input', 'Sending email to .invalid seed addresses is forbidden.');
    }

    return $trimmed;
}

/*
 * Validate the configured frontend base URL used for activation links.
 */
function mail_validate_frontend_base_url(string $baseUrl): string {
    mail_assert_no_header_injection($baseUrl, 'frontend_base_url');
    $trimmed = rtrim(trim($baseUrl), '/');
    $parts = parse_url($trimmed);

    if ($trimmed === ''
        || !is_array($parts)
        || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
        || !isset($parts['host'])
        || $parts['host'] === '') {
        throw new MailDeliveryException('config_error', 'Invalid frontend base URL configuration.');
    }

    return $trimmed;
}

/*
 * Validate an SMTP host strictly as an IPv4 address, IPv6 address, or RFC 1123 DNS hostname.
 * Rejects URI schemes, socket paths, embedded ports, whitespace, and malformed host labels.
 */
function mail_validate_smtp_host(string $rawHost): string {
    $host = trim($rawHost);

    try {
        mail_assert_no_header_injection($host, 'host');
    } catch (MailDeliveryException $exception) {
        throw new MailDeliveryException('config_error', 'Invalid SMTP host configuration.', $exception);
    }

    if ($host === '' || strlen($host) > 253 || preg_match('/[\s\/\\\\?#@]/', $host) === 1) {
        throw new MailDeliveryException('config_error', 'Missing or invalid SMTP host.');
    }

    // Accept bracketed IPv6 literals such as [::1] and normalize to bare IPv6 for stream/TLS handling.
    if (str_starts_with($host, '[') && str_ends_with($host, ']')) {
        $innerIpv6 = substr($host, 1, -1);

        if ($innerIpv6 !== '' && filter_var($innerIpv6, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            return $innerIpv6;
        }

        throw new MailDeliveryException('config_error', 'Invalid bracketed IPv6 SMTP host.');
    }

    // Reject URI schemes or embedded host:port strings while still permitting bare IPv6 literals.
    if (str_contains($host, ':')) {
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            return $host;
        }

        throw new MailDeliveryException('config_error', 'SMTP host must not include a scheme or port.');
    }

    if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
        return $host;
    }

    if (str_starts_with($host, '.') || str_ends_with($host, '.') || str_contains($host, '..')) {
        throw new MailDeliveryException('config_error', 'Invalid SMTP hostname syntax.');
    }

    $labels = explode('.', $host);
    $allLabelsNumeric = true;

    foreach ($labels as $label) {
        if (preg_match('/^[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?$/', $label) !== 1) {
            throw new MailDeliveryException('config_error', 'Invalid SMTP hostname label.');
        }

        if (!ctype_digit($label)) {
            $allLabelsNumeric = false;
        }
    }

    $lastLabel = $labels[count($labels) - 1];

    if ($allLabelsNumeric || ctype_digit($lastLabel)) {
        throw new MailDeliveryException('config_error', 'Invalid numeric SMTP host.');
    }

    return $host;
}

/*
 * Validate and normalize SMTP and frontend configuration before opening any network connection.
 */
function mail_validate_config(array $rawConfig): array {
    $host = mail_validate_smtp_host((string) ($rawConfig['host'] ?? ''));

    $portRaw = $rawConfig['port'] ?? 587;
    $port = filter_var($portRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);

    if ($port === false) {
        throw new MailDeliveryException('config_error', 'Invalid SMTP port.');
    }

    $encryption = strtolower(trim((string) ($rawConfig['encryption'] ?? 'tls')));

    if (!in_array($encryption, ['tls', 'ssl', 'none'], true)) {
        throw new MailDeliveryException('config_error', 'Unsupported SMTP encryption mode.');
    }

    $timeoutRaw = $rawConfig['timeout'] ?? 15;
    $timeout = filter_var($timeoutRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 60]]);

    if ($timeout === false) {
        throw new MailDeliveryException('config_error', 'Invalid SMTP timeout.');
    }

    $username = trim((string) ($rawConfig['username'] ?? ''));
    $password = (string) ($rawConfig['password'] ?? '');

    try {
        mail_assert_no_header_injection($username, 'username');
        mail_assert_no_header_injection($password, 'password');
    } catch (MailDeliveryException $exception) {
        throw new MailDeliveryException('config_error', 'Invalid SMTP authentication credentials configuration.', $exception);
    }

    if (($username !== '' && $password === '') || ($username === '' && $password !== '')) {
        throw new MailDeliveryException('config_error', 'Incomplete SMTP authentication credentials.');
    }

    if (in_array($encryption, ['tls', 'ssl'], true) && $username === '') {
        throw new MailDeliveryException('config_error', 'Encrypted SMTP requires authentication credentials.');
    }

    try {
        $fromEmail = mail_validate_email_address((string) ($rawConfig['from_email'] ?? ''), 'from_email', true);
    } catch (MailDeliveryException $exception) {
        throw new MailDeliveryException('config_error', 'Invalid SMTP sender email configuration.', $exception);
    }

    $fromName = trim((string) ($rawConfig['from_name'] ?? 'Quản lý mượn trả thiết bị'));

    if ($fromName === '') {
        $fromName = 'Quản lý mượn trả thiết bị';
    }
    try {
        mail_assert_no_header_injection($fromName, 'from_name');
    } catch (MailDeliveryException $exception) {
        throw new MailDeliveryException('config_error', 'Invalid SMTP sender name configuration.', $exception);
    }

    $frontendBaseUrl = mail_validate_frontend_base_url(
        (string) ($rawConfig['frontend_base_url'] ?? 'http://127.0.0.1:5173')
    );
    $cafile = trim((string) ($rawConfig['cafile'] ?? ''));

    if ($cafile !== '' && (!is_file($cafile) || !is_readable($cafile))) {
        throw new MailDeliveryException('config_error', 'Configured CA bundle file is not readable.');
    }

    return [
        'host' => $host,
        'port' => (int) $port,
        'encryption' => $encryption,
        'username' => $username,
        'password' => $password,
        'from_email' => $fromEmail,
        'from_name' => $fromName,
        'timeout' => (int) $timeout,
        'frontend_base_url' => $frontendBaseUrl,
        'cafile' => $cafile,
    ];
}

/*
 * Escape dynamic text safely for HTML email bodies.
 */
function mail_escape_html(string $text): string {
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/*
 * Encode a UTF-8 header value with RFC 2047 Base64 encoding so Vietnamese text renders cleanly.
 */
function mail_encode_header_utf8(string $value): string {
    return '=?UTF-8?B?' . base64_encode($value) . '?=';
}

/*
 * Build a multipart/alternative UTF-8 MIME payload containing both plain text and HTML bodies.
 */
function mail_build_mime_payload(array $config, string $toEmail, string $subject, string $textBody, string $htmlBody): string {
    $boundary = 'no1_' . bin2hex(random_bytes(16));
    $fromHeader = sprintf('%s <%s>', mail_encode_header_utf8($config['from_name']), $config['from_email']);
    $headers = [
        'Date: ' . gmdate('D, d M Y H:i:s') . ' +0000',
        'From: ' . $fromHeader,
        'To: <' . $toEmail . '>',
        'Subject: ' . mail_encode_header_utf8($subject),
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
    ];
    $parts = [
        '--' . $boundary,
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        '',
        rtrim(chunk_split(base64_encode($textBody), 76, "\r\n")),
        '--' . $boundary,
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        '',
        rtrim(chunk_split(base64_encode($htmlBody), 76, "\r\n")),
        '--' . $boundary . '--',
    ];

    return implode("\r\n", $headers) . "\r\n\r\n" . implode("\r\n", $parts);
}

/*
 * Build the frontend activation URL strictly matching docs/api-contract.md (#/activate?token=...).
 */
function mail_build_activation_url(string $activationToken, string $frontendBaseUrl): string {
    if (preg_match('/^[a-f0-9]{64}$/', $activationToken) !== 1) {
        throw new MailDeliveryException('invalid_input', 'Activation token must be a 64-character lowercase hex string.');
    }

    $safeBase = mail_validate_frontend_base_url($frontendBaseUrl);

    return $safeBase . '/#/activate?token=' . rawurlencode($activationToken);
}

/*
 * Build the Vietnamese reset-password email payload according to No12 specification.
 */
function mail_build_reset_password_message(string $toEmail, string $userName, string $newPassword): array {
    $recipient = mail_validate_email_address($toEmail, 'to_email', true);
    $name = trim($userName);
    mail_assert_no_header_injection($name, 'user_name');
    mail_assert_no_header_injection($newPassword, 'new_password');

    if ($name === '' || $newPassword === '') {
        throw new MailDeliveryException('invalid_input', 'User name and new password are required.');
    }

    $subject = '[Quản lý mượn trả thiết bị] Mật khẩu mới của bạn';
    $textLines = [
        'Xin chào ' . $name . ',',
        'Theo yêu cầu của bạn, quản trị viên đã cấp lại mật khẩu.',
        'Mật khẩu mới: ' . $newPassword,
        'Hãy đăng nhập và đổi mật khẩu ngay tại màn hình Hồ sơ.',
        'Nếu bạn không yêu cầu, hãy liên hệ quản trị viên.',
    ];
    $safeName = mail_escape_html($name);
    $safePassword = mail_escape_html($newPassword);
    $htmlBody = '<!doctype html><html lang="vi"><meta charset="UTF-8"><body style="font-family:sans-serif;line-height:1.6;color:#1f2937;">'
        . '<p>Xin chào <strong>' . $safeName . '</strong>,</p>'
        . '<p>Theo yêu cầu của bạn, quản trị viên đã cấp lại mật khẩu.</p>'
        . '<p>Mật khẩu mới: <strong>' . $safePassword . '</strong></p>'
        . '<p>Hãy đăng nhập và đổi mật khẩu ngay tại màn hình Hồ sơ.</p>'
        . '<p>Nếu bạn không yêu cầu, hãy liên hệ quản trị viên.</p>'
        . '</body></html>';

    return [
        'to' => $recipient,
        'subject' => $subject,
        'text' => implode("\n", $textLines),
        'html' => $htmlBody,
    ];
}

/*
 * Build the Vietnamese account-activation email payload according to No13/No14 and API contract.
 */
function mail_build_activation_message(
    string $toEmail,
    string $userName,
    string $activationToken,
    string $frontendBaseUrl
): array {
    $recipient = mail_validate_email_address($toEmail, 'to_email', true);
    $name = trim($userName);
    mail_assert_no_header_injection($name, 'user_name');

    if ($name === '') {
        throw new MailDeliveryException('invalid_input', 'User name is required.');
    }

    $activationUrl = mail_build_activation_url($activationToken, $frontendBaseUrl);
    $subject = '[Quản lý mượn trả thiết bị] Kích hoạt tài khoản';
    $textLines = [
        'Xin chào ' . $name . ',',
        'Bạn vừa đăng ký tài khoản bằng email này. Bấm vào liên kết sau để kích hoạt (hiệu lực 24 giờ; quá hạn tài khoản sẽ bị xóa):',
        $activationUrl,
        'Nếu bạn không đăng ký, hãy bỏ qua email này.',
    ];
    $safeName = mail_escape_html($name);
    $safeUrl = mail_escape_html($activationUrl);
    $htmlBody = '<!doctype html><html lang="vi"><meta charset="UTF-8"><body style="font-family:sans-serif;line-height:1.6;color:#1f2937;">'
        . '<p>Xin chào <strong>' . $safeName . '</strong>,</p>'
        . '<p>Bạn vừa đăng ký tài khoản bằng email này. Bấm vào liên kết sau để kích hoạt (hiệu lực 24 giờ; quá hạn tài khoản sẽ bị xóa):</p>'
        . '<p><a href="' . $safeUrl . '">' . $safeUrl . '</a></p>'
        . '<p>Nếu bạn không đăng ký, hãy bỏ qua email này.</p>'
        . '</body></html>';

    return [
        'to' => $recipient,
        'subject' => $subject,
        'text' => implode("\n", $textLines),
        'html' => $htmlBody,
    ];
}

/*
 * Map an internal mail error code to a safe Vietnamese public error message.
 */
function mail_public_error_message(string $errorCode): string {
    return match ($errorCode) {
        'invalid_input' => 'Thông tin gửi email không hợp lệ.',
        'config_error' => 'Cấu hình gửi email chưa hợp lệ.',
        'auth_failed' => 'Xác thực máy chủ gửi email thất bại.',
        'timeout' => 'Kết nối máy chủ gửi email quá thời gian chờ.',
        default => 'Không gửi được email, vui lòng thử lại sau.',
    };
}

/*
 * Record a sanitized mail failure entry in PHP error_log without logging secrets, tokens, or emails.
 */
function mail_log_safe_failure(string $errorCode, string $operation): void {
    error_log(sprintf('[no1-mail] operation=%s error_code=%s', $operation, $errorCode));
}

/*
 * Deliver a validated message using the default SMTP transport or an injected test double.
 * Never retry automatically and never return credentials or sensitive message contents.
 */
function mail_send(
    array $message,
    ?array $configOverride = null,
    ?callable $transport = null,
    string $operation = 'generic'
): array {
    try {
        $config = mail_validate_config($configOverride ?? mail_load_config());
        $recipient = mail_validate_email_address((string) ($message['to'] ?? ''), 'to', true);
        $subject = trim((string) ($message['subject'] ?? ''));
        $textBody = (string) ($message['text'] ?? '');
        $htmlBody = (string) ($message['html'] ?? '');
        mail_assert_no_header_injection($subject, 'subject');

        if ($subject === '' || ($textBody === '' && $htmlBody === '')) {
            throw new MailDeliveryException('invalid_input', 'Email subject and body are required.');
        }

        if ($htmlBody === '') {
            $htmlBody = '<p>' . nl2br(mail_escape_html($textBody)) . '</p>';
        }

        if ($textBody === '') {
            $textBody = strip_tags($htmlBody);
        }

        $mime = mail_build_mime_payload($config, $recipient, $subject, $textBody, $htmlBody);
        $envelope = [
            'to' => $recipient,
            'subject' => $subject,
            'text' => $textBody,
            'html' => $htmlBody,
            'mime' => $mime,
        ];

        if ($transport !== null) {
            $transport($config, $envelope);
        } else {
            $smtp = new SmtpMailTransport();
            $smtp->send($config, $envelope);
        }

        return [
            'ok' => true,
            'error_code' => null,
            'delivery_outcome' => 'accepted',
            'message' => 'Đã gửi email thành công.',
        ];
    } catch (MailDeliveryException $exception) {
        mail_log_safe_failure($exception->errorCode, $operation);

        return [
            'ok' => false,
            'error_code' => $exception->errorCode,
            'delivery_outcome' => $exception->deliveryOutcome,
            'message' => mail_public_error_message($exception->errorCode),
        ];
    } catch (Throwable) {
        mail_log_safe_failure('transport_error', $operation);

        return [
            'ok' => false,
            'error_code' => 'transport_error',
            'delivery_outcome' => 'unknown',
            'message' => mail_public_error_message('transport_error'),
        ];
    }
}

/*
 * Send the reset-password email for T4-A02 (No12) using the shared mail contract.
 */
function mail_send_reset_password(
    string $toEmail,
    string $userName,
    string $newPassword,
    ?array $configOverride = null,
    ?callable $transport = null
): array {
    try {
        $message = mail_build_reset_password_message($toEmail, $userName, $newPassword);
    } catch (MailDeliveryException $exception) {
        mail_log_safe_failure($exception->errorCode, 'reset_password');

        return [
            'ok' => false,
            'error_code' => $exception->errorCode,
            'delivery_outcome' => $exception->deliveryOutcome,
            'message' => mail_public_error_message($exception->errorCode),
        ];
    }

    return mail_send($message, $configOverride, $transport, 'reset_password');
}

/*
 * Send the account-activation email for T4-A03 (No13/No14) using the shared mail contract.
 */
function mail_send_activation_email(
    string $toEmail,
    string $userName,
    string $activationToken,
    ?array $configOverride = null,
    ?callable $transport = null
): array {
    try {
        $rawConfig = $configOverride ?? mail_load_config();
        $validatedConfig = mail_validate_config($rawConfig);
        $message = mail_build_activation_message(
            $toEmail,
            $userName,
            $activationToken,
            $validatedConfig['frontend_base_url']
        );
    } catch (MailDeliveryException $exception) {
        mail_log_safe_failure($exception->errorCode, 'activation');

        return [
            'ok' => false,
            'error_code' => $exception->errorCode,
            'delivery_outcome' => $exception->deliveryOutcome,
            'message' => mail_public_error_message($exception->errorCode),
        ];
    }

    return mail_send($message, $validatedConfig, $transport, 'activation');
}