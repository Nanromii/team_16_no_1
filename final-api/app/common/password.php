<?php
declare(strict_types=1);

/** User passwords permit 32 Unicode code points (up to128 UTF-8 bytes).
 * Argon2id avoids bcrypt's72-byte input limit without truncating user input.
 * Existing bcrypt seed/user hashes remain readable by password_verify().
 */
function user_hash_password(string $password): string
{
    if (!defined('PASSWORD_ARGON2ID') || !in_array('argon2id', password_algos(), true)) {
        throw new ApiException(500, 'Máy chủ chưa hỗ trợ thuật toán mật khẩu của ứng dụng.');
    }
    return password_hash($password, PASSWORD_ARGON2ID);
}
