<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\QrCode;
use App\Models\Scan;
use DateTimeImmutable;

final class AnalyticsService
{
    public function __construct(
        private readonly QrCode $qrModel = new QrCode(),
        private readonly Scan $scanModel = new Scan(),
    ) {
    }

    public function dashboard(?int $userId, bool $isAdmin): array
    {
        $qrCounts = $this->qrModel->countSummary($userId, $isAdmin);
        $scanTotal = $this->scanModel->totalForUser($userId, $isAdmin);
        $uniqueScans = $this->scanModel->uniqueForUser($userId, $isAdmin);
        $timeline = $this->fillDailySeries($this->scanModel->dailySeriesForUser($userId, $isAdmin, 14), 14);

        return [
            'counts' => [
                'total_qr_codes' => (int) $qrCounts['total'],
                'dynamic_qr_codes' => (int) $qrCounts['dynamic_total'],
                'static_qr_codes' => (int) $qrCounts['static_total'],
                'expired_qr_codes' => (int) $qrCounts['expired_total'],
                'active_qr_codes' => (int) $qrCounts['active_total'],
                'total_scans' => $scanTotal,
                'unique_scans' => $uniqueScans,
            ],
            'timeline' => $timeline,
            'recent_scans' => $this->scanModel->recentForUser($userId, $isAdmin, 8),
            'top_qr_codes' => $this->qrModel->topScanned($userId, $isAdmin, 5),
        ];
    }

    public function qrStats(int $qrId): array
    {
        return [
            'total_scans' => $this->scanModel->totalForQr($qrId),
            'unique_scans' => $this->scanModel->uniqueForQr($qrId),
            'daily' => $this->fillDailySeries($this->scanModel->dailySeriesForQr($qrId, 14), 14),
            'weekly' => $this->normalizeWeeklySeries($this->scanModel->weeklySeriesForQr($qrId, 8)),
            'devices' => $this->scanModel->deviceBreakdownForQr($qrId),
        ];
    }

    private function fillDailySeries(array $rows, int $days): array
    {
        $indexed = [];

        foreach ($rows as $row) {
            $indexed[$row['scan_date']] = (int) $row['scan_total'];
        }

        $labels = [];
        $data = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = (new DateTimeImmutable('today'))->modify("-{$i} days")->format('Y-m-d');
            $labels[] = (new DateTimeImmutable($date))->format('M d');
            $data[] = $indexed[$date] ?? 0;
        }

        return ['labels' => $labels, 'data' => $data];
    }

    private function normalizeWeeklySeries(array $rows): array
    {
        $labels = [];
        $data = [];

        foreach ($rows as $row) {
            $week = (string) $row['scan_week'];
            $labels[] = substr($week, 0, 4) . ' W' . substr($week, 4);
            $data[] = (int) $row['scan_total'];
        }

        return ['labels' => $labels, 'data' => $data];
    }
}
