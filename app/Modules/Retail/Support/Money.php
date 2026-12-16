<?php

namespace App\Modules\Retail\Support;

/**
 * Aritmetika uang berbasis sen (integer) agar tidak ada galat pembulatan float.
 * Semua nominal disimpan sebagai decimal(15,2) di database.
 */
final class Money
{
    public static function toCents(string|int|float|null $amount): int
    {
        $value = is_float($amount) ? number_format($amount, 2, '.', '') : (string) ($amount ?? '0');
        $value = trim($value) === '' ? '0' : trim($value);

        return (int) round((float) bcmul($value, '100', 4));
    }

    public static function fromCents(int $cents): string
    {
        return bcdiv((string) $cents, '100', 2);
    }

    public static function multiplyCents(int $cents, string $quantity): int
    {
        return (int) round((float) bcmul((string) $cents, $quantity, 2));
    }

    public static function format(string|int|float $amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }
}
