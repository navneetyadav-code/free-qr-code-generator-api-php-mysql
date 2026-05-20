<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

final class Auth
{
    private static ?array $user = null;

    public static function boot(): void
    {
        $userId = Session::get('auth_user_id');

        if ($userId) {
            self::$user = (new User())->findById((int) $userId);
        }
    }

    public static function attempt(string $email, string $password): bool
    {
        $user = (new User())->findByEmail($email);

        if (!$user || !(bool) $user['is_active'] || !password_verify($password, $user['password'])) {
            return false;
        }

        self::login($user);

        return true;
    }

    public static function login(array $user): void
    {
        Session::regenerate();
        Session::put('auth_user_id', (int) $user['id']);
        self::$user = $user;
    }

    public static function logout(): void
    {
        self::$user = null;
        Session::forget('auth_user_id');
        Session::regenerate();
    }

    public static function check(): bool
    {
        return self::$user !== null;
    }

    public static function user(): ?array
    {
        return self::$user;
    }

    public static function id(): ?int
    {
        return self::$user ? (int) self::$user['id'] : null;
    }

    public static function isAdmin(): bool
    {
        return (self::$user['role'] ?? 'user') === 'admin';
    }
}
