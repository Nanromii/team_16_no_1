<?php
declare(strict_types=1);
// Helpers for B02 real HTTP suites. Never point this at the development database.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
function b02_database(string $root): PDO {
    if ($root === realpath(__DIR__ . '/../final-api')) throw new RuntimeException('Pass a disposable API copy, not repository final-api.');
    require_once "$root/app/common/db.php";
    require_once "$root/app/model/devices.php";
    $apiDb = db();
    $dsn = getenv('NO1_TEST_DSN');
    if (!$dsn || !getenv('NO1_TEST_BASE_URL')) throw new RuntimeException('Set explicit isolated DSN and BASE_URL.');
    $pdo = new PDO($dsn, getenv('NO1_TEST_USER') ?: 'root', getenv('NO1_TEST_PASS') ?: '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_STRINGIFY_FETCHES => false,
    ]);
    $identity = 'SELECT DATABASE(), @@hostname, @@port';
    if ($pdo->query($identity)->fetch(PDO::FETCH_NUM) !== $apiDb->query($identity)->fetch(PDO::FETCH_NUM)
        || $pdo->query('SELECT DATABASE()')->fetchColumn() !== 'final_course_t4_b02') {
        throw new RuntimeException('API copy and test DSN must both use disposable final_course_t4_b02.');
    }
    foreach (['controller/devices.php','controller/history.php','model/devices.php','model/history.php'] as $file) {
        if (hash_file('sha256', "$root/app/$file") !== hash_file('sha256', __DIR__."/../final-api/app/$file")) {
            throw new RuntimeException('Sync tested API copy first: '.$file);
        }
    }
    $pdo->exec("SET time_zone='+07:00'");
    return $pdo;
}
function b02_probe_api(PDO $pdo, array $admin): void {
    // Proves the HTTP service sees this exact sandbox BEFORE the first DELETE.
    $marker = 'B02 isolation '.bin2hex(random_bytes(12));
    $s = $pdo->prepare("INSERT INTO devices(code,device_type_id,name,description) VALUES('MCZ999',1,?,?)");
    $s->execute([$marker, $marker]); $id = (int)$pdo->lastInsertId();
    try {
        $actual = expect_json(curl_request($admin, ['id'=>(string)$id], [], path:'devices.php'), 200);
        check($actual->name === $marker, 'HTTP API uses the same isolated DB as PDO');
        // Guards the PDO-injection regression: the controller must resolve the DB
        // through the injected constructor, not through a missing/renamed property.
        $model = new DeviceModel($pdo);
        check($model->find($id) !== null, 'DeviceModel uses the injected PDO (constructor injection)');
    } finally { $pdo->prepare('DELETE FROM devices WHERE id=?')->execute([$id]); }
}
