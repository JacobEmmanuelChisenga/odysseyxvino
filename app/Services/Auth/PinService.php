<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PinService
{
    public function assertNotLocked(User $user): void
    {
        if ($user->isPinLocked()) {
            throw new HttpException(423, 'Account locked due to too many failed PIN attempts. Try again later.');
        }
    }

    public function attempt(User $user, string $pin): bool
    {
        $this->assertNotLocked($user);

        if ($user->pin === null || ! Hash::check($pin, $user->pin)) {
            $this->recordFailedAttempt($user);

            return false;
        }

        $this->clearLockout($user);

        return true;
    }

    public function attemptOrFail(User $user, string $pin): void
    {
        if (! $this->attempt($user, $pin)) {
            throw ValidationException::withMessages([
                'pin' => ['Invalid phone number or PIN.'],
            ]);
        }
    }

    public function setPin(User $user, string $pin): void
    {
        $user->forceFill([
            'pin' => $pin,
            'failed_pin_attempts' => 0,
            'pin_locked_until' => null,
        ])->save();
    }

    public function validatePinFormat(string $pin): void
    {
        $min = (int) config('wine.pin.min_length', 4);
        $max = (int) config('wine.pin.max_length', 6);

        if (! preg_match('/^\d{'.$min.','.$max.'}$/', $pin)) {
            throw ValidationException::withMessages([
                'pin' => ["PIN must be {$min} to {$max} digits."],
            ]);
        }
    }

    private function recordFailedAttempt(User $user): void
    {
        $attempts = (int) $user->failed_pin_attempts + 1;
        $max = (int) config('wine.pin.max_failed_attempts', 5);

        $attributes = ['failed_pin_attempts' => $attempts];

        if ($attempts >= $max) {
            $attributes['pin_locked_until'] = now()->addMinutes(
                (int) config('wine.pin.lock_minutes', 30)
            );
            $attributes['failed_pin_attempts'] = 0;
        }

        $user->forceFill($attributes)->save();

        if ($user->isPinLocked()) {
            throw new HttpException(423, 'Account locked due to too many failed PIN attempts. Try again later.');
        }
    }

    private function clearLockout(User $user): void
    {
        if ($user->failed_pin_attempts === 0 && $user->pin_locked_until === null) {
            return;
        }

        $user->forceFill([
            'failed_pin_attempts' => 0,
            'pin_locked_until' => null,
        ])->save();
    }
}
