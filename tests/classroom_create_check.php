<?php
declare(strict_types=1);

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

function request(array $session, array $fields, ?array $file = null, string $method = 'POST',
                string $path = 'classrooms.php'): CurlHandle
{
    $baseUrl = getenv('NO1_TEST_BASE_URL');
    $url = $method === 'GET'
        ? dirname($baseUrl) . '/' . $path
        : dirname($baseUrl) . '/' . $path;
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
        // CURLOPT_POSTFIELDS arrays mean repeated scalar values to cURL, not
        // PHP bracket arrays. Encode bracket names explicitly (also for []).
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
            $post['avatar'] = new CURLFile(
                $file['path'],
                $file['mime'],
                $file['name']
            );
        }
        curl_setopt($handle, CURLOPT_POSTFIELDS, $post);
    } else {
        curl_setopt($handle, CURLOPT_CUSTOMREQUEST, $method);
    }

    return $handle;
}

function raw_request(array $session, string $body, string $contentType,
                     string $method = 'POST', string $path = 'classrooms.php'): CurlHandle
{
    $baseUrl = getenv('NO1_TEST_BASE_URL');
    $handle = curl_init(dirname($baseUrl) . '/' . $path);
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

function result(CurlHandle $handle, int $status, ?string $field = null): mixed
{
    $raw = curl_exec($handle);
    check($raw !== false, 'HTTP transport: ' . curl_error($handle));
    $actual = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $body = substr($raw, curl_getinfo($handle, CURLINFO_HEADER_SIZE));
    check($status === $actual, "Expected $status, got $actual: " . $body);
    $json = json_decode($body, false, 512, JSON_THROW_ON_ERROR);
    check(
        $json->success === ($status < 300)
        && $json->code === $status
        && is_object($json->errors)
        && is_string($json->message)
        && property_exists($json, 'data'),
        'Envelope'
    );
    if ($status >= 400) {
        check(
            $json->data === null
            && !preg_match('/SQLSTATE|PDOException|Stack trace|b03_fail/i', $body),
            'No server error leak'
        );
    }
    if ($field !== null) {
        check(!empty($json->errors->$field), "Missing errors.$field");
    }
    return $json->data;
}

function fixture(string $role): array
{
    global $db;
    session_id('');
    auth_start_session();
    $model = new AuthModel($db);
    if ($role === 'admin') {
        auth_establish_admin_session($model->findAdminById(1));
    } elseif ($role === 'user') {
        auth_establish_user_session($model->findUserById(1));
    } else {
        auth_csrf_token();
    }
    $session = ['cookie' => session_name() . '=' . session_id()];
    session_write_close();

    $data = result(request($session, [], method: 'GET', path: 'session.php'), 200);
    check(($data->role ?? 'guest') === $role && !empty($data->csrf_token), "Fixture $role");
    return $session + ['token' => $data->csrf_token];
}

function avatar_entries(string $directory): array
{
    $entries = scandir($directory);
    if ($entries === false) {
        throw new RuntimeException('Không thể đọc thư mục avatar.');
    }
    return array_values(array_diff($entries, ['.', '..']));
}

function classroom_count(PDO $db, string $prefix): int
{
    $statement = $db->prepare('SELECT COUNT(*) FROM classrooms WHERE name LIKE :prefix');
    $statement->execute(['prefix' => $prefix . '%']);
    return (int) $statement->fetchColumn();
}

$checks = 0;
$root = isset($argv[1]) ? realpath($argv[1]) : false;
check($root && $root !== realpath(__DIR__ . '/../final-api'), 'Pass the temporary API root');
foreach (
    [
        'controller/classrooms.php',
        'model/classroom.php',
        'controller/common.php',
        'common/auth.php',
        'common/api.php',
        'common/upload.php',
    ] as $file
) {
    check(
        hash_file('sha256', "$root/app/$file") === hash_file('sha256', __DIR__ . '/../final-api/app/' . $file),
        'API copy mismatch: ' . $file
    );
}

require_once "$root/app/common/upload.php";
require_once "$root/app/common/auth.php";
require_once "$root/app/model/classroom.php";
$db = auth_prepare_db(open_test_pdo());
check($db->query('SELECT @@session.time_zone')->fetchColumn() === '+07:00', 'SQL timezone');

$avatarDirectory = upload_destination_path('avatar');
$avatarBefore = avatar_entries($avatarDirectory);
$namespace = 'B03_' . bin2hex(random_bytes(4)) . '_';
$triggerName = 'b03_fail_' . bin2hex(random_bytes(6));
$createdIds = [];
$createdFiles = [];

try {
    $guest = fixture('guest');
    $user = fixture('user');
    $admin = fixture('admin');
    $second = fixture('admin');

    $pngBytes = base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
        true
    );
    if ($pngBytes === false) {
        throw new RuntimeException('Không thể tạo fixture PNG.');
    }
    $pngPath = tempnam(sys_get_temp_dir(), 'b03-png-');
    $scriptPath = tempnam(sys_get_temp_dir(), 'b03-script-');
    $oversizedPath = tempnam(sys_get_temp_dir(), 'b03-over-');
    if ($pngPath === false || $scriptPath === false || $oversizedPath === false) {
        throw new RuntimeException('Không thể tạo fixture tạm.');
    }
    file_put_contents($pngPath, $pngBytes);
    file_put_contents($scriptPath, '<?php echo "script";');
    $oversizedHandle = fopen($oversizedPath, 'wb');
    if ($oversizedHandle === false || !ftruncate($oversizedHandle, 2 * 1024 * 1024 + 1)) {
        throw new RuntimeException('Không thể tạo fixture vượt 2 MiB.');
    }
    fclose($oversizedHandle);

    $validFile = ['path' => $pngPath, 'mime' => 'application/octet-stream', 'name' => 'room.png'];
    $base = [
        'name' => $namespace . str_repeat('n', 100 - mb_strlen($namespace)),
        'building' => 'T4',
        'description' => str_repeat('d', 1000),
    ];

    $rollbackModel = new class($db) extends ClassroomModel {
        public function find(int $id): ?array
        {
            throw new RuntimeException('Simulated read failure after INSERT');
        }
    };
    try {
        $rollbackModel->create($base + ['avatar' => 'seed-classroom-01.png']);
        throw new RuntimeException('Expected post-INSERT failure');
    } catch (RuntimeException $exception) {
        check($exception->getMessage() === 'Simulated read failure after INSERT', 'Post-INSERT error propagated');
    }
    check(!$db->inTransaction() && classroom_count($db, $namespace) === 0,
        'Post-INSERT failure rolls back the real DB transaction');

    $beforeCount = classroom_count($db, $namespace);
    $beforeEntries = avatar_entries($avatarDirectory);
    result(request($admin, ['step' => 'validate'] + $base, $validFile), 200);
    check(classroom_count($db, $namespace) === $beforeCount, 'Validate does not insert');
    check(avatar_entries($avatarDirectory) === $beforeEntries, 'Validate does not save avatar');

    foreach ([$guest, $user, ['cookie' => $admin['cookie']], ['token' => $second['token']] + $admin] as $invalid) {
        result(request($invalid, ['step' => 'validate'] + $base, $validFile), 403);
        result(request($invalid, ['step' => 'create'] + $base, $validFile), 403);
    }

    foreach (['validate', 'create'] as $step) {
        foreach (
            [
                'name' => ['', " \t\r\n", "\u{00A0}", "\u{2003}", "\u{3000}", "\u{FEFF}", str_repeat('ệ', 101), [], null],
                'building' => ['', 'T6', [], null],
                'description' => ['', " \t\r\n", "\u{00A0}", "\u{2003}", "\u{3000}", "\u{FEFF}", str_repeat('ệ', 1001), [], null],
            ] as $field => $cases
        ) {
            foreach ($cases as $value) {
                $input = ['step' => $step] + $base;
                $input[$field] = $value;
                result(request($admin, $input, $validFile), 422, $field);
            }
        }
        result(request($admin, ['step' => $step] + $base), 422, 'avatar');
        result(request($admin, ['step' => $step] + $base,
            ['path' => $scriptPath, 'mime' => 'image/png', 'name' => 'room.png']), 422, 'avatar');
        result(request($admin, ['step' => $step] + $base,
            ['path' => $pngPath, 'mime' => 'image/png', 'name' => 'room.jpg']), 422, 'avatar');
        result(request($admin, ['step' => $step] + $base,
            ['path' => $oversizedPath, 'mime' => 'image/png', 'name' => 'room.png']), 422, 'avatar');
    }

    result(request($admin, $base, $validFile), 422, 'step');
    result(request($admin, ['step' => 'unknown'] + $base, $validFile), 422, 'step');
    $thresholdPath = tempnam(sys_get_temp_dir(), 'b03-exact-');
    file_put_contents($thresholdPath, $pngBytes);
    $thresholdHandle = fopen($thresholdPath, 'ab');
    ftruncate($thresholdHandle, 2 * 1024 * 1024);
    fclose($thresholdHandle);
    result(request($admin, ['step' => 'validate'] + $base,
        ['path' => $thresholdPath, 'mime' => 'image/png', 'name' => 'exact.png']), 200);
    $unicodeInput = ['name' => str_repeat('ệ', 100), 'building' => 'A5',
        'description' => str_repeat('ệ', 1000)];
    result(request($admin, ['step' => 'validate'] + $unicodeInput, $validFile), 200);
    $decomposedInput = ['name' => str_repeat("e\u{0323}\u{0302}", 100), 'building' => 'A5',
        'description' => str_repeat("e\u{0323}\u{0302}", 1000)];
    result(request($admin, ['step' => 'validate'] + $decomposedInput, $validFile), 200);
    result(request($admin, ['step' => ['validate']] + $base, $validFile), 422, 'step');
    result(request($admin, ['step' => 'create', 'id' => 1] + $base, $validFile), 422, 'id');
    result(request($admin, ['step' => 'create', 'created' => '2001-01-01'] + $base, $validFile), 422, 'created');
    result(request($admin, ['step' => 'create', 'updated' => '2001-01-01'] + $base, $validFile), 422, 'updated');
    result(request($admin, ['step' => 'create'] + $base, $validFile,
        path: 'classrooms.php?id=1'), 422, 'id');

    result(raw_request($admin, '{}', 'application/json'), 415);
    // Run the server with the same post_max_size as this CLI process. Do not
    // skip this case: HTTP 413 alone is insufficient; result() checks JSON too.
    $postLimit = upload_parse_ini_size((string) ini_get('post_max_size'));
    check($postLimit > 2 * 1024 * 1024 && $postLimit <= 32 * 1024 * 1024,
        'Use a finite test post_max_size between 2 and 32 MiB');
    result(raw_request($admin, str_repeat('x', $postLimit + 1),
        'multipart/form-data; boundary=b03-limit'), 413);
    check(classroom_count($db, $namespace) === $beforeCount, 'Rejected requests do not insert');
    check(avatar_entries($avatarDirectory) === $beforeEntries, 'Rejected requests do not save avatar');
    result(raw_request($admin, '', 'multipart/form-data; boundary=abc', 'PATCH'), 405);

    $rawName = "\u{00A0}\u{3000} " . $base['name'] . " \u{3000}\u{00A0}";
    $rawDescription = "\u{00A0}\u{3000} " . $base['description']
        . " \u{3000}\u{00A0}";
    $createInput = ['step' => 'create', 'name' => $rawName, 'building' => 'T4', 'description' => $rawDescription];
    $created = result(request($admin, $createInput, $validFile), 201);
    check(
        is_int($created->id)
        && count((array) $created) === 5
        && $created->name === $base['name']
        && $created->building === 'T4'
        && $created->description === $base['description']
        && preg_match('/^[a-f0-9]{32}\.(?:jpg|jpeg|png|gif)$/', $created->avatar) === 1,
        'Public create shape'
    );
    $createdIds[] = $created->id;
    $createdFiles[] = $created->avatar;
    $stored = $db->prepare(
        'SELECT name, building, description, avatar, '
        . 'ABS(TIMESTAMPDIFF(SECOND, created, NOW())) AS age, created = updated AS synced '
        . 'FROM classrooms WHERE id = ?'
    );
    $stored->execute([$created->id]);
    $row = $stored->fetch();
    check(
        $row['name'] === $created->name
        && $row['building'] === $created->building
        && $row['description'] === $created->description
        && $row['avatar'] === $created->avatar
        && $row['age'] < 30
        && $row['synced'] === 1,
        'Stored values, UTC+7 timestamp and audit'
    );
    check(is_file($avatarDirectory . DIRECTORY_SEPARATOR . $created->avatar), 'Avatar exists');

    $detail = result(request($admin, [], method: 'GET', path: 'classrooms.php?id=' . $created->id), 200);
    check($detail == $created, 'GET detail reads create');
    $list = result(request($admin, [], method: 'GET',
        path: 'classrooms.php?q=' . rawurlencode($namespace)), 200);
    check(count($list->items) === 1 && $list->items[0] == $created, 'GET list reads create');

    // Make the upload destination a regular file, only on the disposable API
    // copy, to exercise storage failure without changing B01 or injecting hooks.
    $beforeUploadFailure = avatar_entries($avatarDirectory);
    $blockedDirectory = $avatarDirectory . '-b03-' . bin2hex(random_bytes(4));
    check(rename($avatarDirectory, $blockedDirectory), 'Move isolated avatar directory');
    try {
        file_put_contents($avatarDirectory, 'blocked upload destination');
        result(request($admin, ['step' => 'create'] + $base, $validFile), 500);
        check(classroom_count($db, $namespace) === 1, 'Failed upload leaves no row');
    } finally {
        if (is_file($avatarDirectory)) unlink($avatarDirectory);
        rename($blockedDirectory, $avatarDirectory);
    }
    check(avatar_entries($avatarDirectory) === $beforeUploadFailure,
        'Failed upload leaves existing files intact');

    $db->exec(
        "CREATE TRIGGER {$triggerName} BEFORE INSERT ON classrooms "
        . "FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'b03 fail'"
    );
    $failedInput = ['step' => 'create', 'name' => $namespace . 'failed', 'building' => 'A5',
        'description' => 'failed'];
    $entriesBeforeFailure = avatar_entries($avatarDirectory);
    result(request($admin, $failedInput, $validFile), 500);
    check(classroom_count($db, $namespace) === 1, 'Failed insert leaves no row');
    check(avatar_entries($avatarDirectory) === $entriesBeforeFailure, 'Failed insert cleans new avatar');
    $db->exec("DROP TRIGGER {$triggerName}");

    result(request($admin, [], method: 'DELETE',
        path: 'classrooms.php?id=' . $created->id), 200);
    check(is_file($avatarDirectory . DIRECTORY_SEPARATOR . $created->avatar) === false, 'DELETE cleans avatar');
    $createdIds = array_values(array_diff($createdIds, [$created->id]));
    $createdFiles = array_values(array_diff($createdFiles, [$created->avatar]));
} finally {
    $db->exec("DROP TRIGGER IF EXISTS {$triggerName}");
    foreach ($createdIds as $id) {
        $db->prepare('DELETE FROM classrooms WHERE id = ?')->execute([$id]);
    }
    foreach ($createdFiles as $filename) {
        $path = $avatarDirectory . DIRECTORY_SEPARATOR . $filename;
        if (is_file($path)) {
            unlink($path);
        }
    }
    $db->prepare('DELETE FROM classrooms WHERE name LIKE :prefix')->execute(['prefix' => $namespace . '%']);
    foreach ([$pngPath ?? null, $scriptPath ?? null, $oversizedPath ?? null, $thresholdPath ?? null] as $path) {
        if (is_string($path) && is_file($path)) {
            unlink($path);
        }
    }
}

check(avatar_entries($avatarDirectory) === $avatarBefore, 'Avatar directory restored');
echo "PASS: {$checks} assertions for classroom create.\n";
