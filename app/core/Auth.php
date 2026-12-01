<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_MINUTES = 15;

    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = Session::get('user_id');
            if ($id) {
                self::$user = Database::one('SELECT id, name, email, role, is_active FROM users WHERE id = ? AND is_active = 1', [(int) $id]);
                if (!self::$user) {
                    Session::forget('user_id');
                }
            }
        }
        return self::$user;
    }

    public static function id(): ?int
    {
        return self::user() ? (int) self::user()['id'] : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? null) === 'admin';
    }

    /** Admins may change anything; staff only records they own. */
    public static function canModify(?int $ownerId): bool
    {
        return self::isAdmin() || ($ownerId !== null && $ownerId === self::id());
    }

    /**
     * @return string|null error message, or null on success
     */
    public static function attempt(string $email, string $password): ?string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'cli';
        $email = strtolower(trim($email));

        $recent = (int) Database::value(
            'SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip_address = ? AND attempted_at > NOW() - INTERVAL ' . self::LOCK_MINUTES . ' MINUTE',
            [$email, $ip]
        );
        if ($recent >= self::MAX_ATTEMPTS) {
            return 'Too many failed attempts. Please wait ' . self::LOCK_MINUTES . ' minutes and try again.';
        }

        $user = Database::one('SELECT * FROM users WHERE email = ?', [$email]);
        if (!$user || !password_verify($password, $user['password_hash'])) {
            Database::insert('login_attempts', ['email' => $email, 'ip_address' => $ip]);
            return 'Those credentials do not match our records.';
        }
        if (!(int) $user['is_active']) {
            return 'This account has been deactivated. Contact an administrator.';
        }

        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            Database::update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], (int) $user['id']);
        }

        Database::run('DELETE FROM login_attempts WHERE email = ? AND ip_address = ?', [$email, $ip]);
        Database::run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$user['id']]);

        Session::regenerate();
        Session::put('user_id', (int) $user['id']);
        self::$loaded = false;
        return null;
    }

    public static function logout(): void
    {
        Session::destroy();
        self::$user = null;
    }
}
