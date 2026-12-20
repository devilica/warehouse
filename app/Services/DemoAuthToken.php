<?php

namespace App\Services;

use App\Models\User;

class DemoAuthToken
{
    public function issue(User $user): string
    {
        $payload = $user->id.'.'.now()->addDays(7)->timestamp;

        return $payload.'.'.$this->sign($payload);
    }

    public function userIdFrom(?string $token): ?int
    {
        if (! is_string($token) || $token === '') {
            return null;
        }

        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            return null;
        }

        [$userId, $expires, $signature] = $parts;

        if (! ctype_digit($userId) || ! ctype_digit($expires)) {
            return null;
        }

        if ((int) $expires < now()->timestamp) {
            return null;
        }

        $payload = $userId.'.'.$expires;

        if (! hash_equals($this->sign($payload), $signature)) {
            return null;
        }

        return (int) $userId;
    }

    private function sign(string $payload): string
    {
        return hash_hmac('sha256', $payload, $this->key());
    }

    private function key(): string
    {
        $key = (string) config('app.key');

        if (str_starts_with($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);

            if (is_string($decoded) && $decoded !== '') {
                return $decoded;
            }
        }

        return $key;
    }
}
