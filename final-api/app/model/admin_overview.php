<?php
declare(strict_types=1);

/** Read-only Admin Home projection; never join image tables into counts. */
class AdminOverviewModel
{
    public function __construct(private PDO $db)
    {
    }

    public function overview(): array
    {
        // A single MVCC snapshot and DB clock keep cards/list consistent even at midnight.
        // This endpoint owns its transaction; no write locks or schema changes are needed.
        $this->db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $this->db->beginTransaction();
        try {
            $now = (string) $this->db->query('SELECT NOW()')->fetchColumn();
            $day = substr($now, 0, 10) . ' 00:00:00';
            $tomorrow = (new DateTimeImmutable($day, new DateTimeZone('+07:00')))
                ->modify('+1 day')->format('Y-m-d H:i:s');
            $summary = $this->db->prepare('SELECT
                (SELECT COUNT(*) FROM devices) AS devices_total,
                (SELECT COUNT(*) FROM devices WHERE available_flag = 1) AS devices_available,
                (SELECT COUNT(*) FROM devices WHERE available_flag = 0) AS devices_broken,
                (SELECT COUNT(*) FROM transactions WHERE returned_date IS NULL) AS open_loans,
                (SELECT COUNT(*) FROM transactions WHERE returned_date IS NULL
                    AND end_transaction_plan < :now) AS overdue_loans,
                (SELECT COUNT(*) FROM transactions WHERE created >= :day
                    AND created < :tomorrow) AS loans_today');
            $summary->execute(['now' => $now, 'day' => $day, 'tomorrow' => $tomorrow]);
            $counts = array_map(static fn ($value): int => (int) $value, $summary->fetch(PDO::FETCH_ASSOC));

            $list = $this->db->prepare('SELECT t.id, d.code AS device_code, d.name AS device_name,
                u.name AS user_name, c.name AS classroom_name, c.building AS classroom_building,
                t.end_transaction_plan, TIMESTAMPDIFF(SECOND, t.end_transaction_plan, :clock) AS overdue_seconds
                FROM transactions t
                JOIN devices d ON d.id = t.device_id
                JOIN users u ON u.id = t.user_id
                JOIN classrooms c ON c.id = t.classroom_id
                WHERE t.returned_date IS NULL AND t.end_transaction_plan < :cutoff
                ORDER BY t.end_transaction_plan ASC, t.id ASC LIMIT 5');
            $list->execute(['clock' => $now, 'cutoff' => $now]);
            $items = array_map(static fn (array $row): array => [
                'id' => (int) $row['id'],
                'device' => ['code' => (string) $row['device_code'], 'name' => (string) $row['device_name']],
                'user' => ['name' => (string) $row['user_name']],
                'classroom' => ['name' => (string) $row['classroom_name'], 'building' => (string) $row['classroom_building']],
                'end_transaction_plan' => (string) $row['end_transaction_plan'],
                'overdue_seconds' => (int) $row['overdue_seconds'],
            ], $list->fetchAll(PDO::FETCH_ASSOC));
            $this->db->commit();
            return ['generated_at' => $now, 'timezone' => '+07:00', 'summary' => $counts, 'overdue_items' => $items];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }
}
