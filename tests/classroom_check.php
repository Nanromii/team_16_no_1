<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Tập lệnh kiểm thử này chỉ được phép chạy từ dòng lệnh.';
    exit(1);
}

$apiRoot = isset($argv[1]) ? realpath($argv[1]) : realpath(__DIR__ . '/../final-api');
if ($apiRoot === false) {
    throw new RuntimeException('API root không tồn tại.');
}
require_once $apiRoot . '/app/common/auth.php';
require_once $apiRoot . '/app/controller/classrooms.php';
// CLI fixtures deliberately choose fresh IDs; HTTP still uses A01 strict mode.
ini_set('session.use_strict_mode', '0');

$tests = 0;

function check(bool $condition, string $label): void
{
    global $tests;
    if (!$condition) {
        throw new RuntimeException('LỖI: ' . $label);
    }
    ++$tests;
    echo 'ĐẠT: ' . $label . PHP_EOL;
}

function open_test_pdo(): PDO
{
    $dsn = getenv('NO1_TEST_DSN');
    $baseUrl = getenv('NO1_TEST_BASE_URL');
    if ($dsn === false || $dsn === '' || $baseUrl === false || $baseUrl === '') {
        throw new RuntimeException(
            'Cần NO1_TEST_DSN và NO1_TEST_BASE_URL tường minh; không dùng DB/default URL.'
        );
    }
    $user = getenv('NO1_TEST_USER') ?: 'root';
    $pass = getenv('NO1_TEST_PASS') ?: '';

    return new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ]);
}

function classroom_request(
    string $method,
    array $query = [],
    ?string $sessionId = null,
    ?string $csrf = null
): array {
    $baseUrl = getenv('NO1_TEST_BASE_URL');
    if ($baseUrl === false || $baseUrl === '') {
        throw new RuntimeException('Cần NO1_TEST_BASE_URL tường minh.');
    }
    $url = $baseUrl;
    if ($query !== []) {
        $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    $headers = ['Accept: application/json'];
    if ($sessionId !== null) {
        $headers[] = 'Cookie: PHPSESSID=' . $sessionId;
    }
    if ($csrf !== null) {
        $headers[] = 'X-CSRF-Token: ' . $csrf;
    }

    $context = stream_context_create([
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'ignore_errors' => true,
            'timeout' => 10,
        ],
    ]);
    $body = @file_get_contents($url, false, $context);
    if ($body === false) {
        throw new RuntimeException('Không thể gọi classroom API.');
    }

    $status = 0;
    foreach ($http_response_header ?? [] as $line) {
        if (preg_match('/^HTTP\/\S+\s+([0-9]{3})/', $line, $match) === 1) {
            $status = (int) $match[1];
        }
    }

    $headers = [];
    foreach ($http_response_header ?? [] as $line) {
        if (str_contains($line, ':')) {
            [$name, $value] = explode(':', $line, 2);
            $headers[strtolower(trim($name))] = trim($value);
        }
    }

    if ($body === '' && $status === 204) {
        return ['status' => $status, 'json' => null, 'headers' => $headers];
    }

    $json = json_decode($body, true);
    if (!is_array($json)) {
        throw new RuntimeException('API không trả JSON hợp lệ.');
    }

    return ['status' => $status, 'json' => $json, 'headers' => $headers];
}

function create_session_fixture(string $sessionId, string $role, string $token): void
{
    session_id($sessionId);
    if (!session_start()) {
        throw new RuntimeException('Không thể mở session fixture.');
    }
    $_SESSION = [];
    $_SESSION[$role] = [
        'id' => 1,
        'logged_in_at' => '2026-12-18 20:00:00',
    ];
    $_SESSION['csrf_token'] = $token;
    session_write_close();
}

function destroy_session_fixture(string $sessionId): void
{
    $path = session_save_path();
    if ($path === '') {
        $path = sys_get_temp_dir();
    }
    $file = rtrim($path, '/\\') . DIRECTORY_SEPARATOR . 'sess_' . $sessionId;
    if (is_file($file)) {
        unlink($file);
    }
}

function insert_classroom(PDO $db, string $name, string $building, string $description, string $avatar): int
{
    $statement = $db->prepare(
        'INSERT INTO classrooms (name, building, description, avatar) '
        . 'VALUES (:name, :building, :description, :avatar)'
    );
    $statement->execute([
        'name' => $name,
        'building' => $building,
        'description' => $description,
        'avatar' => $avatar,
    ]);

    return (int) $db->lastInsertId();
}

function create_avatar_file(string $filename): string
{
    global $apiRoot;
    $path = $apiRoot . DIRECTORY_SEPARATOR . 'web' . DIRECTORY_SEPARATOR . 'avatar'
        . DIRECTORY_SEPARATOR . $filename;

    if (is_file($path)) {
        throw new RuntimeException('Avatar fixture trùng tên; hãy chạy lại với namespace mới.');
    }
    if (file_put_contents($path, 'fixture') === false) {
        throw new RuntimeException('Không thể tạo avatar fixture.');
    }

    return $path;
}

function insert_user(PDO $db, string $email, string $avatar): int
{
    $statement = $db->prepare(
        'INSERT INTO users (email, password, name, avatar, introduction) '
        . 'VALUES (:email, :password, :name, :avatar, :introduction)'
    );
    $statement->execute([
        'email' => $email,
        'password' => 'fixture',
        'name' => 'B02 fixture',
        'avatar' => $avatar,
        'introduction' => '',
    ]);
    return (int) $db->lastInsertId();
}

$db = open_test_pdo();
$db->exec("SET time_zone = '+07:00'");
$runId = bin2hex(random_bytes(8));
$namespace = 'B02 test ' . $runId;
$adminSession = 'b02admin' . $runId;
$userSession = 'b02user' . $runId;
$adminToken = str_repeat('a', 64);
$userToken = str_repeat('b', 64);
$deleteAvatar = substr(hash('sha256', $runId . 'delete'), 0, 32) . '.png';
$sharedAvatar = substr(hash('sha256', $runId . 'shared'), 0, 32) . '.png';
$userAvatar = substr(hash('sha256', $runId . 'user'), 0, 32) . '.png';
$queryAvatar = substr(hash('sha256', $runId . 'query'), 0, 32) . '.png';
$raceAvatar = substr(hash('sha256', $runId . 'race'), 0, 32) . '.png';
$tempIds = [];
$tempFiles = [];
$tempUserIds = [];
$tempTriggers = [];
$tempTransactionClassroomIds = [];

try {
    create_session_fixture($adminSession, 'admin', $adminToken);
    create_session_fixture($userSession, 'user', $userToken);

    $default = classroom_request('GET', [], $adminSession);
    check(
        $default['status'] === 200
            && count($default['json']['data']['items']) === 10
            && $default['json']['data']['pagination']['page'] === 1
            && $default['json']['data']['pagination']['per_page'] === 10,
        'Danh sách default trả 10 phòng, page 1, per_page 10'
    );

    $seedCount = (int) $db->query('SELECT COUNT(*) FROM classrooms')->fetchColumn();
    check(
        $default['json']['data']['pagination']['total'] === $seedCount
            && $default['json']['data']['pagination']['total_pages'] === max(1, (int) ceil($seedCount / 10)),
        'Tổng và total_pages đúng trước LIMIT'
    );

    $page2 = classroom_request('GET', ['page' => 2, 'per_page' => 10], $adminSession);
    check(
        $page2['status'] === 200
            && count($page2['json']['data']['items']) === min(10, max(0, $seedCount - 10)),
        'Trang 2 có đúng số dòng theo seed'
    );
    $page2Expected = $db->query(
        'SELECT id FROM classrooms ORDER BY id DESC LIMIT 10 OFFSET 10'
    )->fetchColumn();
    check(
        $page2['json']['data']['items'][0]['id'] === (int) $page2Expected,
        'Trang 2 giữ thứ tự id DESC và STT offset'
    );

    $page3 = classroom_request('GET', ['page' => 3, 'per_page' => 10], $adminSession);
    check(
        $page3['status'] === 200
            && count($page3['json']['data']['items']) === max(0, $seedCount - 20),
        'Trang 3 có đúng số dòng còn lại'
    );

    $per20 = classroom_request('GET', ['per_page' => 20], $adminSession);
    check(
        $per20['status'] === 200
            && count($per20['json']['data']['items']) === min(20, $seedCount),
        'Chọn 20 dòng trả đúng số phòng'
    );
    $per20Page2 = classroom_request('GET', ['page' => 2, 'per_page' => 20], $adminSession);
    check(
        $per20Page2['status'] === 200
            && count($per20Page2['json']['data']['items']) === max(0, $seedCount - 20),
        'Trang 2 với 20 dòng trả đúng số còn lại'
    );

    $combined = classroom_request(
        'GET',
        ['building' => 'A5', 'q' => '01', 'page' => 1, 'per_page' => 10],
        $adminSession
    );
    check(
        $combined['status'] === 200
            && count($combined['json']['data']['items']) === 1
            && $combined['json']['data']['items'][0]['id'] === 1,
        'Lọc building + q trả đúng phòng'
    );

    $detail = classroom_request('GET', ['id' => 1], $adminSession);
    check(
        $detail['status'] === 200
            && array_keys($detail['json']['data']) === [
                'id', 'name', 'building', 'description', 'avatar',
            ],
        'GET id trả phòng public đúng shape'
    );

    $tempIds[] = insert_classroom(
        $db,
        $namespace . ' Unicode Phòng thử',
        'A5',
        'Mô tả only',
        'seed-classroom-01.png'
    );
    $tempIds[] = insert_classroom(
        $db,
        $namespace . ' Description T3',
        'T3',
        'Mô tả only',
        'seed-classroom-02.png'
    );
    $tempIds[] = insert_classroom(
        $db,
        $namespace . ' Literal 100%_!',
        'A5',
        'Literal description',
        'seed-classroom-03.png'
    );

    $descriptionOnly = classroom_request(
        'GET',
        ['building' => 'A5', 'q' => 'Mô tả only'],
        $adminSession
    );
    check(
        $descriptionOnly['status'] === 200
            && count($descriptionOnly['json']['data']['items']) === 1
            && $descriptionOnly['json']['data']['items'][0]['building'] === 'A5',
        'Kết hợp tòa + mô tả dùng AND và OR đúng'
    );

    $emptyQ = classroom_request('GET', ['q' => ''], $adminSession);
    check(
        $emptyQ['status'] === 200
            && count($emptyQ['json']['data']['items']) === 10,
        'q rỗng không lọc dữ liệu'
    );

    $unicode = classroom_request('GET', ['q' => 'Phòng thử'], $adminSession);
    check(
        $unicode['status'] === 200
            && count($unicode['json']['data']['items']) === 1
            && $unicode['json']['data']['items'][0]['name'] === $namespace . ' Unicode Phòng thử',
        'Tìm Unicode theo name'
    );

    $none = classroom_request('GET', ['q' => 'B02-no-result'], $adminSession);
    check(
        $none['status'] === 200
            && $none['json']['data']['items'] === [],
        'Không có kết quả trả items rỗng'
    );

    $literal = classroom_request('GET', ['q' => '100%_!'], $adminSession);
    check(
        $literal['status'] === 200
            && count($literal['json']['data']['items']) === 1
            && $literal['json']['data']['items'][0]['name'] === $namespace . ' Literal 100%_!',
        'Ký tự %, _, ! được tìm literal'
    );

    $invalidBuilding = classroom_request('GET', ['building' => 'X9'], $adminSession);
    check($invalidBuilding['status'] === 422, 'building ngoài allowlist trả 422');

    $arrayQ = classroom_request('GET', ['q' => ['x']], $adminSession);
    check($arrayQ['status'] === 422, 'q array trả 422');

    $perPage5 = classroom_request('GET', ['per_page' => 5], $adminSession);
    check($perPage5['status'] === 422, 'per_page 5 trả 422');

    $perPage100 = classroom_request('GET', ['per_page' => 100], $adminSession);
    check($perPage100['status'] === 422, 'per_page 100 trả 422');

    $page0 = classroom_request('GET', ['page' => 0], $adminSession);
    check($page0['status'] === 422, 'page 0 trả 422');

    $pageFloat = classroom_request('GET', ['page' => 1.5], $adminSession);
    check($pageFloat['status'] === 422, 'page float trả 422');

    $pageArray = classroom_request('GET', ['page' => ['1']], $adminSession);
    check($pageArray['status'] === 422, 'page array trả 422');

    $idArray = classroom_request('GET', ['id' => ['1']], $adminSession);
    check($idArray['status'] === 422, 'id array trả 422');

    $id0 = classroom_request('GET', ['id' => 0], $adminSession);
    check($id0['status'] === 422, 'id 0 trả 422');

    $idFloat = classroom_request('GET', ['id' => 1.5], $adminSession);
    check($idFloat['status'] === 422, 'id float trả 422');

    $page100 = classroom_request('GET', ['page' => 100], $adminSession);
    check(
        $page100['status'] === 200
            && $page100['json']['data']['pagination']['page'] === 100
            && $page100['json']['data']['items'] === [],
        'GET page=100 giữ nguyên page và trả danh sách rỗng'
    );

    $unsupportedList = classroom_request(
        'GET',
        ['unsupported' => 'x'],
        $adminSession
    );
    check($unsupportedList['status'] === 422, 'GET list query lạ trả 422');

    $unsupportedDetail = classroom_request(
        'GET',
        ['id' => 1, 'building' => 'A5'],
        $adminSession
    );
    check($unsupportedDetail['status'] === 422, 'GET detail query ngoài mode trả 422');

    $qLong = classroom_request('GET', ['q' => str_repeat('x', 101)], $adminSession);
    check($qLong['status'] === 422, 'q dài hơn 100 ký tự trả 422');

    $missingId = classroom_request('GET', ['id' => 999999], $adminSession);
    check($missingId['status'] === 404, 'ID đúng kiểu không tồn tại trả 404');

    $put = classroom_request('PUT', [], $adminSession, $adminToken);
    check(
        $put['status'] === 405
            && str_contains($put['json']['message'], 'HTTP method')
            && ($put['headers']['allow'] ?? '') === 'GET, DELETE, POST',
        'PUT sai method trả 405 và Allow header gồm POST của No3'
    );

    $options = classroom_request('OPTIONS');
    check(
        $options['status'] === 204
            && $options['json'] === null,
        'OPTIONS trả 204 với body rỗng'
    );

    $noSession = classroom_request('GET');
    check($noSession['status'] === 403, 'Không session bị chặn 403');

    $userRole = classroom_request('GET', [], $userSession);
    check($userRole['status'] === 403, 'Phiên user bị chặn quyền admin 403');

    // Verify that HTTP sees this exact disposable DB before sending any DELETE.
    $queryDeleteId = insert_classroom(
        $db,
        $namespace . ' Query DELETE',
        'A5',
        'Query fixture',
        $queryAvatar
    );
    $tempIds[] = $queryDeleteId;
    $queryDeletePath = create_avatar_file($queryAvatar);
    $tempFiles[] = $queryDeletePath;
    $marker = classroom_request('GET', ['id' => $queryDeleteId], $adminSession);
    check(
        $marker['status'] === 200
            && $marker['json']['data']['name'] === $namespace . ' Query DELETE'
            && $marker['json']['data']['avatar'] === $queryAvatar,
        'API và CLI cùng thấy bản ghi riêng của lần chạy trước DELETE'
    );

    $csrfMissing = classroom_request('DELETE', ['id' => $queryDeleteId], $adminSession);
    check($csrfMissing['status'] === 403, 'DELETE thiếu CSRF trả 403');

    $csrfWrong = classroom_request(
        'DELETE',
        ['id' => $queryDeleteId],
        $adminSession,
        str_repeat('f', 64)
    );
    check($csrfWrong['status'] === 403, 'DELETE sai CSRF trả 403');

    $deleteMissing = classroom_request(
        'DELETE',
        ['id' => 999999],
        $adminSession,
        $adminToken
    );
    check($deleteMissing['status'] === 404, 'DELETE ID không tồn tại trả 404');

    $deleteIdArray = classroom_request(
        'DELETE',
        ['id' => ['1']],
        $adminSession,
        $adminToken
    );
    check($deleteIdArray['status'] === 422, 'DELETE id array trả 422');

    $deleteIdZero = classroom_request(
        'DELETE',
        ['id' => 0],
        $adminSession,
        $adminToken
    );
    check($deleteIdZero['status'] === 422, 'DELETE id 0 trả 422');

    $queryDelete = classroom_request(
        'DELETE',
        ['id' => $queryDeleteId, 'unsupported' => 'x'],
        $adminSession,
        $adminToken
    );
    clearstatcache(true, $queryDeletePath);
    check(
        $queryDelete['status'] === 422
            && (int) $db->query(
                'SELECT COUNT(*) FROM classrooms WHERE id = ' . (int) $queryDeleteId
            )->fetchColumn() === 1
            && is_file($queryDeletePath),
        'DELETE query lạ trả 422 và giữ DB/avatar'
    );

    $guestDelete = classroom_request(
        'DELETE',
        ['id' => $queryDeleteId],
        null,
        $adminToken
    );
    $userDelete = classroom_request(
        'DELETE',
        ['id' => $queryDeleteId],
        $userSession,
        $userToken
    );
    clearstatcache(true, $queryDeletePath);
    check(
        $guestDelete['status'] === 403
            && $userDelete['status'] === 403
            && (int) $db->query(
                'SELECT COUNT(*) FROM classrooms WHERE id = ' . (int) $queryDeleteId
            )->fetchColumn() === 1
            && is_file($queryDeletePath),
        'Guest/user DELETE trả 403 và giữ DB/avatar'
    );

    $history = classroom_request(
        'DELETE',
        ['id' => 1],
        $adminSession,
        $adminToken
    );
    $historyReturned = classroom_request(
        'DELETE',
        ['id' => 3],
        $adminSession,
        $adminToken
    );
    check(
        $history['status'] === 409
            && $history['json']['message'] === 'Phòng học đã có lịch sử mượn thiết bị, không thể xóa.'
            && $historyReturned['status'] === 409
            && $historyReturned['json']['message'] === $history['json']['message'],
        'Phòng đang mượn/đã trả đều trả 409 đúng message'
    );
    $historyCount = (int) $db->query(
        'SELECT COUNT(*) FROM classrooms WHERE id = 1'
    )->fetchColumn();
    check($historyCount === 1, 'DELETE 409 không thay đổi DB');

    $raceId = insert_classroom(
        $db,
        $namespace . ' FK Race',
        'A5',
        'FK race fixture',
        $raceAvatar
    );
    $tempIds[] = $raceId;
    $tempTransactionClassroomIds[] = $raceId;
    $racePath = create_avatar_file($raceAvatar);
    $tempFiles[] = $racePath;
    $deviceId = (int) $db->query(
        'SELECT d.id FROM devices d '
        . 'LEFT JOIN transactions t ON t.device_id = d.id AND t.returned_date IS NULL '
        . 'WHERE t.id IS NULL ORDER BY d.id LIMIT 1'
    )->fetchColumn();
    $userId = (int) $db->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn();
    $triggerName = 'b02race' . $runId;
    $tempTriggers[] = $triggerName;
    $db->exec(
        'CREATE TRIGGER `' . $triggerName . '` BEFORE DELETE ON classrooms '
        . 'FOR EACH ROW BEGIN '
        . 'IF OLD.id = ' . (int) $raceId . ' THEN '
        . 'INSERT INTO transactions '
        . '(device_id, user_id, classroom_id, start_transaction_plan, end_transaction_plan, borrow_note) '
        . 'VALUES (' . $deviceId . ', ' . $userId . ', OLD.id, NOW(), '
        . 'DATE_ADD(NOW(), INTERVAL 1 HOUR), \'\'); '
        . 'END IF; END'
    );
    $raceResponse = classroom_request(
        'DELETE',
        ['id' => $raceId],
        $adminSession,
        $adminToken
    );
    clearstatcache(true, $racePath);
    check(
        $raceResponse['status'] === 409
            && (int) $db->query(
                'SELECT COUNT(*) FROM classrooms WHERE id = ' . (int) $raceId
            )->fetchColumn() === 1
            && is_file($racePath),
        'Lịch sử phát sinh sau confirm/FK race trả 409 và giữ DB/avatar'
    );

    $deleteId = insert_classroom(
        $db,
        $namespace . ' Delete',
        'A5',
        'Delete fixture',
        $deleteAvatar
    );
    $tempIds[] = $deleteId;
    $deletePath = create_avatar_file($deleteAvatar);
    $tempFiles[] = $deletePath;
    $deleted = classroom_request(
        'DELETE',
        ['id' => $deleteId],
        $adminSession,
        $adminToken
    );
    $deleteStatement = $db->prepare(
        'SELECT COUNT(*) FROM classrooms WHERE id = :id'
    );
    $deleteStatement->execute(['id' => $deleteId]);
    $deleteCount = (int) $deleteStatement->fetchColumn() === 0;
    clearstatcache(true, $deletePath);
    check(
        $deleted['status'] === 200
            && $deleted['json']['data'] === null
            && $deleteCount
            && !is_file($deletePath),
        'DELETE hợp lệ trả 200/null, DB mất và avatar được dọn'
    );

    $userFixtureId = insert_user(
        $db,
        $runId . '@example.test',
        $userAvatar
    );
    $tempUserIds[] = $userFixtureId;
    $userRoomId = insert_classroom(
        $db,
        $namespace . ' User Avatar',
        'A5',
        'User shared avatar fixture',
        $userAvatar
    );
    $tempIds[] = $userRoomId;
    $userAvatarPath = create_avatar_file($userAvatar);
    $tempFiles[] = $userAvatarPath;
    $userAvatarResponse = classroom_request(
        'DELETE',
        ['id' => $userRoomId],
        $adminSession,
        $adminToken
    );
    clearstatcache(true, $userAvatarPath);
    check(
        $userAvatarResponse['status'] === 200
            && is_file($userAvatarPath)
            && (int) $db->query(
                'SELECT COUNT(*) FROM users WHERE id = ' . (int) $userFixtureId
            )->fetchColumn() === 1,
        'DELETE phòng giữ avatar còn user tham chiếu'
    );

    $invalidRoomId = insert_classroom(
        $db,
        $namespace . ' Invalid Avatar',
        'A5',
        'Invalid basename fixture',
        'seed-classroom-01.png'
    );
    $tempIds[] = $invalidRoomId;
    $invalidResponse = classroom_request(
        'DELETE',
        ['id' => $invalidRoomId],
        $adminSession,
        $adminToken
    );
    check(
        $invalidResponse['status'] === 200,
        'Basename không hợp lệ không được dọn'
    );

    $lookupFailureModel = new class {
        public function avatarIsReferenced(string $filename): bool
        {
            throw new RuntimeException('lookup failed');
        }
    };
    $lookupFailure = classroom_cleanup_after_delete(
        $deleteAvatar,
        $lookupFailureModel,
        static fn(string $filename): bool => true
    );
    check(
        $lookupFailure['status'] === 'pending',
        'Lỗi kiểm tra tham chiếu sau DELETE trả recovery pending'
    );

    $unlinkFailureModel = new class {
        public function avatarIsReferenced(string $filename): bool
        {
            return false;
        }
    };
    $unlinkFailure = classroom_cleanup_after_delete(
        $deleteAvatar,
        $unlinkFailureModel,
        static function (string $filename): bool {
            throw new RuntimeException('unlink failed');
        }
    );
    check(
        $unlinkFailure['status'] === 'pending',
        'Lỗi unlink sau DELETE trả recovery pending'
    );

    $protectedCallbackCalled = false;
    $protected = classroom_cleanup_after_delete(
        'seed-classroom-01.png',
        $unlinkFailureModel,
        static function (string $filename) use (&$protectedCallbackCalled): bool {
            $protectedCallbackCalled = true;
            return true;
        }
    );
    check(
        $protected['status'] === 'protected'
            && !$protectedCallbackCalled,
        'Basename seed/default không gọi cleanup'
    );

    $defaultProtected = classroom_cleanup_after_delete(
        '',
        $unlinkFailureModel,
        static fn(string $filename): bool => true
    );
    check(
        $defaultProtected['status'] === 'protected',
        'Avatar default rỗng không gọi cleanup'
    );

    $shared1 = insert_classroom(
        $db,
        $namespace . ' Shared 1',
        'A5',
        'Shared avatar fixture',
        $sharedAvatar
    );
    $shared2 = insert_classroom(
        $db,
        $namespace . ' Shared 2',
        'T3',
        'Shared avatar fixture',
        $sharedAvatar
    );
    $tempIds[] = $shared1;
    $tempIds[] = $shared2;
    $sharedPath = create_avatar_file($sharedAvatar);
    $tempFiles[] = $sharedPath;

    $sharedFirstResponse = classroom_request(
        'DELETE',
        ['id' => $shared1],
        $adminSession,
        $adminToken
    );
    clearstatcache(true, $sharedPath);
    $sharedAfterFirst = is_file($sharedPath);
    $sharedSecondResponse = classroom_request(
        'DELETE',
        ['id' => $shared2],
        $adminSession,
        $adminToken
    );
    clearstatcache(true, $sharedPath);
    check(
        $sharedFirstResponse['status'] === 200
            && $sharedSecondResponse['status'] === 200
            && $sharedAfterFirst
            && !is_file($sharedPath),
        'Avatar dùng chung được giữ tới phòng cuối cùng rồi dọn'
    );
} finally {
    foreach ($tempTriggers as $triggerName) {
        $db->exec('DROP TRIGGER IF EXISTS `' . $triggerName . '`');
    }
    foreach ($tempTransactionClassroomIds as $classroomId) {
        $db->exec(
            'DELETE FROM transactions WHERE classroom_id = '
            . (int) $classroomId
        );
    }
    foreach ($tempIds as $id) {
        $db->exec('DELETE FROM classrooms WHERE id = ' . (int) $id);
    }
    foreach ($tempUserIds as $id) {
        $db->exec('DELETE FROM users WHERE id = ' . (int) $id);
    }
    foreach ($tempFiles as $file) {
        clearstatcache(true, $file);
        if (is_file($file)) {
            unlink($file);
        }
    }
    destroy_session_fixture($adminSession);
    destroy_session_fixture($userSession);
}

if ($tests !== 52) {
    throw new RuntimeException("Kỳ vọng 52 kiểm tra, thực tế {$tests}.");
}

echo 'Hoàn tất: 52/52 kiểm tra classroom.' . PHP_EOL;
