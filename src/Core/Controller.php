<?php

declare(strict_types=1);

namespace App\Core;

use App\Http\Request;

abstract class Controller
{
    protected Request $request;

    public function __construct()
    {
        $this->request = new Request();
    }

    protected function view(string $template, array $data = [], int $status = 200): void
    {
        Response::view($template, $data, $status);
    }

    protected function redirect(string $path, ?string $flashKey = null, ?string $flashMessage = null): void
    {
        Response::redirect($path, $flashKey, $flashMessage);
    }

    protected function json(array $data, int $status = 200): void
    {
        Response::json($data, $status);
    }

    protected function validateCsrf(): void
    {
        if (!Session::validateCsrf($this->request->input('_token') ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            http_response_code(419);
            exit('CSRF token mismatch.');
        }
    }
}
