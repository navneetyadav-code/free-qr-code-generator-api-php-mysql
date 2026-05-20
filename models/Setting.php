<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Setting extends Model
{
    public function allAssoc(): array
    {
        $rows = $this->fetchAll('SELECT setting_key, setting_value FROM settings ORDER BY setting_key ASC');
        $settings = [];

        foreach ($rows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }

        return $settings;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $row = $this->fetch('SELECT setting_value FROM settings WHERE setting_key = :setting_key LIMIT 1', [
            'setting_key' => $key,
        ]);

        return $row['setting_value'] ?? $default;
    }

    public function upsertMany(array $data): void
    {
        foreach ($data as $key => $value) {
            $this->execute(
                'INSERT INTO settings (setting_key, setting_value, autoload, updated_at)
                 VALUES (:setting_key, :setting_value, :autoload, :updated_at)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), autoload = VALUES(autoload), updated_at = VALUES(updated_at)',
                [
                    'setting_key' => $key,
                    'setting_value' => is_scalar($value) ? (string) $value : json_encode($value),
                    'autoload' => 1,
                    'updated_at' => now(),
                ]
            );
        }
    }
}
