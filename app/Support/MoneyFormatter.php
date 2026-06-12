<?php

declare(strict_types=1);

namespace App\Support;

class MoneyFormatter
{
    public static function format(int $amount, string $currency): string
    {
        return number_format($amount / 100, 2, '.', '') . ' ' . $currency;
    }
}
