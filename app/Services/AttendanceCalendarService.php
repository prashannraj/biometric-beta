<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\Employee;
use App\Models\PublicHoliday;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class AttendanceCalendarService
{
    /**
     * @return Collection<string, Collection<int, PublicHoliday>>
     */
    public function activeHolidaysByDate(string $start, string $end): Collection
    {
        return PublicHoliday::query()
            ->whereDate('ad_date', '>=', $start)
            ->whereDate('ad_date', '<=', $end)
            ->where('is_active', true)
            ->orderBy('title')
            ->get()
            ->groupBy(static fn (PublicHoliday $holiday): string => $holiday->ad_date->toDateString());
    }

    /**
     * @param  Collection<string, Collection<int, PublicHoliday>>  $holidaysByDate
     * @return array{status: AttendanceStatus, holiday_title: ?string}|null
     */
    public function classify(
        Employee $employee,
        string $date,
        Collection $holidaysByDate,
        bool $saturdayOff,
    ): ?array {
        $holidays = $this->applicableHolidays($employee, $holidaysByDate->get($date, collect()));

        if ($holidays->isNotEmpty()) {
            return [
                'status' => AttendanceStatus::Holiday,
                'holiday_title' => $holidays->pluck('title')->implode(', '),
            ];
        }

        if ($saturdayOff && CarbonImmutable::parse($date)->isSaturday()) {
            return [
                'status' => AttendanceStatus::Weekend,
                'holiday_title' => null,
            ];
        }

        if (! $saturdayOff && CarbonImmutable::parse($date)->isSunday()) {
            return [
                'status' => AttendanceStatus::Weekend,
                'holiday_title' => null,
            ];
        }

        return null;
    }

    /**
     * @param  Collection<string, Collection<int, PublicHoliday>>  $holidaysByDate
     * @return array{working_days: int, weekend_days: int, holiday_days: int}
     */
    public function countPeriod(
        Employee $employee,
        string $start,
        string $end,
        Collection $holidaysByDate,
        bool $saturdayOff,
    ): array {
        $counts = [
            'working_days' => 0,
            'weekend_days' => 0,
            'holiday_days' => 0,
        ];
        $date = CarbonImmutable::parse($start)->startOfDay();
        $lastDate = CarbonImmutable::parse($end)->startOfDay();

        while ($date->lessThanOrEqualTo($lastDate)) {
            if ($saturdayOff && $date->isSaturday()) {
                $counts['weekend_days']++;
            } elseif ($this->classify($employee, $date->toDateString(), $holidaysByDate, false) !== null) {
                $counts['holiday_days']++;
            } else {
                $counts['working_days']++;
            }

            $date = $date->addDay();
        }

        return $counts;
    }

    /**
     * @param  Collection<string, Collection<int, PublicHoliday>>  $holidaysByDate
     */
    public function holidayTitleFor(Employee $employee, string $date, Collection $holidaysByDate): ?string
    {
        $holidays = $this->applicableHolidays($employee, $holidaysByDate->get($date, collect()));

        return $holidays->isNotEmpty() ? $holidays->pluck('title')->implode(', ') : null;
    }

    /**
     * @param  Collection<int, PublicHoliday>  $holidays
     * @return Collection<int, PublicHoliday>
     */
    private function applicableHolidays(Employee $employee, Collection $holidays): Collection
    {
        return $holidays->filter(static function (PublicHoliday $holiday) use ($employee): bool {
            return in_array($holiday->holiday_type, ['public', 'province'], true)
                || ($holiday->holiday_type === 'female_only' && $employee->gender === 'female');
        })->values();
    }
}
