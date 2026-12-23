<?php
declare(strict_types=1);

class ClassroomModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function create(array $data): array
    {
        $this->db->beginTransaction();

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

            $this->db->commit();
            return $classroom;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                try {
                    $this->db->rollBack();
                } catch (Throwable $rollbackException) {
                    error_log('Classroom transaction rollback failed: ' . $rollbackException);
                }
            }
            throw $exception;
        }
    }

    public function update(int $id, array $data): ?array
    {
        $this->db->beginTransaction();

        try {
            $lock = $this->db->prepare(
                'SELECT id, avatar FROM classrooms WHERE id = :id LIMIT 1 FOR UPDATE'
            );
            $lock->bindValue(':id', $id, PDO::PARAM_INT);
            $lock->execute();
            $existing = $lock->fetch();

            if ($existing === false) {
                $this->db->rollBack();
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

            $this->db->commit();
            return [
                'classroom' => $classroom,
                'previous_avatar' => $previousAvatar,
            ];
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                try {
                    $this->db->rollBack();
                } catch (Throwable $rollbackException) {
                    error_log('Classroom update rollback failed: ' . $rollbackException);
                }
            }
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

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM classrooms WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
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
