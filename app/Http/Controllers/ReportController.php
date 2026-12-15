<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Models\DailyAttendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\MonthlyAttendanceSummary;
use App\Models\OfficeSetting;
use App\Services\AttendanceCalendarService;
use App\Support\BikramSambat;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly AttendanceCalendarService $attendanceCalendar,
    ) {}

    public function index(Request $request): View
    {
        $mode = $this->resolveMode($request);
        $departmentId = $this->resolveDepartmentId($request);
        $search = trim((string) $request->query('search', ''));
        $preparedById = $request->query('prepared_by_id');
        $approvedById = $request->query('approved_by_id');

        $range = $this->resolveRange($request, $mode);
        $rows = $this->buildRows($range['start'], $range['end'], $departmentId, $search, $this->monthlySummaryPeriod($range));

        $employees = Employee::query()->active()->orderBy('emp_pin')->get();

        $startBs = BikramSambat::fromAd($range['start']) ?? ['year' => null, 'month' => null, 'day' => null];
        $endBs = BikramSambat::fromAd($range['end']) ?? $startBs;

        // BS date parts share the same param names used by the filters and export/print links,
        // so every mode can be reproduced from a single set of query parameters.
        $bsParams = array_filter([
            'bs' => isset($startBs['year'], $startBs['month'], $startBs['day'])
                ? sprintf('%04d-%02d-%02d', $startBs['year'], $startBs['month'], $startBs['day'])
                : null,
            'bs_year' => $startBs['year'],
            'bs_month' => $startBs['month'],
            'bs_day' => $startBs['day'],
            'bs_start_year' => $startBs['year'],
            'bs_start_month' => $startBs['month'],
            'bs_start_day' => $startBs['day'],
            'bs_end_year' => $endBs['year'],
            'bs_end_month' => $endBs['month'],
            'bs_end_day' => $endBs['day'],
        ], static fn ($value): bool => $value !== null && $value !== '');

        return view('reports.index', [
            'mode' => $mode,
            'label' => $range['label'],
            'start' => $range['start'],
            'end' => $range['end'],
            'bsParams' => $bsParams,
            'bsYear' => $startBs['year'],
            'bsMonth' => $startBs['month'],
            'bsDay' => $startBs['day'],
            'bsStart' => $startBs,
            'bsEnd' => $endBs,
            'selectedDepartmentId' => $departmentId,
            'search' => $search,
            'preparedById' => $preparedById,
            'approvedById' => $approvedById,
            'departments' => Department::query()->orderBy('name')->get(),
            'employees' => $employees,
            'rows' => $rows,
        ]);
    }

    public function print(Request $request): View
    {
        $mode = $this->resolveMode($request);
        $departmentId = $this->resolveDepartmentId($request);
        $search = trim((string) $request->query('search', ''));
        $preparedById = $request->query('prepared_by_id');
        $approvedById = $request->query('approved_by_id');

        $range = $this->resolveRange($request, $mode);
        $rows = $this->buildRows($range['start'], $range['end'], $departmentId, $search, $this->monthlySummaryPeriod($range));

        $preparedBy = $preparedById ? Employee::query()->find($preparedById) : null;
        $approvedBy = $approvedById ? Employee::query()->find($approvedById) : null;
        $office = OfficeSetting::current();

        return view('reports.print', [
            'mode' => $mode,
            'label' => $range['label'],
            'start' => $range['start'],
            'end' => $range['end'],
            'selectedDepartmentId' => $departmentId,
            'search' => $search,
            'preparedBy' => $preparedBy,
            'approvedBy' => $approvedBy,
            'office' => $office,
            'departments' => Department::query()->orderBy('name')->get(),
            'rows' => $rows,
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        $mode = $this->resolveMode($request);
        $departmentId = $this->resolveDepartmentId($request);
        $search = trim((string) $request->query('search', ''));
        $preparedById = $request->query('prepared_by_id');
        $approvedById = $request->query('approved_by_id');

        $range = $this->resolveRange($request, $mode);
        $rows = $this->buildRows($range['start'], $range['end'], $departmentId, $search, $this->monthlySummaryPeriod($range));

        $preparedBy = $preparedById ? Employee::query()->find($preparedById) : null;
        $approvedBy = $approvedById ? Employee::query()->find($approvedById) : null;
        $office = OfficeSetting::current();

        $fontDir = storage_path('fonts');
        if (! is_dir($fontDir)) {
            mkdir($fontDir, 0o755, true);
        }

        $pdf = Pdf::loadView('reports.pdf', [
            'mode' => $mode,
            'label' => $range['label'],
            'start' => $range['start'],
            'end' => $range['end'],
            'selectedDepartmentId' => $departmentId,
            'search' => $search,
            'preparedBy' => $preparedBy,
            'approvedBy' => $approvedBy,
            'office' => $office,
            'rows' => $rows,
        ])
            ->setPaper('a4', 'landscape')
            ->setOption('fontDir', $fontDir)
            ->setOption('fontCache', $fontDir)
            ->setOption('chroot', base_path())
            ->setOption('isFontSubsettingEnabled', true);

        $filename = 'attendance-report-'.(BikramSambat::toBsString($range['start']) ?? $range['start'])
            .'-to-'.(BikramSambat::toBsString($range['end']) ?? $range['end']).'.pdf';

        return $pdf->download($filename);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        if (ob_get_level()) {
            ob_end_clean();
        }

        $mode = $this->resolveMode($request);
        $departmentId = $this->resolveDepartmentId($request);
        $search = trim((string) $request->query('search', ''));

        $range = $this->resolveRange($request, $mode);
        $rows = $this->buildRows($range['start'], $range['end'], $departmentId, $search, $this->monthlySummaryPeriod($range));

        $filename = 'attendance-report-'.(BikramSambat::toBsString($range['start']) ?? $range['start'])
            .'-to-'.(BikramSambat::toBsString($range['end']) ?? $range['end']).'.csv';

        return response()->streamDownload(function () use ($rows, $range): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // Write UTF-8 BOM so Excel/LibreOffice recognize Nepali Unicode
            fwrite($handle, "\xEF\xBB\xBF");

            // Period header (Bikram Sambat only).
            fputcsv($handle, ['Period', $range['label']]);
            fputcsv($handle, []);

            fputcsv($handle, [
                'Sanket No.',
                'Device PIN',
                'Full Name (EN)',
                'Full Name (नेपाली)',
                'Post / Designation',
                'Department',
                'Present Days',
                'Late Days',
                'Absent Days',
                'Leave Days',
                'Working Days',
                'Weekend Days',
                'Holiday Days',
                'Holiday Present Days',
                'Total Late Mins',
                'Total OT Mins',
                'Total Worked Hours',
            ]);

            foreach ($rows as $row) {
                $employee = $row['employee'];

                fputcsv($handle, [
                    $this->utf8($employee->sanket_number ?? ''),
                    $this->utf8($employee->emp_pin),
                    $this->utf8($employee->full_name_en ?? $employee->full_name),
                    $this->utf8($employee->full_name_ne ?? ''),
                    $this->utf8($employee->designation?->title ?? ''),
                    $this->utf8($employee->department?->name ?? ''),
                    $row['present_days'],
                    $row['late_days'],
                    $row['absent_days'],
                    $row['leave_days'],
                    $row['working_days'],
                    $row['weekend_days'],
                    $row['holiday_days'],
                    $row['holiday_present_days'],
                    $row['total_late_minutes'],
                    $row['total_overtime_minutes'],
                    $row['total_worked_hours'],
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Ensure a string is valid UTF-8.
     */
    private function utf8(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $str = (string) $value;

        if (mb_check_encoding($str, 'UTF-8')) {
            return $str;
        }

        return mb_convert_encoding($str, 'UTF-8', 'UTF-8');
    }

    /**
     * @param  array{start: string, end: string, label: string, bs_year?: int, bs_month?: int}  $range
     * @return array{year: int, month: int}|null
     */
    private function monthlySummaryPeriod(array $range): ?array
    {
        if (! isset($range['bs_year'], $range['bs_month'])) {
            return null;
        }

        return ['year' => $range['bs_year'], 'month' => $range['bs_month']];
    }

    /**
     * @param  array{year: int, month: int}|null  $bsPeriod
     * @return list<array<string, mixed>>
     */
    private function buildRows(string $start, string $end, ?int $departmentId, string $search, ?array $bsPeriod = null): array
    {
        $employeesQuery = Employee::query()
            ->active()
            ->with(['department', 'designation'])
            ->orderBy('emp_pin');

        if ($departmentId !== null) {
            $employeesQuery->where('department_id', $departmentId);
        }

        if ($search !== '') {
            $employeesQuery->where(function ($query) use ($search): void {
                $query->where('full_name', 'like', "%{$search}%")
                    ->orWhere('full_name_en', 'like', "%{$search}%")
                    ->orWhere('full_name_ne', 'like', "%{$search}%")
                    ->orWhere('emp_pin', 'like', "%{$search}%")
                    ->orWhere('sanket_number', 'like', "%{$search}%");
            });
        }

        $employees = $employeesQuery->get();

        $attendancesByEmployee = DailyAttendance::query()
            ->whereIn('employee_id', $employees->pluck('id'))
            ->whereBetween('attendance_date', [$start, $end])
            ->get()
            ->groupBy('employee_id');
        $holidaysByDate = $this->attendanceCalendar->activeHolidaysByDate($start, $end);
        $saturdayOff = (bool) (OfficeSetting::current()->saturday_off ?? true);

        $monthlySummariesByEmployee = collect();
        if ($bsPeriod !== null) {
            $monthlySummariesByEmployee = MonthlyAttendanceSummary::query()
                ->where('bs_year', $bsPeriod['year'])
                ->where('bs_month', $bsPeriod['month'])
                ->whereIn('employee_id', $employees->pluck('id'))
                ->get()
                ->keyBy('employee_id');
        }

        return $employees->map(function (Employee $employee) use (
            $attendancesByEmployee,
            $monthlySummariesByEmployee,
            $holidaysByDate,
            $saturdayOff,
            $start,
            $end,
        ): array {
            $records = $attendancesByEmployee->get($employee->id, collect());
            $monthlySummary = $monthlySummariesByEmployee->get($employee->id);
            $calendarCounts = $this->attendanceCalendar->countPeriod(
                $employee,
                $start,
                $end,
                $holidaysByDate,
                $saturdayOff,
            );
            $holidayPresentDays = $records
                ->whereIn('status', [
                    AttendanceStatus::HolidayPresent,
                    AttendanceStatus::HolidayPresentIncomplete,
                ])
                ->count();
            $recordOvertimeMinutes = (int) $records->sum('overtime_minutes');
            $recordWorkedMinutes = (int) $records->sum('worked_minutes');

            if ($monthlySummary !== null) {
                $presentDays = $monthlySummary->present_days;
                $lateDays = $monthlySummary->late_days;
                $absentDays = $monthlySummary->absent_days;
                $leaveDays = $monthlySummary->leave_days;
                $totalLateMinutes = $monthlySummary->late_minutes;
                $totalOvertimeMinutes = max($monthlySummary->overtime_minutes, $recordOvertimeMinutes);
                $totalWorkedMinutes = max($monthlySummary->worked_minutes, $recordWorkedMinutes);
            } else {
                $presentDays = $records->where('status', AttendanceStatus::Present)->count();
                $lateDays = $records->where('status', AttendanceStatus::Late)->count();
                $absentDays = $records->where('status', AttendanceStatus::Absent)->count();
                $leaveDays = $records->where('status', AttendanceStatus::Leave)->count();
                $totalLateMinutes = (int) $records->sum('late_minutes');
                $totalOvertimeMinutes = (int) $records->sum('overtime_minutes');
                $totalWorkedMinutes = (int) $records->sum('worked_minutes');
            }

            return [
                'employee' => $employee,
                'present_days' => $presentDays,
                'late_days' => $lateDays,
                'absent_days' => $absentDays,
                'leave_days' => $leaveDays,
                'working_days' => $calendarCounts['working_days'],
                'weekend_days' => $calendarCounts['weekend_days'],
                'holiday_days' => $calendarCounts['holiday_days'],
                'holiday_present_days' => $holidayPresentDays,
                'total_late_minutes' => $totalLateMinutes,
                'total_overtime_minutes' => $totalOvertimeMinutes,
                'total_worked_minutes' => $totalWorkedMinutes,
                'total_worked_hours' => sprintf('%02d:%02d', intdiv($totalWorkedMinutes, 60), $totalWorkedMinutes % 60),
            ];
        })->values()->all();
    }

    private function resolveMode(Request $request): string
    {
        $mode = trim((string) $request->query('mode', 'daily'));

        return in_array($mode, ['daily', 'monthly', 'yearly', 'custom'], true) ? $mode : 'daily';
    }

    private function resolveDepartmentId(Request $request): ?int
    {
        $rawDepartment = $request->query('department_id');

        return is_numeric($rawDepartment) ? (int) $rawDepartment : null;
    }

    /**
     * Resolve the requested period in Bikram Sambat, converting to Gregorian (AD)
     * Y-m-d boundaries for the database queries while labelling everything in BS.
     *
     * @return array{start: string, end: string, label: string, bs_year?: int, bs_month?: int}
     */
    private function resolveRange(Request $request, string $mode): array
    {
        return match ($mode) {
            'monthly' => $this->monthlyRange($request),
            'yearly' => $this->yearlyRange($request),
            'custom' => $this->customRange($request),
            default => $this->dailyRange($request),
        };
    }

    /**
     * Resolve a BS date from either the three dropdowns (prefix_year/month/day),
     * a single `prefix_date` BS string, or a legacy AD `Y-m-d` query parameter.
     */
    private function resolveBsDateInput(Request $request, string $prefix, string $legacyKey): ?CarbonImmutable
    {
        if ($request->filled($prefix.'_year')) {
            $date = BikramSambat::fromParts(
                $request->query($prefix.'_year'),
                $request->query($prefix.'_month', 1),
                $request->query($prefix.'_day', 1),
            );

            if ($date !== null) {
                return $date;
            }
        }

        if ($request->filled($prefix)) {
            $date = BikramSambat::parseDate((string) $request->query($prefix));

            if ($date !== null) {
                return $date;
            }
        }

        if ($request->filled($prefix.'_date')) {
            $date = BikramSambat::parseDate((string) $request->query($prefix.'_date'));

            if ($date !== null) {
                return $date;
            }
        }

        $legacy = trim((string) $request->query($legacyKey, ''));

        if ($legacy !== '') {
            $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $legacy);

            if ($parsed instanceof CarbonImmutable) {
                return $parsed;
            }
        }

        return null;
    }

    /**
     * @return array{start: string, end: string, label: string}
     */
    private function dailyRange(Request $request): array
    {
        $target = $this->resolveBsDateInput($request, 'bs', 'date') ?? $this->todayAdDate();

        return [
            'start' => $target->toDateString(),
            'end' => $target->toDateString(),
            'label' => $this->bsDateLabel($target),
        ];
    }

    /**
     * @return array{start: string, end: string, label: string, bs_year?: int, bs_month?: int}
     */
    private function monthlyRange(Request $request): array
    {
        $bsMonth = null;

        if ($request->filled('bs_year') && $request->filled('bs_month')) {
            $bsMonth = BikramSambat::parseMonth($request->query('bs_year').'-'.$request->query('bs_month'));
        }

        if ($bsMonth === null && $request->filled('bs_month')) {
            $bsMonth = BikramSambat::parseMonth((string) $request->query('bs_month'));
        }

        if ($bsMonth === null && $request->filled('bs')) {
            $rawBsMonth = trim((string) $request->query('bs'));
            $bsMonth = BikramSambat::parseMonth($rawBsMonth);

            if ($bsMonth === null) {
                $selectedDate = BikramSambat::parseDate($rawBsMonth);
                $selectedBs = $selectedDate !== null ? BikramSambat::fromAd($selectedDate) : null;

                if ($selectedBs !== null) {
                    $bsMonth = ['year' => $selectedBs['year'], 'month' => $selectedBs['month']];
                }
            }
        }

        if ($bsMonth === null && ! $request->filled('month')) {
            $todayBs = BikramSambat::today();
            $bsMonth = ['year' => $todayBs['year'], 'month' => $todayBs['month']];
        }

        if ($bsMonth !== null) {
            $start = BikramSambat::toAd($bsMonth['year'], $bsMonth['month'], 1);
            $end = BikramSambat::toAd(
                $bsMonth['year'],
                $bsMonth['month'],
                BikramSambat::daysInMonth($bsMonth['year'], $bsMonth['month']),
            );

            if ($start !== null && $end !== null) {
                return [
                    'start' => $start->toDateString(),
                    'end' => $end->toDateString(),
                    'label' => $this->bsMonthLabel($bsMonth['year'], $bsMonth['month']),
                    'bs_year' => $bsMonth['year'],
                    'bs_month' => $bsMonth['month'],
                ];
            }
        }

        // Legacy fallback: an AD `Y-m` month parameter.
        $legacy = trim((string) $request->query('month', ''));
        $target = $legacy !== '' ? CarbonImmutable::createFromFormat('!Y-m', $legacy) : null;
        $target = $target instanceof CarbonImmutable ? $target : now();

        return [
            'start' => $target->startOfMonth()->toDateString(),
            'end' => $target->endOfMonth()->toDateString(),
            'label' => BikramSambat::toNepaliDigits(
                BikramSambat::formatAdMonthToBs($target->startOfMonth(), true) ?? $target->format('F Y'),
            ),
        ];
    }

    /**
     * @return array{start: string, end: string, label: string}
     */
    private function yearlyRange(Request $request): array
    {
        $bsYear = $request->filled('bs_year')
            ? BikramSambat::parseYear($request->query('bs_year'))
            : null;

        if ($bsYear === null && $request->filled('bs')) {
            $rawBsYear = trim((string) $request->query('bs'));
            $bsYear = BikramSambat::parseYear($rawBsYear);

            if ($bsYear === null) {
                $selectedDate = BikramSambat::parseDate($rawBsYear);
                $selectedBs = $selectedDate !== null ? BikramSambat::fromAd($selectedDate) : null;
                $bsYear = $selectedBs['year'] ?? null;
            }
        }

        if ($bsYear === null && ! $request->filled('year')) {
            $bsYear = BikramSambat::today()['year'];
        }

        if ($bsYear !== null) {
            $start = BikramSambat::toAd($bsYear, 1, 1);
            $end = BikramSambat::toAd($bsYear, 12, BikramSambat::daysInMonth($bsYear, 12));

            if ($start !== null && $end !== null) {
                return [
                    'start' => $start->toDateString(),
                    'end' => $end->toDateString(),
                    'label' => $this->bsYearLabel($bsYear),
                ];
            }
        }

        // Legacy fallback: an AD `Y` year parameter.
        $legacy = trim((string) $request->query('year', ''));
        $target = $legacy !== '' ? CarbonImmutable::createFromFormat('!Y', $legacy) : null;
        $target = $target instanceof CarbonImmutable ? $target : now();

        return [
            'start' => $target->startOfYear()->toDateString(),
            'end' => $target->endOfYear()->toDateString(),
            'label' => $this->bsYearLabel(BikramSambat::fromAd($target->startOfYear())['year'] ?? (int) $target->format('Y')),
        ];
    }

    /**
     * @return array{start: string, end: string, label: string}
     */
    private function customRange(Request $request): array
    {
        $startDate = $this->resolveBsDateInput($request, 'bs_start', 'start_date') ?? $this->todayAdDate();
        $endDate = $this->resolveBsDateInput($request, 'bs_end', 'end_date') ?? $startDate;

        if ($endDate->lessThan($startDate)) {
            $endDate = $startDate;
        }

        return [
            'start' => $startDate->toDateString(),
            'end' => $endDate->toDateString(),
            'label' => $this->bsDateLabel($startDate)
                .($endDate->equalTo($startDate) ? '' : ' – '.$this->bsDateLabel($endDate)),
        ];
    }

    private function todayAdDate(): CarbonImmutable
    {
        $today = BikramSambat::today();

        return BikramSambat::toAd($today['year'], $today['month'], $today['day'])
            ?? CarbonImmutable::now('Asia/Kathmandu')->startOfDay();
    }

    private function bsDateLabel(mixed $date): string
    {
        return BikramSambat::toNepaliDigits(
            BikramSambat::formatAdToBs($date, true) ?? (string) $date,
        );
    }

    private function bsMonthLabel(int $year, int $month): string
    {
        return BikramSambat::toNepaliDigits(BikramSambat::formatMonth($year, $month, true));
    }

    private function bsYearLabel(int $year): string
    {
        return BikramSambat::toNepaliDigits($year).' BS';
    }
}
