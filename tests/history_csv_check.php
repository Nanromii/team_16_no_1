<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

function csv_check(bool $ok, string $label): void
{
    global $csvChecks;
    if (!$ok) {
        throw new RuntimeException('FAIL: ' . $label);
    }
    ++$csvChecks;
    echo 'ĐẠT: ' . $label . PHP_EOL;
}

function csv_login_session(string $login, string $password): array
{
    $baseUrl = getenv('NO1_TEST_BASE_URL');
    $extractCookie = static function (string $headers, string $current): string {
        if (preg_match_all('/^Set-Cookie:\s*([^;\r\n]+)/mi', $headers, $matches) !== false
            && !empty($matches[1])) {
            return end($matches[1]);
        }
        return $current;
    };
    $base = dirname($baseUrl);

    $guestHandle = curl_init($base . '/session.php');
    curl_setopt_array($guestHandle, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_NOPROXY => '*',
    ]);
    $guestRaw = (string) curl_exec($guestHandle);
    $guestHeaders = substr($guestRaw, 0, curl_getinfo($guestHandle, CURLINFO_HEADER_SIZE));
    $cookie = $extractCookie($guestHeaders, '');
    $guestBody = substr($guestRaw, curl_getinfo($guestHandle, CURLINFO_HEADER_SIZE));
    $guest = json_decode($guestBody, false, 512, JSON_THROW_ON_ERROR);

    $loginHandle = curl_init($base . '/login.php');
    curl_setopt_array($loginHandle, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIE => $cookie,
        CURLOPT_NOPROXY => '*', CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Content-Type: application/json',
            'X-CSRF-Token: ' . $guest->data->csrf_token,
        ],
        CURLOPT_POSTFIELDS => json_encode(['login' => $login, 'password' => $password], JSON_THROW_ON_ERROR),
    ]);
    $loginRaw = (string) curl_exec($loginHandle);
    $loginHeaders = substr($loginRaw, 0, curl_getinfo($loginHandle, CURLINFO_HEADER_SIZE));
    $cookie = $extractCookie($loginHeaders, $cookie);
    csv_check(curl_getinfo($loginHandle, CURLINFO_RESPONSE_CODE) === 200, 'Login tài khoản test ' . $login);

    $sessionHandle = curl_init($base . '/session.php');
    curl_setopt_array($sessionHandle, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIE => $cookie,
        CURLOPT_NOPROXY => '*',
    ]);
    $sessionRaw = (string) curl_exec($sessionHandle);
    $sessionHeaders = substr($sessionRaw, 0, curl_getinfo($sessionHandle, CURLINFO_HEADER_SIZE));
    $cookie = $extractCookie($sessionHeaders, $cookie);
    $sessionBody = substr($sessionRaw, curl_getinfo($sessionHandle, CURLINFO_HEADER_SIZE));
    $session = json_decode($sessionBody, false, 512, JSON_THROW_ON_ERROR);
    return ['cookie' => $cookie, 'token' => $session->data->csrf_token];
}

function csv_request(array $session, array $query = [], string $method = 'GET'): array
{
    $baseUrl = getenv('NO1_TEST_BASE_URL');
    $url = dirname($baseUrl) . '/history_csv.php';
    if ($query !== []) {
        $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }
    $handle = curl_init($url);
    $headers = ['Accept: text/csv'];
    if (isset($session['token'])) {
        $headers[] = 'X-CSRF-Token: ' . $session['token'];
    }
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 30,
        CURLOPT_COOKIE => $session['cookie'] ?? '', CURLOPT_HTTPHEADER => $headers,
        CURLOPT_NOPROXY => '*', CURLOPT_CUSTOMREQUEST => $method,
    ]);
    $raw = curl_exec($handle);
    if ($raw === false) {
        throw new RuntimeException('CSV transport failed: ' . curl_error($handle));
    }
    $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $headerSize = curl_getinfo($handle, CURLINFO_HEADER_SIZE);
    return [
        'status' => $status,
        'headers' => substr($raw, 0, $headerSize),
        'body' => substr($raw, $headerSize),
    ];
}

function csv_parse(string $body): array
{
    if (str_starts_with($body, "\xEF\xBB\xBF")) {
        $body = substr($body, 3);
    } else {
        throw new RuntimeException('CSV missing UTF-8 BOM');
    }
    $stream = fopen('php://temp', 'w+b');
    if ($stream === false) {
        throw new RuntimeException('Cannot open CSV temp stream');
    }
    fwrite($stream, $body);
    rewind($stream);
    $rows = [];
    while (($row = fgetcsv($stream, 0, ',', '"', '')) !== false) {
        $rows[] = $row;
    }
    fclose($stream);
    return $rows;
}

$csvChecks = 0;
$apiRoot = isset($argv[1]) ? realpath($argv[1]) : false;
if ($apiRoot === false) {
    throw new RuntimeException('Pass a disposable API copy.');
}
require_once __DIR__ . '/b02_test_common.php';
$pdo = b02_database($apiRoot);
if ((int) $pdo->query('SELECT @@port')->fetchColumn() === 3306) {
    throw new RuntimeException('CSV writer requires an isolated DB instance, never port 3306.');
}
$pdo->exec("SET time_zone='+07:00'");
require_once $apiRoot . '/app/controller/history.php';

$csvStream = fopen('php://temp', 'w+b');
csv_check($csvStream !== false, 'CSV temp stream có thể mở');
if ($csvStream !== false) {
    fputcsv($csvStream, ["Tiếng Việt, \"dấu\" \r\n=1+1"], ',', '"', '');
    rewind($csvStream);
    $csvRoundtrip = stream_get_contents($csvStream);
    fclose($csvStream);
    csv_check(str_contains($csvRoundtrip, 'Tiếng Việt')
        && (str_contains($csvRoundtrip, '""dấu""') || str_contains($csvRoundtrip, '\\"dấu\\"'))
        && str_contains($csvRoundtrip, "\r\n"),
        'fputcsv giữ UTF-8, quote, comma và CRLF trong ô dữ liệu');
}

$csvController = new HistoryController(new HistoryModel($pdo));
$csvSafeMethod = new ReflectionMethod(HistoryController::class, 'csvSafe');
foreach (['=1+1', '+123', '-123', '@SUM(1)', " \t=1+1", "\r\n@SUM(1)", "\u{00A0}+123", "\0=1", "\u{FEFF} -1", "\u{2003}@SUM(1)"] as $formulaValue) {
    $safeValue = $csvSafeMethod->invoke($csvController, $formulaValue);
    csv_check(is_string($safeValue) && str_starts_with($safeValue, "'"),
        'CSV neutralize formula prefix: ' . bin2hex(substr($formulaValue, 0, 8)));
}
$vietnamese = $csvSafeMethod->invoke($csvController, 'Thiết bị máy chiếu');
csv_check($vietnamese === 'Thiết bị máy chiếu', 'CSV neutralize không làm mất tiếng Việt');

$adminLogin = getenv('NO1_TEST_ADMIN_LOGIN') ?: 'admin001';
$adminPass = getenv('NO1_TEST_ADMIN_PASS') ?: 'AdminDemo123';
$userLogin = getenv('NO1_TEST_USER_LOGIN') ?: 'user01@example.invalid';
$userPass = getenv('NO1_TEST_USER_PASS') ?: 'UserDemo123';
$admin = csv_login_session($adminLogin, $adminPass);
$user = csv_login_session($userLogin, $userPass);

$typeId = (int) $pdo->query("SELECT id FROM device_types WHERE code='MC' LIMIT 1")->fetchColumn();
$tag = 'T5B03CSV' . bin2hex(random_bytes(6));
$fixtureIds = [];
$specialTransactionId = null;
$oldUser = null;

try {
    $pdo->beginTransaction();
    $oldUser = $pdo->query("SELECT id,email,name FROM users WHERE id=1")->fetch(PDO::FETCH_ASSOC);
    $pdo->prepare("UPDATE users SET email=?, name=? WHERE id=1")->execute([
        '=user@example.invalid',
        "Giáo viên \t=1+1",
    ]);

    $deviceInsert = $pdo->prepare(
        'INSERT INTO devices(code,device_type_id,name,description,available_flag,created,updated) '
        . 'VALUES(?,?,?,?,1,NOW(),NOW())'
    );
    $transactionInsert = $pdo->prepare(
        'INSERT INTO transactions(device_id,user_id,classroom_id,start_transaction_plan,end_transaction_plan,'
        . 'borrow_note,returned_date,return_note,created,updated) VALUES(?,?,?,?,?,?,?,?,NOW(),NOW())'
    );
    $imageInsert = $pdo->prepare(
        'INSERT INTO transaction_images(transaction_id,type,file_name,sort_order,created) VALUES(?,?,?,?,NOW())'
    );

    for ($index = 1; $index <= 25; ++$index) {
        $code = $index === 1 ? 'CSV001' : 'C' . str_pad((string) $index, 5, '0', STR_PAD_LEFT);
        $name = $index === 1
            ? '=Thiết bị, \"đặc biệt\" & tiếng Việt'
            : "Thiết bị fixture $index";
        $deviceInsert->execute([$code, $typeId, $name, 'fixture CSV',]);
        $deviceId = (int) $pdo->lastInsertId();
        $fixtureIds[] = $deviceId;

        $returned = ($index === 1 || $index % 3 === 0) ? date('Y-m-d H:i:s', time() - 3600) : null;
        $borrowNote = $index === 1
            ? "=1+1, Ghi chú \"dấu\"\r\nDòng tiếng Việt"
            : "Ghi chú fixture $index";
        $returnNote = $index === 1
            ? "\t@SUM(1)+C2"
            : ($returned !== null ? "Đã trả fixture $index" : null);
        $transactionInsert->execute([
            $deviceId, 1, 1,
            date('Y-m-d H:i:s', time() - 7200),
            date('Y-m-d H:i:s', time() - 3600),
            $borrowNote, $returned, $returnNote,
        ]);
        $transactionId = (int) $pdo->lastInsertId();

        $borrowCount = $index === 1 ? 3 : 1;
        for ($image = 1; $image <= $borrowCount; ++$image) {
            $imageInsert->execute([$transactionId, 1, 'seed-borrow-' . str_pad((string) $index, 2, '0', STR_PAD_LEFT) . '-' . $image . '.png', $image]);
        }
        if ($returned !== null) {
            $returnCount = $index === 1 ? 2 : 1;
            for ($image = 1; $image <= $returnCount; ++$image) {
                $imageInsert->execute([$transactionId, 2, 'seed-return-' . str_pad((string) $index, 2, '0', STR_PAD_LEFT) . '-' . $image . '.png', $image]);
            }
        }
        if ($index === 1) {
            $specialTransactionId = $transactionId;
        }
    }
    $pdo->commit();

    $guest = csv_request([]);
    csv_check($guest['status'] === 403, 'Guest bị chặn 403');
    csv_check(str_starts_with(ltrim($guest['headers']), 'HTTP/'), 'Guest response có HTTP header');
    csv_check(str_contains($guest['headers'], 'application/json'), 'Guest lỗi trả JSON, không CSV');

    $userDenied = csv_request($user);
    csv_check($userDenied['status'] === 403, 'User bị chặn 403');
    csv_check(str_contains($userDenied['headers'], 'application/json'), 'User lỗi trả JSON, không CSV');

    $postDenied = csv_request($admin, [], 'POST');
    csv_check($postDenied['status'] === 405, 'POST export bị chặn 405');
    csv_check(str_contains($postDenied['headers'], 'application/json'), '405 không giả CSV');

    foreach ([['page' => '1'], ['per_page' => '20'], ['id' => '1'], ['device_q' => ['x']],
        ['borrower_q' => ['x']], ['device_q' => str_repeat('x', 101)], ['borrower_q' => str_repeat('x', 101)]] as $badQuery) {
        $bad = csv_request($admin, $badQuery);
        csv_check($bad['status'] === 422 && !str_contains(strtolower($bad['headers']), 'content-disposition:'),
            'Invalid/unsupported query is JSON 422 without attachment: ' . json_encode(array_keys($badQuery)));
    }
    $invalid = csv_request($admin, ['overdue' => '2']);
    csv_check($invalid['status'] === 422, 'Filter overdue sai trả 422');
    csv_check(str_contains($invalid['headers'], 'application/json'), '422 không tải CSV');

    $all = csv_request($admin);
    csv_check($all['status'] === 200, 'Admin tải CSV 200');
    csv_check(str_contains(strtolower($all['headers']), 'content-type: text/csv; charset=utf-8'), 'Content-Type CSV UTF-8');
    csv_check(str_contains(strtolower($all['headers']), 'content-disposition: attachment'), 'Content-Disposition attachment');
    csv_check((bool) preg_match('/filename="borrow_history_\d{8}_\d{6}\.csv"/', $all['headers']), 'Tên file borrow_history đúng mẫu');
    csv_check(str_starts_with($all['body'], "\xEF\xBB\xBF"), 'CSV có UTF-8 BOM');

    csv_check(str_contains(strtolower($all['headers']), 'access-control-expose-headers: content-disposition'),
        'CORS exposes exact server filename to Vue');
    csv_check(str_contains(strtolower($all['headers']), 'cache-control: no-store'), 'CSV is not cached');
    $allRows = csv_parse($all['body']);
    $expectedRows = $pdo->query('SELECT d.code FROM transactions t JOIN devices d ON d.id=t.device_id ORDER BY t.id DESC')->fetchAll(PDO::FETCH_COLUMN);
    csv_check(array_column(array_slice($allRows, 1), 1) === $expectedRows, 'All CSV rows/count/order equal SQL DESC, without pagination');
    csv_check(array_column(array_slice($allRows, 1), 0) === array_map('strval', range(1, count($expectedRows))), 'STT increases across every page');
    csv_check(count($allRows) > 21, '>20 kết quả được export');
    csv_check(count($allRows[0]) === 13, 'CSV đủ 13 cột');
    $expectedHeaders = [
        'STT', 'Mã thiết bị', 'Tên thiết bị', 'Email người mượn', 'Tên người mượn',
        'Phòng học', 'Bắt đầu dự kiến', 'Kết thúc dự kiến', 'Thời điểm trả',
        'Ghi chú lúc mượn', 'Ghi chú lúc trả', 'Số ảnh lúc mượn', 'Số ảnh lúc trả',
    ];
    csv_check($allRows[0] === $expectedHeaders, 'Header 13 cột khớp spec');
    csv_check(!array_intersect(['password', 'token', 'secret'], array_map('strtolower', $allRows[0])), 'CSV không export secret/token/password');

    $special = csv_request($admin, ['device_q' => 'CSV001']);
    csv_check($special['status'] === 200, 'Filter thiết bị CSV 200');
    $specialRows = csv_parse($special['body']);
    csv_check(count($specialRows) === 2, 'Filter thiết bị trả đúng 1 bản ghi');
    csv_check($specialRows[1][1] === 'CSV001', 'Filter thiết bị giữ mã đúng');
    csv_check(str_contains($specialRows[1][2], 'Thiết bị')
        && str_contains($specialRows[1][2], 'đặc biệt')
        && str_contains($specialRows[1][2], 'tiếng Việt'),
        'Tiếng Việt/dấu phẩy/quote giữ nội dung');
    csv_check($specialRows[1][9] === "'=1+1, Ghi chú \"dấu\"\r\nDòng tiếng Việt", 'HTTP CSV roundtrips quote/comma/CRLF/UTF-8 in one cell');
    csv_check(str_contains($special['body'], ',')
        && str_contains($special['body'], '"'),
        'CSV quote/dấu phẩy được escape/chưa thủ công');
    csv_check($specialRows[1][11] === '3' && $specialRows[1][12] === '2', 'Một/multi ảnh count borrow=3,return=2');
    csv_check(str_starts_with($specialRows[1][9], "'=1+1") || str_contains($specialRows[1][9], "'=1+1"), 'Ghi chú = prefix được neutralize');
    csv_check(str_starts_with($specialRows[1][10], "'") && str_contains($specialRows[1][10], '@SUM'), 'Ghi chú @ sau control được neutralize');

    $borrower = csv_request($admin, ['borrower_q' => '=user@example.invalid']);
    $borrowerRows = csv_parse($borrower['body']);
    csv_check(count($borrowerRows) - 1 === (int) $pdo->query('SELECT COUNT(*) FROM transactions WHERE user_id=1')->fetchColumn(),
        'Filter người mượn export đúng số bản ghi fixture; actual=' . count($borrowerRows));
    csv_check(str_starts_with($borrowerRows[1][3], "'"), 'Email người mượn = prefix được neutralize');
    csv_check(str_contains($borrowerRows[1][4], '=1+1'), 'Tên người mượn tiếng Việt giữ nội dung');

    $combined = csv_request($admin, ['device_q' => 'CSV001', 'borrower_q' => '=user@example.invalid']);
    csv_check(count(csv_parse($combined['body'])) === 2, 'Filter kết hợp trả đúng 1 bản ghi');

    $overdueExpected = (int) $pdo->query(
        'SELECT COUNT(*) FROM transactions WHERE returned_date IS NULL AND end_transaction_plan < NOW()'
    )->fetchColumn();
    $overdue = csv_request($admin, ['overdue' => '1']);
    csv_check(count(csv_parse($overdue['body'])) - 1 === $overdueExpected, 'Overdue CSV khớp tổng SQL');

    foreach ([['device_q' => 'CSV001'], ['device_q' => 'fixture'], ['borrower_q' => '=user@example.invalid'],
        ['device_q' => 'fixture', 'borrower_q' => '=user@example.invalid'], ['overdue' => '1'], ['overdue' => '0'],
        ['device_q' => '%_!'], ['device_q' => ' csv001 ']] as $filter) {
        $handle = curl_init(dirname(getenv('NO1_TEST_BASE_URL')) . '/history.php?' . http_build_query($filter));
        curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIE => $admin['cookie'], CURLOPT_NOPROXY => '*']);
        $list = json_decode((string) curl_exec($handle), true, 512, JSON_THROW_ON_ERROR);
        csv_check($list['success'] === true && count(csv_parse(csv_request($admin, $filter)['body'])) - 1 === $list['data']['pagination']['total'],
            'CSV filters share list validation/count: ' . json_encode($filter));
    }

    // The unbuffered cursor must restore the PDO option after normal exhaustion.
    $model = new HistoryModel($pdo);
    $buffered = $pdo->getAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY);
    foreach ($model->exportRows('CSV001', '', null) as $unused) {}
    csv_check($pdo->getAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY) === $buffered
        && (int) $pdo->query('SELECT 1')->fetchColumn() === 1, 'Unbuffered export closes cursor/restores PDO');

    // Isolated DDL fault, not a physical network disconnect. Restore before cleanup.
    $pdo->exec('RENAME TABLE transaction_images TO csv_test_images');
    try {
        $failed = csv_request($admin);
        csv_check($failed['status'] === 500 && str_contains($failed['headers'], 'application/json')
            && !str_contains(strtolower($failed['headers']), 'content-disposition:')
            && !str_starts_with($failed['body'], "\xEF\xBB\xBF"), 'SQL failure before output stays JSON500 without CSV attachment');
    } finally {
        $pdo->exec('RENAME TABLE csv_test_images TO transaction_images');
    }

    $adminId = (int) $pdo->query('SELECT id FROM admins WHERE login_id=' . $pdo->quote($adminLogin))->fetchColumn();
    $pdo->prepare('UPDATE admins SET actived_flag=0 WHERE id=?')->execute([$adminId]);
    try {
        $blocked = csv_request($admin);
        csv_check($blocked['status'] === 403 && str_contains($blocked['headers'], 'application/json')
            && !str_contains(strtolower($blocked['headers']), 'content-disposition:'), 'Disabled admin session is rejected without attachment');
    } finally {
        $pdo->prepare('UPDATE admins SET actived_flag=1 WHERE id=?')->execute([$adminId]);
    }
    $admin = csv_login_session($adminLogin, $adminPass);

    $none = csv_request($admin, ['device_q' => 'KHONGTONTAI999']);
    $noneRows = csv_parse($none['body']);
    csv_check(count($noneRows) === 1 && count($noneRows[0]) === 13, '0 kết quả vẫn chỉ có header 13 cột');

    $unreturned = csv_request($admin, ['device_q' => 'C00002']);
    $unreturnedRows = csv_parse($unreturned['body']);
    $expectedDate = $pdo->query("SELECT DATE_FORMAT(t.start_transaction_plan, '%Y-%m-%d %H:%i') FROM transactions t JOIN devices d ON d.id=t.device_id WHERE d.code='C00002'")->fetchColumn();
    csv_check($unreturnedRows[1][6] === $expectedDate, 'CSV date exactly equals stored UTC+7 time, without implicit conversion');
    csv_check($unreturnedRows[1][11] === '1' && $unreturnedRows[1][12] === '0', 'Single borrow image/open return counts are 1/0');
    csv_check($unreturnedRows[1][8] === '' && $unreturnedRows[1][10] === '', 'Chưa trả: thời điểm trả và ghi chú trả trống');
    csv_check((bool) preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $unreturnedRows[1][6])
        && (bool) preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $unreturnedRows[1][7]),
        'Ngày bắt đầu/kết thúc theo Y-m-d H:i');

    $logoutHandle = curl_init(dirname(getenv('NO1_TEST_BASE_URL')) . '/logout.php');
    curl_setopt_array($logoutHandle, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIE => $admin['cookie'],
        CURLOPT_NOPROXY => '*', CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Content-Type: application/json',
            'X-CSRF-Token: ' . $admin['token'],
        ],
        CURLOPT_POSTFIELDS => '{}',
    ]);
    curl_exec($logoutHandle);
    $revoked = csv_request(['cookie' => $admin['cookie']]);
    csv_check($revoked['status'] === 403, 'Phiên admin logout bị chặn');
    csv_check(str_contains($revoked['headers'], 'application/json'), 'Phiên bị khóa không tải CSV');
} finally {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($oldUser !== null) {
        $pdo->prepare("UPDATE users SET email=?,name=? WHERE id=?")->execute([
            $oldUser['email'], $oldUser['name'], (int) $oldUser['id'],
        ]);
    }
    if ($fixtureIds !== []) {
        $placeholders = implode(',', array_fill(0, count($fixtureIds), '?'));
        $pdo->prepare("DELETE FROM transactions WHERE device_id IN ($placeholders)")->execute($fixtureIds);
        $pdo->prepare("DELETE FROM devices WHERE id IN ($placeholders)")->execute($fixtureIds);
    }
}

echo 'TOTAL CSV: ' . $csvChecks . ' checks passed' . PHP_EOL;
