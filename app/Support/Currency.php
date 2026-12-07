<?php

namespace App\Support;

class Currency
{
    public static function code(): string
    {
        return (string) config('wine.currency', 'ZMW');
    }

    public static function format(float|string|null $amount): string
    {
        return static::code().' '.number_format((float) $amount, 2);
    }
}
