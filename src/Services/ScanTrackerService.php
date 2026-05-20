<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\Request;
use App\Models\QrCode;
use App\Models\Scan;
use Detection\MobileDetect;
use Jaybizzle\CrawlerDetect\CrawlerDetect;

final class ScanTrackerService
{
    public function __construct(
        private readonly Scan $scanModel = new Scan(),
        private readonly QrCode $qrCodeModel = new QrCode(),
        private readonly RateLimiter $rateLimiter = new RateLimiter(),
        private readonly MailerService $mailer = new MailerService(),
    ) {
    }

    public function shouldTrack(Request $request, array $qrCode): bool
    {
        $key = sprintf('scan:%s:%s', $qrCode['dynamic_token'] ?: $qrCode['id'], $request->ip());

        return !$this->rateLimiter->tooManyAttempts(
            $key,
            (int) config('app.scan_rate_limit', 60),
            (int) config('app.scan_rate_window', 60)
        );
    }

    public function track(Request $request, array $qrCode): void
    {
        $userAgent = $request->userAgent();
        $crawler = new CrawlerDetect();

        if ($crawler->isCrawler($userAgent)) {
            return;
        }

        $detect = new MobileDetect(null, ['autoInitOfHttpHeaders' => false]);
        $detect->setUserAgent($userAgent);
        $deviceType = 'Desktop';

        if ($detect->isTablet()) {
            $deviceType = 'Tablet';
        } elseif ($detect->isMobile()) {
            $deviceType = 'Mobile';
        }

        $scanId = $this->scanModel->create([
            'qr_code_id' => (int) $qrCode['id'],
            'scan_token' => $qrCode['dynamic_token'],
            'ip_address' => $request->ip(),
            'user_agent' => $userAgent,
            'browser' => $this->detectBrowser($userAgent),
            'os_name' => $this->detectOs($userAgent),
            'device_type' => $deviceType,
            'country_name' => null,
            'city_name' => null,
            'referrer' => $_SERVER['HTTP_REFERER'] ?? null,
            'scanned_at' => now(),
        ]);

        if ($scanId > 0) {
            $this->qrCodeModel->setLastScanned((int) $qrCode['id']);
            $this->sendNotification($qrCode, $request, $deviceType);
        }
    }

    private function sendNotification(array $qrCode, Request $request, string $deviceType): void
    {
        if (!(bool) $qrCode['scan_notify_enabled'] || empty($qrCode['scan_notify_email'])) {
            return;
        }

        $subject = 'QR scan alert: ' . $qrCode['name'];
        $html = sprintf(
            '<h2>New QR Scan</h2><p><strong>%s</strong> was scanned on %s.</p><p>IP: %s<br>Device: %s<br>Browser: %s</p>',
            e($qrCode['name']),
            e(now()),
            e($request->ip()),
            e($deviceType),
            e($this->detectBrowser($request->userAgent()))
        );

        $this->mailer->send((string) $qrCode['scan_notify_email'], (string) $qrCode['owner_name'], $subject, $html);
    }

    private function detectBrowser(string $userAgent): string
    {
        foreach ([
            'Edge' => 'Edg',
            'Chrome' => 'Chrome',
            'Firefox' => 'Firefox',
            'Safari' => 'Safari',
            'Opera' => 'OPR',
        ] as $name => $needle) {
            if (str_contains($userAgent, $needle)) {
                return $name;
            }
        }

        return 'Unknown';
    }

    private function detectOs(string $userAgent): string
    {
        foreach ([
            'Windows' => 'Windows',
            'Android' => 'Android',
            'iOS' => 'iPhone',
            'macOS' => 'Macintosh',
            'Linux' => 'Linux',
        ] as $name => $needle) {
            if (str_contains($userAgent, $needle)) {
                return $name;
            }
        }

        return 'Unknown';
    }
}
