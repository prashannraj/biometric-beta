<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveRequestStatus;
use App\Models\AttendanceLog;
use App\Models\DailyAttendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OfficeSetting;
use App\Models\Shift;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class AttendanceCalculatorService
{
    public function __construct(
        private readonly AttendanceCalendarService $calendar,
    ) {}

    /**
     * Recalculate and persist daily attendance for an employee on a given date.
     */
    public function recalculateForEmployeeAndDate(
        Employee $employee,
        CarbonInterface|string $date,
        ?Collection $holidaysByDate = null,
        ?OfficeSetting $officeSetting = null,
    ): ?DailyAttendance {
        $targetDate = $date instanceof CarbonInterface
            ? CarbonImmutable::instance($date)->startOfDay()
            : CarbonImmutable::parse($date)->startOfDay();

        $dateString = $targetDate->toDateString();
        $employee->loadMissing('shift');
        $officeSetting ??= $this->officeSetting();
        $holidaysByDate ??= $this->calendar->activeHolidaysByDate($dateString, $dateString);

        $logs = AttendanceLog::query()
            ->where('emp_pin', $employee->emp_pin)
            ->whereDate('punch_time', $dateString)
            ->orderBy('punch_time')
            ->get();

        $existing = DailyAttendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', $dateString)
            ->first();

        if ($logs->isEmpty()) {
            $firstIn = $existing?->first_in !== null
                ? CarbonImmutable::instance($existing->first_in)
                : null;
            $lastOut = $existing?->last_out !== null
                ? CarbonImmutable::instance($existing->last_out)
                : null;
            $calendarDay = $this->calendar->classify(
                $employee,
                $dateString,
                $holidaysByDate,
                (bool) ($officeSetting->saturday_off ?? true),
            );

            if ($calendarDay !== null || $firstIn !== null || $lastOut !== null) {
                $metrics = $this->calculateMetrics(
                    $employee->shift,
                    $dateString,
                    $firstIn,
                    $lastOut,
                    $employee,
                    $holidaysByDate,
                    $officeSetting,
                );

                return $this->upsertDailyAttendance($employee, $dateString, [
                    'first_in' => $firstIn,
                    'last_out' => $lastOut,
                    'late_minutes' => $metrics['late_minutes'],
                    'early_leave_minutes' => $metrics['early_leave_minutes'],
                    'overtime_minutes' => $metrics['overtime_minutes'],
                    'worked_minutes' => $metrics['worked_minutes'],
                    'status' => $metrics['status'],
                ]);
            }

            return $this->handleEmptyLogsForDate($employee, $dateString);
        }

        $firstIn = CarbonImmutable::instance($logs->first()->punch_time);
        $lastOut = $logs->count() > 1
            ? CarbonImmutable::instance($logs->last()->punch_time)
            : null;

        $workedMinutes = $lastOut !== null && $lastOut->greaterThan($firstIn)
            ? (int) $firstIn->diffInMinutes($lastOut)
            : 0;

        $metrics = $this->calculateMetrics(
            $employee->shift,
            $dateString,
            $firstIn,
            $lastOut,
            $employee,
            $holidaysByDate,
            $officeSetting,
        );

        return $this->upsertDailyAttendance($employee, $dateString, [
            'first_in' => $firstIn,
            'last_out' => $lastOut,
            'late_minutes' => $metrics['late_minutes'],
            'early_leave_minutes' => $metrics['early_leave_minutes'],
            'overtime_minutes' => $metrics['overtime_minutes'],
            'worked_minutes' => $workedMinutes,
            'status' => $metrics['status'],
        ]);
    }

    /**
     * Materialize attendance for a selected date, including no-punch weekends and holidays.
     */
    public function recalculateForDate(CarbonInterface|string $date): int
    {
        $dateString = ($date instanceof CarbonInterface
            ? CarbonImmutable::instance($date)
            : CarbonImmutable::parse($date))->toDateString();
        $officeSetting = $this->officeSetting();
        $holidaysByDate = $this->calendar->activeHolidaysByDate($dateString, $dateString);
        $employees = Employee::query()->active()->with('shift')->get();

        if ($employees->isEmpty()) {
            return 0;
        }

        $loggedPins = array_fill_keys(
            AttendanceLog::query()
                ->whereDate('punch_time', $dateString)
                ->distinct()
                ->pluck('emp_pin')
                ->all(),
            true,
        );
        $recordedEmployeeIds = array_fill_keys(
            DailyAttendance::query()
                ->whereDate('attendance_date', $dateString)
                ->pluck('employee_id')
                ->all(),
            true,
        );
        $recalculated = 0;

        foreach ($employees as $employee) {
            $isNonWorkingDay = $this->calendar->classify(
                $employee,
                $dateString,
                $holidaysByDate,
                (bool) ($officeSetting->saturday_off ?? true),
            ) !== null;

            if (! $isNonWorkingDay && ! isset($loggedPins[$employee->emp_pin]) && ! isset($recordedEmployeeIds[$employee->id])) {
                continue;
            }

            if ($this->recalculateForEmployeeAndDate($employee, $dateString, $holidaysByDate, $officeSetting) !== null) {
                $recalculated++;
            }
        }

        return $recalculated;
    }

    /**
     * Scan all distinct punch dates for an employee and recalculate their daily attendances.
     */
    public function recalculateAllForEmployee(Employee $employee): int
    {
        $dates = AttendanceLog::query()
            ->where('emp_pin', $employee->emp_pin)
            ->selectRaw('DATE(punch_time) as log_date')
            ->distinct()
            ->pluck('log_date')
            ->merge(
                DailyAttendance::query()
                    ->where('employee_id', $employee->id)
                    ->selectRaw('DATE(attendance_date) as log_date')
                    ->distinct()
                    ->pluck('log_date'),
            )
            ->filter(static fn ($date): bool => $date !== null && $date !== '')
            ->unique()
            ->sort()
            ->values();

        $recalculated = 0;

        foreach ($dates as $logDate) {
            if ($logDate === null || $logDate === '') {
                continue;
            }

            if ($this->recalculateForEmployeeAndDate($employee, (string) $logDate) !== null) {
                $recalculated++;
            }
        }

        return $recalculated;
    }

    /**
     * Find all attendance logs matching registered employees and recalculate their daily attendance.
     */
    public function recalculateAllUnassigned(): int
    {
        $employees = Employee::query()
            ->with('shift')
            ->get()
            ->keyBy('emp_pin');

        if ($employees->isEmpty()) {
            return 0;
        }

        $pairsByPin = [];
        $pairs = AttendanceLog::query()
            ->whereIn('emp_pin', $employees->keys()->all())
            ->selectRaw('emp_pin, DATE(punch_time) as log_date')
            ->distinct()
            ->get();

        foreach ($pairs as $pair) {
            if ($pair->log_date === null || $pair->log_date === '') {
                continue;
            }

            $pairsByPin[$pair->emp_pin][(string) $pair->log_date] = true;
        }

        $employeePinsById = $employees->keyBy('id')->map(
            static fn (Employee $employee): string => (string) $employee->emp_pin,
        );
        $existingAttendanceDates = DailyAttendance::query()
            ->whereIn('employee_id', $employeePinsById->keys()->all())
            ->selectRaw('employee_id, DATE(attendance_date) as log_date')
            ->distinct()
            ->get();

        foreach ($existingAttendanceDates as $attendanceDate) {
            $pin = $employeePinsById->get($attendanceDate->employee_id);
            if ($pin !== null && $attendanceDate->log_date !== null && $attendanceDate->log_date !== '') {
                $pairsByPin[$pin][(string) $attendanceDate->log_date] = true;
            }
        }

        $recalculated = 0;

        foreach ($pairsByPin as $pin => $dates) {
            $employee = $employees->get($pin);
            if ($employee === null) {
                continue;
            }

            foreach (array_keys($dates) as $logDate) {
                if ($this->recalculateForEmployeeAndDate($employee, $logDate) !== null) {
                    $recalculated++;
                }
            }
        }

        return $recalculated;
    }

    /**
     * Calculate worked/late/early/overtime minutes and status from explicit punch times.
     *
     * Unlike {@see recalculateForEmployeeAndDate()} this never touches stored records; it is
     * used to authoritatively derive the daily summary when an admin edits a record by hand.
     *
     * @return array{
     *     worked_minutes: int,
     *     late_minutes: int,
     *     early_leave_minutes: int,
     *     overtime_minutes: int,
     *     status: AttendanceStatus,
     * }
     */
    public function calculateMetrics(
        ?Shift $shift,
        string $dateString,
        ?CarbonImmutable $firstIn,
        ?CarbonImmutable $lastOut,
        ?Employee $employee = null,
        ?Collection $holidaysByDate = null,
        ?OfficeSetting $officeSetting = null,
    ): array {
        $workedMinutes = $firstIn !== null && $lastOut !== null && $lastOut->greaterThan($firstIn)
            ? (int) $firstIn->diffInMinutes($lastOut)
            : 0;

        if ($employee !== null) {
            $officeSetting ??= $this->officeSetting();
            $holidaysByDate ??= $this->calendar->activeHolidaysByDate($dateString, $dateString);
            $calendarDay = $this->calendar->classify(
                $employee,
                $dateString,
                $holidaysByDate,
                (bool) ($officeSetting->saturday_off ?? true),
            );

            if ($calendarDay !== null) {
                $isPresent = $firstIn !== null;

                return [
                    'worked_minutes' => $workedMinutes,
                    'late_minutes' => 0,
                    'early_leave_minutes' => 0,
                    'overtime_minutes' => $isPresent && (bool) ($officeSetting->holiday_work_as_overtime ?? true)
                        ? $workedMinutes
                        : 0,
                    'status' => ! $isPresent
                        ? $calendarDay['status']
                        : ($lastOut === null
                            ? AttendanceStatus::HolidayPresentIncomplete
                            : AttendanceStatus::HolidayPresent),
                ];
            }
        }

        if ($firstIn === null || $shift === null) {
            return [
                'worked_minutes' => $workedMinutes,
                'late_minutes' => 0,
                'early_leave_minutes' => 0,
                'overtime_minutes' => 0,
                'status' => $firstIn === null ? AttendanceStatus::Absent : AttendanceStatus::Present,
            ];
        }

        $metrics = $this->calculateShiftMetrics($shift, $dateString, $firstIn, $lastOut);

        return [
            'worked_minutes' => $workedMinutes,
            'late_minutes' => $metrics['late_minutes'],
            'early_leave_minutes' => $metrics['early_leave_minutes'],
            'overtime_minutes' => $metrics['overtime_minutes'],
            'status' => $metrics['status'],
        ];
    }

    /**
     * @param  Collection<int, Employee>  $employees
     * @return array<int, string>
     */
    public function holidayTitlesForDate(string $date, Collection $employees): array
    {
        if ($employees->isEmpty()) {
            return [];
        }

        $holidaysByDate = $this->calendar->activeHolidaysByDate($date, $date);
        $titles = [];

        foreach ($employees as $employee) {
            $title = $this->calendar->holidayTitleFor($employee, $date, $holidaysByDate);

            if ($title !== null) {
                $titles[$employee->id] = $title;
            }
        }

        return $titles;
    }

    private function officeSetting(): OfficeSetting
    {
        return OfficeSetting::current();
    }

    /**
     * Handle a date with no raw punch logs (preserving Leave/Holiday or marking active employees Absent).
     */
    private function handleEmptyLogsForDate(Employee $employee, string $dateString): ?DailyAttendance
    {
        $hasApprovedLeave = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->where('status', LeaveRequestStatus::Approved)
            ->whereDate('start_date', '<=', $dateString)
            ->whereDate('end_date', '>=', $dateString)
            ->exists();

        $existing = DailyAttendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', $dateString)
            ->first();

        $preservedStatus = null;
        if ($hasApprovedLeave) {
            $preservedStatus = AttendanceStatus::Leave;
        } elseif ($existing?->status === AttendanceStatus::Leave) {
            $preservedStatus = AttendanceStatus::Leave;
        }

        if ($preservedStatus === null && ! $employee->is_active) {
            return null;
        }

        return $this->upsertDailyAttendance($employee, $dateString, [
            'first_in' => null,
            'last_out' => null,
            'late_minutes' => 0,
            'early_leave_minutes' => 0,
            'overtime_minutes' => 0,
            'worked_minutes' => 0,
            'status' => $preservedStatus ?? AttendanceStatus::Absent,
        ]);
    }

    /**
     * Find or create the daily attendance record by date and persist attributes.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function upsertDailyAttendance(Employee $employee, string $dateString, array $attributes): DailyAttendance
    {
        $daily = DailyAttendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', $dateString)
            ->first() ?? new DailyAttendance([
                'employee_id' => $employee->id,
                'attendance_date' => $dateString,
            ]);

        $daily->fill($attributes);
        $daily->save();

        return $daily;
    }

    /**
     * Calculate late, early leave, overtime, and status against the assigned shift.
     *
     * @return array{
     *     late_minutes: int,
     *     early_leave_minutes: int,
     *     overtime_minutes: int,
     *     status: AttendanceStatus,
     * }
     */
    private function calculateShiftMetrics(
        ?Shift $shift,
        string $dateString,
        CarbonImmutable $firstIn,
        ?CarbonImmutable $lastOut,
    ): array {
        if ($shift === null) {
            return [
                'late_minutes' => 0,
                'early_leave_minutes' => 0,
                'overtime_minutes' => 0,
                'status' => AttendanceStatus::Present,
            ];
        }

        $shiftStart = CarbonImmutable::parse("{$dateString} {$shift->start_time}");
        $shiftEnd = CarbonImmutable::parse("{$dateString} {$shift->end_time}");

        if ($shiftEnd->lessThanOrEqualTo($shiftStart)) {
            $shiftEnd = $shiftEnd->addDay();
        }

        $graceInDeadline = $shiftStart->addMinutes($shift->grace_in_minutes);
        $isLate = $firstIn->greaterThan($graceInDeadline);
        $lateMinutes = $isLate ? (int) $shiftStart->diffInMinutes($firstIn) : 0;

        $earlyLeaveMinutes = 0;
        $overtimeMinutes = 0;

        if ($lastOut !== null) {
            $graceOutBoundary = $shiftEnd->subMinutes($shift->grace_out_minutes);
            if ($lastOut->lessThan($graceOutBoundary)) {
                $earlyLeaveMinutes = (int) $lastOut->diffInMinutes($shiftEnd);
            }

            $overtimeThreshold = $shiftEnd->addMinutes($shift->overtime_after_minutes);
            if ($lastOut->greaterThan($overtimeThreshold)) {
                $overtimeMinutes = (int) $shiftEnd->diffInMinutes($lastOut);
            }
        }

        return [
            'late_minutes' => $lateMinutes,
            'early_leave_minutes' => $earlyLeaveMinutes,
            'overtime_minutes' => $overtimeMinutes,
            'status' => $isLate ? AttendanceStatus::Late : AttendanceStatus::Present,
        ];
    }
}
