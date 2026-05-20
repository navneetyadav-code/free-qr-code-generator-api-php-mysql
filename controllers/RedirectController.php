<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\QrCode;
use App\Services\ScanTrackerService;

final class RedirectController extends Controller
{
    public function handle(string $token): void
    {
        $qrCode = (new QrCode())->findByToken($token);

        if (!$qrCode || $qrCode['type'] !== 'dynamic') {
            http_response_code(404);
            require base_path('views/errors/404.php');
            exit;
        }

        if (!(bool) $qrCode['is_active']) {
            http_response_code(410);
            exit('This QR code is currently disabled.');
        }

        if ($qrCode['expires_at'] && strtotime((string) $qrCode['expires_at']) < time()) {
            http_response_code(410);
            exit('This QR code has expired.');
        }

        if ($qrCode['password_hash'] && !Session::get('qr_unlock_' . $token)) {
            redirect_to('/protected/' . $token);
        }

        $tracker = new ScanTrackerService();

        if ($tracker->shouldTrack($this->request, $qrCode)) {
            $tracker->track($this->request, $qrCode);
        }

        header('Location: ' . $qrCode['destination_url'], true, (int) config('app.redirect_status', 302));
        exit;
    }

    public function passwordGate(string $token): void
    {
        $qrCode = (new QrCode())->findByToken($token);

        if (!$qrCode) {
            http_response_code(404);
            require base_path('views/errors/404.php');
            exit;
        }

        $this->view('qr_codes/protected', [
            '_layout' => 'guest',
            'pageTitle' => 'Protected QR',
            'qrCode' => $qrCode,
        ]);
    }

    public function unlock(string $token): void
    {
        $qrCode = (new QrCode())->findByToken($token);

        if (!$qrCode || !$qrCode['password_hash']) {
            redirect_to('/r/' . $token);
        }

        if (!password_verify((string) $this->request->input('access_password'), $qrCode['password_hash'])) {
            $this->redirect('/protected/' . $token, 'error', 'Incorrect access password.');
        }

        Session::put('qr_unlock_' . $token, true);
        redirect_to('/r/' . $token);
    }
}
