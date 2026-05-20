<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Config;
use App\Core\Session;

function base_path(string $path = ''): string
{
    $base = __DIR__ . '/../..';

    return $path ? $base . DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR) : $base;
}

function public_path(string $path = ''): string
{
    return base_path('public' . ($path ? DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR) : ''));
}

function storage_path(string $path = ''): string
{
    return base_path('storage' . ($path ? DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR) : ''));
}

function env(string $key, mixed $default = null): mixed
{
    return $_ENV[$key] ?? $_SERVER[$key] ?? $default;
}

function config(?string $key = null, mixed $default = null): mixed
{
    if ($key === null) {
        return Config::all();
    }

    return Config::get($key, $default);
}

function app_url(string $path = ''): string
{
    $base = rtrim((string) config('app.url', ''), '/');
    $path = trim($path, '/');

    return $path ? $base . '/' . $path : $base;
}

function asset(string $path): string
{
    return app_url(trim($path, '/'));
}

function redirect_to(string $path): void
{
    header('Location: ' . (preg_match('#^https?://#i', $path) ? $path : app_url($path)));
    exit;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function old(string $key, mixed $default = ''): mixed
{
    $old = Session::get('_old_input', []);

    return $old[$key] ?? $default;
}

function csrf_token(): string
{
    return Session::csrfToken();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function flash(string $key, mixed $value = null): mixed
{
    if ($value === null) {
        return Session::pull($key);
    }

    Session::flash($key, $value);

    return null;
}

function auth(): ?array
{
    return Auth::user();
}

function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function now(string $format = 'Y-m-d H:i:s'): string
{
    return date($format);
}

function request_path(): string
{
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $basePath = parse_url(config('app.url'), PHP_URL_PATH) ?: '';

    if ($basePath && str_starts_with($uri, $basePath)) {
        $uri = substr($uri, strlen($basePath)) ?: '/';
    }

    return '/' . trim($uri, '/');
}

function is_current(string $path): bool
{
    $current = request_path();

    if ($path === '/') {
        return $current === '/';
    }

    return $current === $path || str_starts_with($current, rtrim($path, '/') . '/');
}

function str_slug(string $value): string
{
    $value = preg_replace('/[^a-z0-9]+/i', '-', strtolower(trim($value))) ?: '';

    return trim($value, '-') ?: 'item';
}

function random_token(int $length = 24): string
{
    return substr(bin2hex(random_bytes((int) ceil($length / 2))), 0, $length);
}

function array_get(array $data, string $key, mixed $default = null): mixed
{
    $segments = explode('.', $key);

    foreach ($segments as $segment) {
        if (!is_array($data) || !array_key_exists($segment, $data)) {
            return $default;
        }

        $data = $data[$segment];
    }

    return $data;
}

function qr_meta(?string $json): array
{
    $decoded = $json ? json_decode($json, true) : [];

    return is_array($decoded) ? $decoded : [];
}

function badge_class(string $value): string
{
    return match ($value) {
        'dynamic', 'admin', 'active' => 'badge badge-success',
        'static', 'user' => 'badge badge-primary',
        'expired', 'inactive' => 'badge badge-danger',
        default => 'badge badge-muted',
    };
}

function validation_errors(): array
{
    $errors = \App\Core\Session::get('errors', []);

    return is_array($errors) ? $errors : [];
}

function error_for(string $field): ?string
{
    $errors = validation_errors();

    if (!isset($errors[$field][0])) {
        return null;
    }

    return (string) $errors[$field][0];
}

function field_error_class(string $field): string
{
    return error_for($field) ? 'is-invalid' : '';
}

function status_label(array $qrCode): string
{
    if (!(bool) ($qrCode['is_active'] ?? true)) {
        return 'inactive';
    }

    if (!empty($qrCode['expires_at']) && strtotime((string) $qrCode['expires_at']) < time()) {
        return 'expired';
    }

    return 'active';
}

function sort_direction(string $column, string $activeSort, string $activeDirection): string
{
    if ($column !== $activeSort) {
        return 'asc';
    }

    return $activeDirection === 'asc' ? 'desc' : 'asc';
}

function sort_url(string $column, string $activeSort, string $activeDirection): string
{
    $query = $_GET;
    $query['sort'] = $column;
    $query['direction'] = sort_direction($column, $activeSort, $activeDirection);
    $query['page'] = 1;

    return app_url(ltrim(request_path(), '/') . '?' . http_build_query($query));
}
