<?php
declare(strict_types=1);
// PDO fault injection, no DB/HTTP or production test hook. Owned generated files are cleaned.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../final-api/app/model/loan.php';
final class LoanOutcomePdo extends PDO
{
    public bool $active = false;
    public function __construct(private string $outcome) {}
    public function beginTransaction(): bool { $this->active = true; return true; }
    public function inTransaction(): bool { return $this->active; }
    public function rollBack(): bool
    {
        if ($this->outcome === 'throw') throw new PDOException('Injected lost rollback acknowledgement');
        if ($this->outcome === 'false') return false;
        $this->active = false; return true;
    }
}
$checks = 0;
$write = new ReflectionMethod(LoanModel::class, 'write');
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
echo "Loan transaction outcome: $checks checks PASS (PDO fault injection and owned-file retention, not real disconnect).\n";
