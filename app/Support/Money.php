<?php
namespace App\Support;

class Money
{
    public static function format(int $cents): string
    {
        return '€'.number_format($cents / 100, 2, '.', ',');
    }

    public static function cents(string $value): int
    {
        if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $value)) {
            throw new \InvalidArgumentException('Enter a valid price.');
        }
        [$whole, $fraction] = array_pad(explode('.', $value), 2, '');
        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }
}
