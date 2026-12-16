<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Throwable;

/**
 * Bikram Sambat (BS) <-> Gregorian (AD) date conversion.
 *
 * The month-length table covers BS 2000-2100 (AD 1943-2043) and is sourced from the
 * published Nepal Panchanga Nirnayak Samiti calendar. The anchor pair used for the
 * offset calculation is BS 2000-01-01 === AD 1943-04-14.
 */
final class BikramSambat
{
    public const MIN_YEAR = 2000;

    public const MAX_YEAR = 2100;

    public const ANCHOR_AD = '1943-04-14';

    /** Month names (transliterated) indexed 0-11 for BS months Baisakh..Chaitra. */
    public const MONTHS_EN = [
        'Baisakh', 'Jestha', 'Ashar', 'Shrawan', 'Bhadra', 'Ashwin',
        'Kartik', 'Mangsir', 'Poush', 'Magh', 'Falgun', 'Chaitra',
    ];

    /** Month names in Devanagari script indexed 0-11. */
    public const MONTHS_NE = [
        'वैशाख', 'जेठ', 'असार', 'श्रावण', 'भाद्र', 'आश्विन',
        'कार्तिक', 'मंसिर', 'पुष', 'माघ', 'फाल्गुन', 'चैत',
    ];

    /** Alias for callers that prefer descriptive Nepali month-name constants. */
    public const MONTH_NAMES_NE = self::MONTHS_NE;

    /** Alias for callers using Devanagari terminology. */
    public const MONTH_NAMES_NEPALI = self::MONTHS_NE;

    /** Short Nepali weekday names indexed by Carbon dayOfWeek (0 = Sunday .. 6 = Saturday). */
    public const WEEKDAYS_SHORT_NE = [
        'आइत', 'सोम', 'मंगल', 'बुध', 'बिहि', 'शुक्र', 'शनि',
    ];

    /** ASCII digit => Devanagari (Nepali) digit map. */
    private const NEPALI_DIGITS = [
        '0' => '०', '1' => '१', '2' => '२', '3' => '३', '4' => '४',
        '5' => '५', '6' => '६', '7' => '७', '8' => '८', '9' => '९',
    ];

    /**
     * Days in each BS month, keyed by BS year.
     *
     * @var array<int, array<int, int>>
     */
    private const CALENDAR = [
        2000 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2001 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2002 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2003 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2004 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2005 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2006 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2007 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2008 => [31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 29, 31],
        2009 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2010 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2011 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2012 => [31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        2013 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2014 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2015 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2016 => [31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        2017 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2018 => [31, 32, 31, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2019 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2020 => [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        2021 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2022 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        2023 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2024 => [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        2025 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2026 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2027 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2028 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2029 => [31, 31, 32, 31, 32, 30, 30, 29, 30, 29, 30, 30],
        2030 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2031 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2032 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2033 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2034 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2035 => [30, 32, 31, 32, 31, 31, 29, 30, 30, 29, 29, 31],
        2036 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2037 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2038 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2039 => [31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        2040 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2041 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2042 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2043 => [31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        2044 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2045 => [31, 32, 31, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2046 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2047 => [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        2048 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2049 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        2050 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2051 => [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        2052 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2053 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        2054 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2055 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2056 => [31, 31, 32, 31, 32, 30, 30, 29, 30, 29, 30, 30],
        2057 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2058 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2059 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2060 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2061 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2062 => [31, 31, 31, 32, 31, 31, 29, 30, 29, 30, 29, 31],
        2063 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2064 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2065 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2066 => [31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 29, 31],
        2067 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2068 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2069 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2070 => [31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        2071 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2072 => [31, 32, 31, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2073 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2074 => [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        2075 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2076 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        2077 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2078 => [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        2079 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2080 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        2081 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2082 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2083 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2084 => [31, 31, 32, 31, 31, 30, 30, 30, 29, 30, 30, 30],
        2085 => [31, 32, 31, 32, 30, 31, 30, 30, 29, 30, 30, 30],
        2086 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        2087 => [31, 31, 32, 31, 31, 31, 30, 30, 30, 30, 30, 30],
        2088 => [30, 31, 32, 32, 30, 31, 30, 30, 29, 30, 30, 30],
        2089 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        2090 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        2091 => [31, 31, 32, 31, 31, 31, 30, 30, 29, 30, 30, 30],
        2092 => [30, 31, 32, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        2093 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        2094 => [31, 31, 32, 31, 31, 30, 30, 30, 29, 30, 30, 30],
        2095 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 30, 30, 30],
        2096 => [30, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2097 => [31, 32, 31, 31, 31, 30, 30, 30, 29, 30, 30, 30],
        2098 => [31, 31, 32, 31, 31, 31, 29, 30, 29, 30, 29, 31],
        2099 => [31, 31, 32, 31, 31, 31, 30, 29, 29, 30, 30, 30],
        2100 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
    ];

    /**
     * The selectable BS years offered in the UI.
     *
     * @return list<int>
     */
    public static function yearOptions(int $start = 2075, int $end = 2090): array
    {
        return range($start, $end);
    }

    /**
     * Number of days in the given BS month (clamped to a sane value).
     */
    public static function daysInMonth(int $year, int $month): int
    {
        if (! isset(self::CALENDAR[$year]) || $month < 1 || $month > 12) {
            return 32;
        }

        return self::CALENDAR[$year][$month - 1];
    }

    /**
     * Convert a BS date to a Gregorian (AD) CarbonImmutable date (start of day).
     */
    public static function toAd(int $year, int $month, int $day): ?CarbonImmutable
    {
        if ($year < self::MIN_YEAR || $year > self::MAX_YEAR || $month < 1 || $month > 12) {
            return null;
        }

        // Clamp the day into the valid range for the requested BS month.
        $day = max(1, min($day, self::CALENDAR[$year][$month - 1]));

        $offsetDays = $day - 1;

        for ($y = self::MIN_YEAR; $y < $year; $y++) {
            $offsetDays += array_sum(self::CALENDAR[$y]);
        }

        for ($m = 1; $m < $month; $m++) {
            $offsetDays += self::CALENDAR[$year][$m - 1];
        }

        return CarbonImmutable::parse(self::ANCHOR_AD)->startOfDay()->addDays($offsetDays);
    }

    /**
     * Convert a Gregorian date into a BS [year, month, day] tuple.
     *
     * @return array{year: int, month: int, day: int}|null
     */
    public static function fromAd(mixed $date): ?array
    {
        if ($date === null || $date === '') {
            return null;
        }

        try {
            $target = $date instanceof DateTimeInterface
                ? CarbonImmutable::instance($date)
                : CarbonImmutable::parse((string) $date);
        } catch (Throwable) {
            return null;
        }

        $target = $target->startOfDay();
        $anchor = CarbonImmutable::parse(self::ANCHOR_AD)->startOfDay();

        // Nepal observes a fixed UTC+05:45 offset (no DST), so the day delta is exact.
        $remaining = (int) round(($target->getTimestamp() - $anchor->getTimestamp()) / 86400);

        if ($remaining < 0) {
            return null;
        }

        $year = self::MIN_YEAR;
        while ($year <= self::MAX_YEAR && $remaining >= array_sum(self::CALENDAR[$year])) {
            $remaining -= array_sum(self::CALENDAR[$year]);
            $year++;
        }

        if ($year > self::MAX_YEAR) {
            return null;
        }

        $month = 1;
        while ($month <= 12 && $remaining >= self::CALENDAR[$year][$month - 1]) {
            $remaining -= self::CALENDAR[$year][$month - 1];
            $month++;
        }

        return ['year' => $year, 'month' => $month, 'day' => $remaining + 1];
    }

    /**
     * Today's date in Bikram Sambat for the Asia/Kathmandu timezone.
     *
     * @return array{year: int, month: int, day: int}
     */
    public static function today(): array
    {
        return self::fromAd(CarbonImmutable::now('Asia/Kathmandu'))
            ?? ['year' => 2083, 'month' => 1, 'day' => 1];
    }

    /**
     * Today's BS date tuple, generated dynamically for the Asia/Kathmandu timezone.
     *
     * @return array{year: int, month: int, day: int}
     */
    public static function todayBs(): array
    {
        return self::today();
    }

    /**
     * Today's BS date in Y-m-d form.
     */
    public static function todayBsString(): string
    {
        $today = self::today();

        return sprintf('%04d-%02d-%02d', $today['year'], $today['month'], $today['day']);
    }

    /**
     * Today's BS date tuple.
     */
    public static function todayBsDate(): array
    {
        return self::today();
    }

    /**
     * Format a BS date, e.g. "Mangsir 18, 2083".
     */
    public static function formatDate(int $year, int $month, int $day, bool $nepali = false): string
    {
        $names = $nepali ? self::MONTHS_NE : self::MONTHS_EN;
        $monthName = $names[$month - 1] ?? (string) $month;

        return sprintf('%s %d, %d', $monthName, $day, $year);
    }

    /**
     * Format a BS month/year, e.g. "Mangsir 2083".
     */
    public static function formatMonth(int $year, int $month, bool $nepali = false): string
    {
        $names = $nepali ? self::MONTHS_NE : self::MONTHS_EN;
        $monthName = $names[$month - 1] ?? (string) $month;

        return sprintf('%s %d', $monthName, $year);
    }

    /**
     * Format a BS year, e.g. "2083 BS".
     */
    public static function formatYear(int $year): string
    {
        return $year.' BS';
    }

    /**
     * Whether the BS year/month/day triple is a real calendar date.
     *
     * Guards against day 32 (or any day beyond the actual length of the month)
     * and out-of-range years/months so invalid BS selections are rejected instead
     * of being silently clamped.
     */
    public static function isValidDate(int $year, int $month, int $day): bool
    {
        if ($year < self::MIN_YEAR || $year > self::MAX_YEAR) {
            return false;
        }

        if ($month < 1 || $month > 12) {
            return false;
        }

        return $day >= 1 && $day <= self::daysInMonth($year, $month);
    }

    /**
     * Transliterate ASCII digits into Devanagari (Nepali) digits, e.g. "2083" => "२०८३".
     */
    public static function toNepaliDigits(string|int|null $value): string
    {
        return strtr((string) $value, self::NEPALI_DIGITS);
    }

    /**
     * Return the short Nepali weekday name for Carbon's dayOfWeek (0 = Sunday .. 6 = Saturday).
     */
    public static function nepaliWeekdayShort(int $dayOfWeek): string
    {
        return self::WEEKDAYS_SHORT_NE[$dayOfWeek] ?? '';
    }

    /**
     * Format a BS date using Nepali numerals, e.g. "२०८३-०८-१९".
     */
    public static function formatNepaliDate(int $year, int $month, int $day): string
    {
        return self::toNepaliDigits(sprintf('%04d-%02d-%02d', $year, $month, $day));
    }

    /**
     * Convert an AD date to a BS date string written in Nepali numerals (२०८३-०८-१९).
     */
    public static function formatAdToBsNepali(mixed $ad): ?string
    {
        $bs = self::fromAd($ad);

        if ($bs === null) {
            return null;
        }

        return self::formatNepaliDate($bs['year'], $bs['month'], $bs['day']);
    }

    /**
     * Convert an AD date to a BS-numeric string (Y-m-d).
     */
    public static function toBsString(mixed $ad): ?string
    {
        $bs = self::fromAd($ad);

        if ($bs === null) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $bs['year'], $bs['month'], $bs['day']);
    }

    /**
     * Convert an AD date to a formatted BS label, e.g. "Mangsir 18, 2083".
     */
    public static function formatAdToBs(mixed $ad, bool $nepali = false): ?string
    {
        $bs = self::fromAd($ad);

        if ($bs === null) {
            return null;
        }

        return self::formatDate($bs['year'], $bs['month'], $bs['day'], $nepali);
    }

    /**
     * Format an AD date/datetime as a BS date label.
     */
    public static function formatBsDate(mixed $ad, bool $nepali = false): ?string
    {
        return self::formatAdToBs($ad, $nepali);
    }

    /**
     * Format an AD datetime as a BS date and time label.
     */
    public static function formatBsDateTime(mixed $ad, bool $nepali = false, string $timeFormat = 'H:i'): ?string
    {
        $date = self::formatAdToBs($ad, $nepali);

        if ($date === null) {
            return null;
        }

        try {
            $carbon = $ad instanceof DateTimeInterface
                ? CarbonImmutable::instance($ad)
                : CarbonImmutable::parse((string) $ad);

            $time = $carbon->format($timeFormat);
        } catch (Throwable) {
            return $date;
        }

        return $time === '' ? $date : $date.' '.$time;
    }

    /**
     * Alias for formatting an AD datetime as a BS datetime.
     */
    public static function formatAdToBsDateTime(mixed $ad, bool $nepali = false, string $timeFormat = 'H:i'): ?string
    {
        return self::formatBsDateTime($ad, $nepali, $timeFormat);
    }

    /**
     * Convert an AD date to a formatted BS month label, e.g. "Mangsir 2083".
     */
    public static function formatAdMonthToBs(mixed $ad, bool $nepali = false): ?string
    {
        $bs = self::fromAd($ad);

        if ($bs === null) {
            return null;
        }

        return self::formatMonth($bs['year'], $bs['month'], $nepali);
    }

    /**
     * Parse a BS date string (Y-m-d) into a Gregorian (AD) date.
     */
    public static function parseDate(?string $value): ?CarbonImmutable
    {
        $value = trim((string) $value);
        $asciiDigits = strtr($value, array_flip(self::NEPALI_DIGITS));

        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $asciiDigits, $matches) === 1) {
            $year = (int) $matches[1];
            $month = (int) $matches[2];
            $day = (int) $matches[3];

            return self::isValidDate($year, $month, $day)
                ? self::toAd($year, $month, $day)
                : null;
        }

        $humanReadableDate = preg_replace('/[,，]+/u', ' ', $asciiDigits);
        $humanReadableDate = preg_replace('/\s+/u', ' ', trim((string) $humanReadableDate));

        if (preg_match('/^([\p{L}\p{M}]+)\s+(\d{1,2})\s+(\d{4})$/u', $humanReadableDate, $matches) !== 1) {
            return null;
        }

        $monthName = mb_strtolower($matches[1], 'UTF-8');
        $monthAliases = [
            'बैशाख' => 1,
            'जेष्ठ' => 2,
            'आषाढ़' => 3,
            'भदौ' => 5,
            'पौष' => 9,
        ];
        $month = $monthAliases[$monthName] ?? null;

        if ($month === null) {
            foreach (self::MONTHS_NE as $index => $name) {
                if ($monthName === mb_strtolower($name, 'UTF-8')) {
                    $month = $index + 1;
                    break;
                }
            }
        }

        if ($month === null) {
            foreach (self::MONTHS_EN as $index => $name) {
                if ($monthName === mb_strtolower($name, 'UTF-8')) {
                    $month = $index + 1;
                    break;
                }
            }
        }

        $year = (int) $matches[3];
        $day = (int) $matches[2];

        return $month !== null && self::isValidDate($year, $month, $day)
            ? self::toAd($year, $month, $day)
            : null;
    }

    /**
     * Parse a BS month string (Y-m) into a [year, month] tuple.
     *
     * @return array{year: int, month: int}|null
     */
    public static function parseMonth(?string $value): ?array
    {
        $value = trim((string) $value);

        if (preg_match('/^(\d{4})-(\d{1,2})$/', $value, $matches) !== 1) {
            return null;
        }

        $year = (int) $matches[1];
        $month = (int) $matches[2];

        if ($year < self::MIN_YEAR || $year > self::MAX_YEAR || $month < 1 || $month > 12) {
            return null;
        }

        return ['year' => $year, 'month' => $month];
    }

    /**
     * Normalise a BS year value into an int, or null when outside the supported range.
     */
    public static function parseYear(mixed $value): ?int
    {
        if (! is_numeric($value)) {
            return null;
        }

        $year = (int) $value;

        return ($year >= self::MIN_YEAR && $year <= self::MAX_YEAR) ? $year : null;
    }

    /**
     * Combine BS year/month/day parts (with sensible defaults) into a Gregorian date.
     */
    public static function fromParts(mixed $year, mixed $month = 1, mixed $day = 1): ?CarbonImmutable
    {
        if (! is_numeric($year)) {
            return null;
        }

        return self::toAd(
            (int) $year,
            is_numeric($month) ? (int) $month : 1,
            is_numeric($day) ? (int) $day : 1,
        );
    }

    /**
     * A formatted BS label for an AD start/end range (single date or range).
     */
    public static function rangeLabel(mixed $startAd, mixed $endAd): string
    {
        $start = self::formatAdToBs($startAd);
        $end = self::formatAdToBs($endAd);

        if ($start === null && $end === null) {
            return '';
        }

        if ($start === null) {
            return (string) $end;
        }

        if ($end === null || $start === $end) {
            return $start;
        }

        return $start.' – '.$end;
    }
}
