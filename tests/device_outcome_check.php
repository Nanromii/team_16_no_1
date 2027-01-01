<?php
declare(strict_types=1);
// Exercise the real DeviceModel write boundary with a PDO fault double + owned temp upload dir (no DB/HTTP).
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../final-api/app/common/api.php';
require_once __DIR__ . '/../final-api/app/model/devices.php';

$outcomeTmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 't5b01-outcome-' . bin2hex(random_bytes(6));
if (!mkdir($outcomeTmpDir, 0700)) throw new RuntimeException('Cannot create temp outcome dir.');
$saveCall = 0;
$saveFaultOn = null;
$savedNames = [];
$blockFirstOnInsert2 = false;
function upload_destination_path(string $preset): string
{
    global $outcomeTmpDir;
    return $outcomeTmpDir;
}
function upload_save_image(array $file, string $field = 'avatar', string $preset = 'avatar'): string
{
    global $outcomeTmpDir, $saveCall, $saveFaultOn, $savedNames;
    ++$saveCall;
    if ($saveFaultOn === $saveCall) {
        throw new ApiException(500, 'Injected save failure.');
    }
    $name = bin2hex(random_bytes(16)) . '.png';
    $target = $outcomeTmpDir . DIRECTORY_SEPARATOR . $name;
    if (file_put_contents($target, 'fixture-' . $saveCall) === false) {
        throw new RuntimeException('Cannot write temp fixture file.');
    }
    $savedNames[] = $name;
    return $name;
}

final class DeviceOutcomePdo extends PDO
{
    public bool $active = false;
    public int $imageInsertCount = 0;
    public int $imageLockReads = 0;
    public array $imageRows = [];
    private array $beforeImages = [];
    public function __construct(public string $fault, public bool $faultOnSecondImage = false) {}
    public function beginTransaction(): bool { $this->beforeImages = $this->imageRows; return $this->active = true; }
    public function inTransaction(): bool { return $this->active; }
    public function lastInsertId(?string $name = null): string|false { return '42'; }
    public function prepare(string $query, array $options = []): PDOStatement|false { return new DeviceOutcomeStatement($this, $query); }
    public function commit(): bool
    {
        if (in_array($this->fault, ['success', 'cleanup-ref-fault'], true)) { $this->active = false; return true; }
        $this->active = $this->fault === 'commit-active';
        if ($this->fault === 'commit-false') return false;
        throw new RuntimeException('Injected lost commit acknowledgement');
    }
    public function rollBack(): bool
    {
        if ($this->fault === 'rollback-throw') throw new RuntimeException('Injected rollback failure');
        if ($this->fault === 'rollback-false') return false;
        $this->imageRows = $this->beforeImages;
        $this->active = false; return true;
    }
}
final class DeviceOutcomeStatement extends PDOStatement
{
    public function __construct(private DeviceOutcomePdo $db, private string $sql) {}
    private array $params = [];
    public function execute(?array $params = null): bool
    {
        $this->params = $params ?? [];
        if (str_contains($this->sql, 'FROM device_images') && str_contains($this->sql, 'FOR UPDATE')) {
            ++$this->db->imageLockReads;
        }
        if (str_starts_with($this->sql, 'DELETE FROM device_images')) {
            $deleteIds = array_slice(array_values($this->params), 1);
            $this->db->imageRows = array_values(array_filter($this->db->imageRows,
                fn ($row) => !in_array($row['id'], $deleteIds, true)));
        }
        if (str_starts_with($this->sql, 'SELECT id FROM device_images WHERE file_name')
            && $this->db->fault === 'cleanup-ref-fault') {
            throw new RuntimeException('Injected postcommit reference lookup failure');
        }
        if (str_starts_with($this->sql, 'INSERT INTO devices')
            && !$this->db->faultOnSecondImage
            && str_starts_with($this->db->fault, 'rollback')) {
            $error = new PDOException('Injected lock timeout'); $error->errorInfo = ['HY000',1205,'Injected']; throw $error;
        }
        if (str_starts_with($this->sql, 'INSERT INTO device_images')) {
            ++$this->db->imageInsertCount;
            if (($this->db->faultOnSecondImage || $this->db->fault === 'image-insert-2')
                && $this->db->imageInsertCount === 2) {
                global $blockFirstOnInsert2, $outcomeTmpDir, $savedNames;
                if ($this->db->fault === 'rollback-no-active') {
                    // Simulate transaction no longer active before entering catch (non-1213 error).
                    $this->db->active = false;
                }
                if ($blockFirstOnInsert2 && isset($savedNames[0])) {
                    $firstPath = $outcomeTmpDir . DIRECTORY_SEPARATOR . $savedNames[0];
                    if (is_file($firstPath)) {
                        unlink($firstPath);
                        mkdir($firstPath);
                    }
                }
                $error = new PDOException('Injected image insert timeout'); $error->errorInfo = ['HY000',1205,'Injected']; throw $error;
            }
            $this->db->imageRows[] = ['id' => 100 + $this->db->imageInsertCount,
                'file_name' => $this->params['filename'], 'sort_order' => $this->params['sort_order'] ?? 1];
        }
        if (str_starts_with($this->sql, 'UPDATE device_images SET file_name')) {
            foreach ($this->db->imageRows as &$row) {
                if ($row['id'] === $this->params['image_id']) $row['file_name'] = $this->params['filename'];
            }
            unset($row);
        }
        return true;
    }
    public function fetchColumn(int $column = 0): mixed
    {
        if (str_starts_with($this->sql, 'SELECT code FROM device_types')) return 'MC';
        if (str_starts_with($this->sql, 'SELECT device_type_id FROM devices')) return 1;
        if (str_starts_with($this->sql, 'SELECT id FROM device_images WHERE file_name')) {
            foreach ($this->db->imageRows as $row) if ($row['file_name'] === $this->params['filename']) return $row['id'];
        }
        return false;
    }
    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed
    {
        if (str_starts_with($this->sql, 'SELECT id, device_type_id FROM devices')) return ['id' => 42, 'device_type_id' => 1];
        if (str_contains($this->sql, 'FROM device_images')) return $this->db->imageRows[0] ?? false;
        return false;
    }
    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        if (str_contains($this->sql, 'FROM device_images')) return $this->db->imageRows;
        throw new LogicException('Unexpected fetchAll SQL: ' . $this->sql);
    }
}
final class DeviceOutcomeModel extends DeviceModel
{
    public function find(int $id): ?array { return ['id'=>$id]; }
}
$clearTmp = static function () use ($outcomeTmpDir): void {
    foreach (new DirectoryIterator($outcomeTmpDir) as $entry) {
        if ($entry->isDot()) continue;
        if ($entry->isDir()) @rmdir($entry->getPathname());
        else @unlink($entry->getPathname());
    }
};
$listTmp = static function () use ($outcomeTmpDir): array {
    $items = [];
    foreach (new DirectoryIterator($outcomeTmpDir) as $entry) {
        if (!$entry->isDot()) $items[] = $entry->getFilename();
    }
    sort($items);
    return $items;
};
$checks = 0;
try {
    foreach (['commit-closed','commit-active','commit-false','rollback-throw','rollback-false','rollback-ok'] as $fault) {
        $db = new DeviceOutcomePdo($fault);
        try {
            (new ReflectionMethod(DeviceModel::class, 'write'))->invoke(new DeviceOutcomeModel($db),
                ['device_type_id'=>1,'code'=>'MC0001','name'=>'Fixture','description'=>'Fixture','available_flag'=>1], null, null);
            throw new LogicException('Expected fault');
        } catch (ApiException $error) {
            if ($error->status !== ($fault === 'rollback-ok' ? 409 : 500)) throw new RuntimeException('Uncertain device outcome incorrectly classified: '.$fault);
            ++$checks;
        }
    }
    foreach ([0, 11] as $badCount) {
        $db = new DeviceOutcomePdo('rollback-ok');
        $files = array_fill(0, $badCount, []);
        try {
            (new DeviceOutcomeModel($db))->createMany(
                ['device_type_id'=>1,'code'=>'MC0001','name'=>'Fixture','description'=>'Fixture','available_flag'=>1], $files
            );
            throw new LogicException('Expected 422 for count ' . $badCount);
        } catch (ApiException $error) {
            if ($error->status !== 422 || !isset($error->errors['images'])) {
                throw new RuntimeException('createMany count guard failed for ' . $badCount);
            }
            ++$checks;
        }
    }
    // Multi-image known/unknown outcome matrix with real temp files.
    // For rollback-throw/rollback-false/rollback-no-active, inject the DB fault on the 2nd image INSERT
    // so BOTH files are saved first and we genuinely prove neither is unlinked.
    $payload = ['device_type_id'=>1,'code'=>'MC0001','name'=>'Fixture','description'=>'Fixture','available_flag'=>1];
    $twoFiles = [['name'=>'1.png'], ['name'=>'2.png']];
    foreach (['commit-closed','commit-active','commit-false','rollback-throw','rollback-false','rollback-no-active'] as $fault) {
        $clearTmp(); $saveCall = 0; $saveFaultOn = null; $savedNames = [];
        $faultOnSecondImage = str_starts_with($fault, 'rollback');
        $db = new DeviceOutcomePdo($fault, $faultOnSecondImage);
        try {
            (new DeviceOutcomeModel($db))->createMany($payload, $twoFiles);
            throw new LogicException('Expected unknown outcome fault ' . $fault);
        } catch (ApiException $error) {
            if ($saveCall !== 2 || count($savedNames) !== 2) {
                throw new RuntimeException("Precondition failed: expected 2 saved files before unknown outcome ($fault, saveCall=$saveCall)");
            }
            $kept = $listTmp();
            $expected = $savedNames;
            sort($expected);
            if ($error->status !== 500 || $kept !== $expected) {
                throw new RuntimeException("Unknown multi-image outcome must return 500 and keep ALL 2 saved files ($fault, saved=" . count($expected) . ', kept=' . count($kept) . ')');
            }
            ++$checks;
        }
    }
    // Confirmed rollback after 2nd image INSERT fault must remove BOTH saved files.
    $clearTmp(); $saveCall = 0; $saveFaultOn = null; $savedNames = [];
    $db = new DeviceOutcomePdo('image-insert-2', true);
    try {
        (new DeviceOutcomeModel($db))->createMany($payload, $twoFiles);
        throw new LogicException('Expected image-insert-2 fault');
    } catch (ApiException $error) {
        if ($error->status !== 409 || count($savedNames) !== 2 || count($listTmp()) !== 0) {
            throw new RuntimeException('Confirmed rollback on image 2 INSERT must return 409 and remove ALL moved files.');
        }
        ++$checks;
    }
    // Confirmed rollback when saving 2nd image fails must remove 1st saved file.
    $clearTmp(); $saveCall = 0; $saveFaultOn = 2; $savedNames = [];
    $db = new DeviceOutcomePdo('save-fault-2');
    try {
        (new DeviceOutcomeModel($db))->createMany($payload, $twoFiles);
        throw new LogicException('Expected save-fault-2');
    } catch (ApiException $error) {
        if ($error->status !== 500 || count($savedNames) !== 1 || count($listTmp()) !== 0) {
            throw new RuntimeException('Confirmed rollback on image 2 save failure must remove file 1.');
        }
        ++$checks;
    }
    // Partial unlink failure during rollback cleanup must still delete remaining files.
    $clearTmp(); $saveCall = 0; $saveFaultOn = null; $savedNames = []; $blockFirstOnInsert2 = true;
    $db = new DeviceOutcomePdo('image-insert-2', true);
    try {
        (new DeviceOutcomeModel($db))->createMany($payload, $twoFiles);
        throw new LogicException('Expected partial cleanup 500');
    } catch (ApiException $error) {
        $remaining = $listTmp();
        if ($error->status !== 500 || count($savedNames) !== 2 || $remaining !== [$savedNames[0]]) {
            throw new RuntimeException('Partial cleanup failure must return 500 and still delete the 2nd file.');
        }
        ++$checks;
    } finally {
        $blockFirstOnInsert2 = false;
        $clearTmp();
    }
    // Explicit edit outcome matrix: old rows are deleted inside the transaction before two uploads.
    // Unknown outcomes retain BOTH new files and ALL old files for reconciliation;
    // acknowledged rollback restores old DB rows and unlinks only the new files.
    foreach (['commit-closed','commit-active','commit-false','rollback-throw','rollback-false','rollback-no-active','image-insert-2'] as $fault) {
        $clearTmp(); $saveCall = 0; $saveFaultOn = null; $savedNames = [];
        $oldNames = ['old-primary.png', 'old-secondary.png'];
        foreach ($oldNames as $old) file_put_contents($outcomeTmpDir . DIRECTORY_SEPARATOR . $old, 'old-bytes-' . $old);
        $oldRows = [
            ['id'=>7, 'file_name'=>$oldNames[0], 'sort_order'=>2],
            ['id'=>8, 'file_name'=>$oldNames[1], 'sort_order'=>90],
        ];
        $db = new DeviceOutcomePdo($fault, str_starts_with($fault, 'rollback') || $fault === 'image-insert-2');
        $db->imageRows = $oldRows;
        try {
            (new DeviceOutcomeModel($db))->updateMany(42, $payload, $twoFiles, 'images', [8]);
            throw new LogicException('Expected edit outcome fault ' . $fault);
        } catch (ApiException $error) {
            $known = $fault === 'image-insert-2';
            $expected = array_merge($oldNames, $known ? [] : $savedNames); sort($expected);
            if ($error->status !== ($known ? 409 : 500) || count($savedNames) !== 2 || $listTmp() !== $expected) {
                throw new RuntimeException('Edit outcome must preserve old files and clean new files ONLY on confirmed rollback: ' . $fault);
            }
            foreach ($oldNames as $old) {
                if (file_get_contents($outcomeTmpDir . DIRECTORY_SEPARATOR . $old) !== 'old-bytes-' . $old) {
                    throw new RuntimeException('Edit changed old file bytes: ' . $fault);
                }
            }
            if ($known && $db->imageRows !== $oldRows) throw new RuntimeException('Known edit rollback did not restore original image rows');
            if ($db->imageLockReads !== 1) throw new RuntimeException('Edit must re-read image rows under lock');
            ++$checks;
        }
    }
    // No-op edits must still re-read the persisted image collection under lock.
    $clearTmp(); $saveCall = 0; $saveFaultOn = null; $savedNames = [];
    $db = new DeviceOutcomePdo('success');
    $db->imageRows = [['id'=>7, 'file_name'=>'old.png', 'sort_order'=>90]];
    (new DeviceOutcomeModel($db))->updateMany(42, $payload);
    if ($db->imageLockReads !== 1 || $saveCall !== 0 || $db->imageRows[0]['sort_order'] !== 90) {
        throw new RuntimeException('No-op edit must lock image rows without saving or renumbering');
    }
    ++$checks;
    // A no-op on an already-empty device cannot bypass the under-lock final count invariant.
    $db = new DeviceOutcomePdo('success');
    try {
        (new DeviceOutcomeModel($db))->updateMany(42, $payload);
        throw new LogicException('Expected no-op final0 validation error');
    } catch (ApiException $error) {
        if ($error->status !== 422 || !isset($error->errors['images']) || $db->imageLockReads !== 1) {
            throw new RuntimeException('No-op final0 must be checked under lock');
        }
        ++$checks;
    }
    // Create must not accidentally enter the edit/read-existing-images branch after assigning its new ID.
    $clearTmp(); $saveCall = 0; $savedNames = [];
    $db = new DeviceOutcomePdo('success');
    (new DeviceOutcomeModel($db))->createMany($payload, $twoFiles);
    if ($db->imageLockReads !== 0 || array_column($db->imageRows, 'sort_order') !== [1,2]) {
        throw new RuntimeException('Create must skip edit branch and insert in order1,2');
    }
    ++$checks;
    // A postcommit cleanup/refcheck failure cannot turn a committed edit into a failed API result.
    $clearTmp(); $saveCall = 0; $savedNames = [];
    file_put_contents($outcomeTmpDir . DIRECTORY_SEPARATOR . 'old-primary.png', 'old-data');
    $db = new DeviceOutcomePdo('cleanup-ref-fault');
    $db->imageRows = [['id'=>7, 'file_name'=>'old-primary.png', 'sort_order'=>1]];
    $result = (new DeviceOutcomeModel($db))->updateMany(42, $payload, [['name'=>'new.png']], 'images', [7]);
    if (($result['id'] ?? null) !== 42 || $db->active || count($savedNames) !== 1
        || $db->imageRows[0]['file_name'] !== $savedNames[0] || count($listTmp()) !== 2) {
        throw new RuntimeException('Postcommit cleanup failure must keep success, new DB row, and new file');
    }
    ++$checks;
} finally {
    $clearTmp();
    @rmdir($outcomeTmpDir);
}
echo "Device transaction outcome: $checks checks PASS (PDO fault injection + owned temp files, not real disconnect).\n";
