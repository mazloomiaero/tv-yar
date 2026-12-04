<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Jalali display helpers. Gregorian remains the storage format.
 * Datetimes are shown in the application timezone (Asia/Tehran by default).
 */
final class JalaliDate
{
    private const GREGORIAN_EPOCH = 1721425.5;

    private const JALALI_EPOCH = 1948320.5;

    public static function date(mixed $value, string $empty = '—'): string
    {
        $carbon = self::toCarbon($value, dateOnly: true);
        if ($carbon === null) {
            return $empty;
        }

        [$jy, $jm, $jd] = self::gregorianToJalali(
            (int) $carbon->format('Y'),
            (int) $carbon->format('n'),
            (int) $carbon->format('j'),
        );

        return sprintf('%04d/%02d/%02d', $jy, $jm, $jd);
    }

    public static function datetime(mixed $value, string $empty = '—'): string
    {
        $carbon = self::toCarbon($value, dateOnly: false);
        if ($carbon === null) {
            return $empty;
        }

        return self::date($carbon, $empty).' '.$carbon->format('H:i');
    }

    public static function time(mixed $value, string $empty = '—'): string
    {
        $carbon = self::toCarbon($value, dateOnly: false);
        if ($carbon === null) {
            if (is_string($value) && preg_match('/^\d{1,2}:\d{2}/', trim($value))) {
                return substr(trim($value), 0, 5);
            }

            return $empty;
        }

        return $carbon->format('H:i');
    }

    public static function chartLabel(mixed $value, string $empty = '—'): string
    {
        $carbon = self::toCarbon($value, dateOnly: true);
        if ($carbon === null) {
            return $empty;
        }

        [$jy, $jm, $jd] = self::gregorianToJalali(
            (int) $carbon->format('Y'),
            (int) $carbon->format('n'),
            (int) $carbon->format('j'),
        );

        return self::pad($jm).'/'.self::pad($jd);
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    public static function gregorianToJalali(int $gy, int $gm, int $gd): array
    {
        return self::jdToJalali(self::gregorianToJd($gy, $gm, $gd));
    }

    private static function toCarbon(mixed $value, bool $dateOnly): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof CarbonInterface) {
            $carbon = Carbon::instance($value);
        } elseif ($value instanceof DateTimeInterface) {
            $carbon = Carbon::instance(Carbon::parse($value->format('Y-m-d H:i:s.u'), $value->getTimezone()));
        } elseif (is_string($value) || is_numeric($value)) {
            try {
                $carbon = Carbon::parse((string) $value);
            } catch (\Throwable) {
                return null;
            }
        } else {
            return null;
        }

        $timezone = (string) config('app.timezone', 'Asia/Tehran');

        if ($dateOnly) {
            return $carbon->copy()->startOfDay();
        }

        return $carbon->copy()->timezone($timezone);
    }

    private static function pad(int $value): string
    {
        return str_pad((string) $value, 2, '0', STR_PAD_LEFT);
    }

    private static function div(int|float $a, int|float $b): int
    {
        return (int) floor($a / $b);
    }

    private static function mod(int|float $a, int|float $b): int|float
    {
        return $a - (self::div($a, $b) * $b);
    }

    private static function isGregorianLeap(int $year): bool
    {
        return $year % 4 === 0 && ($year % 100 !== 0 || $year % 400 === 0);
    }

    private static function gregorianToJd(int $year, int $month, int $day): float
    {
        return self::GREGORIAN_EPOCH
            - 1
            + (365 * ($year - 1))
            + self::div($year - 1, 4)
            - self::div($year - 1, 100)
            + self::div($year - 1, 400)
            + self::div((367 * $month) - 362, 12)
            + ($month <= 2 ? 0 : (self::isGregorianLeap($year) ? -1 : -2))
            + $day;
    }

    private static function jalaliToJd(int $year, int $month, int $day): float
    {
        $epbase = $year - ($year >= 0 ? 474 : 473);
        $epyear = 474 + self::mod($epbase, 2820);

        return $day
            + ($month <= 7 ? (($month - 1) * 31) : ((($month - 1) * 30) + 6))
            + self::div(($epyear * 682) - 110, 2816)
            + (($epyear - 1) * 365)
            + (self::div($epbase, 2820) * 1029983)
            + (self::JALALI_EPOCH - 1);
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private static function jdToJalali(float $jd): array
    {
        $depoch = $jd - self::jalaliToJd(475, 1, 1);
        $cycle = self::div($depoch, 1029983);
        $cyear = self::mod($depoch, 1029983);

        if ((int) $cyear === 1029982) {
            $ycycle = 2820;
        } else {
            $aux1 = self::div($cyear, 366);
            $aux2 = self::mod($cyear, 366);
            $ycycle = self::div((2134 * $aux1) + (2816 * $aux2) + 2815, 1028522) + $aux1 + 1;
        }

        $year = $ycycle + (2820 * $cycle) + 474;
        $yday = (int) ($jd - self::jalaliToJd($year, 1, 1) + 1);
        $month = $yday <= 186 ? (int) ceil($yday / 31) : (int) ceil(($yday - 6) / 30);
        $day = (int) ($jd - self::jalaliToJd($year, $month, 1) + 1);

        return [$year, $month, $day];
    }
}
