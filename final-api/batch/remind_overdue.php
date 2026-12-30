<?php
declare(strict_types=1);

// Guard BEFORE loading DB/config or creating directories, including CGI SAPIs.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

date_default_timezone_set('Asia/Ho_Chi_Minh');
require_once __DIR__ . '/../app/common/db.php';
require_once __DIR__ . '/../app/model/overdue_reminder.php';

$args = array_slice($argv, 1);
if ($args === ['--help']) {
    echo "Usage: php batch/remind_overdue.php [--dry-run|--send]\nDefault: --dry-run (no SMTP/marker). --send requires NO1_REMINDER_STATE_DIR and NO1_REMINDER_ALLOWED_RECIPIENTS.\n";
    exit(0);
}
if ($args !== [] && $args !== ['--dry-run'] && $args !== ['--send']) {
    fwrite(STDERR, "ERROR invalid_arguments; use --help\n");
    exit(64);
}
$log = null;
$phase = 'log_setup';
try {
    $logDir = __DIR__ . '/log';
    if (!is_dir($logDir) && !@mkdir($logDir, 0700, true) && !is_dir($logDir)) throw new RuntimeException('log_directory_failed');
    $log = static function (string $message) use ($logDir): void {
        $line = date('Y-m-d H:i:s') . '  ' . $message . PHP_EOL;
        if (@file_put_contents($logDir . '/remind_overdue.log', $line, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('log_write_failed');
        }
        fwrite(STDOUT, $line);
    };
    $send = $args === ['--send'];
    $phase = 'db_connection';
    $pdo = db();
    $journal = null; $allowlist = []; $config = null;
    if ($send) {
        $phase = 'state_directory';
        $configuredDirectory = getenv('NO1_REMINDER_STATE_DIR') ?: '';
        $directory = $configuredDirectory !== '' ? realpath($configuredDirectory) : false;
        $webroot = realpath(__DIR__ . '/..');
        $normalize = static fn(string $path): string => strtolower(str_replace('\\', '/', rtrim($path, '/\\')));
        if (!$directory || !is_dir($directory) || !is_writable($directory)
            || $normalize($directory) === $normalize($webroot)
            || str_starts_with($normalize($directory) . '/', $normalize($webroot) . '/')) {
            throw new RuntimeException('state_directory_must_be_private_outside_webroot');
        }
        $phase = 'recipient_allowlist';
        foreach (explode(',', getenv('NO1_REMINDER_ALLOWED_RECIPIENTS') ?: '') as $recipient) {
            $allowlist[] = strtolower(mail_validate_email_address(trim($recipient), 'allowed_recipient'));
        }
        $phase = 'smtp_config';
        $config = mail_validate_config(mail_load_config());
        $journal = new ReminderJournal($directory, OverdueReminder::scope($pdo));
    }
    $phase = 'batch_db_or_journal';
    $result = (new OverdueReminder($pdo, $log, $journal))->run($send, $allowlist, $config);
    exit($result['exit']);
} catch (Throwable) {
    $message = 'ERROR fatal reason=' . $phase . '; no_automatic_retry; reconcile_pending_before_rerun';
    try { if ($log) $log($message); } catch (Throwable) { /* STDERR remains available if disk logging fails. */ }
    fwrite(STDERR, date('Y-m-d H:i:s') . '  ' . $message . PHP_EOL);
    exit(1);
}
