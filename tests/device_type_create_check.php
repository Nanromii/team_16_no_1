<?php
declare(strict_types=1);

// CLI only. Two PHP workers must serve the same disposable copy, DB and session directory.
if (PHP_SAPI !== 'cli') {
    exit;
}
function check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) {
        throw new RuntimeException($label);
    }
    ++$checks;
}

$checks = 0;
$root = isset($argv[1]) ? realpath($argv[1]) : false;
check($root && $root !== realpath(__DIR__ . '/../final-api'), 'Pass the temporary API root');
foreach (['model/device_types.php', 'controller/device_types.php'] as $file) {
    check(hash_file('sha256', "$root/app/$file") === hash_file('sha256', __DIR__ . "/../final-api/app/$file"), $file);
}
require_once "$root/app/common/db.php";
require_once "$root/app/common/auth.php";
$db = auth_prepare_db(db());
check($db->query('SELECT DATABASE()')->fetchColumn() === 'final_course_c03', 'Wrong DB');
check($db->query('SELECT @@session.time_zone')->fetchColumn() === '+07:00', 'Timezone');

function request(array $session, array|string $body, int $port = 8002, string $method = 'POST',
                 string $type = 'application/json', string $path = 'device_types.php'): CurlHandle
{
    $handle = curl_init("http://127.0.0.1:$port/app/controller/$path");
    $headers = ["Content-Type: $type"];
    if (isset($session['token'])) {
        $headers[] = 'X-CSRF-Token: ' . $session['token'];
    }
    curl_setopt_array($handle, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 10,
        CURLOPT_COOKIE => $session['cookie'] ?? '', CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers, CURLOPT_NOPROXY => '*',
    ]);
    if ($method === 'POST') {
        curl_setopt($handle, CURLOPT_POSTFIELDS, is_string($body) ? $body : json_encode($body, JSON_THROW_ON_ERROR));
    }
    return $handle;
}

function result(CurlHandle $handle, int $status, ?string $field = null, ?string $raw = null): mixed
{
    $raw ??= curl_exec($handle);
    $actual = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    check($status === $actual, "Expected $status $field, got $actual");
    $body = substr($raw, curl_getinfo($handle, CURLINFO_HEADER_SIZE));
    if ($status === 204) {
        check($body === '', 'Empty OPTIONS');
        return null;
    }
    if ($status === 405) {
        check((bool) preg_match('/^Allow: .*\bPOST\b/im', $raw), 'Allow POST');
    }
    $json = json_decode($body, false, 512, JSON_THROW_ON_ERROR);
    check($json->success === ($status < 300) && $json->code === $status && is_object($json->errors)
        && is_string($json->message) && property_exists($json, 'data'), 'Envelope');
    if ($status >= 400) {
        check($json->data === null && !preg_match('/SQLSTATE|PDOException|Stack trace|uq_device_types/i', $body), 'Error leak');
    }
    if ($field !== null) {
        check(!empty($json->errors->$field), "Missing errors.$field");
    }
    return $json->data;
}

function fixture(string $role, int $port = 8002): array
{
    global $db;
    session_id('');
    auth_start_session();
    $model = new AuthModel($db);
    if ($role === 'admin') {
        auth_establish_admin_session($model->findAdminById(1));
    } elseif ($role === 'user') {
        auth_establish_user_session($model->findUserById(1));
    }
    $session = ['cookie' => session_name() . '=' . session_id()];
    session_write_close();
    $data = result(request($session, '', $port, 'GET', path: 'session.php'), 200);
    check(($data->role ?? 'guest') === $role && !empty($data->csrf_token), "Fixture $role");
    return $session + ['token' => $data->csrf_token];
}

function snapshot(PDO $db): array
{
    return $db->query('SELECT * FROM device_types ORDER BY id')->fetchAll();
}

function race(PDO $db, array $sessions, array $inputs, string $field): void
{
    $multi = curl_multi_init();
    $handles = [];
    foreach ([8002, 18002] as $i => $port) {
        $input = $inputs[$i];
        result(request($sessions[$i], ['step' => 'validate'] + $input, $port), 200);
        $handles[] = $handle = request($sessions[$i], ['step' => 'create'] + $input, $port);
        curl_multi_add_handle($multi, $handle);
    }
    // Both prechecks may read. Release only once both INSERTs are waiting on the table.
    $db->exec('LOCK TABLES device_types READ');
    try {
        $deadline = microtime(true) + 5;
        do {
            curl_multi_exec($multi, $active);
            curl_multi_select($multi, 0.02);
            $waiting = array_filter($db->query('SHOW FULL PROCESSLIST')->fetchAll(),
                fn($row) => $row['db'] === 'final_course_c03' && str_starts_with($row['Info'] ?? '', 'INSERT INTO device_types'));
        } while (count($waiting) < 2 && $active && microtime(true) < $deadline);
    } finally {
        $db->exec('UNLOCK TABLES');
    }
    do {
        curl_multi_exec($multi, $active);
        if ($active) {
            curl_multi_select($multi, 0.1);
        }
    } while ($active);
    check(count($waiting) === 2, "Both $field inserts reached the barrier");
    usort($handles, fn($a, $b) => curl_getinfo($a, CURLINFO_RESPONSE_CODE) <=> curl_getinfo($b, CURLINFO_RESPONSE_CODE));
    result($handles[0], 201, raw: curl_multi_getcontent($handles[0]));
    result($handles[1], 422, $field, curl_multi_getcontent($handles[1]));
    $count = $db->prepare("SELECT COUNT(*) FROM device_types WHERE $field = ?");
    $count->execute([$inputs[0][$field]]);
    check($count->fetchColumn() === 1, "One winner: $field");
}

$guest = fixture('guest');
$user = fixture('user');
$admin = fixture('admin');
$second = fixture('admin', 18002);
$before = snapshot($db);
$codes = ['ZA', 'ZB', 'ZC', 'ZD', 'ZE', 'ZF'];
check(!array_intersect($codes, array_column($before, 'code')), 'Use fresh seed data');
$base = ['code' => 'ZA', 'name' => '  Đ  ', 'max_hours' => 1];
try {
    result(request([], '', method: 'OPTIONS'), 204);
    result(request([], '', method: 'PATCH'), 405);
    result(request($admin, '{'), 400);
    result(request($admin, '[]'), 400);
    result(request($admin, $base, type: 'text/plain'), 415);
    result(request($admin, str_repeat('x', 1048577)), 413);
    foreach (['id=1', 'id=', 'id[]=1', 'id=1&q=test'] as $query) {
        result(request($admin, $base, path: "device_types.php?$query"), 400);
    }
    foreach (['validate', 'create'] as $step) {
        foreach (['q=test', 'page=1', 'extra[]=1'] as $query) {
            result(request($admin, ['step' => $step] + $base, path: "device_types.php?$query"), 422);
        }
    }
    result(request($admin, $base), 422, 'step');
    result(request($admin, ['step' => 'update'] + $base), 422, 'step');
    foreach (['validate', 'create'] as $step) {
        $valid = ['step' => $step] + $base;
        foreach ([$guest, $user, ['cookie' => $admin['cookie']], ['token' => $second['token']] + $admin] as $invalid) {
            result(request($invalid, $valid), 403);
        }
        foreach (['code', 'name', 'max_hours'] as $key) {
            result(request($admin, array_diff_key($valid, [$key => true])), 422, $key);
        }
        foreach ([
            'code' => ['', 'X', 'XXX', 'ab', 'A1', 'ĐA', "ZA\n", ' ZA', null, [], 'MC'],
            'name' => ['', " \u{a0}\t", str_repeat('ệ', 51), null, true, [], 'Máy chiếu', 'MÁY CHIẾU', 'may chieu'],
            'description' => [str_repeat('ệ', 501), null, [], 5],
            'id' => [null, 4],
        ] as $key => $cases) {
            foreach ($cases as $value) {
                result(request($admin, [$key => $value] + $valid), 422, $key);
            }
        }
        foreach (['0', '-1', '169', '1.2', '8.0', '8e0', '"8"', 'true', 'null', '[]', '{}'] as $literal) {
            $raw = str_replace('"max_hours":1', '"max_hours":' . $literal, json_encode($valid));
            result(request($admin, $raw), 422, 'max_hours');
        }
    }
    foreach ([1, 8, 168] as $hours) {
        $data = result(request($admin, ['step' => 'validate', 'max_hours' => $hours] + $base), 200);
        check((array) $data === ['valid' => true], 'validate shape');
    }
    check($before === snapshot($db), 'No changes from validate or rejected requests');
    foreach ([$base, ['code' => 'ZB', 'name' => str_repeat('ộ', 50), 'max_hours' => 168,
        'description' => str_repeat('🛠', 500)]] as $input) {
        $body = ['step' => 'create', 'created' => '2001-01-01', 'updated' => '2001-01-01', 'device_count' => 9] + $input;
        $data = result(request($admin, $body), 201);
        check(is_int($data->id) && $data->id > 0 && $data->device_count === 0 && count((array) $data) === 6
            && $data->max_hours === $input['max_hours'] && $data->name === trim($input['name'])
            && $data->code === $input['code'] && $data->description === ($input['description'] ?? ''), 'Public shape');
        $stored = $db->prepare('SELECT code, name, max_hours, description, ABS(TIMESTAMPDIFF(SECOND, created, NOW())) AS age, created = updated AS synced FROM device_types WHERE id = ?');
        $stored->execute([$data->id]);
        $row = $stored->fetch();
        check($row['age'] < 30 && $row['synced'] && $row['code'] === $data->code && $row['name'] === $data->name
            && $row['max_hours'] === $data->max_hours && $row['description'] === $data->description, 'Stored values / audit');
    }
    result(request($admin, ['step' => 'create', 'name' => 'Changed'] + $base), 422, 'code');
    race($db, [$admin, $second], [
        ['code' => 'ZC', 'name' => 'C03 A', 'max_hours' => 8],
        ['code' => 'ZC', 'name' => 'C03 B', 'max_hours' => 8],
    ], 'code');
    race($db, [$admin, $second], [
        ['code' => 'ZD', 'name' => 'C03 C', 'max_hours' => 8],
        ['code' => 'ZE', 'name' => 'c03 c', 'max_hours' => 8],
    ], 'name');
    check(count(snapshot($db)) === count($before) + 4, 'Two direct creates + two race winners');

    // Review regression: trim optional description before counting and storing.
    foreach ([" \t\u{a0}\u{FEFF}\n" => '', " \u{a0}Nội dung\nở giữa\u{FEFF} " => "Nội dung\nở giữa",
              ' ' . str_repeat('ệ', 500) . ' ' => str_repeat('ệ', 500)] as $raw => $expected) {
        $input = ['code' => 'ZF', 'name' => 'C03 ghép C02', 'max_hours' => 8, 'description' => $raw];
        result(request($admin, ['step' => 'validate'] + $input), 200);
        $created = result(request($admin, ['step' => 'create'] + $input), 201);
        try {
            check($created->description === $expected, 'Trimmed public description');
            $stored = $db->prepare('SELECT description FROM device_types WHERE id = ?');
            $stored->execute([$created->id]);
            check($stored->fetchColumn() === $expected, 'Trimmed stored description');
            $detail = result(request($admin, '', method: 'GET', path: 'device_types.php?id=' . $created->id), 200);
            check($detail == $created, 'C02 detail reads C03 create');
            $list = result(request($admin, '', method: 'GET', path: 'device_types.php?q=ZF'), 200);
            check(count($list->items) === 1 && $list->items[0] == $created, 'C02 list reads C03 create');
            $options = result(request($admin, '', method: 'GET', path: 'device_type_options.php'), 200);
            $option = array_values(array_filter($options->items, fn($item) => $item->id === $created->id));
            check(count($option) === 1 && count((array) $option[0]) === 4 && $option[0]->code === 'ZF', 'C02 options includes C03 create');
            result(request([], '', method: 'GET', path: 'device_types.php'), 403);
            result(request($user, '', method: 'GET', path: 'device_type_options.php'), 403);
            result(request($admin, '', method: 'DELETE', path: 'device_types.php?id=4'), 409);
            result(request($admin, '', method: 'DELETE', path: 'device_types.php?id=' . $created->id), 200);
            result(request($admin, '', method: 'GET', path: 'device_types.php?id=' . $created->id), 404);
        } finally {
            $db->prepare('DELETE FROM device_types WHERE id = ?')->execute([$created->id]);
        }
    }
} finally {
    $db->prepare('DELETE FROM device_types WHERE code IN (?, ?, ?, ?, ?, ?)')->execute($codes);
}
check(snapshot($db) === $before, 'Restored fixture rows');
echo "PASS: $checks assertions, including two concurrent INSERT pairs.\n";
