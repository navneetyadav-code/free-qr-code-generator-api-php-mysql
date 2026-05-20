<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class QrCode extends Model
{
    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO qr_codes (
                user_id, name, slug, type, qr_type, dynamic_token, destination_url, payload, meta_data,
                foreground_color, background_color, size, margin, logo_path, png_path, svg_path, pdf_path,
                password_hash, expires_at, is_active, custom_domain, short_url, scan_notify_email,
                scan_notify_enabled, verification_enabled, verification_token, created_at, updated_at
            ) VALUES (
                :user_id, :name, :slug, :type, :qr_type, :dynamic_token, :destination_url, :payload, :meta_data,
                :foreground_color, :background_color, :size, :margin, :logo_path, :png_path, :svg_path, :pdf_path,
                :password_hash, :expires_at, :is_active, :custom_domain, :short_url, :scan_notify_email,
                :scan_notify_enabled, :verification_enabled, :verification_token, :created_at, :updated_at
            )',
            $this->bindings($data)
        );
    }

    public function updateQr(int $id, array $data): bool
    {
        $bindings = $this->bindings($data);
        $bindings['id'] = $id;

        return $this->execute(
            'UPDATE qr_codes SET
                name = :name,
                slug = :slug,
                type = :type,
                qr_type = :qr_type,
                dynamic_token = :dynamic_token,
                destination_url = :destination_url,
                payload = :payload,
                meta_data = :meta_data,
                foreground_color = :foreground_color,
                background_color = :background_color,
                size = :size,
                margin = :margin,
                logo_path = :logo_path,
                png_path = :png_path,
                svg_path = :svg_path,
                pdf_path = :pdf_path,
                password_hash = :password_hash,
                expires_at = :expires_at,
                is_active = :is_active,
                custom_domain = :custom_domain,
                short_url = :short_url,
                scan_notify_email = :scan_notify_email,
                scan_notify_enabled = :scan_notify_enabled,
                verification_enabled = :verification_enabled,
                verification_token = :verification_token,
                updated_at = :updated_at
             WHERE id = :id',
            $bindings
        );
    }

    public function paginateForUser(?int $userId, bool $isAdmin, array $filters, array $pager): array
    {
        [$whereSql, $bindings] = $this->buildFilters($userId, $isAdmin, $filters);
        [$sortColumn, $sortDirection] = $this->sortParts($filters);
        $sql = "SELECT qr_codes.*, users.name AS owner_name
                FROM qr_codes
                INNER JOIN users ON users.id = qr_codes.user_id
                {$whereSql}
                ORDER BY {$sortColumn} {$sortDirection}, qr_codes.created_at DESC
                LIMIT :limit OFFSET :offset";
        $statement = $this->db->prepare($sql);

        foreach ($bindings as $key => $value) {
            $statement->bindValue(':' . $key, $value);
        }

        $statement->bindValue(':limit', $pager['per_page'], \PDO::PARAM_INT);
        $statement->bindValue(':offset', $pager['offset'], \PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function countFiltered(?int $userId, bool $isAdmin, array $filters): int
    {
        [$whereSql, $bindings] = $this->buildFilters($userId, $isAdmin, $filters);
        $row = $this->fetch("SELECT COUNT(*) AS aggregate FROM qr_codes {$whereSql}", $bindings);

        return (int) ($row['aggregate'] ?? 0);
    }

    public function findForUser(int $id, ?int $userId, bool $isAdmin): ?array
    {
        $sql = 'SELECT qr_codes.*, users.name AS owner_name, users.email AS owner_email
                FROM qr_codes
                INNER JOIN users ON users.id = qr_codes.user_id
                WHERE qr_codes.id = :id';
        $bindings = ['id' => $id];

        if (!$isAdmin) {
            $sql .= ' AND qr_codes.user_id = :user_id';
            $bindings['user_id'] = $userId;
        }

        return $this->fetch($sql . ' LIMIT 1', $bindings);
    }

    public function findByToken(string $token): ?array
    {
        return $this->fetch(
            'SELECT qr_codes.*, users.name AS owner_name, users.email AS owner_email
             FROM qr_codes
             INNER JOIN users ON users.id = qr_codes.user_id
             WHERE qr_codes.dynamic_token = :token LIMIT 1',
            ['token' => $token]
        );
    }

    public function findByVerificationToken(string $token): ?array
    {
        return $this->fetch(
            'SELECT qr_codes.*, users.name AS owner_name, users.email AS owner_email
             FROM qr_codes
             INNER JOIN users ON users.id = qr_codes.user_id
             WHERE qr_codes.verification_token = :token LIMIT 1',
            ['token' => $token]
        );
    }

    public function deleteQr(int $id, ?int $userId, bool $isAdmin): bool
    {
        $sql = 'DELETE FROM qr_codes WHERE id = :id';
        $bindings = ['id' => $id];

        if (!$isAdmin) {
            $sql .= ' AND user_id = :user_id';
            $bindings['user_id'] = $userId;
        }

        return $this->execute($sql, $bindings);
    }

    public function countSummary(?int $userId, bool $isAdmin): array
    {
        $bindings = [];
        $where = '';

        if (!$isAdmin && $userId) {
            $where = ' WHERE user_id = :user_id';
            $bindings['user_id'] = $userId;
        }

        $row = $this->fetch(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN type = 'dynamic' THEN 1 ELSE 0 END) AS dynamic_total,
                SUM(CASE WHEN type = 'static' THEN 1 ELSE 0 END) AS static_total,
                SUM(CASE WHEN expires_at IS NOT NULL AND expires_at < NOW() THEN 1 ELSE 0 END) AS expired_total,
                SUM(CASE WHEN is_active = 1 AND (expires_at IS NULL OR expires_at >= NOW()) THEN 1 ELSE 0 END) AS active_total
             FROM qr_codes{$where}",
            $bindings
        );

        return $row ?: ['total' => 0, 'dynamic_total' => 0, 'static_total' => 0, 'expired_total' => 0, 'active_total' => 0];
    }

    public function topScanned(?int $userId, bool $isAdmin, int $limit = 5): array
    {
        $sql = "SELECT qr_codes.id, qr_codes.name, COUNT(scans.id) AS scan_total
                FROM qr_codes
                LEFT JOIN scans ON scans.qr_code_id = qr_codes.id";
        $bindings = [];

        if (!$isAdmin && $userId) {
            $sql .= ' WHERE qr_codes.user_id = :user_id';
            $bindings['user_id'] = $userId;
        }

        $sql .= ' GROUP BY qr_codes.id, qr_codes.name ORDER BY scan_total DESC, qr_codes.created_at DESC LIMIT :limit';
        $statement = $this->db->prepare($sql);

        foreach ($bindings as $key => $value) {
            $statement->bindValue(':' . $key, $value);
        }

        $statement->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function setLastScanned(int $id): void
    {
        $this->execute('UPDATE qr_codes SET last_scanned_at = :last_scanned_at WHERE id = :id', [
            'id' => $id,
            'last_scanned_at' => now(),
        ]);
    }

    public function findManyByIds(array $ids, ?int $userId, bool $isAdmin): array
    {
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT * FROM qr_codes WHERE id IN ({$placeholders})";
        $bindings = $ids;

        if (!$isAdmin && $userId) {
            $sql .= ' AND user_id = ?';
            $bindings[] = $userId;
        }

        $statement = $this->db->prepare($sql);
        $statement->execute($bindings);

        return $statement->fetchAll();
    }

    private function buildFilters(?int $userId, bool $isAdmin, array $filters): array
    {
        $where = [];
        $bindings = [];

        if (!$isAdmin && $userId) {
            $where[] = 'qr_codes.user_id = :user_id';
            $bindings['user_id'] = $userId;
        }

        if (($filters['search'] ?? '') !== '') {
            $where[] = '(qr_codes.name LIKE :search OR qr_codes.dynamic_token LIKE :search OR qr_codes.destination_url LIKE :search)';
            $bindings['search'] = '%' . $filters['search'] . '%';
        }

        if (($filters['type'] ?? '') !== '') {
            $where[] = 'qr_codes.type = :type';
            $bindings['type'] = $filters['type'];
        }

        if (($filters['qr_type'] ?? '') !== '') {
            $where[] = 'qr_codes.qr_type = :qr_type';
            $bindings['qr_type'] = $filters['qr_type'];
        }

        if (($filters['status'] ?? '') === 'active') {
            $where[] = 'qr_codes.is_active = 1';
        }

        if (($filters['status'] ?? '') === 'expired') {
            $where[] = 'qr_codes.expires_at IS NOT NULL AND qr_codes.expires_at < NOW()';
        }

        $sql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        return [$sql, $bindings];
    }

    private function bindings(array $data): array
    {
        return [
            'user_id' => $data['user_id'],
            'name' => $data['name'],
            'slug' => $data['slug'],
            'type' => $data['type'],
            'qr_type' => $data['qr_type'],
            'dynamic_token' => $data['dynamic_token'],
            'destination_url' => $data['destination_url'],
            'payload' => $data['payload'],
            'meta_data' => $data['meta_data'],
            'foreground_color' => $data['foreground_color'],
            'background_color' => $data['background_color'],
            'size' => $data['size'],
            'margin' => $data['margin'],
            'logo_path' => $data['logo_path'],
            'png_path' => $data['png_path'],
            'svg_path' => $data['svg_path'],
            'pdf_path' => $data['pdf_path'],
            'password_hash' => $data['password_hash'],
            'expires_at' => $data['expires_at'],
            'is_active' => (int) $data['is_active'],
            'custom_domain' => $data['custom_domain'],
            'short_url' => $data['short_url'],
            'scan_notify_email' => $data['scan_notify_email'],
            'scan_notify_enabled' => (int) $data['scan_notify_enabled'],
            'verification_enabled' => (int) ($data['verification_enabled'] ?? 0),
            'verification_token' => $data['verification_token'],
            'created_at' => $data['created_at'] ?? now(),
            'updated_at' => now(),
        ];
    }

    private function sortParts(array $filters): array
    {
        $columnMap = [
            'name' => 'qr_codes.name',
            'type' => 'qr_codes.type',
            'created_at' => 'qr_codes.created_at',
            'updated_at' => 'qr_codes.updated_at',
            'last_scanned_at' => 'qr_codes.last_scanned_at',
        ];
        $sort = $filters['sort'] ?? 'created_at';
        $direction = strtolower((string) ($filters['direction'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';

        return [$columnMap[$sort] ?? 'qr_codes.created_at', $direction];
    }
}
