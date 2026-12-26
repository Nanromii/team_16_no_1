<?php
declare(strict_types=1);
require_once __DIR__ . '/../common/password.php';

/*
 * Database access layer for No1 forgot-password flagging and No12 admin user management.
 * Strictly receives PDO, never reads HTTP superglobals, never emits JSON, and never uses SELECT *.
 */
class UserModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /*
     * Mark an active user account (status = 1) as requesting a password reset.
     * Repeated requests keep reset_requested = 1 and refresh reset_requested_at only.
     */
    public function requestPasswordResetByEmail(string $email): bool
    {
        $statement = $this->db->prepare(
            'UPDATE users '
            . 'SET reset_requested = 1, reset_requested_at = NOW() '
            . 'WHERE email = :email AND status = 1'
        );
        $statement->execute(['email' => $email]);

        return $statement->rowCount() > 0;
    }

    /*
     * Search and paginate users for No12 admin management sorted by created DESC, id DESC.
     */
    public function search(array $filters, array $pagination): array
    {
        $conditions = [];
        $parameters = [];

        if ($filters['status'] !== null) {
            $conditions[] = 'status = :status';
            $parameters['status'] = [$filters['status'], PDO::PARAM_INT];
        }

        if ($filters['q'] !== '') {
            $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']) . '%';
            $conditions[] = '(email LIKE :keyword_email ESCAPE \'!\' OR name LIKE :keyword_name ESCAPE \'!\')';
            $parameters['keyword_email'] = [$pattern, PDO::PARAM_STR];
            $parameters['keyword_name'] = [$pattern, PDO::PARAM_STR];
        }

        if ($filters['reset_requested'] === 1) {
            $conditions[] = 'reset_requested = 1';
        }

        $whereClause = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $countStatement = $this->db->prepare('SELECT COUNT(*) FROM users' . $whereClause);
        $this->bindParameters($countStatement, $parameters);
        $countStatement->execute();
        $total = (int) $countStatement->fetchColumn();

        $listStatement = $this->db->prepare(
            'SELECT id, email, name, avatar, status, reset_requested, created '
            . 'FROM users'
            . $whereClause
            . ' ORDER BY created DESC, id DESC '
            . 'LIMIT :limit OFFSET :offset'
        );
        $this->bindParameters($listStatement, $parameters);
        $listStatement->bindValue(':limit', $pagination['per_page'], PDO::PARAM_INT);
        $listStatement->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
        $listStatement->execute();

        return [
            'items' => array_map([$this, 'normalizeListItem'], $listStatement->fetchAll()),
            'pagination' => [
                'page' => $pagination['page'],
                'per_page' => $pagination['per_page'],
                'total' => $total,
                'total_pages' => max(1, (int) ceil($total / $pagination['per_page'])),
            ],
        ];
    }

    /*
     * Fetch one public user detail record for admin inspection without any secrets or tokens.
     */
    public function findPublicDetailById(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, email, name, avatar, introduction, status, reset_requested, reset_requested_at, last_login, created '
            . 'FROM users '
            . 'WHERE id = :id '
            . 'LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->normalizeDetailItem($row);
    }

    /*
     * Fetch one compact public user projection for list refresh, status transitions, or delete validation.
     */
    public function findListItemById(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, email, name, avatar, status, reset_requested, created '
            . 'FROM users '
            . 'WHERE id = :id '
            . 'LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->normalizeListItem($row);
    }

    /*
     * Transition a user status atomically (1 -> 2 or 2 -> 1) only when the expected current status still matches.
     */
    public function updateStatusAtomically(int $id, int $expectedCurrentStatus, int $targetStatus): bool
    {
        $statement = $this->db->prepare(
            'UPDATE users '
            . 'SET status = :target_status '
            . 'WHERE id = :id AND status = :expected_status'
        );
        $statement->bindValue(':target_status', $targetStatus, PDO::PARAM_INT);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':expected_status', $expectedCurrentStatus, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() === 1;
    }

    /*
     * Check whether the user currently has any unreturned equipment loan.
     * Supports locking reads inside transactions to prevent stale-snapshot races under REPEATABLE READ.
     */
    public function hasOpenLoan(int $id, bool $lockRead = false): bool
    {
        $sql = 'SELECT EXISTS(SELECT 1 FROM transactions WHERE user_id = :id AND returned_date IS NULL'
            . ($lockRead ? ' LOCK IN SHARE MODE' : '')
            . ')';
        $statement = $this->db->prepare($sql);
        $statement->execute(['id' => $id]);

        return (int) $statement->fetchColumn() === 1;
    }

    /*
     * Check whether the user has any historical loan transaction (open or returned).
     * Supports locking reads inside transactions to prevent stale-snapshot races under REPEATABLE READ.
     */
    public function hasAnyLoanHistory(int $id, bool $lockRead = false): bool
    {
        $sql = 'SELECT EXISTS(SELECT 1 FROM transactions WHERE user_id = :id'
            . ($lockRead ? ' LOCK IN SHARE MODE' : '')
            . ')';
        $statement = $this->db->prepare($sql);
        $statement->execute(['id' => $id]);

        return (int) $statement->fetchColumn() === 1;
    }

    /*
     * Delete one user row by primary key.
     */
    public function deleteById(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM users WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }

    /*
     * Atomically lock the user row, verify zero open or historical loans via locking reads,
     * and delete the account while relying on InnoDB fk_transactions_user (ON DELETE RESTRICT) as a final guard.
     */
    public function deleteUnreferencedUserAtomically(int $id): array
    {
        $this->db->beginTransaction();

        try {
            $lockStatement = $this->db->prepare(
                'SELECT id, email, name, avatar, status, reset_requested, created '
                . 'FROM users '
                . 'WHERE id = :id '
                . 'FOR UPDATE'
            );
            $lockStatement->execute(['id' => $id]);
            $row = $lockStatement->fetch();

            if ($row === false) {
                $this->rollbackSafely();
                throw new ApiException(404, 'Không tìm thấy tài khoản người dùng.');
            }

            if ($this->hasOpenLoan($id, true)) {
                $this->rollbackSafely();
                throw new ApiException(409, 'User đang mượn thiết bị, không thể xóa.');
            }

            if ($this->hasAnyLoanHistory($id, true)) {
                $this->rollbackSafely();
                throw new ApiException(409, 'User đã có lịch sử mượn thiết bị, chỉ được khóa và không thể xóa.');
            }

            if (!$this->deleteById($id)) {
                $this->rollbackSafely();
                throw new ApiException(404, 'Không tìm thấy tài khoản người dùng.');
            }

            $this->db->commit();

            return $this->normalizeListItem($row);
        } catch (PDOException $exception) {
            $this->rollbackSafely();
            $driverCode = (int) ($exception->errorInfo[1] ?? 0);

            if ($driverCode === 1451) {
                throw new ApiException(409, 'User đã có lịch sử mượn thiết bị, chỉ được khóa và không thể xóa.');
            }

            if (in_array($driverCode, [1205, 1213], true)) {
                throw new ApiException(409, 'Tài khoản đang phát sinh giao dịch hoặc đang được xử lý. Vui lòng thử lại.');
            }

            throw $exception;
        } catch (Throwable $exception) {
            $this->rollbackSafely();
            throw $exception;
        }
    }

    /*
     * Check whether an avatar file name is still referenced by any remaining user or classroom record.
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
     * Reset a user's password inside a locked transaction and commit only after the email helper reports success.
     * Rolls back the password hash and reset flag immediately if mail delivery fails or a race conflict occurs.
     * If DB commit fails after mail delivery already succeeded, rolls back safely, logs a secret-free alert,
     * preserves reset_requested = 1 for safe retry, and throws HTTP 500 so the administrator is notified.
     */
    public function resetPasswordWithMailer(
        int $id,
        string $newPassword,
        callable $sendMail,
        ?callable $commitTransaction = null
    ): array {
        $this->db->beginTransaction();

        try {
            $lockStatement = $this->db->prepare(
                'SELECT id, email, name, status, reset_requested '
                . 'FROM users '
                . 'WHERE id = :id '
                . 'FOR UPDATE'
            );
            $lockStatement->execute(['id' => $id]);
            $row = $lockStatement->fetch();

            if ($row === false) {
                $this->rollbackSafely();
                throw new ApiException(404, 'Không tìm thấy tài khoản người dùng.');
            }

            if ((int) $row['reset_requested'] !== 1) {
                $this->rollbackSafely();
                throw new ApiException(409, 'Yêu cầu cấp lại mật khẩu đã được xử lý hoặc không còn hiệu lực.');
            }

            $passwordHash = user_hash_password($newPassword);
            $updateStatement = $this->db->prepare(
                'UPDATE users '
                . 'SET password = :password, reset_requested = 0, reset_requested_at = NULL '
                . 'WHERE id = :id AND reset_requested = 1'
            );
            $updateStatement->execute([
                'password' => $passwordHash,
                'id' => $id,
            ]);

            if ($updateStatement->rowCount() !== 1) {
                $this->rollbackSafely();
                throw new ApiException(409, 'Yêu cầu cấp lại mật khẩu đã được quản trị viên khác xử lý.');
            }

            $email = (string) $row['email'];
            $name = (string) $row['name'];
            $mailResult = $sendMail($email, $name, $newPassword);

            if (!is_array($mailResult) || ($mailResult['ok'] ?? false) !== true) {
                $this->rollbackSafely();
                $errorCode = is_array($mailResult) && is_string($mailResult['error_code'] ?? null)
                    ? $mailResult['error_code']
                    : 'transport_error';
                error_log(sprintf('[no1-user-reset] user_id=%d error_code=%s', $id, $errorCode));
                throw new ApiException(502, 'Không gửi được email, vui lòng thử lại.');
            }

            $this->commitAfterMailDelivery($id, $commitTransaction);

            return [
                'id' => (int) $row['id'],
                'email' => $email,
            ];
        } catch (PDOException $exception) {
            $this->rollbackSafely();
            $driverCode = (int) ($exception->errorInfo[1] ?? 0);

            if (in_array($driverCode, [1205, 1213], true)) {
                throw new ApiException(409, 'Tài khoản đang được quản trị viên khác xử lý. Vui lòng tải lại danh sách.');
            }

            throw $exception;
        } catch (Throwable $exception) {
            $this->rollbackSafely();
            throw $exception;
        }
    }

    /*
     * Commit the password-reset transaction after SMTP delivery succeeded, surfacing any commit failure explicitly.
     */
    private function commitAfterMailDelivery(int $userId, ?callable $commitTransaction): void
    {
        try {
            $committed = $commitTransaction !== null
                ? (bool) $commitTransaction()
                : $this->db->commit();

            if (!$committed) {
                throw new RuntimeException('Database commit returned false.');
            }
        } catch (Throwable $commitException) {
            $rolledBack = false;
            try {
                if ($this->db->inTransaction()) {
                    $rolledBack = $this->db->rollBack();
                }
            } catch (Throwable) {
                // A lost COMMIT acknowledgement must not be presented as a proven rollback.
            }
            error_log(sprintf(
                '[no1-user-reset] post_mail_commit_failed user_id=%d outcome=%s',
                $userId,
                $rolledBack ? 'rolled_back' : 'unknown'
            ));
            throw new ApiException(
                500,
                $rolledBack
                    ? 'Email đã được gửi nhưng không thể lưu mật khẩu mới vào cơ sở dữ liệu. Vui lòng thực hiện cấp lại mật khẩu thêm một lần nữa.'
                    : 'Chưa xác nhận được kết quả lưu mật khẩu mới. Email có thể đã có hiệu lực; vui lòng tải lại danh sách và kiểm tra kết quả trước khi cấp lại.'
            );
        }
    }

    /**
     * Bind typed parameters onto a prepared PDO statement.
     *
     * @param array<string, array{0: mixed, 1: int}> $parameters
     */
    private function bindParameters(PDOStatement $statement, array $parameters): void
    {
        foreach ($parameters as $name => [$value, $type]) {
            $statement->bindValue(':' . $name, $value, $type);
        }
    }

    /*
     * Roll back an active transaction safely without masking the original exception.
     */
    private function rollbackSafely(): void
    {
        if ($this->db->inTransaction()) {
            try {
                $this->db->rollBack();
            } catch (Throwable $rollbackException) {
                error_log('[no1-user-model] rollback failed: ' . $rollbackException->getMessage());
            }
        }
    }

    /*
     * Normalize one list row to strictly typed JSON-safe public fields.
     */
    private function normalizeListItem(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'email' => (string) $row['email'],
            'name' => (string) $row['name'],
            'avatar' => (string) $row['avatar'],
            'status' => (int) $row['status'],
            'reset_requested' => (int) $row['reset_requested'],
            'created' => (string) $row['created'],
        ];
    }

    /*
     * Normalize one detail row to strictly typed JSON-safe public fields without secrets.
     */
    private function normalizeDetailItem(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'email' => (string) $row['email'],
            'name' => (string) $row['name'],
            'avatar' => (string) $row['avatar'],
            'introduction' => (string) $row['introduction'],
            'status' => (int) $row['status'],
            'reset_requested' => (int) $row['reset_requested'],
            'reset_requested_at' => $row['reset_requested_at'] !== null ? (string) $row['reset_requested_at'] : null,
            'last_login' => $row['last_login'] !== null ? (string) $row['last_login'] : null,
            'created' => (string) $row['created'],
        ];
    }
}
