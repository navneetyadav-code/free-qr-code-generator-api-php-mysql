<?php

declare(strict_types=1);

namespace App\Services;

final class QrPayloadService
{
    public function buildPayload(array $input): array
    {
        $qrType = $input['qr_type'];
        $meta = [];
        $payload = '';
        $destinationUrl = null;

        if ($qrType === 'url') {
            $url = $this->normalizeUrl((string) $input['url']);
            $payload = $url;
            $destinationUrl = $url;
            $meta = ['url' => $url];
        }

        if ($qrType === 'text') {
            $payload = trim((string) $input['text']);
            $meta = ['text' => $payload];
        }

        if ($qrType === 'wifi') {
            $wifi = [
                'ssid' => trim((string) $input['wifi_ssid']),
                'password' => trim((string) $input['wifi_password']),
                'encryption' => $input['wifi_encryption'] ?: 'WPA',
                'hidden' => !empty($input['wifi_hidden']),
            ];
            $payload = sprintf(
                'WIFI:T:%s;S:%s;P:%s;H:%s;;',
                $this->escapeWifiValue($wifi['encryption']),
                $this->escapeWifiValue($wifi['ssid']),
                $this->escapeWifiValue($wifi['password']),
                $wifi['hidden'] ? 'true' : 'false'
            );
            $meta = $wifi;
        }

        if ($qrType === 'vcard') {
            $meta = [
                'first_name' => trim((string) $input['first_name']),
                'last_name' => trim((string) $input['last_name']),
                'organization' => trim((string) $input['organization']),
                'job_title' => trim((string) $input['job_title']),
                'phone' => trim((string) $input['phone']),
                'email' => trim((string) $input['contact_email']),
                'website' => trim((string) $input['website']),
                'address' => trim((string) $input['address']),
            ];
            $payload = "BEGIN:VCARD\nVERSION:3.0\n";
            $payload .= 'N:' . $meta['last_name'] . ';' . $meta['first_name'] . "\n";
            $payload .= 'FN:' . trim($meta['first_name'] . ' ' . $meta['last_name']) . "\n";
            $payload .= 'ORG:' . $meta['organization'] . "\n";
            $payload .= 'TITLE:' . $meta['job_title'] . "\n";
            $payload .= 'TEL;TYPE=CELL:' . $meta['phone'] . "\n";
            $payload .= 'EMAIL:' . $meta['email'] . "\n";
            $payload .= 'URL:' . $meta['website'] . "\n";
            $payload .= 'ADR:;;' . $meta['address'] . "\n";
            $payload .= "END:VCARD";
        }

        if ($qrType === 'email') {
            $meta = [
                'email' => trim((string) $input['email_to']),
                'subject' => trim((string) $input['email_subject']),
                'body' => trim((string) $input['email_body']),
            ];
            $payload = 'mailto:' . $meta['email'] . '?subject=' . rawurlencode($meta['subject']) . '&body=' . rawurlencode($meta['body']);
        }

        if ($qrType === 'sms') {
            $meta = [
                'phone' => trim((string) $input['sms_phone']),
                'message' => trim((string) $input['sms_message']),
            ];
            $payload = 'SMSTO:' . $meta['phone'] . ':' . $meta['message'];
        }

        return [
            'payload' => $payload,
            'meta' => $meta,
            'destination_url' => $destinationUrl,
        ];
    }

    public function normalizeUrl(string $url): string
    {
        $url = trim($url);

        if ($url !== '' && !preg_match('#^https?://#i', $url)) {
            $url = 'https://' . $url;
        }

        return $url;
    }

    private function escapeWifiValue(string $value): string
    {
        return str_replace(['\\', ';', ',', ':'], ['\\\\', '\;', '\,', '\:'], $value);
    }
}
