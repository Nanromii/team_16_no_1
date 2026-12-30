<?php
declare(strict_types=1);
// PDO fault injection, no DB/HTTP or production test hook. Owned generated files are cleaned.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../final-api/app/controller/loan_common.php';
final class LoanOutcomePdo extends PDO
{
    public bool $active = false;
    public function __construct(private string $outcome) {}
    public function beginTransaction(): bool { $this->active = true; return true; }
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return new LoanOutcomeStatement();
    }
    public function inTransaction(): bool { return $this->active; }
    public function rollBack(): bool
    {
        if ($this->outcome === 'throw') throw new PDOException('Injected lost rollback acknowledgement');
        if ($this->outcome === 'false') return false;
        $this->active = false; return true;
    }
}
final class LoanOutcomeStatement extends PDOStatement
{
    public function __construct() {}
}
$checks = 0;
$fixturePath = __DIR__ . '/../database/fixtures/borrow/seed-borrow-01.png';
$fixtureFile = ['name' => 'photo.png', 'type' => 'image/png', 'tmp_name' => $fixturePath,
    'error' => UPLOAD_ERR_OK, 'size' => filesize($fixturePath)];
if (LoanInput::borrowImages(['image' => $fixtureFile]) !== $fixtureFile) throw new RuntimeException('Legacy borrow input lost its single-file shape');
++$checks;
$group = [];
foreach ($fixtureFile as $key => $value) $group[$key] = [$value];
if (LoanInput::borrowImages(['images' => $group]) !== [$fixtureFile]) throw new RuntimeException('NC one-file list lost its list shape');
++$checks;
if (LoanInput::images(['image' => $fixtureFile]) !== $fixtureFile || LoanInput::images(['images' => $group]) !== [$fixtureFile]) throw new RuntimeException('Shared return parser lost legacy/list shape');
++$checks;
foreach ([[], ['image'=>$fixtureFile,'images'=>$group], ['images'=>['name'=>[],'type'=>[],'tmp_name'=>[],'error'=>[],'size'=>[]]],
    ['images'=>array_replace($group,['name'=>[1=>'photo.png']])], ['images'=>array_replace($group,['error'=>[['nested']]])],
    ['images'=>array_replace($group,['size'=>[1,2]])], ['images'=>$fixtureFile]] as $invalid) {
    try { LoanInput::images($invalid); throw new LogicException('Expected invalid image group'); }
    catch (ApiException $error) { if ($error->status !== 422) throw $error; ++$checks; }
}
$write = new ReflectionMethod(LoanModel::class, 'write');
// Save-time validation preserves the caller's field, including a one-item NC list.
foreach ([[1, true, 'image'], [1, false, 'images.0'], [2, true, 'image'], [2, false, 'images.0']] as [$phase, $single, $field]) {
    $pdo = new LoanOutcomePdo('ok');
    $file = ['error' => UPLOAD_ERR_PARTIAL];
    try {
        $write->invoke(new LoanModel($pdo, 1), static fn(): array => [23, $phase, $single ? $file : [$file]]);
        throw new RuntimeException('Expected save-time image failure');
    } catch (ApiException $error) {
        if ($error->status !== 422 || array_keys($error->errors) !== [$field]) throw new RuntimeException('Save-time image field changed');
        ++$checks;
        if ($pdo->active) throw new RuntimeException('Save-time validation did not roll back');
        ++$checks;
    }
}
foreach (['throw', 'false', 'ok'] as $outcome) {
    $pdo = new LoanOutcomePdo($outcome);
    $original = new PDOException('Injected lock timeout');
    $original->errorInfo = ['HY000', 1205, 'Injected lock timeout'];
    try {
        $write->invoke(new LoanModel($pdo, 1), static function () use ($original): array { throw $original; });
        throw new RuntimeException('Expected write failure');
    } catch (ApiException $error) {
        $expected = $outcome === 'ok' ? 409 : 500;
        if ($error->status !== $expected) throw new RuntimeException("Expected $expected for $outcome rollback");
        ++$checks;
        if ($outcome !== 'ok' && !str_contains($error->getMessage(), 'Chưa xác định')) throw new RuntimeException('Uncertain outcome must require reconciliation');
        ++$checks;
        if ($pdo->active !== ($outcome !== 'ok')) throw new RuntimeException('Fault fixture transaction state mismatch');
        ++$checks;
    }
}
$abort = new ReflectionMethod(LoanModel::class, 'abortWrite');
$directory = upload_prepare_destination('borrow');
foreach ([['throw', true, false, 1205, false], ['false', true, false, 1205, false],
    ['ok', true, false, 1205, true], ['ok', true, true, 1205, false],
    ['ok', false, true, 1205, false], ['ok', false, false, 1205, false],
    ['ok', false, false, 1213, true]] as [$outcome, $active, $committing, $driver, $remove]) {
    $pdo = new LoanOutcomePdo($outcome); $pdo->active = $active;
    $filenames = []; $paths = [];
    for ($i=0; $i<5; $i++) {
        $filename = bin2hex(random_bytes(16)).'.png'; $path = $directory.DIRECTORY_SEPARATOR.$filename;
        $filenames[]=$filename; $paths[]=$path;
        if (file_put_contents($path, 'owned-outcome-fixture') === false) throw new RuntimeException('Fixture write failed');
    }
    $original = new PDOException('Injected transaction fault'); $original->errorInfo = ['HY000', $driver, 'Injected'];
    try {
        try {
            $abort->invoke(new LoanModel($pdo, 1), $original, $filenames, $committing);
            throw new RuntimeException('Expected abort failure');
        } catch (ApiException $error) {
            if ($error->status !== ($remove ? 409 : 500)) throw new RuntimeException('Unsafe retry classification for uncertain transaction');
            ++$checks;
            foreach ($paths as $path) {
                if (is_file($path) === $remove) throw new RuntimeException('Image cleanup violated transaction certainty boundary');
                ++$checks;
            }
        }
    } finally {
        foreach ($paths as $path) if (is_file($path) && file_get_contents($path) === 'owned-outcome-fixture') unlink($path);
    }
}
// A cleanup failure must not prevent cleanup of later owned names.
$filename = bin2hex(random_bytes(16)).'.png'; $path = $directory.DIRECTORY_SEPARATOR.$filename;
file_put_contents($path, 'owned-outcome-fixture');
$pdo = new LoanOutcomePdo('ok'); $pdo->active = true;
try {
    try {
        $abort->invoke(new LoanModel($pdo, 1), new RuntimeException('Injected phase2 save failure'), ['unsafe-name.png', $filename], false);
        throw new LogicException('Expected original write failure');
    } catch (RuntimeException $error) {
        if ($error->getMessage() !== 'Injected phase2 save failure' || is_file($path)) throw new LogicException('Cleanup failure masked original error or skipped later image');
        ++$checks;
    }
} finally { if (is_file($path)) unlink($path); }
echo "Loan transaction outcome: $checks checks PASS (PDO fault injection and owned-file retention, not real disconnect).\n";
