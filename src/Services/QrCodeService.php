<?php

declare(strict_types=1);

namespace App\Services;

use Dompdf\Dompdf;
use ZipArchive;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Logo\Logo;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;

final class QrCodeService
{
    public function buildShortUrl(string $token, ?string $customDomain = null): string
    {
        if ($customDomain && !preg_match('#^https?://#i', $customDomain)) {
            $customDomain = 'https://' . ltrim($customDomain, '/');
        }

        $base = $customDomain ? rtrim($customDomain, '/') : rtrim((string) config('app.url'), '/');

        return $base . '/r/' . $token;
    }

    public function buildVerificationUrl(string $token, ?string $customDomain = null): string
    {
        if ($customDomain && !preg_match('#^https?://#i', $customDomain)) {
            $customDomain = 'https://' . ltrim($customDomain, '/');
        }

        $base = $customDomain ? rtrim($customDomain, '/') : rtrim((string) config('app.url'), '/');

        return $base . '/verify/' . $token;
    }

    public function storeLogo(?array $file, ?string $existingPath = null, bool $remove = false): ?string
    {
        if ($remove && $existingPath) {
            $this->deleteFile(public_path($existingPath));
            return null;
        }

        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $existingPath;
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Logo upload failed.');
        }

        $mime = mime_content_type($file['tmp_name']);
        $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/svg+xml' => 'svg'];

        if (!isset($allowed[$mime])) {
            throw new \RuntimeException('Unsupported logo format. Please upload PNG, JPG, or SVG.');
        }

        $extension = $allowed[$mime];
        $fileName = 'storage/logos/' . random_token(24) . '.' . $extension;
        $target = public_path($fileName);

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new \RuntimeException('Unable to save the uploaded logo.');
        }

        if ($existingPath && $existingPath !== $fileName) {
            $this->deleteFile(public_path($existingPath));
        }

        return $fileName;
    }

    public function generateAssets(array $payload): array
    {
        $hash = sha1(json_encode([
            $payload['payload'],
            $payload['foreground_color'],
            $payload['background_color'],
            $payload['size'],
            $payload['margin'],
            $payload['logo_path'],
        ], JSON_UNESCAPED_SLASHES));

        $pngPath = 'storage/qrs/' . $hash . '.png';
        $svgPath = 'storage/qrs/' . $hash . '.svg';
        $pdfPath = 'storage/exports/' . $hash . '.pdf';

        if (file_exists(public_path($pngPath)) && file_exists(public_path($svgPath))) {
            return [
                'png_path' => $pngPath,
                'svg_path' => $svgPath,
                'pdf_path' => file_exists(public_path($pdfPath)) ? $pdfPath : null,
            ];
        }

        $qrCode = new QrCode(
            data: $payload['payload'],
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: $payload['logo_path'] ? ErrorCorrectionLevel::High : ErrorCorrectionLevel::Medium,
            size: (int) $payload['size'],
            margin: (int) $payload['margin'],
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
            foregroundColor: $this->colorFromHex($payload['foreground_color']),
            backgroundColor: $this->colorFromHex($payload['background_color'])
        );

        $logo = $payload['logo_path'] ? new Logo(
            path: public_path($payload['logo_path']),
            resizeToWidth: max(40, (int) floor(((int) $payload['size']) * 0.18)),
            resizeToHeight: max(40, (int) floor(((int) $payload['size']) * 0.18)),
            punchoutBackground: true
        ) : null;

        $pngWriter = new PngWriter();
        $pngResult = $pngWriter->write($qrCode, $logo);
        $pngResult->saveToFile(public_path($pngPath));

        $svgWriter = new SvgWriter();
        $svgResult = $svgWriter->write($qrCode, $logo, null, [
            SvgWriter::WRITER_OPTION_EXCLUDE_XML_DECLARATION => true,
        ]);
        $svgResult->saveToFile(public_path($svgPath));

        return [
            'png_path' => $pngPath,
            'svg_path' => $svgPath,
            'pdf_path' => null,
        ];
    }

    public function generatePdf(array $qrCode): string
    {
        $hash = sha1(($qrCode['svg_path'] ?? '') . ($qrCode['name'] ?? '') . ($qrCode['short_url'] ?? ''));
        $pdfPath = 'storage/exports/' . $hash . '.pdf';

        if (file_exists(public_path($pdfPath))) {
            return $pdfPath;
        }

        $dompdf = new Dompdf();
        $imageData = base64_encode((string) file_get_contents(public_path($qrCode['png_path'])));
        $html = '<html><body style="font-family: DejaVu Sans, sans-serif; padding: 24px;">';
        $html .= '<h1 style="margin-bottom: 8px;">' . e($qrCode['name']) . '</h1>';
        $html .= '<p style="color: #475569;">Type: ' . e(ucfirst($qrCode['type'])) . ' / ' . e(strtoupper($qrCode['qr_type'])) . '</p>';
        $html .= '<div style="margin: 24px 0;"><img src="data:image/png;base64,' . $imageData . '" style="width: 320px; height: 320px;" alt="QR Code"></div>';
        $html .= '<p><strong>Destination:</strong> ' . e($qrCode['type'] === 'dynamic' ? ($qrCode['destination_url'] ?: $qrCode['short_url']) : $qrCode['payload']) . '</p>';
        if (!empty($qrCode['short_url'])) {
            $html .= '<p><strong>Short URL:</strong> ' . e($qrCode['short_url']) . '</p>';
        }
        $html .= '</body></html>';

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        file_put_contents(public_path($pdfPath), $dompdf->output());

        return $pdfPath;
    }

    public function generateZip(array $qrCodes): string
    {
        $zipPath = public_path('storage/exports/' . sha1(json_encode(array_column($qrCodes, 'id')) . now()) . '.zip');
        $zip = new ZipArchive();

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Could not create ZIP archive.');
        }

        foreach ($qrCodes as $qrCode) {
            $folder = str_slug($qrCode['name']) . '-' . $qrCode['id'];
            $zip->addFile(public_path($qrCode['png_path']), $folder . '/' . str_slug($qrCode['name']) . '.png');
            $zip->addFile(public_path($qrCode['svg_path']), $folder . '/' . str_slug($qrCode['name']) . '.svg');
            $pdfPath = public_path($qrCode['pdf_path'] ?: $this->generatePdf($qrCode));

            if (is_file($pdfPath)) {
                $zip->addFile($pdfPath, $folder . '/' . str_slug($qrCode['name']) . '.pdf');
            }
        }

        $zip->close();

        return $zipPath;
    }

    private function colorFromHex(string $hex): Color
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) !== 6) {
            $hex = '111827';
        }

        return new Color(
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2))
        );
    }

    private function deleteFile(string $file): void
    {
        if (is_file($file)) {
            unlink($file);
        }
    }
}
