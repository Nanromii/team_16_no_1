<?php
declare(strict_types = 1);

/* 
 * Data-access layer for authentication, login lookup, and session re-verification.
 * This model only queries the database; it never reads superglobals or emits JSON.
 */
class AuthModel {
    private PDO $db;

    /* 
     * Track PDO connections where SQL session timezone has already been configured.
     */
    private static ?WeakMap $configuredConnections = null;

    public function __construct(PDO $db) {
        $this->db = self::configureConnectionTimezone($db);
    }

    /* 
     * Ensure every business PDO connection uses UTC+7 (+07:00) without modifying starter db.php
     */
    public static function configureConnectionTimezone(PDO $db): PDO {
        if (self::$configuredConnections === null) {
            self::$configuredConnections = new WeakMap();
        }

        if (!isset(self::$configuredConnections[$db])) {
            $db->exec("SET time_zone = '+07:00'");
            self::$configuredConnections[$db] = true;
        }

        return $db;
    }

    /* 
     * Fetch minimal columns needed to verify an active admin session.
     */
    public function findAdminById(int $id): ?array {
        $statement = $this->db->prepare(
            'SELECT id, login_id, actived_flag FROM admins WHERE id = :id LIMIT 1'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();

        return $row === false ? null : $this->normalizeAdmin($row);
    }

    /* 
     * Fetch minimal columns needed to verify an active user session.
     */
    public function findUserById(int $id): ?array {
        $statement = $this->db->prepare(
            'SELECT id, email, name, avatar, status FROM users WHERE id = :id LIMIT 1'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();

        return $row === false ? null : $this->normalizeUser($row);
    }

    /* 
     * Fetch a user record by email for password verification without using SELECT *
     */
    public function findUserForLogin(string $email): ?array {
        $statement = $this->db->prepare(
            'SELECT id, email, password, name, avatar, status FROM users WHERE email = :email LIMIT 1'
        );
        $statement->bindValue(':email', $email, PDO::PARAM_STR);
        $statement->execute();
        $row = $statement->fetch();

        return $row === false ? null : $this->normalizeUserForLogin($row);
    }

    /* 
     * Fetch an active admin record by login_id for bcrypt verification without using SELECT *
     */
    public function findActiveAdminForLogin(string $loginId): ?array {
        $statement = $this->db->prepare(
            'SELECT id, login_id, password, actived_flag FROM admins WHERE login_id = :login_id AND actived_flag = 1 LIMIT 1'
        );
        $statement->bindValue(':login_id', $loginId, PDO::PARAM_STR);
        $statement->execute();
        $row = $statement->fetch();

        return $row === false ? null : $this->normalizeAdminForLogin($row);
    }

    /* 
     * Update users.last_login using the SQL session UTC+7 timestamp after a successful user login.
     */
    public function updateUserLastLogin(int $userId): void {
        $statement = $this->db->prepare(
            'UPDATE users SET last_login = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $statement->bindValue(':id', $userId, PDO::PARAM_INT);
        $statement->execute();
    }

    /* 
     * Cast admin database columns to strict PHP scalar types.
     */
    private function normalizeAdmin(array $row): array {
        return [
            'id' => (int) $row['id'],
            'login_id' => (string) $row['login_id'],
            'actived_flag' => (int) $row['actived_flag'],
        ];
    }

    /* 
     * Cast user database columns to strict PHP scalar types.
     */
    private function normalizeUser(array $row): array {
        return [
            'id' => (int) $row['id'],
            'email' => (string) $row['email'],
            'name' => (string) $row['name'],
            'avatar' => (string) $row['avatar'],
            'status' => (int) $row['status'],
        ];
    }

    /* 
     * Cast admin login columns including the bcrypt hash for server-side verification only.
     */
    private function normalizeAdminForLogin(array $row): array {
        $admin = $this->normalizeAdmin($row);
        $admin['password'] = (string) $row['password'];

        return $admin;
    }

    /* 
     * Cast user login columns including the password hash for server-side verification only.
     */
    private function normalizeUserForLogin(array $row): array {
        $user = $this->normalizeUser($row);
        $user['password'] = (string) $row['password'];

        return $user;
    }
}