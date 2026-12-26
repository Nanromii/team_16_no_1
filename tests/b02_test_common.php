<?php
declare(strict_types=1);
// Shared by the B02/B03 CLI HTTP suites. NEVER use a development API/database.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

function b02_database(string $root): PDO
{
    $root = realpath($root) ?: throw new RuntimeException('Disposable API root does not exist.');
    $source = realpath(__DIR__ . '/../final-api');
    if ($source === false || strcasecmp($root, $source) === 0) {
        throw new RuntimeException('Pass a disposable API copy, not repository final-api.');
    }
    $dsn = getenv('NO1_TEST_DSN');
    $url = getenv('NO1_TEST_BASE_URL');
    if (!$dsn || !$url) throw new RuntimeException('Set explicit NO1_TEST_DSN and NO1_TEST_BASE_URL.');
    foreach (array_filter([$url, getenv('NO1_TEST_BASE_URL_2')]) as $candidate) {
        $parts = parse_url($candidate);
        if (!is_array($parts) || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            || !in_array(strtolower($parts['host'] ?? ''), ['127.0.0.1', 'localhost', '[::1]', '::1'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || !str_ends_with($parts['path'] ?? '', '/devices.php')) {
            throw new RuntimeException('BASE_URL/BASE_URL_2 must be local disposable API URLs ending /devices.php.');
        }
    }
    // Upload paths must be real directories inside this copy, not junctions or
    // symlinks back to seed/development uploads. Fail before any HTTP write.
    foreach (['device', 'borrow'] as $directory) {
        $expected = $root . DIRECTORY_SEPARATOR . 'web' . DIRECTORY_SEPARATOR . $directory;
        if (!is_dir($expected) || is_link($expected) || realpath($expected) !== $expected) {
            throw new RuntimeException('Disposable upload directories must not be links/junctions: ' . $directory);
        }
    }
    // Check ALL executable source, not only the model under test. db.php is the sole
    // permitted difference: the copy must point at its disposable database.
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source . '/app', FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') continue;
        $relative = substr($file->getPathname(), strlen($source) + 1);
        if (str_replace('\\', '/', $relative) === 'app/common/db.php') continue;
        $copy = $root . DIRECTORY_SEPARATOR . $relative;
        if (!is_file($copy) || is_link($copy) || hash_file('sha256', $copy) !== hash_file('sha256', $file->getPathname())) {
            throw new RuntimeException('Sync disposable API source first: ' . str_replace('\\', '/', $relative));
        }
    }
    require_once "$root/app/common/db.php";
    require_once "$root/app/model/devices.php";
    $pdo = new PDO($dsn, getenv('NO1_TEST_USER') ?: 'root', getenv('NO1_TEST_PASS') ?: '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_STRINGIFY_FETCHES => false,
    ]);
    $identity = 'SELECT DATABASE(), @@hostname, @@port';
    $actual = $pdo->query($identity)->fetch(PDO::FETCH_NUM);
    if ($actual !== db()->query($identity)->fetch(PDO::FETCH_NUM)
        || !in_array($actual[0], ['final_course_t4_b02', 'final_course_t4_b03'], true)) {
        throw new RuntimeException('API copy and DSN must identify the same disposable final_course_t4_b02 or final_course_t4_b03.');
    }
    $pdo->exec("SET time_zone='+07:00'");
    return $pdo;
}

function b02_probe_api(PDO $pdo, array $admin): void
{
    // This sole temporary marker is inserted only AFTER identity/source checks.
    // No existing row/file is modified. Prove HTTP sees it BEFORE suite mutations.
    $type = $pdo->query('SELECT id, code FROM device_types ORDER BY id LIMIT 1')->fetch();
    if ($type === false) throw new RuntimeException('Import schema/seed into the disposable DB first.');
    $marker = 'B02/B03 isolation ' . bin2hex(random_bytes(12));
    $insert = $pdo->prepare('INSERT INTO devices(code,device_type_id,name,description) VALUES(?,?,?,?)');
    $existing = $pdo->prepare('SELECT 1 FROM devices WHERE code=?');
    do {
        $code = $type['code'] . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
        $existing->execute([$code]);
    } while ($existing->fetchColumn() !== false);
    $insert->execute([$code, (int) $type['id'], $marker, $marker]);
    $id = (int) $pdo->lastInsertId();
    try {
        // Explicit GET is essential: B03's write helper defaults to POST.
        $actual = expect_json(curl_request($admin, ['id' => (string) $id], [], method: 'GET', path: 'devices.php'), 200);
        check($actual->id === $id && $actual->name === $marker && $actual->description === $marker,
            'HTTP marker proves the API uses this exact disposable DB');
        check((new DeviceModel($pdo))->find($id) !== null, 'DeviceModel uses injected PDO');
    } finally {
        $delete = $pdo->prepare('DELETE FROM devices WHERE id=? AND name=? AND description=?');
        $delete->execute([$id, $marker, $marker]);
        if ($delete->rowCount() !== 1) throw new RuntimeException('Isolation marker cleanup failed.');
    }
}
