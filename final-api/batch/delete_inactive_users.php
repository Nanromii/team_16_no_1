<?php
declare(strict_types=1);

// Reject every non-CLI execution (including CGI/HTTP SAPI) before loading DB or touching the filesystem.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

date_default_timezone_set('Asia/Ho_Chi_Minh');

/*
 * Parse CLI arguments strictly; accept zero arguments or --help only.
 */
function inactive_cleanup_parse_cli_args(array $argv): string
{
    $args = array_slice($argv, 1);

    if ($args === []) {
        return 'run';
    }

    if ($args === ['--help']) {
        return 'help';
    }

    throw new InvalidArgumentException('Invalid CLI arguments; use --help.');
}

/*
 * Return plain-text usage instructions for --help.
 */
function inactive_cleanup_usage_text(): string
{
    return "Usage: php final-api/batch/delete_inactive_users.php [--help]\n"
        . "Deletes unactivated users (status = 0 AND created < NOW() - INTERVAL 1 DAY, UTC+7)\n"
        . "and removes unreferenced uploaded avatar files after commit confirmation.\n"
        . "Log file: final-api/batch/log/delete_inactive_users.log\n";
}

/*
 * Ensure the batch log directory exists and return the absolute path to delete_inactive_users.log.
 */
function inactive_cleanup_prepare_log_path(string $batchDir): string
{
    $logDir = rtrim($batchDir, '/\\') . DIRECTORY_SEPARATOR . 'log';

    if (!is_dir($logDir) && !@mkdir($logDir, 0700, true) && !is_dir($logDir)) {
        throw new RuntimeException('log_directory_failed');
    }

    $logPath = $logDir . DIRECTORY_SEPARATOR . 'delete_inactive_users.log';
    // Fail before deleting anything when the audit destination is already unusable.
    $handle = @fopen($logPath, 'ab');
    if ($handle === false) {
        throw new RuntimeException('log_open_failed');
    }
    fclose($handle);

    return $logPath;
}

/*
 * Append one UTC+7 timestamped log line safely using exclusive file locking.
 */
function inactive_cleanup_append_log(string $logPath, string $message): string
{
    $line = date('Y-m-d H:i:s') . '  ' . $message . PHP_EOL;

    if (@file_put_contents($logPath, $line, FILE_APPEND | LOCK_EX) === false) {
        throw new RuntimeException('log_write_failed');
    }

    return $line;
}

/*
 * Build the specification-compliant log line for a committed cleanup run.
 */
function inactive_cleanup_format_success_message(array $result): string
{
    $deletedCount = (int) ($result['deleted_count'] ?? 0);
    $pendingCleanups = is_array($result['failed_avatar_cleanups'] ?? null)
        ? count($result['failed_avatar_cleanups'])
        : 0;

    $message = sprintf('deleted %d users', $deletedCount);

    if ($pendingCleanups > 0) {
        $message .= sprintf(' (avatar_cleanup_pending=%d)', $pendingCleanups);
    }

    return $message;
}

/*
 * Build a secret-free ERROR log message preserving exact rollback or unknown commit status.
 */
function inactive_cleanup_format_error_message(Throwable $exception, string $phase): string
{
    if ($exception instanceof InactiveUserCleanupException) {
        $suffix = $exception->outcome === 'unknown' ? ' reconcile_required' : '';

        return sprintf(
            'ERROR reason=%s outcome=%s deleted_count=%d%s',
            $exception->reasonCode,
            $exception->outcome,
            $exception->deletedCount,
            $suffix
        );
    }

    return sprintf('ERROR reason=%s outcome=aborted', $phase);
}

/*
 * Run the CLI lifecycle: parse arguments, execute cleanup, write logs, and return the exit code.
 */
function inactive_cleanup_run_cli(array $argv, string $batchDir): int
{
    try {
        $mode = inactive_cleanup_parse_cli_args($argv);
    } catch (InvalidArgumentException) {
        fwrite(STDERR, "ERROR invalid_arguments; use --help\n");

        return 64;
    }

    if ($mode === 'help') {
        fwrite(STDOUT, inactive_cleanup_usage_text());

        return 0;
    }

    $phase = 'log_setup';
    $logPath = null;

    try {
        $logPath = inactive_cleanup_prepare_log_path($batchDir);
        $phase = 'db_connection';
        require_once dirname($batchDir) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'common' . DIRECTORY_SEPARATOR . 'db.php';
        require_once dirname($batchDir) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'model' . DIRECTORY_SEPARATOR . 'inactive_user_cleanup.php';
        $pdo = db();
        $phase = 'cleanup_execution';
        $avatarDir = dirname($batchDir) . DIRECTORY_SEPARATOR . 'web' . DIRECTORY_SEPARATOR . 'avatar';
        $model = new InactiveUserCleanupModel($pdo, $avatarDir);
        $result = $model->run();

        $phase = 'log_write';
        try {
            $line = inactive_cleanup_append_log($logPath, inactive_cleanup_format_success_message($result));
        } catch (Throwable $exception) {
            throw new InactiveUserCleanupException('log_write_failed', 'committed', $result['deleted_count'], $exception);
        }
        fwrite(STDOUT, $line);

        return 0;
    } catch (Throwable $exception) {
        $errorMessage = inactive_cleanup_format_error_message($exception, $phase);
        error_log('[no1-inactive-cleanup] ' . $errorMessage);

        if ($logPath !== null) {
            try {
                inactive_cleanup_append_log($logPath, $errorMessage);
            } catch (Throwable) {
                // Keep STDERR output available even when disk logging fails.
            }
        }

        fwrite(STDERR, date('Y-m-d H:i:s') . '  ' . $errorMessage . PHP_EOL);

        return 1;
    }
}

exit(inactive_cleanup_run_cli($argv ?? [], __DIR__));
