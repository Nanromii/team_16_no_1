<?php
declare(strict_types=1);

/** Read-only consistent snapshot. SQL NOW()/CURDATE() share the configured UTC+7. */
class DashboardModel
{
    public function __construct(private PDO $db) {}
    public function today(): array
    {
        $this->db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $this->db->beginTransaction();
        try {
            $counts = $this->db->query('SELECT NOW() AS as_of, '
                . '(SELECT COUNT(*) FROM devices WHERE available_flag=1) AS available_devices, '
                . '(SELECT COUNT(*) FROM devices WHERE available_flag=0) AS broken_devices, '
                . '(SELECT COUNT(*) FROM transactions WHERE returned_date IS NULL) AS borrowed, '
                . '(SELECT COUNT(*) FROM transactions WHERE returned_date IS NULL AND end_transaction_plan<NOW()) AS overdue, '
                . '(SELECT COUNT(*) FROM transactions WHERE created>=CURDATE() AND created<CURDATE()+INTERVAL 1 DAY) AS borrowed_today')->fetch();
            // Use the same as_of instant even if the next statement crosses a second/day boundary.
            $statement = $this->db->prepare('SELECT t.id AS transaction_id,d.code AS device_code,d.name AS device_name,'
                . 'u.name AS borrower_name,c.name AS classroom_name,t.end_transaction_plan,'
                . 'TIMESTAMPDIFF(SECOND,t.end_transaction_plan,?) AS overdue_seconds '
                . 'FROM transactions t JOIN devices d ON d.id=t.device_id JOIN users u ON u.id=t.user_id '
                . 'JOIN classrooms c ON c.id=t.classroom_id '
                . 'WHERE t.returned_date IS NULL AND t.end_transaction_plan<? '
                . 'ORDER BY t.end_transaction_plan ASC,t.id ASC LIMIT 5');
            $statement->execute([$counts['as_of'], $counts['as_of']]);
            $items = $statement->fetchAll();
            foreach (['available_devices','broken_devices','borrowed','overdue','borrowed_today'] as $key) $counts[$key] = (int) $counts[$key];
            foreach ($items as &$item) {
                $item['transaction_id'] = (int) $item['transaction_id'];
                $item['overdue_seconds'] = (int) $item['overdue_seconds'];
            }
            unset($item);
            if (!$this->db->commit()) throw new RuntimeException('commit failed');
            return $counts + ['items' => $items];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}
