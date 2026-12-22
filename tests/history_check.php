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
    string $method = 'GET',
    string $path = 'history.php'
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
    string $path = 'history.php'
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
$pdo = open_test_pdo();

$adminLogin = getenv('NO1_TEST_ADMIN_LOGIN') ?: 'admin001';
$adminPass = getenv('NO1_TEST_ADMIN_PASS') ?: 'AdminDemo123';
$userLogin = getenv('NO1_TEST_USER_LOGIN') ?: 'user01@example.invalid';
$userPass = getenv('NO1_TEST_USER_PASS') ?: 'UserDemo123';

$admin = login_session($adminLogin, $adminPass);
$user = login_session($userLogin, $userPass);
$guest = [];

// ---- 1. Auth checks ----
expect_json(curl_request($guest, [], []), 403);
expect_json(curl_request($user, [], []), 403);

// ---- 2. GET list - defaults (21 history items, DESC id, page 1, per_page 10) ----
$list = expect_json(curl_request($admin, [], []), 200);
check(count($list->items) === 10, 'Default list: 10 items on page 1');
$ids = array_map(fn ($it) => $it->id, $list->items);
check($ids === [21, 20, 19, 18, 17, 16, 15, 14, 13, 12], 'Default list: ID DESC order');
check($list->pagination->page === 1 && $list->pagination->per_page === 10, 'Default list: pagination');
check($list->pagination->total === 21 && $list->pagination->total_pages === 3, 'Default list: total 21, 3 pages');

// Shape of a history item
$item = $list->items[0];
check(property_exists($item, 'id') && property_exists($item, 'device') && property_exists($item, 'user')
    && property_exists($item, 'classroom') && property_exists($item, 'start_transaction_plan')
    && property_exists($item, 'end_transaction_plan') && property_exists($item, 'borrow_note')
    && property_exists($item, 'returned_date') && property_exists($item, 'return_note')
    && property_exists($item, 'borrow_image') && property_exists($item, 'return_image')
    && property_exists($item, 'is_overdue'), 'History item shape');
check(is_object($item->device) && property_exists($item->device, 'id')
    && property_exists($item->device, 'code') && property_exists($item->device, 'name'), 'History item device shape');
check(is_object($item->user) && property_exists($item->user, 'id')
    && property_exists($item->user, 'email') && property_exists($item->user, 'name'), 'History item user shape');
check(is_object($item->classroom) && property_exists($item->classroom, 'id')
    && property_exists($item->classroom, 'name') && property_exists($item->classroom, 'building'), 'History item classroom shape');

// ---- 3. Pagination: page 2, per_page 20 ----
$page2 = expect_json(curl_request($admin, ['page' => 2, 'per_page' => '20'], []), 200);
check(count($page2->items) === 1, 'Page 2 per_page 20: 1 item');
check($page2->pagination->page === 2 && $page2->pagination->per_page === 20, 'Page 2: pagination');
check($page2->pagination->total === 21 && $page2->pagination->total_pages === 2, 'Page 2: total_pages 2');

// ---- 4. Filter device_q ----
$qMc = expect_json(curl_request($admin, ['device_q' => 'MC0001'], []), 200);
check(count($qMc->items) === 1, "device_q='MC0001': 1 item (transaction 21 is device 3)");
check(array_map(fn ($it) => $it->id, $qMc->items) === [1], "device_q='MC0001': item 1");

$qName = expect_json(curl_request($admin, ['device_q' => 'máy chiếu'], []), 200);
check(count($qName->items) === 1, "device_q='máy chiếu': 1 item (device 21 has no transaction)");
check($qName->items[0]->device->code === 'MC0001', "device_q='máy chiếu': device MC0001");

$qNone = expect_json(curl_request($admin, ['device_q' => 'không có thiết bị này'], []), 200);
check(count($qNone->items) === 0, "device_q='không có thiết bị này': 0 items");

// Literal wildcards
$qPct = expect_json(curl_request($admin, ['device_q' => '%'], []), 200);
check(count($qPct->items) === 0, "device_q='%': 0 items");

// ---- 5. Filter borrower_q ----
$qUser1 = expect_json(curl_request($admin, ['borrower_q' => 'Giáo viên mẫu 01'], []), 200);
check(count($qUser1->items) === 1, "borrower_q='Giáo viên mẫu 01': 1 item");
check($qUser1->items[0]->id === 1, "borrower_q='Giáo viên mẫu 01': item 1");

$qEmail = expect_json(curl_request($admin, ['borrower_q' => 'user01@example.invalid'], []), 200);
check(count($qEmail->items) === 1, "borrower_q=email: 1 item");
check($qEmail->items[0]->id === 1, "borrower_q=email: item 1");

$qNoneB = expect_json(curl_request($admin, ['borrower_q' => 'không có người này'], []), 200);
check(count($qNoneB->items) === 0, "borrower_q='không có người này': 0 items");

// ---- 6. Filter overdue ----
$expectedOverdue = (int) $pdo->query(
    'SELECT COUNT(*) FROM transactions WHERE returned_date IS NULL AND end_transaction_plan < NOW()'
)->fetchColumn();
$overdue1 = expect_json(curl_request($admin, ['overdue' => '1'], []), 200);
check($overdue1->pagination->total === $expectedOverdue, "overdue=1: {$expectedOverdue} total");
foreach ($overdue1->items as $it) {
    check($it->is_overdue === true, "overdue=1: item {$it->id} is overdue");
    check($it->returned_date === null, "overdue=1: item {$it->id} returned_date null");
}

$expectedNotOverdue = 21;
$overdue0 = expect_json(curl_request($admin, ['overdue' => '0'], []), 200);
check($overdue0->pagination->total === $expectedNotOverdue, "overdue=0: {$expectedNotOverdue} total (không lọc)");

// ---- 7. GET detail ----
$detail = expect_json(curl_request($admin, ['id' => '1'], []), 200);
check($detail->id === 1, 'Detail id=1: correct item');
check($detail->device->code === 'MC0001', 'Detail id=1: device MC0001');
check($detail->user->email === 'user01@example.invalid', 'Detail id=1: user email');
check($detail->classroom->name === 'Phòng mẫu 01', 'Detail id=1: classroom');
check(is_object($detail->borrow_image) && property_exists($detail->borrow_image, 'file_name'), 'Detail: borrow_image object');
check($detail->returned_date === null, 'Detail id=1: not yet returned');

$detail404 = expect_json(curl_request($admin, ['id' => '99999999'], []), 404);

// ---- 8. Validation 422 ----
foreach (['0', '-1', 'abc', '01', '1.5'] as $badId) {
    expect_json(curl_request($admin, ['id' => $badId], []), 422, 'id');
}
expect_json(curl_request($admin, ['overdue' => '2'], []), 422, 'overdue');
expect_json(curl_request($admin, ['overdue' => 'abc'], []), 422, 'overdue');
expect_json(curl_request($admin, ['page' => '0'], []), 422, 'page');
expect_json(curl_request($admin, ['per_page' => '5'], []), 422, 'per_page');
expect_json(curl_request($admin, ['extra' => '1'], []), 422);

// ---- 9. HTTP method checks ----
expect_json(raw_request($admin, [], '{}', 'application/json', 'POST'), 405);
expect_json(raw_request($admin, [], '{}', 'application/json', 'PUT'), 405);
expect_json(raw_request($admin, [], '{}', 'application/json', 'DELETE'), 405);
expect_json(raw_request($admin, [], '{}', 'application/json', 'PATCH'), 405);

// ---- Summary ----
echo 'TOTAL: ' . $checks . ' checks passed' . PHP_EOL;
