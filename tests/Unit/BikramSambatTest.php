<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\BikramSambat;
use PHPUnit\Framework\TestCase;

class BikramSambatTest extends TestCase
{
    public function test_known_bs_to_ad_conversions(): void
    {
        $this->assertSame('1943-04-14', BikramSambat::toAd(2000, 1, 1)?->toDateString());
        $this->assertSame('2018-04-14', BikramSambat::toAd(2075, 1, 1)?->toDateString());
        $this->assertSame('2025-04-14', BikramSambat::toAd(2082, 1, 1)?->toDateString());
        $this->assertSame('2026-04-14', BikramSambat::toAd(2083, 1, 1)?->toDateString());
        $this->assertSame('2026-11-04', BikramSambat::toAd(2083, 7, 18)?->toDateString());
    }

    public function test_bs_month_and_year_boundaries_used_by_report_filters(): void
    {
        // BS Kartik 2083 (month 7) spans AD 2026-10-18 .. 2026-11-16.
        $this->assertSame('2026-10-18', BikramSambat::toAd(2083, 7, 1)?->toDateString());
        $this->assertSame('2026-11-16', BikramSambat::toAd(2083, 7, 30)?->toDateString());

        // The BS 2083 year spans AD 2026-04-14 .. 2027-04-13.
        $this->assertSame('2026-04-14', BikramSambat::toAd(2083, 1, 1)?->toDateString());
        $this->assertSame('2027-04-13', BikramSambat::toAd(2083, 12, 30)?->toDateString());
    }

    public function test_known_ad_to_bs_conversions(): void
    {
        $this->assertSame(['year' => 2083, 'month' => 7, 'day' => 18], BikramSambat::fromAd('2026-11-04'));
        $this->assertSame(['year' => 2083, 'month' => 1, 'day' => 1], BikramSambat::fromAd('2026-04-14'));
        $this->assertSame(['year' => 2075, 'month' => 1, 'day' => 1], BikramSambat::fromAd('2018-04-14'));
    }

    public function test_round_trip_conversion_is_stable(): void
    {
        $samples = [[2075, 5, 12], [2080, 9, 29], [2083, 7, 18], [2085, 12, 29], [2090, 12, 1]];

        foreach ($samples as [$year, $month, $day]) {
            $ad = BikramSambat::toAd($year, $month, $day);
            $this->assertNotNull($ad, "BS {$year}-{$month}-{$day} should convert to an AD date.");
            $this->assertSame(
                ['year' => $year, 'month' => $month, 'day' => $day],
                BikramSambat::fromAd($ad),
                'Round-tripping a BS date should return the original date.',
            );
        }
    }

    public function test_parse_and_format_helpers(): void
    {
        $this->assertSame('2026-11-04', BikramSambat::parseDate('2083-07-18')?->toDateString());
        $this->assertSame('2026-04-14', BikramSambat::parseDate('बैशाख १, २०८३')?->toDateString());
        $this->assertSame('2026-04-14', BikramSambat::parseDate('२०८३-०१-०१')?->toDateString());
        $this->assertSame('2083-07-18', BikramSambat::toBsString('2026-11-04'));
        $this->assertSame('Kartik 18, 2083', BikramSambat::formatAdToBs('2026-11-04'));
        $this->assertSame('Kartik 2083', BikramSambat::formatMonth(2083, 7));
        $this->assertSame('2083 BS', BikramSambat::formatYear(2083));
        $this->assertSame(['year' => 2083, 'month' => 7], BikramSambat::parseMonth('2083-7'));
        $this->assertSame(2083, BikramSambat::parseYear('2083'));
        $this->assertNull(BikramSambat::parseYear('1234'));
    }

    public function test_range_label_for_single_and_spanning_dates(): void
    {
        $this->assertSame('Kartik 18, 2083', BikramSambat::rangeLabel('2026-11-04', '2026-11-04'));
        $this->assertStringContainsString(' – ', BikramSambat::rangeLabel('2026-11-04', '2026-12-04'));
    }

    public function test_today_resolves_within_the_supported_range(): void
    {
        $today = BikramSambat::today();

        $this->assertGreaterThanOrEqual(BikramSambat::MIN_YEAR, $today['year']);
        $this->assertLessThanOrEqual(BikramSambat::MAX_YEAR, $today['year']);
        $this->assertGreaterThanOrEqual(1, $today['month']);
        $this->assertLessThanOrEqual(12, $today['month']);
        $this->assertGreaterThanOrEqual(1, $today['day']);
        $this->assertLessThanOrEqual(32, $today['day']);
    }

    public function test_days_in_month_matches_the_calendar_table(): void
    {
        $this->assertSame(31, BikramSambat::daysInMonth(2083, 1));
        $this->assertSame(30, BikramSambat::daysInMonth(2083, 7));
        $this->assertSame(30, BikramSambat::daysInMonth(2083, 12));
    }

    public function test_out_of_range_conversions_return_null(): void
    {
        $this->assertNull(BikramSambat::toAd(1999, 1, 1));
        $this->assertNull(BikramSambat::toAd(2101, 1, 1));
        $this->assertNull(BikramSambat::parseDate('not-a-date'));
        $this->assertNull(BikramSambat::parseDate('बैशाख ३२, २०८३'));
    }
}
