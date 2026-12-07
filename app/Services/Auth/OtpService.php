<?php

namespace App\Services\Auth;

use App\Contracts\OtpSender;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public function __construct(
        private readonly OtpSender $sender,
    ) {}

    public function isEnabled(): bool
    {
        return (bool) config('wine.otp.enabled', true);
    }

    public function request(string $phone, string $purpose): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        $phone = $this->normalizePhone($phone);
        $rateKey = $this->rateKey($phone, $purpose);
        $limit = (int) config('wine.otp.request_rate_limit');

        if ((int) Cache::get($rateKey, 0) >= $limit) {
            throw ValidationException::withMessages([
                'phone' => ['Too many OTP requests. Please try again later.'],
            ]);
        }

        $code = $this->generateCode();
        $ttl = (int) config('wine.otp.ttl_seconds');

        Cache::put($this->codeKey($phone, $purpose), [
            'code' => $code,
            'attempts' => 0,
        ], $ttl);

        Cache::put($rateKey, (int) Cache::get($rateKey, 0) + 1, $ttl);

        $this->sender->send($phone, $code, $purpose);
    }

    public function verify(string $phone, string $code, string $purpose): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        $phone = $this->normalizePhone($phone);
        $key = $this->codeKey($phone, $purpose);
        $payload = Cache::get($key);

        if (! is_array($payload) || ! isset($payload['code'])) {
            throw ValidationException::withMessages([
                'otp' => ['Invalid or expired OTP.'],
            ]);
        }

        $maxAttempts = (int) config('wine.otp.max_attempts');

        if ((int) ($payload['attempts'] ?? 0) >= $maxAttempts) {
            Cache::forget($key);
            throw ValidationException::withMessages([
                'otp' => ['Too many invalid OTP attempts. Request a new code.'],
            ]);
        }

        if (! hash_equals((string) $payload['code'], (string) $code)) {
            $payload['attempts'] = (int) ($payload['attempts'] ?? 0) + 1;
            Cache::put($key, $payload, (int) config('wine.otp.ttl_seconds'));

            throw ValidationException::withMessages([
                'otp' => ['Invalid or expired OTP.'],
            ]);
        }

        Cache::forget($key);
        Cache::forget($this->rateKey($phone, $purpose));
    }

    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            // Zambian local format 09xxxxxxxx → 2609xxxxxxxx
            $digits = '260'.substr($digits, 1);
        }

        return $digits;
    }

    private function generateCode(): string
    {
        $length = (int) config('wine.otp.length', 6);
        $max = (10 ** $length) - 1;

        return str_pad((string) random_int(0, $max), $length, '0', STR_PAD_LEFT);
    }

    private function codeKey(string $phone, string $purpose): string
    {
        return "otp:{$purpose}:{$phone}";
    }

    private function rateKey(string $phone, string $purpose): string
    {
        return "otp_rate:{$purpose}:{$phone}";
    }
}
