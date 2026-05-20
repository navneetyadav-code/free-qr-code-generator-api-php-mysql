<?php

declare(strict_types=1);

use App\Core\App;
use App\Core\Config;
use App\Core\Database;
use Dotenv\Dotenv;

require_once __DIR__ . '/vendor/autoload.php';

date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'UTC');

if (file_exists(__DIR__ . '/.env')) {
    $dotenv = Dotenv::createImmutable(__DIR__);
    $dotenv->safeLoad();
}

date_default_timezone_set(env('APP_TIMEZONE', 'UTC'));

Config::load([
    'app' => require __DIR__ . '/config/app.php',
    'database' => require __DIR__ . '/config/database.php',
    'routes' => require __DIR__ . '/config/routes.php',
]);

App::bootstrap();
Database::connect();
