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
