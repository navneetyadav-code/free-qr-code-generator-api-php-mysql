<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

abstract class Model
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    protected function fetch(string $sql, array $bindings = []): ?array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($bindings);
        $result = $statement->fetch();

        return $result ?: null;
    }

    protected function fetchAll(string $sql, array $bindings = []): array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($bindings);

        return $statement->fetchAll();
    }

    protected function execute(string $sql, array $bindings = []): bool
    {
        $statement = $this->db->prepare($sql);

        return $statement->execute($bindings);
    }

    protected function insert(string $sql, array $bindings = []): int
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($bindings);

        return (int) $this->db->lastInsertId();
    }
}
