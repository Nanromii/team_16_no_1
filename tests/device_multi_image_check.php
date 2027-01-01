<?php
declare(strict_types=1);
/**
 * Real HTTP/PDO T5-B01 create + issue63/PR79 multi-image edit acceptance suite (CLI only).
 * Usage: php tests/device_multi_image_check.php <DISPOSABLE_API_ROOT>
 * Env: NO1_TEST_DSN / USER / PASS (final_course_t4_b03 or final_course_t4_b02),
 *      NO1_TEST_BASE_URL=http://127.0.0.1:8000/app/controller/devices.php
 *      Optional: NO1_CHECK_10X2M=1 (when server post_max_size >= 24M)
 *                NO1_CHECK_413=1 + NO1_TEST_POST_LIMIT_BYTES (e.g. 25165824)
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
    $base = getenv('NO1_TEST_BASE_URL');
    return substr($base, 0, strrpos($base, '/') + 1) . $path;
}
function curl_request(
    array $session,
    array $query,
    array $fields,
    array $files = [],
    string $method = 'POST',
    string $path = 'devices.php',
    string $fileField = 'images[]'
): CurlHandle {
    $url = endpoint($path) . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
    $ch = curl_init($url);
    $headers = ['Accept: application/json', 'Expect:'];
    if (isset($session['token'])) $headers[] = 'X-CSRF-Token: ' . $session['token'];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 60,
        CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_NOPROXY => '*', CURLOPT_COOKIE => $session['cookie'] ?? '',
        CURLOPT_HTTPHEADER => $headers, CURLOPT_CUSTOMREQUEST => $method,
    ]);
    if ($method === 'POST') {
        $post = [];
        foreach ($fields as $name => $value) {
            if (is_array($value)) {
                foreach ($value ?: [''] as $k => $v) $post[$name . '[' . $k . ']'] = $v;
            } else {
                $post[$name] = $value ?? '';
            }
        }
        if ($files !== []) {
            if ($fileField === 'images[]') {
                foreach (array_values($files) as $idx => $file) {
                    $post["images[$idx]"] = new CURLFile($file['path'], $file['mime'], $file['name']);
                }
            } elseif ($fileField === 'raw') {
                foreach ($files as $key => $file) {
                    $post[$key] = $file instanceof CURLFile ? $file : new CURLFile($file['path'], $file['mime'], $file['name']);
                }
            } else {
                $file = $files[0];
                $post[$fileField] = new CURLFile($file['path'], $file['mime'], $file['name']);
            }
        }
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
    }
    return $ch;
}
function raw_request(array $session, array $query, string $body, string $contentType, string $method = 'POST', string $path = 'devices.php'): CurlHandle
{
    $ch = curl_request($session, $query, [], [], $method, $path);
    $headers = ['Accept: application/json', 'Expect:', 'Content-Type: ' . $contentType];
    if (isset($session['token'])) $headers[] = 'X-CSRF-Token: ' . $session['token'];
    curl_setopt_array($ch, [CURLOPT_HTTPHEADER => $headers, CURLOPT_POSTFIELDS => $body]);
    return $ch;
}
function response(CurlHandle $ch, string $raw): object
{
    $body = substr($raw, curl_getinfo($ch, CURLINFO_HEADER_SIZE));
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $json = json_decode($body, false, 512, JSON_THROW_ON_ERROR);
    check(is_object($json) && ($json->success ?? null) === ($status < 300)
        && ($json->code ?? null) === $status && is_object($json->errors ?? null)
        && is_string($json->message ?? null) && property_exists($json, 'data'), "HTTP $status envelope");
    if ($status >= 400) {
        check($json->data === null && !preg_match('/SQLSTATE|PDOException|Stack trace|uq_devices|[A-Z]:[\\\\\/]/i', $body), 'Safe error response');
    }
    return $json;
}
function expect_json(CurlHandle $ch, int $expectedStatus, ?string $expectedField = null, ?string $messageContains = null): mixed
{
    $raw = curl_exec($ch);
    check($raw !== false, 'HTTP transport error ' . curl_errno($ch));
    $json = response($ch, (string) $raw);
    check($json->code === $expectedStatus, "Expected HTTP $expectedStatus, got {$json->code}: {$json->message}");
    if ($expectedField !== null) {
        check(isset($json->errors->{$expectedField}) && is_string($json->errors->{$expectedField}), "errors.$expectedField");
        if ($messageContains !== null) {
            check(str_contains($json->errors->{$expectedField}, $messageContains), "errors.$expectedField contains '$messageContains' (got '{$json->errors->{$expectedField}}')");
        }
    }
    return $json->data;
}
function login_session(string $login, string $password): array
{
    $cookie = '';
    $send = function (string $path, ?array $body = null, ?string $token = null) use (&$cookie): object {
        $session = ['cookie' => $cookie];
        if ($token !== null) $session['token'] = $token;
        $ch = $body === null
            ? curl_request($session, [], [], [], 'GET', $path)
            : raw_request($session, [], json_encode($body, JSON_THROW_ON_ERROR), 'application/json', 'POST', $path);
        $raw = curl_exec($ch);
        check($raw !== false, 'Session transport');
        $headers = substr((string) $raw, 0, curl_getinfo($ch, CURLINFO_HEADER_SIZE));
        if (preg_match_all('/^Set-Cookie:\s*([^;\r\n]+)/mi', $headers, $m) && $m[1]) $cookie = end($m[1]);
        $json = response($ch, (string) $raw);
        check($json->code === 200, 'Session/login 200');
        return $json->data;
    };
    $guest = $send('session.php');
    $send('login.php', ['login' => $login, 'password' => $password], $guest->csrf_token);
    $after = $send('session.php');
    return ['cookie' => $cookie, 'token' => $after->csrf_token];
}
function image_fixture(string $kind = 'png', string $label = 'photo'): array
{
    global $tmpDir;
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
    $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==');
    $jpg = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9oADAMBAAIAAwAAABD/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAEFAP/EABQRBAAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAT8Q/8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//9oACAECAAEFAP/EABQQAQAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//2Q==');
    $bytes = match ($kind) {
        'exact' => $png . str_repeat('x', 2 * 1024 * 1024 - strlen($png)),
        'big' => $png . str_repeat('x', 2 * 1024 * 1024 + 1 - strlen($png)),
        'gif' => $gif,
        'jpg', 'jpeg' => $jpg,
        'fake' => 'not an image',
        'empty' => '',
        'mismatch' => $png,
        default => $png,
    };
    $ext = match ($kind) {
        'gif' => 'gif', 'jpg', 'jpeg', 'mismatch' => $kind === 'mismatch' ? 'jpg' : $kind,
        'extension' => 'php', default => 'png',
    };
    $path = $tmpDir . '/' . bin2hex(random_bytes(6));
    check(file_put_contents($path, $bytes) === strlen($bytes), 'Write fixture');
    // Deliberately untrusted client MIME.
    return ['path' => $path, 'mime' => $kind === 'fake' ? 'image/png' : 'text/plain', 'name' => "$label.$ext"];
}
function disk_snapshot(string $dir): array
{
    $out = [];
    foreach (new DirectoryIterator($dir) as $file) {
        if ($file->isDot()) continue;
        if ($file->isLink()) throw new RuntimeException('Refusing symlink in upload dir');
        $out[$file->getFilename()] = $file->isFile() ? hash_file('sha256', $file->getPathname()) : 'dir';
    }
    ksort($out);
    return $out;
}
function data_snapshot(): array
{
    global $pdo, $apiRoot;
    $out = [];
    foreach (['device_types', 'devices', 'device_images', 'transactions', 'transaction_images'] as $table) {
        $out[$table] = $pdo->query("SELECT * FROM $table ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    }
    $out['files_device'] = disk_snapshot("$apiRoot/web/device");
    return $out;
}
function readonly_check(CurlHandle $ch, int $status, ?string $field = null, ?string $contains = null): mixed
{
    $before = data_snapshot();
    $res = expect_json($ch, $status, $field, $contains);
    check(data_snapshot() === $before, 'Read-only/rejected request left DB and files unchanged');
    return $res;
}

/** One real HTTP worker blocked by PDO proves final writes re-check the post-preview state. */
function blocked_image_edit(callable $request, callable $changeWhileBlocked, int $typeId): void
{
    global $pdo;
    $multi = curl_multi_init();
    $ch = null; $running = 0;
    $pump = static function () use ($multi, &$running): void {
        do { $code = curl_multi_exec($multi, $running); } while ($code === CURLM_CALL_MULTI_PERFORM);
        check($code === CURLM_OK, 'Image race curl_multi transport');
    };
    $pdo->beginTransaction();
    try {
        $pdo->query('SELECT id FROM device_types WHERE id=' . $typeId . ' FOR UPDATE')->fetchAll();
        $baseline = array_map('intval', $pdo->query('SHOW FULL PROCESSLIST')->fetchAll(PDO::FETCH_COLUMN));
        $database = $pdo->query('SELECT DATABASE()')->fetchColumn();
        $ch = $request(); curl_multi_add_handle($multi, $ch);
        $deadline = microtime(true) + 8; $seen = false;
        do {
            $pump();
            foreach ($pdo->query('SHOW FULL PROCESSLIST')->fetchAll(PDO::FETCH_ASSOC) as $process) {
                if (!in_array((int) $process['Id'], $baseline, true) && $process['db'] === $database
                    && preg_match('/device_types.*FOR\\s+UPDATE/is', $process['Info'] ?? '')
                    && (int) $process['Time'] >= 1) { $seen = true; break; }
            }
            if ($seen) break;
            if ($running) curl_multi_select($multi, 0.02);
        } while ($running && microtime(true) < $deadline);
        check($seen, 'Real HTTP edit passed preview and is waiting on parent FOR UPDATE');
        $changeWhileBlocked();
        $pdo->commit();
        $beforeFinal = data_snapshot();
        do { $pump(); if ($running) curl_multi_select($multi, 0.02); } while ($running);
        check(curl_errno($ch) === 0, 'Blocked image edit completed without transport error');
        $json = response($ch, curl_multi_getcontent($ch));
        check($json->code === 422 && isset($json->errors->images), 'Final under-lock image count rejects stale preview');
        check(data_snapshot() === $beforeFinal, 'Rejected stale final write changed neither current DB nor files');
    } finally {
        if ($pdo->inTransaction()) $pdo->rollBack();
        do { $pump(); if ($running) curl_multi_select($multi, 0.02); } while ($running);
        if ($ch !== null) curl_multi_remove_handle($multi, $ch);
        curl_multi_close($multi);
    }
}

require_once __DIR__ . '/b02_test_common.php';
$apiRoot = realpath($argv[1] ?? '') ?: throw new RuntimeException('Pass disposable API root.');
$pdo = b02_database($apiRoot);
$adminLogin = getenv('NO1_TEST_ADMIN_LOGIN') ?: 'admin001';
$adminPass = getenv('NO1_TEST_ADMIN_PASS') ?: 'AdminDemo123';
$admin = login_session($adminLogin, $adminPass);
b02_probe_api($pdo, $admin);
$original = data_snapshot();
$ownedTypes = $ownedDevices = $triggers = [];
$userId = null;
$tag = 'T5B01-' . bin2hex(random_bytes(5));
$tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $tag;
check(mkdir($tmpDir, 0700), 'Create temp fixture dir');
$failure = null;

try {
    // Own type & user fixtures (never touch seed rows).
    $exists = $pdo->prepare('SELECT 1 FROM device_types WHERE code=?');
    $type = null;
    for ($i = 0; $i < 676; ++$i) {
        $code = chr(65 + intdiv($i, 26)) . chr(65 + $i % 26);
        $exists->execute([$code]);
        if ($exists->fetchColumn() !== false) continue;
        $name = "$tag $code";
        $pdo->prepare('INSERT INTO device_types(code,name,max_hours,description) VALUES(?,?,8,?)')->execute([$code, $name, $tag]);
        $type = ['id' => (int) $pdo->lastInsertId(), 'code' => $code, 'name' => $name];
        $ownedTypes[] = $type['id'];
        break;
    }
    check($type !== null, 'Created disposable device type');

    $userEmail = strtolower($tag) . '@example.invalid';
    $userPass = bin2hex(random_bytes(10));
    $pdo->prepare('INSERT INTO users(email,password,name,introduction,status) VALUES(?,?,?,?,1)')
        ->execute([$userEmail, password_hash($userPass, PASSWORD_DEFAULT), $tag, $tag]);
    $userId = (int) $pdo->lastInsertId();
    $user = login_session($userEmail, $userPass);

    $png = image_fixture('png', 'one');
    $jpg = image_fixture('jpg', 'two');
    $gif = image_fixture('gif', 'three');
    $jpeg = image_fixture('jpeg', 'four');
    $fields = fn (string $suffix, string $step = 'create') => [
        'step' => $step, 'code' => $type['code'] . $suffix,
        'device_type_id' => (string) $type['id'],
        'name' => "$tag $suffix", 'description' => "$tag desc $suffix", 'available_flag' => '1',
    ];

    // 1. Auth & CSRF on validate/create with images[].
    foreach (['validate', 'create'] as $step) {
        foreach ([[], $user, ['cookie' => $admin['cookie']], ['cookie' => $admin['cookie'], 'token' => str_repeat('a', 64)]] as $s) {
            readonly_check(curl_request($s, [], $fields('A001', $step), [$png, $jpg]), 403);
        }
    }

    // 2. Count/shape/mixed/malformed rejections (read-only).
    readonly_check(curl_request($admin, [], $fields('B001'), []), 422, 'image');
    readonly_check(curl_request($admin, [], $fields('B001'), array_fill(0, 11, $png)), 422, 'images', '10');
    readonly_check(curl_request($admin, [], $fields('B001'), [$png], 'POST', 'devices.php', 'images'), 422, 'images');
    readonly_check(curl_request($admin, [], $fields('B001'), [
        'image' => $png, 'images[0]' => $jpg,
    ], 'POST', 'devices.php', 'raw'), 422, 'images');
    readonly_check(curl_request($admin, [], $fields('B001'), [
        'images[0]' => $png, 'images[2]' => $jpg,
    ], 'POST', 'devices.php', 'raw'), 422, 'images');
    readonly_check(curl_request($admin, [], $fields('B001'), [
        'images[first]' => $png,
    ], 'POST', 'devices.php', 'raw'), 422, 'images');
    readonly_check(curl_request($admin, [], $fields('B001'), [
        'images[0][0]' => $png,
    ], 'POST', 'devices.php', 'raw'), 422, 'images');
    readonly_check(curl_request($admin, [], $fields('B001') + ['images' => 'text'], []), 422, 'images');

    // 3. Partial bad file among valid files rejects ALL with 1-based position.
    foreach (['fake', 'empty', 'big', 'mismatch', 'extension'] as $badKind) {
        readonly_check(
            curl_request($admin, [], $fields('B002', 'validate'), [$png, image_fixture($badKind, 'bad'), $gif]),
            422, 'images', 'Ảnh thứ 2:'
        );
        readonly_check(
            curl_request($admin, [], $fields('B002', 'create'), [$png, image_fixture($badKind, 'bad'), $gif]),
            422, 'images', 'Ảnh thứ 2:'
        );
    }

    // 4. Validate step with 3 valid images is strictly read-only.
    $validRes = readonly_check(curl_request($admin, [], $fields('C001', 'validate'), [$jpg, $png, $gif]), 200);
    check($validRes->valid === true, 'validate 3 images returns valid=true');

    // 5. Create with 3 images preserves exact selected order, sort_order 1..3, thumbnail on Admin & User, no multiplication.
    $created3 = expect_json(curl_request($admin, [], $fields('C001'), [$jpg, $png, $gif]), 201);
    $ownedDevices[] = $created3->id;
    check(is_array($created3->images) && count($created3->images) === 3, 'create returned 3 images');
    $exts = array_map(fn ($img) => strtolower(pathinfo($img->file_name, PATHINFO_EXTENSION)), $created3->images);
    check($exts === ['jpg', 'png', 'gif'], 'sort_order matches exact selected order jpg -> png -> gif');
    check(array_column($created3->images, 'sort_order') === [1, 2, 3], 'sort_order strictly 1,2,3');
    check($created3->image == $created3->images[0], 'primary image matches sort_order 1');
    foreach ($created3->images as $img) {
        check(is_file("$apiRoot/web/device/{$img->file_name}"), 'saved image exists on disk');
    }

    // Admin detail & list (no row multiplication).
    $adminDetail = expect_json(curl_request($admin, ['id' => (string) $created3->id], [], [], 'GET'), 200);
    check($adminDetail == $created3, 'Admin GET detail matches create response');
    $adminList = expect_json(curl_request($admin, ['q' => $created3->code], [], [], 'GET'), 200);
    check($adminList->pagination->total === 1 && count($adminList->items) === 1, 'Admin list does not multiply device with 3 images');
    check($adminList->items[0]->image == $created3->images[0], 'Admin list thumbnail is sort_order 1');
    check(!property_exists($adminList->items[0], 'images'), 'Admin list stays lean without images[] array');

    // User list & detail (no row multiplication, thumbnail = sort_order 1, strict keys).
    $userList = expect_json(curl_request($user, ['q' => $created3->code], [], [], 'GET', 'user_devices.php'), 200);
    check($userList->pagination->total === 1 && count($userList->items) === 1, 'User list does not multiply device with 3 images');
    check($userList->items[0]->image == $created3->images[0], 'User list thumbnail is sort_order 1');
    $userDetail = expect_json(curl_request($user, ['id' => (string) $created3->id], [], [], 'GET', 'user_devices.php'), 200);
    check($userDetail->image == $created3->images[0], 'User detail thumbnail is sort_order 1');
    $userKeys = array_keys((array) $userDetail);
    sort($userKeys);
    $expectedUserKeys = ['code', 'current_transaction_id', 'description', 'device_type', 'id', 'image', 'is_mine', 'loan_status', 'name'];
    check($userKeys === $expectedUserKeys, 'User projection keeps strict allowlist');

    // 6. NC B02: no-file edit preserves rows; images[] appends, delete_image_ids[] removes individually.
    readonly_check(curl_request($admin, ['id' => (string) $created3->id], $fields('C001', 'validate'), [$png, $gif]), 200);
    $noFileEdit = expect_json(curl_request($admin, ['id' => (string) $created3->id], $fields('C001', 'update'), []), 200);
    check($noFileEdit->images == $created3->images, 'Edit without file preserves all 3 images and order');
    $added = expect_json(curl_request($admin, ['id' => (string) $created3->id], $fields('C001', 'update'), [$png, $gif]), 200);
    check(count($added->images) === 5
        && array_column($added->images, 'sort_order') === [1, 2, 3, 4, 5],
        'Update images[] appends in selected order');
    $deleted = expect_json(curl_request(
        $admin,
        ['id' => (string) $created3->id],
        $fields('C001', 'update') + ['delete_image_ids' => [$added->images[3]->id, $added->images[4]->id]],
        []
    ), 200);
    check(count($deleted->images) === 3 && $deleted->images == $created3->images,
        'delete_image_ids[] removes only selected IDs and restores original rows');
    readonly_check(curl_request(
        $admin,
        ['id' => (string) $created3->id],
        $fields('C001', 'update') + ['delete_image_ids' => [$created3->images[0]->id, $created3->images[0]->id]],
        []
    ), 422, 'delete_image_ids');
    readonly_check(curl_request(
        $admin,
        ['id' => (string) $created3->id],
        $fields('C001', 'update') + ['delete_image_ids' => ['0']],
        []
    ), 422, 'delete_image_ids');
    readonly_check(curl_request(
        $admin,
        ['id' => (string) $created3->id],
        $fields('C001', 'update') + ['delete_image_ids' => [4294967295]],
        []
    ), 422, 'delete_image_ids');
    readonly_check(curl_request(
        $admin,
        ['id' => (string) $created3->id],
        $fields('C001', 'update') + ['delete_image_ids' => [999999999]],
        []
    ), 422, 'delete_image_ids');

    $deletedPrimary = expect_json(curl_request(
        $admin,
        ['id' => (string) $created3->id],
        $fields('C001', 'update') + ['delete_image_ids' => [$created3->images[0]->id]],
        []
    ), 200);
    check($deletedPrimary->image->id === $deletedPrimary->images[0]->id
        && $deletedPrimary->images[0] == $created3->images[1]
        && $deletedPrimary->images[1] == $created3->images[2],
        'Deleting primary promotes the remaining first image');
    $restoredPrimary = expect_json(curl_request(
        $admin,
        ['id' => (string) $created3->id],
        $fields('C001', 'update') + ['delete_image_ids' => [$deletedPrimary->images[0]->id, $deletedPrimary->images[1]->id]],
        [$jpg]
    ), 200);
    check(count($restoredPrimary->images) === 1
        && $restoredPrimary->image == $restoredPrimary->images[0]
        && $restoredPrimary->images[0]->sort_order === 4,
        'Delete-all plus one appends at original max+1 (4), never renumbers to 1');
    $normalized = expect_json(curl_request($admin, ['id' => (string) $created3->id], $fields('C001', 'update'), [$png, $gif]), 200);
    check(count($normalized->images) === 3, 'Reset edit fixture back to three images');
    readonly_check(curl_request(
        $admin,
        ['id' => (string) $created3->id],
        $fields('C001', 'update') + ['delete_image_ids' => [$normalized->images[0]->id, $normalized->images[1]->id, $normalized->images[2]->id]],
        []
    ), 422, 'images');
    readonly_check(curl_request(
        $admin,
        ['id' => (string) $created3->id],
        $fields('C001', 'update'),
        array_fill(0, 11, $png)
    ), 422, 'images');
    $replacePrimary = expect_json(curl_request($admin, ['id' => (string) $created3->id], $fields('C001', 'update'), [$jpeg], 'POST', 'devices.php', 'image'), 200);
    check(count($replacePrimary->images) === 3
        && $replacePrimary->images[0]->id === $normalized->images[0]->id
        && $replacePrimary->images[0]->file_name !== $normalized->images[0]->file_name
        && $replacePrimary->images[1] == $normalized->images[1]
        && $replacePrimary->images[2] == $normalized->images[2], 'Single-image edit replaces only primary row and preserves secondary rows');
    clearstatcache();
    check(!is_file("$apiRoot/web/device/{$normalized->images[0]->file_name}"), 'Replaced old primary file cleaned up');

    // 7. Backward-compatible single-image create via `image`.
    $createdSingle = expect_json(curl_request($admin, [], $fields('S001'), [$png], 'POST', 'devices.php', 'image'), 201);
    $ownedDevices[] = $createdSingle->id;
    check(count($createdSingle->images) === 1 && $createdSingle->image == $createdSingle->images[0], 'Legacy single image field creates 1 row');
    readonly_check(curl_request(
        $admin,
        ['id' => (string) $created3->id],
        $fields('C001', 'update') + ['delete_image_ids' => [$createdSingle->images[0]->id]],
        []
    ), 422, 'delete_image_ids');

    // 7b. Create with 2 images including one exact 2 MiB boundary image (default mandatory check).
    $exact2m = image_fixture('exact', 'exact2m');
    $created2 = expect_json(curl_request($admin, [], $fields('T002'), [$exact2m, $gif]), 201);
    $ownedDevices[] = $created2->id;
    check(count($created2->images) === 2 && array_column($created2->images, 'sort_order') === [1, 2], '2 images created with sort_order 1..2');
    check(filesize("$apiRoot/web/device/{$created2->images[0]->file_name}") === 2 * 1024 * 1024, 'Exact 2 MiB file saved intact');
    check(strtolower(pathinfo($created2->images[1]->file_name, PATHINFO_EXTENSION)) === 'gif', '2nd image preserves order');
    // borrow_options.php reads thumbnail via UserDeviceSearchModel without multiplying rows.
    $borrowOptions = expect_json(curl_request($user, ['device_id' => (string) $created2->id], [], [], 'GET', 'borrow_options.php'), 200);
    check($borrowOptions->device->id === $created2->id && $borrowOptions->device->image == $created2->images[0], 'borrow_options returns smallest sort_order thumbnail');

    // 7c. Empty multipart slot (UPLOAD_ERR_NO_FILE) in images[] (both sole empty and mixed with valid).
    $boundary = 'T5B01Empty' . bin2hex(random_bytes(4));
    $makePart = static function (string $name, string $value) use ($boundary): string {
        return "--$boundary\r\nContent-Disposition: form-data; name=\"$name\"\r\n\r\n$value\r\n";
    };
    $emptyBody = '';
    foreach ($fields('E001') as $k => $v) $emptyBody .= $makePart($k, $v);
    $emptyBody .= "--$boundary\r\nContent-Disposition: form-data; name=\"images[]\"; filename=\"\"\r\nContent-Type: application/octet-stream\r\n\r\n\r\n";
    $emptyBody .= "--$boundary--\r\n";
    readonly_check(raw_request($admin, [], $emptyBody, "multipart/form-data; boundary=$boundary"), 422, 'images');

    $mixedEmptyBody = '';
    foreach ($fields('E002') as $k => $v) $mixedEmptyBody .= $makePart($k, $v);
    $mixedEmptyBody .= "--$boundary\r\nContent-Disposition: form-data; name=\"images[]\"; filename=\"ok.png\"\r\nContent-Type: image/png\r\n\r\n" . file_get_contents($png['path']) . "\r\n";
    $mixedEmptyBody .= "--$boundary\r\nContent-Disposition: form-data; name=\"images[]\"; filename=\"\"\r\nContent-Type: application/octet-stream\r\n\r\n\r\n";
    $mixedEmptyBody .= "--$boundary--\r\n";
    readonly_check(raw_request($admin, [], $mixedEmptyBody, "multipart/form-data; boundary=$boundary"), 422, 'images', 'Ảnh thứ 2:');

    // 8. Exact 10 images boundary succeeds in exact order.
    $tenKinds = ['png', 'jpg', 'gif', 'jpeg', 'png', 'jpg', 'gif', 'jpeg', 'png', 'jpg'];
    $tenFiles = array_map(fn ($k, $i) => image_fixture($k, "ten_$i"), $tenKinds, array_keys($tenKinds));
    $created10 = expect_json(curl_request($admin, [], $fields('T010'), $tenFiles), 201);
    $ownedDevices[] = $created10->id;
    check(count($created10->images) === 10 && array_column($created10->images, 'sort_order') === range(1, 10), '10 images created with sort_order 1..10');
    $expectedExts = array_map(fn ($k) => $k, $tenKinds);
    $actualExts = array_map(fn ($img) => strtolower(pathinfo($img->file_name, PATHINFO_EXTENSION)), $created10->images);
    check($actualExts === $expectedExts, '10 images order preserved');
    $list10 = expect_json(curl_request($admin, ['q' => $created10->code], [], [], 'GET'), 200);
    check($list10->pagination->total === 1, '10-image device counted once');

    // 8b. Edit permissions, strict deletion shape/ownership, and validation are read-only.
    $editQuery = ['id' => (string) $created10->id];
    foreach (['validate', 'update'] as $step) {
        foreach ([[], $user, ['cookie' => $admin['cookie']], ['cookie' => $admin['cookie'], 'token' => str_repeat('a', 64)]] as $s) {
            readonly_check(curl_request($s, $editQuery, $fields('T010', $step)
                + ['delete_image_ids' => [$created10->images[0]->id]], [$png]), 403);
        }
        foreach ([
            '1', '', ['0'], ['-1'], ['01'], ['+1'], ['1.0'], ['1e1'], [' 1'],
            ['4294967296'], [str_repeat('9', 30)], ['abc'],
            [$created10->images[0]->id, $created10->images[0]->id],
            [$createdSingle->images[0]->id], ['4294967295'],
            [1 => $created10->images[0]->id], ['bad' => $created10->images[0]->id],
        ] as $badDeleteIds) {
            readonly_check(curl_request($admin, $editQuery, $fields('T010', $step)
                + ['delete_image_ids' => $badDeleteIds], [$png]), 422, 'delete_image_ids');
        }
        // A nested ID cannot be represented by curl_request's intentionally flat fields helper.
        readonly_check(curl_request($admin, $editQuery, $fields('T010', $step)
            + ['delete_image_ids[0][nested]' => (string) $created10->images[0]->id], [$png]), 422, 'delete_image_ids');
        readonly_check(curl_request($admin, $editQuery, $fields('T010', $step)
            + ['delete_image_ids' => array_column($created10->images, 'id')]), 422, 'images');
        // Count retained rows PLUS uploads, not just the number of newly uploaded files.
        readonly_check(curl_request($admin, $editQuery, $fields('T010', $step)
            + ['delete_image_ids' => [$created10->images[0]->id]], [$png, $gif]), 422, 'images');
        readonly_check(curl_request($admin, $editQuery, $fields('T010', $step)
            + ['delete_image_ids' => [$created10->images[0]->id]], [$png], 'POST', 'devices.php', 'image'), 422, 'delete_image_ids');
        readonly_check(curl_request($admin, $editQuery, $fields('T010', $step), [$png, image_fixture('fake')]), 422, 'images', 'Ảnh thứ 2:');
        $preview10 = readonly_check(curl_request($admin, $editQuery, $fields('T010', 'validate')
            + ['delete_image_ids' => [$created10->images[0]->id, $created10->images[9]->id]], [$png, $gif]), 200);
        check($preview10->valid === true, 'Retained8+new2=10 preview is read-only');
        foreach ([['images[bad]'], ['images[2]'], ['images[0][nested]'], array_fill(0, 11, 'images[]')] as $emptySlots) {
            $emptyUpdate = '';
            foreach ($fields('T010', $step) as $key => $value) $emptyUpdate .= $makePart($key, $value);
            foreach ($emptySlots as $slot) {
                $emptyUpdate .= "--$boundary\r\nContent-Disposition: form-data; name=\"$slot\"; filename=\"\"\r\nContent-Type: application/octet-stream\r\n\r\n\r\n";
            }
            $emptyUpdate .= "--$boundary--\r\n";
            readonly_check(raw_request($admin, $editQuery, $emptyUpdate, "multipart/form-data; boundary=$boundary"), 422, 'images');
        }
        foreach (['images[]', 'image'] as $slot) {
            $nativeEmpty = '';
            foreach ($fields('T010', $step) as $key => $value) $nativeEmpty .= $makePart($key, $value);
            $nativeEmpty .= "--$boundary\r\nContent-Disposition: form-data; name=\"$slot\"; filename=\"\"\r\nContent-Type: application/octet-stream\r\n\r\n\r\n--$boundary--\r\n";
            readonly_check(raw_request($admin, $editQuery, $nativeEmpty, "multipart/form-data; boundary=$boundary"), 200);
        }
    }
    $noop10 = readonly_check(curl_request($admin, $editQuery, $fields('T010', 'update')), 200);
    check($noop10->images == $created10->images, 'No-op update preserves all image IDs, filenames and sort orders');
    // A legacy replacement at the 10-row boundary is NOT an 11th appended image.
    readonly_check(curl_request($admin, $editQuery, $fields('T010', 'validate'), [$gif], 'POST', 'devices.php', 'image'), 200);
    $legacy10 = expect_json(curl_request($admin, $editQuery, $fields('T010', 'update'), [$gif], 'POST', 'devices.php', 'image'), 200);
    check(count($legacy10->images) === 10 && $legacy10->images[0]->id === $created10->images[0]->id
        && $legacy10->images[0]->sort_order === 1 && $legacy10->images[0]->file_name !== $created10->images[0]->file_name
        && array_slice($legacy10->images, 1) == array_slice($created10->images, 1), 'Legacy replace at10 preserves row identity, order and all nine secondary images');
    clearstatcache();
    check(!is_file("$apiRoot/web/device/{$created10->images[0]->file_name}"), 'Legacy replacement cleans unreferenced old file');

    // The cap is based on physical DB rows, even when one malformed stored basename is hidden by public projection.
    $hiddenId = $legacy10->images[9]->id;
    $pdo->prepare('UPDATE device_images SET file_name=? WHERE id=?')->execute(['../unsafe.png', $hiddenId]);
    try {
        foreach (['validate', 'update'] as $step) {
            readonly_check(curl_request($admin, $editQuery, $fields('T010', $step), [$png]), 422, 'images');
        }
    } finally {
        $pdo->prepare('UPDATE device_images SET file_name=? WHERE id=?')->execute([$legacy10->images[9]->file_name, $hiddenId]);
    }
    $boundary10 = expect_json(curl_request($admin, $editQuery, $fields('T010', 'update')
        + ['delete_image_ids' => [$legacy10->images[0]->id, $legacy10->images[9]->id]], [$png, $gif]), 200);
    check(count($boundary10->images) === 10 && array_column($boundary10->images, 'sort_order') === [2,3,4,5,6,7,8,9,11,12]
        && array_slice($boundary10->images, 0, 8) == array_slice($legacy10->images, 1, 8), 'Retained8+new2=10 preserves survivors and appends after ORIGINAL max10');
    check(array_map(fn ($i) => pathinfo($i->file_name, PATHINFO_EXTENSION), array_slice($boundary10->images, -2)) === ['png', 'gif'], 'Edit append preserves selected upload order');

    // Legacy rows without any image can be repaired by single-image replacement (final count1).
    $pdo->prepare('INSERT INTO devices(code,device_type_id,name,description,available_flag) VALUES(?,?,?,?,1)')
        ->execute([$type['code'] . 'LG00', $type['id'], "$tag LG00", "$tag desc LG00"]);
    $legacyEmptyId = (int) $pdo->lastInsertId(); $ownedDevices[] = $legacyEmptyId;
    readonly_check(curl_request($admin, ['id' => (string) $legacyEmptyId], $fields('LG00', 'validate'), [$png], 'POST', 'devices.php', 'image'), 200);
    $legacyRepair = expect_json(curl_request($admin, ['id' => (string) $legacyEmptyId], $fields('LG00', 'update'), [$png], 'POST', 'devices.php', 'image'), 200);
    check(count($legacyRepair->images) === 1 && $legacyRepair->images[0]->sort_order === 1,
        'Legacy replacement repairs an existing image-less device to final1');

    // 8c. Sparse/high deleted orders, shared-basename reference checks, and stale-tab delete IDs.
    $sparse = expect_json(curl_request($admin, [], $fields('SP01'), [$png, $jpg, $gif]), 201);
    $ownedDevices[] = $sparse->id;
    // Move highest first so the unique(device_id,sort_order) constraint never
    // sees the first row temporarily colliding with the original second row.
    foreach ([2 => 900, 1 => 41, 0 => 2] as $index => $order) {
        $pdo->prepare('UPDATE device_images SET sort_order=? WHERE id=?')->execute([$order, $sparse->images[$index]->id]);
    }
    $sparseQuery = ['id' => (string) $sparse->id];
    $sparseResult = expect_json(curl_request($admin, $sparseQuery, $fields('SP01', 'update')
        + ['delete_image_ids' => [$sparse->images[2]->id]], [$gif, $png]), 200);
    check(array_column($sparseResult->images, 'sort_order') === [2,41,901,902]
        && array_column(array_slice($sparseResult->images, 0, 2), 'id') === array_column(array_slice($sparse->images, 0, 2), 'id'), 'Deleting max900 still appends at901,902 and never compacts survivors');
    $sharedName = $sparseResult->images[0]->file_name;
    $pdo->prepare('INSERT INTO device_images(device_id,file_name,sort_order) VALUES(?,?,?)')->execute([$createdSingle->id, $sharedName, 2]);
    $sharedId = (int) $pdo->lastInsertId();
    $deleteShared = ['delete_image_ids' => [$sparseResult->images[0]->id]];
    readonly_check(curl_request($admin, $sparseQuery, $fields('SP01', 'validate') + $deleteShared), 200);
    $sharedRemoved = expect_json(curl_request($admin, $sparseQuery, $fields('SP01', 'update') + $deleteShared), 200);
    clearstatcache();
    check(is_file("$apiRoot/web/device/$sharedName"), 'Postcommit deletion keeps basename referenced by another device');
    foreach (['validate', 'update'] as $step) {
        readonly_check(curl_request($admin, $sparseQuery, $fields('SP01', $step) + $deleteShared, [$png]), 422, 'delete_image_ids');
    }
    expect_json(curl_request($admin, ['id' => (string) $createdSingle->id], $fields('S001', 'update')
        + ['delete_image_ids' => [$sharedId]]), 200);
    clearstatcache();
    check(!is_file("$apiRoot/web/device/$sharedName"), 'Deleting final shared-basename reference cleans the file');

    // A successful preview never reserves count or authorizes a later stale final write.
    readonly_check(curl_request($admin, $editQuery, $fields('T010', 'validate')
        + ['delete_image_ids' => [$boundary10->images[0]->id]], [$png]), 200);
    expect_json(curl_request($admin, $editQuery, $fields('T010', 'update')
        + ['delete_image_ids' => [$boundary10->images[0]->id]], [$gif]), 200);
    readonly_check(curl_request($admin, $editQuery, $fields('T010', 'update')
        + ['delete_image_ids' => [$boundary10->images[0]->id]], [$png]), 422, 'delete_image_ids');

    // Exhausting SMALLINT sort_order must reject atomically, never silently compact/renumber.
    $orderLimit = $sharedRemoved->images[count($sharedRemoved->images) - 1];
    $pdo->prepare('UPDATE device_images SET sort_order=65535 WHERE id=?')->execute([$orderLimit->id]);
    try {
        readonly_check(curl_request($admin, $sparseQuery, $fields('SP01', 'update')
            + ['delete_image_ids' => [$orderLimit->id]], [$png]), 422, 'images');
    } finally {
        $pdo->prepare('UPDATE device_images SET sort_order=? WHERE id=?')->execute([$orderLimit->sort_order, $orderLimit->id]);
    }

    // Deterministic concurrency without needing two HTTP servers: PDO owns the parent-lock barrier.
    // Final write must see a changed image count, not reuse the successful unlocked preview.
    $singleRows = $pdo->query('SELECT * FROM device_images WHERE device_id=' . (int) $createdSingle->id . ' ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    try {
        blocked_image_edit(
            fn () => curl_request($admin, ['id' => (string) $createdSingle->id], $fields('S001', 'update'), [$png]),
            function () use ($pdo, $createdSingle, $singleRows): void {
                for ($order = 2; $order <= 10; ++$order) {
                    $pdo->prepare('INSERT INTO device_images(device_id,file_name,sort_order) VALUES(?,?,?)')
                        ->execute([$createdSingle->id, $singleRows[0]['file_name'], $order]);
                }
            }, $type['id']
        );
    } finally {
        $pdo->prepare('DELETE FROM device_images WHERE device_id=? AND id<>?')->execute([$createdSingle->id, $singleRows[0]['id']]);
    }
    try {
        blocked_image_edit(
            fn () => curl_request($admin, ['id' => (string) $createdSingle->id], $fields('S001', 'update')),
            fn () => $pdo->prepare('DELETE FROM device_images WHERE device_id=?')->execute([$createdSingle->id]),
            $type['id']
        );
    } finally {
        $pdo->prepare('INSERT INTO device_images(id,device_id,file_name,sort_order) VALUES(?,?,?,?)')
            ->execute([$singleRows[0]['id'], $createdSingle->id, $singleRows[0]['file_name'], $singleRows[0]['sort_order']]);
    }

    // 8d. DB failure AFTER deleting old rows and saving new uploads restores DB and all old bytes.
    $editTrigger = 't5edit_' . bin2hex(random_bytes(5));
    $triggers[] = $editTrigger;
    $pdo->exec("CREATE TRIGGER `$editTrigger` BEFORE INSERT ON device_images FOR EACH ROW BEGIN
        IF NEW.device_id = " . (int) $sparse->id . " AND NEW.sort_order = 904 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'isolated edit fault after delete and two saves';
        END IF;
    END");
    try {
        readonly_check(curl_request($admin, $sparseQuery, $fields('SP01', 'update')
            + ['delete_image_ids' => [$sharedRemoved->images[0]->id]], [$png, $jpg]), 500);
    } finally {
        $pdo->exec("DROP TRIGGER `$editTrigger`");
        $triggers = array_values(array_filter($triggers, fn ($t) => $t !== $editTrigger));
    }

    // 9. DB fault on 3rd image INSERT rolls back device + image rows #1/#2 AND cleans ALL moved files.
    $trigger = 't5b01_' . bin2hex(random_bytes(5));
    $triggers[] = $trigger;
    $faultCode = $type['code'] . 'F003';
    $pdo->exec("CREATE TRIGGER `$trigger` BEFORE INSERT ON device_images FOR EACH ROW BEGIN
        IF NEW.sort_order = 3 AND EXISTS(SELECT 1 FROM devices WHERE id = NEW.device_id AND code = " . $pdo->quote($faultCode) . ") THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'isolated T5-B01 fault on image 3';
        END IF;
    END");
    try {
        readonly_check(curl_request($admin, [], $fields('F003'), [$png, $jpg, $gif]), 500);
        $checkFault = $pdo->prepare('SELECT COUNT(*) FROM devices WHERE code=?');
        $checkFault->execute([$faultCode]);
        check((int) $checkFault->fetchColumn() === 0, 'Rolled-back faulted device left no DB row');
    } finally {
        $pdo->exec("DROP TRIGGER `$trigger`");
        $triggers = array_values(array_filter($triggers, fn ($t) => $t !== $trigger));
    }

    // 9b. Filesystem fault during multi-image create rolls back DB and leaves zero orphan files.
    $deviceDir = "$apiRoot/web/device";
    $heldDir = "$apiRoot/web/$tag-device-held";
    check(realpath($deviceDir) === $apiRoot . DIRECTORY_SEPARATOR . 'web' . DIRECTORY_SEPARATOR . 'device' && !file_exists($heldDir), 'Safe disposable dir paths for FS fault');
    check(rename($deviceDir, $heldDir), 'Hold disposable upload dir');
    try {
        check(file_put_contents($deviceDir, $tag) === strlen($tag), 'Block disposable upload dir');
        $beforeFsRows = $pdo->query('SELECT * FROM devices ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        expect_json(curl_request($admin, [], $fields('F004'), [$png, $jpg, $gif]), 500);
        check($pdo->query('SELECT * FROM devices ORDER BY id')->fetchAll(PDO::FETCH_ASSOC) === $beforeFsRows, 'FS fault rolls back device row');
    } finally {
        if (is_file($deviceDir) && file_get_contents($deviceDir) === $tag) unlink($deviceDir);
        check(rename($heldDir, $deviceDir), 'Restore disposable upload dir');
    }

    // 10. DELETE 3-image device removes DB rows AND all 3 files.
    $beforeDel = array_column($replacePrimary->images, 'file_name');
    expect_json(curl_request($admin, ['id' => (string) $created3->id], [], [], 'DELETE'), 200);
    $ownedDevices = array_values(array_filter($ownedDevices, fn ($id) => $id !== $created3->id));
    clearstatcache();
    foreach ($beforeDel as $f) {
        check(!is_file("$apiRoot/web/device/$f"), "DELETE removed file $f");
    }

    // 11. Optional 10 x 2 MiB real upload test (enabled when local post_max_size >= 24M).
    $skipped = [];
    if (getenv('NO1_CHECK_10X2M') === '1') {
        $exactFiles = array_map(fn ($i) => image_fixture('exact', "m2_$i"), range(1, 10));
        $created20m = expect_json(curl_request($admin, [], $fields('M020'), $exactFiles), 201);
        $ownedDevices[] = $created20m->id;
        check(count($created20m->images) === 10 && array_column($created20m->images, 'sort_order') === range(1, 10), '10x2MiB multipart create succeeded');
        readonly_check(curl_request($admin, ['id' => (string) $created20m->id], $fields('M020', 'validate')
            + ['delete_image_ids' => array_column($created20m->images, 'id')], $exactFiles), 200);
        $edited20m = expect_json(curl_request($admin, ['id' => (string) $created20m->id], $fields('M020', 'update')
            + ['delete_image_ids' => array_column($created20m->images, 'id')], $exactFiles), 200);
        check(count($edited20m->images) === 10 && array_column($edited20m->images, 'sort_order') === range(11, 20),
            '10x2MiB multipart replacement appends after original max10');
    } else {
        $skipped[] = '10x2MiB (NO1_CHECK_10X2M=1)';
        echo "NOT RUN: optional 10x2MiB (set NO1_CHECK_10X2M=1 with post_max_size>=24M).\n";
    }

    // 12. Optional JSON 413 test (requires CGI/Apache SAPI passing body > post_max_size to PHP).
    if (getenv('NO1_CHECK_413') === '1') {
        $limit = (int) (getenv('NO1_TEST_POST_LIMIT_BYTES') ?: 24 * 1024 * 1024);
        check($limit > 0 && $limit <= 64 * 1024 * 1024, 'Bounded post limit');
        readonly_check(raw_request($admin, [], str_repeat('x', $limit + 1), 'multipart/form-data; boundary=T5B01Large'), 413);
        readonly_check(raw_request($admin, ['id' => (string) $createdSingle->id], str_repeat('x', $limit + 1),
            'multipart/form-data; boundary=T5B02Large'), 413);
    } else {
        $skipped[] = 'JSON413 (NO1_CHECK_413=1)';
        echo "NOT RUN: optional 413 (set NO1_CHECK_413=1 with server post limit).\n";
    }
} catch (Throwable $e) {
    $failure = $e;
} finally {
    if ($pdo->inTransaction()) $pdo->rollBack();
    foreach ($triggers as $t) { try { $pdo->exec("DROP TRIGGER IF EXISTS `$t`"); } catch (Throwable) {} }
    foreach ($ownedDevices as $id) {
        try {
            $pdo->prepare('DELETE FROM transactions WHERE device_id=?')->execute([$id]);
            $pdo->prepare('DELETE FROM devices WHERE id=?')->execute([$id]);
        } catch (Throwable) {}
    }
    foreach ($ownedTypes as $id) {
        try {
            $s = $pdo->prepare('SELECT id FROM devices WHERE device_type_id=?');
            $s->execute([$id]);
            foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $did) {
                $pdo->prepare('DELETE FROM devices WHERE id=?')->execute([(int) $did]);
            }
            $pdo->prepare('DELETE FROM device_types WHERE id=?')->execute([$id]);
        } catch (Throwable) {}
    }
    if ($userId !== null) {
        try { $pdo->prepare('DELETE FROM users WHERE id=? AND name=?')->execute([$userId, $tag]); } catch (Throwable) {}
    }
    foreach (disk_snapshot("$apiRoot/web/device") as $name => $hash) {
        if (array_key_exists($name, $original['files_device'])) continue;
        if (!preg_match('/\A[a-f0-9]{32}\.(?:png|gif|jpe?g)\z/', $name)) continue;
        $ref = $pdo->prepare('SELECT 1 FROM device_images WHERE file_name=? LIMIT 1');
        $ref->execute([$name]);
        if ($ref->fetchColumn() === false) @unlink("$apiRoot/web/device/$name");
    }
    foreach (new DirectoryIterator($tmpDir) as $f) if (!$f->isDot()) @unlink($f->getPathname());
    @rmdir($tmpDir);
    if ($failure === null) {
        check(data_snapshot() === $original, 'FINALLY: DB and upload files restored to exact snapshot');
    }
}

if ($failure !== null) throw $failure;
if ($skipped !== []) {
    echo "PASS (PARTIAL — NOT RUN: " . implode(', ', $skipped) . "): $checks checks; enable both flags for full acceptance.\n";
} else {
    echo "PASS: $checks checks; T5-B01/B02 create/edit, owned deletions, locked counts, ordering, 10x2MiB, JSON413, rollback cleanup, backward compatibility verified.\n";
}
