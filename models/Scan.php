<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Scan extends Model
{
    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO scans (
                qr_code_id, scan_token, ip_address, user_agent, browser, os_name, device_type,
                country_name, city_name, referrer, scanned_at, created_at
             ) VALUES (
                :qr_code_id, :scan_token, :ip_address, :user_agent, :browser, :os_name, :device_type,
                :country_name, :city_name, :referrer, :scanned_at, :created_at
             )',
            [
                'qr_code_id' => $data['qr_code_id'],
                'scan_token' => $data['scan_token'],
                'ip_address' => $data['ip_address'],
                'user_agent' => $data['user_agent'],
                'browser' => $data['browser'],
                'os_name' => $data['os_name'],
                'device_type' => $data['device_type'],
                'country_name' => $data['country_name'],
                'city_name' => $data['city_name'],
                'referrer' => $data['referrer'],
                'scanned_at' => $data['scanned_at'] ?? now(),
                'created_at' => now(),
            ]
        );
    }

    public function totalForUser(?int $userId, bool $isAdmin): int
    {
        $sql = 'SELECT COUNT(scans.id) AS aggregate FROM scans INNER JOIN qr_codes ON qr_codes.id = scans.qr_code_id';
        $bindings = [];

        if (!$isAdmin && $userId) {
            $sql .= ' WHERE qr_codes.user_id = :user_id';
            $bindings['user_id'] = $userId;
        }

        $row = $this->fetch($sql, $bindings);

        return (int) ($row['aggregate'] ?? 0);
    }

    public function uniqueForUser(?int $userId, bool $isAdmin): int
    {
        $sql = 'SELECT COUNT(DISTINCT CONCAT(scans.qr_code_id, ":", scans.ip_address)) AS aggregate
                FROM scans
                INNER JOIN qr_codes ON qr_codes.id = scans.qr_code_id';
        $bindings = [];

        if (!$isAdmin && $userId) {
            $sql .= ' WHERE qr_codes.user_id = :user_id';
            $bindings['user_id'] = $userId;
        }

        $row = $this->fetch($sql, $bindings);

        return (int) ($row['aggregate'] ?? 0);
    }

    public function totalForQr(int $qrId): int
    {
        $row = $this->fetch('SELECT COUNT(*) AS aggregate FROM scans WHERE qr_code_id = :qr_code_id', ['qr_code_id' => $qrId]);

        return (int) ($row['aggregate'] ?? 0);
    }

    public function uniqueForQr(int $qrId): int
    {
        $row = $this->fetch(
            'SELECT COUNT(DISTINCT ip_address) AS aggregate FROM scans WHERE qr_code_id = :qr_code_id',
            ['qr_code_id' => $qrId]
        );

        return (int) ($row['aggregate'] ?? 0);
    }

    public function recentForUser(?int $userId, bool $isAdmin, int $limit = 10): array
    {
        $sql = "SELECT scans.*, qr_codes.name
                FROM scans
                INNER JOIN qr_codes ON qr_codes.id = scans.qr_code_id";
        $bindings = [];

        if (!$isAdmin && $userId) {
            $sql .= ' WHERE qr_codes.user_id = :user_id';
            $bindings['user_id'] = $userId;
        }

        $sql .= ' ORDER BY scans.scanned_at DESC LIMIT :limit';
        $statement = $this->db->prepare($sql);

        foreach ($bindings as $key => $value) {
            $statement->bindValue(':' . $key, $value);
        }

        $statement->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function dailySeriesForUser(?int $userId, bool $isAdmin, int $days = 14): array
    {
        $sql = "SELECT DATE(scans.scanned_at) AS scan_date, COUNT(scans.id) AS scan_total
                FROM scans
                INNER JOIN qr_codes ON qr_codes.id = scans.qr_code_id
                WHERE scans.scanned_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)";
        $bindings = ['days' => $days];

        if (!$isAdmin && $userId) {
            $sql .= ' AND qr_codes.user_id = :user_id';
            $bindings['user_id'] = $userId;
        }

        $sql .= ' GROUP BY DATE(scans.scanned_at) ORDER BY scan_date ASC';
        $statement = $this->db->prepare($sql);
        $statement->bindValue(':days', $days, \PDO::PARAM_INT);

        if (isset($bindings['user_id'])) {
            $statement->bindValue(':user_id', $bindings['user_id'], \PDO::PARAM_INT);
        }

        $statement->execute();

        return $statement->fetchAll();
    }

    public function dailySeriesForQr(int $qrId, int $days = 14): array
    {
        $statement = $this->db->prepare(
            'SELECT DATE(scanned_at) AS scan_date, COUNT(id) AS scan_total
             FROM scans
             WHERE qr_code_id = :qr_code_id
               AND scanned_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
             GROUP BY DATE(scanned_at)
             ORDER BY scan_date ASC'
        );
        $statement->bindValue(':qr_code_id', $qrId, \PDO::PARAM_INT);
        $statement->bindValue(':days', $days, \PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function weeklySeriesForQr(int $qrId, int $weeks = 8): array
    {
        $statement = $this->db->prepare(
            'SELECT YEARWEEK(scanned_at, 1) AS scan_week, COUNT(id) AS scan_total
             FROM scans
             WHERE qr_code_id = :qr_code_id
               AND scanned_at >= DATE_SUB(CURDATE(), INTERVAL :weeks WEEK)
             GROUP BY YEARWEEK(scanned_at, 1)
             ORDER BY scan_week ASC'
        );
        $statement->bindValue(':qr_code_id', $qrId, \PDO::PARAM_INT);
        $statement->bindValue(':weeks', $weeks, \PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function deviceBreakdownForQr(int $qrId): array
    {
        return $this->fetchAll(
            'SELECT device_type, COUNT(id) AS total
             FROM scans
             WHERE qr_code_id = :qr_code_id
             GROUP BY device_type
             ORDER BY total DESC',
            ['qr_code_id' => $qrId]
        );
    }
}
