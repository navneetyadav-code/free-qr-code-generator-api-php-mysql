<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Paginator;
use App\Core\Session;
use App\Core\Validator;
use App\Models\QrCode;
use App\Services\AnalyticsService;
use App\Services\QrCodeService;
use App\Services\QrPayloadService;

final class QrCodeController extends Controller
{
    private QrCode $qrModel;
    private QrCodeService $qrService;
    private QrPayloadService $payloadService;

    public function __construct()
    {
        parent::__construct();
        $this->qrModel = new QrCode();
        $this->qrService = new QrCodeService();
        $this->payloadService = new QrPayloadService();
    }

    public function index(): void
    {
        $filters = [
            'search' => trim((string) $this->request->query('search', '')),
            'type' => trim((string) $this->request->query('type', '')),
            'qr_type' => trim((string) $this->request->query('qr_type', '')),
            'status' => trim((string) $this->request->query('status', '')),
            'sort' => trim((string) $this->request->query('sort', 'created_at')),
            'direction' => trim((string) $this->request->query('direction', 'desc')),
        ];

        $total = $this->qrModel->countFiltered(Auth::id(), Auth::isAdmin(), $filters);
        $pager = Paginator::fromRequest($total, 10);
        $qrCodes = $this->qrModel->paginateForUser(Auth::id(), Auth::isAdmin(), $filters, $pager);

        $this->view('qr_codes/index', [
            'pageTitle' => 'QR Codes',
            'qrCodes' => $qrCodes,
            'filters' => $filters,
            'pager' => $pager,
        ]);
    }

    public function create(): void
    {
        $this->view('qr_codes/create', [
            'pageTitle' => 'Create QR Code',
            'qrCode' => null,
            'existingLogoPath' => null,
        ]);
    }

    public function store(): void
    {
        $payload = $this->preparePayload();
        $payload['user_id'] = (int) Auth::id();
        $payload['created_at'] = now();
        $payload['slug'] = str_slug($payload['name']);

        $id = $this->qrModel->create($payload);
        $this->redirect('/qr-codes/' . $id, 'success', 'QR code created successfully.');
    }

    public function show(string $id): void
    {
        $qrCode = $this->findOwnedQr((int) $id);
        $stats = (new AnalyticsService())->qrStats((int) $qrCode['id']);

        $this->view('qr_codes/show', [
            'pageTitle' => $qrCode['name'],
            'qrCode' => $qrCode,
            'stats' => $stats,
            'verificationUrl' => !empty($qrCode['verification_enabled']) && !empty($qrCode['verification_token'])
                ? $this->qrService->buildVerificationUrl($qrCode['verification_token'], $qrCode['custom_domain'])
                : null,
        ]);
    }

    public function edit(string $id): void
    {
        $qrCode = $this->findOwnedQr((int) $id);

        $this->view('qr_codes/edit', [
            'pageTitle' => 'Edit QR Code',
            'qrCode' => $qrCode,
            'existingLogoPath' => $qrCode['logo_path'] ?? null,
        ]);
    }

    public function update(string $id): void
    {
        $existing = $this->findOwnedQr((int) $id);
        $payload = $this->preparePayload($existing);
        $payload['user_id'] = (int) $existing['user_id'];
        $payload['created_at'] = $existing['created_at'];
        $payload['slug'] = str_slug($payload['name']);

        $this->qrModel->updateQr((int) $id, $payload);
        $this->redirect('/qr-codes/' . $id, 'success', 'QR code updated successfully.');
    }

    public function destroy(string $id): void
    {
        $this->findOwnedQr((int) $id);
        $this->qrModel->deleteQr((int) $id, Auth::id(), Auth::isAdmin());
        $this->redirect('/qr-codes', 'success', 'QR code deleted.');
    }

    public function duplicate(string $id): void
    {
        $existing = $this->findOwnedQr((int) $id);
        $copy = $existing;
        $copy['name'] = $existing['name'] . ' Copy';
        $copy['dynamic_token'] = $existing['type'] === 'dynamic' ? random_token(10) : null;
        $copy['short_url'] = $copy['dynamic_token'] ? $this->qrService->buildShortUrl($copy['dynamic_token'], $existing['custom_domain']) : null;
        $copy['verification_token'] = !empty($existing['verification_enabled']) ? random_token(12) : null;
        $copy['created_at'] = now();
        $copy['updated_at'] = now();
        $copy['password_hash'] = null;
        $copy['pdf_path'] = null;
        $copy['user_id'] = (int) Auth::id();

        $newId = $this->qrModel->create($copy);
        $this->redirect('/qr-codes/' . $newId, 'success', 'QR code duplicated.');
    }

    public function bulkUpload(): void
    {
        $file = $this->request->file('csv_file');

        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->redirect('/qr-codes', 'error', 'Please upload a valid CSV file.');
        }

        $handle = fopen($file['tmp_name'], 'rb');

        if (!$handle) {
            $this->redirect('/qr-codes', 'error', 'Could not read the uploaded CSV.');
        }

        $headers = fgetcsv($handle) ?: [];
        $created = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $item = array_combine($headers, $row);

            if (!$item) {
                continue;
            }

            try {
                $payload = $this->preparePayload(null, $item, true);
                $payload['user_id'] = (int) Auth::id();
                $payload['created_at'] = now();
                $payload['slug'] = str_slug($payload['name']);
                $this->qrModel->create($payload);
                $created++;
            } catch (\Throwable) {
                continue;
            }
        }

        fclose($handle);
        $this->redirect('/qr-codes', 'success', $created . ' QR codes imported successfully.');
    }

    public function download(string $id, string $format): void
    {
        $qrCode = $this->findOwnedQr((int) $id);
        $format = strtolower($format);

        if ($format === 'png') {
            $path = public_path($qrCode['png_path']);
            header('Content-Type: image/png');
            header('Content-Disposition: attachment; filename="' . str_slug($qrCode['name']) . '.png"');
            readfile($path);
            exit;
        }

        if ($format === 'svg') {
            $path = public_path($qrCode['svg_path']);
            header('Content-Type: image/svg+xml');
            header('Content-Disposition: attachment; filename="' . str_slug($qrCode['name']) . '.svg"');
            readfile($path);
            exit;
        }

        if ($format === 'pdf') {
            $path = public_path($qrCode['pdf_path'] ?: $this->qrService->generatePdf($qrCode));
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . str_slug($qrCode['name']) . '.pdf"');
            readfile($path);
            exit;
        }

        $this->redirect('/qr-codes/' . $id, 'error', 'Unsupported export format.');
    }

    public function exportZip(): void
    {
        $ids = array_map('intval', (array) $this->request->input('qr_ids', []));
        $qrCodes = $this->qrModel->findManyByIds($ids, Auth::id(), Auth::isAdmin());

        if ($qrCodes === []) {
            $this->redirect('/qr-codes', 'error', 'Select at least one QR code to export.');
        }

        $zipPath = $this->qrService->generateZip($qrCodes);
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="qr-export-' . date('Ymd-His') . '.zip"');
        readfile($zipPath);
        exit;
    }

    private function preparePayload(?array $existingRecord = null, ?array $csvRow = null, bool $fromCsv = false): array
    {
        $input = $fromCsv ? ($csvRow ?? []) : $this->request->all();
        [$validated, $errors] = Validator::make($input, [
            'name' => ['required', 'min:2', 'max:190'],
            'type' => ['required', 'in:static,dynamic'],
            'qr_type' => ['required', 'in:url,text,wifi,vcard,email,sms'],
            'foreground_color' => ['required'],
            'background_color' => ['required'],
        ]);

        if (!$fromCsv) {
            Session::put('_old_input', $input);
        }

        if (($input['qr_type'] ?? '') === 'url' && ($input['type'] ?? '') === 'dynamic') {
            if (trim((string) ($input['destination_url'] ?? '')) === '') {
                $errors['destination_url'][] = 'Dynamic URL QR codes require a destination URL.';
            }
        }

        if (($input['qr_type'] ?? '') === 'url' && ($input['type'] ?? '') === 'static') {
            if (trim((string) ($input['url'] ?? '')) === '') {
                $errors['url'][] = 'Please enter the URL to encode.';
            }
        }

        if ($errors) {
            Session::flash('errors', $errors);
            $this->redirect($existingRecord ? '/qr-codes/' . $existingRecord['id'] . '/edit' : '/qr-codes/create');
        }

        $type = $validated['type'];
        $qrType = $type === 'dynamic' ? 'url' : $validated['qr_type'];
        $dynamicToken = $type === 'dynamic' ? ($existingRecord['dynamic_token'] ?? random_token(10)) : null;
        $destination = $type === 'dynamic'
            ? $this->payloadService->normalizeUrl((string) ($input['destination_url'] ?? $input['url'] ?? ''))
            : null;
        $prepared = $this->payloadService->buildPayload(array_merge($input, [
            'qr_type' => $qrType,
            'url' => $type === 'dynamic' ? $this->qrService->buildShortUrl($dynamicToken, $input['custom_domain'] ?? null) : ($input['url'] ?? ''),
        ]));

        if ($type === 'dynamic') {
            $prepared['payload'] = $this->qrService->buildShortUrl($dynamicToken, $input['custom_domain'] ?? null);
            $prepared['destination_url'] = $destination;
            $prepared['meta']['destination_url'] = $destination;
        }

        $logoPath = $fromCsv
            ? ($csvRow['logo_path'] ?? null)
            : $this->qrService->storeLogo($this->request->file('logo'), $existingRecord['logo_path'] ?? null, !empty($input['remove_logo']));

        $assetBundle = $this->qrService->generateAssets([
            'payload' => $prepared['payload'],
            'foreground_color' => $input['foreground_color'] ?? '#111827',
            'background_color' => $input['background_color'] ?? '#ffffff',
            'size' => (int) ($input['size'] ?? 320),
            'margin' => (int) ($input['margin'] ?? 10),
            'logo_path' => $logoPath,
        ]);

        return [
            'name' => trim((string) $validated['name']),
            'type' => $type,
            'qr_type' => $qrType,
            'dynamic_token' => $dynamicToken,
            'destination_url' => $type === 'dynamic' ? $destination : ($prepared['destination_url'] ?? null),
            'payload' => $prepared['payload'],
            'meta_data' => json_encode($prepared['meta'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'foreground_color' => $input['foreground_color'] ?? '#111827',
            'background_color' => $input['background_color'] ?? '#ffffff',
            'size' => max(180, min(1024, (int) ($input['size'] ?? 320))),
            'margin' => max(0, min(30, (int) ($input['margin'] ?? 10))),
            'logo_path' => $logoPath,
            'png_path' => $assetBundle['png_path'],
            'svg_path' => $assetBundle['svg_path'],
            'pdf_path' => $assetBundle['pdf_path'],
            'password_hash' => !empty($input['remove_access_password'])
                ? null
                : (trim((string) ($input['access_password'] ?? '')) !== ''
                    ? password_hash((string) $input['access_password'], PASSWORD_BCRYPT)
                    : ($existingRecord['password_hash'] ?? null)),
            'expires_at' => trim((string) ($input['expires_at'] ?? '')) !== '' ? date('Y-m-d H:i:s', strtotime((string) $input['expires_at'])) : null,
            'is_active' => !empty($input['is_active']) ? 1 : 0,
            'custom_domain' => trim((string) ($input['custom_domain'] ?? '')) ?: null,
            'short_url' => $type === 'dynamic' ? $this->qrService->buildShortUrl($dynamicToken, $input['custom_domain'] ?? null) : null,
            'scan_notify_email' => trim((string) ($input['scan_notify_email'] ?? '')) ?: null,
            'scan_notify_enabled' => !empty($input['scan_notify_enabled']) ? 1 : 0,
            'verification_enabled' => !empty($input['verification_enabled']) ? 1 : 0,
            'verification_token' => !empty($input['verification_enabled'])
                ? ($existingRecord['verification_token'] ?? random_token(12))
                : null,
        ];
    }

    private function findOwnedQr(int $id): array
    {
        $qrCode = $this->qrModel->findForUser($id, Auth::id(), Auth::isAdmin());

        if (!$qrCode) {
            http_response_code(404);
            require base_path('views/errors/404.php');
            exit;
        }

        return $qrCode;
    }
}
