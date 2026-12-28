<?php
declare(strict_types=1);
// Real PDO/HTTP checks. Never point this writer at a development API/database.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = realpath($argv[1] ?? '');
$source = realpath(__DIR__ . '/../final-api');
if (!$root || $root === $source) throw new RuntimeException('Pass a disposable API copy.');
$base = getenv('NO1_TEST_BASE_URL') ?: '';
$parts = parse_url($base);
if (($parts['host'] ?? '') !== '127.0.0.1' || ($parts['port'] ?? 0) !== 8000
    || ($parts['path'] ?? '') !== '/app/controller/devices.php') {
    throw new RuntimeException('Set explicit local NO1_TEST_BASE_URL ending /devices.php on port 8000.');
}
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source . '/app', FilesystemIterator::SKIP_DOTS)) as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') continue;
    $relative = substr($file->getPathname(), strlen($source) + 1);
    if (str_replace('\\', '/', $relative) === 'app/common/db.php') continue;
    if (!is_file("$root/$relative") || hash_file('sha256', "$root/$relative") !== hash_file('sha256', $file->getPathname())) {
        throw new RuntimeException('Sync disposable source first: ' . $relative);
    }
}
require_once "$root/app/common/db.php";
require_once "$root/app/common/auth.php";
require_once "$root/app/model/admin_overview.php";
$db = auth_prepare_db(db());
$dsn = getenv('NO1_TEST_DSN') ?: throw new RuntimeException('Set NO1_TEST_DSN.');
$testUser = getenv('NO1_TEST_USER') ?: 'root';
$testPass = getenv('NO1_TEST_PASS') !== false ? getenv('NO1_TEST_PASS') : '';
$other = new PDO($dsn, $testUser, $testPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$identity = 'SELECT DATABASE(), @@hostname, @@port';
if ($db->query($identity)->fetch(PDO::FETCH_NUM) !== $other->query($identity)->fetch(PDO::FETCH_NUM)
    || $db->query('SELECT DATABASE()')->fetchColumn() !== 'final_course_t5_c01'
    || (int) $db->query('SELECT @@port')->fetchColumn() === 3306) {
    throw new RuntimeException('Only isolated final_course_t5_c01 on a non-3306 port is allowed.');
}
$checks = 0; $jars = []; $deviceIds = []; $transactionIds = []; $emptyDb = false;
function check(bool $ok, string $label): void {
    global $checks;
    if (!$ok) throw new RuntimeException('FAIL: ' . $label);
    echo 'PASS ' . ++$checks . ': ' . $label . PHP_EOL;
}
function request(array $session, string $path, int $status = 200, ?array $body = null, string $method = 'GET'): object {
    global $base;
    $ch = curl_init(dirname($base) . '/' . $path);
    $headers = ['Accept: application/json'];
    if (isset($session['token'])) $headers[] = 'X-CSRF-Token: ' . $session['token'];
    if ($body !== null) $headers[] = 'Content-Type: application/json';
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_NOPROXY => '*',
        CURLOPT_COOKIEFILE => $session['jar'] ?? '', CURLOPT_COOKIEJAR => $session['jar'] ?? '',
        CURLOPT_HTTPHEADER => $headers, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 15]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_THROW_ON_ERROR));
    $raw = curl_exec($ch);
    check($raw !== false, 'HTTP transport');
    $actual = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $content = substr($raw, $size);
    check($actual === $status, "$path status $status (actual $actual)");
    $result = json_decode($content, false, flags: JSON_THROW_ON_ERROR);
    check($result->code === $status && $result->success === ($status < 300) && is_object($result->errors), 'JSON envelope');
    check(str_contains(strtolower(substr($raw, 0, $size)), 'cache-control: no-store'), 'No protected HTTP cache');
    check(!preg_match('/SQLSTATE|PDOException|Stack trace|[A-Z]:[\\\\\/]/', $content), 'No SQL/stack/local path leaks');
    if ($status >= 400) check($result->data === null, 'Failure has no protected data');
    if ($status === 405) check(str_contains(substr($raw, 0, $size), 'Allow: GET'), 'Method Allow header');
    unset($ch); // Flush regenerated login cookie before the next request.
    return $result;
}
function login(string $name, string $password): array {
    global $jars;
    $jar = tempnam(sys_get_temp_dir(), 't5-c01-'); $jars[] = $jar;
    $s = ['jar' => $jar];
    $s['token'] = request($s, 'session.php')->data->csrf_token;
    request($s, 'login.php', 200, ['login' => $name, 'password' => $password], 'POST');
    $s['token'] = request($s, 'session.php')->data->csrf_token;
    return $s;
}
function assertProjection(PDO $db, array $projection): void {
    $at = $db->quote($projection['generated_at']);
    $expected = [
        'devices_total' => (int) $db->query('SELECT COUNT(id) FROM devices')->fetchColumn(),
        'devices_available' => (int) $db->query('SELECT COUNT(id) FROM devices WHERE available_flag=1')->fetchColumn(),
        'devices_broken' => (int) $db->query('SELECT COUNT(id) FROM devices WHERE available_flag=0')->fetchColumn(),
        'open_loans' => (int) $db->query('SELECT COUNT(id) FROM transactions WHERE returned_date IS NULL')->fetchColumn(),
        'overdue_loans' => (int) $db->query("SELECT COUNT(id) FROM transactions WHERE returned_date IS NULL AND end_transaction_plan < $at")->fetchColumn(),
        'loans_today' => (int) $db->query("SELECT COUNT(id) FROM transactions WHERE DATE(created)=DATE($at)")->fetchColumn(),
    ];
    check($projection['summary'] === $expected, 'All KPI numbers match independent SQL');
    $ids = $db->query("SELECT id FROM transactions WHERE returned_date IS NULL AND end_transaction_plan < $at ORDER BY end_transaction_plan,id LIMIT 5")->fetchAll(PDO::FETCH_COLUMN);
    check(array_column($projection['overdue_items'], 'id') === array_map('intval', $ids), 'Oldest five and stable ID tie-break match SQL');
    check($projection['timezone'] === '+07:00', 'Explicit UTC+7 contract');
    foreach ($projection['overdue_items'] as $row) {
        $seconds = (int) $db->query('SELECT TIMESTAMPDIFF(SECOND,' . $db->quote($row['end_transaction_plan']) . ",$at)")->fetchColumn();
        check($row['overdue_seconds'] === $seconds && $seconds > 0, 'Server-clock duration in integer seconds');
        check(isset($row['device']['code'], $row['device']['name'], $row['user']['name'], $row['classroom']['name'], $row['classroom']['building']), 'Complete table fields');
        check(!isset($row['user']['email']), 'Overview does not overfetch borrower email');
    }
}
try {
    $admin = login('admin001', 'AdminDemo123');
    $user = login('user01@example.invalid', 'UserDemo123');
    request([], 'dashboard.php', 403);
    request($user, 'dashboard.php', 403);
    foreach (['POST', 'PUT', 'DELETE'] as $method) request($admin, 'dashboard.php', 405, null, $method);
    request($admin, 'dashboard.php?date=2026-01-01', 422);
    assertProjection($db, (array) json_decode(json_encode(request($admin, 'dashboard.php')->data), true));

    $model = new AdminOverviewModel($db);
    $epoch = (new DateTimeImmutable('2026-12-27 00:00:00', new DateTimeZone('+07:00')))->getTimestamp();
    $db->exec('SET timestamp=' . $epoch);
    $midnightBaseline = $model->overview()['summary'];
    $db->exec('SET timestamp=DEFAULT');
    // The HTTP view must see our exact private DB before any more fixture writes.
    $insert = $db->prepare('INSERT INTO devices(code,device_type_id,name,description,available_flag) VALUES(?,1,?,?,?)');
    for ($i = 0; $i < 9; $i++) {
        $insert->execute(['MC' . strtoupper(bin2hex(random_bytes(2))), 'T5 overview fixture ' . $i, 'Disposable', $i === 8 ? 0 : 1]);
        $deviceIds[] = (int) $db->lastInsertId();
    }
    $baseline = request($admin, 'dashboard.php')->data;
    check($baseline->summary->devices_total === (int) $db->query('SELECT COUNT(*) FROM devices')->fetchColumn(), 'HTTP confirms fixture DB identity');
    $loan = $db->prepare('INSERT INTO transactions(device_id,user_id,classroom_id,start_transaction_plan,end_transaction_plan,borrow_note,returned_date,created) VALUES(?,1,1,?,?,?,?,?)');
    $fixed = '2026-12-27 00:00:00';
    foreach ($deviceIds as $i => $id) {
        $end = $i < 7 ? ($i < 2 ? '2026-12-20 00:00:00' : "2026-12-2" . ($i - 1) . ' 00:00:00') : '2026-12-27 00:00:00';
        $loan->execute([$id, '2026-01-01 00:00:00', $end, '', $i === 8 ? '2026-12-28 00:00:00' : null,
            $i === 0 ? '2026-12-26 23:59:59' : ($i === 1 ? '2026-12-28 00:00:00' : $fixed)]);
        $transactionIds[] = (int) $db->lastInsertId();
    }
    // Multiple image rows must not multiply summary or table entries.
    $image = $db->prepare('INSERT INTO device_images(device_id,file_name,sort_order) VALUES(?,?,?)');
    $transactionImage = $db->prepare('INSERT INTO transaction_images(transaction_id,type,file_name,sort_order) VALUES(?,1,?,?)');
    for ($i = 1; $i <= 3; $i++) {
        $image->execute([$deviceIds[0], 'seed-device-01.png', $i]);
        $transactionImage->execute([$transactionIds[0], 'seed-borrow-01.png', $i]);
    }
    $model = new AdminOverviewModel($db);
    // SET timestamp is scoped to this test connection only: exact NOW and midnight boundaries.
    foreach (['2026-12-27 00:00:00', '2026-12-27 23:59:59', '2026-12-28 00:00:00'] as $clock) {
        $epoch = (new DateTimeImmutable($clock, new DateTimeZone('+07:00')))->getTimestamp();
        $db->exec('SET timestamp=' . $epoch);
        $projection = $model->overview();
        check($projection['generated_at'] === $clock, 'Pinned DB clock ' . $clock);
        assertProjection($db, $projection);
        check(count($projection['overdue_items']) === 5, 'More than five overdue rows capped to five');
        check(array_slice(array_column($projection['overdue_items'], 'id'), 0, 2) === array_slice($transactionIds, 0, 2), 'Same due time uses ascending transaction ID');
        if ($clock === $fixed) {
            check($projection['summary']['open_loans'] === $baseline->summary->open_loans + 8, 'Late returned excluded; future due remains open');
            check($projection['summary']['overdue_loans'] === $midnightBaseline['overdue_loans'] + 7, 'Exact NOW is not overdue, late returned is not overdue');
            check($projection['summary']['loans_today'] === $midnightBaseline['loans_today'] + 7, 'created, not planned start, counts [midnight,next midnight)');
        }
    }
    $db->exec('SET timestamp=DEFAULT');
    $live = request($admin, 'dashboard.php')->data;
    assertProjection($db, json_decode(json_encode($live), true));
    $history = request($admin, 'history.php?overdue=1&per_page=20')->data;
    check($history->pagination->total === $live->summary->overdue_loans, 'Overview link filter matches actual History count');
    foreach ($history->items as $item) check($item->is_overdue && $item->returned_date === null, 'History contains only unreturned overdue rows');
    $beforeReturn = $live->summary->overdue_loans;
    $update = $db->prepare('UPDATE transactions SET returned_date=NOW() WHERE id=?');
    $update->execute([$transactionIds[0]]);
    $afterReturn = request($admin, 'dashboard.php')->data;
    check($afterReturn->summary->overdue_loans === $beforeReturn - 1 && $afterReturn->summary->open_loans === $live->summary->open_loans - 1, 'Returning updates both KPI values');
    check(!in_array($transactionIds[0], array_column($afterReturn->overdue_items, 'id'), true), 'Returned row removed from oldest-five table');

    // Empty DB uses a fresh schema, never DELETE/TRUNCATE any seed or development data.
    $db->exec('CREATE DATABASE final_course_t5_c01_empty CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $emptyDb = true;
    $empty = new PDO(str_replace('dbname=final_course_t5_c01;', 'dbname=final_course_t5_c01_empty;', $dsn), $testUser, $testPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $empty->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
    $zero = (new AdminOverviewModel($empty))->overview();
    check(array_sum($zero['summary']) === 0 && $zero['overdue_items'] === [], 'Empty DB yields real numeric zero and empty list');
    check(!$empty->inTransaction() && !$db->inTransaction(), 'Read snapshot transactions are closed');
    foreach (['SELECT COUNT(*) FROM devices WHERE available_flag=1', "SELECT COUNT(*) FROM transactions WHERE returned_date IS NULL AND end_transaction_plan < NOW()", 'SELECT COUNT(*) FROM transactions WHERE created>=CURDATE() AND created<CURDATE()+INTERVAL 1 DAY'] as $sql) {
        $plan = $db->query('EXPLAIN ' . $sql)->fetch(PDO::FETCH_ASSOC);
        check($plan['key'] !== null && $plan['Extra'] !== null && str_contains($plan['Extra'], 'Using index'), 'Existing covering index supports KPI query');
    }
    echo "Completed $checks overview HTTP/PDO checks.\n";
} finally {
    $db->exec('SET timestamp=DEFAULT');
    foreach ($transactionIds as $id) $db->exec('DELETE FROM transactions WHERE id=' . $id);
    foreach ($deviceIds as $id) $db->exec('DELETE FROM devices WHERE id=' . $id);
    if ($emptyDb) $db->exec('DROP DATABASE final_course_t5_c01_empty'); // exact disposable DB created above
    foreach ($jars as $jar) if (is_file($jar)) unlink($jar);
}
