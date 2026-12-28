<?php
declare(strict_types=1);
// CLI-only browser fixture. No application endpoint, no seed/development mutations.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = realpath($argv[1] ?? '');
$action = $argv[2] ?? '';
$tag = $argv[3] ?? '';
if (!$root || $root === realpath(__DIR__ . '/../final-api') || !preg_match('/\At5-overview-[a-f0-9]{16}\z/', $tag)) {
    throw new RuntimeException('Pass disposable API copy, create/cleanup, unique t5-overview-<16 hex> tag.');
}
require_once "$root/app/common/db.php";
$db = db();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'final_course_t5_c01' || (int) $db->query('SELECT @@port')->fetchColumn() === 3306) {
    throw new RuntimeException('Only private final_course_t5_c01 on a non-3306 port.');
}
$db->exec("SET time_zone='+07:00'");
if ($action === 'create') {
    $db->beginTransaction();
    try {
        $device = $db->prepare('INSERT INTO devices(code,device_type_id,name,description) VALUES(?,1,?,?)');
        $loan = $db->prepare('INSERT INTO transactions(device_id,user_id,classroom_id,start_transaction_plan,end_transaction_plan,borrow_note) VALUES(?,1,1,NOW()-INTERVAL 8 DAY,?,?)');
        $ids = [];
        for ($i = 0; $i < 7; $i++) {
            $device->execute(['MC' . strtoupper(bin2hex(random_bytes(2))), $tag, $tag]);
            $id = (int) $db->lastInsertId();
            $due = $db->query('SELECT NOW()-INTERVAL ' . (7 - $i) . ' DAY')->fetchColumn();
            $loan->execute([$id, $due, $tag]);
            $ids[] = (int) $db->lastInsertId();
        }
        $db->commit();
        echo json_encode(['transaction_ids' => $ids], JSON_THROW_ON_ERROR) . PHP_EOL;
    } catch (Throwable $e) {
        $db->rollBack(); throw $e;
    }
} elseif ($action === 'cleanup') {
    require_once "$root/app/common/upload.php";
    $files = $db->prepare('SELECT ti.file_name, "borrow" AS preset FROM transaction_images ti JOIN transactions t ON t.id=ti.transaction_id JOIN devices d ON d.id=t.device_id WHERE d.name=? AND d.description=? AND t.borrow_note=?
        UNION ALL SELECT di.file_name, "device" AS preset FROM device_images di JOIN devices d ON d.id=di.device_id WHERE d.name=? AND d.description=?');
    $files->execute([$tag, $tag, $tag, $tag, $tag]);
    $ownedFiles = $files->fetchAll(PDO::FETCH_ASSOC);
    $db->beginTransaction();
    try {
        $q = $db->prepare('DELETE t FROM transactions t JOIN devices d ON d.id=t.device_id WHERE d.name=? AND d.description=? AND t.borrow_note=?');
        $q->execute([$tag, $tag, $tag]);
        $q = $db->prepare('DELETE FROM devices WHERE name=? AND description=?');
        $q->execute([$tag, $tag]);
        $db->commit();
        foreach ($ownedFiles as $file) {
            $table = $file['preset'] === 'borrow' ? 'transaction_images' : 'device_images';
            $references = $db->prepare('SELECT COUNT(*) FROM ' . $table . ' WHERE file_name=?');
            $references->execute([$file['file_name']]);
            if ((int) $references->fetchColumn() === 0 && !str_starts_with($file['file_name'], 'seed-')) {
                upload_remove_image($file['file_name'], $file['preset']);
            }
        }
        echo "Fixture records/files removed.\n";
    } catch (Throwable $e) { $db->rollBack(); throw $e; }
} else throw new RuntimeException('Unknown action.');
