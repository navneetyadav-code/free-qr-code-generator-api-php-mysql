<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function view(string $template, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        $layout = $data['_layout'] ?? null;
        unset($data['_layout']);
        extract($data, EXTR_SKIP);

        if (str_starts_with($template, 'errors/')) {
            require base_path('views/' . $template . '.php');
            return;
        }

        $viewFile = base_path('views/' . $template . '.php');
        $layout = $layout ?? (str_starts_with($template, 'auth/') ? 'guest' : 'app');
        require base_path('views/layouts/' . $layout . '.php');
    }

    public static function redirect(string $path, ?string $flashKey = null, ?string $flashMessage = null): void
    {
        if ($flashKey && $flashMessage) {
            Session::flash($flashKey, $flashMessage);
        }

        redirect_to($path);
    }

    public static function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
}
