<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Tập lệnh kiểm thử này chỉ được phép chạy từ dòng lệnh.';
    exit(1);
}

$testApiRoot = realpath(getenv('NO1_TEST_API_ROOT') ?: '');
if ($testApiRoot === false || $testApiRoot === realpath(__DIR__ . '/../final-api')
    || !is_file($testApiRoot . '/app/common/db.php')) {
    throw new RuntimeException('NO1_TEST_API_ROOT must point to an isolated API copy before running profile tests.');
}
// Require an exact executable-source copy; db.php is the only local configuration difference.
$sourceRoot = realpath(__DIR__ . '/../final-api');
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($sourceRoot . '/app', FilesystemIterator::SKIP_DOTS)) as $sourceFile) {
    if (!$sourceFile->isFile() || strtolower($sourceFile->getExtension()) !== 'php') continue;
    $relative = substr($sourceFile->getPathname(), strlen($sourceRoot) + 1);
    if (str_replace('\\', '/', $relative) === 'app/common/db.php') continue;
    $copyFile = $testApiRoot . DIRECTORY_SEPARATOR . $relative;
    if (!is_file($copyFile) || hash_file('sha256', $copyFile) !== hash_file('sha256', $sourceFile->getPathname())) {
        throw new RuntimeException('Sync isolated API source first: ' . $relative);
    }
}
$avatarRoot = $testApiRoot . DIRECTORY_SEPARATOR . 'web' . DIRECTORY_SEPARATOR . 'avatar';
if (is_link($avatarRoot) || realpath($avatarRoot) !== $avatarRoot) {
    throw new RuntimeException('The isolated avatar directory must exist and must not be a symlink/junction.');
}
require_once $testApiRoot . '/app/common/api.php';
require_once $testApiRoot . '/app/common/auth.php';
require_once $testApiRoot . '/app/common/upload.php';
require_once $testApiRoot . '/app/model/profile.php';
require_once $testApiRoot . '/app/controller/my_profile.php';
require_once $testApiRoot . '/app/controller/change_password.php';

/*
 * Record one passed assertion or abort immediately on failure.
 */
function assert_t5_a01(bool $condition, string $label, array &$results): void
{
    if (!$condition) {
        throw new RuntimeException('LỖI: ' . $label);
    }

    $results[] = 'ĐẠT: ' . $label;
}

/*
 * Assert that a callable throws ApiException with the expected HTTP status and optional field/message checks.
 */
function assert_t5_a01_api_error(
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
        assert_t5_a01($exception->status === $expectedStatus, $label . ' (mã ' . $expectedStatus . ')', $results);

        if ($expectedField !== null) {
            assert_t5_a01(
                array_key_exists($expectedField, $exception->errors),
                $label . ' (có lỗi tại trường ' . $expectedField . ')',
                $results
            );
        }

        if ($expectedMessage !== null) {
            assert_t5_a01(
                $exception->getMessage() === $expectedMessage,
                $label . ' (đúng thông báo đặc tả)',
                $results
            );
        }
    }
}

/*
 * Connect to the local test database with SQL session time_zone = '+07:00'.
 */
function connect_t5_a01_db(): PDO
{
    $dsn = getenv('NO1_TEST_DSN');
    $apiRoot = realpath(getenv('NO1_TEST_API_ROOT') ?: '');
    $workingApiRoot = realpath(__DIR__ . '/../final-api');
    if (!is_string($dsn) || $dsn === '' || !getenv('NO1_TEST_EXPECT_DATABASE')
        || $apiRoot === false || $apiRoot === $workingApiRoot
        || !is_file($apiRoot . '/app/common/db.php')) {
        throw new RuntimeException('Explicit NO1_TEST_DSN, NO1_TEST_EXPECT_DATABASE and an isolated NO1_TEST_API_ROOT are required; never use a working database/API.');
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
    $identitySql = 'SELECT DATABASE(), @@hostname, @@port';
    if ($pdo->query($identitySql)->fetch(PDO::FETCH_NUM) !== db()->query($identitySql)->fetch(PDO::FETCH_NUM)) {
        throw new RuntimeException('Isolated API configuration and NO1_TEST_DSN must identify the same database server/schema.');
    }
    return auth_prepare_db($pdo);
}

/*
 * Create a tiny valid 1x1 PNG file, optionally padded to an exact byte length.
 */
function create_t5_a01_png(string $path, ?int $exactBytes = null): void
{
    $pngBytes = base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
        true
    );
    if (!is_string($pngBytes)) {
        throw new RuntimeException('Unable to decode sample PNG bytes.');
    }

    if ($exactBytes !== null && $exactBytes > strlen($pngBytes)) {
        $pngBytes .= str_repeat("\0", $exactBytes - strlen($pngBytes));
    }

    file_put_contents($path, $pngBytes);
}

/*
 * Insert one isolated temporary user row using either bcrypt or Argon2id password hashing.
 */
function insert_t5_a01_user(
    PDO $pdo,
    string $email,
    string $name,
    string $plainPassword,
    string $algo,
    int $status = 1,
    string $avatar = '',
    string $introduction = 'Giới thiệu ban đầu'
): int {
    $hash = $algo === 'argon2id'
        ? password_hash($plainPassword, PASSWORD_ARGON2ID)
        : password_hash($plainPassword, PASSWORD_BCRYPT);

    $statement = $pdo->prepare(
        'INSERT INTO users (email, password, name, avatar, introduction, status, activation_token) '
        . 'VALUES (:email, :password, :name, :avatar, :introduction, :status, \'\')'
    );
    $statement->execute([
        'email' => $email,
        'password' => $hash,
        'name' => $name,
        'avatar' => $avatar,
        'introduction' => $introduction,
        'status' => $status,
    ]);

    return (int) $pdo->lastInsertId();
}

/*
 * Insert one isolated temporary admin row for real HTTP role-isolation checks.
 */
function insert_t5_a01_admin(PDO $pdo, string $loginId, string $plainPassword): int
{
    $statement = $pdo->prepare(
        'INSERT INTO admins (login_id, password, actived_flag) VALUES (:login_id, :password, 1)'
    );
    $statement->execute([
        'login_id' => $loginId,
        'password' => password_hash($plainPassword, PASSWORD_BCRYPT),
    ]);

    return (int) $pdo->lastInsertId();
}

/*
 * Reserve a free TCP port on 127.0.0.1 for the temporary HTTP test server.
 */
function allocate_t5_a01_port(): int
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
 * Start an ephemeral PHP built-in HTTP server serving final-api with stdout/stderr routed to null device.
 */
function start_t5_a01_http_server(int $port, string $docRoot, array $extraArgs = []): array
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

    stop_t5_a01_http_server(['process' => $process, 'pipes' => $pipes]);
    throw new RuntimeException('Máy chủ PHP HTTP kiểm thử không phản hồi trên cổng ' . $port . '.');
}

/*
 * Terminate the ephemeral PHP built-in HTTP server cleanly.
 */
function stop_t5_a01_http_server(?array $handle): void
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
 * Build a multipart/form-data payload string and its Content-Type header for raw HTTP requests.
 */
function build_t5_a01_multipart(array $fields, ?array $filePart = null): array
{
    $boundary = '----No1T5A01Boundary' . bin2hex(random_bytes(8));
    $body = '';

    foreach ($fields as $name => $value) {
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Disposition: form-data; name=\"{$name}\"\r\n\r\n";
        $body .= $value . "\r\n";
    }

    if ($filePart !== null) {
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Disposition: form-data; name=\"{$filePart['field']}\"; filename=\"{$filePart['filename']}\"\r\n";
        $body .= "Content-Type: {$filePart['mime']}\r\n\r\n";
        $body .= $filePart['content'] . "\r\n";
    }

    $body .= "--{$boundary}--\r\n";

    return [
        'content_type' => "multipart/form-data; boundary={$boundary}",
        'body' => $body,
    ];
}

/*
 * Send one raw HTTP/1.1 request to the local test server and parse status, Set-Cookie updates, and JSON body.
 */
function send_t5_a01_http(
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

    fwrite($socket, implode("\r\n", $headers) . "\r\n\r\n" . $payload);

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
function assert_t5_a01_envelope(
    array $response,
    int $expectedStatus,
    bool $expectedSuccess,
    string $label,
    array &$results
): array {
    $json = $response['json'];
    $actualStatus = (int) ($response['status'] ?? 0);
    assert_t5_a01(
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
 * Run real loopback HTTP and PHP-CGI integration checks for my_profile.php and change_password.php.
 */
function run_t5_a01_http_checks(
    PDO $pdo,
    string $suffix,
    string $avatarDir,
    string $samplePngPath,
    array &$createdUserIds,
    array &$createdAdminIds,
    array &$trackedFiles,
    array &$results
): void {
    $httpAdminLogin = 'p5' . substr($suffix, 0, 8);
    $httpAdminPass = 'AdmPass123';
    $httpUserEmail = "t5.a01.http.{$suffix}@example.com";
    $httpUserOldPass = 'SeedBcrypt1';
    $httpUserUnicode32Pass = str_repeat('ệ', 31) . '1'; // 32 Unicode code points = 94 UTF-8 bytes (> 72-byte bcrypt limit)

    $createdAdminIds[] = insert_t5_a01_admin($pdo, $httpAdminLogin, $httpAdminPass);
    $httpUserId = insert_t5_a01_user($pdo, $httpUserEmail, "HTTP Profile {$suffix}", $httpUserOldPass, 'bcrypt', 1, 'seed-user-01.png', 'Giới thiệu HTTP');
    $createdUserIds[] = $httpUserId;

    $port = allocate_t5_a01_port();
    $docRoot = (string) realpath(getenv('NO1_TEST_API_ROOT'));
    $serverHandle = start_t5_a01_http_server($port, $docRoot);

    try {
        // 1. Guest blocked with 403 on all No15 endpoints.
        $guestCookies = [];
        $guestSess = send_t5_a01_http($port, 'GET', '/app/controller/session.php', null, null, $guestCookies);
        $guestCsrf = (string) ($guestSess['json']['data']['csrf_token'] ?? '');

        assert_t5_a01_envelope(send_t5_a01_http($port, 'GET', '/app/controller/my_profile.php', null, null, $guestCookies), 403, false, 'HTTP khách gọi GET my_profile.php bị chặn 403', $results);
        $guestMultipart = build_t5_a01_multipart(['name' => 'Hack', 'introduction' => '']);
        assert_t5_a01_envelope(send_t5_a01_http($port, 'POST', '/app/controller/my_profile.php', $guestMultipart['body'], $guestMultipart['content_type'], $guestCookies, $guestCsrf), 403, false, 'HTTP khách gọi POST my_profile.php bị chặn 403', $results);
        assert_t5_a01_envelope(send_t5_a01_http($port, 'POST', '/app/controller/change_password.php', json_encode(['current_password' => 'a', 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123']), 'application/json', $guestCookies, $guestCsrf), 403, false, 'HTTP khách gọi POST change_password.php bị chặn 403', $results);

        // 2. Admin blocked with 403 on User-only No15 endpoints.
        $adminCookies = [];
        $adminSess0 = send_t5_a01_http($port, 'GET', '/app/controller/session.php', null, null, $adminCookies);
        $adminCsrf0 = (string) ($adminSess0['json']['data']['csrf_token'] ?? '');
        assert_t5_a01_envelope(
            send_t5_a01_http($port, 'POST', '/app/controller/login.php', json_encode(['login' => $httpAdminLogin, 'password' => $httpAdminPass]), 'application/json', $adminCookies, $adminCsrf0),
            200,
            true,
            'HTTP đăng nhập Admin tạm thành công',
            $results
        );
        $adminSess1 = send_t5_a01_http($port, 'GET', '/app/controller/session.php', null, null, $adminCookies);
        $adminCsrf = (string) ($adminSess1['json']['data']['csrf_token'] ?? '');

        assert_t5_a01_envelope(send_t5_a01_http($port, 'GET', '/app/controller/my_profile.php', null, null, $adminCookies), 403, false, 'HTTP Admin gọi GET my_profile.php bị chặn 403', $results);
        assert_t5_a01_envelope(send_t5_a01_http($port, 'POST', '/app/controller/my_profile.php', $guestMultipart['body'], $guestMultipart['content_type'], $adminCookies, $adminCsrf), 403, false, 'HTTP Admin gọi POST my_profile.php bị chặn 403', $results);
        assert_t5_a01_envelope(send_t5_a01_http($port, 'POST', '/app/controller/change_password.php', json_encode(['current_password' => 'a', 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123']), 'application/json', $adminCookies, $adminCsrf), 403, false, 'HTTP Admin gọi POST change_password.php bị chặn 403', $results);

        // 3. Active User login and full HTTP verification of my_profile.php + change_password.php.
        $userCookies = [];
        $userSess0 = send_t5_a01_http($port, 'GET', '/app/controller/session.php', null, null, $userCookies);
        $userCsrf0 = (string) ($userSess0['json']['data']['csrf_token'] ?? '');
        assert_t5_a01_envelope(
            send_t5_a01_http($port, 'POST', '/app/controller/login.php', json_encode(['login' => $httpUserEmail, 'password' => $httpUserOldPass]), 'application/json', $userCookies, $userCsrf0),
            200,
            true,
            'HTTP đăng nhập User bcrypt mẫu tạm thành công',
            $results
        );
        $userSess1 = send_t5_a01_http($port, 'GET', '/app/controller/session.php', null, null, $userCookies);
        $userSess1Json = assert_t5_a01_envelope($userSess1, 200, true, 'HTTP lấy session và CSRF sau khi User đăng nhập', $results);
        $userCsrf = (string) ($userSess1Json['data']['csrf_token'] ?? '');
        $initialLoggedInAt = (string) ($userSess1Json['data']['account']['logged_in_at'] ?? '');
        $initialSessionId = (string) ($userCookies['PHPSESSID'] ?? '');

        // Wrong methods (405), missing/wrong CSRF (403), wrong Content-Type (415), query id / mass assignment (422).
        assert_t5_a01_envelope(send_t5_a01_http($port, 'PUT', '/app/controller/my_profile.php', '{}', 'application/json', $userCookies, $userCsrf), 405, false, 'HTTP PUT my_profile.php trả 405', $results);
        assert_t5_a01_envelope(send_t5_a01_http($port, 'GET', '/app/controller/change_password.php', null, null, $userCookies), 405, false, 'HTTP GET change_password.php trả 405', $results);
        assert_t5_a01_envelope(send_t5_a01_http($port, 'POST', '/app/controller/my_profile.php', $guestMultipart['body'], $guestMultipart['content_type'], $userCookies), 403, false, 'HTTP POST my_profile.php thiếu CSRF bị chặn 403', $results);
        assert_t5_a01_envelope(send_t5_a01_http($port, 'POST', '/app/controller/change_password.php', '{}', 'application/json', $userCookies, str_repeat('e', 64)), 403, false, 'HTTP POST change_password.php sai CSRF bị chặn 403', $results);
        assert_t5_a01_envelope(send_t5_a01_http($port, 'POST', '/app/controller/my_profile.php', json_encode(['name' => 'A']), 'application/json', $userCookies, $userCsrf), 415, false, 'HTTP POST my_profile.php Content-Type JSON trả 415', $results);
        assert_t5_a01_envelope(send_t5_a01_http($port, 'GET', '/app/controller/my_profile.php?id=1', null, null, $userCookies), 422, false, 'HTTP GET my_profile.php?id=1 bị chặn 422 (không nhận ID trên URL)', $results);

        $massAssignMultipart = build_t5_a01_multipart(['name' => 'Hợp lệ', 'introduction' => '', 'email' => 'evil@example.com', 'status' => '2']);
        assert_t5_a01_envelope(send_t5_a01_http($port, 'POST', '/app/controller/my_profile.php', $massAssignMultipart['body'], $massAssignMultipart['content_type'], $userCookies, $userCsrf), 422, false, 'HTTP POST my_profile.php gửi email/status (mass assignment) bị chặn 422', $results);

        // Real PHP-CGI JSON 413 check when exceeding post_max_size=8K.
        $cgiBinary = dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . (PHP_OS_FAMILY === 'Windows' ? 'php-cgi.exe' : 'php-cgi');
        if (!is_file($cgiBinary)) {
            throw new RuntimeException('PHP-CGI is required for the JSON 413 check; refusing a silently incomplete run.');
        }
        if (is_file($cgiBinary)) {
            $oversized = build_t5_a01_multipart(['name' => 'Big', 'introduction' => str_repeat('x', 10240)]);
            $cgiCmd = [$cgiBinary];
            $loadedIni = php_ini_loaded_file();
            if (is_string($loadedIni) && $loadedIni !== '' && is_file($loadedIni)) {
                $cgiCmd[] = '-c';
                $cgiCmd[] = $loadedIni;
            }
            array_push($cgiCmd, '-d', 'display_errors=0', '-d', 'post_max_size=8K');
            $profileScript = $docRoot . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'controller' . DIRECTORY_SEPARATOR . 'my_profile.php';
            $baseEnv = getenv();
            $cgiEnv = array_merge(is_array($baseEnv) ? $baseEnv : [], [
                'REDIRECT_STATUS' => '200',
                'GATEWAY_INTERFACE' => 'CGI/1.1',
                'REQUEST_METHOD' => 'POST',
                'SCRIPT_FILENAME' => $profileScript,
                'SCRIPT_NAME' => '/app/controller/my_profile.php',
                'QUERY_STRING' => '',
                'CONTENT_TYPE' => $oversized['content_type'],
                'CONTENT_LENGTH' => (string) strlen($oversized['body']),
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_COOKIE' => 'PHPSESSID=' . $initialSessionId,
                'HTTP_X_CSRF_TOKEN' => $userCsrf,
            ]);
            $cgiProc = proc_open($cgiCmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $cgiPipes, $docRoot, $cgiEnv);
            if (!is_resource($cgiProc)) {
                throw new RuntimeException('Unable to start PHP-CGI for the required JSON 413 check.');
            }
            if (is_resource($cgiProc)) {
                fwrite($cgiPipes[0], $oversized['body']);
                fclose($cgiPipes[0]);
                $cgiOut = (string) stream_get_contents($cgiPipes[1]);
                fclose($cgiPipes[1]);
                fclose($cgiPipes[2]);
                proc_close($cgiProc);
                $cgiParts = explode("\r\n\r\n", $cgiOut, 2);
                $cgiStatus = 0;
                if (preg_match('/^Status:\s+(\d{3})\b/mi', $cgiParts[0] ?? '', $m) === 1) {
                    $cgiStatus = (int) $m[1];
                }
                $cgiJson = json_decode($cgiParts[1] ?? '', true);
                assert_t5_a01_envelope(
                    ['status' => $cgiStatus, 'body' => $cgiParts[1] ?? '', 'json' => is_array($cgiJson) ? $cgiJson : null],
                    413,
                    false,
                    'PHP-CGI POST my_profile.php vượt post_max_size trả JSON envelope HTTP 413',
                    $results
                );
            }
        }

        // Real GET my_profile.php + POST my_profile.php with real uploaded PNG avatar -> verify session & logged_in_at preserved.
        $getProfile = send_t5_a01_http($port, 'GET', '/app/controller/my_profile.php', null, null, $userCookies);
        $getProfileJson = assert_t5_a01_envelope($getProfile, 200, true, 'HTTP GET my_profile.php trả đúng hồ sơ chính user', $results);
        assert_t5_a01(
            array_keys($getProfileJson['data']) === ['email', 'name', 'avatar', 'introduction']
            && $getProfileJson['data']['email'] === $httpUserEmail,
            'HTTP GET my_profile.php chỉ trả đúng 4 trường công khai (không lộ mật khẩu/token)',
            $results
        );

        $pngContent = (string) file_get_contents($samplePngPath);
        $updateMultipart = build_t5_a01_multipart(
            ['name' => '  Giáo viên Hồ Sơ HTTP  ', 'introduction' => "  Bộ môn Toán\r\nPhụ trách phòng A5  "],
            ['field' => 'avatar', 'filename' => 'upload.png', 'mime' => 'image/png', 'content' => $pngContent]
        );
        $postProfile = send_t5_a01_http($port, 'POST', '/app/controller/my_profile.php', $updateMultipart['body'], $updateMultipart['content_type'], $userCookies, $userCsrf);
        $postProfileJson = assert_t5_a01_envelope($postProfile, 200, true, 'HTTP POST my_profile.php cập nhật tên, giới thiệu và ảnh đại diện thật', $results);
        $uploadedAvatarName = (string) ($postProfileJson['data']['avatar'] ?? '');
        if ($uploadedAvatarName !== '') {
            $trackedFiles[] = $avatarDir . DIRECTORY_SEPARATOR . $uploadedAvatarName;
        }
        assert_t5_a01(
            $postProfileJson['message'] === 'Đã cập nhật hồ sơ.'
            && $postProfileJson['data']['name'] === 'Giáo viên Hồ Sơ HTTP'
            && $postProfileJson['data']['introduction'] === "Bộ môn Toán\nPhụ trách phòng A5"
            && preg_match('/^[a-f0-9]{32}\.png$/', $uploadedAvatarName) === 1
            && is_file($avatarDir . DIRECTORY_SEPARATOR . $uploadedAvatarName),
            'HTTP POST my_profile.php lưu tệp ảnh mới hợp lệ và chuẩn hóa văn bản tiếng Việt',
            $results
        );

        $sessAfterProfile = send_t5_a01_http($port, 'GET', '/app/controller/session.php', null, null, $userCookies);
        $sessAfterProfileJson = assert_t5_a01_envelope($sessAfterProfile, 200, true, 'HTTP GET session.php sau cập nhật hồ sơ khớp DB', $results);
        assert_t5_a01(
            $sessAfterProfileJson['data']['account']['name'] === 'Giáo viên Hồ Sơ HTTP'
            && $sessAfterProfileJson['data']['account']['avatar'] === $uploadedAvatarName
            && $sessAfterProfileJson['data']['account']['logged_in_at'] === $initialLoggedInAt,
            'Session và Header cập nhật tên/avatar mới ngay lập tức mà KHÔNG reset logged_in_at',
            $results
        );

        // Real POST change_password.php: bcrypt -> Argon2id 32-char Unicode (>72 bytes), session ID + CSRF rotated!
        $changePwResp = send_t5_a01_http(
            $port,
            'POST',
            '/app/controller/change_password.php',
            json_encode([
                'current_password' => $httpUserOldPass,
                'password' => $httpUserUnicode32Pass,
                'password_confirmation' => $httpUserUnicode32Pass,
            ], JSON_UNESCAPED_UNICODE),
            'application/json',
            $userCookies,
            $userCsrf
        );
        $changePwJson = assert_t5_a01_envelope($changePwResp, 200, true, 'HTTP POST change_password.php đổi sang mật khẩu 32 ký tự Unicode (>72 byte) thành công', $results);
        $rotatedSessionId = (string) ($userCookies['PHPSESSID'] ?? '');
        assert_t5_a01(
            $changePwJson['message'] === 'Đã đổi mật khẩu.'
            && $changePwJson['data'] === null
            && !str_contains($changePwResp['body'], $httpUserOldPass)
            && !str_contains($changePwResp['body'], $httpUserUnicode32Pass)
            && $rotatedSessionId !== ''
            && $rotatedSessionId !== $initialSessionId,
            'Sau đổi mật khẩu: không lộ mật khẩu và session_regenerate_id(true) đã cấp PHPSESSID mới',
            $results
        );

        // Old CSRF token must now be rejected (403); fetching session.php supplies the new rotated CSRF token while keeping logged_in_at.
        $staleCsrfPost = send_t5_a01_http($port, 'POST', '/app/controller/my_profile.php', $guestMultipart['body'], $guestMultipart['content_type'], $userCookies, $userCsrf);
        assert_t5_a01_envelope($staleCsrfPost, 403, false, 'CSRF token cũ trước đổi mật khẩu bị từ chối 403 sau khi xoay vòng', $results);

        $sessAfterPw = send_t5_a01_http($port, 'GET', '/app/controller/session.php', null, null, $userCookies);
        $sessAfterPwJson = assert_t5_a01_envelope($sessAfterPw, 200, true, 'HTTP GET session.php sau đổi mật khẩu giữ phiên user và cấp CSRF mới', $results);
        $rotatedCsrf = (string) ($sessAfterPwJson['data']['csrf_token'] ?? '');
        assert_t5_a01(
            $sessAfterPwJson['data']['authenticated'] === true
            && $sessAfterPwJson['data']['account']['logged_in_at'] === $initialLoggedInAt
            && $rotatedCsrf !== ''
            && $rotatedCsrf !== $userCsrf,
            'Chính sách phiên/CSRF sau đổi mật khẩu: giữ phiên user, giữ logged_in_at và xoay vòng CSRF mới',
            $results
        );

        // Next write using rotated PHPSESSID + rotated CSRF succeeds cleanly (no-op update keeps uploaded avatar).
        $noopMultipart = build_t5_a01_multipart(['name' => 'Giáo viên Hồ Sơ HTTP', 'introduction' => "Bộ môn Toán\nPhụ trách phòng A5"]);
        $noopResp = send_t5_a01_http($port, 'POST', '/app/controller/my_profile.php', $noopMultipart['body'], $noopMultipart['content_type'], $userCookies, $rotatedCsrf);
        $noopJson = assert_t5_a01_envelope($noopResp, 200, true, 'Thao tác ghi tiếp theo dùng CSRF mới và bỏ trống avatar (no-op) trả 200', $results);
        assert_t5_a01($noopJson['data']['avatar'] === $uploadedAvatarName, 'Bỏ trống avatar khi cập nhật giữ nguyên ảnh cũ', $results);

        // Verify login with old password fails (403), truncated/altered 32nd-char password fails (403), and exact 32-char Unicode (>72B) succeeds (200)!
        $loginCookies = [];
        $loginSess = send_t5_a01_http($port, 'GET', '/app/controller/session.php', null, null, $loginCookies);
        $loginCsrf = (string) ($loginSess['json']['data']['csrf_token'] ?? '');

        assert_t5_a01_envelope(
            send_t5_a01_http($port, 'POST', '/app/controller/login.php', json_encode(['login' => $httpUserEmail, 'password' => $httpUserOldPass]), 'application/json', $loginCookies, $loginCsrf),
            403,
            false,
            'HTTP đăng nhập lại bằng mật khẩu cũ sau đổi bị từ chối 403',
            $results
        );
        assert_t5_a01_envelope(
            send_t5_a01_http($port, 'POST', '/app/controller/login.php', json_encode(['login' => $httpUserEmail, 'password' => str_repeat('ệ', 31) . '2'], JSON_UNESCAPED_UNICODE), 'application/json', $loginCookies, $loginCsrf),
            403,
            false,
            'HTTP mật khẩu 32 ký tự Unicode (>72 byte) sai ký tự thứ 32 bị từ chối 403 (không bị cắt ngầm tại byte 72)',
            $results
        );
        assert_t5_a01_envelope(
            send_t5_a01_http($port, 'POST', '/app/controller/login.php', json_encode(['login' => $httpUserEmail, 'password' => $httpUserUnicode32Pass], JSON_UNESCAPED_UNICODE), 'application/json', $loginCookies, $loginCsrf),
            200,
            true,
            'HTTP đăng nhập lại bằng mật khẩu mới 32 ký tự Unicode (>72 byte) thành công 200',
            $results
        );

        // Lock the user in DB -> existing HTTP session immediately rejected with 403 on my_profile.php.
        $pdo->prepare('UPDATE users SET status = 2 WHERE id = :id')->execute(['id' => $httpUserId]);
        assert_t5_a01_envelope(send_t5_a01_http($port, 'GET', '/app/controller/my_profile.php', null, null, $userCookies), 403, false, 'HTTP User bị khóa gọi GET my_profile.php bị chặn 403 và thu hồi phiên ngay', $results);
    } finally {
        stop_t5_a01_http_server($serverHandle);
    }
}

/*
 * Execute end-to-end automated backend checks for T5-A01 (No15 user profile & password change).
 */
function run_t5_a01_checks(): void
{
    $results = [];
    $pdo = connect_t5_a01_db();
    $pdo2 = connect_t5_a01_db();
    $pdo->exec('SET SESSION innodb_lock_wait_timeout = 1');
    $pdo2->exec('SET SESSION innodb_lock_wait_timeout = 1');

    $usersBefore = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $adminsBefore = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    $classroomsBefore = (int) $pdo->query('SELECT COUNT(*) FROM classrooms')->fetchColumn();

    $model = new ProfileModel($pdo);
    $model2 = new ProfileModel($pdo2);
    $profileController = new MyProfileController($model);
    $profileController2 = new MyProfileController($model2);
    $passwordController = new ChangePasswordController($model);

    $suffix = bin2hex(random_bytes(4));
    $avatarDir = (string) realpath(getenv('NO1_TEST_API_ROOT')) . DIRECTORY_SEPARATOR . 'web' . DIRECTORY_SEPARATOR . 'avatar';
    if (!is_dir($avatarDir)) {
        mkdir($avatarDir, 0775, true);
    }

    $createdUserIds = [];
    $createdAdminIds = [];
    $createdClassroomIds = [];
    $trackedFiles = [];
    $originalSession = $_SESSION ?? [];

    try {
        $samplePng = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "t5_a01_ok_{$suffix}.png";
        create_t5_a01_png($samplePng);
        $trackedFiles[] = $samplePng;

        $exact2MiBPng = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "t5_a01_2mb_{$suffix}.png";
        create_t5_a01_png($exact2MiBPng, 2 * 1024 * 1024);
        $trackedFiles[] = $exact2MiBPng;

        $over2MiBPng = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "t5_a01_over2mb_{$suffix}.png";
        create_t5_a01_png($over2MiBPng, 2 * 1024 * 1024 + 1);
        $trackedFiles[] = $over2MiBPng;

        $fakePng = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "t5_a01_fake_{$suffix}.png";
        file_put_contents($fakePng, 'plain text disguised as png');
        $trackedFiles[] = $fakePng;

        $privateOldAvatar = bin2hex(random_bytes(16)) . '.png';
        $privateOldPath = $avatarDir . DIRECTORY_SEPARATOR . $privateOldAvatar;
        create_t5_a01_png($privateOldPath);
        $trackedFiles[] = $privateOldPath;

        $sharedAvatar = bin2hex(random_bytes(16)) . '.png';
        $sharedAvatarPath = $avatarDir . DIRECTORY_SEPARATOR . $sharedAvatar;
        create_t5_a01_png($sharedAvatarPath);
        $trackedFiles[] = $sharedAvatarPath;

        $userPrivateId = insert_t5_a01_user($pdo, "t5.a01.priv.{$suffix}@example.com", "Giáo viên A {$suffix}", 'OldBcrypt1', 'bcrypt', 1, $privateOldAvatar);
        $userShared1Id = insert_t5_a01_user($pdo, "t5.a01.sh1.{$suffix}@example.com", "Giáo viên B1 {$suffix}", 'OldArgon1', 'argon2id', 1, $sharedAvatar);
        $userShared2Id = insert_t5_a01_user($pdo, "t5.a01.sh2.{$suffix}@example.com", "Giáo viên B2 {$suffix}", 'OldArgon2', 'argon2id', 1, $sharedAvatar);
        $userSeedId = insert_t5_a01_user($pdo, "t5.a01.seed.{$suffix}@example.com", "Giáo viên Seed {$suffix}", 'OldSeed12', 'bcrypt', 1, 'seed-user-02.png');
        array_push($createdUserIds, $userPrivateId, $userShared1Id, $userShared2Id, $userSeedId);

        // 1. Validation boundaries for my_profile.php.
        $decomposed = profile_validate_update_input(['name' => str_repeat("A\u{0301}", 50), 'introduction' => "e\u{0301}"], null);
        assert_t5_a01($decomposed['name'] === str_repeat('Á', 50) && $decomposed['introduction'] === 'é', 'NFC trước khi đếm: 50 ký tự tổ hợp được nhận và lưu dạng chuẩn', $results);
        assert_t5_a01_api_error(static fn () => $profileController->show($userPrivateId, ['id' => '2']), 422, 'Từ chối query ?id=2 trên GET my_profile.php', $results, 'id');
        assert_t5_a01_api_error(static fn () => $profileController->update($userPrivateId, ['name' => 'A', 'email' => 'x@y.com']), 422, 'Từ chối trường email ngoài hợp đồng', $results, 'email');
        assert_t5_a01_api_error(static fn () => $profileController->update($userPrivateId, ['name' => '   ', 'introduction' => '']), 422, 'Từ chối tên hiển thị trống', $results, 'name', 'Vui lòng kiểm tra dữ liệu.');
        assert_t5_a01_api_error(static fn () => $profileController->update($userPrivateId, ['name' => str_repeat('Á', 51), 'introduction' => '']), 422, 'Từ chối tên hiển thị 51 ký tự', $results, 'name');
        assert_t5_a01_api_error(static fn () => $profileController->update($userPrivateId, ['name' => 'Hợp lệ', 'introduction' => str_repeat('Đ', 1001)]), 422, 'Từ chối tự giới thiệu 1001 ký tự', $results, 'introduction');
        assert_t5_a01_api_error(
            static fn () => $profileController->update($userPrivateId, ['name' => 'Hợp lệ', 'introduction' => ''], ['name' => 'fake.png', 'tmp_name' => $fakePng, 'size' => filesize($fakePng), 'error' => UPLOAD_ERR_OK]),
            422,
            'Từ chối avatar giả MIME (.png chứa text/plain)',
            $results,
            'avatar'
        );
        assert_t5_a01_api_error(
            static fn () => $profileController->update($userPrivateId, ['name' => 'Hợp lệ', 'introduction' => ''], ['name' => 'over.png', 'tmp_name' => $over2MiBPng, 'size' => filesize($over2MiBPng), 'error' => UPLOAD_ERR_OK]),
            422,
            'Từ chối avatar vượt 2 MiB (2097153 bytes)',
            $results,
            'avatar'
        );

        // 2. Profile update with exact 50-char Unicode name, 1000-char intro (CRLF->LF), exact 2 MiB avatar, session sync preserving logged_in_at, and private old avatar cleanup.
        $fixedLoginTime = '2026-12-30 08:15:00';
        auth_establish_user_session([
            'id' => $userPrivateId,
            'email' => "t5.a01.priv.{$suffix}@example.com",
            'name' => "Giáo viên A {$suffix}",
            'avatar' => $privateOldAvatar,
        ], $fixedLoginTime);

        $newPrivateAvatar = bin2hex(random_bytes(16)) . '.png';
        $newPrivatePath = $avatarDir . DIRECTORY_SEPARATOR . $newPrivateAvatar;
        $trackedFiles[] = $newPrivatePath;

        $updateOk = $profileController->update(
            $userPrivateId,
            ['name' => "\u{00A0}" . str_repeat('Á', 50) . "\u{3000}", 'introduction' => str_repeat('Đ', 998) . "\r\nX"],
            ['name' => 'exact2mb.png', 'tmp_name' => $exact2MiBPng, 'size' => filesize($exact2MiBPng), 'error' => UPLOAD_ERR_OK],
            [],
            static function () use ($newPrivateAvatar, $newPrivatePath, $samplePng): string {
                copy($samplePng, $newPrivatePath);
                return $newPrivateAvatar;
            }
        );
        assert_t5_a01(
            $updateOk['status'] === 200
            && $updateOk['message'] === 'Đã cập nhật hồ sơ.'
            && $updateOk['data']['name'] === str_repeat('Á', 50)
            && $updateOk['data']['introduction'] === str_repeat('Đ', 998) . "\nX"
            && $updateOk['data']['avatar'] === $newPrivateAvatar
            && !is_file($privateOldPath)
            && is_file($newPrivatePath),
            'Cập nhật hồ sơ biên 50/1000 ký tự và avatar 2 MiB thành công, dọn ảnh cũ riêng sau commit',
            $results
        );
        assert_t5_a01(
            ($_SESSION['user']['name'] ?? '') === str_repeat('Á', 50)
            && ($_SESSION['user']['avatar'] ?? '') === $newPrivateAvatar
            && ($_SESSION['user']['logged_in_at'] ?? '') === $fixedLoginTime,
            'Cập nhật $_SESSION[\'user\'] ngay sau lưu mà giữ nguyên logged_in_at gốc',
            $results
        );

        // 3. Shared avatar & seed avatar protection when replacing avatar.
        $sharedNewAvatar = bin2hex(random_bytes(16)) . '.png';
        $sharedNewPath = $avatarDir . DIRECTORY_SEPARATOR . $sharedNewAvatar;
        $trackedFiles[] = $sharedNewPath;

        $profileController->update(
            $userShared1Id,
            ['name' => 'Giáo viên B1 Đổi Ảnh', 'introduction' => ''],
            ['name' => 'ok.png', 'tmp_name' => $samplePng, 'size' => filesize($samplePng), 'error' => UPLOAD_ERR_OK],
            [],
            static function () use ($sharedNewAvatar, $sharedNewPath, $samplePng): string {
                copy($samplePng, $sharedNewPath);
                return $sharedNewAvatar;
            }
        );
        assert_t5_a01(is_file($sharedAvatarPath), 'Đổi ảnh trên user dùng chung avatar không xóa nhầm tệp còn được user khác tham chiếu', $results);

        $seedPath = $avatarDir . DIRECTORY_SEPARATOR . 'seed-user-02.png';
        $seedExisted = is_file($seedPath);
        $seedNewAvatar = bin2hex(random_bytes(16)) . '.png';
        $seedNewPath = $avatarDir . DIRECTORY_SEPARATOR . $seedNewAvatar;
        $trackedFiles[] = $seedNewPath;
        $profileController->update(
            $userSeedId,
            ['name' => 'Giáo viên Seed Đổi Ảnh', 'introduction' => ''],
            ['name' => 'ok.png', 'tmp_name' => $samplePng, 'size' => filesize($samplePng), 'error' => UPLOAD_ERR_OK],
            [],
            static function () use ($seedNewAvatar, $seedNewPath, $samplePng): string {
                copy($samplePng, $seedNewPath);
                return $seedNewAvatar;
            }
        );
        assert_t5_a01(!$seedExisted || is_file($seedPath), 'Đổi ảnh trên user đang dùng ảnh seed không xóa ảnh mẫu', $results);

        // A classroom may share the same physical avatar directory with users.
        $pdo->prepare('INSERT INTO classrooms (name, avatar, description, building) VALUES (?, ?, ?, ?)')
            ->execute(['Profile refcheck ' . $suffix, $sharedAvatar, '', 'A5']);
        $createdClassroomIds[] = (int) $pdo->lastInsertId();
        $pdo->prepare('UPDATE users SET avatar = ? WHERE id = ?')->execute(['', $userShared2Id]);
        assert_t5_a01($model->avatarIsReferenced($sharedAvatar), 'Avatar chỉ còn classroom tham chiếu vẫn được bảo vệ', $results);
        assert_t5_a01(profile_cleanup_replaced_avatar($sharedAvatar, $model) === 'kept' && is_file($sharedAvatarPath), 'Refcheck chéo users/classrooms không xóa nhầm ảnh dùng chung', $results);

        // Inject a pre-COMMIT read failure AFTER the avatar is physically saved.
        // A lock timeout happens before the saver, so it cannot prove rollback-file cleanup alone.
        $failingReadModel = new class($pdo) extends ProfileModel {
            public function findActiveProfileById(int $userId): ?array
            {
                throw new RuntimeException('Injected pre-commit projection failure');
            }
        };
        $failedAvatar = bin2hex(random_bytes(16)) . '.png';
        $failedPath = $avatarDir . DIRECTORY_SEPARATOR . $failedAvatar;
        $trackedFiles[] = $failedPath;
        $beforeFailedWrite = $model->findActiveProfileById($userPrivateId);
        try {
            (new MyProfileController($failingReadModel))->update(
                $userPrivateId,
                ['name' => 'Must roll back', 'introduction' => ''],
                ['name' => 'ok.png', 'tmp_name' => $samplePng, 'size' => filesize($samplePng), 'error' => UPLOAD_ERR_OK],
                [],
                static function () use ($failedAvatar, $failedPath, $samplePng): string {
                    copy($samplePng, $failedPath);
                    return $failedAvatar;
                }
            );
            throw new RuntimeException('Expected confirmed rollback');
        } catch (ProfileWriteException $failure) {
            assert_t5_a01($failure->status === 500 && $failure->avatarCleanupSafe && !$failure->outcomeUnknown, 'Lỗi sau lưu ảnh/trước COMMIT có rollback xác nhận', $results);
        }
        assert_t5_a01(!is_file($failedPath) && $model->findActiveProfileById($userPrivateId) === $beforeFailedWrite, 'Rollback sau lưu ảnh thật xóa ảnh mới và giữ nguyên DB/ảnh cũ', $results);

        assert_t5_a01_api_error(
            static fn () => $profileController->update(
                $userPrivateId, ['name' => 'Upload fails', 'introduction' => ''],
                ['name' => 'ok.png', 'tmp_name' => $samplePng, 'size' => filesize($samplePng), 'error' => UPLOAD_ERR_OK],
                [], static function (): string { throw new RuntimeException('Injected upload storage failure'); }
            ), 500, 'Lỗi lưu tệp không cập nhật hồ sơ', $results
        );
        assert_t5_a01($model->findActiveProfileById($userPrivateId) === $beforeFailedWrite && !$pdo->inTransaction(), 'Lỗi lưu tệp rollback DB và giải phóng transaction', $results);

        // 4. Rollback outcome contract:
        // (a) Confirmed rollback before COMMIT (lock timeout 1205 on 2nd connection) -> 409 and deletes newly saved avatar.
        $rollbackAvatar = bin2hex(random_bytes(16)) . '.png';
        $rollbackAvatarPath = $avatarDir . DIRECTORY_SEPARATOR . $rollbackAvatar;
        $trackedFiles[] = $rollbackAvatarPath;

        $pdo->beginTransaction();
        try {
            $pdo->prepare('SELECT id FROM users WHERE id = :id FOR UPDATE')->execute(['id' => $userPrivateId]);
            assert_t5_a01_api_error(
                static fn () => $profileController2->update(
                    $userPrivateId,
                    ['name' => 'Đua Khóa', 'introduction' => ''],
                    ['name' => 'ok.png', 'tmp_name' => $samplePng, 'size' => filesize($samplePng), 'error' => UPLOAD_ERR_OK],
                    [],
                    static function () use ($rollbackAvatar, $rollbackAvatarPath, $samplePng): string {
                        copy($samplePng, $rollbackAvatarPath);
                        return $rollbackAvatar;
                    }
                ),
                409,
                'Xung đột khóa đồng thời khi sửa hồ sơ trả 409 sau rollback xác nhận',
                $results
            );
            $pdo->rollBack();
        } catch (Throwable $lockErr) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $lockErr;
        }
        assert_t5_a01(!is_file($rollbackAvatarPath), 'Rollback xác nhận trước COMMIT không để lại tệp ảnh mới mồ côi', $results);

        // (b) Unknown COMMIT outcome -> HTTP 500 and MUST preserve newly saved avatar file for reconciliation.
        $unknownAvatar = bin2hex(random_bytes(16)) . '.png';
        $unknownAvatarPath = $avatarDir . DIRECTORY_SEPARATOR . $unknownAvatar;
        $trackedFiles[] = $unknownAvatarPath;

        try {
            $profileController->update(
                $userPrivateId,
                ['name' => 'Unknown Commit', 'introduction' => ''],
                ['name' => 'ok.png', 'tmp_name' => $samplePng, 'size' => filesize($samplePng), 'error' => UPLOAD_ERR_OK],
                [],
                static function () use ($unknownAvatar, $unknownAvatarPath, $samplePng): string {
                    copy($samplePng, $unknownAvatarPath);
                    return $unknownAvatar;
                },
                null,
                static function (): bool {
                    throw new PDOException('Simulated unknown commit failure.');
                }
            );
            throw new RuntimeException('LỖI: Không ném ProfileWriteException khi COMMIT không xác nhận.');
        } catch (ProfileWriteException $unknownException) {
            assert_t5_a01(
                $unknownException->status === 500
                && $unknownException->avatarCleanupSafe === false
                && $unknownException->outcomeUnknown === true
                && is_file($unknownAvatarPath),
                'Lỗi không rõ kết quả COMMIT trả 500 an toàn và GIỮ NGUYÊN ảnh mới để đối soát',
                $results
            );
        }

        // COMMIT can succeed in the database while its acknowledgement is lost.
        $committedAvatar = bin2hex(random_bytes(16)) . '.png';
        $committedPath = $avatarDir . DIRECTORY_SEPARATOR . $committedAvatar;
        $trackedFiles[] = $committedPath;
        try {
            $profileController->update(
                $userPrivateId, ['name' => 'Committed without acknowledgement', 'introduction' => ''],
                ['name' => 'ok.png', 'tmp_name' => $samplePng, 'size' => filesize($samplePng), 'error' => UPLOAD_ERR_OK], [],
                static function () use ($committedAvatar, $committedPath, $samplePng): string {
                    copy($samplePng, $committedPath);
                    return $committedAvatar;
                }, null, static function () use ($pdo): bool {
                    $pdo->commit();
                    throw new PDOException('Injected lost COMMIT acknowledgement');
                }
            );
            throw new RuntimeException('Expected unknown committed outcome');
        } catch (ProfileWriteException $failure) {
            assert_t5_a01($failure->outcomeUnknown && !$failure->avatarCleanupSafe && $failure->status === 500, 'COMMIT đã ghi nhưng mất ACK vẫn trả unknown 500', $results);
        }
        assert_t5_a01($model->findActiveProfileById($userPrivateId)['avatar'] === $committedAvatar && is_file($committedPath) && is_file($newPrivatePath), 'Mất ACK không xóa ảnh mới đang được DB tham chiếu hoặc dọn ảnh cũ sớm', $results);

        // Post-commit cleanup failure must never undo or misreport a successful write.
        $cleanupCalls = 0;
        $cleanupResult = $profileController->update(
            $userPrivateId, ['name' => 'Cleanup pending', 'introduction' => ''],
            ['name' => 'ok.png', 'tmp_name' => $samplePng, 'size' => filesize($samplePng), 'error' => UPLOAD_ERR_OK], [],
            static function () use ($unknownAvatar, $unknownAvatarPath, $samplePng): string {
                copy($samplePng, $unknownAvatarPath);
                return $unknownAvatar;
            }, static function () use (&$cleanupCalls): void {
                ++$cleanupCalls;
                throw new RuntimeException('Injected unlink failure');
            }
        );
        assert_t5_a01($cleanupResult['status'] === 200 && $cleanupCalls === 1 && is_file($committedPath)
            && $model->findActiveProfileById($userPrivateId)['avatar'] === $unknownAvatar, 'Cleanup ảnh cũ lỗi sau commit vẫn HTTP 200 và giữ dữ liệu đã ghi', $results);

        // 5. Password change unit & DB checks: bcrypt + Argon2id + 32-char Unicode (>72 bytes) + all validation edges.
        assert_t5_a01_api_error(static fn () => $passwordController->change($userPrivateId, ['current_password' => '', 'password' => '', 'password_confirmation' => '']), 422, 'Đổi mật khẩu báo lỗi khi thiếu trường', $results, 'current_password');
        assert_t5_a01_api_error(static fn () => $passwordController->change($userPrivateId, ['current_password' => 'WrongPass1', 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123']), 422, 'Đổi mật khẩu từ chối mật khẩu hiện tại sai', $results, 'current_password', 'Vui lòng kiểm tra dữ liệu.');
        assert_t5_a01_api_error(static fn () => $passwordController->change($userPrivateId, ['current_password' => 'OldBcrypt1', 'password' => 'OldBcrypt1', 'password_confirmation' => 'OldBcrypt1']), 422, 'Đổi mật khẩu từ chối mật khẩu mới trùng hiện tại', $results, 'password');
        assert_t5_a01_api_error(static fn () => $passwordController->change($userPrivateId, ['current_password' => 'OldBcrypt1', 'password' => 'Pass123', 'password_confirmation' => 'Pass123']), 422, 'Đổi mật khẩu từ chối 7 ký tự', $results, 'password');
        assert_t5_a01_api_error(static fn () => $passwordController->change($userPrivateId, ['current_password' => 'OldBcrypt1', 'password' => str_repeat('a', 32) . '1', 'password_confirmation' => str_repeat('a', 32) . '1']), 422, 'Đổi mật khẩu từ chối 33 ký tự', $results, 'password');
        assert_t5_a01_api_error(static fn () => $passwordController->change($userPrivateId, ['current_password' => 'OldBcrypt1', 'password' => 'OnlyLetters', 'password_confirmation' => 'OnlyLetters']), 422, 'Đổi mật khẩu yêu cầu cả chữ và số', $results, 'password');
        assert_t5_a01_api_error(static fn () => $passwordController->change($userPrivateId, ['current_password' => 'OldBcrypt1', 'password' => 'NewPass123', 'password_confirmation' => 'Mismatch12']), 422, 'Đổi mật khẩu từ chối nhập lại không khớp', $results, 'password_confirmation');

        // Bcrypt -> Argon2id 32-char Unicode (>72 bytes), then Argon2id -> Argon2id with leading/trailing spaces!
        $unicode32 = str_repeat('ệ', 31) . '9';
        assert_t5_a01(strlen($unicode32) === 94 && mb_strlen($unicode32, 'UTF-8') === 32, 'Dựng mật khẩu 32 ký tự Unicode tương đương 94 byte (>72 byte)', $results);
        $pwChange1 = $passwordController->change($userPrivateId, [
            'current_password' => 'OldBcrypt1',
            'password' => $unicode32,
            'password_confirmation' => $unicode32,
        ]);
        $hash1 = (string) $pdo->query('SELECT password FROM users WHERE id = ' . $userPrivateId)->fetchColumn();
        assert_t5_a01(
            $pwChange1['status'] === 200
            && $pwChange1['message'] === 'Đã đổi mật khẩu.'
            && str_starts_with($hash1, '$argon2id$')
            && password_verify($unicode32, $hash1)
            && !password_verify(str_repeat('ệ', 31) . '8', $hash1)
            && !password_verify('OldBcrypt1', $hash1),
            'Đổi mật khẩu từ bcrypt sang Argon2id 32 ký tự Unicode (>72 byte) không cắt ngầm và vô hiệu mật khẩu cũ',
            $results
        );

        $spacedPass = ' Space12 ';
        $pwChange2 = $passwordController->change($userPrivateId, [
            'current_password' => $unicode32,
            'password' => $spacedPass,
            'password_confirmation' => $spacedPass,
        ]);
        $hash2 = (string) $pdo->query('SELECT password FROM users WHERE id = ' . $userPrivateId)->fetchColumn();
        assert_t5_a01(
            $pwChange2['status'] === 200
            && password_verify($spacedPass, $hash2)
            && !password_verify(trim($spacedPass), $hash2),
            'Đổi mật khẩu từ Argon2id sang mật khẩu mới có khoảng trắng đầu/cuối giữ nguyên không trim',
            $results
        );

        $passwordSessionBefore = session_id();
        $passwordCsrfBefore = auth_csrf_token();
        $unknownPassword = 'Changed123';
        assert_t5_a01_api_error(
            static fn () => $passwordController->change($userPrivateId, [
                'current_password' => $spacedPass, 'password' => $unknownPassword, 'password_confirmation' => $unknownPassword,
            ], [], static function () use ($pdo): bool {
                $pdo->commit();
                throw new PDOException('Injected lost password COMMIT acknowledgement');
            }), 500, 'Đổi mật khẩu COMMIT mất ACK không giả thành công hoặc tự retry', $results
        );
        $unknownHash = (string) $pdo->query('SELECT password FROM users WHERE id = ' . $userPrivateId)->fetchColumn();
        assert_t5_a01(password_verify($unknownPassword, $unknownHash) && !password_verify($spacedPass, $unknownHash)
            && session_id() === $passwordSessionBefore && auth_csrf_token() === $passwordCsrfBefore,
            'Mật khẩu đã commit khi mất ACK; không xoay phiên như thành công đã xác nhận', $results);

        // 6. Real loopback HTTP + PHP-CGI integration checks.
        run_t5_a01_http_checks($pdo, $suffix, $avatarDir, $samplePng, $createdUserIds, $createdAdminIds, $trackedFiles, $results);
    } finally {
        $_SESSION = $originalSession;

        if ($pdo2->inTransaction()) {
            $pdo2->rollBack();
        }
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if ($createdUserIds !== []) {
            $placeholders = implode(', ', array_fill(0, count($createdUserIds), '?'));
            $pdo->prepare('DELETE FROM users WHERE id IN (' . $placeholders . ')')->execute($createdUserIds);
        }

        if ($createdAdminIds !== []) {
            $placeholders = implode(', ', array_fill(0, count($createdAdminIds), '?'));
            $pdo->prepare('DELETE FROM admins WHERE id IN (' . $placeholders . ')')->execute($createdAdminIds);
        }

        foreach ($createdClassroomIds as $classroomId) {
            $pdo->prepare('DELETE FROM classrooms WHERE id = ?')->execute([$classroomId]);
        }

        foreach ($trackedFiles as $filePath) {
            if (is_file($filePath)) {
                @unlink($filePath);
            }
        }
    }

    $usersAfter = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $adminsAfter = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    $remainingFiles = array_filter($trackedFiles, 'is_file');
    assert_t5_a01(
        $usersAfter === $usersBefore && $adminsAfter === $adminsBefore
        && (int) $pdo->query('SELECT COUNT(*) FROM classrooms')->fetchColumn() === $classroomsBefore
        && $remainingFiles === [],
        'Dữ liệu thử nghiệm (users, admins) và các tệp ảnh tạm được dọn sạch hoàn toàn về ban đầu',
        $results
    );

    foreach ($results as $line) {
        echo $line . PHP_EOL;
    }
    echo 'Hoàn tất xác minh ' . count($results) . ' kiểm tra tự động cho T5-A01 (No15 Hồ sơ cá nhân & Đổi mật khẩu).' . PHP_EOL;
}

run_t5_a01_checks();
