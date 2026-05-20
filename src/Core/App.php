<?php

declare(strict_types=1);

namespace App\Core;

final class App
{
    public static function bootstrap(): void
    {
        Session::start();
        Auth::boot();
        self::registerErrorHandlers();
    }

    private static function registerErrorHandlers(): void
    {
        error_reporting(E_ALL);

        set_exception_handler(function (\Throwable $exception): void {
            Logger::error($exception->getMessage(), [
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString(),
            ]);

            http_response_code(500);

            if (config('app.debug')) {
                echo '<pre>' . e((string) $exception) . '</pre>';
                exit;
            }

            require base_path('views/errors/500.php');
            exit;
        });
    }
}
