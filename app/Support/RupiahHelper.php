<?php

namespace App\Support;

class RupiahHelper
{
    public static function format(int $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    public static function terbilang(int $number): string
    {
        if ($number === 0) {
            return 'Nol Rupiah';
        }

        return trim(preg_replace('/\s+/', ' ', self::convertWords($number)) ?? '') . ' Rupiah';
    }

    private static function convertWords(int $number): string
    {
        $words = [
            '', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima',
            'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas',
        ];

        if ($number < 12) {
            return $words[$number];
        }
        if ($number < 20) {
            return self::convertWords($number - 10) . ' Belas';
        }
        if ($number < 100) {
            return self::convertWords(intdiv($number, 10)) . ' Puluh ' . self::convertWords($number % 10);
        }
        if ($number < 200) {
            return 'Seratus ' . self::convertWords($number - 100);
        }
        if ($number < 1000) {
            return self::convertWords(intdiv($number, 100)) . ' Ratus ' . self::convertWords($number % 100);
        }
        if ($number < 2000) {
            return 'Seribu ' . self::convertWords($number - 1000);
        }
        if ($number < 1000000) {
            return self::convertWords(intdiv($number, 1000)) . ' Ribu ' . self::convertWords($number % 1000);
        }
        if ($number < 1000000000) {
            return self::convertWords(intdiv($number, 1000000)) . ' Juta ' . self::convertWords($number % 1000000);
        }
        if ($number < 1000000000000) {
            return self::convertWords(intdiv($number, 1000000000)) . ' Miliar ' . self::convertWords($number % 1000000000);
        }

        return self::convertWords(intdiv($number, 1000000000000)) . ' Triliun ' . self::convertWords($number % 1000000000000);
    }
}
