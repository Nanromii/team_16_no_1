<?php
declare(strict_types=1);
require_once __DIR__ . '/../common/password.php';

/** No15: identity is supplied exclusively by the server-verified session. */
class ProfileModel
{
    private bool $cleanupSafe = false;
    public function __construct(private PDO $db) {}

    public function find(int $userId): array
    {
        $s = $this->db->prepare('SELECT id,email,name,avatar,introduction,status FROM users WHERE id=?');
        $s->execute([$userId]);
        $row = $s->fetch();
        if ($row === false || (int) $row['status'] !== 1) throw new ApiException(403, 'Tài khoản không còn hoạt động.');
        unset($row['status']);
        $row['id'] = (int) $row['id'];
        return $row;
    }

    public function cleanupSafe(): bool { return $this->cleanupSafe; }

    public function avatarReferenced(string $file): bool
    {
        $s = $this->db->prepare('SELECT (EXISTS(SELECT 1 FROM users WHERE avatar=?) OR EXISTS(SELECT 1 FROM classrooms WHERE avatar=?))');
        $s->execute([$file, $file]);
        return (bool) $s->fetchColumn();
    }

    /** Hold a user row lock to serialize profile/password/Admin reset/lock/delete. */
    private function write(int $id, callable $operation): array
    {
        $this->cleanupSafe = false;
        $committing = false;
        try {
            if (!$this->db->beginTransaction()) throw new RuntimeException('begin failed');
            $s = $this->db->prepare('SELECT id,password,avatar,status FROM users WHERE id=? FOR UPDATE');
            $s->execute([$id]);
            $row = $s->fetch();
            if ($row === false || (int) $row['status'] !== 1) throw new ApiException(403, 'Tài khoản không còn hoạt động.');
            $result = $operation($row);
            $committing = true;
            if (!$this->db->commit()) throw new RuntimeException('commit failed');
            return $result;
        } catch (Throwable $e) {
            try {
                if ($this->db->inTransaction() && $this->db->rollBack() && !$committing) $this->cleanupSafe = true;
            } catch (Throwable) { /* Preserve files when rollback outcome is unknown. */ }
            if (!$committing && $e instanceof PDOException && (int) ($e->errorInfo[1] ?? 0) === 1213) $this->cleanupSafe = true;
            if ($e instanceof ApiException && $this->cleanupSafe) throw $e;
            if (!$committing && $this->cleanupSafe && $e instanceof PDOException && in_array((int) ($e->errorInfo[1] ?? 0), [1205,1213], true)) {
                throw new ApiException(409, 'Tài khoản đang được cập nhật. Hãy tải lại hồ sơ.');
            }
            error_log('[no1-profile] write outcome requires reconciliation; no automatic replay.');
            throw new ApiException(500, 'Chưa xác định được kết quả cập nhật. Hãy tải lại hồ sơ hoặc đăng nhập lại; không gửi lại ngay.');
        }
    }

    public function update(int $id, string $name, string $introduction, ?string $avatar): array
    {
        return $this->write($id, function (array $row) use ($id, $name, $introduction, $avatar): array {
            $s = $this->db->prepare('UPDATE users SET name=?,introduction=?,avatar=? WHERE id=? AND status=1');
            $s->execute([$name, $introduction, $avatar ?? $row['avatar'], $id]);
            return ['profile' => $this->find($id), 'old_avatar' => (string) $row['avatar']];
        });
    }

    public function changePassword(int $id, string $current, string $password): void
    {
        $this->write($id, function (array $row) use ($id, $current, $password): array {
            if (!password_verify($current, $row['password'])) throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', ['current_password' => 'Mật khẩu hiện tại không đúng.']);
            if (password_verify($password, $row['password'])) throw new ApiException(422, 'Vui lòng kiểm tra dữ liệu.', ['password' => 'Mật khẩu mới phải khác mật khẩu hiện tại.']);
            $s = $this->db->prepare('UPDATE users SET password=? WHERE id=? AND status=1');
            $s->execute([user_hash_password($password), $id]);
            return [];
        });
    }
}
