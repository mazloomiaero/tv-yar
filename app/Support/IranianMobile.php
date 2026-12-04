<?php

declare(strict_types=1);

namespace App\Support;

final class IranianMobile
{
    /**
     * Normalize common Iranian mobile inputs to 09######### when possible.
     */
    public static function normalize(?string $value): string
    {
        $digits = self::toAsciiDigits(trim((string) $value));
        $digits = preg_replace('/\D+/', '', $digits) ?? '';

        if (str_starts_with($digits, '0098')) {
            $digits = substr($digits, 4);
        } elseif (str_starts_with($digits, '98')) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '9')) {
            $digits = '0'.$digits;
        }

        return $digits;
    }

    public static function isValid(?string $value): bool
    {
        return (bool) preg_match('/^09\d{9}$/', self::normalize($value));
    }

    private static function toAsciiDigits(string $value): string
    {
        $map = [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ];

        return strtr($value, $map);
    }
}
