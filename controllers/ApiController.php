<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\ApiKey;
use App\Models\QrCode;
use App\Services\AnalyticsService;
use App\Services\QrCodeService;
use App\Services\QrPayloadService;
use App\Services\RateLimiter;
use App\Services\ScanTrackerService;

final class ApiController extends Controller
{
    public function generate(): void
    {
        $actor = $this->authorizeApiAccess('generate');
        $this->enforceApiRateLimit('generate:' . ($actor['key'] ?? $this->request->ip()), 60, 60);

        $payloadService = new QrPayloadService();
        $qrService = new QrCodeService();
        $type = (string) $this->request->input('type', 'static');
        $qrType = $type === 'dynamic' ? 'url' : (string) $this->request->input('qr_type', 'url');
        $token = $type === 'dynamic' ? random_token(10) : null;

        $existingLogoPath = $this->request->input('remove_logo')
            ? null
            : (trim((string) $this->request->input('existing_logo_path', '')) ?: null);
        $customDomain = (string) $this->request->input('custom_domain', '');
        $verificationEnabled = (bool) $this->request->input('verification_enabled');
        $verificationToken = $verificationEnabled ? ((string) $this->request->input('verification_token', '') ?: random_token(12)) : null;

        $data = $payloadService->buildPayload(array_merge($this->request->all(), [
            'qr_type' => $qrType,
            'url' => $type === 'dynamic'
                ? $qrService->buildShortUrl($token, $customDomain)
                : (string) $this->request->input('url', ''),
        ]));

        if ($type === 'dynamic') {
            $data['payload'] = $qrService->buildShortUrl($token, $customDomain);
            $data['destination_url'] = $payloadService->normalizeUrl((string) $this->request->input('destination_url', ''));
        }

        $assets = $qrService->generateAssets([
            'payload' => $data['payload'],
            'foreground_color' => (string) $this->request->input('foreground_color', '#111827'),
            'background_color' => (string) $this->request->input('background_color', '#ffffff'),
            'size' => (int) $this->request->input('size', 320),
            'margin' => (int) $this->request->input('margin', 10),
            'logo_path' => $existingLogoPath,
        ]);

        $this->respond([
            'preview' => [
                'type' => $type,
                'qr_type' => $qrType,
                'payload' => $data['payload'],
                'token' => $token,
                'short_url' => $type === 'dynamic' ? $data['payload'] : null,
                'destination_url' => $type === 'dynamic' ? ($data['destination_url'] ?? null) : null,
                'verification_url' => $verificationToken ? $qrService->buildVerificationUrl($verificationToken, $customDomain) : null,
                'preview_png_url' => app_url($assets['png_path']),
                'preview_svg_url' => app_url($assets['svg_path']),
            ],
        ], 'Preview generated successfully.');
    }

    public function stats(string $id): void
    {
        $actor = $this->authorizeApiAccess('stats');
        $this->enforceApiRateLimit('stats:' . ($actor['key'] ?? $this->request->ip()), 120, 60);
        $qrCode = (new QrCode())->findForUser((int) $id, $actor['user_id'], $actor['is_admin']);

        if (!$qrCode) {
            $this->respond([], 'QR code not found.', 404, false);
        }

        $this->respond((new AnalyticsService())->qrStats((int) $id), 'Statistics loaded.');
    }

    public function scan(string $token): void
    {
        $qrCode = (new QrCode())->findByToken($token);

        if (!$qrCode) {
            $this->respond([], 'QR code not found.', 404, false);
        }

        $tracker = new ScanTrackerService();

        if ($tracker->shouldTrack($this->request, $qrCode)) {
            $tracker->track($this->request, $qrCode);
        }

        $this->respond([
            'redirect_to' => $qrCode['destination_url'],
        ], 'Scan recorded.');
    }

    private function authorizeApiAccess(string $scope): array
    {
        if (Auth::check()) {
            return [
                'user_id' => Auth::id(),
                'is_admin' => Auth::isAdmin(),
                'scope' => $scope,
                'key' => null,
            ];
        }

        $authorization = trim((string) $this->request->header('Authorization', ''));
        $bearerToken = str_starts_with(strtolower($authorization), 'bearer ')
            ? trim(substr($authorization, 7))
            : '';
        $plainKey = trim((string) ($bearerToken ?: $this->request->header('X-API-Key') ?: $this->request->query('api_key', '')));

        if ($plainKey === '') {
            $this->respond([], 'Authentication required. Use your session or an API key.', 401, false);
        }

        $apiKey = (new ApiKey())->findActiveByKey($plainKey);

        if (!$apiKey) {
            $this->respond([], 'Invalid API key.', 401, false);
        }

        (new ApiKey())->touchLastUsed((int) $apiKey['id']);

        return [
            'user_id' => (int) $apiKey['user_id'],
            'is_admin' => $apiKey['role'] === 'admin',
            'scope' => $scope,
            'key' => $plainKey,
        ];
    }

    private function enforceApiRateLimit(string $key, int $maxAttempts, int $windowSeconds): void
    {
        if ((new RateLimiter())->tooManyAttempts('api:' . $key, $maxAttempts, $windowSeconds)) {
            $this->respond([], 'Too many requests. Please slow down.', 429, false);
        }
    }

    private function respond(array $data, string $message, int $status = 200, bool $success = true): void
    {
        $this->json([
            'success' => $success,
            'message' => $message,
            'data' => $data,
            'meta' => [
                'request_id' => random_token(16),
                'timestamp' => now(),
            ],
        ], $status);
    }
}
