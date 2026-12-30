<?php
declare(strict_types=1);
// CLI-only disposable fixture. No public auth bypass or application test hook.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = realpath($argv[1] ?? '');
$source = realpath(__DIR__ . '/../final-api');
$action = $argv[2] ?? '';
$tag = $argv[3] ?? '';
if (!$root || $root === $source || !in_array($action, ['create','cleanup'], true)
    || !preg_match('/\At5-borrow-[a-f0-9]{16}\z/', $tag)) throw new RuntimeException('Pass disposable API, create|cleanup, exact fixture tag.');
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source . '/app', FilesystemIterator::SKIP_DOTS)) as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') continue;
    $relative = substr($file->getPathname(), strlen($source) + 1);
    if (str_replace('\\', '/', $relative) === 'app/common/db.php') continue;
    if (!is_file("$root/$relative") || hash_file('sha256', "$root/$relative") !== hash_file('sha256', $file->getPathname())) throw new RuntimeException('Sync API source before fixture use.');
}
require_once "$root/app/common/db.php";
require_once "$root/app/common/upload.php";
$db = db();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'final_course_t4_c03' || (int)$db->query('SELECT @@port')->fetchColumn() === 3306) throw new RuntimeException('Only disposable loan DB on non-3306 instance.');
$s = $db->prepare('SELECT id FROM devices WHERE name=? AND description=?'); $s->execute([$tag,$tag]); $ids = $s->fetchAll(PDO::FETCH_COLUMN);
if ($action === 'create') {
    if ($ids) throw new RuntimeException('Fixture already exists.');
    $code = 'MC' . strtoupper(bin2hex(random_bytes(2)));
    $db->prepare('INSERT INTO devices(code,device_type_id,name,description,available_flag) VALUES(?,1,?,?,1)')->execute([$code,$tag,$tag]);
    $id = (int)$db->lastInsertId();
    $s = $db->prepare('INSERT INTO device_images(device_id,file_name,sort_order) VALUES(?,?,?)');
    $s->execute([$id,'seed-device-01.png',1]); $s->execute([$id,'seed-device-02.png',2]);
    echo json_encode(['id'=>$id,'code'=>$code,'tag'=>$tag], JSON_THROW_ON_ERROR) . PHP_EOL;
} else {
    $files = [];
    foreach ($ids as $id) {
        $s = $db->prepare('SELECT ti.file_name FROM transaction_images ti JOIN transactions t ON t.id=ti.transaction_id WHERE t.device_id=?');
        $s->execute([$id]); $files = array_merge($files, $s->fetchAll(PDO::FETCH_COLUMN));
        $db->prepare('DELETE FROM transactions WHERE device_id=?')->execute([$id]);
        $db->prepare('DELETE FROM devices WHERE id=? AND name=? AND description=?')->execute([$id,$tag,$tag]);
    }
    foreach (array_unique($files) as $filename) {
        if (!preg_match('/\A[a-f0-9]{32}\.(?:png|jpe?g)\z/', $filename)) continue;
        $s = $db->prepare('SELECT COUNT(*) FROM transaction_images WHERE file_name=?'); $s->execute([$filename]);
        if ((int)$s->fetchColumn() === 0) upload_remove_image($filename,'borrow');
    }
    echo "Tagged popup fixture records and unreferenced generated files removed.\n";
}
