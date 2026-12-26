<?php
declare(strict_types=1);

/* A failed COMMIT acknowledgement is not proof that the transaction rolled back. */
class RegistrationCommitException extends ApiException
{
    public readonly bool $avatarCleanupSafe;

    public function __construct(bool $avatarCleanupSafe)
    {
        $this->avatarCleanupSafe = $avatarCleanupSafe;
        parent::__construct(500, $avatarCleanupSafe
            ? 'Email kích hoạt đã được gửi nhưng không thể lưu tài khoản vào cơ sở dữ liệu. Liên kết trong email đó sẽ không dùng được; vui lòng đăng ký lại.'
            : 'Chưa xác nhận được kết quả lưu tài khoản. Không gửi đăng ký lại ngay; hãy kiểm tra email và thử liên kết kích hoạt hoặc liên hệ quản trị viên.');
    }
}

/*
 * Database access layer for No13 user registration and No14 email activation.
 * Strictly receives PDO, never reads HTTP superglobals, never emits JSON, and never uses SELECT *.
 */
class RegistrationModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /*
     * Read whether an email is already taken or belongs to an expired (> 24h) unactivated account.
     * Strictly read-only for step=validate (never deletes or mutates database rows).
     */
    public function inspectEmailAvailability(string $email): array
    {
        $statement = $this->db->prepare(
            'SELECT id, status, '
            . '(status = 0 AND created < NOW() - INTERVAL 1 DAY) AS is_expired_unactivated '
            . 'FROM users '
            . 'WHERE email = :email '
            . 'LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $row = $statement->fetch();

        if ($row === false) {
            return [
                'available' => true,
                'replaces_expired' => false,
            ];
        }

        $isExpiredUnactivated = (int) $row['is_expired_unactivated'] === 1;

        return [
            'available' => $isExpiredUnactivated,
            'replaces_expired' => $isExpiredUnactivated,
        ];
    }

    /*
     * Atomically create a pending user account (status = 0), safely replacing an expired (> 24h)
     * unactivated account if present, and commit only after the activation email succeeds.
     * If DB commit fails after the activation email was sent, rolls back cleanly, logs a secret-free alert,
     * and throws HTTP 500 so the caller deletes any newly uploaded avatar and notifies the user to re-register.
     */
    public function createAccountWithMailer(
        array $data,
        callable $sendActivationMail,
        ?callable $tokenGenerator = null,
        ?callable $commitTransaction = null
    ): array {
        $this->db->beginTransaction();

        try {
            $lockStatement = $this->db->prepare(
                'SELECT id, status, avatar, '
                . '(status = 0 AND created < NOW() - INTERVAL 1 DAY) AS is_expired_unactivated '
                . 'FROM users '
                . 'WHERE email = :email '
                . 'FOR UPDATE'
            );
            $lockStatement->execute(['email' => $data['email']]);
            $existing = $lockStatement->fetch();
            $replacedOldAvatar = '';

            if ($existing !== false) {
                if ((int) $existing['is_expired_unactivated'] !== 1) {
                    $this->rollbackSafely();
                    throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', [
                        'email' => 'Email đã được đăng ký.',
                    ]);
                }

                // Delete atomically only while still status = 0 and older than 24 hours so a concurrent activation is never lost.
                $deleteOldStatement = $this->db->prepare(
                    'DELETE FROM users '
                    . 'WHERE id = :id AND status = 0 AND created < NOW() - INTERVAL 1 DAY'
                );
                $deleteOldStatement->execute(['id' => (int) $existing['id']]);

                if ($deleteOldStatement->rowCount() !== 1) {
                    $this->rollbackSafely();
                    throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', [
                        'email' => 'Email đã được đăng ký.',
                    ]);
                }

                $replacedOldAvatar = (string) $existing['avatar'];
            }

            $activationToken = ($tokenGenerator ?? static fn (): string => bin2hex(random_bytes(32)))();
            // No13 accepts up to32 Unicode characters, which may exceed bcrypt's72-byte limit.
            // Existing bcrypt users remain readable with password_verify(); only new registrations change.
            if (!defined('PASSWORD_ARGON2ID') || !in_array('argon2id', password_algos(), true)) {
                throw new ApiException(500, 'Máy chủ chưa hỗ trợ thuật toán mật khẩu đăng ký.');
            }
            $passwordHash = password_hash($data['password'], PASSWORD_ARGON2ID);

            $insertStatement = $this->db->prepare(
                'INSERT INTO users '
                . '(email, password, name, avatar, introduction, status, activation_token, token_expired) '
                . 'VALUES (:email, :password, :name, :avatar, :introduction, 0, :activation_token, NOW() + INTERVAL 24 HOUR)'
            );
            $insertStatement->execute([
                'email' => $data['email'],
                'password' => $passwordHash,
                'name' => $data['name'],
                'avatar' => $data['avatar'],
                'introduction' => $data['introduction'],
                'activation_token' => $activationToken,
            ]);

            $newUserId = (int) $this->db->lastInsertId();
            $mailResult = $sendActivationMail($data['email'], $data['name'], $activationToken);

            if (!is_array($mailResult) || ($mailResult['ok'] ?? false) !== true) {
                $this->rollbackSafely();
                $errorCode = is_array($mailResult) && is_string($mailResult['error_code'] ?? null)
                    ? $mailResult['error_code']
                    : 'transport_error';
                error_log(sprintf('[no1-register] mail delivery failed error_code=%s', $errorCode));
                throw new ApiException(502, 'Không gửi được email kích hoạt, vui lòng thử lại sau.');
            }

            $this->commitAfterMailDelivery($commitTransaction);

            return [
                'id' => $newUserId,
                'email' => $data['email'],
                'status' => 0,
                'replaced_old_avatar' => $replacedOldAvatar,
            ];
        } catch (PDOException $exception) {
            $this->rollbackSafely();
            $driverCode = (int) ($exception->errorInfo[1] ?? 0);

            if ($driverCode === 1062) {
                throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', [
                    'email' => 'Email đã được đăng ký.',
                ]);
            }

            if (in_array($driverCode, [1205, 1213], true)) {
                throw new ApiException(409, 'Yêu cầu đăng ký đang được xử lý đồng thời. Vui lòng thử lại.');
            }

            throw $exception;
        } catch (Throwable $exception) {
            $this->rollbackSafely();
            throw $exception;
        }
    }

    /*
     * Commit the registration transaction after activation email delivery succeeded,
     * surfacing any commit failure cleanly without exposing secrets or leaving uncommitted state.
     */
    private function commitAfterMailDelivery(?callable $commitTransaction): void
    {
        try {
            $committed = $commitTransaction !== null
                ? (bool) $commitTransaction()
                : $this->db->commit();

            if (!$committed) {
                throw new RuntimeException('Database commit returned false.');
            }
        } catch (Throwable $commitException) {
            // Only a successful rollback of a still-active transaction proves that
            // deleting its uploaded avatar is safe. COMMIT may have reached MySQL
            // even when its acknowledgement was lost on the way back to PHP.
            $rolledBack = false;
            try {
                if ($this->db->inTransaction()) {
                    $rolledBack = $this->db->rollBack();
                }
            } catch (Throwable) {
                // Preserve the file for reconciliation when the outcome is unknown.
            }
            error_log('[no1-register] post_mail_commit_failed outcome=' . ($rolledBack ? 'rolled_back' : 'unknown'));
            throw new RegistrationCommitException($rolledBack);
        }
    }

    /*
     * Check whether an avatar file name is still referenced by any user or classroom row.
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
     * Activate one pending account by its one-time 64-hex token when within the 24-hour validity window.
     */
    public function activateByToken(string $token): array
    {
        $this->db->beginTransaction();

        try {
            $lockStatement = $this->db->prepare(
                'SELECT id, status, '
                . '(token_expired IS NOT NULL AND token_expired >= NOW()) AS is_within_expiry '
                . 'FROM users '
                . 'WHERE activation_token = :token AND status = 0 '
                . 'FOR UPDATE'
            );
            $lockStatement->execute(['token' => $token]);
            $row = $lockStatement->fetch();

            if ($row === false) {
                $this->rollbackSafely();
                throw new ApiException(400, 'Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.');
            }

            if ((int) $row['is_within_expiry'] !== 1) {
                $this->rollbackSafely();
                throw new ApiException(410, 'Liên kết kích hoạt đã hết hạn. Vui lòng đăng ký lại.');
            }

            $updateStatement = $this->db->prepare(
                'UPDATE users '
                . 'SET status = 1, activation_token = \'\', token_expired = NULL '
                . 'WHERE id = :id AND status = 0 AND activation_token = :token '
                . 'AND token_expired IS NOT NULL AND token_expired >= NOW()'
            );
            $updateStatement->execute([
                'id' => (int) $row['id'],
                'token' => $token,
            ]);

            if ($updateStatement->rowCount() !== 1) {
                $this->rollbackSafely();
                throw new ApiException(400, 'Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.');
            }

            $this->db->commit();

            return [
                'activated' => true,
            ];
        } catch (PDOException $exception) {
            $this->rollbackSafely();
            $driverCode = (int) ($exception->errorInfo[1] ?? 0);

            if (in_array($driverCode, [1205, 1213], true)) {
                throw new ApiException(409, 'Liên kết kích hoạt đang được xử lý đồng thời. Vui lòng thử lại.');
            }

            throw $exception;
        } catch (Throwable $exception) {
            $this->rollbackSafely();
            throw $exception;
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
                error_log('[no1-register-model] rollback failed: ' . $rollbackException->getMessage());
            }
        }
    }
}
