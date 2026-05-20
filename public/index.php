<?php

declare(strict_types=1);

use App\Core\Router;

require_once dirname(__DIR__) . '/bootstrap.php';

$router = new Router(config('routes'));
$router->dispatch();
