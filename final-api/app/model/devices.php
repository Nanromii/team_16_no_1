<?php
declare(strict_types=1);

/**
 * Admin projection of devices: list/detail/delete.
 * loan_status is derived from the open (unreturned) transaction, never a stored column.
 * Image is fetched via LIMIT-1 subqueries so a device row is never multiplied.
 */
class DeviceModel
{
    public function __construct(private PDO $db)
    {
    }

    public function duplicateCode(string $code, ?int $excludeId = null): array
    {
        $stmt = $this->db->prepare('SELECT 1 FROM devices WHERE code = :code' . ($excludeId ? ' AND id <> :id' : '') . ' LIMIT 1');
        $params = ['code'=>$code];
        if ($excludeId) $params['id'] = $excludeId;
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false ? ['code'] : [];
    }

    public function create(array $data, string $filename): array
    {
        $this->db->beginTransaction();
        try {
            $typeId = (int)$data['device_type_id'];
            $type = $this->db->prepare('SELECT code FROM device_types WHERE id = :id FOR UPDATE');
            $type->execute(['id'=>$typeId]);
            if ($type->fetchColumn() === false) {
                $this->db->rollBack();
                return ['duplicates'=>['device_type_id'], 'item'=>null];
            }
            $stmt = $this->db->prepare('INSERT INTO devices (code, device_type_id, name, description, available_flag) VALUES (:code,:device_type_id,:name,:description,:available_flag)');
            $stmt->execute($data);
            $id = (int)$this->db->lastInsertId();
            $img = $this->db->prepare('INSERT INTO device_images (device_id, file_name, sort_order) VALUES (:device_id,:file_name,1)');
            $img->execute(['device_id'=>$id,'file_name'=>$filename]);
            $this->db->commit();
            return ['duplicates'=>[], 'item'=>$this->find($id)];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            if ($e instanceof PDOException && ($e->errorInfo[1] ?? null) === 1062) {
                return ['duplicates'=>['code'], 'item'=>null];
            }
            throw $e;
        }
    }

    public function update(int $id, array $data, ?string $newImage): array
    {
        $this->db->beginTransaction();
        try {
            $device = $this->db->prepare('SELECT id, available_flag FROM devices WHERE id = :id FOR UPDATE');
            $device->execute(['id'=>$id]);
            $row = $device->fetch(PDO::FETCH_ASSOC);
            if ($row === false) { $this->db->rollBack(); return ['status'=>404]; }
            // loan check
            $loan = $this->db->prepare('SELECT id FROM transactions WHERE device_id = :id AND returned_date IS NULL FOR UPDATE');
            $loan->execute(['id'=>$id]);
            if ($loan->fetchColumn() !== false) { $this->db->rollBack(); return ['status'=>409]; }
            // type lock if changed
            if (isset($data['device_type_id'])) {
                $type = $this->db->prepare('SELECT code FROM device_types WHERE id = :id FOR UPDATE');
                $type->execute(['id'=>$data['device_type_id']]);
                if ($type->fetchColumn() === false) { $this->db->rollBack(); return ['status'=>422,'duplicates'=>['device_type_id']]; }
            }
            $dup = $this->duplicateCode($data['code'] ?? '', $id);
            if ($dup) { $this->db->rollBack(); return ['status'=>422,'duplicates'=>$dup]; }
            $fields = [];
            $params = ['id'=>$id];
            foreach (['code','device_type_id','name','description','available_flag'] as $f) {
                if (array_key_exists($f,$data)) { $fields[] = "$f = :$f"; $params[$f]=$data[$f]; }
            }
            if ($fields) {
                $this->db->prepare('UPDATE devices SET '.implode(',',$fields).' WHERE id = :id')->execute($params);
            }
            $oldImage = null;
            if ($newImage !== null) {
                $imgStmt = $this->db->prepare('SELECT file_name FROM device_images WHERE device_id = :id');
                $imgStmt->execute(['id'=>$id]);
                $oldImage = $imgStmt->fetchColumn() ?: null;
                $this->db->prepare('DELETE FROM device_images WHERE device_id = :id')->execute(['id'=>$id]);
                $this->db->prepare('INSERT INTO device_images (device_id, file_name, sort_order) VALUES (:device_id,:file_name,1)')->execute(['device_id'=>$id,'file_name'=>$newImage]);
            }
            $this->db->commit();
            if ($oldImage && $oldImage !== $newImage) {
                try { $this->removeUnreferencedImage($oldImage); } catch (Throwable $e) {}
            }
            return ['status'=>200, 'duplicates'=>[], 'item'=>$this->find($id)];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            if ($newImage) @unlink(upload_destination_path('device') . DIRECTORY_SEPARATOR . $newImage);
            throw $e;
        }
    }

    private const BASE = 'FROM devices d
        JOIN device_types dt ON dt.id = d.device_type_id
        LEFT JOIN transactions loan ON loan.device_id = d.id AND loan.returned_date IS NULL';

    private const SELECT = "SELECT d.id, d.code, d.device_type_id, d.name, d.description,
        d.available_flag, d.created,
        dt.id AS type_id, dt.code AS type_code, dt.name AS type_name, dt.max_hours,
        (SELECT id FROM device_images di WHERE di.device_id = d.id
            ORDER BY di.sort_order ASC, di.id ASC LIMIT 1) AS image_id,
        (SELECT file_name FROM device_images di WHERE di.device_id = d.id
            ORDER BY di.sort_order ASC, di.id ASC LIMIT 1) AS image_file_name,
        (SELECT sort_order FROM device_images di WHERE di.device_id = d.id
            ORDER BY di.sort_order ASC, di.id ASC LIMIT 1) AS image_sort_order,
        CASE WHEN loan.id IS NOT NULL THEN 'borrowed' ELSE 'free' END AS loan_status ";



    public function search(string $keyword, ?int $deviceTypeId, array $availableFlags, array $loanStatuses, array $pagination): array
    {
        [$where, $params] = $this->conditions($keyword, $deviceTypeId, $availableFlags, $loanStatuses);

        $count = $this->db->prepare('SELECT COUNT(*) ' . self::BASE . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $statement = $this->db->prepare(self::SELECT . ' ' . self::BASE . $where
            . ' ORDER BY d.id DESC LIMIT :limit OFFSET :offset');
        foreach ($params as $key => $value) {
            $statement->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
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
        $statement = $this->db->prepare(self::SELECT . ' ' . self::BASE . ' WHERE d.id = :id');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $this->normalize($row);
    }

    /** Returns 'not_found'|'in_use'|'conflict'|['status'=>'deleted','cleanup'=>'removed'|'pending']. */
    public function delete(int $id): string|array
    {
        $this->db->beginTransaction();
        try {
            $device = $this->db->prepare('SELECT id FROM devices WHERE id = :id FOR UPDATE');
            $device->execute(['id' => $id]);
            if ($device->fetchColumn() === false) {
                $this->db->rollBack();
                return 'not_found';
            }

            // Chặn xóa thiết bị đã từng có lịch sử (bao gồm đã trả) hoặc đang mượn.
            $history = $this->db->prepare('SELECT id FROM transactions WHERE device_id = :id LIMIT 1 FOR UPDATE');
            $history->execute(['id' => $id]);
            if ($history->fetchColumn() !== false) {
                $this->db->rollBack();
                return 'in_use';
            }

            // Lấy ảnh trước khi xóa để dọn tệp sau commit.
            $images = $this->db->prepare('SELECT id, file_name FROM device_images WHERE device_id = :id ORDER BY sort_order ASC, id ASC');
            $images->execute(['id' => $id]);
            $imageRows = $images->fetchAll(PDO::FETCH_ASSOC);

            $delete = $this->db->prepare('DELETE FROM devices WHERE id = :id');
            $delete->execute(['id' => $id]);
            if ($delete->rowCount() !== 1) {
                $this->db->rollBack();
                return 'not_found';
            }
            $this->db->commit();

            // Cleanup is post-commit: even a failed reference lookup must never
            // turn an already committed deletion into a misleading HTTP 500.
            $cleanup = 'removed';
            foreach (array_unique(array_column($imageRows, 'file_name')) as $fileName) {
                try {
                    $this->removeUnreferencedImage((string) $fileName);
                } catch (Throwable $error) {
                    error_log('Device image cleanup pending.');
                    $cleanup = 'pending';
                }
            }
            return ['status' => 'deleted', 'cleanup' => $cleanup];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($error instanceof PDOException) {
                $number = $error->errorInfo[1] ?? null;
                if (in_array($number, [1205, 1213], true)) {
                    return 'conflict';
                }
                if ($number === 1451) {
                    return 'in_use';
                }
            }
            throw $error;
        }
    }

    private function removeUnreferencedImage(string $fileName): void
    {
        // Keep the generated-name-only shared helper strict. B02 additionally
        // owns the existing safe seed basenames, confined to web/device.
        if (!preg_match('/\A[a-zA-Z0-9_-]+\.(?:png|jpe?g|gif)\z/i', $fileName)) {
            throw new RuntimeException('Unsafe device image basename.');
        }
        $ref = $this->db->prepare('SELECT id FROM device_images WHERE file_name = :filename LIMIT 1');
        $ref->execute(['filename' => $fileName]);
        if ($ref->fetchColumn() !== false) return;

        $target = upload_destination_path('device') . DIRECTORY_SEPARATOR . $fileName;
        if (is_link($target) || (file_exists($target) && !is_file($target))) {
            throw new RuntimeException('Device image requires manual cleanup.');
        }
        if (is_file($target) && !@unlink($target)) {
            throw new RuntimeException('Device image cleanup failed.');
        }
    }

    private function conditions(string $keyword, ?int $deviceTypeId, array $availableFlags, array $loanStatuses): array
    {
        $where = ' WHERE 1';
        $params = [];

        if ($keyword !== '') {
            $pattern = '%' . strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $where .= " AND (CONVERT(d.code USING utf8mb4) COLLATE utf8mb4_bin LIKE :code ESCAPE '!'"
                . " OR d.name LIKE :name ESCAPE '!' OR d.description LIKE :description ESCAPE '!')";
            $params = array_merge($params, [
                'code' => strtoupper($pattern),
                'name' => $pattern,
                'description' => $pattern,
            ]);
        }

        if ($deviceTypeId !== null) {
            $where .= ' AND d.device_type_id = :device_type_id';
            $params['device_type_id'] = $deviceTypeId;
        }

        if ($availableFlags !== []) {
            $flags = array_values(array_unique(array_filter($availableFlags, fn ($v) => is_string($v) && in_array($v, ['0', '1'], true))));
            if ($flags !== []) {
                $placeholders = [];
                foreach ($flags as $index => $flag) {
                    $key = 'avail' . $index;
                    $placeholders[] = ':' . $key;
                    $params[$key] = $flag;
                }
                $where .= ' AND d.available_flag IN (' . implode(',', $placeholders) . ')';
            }
        }

        if ($loanStatuses !== []) {
            $statuses = array_values(array_unique(array_filter($loanStatuses, fn ($v) => is_string($v) && in_array($v, ['free', 'borrowed'], true))));
            if ($statuses !== []) {
                $conditions = [];
                foreach ($statuses as $status) {
                    if ($status === 'free') {
                        $conditions[] = 'loan.id IS NULL';
                    } else {
                        $conditions[] = 'loan.id IS NOT NULL';
                    }
                }
                $where .= ' AND (' . implode(' OR ', $conditions) . ')';
            }
        }

        return [$where, $params];
    }

    private function normalize(array $row): array
    {
        $image = $row['image_id'] !== null
            && preg_match('/\A[a-zA-Z0-9_-]+\.(?:png|jpe?g|gif)\z/i', $row['image_file_name'] ?? '')
            ? [
                'id' => (int) $row['image_id'],
                'file_name' => (string) $row['image_file_name'],
                'sort_order' => (int) ($row['image_sort_order'] ?? 1),
            ]
            : null;

        return [
            'id' => (int) $row['id'],
            'code' => (string) $row['code'],
            'device_type_id' => (int) $row['device_type_id'],
            'device_type' => [
                'id' => (int) $row['type_id'],
                'code' => (string) $row['type_code'],
                'name' => (string) $row['type_name'],
                'max_hours' => (int) $row['max_hours'],
            ],
            'name' => (string) $row['name'],
            'description' => (string) $row['description'],
            'available_flag' => (int) $row['available_flag'],
            'loan_status' => (string) $row['loan_status'],
            'image' => $image,
            'created' => (string) $row['created'],
        ];
    }
}
