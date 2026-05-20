<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class User extends Model
{
    public function findById(int $id): ?array
    {
        return $this->fetch('SELECT * FROM users WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->fetch('SELECT * FROM users WHERE email = :email LIMIT 1', ['email' => strtolower($email)]);
    }

    public function countAll(): int
    {
        $row = $this->fetch('SELECT COUNT(*) AS aggregate FROM users');

        return (int) ($row['aggregate'] ?? 0);
    }

    public function paginate(string $search, array $pager): array
    {
        $sql = 'SELECT * FROM users';
        $bindings = [];

        if ($search !== '') {
            $sql .= ' WHERE name LIKE :search OR email LIKE :search OR company_name LIKE :search';
            $bindings['search'] = '%' . $search . '%';
        }

        $sql .= ' ORDER BY created_at DESC LIMIT :limit OFFSET :offset';
        $statement = $this->db->prepare($sql);

        foreach ($bindings as $key => $value) {
            $statement->bindValue(':' . $key, $value);
        }

        $statement->bindValue(':limit', $pager['per_page'], \PDO::PARAM_INT);
        $statement->bindValue(':offset', $pager['offset'], \PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function countFiltered(string $search): int
    {
        if ($search === '') {
            return $this->countAll();
        }

        $row = $this->fetch(
            'SELECT COUNT(*) AS aggregate FROM users WHERE name LIKE :search OR email LIKE :search OR company_name LIKE :search',
            ['search' => '%' . $search . '%']
        );

        return (int) ($row['aggregate'] ?? 0);
    }

    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO users (name, email, password, role, company_name, timezone, is_active, created_at, updated_at)
             VALUES (:name, :email, :password, :role, :company_name, :timezone, :is_active, :created_at, :updated_at)',
            [
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password' => $data['password'],
                'role' => $data['role'],
                'company_name' => $data['company_name'] ?: null,
                'timezone' => $data['timezone'] ?: config('app.timezone'),
                'is_active' => (int) ($data['is_active'] ?? 1),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function updateUser(int $id, array $data): bool
    {
        return $this->execute(
            'UPDATE users
             SET name = :name,
                 email = :email,
                 password = :password,
                 role = :role,
                 company_name = :company_name,
                 timezone = :timezone,
                 is_active = :is_active,
                 updated_at = :updated_at
             WHERE id = :id',
            [
                'id' => $id,
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password' => $data['password'],
                'role' => $data['role'],
                'company_name' => $data['company_name'] ?: null,
                'timezone' => $data['timezone'] ?: config('app.timezone'),
                'is_active' => (int) ($data['is_active'] ?? 1),
                'updated_at' => now(),
            ]
        );
    }

    public function deleteUser(int $id): bool
    {
        return $this->execute('DELETE FROM users WHERE id = :id', ['id' => $id]);
    }

    public function touchLogin(int $id): void
    {
        $this->execute('UPDATE users SET last_login_at = :last_login_at WHERE id = :id', [
            'id' => $id,
            'last_login_at' => now(),
        ]);
    }
}
