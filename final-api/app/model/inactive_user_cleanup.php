<?php
declare(strict_types=1);

/*
 * Exception representing a cleanup batch failure with an explicit transaction outcome
 * so callers never misreport an unacknowledged COMMIT as a confirmed rollback.
 */
class InactiveUserCleanupException extends RuntimeException
{
    public readonly string $reasonCode;
    public readonly string $outcome;
    public readonly int $deletedCount;

    public function __construct(
        string $reasonCode,
        string $outcome,
        int $deletedCount = 0,
        ?Throwable $previous = null
    ) {
        $this->reasonCode = $reasonCode;
        $this->outcome = $outcome;
        $this->deletedCount = $deletedCount;
        parent::__construct($reasonCode, 0, $previous);
    }
}

/*
 * Database and avatar-cleanup model for T5-A02 (deleting unactivated users older than 24 hours).
 * Strictly receives PDO, never reads HTTP superglobals, and never disables foreign key constraints.
 */
class InactiveUserCleanupModel
{
    private const AVATAR_FILENAME_PATTERN = '/^[a-f0-9]{32}\.(?:jpg|jpeg|png|gif)$/D';

    private PDO $db;
    private string $avatarDirectory;

    public function __construct(PDO $db, ?string $avatarDirectory = null)
    {
        $this->db = $db;
        $this->avatarDirectory = $avatarDirectory ?? dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'web' . DIRECTORY_SEPARATOR . 'avatar';
    }

    /*
     * Execute one atomic cleanup cycle guarded by a database-scoped advisory overlap lock.
     */
    public function run(?callable $commitTransaction = null, ?callable $unlinkFile = null): array
    {
        $this->prepareDatabaseSession();
        $lockName = $this->buildLockName();
        $this->acquireOverlapLock($lockName);

        try {
            $deletion = $this->deleteExpiredUsersTransactionally($commitTransaction);
            try {
                $cleanup = $this->cleanupDeletedAvatars($deletion['deleted_avatars'], $unlinkFile);
            } catch (Throwable $exception) {
                // COMMIT was acknowledged. A later reference-read failure must never
                // be reported as an aborted/rolled-back deletion; preserve remaining files.
                throw new InactiveUserCleanupException(
                    'post_commit_cleanup_failed', 'committed', $deletion['deleted_count'], $exception
                );
            }

            return [
                'outcome' => 'committed',
                'deleted_count' => $deletion['deleted_count'],
                'deleted_ids' => $deletion['deleted_ids'],
                'removed_avatars' => $cleanup['removed_avatars'],
                'skipped_shared_avatars' => $cleanup['skipped_shared_avatars'],
                'failed_avatar_cleanups' => $cleanup['failed_avatar_cleanups'],
            ];
        } finally {
            $this->releaseOverlapLockSafely($lockName);
        }
    }

    /*
     * Configure the database session to UTC+7 and READ COMMITTED to prevent gap-lock contention.
     */
    private function prepareDatabaseSession(): void
    {
        $this->db->exec("SET time_zone = '+07:00'");
        $this->db->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
    }

    /*
     * Derive a deterministic MySQL GET_LOCK identifier scoped to the active database name.
     */
    public function buildLockName(): string
    {
        $databaseName = (string) $this->db->query('SELECT DATABASE()')->fetchColumn();

        // MySQL limits advisory lock identifiers to 64 characters (MariaDB is
        // more permissive). 26-character prefix + 32-character digest = 58.
        return 'no1_delete_inactive_users:' . substr(sha1($databaseName), 0, 32);
    }

    /*
     * Acquire a non-blocking advisory lock so overlapping batch executions do not race each other.
     */
    private function acquireOverlapLock(string $lockName): void
    {
        $statement = $this->db->prepare('SELECT GET_LOCK(:lock_name, 0)');
        $statement->execute(['lock_name' => $lockName]);
        $acquired = $statement->fetchColumn();

        if ((string) $acquired !== '1') {
            throw new InactiveUserCleanupException('overlap_lock_busy', 'not_started', 0);
        }
    }

    /*
     * Release the advisory lock best-effort without masking any primary exception.
     */
    private function releaseOverlapLockSafely(string $lockName): void
    {
        try {
            $statement = $this->db->prepare('SELECT RELEASE_LOCK(:lock_name)');
            $statement->execute(['lock_name' => $lockName]);
        } catch (Throwable) {
            // Best-effort release: MySQL releases session locks automatically when the connection closes.
        }
    }

    /*
     * Lock expired unactivated user rows, delete only verified matching rows, and track commit outcome.
     */
    private function deleteExpiredUsersTransactionally(?callable $commitTransaction): array
    {
        $this->db->beginTransaction();

        try {
            $candidates = $this->fetchExpiredUserCandidatesForUpdate();
            $deletedIds = [];
            $deletedAvatars = [];

            foreach ($candidates as $candidate) {
                $userId = (int) $candidate['id'];
                if ($this->deleteSingleExpiredUser($userId)) {
                    $deletedIds[] = $userId;
                    $avatar = (string) ($candidate['avatar'] ?? '');
                    if ($avatar !== '') {
                        $deletedAvatars[] = $avatar;
                    }
                }
            }

            $this->commitTransactionSafely($commitTransaction);

            return [
                'deleted_count' => count($deletedIds),
                'deleted_ids' => $deletedIds,
                'deleted_avatars' => $deletedAvatars,
            ];
        } catch (InactiveUserCleanupException $exception) {
            throw $exception;
        } catch (PDOException $exception) {
            $rolledBack = $this->rollbackSafely();
            $reasonCode = $this->classifyPdoFailure($exception);
            $outcome = $rolledBack ? 'rolled_back' : 'unknown';

            throw new InactiveUserCleanupException($reasonCode, $outcome, 0, $exception);
        } catch (Throwable $exception) {
            $rolledBack = $this->rollbackSafely();
            $outcome = $rolledBack ? 'rolled_back' : 'unknown';

            throw new InactiveUserCleanupException('unexpected_error', $outcome, 0, $exception);
        }
    }

    /*
     * Read and lock candidate rows in deterministic primary-key order to coordinate with T4 activation/reregister.
     */
    private function fetchExpiredUserCandidatesForUpdate(): array
    {
        $statement = $this->db->query(
            'SELECT id, avatar '
            . 'FROM users '
            . 'WHERE status = 0 AND created < NOW() - INTERVAL 1 DAY '
            . 'ORDER BY id ASC '
            . 'FOR UPDATE'
        );

        $rows = $statement->fetchAll();

        return is_array($rows) ? $rows : [];
    }

    /*
     * Delete one locked candidate while re-asserting both status = 0 and the strict 24-hour age condition.
     */
    private function deleteSingleExpiredUser(int $userId): bool
    {
        $statement = $this->db->prepare(
            'DELETE FROM users '
            . 'WHERE id = :id AND status = 0 AND created < NOW() - INTERVAL 1 DAY'
        );
        $statement->execute(['id' => $userId]);

        return $statement->rowCount() === 1;
    }

    /*
     * Commit the active transaction and distinguish a confirmed rollback from an unknown commit outcome.
     */
    private function commitTransactionSafely(?callable $commitTransaction): void
    {
        try {
            $committed = $commitTransaction !== null
                ? (bool) $commitTransaction($this->db)
                : $this->db->commit();

            if (!$committed) {
                throw new RuntimeException('Database commit returned false.');
            }
        } catch (Throwable $commitException) {
            $rolledBack = $this->rollbackSafely();
            $outcome = $rolledBack ? 'rolled_back' : 'unknown';

            throw new InactiveUserCleanupException('commit_failed', $outcome, 0, $commitException);
        }
    }

    /*
     * Attempt to roll back an active transaction; return true only when rollback is confirmed.
     */
    private function rollbackSafely(): bool
    {
        try {
            if ($this->db->inTransaction()) {
                return $this->db->rollBack();
            }
        } catch (Throwable) {
            return false;
        }

        return false;
    }

    /*
     * Map a PDOException driver code to a secret-free operational reason code.
     */
    private function classifyPdoFailure(PDOException $exception): string
    {
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);

        if ($driverCode === 1451) {
            return 'fk_constraint_violation';
        }

        if (in_array($driverCode, [1205, 1213], true)) {
            return 'lock_conflict';
        }

        return 'db_error';
    }

    /*
     * Remove unreferenced generated avatar files strictly after database commit confirmation.
     */
    private function cleanupDeletedAvatars(array $avatars, ?callable $unlinkFile): array
    {
        $removedAvatars = [];
        $skippedSharedAvatars = [];
        $failedAvatarCleanups = [];

        foreach (array_values(array_unique($avatars)) as $filename) {
            if (!$this->isGeneratedAvatarFilename($filename)) {
                continue;
            }

            if ($this->avatarIsReferenced($filename)) {
                $skippedSharedAvatars[] = $filename;
                continue;
            }

            if ($this->removeAvatarFile($filename, $unlinkFile)) {
                $removedAvatars[] = $filename;
            } else {
                $failedAvatarCleanups[] = $filename;
                error_log('[no1-inactive-cleanup] avatar_cleanup_failed file=' . $filename);
            }
        }

        return [
            'removed_avatars' => $removedAvatars,
            'skipped_shared_avatars' => $skippedSharedAvatars,
            'failed_avatar_cleanups' => $failedAvatarCleanups,
        ];
    }

    /*
     * Allow filesystem deletion strictly for safe 32-hex uploaded filenames (protects seed-*.png and traversal).
     */
    public function isGeneratedAvatarFilename(string $filename): bool
    {
        return preg_match(self::AVATAR_FILENAME_PATTERN, $filename) === 1;
    }

    /*
     * Check whether an avatar filename is still referenced by any remaining user or classroom record.
     */
    public function avatarIsReferenced(string $filename): bool
    {
        $statement = $this->db->prepare(
            'SELECT EXISTS('
            . 'SELECT 1 FROM users WHERE avatar = :user_avatar '
            . 'UNION ALL '
            . 'SELECT 1 FROM classrooms WHERE avatar = :classroom_avatar'
            . ')'
        );
        $statement->execute([
            'user_avatar' => $filename,
            'classroom_avatar' => $filename,
        ]);

        return (int) $statement->fetchColumn() === 1;
    }

    /*
     * Delete one validated avatar file from disk; return true when absent or removed, false on failure.
     */
    private function removeAvatarFile(string $filename, ?callable $unlinkFile): bool
    {
        $targetPath = rtrim($this->avatarDirectory, '/\\') . DIRECTORY_SEPARATOR . $filename;

        if ($unlinkFile !== null) {
            try {
                return (bool) $unlinkFile($targetPath, $filename);
            } catch (Throwable) {
                return false;
            }
        }

        if (!is_file($targetPath)) {
            return true;
        }

        return @unlink($targetPath);
    }
}
