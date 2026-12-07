<?php

namespace App\Contracts;

interface OtpSender
{
    /**
     * Deliver a one-time password to the given phone number.
     */
    public function send(string $phone, string $code, string $purpose): void;
}
