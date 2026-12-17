<?php
declare(strict_types=1);

class DeviceTypeModel
{
    public function __construct(private PDO $db)
    {
    }

    /** Use the columns' collations, including utf8mb4_unicode_ci for name. */
    public function duplicateFields(string $code, string $name): array
    {
        $statement = $this->db->prepare(
            'SELECT EXISTS(SELECT 1 FROM device_types WHERE code = :code) AS code,
                    EXISTS(SELECT 1 FROM device_types WHERE name = :name) AS name'
        );
        $statement->execute(['code' => $code, 'name' => $name]);
        return array_keys(array_filter($statement->fetch(PDO::FETCH_ASSOC)));
    }

    /** @return array{id: int|null, duplicates: list<string>} */
    public function create(array $data): array
    {
        $statement = $this->db->prepare(
            'INSERT INTO device_types (code, name, max_hours, description)
             VALUES (:code, :name, :max_hours, :description)'
        );
        try {
            $statement->execute($data);
        } catch (PDOException $exception) {
            // Another admin may have inserted after our read. Never parse the submitted
            // value from a driver message or treat other constraint errors as duplicates.
            if (($exception->errorInfo[1] ?? null) !== 1062) {
                throw $exception;
            }
            // MariaDB reports 'index', MySQL may report 'table.index'. The winning
            // row could already be deleted by the time we run a second SELECT.
            $detail = $exception->errorInfo[2] ?? '';
            if (preg_match("/'(?:device_types\\.)?uq_device_types_(code|name)'\\z/", $detail, $match)) {
                return ['id' => null, 'duplicates' => [$match[1]]];
            }
            $duplicates = $this->duplicateFields($data['code'], $data['name']);
            if (!$duplicates) {
                throw $exception;
            }
            return ['id' => null, 'duplicates' => $duplicates];
        }
        return ['id' => (int) $this->db->lastInsertId(), 'duplicates' => []];
    }
}
