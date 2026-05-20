<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $config = config('app.session');

        if (!is_dir($config['path'])) {
            mkdir($config['path'], 0775, true);
        }

        session_name($config['name']);
        session_save_path($config['path']);
        session_set_cookie_params([
            'lifetime' => $config['lifetime'] * 60,
            'path' => '/',
            'httponly' => true,
            'secure' => (bool) $config['secure'],
            'samesite' => 'Lax',
        ]);

        session_start();

        if (!isset($_SESSION['_initiated'])) {
            session_regenerate_id(true);
            $_SESSION['_initiated'] = true;
        }

        self::ageFlashData();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, $_SESSION);
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function destroy(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool) $params['secure'], (bool) $params['httponly']);
        }

        session_destroy();
    }

    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash_next'][$key] = $value;
    }

    public static function pull(string $key, mixed $default = null): mixed
    {
        $value = $_SESSION[$key] ?? $default;
        unset($_SESSION[$key]);

        return $value;
    }

    public static function csrfToken(): string
    {
        if (!self::has('_csrf_token')) {
            self::put('_csrf_token', bin2hex(random_bytes(32)));
        }

        return (string) self::get('_csrf_token');
    }

    public static function validateCsrf(?string $token): bool
    {
        return is_string($token) && hash_equals(self::csrfToken(), $token);
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    private static function ageFlashData(): void
    {
        foreach ($_SESSION['_flash_current'] ?? [] as $key => $_value) {
            unset($_SESSION[$key]);
        }

        $_SESSION['_flash_current'] = $_SESSION['_flash_next'] ?? [];
        $_SESSION['_flash_next'] = [];

        foreach ($_SESSION['_flash_current'] as $key => $value) {
            $_SESSION[$key] = $value;
        }
    }
}
