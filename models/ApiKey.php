<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class ApiKey extends Model
{
    public function forUser(int $userId): array
    {
        return $this->fetchAll(
            'SELECT id, name, key_prefix, is_active, last_used_at, created_at
             FROM api_keys
             WHERE user_id = :user_id
             ORDER BY created_at DESC',
            ['user_id' => $userId]
        );
    }

    public function createKey(int $userId, string $name): array
    {
        $plain = 'qrm_' . random_token(40);
        $id = $this->insert(
            'INSERT INTO api_keys (user_id, name, key_prefix, key_hash, is_active, created_at, updated_at)
             VALUES (:user_id, :name, :key_prefix, :key_hash, :is_active, :created_at, :updated_at)',
            [
                'user_id' => $userId,
                'name' => $name,
                'key_prefix' => substr($plain, 0, 12),
                'key_hash' => hash('sha256', $plain),
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        return ['id' => $id, 'plain' => $plain];
    }

    public function findActiveByKey(string $plainKey): ?array
    {
        return $this->fetch(
            'SELECT api_keys.*, users.role
             FROM api_keys
             INNER JOIN users ON users.id = api_keys.user_id
             WHERE api_keys.key_hash = :key_hash AND api_keys.is_active = 1
             LIMIT 1',
            ['key_hash' => hash('sha256', $plainKey)]
        );
    }

    public function touchLastUsed(int $id): void
    {
        $this->execute(
            'UPDATE api_keys SET last_used_at = :last_used_at, updated_at = :updated_at WHERE id = :id',
            ['id' => $id, 'last_used_at' => now(), 'updated_at' => now()]
        );
    }

    public function revoke(int $id, int $userId): bool
    {
        return $this->execute(
            'DELETE FROM api_keys WHERE id = :id AND user_id = :user_id',
            ['id' => $id, 'user_id' => $userId]
        );
    }
}
