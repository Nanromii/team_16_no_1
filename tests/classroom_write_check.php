<?php
declare(strict_types=1);

// Deterministic transaction/acknowledgement faults; no database or HTTP required.
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../final-api/app/controller/classrooms.php';

final class ClassroomWriteProbePdo extends PDO
{
    public bool $active = false;
    public bool $commitLost = false;
    public bool $rollbackLost = false;
    public bool $commitStillActive = false;
    public bool $executeFails = false;
    public bool $history = false;
    public array $events = [];
    public function __construct() {}
    public function beginTransaction(): bool { $this->events[] = 'begin'; return $this->active = true; }
    public function inTransaction(): bool { return $this->active; }
    public function commit(): bool
    {
        $this->events[] = 'commit';
        $this->active = $this->commitStillActive;
        if ($this->commitLost || $this->commitStillActive) throw new RuntimeException('lost commit acknowledgement');
        return true;
    }
    public function rollBack(): bool
    {
        $this->events[] = 'rollback';
        if ($this->rollbackLost) throw new RuntimeException('lost rollback acknowledgement');
        $this->active = false;
        return true;
    }
    public function lastInsertId(?string $name = null): string|false { return '42'; }
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return new ClassroomWriteProbeStatement($this, $query);
    }
}
final class ClassroomWriteProbeStatement extends PDOStatement
{
    public function __construct(private ClassroomWriteProbePdo $db, private string $sql) {}
    public function bindValue(string|int $param, mixed $value, int $type = PDO::PARAM_STR): bool { return true; }
    public function execute(?array $params = null): bool
    {
        $this->db->events[] = $this->sql;
        if ($this->db->executeFails && preg_match('/^(INSERT|UPDATE)/', $this->sql)) {
            throw new RuntimeException('write failed');
        }
        return true;
    }
    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed
    {
        return ['id' => 42, 'avatar' => str_repeat('a', 32) . '.png'];
    }
    public function fetchColumn(int $column = 0): mixed { return $this->db->history ? 1 : 0; }
}
final class ClassroomWriteProbeModel extends ClassroomModel
{
    public function find(int $id): ?array
    {
        return ['id' => 42, 'name' => 'Room', 'building' => 'T4', 'description' => 'Description', 'avatar' => str_repeat('b', 32) . '.png'];
    }
    public function avatarIsReferenced(string $filename): bool { return false; }
}
$checks = 0;
function check(bool $condition, string $message): void
{
    global $checks;
    if (!$condition) throw new RuntimeException('FAIL: ' . $message);
    ++$checks;
}
$draft = ['name' => 'Room', 'building' => 'T4', 'description' => 'Description', 'avatar' => str_repeat('b', 32) . '.png'];
foreach (['create', 'update'] as $operation) {
    foreach (['commitLost', 'commitStillActive', 'executeFails', 'rollbackLost'] as $fault) {
        $db = new ClassroomWriteProbePdo();
        $db->{$fault} = true;
        if ($fault === 'rollbackLost') $db->executeFails = true;
        $model = new ClassroomWriteProbeModel($db);
        try {
            if ($operation === 'create') $model->create($draft);
            else $model->update(42, $draft);
            throw new LogicException('Fault did not fire');
        } catch (RuntimeException $exception) {
            check(!($exception instanceof LogicException), 'Fault is exercised');
        }
        $expected = $fault === 'executeFails' ? 'rolled_back' : 'unknown';
        check($model->writeOutcome() === $expected, "$operation/$fault outcome=$expected");
        $removed = false;
        $result = classroom_cleanup_failed_write($draft['avatar'], $model,
            static function () use (&$removed): bool { $removed = true; return true; });
        check($removed === ($expected === 'rolled_back'), "$operation/$fault cleanup requires proven rollback");
        check($result['status'] === ($expected === 'rolled_back' ? 'removed' : 'pending'), "$operation/$fault cleanup result");
    }
}
$db = new ClassroomWriteProbePdo();
$model = new ClassroomWriteProbeModel($db);
$result = $model->delete(42);
check($result === ['avatar' => str_repeat('a', 32) . '.png'], 'DELETE returns locked-row avatar only after commit');
check($model->writeOutcome() === 'committed', 'DELETE commit confirmed');
check(str_contains($db->events[1], 'FOR UPDATE') && str_contains($db->events[2], 'transactions')
    && str_starts_with($db->events[3], 'DELETE') && $db->events[4] === 'commit', 'DELETE locks before history/read/delete/commit');
$db = new ClassroomWriteProbePdo();
$db->history = true;
$model = new ClassroomWriteProbeModel($db);
try {
    $model->delete(42);
    throw new LogicException('History conflict did not fire');
} catch (ClassroomHistoryConflict $exception) {
    check(classroom_write_exception($exception)->status === 409, 'History maps to 409');
}
check($model->writeOutcome() === 'rolled_back' && !in_array('commit', $db->events, true), 'History conflict rolls back without commit');
foreach ([1205, 1213, 1451] as $driver) {
    $exception = new PDOException('conflict');
    $exception->errorInfo = ['HY000', $driver, 'conflict'];
    $mapped = classroom_write_exception($exception);
    check($mapped instanceof ApiException && $mapped->status === 409, "DB $driver maps to 409");
}
$uncertainConflict = new PDOException('lost acknowledgement');
$uncertainConflict->errorInfo = ['HY000', 1205, 'conflict'];
check(classroom_write_exception($uncertainConflict, 'unknown')->status === 500,
    'Uncertain transaction cannot be advertised as retry-safe 409');
$reference = new class {
    public function writeOutcome(): string { return 'rolled_back'; }
    public function avatarIsReferenced(string $filename): bool { return true; }
};
$result = classroom_cleanup_failed_write($draft['avatar'], $reference,
    static function (): never { throw new LogicException('Referenced image must not be unlinked'); });
check($result['status'] === 'kept', 'Even confirmed rollback cleanup protects references');
echo "PASS: $checks classroom write fault checks (no DB/HTTP).\n";
