<?php

namespace App\Services\Customers;

use App\Models\CustomerProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProfileService
{
    public function update(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data) {
            if (array_key_exists('name', $data)) {
                $user->name = $data['name'];
            }

            if (array_key_exists('email', $data)) {
                $user->email = $data['email'];
            }

            $user->save();

            /** @var CustomerProfile $profile */
            $profile = $user->customerProfile()->firstOrCreate(['user_id' => $user->id]);

            if (array_key_exists('chat_nickname', $data)) {
                $profile->chat_nickname = $data['chat_nickname'];
            }

            if (array_key_exists('marketing_consent', $data)) {
                $profile->marketing_consent = (bool) $data['marketing_consent'];
            }

            if (array_key_exists('date_of_birth', $data)) {
                $birthDate = \Carbon\Carbon::parse($data['date_of_birth'])->startOfDay();
                $age = $birthDate->age;
                if ($age < (int) config('wine.age.minimum', 18)) {
                    throw ValidationException::withMessages([
                        'date_of_birth' => ['You must be at least 18 years old.'],
                    ]);
                }
                $profile->date_of_birth = $data['date_of_birth'];
                $profile->age_verified = true;
            }

            $profile->save();

            return $user->fresh('customerProfile');
        });
    }
}
