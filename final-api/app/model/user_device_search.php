<?php
declare(strict_types=1);

/** Read-only User projection. The caller must supply a server-verified User ID. */
class UserDeviceSearchModel
{
    public function __construct(private PDO $db, private int $userId)
    {
    }

    // Only the unique open loan is joined, never history or the collection of images.
    private const FROM = ' FROM devices d
        JOIN device_types dt ON dt.id = d.device_type_id
        LEFT JOIN transactions loan ON loan.device_id = d.id AND loan.returned_date IS NULL';
    private const SELECT = 'SELECT d.id, d.code, d.name, d.description,
        dt.id AS type_id, dt.code AS type_code, dt.name AS type_name, dt.max_hours,
        image.id AS image_id, image.file_name, image.sort_order,
        (loan.id IS NOT NULL) AS borrowed,
        CASE WHEN loan.user_id = :viewer THEN loan.id ELSE NULL END AS own_transaction_id';
    private const IMAGE = ' LEFT JOIN device_images image ON image.id = (
        SELECT first_image.id FROM device_images first_image WHERE first_image.device_id = d.id
        ORDER BY first_image.sort_order ASC, first_image.id ASC LIMIT 1)';

    public function search(string $keyword, array $statuses, bool $mine, array $pagination): array
    {
        [$where, $params] = $this->conditions($keyword, $statuses, $mine);
        $count = $this->db->prepare('SELECT COUNT(*)' . self::FROM . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $statement = $this->db->prepare(self::SELECT . self::FROM . self::IMAGE . $where
            . ' ORDER BY d.id DESC LIMIT :limit OFFSET :offset');
        foreach ($params as $key => $value) {
            $statement->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue(':viewer', $this->userId, PDO::PARAM_INT);
        $statement->bindValue(':limit', $pagination['per_page'], PDO::PARAM_INT);
        $statement->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
        $statement->execute();
        return [
            'items' => array_map([$this, 'normalize'], $statement->fetchAll(PDO::FETCH_ASSOC)),
            'pagination' => [
                'page' => $pagination['page'], 'per_page' => $pagination['per_page'],
                'total' => $total, 'total_pages' => max(1, (int) ceil($total / $pagination['per_page'])),
            ],
        ];
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(self::SELECT . self::FROM . self::IMAGE
            . ' WHERE d.available_flag = 1 AND d.id = :id');
        $statement->bindValue(':viewer', $this->userId, PDO::PARAM_INT);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $this->normalize($row);
    }

    private function conditions(string $keyword, array $statuses, bool $mine): array
    {
        $where = ' WHERE d.available_flag = 1';
        $params = [];
        if ($keyword !== '') {
            $pattern = '%' . strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            // Match T2 code search: ASCII case folding on the pattern only; never narrow Unicode to ASCII.
            $where .= " AND (CONVERT(d.code USING utf8mb4) COLLATE utf8mb4_bin LIKE :code ESCAPE '!'"
                . " OR d.name LIKE :name ESCAPE '!' OR d.description LIKE :description ESCAPE '!')";
            $params = ['code' => strtoupper($pattern), 'name' => $pattern, 'description' => $pattern];
        }
        if (count($statuses) === 1) {
            $where .= $statuses[0] === 'free' ? ' AND loan.id IS NULL' : ' AND loan.id IS NOT NULL';
        }
        if ($mine) {
            $where .= ' AND loan.user_id = :owner';
            $params['owner'] = $this->userId;
        }
        return [$where, $params];
    }

    private function normalize(array $row): array
    {
        // Explicit allowlist: no borrower, history, notes, audit or generated columns can escape.
        $image = $row['image_id'] !== null
            && preg_match('/\A[a-zA-Z0-9_-]+\.(?:png|jpe?g|gif)\z/i', $row['file_name'])
            ? ['id' => (int) $row['image_id'], 'file_name' => $row['file_name'], 'sort_order' => (int) $row['sort_order']]
            : null;
        return [
            'id' => (int) $row['id'], 'code' => $row['code'], 'name' => $row['name'], 'description' => $row['description'],
            'device_type' => [
                'id' => (int) $row['type_id'], 'code' => $row['type_code'], 'name' => $row['type_name'],
                'max_hours' => (int) $row['max_hours'],
            ],
            'image' => $image, 'loan_status' => (bool) $row['borrowed'] ? 'borrowed' : 'free',
            'is_mine' => $row['own_transaction_id'] !== null,
            'current_transaction_id' => $row['own_transaction_id'] === null ? null : (int) $row['own_transaction_id'],
        ];
    }
}
