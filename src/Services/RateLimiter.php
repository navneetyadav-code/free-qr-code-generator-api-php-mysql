<?php

declare(strict_types=1);

namespace App\Services;

final class RateLimiter
{
    public function tooManyAttempts(string $key, int $maxAttempts, int $windowSeconds): bool
    {
        $file = storage_path('cache/' . sha1($key) . '.json');
        $now = time();
        $payload = ['count' => 0, 'expires_at' => $now + $windowSeconds];

        if (file_exists($file)) {
            $decoded = json_decode((string) file_get_contents($file), true);

            if (is_array($decoded) && ($decoded['expires_at'] ?? 0) >= $now) {
                $payload = $decoded;
            }
        }

        if (($payload['expires_at'] ?? 0) < $now) {
            $payload = ['count' => 0, 'expires_at' => $now + $windowSeconds];
        }

        $payload['count'] = (int) ($payload['count'] ?? 0) + 1;
        file_put_contents($file, json_encode($payload));

        return $payload['count'] > $maxAttempts;
    }
}
