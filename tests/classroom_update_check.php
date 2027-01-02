<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

function check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    ++$checks;
}

function open_test_pdo(): PDO
{
    $dsn = getenv('NO1_TEST_DSN');
    $baseUrl = getenv('NO1_TEST_BASE_URL');
    if ($dsn === false || $dsn === '' || $baseUrl === false || $baseUrl === '') {
        throw new RuntimeException('Cần NO1_TEST_DSN và NO1_TEST_BASE_URL tường minh.');
    }

    return new PDO($dsn, getenv('NO1_TEST_USER') ?: 'root', getenv('NO1_TEST_PASS') ?: '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ]);
}

function curl_request(
    array $session,
    array $query,
    array $fields,
    ?array $file = null,
    string $method = 'POST',
    string $path = 'classrooms.php'
): CurlHandle {
    $baseUrl = getenv('NO1_TEST_BASE_URL');
    $url = dirname($baseUrl) . '/' . $path;
    if ($query !== []) {
        $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }
    $handle = curl_init($url);
    $headers = ['Accept: application/json'];
    if (isset($session['token'])) {
        $headers[] = 'X-CSRF-Token: ' . $session['token'];
    }

    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_COOKIE => $session['cookie'] ?? '',
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_NOPROXY => '*',
    ]);

    if ($method === 'POST') {
        $post = [];
        foreach ($fields as $name => $value) {
            if (is_array($value)) {
                foreach ($value === [] ? [''] : $value as $index => $item) {
                    $post[$name . '[' . $index . ']'] = $item;
                }
            } else {
                $post[$name] = $value ?? '';
            }
        }
        if ($file !== null) {
            $post['avatar'] = new CURLFile($file['path'], $file['mime'], $file['name']);
        }
        curl_setopt($handle, CURLOPT_POSTFIELDS, $post);
    } else {
        curl_setopt($handle, CURLOPT_CUSTOMREQUEST, $method);
    }

    return $handle;
}

function raw_request(
    array $session,
    array $query,
    string $body,
    string $contentType,
    string $method = 'POST'
): CurlHandle {
    $baseUrl = getenv('NO1_TEST_BASE_URL');
    $url = dirname($baseUrl) . '/classrooms.php';
    if ($query !== []) {
        $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }
    $handle = curl_init($url);
    $headers = ['Accept: application/json', 'Content-Type: ' . $contentType];
    if (isset($session['token'])) {
        $headers[] = 'X-CSRF-Token: ' . $session['token'];
    }

    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_COOKIE => $session['cookie'] ?? '',
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_NOPROXY => '*',
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_POSTFIELDS => $body,
    ]);

    return $handle;
}

function expect_json(CurlHandle $handle, int $expectedStatus, ?string $expectedErrorField = null): mixed
{
    $raw = curl_exec($handle);
    check($raw !== false, 'HTTP transport: ' . curl_error($handle));
    $actual = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $body = substr($raw, curl_getinfo($handle, CURLINFO_HEADER_SIZE));
    check($expectedStatus === $actual, "Expected $expectedStatus, got $actual: $body");
    $json = json_decode($body, false, 512, JSON_THROW_ON_ERROR);
    check(
        $json->success === ($expectedStatus < 300)
        && $json->code === $expectedStatus
        && is_object($json->errors)
        && is_string($json->message)
        && property_exists($json, 'data'),
        'Valid envelope for HTTP ' . $expectedStatus
    );
    if ($expectedErrorField !== null) {
        check(
            isset($json->errors->{$expectedErrorField}) && is_string($json->errors->{$expectedErrorField}),
            "Missing error field: $expectedErrorField in $body"
        );
    }
    return $json->data;
}

function avatar_snapshot(string $avatarDir): array
{
    if (!is_dir($avatarDir)) {
        return [];
    }
    $files = array_values(array_diff(scandir($avatarDir) ?: [], ['.', '..']));
    sort($files);
    return $files;
}

function make_valid_png(string $path, int $padBytes = 0): array
{
    // Minimal valid 1x1 PNG plus optional padding comment bytes.
    $png = base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
    );
    if ($padBytes > 0) {
        $png .= str_repeat('0', $padBytes);
    }
    file_put_contents($path, $png);
    return ['path' => $path, 'mime' => 'image/png', 'name' => basename($path)];
}

function login_session(string $login, string $password): array
{
    $baseUrl = getenv('NO1_TEST_BASE_URL');
    $extractCookie = static function (string $headers, string $current): string {
        if (preg_match_all('/^Set-Cookie:\s*([^;\r\n]+)/mi', $headers, $matches) === false || empty($matches[1])) {
            return $current;
        }
        return end($matches[1]);
    };

    $sessionHandle = curl_init(dirname($baseUrl) . '/session.php');
    curl_setopt_array($sessionHandle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_NOPROXY => '*',
    ]);
    $guestRaw = (string) curl_exec($sessionHandle);
    $guestHdrSize = curl_getinfo($sessionHandle, CURLINFO_HEADER_SIZE);
    $cookie = $extractCookie(substr($guestRaw, 0, $guestHdrSize), '');
    $guest = json_decode(substr($guestRaw, $guestHdrSize), false, 512, JSON_THROW_ON_ERROR);
    $csrf = $guest->data->csrf_token;

    $loginHandle = curl_init(dirname($baseUrl) . '/login.php');
    curl_setopt_array($loginHandle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_NOPROXY => '*',
        CURLOPT_COOKIE => $cookie,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Content-Type: application/json',
            'X-CSRF-Token: ' . $csrf,
        ],
        CURLOPT_POSTFIELDS => json_encode(['login' => $login, 'password' => $password], JSON_THROW_ON_ERROR),
    ]);
    $loginRaw = (string) curl_exec($loginHandle);
    $loginStatus = curl_getinfo($loginHandle, CURLINFO_RESPONSE_CODE);
    $loginHdrSize = curl_getinfo($loginHandle, CURLINFO_HEADER_SIZE);
    $cookie = $extractCookie(substr($loginRaw, 0, $loginHdrSize), $cookie);
    $loginRes = substr($loginRaw, $loginHdrSize);
    check($loginStatus === 200, "Login failed ($loginStatus): $loginRes");

    $afterHandle = curl_init(dirname($baseUrl) . '/session.php');
    curl_setopt_array($afterHandle, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_NOPROXY => '*',
        CURLOPT_COOKIE => $cookie,
    ]);
    $afterRaw = (string) curl_exec($afterHandle);
    $afterHdrSize = curl_getinfo($afterHandle, CURLINFO_HEADER_SIZE);
    $cookie = $extractCookie(substr($afterRaw, 0, $afterHdrSize), $cookie);
    $after = json_decode(substr($afterRaw, $afterHdrSize), false, 512, JSON_THROW_ON_ERROR);

    return ['cookie' => $cookie, 'token' => $after->data->csrf_token];
}

$checks = 0;
$apiRoot = isset($argv[1]) ? realpath($argv[1]) : realpath(__DIR__ . '/../final-api');
if ($apiRoot === false) {
    throw new RuntimeException('API root không tồn tại.');
}
$avatarDir = $apiRoot . DIRECTORY_SEPARATOR . 'web' . DIRECTORY_SEPARATOR . 'avatar';
$tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'no4_test_' . bin2hex(random_bytes(4));
mkdir($tmpDir, 0775, true);

$pdo = open_test_pdo();
require_once $apiRoot . '/app/common/api.php';
require_once $apiRoot . '/app/common/upload.php';
require_once $apiRoot . '/app/controller/common.php';
require_once $apiRoot . '/app/model/classroom.php';
require_once $apiRoot . '/app/controller/classrooms.php';

$adminLogin = getenv('NO1_TEST_ADMIN_LOGIN') ?: 'admin001';
$adminPass = getenv('NO1_TEST_ADMIN_PASS') ?: 'AdminDemo123';
$userLogin = getenv('NO1_TEST_USER_LOGIN') ?: 'user01@example.invalid';
$userPass = getenv('NO1_TEST_USER_PASS') ?: 'UserDemo123';

$admin = login_session($adminLogin, $adminPass);
$user = login_session($userLogin, $userPass);
$guest = [];

$createdIds = [];
$createdFiles = [];
$triggerName = 'trg_no4_fail_' . bin2hex(random_bytes(4));
$model = new ClassroomModel($pdo);

try {
    $validPng = make_valid_png($tmpDir . '/valid.png');
    $validPng2 = make_valid_png($tmpDir . '/valid2.png');
    $tooLargePng = make_valid_png($tmpDir . '/toolarge.png', 2 * 1024 * 1024);
    $fakePngPath = $tmpDir . '/fake.png';
    file_put_contents($fakePngPath, 'not a real image');
    $fakePng = ['path' => $fakePngPath, 'mime' => 'image/png', 'name' => 'fake.png'];

    // Create two test classrooms via POST create T2.
    $roomA = expect_json(curl_request($admin, [], [
        'step' => 'create',
        'name' => 'NO4 Room A',
        'building' => 'A5',
        'description' => 'Mô tả ban đầu A',
    ], $validPng), 201);
    $createdIds[] = $roomA->id;
    $createdFiles[] = $roomA->avatar;

    // Seed-protected test room created directly via model referencing a seed filename.
    $roomSeed = $model->create([
        'name' => 'NO4 Room Seed',
        'building' => 'T3',
        'description' => 'Seed avatar test',
        'avatar' => 'seed-classroom-01.png',
    ]);
    $createdIds[] = $roomSeed['id'];

    // Shared avatar room referencing Room A's avatar.
    $roomShared = $model->create([
        'name' => 'NO4 Room Shared',
        'building' => 'T4',
        'description' => 'Shared avatar test',
        'avatar' => $roomA->avatar,
    ]);
    $createdIds[] = $roomShared['id'];

    // 1. Auth & CSRF checks
    expect_json(curl_request($guest, ['id' => $roomA->id], [
        'step' => 'validate', 'name' => 'X', 'building' => 'A5', 'description' => 'Y',
    ]), 403);
    expect_json(curl_request($user, ['id' => $roomA->id], [
        'step' => 'update', 'name' => 'X', 'building' => 'A5', 'description' => 'Y',
    ]), 403);
    expect_json(curl_request(['cookie' => $admin['cookie']], ['id' => $roomA->id], [
        'step' => 'update', 'name' => 'X', 'building' => 'A5', 'description' => 'Y',
    ]), 403);
    expect_json(curl_request(['cookie' => $admin['cookie'], 'token' => '0' . str_repeat('a', 63)], ['id' => $roomA->id], [
        'step' => 'update', 'name' => 'X', 'building' => 'A5', 'description' => 'Y',
    ]), 403);

    // 2. Content-Type, query, id, step and extra field checks
    expect_json(raw_request($admin, ['id' => $roomA->id], '{}', 'application/json'), 415);
    expect_json(curl_request($admin, ['id' => $roomA->id, 'extra' => '1'], [
        'step' => 'validate', 'name' => 'X', 'building' => 'A5', 'description' => 'Y',
    ]), 422, 'query');
    foreach (['0', '-1', 'abc', '01', '1.5'] as $badId) {
        expect_json(curl_request($admin, ['id' => $badId], [
            'step' => 'validate', 'name' => 'X', 'building' => 'A5', 'description' => 'Y',
        ]), 422, 'id');
    }
    expect_json(curl_request($admin, ['id' => $roomA->id], [
        'step' => 'create', 'name' => 'X', 'building' => 'A5', 'description' => 'Y',
    ]), 422, 'id');
    expect_json(curl_request($admin, ['id' => $roomA->id], [
        'step' => 'update', 'id' => (string) $roomA->id, 'name' => 'X', 'building' => 'A5', 'description' => 'Y',
    ]), 422, 'id');
    expect_json(curl_request($admin, ['id' => $roomA->id], [
        'step' => 'update', 'name' => 'X', 'building' => 'A5', 'description' => 'Y', 'avatar' => 'evil.png',
    ]), 422, 'avatar');

    foreach (['PUT', 'PATCH'] as $method) {
        expect_json(curl_request($admin, ['id' => $roomA->id], [], null, $method), 405);
    }
    foreach ([[], ['step' => 'unknown'], ['step' => ['update']]] as $badStep) {
        expect_json(curl_request($admin, ['id' => $roomA->id], array_merge([
            'name' => 'X', 'building' => 'A5', 'description' => 'Y',
        ], $badStep)), 422, 'step');
    }
    expect_json(curl_request($admin, ['id' => $roomA->id], [
        'step' => 'update', 'name' => ['invalid'], 'building' => 'A5', 'description' => 'Y',
    ]), 422, 'name');
    $loaded = expect_json(curl_request($admin, ['id' => $roomA->id], [], null, 'GET'), 200);
    check($loaded->id === $roomA->id && is_int($loaded->id), 'GET loads correct public room with integer ID');

    // 3. 404 checks for non-existent ID
    expect_json(curl_request($admin, ['id' => 99999999], [
        'step' => 'validate', 'name' => 'X', 'building' => 'A5', 'description' => 'Y',
    ]), 404);
    expect_json(curl_request($admin, ['id' => 99999999], [
        'step' => 'update', 'name' => 'X', 'building' => 'A5', 'description' => 'Y',
    ]), 404);

    // 4. Validate checks (no side effects!)
    $beforeValidateFiles = avatar_snapshot($avatarDir);
    $validRes = expect_json(curl_request($admin, ['id' => $roomA->id], [
        'step' => 'validate',
        'name' => '  NO4 Validated Name  ',
        'building' => 'T5',
        'description' => '  Mô tả kiểm thử  ',
    ]), 200);
    check($validRes->valid === true, 'Validate without avatar returns valid=true');
    check(avatar_snapshot($avatarDir) === $beforeValidateFiles, 'Validate without avatar creates no files');
    $roomAAfterVal = $model->find($roomA->id);
    check($roomAAfterVal['name'] === 'NO4 Room A', 'Validate does not update DB');

    $validWithFile = expect_json(curl_request($admin, ['id' => $roomA->id], [
        'step' => 'validate',
        'name' => 'NO4 With File',
        'building' => 'T5',
        'description' => 'Mô tả',
    ], $validPng2), 200);
    check($validWithFile->valid === true, 'Validate with valid avatar returns valid=true');
    check(avatar_snapshot($avatarDir) === $beforeValidateFiles, 'Validate with avatar saves no files');

    expect_json(curl_request($admin, ['id' => $roomA->id], [
        'step' => 'validate', 'name' => '   ', 'building' => 'Z9', 'description' => '  ',
    ]), 422, 'name');
    expect_json(curl_request($admin, ['id' => $roomA->id], [
        'step' => 'validate', 'name' => str_repeat('ệ', 101), 'building' => 'A5', 'description' => str_repeat('ệ', 1001),
    ]), 422, 'description');
    expect_json(curl_request($admin, ['id' => $roomA->id], [
        'step' => 'validate', 'name' => 'OK', 'building' => 'A5', 'description' => 'OK',
    ], $fakePng), 422, 'avatar');
    expect_json(curl_request($admin, ['id' => $roomA->id], [
        'step' => 'validate', 'name' => 'OK', 'building' => 'A5', 'description' => 'OK',
    ], $tooLargePng), 422, 'avatar');

    // 5. Update text only (keep old avatar)
    $updatedText = expect_json(curl_request($admin, ['id' => $roomA->id], [
        'step' => 'update',
        'name' => "\u{00A0}NO4 Room A Updated\u{3000}",
        'building' => 'T5',
        'description' => '  Mô tả đã sửa  ',
    ]), 200);
    check($updatedText->name === 'NO4 Room A Updated', 'Unicode whitespace trimmed on update');
    check($updatedText->building === 'T5', 'Building updated');
    check($updatedText->avatar === $roomA->avatar, 'Old avatar preserved when omitted');
    check(is_file($avatarDir . DIRECTORY_SEPARATOR . $roomA->avatar), 'Old avatar file remains on disk');

    // 6. Update with identical values (rowCount = 0 must still return 200, NOT 404!)
    $updatedSame = expect_json(curl_request($admin, ['id' => $roomA->id], [
        'step' => 'update',
        'name' => 'NO4 Room A Updated',
        'building' => 'T5',
        'description' => 'Mô tả đã sửa',
    ]), 200);
    check($updatedSame->id === $roomA->id && $updatedSame->avatar === $roomA->avatar, 'No-op update returns 200');

    // 7. Update shared avatar: old avatar MUST remain on disk because roomShared references it!
    $updatedShared = expect_json(curl_request($admin, ['id' => $roomA->id], [
        'step' => 'update',
        'name' => 'NO4 Room A NewImg',
        'building' => 'T5',
        'description' => 'Đã đổi ảnh',
    ], $validPng2), 200);
    check($updatedShared->avatar !== $roomA->avatar, 'New avatar filename generated');
    $createdFiles[] = $updatedShared->avatar;
    check(is_file($avatarDir . DIRECTORY_SEPARATOR . $updatedShared->avatar), 'New avatar exists on disk');
    check(is_file($avatarDir . DIRECTORY_SEPARATOR . $roomA->avatar), 'Shared old avatar preserved');

    // 8. Update replacing unreferenced uploaded avatar: old avatar MUST be removed!
    $unreferencedOld = $updatedShared->avatar;
    $updatedUnref = expect_json(curl_request($admin, ['id' => $roomA->id], [
        'step' => 'update',
        'name' => 'NO4 Room A UnrefReplace',
        'building' => 'T5',
        'description' => 'Đã thay ảnh không còn tham chiếu',
    ], $validPng), 200);
    $createdFiles[] = $updatedUnref->avatar;
    check(!is_file($avatarDir . DIRECTORY_SEPARATOR . $unreferencedOld), 'Unreferenced old avatar removed');
    check(is_file($avatarDir . DIRECTORY_SEPARATOR . $updatedUnref->avatar), 'Replacement avatar kept');

    // 9. Update replacing seed avatar: seed file MUST remain protected!
    $seedPath = $avatarDir . DIRECTORY_SEPARATOR . 'seed-classroom-01.png';
    $seedExistedBefore = is_file($seedPath);
    $updatedSeed = expect_json(curl_request($admin, ['id' => $roomSeed['id']], [
        'step' => 'update',
        'name' => 'NO4 Room Seed Updated',
        'building' => 'T3',
        'description' => 'Đã đổi khỏi seed avatar',
    ], $validPng), 200);
    $createdFiles[] = $updatedSeed->avatar;
    check($seedExistedBefore === is_file($seedPath), 'Seed avatar is protected from deletion');

    // 10. DB failure rollback: trigger fails UPDATE -> 500, new file cleaned up, old avatar preserved!
    $beforeFailFiles = avatar_snapshot($avatarDir);
    $pdo->exec(
        "CREATE TRIGGER `$triggerName` BEFORE UPDATE ON classrooms FOR EACH ROW "
        . "BEGIN IF NEW.name = 'NO4_TRIGGER_FAIL' THEN "
        . "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Simulated failure'; END IF; END"
    );
    expect_json(curl_request($admin, ['id' => $roomA->id], [
        'step' => 'update',
        'name' => 'NO4_TRIGGER_FAIL',
        'building' => 'A5',
        'description' => 'Should rollback',
    ], $validPng2), 500);
    $pdo->exec("DROP TRIGGER IF EXISTS `$triggerName`");

    $afterFailRoom = $model->find($roomA->id);
    check($afterFailRoom['avatar'] === $updatedUnref->avatar, 'DB rollback keeps old avatar');
    check($afterFailRoom['name'] === 'NO4 Room A UnrefReplace', 'DB rollback keeps old name');
    check(avatar_snapshot($avatarDir) === $beforeFailFiles, 'New uploaded file cleaned up on DB failure');

    // 11. Exercise cleanup failure on the real update endpoint, not only the helper.
    // Windows denies unlink while another handle has the old image open.
    if (PHP_OS_FAMILY === 'Windows') {
        $lockedPath = $avatarDir . DIRECTORY_SEPARATOR . $updatedUnref->avatar;
        // PHP fopen allows delete sharing on current Windows runtimes; use an OS handle
        // with FileShare.Read explicitly (no FileShare.Delete), only in this CLI test.
        $command = '$h=[System.IO.File]::Open($env:NO4_LOCK_PATH, "Open", "Read", "Read"); '
            . '[Console]::WriteLine("ready"); [Console]::ReadLine() | Out-Null; $h.Dispose()';
        $lockProcess = proc_open(['powershell.exe', '-NoProfile', '-Command', $command],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null,
            array_merge(getenv(), ['NO4_LOCK_PATH' => $lockedPath]));
        check(is_resource($lockProcess), 'Start Windows handle for unlink-failure probe');
        check(trim((string) fgets($pipes[1])) === 'ready', 'Old avatar held without delete sharing');
        try {
            $cleanupPending = expect_json(curl_request($admin, ['id' => $roomA->id], [
                'step' => 'update', 'name' => 'NO4 Cleanup Committed',
                'building' => 'A5', 'description' => 'Cleanup failure must not undo commit',
            ], $validPng), 200);
            $createdFiles[] = $cleanupPending->avatar;
            check($cleanupPending->avatar !== $updatedUnref->avatar, 'Cleanup failure still returns new avatar');
            check($model->find($roomA->id)['avatar'] === $cleanupPending->avatar, 'Cleanup failure keeps committed DB update');
            clearstatcache(true, $lockedPath);
            check(is_file($lockedPath), 'Locked old image remains pending cleanup after successful update');
            check(is_file($avatarDir . DIRECTORY_SEPARATOR . $cleanupPending->avatar), 'Committed new image remains present');
        } finally {
            fwrite($pipes[0], "release\n");
            foreach ($pipes as $pipe) fclose($pipe);
            proc_close($lockProcess);
        }
    }

    // 12. Positive boundaries and direct-update validation (no frontend involved).
    foreach ([['A', 'B'], [str_repeat('ệ', 100), str_repeat('ắ', 1000)],
        [str_repeat("e\u{0323}\u{0302}", 100), str_repeat("e\u{0323}\u{0302}", 1000)]] as [$name, $description]) {
        $boundaryResult = expect_json(curl_request($admin, ['id' => $roomA->id], [
            'step' => 'update', 'name' => $name, 'building' => 'T4', 'description' => $description,
        ]), 200);
        check(mb_strlen($boundaryResult->name) <= 100 && mb_strlen($boundaryResult->description) <= 1000, 'Unicode/NFC boundary stored within limits');
    }
    foreach ([['name' => str_repeat('ệ', 101)], ['description' => str_repeat('ắ', 1001)],
        ['building' => 'Z9'], ['name' => "\u{00A0}\u{3000}"], ['role' => 'admin']] as $invalid) {
        $snapshot = $model->find($roomA->id);
        expect_json(curl_request($admin, ['id' => $roomA->id], array_merge([
            'step' => 'update', 'name' => 'Direct invalid update', 'building' => 'A5', 'description' => 'Must not save',
        ], $invalid)), 422, array_key_first($invalid));
        check($model->find($roomA->id) === $snapshot, 'Invalid direct update leaves DB unchanged');
    }
    $exactSize = make_valid_png($tmpDir . '/exact.png');
    file_put_contents($exactSize['path'], str_repeat('0', 2 * 1024 * 1024 - filesize($exactSize['path'])), FILE_APPEND);
    expect_json(curl_request($admin, ['id' => $roomA->id], [
        'step' => 'validate', 'name' => 'Exact 2 MiB', 'building' => 'A5', 'description' => 'Inclusive size boundary',
    ], $exactSize), 200);

    // Keep a valid old image referenced by users.avatar, not only another classroom.
    $userAvatar = $pdo->query('SELECT avatar FROM users WHERE id = 1')->fetchColumn();
    $heldAvatar = $model->find($roomA->id)['avatar'];
    try {
        $pdo->prepare('UPDATE users SET avatar = ? WHERE id = 1')->execute([$heldAvatar]);
        $userShared = expect_json(curl_request($admin, ['id' => $roomA->id], [
            'step' => 'update', 'name' => 'NO4 User Reference', 'building' => 'A5', 'description' => 'Keep user image',
        ], $validPng), 200);
        $createdFiles[] = $userShared->avatar;
        check(is_file($avatarDir . DIRECTORY_SEPARATOR . $heldAvatar), 'Update preserves old image referenced by a user');
    } finally {
        $pdo->prepare('UPDATE users SET avatar = ? WHERE id = 1')->execute([$userAvatar]);
    }

    // 13. Real concurrent DB lock + HTTP update: wait, then read CURRENT avatar.
    $lockDb = open_test_pdo();
    $lockDb->beginTransaction();
    $lockDb->prepare('SELECT id FROM classrooms WHERE id = ? FOR UPDATE')->execute([$roomA->id]);
    $lockDb->prepare('UPDATE classrooms SET avatar = ? WHERE id = ?')->execute([$roomA->avatar, $roomA->id]);
    $pending = curl_request($admin, ['id' => $roomA->id], [
        'step' => 'update', 'name' => 'NO4 Waited For Lock', 'building' => 'T5', 'description' => 'Current avatar after lock',
    ]);
    $multi = curl_multi_init();
    curl_multi_add_handle($multi, $pending);
    try {
        $deadline = microtime(true) + 0.4;
        do {
            curl_multi_exec($multi, $running);
            if ($running) curl_multi_select($multi, 0.02);
        } while (microtime(true) < $deadline && $running);
        check($running === 1, 'HTTP update waits while a separate connection holds FOR UPDATE');
        $lockDb->commit();
        do {
            curl_multi_exec($multi, $running);
            if ($running) curl_multi_select($multi, 0.1);
        } while ($running);
        $raw = curl_multi_getcontent($pending);
        check(curl_getinfo($pending, CURLINFO_RESPONSE_CODE) === 200, 'Waiting update succeeds after lock commit');
        $json = json_decode(substr($raw, curl_getinfo($pending, CURLINFO_HEADER_SIZE)), true, 512, JSON_THROW_ON_ERROR);
        check($json['data']['avatar'] === $roomA->avatar, 'No-avatar update retains newest committed avatar, not stale pre-lock snapshot');
        check($model->find($roomA->id)['name'] === 'NO4 Waited For Lock', 'Waiting HTTP update committed to correct room');
    } finally {
        if ($lockDb->inTransaction()) $lockDb->rollBack();
        curl_multi_remove_handle($multi, $pending);
    }

    // The update path must read the old avatar from the locked row for safe cleanup.
    $lockDb->beginTransaction();
    $lockDb->prepare('SELECT id FROM classrooms WHERE id = ? FOR UPDATE')->execute([$roomA->id]);
    $lockDb->prepare('UPDATE classrooms SET avatar = ? WHERE id = ?')->execute([$userShared->avatar, $roomA->id]);
    $pending = curl_request($admin, ['id' => $roomA->id], [
        'step' => 'update', 'name' => 'NO4 Locked Replacement', 'building' => 'T4', 'description' => 'Cleanup latest avatar only',
    ], $validPng);
    $multi = curl_multi_init();
    curl_multi_add_handle($multi, $pending);
    try {
        $deadline = microtime(true) + 0.4;
        do {
            curl_multi_exec($multi, $running);
            if ($running) curl_multi_select($multi, 0.02);
        } while (microtime(true) < $deadline && $running);
        check($running === 1, 'Image replacement waits for concurrent row update');
        $lockDb->commit();
        do {
            curl_multi_exec($multi, $running);
            if ($running) curl_multi_select($multi, 0.1);
        } while ($running);
        $raw = curl_multi_getcontent($pending);
        check(curl_getinfo($pending, CURLINFO_RESPONSE_CODE) === 200, 'Concurrent replacement succeeds after commit');
        $json = json_decode(substr($raw, curl_getinfo($pending, CURLINFO_HEADER_SIZE)), true, 512, JSON_THROW_ON_ERROR);
        $createdFiles[] = $json['data']['avatar'];
        check(is_file($avatarDir . DIRECTORY_SEPARATOR . $json['data']['avatar']), 'Concurrent replacement new image exists');
        check(!is_file($avatarDir . DIRECTORY_SEPARATOR . $userShared->avatar), 'Cleanup removes current locked-row old image, not stale pre-lock avatar');
        check(is_file($avatarDir . DIRECTORY_SEPARATOR . $roomA->avatar), 'Concurrent cleanup preserves other classroom shared image');
    } finally {
        if ($lockDb->inTransaction()) $lockDb->rollBack();
        curl_multi_remove_handle($multi, $pending);
    }

    // 14. DELETE must wait for the row lock and clean the CURRENT avatar,
    // not the pre-lock value visible to a concurrent controller GET.
    $deleteRoom = $model->create([
        'name' => 'NO4 Concurrent Delete', 'building' => 'T4',
        'description' => 'Delete current image only', 'avatar' => $roomA->avatar,
    ]);
    $createdIds[] = $deleteRoom['id'];
    $deleteAvatar = bin2hex(random_bytes(16)) . '.png';
    $createdFiles[] = $deleteAvatar;
    copy($validPng['path'], $avatarDir . DIRECTORY_SEPARATOR . $deleteAvatar);
    $lockDb->beginTransaction();
    $lockDb->prepare('UPDATE classrooms SET avatar = ? WHERE id = ?')->execute([$deleteAvatar, $deleteRoom['id']]);
    $pending = curl_request($admin, ['id' => $deleteRoom['id']], [], null, 'DELETE');
    $multi = curl_multi_init();
    curl_multi_add_handle($multi, $pending);
    try {
        $deadline = microtime(true) + 0.4;
        do {
            curl_multi_exec($multi, $running);
            if ($running) curl_multi_select($multi, 0.02);
        } while (microtime(true) < $deadline && $running);
        check($running === 1, 'DELETE waits for concurrent avatar edit lock');
        $lockDb->commit();
        do {
            curl_multi_exec($multi, $running);
            if ($running) curl_multi_select($multi, 0.1);
        } while ($running);
        check(curl_getinfo($pending, CURLINFO_RESPONSE_CODE) === 200, 'DELETE succeeds after concurrent edit commits');
        check($model->find($deleteRoom['id']) === null, 'Concurrent DELETE commits room removal');
        check(!is_file($avatarDir . DIRECTORY_SEPARATOR . $deleteAvatar), 'DELETE cleans newest committed avatar without orphan');
        check(is_file($avatarDir . DIRECTORY_SEPARATOR . $roomA->avatar), 'DELETE preserves pre-lock avatar shared by another room');
    } finally {
        if ($lockDb->inTransaction()) $lockDb->rollBack();
        curl_multi_remove_handle($multi, $pending);
    }

    // 15. Real COMMIT succeeds, but its acknowledgement is lost. Both create
    // and update must retain a referenced new upload, never "rollback" unlink it.
    $uncertainDb = new class(getenv('NO1_TEST_DSN'), getenv('NO1_TEST_USER') ?: 'root', getenv('NO1_TEST_PASS') ?: '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]) extends PDO {
        public function commit(): bool
        {
            parent::commit();
            throw new RuntimeException('Simulated lost COMMIT acknowledgement');
        }
    };
    $uncertainModel = new ClassroomModel($uncertainDb);
    $uncertainId = null;
    foreach (['create', 'update'] as $operation) {
        $uncertainAvatar = bin2hex(random_bytes(16)) . '.png';
        $createdFiles[] = $uncertainAvatar;
        copy($validPng['path'], $avatarDir . DIRECTORY_SEPARATOR . $uncertainAvatar);
        $draft = ['name' => 'NO4 Uncertain ' . $operation, 'building' => 'T4',
            'description' => 'Commit acknowledgement loss', 'avatar' => $uncertainAvatar];
        try {
            if ($operation === 'create') $uncertainModel->create($draft);
            else $uncertainModel->update($uncertainId, $draft);
            check(false, 'Expected lost COMMIT acknowledgement');
        } catch (RuntimeException $exception) {
            check($exception->getMessage() === 'Simulated lost COMMIT acknowledgement', 'Commit transport error is preserved');
        }
        if ($operation === 'create') {
            $uncertainId = (int) $uncertainDb->lastInsertId();
            // MariaDB/PDO may clear lastInsertId after commit; resolve by unique avatar.
            $lookup = $pdo->prepare('SELECT id FROM classrooms WHERE avatar = ?');
            $lookup->execute([$uncertainAvatar]);
            $uncertainId = (int) $lookup->fetchColumn();
            $createdIds[] = $uncertainId;
        }
        check($uncertainModel->writeOutcome() === 'unknown', 'Unacknowledged ' . $operation . ' is explicitly unknown');
        check($model->find($uncertainId)['avatar'] === $uncertainAvatar, 'Real ' . $operation . ' COMMIT referenced new file');
        $cleanup = classroom_cleanup_failed_write($uncertainAvatar, $uncertainModel);
        check($cleanup['status'] === 'pending' && is_file($avatarDir . DIRECTORY_SEPARATOR . $uncertainAvatar),
            'Unknown ' . $operation . ' retains upload for reconciliation');
    }
    foreach ([1205, 1213, 1451] as $driverCode) {
        $conflict = new PDOException('Simulated DB conflict');
        $conflict->errorInfo = ['HY000', $driverCode, 'Simulated DB conflict'];
        $mapped = classroom_write_exception($conflict);
        check($mapped instanceof ApiException && $mapped->status === 409, 'DB conflict ' . $driverCode . ' maps to 409');
    }
    $removed = false;
    $rollbackProbe = new class {
        public function writeOutcome(): string { return 'rolled_back'; }
        public function avatarIsReferenced(string $filename): bool { return false; }
    };
    $cleanup = classroom_cleanup_failed_write(str_repeat('a', 32) . '.png', $rollbackProbe,
        static function (string $filename) use (&$removed): bool { $removed = true; return true; });
    check($removed && $cleanup['status'] === 'removed', 'Confirmed rollback permits reference-checked cleanup');
    $referenceProbe = new class {
        public function writeOutcome(): string { return 'rolled_back'; }
        public function avatarIsReferenced(string $filename): bool { return true; }
    };
    $cleanup = classroom_cleanup_failed_write(str_repeat('a', 32) . '.png', $referenceProbe,
        static function (): never { throw new RuntimeException('Must not unlink referenced upload'); });
    check($cleanup['status'] === 'kept', 'Failed-write cleanup also protects referenced uploads');

    // 16. Optional JSON 413 check (Apache + PHP CGI)
    if (getenv('NO1_CHECK_413') === '1') {
        // Match the actual disposable SAPI profile; keep the legacy 12MiB default.
        $boundary = 'No4Boundary12345';
        $oversizedBody = '--' . $boundary . "\r\n"
            . 'Content-Disposition: form-data; name="step"' . "\r\n\r\nupdate\r\n--"
            . $boundary . "--\r\n" . str_repeat('x', (int) (getenv('NO1_TEST_POST_LIMIT_BYTES') ?: 12 * 1024 * 1024) + 1);
        expect_json(
            raw_request($admin, ['id' => $roomA->id], $oversizedBody, "multipart/form-data; boundary=$boundary"),
            413
        );
    }

    echo "PASS: $checks checks completed successfully.\n";
} finally {
    try {
        $pdo->exec("DROP TRIGGER IF EXISTS `$triggerName`");
    } catch (Throwable) {
    }
    foreach (array_unique($createdIds) as $id) {
        try {
            $pdo->prepare('DELETE FROM classrooms WHERE id = :id')->execute(['id' => $id]);
        } catch (Throwable) {
        }
    }
    foreach (array_unique($createdFiles) as $filename) {
        if (preg_match('/^[a-f0-9]{32}\.(?:jpg|jpeg|png|gif)$/D', $filename) === 1) {
            @unlink($avatarDir . DIRECTORY_SEPARATOR . $filename);
        }
    }
    foreach (glob($tmpDir . '/*') ?: [] as $file) {
        @unlink($file);
    }
    @rmdir($tmpDir);
}
