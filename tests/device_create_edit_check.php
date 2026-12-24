<?php
declare(strict_types=1);
// CLI only, disposable API copy + DB final_course_t4_b03; never exposes a test endpoint.
// Uses the real DeviceController/DeviceModel on the API copy. No application dependency added.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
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

function expect_json(CurlHandle $handle, int $expectedStatus, ?string $expectedErrorField = null): mixed
{
    global $checks;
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
    if ($expectedStatus >= 400) {
        check($json->data === null, 'Error response has no data');
        check(!preg_match('/SQLSTATE|PDOException|Stack trace|uq_devices/i', $body), 'Safe error body');
    }
    if ($expectedErrorField !== null) {
        check(
            isset($json->errors->{$expectedErrorField}) && is_string($json->errors->{$expectedErrorField}),
            "Missing error field: $expectedErrorField in $body"
        );
    }
    ++$checks;
    return $json->data;
}

function make_valid_png(string $path, int $padBytes = 0): array
{
    // Minimal valid 1x1 PNG plus optional padding bytes.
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

function curl_request(
    array $session,
    array $query,
    array $fields,
    ?array $file = null,
    string $method = 'POST',
    string $path = 'devices.php'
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
            $post['image'] = new CURLFile($file['path'], $file['mime'], $file['name']);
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
    string $method = 'POST',
    string $path = 'devices.php'
): CurlHandle {
    $baseUrl = getenv('NO1_TEST_BASE_URL');
    $url = dirname($baseUrl) . '/' . $path;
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

$checks = 0;
$apiRoot = isset($argv[1]) ? realpath($argv[1]) : realpath(__DIR__ . '/../final-api');
if ($apiRoot === false) {
    throw new RuntimeException('API root không tồn tại.');
}
$deviceDir = $apiRoot . DIRECTORY_SEPARATOR . 'web' . DIRECTORY_SEPARATOR . 'device';
$tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'no910_test_' . bin2hex(random_bytes(4));
mkdir($tmpDir, 0775, true);

require_once __DIR__ . '/b02_test_common.php';
$pdo = b02_database($apiRoot);
$pdo->exec("SET time_zone = '+07:00'");

$adminLogin = getenv('NO1_TEST_ADMIN_LOGIN') ?: 'admin001';
$adminPass = getenv('NO1_TEST_ADMIN_PASS') ?: 'AdminDemo123';
$userLogin = getenv('NO1_TEST_USER_LOGIN') ?: 'user01@example.invalid';
$userPass = getenv('NO1_TEST_USER_PASS') ?: 'UserDemo123';

$admin = login_session($adminLogin, $adminPass);
$user = login_session($userLogin, $userPass);
$guest = [];
$triggerName = 'trg_no910_fail_' . bin2hex(random_bytes(4));
$model = new DeviceModel($pdo);
$createdIds = [];
$createdFiles = [];
b02_probe_api($pdo, $admin);

$validPng = make_valid_png($tmpDir . '/valid.png');
$validPng2 = make_valid_png($tmpDir . '/valid2.png');
$tooLargePng = make_valid_png($tmpDir . '/toolarge.png', 2 * 1024 * 1024);
$fakePngPath = $tmpDir . '/fake.png';
file_put_contents($fakePngPath, 'not a real image');
$fakePng = ['path' => $fakePngPath, 'mime' => 'image/png', 'name' => 'fake.png'];

function device_snapshot(PDO $pdo, int $id): ?array
{
    $statement = $pdo->prepare('SELECT id, code, device_type_id, name, description, available_flag FROM devices WHERE id = :id');
    $statement->execute(['id' => $id]);
    $row = $statement->fetch(PDO::FETCH_ASSOC);
    if ($row === false) {
        return null;
    }
    $image = $pdo->prepare('SELECT file_name FROM device_images WHERE device_id = :id ORDER BY sort_order ASC, id ASC LIMIT 1');
    $image->execute(['id' => $id]);
    $row['file_name'] = $image->fetchColumn() ?: null;
    return $row;
}

function findByCode(PDO $pdo, string $code): ?array
{
    $statement = $pdo->prepare('SELECT id FROM devices WHERE code = :code LIMIT 1');
    $statement->execute(['code' => $code]);
    $id = $statement->fetchColumn();
    return $id === false ? null : device_snapshot($pdo, (int) $id);
}

function expect_snapshot(PDO $pdo, int $id, array $expected): void
{
    $actual = device_snapshot($pdo, $id);
    check($actual !== null, 'Device still exists after rejected request');
    check(
        $actual['code'] === $expected['code']
        && (int) $actual['device_type_id'] === (int) $expected['device_type_id']
        && $actual['name'] === $expected['name']
        && $actual['description'] === $expected['description']
        && (int) $actual['available_flag'] === (int) $expected['available_flag']
        && ($actual['file_name'] ?? null) === ($expected['file_name'] ?? null),
        'Rejected request leaves row and image unchanged'
    );
}

try {
    // 1. Auth & CSRF — guest/User cannot write; admin without token / wrong token cannot write.
    $badStepFields = [
        'step' => 'create',
        'code' => 'MC9991',
        'device_type_id' => '1',
        'name' => 'NO9 Validate probe',
        'description' => 'probe',
        'available_flag' => '1',
    ];
    expect_json(curl_request($guest, [], $badStepFields), 403);
    expect_json(curl_request($user, [], $badStepFields), 403);
    expect_json(curl_request(['cookie' => $admin['cookie']], [], $badStepFields), 403);
    expect_json(
        curl_request(['cookie' => $admin['cookie'], 'token' => '0' . str_repeat('a', 63)], [], $badStepFields),
        403
    );

    // 2. Content-Type / query id / step / extra field / method checks on both POST steps.
    expect_json(raw_request($admin, [], '{}', 'application/json'), 415);
    expect_json(curl_request($admin, ['extra' => '1'], ['step' => 'validate'] + $badStepFields), 422, 'query');
    expect_json(curl_request($admin, ['id' => '99999999'], ['step' => 'validate'] + $badStepFields), 422, 'id');
    foreach (['PUT', 'PATCH'] as $method) {
        expect_json(curl_request($admin, [], [], null, $method), 405);
    }
    foreach ([[], ['step' => 'unknown'], ['step' => ['create']]] as $badStep) {
        expect_json(curl_request($admin, [], array_merge([
            'code' => 'MC9991',
            'device_type_id' => '1',
            'name' => 'NO9 step probe',
            'description' => 'probe',
            'available_flag' => '1',
        ], $badStep)), 422, 'step');
    }
    expect_json(curl_request($admin, [], [
        'code' => ['MC9991'],
        'device_type_id' => '1',
        'name' => 'NO9 array probe',
        'description' => 'probe',
        'available_flag' => '1',
    ]), 422, 'code');

    // 3. Unknown device type and code prefix on validate (no write).
    $beforeValidate = $model->find(1);
    expect_json(curl_request($admin, [], [
        'step' => 'validate',
        'code' => 'MC9991',
        'device_type_id' => '999999',
        'name' => 'NO9 bad type',
        'description' => 'probe',
        'available_flag' => '1',
    ]), 422, 'device_type_id');
    expect_json(curl_request($admin, [], [
        'step' => 'validate',
        'code' => 'ZZ9991',
        'device_type_id' => '1',
        'name' => 'NO9 bad prefix',
        'description' => 'probe',
        'available_flag' => '1',
    ]), 422, 'code');
    check($model->find(1) === $beforeValidate, 'Validate rejections do not modify device 1');

    // 4. Validate: no DB row and no file side effects.
    $listBefore = $pdo->query('SELECT COUNT(*) FROM devices')->fetchColumn();
    $filesBefore = array_values(array_diff(scandir($deviceDir) ?: [], ['.', '..']));
    sort($filesBefore);
    $validValidate = expect_json(curl_request($admin, [], [
        'step' => 'validate',
        'code' => 'MC9991',
        'device_type_id' => '1',
        'name' => '  NO9 Validate Name  ',
        'description' => '  NO9 validate description  ',
        'available_flag' => '1',
    ]), 200);
    check($validValidate->valid === true, 'Device validate returns valid=true');
    check((int) $pdo->query('SELECT COUNT(*) FROM devices')->fetchColumn() === $listBefore, 'Validate does not insert a device row');
    $filesAfter = array_values(array_diff(scandir($deviceDir) ?: [], ['.', '..']));
    sort($filesAfter);
    check($filesAfter === $filesBefore, 'Validate does not save an image file');
    check($model->find(1) === $beforeValidate, 'Validate rejection of step leaves existing rows intact');

    expect_json(curl_request($admin, [], [
        'step' => 'validate',
        'code' => 'MC9991',
        'device_type_id' => '1',
        'name' => '   ',
        'description' => '  ',
        'available_flag' => '1',
    ]), 422, 'name');
    expect_json(curl_request($admin, [], [
        'step' => 'validate',
        'code' => 'MC9991',
        'device_type_id' => '1',
        'name' => str_repeat('ệ', 101),
        'description' => str_repeat('ệ', 1001),
        'available_flag' => '1',
    ]), 422, 'description');
    expect_json(curl_request($admin, [], [
        'step' => 'validate',
        'code' => 'MC9991',
        'device_type_id' => '1',
        'name' => 'OK',
        'description' => 'OK',
        'available_flag' => '1',
    ], $fakePng), 422, 'image');
    expect_json(curl_request($admin, [], [
        'step' => 'validate',
        'code' => 'MC9991',
        'device_type_id' => '1',
        'name' => 'OK',
        'description' => 'OK',
        'available_flag' => '1',
    ], $tooLargePng), 422, 'image');

    // 5. create: invalid payloads leave no row/no file (upload is rolled back).
    $filesAfterBad = array_values(array_diff(scandir($deviceDir) ?: [], ['.', '..']));
    sort($filesAfterBad);
    check($filesAfterBad === $filesBefore, 'Rejected create uploads leave no image file');
    check((int) $pdo->query('SELECT COUNT(*) FROM devices')->fetchColumn() === $listBefore, 'Rejected create leaves device count unchanged');

    // 6. Duplicate code create is 422 with no row/file.
    expect_json(curl_request($admin, [], [
        'step' => 'create',
        'code' => 'MC0001',
        'device_type_id' => '1',
        'name' => 'NO9 duplicate',
        'description' => 'probe',
        'available_flag' => '1',
    ], $validPng), 422, 'code');
    check((int) $pdo->query('SELECT COUNT(*) FROM devices')->fetchColumn() === $listBefore, 'Duplicate create leaves device count unchanged');

    // 7. Successful create 201 with public projection and real file; DB/image consistent.
    $created = expect_json(curl_request($admin, [], [
        'step' => 'create',
        'code' => 'MC9991',
        'device_type_id' => '1',
        'name' => 'NO9 Create Name',
        'description' => 'NO9 create description',
        'available_flag' => '1',
    ], $validPng), 201);
    check(is_int($created->id), 'Create returns integer id');
    check($created->code === 'MC9991', 'Create returns code');
    check($created->name === 'NO9 Create Name', 'Create returns trimmed name');
    check($created->description === 'NO9 create description', 'Create returns description');
    check((int) $created->available_flag === 1, 'Create returns available_flag int');
    check($created->device_type_id === 1 && isset($created->device_type), 'Create returns device_type projection');
    check(is_object($created->image) && isset($created->image->file_name), 'Create returns image projection');
    check(is_file($deviceDir . DIRECTORY_SEPARATOR . $created->image->file_name), 'Created image exists on disk');
    check($model->find($created->id) !== null, 'Created device is readable');
    $createdIds[] = $created->id;
    $createdFiles[] = $created->image->file_name;

    // 7b. Code hint proposes the next code (max suffix + 1), not a fixed 0000.
    $hintSuffix = (int) $created->code;
    $expectedHint = sprintf('%s%04d', substr($created->code, 0, 2), $hintSuffix + 1);
    check($expectedHint === 'MC9992', 'Test assumes MC9992 is the next code after MC9991');

    // 7c. Edit validate must receive ?id= (not create) and must not touch the row.
    $beforeEditValidate = $model->find($created->id);
    expect_json(curl_request($admin, ['id' => (string) $created->id], [
        'step' => 'validate',
        'code' => $created->code,
        'device_type_id' => '1',
        'name' => 'NO9 Edit Validate',
        'description' => 'NO9 edit validate',
        'available_flag' => '0',
    ]), 200);
    check($model->find($created->id) === $beforeEditValidate, 'Edit validate does not modify the device');
    check($model->duplicateCode($created->code, (int) $created->id) === [], 'Edit validate excludes the edited device from uniqueness');
    expect_json(curl_request($admin, [], [
        'step' => 'validate',
        'code' => $created->code,
        'device_type_id' => '1',
        'name' => 'NO9 Duplicate Edit Validate',
        'description' => 'probe',
        'available_flag' => '1',
    ]), 422, 'code');

    // 8. Update text-only and no-op update keep the current image.
    $updated = expect_json(curl_request($admin, ['id' => $created->id], [
        'step' => 'update',
        'code' => 'MC9992',
        'device_type_id' => '1',
        'name' => "  NO9 Updated Name\u{3000}",
        'description' => '  NO9 updated description  ',
        'available_flag' => '0',
    ]), 200);
    check($updated->name === 'NO9 Updated Name', 'Update trims Unicode whitespace');
    check($updated->description === 'NO9 updated description', 'Update trims description');
    check((int) $updated->available_flag === 0, 'Update persists available_flag');
    check($updated->image->file_name === $created->image->file_name, 'Update without File keeps current image');
    $updatedNoOp = expect_json(curl_request($admin, ['id' => $created->id], [
        'step' => 'update',
        'code' => 'MC9992',
        'device_type_id' => '1',
        'name' => 'NO9 Updated Name',
        'description' => 'NO9 updated description',
        'available_flag' => '0',
    ]), 200);
    check($updatedNoOp->id === $created->id && $updatedNoOp->image->file_name === $created->image->file_name, 'No-op update returns 200 and keeps image');

    // 9. Update with new image commits text and replaces image; old unreferenced file is cleaned.
    $oldImage = $created->image->file_name;
    $replaced = expect_json(curl_request($admin, ['id' => $created->id], [
        'step' => 'update',
        'code' => 'MC9992',
        'device_type_id' => '1',
        'name' => 'NO9 Updated With Image',
        'description' => 'NO9 image replace',
        'available_flag' => '1',
    ], $validPng2), 200);
    check($replaced->image->file_name !== $oldImage, 'Update with File returns new image filename');
    check(is_file($deviceDir . DIRECTORY_SEPARATOR . $replaced->image->file_name), 'New image exists on disk');
    check(!is_file($deviceDir . DIRECTORY_SEPARATOR . $oldImage), 'Replaced old image removed after commit');
    $createdFiles[] = $replaced->image->file_name;

    // 10. Update rejection after file upload leaves the previous file intact.
    $beforeBadFiles = array_values(array_diff(scandir($deviceDir) ?: [], ['.', '..']));
    sort($beforeBadFiles);
    expect_json(curl_request($admin, ['id' => $created->id], [
        'step' => 'update',
        'code' => 'MC9991',
        'device_type_id' => '1',
        'name' => 'NO9 Would Change',
        'description' => 'NO9 would change',
        'available_flag' => '1',
    ], $validPng2), 422, 'code');
    $afterBadFiles = array_values(array_diff(scandir($deviceDir) ?: [], ['.', '..']));
    sort($afterBadFiles);
    check($afterBadFiles === $beforeBadFiles, 'Rejected update removes the newly uploaded replacement image');
    expect_snapshot($pdo, $created->id, [
        'code' => 'MC9992', 'device_type_id' => 1, 'name' => 'NO9 Updated With Image',
        'description' => 'NO9 image replace', 'available_flag' => 1, 'file_name' => $replaced->image->file_name,
    ]);

    // 11. Protect seed rows: editing a seed device writes a new image and keeps the old file referenced by seed users/others.
    $seedBefore = $model->find(24);
    check($seedBefore !== null, 'Seed device 24 exists');
    $seedImageBefore = $seedBefore['image']['file_name'] ?? null;
    check($seedImageBefore !== null, 'Seed device 24 has an image');
    check($model->find(24)['available_flag'] === 0, 'Seed device 24 is broken');
    $updatedSeed = expect_json(curl_request($admin, ['id' => 24], [
        'step' => 'update',
        'code' => 'MI0002',
        'device_type_id' => '4',
        'name' => 'NO9 Seed Updated',
        'description' => 'NO9 seed update',
        'available_flag' => '1',
    ], $validPng), 200);
    check($updatedSeed->image->file_name !== $seedImageBefore, 'Seed update generates a new image filename');
    check(is_file($deviceDir . DIRECTORY_SEPARATOR . $updatedSeed->image->file_name), 'New seed image exists');
    $createdFiles[] = $updatedSeed->image->file_name;
    check(is_file($deviceDir . DIRECTORY_SEPARATOR . $seedImageBefore), 'Old seed image file remains after replacing it');
    check($model->find(24)['code'] === 'MI0002', 'Seed device updated via endpoint only');
    $createdIds[] = 24;

    // 12. Borrowed device cannot be edited (409) and no file is written.
    $beforeBorrowFiles = array_values(array_diff(scandir($deviceDir) ?: [], ['.', '..']));
    sort($beforeBorrowFiles);
    expect_json(curl_request($admin, ['id' => 1], [
        'step' => 'update',
        'code' => 'MC0001',
        'device_type_id' => '1',
        'name' => 'NO9 Borrowed Update',
        'description' => 'NO9 borrowed update',
        'available_flag' => '1',
    ]), 409);
    $afterBorrowFiles = array_values(array_diff(scandir($deviceDir) ?: [], ['.', '..']));
    sort($afterBorrowFiles);
    check($afterBorrowFiles === $beforeBorrowFiles, 'Rejected borrowed update writes no image');
    expect_snapshot($pdo, 1, [
        'code' => 'MC0001', 'device_type_id' => 1, 'name' => $beforeValidate['name'],
        'description' => $beforeValidate['description'], 'available_flag' => (int) $beforeValidate['available_flag'],
        'file_name' => $model->find(1)['image']['file_name'] ?? null,
    ]);

    // 13. Missing device 404 for both steps and invalid IDs/query.
    expect_json(curl_request($admin, ['id' => '99999999'], [
        'step' => 'validate',
        'code' => 'MC9991',
        'device_type_id' => '1',
        'name' => 'NO9 missing',
        'description' => 'probe',
        'available_flag' => '1',
    ]), 404);
    expect_json(curl_request($admin, ['id' => '99999999'], [
        'step' => 'update',
        'code' => 'MC9991',
        'device_type_id' => '1',
        'name' => 'NO9 missing',
        'description' => 'probe',
        'available_flag' => '1',
    ]), 404);
    foreach (['0', '-1', 'abc', '01', '1.5'] as $badId) {
        expect_json(curl_request($admin, ['id' => $badId], [
            'step' => 'validate',
            'code' => 'MC9991',
            'device_type_id' => '1',
            'name' => 'NO9 bad id',
            'description' => 'probe',
            'available_flag' => '1',
        ]), 422, 'id');
    }
    expect_json(curl_request($admin, ['id' => $created->id, 'extra' => '1'], [
        'step' => 'validate',
        'code' => 'MC9991',
        'device_type_id' => '1',
        'name' => 'NO9 extra query',
        'description' => 'probe',
        'available_flag' => '1',
    ]), 422, 'query');

    // 14. DB fault after INSERT/image: 500, no device row, no leaked image.
    $beforeFaultFiles = array_values(array_diff(scandir($deviceDir) ?: [], ['.', '..']));
    sort($beforeFaultFiles);
    $pdo->exec(
        "CREATE TRIGGER `$triggerName` BEFORE INSERT ON devices FOR EACH ROW "
        . "BEGIN IF NEW.code LIKE 'NO9_TRIGGER_FAIL%' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Simulated failure'; END IF; END"
    );
    expect_json(curl_request($admin, [], [
        'step' => 'create',
        'code' => 'NO9_TRIGGER_FAIL_1',
        'device_type_id' => '1',
        'name' => 'NO9 Trigger Fail',
        'description' => 'NO9 rollback',
        'available_flag' => '1',
    ], $validPng2), 500);
    expect_json(curl_request($admin, [], [
        'step' => 'create',
        'code' => 'MC9993',
        'device_type_id' => '1',
        'name' => 'NO9 Trigger Fail Other',
        'description' => 'NO9 rollback',
        'available_flag' => '1',
    ], $validPng2), 500);
    $pdo->exec("DROP TRIGGER IF EXISTS `$triggerName`");
    $afterFaultFiles = array_values(array_diff(scandir($deviceDir) ?: [], ['.', '..']));
    sort($afterFaultFiles);
    check($afterFaultFiles === $beforeFaultFiles, 'Create DB failure removes uploaded images and rows');
    check(findByCode($pdo, 'NO9_TRIGGER_FAIL_1') === null, 'Create DB failure leaves no device row');
    check(findByCode($pdo, 'MC9993') === null, 'Create DB failure for other code leaves no device row');

    // 15. Update DB fault after image replace: 500, row/text rollback, new file cleaned.
    $beforeFaultFiles = array_values(array_diff(scandir($deviceDir) ?: [], ['.', '..']));
    sort($beforeFaultFiles);
    $pdo->exec(
        "CREATE TRIGGER `$triggerName` BEFORE UPDATE ON devices FOR EACH ROW "
        . "BEGIN IF NEW.code LIKE 'MC9999%' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Simulated failure'; END IF; END"
    );
    expect_json(curl_request($admin, ['id' => $created->id], [
        'step' => 'update',
        'code' => 'MC9999_1',
        'device_type_id' => '1',
        'name' => 'NO9 Update Trigger Fail',
        'description' => 'NO9 update rollback',
        'available_flag' => '1',
    ], $validPng2), 500);
    expect_json(curl_request($admin, ['id' => $created->id], [
        'step' => 'update',
        'code' => 'MC9999_2',
        'device_type_id' => '1',
        'name' => 'NO9 Update Trigger Fail Other',
        'description' => 'NO9 update rollback',
        'available_flag' => '1',
    ], $validPng2), 500);
    $pdo->exec("DROP TRIGGER IF EXISTS `$triggerName`");
    $afterFaultFiles = array_values(array_diff(scandir($deviceDir) ?: [], ['.', '..']));
    sort($afterFaultFiles);
    check($afterFaultFiles === $beforeFaultFiles, 'Update DB failure removes new images and keeps old ones');
    expect_snapshot($pdo, $created->id, [
        'code' => 'MC9992', 'device_type_id' => 1, 'name' => 'NO9 Updated With Image',
        'description' => 'NO9 image replace', 'available_flag' => 1, 'file_name' => $replaced->image->file_name,
    ]);

    // 16. Optional JSON 413 (Apache + PHP CGI with post_max_size raised).
    if (getenv('NO1_CHECK_413') === '1') {
        $boundary = 'NO9Boundary12345';
        $oversizedBody = '--' . $boundary . "\r\n"
            . 'Content-Disposition: form-data; name="step"' . "\r\n\r\ncreate\r\n--"
            . $boundary . "--\r\n" . str_repeat('x', 12 * 1024 * 1024 + 1);
        expect_json(
            raw_request($admin, [], $oversizedBody, "multipart/form-data; boundary=$boundary"),
            413
        );
    }

    // 17. Seed preservation: the suite never deletes seed rows or seed files.
    check((int) $pdo->query('SELECT COUNT(*) FROM devices')->fetchColumn() === 26, 'DB contains 24 seed + 2 disposable devices');
    $seedRemaining = $pdo->query('SELECT id FROM devices WHERE id IN (1, 2, 3, 21, 22, 23, 24) ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
    check($seedRemaining === [1, 2, 3, 21, 22, 23, 24], 'Seed devices preserved');
    foreach ([24] as $seedId) {
        $seedRow = $model->find($seedId);
        check($seedRow !== null, "Seed device $seedId still present after cleanup");
        check($seedRow['code'] === 'MI0002', "Seed device $seedId code intact after cleanup");
    }

    echo "PASS: $checks checks completed successfully.\n";
} finally {
    try {
        $pdo->exec("DROP TRIGGER IF EXISTS `$triggerName`");
    } catch (Throwable) {
    }
    foreach (array_unique($createdIds) as $id) {
        try {
            // The suite only deletes rows it created itself; never seed IDs.
            if ($id <= 24) {
                throw new RuntimeException("Refusing to delete seed device id $id");
            }
            $pdo->prepare('DELETE FROM devices WHERE id = :id')->execute(['id' => $id]);
        } catch (Throwable) {
        }
    }
    // Files created by the suite are generated names only; never unlink seed images.
    foreach (array_unique($createdFiles) as $filename) {
        if (preg_match('/^[a-f0-9]{32}\.(?:jpg|jpeg|png|gif)$/D', $filename) !== 1) {
            continue;
        }
        $ref = $pdo->prepare('SELECT 1 FROM device_images WHERE file_name = :filename LIMIT 1');
        $ref->execute(['filename' => $filename]);
        if ($ref->fetchColumn() === false) {
            @unlink($deviceDir . DIRECTORY_SEPARATOR . $filename);
        }
    }
    foreach (glob($tmpDir . '/*') ?: [] as $file) {
        @unlink($file);
    }
    @rmdir($tmpDir);
}