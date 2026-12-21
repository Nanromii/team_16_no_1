<?php
declare(strict_types=1);

enum DeviceTypeDeleteResult
{
    case Deleted;
    case NotFound;
    case InUse;
    case Conflict;
}

class DeviceTypeModel
{
    public function __construct(private PDO $db)
    {
    }

    /** Use the columns' collations, including utf8mb4_unicode_ci for name. */
    public function duplicateFields(string $code, string $name, ?int $excludeId = null): array
    {
        $statement = $this->db->prepare(
            'SELECT EXISTS(SELECT 1 FROM device_types WHERE code = :code AND id <> :code_id) AS code,
                    EXISTS(SELECT 1 FROM device_types WHERE name = :name AND id <> :name_id) AS name'
        );
        $statement->execute(['code' => $code, 'name' => $name,
            'code_id' => $excludeId ?? 0, 'name_id' => $excludeId ?? 0]);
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

    /** T4-C01: parent lock first, then a CURRENT (locking) read of children.
     * Do not replace this with a count from an earlier repeatable-read snapshot.
     * B03 writers must acquire the same parent lock before reading the prefix.
     */
    public function update(int $id, array $data): array
    {
        $this->db->beginTransaction();
        try {
            $type = $this->db->prepare('SELECT code FROM device_types WHERE id = :id FOR UPDATE');
            $type->execute(['id' => $id]);
            $code = $type->fetchColumn();
            if ($code === false) {
                $this->db->rollBack();
                return ['status' => 404];
            }
            $devices = $this->db->prepare('SELECT id FROM devices WHERE device_type_id = :id ORDER BY id FOR UPDATE');
            $devices->execute(['id' => $id]);
            $count = count($devices->fetchAll(PDO::FETCH_COLUMN));
            if ($code !== $data['code'] && $count > 0) {
                $this->db->rollBack();
                return ['status' => 409, 'in_use' => true];
            }
            $duplicates = $this->duplicateFields($data['code'], $data['name'], $id);
            if ($duplicates) {
                $this->db->rollBack();
                return ['status' => 422, 'duplicates' => $duplicates];
            }
            $statement = $this->db->prepare('UPDATE device_types
                SET code = :code, name = :name, max_hours = :max_hours, description = :description WHERE id = :id');
            $statement->execute($data + ['id' => $id]);
            // A no-op is still a successful update; existence was established under lock.
            $this->db->commit();
            return ['status' => 200, 'item' => ['id' => $id, ...$data, 'device_count' => $count]];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($error instanceof PDOException) {
                $number = $error->errorInfo[1] ?? null;
                if (in_array($number, [1205, 1213], true)) {
                    return ['status' => 409];
                }
                if ($number === 1062) {
                    // Map only a known index name, never expose driver text or submitted values.
                    if (preg_match("/'(?:device_types\\.)?uq_device_types_(code|name)'\\z/", $error->errorInfo[2] ?? '', $match)) {
                        return ['status' => 422, 'duplicates' => [$match[1]]];
                    }
                    $duplicates = $this->duplicateFields($data['code'], $data['name'], $id);
                    if ($duplicates) {
                        return ['status' => 422, 'duplicates' => $duplicates];
                    }
                }
            }
            throw $error;
        }
    }

    // C02: one indexed count per returned type, without multiplying the paginated rows.
    private const PUBLIC_SELECT = 'SELECT t.id, t.code, t.name, t.max_hours, t.description,
        (SELECT COUNT(*) FROM devices d WHERE d.device_type_id = t.id) AS device_count
        FROM device_types t';

    public function search(string $keyword, array $pagination): array
    {
        $where = '';
        $params = [];
        if ($keyword !== '') {
            $pattern = '%' . strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            // code is ascii_bin; compare in UTF-8 so a Vietnamese keyword is never narrowed to ASCII.
            $where = " WHERE CONVERT(t.code USING utf8mb4) COLLATE utf8mb4_bin LIKE :code ESCAPE '!'"
                . " OR t.name LIKE :name ESCAPE '!'";
            // Codes are uppercase ASCII; fold only the search pattern, never stored values.
            $params = ['code' => strtoupper($pattern), 'name' => $pattern];
        }

        $count = $this->db->prepare('SELECT COUNT(*) FROM device_types t' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $statement = $this->db->prepare(
            self::PUBLIC_SELECT . $where . ' ORDER BY t.id DESC LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $statement->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $pagination['per_page'], PDO::PARAM_INT);
        $statement->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => array_map([$this, 'normalize'], $statement->fetchAll(PDO::FETCH_ASSOC)),
            'pagination' => [
                'page' => $pagination['page'],
                'per_page' => $pagination['per_page'],
                'total' => $total,
                'total_pages' => max(1, (int) ceil($total / $pagination['per_page'])),
            ],
        ];
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(self::PUBLIC_SELECT . ' WHERE t.id = :id');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $this->normalize($row);
    }

    public function options(): array
    {
        $statement = $this->db->query('SELECT id, code, name, max_hours FROM device_types ORDER BY id DESC');
        return array_map([$this, 'normalize'], $statement->fetchAll(PDO::FETCH_ASSOC));
    }

    private function normalize(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $row['max_hours'] = (int) $row['max_hours'];
        if (isset($row['device_count'])) {
            $row['device_count'] = (int) $row['device_count'];
        }
        return $row;
    }

    public function delete(int $id): DeviceTypeDeleteResult
    {
        $this->db->beginTransaction();
        try {
            $result = $this->deleteLocked($id);
            $this->db->commit();
            return $result;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($error instanceof PDOException) {
                return match ($error->errorInfo[1] ?? null) {
                    1451 => DeviceTypeDeleteResult::InUse, // FK RESTRICT
                    1205, 1213 => DeviceTypeDeleteResult::Conflict, // Lock wait timeout or deadlock
                    default => throw $error,
                };
            }
            throw $error;
        }
    }

    private function deleteLocked(int $id): DeviceTypeDeleteResult
    {
        // Same lock order as device creation/transfer: parent type first, then device.
        $type = $this->db->prepare('SELECT id FROM device_types WHERE id = :id FOR UPDATE');
        $type->execute(['id' => $id]);
        if ($type->fetchColumn() === false) {
            return DeviceTypeDeleteResult::NotFound;
        }
        $device = $this->db->prepare('SELECT id FROM devices WHERE device_type_id = :id LIMIT 1 FOR UPDATE');
        $device->execute(['id' => $id]);
        if ($device->fetchColumn() !== false) {
            return DeviceTypeDeleteResult::InUse;
        }
        $delete = $this->db->prepare('DELETE FROM device_types WHERE id = :id');
        $delete->execute(['id' => $id]);
        return $delete->rowCount() === 1 ? DeviceTypeDeleteResult::Deleted : DeviceTypeDeleteResult::NotFound;
    }
}
