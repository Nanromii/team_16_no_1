<?php
declare(strict_types=1);

require_once __DIR__ . '/../common/mail.php';

/** Durable, fail-closed attempt journal; not a queue and never an automatic retry. */
final class ReminderJournal
{
    public function __construct(private string $directory, private string $scope) {}

    private function path(int $userId): string
    {
        return $this->directory . DIRECTORY_SEPARATOR . hash('sha256', $this->scope . ':' . $userId) . '.json';
    }

    public function pending(int $userId): bool { return file_exists($this->path($userId)); }

    public function begin(int $userId, array $ids, string $at): void
    {
        $handle = @fopen($this->path($userId), 'x+b');
        if ($handle === false) throw new RuntimeException('journal_create_failed');
        try {
            $data = json_encode(['version' => 1, 'user_id' => $userId, 'transaction_ids' => $ids,
                'attempted_at' => $at, 'outcome' => 'pending_reconciliation'], JSON_THROW_ON_ERROR) . "\n";
            if (fwrite($handle, $data) !== strlen($data) || !fflush($handle) || !fsync($handle)) {
                throw new RuntimeException('journal_flush_failed');
            }
        } finally { fclose($handle); }
    }

    public function clear(int $userId): void
    {
        if (!@unlink($this->path($userId))) throw new RuntimeException('journal_clear_failed');
    }
}

/** Keep every dynamic table cell escaped; plain text and HTML carry the same loans. */
function reminder_build_message(array $user, array $loans): array
{
    $to = mail_validate_email_address((string) $user['email'], 'to');
    $name = (string) $user['name'];
    $text = ['Xin chào ' . $name . ',', 'Các thiết bị sau đã quá thời gian trả:'];
    $html = '<!doctype html><html lang="vi"><meta charset="UTF-8"><body><p>Xin chào '
        . mail_escape_html($name) . ',</p><p>Các thiết bị sau đã quá thời gian trả:</p>'
        . '<table><thead><tr><th>Mã thiết bị</th><th>Tên thiết bị</th><th>Phòng học</th><th>Hạn trả (UTC+7)</th><th>Quá hạn bao lâu</th></tr></thead><tbody>';
    foreach ($loans as $loan) {
        $seconds = max(0, (int) $loan['overdue_seconds']);
        $duration = intdiv($seconds, 86400) . ' ngày ' . intdiv($seconds % 86400, 3600) . ' giờ '
            . intdiv($seconds % 3600, 60) . ' phút ' . ($seconds % 60) . ' giây';
        $cells = [(string) $loan['code'], (string) $loan['device_name'],
            (string) $loan['classroom_name'] . ' (' . $loan['building'] . ')',
            (string) $loan['end_transaction_plan'], $duration];
        $text[] = implode(' | ', $cells);
        $html .= '<tr><td>' . implode('</td><td>', array_map('mail_escape_html', $cells)) . '</td></tr>';
    }
    $instruction = 'Vui lòng trả thiết bị (bấm Trả ở màn hình Thiết bị > tìm kiếm) hoặc liên hệ quản trị viên.';
    $text[] = $instruction;
    return ['to' => $to, 'subject' => '[Quản lý mượn trả thiết bị] Nhắc trả thiết bị quá hạn',
        'text' => implode("\n", $text), 'html' => $html . '</tbody></table><p>' . mail_escape_html($instruction) . '</p></body></html>'];
}

/**
 * One connection-scoped MySQL lock serializes all runs on this DB, across hosts.
 * User shared lock + transaction row locks linearize return/status changes before
 * SMTP. Do not lock devices/rooms after user (return locks device first).
 */
final class OverdueReminder
{
    private string $scope;
    private Closure $log;

    public function __construct(private PDO $db, callable $log, private ?ReminderJournal $journal = null)
    {
        $this->log = Closure::fromCallable($log);
        $this->db->exec("SET time_zone = '+07:00'");
        $this->scope = self::scope($db);
    }

    public static function scope(PDO $db): string
    {
        return 'no1:reminder:' . substr(hash('sha256', (string) $db->query('SELECT DATABASE()')->fetchColumn()), 0, 40);
    }

    private function event(string $event, int $userId = 0, array $ids = []): void
    {
        ($this->log)($event . ' user_id=' . $userId . ' transaction_ids=' . implode(',', $ids));
    }

    private function rollback(): void
    {
        if ($this->db->inTransaction() && !$this->db->rollBack()) throw new RuntimeException('rollback_failed');
    }

    /** Dry-run never invokes SMTP, validates live config, or changes a marker/journal. */
    public function run(bool $send = false, array $allowlist = [], ?array $config = null, ?callable $transport = null): array
    {
        $sent = 0; $errors = 0; $eligible = 0;
        if ($this->db->inTransaction()) throw new RuntimeException('connection_already_in_transaction');
        $lock = $this->db->prepare('SELECT GET_LOCK(?, 0)');
        $lock->execute([$this->scope]);
        if ((int) $lock->fetchColumn() !== 1) {
            ($this->log)('ERROR overlap_lock_busy; sent 0 emails');
            return ['sent' => 0, 'errors' => 1, 'eligible' => 0, 'exit' => 3];
        }
        try {
            if ($send && ($this->journal === null || $allowlist === [])) throw new RuntimeException('send_safety_config_missing');
            // No snapshot carried across users or a lock wait.
            $this->db->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
            $users = $this->db->query('SELECT DISTINCT t.user_id FROM transactions t JOIN users u ON u.id=t.user_id
                WHERE u.status=1 AND t.returned_date IS NULL AND t.end_transaction_plan<NOW()
                AND (t.reminded_at IS NULL OR t.reminded_at<NOW()-INTERVAL 1 DAY) ORDER BY t.user_id')->fetchAll(PDO::FETCH_COLUMN);
            foreach ($users as $rawId) {
                $id = (int) $rawId; $ids = []; $attempted = false; $accepted = false;
                try {
                    $this->db->beginTransaction();
                    $userQuery = $this->db->prepare('SELECT id,email,name,status FROM users WHERE id=? LOCK IN SHARE MODE');
                    $userQuery->execute([$id]);
                    $user = $userQuery->fetch(PDO::FETCH_ASSOC);
                    if (!$user || (int) $user['status'] !== 1) { $this->rollback(); continue; }
                    $rows = $this->db->prepare('SELECT id FROM transactions WHERE user_id=? AND returned_date IS NULL
                        AND end_transaction_plan<NOW() AND (reminded_at IS NULL OR reminded_at<NOW()-INTERVAL 1 DAY)
                        ORDER BY id FOR UPDATE');
                    $rows->execute([$id]);
                    $lockedIds = array_map('intval', $rows->fetchAll(PDO::FETCH_COLUMN));
                    if ($lockedIds === []) { $this->rollback(); continue; }
                    // Fresh statement AFTER all waits: recheck due/returned/cooldown.
                    // Metadata is a nonlocking read so lock order stays compatible with BB.
                    $marks = implode(',', array_fill(0, count($lockedIds), '?'));
                    $query = $this->db->prepare("SELECT t.id,t.end_transaction_plan,d.code,d.name AS device_name,
                        c.name AS classroom_name,c.building,TIMESTAMPDIFF(SECOND,t.end_transaction_plan,NOW()) AS overdue_seconds
                        FROM transactions t JOIN devices d ON d.id=t.device_id JOIN classrooms c ON c.id=t.classroom_id
                        WHERE t.id IN ($marks) AND t.user_id=? AND t.returned_date IS NULL AND t.end_transaction_plan<NOW()
                        AND (t.reminded_at IS NULL OR t.reminded_at<NOW()-INTERVAL 1 DAY) ORDER BY t.id");
                    $query->execute([...$lockedIds, $id]);
                    $loans = $query->fetchAll(PDO::FETCH_ASSOC);
                    if ($loans === []) { $this->rollback(); continue; }
                    $ids = array_map('intval', array_column($loans, 'id'));
                    ++$eligible;
                    if (!$send) {
                        $this->event('DRY_RUN eligible loans=' . count($ids), $id, $ids);
                        $this->rollback(); continue;
                    }
                    if ($this->journal->pending($id)) {
                        ++$errors; $this->event('ERROR pending_reconciliation no_resend', $id, $ids);
                        $this->rollback(); continue;
                    }
                    try { $message = reminder_build_message($user, $loans); }
                    catch (MailDeliveryException) {
                        ++$errors; $this->event('ERROR invalid_recipient not_sent', $id, $ids);
                        $this->rollback(); continue;
                    }
                    if (!in_array(strtolower($message['to']), $allowlist, true)) {
                        ++$errors; $this->event('ERROR recipient_not_allowed not_sent', $id, $ids);
                        $this->rollback(); continue;
                    }
                    $this->journal->begin($id, $ids, (string) $this->db->query('SELECT NOW()')->fetchColumn());
                    $this->event('ATTEMPT pending_reconciliation', $id, $ids);
                    $attempted = true;
                    $result = mail_send($message, $config, $transport, 'overdue_reminder');
                    if (!$result['ok']) {
                        $outcome = $result['delivery_outcome'] ?? 'unknown';
                        ++$errors;
                        $this->event('ERROR smtp_' . $outcome . ' code=' . $result['error_code'], $id, $ids);
                        $this->rollback();
                        if (in_array($outcome, ['not_sent', 'rejected'], true)) $this->journal->clear($id);
                        continue;
                    }
                    $accepted = true; ++$sent;
                    $this->event('SMTP accepted marker_pending', $id, $ids);
                    $marks = implode(',', array_fill(0, count($ids), '?'));
                    // Preserve business updated: a reminder must not look like a return/edit.
                    $update = $this->db->prepare("UPDATE transactions SET reminded_at=NOW(),updated=updated WHERE id IN ($marks) AND user_id=?");
                    $update->execute([...$ids, $id]);
                    if ($update->rowCount() !== count($ids)) throw new RuntimeException('marker_count_mismatch');
                    if (!$this->db->commit()) throw new RuntimeException('marker_commit_unacknowledged');
                    $this->journal->clear($id);
                    $this->event('SENT accepted marker_committed', $id, $ids);
                } catch (Throwable $error) {
                    try { $this->rollback(); }
                    catch (Throwable) { $this->event('ERROR rollback_unknown reconcile_pending', $id, $ids); }
                    // No raw exception strings, addresses, config or message bodies in logs.
                    // A DB error is fatal; keep any attempt journal, never blind retry.
                    $this->event('ERROR fatal_db_or_journal outcome=' . ($accepted ? 'accepted_marker_uncertain' : ($attempted ? 'unknown' : 'not_sent')), $id, $ids);
                    throw new RuntimeException('batch_requires_reconciliation', 0, $error);
                }
            }
            ($this->log)(($errors ? 'ERROR partial; ' : '') . "sent $sent emails; eligible $eligible users; errors $errors" . ($send ? '' : '; DRY_RUN'));
            return ['sent' => $sent, 'errors' => $errors, 'eligible' => $eligible, 'exit' => $errors ? 2 : 0];
        } catch (Throwable $error) {
            ($this->log)("ERROR fatal; sent $sent emails; reason=db_or_journal_or_safety_config; reconcile_pending_before_rerun");
            throw $error;
        } finally {
            try {
                $release = $this->db->prepare('SELECT RELEASE_LOCK(?)');
                $release->execute([$this->scope]);
            } catch (Throwable) {
                // A disconnected session releases its lock; preserve the original failure for reconciliation.
            }
        }
    }
}
