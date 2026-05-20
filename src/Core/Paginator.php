<?php

declare(strict_types=1);

namespace App\Core;

final class Paginator
{
    public static function fromRequest(int $total, int $perPage = 10): array
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min($page, $lastPage);

        return [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'last_page' => $lastPage,
            'offset' => ($page - 1) * $perPage,
        ];
    }
}
