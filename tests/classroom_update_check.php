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
$initialAvatars = avatar_snapshot($avatarDir);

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
    ]), 422, 'step');
    expect_json(curl_request($admin, ['id' => $roomA->id], [
        'step' => 'update', 'id' => (string) $roomA->id, 'name' => 'X', 'building' => 'A5', 'description' => 'Y',
    ]), 422, 'id');
    expect_json(curl_request($admin, ['id' => $roomA->id], [
        'step' => 'update', 'name' => 'X', 'building' => 'A5', 'description' => 'Y', 'avatar' => 'evil.png',
    ]), 422, 'avatar');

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

    // 11. Optional JSON 413 check (Apache + PHP CGI)
    if (getenv('NO1_CHECK_413') === '1') {
        $boundary = 'No4Boundary12345';
        $oversizedBody = '--' . $boundary . "\r\n"
            . 'Content-Disposition: form-data; name="step"' . "\r\n\r\nupdate\r\n--"
            . $boundary . "--\r\n" . str_repeat('x', 12 * 1024 * 1024 + 1);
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
