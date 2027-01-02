<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Tap lenh kiem thu nay chi duoc phep chay tu dong lenh.';
    exit(1);
}

date_default_timezone_set('Asia/Ho_Chi_Minh');

/*
 * Record one passed assertion or abort immediately on failure.
 */
function assert_a02_batch(bool $condition, string $label, array &$results): void
{
    if (!$condition) {
        throw new RuntimeException('LOI: ' . $label);
    }

    $results[] = 'DAT: ' . $label;
}

/*
 * Validate required isolation environment variables and return a verified API copy path.
 */
function resolve_isolated_api_root(): string
{
    $dsn = getenv('NO1_TEST_DSN');
    $expectedDb = getenv('NO1_TEST_EXPECT_DATABASE');
    $apiRoot = getenv('NO1_TEST_API_ROOT');

    if (!is_string($dsn) || $dsn === '' || !is_string($expectedDb) || $expectedDb === '' || !is_string($apiRoot) || $apiRoot === '') {
        throw new RuntimeException(
            'Explicit NO1_TEST_DSN, NO1_TEST_EXPECT_DATABASE, and isolated NO1_TEST_API_ROOT are required.'
        );
    }

    $realApiRoot = realpath($apiRoot);
    $repoApiRoot = realpath(dirname(__DIR__) . '/final-api');

    $repoRoot = realpath(dirname(__DIR__));
    if ($realApiRoot === false || $repoApiRoot === false || $repoRoot === false
        || strcasecmp($realApiRoot, $repoRoot) === 0
        || str_starts_with(strtolower($realApiRoot), strtolower($repoRoot . DIRECTORY_SEPARATOR))
        || is_link($apiRoot) || is_link($realApiRoot . '/web/avatar')
        || realpath($realApiRoot . '/web/avatar') === realpath($repoApiRoot . '/web/avatar')) {
        throw new RuntimeException('NO1_TEST_API_ROOT must point to an isolated copy of final-api.');
    }

    if ($expectedDb !== 'final_course_t5_a02_test') {
        throw new RuntimeException('Refusing to run destructive cleanup batch tests against the working final_course database; use a disposable database.');
    }

    // Verify source SHA-256 identity so tests never validate stale files.
    $filesToVerify = [
        '/app/model/inactive_user_cleanup.php',
        '/batch/delete_inactive_users.php',
        '/app/model/registration.php',
        '/app/common/api.php',
    ];
    foreach ($filesToVerify as $relativePath) {
        $repoHash = @hash_file('sha256', $repoApiRoot . $relativePath);
        $copyHash = @hash_file('sha256', $realApiRoot . $relativePath);
        if ($repoHash === false || $copyHash === false || !hash_equals($repoHash, $copyHash)) {
            throw new RuntimeException('Isolated API copy does not match repository source for ' . $relativePath);
        }
    }

    $dbConfigPath = $realApiRoot . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'common' . DIRECTORY_SEPARATOR . 'db.php';
    $dbConfigRaw = @file_get_contents($dbConfigPath);
    if (!is_string($dbConfigRaw) || str_starts_with($dbConfigRaw, "\xEF\xBB\xBF")) {
        throw new RuntimeException('Isolated API copy app/common/db.php must exist and be saved as UTF-8 without BOM.');
    }

    return $realApiRoot;
}

/*
 * Open one isolated PDO connection configured to UTC+7 and verified against NO1_TEST_EXPECT_DATABASE.
 */
function open_cleanup_test_pdo(): PDO
{
    $dsn = (string) getenv('NO1_TEST_DSN');
    $user = getenv('NO1_TEST_USER') ?: 'root';
    $pass = getenv('NO1_TEST_PASS');
    $pass = $pass === false ? '' : $pass;
    $expectedDb = (string) getenv('NO1_TEST_EXPECT_DATABASE');

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    if ((string) $pdo->query('SELECT DATABASE()')->fetchColumn() !== $expectedDb) {
        throw new RuntimeException('Connected database does not match NO1_TEST_EXPECT_DATABASE.');
    }

    $pdo->exec("SET time_zone = '+07:00'");

    return $pdo;
}

/* Fail closed before fixtures or CLI writers: the copy and DSN must identify
 * the same disposable server/database, not merely two databases with similar seed. */
function verify_cleanup_database_identity(string $apiRoot, PDO $pdo): void
{
    require_once $apiRoot . '/app/common/db.php';
    $copyPdo = db();
    $sql = 'SELECT DATABASE() AS db_name, @@hostname AS host_name, @@port AS port_number, @@datadir AS data_directory';
    $expected = $pdo->query($sql)->fetch();
    $actual = $copyPdo->query($sql)->fetch();
    if ($expected !== $actual || $expected['db_name'] !== 'final_course_t5_a02_test'
        || (int) $expected['port_number'] === 3306) {
        throw new RuntimeException('API-copy/DSN server/database identity mismatch or unsafe port; no writes permitted.');
    }
}

/*
 * Snapshot core table counts to prove complete post-test fixture cleanup.
 */
function snapshot_cleanup_counts(PDO $pdo): array
{
    return [
        'admins' => (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn(),
        'users' => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
        'classrooms' => (int) $pdo->query('SELECT COUNT(*) FROM classrooms')->fetchColumn(),
        'devices' => (int) $pdo->query('SELECT COUNT(*) FROM devices')->fetchColumn(),
        'transactions' => (int) $pdo->query('SELECT COUNT(*) FROM transactions')->fetchColumn(),
    ];
}

/*
 * Create a tiny valid PNG file in the isolated avatar directory and return its 32-hex filename.
 */
function create_temp_avatar_file(string $avatarDir, array &$trackedFiles): string
{
    if (!is_dir($avatarDir)) {
        mkdir($avatarDir, 0777, true);
    }

    $filename = bin2hex(random_bytes(16)) . '.png';
    $path = $avatarDir . DIRECTORY_SEPARATOR . $filename;
    $pngBytes = base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2dIAAAAASUVORK5CYII=',
        true
    );
    file_put_contents($path, $pngBytes !== false ? $pngBytes : 'PNG');
    $trackedFiles[] = $path;

    return $filename;
}

/*
 * Insert one fixture user row with explicit status, created timestamp, avatar, and optional token.
 */
function insert_cleanup_fixture_user(
    PDO $pdo,
    string $email,
    int $status,
    string $createdAt,
    string $avatar,
    string $activationToken,
    ?string $tokenExpired,
    array &$trackedUserIds
): int {
    $statement = $pdo->prepare(
        'INSERT INTO users '
        . '(email, password, name, avatar, introduction, status, activation_token, token_expired, created) '
        . 'VALUES (:email, :password, :name, :avatar, :introduction, :status, :token, :token_expired, :created)'
    );
    $statement->execute([
        'email' => $email,
        'password' => password_hash('CleanupPass123', PASSWORD_ARGON2ID),
        'name' => 'Nguoi dung kiem thu batch',
        'avatar' => $avatar,
        'introduction' => 'Fixture T5-A02',
        'status' => $status,
        'token' => $activationToken,
        'token_expired' => $tokenExpired,
        'created' => $createdAt,
    ]);

    $id = (int) $pdo->lastInsertId();
    $trackedUserIds[] = $id;

    return $id;
}

/*
 * Check whether a user row still exists by ID.
 */
function user_row_exists(PDO $pdo, int $userId): bool
{
    $statement = $pdo->prepare('SELECT 1 FROM users WHERE id = :id');
    $statement->execute(['id' => $userId]);

    return $statement->fetchColumn() !== false;
}

/*
 * Execute a CLI command against the isolated batch script and capture exit code, stdout, and stderr.
 */
function run_batch_cli_subprocess(string $scriptPath, array $args = []): array
{
    $command = [PHP_BINARY];
    $loadedIni = php_ini_loaded_file();
    if (is_string($loadedIni) && $loadedIni !== '') {
        $command[] = '-c';
        $command[] = $loadedIni;
    }
    $command[] = $scriptPath;
    foreach ($args as $arg) {
        $command[] = $arg;
    }

    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $process = proc_open($command, $descriptors, $pipes, dirname($scriptPath));
    if (!is_resource($process)) {
        throw new RuntimeException('Unable to launch CLI subprocess for delete_inactive_users.php.');
    }

    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    return [
        'exit_code' => $exitCode,
        'stdout' => is_string($stdout) ? $stdout : '',
        'stderr' => is_string($stderr) ? $stderr : '',
    ];
}

/*
 * Allocate a free local TCP port on 127.0.0.1 for HTTP SAPI rejection tests.
 */
function allocate_cleanup_loopback_port(): int
{
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
    if (!is_resource($socket)) {
        throw new RuntimeException("Unable to allocate loopback port: {$errstr}");
    }
    $name = stream_socket_get_name($socket, false);
    fclose($socket);

    if (!is_string($name) || !str_contains($name, ':')) {
        throw new RuntimeException('Unable to determine allocated loopback port.');
    }

    return (int) substr($name, strrpos($name, ':') + 1);
}

/*
 * Start a temporary PHP built-in HTTP server for the isolated API root with stdout/stderr routed to null.
 */
function start_cleanup_http_server(int $port, string $docRoot)
{
    $nullDevice = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';
    $command = [PHP_BINARY];
    $loadedIni = php_ini_loaded_file();
    if (is_string($loadedIni) && $loadedIni !== '') {
        $command[] = '-c';
        $command[] = $loadedIni;
    }
    $command[] = '-S';
    $command[] = '127.0.0.1:' . $port;
    $command[] = '-t';
    $command[] = $docRoot;

    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['file', $nullDevice, 'w'],
        2 => ['file', $nullDevice, 'w'],
    ];
    $process = proc_open($command, $descriptors, $pipes, $docRoot);
    if (!is_resource($process)) {
        throw new RuntimeException('Unable to start temporary PHP HTTP server.');
    }
    fclose($pipes[0]);

    $deadline = microtime(true) + 5.0;
    while (microtime(true) < $deadline) {
        $conn = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
        if (is_resource($conn)) {
            fclose($conn);

            return $process;
        }
        usleep(50000);
    }

    proc_terminate($process);
    proc_close($process);
    throw new RuntimeException('Timed out waiting for temporary PHP HTTP server.');
}

/*
 * Send one raw HTTP request over loopback and return the integer HTTP status code.
 */
function send_cleanup_http_request(int $port, string $method, string $path): int
{
    $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 3.0);
    if (!is_resource($socket)) {
        throw new RuntimeException("HTTP connection failed: {$errstr}");
    }

    $request = "{$method} {$path} HTTP/1.1\r\n"
        . "Host: 127.0.0.1:{$port}\r\n"
        . "Connection: close\r\n"
        . "Content-Length: 0\r\n\r\n";
    fwrite($socket, $request);
    $statusLine = fgets($socket);
    fclose($socket);

    if (!is_string($statusLine) || preg_match('/^HTTP\/\d+\.\d+\s+(\d{3})\b/', $statusLine, $match) !== 1) {
        throw new RuntimeException('Malformed HTTP status line from temporary server.');
    }

    return (int) $match[1];
}

/* Real independent worker + observed InnoDB lock-wait barrier (not a timed sleep
 * pretending to be a race). Every process/temp file is owned and reaped here. */
function with_cleanup_waiting_worker(PDO $owner, string $mode, array $data, callable $release): array
{
    $prefix = tempnam(sys_get_temp_dir(), 'a02-worker-');
    $command = [PHP_BINARY];
    if (php_ini_loaded_file()) { array_push($command, '-c', php_ini_loaded_file()); }
    array_push($command, __FILE__, '--worker', $mode, $prefix, json_encode($data, JSON_THROW_ON_ERROR));
    $process = proc_open($command, [0 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'],
        1 => ['file', $prefix . '.out', 'w'], 2 => ['file', $prefix . '.err', 'w']], $pipes);
    if (!is_resource($process)) { throw new RuntimeException('Worker launch failed.'); }
    try {
        $deadline = microtime(true) + 10;
        $waiting = false;
        do {
            $id = is_file($prefix . '.ready') ? (int) file_get_contents($prefix . '.ready') : 0;
            if ($id) {
                $s = $owner->prepare('SELECT COUNT(*) FROM information_schema.INNODB_LOCK_WAITS w '
                    . 'JOIN information_schema.INNODB_TRX t ON t.trx_id=w.requesting_trx_id '
                    . 'JOIN information_schema.INNODB_TRX b ON b.trx_id=w.blocking_trx_id '
                    . 'WHERE t.trx_mysql_thread_id=? AND b.trx_mysql_thread_id=CONNECTION_ID()');
                $s->execute([$id]);
                $waiting = (int) $s->fetchColumn() > 0;
            }
            if (!$waiting) {
                if (!proc_get_status($process)['running']) { throw new RuntimeException('Worker exited before lock-wait barrier.'); }
                usleep(20000);
            }
        } while (!$waiting && microtime(true) < $deadline);
        if (!$waiting) { throw new RuntimeException('No observed worker lock wait within deadline.'); }
        $release();
        $deadline = microtime(true) + 10;
        while (proc_get_status($process)['running']) {
            if (microtime(true) > $deadline) { throw new RuntimeException('Worker completion timed out.'); }
            usleep(20000);
        }
        $result = json_decode((string) file_get_contents($prefix . '.out'), true, flags: JSON_THROW_ON_ERROR);
        if (!is_array($result) || !($result['ok'] ?? false)) { throw new RuntimeException('Worker failed; inspect isolated diagnostics.'); }
        return $result;
    } finally {
        if ($owner->inTransaction()) { $owner->rollBack(); }
        if (proc_get_status($process)['running']) { proc_terminate($process); }
        proc_close($process);
        foreach (['', '.ready', '.out', '.err'] as $suffix) { if (is_file($prefix . $suffix)) { unlink($prefix . $suffix); } }
    }
}

function run_cleanup_worker(string $mode, string $prefix, array $data): void
{
    $api = resolve_isolated_api_root();
    require_once $api . '/app/common/api.php';
    require_once $api . '/app/model/registration.php';
    require_once $api . '/app/model/inactive_user_cleanup.php';
    $pdo = open_cleanup_test_pdo();
    verify_cleanup_database_identity($api, $pdo);
    $pdo->exec('SET SESSION innodb_lock_wait_timeout=8');
    file_put_contents($prefix . '.ready', (string) $pdo->query('SELECT CONNECTION_ID()')->fetchColumn());
    if ($mode === 'cleanup') {
        $result = (new InactiveUserCleanupModel($pdo, $api . '/web/avatar'))->run();
    } elseif ($mode === 'activate') {
        try { $result = (new RegistrationModel($pdo))->activateByToken($data['token']); }
        catch (ApiException $e) { $result = ['status' => $e->status]; }
    } elseif ($mode === 'reregister') {
        $result = (new RegistrationModel($pdo))->createAccountWithMailer($data, static fn (): array => ['ok' => true]);
    } else { throw new RuntimeException('Unknown worker mode.'); }
    echo json_encode(['ok' => true, 'result' => $result], JSON_THROW_ON_ERROR);
}

/*
 * Run the complete T5-A02 verification suite.
 */
function run_t5_a02_checks(): void
{
    $apiRoot = resolve_isolated_api_root();
    $avatarDir = $apiRoot . DIRECTORY_SEPARATOR . 'web' . DIRECTORY_SEPARATOR . 'avatar';
    $batchScript = $apiRoot . DIRECTORY_SEPARATOR . 'batch' . DIRECTORY_SEPARATOR . 'delete_inactive_users.php';
    $logFile = $apiRoot . DIRECTORY_SEPARATOR . 'batch' . DIRECTORY_SEPARATOR . 'log' . DIRECTORY_SEPARATOR . 'delete_inactive_users.log';

    require_once $apiRoot . '/app/common/api.php';
    require_once $apiRoot . '/app/model/inactive_user_cleanup.php';
    require_once $apiRoot . '/app/model/registration.php';

    $pdo = open_cleanup_test_pdo();
    $pdo2 = open_cleanup_test_pdo();
    verify_cleanup_database_identity($apiRoot, $pdo);
    $initialCounts = snapshot_cleanup_counts($pdo);
    $suffix = bin2hex(random_bytes(5));
    $results = [];

    $trackedUserIds = [];
    $trackedClassroomIds = [];
    $trackedTransactionIds = [];
    $trackedFiles = [];
    $parkedInactiveUsers = [];
    $httpServer = null;

    try {
        // Park any pre-existing seed status=0 users (e.g. user20, user21) so boundary counts are deterministic,
        // and restore their exact original created timestamps in finally.
        $existingInactive = $pdo->query('SELECT id, created, updated FROM users WHERE status = 0')->fetchAll();
        foreach ($existingInactive as $row) {
            $parkedInactiveUsers[] = [
                'id' => (int) $row['id'],
                'created' => (string) $row['created'],
                'updated' => (string) $row['updated'],
            ];
            $pdo->prepare("UPDATE users SET created = '2099-01-01 00:00:00', updated = updated WHERE id = :id")
                ->execute(['id' => (int) $row['id']]);
        }

        $model = new InactiveUserCleanupModel($pdo, $avatarDir);
        assert_a02_batch(strlen($model->buildLockName()) === 58
            && $model->buildLockName() === 'no1_delete_inactive_users:' . substr(sha1('final_course_t5_a02_test'), 0, 32),
            'GET_LOCK database-scoped deterministic va 58 ky tu, khong vuot MySQL64', $results);

        // 1. Deterministic SQL clock boundary tests: 25h deleted; exact 24h, <24h, status 1, status 2 kept.
        $pdo->exec("SET TIMESTAMP = UNIX_TIMESTAMP('2027-01-01 12:00:00')");
        $expiredAvatar = create_temp_avatar_file($avatarDir, $trackedFiles);
        $exact24hAvatar = create_temp_avatar_file($avatarDir, $trackedFiles);

        $id25h = insert_cleanup_fixture_user($pdo, "a02b.25h.{$suffix}@example.invalid", 0, '2026-12-31 11:00:00', $expiredAvatar, bin2hex(random_bytes(32)), '2027-01-01 11:00:00', $trackedUserIds);
        $idExact24h = insert_cleanup_fixture_user($pdo, "a02b.24h.{$suffix}@example.invalid", 0, '2026-12-31 12:00:00', $exact24hAvatar, bin2hex(random_bytes(32)), '2027-01-01 12:00:00', $trackedUserIds);
        $idUnder24h = insert_cleanup_fixture_user($pdo, "a02b.23h.{$suffix}@example.invalid", 0, '2026-12-31 12:00:01', 'seed-user-01.png', bin2hex(random_bytes(32)), '2027-01-01 12:00:01', $trackedUserIds);
        $idActiveOld = insert_cleanup_fixture_user($pdo, "a02b.act.{$suffix}@example.invalid", 1, '2026-12-30 00:00:00', 'seed-user-01.png', '', null, $trackedUserIds);
        $idLockedOld = insert_cleanup_fixture_user($pdo, "a02b.lck.{$suffix}@example.invalid", 2, '2026-12-30 00:00:00', 'seed-user-01.png', '', null, $trackedUserIds);

        $boundaryResult = $model->run();
        assert_a02_batch($boundaryResult['deleted_count'] === 1 && $boundaryResult['deleted_ids'] === [$id25h], 'Xoa dung 1 user status=0 tao 25h truoc', $results);
        assert_a02_batch(!user_row_exists($pdo, $id25h), 'Ban ghi user 25h da bi xoa khoi DB', $results);
        assert_a02_batch(!is_file($avatarDir . DIRECTORY_SEPARATOR . $expiredAvatar), 'Avatar rieng cua user bi xoa da duoc don sau commit', $results);
        assert_a02_batch(user_row_exists($pdo, $idExact24h) && is_file($avatarDir . DIRECTORY_SEPARATOR . $exact24hAvatar), 'User status=0 dung moc 24h va avatar duoc giu nguyen', $results);
        assert_a02_batch(user_row_exists($pdo, $idUnder24h), 'User status=0 nho hon 24h duoc giu nguyen', $results);
        assert_a02_batch(user_row_exists($pdo, $idActiveOld) && user_row_exists($pdo, $idLockedOld), 'User status=1 va status=2 cu hon 24h duoc giu nguyen', $results);

        $repeatResult = $model->run();
        assert_a02_batch($repeatResult['deleted_count'] === 0 && user_row_exists($pdo, $idExact24h), 'Chay lap lai batch khong xoa nham (deleted_count=0)', $results);

        // Clean up boundary status=0 fixtures before restoring the real wall clock so they do not age into Section 2.
        $pdo->prepare('DELETE FROM users WHERE id IN (:id1, :id2)')->execute(['id1' => $idExact24h, 'id2' => $idUnder24h]);
        $pdo->exec('SET TIMESTAMP = DEFAULT');

        // 2. Shared avatar protection (users + classrooms) and seed-*.png protection.
        $sharedUserAvatar = create_temp_avatar_file($avatarDir, $trackedFiles);
        $sharedRoomAvatar = create_temp_avatar_file($avatarDir, $trackedFiles);
        $seedPath = $avatarDir . DIRECTORY_SEPARATOR . 'seed-user-01.png';
        if (!is_file($seedPath)) {
            file_put_contents($seedPath, 'seed-placeholder');
            $trackedFiles[] = $seedPath;
        }

        $idSharedExpired = insert_cleanup_fixture_user($pdo, "a02b.sh1.{$suffix}@example.invalid", 0, '2026-12-20 08:00:00', $sharedUserAvatar, bin2hex(random_bytes(32)), '2026-12-21 08:00:00', $trackedUserIds);
        $idSharedAlive = insert_cleanup_fixture_user($pdo, "a02b.sh2.{$suffix}@example.invalid", 1, '2026-12-20 08:00:00', $sharedUserAvatar, '', null, $trackedUserIds);
        $idSeedExpired = insert_cleanup_fixture_user($pdo, "a02b.seed.{$suffix}@example.invalid", 0, '2026-12-20 08:00:00', 'seed-user-01.png', bin2hex(random_bytes(32)), '2026-12-21 08:00:00', $trackedUserIds);
        $idRoomSharedExpired = insert_cleanup_fixture_user($pdo, "a02b.rm.{$suffix}@example.invalid", 0, '2026-12-20 08:00:00', $sharedRoomAvatar, bin2hex(random_bytes(32)), '2026-12-21 08:00:00', $trackedUserIds);

        $roomStmt = $pdo->prepare(
            'INSERT INTO classrooms (name, building, description, avatar) VALUES (:name, :building, :description, :avatar)'
        );
        $roomStmt->execute([
            'name' => 'Phong test ' . $suffix,
            'building' => 'A5',
            'description' => 'Fixture shared avatar T5-A02',
            'avatar' => $sharedRoomAvatar,
        ]);
        $trackedClassroomIds[] = (int) $pdo->lastInsertId();

        $avatarGuardResult = $model->run();
        assert_a02_batch($avatarGuardResult['deleted_count'] === 3, 'Xoa dung 3 user qua han trong ca bao ve avatar', $results);
        assert_a02_batch(!user_row_exists($pdo, $idSharedExpired) && !user_row_exists($pdo, $idSeedExpired) && !user_row_exists($pdo, $idRoomSharedExpired), 'Ca 3 user qua han da bi xoa', $results);
        assert_a02_batch(user_row_exists($pdo, $idSharedAlive) && is_file($avatarDir . DIRECTORY_SEPARATOR . $sharedUserAvatar), 'Avatar dung chung giua 2 user duoc giu nguyen', $results);
        assert_a02_batch(is_file($avatarDir . DIRECTORY_SEPARATOR . $sharedRoomAvatar), 'Avatar dung chung voi bang classrooms duoc giu nguyen', $results);
        assert_a02_batch(is_file($seedPath), 'Anh mau seed-user-01.png khong bi xoa', $results);

        // 3. Two-connection activation race: user activated before cleanup DELETE survives untouched.
        $raceToken = bin2hex(random_bytes(32));
        $raceAvatar = create_temp_avatar_file($avatarDir, $trackedFiles);
        $idActivateRace = insert_cleanup_fixture_user(
            $pdo,
            "a02b.actrace.{$suffix}@example.invalid",
            0,
            date('Y-m-d H:i:s', time() - 25 * 3600),
            $raceAvatar,
            $raceToken,
            date('Y-m-d H:i:s', time() + 3600),
            $trackedUserIds
        );
        $pdo->beginTransaction();
        $pdo->prepare('SELECT id FROM users WHERE id = :id FOR UPDATE')->execute(['id' => $idActivateRace]);
        $pdo->prepare('UPDATE users SET status = 1, activation_token = \'\', token_expired = NULL WHERE id = :id')->execute(['id' => $idActivateRace]);
        $raceWorker = with_cleanup_waiting_worker($pdo, 'cleanup', [], static function () use ($pdo): void { $pdo->commit(); });
        $modelConn2 = new InactiveUserCleanupModel($pdo2, $avatarDir);
        $raceResult = $raceWorker['result'];
        assert_a02_batch($raceResult['deleted_count'] === 0 && user_row_exists($pdo, $idActivateRace) && is_file($avatarDir . DIRECTORY_SEPARATOR . $raceAvatar), 'User vua kich hoat truoc cong DELETE duoc giu nguyen cung avatar', $results);

        // 4. Two-connection reregister race: expired account replaced by fresh status=0 registration survives.
        $reregEmail = "a02b.rereg.{$suffix}@example.invalid";
        $oldReregAvatar = create_temp_avatar_file($avatarDir, $trackedFiles);
        $freshReregAvatar = create_temp_avatar_file($avatarDir, $trackedFiles);
        insert_cleanup_fixture_user($pdo, $reregEmail, 0, '2026-12-20 08:00:00', $oldReregAvatar, bin2hex(random_bytes(32)), '2026-12-21 08:00:00', $trackedUserIds);

        $regModel = new RegistrationModel($pdo);
        $reregWorker = null;
        $reregCreated = $regModel->createAccountWithMailer(
            [
                'email' => $reregEmail,
                'password' => 'FreshRegPass123',
                'name' => 'Dang ky lai T5-A02',
                'avatar' => $freshReregAvatar,
                'introduction' => 'Fixture reregister race',
            ],
            static fn (): array => ['ok' => true],
            null,
            static function () use ($pdo, &$reregWorker): bool {
                $reregWorker = with_cleanup_waiting_worker($pdo, 'cleanup', [], static function () use ($pdo): void { $pdo->commit(); });
                return true;
            }
        );
        $trackedUserIds[] = (int) $reregCreated['id'];

        $afterReregResult = $reregWorker['result'];
        assert_a02_batch($afterReregResult['deleted_count'] === 0 && user_row_exists($pdo, (int) $reregCreated['id']), 'Tai khoan vua dang ky lai (created moi) khong bi batch xoa', $results);

        // Reverse ordering: cleanup owns row locks first; real activation/reregister wait.
        $reverseAvatar = create_temp_avatar_file($avatarDir, $trackedFiles);
        $reverseToken = bin2hex(random_bytes(32));
        $reverseId = insert_cleanup_fixture_user($pdo, "a02b.reverse.{$suffix}@example.invalid", 0,
            '2026-12-20 08:00:00', $reverseAvatar, $reverseToken, date('Y-m-d H:i:s', time() + 3600), $trackedUserIds);
        $activationAfterDelete = null;
        $model->run(static function (PDO $db) use ($reverseToken, &$activationAfterDelete): bool {
            $activationAfterDelete = with_cleanup_waiting_worker($db, 'activate', ['token' => $reverseToken],
                static function () use ($db): void { $db->commit(); });
            return true;
        });
        assert_a02_batch($activationAfterDelete['result']['status'] === 400 && !user_row_exists($pdo, $reverseId),
            'Cleanup-first: activation cho khoa that roi tra 400, khong hoi sinh user da xoa', $results);

        $reverseEmail = "a02b.reverse.reg.{$suffix}@example.invalid";
        insert_cleanup_fixture_user($pdo, $reverseEmail, 0, '2026-12-20 08:00:00', '', bin2hex(random_bytes(32)), '2026-12-21 08:00:00', $trackedUserIds);
        $registrationAfterDelete = null;
        $model->run(static function (PDO $db) use ($reverseEmail, &$registrationAfterDelete): bool {
            $registrationAfterDelete = with_cleanup_waiting_worker($db, 'reregister', [
                'email' => $reverseEmail, 'password' => 'FreshRegPass123', 'name' => 'Reverse race',
                'avatar' => '', 'introduction' => '',
            ], static function () use ($db): void { $db->commit(); });
            return true;
        });
        $freshReverseId = (int) $registrationAfterDelete['result']['id'];
        $trackedUserIds[] = $freshReverseId;
        assert_a02_batch(user_row_exists($pdo, $freshReverseId) && $model->run()['deleted_count'] === 0,
            'Cleanup-first: reregister cho khoa that roi tao user moi, batch lap giu nguyen', $results);

        // 5. Overlap advisory lock check: second runner fails cleanly without mutating DB.
        $lockName = $model->buildLockName();
        $pdo->prepare('SELECT GET_LOCK(:name, 0)')->execute(['name' => $lockName]);
        $overlapBlocked = false;
        try {
            $modelConn2->run();
        } catch (InactiveUserCleanupException $exception) {
            $overlapBlocked = $exception->reasonCode === 'overlap_lock_busy' && $exception->outcome === 'not_started';
        } finally {
            $pdo->prepare('SELECT RELEASE_LOCK(:name)')->execute(['name' => $lockName]);
        }
        assert_a02_batch($overlapBlocked, 'Batch chay chong lan bi chan boi GET_LOCK (overlap_lock_busy, not_started)', $results);

        // 6. FK constraint failure (1451): rolls back entire transaction, never disables FK, preserves all avatars.
        $deviceId = (int) $pdo->query('SELECT id FROM devices ORDER BY id ASC LIMIT 1')->fetchColumn();
        $roomId = (int) $pdo->query('SELECT id FROM classrooms ORDER BY id ASC LIMIT 1')->fetchColumn();
        $fkAvatar = create_temp_avatar_file($avatarDir, $trackedFiles);
        $siblingAvatar = create_temp_avatar_file($avatarDir, $trackedFiles);

        // Insert deletable sibling first so FK failure must undo an earlier DELETE,
        // not merely fail before the batch has changed any row.
        $idSiblingExpired = insert_cleanup_fixture_user($pdo, "a02b.sib.{$suffix}@example.invalid", 0, '2026-12-20 08:00:00', $siblingAvatar, bin2hex(random_bytes(32)), '2026-12-21 08:00:00', $trackedUserIds);
        $idFkUser = insert_cleanup_fixture_user($pdo, "a02b.fk.{$suffix}@example.invalid", 0, '2026-12-20 08:00:00', $fkAvatar, bin2hex(random_bytes(32)), '2026-12-21 08:00:00', $trackedUserIds);

        $txStmt = $pdo->prepare(
            'INSERT INTO transactions (device_id, user_id, classroom_id, start_transaction_plan, end_transaction_plan, borrow_note, returned_date) '
            . 'VALUES (:device_id, :user_id, :classroom_id, :start_plan, :end_plan, :borrow_note, :returned_date)'
        );
        $txStmt->execute([
            'device_id' => $deviceId,
            'user_id' => $idFkUser,
            'classroom_id' => $roomId,
            'start_plan' => '2026-12-20 09:00:00',
            'end_plan' => '2026-12-20 11:00:00',
            'borrow_note' => 'Fixture FK constraint T5-A02',
            'returned_date' => '2026-12-20 10:30:00',
        ]);
        $trackedTransactionIds[] = (int) $pdo->lastInsertId();

        $fkCaught = false;
        try {
            $model->run();
        } catch (InactiveUserCleanupException $exception) {
            $fkCaught = $exception->reasonCode === 'fk_constraint_violation' && $exception->outcome === 'rolled_back';
        }
        assert_a02_batch($fkCaught, 'Vi pham FK 1451 rollback toan bo transaction (outcome=rolled_back)', $results);
        assert_a02_batch(user_row_exists($pdo, $idFkUser) && user_row_exists($pdo, $idSiblingExpired), 'Rollback FK giu nguyen ca user co FK lan user khac trong cung batch', $results);
        assert_a02_batch(is_file($avatarDir . DIRECTORY_SEPARATOR . $fkAvatar) && is_file($avatarDir . DIRECTORY_SEPARATOR . $siblingAvatar), 'Rollback FK khong xoa bat ky tep avatar nao', $results);

        foreach ($trackedTransactionIds as $txId) {
            $pdo->prepare('DELETE FROM transactions WHERE id = :id')->execute(['id' => $txId]);
        }
        $trackedTransactionIds = [];
        $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $idFkUser]);

        // 7. Fault injection: unknown COMMIT outcome (commits on DB then throws) preserves avatar and reports outcome=unknown.
        $unknownOutcome = null;
        try {
            $model->run(
                static function (PDO $db): bool {
                    $db->commit();
                    throw new RuntimeException('Simulated lost COMMIT acknowledgement.');
                }
            );
        } catch (InactiveUserCleanupException $exception) {
            $unknownOutcome = $exception->outcome;
        }
        assert_a02_batch($unknownOutcome === 'unknown' && !user_row_exists($pdo, $idSiblingExpired) && is_file($avatarDir . DIRECTORY_SEPARATOR . $siblingAvatar), 'Loi mat ACK sau COMMIT bao outcome=unknown (khong rollback gia) va giu avatar de doi soat', $results);

        // 8. Fault injection: post-commit unlink failure keeps DB committed and still cleans other avatars.
        $unlinkFailAvatar = create_temp_avatar_file($avatarDir, $trackedFiles);
        $unlinkOkAvatar = create_temp_avatar_file($avatarDir, $trackedFiles);
        $idUnlink1 = insert_cleanup_fixture_user($pdo, "a02b.ul1.{$suffix}@example.invalid", 0, '2026-12-20 08:00:00', $unlinkFailAvatar, bin2hex(random_bytes(32)), '2026-12-21 08:00:00', $trackedUserIds);
        $idUnlink2 = insert_cleanup_fixture_user($pdo, "a02b.ul2.{$suffix}@example.invalid", 0, '2026-12-20 08:00:00', $unlinkOkAvatar, bin2hex(random_bytes(32)), '2026-12-21 08:00:00', $trackedUserIds);

        $unlinkFaultResult = $model->run(
            null,
            static function (string $targetPath, string $filename) use ($unlinkFailAvatar): bool {
                if ($filename === $unlinkFailAvatar) {
                    return false;
                }

                return @unlink($targetPath);
            }
        );
        assert_a02_batch($unlinkFaultResult['outcome'] === 'committed' && $unlinkFaultResult['deleted_count'] === 2, 'Loi unlink sau commit giu trang thai committed va xoa du 2 ban ghi', $results);
        assert_a02_batch($unlinkFaultResult['failed_avatar_cleanups'] === [$unlinkFailAvatar] && $unlinkFaultResult['removed_avatars'] === [$unlinkOkAvatar], 'Loi unlink ghi nhan tep loi nhung van tiep tuc don tep hop le khac', $results);
        assert_a02_batch(!user_row_exists($pdo, $idUnlink1) && !user_row_exists($pdo, $idUnlink2), 'Ca 2 user trong ca loi unlink da duoc commit xoa', $results);

        // Confirmed rollback is distinct from lost ACK; no file may be removed.
        $rollbackAvatar = create_temp_avatar_file($avatarDir, $trackedFiles);
        $rollbackId = insert_cleanup_fixture_user($pdo, "a02b.rollback.{$suffix}@example.invalid", 0,
            '2026-12-20 08:00:00', $rollbackAvatar, '', null, $trackedUserIds);
        $rollbackOutcome = '';
        try { $model->run(static fn (PDO $db): bool => false); }
        catch (InactiveUserCleanupException $e) { $rollbackOutcome = $e->outcome; }
        assert_a02_batch($rollbackOutcome === 'rolled_back' && user_row_exists($pdo, $rollbackId)
            && is_file($avatarDir . '/' . $rollbackAvatar), 'COMMIT false: rollback confirmed giu DB va avatar', $results);

        // Inject a post-COMMIT reference-read failure, not a COMMIT failure.
        $refModel = new class($pdo, $avatarDir) extends InactiveUserCleanupModel {
            public function avatarIsReferenced(string $filename): bool { throw new PDOException('Injected refcheck failure'); }
        };
        $postCommitError = null;
        try { $refModel->run(); }
        catch (InactiveUserCleanupException $e) { $postCommitError = $e; }
        assert_a02_batch($postCommitError?->outcome === 'committed' && $postCommitError->deletedCount === 1
            && $postCommitError->reasonCode === 'post_commit_cleanup_failed' && !user_row_exists($pdo, $rollbackId)
            && is_file($avatarDir . '/' . $rollbackAvatar), 'Refcheck sau COMMIT loi: committed/count dung, giu avatar', $results);

        // 9. Real CLI subprocess checks (--help, invalid args 64, deleted 1 users, deleted 0 users, secret-free log).
        if (is_file($logFile)) {
            @unlink($logFile);
        }

        $helpRun = run_batch_cli_subprocess($batchScript, ['--help']);
        assert_a02_batch(
            $helpRun['exit_code'] === 0 && str_contains($helpRun['stdout'], 'Usage:'),
            sprintf('CLI --help tra exit 0 va hien huong dan (exit=%d, stderr=%s)', $helpRun['exit_code'], trim($helpRun['stderr'])),
            $results
        );

        $invalidArgRun = run_batch_cli_subprocess($batchScript, ['--unknown-flag']);
        assert_a02_batch(
            $invalidArgRun['exit_code'] === 64,
            sprintf('CLI tham so khong hop le tra exit 64 (exit=%d, stderr=%s)', $invalidArgRun['exit_code'], trim($invalidArgRun['stderr'])),
            $results
        );

        $cliAvatar = create_temp_avatar_file($avatarDir, $trackedFiles);
        $cliEmail = "a02b.cli.{$suffix}@example.invalid";
        $cliToken = bin2hex(random_bytes(32));
        $idCliUser = insert_cleanup_fixture_user($pdo, $cliEmail, 0, '2026-12-20 08:00:00', $cliAvatar, $cliToken, '2026-12-21 08:00:00', $trackedUserIds);

        $cliRun1 = run_batch_cli_subprocess($batchScript);
        assert_a02_batch(
            $cliRun1['exit_code'] === 0 && str_contains($cliRun1['stdout'], 'deleted 1 users'),
            sprintf('CLI chay that xoa 1 user qua han va tra exit 0 (exit=%d, stdout=%s, stderr=%s)', $cliRun1['exit_code'], trim($cliRun1['stdout']), trim($cliRun1['stderr'])),
            $results
        );
        assert_a02_batch(!user_row_exists($pdo, $idCliUser) && !is_file($avatarDir . DIRECTORY_SEPARATOR . $cliAvatar), 'CLI da xoa ban ghi va tep avatar cua user qua han', $results);

        $cliRun2 = run_batch_cli_subprocess($batchScript);
        assert_a02_batch(
            $cliRun2['exit_code'] === 0 && str_contains($cliRun2['stdout'], 'deleted 0 users'),
            sprintf('CLI chay lap lai khong xoa them (deleted 0 users, exit 0; actual exit=%d, stderr=%s)', $cliRun2['exit_code'], trim($cliRun2['stderr'])),
            $results
        );

        $logContent = is_file($logFile) ? (string) file_get_contents($logFile) : '';
        assert_a02_batch(
            preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}  deleted 1 users\r?$/m', $logContent) === 1
            && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}  deleted 0 users\r?$/m', $logContent) === 1,
            'Tep log ghi dung dinh dang Y-m-d H:i:s  deleted N users',
            $results
        );
        assert_a02_batch(
            !str_contains($logContent, $cliEmail) && !str_contains($logContent, $cliToken) && !str_contains($logContent, 'CleanupPass123'),
            'Tep log khong chua email, token hay mat khau',
            $results
        );

        // Log destination invalid at startup: fail before DB mutation.
        unlink($logFile);
        mkdir($logFile);
        $blockedLogId = insert_cleanup_fixture_user($pdo, "a02b.log.{$suffix}@example.invalid", 0,
            '2026-12-20 08:00:00', '', '', null, $trackedUserIds);
        try {
            $blockedLogRun = run_batch_cli_subprocess($batchScript);
            assert_a02_batch($blockedLogRun['exit_code'] === 1 && user_row_exists($pdo, $blockedLogId),
                'Log unwritable truoc run: exit1 va khong xoa user', $results);
        } finally { rmdir($logFile); }

        // Simulate disk failure immediately after acknowledged COMMIT in the isolated
        // CLI connection; restore its private db.php byte-for-byte even on failure.
        $configPath = $apiRoot . '/app/common/db.php';
        $originalConfig = file_get_contents($configPath);
        $faultConfig = '<?php function db(): PDO { return new class(getenv("NO1_TEST_DSN"), getenv("NO1_TEST_USER") ?: "root", getenv("NO1_TEST_PASS") ?: "", [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]) extends PDO {'
            . 'public function commit(): bool { $ok=parent::commit(); $p=dirname(__DIR__,2)."/batch/log/delete_inactive_users.log"; unlink($p); mkdir($p); return $ok; } }; }';
        try {
            file_put_contents($configPath, $faultConfig);
            $diskFaultRun = run_batch_cli_subprocess($batchScript);
            assert_a02_batch($diskFaultRun['exit_code'] === 1 && !user_row_exists($pdo, $blockedLogId)
                && str_contains($diskFaultRun['stderr'], 'ERROR reason=log_write_failed outcome=committed deleted_count=1'),
                'CLI log fail sau COMMIT: exit1 committed/count1, khong bao aborted/rollback', $results);
        } finally {
            file_put_contents($configPath, $originalConfig);
            if (is_dir($logFile)) { rmdir($logFile); }
        }

        // CLI error path (exit 1 + ERROR line) via overlap lock held on $pdo.
        $pdo->prepare('SELECT GET_LOCK(:name, 0)')->execute(['name' => $lockName]);
        try {
            $cliErrRun = run_batch_cli_subprocess($batchScript);
        } finally {
            $pdo->prepare('SELECT RELEASE_LOCK(:name)')->execute(['name' => $lockName]);
        }
        $logContentAfterErr = is_file($logFile) ? (string) file_get_contents($logFile) : '';
        assert_a02_batch($cliErrRun['exit_code'] === 1 && str_contains($logContentAfterErr, '  ERROR reason=overlap_lock_busy'), 'CLI khi gap loi ghi log ERROR va tra exit 1', $results);

        // 10. Real HTTP loopback rejection: GET & POST return 404 without mutating DB, avatar, or log.
        $httpAvatar = create_temp_avatar_file($avatarDir, $trackedFiles);
        $idHttpUser = insert_cleanup_fixture_user($pdo, "a02b.http.{$suffix}@example.invalid", 0, '2026-12-20 08:00:00', $httpAvatar, bin2hex(random_bytes(32)), '2026-12-21 08:00:00', $trackedUserIds);
        $logSizeBeforeHttp = is_file($logFile) ? (int) filesize($logFile) : 0;

        $port = allocate_cleanup_loopback_port();
        $httpServer = start_cleanup_http_server($port, $apiRoot);
        $getStatus = send_cleanup_http_request($port, 'GET', '/batch/delete_inactive_users.php');
        $postStatus = send_cleanup_http_request($port, 'POST', '/batch/delete_inactive_users.php');

        assert_a02_batch($getStatus === 404 && $postStatus === 404, 'HTTP GET/POST goi truc tiep batch deu bi chan 404', $results);
        assert_a02_batch(user_row_exists($pdo, $idHttpUser) && is_file($avatarDir . DIRECTORY_SEPARATOR . $httpAvatar), 'Goi qua HTTP khong xoa ban ghi DB hay tep avatar', $results);
        clearstatcache(true, $logFile);
        assert_a02_batch((is_file($logFile) ? (int) filesize($logFile) : 0) === $logSizeBeforeHttp, 'Goi qua HTTP khong ghi them dong nao vao tep log', $results);
    } finally {
        if (is_resource($httpServer)) {
            proc_terminate($httpServer);
            proc_close($httpServer);
        }

        foreach ([$pdo, $pdo2] as $connection) {
            if ($connection->inTransaction()) { $connection->rollBack(); }
        }
        $pdo->exec('SET TIMESTAMP = DEFAULT');
        foreach ($trackedTransactionIds as $txId) {
            $pdo->prepare('DELETE FROM transactions WHERE id = :id')->execute(['id' => $txId]);
        }
        foreach ($trackedClassroomIds as $roomId) {
            $pdo->prepare('DELETE FROM classrooms WHERE id = :id')->execute(['id' => $roomId]);
        }
        foreach ($trackedUserIds as $userId) {
            $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $userId]);
        }
        foreach ($parkedInactiveUsers as $parked) {
            $pdo->prepare('UPDATE users SET created = :created, updated = :updated WHERE id = :id')->execute([
                'created' => $parked['created'],
                'updated' => $parked['updated'],
                'id' => $parked['id'],
            ]);
        }
        foreach ($trackedFiles as $filePath) {
            if (is_file($filePath)) {
                @unlink($filePath);
            }
        }
    }

    $finalCounts = snapshot_cleanup_counts($pdo);
    assert_a02_batch($finalCounts === $initialCounts, 'Toan bo du lieu kiem thu duoc don sach ve trang thai ban dau', $results);

    foreach ($results as $line) {
        echo $line . PHP_EOL;
    }
    echo 'Hoan tat xac minh ' . count($results) . ' kiem tra tu dong cho T5-A02 (Batch xoa user chua kich hoat).' . PHP_EOL;
}

if (($argv[1] ?? '') === '--worker') {
    run_cleanup_worker($argv[2], $argv[3], json_decode($argv[4], true, flags: JSON_THROW_ON_ERROR));
} else {
    run_t5_a02_checks();
}
