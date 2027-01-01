<?php
declare(strict_types=1);
/**
 * Real HTTP/PDO B03 acceptance suite, CLI only. No application test endpoint/mocks.
 * Usage: php tests/device_create_edit_check.php <DISPOSABLE_API_ROOT>
 * NO1_TEST_DSN / USER / PASS identify final_course_t4_b03 (or _b02).
 * NO1_TEST_BASE_URL=http://127.0.0.1:8000/app/controller/devices.php
 * NO1_TEST_BASE_URL_2 optionally selects a second server serving THE SAME copy/DB
 * (needed for Windows single-worker php -S; otherwise use a multiworker server).
 * Admin credentials: NO1_TEST_ADMIN_LOGIN/PASS, defaults match disposable seed.
 * Requires curl, pdo_mysql, fileinfo, mbstring; DB account needs TRIGGER/PROCESS.
 * NO1_CHECK_413=1 enables server post_max_size test; NO1_TEST_POST_LIMIT_BYTES
 * specifies its configured limit (default 8 MiB). No runtime claimed by lint.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$checks = 0;
function check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) throw new RuntimeException('FAIL: ' . $label);
    ++$checks;
}
function endpoint(string $path): string
{
    global $requestBase;
    $base = $requestBase ?? getenv('NO1_TEST_BASE_URL');
    return substr($base, 0, strrpos($base, '/') + 1) . $path;
}
function curl_request(array $session, array $query, array $fields, ?array $file = null,
    string $method = 'POST', string $path = 'devices.php'): CurlHandle
{
    $url = endpoint($path) . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
    $ch = curl_init($url);
    $headers = ['Accept: application/json', 'Expect:'];
    if (isset($session['token'])) $headers[] = 'X-CSRF-Token: ' . $session['token'];
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 35,
        CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_NOPROXY => '*', CURLOPT_COOKIE => $session['cookie'] ?? '',
        CURLOPT_HTTPHEADER => $headers, CURLOPT_CUSTOMREQUEST => $method]);
    if ($method === 'POST') {
        $post = [];
        $flatten = function (string $name, mixed $value) use (&$flatten, &$post): void {
            if (is_array($value)) {
                foreach ($value ?: [''] as $key => $item) $flatten($name . '[' . $key . ']', $item);
            } else $post[$name] = $value ?? '';
        };
        foreach ($fields as $name => $value) $flatten($name, $value);
        if ($file !== null) $post['image'] = new CURLFile($file['path'], $file['mime'], $file['name']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
    }
    return $ch;
}
function raw_request(array $session, array $query, string $body, string $contentType,
    string $method = 'POST', string $path = 'devices.php'): CurlHandle
{
    $ch = curl_request($session, $query, [], method: $method, path: $path);
    $headers = ['Accept: application/json', 'Expect:', 'Content-Type: ' . $contentType];
    if (isset($session['token'])) $headers[] = 'X-CSRF-Token: ' . $session['token'];
    curl_setopt_array($ch, [CURLOPT_HTTPHEADER => $headers, CURLOPT_POSTFIELDS => $body]);
    return $ch;
}
function response(CurlHandle $ch, string $raw): object
{
    $body = substr($raw, curl_getinfo($ch, CURLINFO_HEADER_SIZE));
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    try { $json = json_decode($body, false, 512, JSON_THROW_ON_ERROR); }
    catch (Throwable $e) { throw new RuntimeException("Non-JSON HTTP $status response (" . strlen($body) . ' bytes)', 0, $e); }
    check(is_object($json) && ($json->success ?? null) === ($status < 300)
        && ($json->code ?? null) === $status && is_object($json->errors ?? null)
        && is_string($json->message ?? null) && property_exists($json, 'data'), "HTTP $status envelope/types");
    if ($status >= 400) check($json->data === null
        && !preg_match('/SQLSTATE|PDOException|Stack trace|uq_devices|[A-Z]:[\\\\\/]/i', $body), 'Safe error without driver/path disclosure');
    return $json;
}
function expect_json(CurlHandle $handle, int $expectedStatus, ?string $expectedErrorField = null): mixed
{
    $raw = curl_exec($handle);
    check($raw !== false, 'HTTP transport error ' . curl_errno($handle));
    $json = response($handle, (string) $raw);
    check($json->code === $expectedStatus, "Expected HTTP $expectedStatus, got {$json->code}; error fields: " . implode(',', array_keys((array) $json->errors)));
    if ($expectedErrorField !== null) check(isset($json->errors->{$expectedErrorField})
        && is_string($json->errors->{$expectedErrorField}), 'errors.' . $expectedErrorField);
    return $json->data;
}
function login_session(string $login, string $password): array
{
    $cookie = '';
    $send = function (string $path, ?array $body = null, ?string $token = null) use (&$cookie): object {
        $session = ['cookie' => $cookie];
        if ($token !== null) $session['token'] = $token;
        $ch = $body === null ? curl_request($session, [], [], method: 'GET', path: $path)
            : raw_request($session, [], json_encode($body, JSON_THROW_ON_ERROR), 'application/json', path: $path);
        $raw = curl_exec($ch);
        check($raw !== false, 'Session HTTP transport');
        $headers = substr((string) $raw, 0, curl_getinfo($ch, CURLINFO_HEADER_SIZE));
        if (preg_match_all('/^Set-Cookie:\s*([^;\r\n]+)/mi', $headers, $matches) && $matches[1]) $cookie = end($matches[1]);
        $json = response($ch, (string) $raw);
        check($json->code === 200, 'Session/login succeeds');
        return $json->data;
    };
    $guest = $send('session.php');
    $send('login.php', ['login' => $login, 'password' => $password], $guest->csrf_token);
    $after = $send('session.php');
    return ['cookie' => $cookie, 'token' => $after->csrf_token];
}
function image_fixture(string $kind = 'png'): array
{
    global $tmpDir;
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
    $bytes = match ($kind) {
        'exact' => $png . str_repeat('x', 2 * 1024 * 1024 - strlen($png)),
        'big' => $png . str_repeat('x', 2 * 1024 * 1024 + 1 - strlen($png)),
        'gif' => base64_decode('R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw=='),
        'jpg', 'jpeg' => base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9oADAMBAAIAAwAAABD/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAEFAP/EABQRBAAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAT8Q/8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//9oACAECAAEFAP/EABQQAQAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//2Q=='),
        'fake' => 'not an image', 'empty' => '', default => $png,
    };
    $extension = match ($kind) { 'gif' => 'gif', 'jpg', 'jpeg' => $kind, 'mismatch' => 'jpg', 'extension' => 'php', default => 'png' };
    $path = $tmpDir . '/' . bin2hex(random_bytes(6));
    check(file_put_contents($path, $bytes) === strlen($bytes), 'Create private upload fixture');
    // Deliberately false client MIME: the server must trust the content instead.
    return ['path' => $path, 'mime' => $kind === 'fake' ? 'image/png' : 'text/plain', 'name' => 'photo.' . $extension];
}
function disk_snapshot(string $directory): array
{
    $out = [];
    foreach (new DirectoryIterator($directory) as $file) {
        if ($file->isDot()) continue;
        if ($file->isLink()) throw new RuntimeException('Refusing symlink in disposable upload directory.');
        $out[$file->getFilename()] = $file->isFile() ? hash_file('sha256', $file->getPathname()) : 'directory';
    }
    ksort($out);
    return $out;
}
function data_snapshot(): array
{
    global $pdo, $apiRoot;
    $out = [];
    foreach (['device_types', 'devices', 'device_images', 'transactions', 'transaction_images', 'classrooms'] as $table)
        $out[$table] = $pdo->query("SELECT * FROM $table ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    foreach (['device', 'borrow'] as $directory) $out['files_' . $directory] = disk_snapshot("$apiRoot/web/$directory");
    return $out;
}
function readonly_request(CurlHandle $ch, int $status, ?string $field = null): mixed
{
    $before = data_snapshot();
    $result = expect_json($ch, $status, $field);
    check(data_snapshot() === $before, 'Validate/rejected request preserves every row and file hash');
    return $result;
}
function fixture_type(): array
{
    global $pdo, $ownedTypes, $tag;
    $exists = $pdo->prepare('SELECT 1 FROM device_types WHERE code=?');
    for ($i = 0; $i < 676; ++$i) {
        $code = chr(65 + intdiv($i, 26)) . chr(65 + $i % 26);
        $exists->execute([$code]);
        if ($exists->fetchColumn() !== false) continue;
        // C01 can free an old code while keeping its old name: fixture names
        // must be unique independently of the currently available prefix.
        $name = "$tag $code " . bin2hex(random_bytes(4));
        $pdo->prepare('INSERT INTO device_types(code,name,max_hours,description) VALUES(?,?,8,?)')->execute([$code, $name, $tag]);
        $id = (int) $pdo->lastInsertId(); $ownedTypes[$id] = $code;
        return ['id' => $id, 'code' => $code, 'name' => $name];
    }
    throw new RuntimeException('No unused type prefix for disposable fixture.');
}
function fields(array $type, string $suffix = '0001', string $step = 'create'): array
{
    global $tag;
    return ['step' => $step, 'code' => $type['code'] . $suffix, 'device_type_id' => (string) $type['id'],
        'name' => $tag . ' device', 'description' => $tag . ' description', 'available_flag' => '1'];
}
function fixture_device(array $type, string $suffix): int
{
    global $pdo, $ownedDevices, $tag;
    $pdo->prepare('INSERT INTO devices(code,device_type_id,name,description) VALUES(?,?,?,?)')
        ->execute([$type['code'] . $suffix, $type['id'], "$tag fixture", $tag]);
    $id = (int) $pdo->lastInsertId(); $ownedDevices[$id] = true;
    return $id;
}
function save_create(array $input, array $image): object
{
    global $admin, $ownedDevices;
    $item = expect_json(curl_request($admin, [], $input, $image), 201);
    $ownedDevices[$item->id] = true;
    public_device($item);
    return $item;
}
function public_device(object $item): void
{
    global $apiRoot, $pdo;
    $keys = array_keys((array) $item); sort($keys);
    $expected = ['id','code','device_type_id','device_type','name','description','available_flag','loan_status','image','images','created']; sort($expected);
    check($keys === $expected && is_int($item->id) && is_int($item->device_type_id)
        && is_int($item->available_flag) && is_int($item->device_type->id) && is_int($item->device_type->max_hours), 'Exact safe device projection and integer types');
    check($item->image !== null && is_int($item->image->id) && $item->image->sort_order === 1
        && preg_match('/\A[a-f0-9]{32}\.(?:png|gif|jpe?g)\z/', $item->image->file_name) === 1
        && is_file("$apiRoot/web/device/{$item->image->file_name}"), 'One generated stored image projection');
    check(is_array($item->images) && count($item->images) === 1 && $item->images[0] == $item->image, 'Ordered images[] projection matches primary image');
    check((new DeviceModel($pdo))->find($item->id) === json_decode(json_encode($item, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR), 'HTTP projection matches injected model/DB');
    $s = $pdo->prepare('SELECT COUNT(*) FROM device_images WHERE device_id=?'); $s->execute([$item->id]);
    check((int) $s->fetchColumn() === 1, 'Exactly one image row');
}
function type_request(array $session, array $type, string $newCode): CurlHandle
{
    global $tag;
    return raw_request($session, ['id' => (string) $type['id']], json_encode([
        'step' => 'update', 'code' => $newCode, 'name' => $type['name'], 'max_hours' => 8, 'description' => $tag,
    ], JSON_THROW_ON_ERROR), 'application/json', 'PUT', 'device_types.php');
}
function pump(CurlMultiHandle $multi, int &$running): void
{
    do { $result = curl_multi_exec($multi, $running); } while ($result === CURLM_CALL_MULTI_PERFORM);
    check($result === CURLM_OK, 'curl_multi transport');
}
/**
 * PDO owns the barrier; the operations under test are REAL authenticated HTTP.
 * Start in order and observe each new worker waiting in PROCESSLIST before release.
 * Independent cookies avoid PHP session locking masquerading as DB concurrency.
 * Finally always unlocks AND drains in-flight writes before fixture cleanup.
 */
function http_race(array $requests, string $lockSql, string $waitTable, ?callable $beforeRelease = null, ?callable $whileBlocked = null): array
{
    global $pdo;
    $pdo->beginTransaction();
    $pdo->query($lockSql)->fetchAll();
    $baseline = array_map('intval', $pdo->query('SHOW FULL PROCESSLIST')->fetchAll(PDO::FETCH_COLUMN));
    $multi = curl_multi_init(); $handles = []; $running = 0;
    try {
        foreach ($requests as $request) {
            $ch = $request(); $handles[] = $ch; curl_multi_add_handle($multi, $ch);
            $deadline = microtime(true) + 8; $seen = false;
            do {
                pump($multi, $running);
                $waiters = [];
                $database = $pdo->query('SELECT DATABASE()')->fetchColumn();
                foreach ($pdo->query('SHOW FULL PROCESSLIST')->fetchAll() as $p) {
                    $info = $p['Info'] ?? '';
                    if (!in_array((int) $p['Id'], $baseline, true) && $p['db'] === $database
                        && preg_match('/\bFOR\s+UPDATE\b/i', $info) && stripos($info, $waitTable) !== false
                        && (int) $p['Time'] >= 1) $waiters[(int) $p['Id']] = true;
                }
                if (count($waiters) >= count($handles)) { $seen = true; break; }
                if ($running) curl_multi_select($multi, 0.02);
            } while ($running && microtime(true) < $deadline);
            check($seen, 'PROCESSLIST barrier: ' . count($handles) . " real HTTP worker(s) waiting on $waitTable; use two HTTP workers/BASE_URL_2");
        }
        if ($whileBlocked !== null) $whileBlocked();
        if ($beforeRelease !== null) $beforeRelease();
        $pdo->commit();
        do { pump($multi, $running); if ($running) curl_multi_select($multi, 0.02); } while ($running);
        $results = [];
        foreach ($handles as $ch) {
            check(curl_errno($ch) === 0, 'Race HTTP completed without timeout');
            $results[] = response($ch, curl_multi_getcontent($ch));
        }
        return $results;
    } finally {
        if ($pdo->inTransaction()) $pdo->rollBack();
        do { pump($multi, $running); if ($running) curl_multi_select($multi, 0.02); } while ($running);
        foreach ($handles as $ch) curl_multi_remove_handle($multi, $ch);
        curl_multi_close($multi);
    }
}
function on_second_server(callable $factory): CurlHandle
{
    global $requestBase;
    $previous = $requestBase;
    $requestBase = getenv('NO1_TEST_BASE_URL_2') ?: getenv('NO1_TEST_BASE_URL');
    try { return $factory(); } finally { $requestBase = $previous; }
}
function new_connection(): PDO
{
    $pdo = new PDO(getenv('NO1_TEST_DSN'), getenv('NO1_TEST_USER') ?: 'root', getenv('NO1_TEST_PASS') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]);
    $pdo->exec('SET SESSION innodb_lock_wait_timeout=1');
    return $pdo;
}

require_once __DIR__ . '/b02_test_common.php';
$apiRoot = realpath($argv[1] ?? '') ?: throw new RuntimeException('Pass a disposable API root.');
$pdo = b02_database($apiRoot);
$adminLogin = getenv('NO1_TEST_ADMIN_LOGIN') ?: 'admin001';
$adminPass = getenv('NO1_TEST_ADMIN_PASS') ?: 'AdminDemo123';
$admin = login_session($adminLogin, $adminPass);
b02_probe_api($pdo, $admin);
$original = data_snapshot();
$ownedTypes = $ownedDevices = $triggers = []; $userId = $roomId = null;
$tag = 'B03-' . bin2hex(random_bytes(6));
$tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $tag;
check(mkdir($tmpDir, 0700), 'Private temporary directory');
$requestBase = null;
$failure = null;
try {
    $a = fixture_type(); $b = fixture_type(); $c = fixture_type();
    $pdo->prepare('INSERT INTO classrooms(name,avatar,description,building) VALUES(?,\'\',?,\'A5\')')->execute([$tag, $tag]);
    $roomId = (int) $pdo->lastInsertId();
    $userEmail = strtolower($tag) . '@example.invalid'; $userPass = bin2hex(random_bytes(12));
    $pdo->prepare('INSERT INTO users(email,password,name,introduction,status) VALUES(?,?,?,?,1)')
        ->execute([$userEmail, password_hash($userPass, PASSWORD_DEFAULT), $tag, $tag]);
    $userId = (int) $pdo->lastInsertId();
    $user = login_session($userEmail, $userPass);
    $admin2 = login_session($adminLogin, $adminPass);
    // Prove optional second HTTP origin BEFORE allowing races to write there.
    if (getenv('NO1_TEST_BASE_URL_2')) {
        $requestBase = getenv('NO1_TEST_BASE_URL_2');
        $secondAdmin = login_session($adminLogin, $adminPass);
        b02_probe_api($pdo, $secondAdmin);
        $admin2 = $secondAdmin;
        $requestBase = null;
    }
    $png = image_fixture(); $gif = image_fixture('gif'); $exact = image_fixture('exact');
    $base = fields($a);
    // Auth/CSRF are rechecked on BOTH validate and final submit, create and edit.
    $editId = fixture_device($a, 'E001');
    foreach ([false, true] as $edit) foreach (['validate', $edit ? 'update' : 'create'] as $step) {
        $query = $edit ? ['id' => (string) $editId] : [];
        $input = fields($a, $edit ? 'E001' : '0001', $step);
        foreach ([[], $user, ['cookie' => $admin['cookie']], ['cookie' => $admin['cookie'], 'token' => str_repeat('a', 64)]] as $session)
            readonly_request(curl_request($session, $query, $input, $png), 403);
    }
    foreach (['PUT', 'PATCH'] as $method) readonly_request(curl_request($admin, [], [], method: $method), 405);
    foreach (['application/json', 'application/x-www-form-urlencoded', 'text/plain', 'multipart/form-data'] as $contentType)
        readonly_request(raw_request($admin, [], '{}', $contentType), 415);
    foreach ([false, true] as $edit) foreach (['validate', $edit ? 'update' : 'create'] as $step) {
        $query = $edit ? ['id' => (string) $editId] : [];
        $input = fields($a, $edit ? 'E001' : '0001', $step);
        foreach ($edit ? ['code', 'name', 'description'] : ['code', 'name', 'description', 'device_type_id'] as $required) {
            $missing = $input; unset($missing[$required]);
            readonly_request(curl_request($admin, $query, $missing, $png), 422, $required);
        }
        foreach (['code' => ['', $a['code'].'123', $a['code'].'12345', strtolower($a['code']).'0001', $a['code'].'00_1', $a['code']."001\n", 'ZZ0001', ['x']],
            'name' => ['', " \u{a0}\t", str_repeat('ệ', 101), ['x'], "\xff"],
            'description' => ['', " \u{FEFF} ", str_repeat('ệ', 1001), ['x'], "\xff"],
            'device_type_id' => ['', '0', '-1', '01', '1.0', '1e0', '4294967296', '999999999', ['1']],
            'available_flag' => ['', '2', '-1', 'true', '01', ['1']],
            'step' => ['', 'wrong', ['validate']]] as $field => $values) {
            foreach ($values as $value) readonly_request(curl_request($admin, $query, [$field => $value] + $input, $png), 422, $field);
        }
        foreach (['id', 'updated', 'created', 'loan_status', 'extra'] as $field)
            readonly_request(curl_request($admin, $query, [$field => 'injected'] + $input, $png), 422, $field);
        readonly_request(curl_request($admin, ['extra' => '1'] + $query, $input, $png), 422, 'query');
        readonly_request(curl_request($admin, $query, ['alien' => new CURLFile($png['path'], 'image/png', 'alien.png')] + $input, $png), 422, 'alien');
        foreach (['fake', 'empty', 'big', 'mismatch', 'extension'] as $kind)
            readonly_request(curl_request($admin, $query, $input, image_fixture($kind)), 422, 'image');
        readonly_request(curl_request($admin, $query, ['image' => ['malformed']] + $input), 422, 'image');
        if (!$edit) readonly_request(curl_request($admin, $query, $input), 422, 'image');
        if ($step === 'validate') {
            $valid = readonly_request(curl_request($admin, $query, ['name' => '  '.str_repeat('ệ',100).' ',
                'description' => "\u{a0}".str_repeat('🛠',1000)."\u{FEFF}"] + $input, $exact), 200);
            check($valid->valid === true, 'Validate accepts Unicode length boundaries / exact 2 MiB, read-only');
            readonly_request(curl_request($admin, $query, ['name'=>'Đ', 'description'=>'D'] + $input, $gif), 200);
            foreach (['jpg','jpeg'] as $format)
                readonly_request(curl_request($admin, $query, ['name'=>'Đ', 'description'=>'D'] + $input, image_fixture($format)), 200);
            // This deliberately raw legacy fixture has zero image rows. B02 must
            // enforce final1..10 even on a no-file validate, not bless final0.
            if ($edit) readonly_request(curl_request($admin, $query, $input), 422, 'images');
        }
    }
    foreach (['', '0', '-1', '01', '1.5', '1e0', '4294967296', ['1']] as $id)
        readonly_request(curl_request($admin, ['id' => $id], fields($a, '0001', 'validate'), $png), 422, 'id');
    foreach (['validate', 'update'] as $step)
        readonly_request(curl_request($admin, ['id' => '4294967295'], fields($a, '0001', $step), $png), 404);
    // Real hint route, numeric max not (int)'AA0001', alpha suffix ignored.
    $hint = fn(array $type) => expect_json(curl_request($admin, ['suggest_code'=>'1','device_type_id'=>(string)$type['id']], [], method:'GET'), 200)->code;
    check($hint($b) === $b['code'].'0001', 'Empty type hint starts 0001');
    fixture_device($b, '0009'); fixture_device($b, 'AB99');
    check($hint($b) === $b['code'].'0010' && $hint($b) === $b['code'].'0010', 'Hint is max numeric + 1 and never reserves');
    foreach ([['suggest_code'=>'0','device_type_id'=>(string)$b['id']], ['suggest_code'=>'1'], ['suggest_code'=>'1','device_type_id'=>['1']]] as $query)
        readonly_request(curl_request($admin, $query, [], method:'GET'), 422);
    $full = fixture_type(); fixture_device($full, '9999');
    readonly_request(curl_request($admin, ['suggest_code'=>'1','device_type_id'=>(string)$full['id']], [], method:'GET'), 409);
    save_create(fields($full, 'ABCD'), $png); // Numeric exhaustion must not ban alphabetic suffixes.
    $createInput = fields($a, '0001'); unset($createInput['available_flag']);
    $created = save_create(['name'=>" \u{a0}".str_repeat('ệ',100)."\u{FEFF} ", 'description'=>' '.str_repeat('🛠',1000).' '] + $createInput, $exact);
    check($created->available_flag === 1 && $created->name === str_repeat('ệ',100)
        && $created->description === str_repeat('🛠',1000), 'Create defaults flag=1 and trims Unicode boundaries');
    $duplicate = save_create(fields($a, '0002'), $png);
    foreach (['validate','create'] as $step) readonly_request(curl_request($admin, [], fields($a, '0001', $step), $png), 422, 'code');
    foreach (['validate','update'] as $step) {
        readonly_request(curl_request($admin, ['id'=>(string)$created->id], fields($a, '0002', $step), $png), 422, 'code');
        readonly_request(curl_request($admin, ['id'=>(string)$created->id], fields($a, '0001', 'validate'), $png), 200);
    }
    $update = fields($a, '0001', 'update'); unset($update['device_type_id'], $update['available_flag']);
    $updated = expect_json(curl_request($admin, ['id'=>(string)$created->id], $update), 200); public_device($updated);
    check($updated->device_type_id === $a['id'] && $updated->available_flag === 1
        && $updated->image->file_name === $created->image->file_name, 'Omitted type/flag/image preserve current DB values');
    readonly_request(curl_request($admin, ['id'=>(string)$created->id], ['code'=>$b['code'].'0001'] + $update), 422, 'code');
    $same = expect_json(curl_request($admin, ['id'=>(string)$created->id], $update), 200);
    check($same == $updated, 'No-op edit returns same projection / image');
    $oldImage = $updated->image->file_name;
    $replacement = expect_json(curl_request($admin, ['id'=>(string)$created->id], fields($b, '0011', 'update'), $gif), 200); public_device($replacement);
    clearstatcache();
    check($replacement->device_type_id === $b['id'] && $replacement->image->file_name !== $oldImage
        && !is_file("$apiRoot/web/device/$oldImage"), 'Transfer and replacement commit together; old unreferenced image removed');
    // A shared file is retained while another TEST-OWNED row references it.
    $shared = fixture_device($b, 'S001');
    $pdo->prepare('INSERT INTO device_images(device_id,file_name) VALUES(?,?)')->execute([$shared, $replacement->image->file_name]);
    $oldImage = $replacement->image->file_name;
    // Existing secondary/NC rows are outside the one-primary-image task. Use a
    // second TEST-OWNED reference, not any seed image, to prove preservation.
    $pdo->prepare('INSERT INTO device_images(device_id,file_name,sort_order) VALUES(?,?,2)')->execute([$created->id, $oldImage]);
    $extraId = (int)$pdo->lastInsertId();
    $extraBefore = $pdo->query('SELECT * FROM device_images WHERE id='.$extraId)->fetch();
    $primaryId = $replacement->image->id;
    $replacement = expect_json(curl_request($admin, ['id'=>(string)$created->id], fields($b, '0011', 'update'), $png), 200);
    check(is_file("$apiRoot/web/device/$oldImage"), 'Shared generated image retained without touching seed images');
    check($replacement->image->id === $primaryId && $replacement->image->sort_order === 1
        && $pdo->query('SELECT * FROM device_images WHERE id='.$extraId)->fetch() === $extraBefore,
        'Replace updates only primary row, retaining its ID/order and every secondary-image column');
    // Deterministic real filesystem cleanup fault, portable to Windows/root:
    // an old TEST-OWNED image basename points to a directory. Replacing primary
    // must commit200, preserve the NEW referenced file, and not fake rollback.
    $cleanupDevice = fixture_device($b,'CLN1');
    $blockedName = bin2hex(random_bytes(16)).'.png';
    $blockedPath = "$apiRoot/web/device/$blockedName";
    check(!file_exists($blockedPath) && mkdir($blockedPath), 'Create private postcommit cleanup fault');
    try {
        $pdo->prepare('INSERT INTO device_images(device_id,file_name) VALUES(?,?)')->execute([$cleanupDevice,$blockedName]);
        $cleanupSaved = expect_json(curl_request($admin,['id'=>(string)$cleanupDevice],fields($b,'CLN1','update'),$png),200);
        public_device($cleanupSaved);
        check($cleanupSaved->image->file_name !== $blockedName && is_dir($blockedPath),
            'Old-image cleanup failure is operational success200; committed new image remains intact');
    } finally { check(rmdir($blockedPath),'Remove private postcommit cleanup fault directory'); }
    // A real final create checks again after an earlier successful validation.
    readonly_request(curl_request($admin, [], fields($a, '0010', 'validate'), $png), 200);
    save_create(fields($a, '0010'), $png);
    readonly_request(curl_request($admin, [], fields($a, '0010'), $png), 422, 'code');
    // Fault at each real DB write stage: legal codes reach SQL, not regex rejection.
    foreach (['device-insert', 'image-insert-create', 'device-update', 'image-insert-update'] as $fault) {
        $trigger = 'b03_' . bin2hex(random_bytes(6)); $triggers[$trigger] = true;
        $isUpdate = str_ends_with($fault, 'update');
        $code = $isUpdate ? $b['code'].'F001' : $a['code'].'F001';
        $table = str_starts_with($fault, 'image') ? 'device_images' : 'devices';
        $event = $isUpdate ? 'UPDATE' : 'INSERT';
        $condition = $table === 'devices' ? 'NEW.code=' . $pdo->quote($code)
            : ($isUpdate ? 'NEW.device_id=' . $created->id : 'EXISTS(SELECT 1 FROM devices WHERE id=NEW.device_id AND code=' . $pdo->quote($code) . ')');
        $pdo->exec("CREATE TRIGGER `$trigger` BEFORE $event ON $table FOR EACH ROW BEGIN IF $condition THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='isolated B03 fault'; END IF; END");
        try { readonly_request(curl_request($admin, $isUpdate ? ['id'=>(string)$created->id] : [],
            fields($isUpdate ? $b : $a, 'F001', $isUpdate ? 'update' : 'create'), $png), 500); }
        finally { $pdo->exec("DROP TRIGGER `$trigger`"); unset($triggers[$trigger]); }
    }
    // Filesystem fault WITHOUT moving/deleting the real seed directory/files: a
    // read-only directory is unreliable on Windows/root, so use a private copy's
    // upload destination temporarily blocked by a file and restore in finally.
    $directory = "$apiRoot/web/device"; $held = "$apiRoot/web/$tag-device-held";
    check(realpath($directory) === $apiRoot.DIRECTORY_SEPARATOR.'web'.DIRECTORY_SEPARATOR.'device'
        && !file_exists($held), 'Verified disposable file-fault paths');
    check(rename($directory, $held), 'Hold disposable upload directory');
    try {
        check(file_put_contents($directory, $tag) === strlen($tag), 'Block disposable upload destination');
        foreach ([false,true] as $edit) {
            $beforeRows = $pdo->query('SELECT * FROM devices ORDER BY id')->fetchAll();
            expect_json(curl_request($admin, $edit ? ['id'=>(string)$created->id] : [], fields($edit ? $b : $a, 'F002', $edit ? 'update' : 'create'), $png), 500);
            check($pdo->query('SELECT * FROM devices ORDER BY id')->fetchAll() === $beforeRows, 'File save failure rolls back device writes');
        }
    } finally {
        if (is_file($directory) && file_get_contents($directory) === $tag) unlink($directory);
        check(rename($held, $directory), 'Restore disposable upload directory');
    }
    echo "BOUNDARY/VALIDATION/UPLOAD/FAULT checks complete; starting real HTTP concurrency.\n";
    // Duplicate creates: two independent HTTP sessions pass duplicate validation
    // before either can obtain the parent lock; unique race yields one winner.
    $raceType = fixture_type();
    $results = http_race([
        fn()=>curl_request($admin, [], fields($raceType, '0001'), $png),
        fn()=>on_second_server(fn()=>curl_request($admin2, [], fields($raceType, '0001'), $png)),
    ], 'SELECT id FROM device_types WHERE id='.$raceType['id'].' FOR UPDATE', 'device_types');
    $statuses = array_map(fn($r)=>$r->code,$results); sort($statuses);
    check($statuses === [201,422], 'Concurrent duplicate create: exactly one 201, one 422');
    foreach ($results as $result) if ($result->code === 422) check(isset($result->errors->code), 'Unique loser maps errors.code');
    // Both orders of C01 prefix rename vs create/transfer. Start queue order is
    // established by PROCESSLIST, not sleeps; real HTTP endpoints do all writes.
    foreach ([false,true] as $transfer) foreach ([false,true] as $writerFirst) {
        $target = fixture_type(); $unused = fixture_type();
        // Reserve then remove only our unused type, so rename code stays unique.
        $newCode = $unused['code'];
        $pdo->prepare('DELETE FROM device_types WHERE id=?')->execute([$unused['id']]); unset($ownedTypes[$unused['id']]);
        $device = $transfer ? fixture_device($a, 'R'.str_pad((string)count($ownedDevices),3,'0',STR_PAD_LEFT)) : null;
        $writer = fn()=>curl_request($admin, $transfer ? ['id'=>(string)$device] : [], fields($target,'0001',$transfer?'update':'create'),$png);
        $rename = fn()=>on_second_server(fn()=>type_request($admin2,$target,$newCode));
        $requests = $writerFirst ? [$writer,$rename] : [$rename,$writer];
        $results = http_race($requests, 'SELECT id FROM device_types WHERE id='.$target['id'].' FOR UPDATE', 'device_types');
        $writeResult = $results[$writerFirst ? 0 : 1]; $renameResult = $results[$writerFirst ? 1 : 0];
        check($writerFirst ? ($writeResult->code === ($transfer?200:201) && $renameResult->code === 409)
            : ($renameResult->code === 200 && $writeResult->code === 422 && isset($writeResult->errors->code)),
            'Real C01/'.($transfer?'transfer':'create').'/'.($writerFirst?'writer-first':'C01-first').' serializes prefix safely');
    }
    // Parent(s) ascending BEFORE device: while HTTP waits at higher destination,
    // low source is locked but the device itself must still be lockable.
    // Descending transfer (high source -> low destination) distinguishes numeric
    // sorting from the incorrect source-then-target implementation.
    $orderDevice = fixture_device($c, 'ORD1');
    $observer = new_connection();
    $results = http_race([fn()=>curl_request($admin,['id'=>(string)$orderDevice],fields($a,'ORD1','update'),$png)],
        'SELECT id FROM device_types WHERE id='.$c['id'].' FOR UPDATE', 'device_types', whileBlocked: function() use($observer,$a,$orderDevice): void {
            $observer->beginTransaction();
            try {
                $observer->query('SELECT id FROM devices WHERE id='.$orderDevice.' FOR UPDATE')->fetchAll();
                check(true, 'Waiting on destination parent has not locked device early');
                try { $observer->query('SELECT id FROM device_types WHERE id='.$a['id'].' FOR UPDATE')->fetchAll(); throw new RuntimeException('Source parent was not locked first.'); }
                catch (PDOException $e) { check((int)($e->errorInfo[1]??0) === 1205, 'Lower source parent is locked before higher destination'); }
            } finally { if($observer->inTransaction())$observer->rollBack(); }
        });
    check($results[0]->code === 200, 'Ordered parent transfer succeeds');
    // Re-read source after waiting: request has a stale source hint; only fixture
    // is moved under our barrier transaction, and stale request must return409.
    $stale = fixture_device($a,'STA1');
    $results = http_race([fn()=>curl_request($admin,['id'=>(string)$stale],fields($b,'STA1','update'),$png)],
        'SELECT id FROM device_types WHERE id='.$a['id'].' FOR UPDATE', 'device_types', beforeRelease:function()use($pdo,$c,$stale):void {
            $pdo->prepare('UPDATE devices SET device_type_id=?,code=? WHERE id=?')->execute([$c['id'],$c['code'].'STA1',$stale]);
        });
    check($results[0]->code === 409, 'Stale source after parent wait returns409 without partial write');
    // HTTP borrow wins first, then HTTP edit must re-read current open loan.
    // Reverse order: edit marks unavailable; borrow must re-read availability.
    foreach ([true,false] as $borrowFirst) {
        $loanType = fixture_type(); $device = fixture_device($loanType,'0001');
        $borrow = fn()=>on_second_server(fn()=>curl_request($user,[],[
            'device_id'=>(string)$device,'classroom_id'=>(string)$roomId,
            'start_transaction_plan'=>'2026-01-01 08:00:00','end_transaction_plan'=>'2026-01-01 09:00:00','borrow_note'=>$tag,
        ],$png,path:'borrow.php'));
        $edit = fn()=>curl_request($admin,['id'=>(string)$device],['available_flag'=>'0']+fields($loanType,'0001','update'),$png);
        $results = http_race($borrowFirst ? [$borrow,$edit] : [$edit,$borrow],
            'SELECT id FROM device_types WHERE id='.$loanType['id'].' FOR UPDATE','device_types');
        check($borrowFirst ? ($results[0]->code===201 && $results[1]->code===409)
            : ($results[0]->code===200 && $results[1]->code===409),'Real HTTP borrow/edit current-state recheck in both orders');
        if($borrowFirst) foreach(['validate','update'] as $step)
            readonly_request(curl_request($admin,['id'=>(string)$device],fields($loanType,'0001',$step),$png),409);
    }
    // ALL01: both REAL endpoints contend for the same device row in a known order.
    // DELETE must use the current loan state; borrow must use current existence.
    foreach ([true, false] as $borrowFirst) {
        $deleteType = fixture_type(); $device = fixture_device($deleteType, '0001');
        $borrow = fn()=>on_second_server(fn()=>curl_request($user, [], [
            'device_id'=>(string)$device, 'classroom_id'=>(string)$roomId,
            'start_transaction_plan'=>'2026-01-01 08:00:00', 'end_transaction_plan'=>'2026-01-01 09:00:00',
            'borrow_note'=>$tag.' delete race',
        ], $png, path:'borrow.php'));
        $delete = fn()=>curl_request($admin, ['id'=>(string)$device], [], method:'DELETE');
        $results = http_race($borrowFirst ? [$borrow, $delete] : [$delete, $borrow],
            'SELECT id FROM devices WHERE id='.$device.' FOR UPDATE', 'devices');
        if ($borrowFirst) {
            check($results[0]->code === 201 && $results[1]->code === 409,
                'Real borrow wins: DELETE returns409 and preserves committed loan/device/image');
            $current = expect_json(curl_request($admin, ['id'=>(string)$device], [], method:'GET'), 200);
            check($current->loan_status === 'borrowed', 'Borrow-first device remains borrowed');
        } else {
            check($results[0]->code === 200 && in_array($results[1]->code, [404,409], true),
                'Real DELETE wins: borrow rejects missing device without FK500');
            $count = $pdo->prepare('SELECT COUNT(*) FROM transactions WHERE device_id=?'); $count->execute([$device]);
            check((int)$count->fetchColumn() === 0, 'Delete-first leaves no transaction or borrowed image row');
        }
    }
    // B03 HTTP create -> C03 HTTP borrow/return -> B02 history projections.
    // Every entity is owned by this suite; this is focused integration evidence,
    // not an assertion that the separate ALL01 acceptance gate is complete.
    $roundtripType = fixture_type();
    $roundtripDevice = save_create(fields($roundtripType,'0001'),$png);
    $roundtripLoan = expect_json(curl_request($user,[],[
        'device_id'=>(string)$roundtripDevice->id,'classroom_id'=>(string)$roomId,
        'start_transaction_plan'=>'2026-01-01 08:00:00','end_transaction_plan'=>'2026-01-01 09:00:00',
        'borrow_note'=>$tag.' integration borrow',
    ],$png,path:'borrow.php'),201);
    $loanStatement=$pdo->prepare('SELECT device_id,user_id,classroom_id,start_transaction_plan,end_transaction_plan,borrow_note,created FROM transactions WHERE id=?');
    $loanStatement->execute([$roundtripLoan->id]);$borrowedFields=$loanStatement->fetch();
    check($borrowedFields!==false && (int)$borrowedFields['device_id']===$roundtripDevice->id
        && (int)$borrowedFields['user_id']===$userId && (int)$borrowedFields['classroom_id']===$roomId,
        'HTTP-created device borrows into a committed owned transaction');
    $history = expect_json(curl_request($admin,['id'=>(string)$roundtripLoan->id],[],method:'GET',path:'history.php'),200);
    check($history->id===$roundtripLoan->id && $history->device->id===$roundtripDevice->id
        && $history->user->id===$userId && $history->classroom->id===$roomId
        && $history->borrow_image->file_name===$roundtripLoan->borrow_image->file_name
        && $history->returned_date===null && $history->return_image===null
        && is_file("$apiRoot/web/borrow/{$history->borrow_image->file_name}"),
        'History reads committed phase1 image and null phase2 from B03-created device');
    $borrowImageBefore=$history->borrow_image;
    $returned = expect_json(curl_request($user,[],[
        'transaction_id'=>(string)$roundtripLoan->id,'return_note'=>$tag.' integration returned',
    ],$png,path:'return.php'),200);
    $history = expect_json(curl_request($admin,['id'=>(string)$roundtripLoan->id],[],method:'GET',path:'history.php'),200);
    $loanStatement->execute([$roundtripLoan->id]);
    check($loanStatement->fetch()===$borrowedFields && $history->borrow_image==$borrowImageBefore
        && $history->returned_date===$returned->returned_date && is_string($history->returned_date)
        && $history->return_note===$tag.' integration returned'
        && $history->return_image->file_name===$returned->return_image->file_name
        && $history->return_image->sort_order===1 && $history->is_overdue===false
        && is_file("$apiRoot/web/borrow/{$history->return_image->file_name}"),
        'Return/history phase2 committed; original transaction fields and phase1 remain unchanged');
    $afterRoundtrip = expect_json(curl_request($admin,['id'=>(string)$roundtripDevice->id],[],method:'GET'),200);
    check($afterRoundtrip==$roundtripDevice && $afterRoundtrip->loan_status==='free',
        'Borrow/return preserves B03 device fields/image and restores derived free status');
    // GET/DELETE B02 regression uses only our disposable record.
    $fetched = expect_json(curl_request($admin,['id'=>(string)$duplicate->id],[],method:'GET'),200);
    check($fetched->id === $duplicate->id, 'Existing GET detail remains working');
    $search = expect_json(curl_request($admin,['q'=>$tag,'per_page'=>'20'],[],method:'GET'),200);
    check(is_int($search->pagination->total) && count($search->items)>0, 'No8 search finds persisted fixtures with typed count');
    expect_json(curl_request($admin,['id'=>(string)$duplicate->id],[],method:'DELETE'),200);
    readonly_request(curl_request($admin,['id'=>(string)$duplicate->id],[],method:'GET'),404);
    if(getenv('NO1_CHECK_413')==='1') {
        $limit = (int)(getenv('NO1_TEST_POST_LIMIT_BYTES') ?: 8*1024*1024);
        check($limit>0 && $limit<=64*1024*1024,'Explicit bounded server post limit');
        readonly_request(raw_request($admin,[],str_repeat('x',$limit+1),'multipart/form-data; boundary=B03Large'),413);
    } else echo "NOT RUN: optional413 (set NO1_CHECK_413=1 with server post limit).\n";
} catch (Throwable $e) { $failure = $e; }
finally {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $cleanupErrors = [];
    $cleanup = function(callable $operation) use (&$cleanupErrors): void { try{$operation();}catch(Throwable $e){$cleanupErrors[]=$e->getMessage();} };
    foreach(array_keys($triggers) as $trigger) $cleanup(fn()=>$pdo->exec("DROP TRIGGER IF EXISTS `$trigger`"));
    // Recover even HTTP creates that committed before a failed assertion/transport:
    // every suite device belongs to a newly-created type, never a seed type.
    foreach(array_keys($ownedTypes) as $typeId) $cleanup(function()use($pdo,$typeId,&$ownedDevices):void {
        $s=$pdo->prepare('SELECT id FROM devices WHERE device_type_id=?');$s->execute([$typeId]);
        foreach($s->fetchAll(PDO::FETCH_COLUMN) as $id)$ownedDevices[(int)$id]=true;
    });
    foreach(array_keys($ownedDevices) as $id) $cleanup(function()use($pdo,$id):void {
        $pdo->prepare('DELETE FROM transactions WHERE device_id=?')->execute([$id]);
        $pdo->prepare('DELETE FROM devices WHERE id=?')->execute([$id]);
    });
    foreach(array_keys($ownedTypes) as $id) $cleanup(fn()=>$pdo->prepare('DELETE FROM device_types WHERE id=?')->execute([$id]));
    if($roomId!==null)$cleanup(fn()=>$pdo->prepare('DELETE FROM classrooms WHERE id=? AND name=?')->execute([$roomId,$tag]));
    if($userId!==null)$cleanup(fn()=>$pdo->prepare('DELETE FROM users WHERE id=? AND name=?')->execute([$userId,$tag]));
    foreach(['device'=>'device_images','borrow'=>'transaction_images'] as $directory=>$table) $cleanup(function()use($pdo,$apiRoot,$directory,$table,$original):void {
        foreach(disk_snapshot("$apiRoot/web/$directory") as $name=>$hash) {
            if(array_key_exists($name,$original['files_'.$directory]))continue;
            if(!preg_match('/\A[a-f0-9]{32}\.(?:png|gif|jpe?g)\z/',$name))throw new RuntimeException('Unexpected non-generated cleanup file.');
            $ref=$pdo->prepare("SELECT 1 FROM $table WHERE file_name=? LIMIT 1");$ref->execute([$name]);
            if($ref->fetchColumn()!==false)throw new RuntimeException('New file still referenced; refusing unlink.');
            if(!unlink("$apiRoot/web/$directory/$name"))throw new RuntimeException('Generated fixture file cleanup failed.');
        }
    });
    $cleanup(function()use($original):void {check(data_snapshot()===$original,'FINALLY: all pre-existing rows and upload hashes unchanged; all fault/race fixtures removed');});
    foreach(new DirectoryIterator($tmpDir) as $file)if(!$file->isDot())$cleanup(fn()=>unlink($file->getPathname()));
    $cleanup(fn()=>rmdir($tmpDir));
    if($cleanupErrors) {
        fwrite(STDERR,'CLEANUP FAILED: '.implode('; ',$cleanupErrors).PHP_EOL);
        if($failure===null)$failure=new RuntimeException('Cleanup/preservation assertion failed.');
    }
}
if($failure!==null)throw $failure;
echo "PASS: $checks checks; real HTTP concurrency, DB/file fault rollback and seed preservation verified.\n";
