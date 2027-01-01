<?php
declare(strict_types=1);

/**
 * Admin devices: list/detail/delete and transactional create/edit (1–10 images).
 * loan_status is derived from the open (unreturned) transaction, never a stored column.
 * Thumbnail image is fetched via LIMIT-1 subqueries so a device row is never multiplied.
 * Detail/create/update also return the ordered images[] collection (sort_order ASC, id ASC).
 */
class DeviceModel
{
    public function __construct(private PDO $db)
    {
    }

    public function duplicateCode(string $code, ?int $excludeId = null, bool $lock = false): array
    {
        $stmt = $this->db->prepare('SELECT id FROM devices WHERE code = :code'
            . ($excludeId !== null ? ' AND id <> :id' : '') . ' LIMIT 1' . ($lock ? ' FOR UPDATE' : ''));
        $params = ['code' => $code];
        if ($excludeId !== null) $params['id'] = $excludeId;
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false ? ['code'] : [];
    }

    /** Informational only: no transaction/lock, reservation, or writes. */
    public function suggestCode(int $typeId): string
    {
        // One statement keeps the prefix and suffix scan in the same read view.
        $stmt = $this->db->prepare("SELECT dt.code,
            (SELECT MAX(CAST(SUBSTRING(d.code, 3, 4) AS UNSIGNED)) FROM devices d
             WHERE d.device_type_id = dt.id AND LEFT(d.code, 2) = dt.code
             AND SUBSTRING(d.code, 3, 4) REGEXP '^[0-9]{4}$') AS max_suffix
            FROM device_types dt WHERE dt.id = :id");
        $stmt->execute(['id' => $typeId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) throw self::invalidType();
        $next = (int) ($row['max_suffix'] ?? 0) + 1;
        if ($next > 9999) {
            throw new ApiException(409, 'Đã hết gợi ý mã số. Hãy nhập mã có hậu tố chữ/số khác.', [
                'code' => 'Không còn mã gợi ý số; bạn vẫn có thể nhập hậu tố chữ/số.',
            ]);
        }
        return $row['code'] . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /** Preview only. A successful validate never grants permission to a later write. */
    public function validateWrite(array $data, ?int $id = null, array $deleteImageIds = [], int $newImageCount = 0, bool $replacePrimary = false): void
    {
        if ($id !== null) {
            $item = $this->find($id);
            if ($item === null) throw new ApiException(404, 'Không tìm thấy thiết bị.');
            if ($item['loan_status'] !== 'free') throw self::writeConflict();
            // Count persisted rows, not the sanitized public projection (which can omit
            // unsafe historical basenames). Preview is read-only; final write rechecks.
            $stmt = $this->db->prepare('SELECT id FROM device_images WHERE device_id = :id');
            $stmt->execute(['id' => $id]);
            $owned = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
            self::requireOwnedImageIds($deleteImageIds, $owned);
            $existingCount = count($owned);
            $retainedCount = $existingCount - count($deleteImageIds);
            $finalCount = $replacePrimary ? max(1, $existingCount) : $retainedCount + $newImageCount;
            if ($finalCount < 1 || $finalCount > self::MAX_CREATE_IMAGES) {
                throw new ApiException(422, 'Thông tin không hợp lệ.', [
                    'images' => 'Thiết bị phải giữ hoặc thêm tổng cộng từ 1 đến 10 ảnh.',
                ]);
            }
        }
        $typeId = $data['device_type_id'] ?? $item['device_type_id'];
        $stmt = $this->db->prepare('SELECT code FROM device_types WHERE id = :id');
        $stmt->execute(['id' => $typeId]);
        $prefix = $stmt->fetchColumn();
        if ($prefix === false) throw self::invalidType();
        self::requirePrefix($data['code'], (string) $prefix);
        if ($this->duplicateCode($data['code'], $id) !== []) throw self::duplicateError();
    }

    public const MAX_CREATE_IMAGES = 10;

    /** Model owns upload lifetime so controllers must never unlink after this call. */
    public function create(array $data, array $file): array
    {
        return $this->write($data, null, $file);
    }

    /** Create a device with 1–10 uploaded images stored in selected order (sort_order 1..N). */
    public function createMany(array $data, array $files, string $fileField = 'images'): array
    {
        $count = count($files);
        if ($count < 1 || $count > self::MAX_CREATE_IMAGES) {
            throw new ApiException(422, 'Thông tin không hợp lệ.', [
                $fileField => $count < 1
                    ? 'Hãy chọn ít nhất 1 ảnh thiết bị.'
                    : 'Chỉ được chọn tối đa ' . self::MAX_CREATE_IMAGES . ' ảnh thiết bị.',
            ]);
        }
        return $this->write($data, null, null, array_values($files), $fileField);
    }

    public function update(int $id, array $data, ?array $file): array
    {
        return $this->updateMany($id, $data, $file === null ? [] : [$file], $file === null ? null : 'image', []);
    }

    public function updateMany(int $id, array $data, array $files = [], ?string $fileField = null, array $deleteImageIds = []): array
    {
        if ($fileField === 'image') {
            if (count($files) !== 1 || $deleteImageIds !== []) {
                throw new ApiException(422, 'Thông tin không hợp lệ.', [
                    'images' => 'Không hỗ trợ kết hợp ảnh thay thế cũ với danh sách xóa ảnh mới.',
                ]);
            }
            return $this->write($data, $id, $files[0]);
        }
        if ($files !== [] && $fileField !== 'images') {
            throw new InvalidArgumentException('Invalid multi-image edit field.');
        }
        if (count($files) > self::MAX_CREATE_IMAGES) {
            throw new ApiException(422, 'Thông tin không hợp lệ.', [
                'images' => 'Chỉ được chọn tối đa ' . self::MAX_CREATE_IMAGES . ' ảnh thiết bị.',
            ]);
        }
        return $this->write($data, $id, null, $files, 'images', $deleteImageIds);
    }

    private function write(array $data, ?int $id, ?array $file, array $createFiles = [], string $fileField = 'images', array $deleteImageIds = []): array
    {
        $creating = $id === null;
        $sourceId = null;
        if ($id !== null) {
            // Hint outside the transaction; do not take a device lock before parents.
            $hint = $this->db->prepare('SELECT device_type_id FROM devices WHERE id = :id');
            $hint->execute(['id' => $id]);
            $source = $hint->fetchColumn();
            if ($source === false) throw new ApiException(404, 'Không tìm thấy thiết bị.');
            $sourceId = (int) $source;
        }
        $targetId = $data['device_type_id'] ?? $sourceId;
        $parentIds = array_values(array_unique(array_filter([$sourceId, $targetId], fn ($v) => $v !== null)));
        sort($parentIds, SORT_NUMERIC);
        $newImages = [];
        $oldImages = [];
        $committing = false;
        $this->db->beginTransaction();
        try {
            $types = [];
            foreach ($parentIds as $typeId) {
                $type = $this->db->prepare('SELECT code FROM device_types WHERE id = :id FOR UPDATE');
                $type->execute(['id' => $typeId]);
                $types[$typeId] = $type->fetchColumn();
            }
            if ($id !== null) {
                $device = $this->db->prepare('SELECT id, device_type_id FROM devices WHERE id = :id FOR UPDATE');
                $device->execute(['id' => $id]);
                $row = $device->fetch(PDO::FETCH_ASSOC);
                if ($row === false) throw new ApiException(404, 'Không tìm thấy thiết bị.');
                if ((int) $row['device_type_id'] !== $sourceId || $types[$sourceId] === false) {
                    // Never chase a changed source by acquiring another parent after device.
                    throw self::writeConflict();
                }
                $loan = $this->db->prepare('SELECT id FROM transactions WHERE device_id = :id AND returned_date IS NULL FOR UPDATE');
                $loan->execute(['id' => $id]);
                if ($loan->fetchColumn() !== false) throw self::writeConflict();
            }
            if (($types[$targetId] ?? false) === false) throw self::invalidType();
            // Must use the CURRENT prefix read after waiting for the parent lock,
            // including edits which omitted device_type_id.
            self::requirePrefix($data['code'], (string) $types[$targetId]);
            if ($this->duplicateCode($data['code'], $id, true) !== []) throw self::duplicateError();
            if ($id === null) {
                $stmt = $this->db->prepare('INSERT INTO devices (code, device_type_id, name, description, available_flag)
                    VALUES (:code, :device_type_id, :name, :description, :available_flag)');
                $stmt->execute($data);
                $id = (int) $this->db->lastInsertId();
            } else {
                $fields = [];
                $params = ['id' => $id];
                foreach (['code', 'device_type_id', 'name', 'description', 'available_flag'] as $field) {
                    if (array_key_exists($field, $data)) {
                        $fields[] = "$field = :$field";
                        $params[$field] = $data[$field];
                    }
                }
                $this->db->prepare('UPDATE devices SET ' . implode(', ', $fields) . ' WHERE id = :id')->execute($params);
            }
            if (!$creating && $file === null) {
                $existing = $this->db->prepare(
                    'SELECT id, file_name, sort_order FROM device_images
                     WHERE device_id = :id ORDER BY sort_order ASC, id ASC FOR UPDATE'
                );
                $existing->execute(['id' => $id]);
                $existingRows = $existing->fetchAll(PDO::FETCH_ASSOC);

                $ownedIds = array_map(fn (array $row): int => (int) $row['id'], $existingRows);
                self::requireOwnedImageIds($deleteImageIds, $ownedIds);

                $deleteSet = array_fill_keys($deleteImageIds, true);
                $retainedCount = 0;
                $maxSortOrder = 0;
                foreach ($existingRows as $row) {
                    $rowId = (int) $row['id'];
                    // Append after the ORIGINAL maximum, even when that row is
                    // deleted. Never renumber retained images or reuse their order.
                    $maxSortOrder = max($maxSortOrder, (int) $row['sort_order']);
                    if (isset($deleteSet[$rowId])) continue;
                    ++$retainedCount;
                }
                $finalCount = $retainedCount + count($createFiles);
                if ($finalCount < 1 || $finalCount > self::MAX_CREATE_IMAGES) {
                    throw new ApiException(422, 'Thông tin không hợp lệ.', [
                        'images' => 'Thiết bị phải giữ hoặc thêm tổng cộng từ 1 đến 10 ảnh.',
                    ]);
                }

                if ($deleteImageIds !== []) {
                    $placeholders = implode(',', array_fill(0, count($deleteImageIds), '?'));
                    $delete = $this->db->prepare("DELETE FROM device_images
                        WHERE device_id = ? AND id IN ($placeholders)");
                    $delete->execute(array_merge([$id], $deleteImageIds));
                    foreach ($existingRows as $row) {
                        if (isset($deleteSet[(int) $row['id']])) {
                            $oldImages[] = (string) $row['file_name'];
                        }
                    }
                }

                if ($maxSortOrder + count($createFiles) > 65535) {
                    throw new ApiException(422, 'Thông tin không hợp lệ.', [
                        'images' => 'Không còn vị trí thứ tự để thêm ảnh; hãy liên hệ quản trị viên.',
                    ]);
                }
                $sortOrder = $maxSortOrder + 1;
                $insertImage = $this->db->prepare(
                    'INSERT INTO device_images (device_id, file_name, sort_order) VALUES (:id, :filename, :sort_order)'
                );
                foreach ($createFiles as $index => $upload) {
                    try {
                        $saved = upload_save_image($upload, 'images', 'device');
                    } catch (ApiException $uploadError) {
                        if ($uploadError->status === 422 && isset($uploadError->errors['images'])) {
                            throw new ApiException(422, 'Thông tin không hợp lệ.', [
                                'images' => 'Ảnh thứ ' . ($index + 1) . ': ' . $uploadError->errors['images'],
                            ]);
                        }
                        throw $uploadError;
                    }
                    $newImages[] = $saved;
                    $insertImage->execute([
                        'id' => $id,
                        'filename' => $saved,
                        'sort_order' => $sortOrder,
                    ]);
                    ++$sortOrder;
                }
            } elseif ($createFiles !== []) {
                $sortOrder = 1;
                $insertImage = $this->db->prepare(
                    'INSERT INTO device_images (device_id, file_name, sort_order) VALUES (:id, :filename, :sort_order)'
                );
                foreach ($createFiles as $index => $upload) {
                    try {
                        $saved = upload_save_image($upload, $fileField, 'device');
                    } catch (ApiException $uploadError) {
                        if ($fileField === 'images' && $uploadError->status === 422 && isset($uploadError->errors['images'])) {
                            throw new ApiException(422, 'Thông tin không hợp lệ.', [
                                'images' => 'Ảnh thứ ' . ($index + 1) . ': ' . $uploadError->errors['images'],
                            ]);
                        }
                        throw $uploadError;
                    }
                    $newImages[] = $saved;
                    $insertImage->execute([
                        'id' => $id,
                        'filename' => $saved,
                        'sort_order' => $sortOrder,
                    ]);
                    ++$sortOrder;
                }
            } elseif ($file !== null) {
                $images = $this->db->prepare('SELECT id, file_name FROM device_images WHERE device_id = :id
                    ORDER BY sort_order, id FOR UPDATE');
                $images->execute(['id' => $id]);
                $imageRows = $images->fetchAll(PDO::FETCH_ASSOC);
                if (count($imageRows) > self::MAX_CREATE_IMAGES) {
                    throw new ApiException(422, 'Thông tin không hợp lệ.', [
                        'images' => 'Thiết bị phải giữ hoặc thêm tổng cộng từ 1 đến 10 ảnh.',
                    ]);
                }
                $primaryImage = $imageRows[0] ?? false;
                $filename = upload_save_image($file, 'image', 'device');
                $newImages[] = $filename;
                if ($primaryImage === false) {
                    $this->db->prepare('INSERT INTO device_images (device_id, file_name, sort_order) VALUES (:id, :filename, 1)')
                        ->execute(['id' => $id, 'filename' => $filename]);
                } else {
                    // BB replaces only the displayed primary image. Preserve extra
                    // existing/NC image rows, their order, and any shared files.
                    $oldImages[] = $primaryImage['file_name'];
                    $this->db->prepare('UPDATE device_images SET file_name = :filename WHERE id = :image_id')
                        ->execute(['image_id' => $primaryImage['id'], 'filename' => $filename]);
                }
            }
            // Read the public result BEFORE COMMIT: read failure rolls everything back.
            // Nothing fallible after commit may enter rollback/new-file cleanup.
            $item = $this->find($id);
            if ($item === null) throw new RuntimeException('Device disappeared inside transaction.');
            $committing = true;
            if (!$this->db->commit()) throw new RuntimeException('Device commit was not acknowledged.');
        } catch (Throwable $error) {
            $number = $error instanceof PDOException ? (int) ($error->errorInfo[1] ?? 0) : 0;
            $rollbackKnown = false;
            try {
                if ($this->db->inTransaction()) {
                    if (!$this->db->rollBack()) throw new RuntimeException('Device rollback was not acknowledged.');
                    // A successful rollback after a COMMIT attempt does not prove
                    // that the attempted COMMIT was never applied by the server.
                    $rollbackKnown = !$committing;
                } elseif (!$committing && $number === 1213) {
                    $rollbackKnown = true; // InnoDB deadlock victim auto-rollback.
                }
            } catch (Throwable $rollbackError) {
                error_log('Device transaction rollback failed; reconcile images: ' . $rollbackError->getMessage());
            }
            if ($newImages !== []) {
                if ($rollbackKnown) {
                    $cleanupFailed = false;
                    foreach (array_unique($newImages) as $newImage) {
                        try {
                            $this->removeUnreferencedImage((string) $newImage);
                        } catch (Throwable $cleanupError) {
                            error_log('Device new image cleanup pending: ' . $newImage . ': ' . $cleanupError->getMessage());
                            $cleanupFailed = true;
                        }
                    }
                    if ($cleanupFailed) {
                        throw new ApiException(500, 'Không thể dọn ảnh sau khi lưu thất bại. Hãy tải lại trạng thái.');
                    }
                } else {
                    error_log('Device commit/rollback outcome unknown; keep images for reconciliation: ' . implode(', ', array_unique($newImages)));
                }
            }
            if (!$rollbackKnown) {
                throw new ApiException(500, 'Chưa xác định được kết quả lưu. Hãy tải lại trạng thái trước khi thao tác.');
            }
            if ($error instanceof PDOException) {
                $number = (int) ($error->errorInfo[1] ?? 0);
                if (in_array($number, [1205, 1213, 1452], true)) throw self::writeConflict();
                if ($number === 1062 && preg_match("/'(?:devices\\.)?uq_devices_code'\\z/", $error->errorInfo[2] ?? '')) {
                    throw self::duplicateError();
                }
            }
            throw $error;
        }
        // Post-commit cleanup failure is operational debt, never a failed update.
        foreach (array_unique($oldImages) as $oldImage) {
            try {
                $this->removeUnreferencedImage((string) $oldImage);
            } catch (Throwable $cleanupError) {
                error_log('Device old image cleanup pending: ' . $oldImage . ': ' . $cleanupError->getMessage());
            }
        }
        return $item;
    }

    private static function requireOwnedImageIds(array $deleteImageIds, array $ownedIds): void
    {
        if (!array_is_list($deleteImageIds)) {
            throw new ApiException(422, 'Thông tin ảnh không hợp lệ.', [
                'delete_image_ids' => 'Danh sách ID ảnh xóa phải là mảng ID hợp lệ.',
            ]);
        }
        $seen = [];
        foreach ($deleteImageIds as $deleteId) {
            if (!is_int($deleteId) || $deleteId < 1 || $deleteId > 4294967295
                || isset($seen[$deleteId]) || !in_array($deleteId, $ownedIds, true)) {
                throw new ApiException(422, 'Thông tin ảnh không hợp lệ.', [
                    'delete_image_ids' => 'ID ảnh xóa không hợp lệ, bị trùng hoặc không thuộc thiết bị đang sửa.',
                ]);
            }
            $seen[$deleteId] = true;
        }
    }

    private static function invalidType(): ApiException
    {
        return new ApiException(422, 'Loại không tồn tại.', ['device_type_id' => 'Loại thiết bị không tồn tại.']);
    }

    private static function requirePrefix(string $code, string $prefix): void
    {
        if (substr($code, 0, 2) !== $prefix) {
            throw new ApiException(422, 'Mã không hợp lệ.', ['code' => 'Hai ký tự đầu phải bằng mã loại hiện tại.']);
        }
    }

    private static function duplicateError(): ApiException
    {
        return new ApiException(422, 'Thông tin đã tồn tại.', ['code' => 'Mã thiết bị đã tồn tại.']);
    }

    private static function writeConflict(): ApiException
    {
        return new ApiException(409, 'Thiết bị đang được mượn hoặc dữ liệu vừa thay đổi. Hãy tải lại trước khi thao tác.');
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
        if ($row === false) {
            return null;
        }
        $item = $this->normalize($row);
        $item['images'] = $this->findImages($id);
        return $item;
    }

    private function findImages(int $deviceId): array
    {
        $statement = $this->db->prepare(
            'SELECT id, file_name, sort_order FROM device_images
             WHERE device_id = :device_id
             ORDER BY sort_order ASC, id ASC'
        );
        $statement->bindValue(':device_id', $deviceId, PDO::PARAM_INT);
        $statement->execute();
        $images = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $imageRow) {
            if (!preg_match('/\A[a-zA-Z0-9_-]+\.(?:png|jpe?g|gif)\z/i', $imageRow['file_name'] ?? '')) {
                continue;
            }
            $images[] = [
                'id' => (int) $imageRow['id'],
                'file_name' => (string) $imageRow['file_name'],
                'sort_order' => (int) $imageRow['sort_order'],
            ];
        }
        return $images;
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
