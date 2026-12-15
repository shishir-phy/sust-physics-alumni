<?php
declare(strict_types=1);

namespace App\Core;

/**
 * One-time tokens for email verification and password reset.
 * Only a SHA-256 hash is stored, so a leaked database can't be used to take over accounts.
 */
final class Token
{
    public static function create(int $userId, string $type, int $ttlMinutes): string
    {
        DB::query('DELETE FROM user_tokens WHERE user_id = ? AND type = ?', [$userId, $type]);
        $token = bin2hex(random_bytes(32));
        DB::insert('user_tokens', [
            'user_id'    => $userId,
            'type'       => $type,
            'token_hash' => hash('sha256', $token),
            'expires_at' => date('Y-m-d H:i:s', time() + $ttlMinutes * 60),
            'created_at' => now(),
        ]);
        return $token;
    }

    /** Returns the user id if the token is valid, and deletes it (single use). */
    public static function consume(string $token, string $type): ?int
    {
        $row = self::find($token, $type);
        if ($row === null) {
            return null;
        }
        DB::query('DELETE FROM user_tokens WHERE id = ?', [$row['id']]);
        return (int) $row['user_id'];
    }

    public static function find(string $token, string $type): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return DB::one(
            'SELECT * FROM user_tokens WHERE token_hash = ? AND type = ? AND expires_at > NOW()',
            [hash('sha256', $token), $type]
        );
    }
}
