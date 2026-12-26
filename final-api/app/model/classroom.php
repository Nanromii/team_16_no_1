<?php
declare(strict_types=1);

class ClassroomHistoryConflict extends RuntimeException
{
}

class ClassroomModel
{
    private PDO $db;
    private string $writeOutcome = 'not_started';

    public function writeOutcome(): string
    {
        return $this->writeOutcome;
    }

    private function beginWrite(): void
    {
        $this->writeOutcome = 'not_started';
        $this->db->beginTransaction();
        $this->writeOutcome = 'active';
    }

    private function commitWrite(): void
    {
        // A failed COMMIT may have reached the server. Never infer rollback from
        // inTransaction() after a lost acknowledgement, even if rollback succeeds.
        $this->writeOutcome = 'unknown';
        if (!$this->db->commit()) {
            throw new RuntimeException('Classroom COMMIT was not acknowledged.');
        }
        $this->writeOutcome = 'committed';
    }

    private function rollbackWrite(?Throwable $cause = null): void
    {
        $commitWasAttempted = $this->writeOutcome === 'unknown';
        try {
            // InnoDB automatically rolls back a deadlock victim's transaction.
            $deadlockRolledBack = $cause instanceof PDOException
                && (int) ($cause->errorInfo[1] ?? 0) === 1213;
            if (!$commitWasAttempted && $deadlockRolledBack && !$this->db->inTransaction()) {
                $this->writeOutcome = 'rolled_back';
            } elseif ($this->db->inTransaction() && $this->db->rollBack() && !$commitWasAttempted) {
                $this->writeOutcome = 'rolled_back';
            } elseif ($this->writeOutcome !== 'not_started') {
                $this->writeOutcome = 'unknown';
            }
        } catch (Throwable $exception) {
            $this->writeOutcome = 'unknown';
            error_log('Classroom rollback could not be confirmed: ' . $exception->getMessage());
        }
    }

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function create(array $data): array
    {
        $this->beginWrite();

        try {
            $statement = $this->db->prepare(
                'INSERT INTO classrooms (name, building, description, avatar) '
                . 'VALUES (:name, :building, :description, :avatar)'
            );
            $statement->execute([
                'name' => $data['name'],
                'building' => $data['building'],
                'description' => $data['description'],
                'avatar' => $data['avatar'],
            ]);

            $classroom = $this->find((int) $this->db->lastInsertId());
            if ($classroom === null) {
                throw new RuntimeException('Không thể đọc phòng học vừa tạo.');
            }

            $this->commitWrite();
            return $classroom;
        } catch (Throwable $exception) {
            $this->rollbackWrite($exception);
            throw $exception;
        }
    }

    public function update(int $id, array $data): ?array
    {
        $this->beginWrite();

        try {
            $lock = $this->db->prepare(
                'SELECT id, avatar FROM classrooms WHERE id = :id LIMIT 1 FOR UPDATE'
            );
            $lock->bindValue(':id', $id, PDO::PARAM_INT);
            $lock->execute();
            $existing = $lock->fetch();

            if ($existing === false) {
                $this->rollbackWrite();
                return null;
            }

            $previousAvatar = (string) $existing['avatar'];
            $hasNewAvatar = array_key_exists('avatar', $data) && $data['avatar'] !== null;

            if ($hasNewAvatar) {
                $statement = $this->db->prepare(
                    'UPDATE classrooms '
                    . 'SET name = :name, building = :building, description = :description, avatar = :avatar '
                    . 'WHERE id = :id'
                );
                $statement->execute([
                    'name' => $data['name'],
                    'building' => $data['building'],
                    'description' => $data['description'],
                    'avatar' => (string) $data['avatar'],
                    'id' => $id,
                ]);
            } else {
                $statement = $this->db->prepare(
                    'UPDATE classrooms '
                    . 'SET name = :name, building = :building, description = :description '
                    . 'WHERE id = :id'
                );
                $statement->execute([
                    'name' => $data['name'],
                    'building' => $data['building'],
                    'description' => $data['description'],
                    'id' => $id,
                ]);
            }

            $classroom = $this->find($id);
            if ($classroom === null) {
                throw new RuntimeException('Không thể đọc phòng học vừa cập nhật.');
            }

            $this->commitWrite();
            return [
                'classroom' => $classroom,
                'previous_avatar' => $previousAvatar,
            ];
        } catch (Throwable $exception) {
            $this->rollbackWrite($exception);
            throw $exception;
        }
    }

    public function search(string $building, string $keyword, array $pagination): array
    {
        $conditions = [];
        $parameters = [];

        if ($building !== '') {
            $conditions[] = 'building = :building';
            $parameters['building'] = $building;
        }

        if ($keyword !== '') {
            $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword) . '%';
            $conditions[] = '(name LIKE :name ESCAPE \'!\' OR description LIKE :description ESCAPE \'!\')';
            $parameters['name'] = $pattern;
            $parameters['description'] = $pattern;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $count = $this->db->prepare('SELECT COUNT(*) FROM classrooms' . $where);
        $count->execute($parameters);
        $total = (int) $count->fetchColumn();

        $statement = $this->db->prepare(
            'SELECT id, name, building, description, avatar FROM classrooms'
            . $where . ' ORDER BY id DESC LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $field => $value) {
            $statement->bindValue(':' . $field, $value, PDO::PARAM_STR);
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
        $statement = $this->db->prepare(
            'SELECT id, name, building, description, avatar '
            . 'FROM classrooms WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->normalize($row);
    }

    public function hasHistory(int $id): bool
    {
        $statement = $this->db->prepare(
            'SELECT EXISTS(SELECT 1 FROM transactions WHERE classroom_id = :id)'
        );
        $statement->execute(['id' => $id]);

        return (int) $statement->fetchColumn() === 1;
    }

    public function delete(int $id): ?array
    {
        $this->beginWrite();
        try {
            $lock = $this->db->prepare(
                'SELECT id, avatar FROM classrooms WHERE id = :id LIMIT 1 FOR UPDATE'
            );
            $lock->execute(['id' => $id]);
            $classroom = $lock->fetch();
            if ($classroom === false) {
                $this->rollbackWrite();
                return null;
            }

            // The parent-row lock also serializes FK inserts referencing this room.
            // Read both history and avatar only after acquiring that lock.
            if ($this->hasHistory($id)) {
                throw new ClassroomHistoryConflict('Phòng học đã có lịch sử mượn thiết bị, không thể xóa.');
            }
            $statement = $this->db->prepare('DELETE FROM classrooms WHERE id = :id');
            $statement->execute(['id' => $id]);
            $this->commitWrite();
            return ['avatar' => (string) $classroom['avatar']];
        } catch (Throwable $exception) {
            $this->rollbackWrite($exception);
            throw $exception;
        }
    }

    public function avatarIsReferenced(string $filename): bool
    {
        $statement = $this->db->prepare(
            'SELECT EXISTS('
            . 'SELECT 1 FROM classrooms WHERE avatar = :classroom_avatar '
            . 'UNION ALL SELECT 1 FROM users WHERE avatar = :user_avatar'
            . ')'
        );
        $statement->execute([
            'classroom_avatar' => $filename,
            'user_avatar' => $filename,
        ]);

        return (int) $statement->fetchColumn() === 1;
    }

    private function normalize(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'building' => (string) $row['building'],
            'description' => (string) $row['description'],
            'avatar' => (string) $row['avatar'],
        ];
    }
}
