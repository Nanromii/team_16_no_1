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
 * Assert that a callable throws ApiException with the expected HTTP status, optional field key, and optional message.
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
            assert_a02(
                array_key_exists($expectedField, $exception->errors),
                $label . ' (có lỗi tại trường ' . $expectedField . ')',
                $results
            );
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
 * Snapshot row counts of core tables to verify complete cleanup after tests finish.
 */
function snapshot_table_counts(PDO $pdo): array
{
    return [
        'admins' => (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn(),
        'users' => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
        'devices' => (int) $pdo->query('SELECT COUNT(*) FROM devices')->fetchColumn(),
        'transactions' => (int) $pdo->query('SELECT COUNT(*) FROM transactions')->fetchColumn(),
    ];
}

/*
 * Insert one isolated temporary user row and return its integer ID.
 */
function insert_temp_user(
    PDO $pdo,
    string $email,
    string $name,
    string $plainPassword,
    int $status,
    string $avatar = '',
    int $resetRequested = 0,
    ?string $created = null
): int {
    $columns = 'email, password, name, avatar, introduction, status, activation_token, reset_requested, reset_requested_at';
    $values = ':email, :password, :name, :avatar, :introduction, :status, :token, :reset_requested, :reset_requested_at';
    $params = [
        'email' => $email,
        'password' => password_hash($plainPassword, PASSWORD_DEFAULT),
        'name' => $name,
        'avatar' => $avatar,
        'introduction' => 'Tài khoản tạm kiểm thử T4-A02',
        'status' => $status,
        'token' => $status === 0 ? bin2hex(random_bytes(32)) : '',
        'reset_requested' => $resetRequested,
        'reset_requested_at' => $resetRequested === 1 ? auth_now_vietnam() : null,
    ];

    if ($created !== null) {
        $columns .= ', created';
        $values .= ', :created';
        $params['created'] = $created;
    }

    $statement = $pdo->prepare("INSERT INTO users ({$columns}) VALUES ({$values})");
    $statement->execute($params);

    return (int) $pdo->lastInsertId();
}

/*
 * Insert one isolated temporary admin row for real HTTP admin tests.
 */
function insert_temp_admin(PDO $pdo, string $loginId, string $plainPassword): int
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
 * Insert one isolated temporary device row so loan tests never collide with seed data.
 */
function insert_temp_device(PDO $pdo, string $suffix): int
{
    $deviceTypeId = (int) $pdo->query('SELECT id FROM device_types ORDER BY id ASC LIMIT 1')->fetchColumn();
    if ($deviceTypeId < 1) {
        throw new RuntimeException('LỖI: Không tìm thấy device_type mẫu để tạo thiết bị kiểm thử.');
    }

    $code = 'ZZ' . strtoupper(substr($suffix, 0, 4));
    $statement = $pdo->prepare(
        'INSERT INTO devices (code, device_type_id, name, description, available_flag) '
        . 'VALUES (:code, :device_type_id, :name, :description, 1)'
    );
    $statement->execute([
        'code' => $code,
        'device_type_id' => $deviceTypeId,
        'name' => 'Thiết bị tạm kiểm thử A02 ' . $suffix,
        'description' => 'Thiết bị tạm phục vụ kiểm thử khóa ngoại và race condition T4-A02.',
    ]);

    return (int) $pdo->lastInsertId();
}

/*
 * Insert one isolated transaction row (open when $returnedDate is null, returned otherwise).
 */
function insert_temp_transaction(
    PDO $pdo,
    int $deviceId,
    int $userId,
    int $classroomId,
    ?string $returnedDate
): int {
    $statement = $pdo->prepare(
        'INSERT INTO transactions '
        . '(device_id, user_id, classroom_id, start_transaction_plan, end_transaction_plan, borrow_note, returned_date, return_note) '
        . 'VALUES (:device_id, :user_id, :classroom_id, :start_plan, :end_plan, :borrow_note, :returned_date, :return_note)'
    );
    $statement->execute([
        'device_id' => $deviceId,
        'user_id' => $userId,
        'classroom_id' => $classroomId,
        'start_plan' => '2026-12-20 08:00:00',
        'end_plan' => '2026-12-20 12:00:00',
        'borrow_note' => 'Giao dịch tạm kiểm thử T4-A02',
        'returned_date' => $returnedDate,
        'return_note' => $returnedDate !== null ? 'Đã trả tạm kiểm thử T4-A02' : null,
    ]);

    return (int) $pdo->lastInsertId();
}

/*
 * Reserve a free local TCP port on 127.0.0.1 for the ephemeral PHP built-in test server.
 */
function allocate_loopback_port(): int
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
 * Start a temporary PHP built-in HTTP server serving final-api on 127.0.0.1:<port>.
 */
function start_temp_http_server(int $port, string $docRoot): array
{
    $command = [PHP_BINARY];
    $loadedIni = php_ini_loaded_file();
    if (is_string($loadedIni) && $loadedIni !== '' && is_file($loadedIni)) {
        $command[] = '-c';
        $command[] = $loadedIni;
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

    stop_temp_http_server(['process' => $process, 'pipes' => $pipes]);
    throw new RuntimeException('Máy chủ PHP HTTP kiểm thử không phản hồi trên cổng ' . $port . '.');
}

/*
 * Terminate the ephemeral PHP built-in HTTP server cleanly.
 */
function stop_temp_http_server(?array $handle): void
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
 * Send one raw HTTP/1.1 request to the local test server and parse status, cookies, and JSON envelope.
 */
function send_http_json_request(
    int $port,
    string $method,
    string $path,
    ?array $jsonBody = null,
    array &$cookieJar = [],
    ?string $csrfToken = null
): array {
    $socket = @stream_socket_client('tcp://127.0.0.1:' . $port, $errno, $errstr, 5.0);
    if (!is_resource($socket)) {
        throw new RuntimeException("Không kết nối được máy chủ HTTP kiểm thử: {$errstr} ({$errno})");
    }

    stream_set_timeout($socket, 5);
    $payload = $jsonBody !== null ? json_encode($jsonBody, JSON_UNESCAPED_UNICODE) : '';
    if (!is_string($payload)) {
        fclose($socket);
        throw new RuntimeException('Không mã hóa được JSON payload kiểm thử.');
    }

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

    if ($jsonBody !== null) {
        $headers[] = 'Content-Type: application/json';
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
    $rawBody = $parts[1] ?? '';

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
        $cursor = $rawBody;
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
        $rawBody = $decodedBody;
    }

    $decodedJson = json_decode($rawBody, true);

    return [
        'status' => $statusCode,
        'body' => $rawBody,
        'json' => is_array($decodedJson) ? $decodedJson : null,
    ];
}

/*
 * Assert that a real HTTP response matches the shared JSON envelope contract.
 */
function assert_http_envelope(
    array $response,
    int $expectedStatus,
    bool $expectedSuccess,
    string $label,
    array &$results
): array {
    $json = $response['json'];
    $actualStatus = (int) ($response['status'] ?? 0);
    assert_a02(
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
 * Run real HTTP integration checks for guest, User, Admin, CSRF, wrong methods, session revocation, and envelopes.
 */
function run_http_integration_checks(PDO $pdo, string $suffix, array &$createdUserIds, array &$createdAdminIds, array &$results): void
{
    $dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    $expectedDatabase = getenv('NO1_TEST_EXPECT_DATABASE');
    if (!is_string($expectedDatabase) || $expectedDatabase === '' || $dbName !== $expectedDatabase) {
        throw new RuntimeException('HTTP tests require NO1_TEST_EXPECT_DATABASE matching the explicitly provisioned disposable database; no silent skip.');
    }

    $httpAdminLogin = 'ad' . substr($suffix, 0, 8);
    $httpAdminPassword = 'AdmPass123';
    $httpUserEmail = "a02.http.{$suffix}@example.com";
    $httpUserPassword = 'UsrPass123';

    $createdAdminIds[] = insert_temp_admin($pdo, $httpAdminLogin, $httpAdminPassword);
    $httpUserId = insert_temp_user($pdo, $httpUserEmail, "HTTP User {$suffix}", $httpUserPassword, 1);
    $createdUserIds[] = $httpUserId;

    $port = allocate_loopback_port();
    $docRoot = getenv('NO1_TEST_API_ROOT');
    if (!is_string($docRoot) || realpath($docRoot) === false || realpath($docRoot) === realpath(dirname(__DIR__) . '/final-api')) {
        throw new RuntimeException('HTTP tests require NO1_TEST_API_ROOT pointing to an isolated API copy configured for the disposable database.');
    }
    $serverHandle = start_temp_http_server($port, $docRoot);

    try {
        // 1. Guest session + forgot_password.php wrong method, missing CSRF, valid CSRF, and Admin endpoint blocking.
        $guestCookies = [];
        $guestSessionResp = send_http_json_request($port, 'GET', '/app/controller/session.php', null, $guestCookies);
        $guestSessionJson = assert_http_envelope($guestSessionResp, 200, true, 'HTTP GET session.php cấp phiên khách và CSRF token', $results);
        $guestCsrf = (string) ($guestSessionJson['data']['csrf_token'] ?? '');
        assert_a02($guestCsrf !== '' && isset($guestCookies['PHPSESSID']), 'HTTP phiên khách có đủ PHPSESSID và csrf_token', $results);

        $forgotWrongMethod = send_http_json_request($port, 'GET', '/app/controller/forgot_password.php', null, $guestCookies);
        assert_http_envelope($forgotWrongMethod, 405, false, 'HTTP GET forgot_password.php bị chặn sai phương thức 405', $results);

        $forgotNoCsrf = send_http_json_request($port, 'POST', '/app/controller/forgot_password.php', ['email' => $httpUserEmail], $guestCookies);
        assert_http_envelope($forgotNoCsrf, 403, false, 'HTTP POST forgot_password.php thiếu CSRF bị chặn 403', $results);

        $forgotValid = send_http_json_request($port, 'POST', '/app/controller/forgot_password.php', ['email' => $httpUserEmail], $guestCookies, $guestCsrf);
        $forgotValidJson = assert_http_envelope($forgotValid, 200, true, 'HTTP POST forgot_password.php hợp lệ trả 200', $results);
        assert_a02(
            $forgotValidJson['message'] === FORGOT_PASSWORD_GENERIC_MESSAGE && $forgotValidJson['data'] === null,
            'HTTP POST forgot_password.php trả đúng thông báo trung tính và data=null',
            $results
        );

        $guestUsersGet = send_http_json_request($port, 'GET', '/app/controller/users.php', null, $guestCookies);
        assert_http_envelope($guestUsersGet, 403, false, 'HTTP khách gọi GET users.php bị chặn 403', $results);

        $guestStatusPost = send_http_json_request($port, 'POST', '/app/controller/user_status.php', ['id' => $httpUserId, 'status' => 2], $guestCookies, $guestCsrf);
        assert_http_envelope($guestStatusPost, 403, false, 'HTTP khách gọi POST user_status.php bị chặn 403', $results);

        $guestResetPost = send_http_json_request($port, 'POST', '/app/controller/user_reset_password.php', ['id' => $httpUserId], $guestCookies, $guestCsrf);
        assert_http_envelope($guestResetPost, 403, false, 'HTTP khách gọi POST user_reset_password.php bị chặn 403', $results);

        $guestDelete = send_http_json_request($port, 'DELETE', '/app/controller/users.php?id=' . $httpUserId, null, $guestCookies, $guestCsrf);
        assert_http_envelope($guestDelete, 403, false, 'HTTP khách gọi DELETE users.php bị chặn 403', $results);

        // 2. Logged-in User must receive 403 on all No12 Admin endpoints.
        $userCookies = [];
        $userGuestSession = send_http_json_request($port, 'GET', '/app/controller/session.php', null, $userCookies);
        $userGuestCsrf = (string) ($userGuestSession['json']['data']['csrf_token'] ?? '');
        $userLogin = send_http_json_request(
            $port,
            'POST',
            '/app/controller/login.php',
            ['login' => $httpUserEmail, 'password' => $httpUserPassword],
            $userCookies,
            $userGuestCsrf
        );
        assert_http_envelope($userLogin, 200, true, 'HTTP đăng nhập User tạm thành công qua login.php', $results);
        $userAuthSession = send_http_json_request($port, 'GET', '/app/controller/session.php', null, $userCookies);
        $userAuthSessionJson = assert_http_envelope($userAuthSession, 200, true, 'HTTP đồng bộ session.php lấy CSRF mới sau khi User đăng nhập', $results);
        $userCsrf = (string) ($userAuthSessionJson['data']['csrf_token'] ?? '');
        assert_a02($userCsrf !== '' && $userCsrf !== $userGuestCsrf, 'HTTP CSRF token của User được xoay vòng mới sau đăng nhập', $results);

        assert_http_envelope(
            send_http_json_request($port, 'GET', '/app/controller/users.php', null, $userCookies),
            403,
            false,
            'HTTP User gọi GET users.php bị chặn 403',
            $results
        );
        assert_http_envelope(
            send_http_json_request($port, 'POST', '/app/controller/user_status.php', ['id' => $httpUserId, 'status' => 2], $userCookies, $userCsrf),
            403,
            false,
            'HTTP User gọi POST user_status.php bị chặn 403',
            $results
        );
        assert_http_envelope(
            send_http_json_request($port, 'POST', '/app/controller/user_reset_password.php', ['id' => $httpUserId], $userCookies, $userCsrf),
            403,
            false,
            'HTTP User gọi POST user_reset_password.php bị chặn 403',
            $results
        );
        assert_http_envelope(
            send_http_json_request($port, 'DELETE', '/app/controller/users.php?id=' . $httpUserId, null, $userCookies, $userCsrf),
            403,
            false,
            'HTTP User gọi DELETE users.php bị chặn 403',
            $results
        );

        // 3. Logged-in Admin: wrong methods (405), missing CSRF (403), valid GET/lock/revocation/unlock/DELETE (200).
        $adminCookies = [];
        $adminGuestSession = send_http_json_request($port, 'GET', '/app/controller/session.php', null, $adminCookies);
        $adminGuestCsrf = (string) ($adminGuestSession['json']['data']['csrf_token'] ?? '');
        $adminLogin = send_http_json_request(
            $port,
            'POST',
            '/app/controller/login.php',
            ['login' => $httpAdminLogin, 'password' => $httpAdminPassword],
            $adminCookies,
            $adminGuestCsrf
        );
        assert_http_envelope($adminLogin, 200, true, 'HTTP đăng nhập Admin tạm thành công qua login.php', $results);
        $adminAuthSession = send_http_json_request($port, 'GET', '/app/controller/session.php', null, $adminCookies);
        $adminAuthSessionJson = assert_http_envelope($adminAuthSession, 200, true, 'HTTP đồng bộ session.php lấy CSRF mới sau khi Admin đăng nhập', $results);
        $adminCsrf = (string) ($adminAuthSessionJson['data']['csrf_token'] ?? '');
        assert_a02($adminCsrf !== '' && $adminCsrf !== $adminGuestCsrf, 'HTTP CSRF token của Admin được xoay vòng mới sau đăng nhập', $results);

        assert_http_envelope(
            send_http_json_request($port, 'PUT', '/app/controller/users.php', null, $adminCookies, $adminCsrf),
            405,
            false,
            'HTTP Admin gọi PUT users.php bị chặn sai phương thức 405',
            $results
        );
        assert_http_envelope(
            send_http_json_request($port, 'GET', '/app/controller/user_status.php', null, $adminCookies),
            405,
            false,
            'HTTP Admin gọi GET user_status.php bị chặn sai phương thức 405',
            $results
        );
        assert_http_envelope(
            send_http_json_request($port, 'GET', '/app/controller/user_reset_password.php', null, $adminCookies),
            405,
            false,
            'HTTP Admin gọi GET user_reset_password.php bị chặn sai phương thức 405',
            $results
        );

        assert_http_envelope(
            send_http_json_request($port, 'POST', '/app/controller/user_status.php', ['id' => $httpUserId, 'status' => 2], $adminCookies),
            403,
            false,
            'HTTP Admin gọi POST user_status.php thiếu CSRF bị chặn 403',
            $results
        );
        assert_http_envelope(
            send_http_json_request($port, 'POST', '/app/controller/user_reset_password.php', ['id' => $httpUserId], $adminCookies),
            403,
            false,
            'HTTP Admin gọi POST user_reset_password.php thiếu CSRF bị chặn 403',
            $results
        );
        assert_http_envelope(
            send_http_json_request($port, 'DELETE', '/app/controller/users.php?id=' . $httpUserId, null, $adminCookies),
            403,
            false,
            'HTTP Admin gọi DELETE users.php thiếu CSRF bị chặn 403',
            $results
        );

        $adminList = send_http_json_request($port, 'GET', '/app/controller/users.php?q=' . rawurlencode($httpUserEmail), null, $adminCookies);
        $adminListJson = assert_http_envelope($adminList, 200, true, 'HTTP Admin gọi GET users.php trả danh sách chuẩn', $results);
        assert_a02(
            count($adminListJson['data']['items'] ?? []) === 1 && ($adminListJson['data']['items'][0]['id'] ?? 0) === $httpUserId,
            'HTTP Admin tìm thấy đúng user tạm qua GET users.php',
            $results
        );

        $adminLock = send_http_json_request($port, 'POST', '/app/controller/user_status.php', ['id' => $httpUserId, 'status' => 2], $adminCookies, $adminCsrf);
        assert_http_envelope($adminLock, 200, true, 'HTTP Admin khóa user tạm thành công', $results);

        $userSessionAfterLock = send_http_json_request($port, 'GET', '/app/controller/session.php', null, $userCookies);
        $userSessionAfterLockJson = assert_http_envelope($userSessionAfterLock, 200, true, 'HTTP User kiểm tra session.php sau khi bị Admin khóa', $results);
        assert_a02(
            ($userSessionAfterLockJson['data']['authenticated'] ?? null) === false,
            'HTTP phiên User bị khóa bị thu hồi ngay trên session.php thực tế',
            $results
        );

        $adminUnlock = send_http_json_request($port, 'POST', '/app/controller/user_status.php', ['id' => $httpUserId, 'status' => 1], $adminCookies, $adminCsrf);
        assert_http_envelope($adminUnlock, 200, true, 'HTTP Admin mở khóa user tạm thành công', $results);

        $adminDelete = send_http_json_request($port, 'DELETE', '/app/controller/users.php?id=' . $httpUserId, null, $adminCookies, $adminCsrf);
        assert_http_envelope($adminDelete, 200, true, 'HTTP Admin xóa user tạm không có giao dịch thành công', $results);
    } finally {
        stop_temp_http_server($serverHandle);
    }
}

/*
 * Execute end-to-end automated backend checks for T4-A02 (No1 forgot password + No12 user management).
 */
function run_a02_checks(): void
{
    $results = [];
    $pdo = connect_test_db();
    $pdo2 = connect_test_db();
    $pdo->exec('SET SESSION innodb_lock_wait_timeout = 1');
    $pdo2->exec('SET SESSION innodb_lock_wait_timeout = 1');

    $countsBefore = snapshot_table_counts($pdo);

    $model = new UserModel($pdo);
    $model2 = new UserModel($pdo2);
    $forgotController = new ForgotPasswordController($model);
    $userController = new UserController($model);
    $statusController = new UserStatusController($model);
    $resetController = new UserResetPasswordController($model);
    $resetController2 = new UserResetPasswordController($model2);

    $suffix = bin2hex(random_bytes(4));
    $createdUserIds = [];
    $createdAdminIds = [];
    $createdDeviceIds = [];
    $createdTransactionIds = [];
    $createdAvatarPaths = [];
    $avatarDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'final-api' . DIRECTORY_SEPARATOR . 'web' . DIRECTORY_SEPARATOR . 'avatar';
    $originalSession = $_SESSION ?? [];

    try {
        if (!is_dir($avatarDir)) {
            mkdir($avatarDir, 0775, true);
        }

        // Prepare isolated temporary users across all 3 statuses (0, 1, 2) and special LIKE characters.
        $activeEmail = "a02.active.{$suffix}@example.com";
        $inactiveEmail = "a02.inactive.{$suffix}@example.com";
        $lockedEmail = "a02.locked.{$suffix}@example.com";
        $likeEmail = "a02.like.{$suffix}@example.com";
        $oldPassword = 'OldPass123';

        $activeId = insert_temp_user($pdo, $activeEmail, "Nguyễn A02 {$suffix}", $oldPassword, 1);
        $inactiveId = insert_temp_user($pdo, $inactiveEmail, "Chưa Kích Hoạt {$suffix}", $oldPassword, 0);
        $lockedId = insert_temp_user($pdo, $lockedEmail, "Bị Khóa {$suffix}", $oldPassword, 2);
        $likeId = insert_temp_user($pdo, $likeEmail, "Giáo viên 100%_! {$suffix}", $oldPassword, 1);
        $createdUserIds = [$activeId, $inactiveId, $lockedId, $likeId];

        // 1. No1 Forgot Password: validation, neutral message, active-only flag, no mail, rate limit 5/10m -> 429.
        $_SESSION['forgot_password_attempts'] = [];
        assert_api_error(static fn () => $forgotController->submit(['email' => '   ']), 422, 'Quên mật khẩu từ chối email trống', $results, 'email');
        assert_api_error(static fn () => $forgotController->submit(['email' => 'not-an-email']), 422, 'Quên mật khẩu từ chối email sai định dạng', $results, 'email');
        assert_api_error(static fn () => $forgotController->submit(['email' => $activeEmail, 'extra' => 1]), 422, 'Quên mật khẩu từ chối trường ngoài hợp đồng', $results, 'extra');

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

        assert_api_error(
            static fn () => $forgotController->submit(['email' => $activeEmail], $baseTime + 50),
            429,
            'Quên mật khẩu chặn lần thứ 6 trong 10 phút cùng phiên',
            $results,
            null,
            'Vui lòng thử lại sau.'
        );

        $respAfterWindow = $forgotController->submit(['email' => $activeEmail], $baseTime + 601);
        assert_a02($respAfterWindow['message'] === FORGOT_PASSWORD_GENERIC_MESSAGE, 'Quên mật khẩu cho phép gửi lại sau khi qua cửa sổ 10 phút', $results);

        // 2. No12 Users List & Detail: filters, Unicode + LIKE escaping, empty list, last page, same-timestamp tie-break.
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

        $emptySearch = $userController->index(['q' => 'khong-ton-tai-' . $suffix]);
        assert_a02(
            $emptySearch['data']['items'] === []
            && $emptySearch['data']['pagination']['total'] === 0
            && $emptySearch['data']['pagination']['total_pages'] === 1,
            'Danh sách rỗng trả items=[] với total=0 và total_pages=1',
            $results
        );

        // Insert 12 isolated users with a dedicated tag; 3 of them share the exact same created timestamp for tie-break testing.
        $pageTag = 'pg' . $suffix;
        $sameTimestamp = '2026-12-23 10:00:00';
        $tieIds = [];
        for ($index = 1; $index <= 12; $index++) {
            $createdAt = $index >= 10 ? $sameTimestamp : sprintf('2026-12-22 09:%02d:00', $index);
            $uid = insert_temp_user(
                $pdo,
                "a02.{$pageTag}.{$index}@example.com",
                "Phân Trang {$pageTag} {$index}",
                $oldPassword,
                1,
                '',
                0,
                $createdAt
            );
            $createdUserIds[] = $uid;
            if ($index >= 10) {
                $tieIds[] = $uid;
            }
        }

        $page1Resp = $userController->index(['q' => $pageTag, 'page' => '1', 'per_page' => '10']);
        $page2Resp = $userController->index(['q' => $pageTag, 'page' => '2', 'per_page' => '10']);
        $expectedTopThreeIds = array_reverse($tieIds);
        $actualTopThreeIds = array_map(static fn (array $item): int => $item['id'], array_slice($page1Resp['data']['items'], 0, 3));

        assert_a02(
            $page1Resp['data']['pagination']['total'] === 12
            && $page1Resp['data']['pagination']['total_pages'] === 2
            && count($page1Resp['data']['items']) === 10
            && count($page2Resp['data']['items']) === 2
            && $page2Resp['data']['pagination']['page'] === 2,
            'Phân trang trang cuối trả đúng 2 bản ghi còn lại (total=12, total_pages=2)',
            $results
        );
        assert_a02(
            $actualTopThreeIds === $expectedTopThreeIds,
            'Sắp xếp khi trùng thời gian đăng ký bảo đảm thứ tự id DESC ổn định',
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

        assert_api_error(static fn () => $userController->index(['per_page' => '15']), 422, 'Từ chối per_page ngoài danh sách 10/20', $results, 'per_page');
        assert_api_error(static fn () => $userController->index(['status' => '9']), 422, 'Từ chối bộ lọc status ngoài 0/1/2', $results, 'status');
        assert_api_error(static fn () => $userController->index(['unknown_key' => '1']), 422, 'Từ chối tham số truy vấn không hỗ trợ ở users.php', $results, 'query');
        assert_api_error(static fn () => $userController->show(['id' => '999999999']), 404, 'Chi tiết user không tồn tại trả 404', $results);

        // 3. Lock / Unlock (user_status.php) + immediate session revocation through require_user($pdo).
        $established = auth_establish_user_session([
            'id' => $activeId,
            'email' => $activeEmail,
            'name' => "Nguyễn A02 {$suffix}",
            'avatar' => '',
            'status' => 1,
        ]);
        assert_a02($established['id'] === $activeId, 'Thiết lập phiên user hoạt động trước khi khóa', $results);
        assert_a02(require_user($pdo)['id'] === $activeId, 'Phiên user hoạt động hợp lệ trước khi bị khóa', $results);

        $lockResp = $statusController->updateStatus(['id' => $activeId, 'status' => 2]);
        assert_a02($lockResp['data']['status'] === 2, 'Khóa tài khoản hoạt động chuyển status từ 1 sang 2', $results);

        assert_api_error(static fn () => require_user($pdo), 403, 'Phiên user vừa bị khóa bị thu hồi ngay ở yêu cầu kế tiếp', $results);
        assert_a02(!isset($_SESSION['user']), 'Phiên user bị khóa đã được xóa sạch khỏi session', $results);

        assert_api_error(static fn () => $statusController->updateStatus(['id' => $activeId, 'status' => 2]), 409, 'Khóa lặp tài khoản đã bị khóa trả xung đột 409', $results);
        assert_api_error(static fn () => $statusController->updateStatus(['id' => $inactiveId, 'status' => 1]), 409, 'Chặn mở khóa/kích hoạt tài khoản chưa kích hoạt (status = 0)', $results);

        $unlockResp = $statusController->updateStatus(['id' => $activeId, 'status' => 1]);
        assert_a02($unlockResp['data']['status'] === 1, 'Mở khóa tài khoản bị khóa chuyển status từ 2 sang 1', $results);

        // 4. Delete User: FK verification, isolated open/returned loan history, concurrent borrow-vs-delete race, and avatar cleanup matrix.
        $fkRule = $pdo->query(
            "SELECT DELETE_RULE FROM INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS "
            . "WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'fk_transactions_user' LIMIT 1"
        )->fetchColumn();
        assert_a02($fkRule === 'RESTRICT', 'Khóa ngoại fk_transactions_user trên bảng transactions bật ON DELETE RESTRICT', $results);

        $classroomId = (int) $pdo->query('SELECT id FROM classrooms ORDER BY id ASC LIMIT 1')->fetchColumn();
        $tempDeviceId = insert_temp_device($pdo, $suffix);
        $createdDeviceIds[] = $tempDeviceId;

        $isoOpenLoanUserId = insert_temp_user($pdo, "a02.iso.open.{$suffix}@example.com", "Mượn Mở {$suffix}", $oldPassword, 1);
        $isoReturnedUserId = insert_temp_user($pdo, "a02.iso.ret.{$suffix}@example.com", "Lịch Sử Đã Trả {$suffix}", $oldPassword, 1);
        $raceDeleteUserId = insert_temp_user($pdo, "a02.race.del.{$suffix}@example.com", "Đua Mượn Xóa {$suffix}", $oldPassword, 1);
        $createdUserIds[] = $isoOpenLoanUserId;
        $createdUserIds[] = $isoReturnedUserId;
        $createdUserIds[] = $raceDeleteUserId;

        $createdTransactionIds[] = insert_temp_transaction($pdo, $tempDeviceId, $isoOpenLoanUserId, $classroomId, null);
        $createdTransactionIds[] = insert_temp_transaction($pdo, $tempDeviceId, $isoReturnedUserId, $classroomId, '2026-12-20 11:30:00');

        assert_api_error(
            static fn () => $userController->destroy(['id' => (string) $isoOpenLoanUserId]),
            409,
            'Chặn xóa user đang mượn thiết bị (dữ liệu thử độc lập)',
            $results,
            null,
            'User đang mượn thiết bị, không thể xóa.'
        );
        assert_a02($model->findListItemById($isoOpenLoanUserId) !== null, 'User đang mượn vẫn còn nguyên trong DB sau khi bị chặn xóa', $results);

        assert_api_error(
            static fn () => $userController->destroy(['id' => (string) $isoReturnedUserId]),
            409,
            'Chặn xóa user có lịch sử mượn đã trả (dữ liệu thử độc lập)',
            $results,
            null,
            'User đã có lịch sử mượn thiết bị, chỉ được khóa và không thể xóa.'
        );
        assert_a02($model->findListItemById($isoReturnedUserId) !== null, 'User có lịch sử đã trả vẫn còn nguyên trong DB sau khi bị chặn xóa', $results);

        // Concurrent borrow INSERT on connection #2 while Admin attempts DELETE on connection #1.
        $tempDeviceRaceId = insert_temp_device($pdo, 'r' . substr($suffix, 1));
        $createdDeviceIds[] = $tempDeviceRaceId;
        $pdo2->beginTransaction();
        try {
            $raceTxId = insert_temp_transaction($pdo2, $tempDeviceRaceId, $raceDeleteUserId, $classroomId, null);
            $createdTransactionIds[] = $raceTxId;

            assert_api_error(
                static fn () => $userController->destroy(['id' => (string) $raceDeleteUserId]),
                409,
                'Race condition phát sinh giao dịch mượn đồng thời với DELETE bị chặn 409',
                $results
            );
            $pdo2->commit();
        } catch (Throwable $raceException) {
            if ($pdo2->inTransaction()) {
                $pdo2->rollBack();
            }
            throw $raceException;
        }
        assert_a02($model->findListItemById($raceDeleteUserId) !== null, 'User phát sinh giao dịch đồng thời không bị xóa mất sau race condition', $results);
        assert_api_error(
            static fn () => $userController->destroy(['id' => (string) $raceDeleteUserId]),
            409,
            'Thử xóa lại user sau khi giao dịch mượn đồng thời commit vẫn bị chặn 409',
            $results
        );

        // Avatar cleanup exhaustive matrix: none, protected, kept (shared generated file), removed, missing, false->pending, throw->pending.
        $sharedGenAvatar = bin2hex(random_bytes(16)) . '.png';
        $sharedGenPath = $avatarDir . DIRECTORY_SEPARATOR . $sharedGenAvatar;
        file_put_contents($sharedGenPath, 'shared-generated-avatar');
        $createdAvatarPaths[] = $sharedGenPath;

        $pendingFalseAvatar = bin2hex(random_bytes(16)) . '.png';
        $pendingFalsePath = $avatarDir . DIRECTORY_SEPARATOR . $pendingFalseAvatar;
        file_put_contents($pendingFalsePath, 'pending-false-avatar');
        $createdAvatarPaths[] = $pendingFalsePath;

        $pendingThrowAvatar = bin2hex(random_bytes(16)) . '.png';
        $pendingThrowPath = $avatarDir . DIRECTORY_SEPARATOR . $pendingThrowAvatar;
        file_put_contents($pendingThrowPath, 'pending-throw-avatar');
        $createdAvatarPaths[] = $pendingThrowPath;

        $missingGenAvatar = bin2hex(random_bytes(16)) . '.png';

        $delShared1Id = insert_temp_user($pdo, "a02.sh1.{$suffix}@example.com", "Avatar Chung 1 {$suffix}", $oldPassword, 0, $sharedGenAvatar);
        $delShared2Id = insert_temp_user($pdo, "a02.sh2.{$suffix}@example.com", "Avatar Chung 2 {$suffix}", $oldPassword, 0, $sharedGenAvatar);
        $delSeedId = insert_temp_user($pdo, "a02.seed.{$suffix}@example.com", "Avatar Seed {$suffix}", $oldPassword, 0, 'seed-user-02.png');
        $delMissingId = insert_temp_user($pdo, "a02.miss.{$suffix}@example.com", "Avatar Thiếu Tệp {$suffix}", $oldPassword, 0, $missingGenAvatar);
        $delFalseId = insert_temp_user($pdo, "a02.false.{$suffix}@example.com", "Avatar Trả False {$suffix}", $oldPassword, 0, $pendingFalseAvatar);
        $delThrowId = insert_temp_user($pdo, "a02.throw.{$suffix}@example.com", "Avatar Ném Lỗi {$suffix}", $oldPassword, 0, $pendingThrowAvatar);
        array_push($createdUserIds, $delShared1Id, $delShared2Id, $delSeedId, $delMissingId, $delFalseId, $delThrowId);

        $unreferencedMissingAvatar = bin2hex(random_bytes(16)) . '.png';
        $unreferencedFalseAvatar = bin2hex(random_bytes(16)) . '.png';

        assert_a02(user_cleanup_avatar_after_delete('', $model)['status'] === 'none', 'Cleanup avatar rỗng trả trạng thái none', $results);
        assert_a02(user_cleanup_avatar_after_delete('seed-user-02.png', $model)['status'] === 'protected', 'Cleanup ảnh seed trả trạng thái protected', $results);
        assert_a02(user_cleanup_avatar_after_delete($sharedGenAvatar, $model)['status'] === 'kept', 'Cleanup avatar đang được user khác tham chiếu trả trạng thái kept', $results);
        assert_a02(user_cleanup_avatar_after_delete($unreferencedMissingAvatar, $model)['status'] === 'missing', 'Cleanup tệp avatar không tồn tại trên đĩa trả trạng thái missing (không báo nhầm removed)', $results);
        assert_a02(
            user_cleanup_avatar_after_delete($unreferencedFalseAvatar, $model, static fn (): bool => false)['status'] === 'pending',
            'Cleanup avatar khi hàm xóa trả false phản ánh đúng trạng thái pending',
            $results
        );

        $respShared1 = $userController->destroy(['id' => (string) $delShared1Id]);
        assert_a02(
            $respShared1['status'] === 200 && is_file($sharedGenPath),
            'Xóa user 1 dùng chung avatar sinh ngẫu nhiên giữ nguyên tệp cho user 2',
            $results
        );

        $respShared2 = $userController->destroy(['id' => (string) $delShared2Id]);
        assert_a02(
            $respShared2['status'] === 200 && !is_file($sharedGenPath),
            'Xóa user cuối cùng tham chiếu avatar sinh ngẫu nhiên dọn sạch tệp',
            $results
        );

        $seedAvatarPath = $avatarDir . DIRECTORY_SEPARATOR . 'seed-user-02.png';
        $seedExistedBefore = is_file($seedAvatarPath);
        $respSeed = $userController->destroy(['id' => (string) $delSeedId]);
        assert_a02(
            $respSeed['status'] === 200 && (!$seedExistedBefore || is_file($seedAvatarPath)),
            'Xóa user dùng ảnh seed không xóa tệp ảnh mẫu',
            $results
        );

        $respMissing = $userController->destroy(['id' => (string) $delMissingId]);
        assert_a02($respMissing['status'] === 200 && $respMissing['data'] === null, 'Xóa user có avatar không tồn tại trên đĩa vẫn trả 200', $results);

        $respFalse = $userController->destroy(['id' => (string) $delFalseId], static fn (): bool => false);
        assert_a02(
            $respFalse['status'] === 202 && ($respFalse['data']['cleanup'] ?? null) === 'pending',
            'Xóa user khi callback xóa avatar trả false trả HTTP 202 cleanup=pending',
            $results
        );

        $respThrow = $userController->destroy(
            ['id' => (string) $delThrowId],
            static function (): string {
                throw new RuntimeException('Simulated unlink failure.');
            }
        );
        assert_a02(
            $respThrow['status'] === 202 && ($respThrow['data']['cleanup'] ?? null) === 'pending',
            'Xóa user khi callback xóa avatar ném ngoại lệ trả HTTP 202 cleanup=pending',
            $results
        );

        assert_api_error(static fn () => $userController->destroy(['id' => (string) $delShared1Id]), 404, 'Xóa lại user đã bị xóa trả 404', $results);

        // 5. Reset Password: 10-char format, mail-failure rollback (502), post-mail commit failure (500 + rollback), and real 2-connection concurrency (409).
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
            $rowAfterFail !== false && $rowAfterFail['password'] === $hashBeforeFail && (int) $rowAfterFail['reset_requested'] === 1,
            'Rollback thực tế trong DB giữ nguyên password_hash cũ và cờ reset_requested = 1 khi gửi mail lỗi',
            $results
        );

        // Post-mail commit failure: mail succeeded, DB commit fails -> rolls back safely, preserves reset_requested=1, throws 500 without leaking password.
        $commitFailPassword = 'CommitF99x';
        try {
            $model->resetPasswordWithMailer(
                $activeId,
                $commitFailPassword,
                static fn (): array => ['ok' => true, 'error_code' => null, 'message' => 'OK'],
                static function (): bool {
                    throw new PDOException('Simulated commit failure.');
                }
            );
            throw new RuntimeException('LỖI: Không ném ApiException khi commit sau gửi mail thất bại.');
        } catch (ApiException $exception) {
            assert_a02(
                $exception->status === 500 && !str_contains($exception->getMessage(), $commitFailPassword),
                'Lỗi DB commit sau khi gửi email thành công báo HTTP 500 rõ ràng và không lộ mật khẩu',
                $results
            );
        }

        $rowAfterCommitFail = $pdo->query('SELECT password, reset_requested FROM users WHERE id = ' . $activeId)->fetch();
        assert_a02(
            $rowAfterCommitFail !== false
            && $rowAfterCommitFail['password'] === $hashBeforeFail
            && (int) $rowAfterCommitFail['reset_requested'] === 1,
            'Sau lỗi commit vẫn rollback an toàn và giữ reset_requested = 1 để quản trị viên cấp lại lần nữa',
            $results
        );

        // A COMMIT can succeed even when PHP loses its acknowledgement. Do not
        // tell the administrator the old password/reset flag were certainly restored.
        $uncertainPassword = 'Uncertain9';
        try {
            $model->resetPasswordWithMailer(
                $activeId,
                $uncertainPassword,
                static fn (): array => ['ok' => true],
                static function () use ($pdo): bool {
                    $pdo->commit();
                    throw new PDOException('Simulated lost COMMIT acknowledgement.');
                }
            );
            throw new RuntimeException('Expected uncertain reset COMMIT failure.');
        } catch (ApiException $exception) {
            assert_a02($exception->status === 500 && str_contains($exception->getMessage(), 'Chưa xác nhận'), 'Mất acknowledgement COMMIT reset báo kết quả chưa xác nhận thay vì khẳng định rollback', $results);
        }
        $uncertainRow = $pdo->query('SELECT password, reset_requested FROM users WHERE id = ' . $activeId)->fetch();
        assert_a02($uncertainRow !== false && (int) $uncertainRow['reset_requested'] === 0 && password_verify($uncertainPassword, $uncertainRow['password']), 'Reset đã COMMIT giữ mật khẩu/cờ thực tế khi mất acknowledgement', $results);
        $pdo->prepare('UPDATE users SET password = :password, reset_requested = 1 WHERE id = :id')->execute(['password' => $hashBeforeFail, 'id' => $activeId]);

        // Real 2-connection concurrency test: Admin 2 attempts reset on a separate PDO connection while Admin 1 holds FOR UPDATE.
        $admin2MailCalls = 0;
        $admin2BlockedWith409 = false;
        $capturedNewPassword = '';

        $resetOkResp = $resetController->reset(
            ['id' => $activeId],
            static function (string $toEmail, string $userName, string $tempPassword) use (
                &$capturedNewPassword,
                &$admin2MailCalls,
                &$admin2BlockedWith409,
                $resetController2,
                $activeId
            ): array {
                $capturedNewPassword = $tempPassword;

                try {
                    $resetController2->reset(
                        ['id' => $activeId],
                        static function () use (&$admin2MailCalls): array {
                            $admin2MailCalls += 1;
                            return ['ok' => true, 'error_code' => null, 'message' => 'OK'];
                        }
                    );
                } catch (ApiException $concurrentException) {
                    $admin2BlockedWith409 = ($concurrentException->status === 409);
                }

                return ['ok' => true, 'error_code' => null, 'message' => 'Đã gửi email thành công.'];
            }
        );

        assert_a02(
            $admin2BlockedWith409 && $admin2MailCalls === 0,
            'Concurrency 2 kết nối DB đồng thời: Admin thứ hai bị chặn 409 khi Admin thứ nhất đang giữ khóa FOR UPDATE và không gửi email trùng',
            $results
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
            static fn () => $resetController2->reset(
                ['id' => $activeId],
                static fn (): array => ['ok' => true, 'error_code' => null, 'message' => 'OK']
            ),
            409,
            'Admin thứ hai gọi lại sau khi Admin thứ nhất đã commit vẫn bị chặn 409',
            $results
        );

        // 6. Real HTTP end-to-end checks over loopback PHP built-in server.
        run_http_integration_checks($pdo, $suffix, $createdUserIds, $createdAdminIds, $results);
    } finally {
        $_SESSION = $originalSession;

        if ($pdo2->inTransaction()) {
            $pdo2->rollBack();
        }
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if ($createdTransactionIds !== []) {
            $placeholders = implode(', ', array_fill(0, count($createdTransactionIds), '?'));
            $pdo->prepare('DELETE FROM transactions WHERE id IN (' . $placeholders . ')')->execute($createdTransactionIds);
        }

        if ($createdDeviceIds !== []) {
            $placeholders = implode(', ', array_fill(0, count($createdDeviceIds), '?'));
            $pdo->prepare('DELETE FROM devices WHERE id IN (' . $placeholders . ')')->execute($createdDeviceIds);
        }

        if ($createdUserIds !== []) {
            $placeholders = implode(', ', array_fill(0, count($createdUserIds), '?'));
            $pdo->prepare('DELETE FROM users WHERE id IN (' . $placeholders . ')')->execute($createdUserIds);
        }

        if ($createdAdminIds !== []) {
            $placeholders = implode(', ', array_fill(0, count($createdAdminIds), '?'));
            $pdo->prepare('DELETE FROM admins WHERE id IN (' . $placeholders . ')')->execute($createdAdminIds);
        }

        foreach ($createdAvatarPaths as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    $countsAfter = snapshot_table_counts($pdo);
    assert_a02(
        $countsAfter === $countsBefore,
        'Dữ liệu thử nghiệm (users, admins, devices, transactions) và ảnh tạm được dọn sạch hoàn toàn về trạng thái ban đầu',
        $results
    );

    foreach ($results as $line) {
        echo $line . PHP_EOL;
    }
    echo 'Hoàn tất xác minh ' . count($results) . ' kiểm tra tự động cho T4-A02 (Quên mật khẩu, Quản lý user, Concurrency & HTTP thực tế).' . PHP_EOL;
}

run_a02_checks();
