<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/api.php';
require_once __DIR__ . '/../common/upload.php';
require_once __DIR__ . '/user_device_search.php';

/** C03 writer. The controller supplies ONLY the server-verified User identity. */
class LoanModel
{
    public function __construct(private PDO $db, private int $userId) {}

    public function options(int $deviceId, string $userName): array
    {
        $device = (new UserDeviceSearchModel($this->db, $this->userId))->find($deviceId);
        if ($device === null) throw new ApiException(404, 'Không tìm thấy thiết bị khả dụng.');
        if ($device['loan_status'] !== 'free') throw self::unavailable();
        unset($device['loan_status'], $device['is_mine'], $device['current_transaction_id']);
        $images = $this->db->prepare('SELECT id, file_name, sort_order FROM device_images WHERE device_id=? ORDER BY sort_order,id');
        $images->execute([$deviceId]);
        $device['images'] = [];
        foreach ($images->fetchAll(PDO::FETCH_ASSOC) as $image) {
            if (preg_match('/\A[a-zA-Z0-9_-]+\.(?:png|jpe?g|gif)\z/i', $image['file_name'])) {
                $device['images'][] = ['id' => (int) $image['id'], 'file_name' => $image['file_name'], 'sort_order' => (int) $image['sort_order']];
            }
        }
        $rooms = $this->db->query('SELECT id, name, building FROM classrooms ORDER BY building, name, id')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rooms as &$room) $room['id'] = (int) $room['id'];
        return ['device' => $device, 'user' => ['id' => $this->userId, 'name' => $userName],
            'classrooms' => ['items' => $rooms]];
    }

    public function findOpen(int $id): array
    {
        $item = $this->findOwn($id, true);
        if ($item === null) throw self::missingLoan();
        return $item;
    }

    private function findOwn(int $id, bool $open = false): ?array
    {
        $s = $this->db->prepare('SELECT t.id, d.id AS device_id, d.code, d.name,
            c.id AS classroom_id, c.name AS classroom_name, c.building,
            t.start_transaction_plan, t.end_transaction_plan, t.borrow_note, t.returned_date, t.return_note,
            (t.returned_date IS NULL AND t.end_transaction_plan < NOW()) AS is_overdue
            FROM transactions t JOIN devices d ON d.id=t.device_id JOIN classrooms c ON c.id=t.classroom_id
            WHERE t.id=:id AND t.user_id=:owner' . ($open ? ' AND t.returned_date IS NULL' : ''));
        $s->execute(['id' => $id, 'owner' => $this->userId]);
        $row = $s->fetch(PDO::FETCH_ASSOC);
        if ($row === false) return null;
        $images = $this->db->prepare('SELECT id, type, file_name, sort_order FROM transaction_images
            WHERE transaction_id=? ORDER BY type, sort_order, id');
        $images->execute([$id]);
        $phases = [1 => [], 2 => []];
        foreach ($images->fetchAll(PDO::FETCH_ASSOC) as $image) {
            $phase = (int) $image['type'];
            if (isset($phases[$phase]) && preg_match('/\A[a-zA-Z0-9_-]+\.(?:png|jpe?g)\z/i', $image['file_name'])) {
                $phases[$phase][] = ['id' => (int) $image['id'], 'file_name' => $image['file_name'], 'sort_order' => (int) $image['sort_order']];
            }
        }
        return ['id' => (int) $row['id'],
            'device' => ['id' => (int) $row['device_id'], 'code' => $row['code'], 'name' => $row['name']],
            'classroom' => ['id' => (int) $row['classroom_id'], 'name' => $row['classroom_name'], 'building' => $row['building']],
            'start_transaction_plan' => $row['start_transaction_plan'], 'end_transaction_plan' => $row['end_transaction_plan'],
            'borrow_note' => $row['borrow_note'], 'returned_date' => $row['returned_date'], 'return_note' => $row['return_note'],
            'borrow_image' => $phases[1][0] ?? null, 'return_image' => $phases[2][0] ?? null,
            'borrow_images' => $phases[1], 'return_images' => $phases[2], 'is_overdue' => (bool) $row['is_overdue']];
    }

    public function borrow(array $data, array $file): array
    {
        // A hint, NOT authority. Never acquire device -> type: C01/B03 use type -> device.
        $hint = $this->db->prepare('SELECT device_type_id FROM devices WHERE id=?');
        $hint->execute([$data['device_id']]);
        $typeId = $hint->fetchColumn();
        if ($typeId === false) throw new ApiException(404, 'Không tìm thấy thiết bị khả dụng.');
        return $this->write(function () use ($data, $file, $typeId): array {
            $type = $this->db->prepare('SELECT id, name, max_hours FROM device_types WHERE id=? FOR UPDATE');
            $type->execute([$typeId]);
            $limit = $type->fetch(PDO::FETCH_ASSOC);
            $device = $this->db->prepare('SELECT id, device_type_id, available_flag FROM devices WHERE id=? FOR UPDATE');
            $device->execute([$data['device_id']]);
            $row = $device->fetch(PDO::FETCH_ASSOC);
            if (!$row || (int) $row['available_flag'] !== 1) throw self::unavailable();
            if (!$limit || (int) $row['device_type_id'] !== (int) $typeId) {
                throw new ApiException(409, 'Loại thiết bị vừa thay đổi. Hãy tải lại thông tin.');
            }
            $loan = $this->db->prepare('SELECT id FROM transactions WHERE device_id=? AND returned_date IS NULL FOR UPDATE');
            $loan->execute([$data['device_id']]);
            if ($loan->fetchColumn() !== false) throw self::unavailable();
            if ($data['duration_seconds'] > (int) $limit['max_hours'] * 3600) {
                throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', ['end_transaction_plan' =>
                    $limit['name'] . ' chỉ được mượn tối đa ' . $limit['max_hours'] . ' giờ.']);
            }
            // Locking read prevents a room deletion between validation and INSERT.
            $room = $this->db->prepare('SELECT id FROM classrooms WHERE id=? LOCK IN SHARE MODE');
            $room->execute([$data['classroom_id']]);
            if ($room->fetchColumn() === false) throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', ['classroom_id' => 'Hãy chọn phòng học.']);
            $this->requireActiveUser();
            $s = $this->db->prepare('INSERT INTO transactions
                (device_id,user_id,classroom_id,start_transaction_plan,end_transaction_plan,borrow_note)
                VALUES (:device_id,:user_id,:classroom_id,:start_transaction_plan,:end_transaction_plan,:borrow_note)');
            $s->execute(['device_id' => $data['device_id'], 'user_id' => $this->userId, 'classroom_id' => $data['classroom_id'],
                'start_transaction_plan' => $data['start_transaction_plan'], 'end_transaction_plan' => $data['end_transaction_plan'],
                'borrow_note' => $data['borrow_note']]);
            return [(int) $this->db->lastInsertId(), 1, $file];
        });
    }

    public function returnLoan(int $id, string $note, array $file): array
    {
        // Own open loan only; never reveal whether an ID belongs to somebody else.
        $hint = $this->db->prepare('SELECT device_id FROM transactions WHERE id=? AND user_id=? AND returned_date IS NULL');
        $hint->execute([$id, $this->userId]);
        $deviceId = $hint->fetchColumn();
        if ($deviceId === false) throw self::missingLoan();
        return $this->write(function () use ($id, $note, $file, $deviceId): array {
            // No type lock is needed: return does not revalidate historical duration/max_hours.
            $device = $this->db->prepare('SELECT id FROM devices WHERE id=? FOR UPDATE');
            $device->execute([$deviceId]);
            $this->requireActiveUser();
            $s = $this->db->prepare('UPDATE transactions SET returned_date=NOW(), return_note=:note
                WHERE id=:id AND user_id=:owner AND returned_date IS NULL');
            $s->execute(['id' => $id, 'owner' => $this->userId, 'note' => $note]);
            if ($s->rowCount() !== 1) throw self::missingLoan();
            return [$id, 2, $file];
        });
    }

    private function requireActiveUser(): void
    {
        $s = $this->db->prepare('SELECT status FROM users WHERE id=? LOCK IN SHARE MODE');
        $s->execute([$this->userId]);
        if ((int) $s->fetchColumn() !== 1) throw new ApiException(403, 'Tài khoản không còn hoạt động.');
    }

    /** File and image row join the SAME transaction. Never retry a write automatically. */
    private function write(callable $operation): array
    {
        $filenames = [];
        $committing = false;
        $this->db->beginTransaction();
        try {
            [$id, $phase, $file] = $operation();
            // Legacy routes supply one PHP file array; NC borrow/return supplies a list.
            $singleImage = array_key_exists('error', $file);
            $files = $singleImage ? [$file] : $file;
            if (!array_is_list($files) || count($files) < 1 || count($files) > 5) {
                throw upload_field_error('images', 'Danh sách ảnh không hợp lệ.');
            }
            $image = $this->db->prepare('INSERT INTO transaction_images (transaction_id,type,file_name,sort_order) VALUES (?,?,?,?)');
            foreach ($files as $index => $upload) {
                $filename = upload_save_image($upload, $singleImage ? 'image' : 'images.' . $index, 'borrow');
                $filenames[] = $filename; // Own it BEFORE the image INSERT can fail.
                $image->execute([$id, $phase, $filename, $index + 1]);
            }
            $result = $this->findOwn($id);
            if ($result === null) throw new RuntimeException('Loan disappeared inside transaction.');
            $committing = true;
            if (!$this->db->commit()) throw new RuntimeException('Loan commit was not acknowledged.');
            return $result;
        } catch (Throwable $error) {
            // A lost COMMIT acknowledgement is NOT evidence of rollback. Preserve
            // its image rather than deleting a file a committed row may reference.
            $this->abortWrite($error, $filenames, $committing);
        }
    }

    /** A COMMIT attempt is an irreversible uncertainty boundary for file cleanup. */
    private function abortWrite(Throwable $error, array|string|null $filenames, bool $committing): never
    {
        $number = $error instanceof PDOException ? (int) ($error->errorInfo[1] ?? 0) : 0;
        $rollbackKnown = false;
        try {
            if ($this->db->inTransaction()) {
                if (!$this->db->rollBack()) throw new RuntimeException('Loan rollback was not acknowledged.');
                $rollbackKnown = !$committing;
            } elseif (!$committing && $number === 1213) {
                // InnoDB explicitly rolls back a deadlock victim's full transaction.
                $rollbackKnown = true;
            }
        } catch (Throwable $rollbackError) {
            error_log('Loan rollback outcome unknown; reconcile stored images before cleanup.');
        }
        $filenames = is_array($filenames) ? $filenames : ($filenames === null ? [] : [$filenames]);
        foreach ($filenames as $filename) {
            if ($rollbackKnown) {
                try { upload_remove_image($filename, 'borrow'); }
                catch (Throwable $cleanupError) { error_log('Loan rolled back but image cleanup failed; reconcile owned file.'); }
            } else error_log('Loan commit/rollback outcome unknown; preserve image for reconciliation.');
        }
        if (!$rollbackKnown) {
            throw new ApiException(500, 'Chưa xác định được kết quả lưu. Hãy tải lại trạng thái trước khi thao tác.');
        }
        if (in_array($number, [1205, 1213, 1452], true)) {
            throw new ApiException(409, 'Dữ liệu đang được thay đổi. Hãy đọc lại trạng thái trước khi thao tác.');
        }
        if ($number === 1062 && preg_match("/'(?:transactions\\.)?uq_transactions_open_device'\\z/", $error->errorInfo[2] ?? '')) {
            throw self::unavailable();
        }
        throw $error;
    }

    private static function unavailable(): ApiException
    {
        return new ApiException(409, 'Thiết bị không còn khả dụng hoặc đã có người mượn.');
    }
    private static function missingLoan(): ApiException
    {
        return new ApiException(404, 'Không tìm thấy lượt mượn chưa trả của bạn.');
    }
}
