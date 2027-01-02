<?php
declare(strict_types=1);

// Private CLI orchestration only. Never loaded by the application or HTTP.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(1); }
$action = $argv[1] ?? '';
$root = realpath($argv[2] ?? '') ?: throw new RuntimeException('Missing disposable workspace.');
$manifest = json_decode(file_get_contents($root . '/manifest.json'), true, flags: JSON_THROW_ON_ERROR);
$port = $manifest['port'] ?? 0;
if (!is_int($port) || $port === 3306 || $port < 1024 || !is_file($root . '/owned-by-t5-acceptance')) {
    throw new RuntimeException('Only an owned, newly created loopback instance is allowed.');
}
$names = ['final_course', 'final_course_c01', 'final_course_c02', 'final_course_c03',
    'final_course_t4_b03', 'final_course_t4_c02', 'final_course_t4_c03', 'final_course_t5_c01',
    'final_course_t5_c04', 'no1_t5_accounts'];
$pdo = new PDO("mysql:host=127.0.0.1;port=$port;charset=utf8mb4", 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_STRINGIFY_FETCHES => false,
]);
$datadir = realpath((string) $pdo->query('SELECT @@datadir')->fetchColumn());
if ((int) $pdo->query('SELECT @@port')->fetchColumn() !== $port
    || $datadir === false || strcasecmp($datadir, (string) realpath($root . '/mysql')) !== 0) {
    throw new RuntimeException('Server port/datadir identity mismatch; refusing fixture writes.');
}
$pdo->exec("SET time_zone='+07:00'");
$api = $root . '/api';
$database = $argv[3] ?? '';
if (!in_array($database, $names, true)) throw new RuntimeException('Database not in disposable allowlist.');
if ($action === 'create') {
    // No IF NOT EXISTS / DROP / TRUNCATE: an existing database aborts the run.
    $pdo->exec("CREATE DATABASE `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$database`");
    $pdo->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
    if ($database !== 'final_course_t5_c04') $pdo->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
    echo "Created fresh $database.\n";
} elseif ($action === 'select') {
    $config = '<?php' . "\nfunction db(): PDO {\n static \$pdo;\n return \$pdo ??= new PDO(" .
        var_export("mysql:host=127.0.0.1;port=$port;dbname=$database;charset=utf8mb4", true) .
        ", 'root', '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC," .
        "PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_STRINGIFY_FETCHES=>false]);\n}\n";
    file_put_contents($api . '/app/common/db.php', $config);
    echo "API copy selected $database.\n";
} elseif ($action === 'check') {
    $pdo->exec("USE `$database`");
    $expected = $database === 'final_course_t5_c04' ? [0,0,0,0,0,0,0,0] : [2,21,21,21,24,24,21,40];
    $tables = ['admins','users','classrooms','device_types','devices','device_images','transactions','transaction_images'];
    foreach ($tables as $i => $table) {
        $actual = (int) $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
        if ($actual !== $expected[$i]) throw new RuntimeException("Cleanup mismatch $database.$table: $actual != {$expected[$i]}");
    }
    if ((int) $pdo->query("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=" . $pdo->quote($database))->fetchColumn()) {
        throw new RuntimeException('Test triggers remain.');
    }
    // At group boundaries every uploaded file must be an unchanged shipped fixture.
    foreach (['avatar','device','borrow'] as $group) {
        $expectedFiles = [];
        foreach (glob(__DIR__ . '/../database/fixtures/' . $group . '/seed-*.png') as $source) {
            $expectedFiles[basename($source)] = hash_file('sha256', $source);
        }
        $actualFiles = [];
        foreach (new DirectoryIterator($api . '/web/' . $group) as $file) {
            if ($file->isDot() || $file->getFilename() === '.gitkeep') continue;
            if (!$file->isFile() || $file->isLink()) throw new RuntimeException('Unexpected upload directory entry.');
            $actualFiles[$file->getFilename()] = hash_file('sha256', $file->getPathname());
        }
        ksort($expectedFiles); ksort($actualFiles);
        if ($expectedFiles !== $actualFiles) throw new RuntimeException('Upload cleanup/hash mismatch: ' . $group);
    }
    echo "Seed counts, 105 fixture hashes and zero triggers verified: $database.\n";
} elseif ($action === 'profile-create') {
    $pdo->exec("USE `$database`");
    $pdo->prepare('INSERT INTO users(email,password,name,introduction,status) VALUES(?,?,?,?,1)')->execute([
        't5.acceptance@example.invalid', password_hash('Browser123', PASSWORD_BCRYPT), 'T5 acceptance fixture', '',
    ]);
    echo json_encode(['email'=>'t5.acceptance@example.invalid','password'=>'Browser123'], JSON_THROW_ON_ERROR);
} elseif ($action === 'profile-cleanup') {
    $pdo->exec("USE `$database`");
    $s = $pdo->prepare('SELECT id,avatar FROM users WHERE email=?');
    $s->execute(['t5.acceptance@example.invalid']);
    $user = $s->fetch();
    if (!$user) throw new RuntimeException('Owned profile fixture missing.');
    $pdo->prepare('DELETE FROM users WHERE id=? AND email=?')->execute([$user['id'],'t5.acceptance@example.invalid']);
    if ($user['avatar']) {
        $s = $pdo->prepare('SELECT (SELECT COUNT(*) FROM users WHERE avatar=?) + (SELECT COUNT(*) FROM classrooms WHERE avatar=?)');
        $s->execute([$user['avatar'],$user['avatar']]);
        if ((int) $s->fetchColumn() === 0 && preg_match('/\A[a-f0-9]{32}\.(?:png|gif|jpe?g)\z/', $user['avatar'])) {
            $file = $api . '/web/avatar/' . $user['avatar'];
            if (is_file($file) && !unlink($file)) throw new RuntimeException('Profile fixture cleanup failed.');
        }
    }
    echo "Owned profile fixture removed.\n";
} elseif ($action === 'loan-browser-cleanup') {
    if ($database !== 'final_course_t4_c03') throw new RuntimeException('Loan fixture DB only.');
    $pdo->exec("USE `$database`");
    $s = $pdo->query("SELECT id FROM transactions WHERE device_id=23 AND user_id=3 AND borrow_note='C03 browser fixture' AND return_note='C03 browser return' AND returned_date IS NOT NULL");
    foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $files = $pdo->prepare('SELECT file_name FROM transaction_images WHERE transaction_id=?');
        $files->execute([$id]);
        $names = $files->fetchAll(PDO::FETCH_COLUMN);
        $pdo->prepare('DELETE FROM transactions WHERE id=? AND device_id=23 AND user_id=3')->execute([$id]);
        foreach ($names as $name) {
            $ref = $pdo->prepare('SELECT COUNT(*) FROM transaction_images WHERE file_name=?');
            $ref->execute([$name]);
            if (!(int) $ref->fetchColumn() && preg_match('/\A[a-f0-9]{32}\.(?:png|jpe?g)\z/', $name)) {
                $file = $api . '/web/borrow/' . $name;
                if (is_file($file) && !unlink($file)) throw new RuntimeException('Loan browser file cleanup failed.');
            }
        }
    }
    echo "Owned BB browser loan fixtures removed.\n";
} else throw new RuntimeException('Unknown fixture action.');
