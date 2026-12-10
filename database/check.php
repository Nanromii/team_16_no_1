<?php
/** CLI-only verification of the shared schema/seed; no HTTP endpoint or business implementation. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$dsn = getenv('NO1_TEST_DSN');
if ($dsn === false || !preg_match('/^mysql:host=127\\.0\\.0\\.1;port=[0-9]+;dbname=final_course(?:_test[a-z0-9_]*)?;charset=utf8mb4$/D', $dsn)) {
    fwrite(STDERR, "Set NO1_TEST_DSN to local final_course or final_course_test* using host=127.0.0.1;port=...;dbname=...;charset=utf8mb4.\n");
    exit(1);
}
$db = new PDO($dsn, getenv('NO1_TEST_USER') ?: 'root', getenv('NO1_TEST_PASSWORD') ?: '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$db->exec("SET time_zone = '+07:00'");
$db->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
$tests = 0;
function check(bool $condition, string $name): void
{
    global $tests;
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $name);
    }
    ++$tests;
    echo 'PASS: ', $name, PHP_EOL;
}
/** Savepoint isolates each expected failure; all writes are rolled back at the end. */
function rejected(PDO $db, string $sql, string $name, array $codes): void
{
    $db->exec('SAVEPOINT constraint_case');
    try {
        $db->exec($sql);
    } catch (PDOException $error) {
        $db->exec('ROLLBACK TO SAVEPOINT constraint_case');
        check(in_array((int) ($error->errorInfo[1] ?? 0), $codes, true), $name);
        return;
    }
    $db->exec('ROLLBACK TO SAVEPOINT constraint_case');
    check(false, $name);
}
try {
    $expected = ['admins' => 2, 'users' => 21, 'classrooms' => 21, 'device_types' => 21,
        'devices' => 24, 'device_images' => 24, 'transactions' => 21,
        'transaction_images' => 40, 'announcements' => 12];
    foreach ($expected as $table => $count) {
        check((int) $db->query("SELECT COUNT(*) FROM `$table`")->fetchColumn() === $count, 'seed count: ' . $table);
    }
    check(password_verify('AdminDemo123', (string) $db->query('SELECT password FROM admins WHERE id = 1')->fetchColumn()), 'admin demo bcrypt');
    check(password_verify('UserDemo123', (string) $db->query('SELECT password FROM users WHERE id = 1')->fetchColumn()), 'user demo bcrypt');
    check((int) $db->query('SELECT COUNT(*) FROM devices d JOIN device_types dt ON dt.id = d.device_type_id WHERE LEFT(d.code, 2) <> dt.code')->fetchColumn() === 0, 'device type prefixes');
    check((int) $db->query('SELECT COUNT(*) FROM transactions t JOIN devices d ON d.id=t.device_id JOIN device_types dt ON dt.id=d.device_type_id WHERE TIMESTAMPDIFF(SECOND,t.start_transaction_plan,t.end_transaction_plan) > dt.max_hours*3600')->fetchColumn() === 0, 'seed duration within type limit');
    check((int) $db->query('SELECT COUNT(*) FROM transactions t JOIN users u ON u.id=t.user_id JOIN devices d ON d.id=t.device_id JOIN classrooms c ON c.id=t.classroom_id WHERE t.created<u.created OR t.created<d.created OR t.created<c.created')->fetchColumn() === 0, 'seed history chronology');
    check((int) $db->query('SELECT COUNT(*) FROM devices WHERE available_flag = 1')->fetchColumn() > 20, 'user device pagination at 20');
    check(count($db->query('SELECT id FROM classrooms ORDER BY id DESC LIMIT 20 OFFSET 20')->fetchAll()) === 1, 'room second page');
    $files = [
        'avatar' => $db->query("SELECT avatar FROM classrooms UNION ALL SELECT avatar FROM users WHERE avatar <> ''")->fetchAll(PDO::FETCH_COLUMN),
        'device' => $db->query('SELECT file_name FROM device_images')->fetchAll(PDO::FETCH_COLUMN),
        'borrow' => $db->query('SELECT file_name FROM transaction_images')->fetchAll(PDO::FETCH_COLUMN),
    ];
    foreach ($files as $folder => $names) {
        foreach ($names as $name) {
            $path = __DIR__ . '/fixtures/' . $folder . '/' . $name;
            check(basename($name) === $name && is_file($path) && getimagesize($path)['mime'] === 'image/png', 'fixture: ' . $name);
        }
    }
    $db->beginTransaction();
    rejected($db, "UPDATE users SET email = 'user01@example.invalid' WHERE id = 2", 'duplicate email rejected', [1062]);
    rejected($db, "UPDATE device_types SET code = 'MC' WHERE id = 2", 'duplicate type code rejected', [1062]);
    rejected($db, "UPDATE device_types SET name = 'Máy chiếu' WHERE id = 2", 'duplicate type name rejected', [1062]);
    rejected($db, "UPDATE device_types SET code = 'mc' WHERE id = 1", 'lowercase type code rejected', [4025, 3819]);
    rejected($db, 'UPDATE device_types SET max_hours = 0 WHERE id = 1', 'type hour lower bound', [4025, 3819]);
    rejected($db, 'UPDATE device_types SET max_hours = 169 WHERE id = 1', 'type hour upper bound', [4025, 3819]);
    rejected($db, "UPDATE devices SET code = 'mc0001' WHERE id = 1", 'lowercase device code rejected', [4025, 3819]);
    rejected($db, 'UPDATE devices SET device_type_id = 999999 WHERE id = 1', 'unknown device type rejected', [1452]);
    rejected($db, 'UPDATE users SET status = 3 WHERE id = 1', 'unknown user status rejected', [4025, 3819]);
    rejected($db, "UPDATE classrooms SET building = 'X9' WHERE id = 1", 'unknown building rejected', [4025, 3819]);
    rejected($db, 'UPDATE transaction_images SET type = 3 WHERE id = 1', 'unknown image phase rejected', [4025, 3819]);
    rejected($db, 'DELETE FROM users WHERE id = 1', 'user with history cannot be deleted', [1451]);
    rejected($db, 'DELETE FROM classrooms WHERE id = 1', 'room with history cannot be deleted', [1451]);
    rejected($db, 'DELETE FROM devices WHERE id = 1', 'device with history cannot be deleted', [1451]);
    rejected($db, 'DELETE FROM device_types WHERE id = 1', 'type with devices cannot be deleted', [1451]);
    rejected($db, 'UPDATE transactions SET end_transaction_plan = start_transaction_plan WHERE id = 1', 'invalid planned times rejected', [4025, 3819]);
    $loan = "INSERT INTO transactions (device_id,user_id,classroom_id,start_transaction_plan,end_transaction_plan,borrow_note) VALUES (1,1,1,NOW(),DATE_ADD(NOW(),INTERVAL 1 HOUR),'constraint test')";
    rejected($db, $loan, 'second open loan rejected', [1062]);
    // Returned rows have generated NULL; more than one history row is valid.
    $db->exec("INSERT INTO transactions (device_id,user_id,classroom_id,start_transaction_plan,end_transaction_plan,borrow_note,returned_date) VALUES (1,1,1,NOW(),DATE_ADD(NOW(),INTERVAL 1 HOUR),'rollback test',NOW())");
    $db->exec("INSERT INTO transactions (device_id,user_id,classroom_id,start_transaction_plan,end_transaction_plan,borrow_note,returned_date) VALUES (1,1,1,NOW(),DATE_ADD(NOW(),INTERVAL 1 HOUR),'rollback test',NOW())");
    check(true, 'multiple returned history rows allowed');
    $db->exec('DELETE FROM device_types WHERE id = 21');
    check((int) $db->query('SELECT COUNT(*) FROM device_types WHERE id = 21')->fetchColumn() === 0, 'unused type can be deleted');
    $db->exec('DELETE FROM devices WHERE id = 24');
    check((int) $db->query('SELECT COUNT(*) FROM device_images WHERE device_id = 24')->fetchColumn() === 0, 'unused device images cascade');
    $db->rollBack();
    check((int) $db->query('SELECT COUNT(*) FROM transactions')->fetchColumn() === 21, 'all test writes rolled back');
    echo "Verified {$tests} checks. No application endpoint/auth/loan logic was implemented or accepted.\n";
} catch (Throwable $error) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
