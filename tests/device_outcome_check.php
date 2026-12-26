<?php
declare(strict_types=1);
// Exercise the real DeviceModel write boundary with a PDO fault double, no DB/HTTP.
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../final-api/app/common/api.php';
require_once __DIR__ . '/../final-api/app/model/devices.php';
final class DeviceOutcomePdo extends PDO
{
    public bool $active = false;
    public function __construct(public string $fault) {}
    public function beginTransaction(): bool { return $this->active = true; }
    public function inTransaction(): bool { return $this->active; }
    public function lastInsertId(?string $name = null): string|false { return '42'; }
    public function prepare(string $query, array $options = []): PDOStatement|false { return new DeviceOutcomeStatement($this, $query); }
    public function commit(): bool
    {
        $this->active = $this->fault === 'commit-active';
        if ($this->fault === 'commit-false') return false;
        throw new RuntimeException('Injected lost commit acknowledgement');
    }
    public function rollBack(): bool
    {
        if ($this->fault === 'rollback-throw') throw new RuntimeException('Injected rollback failure');
        if ($this->fault === 'rollback-false') return false;
        $this->active = false; return true;
    }
}
final class DeviceOutcomeStatement extends PDOStatement
{
    public function __construct(private DeviceOutcomePdo $db, private string $sql) {}
    public function execute(?array $params = null): bool
    {
        if (str_starts_with($this->sql, 'INSERT') && str_starts_with($this->db->fault, 'rollback')) {
            $error = new PDOException('Injected lock timeout'); $error->errorInfo = ['HY000',1205,'Injected']; throw $error;
        }
        return true;
    }
    public function fetchColumn(int $column = 0): mixed { return str_starts_with($this->sql, 'SELECT code FROM device_types') ? 'MC' : false; }
}
final class DeviceOutcomeModel extends DeviceModel
{
    public function find(int $id): ?array { return ['id'=>$id]; }
}
$checks=0;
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
echo "Device transaction outcome: $checks checks PASS (PDO fault injection, not real disconnect).\n";
