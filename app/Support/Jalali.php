<?php

declare(strict_types=1);

namespace App\Support;

/**
 * تبدیل و قالب‌بندی تاریخ شمسی (جلالی).
 * الگوریتم بر پایهٔ محاسبات نجومی رایج (jalaali) و بدون وابستگی خارجی است.
 * همه تاریخ‌های ذخیره‌شده در دیتابیس میلادی/UTC هستند و شمسی‌سازی فقط در لایه نمایش انجام می‌شود.
 */
final class Jalali
{
    public const MONTHS = [
        1 => 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
        'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند',
    ];

    public const WEEKDAYS = [
        0 => 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه', 'شنبه',
    ];

    /** @return array{0:int,1:int,2:int} [سال، ماه، روز] */
    public static function fromGregorian(int $gy, int $gm, int $gd): array
    {
        $jdn = self::g2d($gy, $gm, $gd);
        return self::d2j($jdn);
    }

    /** @return array{0:int,1:int,2:int} [سال، ماه، روز] میلادی */
    public static function toGregorian(int $jy, int $jm, int $jd): array
    {
        $jdn = self::j2d($jy, $jm, $jd);
        $g = self::d2g($jdn);
        return [$g['gy'], $g['gm'], $g['gd']];
    }

    public static function isLeap(int $jy): bool
    {
        return self::jalCal($jy)['leap'] === 0;
    }

    public static function monthLength(int $jy, int $jm): int
    {
        if ($jm <= 6) {
            return 31;
        }
        if ($jm <= 11) {
            return 30;
        }
        return self::isLeap($jy) ? 30 : 29;
    }

    /** قالب‌بندی یک تاریخ UTC (رشته دیتابیس) به شمسی */
    public static function formatUtc(?string $utcDateTime, string $format = 'Y/m/d'): string
    {
        if ($utcDateTime === null || trim($utcDateTime) === '') {
            return '—';
        }
        try {
            $utc = new \DateTimeImmutable($utcDateTime, new \DateTimeZone('UTC'));
        } catch (\Exception) {
            return '—';
        }
        $tehran = $utc->setTimezone(new \DateTimeZone((string) Config::get('app.timezone', 'Asia/Tehran')));
        return self::format($tehran, $format);
    }

    /**
     * قالب‌بندی تاریخ با توکن‌های Y (سال)، m/n (ماه)، d/j (روز)، H، i، s، l (نام روز هفته)، F (نام ماه)
     * به‌صورت پیش‌فرض ارقام فارسی می‌شوند.
     */
    public static function format(\DateTimeInterface $dateTime, string $format = 'Y/m/d H:i'): string
    {
        [$jy, $jm, $jd] = self::fromGregorian(
            (int) $dateTime->format('Y'),
            (int) $dateTime->format('n'),
            (int) $dateTime->format('j')
        );

        $weekday = self::WEEKDAYS[(int) $dateTime->format('w')] ?? '';
        $monthName = self::MONTHS[$jm] ?? '';

        $map = [
            'l' => $weekday,
            'F' => $monthName,
            'Y' => (string) $jy,
            'm' => str_pad((string) $jm, 2, '0', STR_PAD_LEFT),
            'n' => (string) $jm,
            'd' => str_pad((string) $jd, 2, '0', STR_PAD_LEFT),
            'j' => (string) $jd,
            'H' => $dateTime->format('H'),
            'i' => $dateTime->format('i'),
            's' => $dateTime->format('s'),
        ];

        $result = '';
        $length = strlen($format);
        for ($i = 0; $i < $length; $i++) {
            $char = $format[$i];
            $result .= $map[$char] ?? $char;
        }
        return Str::persian($result);
    }

    /** تاریخ امروز به شمسی (مثلاً ۱۷ آذر ۱۴۰۴) */
    public static function today(string $format = 'j F Y'): string
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone((string) Config::get('app.timezone', 'Asia/Tehran')));
        return self::format($now, $format);
    }

    /** سال شمسی جاری (عدد میلادی‌محور، بدون ارقام فارسی) */
    public static function currentYear(): int
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone((string) Config::get('app.timezone', 'Asia/Tehran')));
        return self::fromGregorian((int) $now->format('Y'), (int) $now->format('n'), (int) $now->format('j'))[0];
    }

    /**
     * اطلاعات تقویم شمسی برای ساخت جدول ماه در داشبورد
     *
     * @return array{year:int, month:int, title:string, days:int, start_weekday:int, today:int|null, month_index:int}
     */
    public static function monthGrid(): array
    {
        $tz = new \DateTimeZone((string) Config::get('app.timezone', 'Asia/Tehran'));
        $now = new \DateTimeImmutable('now', $tz);
        [$jy, $jm, $jd] = self::fromGregorian((int) $now->format('Y'), (int) $now->format('n'), (int) $now->format('j'));
        [$gy, $gm, $gd] = self::toGregorian($jy, $jm, 1);
        $first = new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $gy, $gm, $gd), $tz);
        // شنبه = ۰ در تقویم ایران
        $start = ((int) $first->format('w') + 1) % 7;
        return [
            'year' => $jy,
            'month' => $jm,
            'title' => self::MONTHS[$jm] . ' ' . fa_digits((string) $jy),
            'days' => self::monthLength($jy, $jm),
            'start_weekday' => $start,
            'today' => $jd,
            'month_index' => $jm,
        ];
    }

    // ------------------------------------------------------------------
    // محاسبات پایه (پورت الگوریتم jalaali-js)
    // ------------------------------------------------------------------

    /** @return array{leap:int, gy:int, march:int} */
    private static function jalCal(int $jy): array
    {
        $breaks = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178];
        $bl = count($breaks);
        $gy = $jy + 621;
        $leapJ = -14;
        $jp = $breaks[0];
        $jump = 0;
        $leap = 0;

        for ($i = 1; $i < $bl; $i++) {
            $jm = $breaks[$i];
            $jump = $jm - $jp;
            if ($jy < $jm) {
                break;
            }
            $leapJ += intdiv($jump, 33) * 8 + intdiv(self::mod($jump, 33), 4);
            $jp = $jm;
        }

        $n = $jy - $jp;
        $leapJ += intdiv($n, 33) * 8 + intdiv(self::mod($n, 33) + 3, 4);
        if (self::mod($jump, 33) === 4 && $jump - $n === 4) {
            $leapJ++;
        }
        $leapG = intdiv($gy, 4) - intdiv((intdiv($gy, 100) + 1) * 3, 4) - 150;
        $march = 20 + $leapJ - $leapG;

        if ($jump - $n < 6) {
            $n = $n - $jump + intdiv($jump + 4, 33) * 33;
        }
        $leap = self::mod(self::mod($n + 1, 33) - 1, 4);
        if ($leap === -1) {
            $leap = 4;
        }

        return ['leap' => $leap, 'gy' => $gy, 'march' => $march];
    }

    private static function j2d(int $jy, int $jm, int $jd): int
    {
        $r = self::jalCal($jy);
        return self::g2d($r['gy'], 3, $r['march'])
            + ($jm - 1) * 31
            - intdiv($jm, 7) * ($jm - 7)
            + $jd - 1;
    }

    /** @return array{0:int,1:int,2:int} */
    private static function d2j(int $jdn): array
    {
        $g = self::d2g($jdn);
        $jy = $g['gy'] - 621;
        $r = self::jalCal($jy);
        $jdn1f = self::g2d($g['gy'], 3, $r['march']);
        $k = $jdn - $jdn1f;

        if ($k >= 0) {
            if ($k <= 185) {
                return [$jy, 1 + intdiv($k, 31), self::mod($k, 31) + 1];
            }
            $k -= 186;
        } else {
            $jy--;
            $k += 179;
            if ($r['leap'] === 1) {
                $k++;
            }
        }

        return [$jy, 7 + intdiv($k, 30), self::mod($k, 30) + 1];
    }

    private static function g2d(int $gy, int $gm, int $gd): int
    {
        $d = intdiv(($gy + intdiv($gm - 8, 6) + 100100) * 1461, 4)
            + intdiv(153 * self::mod($gm + 9, 12) + 2, 5)
            + $gd - 34840408;
        $d = $d - intdiv(intdiv($gy + 100100 + intdiv($gm - 8, 6), 100) * 3, 4) + 752;
        return $d;
    }

    /** @return array{gy:int, gm:int, gd:int} */
    private static function d2g(int $jdn): array
    {
        $j = 4 * $jdn + 139361631;
        $j = $j + intdiv(intdiv(4 * $jdn + 183187720, 146097) * 3, 4) * 4 - 3908;
        $i = intdiv(self::mod($j, 1461), 4) * 5 + 308;
        $gd = intdiv(self::mod($i, 153), 5) + 1;
        $gm = self::mod(intdiv($i, 153), 12) + 1;
        $gy = intdiv($j, 1461) - 100100 + intdiv(8 - $gm, 6);
        return ['gy' => $gy, 'gm' => $gm, 'gd' => $gd];
    }

    private static function mod(int $a, int $b): int
    {
        return $a - intdiv($a, $b) * $b;
    }
}
