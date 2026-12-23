<?php

namespace App\Support;

class Currency
{
    public static function rupiah(int|float|string|null $amount): string
    {
        $value = (float) ($amount ?? 0);

        return 'Rp '.number_format($value, 0, ',', '.');
    }

    /**
     * Ambil nilai bulat dari input nominal berformat (mis. "1.500.000").
     */
    public static function digits(int|float|string|null $value): int
    {
        return (int) preg_replace('/\D/', '', (string) ($value ?? ''));
    }

    /**
     * Format input nominal menjadi ribuan bertitik, atau string kosong bila kosong.
     */
    public static function formatInput(int|float|string|null $value): string
    {
        $digits = preg_replace('/\D/', '', (string) ($value ?? ''));

        return $digits === '' ? '' : number_format((int) $digits, 0, ',', '.');
    }
}
