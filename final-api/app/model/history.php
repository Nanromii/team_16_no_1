<?php
declare(strict_types=1);

/**
 * Admin projection of borrowing history: list/detail.
 * Joins transaction → device, user, classroom once per row.
 * borrow_image / return_image are LIMIT-1 subqueries so rows are never multiplied.
 * is_overdue = 1 when returned_date IS NULL and end_transaction_plan < NOW().
 */
class HistoryModel
{
    public function __construct(private PDO $db)
    {
    }

    private const BASE = 'FROM transactions t
        JOIN devices d ON d.id = t.device_id
        JOIN users u ON u.id = t.user_id
        JOIN classrooms c ON c.id = t.classroom_id';

    private const SELECT = 'SELECT t.id, t.device_id, t.user_id, t.classroom_id,
        t.start_transaction_plan, t.end_transaction_plan, t.borrow_note,
        t.returned_date, t.return_note,
        d.code AS device_code, d.name AS device_name,
        u.email AS user_email, u.name AS user_name,
        c.id AS classroom_id, c.name AS classroom_name, c.building AS classroom_building,
        (SELECT COUNT(*) FROM transaction_images ti WHERE ti.transaction_id = t.id AND ti.type = 1) AS borrow_image_count,
        (SELECT COUNT(*) FROM transaction_images ti WHERE ti.transaction_id = t.id AND ti.type = 2) AS return_image_count,
        (SELECT id FROM transaction_images ti WHERE ti.transaction_id = t.id AND ti.type = 1
            ORDER BY ti.sort_order ASC, ti.id ASC LIMIT 1) AS borrow_image_id,
        (SELECT file_name FROM transaction_images ti WHERE ti.transaction_id = t.id AND ti.type = 1
            ORDER BY ti.sort_order ASC, ti.id ASC LIMIT 1) AS borrow_image_file_name,
        (SELECT sort_order FROM transaction_images ti WHERE ti.transaction_id = t.id AND ti.type = 1
            ORDER BY ti.sort_order ASC, ti.id ASC LIMIT 1) AS borrow_image_sort_order,
        (SELECT id FROM transaction_images ti WHERE ti.transaction_id = t.id AND ti.type = 2
            ORDER BY ti.sort_order ASC, ti.id ASC LIMIT 1) AS return_image_id,
        (SELECT file_name FROM transaction_images ti WHERE ti.transaction_id = t.id AND ti.type = 2
            ORDER BY ti.sort_order ASC, ti.id ASC LIMIT 1) AS return_image_file_name,
        (SELECT sort_order FROM transaction_images ti WHERE ti.transaction_id = t.id AND ti.type = 2
            ORDER BY ti.sort_order ASC, ti.id ASC LIMIT 1) AS return_image_sort_order,
        (t.returned_date IS NULL AND t.end_transaction_plan < NOW()) AS is_overdue ';

    public function search(string $deviceQ, string $borrowerQ, ?bool $overdue, array $pagination): array
    {
        [$where, $params] = $this->conditions($deviceQ, $borrowerQ, $overdue);

        $count = $this->db->prepare('SELECT COUNT(*) ' . self::BASE . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $statement = $this->db->prepare(self::SELECT . ' ' . self::BASE . $where
            . ' ORDER BY t.id DESC LIMIT :limit OFFSET :offset');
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
        $statement = $this->db->prepare(self::SELECT . ' ' . self::BASE . ' WHERE t.id = :id');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $this->normalize($row);
    }

    /**
     * Stream every matching history row in the same filter and sort contract
     * as the paginated list. No LIMIT/OFFSET is added to the export query.
     */
    public function exportRows(string $deviceQ, string $borrowerQ, ?bool $overdue): iterable
    {
        [$where, $params] = $this->conditions($deviceQ, $borrowerQ, $overdue);
        // Execute eagerly so SQL errors remain JSON, before any CSV headers/body.
        // An unbuffered cursor bounds PDO memory as well as PHP row processing.
        $buffered = $this->db->getAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY);
        $this->db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        try {
            $statement = $this->db->prepare(self::SELECT . ' ' . self::BASE . $where
                . ' ORDER BY t.id DESC');
            $statement->execute($params);
        } catch (Throwable $error) {
            $this->db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $buffered);
            throw $error;
        }

        return (function () use ($statement, $buffered): Generator {
            try {
                while (($row = $statement->fetch(PDO::FETCH_ASSOC)) !== false) {
                    yield $this->normalize($row);
                }
            } finally {
                $statement->closeCursor();
                $this->db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $buffered);
            }
        })();
    }

    private function conditions(string $deviceQ, string $borrowerQ, ?bool $overdue): array
    {
        $where = ' WHERE 1';
        $params = [];

        if ($deviceQ !== '') {
            $pattern = '%' . strtr($deviceQ, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $where .= " AND (CONVERT(d.code USING utf8mb4) COLLATE utf8mb4_bin LIKE :device_code ESCAPE '!'"
                . " OR d.name LIKE :device_name ESCAPE '!')";
            $params['device_code'] = strtoupper($pattern);
            $params['device_name'] = $pattern;
        }

        if ($borrowerQ !== '') {
            $pattern = '%' . strtr($borrowerQ, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $where .= " AND (u.name LIKE :borrower_name ESCAPE '!' OR u.email LIKE :borrower_email ESCAPE '!')";
            $params['borrower_name'] = $pattern;
            $params['borrower_email'] = $pattern;
        }

        if ($overdue === true) {
            $where .= ' AND t.returned_date IS NULL AND t.end_transaction_plan < NOW()';
        }

        return [$where, $params];
    }

    private function imageOrNull(?int $id, ?string $fileName, mixed $sortOrder): ?array
    {
        if ($id === null || $fileName === null || !preg_match('/\A[a-zA-Z0-9_-]+\.(?:png|jpe?g|gif)\z/i', $fileName)) {
            return null;
        }
        return [
            'id' => (int) $id,
            'file_name' => (string) $fileName,
            'sort_order' => (int) ($sortOrder ?? 1),
        ];
    }

    private function normalize(array $row): array
    {
        $isOverdue = $row['is_overdue'];
        if (!is_bool($isOverdue)) {
            $isOverdue = (string) $isOverdue === '1';
        }

        return [
            'id' => (int) $row['id'],
            'device' => [
                'id' => (int) $row['device_id'],
                'code' => (string) $row['device_code'],
                'name' => (string) $row['device_name'],
            ],
            'user' => [
                'id' => (int) $row['user_id'],
                'email' => (string) $row['user_email'],
                'name' => (string) $row['user_name'],
            ],
            'classroom' => [
                'id' => (int) $row['classroom_id'],
                'name' => (string) $row['classroom_name'],
                'building' => (string) $row['classroom_building'],
            ],
            'start_transaction_plan' => (string) $row['start_transaction_plan'],
            'end_transaction_plan' => (string) $row['end_transaction_plan'],
            'borrow_note' => (string) $row['borrow_note'],
            'returned_date' => $row['returned_date'] === null ? null : (string) $row['returned_date'],
            'return_note' => $row['return_note'] === null ? null : (string) $row['return_note'],
            'borrow_image' => $this->imageOrNull($row['borrow_image_id'] ?? null, $row['borrow_image_file_name'] ?? null, $row['borrow_image_sort_order'] ?? null),
            'return_image' => $this->imageOrNull($row['return_image_id'] ?? null, $row['return_image_file_name'] ?? null, $row['return_image_sort_order'] ?? null),
            'borrow_image_count' => (int) ($row['borrow_image_count'] ?? 0),
            'return_image_count' => (int) ($row['return_image_count'] ?? 0),
            'is_overdue' => $isOverdue,
        ];
    }
}
