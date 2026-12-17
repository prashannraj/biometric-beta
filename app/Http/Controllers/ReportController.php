<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveRequestStatus;
use App\Models\AttendanceLog;
use App\Models\DailyAttendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\MonthlyAttendanceSummary;
use App\Models\OfficeSetting;
use App\Services\AttendanceCalculatorService;
use App\Services\AttendanceCalendarService;
use App\Support\BikramSambat;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly AttendanceCalculatorService $attendanceCalculator,
        private readonly AttendanceCalendarService $attendanceCalendar,
    ) {}

    public function index(Request $request): View
    {
        $mode = $this->resolveMode($request);
        $departmentId = $this->resolveDepartmentId($request);
        $search = trim((string) $request->query('search', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $preparedById = $request->query('prepared_by_id');
        $approvedById = $request->query('approved_by_id');

        $range = $this->resolveRange($request, $mode);
        $customMatrix = null;
        $customRangeLabel = null;

        if ($mode === 'custom') {
            $fromBs = $request->query('from_bs') ?? $request->query('start_bs') ?? $request->query('bs_start');
            $toBs = $request->query('to_bs') ?? $request->query('end_bs') ?? $request->query('bs_end');

            if ($fromBs && $toBs) {
                $fromAd = BikramSambat::fromAd(trim($fromBs));
                $toAd = BikramSambat::fromAd(trim($toBs));

                if ($fromAd && $toAd && $fromAd <= $toAd) {
                    $matrixDays = $this->buildCustomMatrixDays($fromAd->toDateString(), $toAd->toDateString());
                    $customMatrix = $this->buildCustomMatrixData($matrixDays, $fromAd, $toAd);
                    $customRangeLabel = $customMatrix['period'];
                }
            }
        }

        $matrixDays = $mode === 'monthly' ? $this->buildMonthlyMatrixDays($range) : ($mode === 'custom' && $customMatrix !== null ? $customMatrix['matrixDays'] : []);
        $monthHolidays = $mode === 'monthly' ? $this->buildMonthHolidaysSummary($matrixDays, $range['start'], $range['end']) : ($mode === 'custom' && $customMatrix !== null ? $customMatrix['monthHolidays'] : []);

        $dailyData = $mode === 'daily' ? $this->buildDailyReportRecords($range['start'], $departmentId, $search, $statusFilter) : [];

        $signatoryEmployees = Employee::query()
            ->active()
            ->with(['department', 'designation'])
            ->orderBy('emp_pin')
            ->get();
        $employees = $mode === 'yearly' && $departmentId !== null
            ? $signatoryEmployees->filter(
                static fn (Employee $employee): bool => (int) $employee->department_id === $departmentId,
            )->values()
            : $signatoryEmployees;

        $selectedEmployeeId = null;
        $selectedEmployee = null;
        $yearlyMatrix = [];

        if ($mode === 'yearly') {
            $selectedEmployeeId = $this->resolveYearlyEmployeeId($request, $employees, $departmentId, $search);
            $selectedEmployee = $selectedEmployeeId !== null
                ? $employees->firstWhere('id', $selectedEmployeeId)
                : null;
            $yearlyMatrix = $selectedEmployee !== null
                ? $this->buildYearlyMatrixData((int) $range['bs_year'], $selectedEmployee)
                : [];
        }

        $rows = $mode === 'yearly'
            ? []
            : $this->buildRows(
                $range['start'],
                $range['end'],
                $departmentId,
                $search,
                $this->monthlySummaryPeriod($range),
                $mode === 'monthly' ? $matrixDays : null,
            );

        $departments = Department::query()->orderBy('name')->get();
        $selectedDepartmentName = $departmentId !== null
            ? $departments->firstWhere('id', $departmentId)?->name
            : null;

        $startBs = BikramSambat::fromAd($range['start']) ?? ['year' => null, 'month' => null, 'day' => null];
        $endBs = BikramSambat::fromAd($range['end']) ?? $startBs;
        $bsParams = $this->buildBsParams($startBs, $endBs);
        $selectedBsYear = (int) ($range['bs_year'] ?? $startBs['year'] ?? BikramSambat::today()['year']);
        $bsYears = BikramSambat::yearOptions();

        if (! in_array($selectedBsYear, $bsYears, true)) {
            $bsYears[] = $selectedBsYear;
            sort($bsYears);
        }

        return view('reports.index', array_merge([
            'mode' => $mode,
            'label' => $customRangeLabel ?? $range['label'],
            'start' => $range['start'],
            'end' => $range['end'],
            'bsParams' => $bsParams,
            'bsYear' => $startBs['year'],
            'bsMonth' => $startBs['month'],
            'bsDay' => $startBs['day'],
            'bsStart' => $startBs,
            'bsEnd' => $endBs,
            'customMatrix' => $customMatrix,
            'customRangeLabel' => $customRangeLabel,
            'selectedDepartmentId' => $departmentId,
            'selectedDepartmentName' => $selectedDepartmentName,
            'selectedEmployeeId' => $selectedEmployeeId,
            'selectedBsYear' => $selectedBsYear,
            'bsYears' => $bsYears,
            'search' => $search,
            'preparedById' => $preparedById,
            'approvedById' => $approvedById,
            'departments' => $departments,
            'employees' => $employees,
            'signatoryEmployees' => $signatoryEmployees,
            'office' => OfficeSetting::current(),
            'rows' => $rows,
            'matrixDays' => $matrixDays,
            'monthHolidays' => $monthHolidays,
            'yearlyMatrix' => $yearlyMatrix,
        ], $dailyData));
    }

    public function print(Request $request): View
    {
        $mode = $this->resolveMode($request);
        $departmentId = $this->resolveDepartmentId($request);
        $search = trim((string) $request->query('search', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $preparedById = $request->query('prepared_by_id');
        $approvedById = $request->query('approved_by_id');

        $range = $this->resolveRange($request, $mode);
        $customMatrix = null;
        $customRangeLabel = null;

        if ($mode === 'custom') {
            $fromBs = $request->query('from_bs') ?? $request->query('start_bs') ?? $request->query('bs_start');
            $toBs = $request->query('to_bs') ?? $request->query('end_bs') ?? $request->query('bs_end');

            if ($fromBs && $toBs) {
                $fromAd = BikramSambat::fromAd(trim($fromBs));
                $toAd = BikramSambat::fromAd(trim($toBs));

                if ($fromAd && $toAd && $fromAd <= $toAd) {
                    $matrixDays = $this->buildCustomMatrixDays($fromAd->toDateString(), $toAd->toDateString());
                    $customMatrix = $this->buildCustomMatrixData($matrixDays, $fromAd, $toAd);
                    $customRangeLabel = $customMatrix['period'];
                }
            }
        }
        $matrixDays = $mode === 'monthly' ? $this->buildMonthlyMatrixDays($range) : ($mode === 'custom' && $customMatrix !== null ? $customMatrix['matrixDays'] : []);
        $monthHolidays = $mode === 'monthly' ? $this->buildMonthHolidaysSummary($matrixDays, $range['start'], $range['end']) : ($mode === 'custom' && $customMatrix !== null ? $customMatrix['monthHolidays'] : []);
        $dailyData = $mode === 'daily' ? $this->buildDailyReportRecords($range['start'], $departmentId, $search, $statusFilter) : [];
        $selectedEmployeeId = null;
        $yearlyMatrix = [];

        if ($mode === 'yearly') {
            $yearlyEmployees = Employee::query()->active()->with(['department', 'designation'])->orderBy('emp_pin')->get();
            $selectedEmployeeId = $this->resolveYearlyEmployeeId($request, $yearlyEmployees, $departmentId, $search);
            $selectedEmployee = $selectedEmployeeId !== null
                ? $yearlyEmployees->firstWhere('id', $selectedEmployeeId)
                : null;
            $yearlyMatrix = $selectedEmployee !== null
                ? $this->buildYearlyMatrixData((int) $range['bs_year'], $selectedEmployee)
                : [];
        }

        $rows = $mode === 'yearly'
            ? []
            : $this->buildRows(
                $range['start'],
                $range['end'],
                $departmentId,
                $search,
                $this->monthlySummaryPeriod($range),
                $mode === 'monthly' ? $matrixDays : null,
            );

        $preparedBy = $preparedById ? Employee::query()->find($preparedById) : null;
        $approvedBy = $approvedById ? Employee::query()->find($approvedById) : null;
        $office = OfficeSetting::current();
        $departments = Department::query()->orderBy('name')->get();
        $selectedDepartmentName = $departmentId !== null
            ? $departments->firstWhere('id', $departmentId)?->name
            : null;

        $startBs = BikramSambat::fromAd($range['start']) ?? ['year' => null, 'month' => null, 'day' => null];
        $endBs = BikramSambat::fromAd($range['end']) ?? $startBs;
        $bsParams = $this->buildBsParams($startBs, $endBs);

        return view('reports.print', array_merge([
            'mode' => $mode,
            'label' => $range['label'],
            'start' => $range['start'],
            'end' => $range['end'],
            'bsParams' => $bsParams,
            'selectedDepartmentId' => $departmentId,
            'selectedDepartmentName' => $selectedDepartmentName,
            'selectedEmployeeId' => $selectedEmployeeId,
            'search' => $search,
            'preparedById' => $preparedById,
            'approvedById' => $approvedById,
            'preparedBy' => $preparedBy,
            'approvedBy' => $approvedBy,
            'office' => $office,
            'departments' => $departments,
            'rows' => $rows,
            'matrixDays' => $matrixDays,
            'monthHolidays' => $monthHolidays,
            'yearlyMatrix' => $yearlyMatrix,
        ], $dailyData));
    }

    public function exportPdf(Request $request): Response
    {
        $mode = $this->resolveMode($request);
        $departmentId = $this->resolveDepartmentId($request);
        $search = trim((string) $request->query('search', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $preparedById = $request->query('prepared_by_id');
        $approvedById = $request->query('approved_by_id');

        $range = $this->resolveRange($request, $mode);
        $customMatrix = null;
        $customRangeLabel = null;

        if ($mode === 'custom') {
            $fromBs = $request->query('from_bs') ?? $request->query('start_bs') ?? $request->query('bs_start');
            $toBs = $request->query('to_bs') ?? $request->query('end_bs') ?? $request->query('bs_end');

            if ($fromBs && $toBs) {
                $fromAd = BikramSambat::fromAd(trim($fromBs));
                $toAd = BikramSambat::fromAd(trim($toBs));

                if ($fromAd && $toAd && $fromAd <= $toAd) {
                    $matrixDays = $this->buildCustomMatrixDays($fromAd->toDateString(), $toAd->toDateString());
                    $customMatrix = $this->buildCustomMatrixData($matrixDays, $fromAd, $toAd);
                    $customRangeLabel = $customMatrix['period'];
                }
            }
        }
        $matrixDays = $mode === 'monthly' ? $this->buildMonthlyMatrixDays($range) : ($mode === 'custom' && $customMatrix !== null ? $customMatrix['matrixDays'] : []);
        $monthHolidays = $mode === 'monthly' ? $this->buildMonthHolidaysSummary($matrixDays, $range['start'], $range['end']) : ($mode === 'custom' && $customMatrix !== null ? $customMatrix['monthHolidays'] : []);
        $dailyData = $mode === 'daily' ? $this->buildDailyReportRecords($range['start'], $departmentId, $search, $statusFilter) : [];
        $selectedEmployeeId = null;
        $yearlyMatrix = [];

        if ($mode === 'yearly') {
            $yearlyEmployees = Employee::query()->active()->with(['department', 'designation'])->orderBy('emp_pin')->get();
            $selectedEmployeeId = $this->resolveYearlyEmployeeId($request, $yearlyEmployees, $departmentId, $search);
            $selectedEmployee = $selectedEmployeeId !== null
                ? $yearlyEmployees->firstWhere('id', $selectedEmployeeId)
                : null;
            $yearlyMatrix = $selectedEmployee !== null
                ? $this->buildYearlyMatrixData((int) $range['bs_year'], $selectedEmployee)
                : [];
        }

        $rows = $mode === 'yearly'
            ? []
            : $this->buildRows(
                $range['start'],
                $range['end'],
                $departmentId,
                $search,
                $this->monthlySummaryPeriod($range),
                $mode === 'monthly' ? $matrixDays : null,
            );

        $preparedBy = $preparedById ? Employee::query()->find($preparedById) : null;
        $approvedBy = $approvedById ? Employee::query()->find($approvedById) : null;
        $office = OfficeSetting::current();
        $selectedDepartmentName = $departmentId !== null
            ? Department::query()->find($departmentId)?->name
            : null;

        $fontDir = storage_path('fonts');
        if (! is_dir($fontDir)) {
            mkdir($fontDir, 0o755, true);
        }

        $pdf = Pdf::loadView('reports.pdf', array_merge([
            'mode' => $mode,
            'label' => $range['label'],
            'start' => $range['start'],
            'end' => $range['end'],
            'selectedDepartmentId' => $departmentId,
            'selectedDepartmentName' => $selectedDepartmentName,
            'search' => $search,
            'preparedBy' => $preparedBy,
            'approvedBy' => $approvedBy,
            'office' => $office,
            'rows' => $rows,
            'matrixDays' => $matrixDays,
            'monthHolidays' => $monthHolidays,
            'yearlyMatrix' => $yearlyMatrix,
        ], $dailyData))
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
        $customMatrix = null;
        $customRangeLabel = null;

        if ($mode === 'custom') {
            $fromBs = $request->query('from_bs') ?? $request->query('start_bs') ?? $request->query('bs_start');
            $toBs = $request->query('to_bs') ?? $request->query('end_bs') ?? $request->query('bs_end');

            if ($fromBs && $toBs) {
                $fromAd = BikramSambat::fromAd(trim($fromBs));
                $toAd = BikramSambat::fromAd(trim($toBs));

                if ($fromAd && $toAd && $fromAd <= $toAd) {
                    $matrixDays = $this->buildCustomMatrixDays($fromAd->toDateString(), $toAd->toDateString());
                    $customMatrix = $this->buildCustomMatrixData($matrixDays, $fromAd, $toAd);
                    $customRangeLabel = $customMatrix['period'];
                }
            }
        }

        if ($mode === 'daily') {
            $this->attendanceCalculator->recalculateForDate($range['start']);
        }

        if ($mode === 'yearly') {
            $employees = Employee::query()->active()->with(['department', 'designation'])->orderBy('emp_pin')->get();
            $selectedEmployeeId = $this->resolveYearlyEmployeeId($request, $employees, $departmentId, $search);
            $selectedEmployee = $selectedEmployeeId !== null
                ? $employees->firstWhere('id', $selectedEmployeeId)
                : null;
            $yearlyMatrix = $this->buildYearlyMatrixData((int) $range['bs_year'], $selectedEmployee);

            $pinSlug = $selectedEmployee !== null ? '-'.$selectedEmployee->emp_pin : '';
            $filename = 'yearly-attendance-report-'.($range['bs_year'] ?? BikramSambat::today()['year']).$pinSlug.'.csv';

            return response()->streamDownload(function () use ($yearlyMatrix, $range): void {
                $handle = fopen('php://output', 'w');
                if ($handle === false) {
                    return;
                }

                fwrite($handle, "\xEF\xBB\xBF");
                fputcsv($handle, [$this->utf8($yearlyMatrix['heading'] ?? ('Period: '.$range['label']))]);

                if (($yearlyMatrix['employee'] ?? null) instanceof Employee) {
                    $emp = $yearlyMatrix['employee'];
                    fputcsv($handle, [
                        'Employee',
                        $this->utf8($emp->full_name_en ?? $emp->full_name),
                        $this->utf8($emp->full_name_ne ?? ''),
                        'PIN: '.$this->utf8($emp->emp_pin),
                        'Sanket No.: '.$this->utf8($emp->sanket_number ?? '—'),
                        'Designation: '.$this->utf8($emp->designation?->title ?? '—'),
                        'Department: '.$this->utf8($emp->department?->name ?? '—'),
                    ]);
                }

                fputcsv($handle, []);

                $headers = ['महिना'];
                for ($d = 1; $d <= 32; $d++) {
                    $headers[] = BikramSambat::toNepaliDigits($d);
                }
                $headers[] = 'हा';
                $headers[] = 'अनु';
                $headers[] = 'सा.बि.';
                $headers[] = 'बिदा';
                fputcsv($handle, $headers);

                foreach ($yearlyMatrix['months'] ?? [] as $monthRow) {
                    $csvRow = [$this->utf8($monthRow['month_name'])];
                    for ($d = 1; $d <= 32; $d++) {
                        $csvRow[] = $this->utf8($monthRow['days'][$d]['code'] ?? '—');
                    }
                    $csvRow[] = $monthRow['counts']['present'];
                    $csvRow[] = $monthRow['counts']['absent'];
                    $csvRow[] = $monthRow['counts']['weekly_off'];
                    $csvRow[] = $monthRow['counts']['holiday'];
                    fputcsv($handle, $csvRow);
                }

                $totals = $yearlyMatrix['totals'] ?? ['present' => 0, 'absent' => 0, 'weekly_off' => 0, 'holiday' => 0];
                $totalRow = ['जम्मा'];
                for ($d = 1; $d <= 32; $d++) {
                    $totalRow[] = '';
                }
                $totalRow[] = $totals['present'];
                $totalRow[] = $totals['absent'];
                $totalRow[] = $totals['weekly_off'];
                $totalRow[] = $totals['holiday'];
                fputcsv($handle, $totalRow);

                fclose($handle);
            }, $filename, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]);
        }

        $matrixDays = $mode === 'monthly' ? $this->buildMonthlyMatrixDays($range) : ($mode === 'custom' && $customMatrix !== null ? $customMatrix['matrixDays'] : []);
        $rows = $this->buildRows(
            $range['start'],
            $range['end'],
            $departmentId,
            $search,
            $this->monthlySummaryPeriod($range),
            $mode === 'monthly' ? $matrixDays : null,
        );

        $filename = 'attendance-report-'.(BikramSambat::toBsString($range['start']) ?? $range['start'])
            .'-to-'.(BikramSambat::toBsString($range['end']) ?? $range['end']).'.csv';

        return response()->streamDownload(function () use ($rows, $range, $matrixDays): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // Write UTF-8 BOM so Excel/LibreOffice recognize Nepali Unicode
            fwrite($handle, "\xEF\xBB\xBF");

            // Period header (Bikram Sambat only).
            fputcsv($handle, ['Period', $range['label']]);
            fputcsv($handle, []);

            $headers = [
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
            ];

            foreach ($matrixDays as $day) {
                $headers[] = $day['header_label'];
            }

            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                $employee = $row['employee'];

                $csvRow = [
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
                ];

                if ($matrixDays !== []) {
                    $dailyCells = $row['daily_cells'] ?? [];
                    foreach ($matrixDays as $day) {
                        $csvRow[] = $this->utf8($dailyCells[$day['ad_date']]['code'] ?? '');
                    }
                }

                fputcsv($handle, $csvRow);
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
     * @param  array{year: int|null, month: int|null, day: int|null}  $startBs
     * @param  array{year: int|null, month: int|null, day: int|null}  $endBs
     * @return array<string, mixed>
     */
    private function buildBsParams(array $startBs, array $endBs): array
    {
        // BS date parts share the same param names used by the filters and export/print links,
        // so every mode can be reproduced from a single set of query parameters.
        return array_filter([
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
    }

    /**
     * Build ordered BS day descriptors for a monthly attendance matrix.
     *
     * @param  array{start: string, end: string, label: string, bs_year?: int, bs_month?: int}  $range
     * @return list<array{bs_day: int, nepali_day: string, weekday_ne: string, header_label: string, ad_date: string, is_saturday: bool, is_sunday: bool, is_weekly_off: bool}>
     */
    private function buildMonthlyMatrixDays(array $range): array
    {
        $days = [];
        $office = OfficeSetting::current();
        $saturdayOff = (bool) ($office->saturday_off ?? true);
        $sundayOff = (bool) ($office->sunday_off ?? false);

        if (isset($range['bs_year'], $range['bs_month'])) {
            $bsYear = (int) $range['bs_year'];
            $bsMonth = (int) $range['bs_month'];
            $daysInMonth = BikramSambat::daysInMonth($bsYear, $bsMonth);

            for ($day = 1; $day <= $daysInMonth; $day++) {
                $adDate = BikramSambat::toAd($bsYear, $bsMonth, $day);
                if ($adDate === null) {
                    continue;
                }

                $nepaliDay = BikramSambat::toNepaliDigits($day);
                $weekdayNe = BikramSambat::nepaliWeekdayShort($adDate->dayOfWeek);

                $days[] = [
                    'bs_day' => $day,
                    'nepali_day' => $nepaliDay,
                    'weekday_ne' => $weekdayNe,
                    'header_label' => $nepaliDay.' '.$weekdayNe,
                    'ad_date' => $adDate->toDateString(),
                    'is_saturday' => $adDate->isSaturday(),
                    'is_sunday' => $adDate->isSunday(),
                    'is_weekly_off' => ($saturdayOff && $adDate->isSaturday()) || ($sundayOff && $adDate->isSunday()),
                ];
            }

            return $days;
        }

        $cursor = CarbonImmutable::parse($range['start'])->startOfDay();
        $lastDate = CarbonImmutable::parse($range['end'])->startOfDay();

        while ($cursor->lessThanOrEqualTo($lastDate)) {
            $bs = BikramSambat::fromAd($cursor);
            $dayNumber = $bs['day'] ?? (int) $cursor->format('j');
            $nepaliDay = BikramSambat::toNepaliDigits($dayNumber);
            $weekdayNe = BikramSambat::nepaliWeekdayShort($cursor->dayOfWeek);

            $days[] = [
                'bs_day' => $dayNumber,
                'nepali_day' => $nepaliDay,
                'weekday_ne' => $weekdayNe,
                'header_label' => $nepaliDay.' '.$weekdayNe,
                'ad_date' => $cursor->toDateString(),
                'is_saturday' => $cursor->isSaturday(),
                'is_sunday' => $cursor->isSunday(),
                'is_weekly_off' => ($saturdayOff && $cursor->isSaturday()) || ($sundayOff && $cursor->isSunday()),
            ];

            $cursor = $cursor->addDay();
        }

        return $days;
    }

    /**
     * Build ordered BS day descriptors for a custom date range matrix.
     *
     * @param  string $startAd ISO AD date string (start of range)
     * @param  string $endAd ISO AD date string (end of range)
     * @return list<array{bs_day: int, nepali_day: string, weekday_ne: string, header_label: string, ad_date: string, is_saturday: bool, is_sunday: bool, is_weekly_off: bool}>
     */
    private function buildCustomMatrixDays(string $startAd, string $endAd): array
    {
        $days = [];
        $office = OfficeSetting::current();
        $saturdayOff = (bool) ($office->saturday_off ?? true);
        $sundayOff = (bool) ($office->sunday_off ?? false);

        $cursor = CarbonImmutable::parse($startAd)->startOfDay();
        $lastDate = CarbonImmutable::parse($endAd)->startOfDay();

        while ($cursor->lessThanOrEqualTo($lastDate)) {
            $bs = BikramSambat::fromAd($cursor);
            $dayNumber = $bs['day'] ?? (int) $cursor->format('j');
            $nepaliDay = BikramSambat::toNepaliDigits($dayNumber);
            $weekdayNe = BikramSambat::nepaliWeekdayShort($cursor->dayOfWeek);

            $days[] = [
                'bs_day' => $dayNumber,
                'nepali_day' => $nepaliDay,
                'weekday_ne' => $weekdayNe,
                'header_label' => $nepaliDay.' '.$weekdayNe,
                'ad_date' => $cursor->toDateString(),
                'is_saturday' => $cursor->isSaturday(),
                'is_sunday' => $cursor->isSunday(),
                'is_weekly_off' => ($saturdayOff && $cursor->isSaturday()) || ($sundayOff && $cursor->isSunday()),
            ];

            $cursor = $cursor->addDay();
        }

        return $days;
    }

    /**
     * Build custom matrix data (days + rows + period label) for the custom range mode.
     *
     * @param  list<array{bs_day: int, nepali_day: string, weekday_ne: string, header_label: string, ad_date: string, is_saturday: bool, is_sunday: bool, is_weekly_off: bool}>  $matrixDays
     * @param  CarbonImmutable $fromAd
     * @param  CarbonImmutable $toAd
     * @return array{'matrixDays': list<array>, 'rows': array, 'period': string}
     */
    private function buildCustomMatrixData(array $matrixDays, CarbonImmutable $fromAd, CarbonImmutable $toAd): array
    {
        $range = [
            'start' => $fromAd->toDateString(),
            'end' => $toAd->toDateString(),
            'label' => BikramSambat::toBsString($fromAd).' - '.BikramSambat::toBsString($toAd),
        ];

        $rows = $this->buildRows(
            $fromAd->toDateString(),
            $toAd->toDateString(),
            null,
            '',
            null,
            $matrixDays,
        );

        return [
            'matrixDays' => $matrixDays,
            'rows' => $rows,
            'period' => $range['label'],
        ];
    }

    /**
     * Collect active public holidays occurring within the custom matrix for display in the legend area.
     *
     * @param  list<array{bs_day: int, nepali_day: string, weekday_ne: string, header_label: string, ad_date: string, is_saturday: bool, is_sunday: bool}>  $matrixDays
     * @return list<array{date_label: string, title: string, type_label: string}>
     */
    private function buildCustomMonthHolidaysSummary(array $matrixDays, string $start, string $end): array
    {
        if ($matrixDays === []) {
            return [];
        }

        $daysByAdDate = [];
        foreach ($matrixDays as $day) {
            $daysByAdDate[$day['ad_date']] = $day;
        }

        $holidaysByDate = $this->attendanceCalendar->activeHolidaysByDate($start, $end);
        $summary = [];

        foreach ($holidaysByDate as $adDate => $holidays) {
            $day = $daysByAdDate[$adDate] ?? null;
            if ($day === null) {
                continue;
            }

            foreach ($holidays as $holiday) {
                $summary[] = [
                    'date_label' => $day['header_label'],
                    'title' => $holiday->title,
                    'type_label' => $holiday->getHolidayTypeDisplay(),
                ];
            }
        }

        return $summary;
    }

    /**
     * Collect active public holidays occurring within the monthly matrix for display in the legend area.
     *
     * @param  list<array{bs_day: int, nepali_day: string, weekday_ne: string, header_label: string, ad_date: string, is_saturday: bool, is_sunday: bool}>  $matrixDays
     * @return list<array{date_label: string, title: string, type_label: string}>
     */
    private function buildMonthHolidaysSummary(array $matrixDays, string $start, string $end): array
    {
        if ($matrixDays === []) {
            return [];
        }

        $daysByAdDate = [];
        foreach ($matrixDays as $day) {
            $daysByAdDate[$day['ad_date']] = $day;
        }

        $holidaysByDate = $this->attendanceCalendar->activeHolidaysByDate($start, $end);
        $summary = [];

        foreach ($holidaysByDate as $adDate => $holidays) {
            $day = $daysByAdDate[$adDate] ?? null;
            if ($day === null) {
                continue;
            }

            foreach ($holidays as $holiday) {
                $summary[] = [
                    'date_label' => $day['header_label'],
                    'title' => $holiday->title,
                    'type_label' => $holiday->getHolidayTypeDisplay(),
                ];
            }
        }

        return $summary;
    }

    /**
     * Build daily attendance rows and holiday titles when viewing a single-day report.
     *
     * @return array{dailyAttendances: \Illuminate\Support\Collection<int, DailyAttendance>, holidayTitles: array<int, string>, bsDate: string, selectedDate: string, selectedDateLabel: string, selectedStatus: string}
     */
    private function buildDailyReportRecords(string $date, ?int $departmentId, string $search, string $statusFilter = ''): array
    {
        // Recalculate daily attendance so the same records exist as the Daily
        // Attendance menu (weekend/holiday/leave/absent rows are materialized
        // here instead of only rows that already happened to be persisted).
        $this->attendanceCalculator->recalculateForDate($date);

        $query = DailyAttendance::query()
            ->with(['employee.department', 'employee.designation', 'employee.shift'])
            ->whereDate('attendance_date', $date)
            ->orderBy('first_in')
            ->orderBy('employee_id');

        if ($departmentId !== null) {
            $query->whereHas('employee', static function ($employeeQuery) use ($departmentId): void {
                $employeeQuery->where('department_id', $departmentId);
            });
        }

        if ($search !== '') {
            $query->whereHas('employee', static function ($employeeQuery) use ($search): void {
                $employeeQuery->where('full_name', 'like', "%{$search}%")
                    ->orWhere('full_name_en', 'like', "%{$search}%")
                    ->orWhere('full_name_ne', 'like', "%{$search}%")
                    ->orWhere('emp_pin', 'like', "%{$search}%")
                    ->orWhere('sanket_number', 'like', "%{$search}%");
            });
        }

        if ($statusFilter !== '' && AttendanceStatus::tryFrom($statusFilter) !== null) {
            $query->where('status', $statusFilter);
        }

        $dailyAttendances = $query->get();
        $holidaysByDate = $this->attendanceCalendar->activeHolidaysByDate($date, $date);
        $holidayTitles = [];

        foreach ($dailyAttendances as $record) {
            if ($record->employee !== null) {
                $title = $this->attendanceCalendar->holidayTitleFor($record->employee, $date, $holidaysByDate);
                if ($title !== null) {
                    $holidayTitles[$record->employee_id] = $title;
                }
            }
        }

        return [
            'dailyAttendances' => $dailyAttendances,
            'holidayTitles' => $holidayTitles,
            'bsDate' => BikramSambat::toBsString($date) ?? $date,
            'selectedDate' => $date,
            'selectedDateLabel' => BikramSambat::formatAdToBs($date, true) ?? $date,
            'selectedStatus' => $statusFilter,
        ];
    }

    private function resolveYearlyEmployeeId(
        Request $request,
        Collection $employees,
        ?int $departmentId,
        string $search,
    ): ?int {
        $requestedId = $request->query('employee_id');

        if (is_numeric($requestedId)) {
            $employee = $employees->firstWhere('id', (int) $requestedId);

            if ($employee === null
                || ($departmentId !== null && (int) $employee->department_id !== $departmentId)) {
                return null;
            }

            return (int) $employee->id;
        }

        if ($search === '') {
            return null;
        }

        $matches = $employees->filter(
            fn (Employee $employee): bool => ($departmentId === null || (int) $employee->department_id === $departmentId)
                && $this->employeeMatchesSearch($employee, $search),
        );

        return $matches->count() === 1 ? (int) $matches->first()->id : null;
    }

    private function employeeMatchesSearch(Employee $employee, string $search): bool
    {
        if ($search === '') {
            return true;
        }

        foreach ([
            $employee->full_name,
            $employee->full_name_en,
            $employee->full_name_ne,
            $employee->emp_pin,
            $employee->sanket_number,
        ] as $value) {
            if ($value !== null && mb_stripos((string) $value, $search) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{heading: string, bs_year: int, employee: Employee, months: list<array{month: int, month_name: string, days: array<int, array{code: string, type: string, title: string}|null>, counts: array{present: int, absent: int, weekly_off: int, holiday: int}}>, totals: array{present: int, absent: int, weekly_off: int, holiday: int}}
     */
    private function buildYearlyMatrixData(int $bsYear, ?Employee $employee): array
    {
        if ($employee === null) {
            return [];
        }

        $start = BikramSambat::toAd($bsYear, 1, 1);
        $end = BikramSambat::toAd($bsYear, 12, BikramSambat::daysInMonth($bsYear, 12));

        if ($start === null || $end === null) {
            return [];
        }

        $matrixDays = [];
        for ($month = 1; $month <= 12; $month++) {
            for ($day = 1; $day <= BikramSambat::daysInMonth($bsYear, $month); $day++) {
                $adDate = BikramSambat::toAd($bsYear, $month, $day);

                if ($adDate === null) {
                    continue;
                }

                $matrixDays[] = [
                    'bs_day' => $day,
                    'nepali_day' => BikramSambat::toNepaliDigits($day),
                    'weekday_ne' => BikramSambat::nepaliWeekdayShort($adDate->dayOfWeek),
                    'header_label' => BikramSambat::toNepaliDigits($day).' '.BikramSambat::nepaliWeekdayShort($adDate->dayOfWeek),
                    'ad_date' => $adDate->toDateString(),
                    'is_saturday' => $adDate->isSaturday(),
                    'is_sunday' => $adDate->isSunday(),
                ];
            }
        }

        $rows = $this->buildRows(
            $start->toDateString(),
            $end->toDateString(),
            null,
            '',
            null,
            $matrixDays,
            (int) $employee->id,
        );
        $yearlyRow = $rows[0] ?? null;

        if ($yearlyRow === null) {
            return [];
        }

        $approvedLeaveDates = [];
        $approvedLeaves = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->where('status', LeaveRequestStatus::Approved)
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->get(['start_date', 'end_date']);

        foreach ($approvedLeaves as $leave) {
            $leaveStart = CarbonImmutable::parse($leave->start_date)->startOfDay();
            $leaveEnd = CarbonImmutable::parse($leave->end_date)->startOfDay();
            $cursor = $leaveStart->lessThan($start) ? $start : $leaveStart;
            $lastDate = $leaveEnd->greaterThan($end) ? $end : $leaveEnd;

            while ($cursor->lessThanOrEqualTo($lastDate)) {
                $adDate = $cursor->toDateString();
                $currentCell = $yearlyRow['daily_cells'][$adDate] ?? null;

                if ($currentCell !== null && ! in_array($currentCell['type'], ['holiday', 'weekly_off'], true)) {
                    $yearlyRow['daily_cells'][$adDate] = [
                        'code' => 'बिदा',
                        'type' => 'holiday',
                        'title' => 'Approved Leave (स्वीकृत बिदा)',
                    ];
                }

                $cursor = $cursor->addDay();
            }
        }

        $totals = [
            'present' => 0,
            'absent' => 0,
            'weekly_off' => 0,
            'holiday' => 0,
        ];
        $months = [];
        $monthNames = [
            'बैशाख', 'जेठ', 'असार', 'श्रावण', 'भाद्र', 'आश्विन',
            'कार्तिक', 'मंसिर', 'पुष', 'माघ', 'फाल्गुन', 'चैत्र',
        ];

        for ($month = 1; $month <= 12; $month++) {
            $days = [];
            $counts = [
                'present' => 0,
                'absent' => 0,
                'weekly_off' => 0,
                'holiday' => 0,
            ];

            $daysInMonth = BikramSambat::daysInMonth($bsYear, $month);

            for ($day = 1; $day <= 32; $day++) {
                if ($day > $daysInMonth) {
                    $days[$day] = null;

                    continue;
                }

                $adDate = BikramSambat::toAd($bsYear, $month, $day);
                if ($adDate === null) {
                    continue;
                }

                $cell = $yearlyRow['daily_cells'][$adDate->toDateString()]
                    ?? ['code' => 'अनु', 'type' => 'absent', 'title' => 'Absent (अनुपस्थित)'];
                $days[$day] = $cell;
                $counts[$cell['type']]++;
            }

            foreach ($totals as $type => $count) {
                $totals[$type] += $counts[$type];
            }

            $months[] = [
                'month' => $month,
                'month_name' => $monthNames[$month - 1],
                'days' => $days,
                'counts' => $counts,
            ];
        }

        $employeeName = $employee->full_name_ne ?? $employee->full_name_en ?? $employee->full_name;
        $employeeCode = $employee->sanket_number
            ? $employee->sanket_number.' / '.$employee->emp_pin
            : $employee->emp_pin;

        return [
            'heading' => BikramSambat::toNepaliDigits($bsYear).' सालको '.$employeeName.' ('.$employeeCode.') को वार्षिक हाजिरी विवरण',
            'bs_year' => $bsYear,
            'employee' => $employee,
            'months' => $months,
            'totals' => $totals,
        ];
    }

    /**
     * @param  array{year: int, month: int}|null  $bsPeriod
     * @param  list<array{bs_day: int, nepali_day: string, weekday_ne: string, header_label: string, ad_date: string, is_saturday: bool, is_sunday: bool}>|null  $matrixDays
     * @return list<array<string, mixed>>
     */
    private function buildRows(
        string $start,
        string $end,
        ?int $departmentId,
        string $search,
        ?array $bsPeriod = null,
        ?array $matrixDays = null,
        ?int $employeeId = null,
    ): array {
        $employeesQuery = Employee::query()
            ->active()
            ->with(['department', 'designation'])
            ->orderBy('emp_pin');

        if ($employeeId !== null) {
            $employeesQuery->whereKey($employeeId);
        }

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
        $office = OfficeSetting::current();
        $saturdayOff = (bool) ($office->saturday_off ?? true);
        $sundayOff = (bool) ($office->sunday_off ?? false);

        $punchedDatesByPin = [];
        if ($matrixDays !== null && $employees->isNotEmpty()) {
            $logs = AttendanceLog::query()
                ->whereIn('emp_pin', $employees->pluck('emp_pin')->all())
                ->whereDate('punch_time', '>=', $start)
                ->whereDate('punch_time', '<=', $end)
                ->selectRaw('emp_pin, DATE(punch_time) as punch_date')
                ->distinct()
                ->get();

            foreach ($logs as $log) {
                if ($log->punch_date !== null && $log->punch_date !== '') {
                    $punchedDatesByPin[$log->emp_pin][(string) $log->punch_date] = true;
                }
            }
        }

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
            $sundayOff,
            $punchedDatesByPin,
            $matrixDays,
            $start,
            $end,
        ): array {
            $records = $attendancesByEmployee->get($employee->id, collect());
            $recordsByDate = $records->keyBy(
                static fn (DailyAttendance $record): string => $record->attendance_date->toDateString(),
            );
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

            $dailyCells = [];
            $matrixCounts = [
                'present' => 0,
                'absent' => 0,
                'weekly_off' => 0,
                'holiday' => 0,
            ];

            if ($matrixDays !== null) {
                foreach ($matrixDays as $day) {
                    $adDate = $day['ad_date'];
                    $holidayTitle = $this->attendanceCalendar->holidayTitleFor($employee, $adDate, $holidaysByDate);

                    if ($holidayTitle !== null) {
                        $dailyCells[$adDate] = [
                            'code' => 'बिदा',
                            'type' => 'holiday',
                            'title' => $holidayTitle,
                        ];
                        $matrixCounts['holiday']++;

                        continue;
                    }

                    $isWeeklyOff = ($saturdayOff && $day['is_saturday']) || ($sundayOff && $day['is_sunday']);

                    if ($isWeeklyOff) {
                        $dailyCells[$adDate] = [
                            'code' => 'सा.बि.',
                            'type' => 'weekly_off',
                            'title' => 'Weekly Off (साप्ताहिक बिदा)',
                        ];
                        $matrixCounts['weekly_off']++;

                        continue;
                    }

                    $dailyRecord = $recordsByDate->get($adDate);
                    $hasAttendanceOrPunch = isset($punchedDatesByPin[$employee->emp_pin][$adDate])
                        || ($dailyRecord !== null && (
                            $dailyRecord->first_in !== null
                            || $dailyRecord->last_out !== null
                            || in_array($dailyRecord->status, [
                                AttendanceStatus::Present,
                                AttendanceStatus::Late,
                                AttendanceStatus::HolidayPresent,
                                AttendanceStatus::HolidayPresentIncomplete,
                            ], true)
                        ));

                    if ($hasAttendanceOrPunch) {
                        $dailyCells[$adDate] = [
                            'code' => 'हा',
                            'type' => 'present',
                            'title' => 'Present (हाजिर)',
                        ];
                        $matrixCounts['present']++;
                    } else {
                        $dailyCells[$adDate] = [
                            'code' => 'अनु',
                            'type' => 'absent',
                            'title' => 'Absent (अनुपस्थित)',
                        ];
                        $matrixCounts['absent']++;
                    }
                }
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
                'daily_cells' => $dailyCells,
                'matrix_counts' => $matrixCounts,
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
     * @return array{start: string, end: string, label: string, bs_year: int}
     */
    private function yearlyRange(Request $request): array
    {
        $bsYear = null;

        foreach (['year', 'bs_year'] as $yearParameter) {
            if ($request->filled($yearParameter)) {
                $bsYear = BikramSambat::parseYear($request->query($yearParameter));

                if ($bsYear !== null) {
                    break;
                }
            }
        }

        if ($bsYear === null && $request->filled('bs')) {
            $rawBsYear = trim((string) $request->query('bs'));
            $bsYear = BikramSambat::parseYear($rawBsYear);

            if ($bsYear === null) {
                $selectedDate = BikramSambat::parseDate($rawBsYear);
                $selectedBs = $selectedDate !== null ? BikramSambat::fromAd($selectedDate) : null;
                $bsYear = $selectedBs['year'] ?? null;
            }
        }

        if ($bsYear === null) {
            $bsYear = BikramSambat::today()['year'];
        }

        $start = BikramSambat::toAd($bsYear, 1, 1);
        $end = BikramSambat::toAd($bsYear, 12, BikramSambat::daysInMonth($bsYear, 12));

        return [
            'start' => $start?->toDateString() ?? '',
            'end' => $end?->toDateString() ?? '',
            'label' => $this->bsYearLabel($bsYear),
            'bs_year' => $bsYear,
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
