<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/upload.php';

/*
 * Thiết bị: tìm kiếm, chi tiết, tạo, sửa, xóa với khóa loại thiết bị theo quy ước C01.
 */
class DeviceModel
{
    private const PUBLIC_SELECT = 'SELECT d.id, d.code, d.device_type_id, d.name, d.description, d.available_flag,
        d.created, d.updated,
        dt.code AS device_type_code, dt.name AS device_type_name, dt.max_hours,
        (SELECT di.file_name FROM device_images di WHERE di.device_id = d.id ORDER BY di.sort_order ASC, di.id ASC LIMIT 1) AS image_file_name,
        (CASE WHEN EXISTS(SELECT 1 FROM transactions t WHERE t.device_id = d.id AND t.returned_date IS NULL) THEN 1 ELSE 0 END) AS is_borrowed
        FROM devices d
        JOIN device_types dt ON dt.id = d.device_type_id';

    public function __construct(private PDO $db)
    {
    }

    public function search(string $keyword, array $filters, array $pagination): array
    {
        $conditions = [];
        $parameters = [];

        if ($keyword !== '') {
            $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword) . '%';
            $conditions[] = '(d.code LIKE :code ESCAPE \'!\' OR d.name LIKE :name ESCAPE \'!\' OR d.description LIKE :description ESCAPE \'!\')';
            $parameters['code'] = $pattern;
            $parameters['name'] = $pattern;
            $parameters['description'] = $pattern;
        }

        $deviceTypeId = $filters['device_type_id'] ?? null;
        if ($deviceTypeId !== null && $deviceTypeId !== '' && is_numeric($deviceTypeId)) {
            $conditions[] = 'd.device_type_id = :device_type_id';
            $parameters['device_type_id'] = (int) $deviceTypeId;
        }

        $availableFlags = $filters['available_flags'] ?? null;
        if (is_array($availableFlags)) {
            $flags = array_values(array_unique(array_filter($availableFlags, fn($v) => in_array($v, [0, 1], true))));
            if ($flags !== []) {
                $placeholders = [];
                foreach ($flags as $i => $flag) {
                    $key = 'avail_' . $i;
                    $conditions[] = "d.available_flag = :$key";
                    $parameters[$key] = $flag;
                    $placeholders[] = ":$key";
                }
            }
        }

        $loanStatuses = $filters['loan_statuses'] ?? null;
        if (is_array($loanStatuses)) {
            $statuses = array_values(array_unique(array_filter($loanStatuses, fn($v) => in_array($v, ['free', 'borrowed'], true))));
            if ($statuses !== []) {
                foreach ($statuses as $i => $status) {
                    $key = 'loan_' . $i;
                    if ($status === 'free') {
                        $conditions[] = 'd.id NOT IN (SELECT t.device_id FROM transactions t WHERE t.returned_date IS NULL)';
                    } else {
                        $conditions[] = 'd.id IN (SELECT t.device_id FROM transactions t WHERE t.returned_date IS NULL)';
                    }
                }
            }
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $count = $this->db->prepare('SELECT COUNT(*) FROM devices d' . $where);
        foreach ($parameters as $key => $value) {
            $count->bindValue(':' . $key, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $count->execute();
        $total = (int) $count->fetchColumn();

        $statement = $this->db->prepare(
            self::PUBLIC_SELECT . $where . ' ORDER BY d.id DESC LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $key => $value) {
            $statement->bindValue(':' . $key, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $pagination['per_page'], PDO::PARAM_INT);
        $statement->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => array_map([$this, 'normalize'], $statement->fetchAll()),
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
        $statement = $this->db->prepare(self::PUBLIC_SELECT . ' WHERE d.id = :id');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $this->normalize($row);
    }

    public function typeExists(int $deviceTypeId): bool
    {
        $statement = $this->db->prepare('SELECT id FROM device_types WHERE id = :id FOR UPDATE');
        $statement->execute(['id' => $deviceTypeId]);
        return $statement->fetchColumn() !== false;
    }

    public function typeCode(int $deviceTypeId): ?string
    {
        $statement = $this->db->prepare('SELECT code FROM device_types WHERE id = :id FOR UPDATE');
        $statement->execute(['id' => $deviceTypeId]);
        $code = $statement->fetchColumn();
        return $code === false ? null : (string) $code;
    }

    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        $statement = $this->db->prepare(
            $excludeId === null
                ? 'SELECT id FROM devices WHERE code = :code LIMIT 1'
                : 'SELECT id FROM devices WHERE code = :code AND id <> :exclude_id LIMIT 1'
        );
        $statement->execute($excludeId === null ? ['code' => $code] : ['code' => $code, 'exclude_id' => $excludeId]);
        return $statement->fetchColumn() !== false;
    }

    public function isBorrowed(int $deviceId): bool
    {
        $statement = $this->db->prepare('SELECT id FROM transactions WHERE device_id = :id AND returned_date IS NULL LIMIT 1 FOR UPDATE');
        $statement->execute(['id' => $deviceId]);
        return $statement->fetchColumn() !== false;
    }

    public function hasHistory(int $deviceId): bool
    {
        $statement = $this->db->prepare('SELECT id FROM transactions WHERE device_id = :id LIMIT 1 FOR UPDATE');
        $statement->execute(['id' => $deviceId]);
        return $statement->fetchColumn() !== false;
    }

    public function create(array $data, string $imageFileName): array
    {
        $this->db->beginTransaction();
        try {
            // Khóa hàng loại thiết bị trước (theo quy ước C01: parent trước device).
            $typeCode = $this->typeCode((int) $data['device_type_id']);
            if ($typeCode === null) {
                $this->db->rollBack();
                return ['status' => 404, 'message' => 'Loại thiết bị không tồn tại.'];
            }

            // Tiền tố mã phải khớp mã loại (2 ký tự đầu).
            if (str_starts_with($data['code'], $typeCode) === false) {
                $this->db->rollBack();
                return ['status' => 422, 'errors' => ['code' => 'Mã thiết bị phải bắt đầu bằng mã loại thiết bị (' . $typeCode . ').']];
            }

            if ($this->codeExists($data['code'])) {
                $this->db->rollBack();
                return ['status' => 422, 'errors' => ['code' => 'Mã thiết bị đã tồn tại.']];
            }

            $statement = $this->db->prepare(
                'INSERT INTO devices (code, device_type_id, name, description, available_flag)
                 VALUES (:code, :device_type_id, :name, :description, :available_flag)'
            );
            $statement->execute([
                'code' => $data['code'],
                'device_type_id' => (int) $data['device_type_id'],
                'name' => $data['name'],
                'description' => $data['description'],
                'available_flag' => (int) $data['available_flag'],
            ]);

            $deviceId = (int) $this->db->lastInsertId();

            $imageStatement = $this->db->prepare(
                'INSERT INTO device_images (device_id, file_name, sort_order) VALUES (:device_id, :file_name, 1)'
            );
            $imageStatement->execute(['device_id' => $deviceId, 'file_name' => $imageFileName]);

            $this->db->commit();

            return ['status' => 201, 'id' => $deviceId, 'image' => $imageFileName];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($error instanceof PDOException) {
                $number = $error->errorInfo[1] ?? null;
                if ($number === 1062) {
                    return ['status' => 422, 'errors' => ['code' => 'Mã thiết bị đã tồn tại.']];
                }
                if (in_array($number, [1205, 1213], true)) {
                    return ['status' => 409];
                }
            }
            throw $error;
        }
    }

    public function update(int $id, array $data, ?string $newImageFileName): array
    {
        $this->db->beginTransaction();
        try {
            // Đọc thiết bị không khóa để biết loại cũ (tránh giữ khóa thiết bị khi khóa loại).
            $device = $this->db->prepare('SELECT device_type_id FROM devices WHERE id = :id');
            $device->execute(['id' => $id]);
            $row = $device->fetch(PDO::FETCH_ASSOC);
            if ($row === false) {
                $this->db->rollBack();
                return ['status' => 404];
            }

            $oldTypeId = (int) $row['device_type_id'];
            $newTypeId = isset($data['device_type_id']) ? (int) $data['device_type_id'] : $oldTypeId;

            // C01: khóa loại thiết bị theo ID tăng dần TRƯỚC khi khóa thiết bị.
            $typeIds = [$oldTypeId];
            if ($newTypeId !== $oldTypeId) {
                $typeIds[] = $newTypeId;
            }
            sort($typeIds);

            foreach ($typeIds as $typeId) {
                $lock = $this->db->prepare('SELECT id FROM device_types WHERE id = :id FOR UPDATE');
                $lock->execute(['id' => $typeId]);
                if ($lock->fetchColumn() === false) {
                    $this->db->rollBack();
                    return ['status' => 404, 'message' => 'Loại thiết bị không tồn tại.'];
                }
            }

            // Bây giờ khóa thiết bị (các hàng loại đã được khóa theo thứ tự).
            $device = $this->db->prepare('SELECT id, device_type_id FROM devices WHERE id = :id FOR UPDATE');
            $device->execute(['id' => $id]);
            $row = $device->fetch(PDO::FETCH_ASSOC);
            if ($row === false) {
                $this->db->rollBack();
                return ['status' => 404];
            }

            // Đọc lại mã loại mới để kiểm tra tiền tố.
            $newTypeCode = $this->typeCode($newTypeId);
            if ($newTypeCode === null) {
                $this->db->rollBack();
                return ['status' => 404, 'message' => 'Loại thiết bị không tồn tại.'];
            }

            $code = isset($data['code']) ? $data['code'] : null;
            if ($code !== null) {
                if (str_starts_with($code, $newTypeCode) === false) {
                    $this->db->rollBack();
                    return ['status' => 422, 'errors' => ['code' => 'Mã thiết bị phải bắt đầu bằng mã loại thiết bị (' . $newTypeCode . ').']];
                }
                if ($this->codeExists($code, $id)) {
                    $this->db->rollBack();
                    return ['status' => 422, 'errors' => ['code' => 'Mã thiết bị đã tồn tại.']];
                }
            }

            $set = [];
            $params = ['id' => $id];
            if ($code !== null) {
                $set[] = 'code = :code';
                $params['code'] = $code;
            }
            if (isset($data['device_type_id'])) {
                $set[] = 'device_type_id = :device_type_id';
                $params['device_type_id'] = $newTypeId;
            }
            if (isset($data['name'])) {
                $set[] = 'name = :name';
                $params['name'] = $data['name'];
            }
            if (isset($data['description'])) {
                $set[] = 'description = :description';
                $params['description'] = $data['description'];
            }
            if (isset($data['available_flag'])) {
                $set[] = 'available_flag = :available_flag';
                $params['available_flag'] = (int) $data['available_flag'];
            }

            if ($set !== []) {
                $statement = $this->db->prepare('UPDATE devices SET ' . implode(', ', $set) . ' WHERE id = :id');
                $statement->execute($params);
            }

            // Chỉ dọn ảnh cũ sau khi commit thành công. Nếu có ảnh mới, lưu trước commit;
            // ảnh cũ được giữ trong transaction và chỉ xóa sau commit.
            $previousImage = null;
            if ($newImageFileName !== null) {
                $img = $this->db->prepare('SELECT file_name FROM device_images WHERE device_id = :id ORDER BY sort_order ASC, id ASC LIMIT 1');
                $img->execute(['id' => $id]);
                $previousImage = $img->fetchColumn();

                $upsert = $this->db->prepare(
                    'INSERT INTO device_images (device_id, file_name, sort_order) VALUES (:device_id, :file_name, 1)
                     ON DUPLICATE KEY UPDATE file_name = :file_name'
                );
                $upsert->execute(['device_id' => $id, 'file_name' => $newImageFileName]);
            }

            $this->db->commit();

            // Dọn ảnh cũ sau commit (nếu có ảnh mới thay thế).
            if ($newImageFileName !== null && $previousImage !== null && $previousImage !== $newImageFileName) {
                try {
                    upload_remove_image($previousImage, 'device');
                } catch (Throwable $error) {
                    error_log('Device image cleanup failed: ' . $error->getMessage());
                }
            }

            return ['status' => 200, 'id' => $id];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($error instanceof PDOException) {
                $number = $error->errorInfo[1] ?? null;
                if ($number === 1062) {
                    return ['status' => 422, 'errors' => ['code' => 'Mã thiết bị đã tồn tại.']];
                }
                if (in_array($number, [1205, 1213], true)) {
                    return ['status' => 409];
                }
            }
            throw $error;
        }
    }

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

            // Chặn xóa thiết bị đã từng có lịch sử hoặc đang mượn.
            $history = $this->db->prepare('SELECT id FROM transactions WHERE device_id = :id LIMIT 1 FOR UPDATE');
            $history->execute(['id' => $id]);
            if ($history->fetchColumn() !== false) {
                $this->db->rollBack();
                return 'in_use';
            }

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

            $cleanup = 'removed';
            foreach ($imageRows as $image) {
                $fileName = $image['file_name'] ?? '';
                if ($fileName === '' || !preg_match('/\A[a-zA-Z0-9_-]+\.(?:png|jpe?g|gif)\z/i', $fileName)) {
                    $cleanup = 'protected';
                    continue;
                }
                $ref = $this->db->prepare('SELECT id FROM device_images WHERE device_id <> :id AND file_name = :fn LIMIT 1');
                $ref->execute(['id' => $id, 'fn' => $fileName]);
                if ($ref->fetchColumn() !== false) {
                    continue;
                }
                try {
                    upload_remove_image($fileName, 'device');
                } catch (Throwable $error) {
                    error_log('Device image cleanup failed: ' . $error->getMessage());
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

    private function normalize(array $row): array
    {
        $isBorrowed = (int) ($row['is_borrowed'] ?? 0) === 1;
        $imageFileName = $row['image_file_name'] ?? null;
        return [
            'id' => (int) $row['id'],
            'code' => (string) $row['code'],
            'device_type_id' => (int) $row['device_type_id'],
            'device_type' => [
                'id' => (int) $row['device_type_id'],
                'code' => (string) $row['device_type_code'],
                'name' => (string) $row['device_type_name'],
                'max_hours' => (int) $row['max_hours'],
            ],
            'name' => (string) $row['name'],
            'description' => (string) $row['description'],
            'available_flag' => (int) $row['available_flag'],
            'loan_status' => $isBorrowed ? 'borrowed' : 'free',
            'image' => $imageFileName !== null && $imageFileName !== ''
                ? ['id' => null, 'file_name' => $imageFileName, 'sort_order' => 1]
                : null,
        ];
    }
}
