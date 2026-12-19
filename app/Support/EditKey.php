<?php

namespace App\Support;

/**
 * The secret that lets a group edit its audit. Only its hash is stored,
 * so a leaked database doesn't hand out edit access.
 */
final class EditKey
{
    /** 32 random bytes, URL-safe. */
    public static function generate(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    public static function hash(string $key): string
    {
        return hash('sha256', $key);
    }

    /** Constant-time comparison against a stored hash. */
    public static function matches(?string $key, ?string $storedHash): bool
    {
        if ($key === null || $key === '' || $storedHash === null) {
            return false;
        }

        return hash_equals($storedHash, self::hash($key));
    }
}
