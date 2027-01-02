<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Tập lệnh kiểm thử này chỉ được phép chạy từ dòng lệnh.';
    exit(1);
}

$a03ApiRoot = realpath((string) getenv('NO1_TEST_API_ROOT'));
$a03Repository = realpath(dirname(__DIR__));
if ($a03ApiRoot === false || $a03Repository === false
    || strcasecmp($a03ApiRoot, $a03Repository) === 0
    || str_starts_with(strtolower($a03ApiRoot), strtolower($a03Repository . DIRECTORY_SEPARATOR))) {
    throw new RuntimeException('A03 requires an isolated API copy outside the repository before loading upload helpers.');
}
define('A03_TEST_API_ROOT', $a03ApiRoot);
require_once A03_TEST_API_ROOT . '/app/common/api.php';
require_once A03_TEST_API_ROOT . '/app/common/auth.php';
require_once A03_TEST_API_ROOT . '/app/common/upload.php';
require_once A03_TEST_API_ROOT . '/app/model/registration.php';
require_once A03_TEST_API_ROOT . '/app/controller/register.php';
require_once A03_TEST_API_ROOT . '/app/controller/activate.php';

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
            assert_a03(
                array_key_exists($expectedField, $exception->errors),
                $label . ' (có lỗi tại trường ' . $expectedField . ')',
                $results
            );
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
    $dsn = getenv('NO1_TEST_DSN');
    if (!is_string($dsn) || $dsn === '' || !getenv('NO1_TEST_EXPECT_DATABASE') || !getenv('NO1_TEST_API_ROOT')) {
        throw new RuntimeException('Explicit NO1_TEST_DSN, NO1_TEST_EXPECT_DATABASE and isolated NO1_TEST_API_ROOT are required; never default to a working database.');
    }
    $user = getenv('NO1_TEST_USER') ?: 'root';
    $pass = getenv('NO1_TEST_PASS');
    $pass = $pass === false ? '' : $pass;

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    if ((string) $pdo->query('SELECT DATABASE()')->fetchColumn() !== getenv('NO1_TEST_EXPECT_DATABASE')) {
        throw new RuntimeException('The test database does not match NO1_TEST_EXPECT_DATABASE.');
    }
    return auth_prepare_db($pdo);
}

/*
 * Create a tiny valid 1x1 PNG temporary file for upload validation tests, optionally padded to an exact size.
 */
function create_temp_png_file(string $path, ?int $exactBytes = null): void
{
    $pngBytes = base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
        true
    );
    if (!is_string($pngBytes)) {
        throw new RuntimeException('Unable to decode sample PNG bytes.');
    }

    if ($exactBytes !== null && $exactBytes > strlen($pngBytes)) {
        // Append trailing zero bytes after IEND so PNG signature, finfo MIME, and getimagesize remain valid.
        $pngBytes .= str_repeat("\0", $exactBytes - strlen($pngBytes));
    }

    file_put_contents($path, $pngBytes);
}

/*
 * Reserve a free local TCP port on 127.0.0.1 for the ephemeral PHP built-in test server.
 */
function allocate_a03_loopback_port(): int
{
    $server = @stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
    if ($server === false) {
        throw new RuntimeException("Không thể cấp cổng loopback kiểm thử: {$errstr} ({$errno})");
    }

    $name = stream_socket_get_name($server, false);
    fclose($server);

    if (!is_string($name) || !str_contains($name, ':')) {
        throw new RuntimeException('Không xác định được cổng loopback kiểm thử.');
    }

    return (int) substr($name, strrpos($name, ':') + 1);
}

/*
 * Start a temporary PHP built-in HTTP server serving final-api with stdout/stderr routed to the null device.
 */
function start_a03_http_server(int $port, string $docRoot, array $extraArgs = []): array
{
    $command = [PHP_BINARY];
    $loadedIni = php_ini_loaded_file();
    if (is_string($loadedIni) && $loadedIni !== '' && is_file($loadedIni)) {
        $command[] = '-c';
        $command[] = $loadedIni;
    }
    foreach ($extraArgs as $arg) {
        $command[] = $arg;
    }
    $command[] = '-S';
    $command[] = '127.0.0.1:' . $port;
    $command[] = '-t';
    $command[] = $docRoot;

    $nullDevice = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['file', $nullDevice, 'w'],
        2 => ['file', $nullDevice, 'w'],
    ];

    $process = proc_open($command, $descriptors, $pipes, $docRoot);
    if (!is_resource($process)) {
        throw new RuntimeException('Không khởi động được máy chủ PHP HTTP kiểm thử cục bộ.');
    }

    if (isset($pipes[0]) && is_resource($pipes[0])) {
        fclose($pipes[0]);
        $pipes = [];
    }

    $deadline = microtime(true) + 5.0;
    while (microtime(true) < $deadline) {
        $probe = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
        if (is_resource($probe)) {
            fclose($probe);
            return ['process' => $process, 'pipes' => $pipes];
        }
        usleep(50000);
    }

    stop_a03_http_server(['process' => $process, 'pipes' => $pipes]);
    throw new RuntimeException('Máy chủ PHP HTTP kiểm thử không phản hồi trên cổng ' . $port . '.');
}

/*
 * Terminate the temporary PHP built-in HTTP server cleanly.
 */
function stop_a03_http_server(?array $handle): void
{
    if ($handle === null) {
        return;
    }

    if (isset($handle['process']) && is_resource($handle['process'])) {
        @proc_terminate($handle['process']);
    }

    foreach ($handle['pipes'] ?? [] as $pipe) {
        if (is_resource($pipe)) {
            @fclose($pipe);
        }
    }

    if (isset($handle['process']) && is_resource($handle['process'])) {
        @proc_close($handle['process']);
    }
}

/*
 * Build a multipart/form-data payload string and its Content-Type header for raw HTTP testing.
 */
function build_multipart_payload(array $fields, ?array $filePart = null): array
{
    $boundary = '----No1A03Boundary' . bin2hex(random_bytes(8));
    $body = '';

    foreach ($fields as $name => $value) {
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Disposition: form-data; name=\"{$name}\"\r\n\r\n";
        $body .= $value . "\r\n";
    }

    if ($filePart !== null) {
        $fieldName = $filePart['field'];
        $fileName = $filePart['filename'];
        $mimeType = $filePart['mime'];
        $content = $filePart['content'];
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Disposition: form-data; name=\"{$fieldName}\"; filename=\"{$fileName}\"\r\n";
        $body .= "Content-Type: {$mimeType}\r\n\r\n";
        $body .= $content . "\r\n";
    }

    $body .= "--{$boundary}--\r\n";

    return [
        'content_type' => "multipart/form-data; boundary={$boundary}",
        'body' => $body,
    ];
}

/*
 * Send one raw HTTP/1.1 request to the local test server and parse status, cookies, and JSON envelope.
 */
function send_a03_http_request(
    int $port,
    string $method,
    string $path,
    ?string $rawBody = null,
    ?string $contentType = null,
    array &$cookieJar = [],
    ?string $csrfToken = null
): array {
    $socket = @stream_socket_client('tcp://127.0.0.1:' . $port, $errno, $errstr, 5.0);
    if (!is_resource($socket)) {
        throw new RuntimeException("Không kết nối được máy chủ HTTP kiểm thử: {$errstr} ({$errno})");
    }

    stream_set_timeout($socket, 10);
    $payload = $rawBody ?? '';

    $headers = [
        "{$method} {$path} HTTP/1.1",
        "Host: 127.0.0.1:{$port}",
        'Accept: application/json',
        'Connection: close',
    ];

    if ($cookieJar !== []) {
        $pairs = [];
        foreach ($cookieJar as $name => $value) {
            $pairs[] = $name . '=' . $value;
        }
        $headers[] = 'Cookie: ' . implode('; ', $pairs);
    }

    if ($csrfToken !== null && $csrfToken !== '') {
        $headers[] = 'X-CSRF-Token: ' . $csrfToken;
    }

    if ($contentType !== null) {
        $headers[] = 'Content-Type: ' . $contentType;
    }

    if ($rawBody !== null) {
        $headers[] = 'Content-Length: ' . strlen($payload);
    }

    $wireRequest = implode("\r\n", $headers) . "\r\n\r\n" . $payload;
    $totalLength = strlen($wireRequest);
    $written = 0;
    while ($written < $totalLength) {
        $chunk = fwrite($socket, substr($wireRequest, $written, 65536));
        if ($chunk === false || $chunk === 0) {
            break;
        }
        $written += $chunk;
    }

    $rawResponse = '';
    while (!feof($socket)) {
        $chunk = fread($socket, 8192);
        if ($chunk === false || $chunk === '') {
            break;
        }
        $rawResponse .= $chunk;
    }
    fclose($socket);

    $parts = explode("\r\n\r\n", $rawResponse, 2);
    $rawHeaders = $parts[0] ?? '';
    $bodyPart = $parts[1] ?? '';

    $headerLines = explode("\r\n", $rawHeaders);
    $statusLine = $headerLines[0] ?? '';
    $statusCode = 0;
    if (preg_match('/^HTTP\/\d+\.\d+\s+(\d{3})\b/', $statusLine, $match) === 1) {
        $statusCode = (int) $match[1];
    }

    $isChunked = false;
    foreach (array_slice($headerLines, 1) as $line) {
        if (stripos($line, 'Set-Cookie:') === 0) {
            $cookieSpec = trim(substr($line, strlen('Set-Cookie:')));
            $cookiePair = explode(';', $cookieSpec, 2)[0];
            if (str_contains($cookiePair, '=')) {
                [$cookieName, $cookieValue] = explode('=', $cookiePair, 2);
                $cookieJar[trim($cookieName)] = trim($cookieValue);
            }
        } elseif (stripos($line, 'Transfer-Encoding:') === 0 && stripos($line, 'chunked') !== false) {
            $isChunked = true;
        }
    }

    if ($isChunked) {
        $decodedBody = '';
        $cursor = $bodyPart;
        while ($cursor !== '') {
            $crlfPos = strpos($cursor, "\r\n");
            if ($crlfPos === false) {
                break;
            }
            $chunkSize = hexdec(trim(substr($cursor, 0, $crlfPos)));
            if ($chunkSize === 0) {
                break;
            }
            $decodedBody .= substr($cursor, $crlfPos + 2, $chunkSize);
            $cursor = substr($cursor, $crlfPos + 2 + $chunkSize + 2);
        }
        $bodyPart = $decodedBody;
    }

    $decodedJson = json_decode($bodyPart, true);

    return [
        'status' => $statusCode,
        'body' => $bodyPart,
        'json' => is_array($decodedJson) ? $decodedJson : null,
    ];
}

/*
 * Assert that a real HTTP response matches the shared JSON envelope contract.
 */
function assert_a03_http_envelope(
    array $response,
    int $expectedStatus,
    bool $expectedSuccess,
    string $label,
    array &$results
): array {
    $json = $response['json'];
    $actualStatus = (int) ($response['status'] ?? 0);
    assert_a03(
        $actualStatus === $expectedStatus
        && is_array($json)
        && ($json['success'] ?? null) === $expectedSuccess
        && ($json['code'] ?? null) === $expectedStatus
        && is_string($json['message'] ?? null)
        && array_key_exists('data', $json)
        && array_key_exists('errors', $json),
        $label . " (HTTP {$expectedStatus}, thực tế {$actualStatus}, JSON envelope chuẩn)",
        $results
    );

    return $json;
}

/*
 * Execute real HTTP integration tests for register.php and activate.php against an ephemeral loopback PHP server.
 */
function run_a03_http_integration_checks(
    PDO $pdo,
    string $suffix,
    array &$trackedEmails,
    array &$results
): void {
    $dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    $expectedDatabase = getenv('NO1_TEST_EXPECT_DATABASE');
    if (!is_string($expectedDatabase) || $expectedDatabase === '' || $dbName !== $expectedDatabase) {
        throw new RuntimeException('HTTP tests require NO1_TEST_EXPECT_DATABASE matching the explicitly provisioned disposable database; no silent skip.');
    }

    $port = allocate_a03_loopback_port();
    $docRoot = getenv('NO1_TEST_API_ROOT');
    if (!is_string($docRoot) || realpath($docRoot) === false || realpath($docRoot) === realpath(dirname(__DIR__) . '/final-api')) {
        throw new RuntimeException('HTTP tests require NO1_TEST_API_ROOT pointing to an isolated API copy configured for the disposable database.');
    }
    $serverHandle = start_a03_http_server($port, $docRoot);

    try {
        // 1. Obtain guest session & CSRF token.
        $guestCookies = [];
        $sessionResp = send_a03_http_request($port, 'GET', '/app/controller/session.php', null, null, $guestCookies);
        $sessionJson = assert_a03_http_envelope($sessionResp, 200, true, 'HTTP GET session.php cấp phiên khách và CSRF cho T4-A03', $results);
        $csrf = (string) ($sessionJson['data']['csrf_token'] ?? '');
        assert_a03($csrf !== '' && isset($guestCookies['PHPSESSID']), 'HTTP phiên khách có đủ PHPSESSID và csrf_token', $results);

        // 2. register.php: wrong method (405), missing/invalid CSRF (403), non-multipart Content-Type (415), extra field (422), oversized (413), valid validate (200).
        $regGet = send_a03_http_request($port, 'GET', '/app/controller/register.php', null, null, $guestCookies);
        assert_a03_http_envelope($regGet, 405, false, 'HTTP GET register.php bị chặn sai phương thức 405', $results);

        $validFields = [
            'step' => 'validate',
            'email' => "a03.http.{$suffix}@example.com",
            'password' => ' HttpPass1 ',
            'password_confirmation' => ' HttpPass1 ',
            'name' => 'Giáo viên HTTP',
            'introduction' => "Dòng 1\r\nDòng 2",
        ];
        $multipartValid = build_multipart_payload($validFields);

        $regNoCsrf = send_a03_http_request($port, 'POST', '/app/controller/register.php', $multipartValid['body'], $multipartValid['content_type'], $guestCookies);
        assert_a03_http_envelope($regNoCsrf, 403, false, 'HTTP POST register.php thiếu CSRF bị chặn 403', $results);

        $regWrongCsrf = send_a03_http_request($port, 'POST', '/app/controller/register.php', $multipartValid['body'], $multipartValid['content_type'], $guestCookies, str_repeat('f', 64));
        assert_a03_http_envelope($regWrongCsrf, 403, false, 'HTTP POST register.php sai CSRF bị chặn 403', $results);

        $regWrongCt = send_a03_http_request(
            $port,
            'POST',
            '/app/controller/register.php',
            json_encode($validFields, JSON_UNESCAPED_UNICODE),
            'application/json',
            $guestCookies,
            $csrf
        );
        assert_a03_http_envelope($regWrongCt, 415, false, 'HTTP POST register.php Content-Type JSON (không phải multipart) trả 415', $results);

        $multipartExtra = build_multipart_payload($validFields + ['role' => 'admin']);
        $regExtra = send_a03_http_request($port, 'POST', '/app/controller/register.php', $multipartExtra['body'], $multipartExtra['content_type'], $guestCookies, $csrf);
        $regExtraJson = assert_a03_http_envelope($regExtra, 422, false, 'HTTP POST register.php gửi trường ngoài hợp đồng trả 422', $results);
        assert_a03(isset($regExtraJson['errors']['role']), 'HTTP POST register.php báo lỗi đúng trường thừa role', $results);

        // Real HTTP 413 check:
        // (a) PHP 8.6 built-in server intercepts bodies > post_max_size before controller with HTTP 413 (documented SAPI limit in t2-b03-classroom-create.md).
        // (b) Execute register.php directly via php-cgi (same PHP 8.6 binary directory) to verify the controller's real JSON 413 envelope!
        $port413 = allocate_a03_loopback_port();
        $server413 = start_a03_http_server($port413, $docRoot, ['-d', 'display_errors=0', '-d', 'post_max_size=8K']);
        try {
            $cookies413 = [];
            $sess413 = send_a03_http_request($port413, 'GET', '/app/controller/session.php', null, null, $cookies413);
            $csrf413 = (string) ($sess413['json']['data']['csrf_token'] ?? '');
            $oversizedMultipart = build_multipart_payload(['step' => 'validate', 'padding' => str_repeat('x', 10240)]);
            $regOversized = send_a03_http_request($port413, 'POST', '/app/controller/register.php', $oversizedMultipart['body'], $oversizedMultipart['content_type'], $cookies413, $csrf413);
            assert_a03(
                $regOversized['status'] === 413,
                'HTTP POST register.php vượt post_max_size trên PHP built-in trả đúng mã 413',
                $results
            );

            // Verify controller-level JSON 413 envelope through php-cgi SAPI (same session & CSRF token).
            $cgiBinary = dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . (PHP_OS_FAMILY === 'Windows' ? 'php-cgi.exe' : 'php-cgi');
            if (is_file($cgiBinary)) {
                $cgiCmd = [$cgiBinary];
                $loadedIni = php_ini_loaded_file();
                if (is_string($loadedIni) && $loadedIni !== '' && is_file($loadedIni)) {
                    $cgiCmd[] = '-c';
                    $cgiCmd[] = $loadedIni;
                }
                $cgiCmd[] = '-d';
                $cgiCmd[] = 'display_errors=0';
                $cgiCmd[] = '-d';
                $cgiCmd[] = 'post_max_size=8K';

                $registerScript = $docRoot . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'controller' . DIRECTORY_SEPARATOR . 'register.php';
                $cookieHeader = 'PHPSESSID=' . ($cookies413['PHPSESSID'] ?? '');
                $baseEnv = getenv();
                $cgiEnv = array_merge(is_array($baseEnv) ? $baseEnv : [], [
                    'REDIRECT_STATUS' => '200',
                    'GATEWAY_INTERFACE' => 'CGI/1.1',
                    'REQUEST_METHOD' => 'POST',
                    'SCRIPT_FILENAME' => $registerScript,
                    'SCRIPT_NAME' => '/app/controller/register.php',
                    'QUERY_STRING' => '',
                    'CONTENT_TYPE' => $oversizedMultipart['content_type'],
                    'CONTENT_LENGTH' => (string) strlen($oversizedMultipart['body']),
                    'HTTP_ACCEPT' => 'application/json',
                    'HTTP_COOKIE' => $cookieHeader,
                    'HTTP_X_CSRF_TOKEN' => $csrf413,
                ]);
                $cgiProc = proc_open($cgiCmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $cgiPipes, $docRoot, $cgiEnv);
                if (is_resource($cgiProc)) {
                    fwrite($cgiPipes[0], $oversizedMultipart['body']);
                    fclose($cgiPipes[0]);
                    $cgiOut = (string) stream_get_contents($cgiPipes[1]);
                    fclose($cgiPipes[1]);
                    fclose($cgiPipes[2]);
                    proc_close($cgiProc);

                    $cgiParts = explode("\r\n\r\n", $cgiOut, 2);
                    $cgiHeaders = $cgiParts[0] ?? '';
                    $cgiBody = $cgiParts[1] ?? '';
                    $cgiStatus = 0;
                    if (preg_match('/^Status:\s+(\d{3})\b/mi', $cgiHeaders, $m) === 1) {
                        $cgiStatus = (int) $m[1];
                    }
                    $cgiJson = json_decode($cgiBody, true);
                    assert_a03_http_envelope(
                        ['status' => $cgiStatus, 'body' => $cgiBody, 'json' => is_array($cgiJson) ? $cgiJson : null],
                        413,
                        false,
                        'PHP-CGI POST register.php vượt post_max_size trả đúng JSON envelope HTTP 413',
                        $results
                    );
                }
            }
        } finally {
            stop_a03_http_server($server413);
        }

        $regOk = send_a03_http_request($port, 'POST', '/app/controller/register.php', $multipartValid['body'], $multipartValid['content_type'], $guestCookies, $csrf);
        $regOkJson = assert_a03_http_envelope($regOk, 200, true, 'HTTP POST register.php step=validate hợp lệ với CSRF trả 200', $results);
        assert_a03(
            ($regOkJson['data']['valid'] ?? false) === true
            && !str_contains($regOk['body'], 'HttpPass1'),
            'HTTP POST register.php step=validate không trả mật khẩu hoặc bí mật trong response',
            $results
        );

        // 3. activate.php: wrong method (405), missing token (400), extra params (422), valid token (200), replay (400), expired token (410).
        $actPost = send_a03_http_request($port, 'POST', '/app/controller/activate.php', '{}', 'application/json', $guestCookies, $csrf);
        assert_a03_http_envelope($actPost, 405, false, 'HTTP POST activate.php bị chặn sai phương thức 405', $results);

        $actMissing = send_a03_http_request($port, 'GET', '/app/controller/activate.php', null, null, $guestCookies);
        assert_a03_http_envelope($actMissing, 400, false, 'HTTP GET activate.php thiếu token trả 400', $results);

        $httpActiveEmail = "a03.http.act.{$suffix}@example.com";
        $httpExpiredEmail = "a03.http.exp.{$suffix}@example.com";
        $trackedEmails[] = $httpActiveEmail;
        $trackedEmails[] = $httpExpiredEmail;

        $httpValidToken = bin2hex(random_bytes(32));
        $httpExpiredToken = bin2hex(random_bytes(32));
        $insertPending = $pdo->prepare(
            'INSERT INTO users (email, password, name, avatar, introduction, status, activation_token, token_expired) '
            . 'VALUES (:email, :password, :name, \'\', \'\', 0, :token, :expired)'
        );
        $insertPending->execute([
            'email' => $httpActiveEmail,
            'password' => password_hash('HttpAct123', PASSWORD_DEFAULT),
            'name' => 'HTTP Kích Hoạt',
            'token' => $httpValidToken,
            'expired' => date('Y-m-d H:i:s', time() + 3600),
        ]);
        $insertPending->execute([
            'email' => $httpExpiredEmail,
            'password' => password_hash('HttpExp123', PASSWORD_DEFAULT),
            'name' => 'HTTP Hết Hạn',
            'token' => $httpExpiredToken,
            'expired' => date('Y-m-d H:i:s', time() - 3600),
        ]);

        $actExtra = send_a03_http_request($port, 'GET', '/app/controller/activate.php?token=' . $httpValidToken . '&extra=1', null, null, $guestCookies);
        assert_a03_http_envelope($actExtra, 422, false, 'HTTP GET activate.php có tham số thừa trả 422', $results);

        $actOk = send_a03_http_request($port, 'GET', '/app/controller/activate.php?token=' . $httpValidToken, null, null, $guestCookies);
        $actOkJson = assert_a03_http_envelope($actOk, 200, true, 'HTTP GET activate.php token hợp lệ trả 200', $results);
        assert_a03(
            ($actOkJson['data']['activated'] ?? false) === true
            && !str_contains($actOk['body'], $httpValidToken)
            && !str_contains($actOk['body'], 'HttpAct123'),
            'HTTP GET activate.php không lộ token hay mật khẩu trong phản hồi',
            $results
        );

        $actReplay = send_a03_http_request($port, 'GET', '/app/controller/activate.php?token=' . $httpValidToken, null, null, $guestCookies);
        assert_a03_http_envelope($actReplay, 400, false, 'HTTP GET activate.php dùng lại token đã kích hoạt trả 400', $results);

        $actExpired = send_a03_http_request($port, 'GET', '/app/controller/activate.php?token=' . $httpExpiredToken, null, null, $guestCookies);
        assert_a03_http_envelope($actExpired, 410, false, 'HTTP GET activate.php token hết hạn trả 410', $results);
    } finally {
        stop_a03_http_server($serverHandle);
    }
}

/*
 * Execute end-to-end automated backend checks for T4-A03 (No13 register + No14 activate).
 */
function run_a03_checks(): void
{
    $results = [];
    $pdo = connect_a03_test_db();
    $pdo2 = connect_a03_test_db();
    $pdo->exec('SET SESSION innodb_lock_wait_timeout = 1');
    $pdo2->exec('SET SESSION innodb_lock_wait_timeout = 1');

    $usersCountBefore = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

    $model = new RegistrationModel($pdo);
    $model2 = new RegistrationModel($pdo2);
    $registerController = new RegisterController($model);
    $registerController2 = new RegisterController($model2);
    $activateController = new ActivateController($model);
    $activateController2 = new ActivateController($model2);

    $suffix = bin2hex(random_bytes(4));
    $avatarDir = A03_TEST_API_ROOT . DIRECTORY_SEPARATOR . 'web' . DIRECTORY_SEPARATOR . 'avatar';
    if (!is_dir($avatarDir)) {
        mkdir($avatarDir, 0775, true);
    }

    $trackedEmails = [];
    $trackedFiles = [];

    try {
        // 1. Boundary & field validation matrix: empty, email 100/101, password 7/8/32/33 + spaces, name 1/50/51, intro 1000/1001, Unicode, avatar 2 MiB & MIME mismatch.
        assert_a03_api_error(static fn () => register_validate_allowed_fields(['step' => 'validate', 'id' => '1'], []), 422, 'Từ chối trường thừa id trong register.php', $results, 'id');
        assert_a03_api_error(static fn () => register_validate_allowed_fields(['step' => 'validate'], ['extra_file' => []]), 422, 'Từ chối trường tệp ngoài hợp đồng trong register.php', $results, 'extra_file');
        assert_a03_api_error(static fn () => register_parse_step(['step' => 'invalid']), 422, 'Từ chối step không hợp lệ', $results, 'step');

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

        // Email exact 100 chars (RFC-valid: 50-char local + 50-char @domain) vs 101 chars (422).
        $domainPart = '@' . str_repeat('b', 27) . ".t{$suffix}.example.com";
        $email100 = str_repeat('a', 100 - strlen($domainPart)) . $domainPart;
        $email101 = str_repeat('a', 101 - strlen($domainPart)) . $domainPart;
        assert_a03(strlen($email100) === 100 && strlen($email101) === 101, 'Dựng mẫu email đúng biên 100 và 101 ký tự', $results);

        $email100Resp = $registerController->validateOnly([
            'email' => "\u{00A0}" . $email100 . "\u{3000}",
            'password' => 'Pass1234',
            'password_confirmation' => 'Pass1234',
            'name' => 'A',
            'introduction' => '',
        ]);
        assert_a03($email100Resp['status'] === 200, 'Chấp nhận email đúng 100 ký tự kèm khoảng trắng Unicode và name đúng 1 ký tự', $results);

        assert_a03_api_error(
            static fn () => $registerController->validateOnly([
                'email' => $email101,
                'password' => 'Pass1234',
                'password_confirmation' => 'Pass1234',
                'name' => 'A',
                'introduction' => '',
            ]),
            422,
            'Từ chối email vượt quá 100 ký tự (101 ký tự)',
            $results,
            'email'
        );

        // Password boundaries: 7 (422), 8 (200), 32 (200), 33 (422), only letters (422), mismatch (422).
        assert_a03_api_error(
            static fn () => $registerController->validateOnly([
                'email' => "pw7.{$suffix}@example.com",
                'password' => 'Pass123',
                'password_confirmation' => 'Pass123',
                'name' => 'Biên 7',
                'introduction' => '',
            ]),
            422,
            'Từ chối mật khẩu 7 ký tự dưới biên tối thiểu',
            $results,
            'password'
        );
        assert_a03(
            $registerController->validateOnly([
                'email' => "pw8.{$suffix}@example.com",
                'password' => 'Pass1234',
                'password_confirmation' => 'Pass1234',
                'name' => str_repeat('Á', 50),
                'introduction' => str_repeat('Đ', 998) . "\r\nX",
            ])['status'] === 200,
            'Chấp nhận mật khẩu 8 ký tự, name tiếng Việt đúng 50 ký tự và introduction đúng 1000 ký tự (chuẩn hóa CRLF->LF)',
            $results
        );
        assert_a03(
            $registerController->validateOnly([
                'email' => "pw32.{$suffix}@example.com",
                'password' => str_repeat('a', 31) . '1',
                'password_confirmation' => str_repeat('a', 31) . '1',
                'name' => 'Biên 32',
                'introduction' => '',
            ])['status'] === 200,
            'Chấp nhận mật khẩu đúng biên 32 ký tự',
            $results
        );
        assert_a03_api_error(
            static fn () => $registerController->validateOnly([
                'email' => "pw33.{$suffix}@example.com",
                'password' => str_repeat('a', 32) . '1',
                'password_confirmation' => str_repeat('a', 32) . '1',
                'name' => 'Biên 33',
                'introduction' => '',
            ]),
            422,
            'Từ chối mật khẩu 33 ký tự vượt biên tối đa',
            $results,
            'password'
        );
        assert_a03_api_error(
            static fn () => $registerController->validateOnly([
                'email' => "onlyletters.{$suffix}@example.com",
                'password' => 'OnlyLetters',
                'password_confirmation' => 'Mismatch1',
                'name' => str_repeat('Á', 51),
                'introduction' => str_repeat('Đ', 1001),
            ]),
            422,
            'Từ chối mật khẩu chỉ có chữ, xác nhận không khớp, name 51 ký tự và introduction 1001 ký tự',
            $results,
            'password_confirmation'
        );

        // Avatar boundary tests: wrong extension, MIME mismatch (.png containing text), exact 2 MiB (200), 2 MiB + 1 (422).
        $fakeTxt = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "a03_bad_{$suffix}.txt";
        file_put_contents($fakeTxt, 'not an image');
        $trackedFiles[] = $fakeTxt;

        $mimeMismatchPng = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "a03_fake_{$suffix}.png";
        file_put_contents($mimeMismatchPng, 'plain text disguised as png');
        $trackedFiles[] = $mimeMismatchPng;

        $exact2MiBPng = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "a03_2mib_{$suffix}.png";
        create_temp_png_file($exact2MiBPng, 2 * 1024 * 1024);
        $trackedFiles[] = $exact2MiBPng;

        $over2MiBPng = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "a03_over2mib_{$suffix}.png";
        create_temp_png_file($over2MiBPng, 2 * 1024 * 1024 + 1);
        $trackedFiles[] = $over2MiBPng;

        assert_a03_api_error(
            static fn () => $registerController->validateOnly([
                'email' => "badavatar.{$suffix}@example.com",
                'password' => 'Pass1234',
                'password_confirmation' => 'Pass1234',
                'name' => 'Giáo viên Avatar',
                'introduction' => '',
            ], ['name' => 'bad.txt', 'tmp_name' => $fakeTxt, 'size' => filesize($fakeTxt), 'error' => UPLOAD_ERR_OK]),
            422,
            'Validate từ chối tệp avatar sai định dạng .txt',
            $results,
            'avatar'
        );
        assert_a03_api_error(
            static fn () => $registerController->validateOnly([
                'email' => "mimemismatch.{$suffix}@example.com",
                'password' => 'Pass1234',
                'password_confirmation' => 'Pass1234',
                'name' => 'Giáo viên MIME',
                'introduction' => '',
            ], ['name' => 'fake.png', 'tmp_name' => $mimeMismatchPng, 'size' => filesize($mimeMismatchPng), 'error' => UPLOAD_ERR_OK]),
            422,
            'Validate từ chối tệp avatar đuôi .png nhưng MIME thực tế là text/plain',
            $results,
            'avatar'
        );
        assert_a03(
            $registerController->validateOnly([
                'email' => "exact2mib.{$suffix}@example.com",
                'password' => 'Pass1234',
                'password_confirmation' => 'Pass1234',
                'name' => 'Giáo viên 2MB',
                'introduction' => '',
            ], ['name' => 'exact2mb.png', 'tmp_name' => $exact2MiBPng, 'size' => filesize($exact2MiBPng), 'error' => UPLOAD_ERR_OK])['status'] === 200,
            'Validate chấp nhận ảnh PNG hợp lệ đúng biên 2 MiB (2097152 bytes)',
            $results
        );
        assert_a03_api_error(
            static fn () => $registerController->validateOnly([
                'email' => "over2mib.{$suffix}@example.com",
                'password' => 'Pass1234',
                'password_confirmation' => 'Pass1234',
                'name' => 'Giáo viên Quá 2MB',
                'introduction' => '',
            ], ['name' => 'over2mb.png', 'tmp_name' => $over2MiBPng, 'size' => filesize($over2MiBPng), 'error' => UPLOAD_ERR_OK]),
            422,
            'Validate từ chối ảnh PNG vượt 2 MiB (2097153 bytes)',
            $results,
            'avatar'
        );

        // 2. step=validate is read-only and preserves untrimmed password spaces.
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
            $validateResp['status'] === 200 && ($validateResp['data']['valid'] ?? false) === true,
            'step=validate trả 200 {valid: true} cho dữ liệu hợp lệ kể cả khoảng trắng đầu/cuối mật khẩu',
            $results
        );
        assert_a03(
            (int) $pdo->query('SELECT COUNT(*) FROM users WHERE email = ' . $pdo->quote($freshEmail))->fetchColumn() === 0,
            'step=validate chỉ đọc, không ghi bản ghi vào bảng users',
            $results
        );

        // 3. Rollback tests: mail failure (502), post-mail commit failure (500 + avatar cleanup), DB insert failure after avatar saved.
        $sampleUploadTmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "a03_ok_{$suffix}.png";
        create_temp_png_file($sampleUploadTmp);
        $trackedFiles[] = $sampleUploadTmp;

        $failEmail = "a03.mailfail.{$suffix}@example.com";
        $trackedEmails[] = $failEmail;
        $failAvatarFile = bin2hex(random_bytes(16)) . '.png';
        $failAvatarPath = $avatarDir . DIRECTORY_SEPARATOR . $failAvatarFile;
        $trackedFiles[] = $failAvatarPath;

        assert_a03_api_error(
            static fn () => $registerController->create(
                ['email' => $failEmail, 'password' => 'Pass1234', 'password_confirmation' => 'Pass1234', 'name' => 'Lỗi Mail', 'introduction' => ''],
                ['name' => 'avatar.png', 'tmp_name' => $sampleUploadTmp, 'size' => filesize($sampleUploadTmp), 'error' => UPLOAD_ERR_OK],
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
        assert_a03(
            (int) $pdo->query('SELECT COUNT(*) FROM users WHERE email = ' . $pdo->quote($failEmail))->fetchColumn() === 0 && !is_file($failAvatarPath),
            'Khi gửi mail kích hoạt thất bại: rollback sạch bản ghi mới và xóa sạch tệp avatar mới',
            $results
        );

        // Post-mail commit failure: mail succeeds, DB commit throws -> HTTP 500, DB rolled back, new avatar removed, no secret/token leak.
        $commitFailEmail = "a03.commitfail.{$suffix}@example.com";
        $trackedEmails[] = $commitFailEmail;
        $commitFailAvatar = bin2hex(random_bytes(16)) . '.png';
        $commitFailAvatarPath = $avatarDir . DIRECTORY_SEPARATOR . $commitFailAvatar;
        $trackedFiles[] = $commitFailAvatarPath;
        $commitFailToken = str_repeat('c', 64);

        try {
            $registerController->create(
                ['email' => $commitFailEmail, 'password' => 'CommitPw99', 'password_confirmation' => 'CommitPw99', 'name' => 'Lỗi Commit', 'introduction' => ''],
                ['name' => 'avatar.png', 'tmp_name' => $sampleUploadTmp, 'size' => filesize($sampleUploadTmp), 'error' => UPLOAD_ERR_OK],
                static fn (): array => ['ok' => true, 'error_code' => null, 'message' => 'OK'],
                static function () use ($commitFailAvatar, $commitFailAvatarPath, $sampleUploadTmp): string {
                    copy($sampleUploadTmp, $commitFailAvatarPath);
                    return $commitFailAvatar;
                },
                null,
                static fn (): string => $commitFailToken,
                static function (): bool {
                    throw new PDOException('Simulated post-mail commit failure.');
                }
            );
            throw new RuntimeException('LỖI: Không ném ApiException khi commit sau gửi mail thất bại.');
        } catch (ApiException $exception) {
            assert_a03(
                $exception->status === 500
                && !str_contains($exception->getMessage(), 'CommitPw99')
                && !str_contains($exception->getMessage(), $commitFailToken),
                'Lỗi DB commit sau gửi mail kích hoạt trả 500 rõ ràng và không lộ mật khẩu/token',
                $results
            );
        }
        assert_a03(
            (int) $pdo->query('SELECT COUNT(*) FROM users WHERE email = ' . $pdo->quote($commitFailEmail))->fetchColumn() === 0
            && !is_file($commitFailAvatarPath),
            'Sau lỗi commit: bản ghi DB được rollback sạch và tệp avatar mới đã lưu được dọn bỏ (không để file mồ côi)',
            $results
        );

        // COMMIT reached the DB but its acknowledgement was lost: never delete
        // the avatar referenced by the committed account or claim it rolled back.
        $uncertainEmail = "a03.uncertain.{$suffix}@example.com";
        $trackedEmails[] = $uncertainEmail;
        $uncertainAvatar = bin2hex(random_bytes(16)) . '.png';
        $uncertainPath = $avatarDir . DIRECTORY_SEPARATOR . $uncertainAvatar;
        $trackedFiles[] = $uncertainPath;
        try {
            $registerController->create(
                ['email' => $uncertainEmail, 'password' => 'Uncertain1', 'password_confirmation' => 'Uncertain1', 'name' => 'Unknown Commit', 'introduction' => ''],
                ['name' => 'avatar.png', 'tmp_name' => $sampleUploadTmp, 'size' => filesize($sampleUploadTmp), 'error' => UPLOAD_ERR_OK],
                static fn (): array => ['ok' => true],
                static function () use ($uncertainAvatar, $uncertainPath, $sampleUploadTmp): string {
                    copy($sampleUploadTmp, $uncertainPath);
                    return $uncertainAvatar;
                },
                null,
                null,
                static function () use ($pdo): bool {
                    $pdo->commit();
                    throw new PDOException('Simulated lost COMMIT acknowledgement.');
                }
            );
            throw new RuntimeException('Expected uncertain COMMIT failure.');
        } catch (RegistrationCommitException $exception) {
            assert_a03(!$exception->avatarCleanupSafe && $exception->status === 500, 'Mất acknowledgement COMMIT không được coi là rollback đã xác nhận', $results);
        }
        $uncertainRow = $pdo->query('SELECT avatar FROM users WHERE email = ' . $pdo->quote($uncertainEmail))->fetch();
        assert_a03($uncertainRow !== false && $uncertainRow['avatar'] === $uncertainAvatar && is_file($uncertainPath), 'COMMIT đã lưu nhưng mất phản hồi: giữ ảnh được tài khoản tham chiếu để đối soát', $results);

        // Defense in depth: even an unexpected post-commit/model exception must
        // not unlink a file that a committed row currently references.
        $referencedFault = new class($pdo) extends RegistrationModel {
            public function createAccountWithMailer(array $data, callable $sendActivationMail, ?callable $tokenGenerator = null, ?callable $commitTransaction = null): array {
                throw new RuntimeException('Injected unexpected outcome');
            }
        };
        $removeReferenced = false;
        try {
            (new RegisterController($referencedFault))->create(
                ['email' => "a03.refguard.{$suffix}@example.com", 'password' => 'Guard1234', 'password_confirmation' => 'Guard1234', 'name' => 'Reference Guard', 'introduction' => ''],
                ['name'=>'avatar.png','tmp_name'=>$sampleUploadTmp,'size'=>filesize($sampleUploadTmp),'error'=>UPLOAD_ERR_OK],
                static fn(): array => ['ok'=>true],
                static fn(): string => $uncertainAvatar,
                static function () use (&$removeReferenced): void { $removeReferenced = true; }
            );
            throw new LogicException('Expected injected model failure');
        } catch (RuntimeException $error) {
            assert_a03(!($error instanceof LogicException) && !$removeReferenced && is_file($uncertainPath), 'Unexpected model failure cannot unlink any currently referenced avatar', $results);
        }

        // Rollback when DB INSERT fails after avatar file was already saved (simulated duplicate token/insert failure via 1062).
        $insertFailEmail = "a03.insfail.{$suffix}@example.com";
        $trackedEmails[] = $insertFailEmail;
        $insertFailAvatar = bin2hex(random_bytes(16)) . '.png';
        $insertFailAvatarPath = $avatarDir . DIRECTORY_SEPARATOR . $insertFailAvatar;
        $trackedFiles[] = $insertFailAvatarPath;

        assert_a03_api_error(
            static fn () => $registerController->create(
                ['email' => $insertFailEmail, 'password' => 'Pass1234', 'password_confirmation' => 'Pass1234', 'name' => 'Lỗi Insert', 'introduction' => ''],
                ['name' => 'avatar.png', 'tmp_name' => $sampleUploadTmp, 'size' => filesize($sampleUploadTmp), 'error' => UPLOAD_ERR_OK],
                static fn (): array => ['ok' => true, 'error_code' => null, 'message' => 'OK'],
                static function () use ($insertFailAvatar, $insertFailAvatarPath, $sampleUploadTmp, $pdo, $insertFailEmail): string {
                    copy($sampleUploadTmp, $insertFailAvatarPath);
                    // Simulate another worker committing the same email right after validateAll() and before INSERT.
                    $pdo->prepare(
                        'INSERT INTO users (email, password, name, avatar, introduction, status, activation_token) '
                        . 'VALUES (:email, :password, :name, \'\', \'\', 1, \'\')'
                    )->execute([
                        'email' => $insertFailEmail,
                        'password' => password_hash('WinnerPass1', PASSWORD_DEFAULT),
                        'name' => 'Người Thắng Đua',
                    ]);
                    return $insertFailAvatar;
                }
            ),
            422,
            'Xung đột chèn trùng email sau khi đã lưu avatar trả 422',
            $results,
            'email'
        );
        assert_a03(
            !is_file($insertFailAvatarPath),
            'Khi INSERT DB thất bại sau khi lưu avatar: tệp avatar mới được xóa sạch không để mồ côi',
            $results
        );

        // 4. Concurrency test #1: two concurrent registrations with the exact same new email on 2 separate PDO connections.
        $raceRegEmail = "a03.racereg.{$suffix}@example.com";
        $trackedEmails[] = $raceRegEmail;
        $worker2MailCalls = 0;
        $worker2RejectedCode = 0;

        $raceWinnerResp = $registerController->create(
            ['email' => $raceRegEmail, 'password' => 'Winner123', 'password_confirmation' => 'Winner123', 'name' => 'Worker 1', 'introduction' => ''],
            null,
            static function () use ($registerController2, $raceRegEmail, &$worker2MailCalls, &$worker2RejectedCode): array {
                try {
                    $registerController2->create(
                        ['email' => $raceRegEmail, 'password' => 'Loser1234', 'password_confirmation' => 'Loser1234', 'name' => 'Worker 2', 'introduction' => ''],
                        null,
                        static function () use (&$worker2MailCalls): array {
                            $worker2MailCalls += 1;
                            return ['ok' => true, 'error_code' => null, 'message' => 'OK'];
                        }
                    );
                } catch (ApiException $raceException) {
                    $worker2RejectedCode = $raceException->status;
                }
                return ['ok' => true, 'error_code' => null, 'message' => 'OK'];
            }
        );

        assert_a03(
            $raceWinnerResp['status'] === 201
            && in_array($worker2RejectedCode, [409, 422], true)
            && $worker2MailCalls === 0
            && (int) $pdo->query('SELECT COUNT(*) FROM users WHERE email = ' . $pdo->quote($raceRegEmail))->fetchColumn() === 1,
            'Concurrency 2 kết nối đăng ký đồng thời cùng email: chỉ tạo đúng 1 tài khoản, request thứ hai nhận 409/422 và không gửi mail trùng',
            $results
        );

        // No13 must store all32 valid Unicode characters, not fail/truncate at bcrypt's72 bytes.
        $unicodeEmail = "a03.unicode.{$suffix}@example.com";
        $trackedEmails[] = $unicodeEmail;
        $unicodePassword = str_repeat('漢', 31) . '1';
        $unicodeDifferentTail = str_repeat('漢', 30) . '語1';
        $unicodeResp = $registerController->create(
            ['email' => $unicodeEmail, 'password' => $unicodePassword, 'password_confirmation' => $unicodePassword,
                'name' => 'Unicode password', 'introduction' => ''],
            null,
            static fn (string $to, string $name, string $token): array => ['ok' => true, 'error_code' => null, 'message' => 'OK']
        );
        $unicodeHash = (string) $pdo->query('SELECT password FROM users WHERE email=' . $pdo->quote($unicodeEmail))->fetchColumn();
        assert_a03($unicodeResp['status'] === 201 && mb_strlen($unicodePassword, 'UTF-8') === 32
            && strlen($unicodePassword) > 72 && password_verify($unicodePassword, $unicodeHash),
            'No13 tạo tài khoản với32 Unicode (>72byte) và xác minh nguyên mật khẩu', $results);
        assert_a03(!password_verify($unicodeDifferentTail, $unicodeHash),
            'No13 không cắt mật khẩu Unicode: khác phần sau72byte phải bị từ chối', $results);

        // 5. step=create success + status=0 (<24h), status=1, status=2 (locked) duplicate rejection.
        $capturedToken = '';
        $createResp = $registerController->create(
            ['email' => $freshEmail, 'password' => $untrimmedPassword, 'password_confirmation' => $untrimmedPassword, 'name' => 'Nguyễn Văn Đăng Ký', 'introduction' => 'Bộ môn Tin học'],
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

        assert_a03_api_error(
            static fn () => $registerController->validateOnly(['email' => $freshEmail, 'password' => 'OtherPass1', 'password_confirmation' => 'OtherPass1', 'name' => 'Trùng 0', 'introduction' => '']),
            422,
            'Từ chối đăng ký trùng email status=0 chưa quá 24 giờ',
            $results,
            'email'
        );

        // Insert a locked user (status = 2) and confirm 422 rejection.
        $lockedEmail = "a03.locked.{$suffix}@example.com";
        $trackedEmails[] = $lockedEmail;
        $pdo->prepare('INSERT INTO users (email, password, name, avatar, introduction, status, activation_token) VALUES (:email, :pw, :name, \'\', \'\', 2, \'\')')
            ->execute(['email' => $lockedEmail, 'pw' => password_hash('LockedPass1', PASSWORD_DEFAULT), 'name' => 'Tài khoản bị khóa']);
        assert_a03_api_error(
            static fn () => $registerController->validateOnly(['email' => $lockedEmail, 'password' => 'OtherPass1', 'password_confirmation' => 'OtherPass1', 'name' => 'Trùng 2', 'introduction' => '']),
            422,
            'Từ chối đăng ký trùng email tài khoản bị khóa (status=2)',
            $results,
            'email'
        );

        // 6. No14 Activation: missing/malformed/unknown (400), extra params (422), concurrent activate+activate (409), 24h boundaries, one-time reuse (400).
        assert_a03_api_error(static fn () => $activateController->activate([]), 400, 'Kích hoạt thiếu token trả 400', $results, null, 'Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.');
        assert_a03_api_error(static fn () => $activateController->activate(['token' => 'not-64-hex']), 400, 'Kích hoạt token sai định dạng trả 400', $results);
        assert_a03_api_error(static fn () => $activateController->activate(['token' => str_repeat('0', 64)]), 400, 'Kích hoạt token không tồn tại trả 400', $results);
        assert_a03_api_error(static fn () => $activateController->activate(['token' => $capturedToken, 'extra' => '1']), 422, 'Kích hoạt từ chối tham số truy vấn thừa', $results, 'query');

        // Concurrent activation on 2 separate DB connections: Connection 1 holds FOR UPDATE lock, Connection 2 receives 409 without mutating state.
        $pdo->beginTransaction();
        try {
            $pdo->prepare('SELECT id FROM users WHERE activation_token = :token AND status = 0 FOR UPDATE')->execute(['token' => $capturedToken]);
            assert_a03_api_error(
                static fn () => $activateController2->activate(['token' => $capturedToken]),
                409,
                'Concurrency 2 kết nối kích hoạt đồng thời cùng token: request thứ hai bị chặn 409 và không làm sai lệch trạng thái',
                $results
            );
            $pdo->rollBack();
        } catch (Throwable $lockTestException) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $lockTestException;
        }

        $activateOk = $activateController->activate(['token' => $capturedToken]);
        assert_a03($activateOk['status'] === 200 && ($activateOk['data']['activated'] ?? false) === true, 'Kích hoạt bằng token hợp lệ trong hạn 24 giờ trả 200 {activated: true}', $results);

        $activatedRow = $pdo->query('SELECT password, status, activation_token, token_expired FROM users WHERE email = ' . $pdo->quote($freshEmail))->fetch();
        assert_a03(
            $activatedRow !== false
            && (int) $activatedRow['status'] === 1
            && $activatedRow['activation_token'] === ''
            && $activatedRow['token_expired'] === null
            && password_verify($untrimmedPassword, (string) $activatedRow['password'])
            && !password_verify(trim($untrimmedPassword), (string) $activatedRow['password']),
            'Sau kích hoạt: status=1, xóa token/hạn và mật khẩu không trim khớp chính xác password_verify()',
            $results
        );

        assert_a03_api_error(static fn () => $activateController->activate(['token' => $capturedToken]), 400, 'Dùng lại token đã kích hoạt trả 400 (token chỉ dùng 1 lần)', $results);

        assert_a03_api_error(
            static fn () => $registerController->create(
                ['email' => $freshEmail, 'password' => 'AnotherPass9', 'password_confirmation' => 'AnotherPass9', 'name' => 'Ghi đè bất hợp lệ', 'introduction' => ''],
                null,
                static fn (): array => ['ok' => true, 'error_code' => null, 'message' => 'OK']
            ),
            422,
            'Từ chối đăng ký trùng email đã kích hoạt (status=1) và không ghi đè tài khoản đang hoạt động',
            $results,
            'email'
        );

        // 24-hour boundary checks: just before expiry (NOW() + 5s -> 200), exact boundary SQL >= check, just after expiry (NOW() - 1s -> 410).
        $boundaryBeforeEmail = "a03.bnd.before.{$suffix}@example.com";
        $boundaryAfterEmail = "a03.bnd.after.{$suffix}@example.com";
        $trackedEmails[] = $boundaryBeforeEmail;
        $trackedEmails[] = $boundaryAfterEmail;
        $tokenBefore = bin2hex(random_bytes(32));
        $tokenAfter = bin2hex(random_bytes(32));

        $pdo->prepare('INSERT INTO users (email, password, name, avatar, introduction, status, activation_token, token_expired) VALUES (:e, :p, :n, \'\', \'\', 0, :t, NOW() + INTERVAL 5 SECOND)')
            ->execute(['e' => $boundaryBeforeEmail, 'p' => password_hash('BoundPass1', PASSWORD_DEFAULT), 'n' => 'Trước Hạn', 't' => $tokenBefore]);
        $pdo->prepare('INSERT INTO users (email, password, name, avatar, introduction, status, activation_token, token_expired) VALUES (:e, :p, :n, \'\', \'\', 0, :t, NOW() - INTERVAL 1 SECOND)')
            ->execute(['e' => $boundaryAfterEmail, 'p' => password_hash('BoundPass1', PASSWORD_DEFAULT), 'n' => 'Sau Hạn', 't' => $tokenAfter]);

        assert_a03($activateController->activate(['token' => $tokenBefore])['status'] === 200, 'Token ngay trước thời điểm hết hạn 24 giờ kích hoạt thành công 200', $results);
        // Freeze this disposable SQL session's clock so the real controller/model
        // exercises equality exactly, rather than merely asserting NOW() >= NOW().
        $exactTimestamp = (int) $pdo->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
        $exactEmail = "a03.bnd.exact.{$suffix}@example.com";
        $trackedEmails[] = $exactEmail;
        $exactToken = bin2hex(random_bytes(32));
        $pdo->exec('SET timestamp = ' . $exactTimestamp);
        try {
            $pdo->prepare('INSERT INTO users (email, password, name, avatar, introduction, status, activation_token, token_expired) VALUES (:e, :p, :n, \'\', \'\', 0, :t, NOW())')
                ->execute(['e' => $exactEmail, 'p' => password_hash('Boundary1', PASSWORD_DEFAULT), 'n' => 'Đúng Hạn', 't' => $exactToken]);
            assert_a03($activateController->activate(['token' => $exactToken])['status'] === 200, 'Controller/model kích hoạt token_expired đúng bằng NOW() thành công 200', $results);
        } finally {
            $pdo->exec('SET timestamp = 0');
        }
        assert_a03_api_error(static fn () => $activateController->activate(['token' => $tokenAfter]), 410, 'Token ngay sau thời điểm hết hạn (quá 1 giây) trả 410', $results);

        // 7. Expired unactivated account (> 24h): mail failure restores old row & avatar, concurrent register+activate race, protected/shared avatar & cleanup exception.
        $expiredEmail = "a03.expired.{$suffix}@example.com";
        $trackedEmails[] = $expiredEmail;
        $expiredToken = bin2hex(random_bytes(32));
        $oldExpiredAvatar = bin2hex(random_bytes(16)) . '.png';
        $oldExpiredAvatarPath = $avatarDir . DIRECTORY_SEPARATOR . $oldExpiredAvatar;
        create_temp_png_file($oldExpiredAvatarPath);
        $trackedFiles[] = $oldExpiredAvatarPath;

        $pdo->prepare(
            'INSERT INTO users (email, password, name, avatar, introduction, status, activation_token, token_expired, created) '
            . 'VALUES (:email, :password, :name, :avatar, :intro, 0, :token, NOW() - INTERVAL 2 HOUR, NOW() - INTERVAL 26 HOUR)'
        )->execute([
            'email' => $expiredEmail,
            'password' => password_hash('OldExpired1', PASSWORD_DEFAULT),
            'name' => 'Tài khoản quá hạn',
            'avatar' => $oldExpiredAvatar,
            'intro' => '',
            'token' => $expiredToken,
        ]);

        assert_a03_api_error(static fn () => $activateController->activate(['token' => $expiredToken]), 410, 'Token kích hoạt đã hết hạn trả 410 đúng đặc tả', $results, null, 'Liên kết kích hoạt đã hết hạn. Vui lòng đăng ký lại.');

        // Mail failure while replacing expired row: old row and old avatar must be restored intact.
        $newFailReplaceAvatar = bin2hex(random_bytes(16)) . '.png';
        $newFailReplacePath = $avatarDir . DIRECTORY_SEPARATOR . $newFailReplaceAvatar;
        $trackedFiles[] = $newFailReplacePath;

        assert_a03_api_error(
            static fn () => $registerController->create(
                ['email' => $expiredEmail, 'password' => 'NewPass1234', 'password_confirmation' => 'NewPass1234', 'name' => 'Thay Thế Lỗi Mail', 'introduction' => ''],
                ['name' => 'avatar.png', 'tmp_name' => $sampleUploadTmp, 'size' => filesize($sampleUploadTmp), 'error' => UPLOAD_ERR_OK],
                static fn (): array => ['ok' => false, 'error_code' => 'timeout', 'message' => 'Timeout'],
                static function () use ($newFailReplaceAvatar, $newFailReplacePath, $sampleUploadTmp): string {
                    copy($sampleUploadTmp, $newFailReplacePath);
                    return $newFailReplaceAvatar;
                }
            ),
            502,
            'Gửi mail thất bại khi thay thế tài khoản quá hạn trả 502',
            $results
        );
        $restoredOld = $pdo->query('SELECT activation_token, avatar FROM users WHERE email = ' . $pdo->quote($expiredEmail))->fetch();
        assert_a03(
            $restoredOld !== false
            && $restoredOld['activation_token'] === $expiredToken
            && $restoredOld['avatar'] === $oldExpiredAvatar
            && is_file($oldExpiredAvatarPath)
            && !is_file($newFailReplacePath),
            'Rollback khi gửi mail lỗi trong lúc thay thế tài khoản quá hạn khôi phục nguyên bản ghi cũ, giữ ảnh cũ và xóa ảnh mới',
            $results
        );

        // Concurrent register replacing expired account while another connection tries to activate old token.
        $concurrentActivateStatus = 0;
        $replacementToken = '';
        $reCreate = $registerController->create(
            ['email' => $expiredEmail, 'password' => 'NewPass1234', 'password_confirmation' => 'NewPass1234', 'name' => 'Đăng ký lại thành công', 'introduction' => 'Đã đăng ký lại'],
            null,
            static function (string $to, string $name, string $token) use (&$replacementToken, &$concurrentActivateStatus, $activateController2, $expiredToken): array {
                $replacementToken = $token;
                try {
                    $activateController2->activate(['token' => $expiredToken]);
                } catch (ApiException $raceException) {
                    $concurrentActivateStatus = $raceException->status;
                }
                return ['ok' => true, 'error_code' => null, 'message' => 'OK'];
            }
        );
        assert_a03(
            $reCreate['status'] === 201
            && in_array($concurrentActivateStatus, [400, 409, 410], true)
            && $replacementToken !== ''
            && $replacementToken !== $expiredToken
            && !is_file($oldExpiredAvatarPath),
            'Concurrency đăng ký lại tài khoản quá hạn đồng thời với kích hoạt token cũ: không kích hoạt nhầm, thay thế nguyên tử và dọn ảnh cũ',
            $results
        );

        assert_a03($activateController->activate(['token' => $replacementToken])['status'] === 200, 'Tài khoản đăng ký lại kích hoạt thành công bằng token mới', $results);

        // Protected seed avatar, shared generated avatar, and cleanup exception during expired replacement.
        $seedReplaceEmail = "a03.seedrep.{$suffix}@example.com";
        $sharedReplaceEmail = "a03.sharedrep.{$suffix}@example.com";
        $sharedHolderEmail = "a03.sharedhold.{$suffix}@example.com";
        $cleanupThrowEmail = "a03.cleanthrow.{$suffix}@example.com";
        array_push($trackedEmails, $seedReplaceEmail, $sharedReplaceEmail, $sharedHolderEmail, $cleanupThrowEmail);

        $sharedOldAvatar = bin2hex(random_bytes(16)) . '.png';
        $sharedOldPath = $avatarDir . DIRECTORY_SEPARATOR . $sharedOldAvatar;
        create_temp_png_file($sharedOldPath);
        $trackedFiles[] = $sharedOldPath;

        $throwOldAvatar = bin2hex(random_bytes(16)) . '.png';
        $throwOldPath = $avatarDir . DIRECTORY_SEPARATOR . $throwOldAvatar;
        create_temp_png_file($throwOldPath);
        $trackedFiles[] = $throwOldPath;

        $insertExpStmt = $pdo->prepare(
            'INSERT INTO users (email, password, name, avatar, introduction, status, activation_token, token_expired, created) '
            . 'VALUES (:email, :password, :name, :avatar, \'\', :status, :token, NOW() - INTERVAL 2 HOUR, NOW() - INTERVAL 26 HOUR)'
        );
        $insertExpStmt->execute(['email' => $seedReplaceEmail, 'password' => password_hash('SeedExp12', PASSWORD_DEFAULT), 'name' => 'Seed Exp', 'avatar' => 'seed-user-02.png', 'status' => 0, 'token' => bin2hex(random_bytes(32))]);
        $insertExpStmt->execute(['email' => $sharedReplaceEmail, 'password' => password_hash('SharedExp1', PASSWORD_DEFAULT), 'name' => 'Shared Exp', 'avatar' => $sharedOldAvatar, 'status' => 0, 'token' => bin2hex(random_bytes(32))]);
        $insertExpStmt->execute(['email' => $sharedHolderEmail, 'password' => password_hash('Holder123', PASSWORD_DEFAULT), 'name' => 'Shared Holder', 'avatar' => $sharedOldAvatar, 'status' => 1, 'token' => '']);
        $insertExpStmt->execute(['email' => $cleanupThrowEmail, 'password' => password_hash('ThrowExp1', PASSWORD_DEFAULT), 'name' => 'Throw Exp', 'avatar' => $throwOldAvatar, 'status' => 0, 'token' => bin2hex(random_bytes(32))]);

        $seedPath = $avatarDir . DIRECTORY_SEPARATOR . 'seed-user-02.png';
        $seedExistedBefore = is_file($seedPath);
        $registerController->create(
            ['email' => $seedReplaceEmail, 'password' => 'NewSeed123', 'password_confirmation' => 'NewSeed123', 'name' => 'Seed Replaced', 'introduction' => ''],
            null,
            static fn (): array => ['ok' => true, 'error_code' => null, 'message' => 'OK']
        );
        assert_a03(!$seedExistedBefore || is_file($seedPath), 'Thay thế tài khoản quá hạn dùng ảnh seed không xóa ảnh seed', $results);

        $registerController->create(
            ['email' => $sharedReplaceEmail, 'password' => 'NewShared1', 'password_confirmation' => 'NewShared1', 'name' => 'Shared Replaced', 'introduction' => ''],
            null,
            static fn (): array => ['ok' => true, 'error_code' => null, 'message' => 'OK']
        );
        assert_a03(is_file($sharedOldPath), 'Thay thế tài khoản quá hạn có ảnh đang được bản ghi khác tham chiếu không xóa nhầm ảnh', $results);

        $cleanupThrowResp = $registerController->create(
            ['email' => $cleanupThrowEmail, 'password' => 'NewThrow1', 'password_confirmation' => 'NewThrow1', 'name' => 'Cleanup Throw', 'introduction' => ''],
            null,
            static fn (): array => ['ok' => true, 'error_code' => null, 'message' => 'OK'],
            null,
            static function (): void {
                throw new RuntimeException('Simulated post-commit old avatar cleanup failure.');
            }
        );
        assert_a03($cleanupThrowResp['status'] === 201, 'Ngoại lệ khi dọn ảnh cũ sau commit được ghi log an toàn và không làm hỏng đăng ký đã commit', $results);

        // 8. Real HTTP integration tests over loopback PHP built-in server.
        run_a03_http_integration_checks($pdo, $suffix, $trackedEmails, $results);
    } finally {
        if ($pdo2->inTransaction()) {
            $pdo2->rollBack();
        }
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if ($trackedEmails !== []) {
            $placeholders = implode(', ', array_fill(0, count($trackedEmails), '?'));
            $pdo->prepare('DELETE FROM users WHERE email IN (' . $placeholders . ')')->execute($trackedEmails);
        }

        foreach ($trackedFiles as $filePath) {
            if (is_file($filePath)) {
                @unlink($filePath);
            }
        }
    }

    $usersCountAfter = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    assert_a03(
        $usersCountAfter === $usersCountBefore,
        'Dữ liệu thử nghiệm trong bảng users và các tệp tạm được dọn sạch hoàn toàn về trạng thái ban đầu',
        $results
    );

    foreach ($results as $line) {
        echo $line . PHP_EOL;
    }
    echo 'Hoàn tất xác minh ' . count($results) . ' kiểm tra tự động cho T4-A03 (Đăng ký, Kích hoạt, Concurrency & HTTP thực tế).' . PHP_EOL;
}

run_a03_checks();
