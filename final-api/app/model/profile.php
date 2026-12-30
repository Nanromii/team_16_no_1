<?php
declare(strict_types=1);

/*
 * Structured exception carrying whether rolling back a newly saved avatar file is provably safe.
 */
class ProfileWriteException extends ApiException
{
    public bool $avatarCleanupSafe;
    public bool $outcomeUnknown;

    public function __construct(
        int $status,
        string $message,
        bool $avatarCleanupSafe,
        bool $outcomeUnknown = false,
        array $errors = []
    ) {
        parent::__construct($status, $message, $errors);
        $this->avatarCleanupSafe = $avatarCleanupSafe;
        $this->outcomeUnknown = $outcomeUnknown;
    }
}

/*
 * Database access layer for No15 user self-profile reading, profile updating, and password changing.
 * Strictly receives PDO, never reads HTTP superglobals, never emits JSON, and never uses SELECT *.
 */
class ProfileModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /*
     * Fetch the active authenticated user's public self-profile fields without any secrets or tokens.
     */
    public function findActiveProfileById(int $userId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT email, name, avatar, introduction '
            . 'FROM users '
            . 'WHERE id = :id AND status = 1 '
            . 'LIMIT 1'
        );
        $statement->execute(['id' => $userId]);
        $row = $statement->fetch();

        return $row === false ? null : $this->normalizePublicProfile($row);
    }

    /*
     * Check whether an avatar file name is still referenced by any user or classroom record.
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
     * Lock the active user row, save any optional new avatar, update allowed profile columns,
     * read the updated projection before commit, and track commit/rollback outcome explicitly.
     */
    public function updateProfileAtomically(
        int $userId,
        array $data,
        ?callable $saveAvatar = null,
        ?callable $commitTransaction = null
    ): array {
        $writeOutcome = 'not_started';
        $savedAvatar = '';
        $oldAvatar = '';

        $this->db->beginTransaction();
        $writeOutcome = 'active';

        try {
            $lockStatement = $this->db->prepare(
                'SELECT id, email, name, avatar, introduction, status '
                . 'FROM users '
                . 'WHERE id = :id '
                . 'FOR UPDATE'
            );
            $lockStatement->execute(['id' => $userId]);
            $current = $lockStatement->fetch();

            if ($current === false || (int) $current['status'] !== 1) {
                $rolledBack = $this->rollbackConfirmed();
                $writeOutcome = $rolledBack ? 'rolled_back' : 'unknown';
                if (!$rolledBack) {
                    throw $this->buildUnknownOutcomeException();
                }
                throw new ProfileWriteException(
                    403,
                    'Tài khoản không còn hoạt động. Vui lòng đăng nhập lại.',
                    true
                );
            }

            $oldAvatar = (string) $current['avatar'];
            $targetAvatar = $oldAvatar;

            if ($saveAvatar !== null) {
                $savedAvatar = (string) $saveAvatar();
                $targetAvatar = $savedAvatar;
            }

            $updateStatement = $this->db->prepare(
                'UPDATE users '
                . 'SET name = :name, introduction = :introduction, avatar = :avatar '
                . 'WHERE id = :id AND status = 1'
            );
            $updateStatement->execute([
                'name' => $data['name'],
                'introduction' => $data['introduction'],
                'avatar' => $targetAvatar,
                'id' => $userId,
            ]);

            // Read public projection before COMMIT so a post-commit read failure can never look like rollback.
            $freshProfile = $this->findActiveProfileById($userId);
            if ($freshProfile === null) {
                $rolledBack = $this->rollbackConfirmed();
                $writeOutcome = $rolledBack ? 'rolled_back' : 'unknown';
                if (!$rolledBack) {
                    throw $this->buildUnknownOutcomeException();
                }
                throw new ProfileWriteException(
                    403,
                    'Tài khoản không còn hoạt động. Vui lòng đăng nhập lại.',
                    true
                );
            }

            // Once COMMIT is attempted without acknowledgement, the outcome is permanently unknown.
            $writeOutcome = 'unknown';
            $committed = $commitTransaction !== null
                ? (bool) $commitTransaction()
                : $this->db->commit();

            if (!$committed) {
                throw new RuntimeException('Database commit returned false.');
            }

            $writeOutcome = 'committed';

            return [
                'profile' => $freshProfile,
                'saved_avatar' => $savedAvatar,
                'replaced_old_avatar' => ($savedAvatar !== '' && $oldAvatar !== '' && $oldAvatar !== $savedAvatar)
                    ? $oldAvatar
                    : '',
            ];
        } catch (ProfileWriteException $exception) {
            throw $exception;
        } catch (PDOException $exception) {
            if ($writeOutcome === 'unknown') {
                $this->rollbackBestEffort();
                error_log(sprintf(
                    '[no1-profile] write_outcome_unknown user_id=%d saved_avatar=%s reason=%s',
                    $userId,
                    $savedAvatar !== '' ? $savedAvatar : 'none',
                    $exception->getMessage()
                ));
                throw $this->buildUnknownOutcomeException();
            }

            $driverCode = (int) ($exception->errorInfo[1] ?? 0);
            $rolledBack = $driverCode === 1213 ? $this->confirmAfterDeadlock() : $this->rollbackConfirmed();

            if (!$rolledBack) {
                error_log(sprintf(
                    '[no1-profile] rollback_unconfirmed user_id=%d saved_avatar=%s',
                    $userId,
                    $savedAvatar !== '' ? $savedAvatar : 'none'
                ));
                throw $this->buildUnknownOutcomeException();
            }

            if (in_array($driverCode, [1205, 1213], true)) {
                throw new ProfileWriteException(
                    409,
                    'Hồ sơ đang được cập nhật đồng thời. Vui lòng tải lại và thử lại.',
                    true
                );
            }

            error_log('[no1-profile] update failed with confirmed rollback: ' . $exception->getMessage());
            throw new ProfileWriteException(
                500,
                'Không thể cập nhật hồ sơ. Vui lòng thử lại sau.',
                true
            );
        } catch (Throwable $exception) {
            if ($writeOutcome === 'unknown') {
                $this->rollbackBestEffort();
                error_log(sprintf(
                    '[no1-profile] write_outcome_unknown user_id=%d saved_avatar=%s reason=%s',
                    $userId,
                    $savedAvatar !== '' ? $savedAvatar : 'none',
                    $exception->getMessage()
                ));
                throw $this->buildUnknownOutcomeException();
            }

            $rolledBack = $this->rollbackConfirmed();
            if (!$rolledBack) {
                throw $this->buildUnknownOutcomeException();
            }

            if ($exception instanceof ApiException) {
                throw new ProfileWriteException(
                    $exception->status,
                    $exception->getMessage(),
                    true,
                    false,
                    $exception->errors
                );
            }

            error_log('[no1-profile] unexpected update error with confirmed rollback: ' . $exception->getMessage());
            throw new ProfileWriteException(
                500,
                'Không thể cập nhật hồ sơ. Vui lòng thử lại sau.',
                true
            );
        }
    }

    /*
     * Verify the active user's current password under a FOR UPDATE lock, reject reusing the current password,
     * hash the new password with Argon2id (supporting >72-byte Unicode passwords without silent truncation),
     * and commit atomically.
     */
    public function changePasswordAtomically(
        int $userId,
        string $currentPassword,
        string $newPassword,
        ?callable $commitTransaction = null
    ): void {
        if (!defined('PASSWORD_ARGON2ID') || !in_array('argon2id', password_algos(), true)) {
            throw new ApiException(500, 'Máy chủ chưa hỗ trợ thuật toán băm mật khẩu Argon2id.');
        }

        $writeOutcome = 'not_started';
        $this->db->beginTransaction();
        $writeOutcome = 'active';

        try {
            $lockStatement = $this->db->prepare(
                'SELECT id, password, status '
                . 'FROM users '
                . 'WHERE id = :id '
                . 'FOR UPDATE'
            );
            $lockStatement->execute(['id' => $userId]);
            $row = $lockStatement->fetch();

            if ($row === false || (int) $row['status'] !== 1) {
                $this->rollbackBestEffort();
                throw new ApiException(403, 'Tài khoản không còn hoạt động. Vui lòng đăng nhập lại.');
            }

            $storedHash = (string) $row['password'];

            if (!password_verify($currentPassword, $storedHash)) {
                $this->rollbackBestEffort();
                throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', [
                    'current_password' => 'Mật khẩu hiện tại không đúng.',
                ]);
            }

            if ($newPassword === $currentPassword || password_verify($newPassword, $storedHash)) {
                $this->rollbackBestEffort();
                throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', [
                    'password' => 'Mật khẩu mới phải khác mật khẩu hiện tại.',
                ]);
            }

            $newHash = password_hash($newPassword, PASSWORD_ARGON2ID);
            $updateStatement = $this->db->prepare(
                'UPDATE users '
                . 'SET password = :password '
                . 'WHERE id = :id AND status = 1'
            );
            $updateStatement->execute([
                'password' => $newHash,
                'id' => $userId,
            ]);

            $writeOutcome = 'unknown';
            $committed = $commitTransaction !== null
                ? (bool) $commitTransaction()
                : $this->db->commit();

            if (!$committed) {
                throw new RuntimeException('Database commit returned false.');
            }

            $writeOutcome = 'committed';
        } catch (ApiException $exception) {
            $this->rollbackBestEffort();
            throw $exception;
        } catch (PDOException $exception) {
            $this->rollbackBestEffort();
            $driverCode = (int) ($exception->errorInfo[1] ?? 0);

            if ($writeOutcome !== 'unknown' && in_array($driverCode, [1205, 1213], true)) {
                throw new ApiException(409, 'Tài khoản đang được xử lý đồng thời. Vui lòng thử lại.');
            }

            error_log(sprintf('[no1-change-password] user_id=%d outcome=%s', $userId, $writeOutcome));
            throw new ApiException(500, 'Không thể xác nhận kết quả đổi mật khẩu. Vui lòng kiểm tra lại phiên đăng nhập.');
        } catch (Throwable $exception) {
            $this->rollbackBestEffort();
            error_log(sprintf('[no1-change-password] user_id=%d outcome=%s', $userId, $writeOutcome));
            throw new ApiException(500, 'Không thể xác nhận kết quả đổi mật khẩu. Vui lòng kiểm tra lại phiên đăng nhập.');
        }
    }

    /*
     * Attempt to roll back an active transaction and return true only when rollback is positively confirmed.
     */
    private function rollbackConfirmed(): bool
    {
        if (!$this->db->inTransaction()) {
            return false;
        }

        try {
            return $this->db->rollBack();
        } catch (Throwable $rollbackException) {
            error_log('[no1-profile] rollback failed: ' . $rollbackException->getMessage());
            return false;
        }
    }

    /*
     * Confirm rollback state after MySQL/MariaDB deadlock error 1213 (which automatically rolls back the transaction).
     */
    private function confirmAfterDeadlock(): bool
    {
        if (!$this->db->inTransaction()) {
            return true;
        }

        return $this->rollbackConfirmed();
    }

    /*
     * Best-effort rollback used only when the outcome is already known to be aborted or unknown.
     */
    private function rollbackBestEffort(): void
    {
        if ($this->db->inTransaction()) {
            try {
                $this->db->rollBack();
            } catch (Throwable $rollbackException) {
                error_log('[no1-profile] best-effort rollback failed: ' . $rollbackException->getMessage());
            }
        }
    }

    /*
     * Construct a safe HTTP 500 exception signaling that file cleanup must NOT remove the newly uploaded file.
     */
    private function buildUnknownOutcomeException(): ProfileWriteException
    {
        return new ProfileWriteException(
            500,
            'Không thể xác nhận kết quả cập nhật hồ sơ. Vui lòng tải lại trang để kiểm tra dữ liệu trước khi thử lại.',
            false,
            true
        );
    }

    /*
     * Normalize one profile database row into the contracted public JSON shape.
     */
    private function normalizePublicProfile(array $row): array
    {
        return [
            'email' => (string) $row['email'],
            'name' => (string) $row['name'],
            'avatar' => (string) $row['avatar'],
            'introduction' => (string) $row['introduction'],
        ];
    }
}
