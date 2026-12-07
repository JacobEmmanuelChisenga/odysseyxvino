<?php

namespace App\Services\Auth;

use App\Models\CustomerProfile;
use App\Models\User;
use App\Services\Chat\NicknameGenerator;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        private readonly OtpService $otpService,
        private readonly PinService $pinService,
        private readonly NicknameGenerator $nicknameGenerator,
    ) {}

    public function requestRegistrationOtp(string $phone): void
    {
        $phone = $this->otpService->normalizePhone($phone);

        if (User::query()->where('phone', $phone)->exists()) {
            throw ValidationException::withMessages([
                'phone' => ['This phone number is already registered.'],
            ]);
        }

        $this->otpService->request($phone, config('wine.otp.purpose_register'));
    }

    public function register(array $data): array
    {
        $phone = $this->otpService->normalizePhone($data['phone']);

        $this->otpService->verify($phone, $data['otp'] ?? '', config('wine.otp.purpose_register'));
        $this->pinService->validatePinFormat($data['pin']);
        $this->assertAdult($data['date_of_birth']);

        if (User::query()->where('phone', $phone)->exists()) {
            throw ValidationException::withMessages([
                'phone' => ['This phone number is already registered.'],
            ]);
        }

        if (! ($data['accept_terms'] ?? false) || ! ($data['accept_privacy'] ?? false)) {
            throw ValidationException::withMessages([
                'accept_terms' => ['You must accept the Terms of Service.'],
                'accept_privacy' => ['You must accept the Privacy Policy.'],
            ]);
        }

        $termsVersion = (string) config('legal.terms_version');
        $privacyVersion = (string) config('legal.privacy_version');

        $user = DB::transaction(function () use ($data, $phone, $termsVersion, $privacyVersion) {
            $user = User::query()->create([
                'name' => $data['name'],
                'phone' => $phone,
                'email' => $data['email'] ?? null,
                'user_type' => 'customer',
                'status' => true,
            ]);

            $this->pinService->setPin($user, $data['pin']);

            CustomerProfile::query()->create([
                'user_id' => $user->id,
                'date_of_birth' => $data['date_of_birth'],
                'age_verified' => true,
                'chat_nickname' => $this->nicknameGenerator->generate(),
                'marketing_consent' => (bool) ($data['marketing_consent'] ?? false),
                'terms_accepted_at' => now(),
                'terms_version' => $data['terms_version'] ?? $termsVersion,
                'privacy_accepted_at' => now(),
                'privacy_version' => $data['privacy_version'] ?? $privacyVersion,
            ]);

            return $user->fresh(['customerProfile']);
        });

        $token = $user->createToken('mobile')->plainTextToken;

        return ['user' => $user, 'token' => $token];
    }

    public function login(string $phone, string $pin): array
    {
        $phone = $this->otpService->normalizePhone($phone);
        $user = User::query()->where('phone', $phone)->first();

        if ($user?->deleted_at !== null || $user?->trashed()) {
            throw ValidationException::withMessages([
                'pin' => ['Invalid phone number or PIN.'],
            ]);
        }

        if (! $user || $user->pin === null) {
            throw ValidationException::withMessages([
                'pin' => ['Invalid phone number or PIN.'],
            ]);
        }

        if (! $user->status) {
            throw ValidationException::withMessages([
                'phone' => ['This account has been deactivated.'],
            ]);
        }

        $this->pinService->attemptOrFail($user, $pin);

        $token = $user->createToken('mobile')->plainTextToken;

        return ['user' => $user->load('customerProfile'), 'token' => $token];
    }

    public function requestPinResetOtp(string $phone): void
    {
        $phone = $this->otpService->normalizePhone($phone);
        $user = User::query()->where('phone', $phone)->first();

        if (! $user) {
            // Avoid account enumeration
            return;
        }

        $this->otpService->request($phone, config('wine.otp.purpose_pin_reset'));
    }

    public function resetPin(string $phone, string $otp, string $pin): void
    {
        $phone = $this->otpService->normalizePhone($phone);
        $this->otpService->verify($phone, $otp, config('wine.otp.purpose_pin_reset'));
        $this->pinService->validatePinFormat($pin);

        $user = User::query()->where('phone', $phone)->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'phone' => ['Unable to reset PIN for this phone number.'],
            ]);
        }

        $this->pinService->setPin($user, $pin);
        $user->tokens()->delete();
    }

    private function assertAdult(string $dateOfBirth): void
    {
        $dob = Carbon::parse($dateOfBirth)->startOfDay();
        $minimumAge = (int) config('wine.age.minimum', 18);

        if ($dob->greaterThan(now()->subYears($minimumAge))) {
            throw ValidationException::withMessages([
                'date_of_birth' => ["You must be at least {$minimumAge} years old to register."],
            ]);
        }
    }
}
