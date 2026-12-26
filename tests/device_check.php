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
    echo 'ĐẠT: ' . $label . PHP_EOL;
}

function curl_request(
    array $session,
    array $query,
    array $fields,
    ?array $file = null,
    string $method = 'GET',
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
require_once __DIR__ . '/b02_test_common.php';
$pdo = b02_database($apiRoot);

$adminLogin = getenv('NO1_TEST_ADMIN_LOGIN') ?: 'admin001';
$adminPass = getenv('NO1_TEST_ADMIN_PASS') ?: 'AdminDemo123';
$userLogin = getenv('NO1_TEST_USER_LOGIN') ?: 'user01@example.invalid';
$userPass = getenv('NO1_TEST_USER_PASS') ?: 'UserDemo123';

$admin = login_session($adminLogin, $adminPass);
$user = login_session($userLogin, $userPass);
$guest = [];
b02_probe_api($pdo, $admin);

// ---- 1. Auth & CSRF checks (GET list) ----
expect_json(curl_request($guest, [], []), 403);
expect_json(curl_request($user, [], []), 403);

// ---- 2. GET list - defaults (24 devices, DESC id, page 1, per_page 10) ----
$list = expect_json(curl_request($admin, [], []), 200);
check(count($list->items) === 10, 'Default list: 10 items on page 1');
$ids = array_map(fn ($it) => $it->id, $list->items);
check($ids === [24, 23, 22, 21, 20, 19, 18, 17, 16, 15], 'Default list: ID DESC order');
check($list->pagination->page === 1 && $list->pagination->per_page === 10, 'Default list: pagination page/per_page');
check($list->pagination->total === 24 && $list->pagination->total_pages === 3, 'Default list: total 24, 3 pages');

// Shape of a list item
$item = $list->items[0];
check(property_exists($item, 'id') && property_exists($item, 'code') && property_exists($item, 'name')
    && property_exists($item, 'description') && property_exists($item, 'available_flag')
    && property_exists($item, 'loan_status') && property_exists($item, 'image')
    && property_exists($item, 'device_type'), 'List item shape');
check(is_object($item->device_type) && property_exists($item->device_type, 'id')
    && property_exists($item->device_type, 'code') && property_exists($item->device_type, 'name')
    && property_exists($item->device_type, 'max_hours'), 'List item device_type shape');

// ---- 3. Pagination: page 2, per_page 20 ----
$page2 = expect_json(curl_request($admin, ['page' => 2, 'per_page' => '20'], []), 200);
check(count($page2->items) === 4, 'Page 2 per_page 20: 4 items');
check($page2->pagination->page === 2 && $page2->pagination->per_page === 20, 'Page 2: pagination');
check($page2->pagination->total === 24 && $page2->pagination->total_pages === 2, 'Page 2: total_pages 2');

// ---- 4. Filter q: code/name/description ----
$qMc = expect_json(curl_request($admin, ['q' => 'MC'], []), 200);
check(count($qMc->items) === 2, "q='MC': 2 devices");
check(array_column(array_map(fn ($it) => ['id' => $it->id], $qMc->items), 'id') === [21, 1], "q='MC': devices 21 and 1");

$qName = expect_json(curl_request($admin, ['q' => 'Máy chiếu'], []), 200);
check(count($qName->items) === 2, "q='Máy chiếu': 2 devices");

$qNone = expect_json(curl_request($admin, ['q' => 'không có thiết bị này'], []), 200);
check(count($qNone->items) === 0, "q='không có thiết bị này': 0 items");

// Literal wildcard characters
$qPct = expect_json(curl_request($admin, ['q' => '%'], []), 200);
check(count($qPct->items) === 0, "q='%': literal percent, 0 items");
$qUnder = expect_json(curl_request($admin, ['q' => '_'], []), 200);
check(count($qUnder->items) === 0, "q='_': literal underscore, 0 items");

// ---- 5. Filter device_type_id ----
$type1 = expect_json(curl_request($admin, ['device_type_id' => '1'], []), 200);
check(count($type1->items) === 2, "device_type_id=1: 2 devices");
check(array_column(array_map(fn ($it) => ['id' => $it->id], $type1->items), 'id') === [21, 1], "device_type_id=1: devices 21 and 1");

$typeEmpty = expect_json(curl_request($admin, ['device_type_id' => '999'], []), 200);
check(count($typeEmpty->items) === 0, "device_type_id=999: 0 items");

// ---- 6. Filter available_flags ----
$avail1 = expect_json(curl_request($admin, ['available_flags' => ['1']], []), 200);
check(count($avail1->items) === 10, "available_flags=[1]: 10 items on page 1");
check($avail1->pagination->total === 23, "available_flags=[1]: total 23");

$avail0 = expect_json(curl_request($admin, ['available_flags' => ['0']], []), 200);
check(count($avail0->items) === 1, "available_flags=[0]: 1 device");
check($avail0->items[0]->id === 24, "available_flags=[0]: device 24");

// ---- 7. Filter loan_statuses ----
$borrowed = expect_json(curl_request($admin, ['loan_statuses' => ['borrowed']], []), 200);
check(count($borrowed->items) === 2, "loan_statuses=[borrowed]: 2 devices");
$borrowedIds = array_map(fn ($it) => $it->id, $borrowed->items);
check(in_array(1, $borrowedIds) && in_array(2, $borrowedIds), "loan_statuses=[borrowed]: devices 1 and 2");

$free = expect_json(curl_request($admin, ['loan_statuses' => ['free']], []), 200);
check(count($free->items) === 10, "loan_statuses=[free]: 10 items on page 1");
check($free->pagination->total === 22, "loan_statuses=[free]: total 22");

// Combined filters
$combined = expect_json(curl_request($admin, [
    'q' => 'Máy', 'device_type_id' => '1', 'available_flags' => ['1'], 'loan_statuses' => ['free'],
], []), 200);
check(count($combined->items) === 1, 'Combined filters: 1 device');

// ---- 8. GET detail ----
$detail = expect_json(curl_request($admin, ['id' => '1'], []), 200);
check($detail->id === 1 && $detail->code === 'MC0001', 'Detail id=1: correct device');
check(is_object($detail->image) && property_exists($detail->image, 'file_name'), 'Detail: has image object');

$detail404 = expect_json(curl_request($admin, ['id' => '99999999'], []), 404);

// ---- 9. Validation 422 ----
foreach (['0', '-1', 'abc', '01', '1.5'] as $badId) {
    expect_json(curl_request($admin, ['id' => $badId], []), 422, 'id');
}
expect_json(curl_request($admin, ['device_type_id' => '0'], []), 422, 'device_type_id');
expect_json(curl_request($admin, ['device_type_id' => 'abc'], []), 422, 'device_type_id');
expect_json(curl_request($admin, ['available_flags' => ['2']], []), 422, 'available_flags');
expect_json(curl_request($admin, ['available_flags' => ['abc']], []), 422, 'available_flags');
expect_json(curl_request($admin, ['loan_statuses' => ['broken']], []), 422, 'loan_statuses');
expect_json(curl_request($admin, ['loan_statuses' => ['']], []), 422, 'loan_statuses');
expect_json(curl_request($admin, ['page' => '0'], []), 422, 'page');
expect_json(curl_request($admin, ['page' => '1.5'], []), 422, 'page');
expect_json(curl_request($admin, ['per_page' => '5'], []), 422, 'per_page');
expect_json(curl_request($admin, ['per_page' => '100'], []), 422, 'per_page');
expect_json(curl_request($admin, ['extra' => '1'], []), 422);

// ---- 10. HTTP method checks ----
expect_json(raw_request($admin, [], '{}', 'application/json', 'PUT'), 405);
expect_json(raw_request($admin, [], '{}', 'application/json', 'PATCH'), 405);
// B03 adds POST, but it must still reject non-multipart writes.
expect_json(raw_request($admin, [], '{}', 'application/json', 'POST'), 415);

// ---- 11. DELETE disposable fixtures only; seed rows/files remain untouched. ----
$fixtureIds = [];
$fixtureFiles = [];
try {
    foreach (['MCZ991', 'MCZ992'] as $code) {
        $s = $pdo->prepare('INSERT INTO devices(code,device_type_id,name,description) VALUES(?,1,?,?)');
        $s->execute([$code, 'B02 delete fixture', 'B02 delete fixture']);
        $id = (int)$pdo->lastInsertId(); $fixtureIds[] = $id;
        $filename = 'b02-fixture-'.$id.'.png';
        $path = $apiRoot.'/web/device/'.$filename; $fixtureFiles[] = $path;
        check(copy(__DIR__.'/../database/fixtures/device/seed-device-21.png', $path) && is_file($path), 'Real fixture image created before DELETE');
        $pdo->prepare('INSERT INTO device_images(device_id,file_name) VALUES(?,?)')->execute([$id,$filename]);
        $result = expect_json(curl_request($admin, ['id'=>(string)$id], [], null, 'DELETE'), 200);
        check($result === null && !file_exists($path), 'DELETE own fixture commits DB and removes safe seed-style image');
    }

// Device 1 has transaction history → 409
expect_json(curl_request($admin, ['id' => '1'], [], null, 'DELETE'), 409);

// Not found
expect_json(curl_request($admin, ['id' => '99999999'], [], null, 'DELETE'), 404);

// CSRF checks for DELETE (device 23 still exists)
expect_json(curl_request(['cookie' => $admin['cookie']], ['id' => '23'], [], null, 'DELETE'), 403);
expect_json(curl_request(['cookie' => $admin['cookie'], 'token' => '0' . str_repeat('a', 63)], ['id' => '23'], [], null, 'DELETE'), 403);

// Guest and user cannot DELETE
expect_json(curl_request($guest, ['id' => '23'], [], null, 'DELETE'), 403);
expect_json(curl_request($user, ['id' => '23'], [], null, 'DELETE'), 403);

// Invalid DELETE id
foreach (['0', '-1', 'abc', '01', '1.5'] as $badId) {
    expect_json(curl_request($admin, ['id' => $badId], [], null, 'DELETE'), 422, 'id');
}

// Extra query param on DELETE
expect_json(curl_request($admin, ['id' => '22', 'extra' => '1'], [], null, 'DELETE'), 422);

// ---- 12. Verify seed preserved and only fixture rows/images removed ----
$remaining = $pdo->query('SELECT id FROM devices WHERE id IN (21, 22, 23, 24) ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
check($remaining === [21, 22, 23, 24], 'DB: all seed devices remain untouched');
foreach ($fixtureIds as $id) {
    check((int)$pdo->query('SELECT COUNT(*) FROM devices WHERE id='.$id)->fetchColumn() === 0, 'Fixture device removed');
    check((int)$pdo->query('SELECT COUNT(*) FROM device_images WHERE device_id='.$id)->fetchColumn() === 0, 'Fixture image cascade removed');
}
} finally {
    foreach ($fixtureIds as $id) $pdo->prepare('DELETE FROM devices WHERE id=?')->execute([$id]);
    foreach ($fixtureFiles as $path) { clearstatcache(true, $path); if (is_file($path)) unlink($path); }
}

// ---- Summary ----
echo 'TOTAL: ' . $checks . ' checks passed' . PHP_EOL;
