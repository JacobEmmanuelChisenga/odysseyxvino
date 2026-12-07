<?php

namespace App\Services\Sms;

use App\Contracts\OtpSender;
use Illuminate\Support\Facades\Log;

class LogOtpSender implements OtpSender
{
    public function send(string $phone, string $code, string $purpose): void
    {
        Log::info('OTP dispatched', [
            'phone' => $phone,
            'code' => $code,
            'purpose' => $purpose,
        ]);
    }
}
