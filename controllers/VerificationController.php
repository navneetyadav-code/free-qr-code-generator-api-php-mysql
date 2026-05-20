<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\QrCode;

final class VerificationController extends Controller
{
    public function show(string $token): void
    {
        $qrCode = (new QrCode())->findByVerificationToken($token);

        if (!$qrCode || !(bool) $qrCode['verification_enabled']) {
            http_response_code(404);
            require base_path('views/errors/404.php');
            exit;
        }

        $this->view('verification/show', [
            '_layout' => 'guest',
            'pageTitle' => 'Verification',
            'qrCode' => $qrCode,
            'meta' => qr_meta($qrCode['meta_data']),
        ]);
    }
}
