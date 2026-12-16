<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Models\DailyAttendance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\MonthlyAttendanceSummary;
use App\Models\OfficeSetting;
use App\Models\Shift;
use App\Services\AttendanceCalculatorService;
use App\Support\BikramSambat;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceCalculatorService $attendanceCalculator,
    ) {}

    /**
     * Display the daily attendance report with date, department, status, and search filters.
     */
    public function daily(Request $request): View
    {
        return view('attendance.daily', $this->buildDailyReportData($request));
    }

    /**
     * Display the official printable daily attendance report view.
     */
    public function dailyPrint(Request $request): View
    {
        return view('attendance.daily-print', $this->buildDailyReportData($request));
    }

    /**
     * Build shared view data for the daily attendance report and print views.
     *
     * @return array<string, mixed>
     */
    private function buildDailyReportData(Request $request): array
    {
        $selectedDate = $this->resolveSelectedDate($request);
        $this->attendanceCalculator->recalculateForDate($selectedDate);
        $search = trim((string) $request->query('search', ''));
        $departmentId = $request->query('department_id');
        $statusFilter = trim((string) $request->query('status', ''));

        $dailyAttendances = $this->filteredDailyAttendances(
            $selectedDate,
            $search,
            is_numeric($departmentId) ? (int) $departmentId : null,
            $statusFilter,
            orderByFirstIn: true,
        );

        $departments = Department::query()->orderBy('name')->get();
        $selectedDepartmentId = is_numeric($departmentId) ? (int) $departmentId : null;
        $selectedDepartmentName = $selectedDepartmentId !== null
            ? $departments->firstWhere('id', $selectedDepartmentId)?->name
            : null;
        $selectedBs = BikramSambat::fromAd($selectedDate);
        $bsDate = BikramSambat::toBsString($selectedDate);

        return [
            'office' => OfficeSetting::current(),
            'dailyAttendances' => $dailyAttendances,
            'holidayTitles' => $this->attendanceCalculator->holidayTitlesForDate(
                $selectedDate,
                $dailyAttendances->pluck('employee')->filter()->values(),
            ),
            'departments' => $departments,
            'statuses' => AttendanceStatus::cases(),
            'selectedDate' => $selectedDate,
            'selectedDateLabel' => BikramSambat::formatAdToBs($selectedDate, true) ?? $selectedDate,
            'bsDate' => $bsDate,
            'bsDateNepali' => BikramSambat::toNepaliDigits($bsDate ?? $selectedDate),
            'bsYear' => $selectedBs['year'] ?? null,
            'bsMonth' => $selectedBs['month'] ?? null,
            'bsDay' => $selectedBs['day'] ?? null,
            'search' => $search,
            'selectedDepartmentId' => $selectedDepartmentId,
            'selectedDepartmentName' => $selectedDepartmentName,
            'selectedStatus' => $statusFilter,
        ];
    }

    /**
     * Query daily attendance records for a date with optional search, department, and status filters.
     *
     * @return Collection<int, DailyAttendance>
     */
    private function filteredDailyAttendances(
        string $selectedDate,
        string $search,
        ?int $departmentId,
        string $statusFilter,
        bool $orderByFirstIn = false,
    ): Collection {
        $query = DailyAttendance::query()
            ->with(['employee.department', 'employee.designation', 'employee.shift'])
            ->whereDate('attendance_date', $selectedDate);

        if ($orderByFirstIn) {
            $query->orderBy('first_in');
        }

        $query->orderBy('employee_id');

        if ($search !== '') {
            $query->whereHas('employee', static function ($employeeQuery) use ($search): void {
                $employeeQuery->where('full_name', 'like', "%{$search}%")
                    ->orWhere('full_name_en', 'like', "%{$search}%")
                    ->orWhere('full_name_ne', 'like', "%{$search}%")
                    ->orWhere('emp_pin', 'like', "%{$search}%")
                    ->orWhere('sanket_number', 'like', "%{$search}%");
            });
        }

        if ($departmentId !== null) {
            $query->whereHas('employee', static function ($employeeQuery) use ($departmentId): void {
                $employeeQuery->where('department_id', $departmentId);
            });
        }

        if ($statusFilter !== '' && AttendanceStatus::tryFrom($statusFilter) !== null) {
            $query->where('status', $statusFilter);
        }

        return $query->get();
    }

    /**
     * Stream the daily attendance report for the selected date as a downloadable CSV.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        if (ob_get_level()) {
            ob_end_clean();
        }

        $selectedDate = $this->resolveSelectedDate($request);
        $this->attendanceCalculator->recalculateForDate($selectedDate);

        $search = trim((string) $request->query('search', ''));
        $departmentId = $request->query('department_id');
        $statusFilter = trim((string) $request->query('status', ''));

        $records = $this->filteredDailyAttendances(
            $selectedDate,
            $search,
            is_numeric($departmentId) ? (int) $departmentId : null,
            $statusFilter,
            orderByFirstIn: false,
        );

        $bsDate = BikramSambat::toBsString($selectedDate) ?? $selectedDate;
        $periodLabel = BikramSambat::formatAdToBs($selectedDate) ?? $selectedDate;

        $filename = "daily-attendance-{$bsDate}.csv";

        return response()->streamDownload(function () use ($records, $selectedDate, $periodLabel): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // Write UTF-8 BOM so Excel/LibreOffice recognize Nepali Unicode
            fwrite($handle, "\xEF\xBB\xBF");

            // Period header (Bikram Sambat only).
            fputcsv($handle, ['Period', $periodLabel]);
            fputcsv($handle, []);

            fputcsv($handle, [
                'Date (BS)',
                'Sanket No.',
                'EMP PIN',
                'Full Name (EN)',
                'Full Name (नेपाली)',
                'Designation',
                'Department',
                'Shift',
                'First In',
                'Last Out',
                'Late (min)',
                'Early Leave (min)',
                'Overtime (min)',
                'Worked (min)',
                'Status',
            ]);

            foreach ($records as $record) {
                $adDate = $record->attendance_date?->toDateString() ?? $selectedDate;

                fputcsv($handle, [
                    $this->utf8(BikramSambat::toBsString($adDate) ?? $adDate),
                    $this->utf8($record->employee?->sanket_number ?? ''),
                    $this->utf8($record->employee?->emp_pin ?? ''),
                    $this->utf8($record->employee?->full_name_en ?? $record->employee?->full_name ?? ''),
                    $this->utf8($record->employee?->full_name_ne ?? ''),
                    $this->utf8($record->employee?->designation?->title ?? ''),
                    $this->utf8($record->employee?->department?->name ?? ''),
                    $this->utf8($record->employee?->shift?->name ?? ''),
                    $record->first_in?->format('H:i:s') ?? '',
                    $record->last_out?->format('H:i:s') ?? '',
                    $record->late_minutes,
                    $record->early_leave_minutes,
                    $record->overtime_minutes,
                    $record->worked_minutes,
                    $record->status->value,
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

    private function resolveAttendanceStatus(
        string $requestedStatus,
        ?CarbonImmutable $firstIn,
        AttendanceStatus $calculatedStatus,
    ): string {
        if (in_array($calculatedStatus, [
            AttendanceStatus::Holiday,
            AttendanceStatus::HolidayPresent,
            AttendanceStatus::HolidayPresentIncomplete,
            AttendanceStatus::Weekend,
        ], true)) {
            return $calculatedStatus->value;
        }

        if ($requestedStatus === AttendanceStatus::Leave->value) {
            return AttendanceStatus::Leave->value;
        }

        if (in_array($requestedStatus, [AttendanceStatus::Absent->value, AttendanceStatus::Holiday->value], true)) {
            return $requestedStatus;
        }

        return $firstIn === null ? AttendanceStatus::Absent->value : $calculatedStatus->value;
    }

    /**
     * Resolve the selected day as a Gregorian (AD) Y-m-d string.
     *
     * The UI submits Bikram Sambat values (`bs_year`/`bs_month`/`bs_day` dropdowns or a
     * single `bs_date`), which are converted to AD here. A legacy AD `date` parameter is
     * still honoured so existing links/redirects keep working.
     */
    protected function resolveSelectedDate(Request $request): string
    {
        $bsDate = trim((string) $request->query('bs_date', ''));

        if ($bsDate === '') {
            $bsDate = trim((string) $request->query('bs', ''));
        }

        if ($bsDate !== '') {
            $ad = BikramSambat::parseDate($bsDate);

            if ($ad !== null) {
                return $ad->toDateString();
            }
        }

        if ($request->filled('bs_year')) {
            $ad = BikramSambat::fromParts(
                $request->query('bs_year'),
                $request->query('bs_month', 1),
                $request->query('bs_day', 1),
            );

            if ($ad !== null) {
                return $ad->toDateString();
            }
        }

        $trimmed = trim((string) $request->query('date', ''));

        if ($trimmed === '') {
            return $this->todayAdDate();
        }

        try {
            $parsed = CarbonImmutable::createFromFormat('Y-m-d', $trimmed);

            return $parsed !== false ? $parsed->toDateString() : $this->todayAdDate();
        } catch (Throwable) {
            return $this->todayAdDate();
        }
    }

    private function todayAdDate(): string
    {
        $today = BikramSambat::today();

        return BikramSambat::toAd($today['year'], $today['month'], $today['day'])?->toDateString()
            ?? CarbonImmutable::now('Asia/Kathmandu')->toDateString();
    }

    private function normalizeAttendanceDate(Request $request): void
    {
        $explicitBsDate = trim((string) $request->input('attendance_bs_date', ''));

        if ($explicitBsDate !== '') {
            $ad = BikramSambat::parseDate($explicitBsDate);
            $request->merge(['attendance_date' => $ad?->toDateString()]);

            return;
        }

        $pickerDate = trim((string) $request->input('attendance', ''));
        $hiddenAdDate = trim((string) $request->input('attendance_date', ''));

        if ($pickerDate !== '' && ($hiddenAdDate === '' || $pickerDate !== $hiddenAdDate)) {
            $ad = BikramSambat::parseDate($pickerDate);

            if ($ad !== null) {
                $request->merge(['attendance_date' => $ad->toDateString()]);

                return;
            }
        }

        if ($request->filled('attendance_year')) {
            $ad = BikramSambat::fromParts(
                $request->input('attendance_year'),
                $request->input('attendance_month', 1),
                $request->input('attendance_day', 1),
            );
            $request->merge(['attendance_date' => $ad?->toDateString()]);
        }
    }

    private function normalizeBsPunchDateTimes(Request $request): void
    {
        foreach (['first_in', 'last_out'] as $field) {
            $time = $this->normalizeDigits(trim((string) $request->input($field.'_time', '')));
            $bsDate = $this->normalizeDigits(trim((string) $request->input($field.'_bs_date', '')));

            if ($time === '') {
                $legacyValue = trim((string) $request->input($field, ''));

                if ($legacyValue === '') {
                    $request->merge([$field => null]);

                    continue;
                }

                $legacyValue = str_replace('T', ' ', $this->normalizeDigits($legacyValue));
                if (preg_match('/^(\d{4}-\d{2}-\d{2}) ([01]?\d|2[0-3]):([0-5]\d)$/', $legacyValue, $matches) === 1) {
                    $request->merge([$field => $matches[1].' '.sprintf('%02d:%s:00', (int) $matches[2], $matches[3])]);

                    continue;
                }

                $request->merge([$field => $legacyValue]);

                continue;
            }

            if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $time, $timeParts) !== 1) {
                $request->merge([$field => 'invalid']);

                continue;
            }

            $adDate = $bsDate !== ''
                ? $this->parsePunchBsDate($bsDate)?->toDateString()
                : trim((string) $request->input('attendance_date', ''));

            if ($adDate === null || $adDate === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $adDate) !== 1) {
                $request->merge([$field => 'invalid']);

                continue;
            }

            $seconds = $timeParts[3] ?? '00';
            $request->merge([
                $field => $adDate.' '.sprintf('%02d:%s:%s', (int) $timeParts[1], $timeParts[2], $seconds),
            ]);
        }
    }

    private function parsePunchBsDate(string $value): ?CarbonImmutable
    {
        $normalized = $this->normalizeDigits(trim($value));

        if (preg_match('/^(.+?)\s+(\d{1,2}),?\s+(\d{4})$/u', $normalized, $matches) === 1) {
            $month = $this->parseBsMonth($matches[1]);
            $year = $this->parseBsYear($matches[3]);

            if ($month === null || $year === null) {
                return null;
            }

            return BikramSambat::fromParts($year, $month, (int) $matches[2]);
        }

        return BikramSambat::parseDate(str_replace('/', '-', $normalized));
    }

    private function resolveBulkAttendanceDate(Request $request): ?CarbonImmutable
    {
        foreach (['bulk_bs_date', 'bulk_attendance_bs_date', 'bulk_attendance'] as $field) {
            $value = trim((string) $request->input($field, ''));

            if ($value !== '') {
                $date = $this->parsePunchBsDate($value);
                if ($date !== null) {
                    return $date;
                }
            }
        }

        $year = $this->parseBsYear((string) $request->input('bulk_attendance_year', ''));
        $month = $this->parseBsMonth((string) $request->input('bulk_attendance_month', ''));
        $day = $this->normalizeDigits(trim((string) $request->input('bulk_attendance_day', '')));

        if ($year !== null && $month !== null && preg_match('/^\d{1,2}$/', $day) === 1) {
            return BikramSambat::fromParts($year, $month, (int) $day);
        }

        $adDate = trim((string) $request->input('bulk_attendance_date', ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $adDate) !== 1) {
            return null;
        }

        try {
            $parsedDate = CarbonImmutable::createFromFormat('!Y-m-d', $adDate);

            return $parsedDate !== false && $parsedDate->format('Y-m-d') === $adDate
                ? $parsedDate
                : null;
        } catch (Throwable) {
            return null;
        }
    }

    /** Show the manual attendance edit form for a daily attendance record. */
    public function edit(DailyAttendance $dailyAttendance): View
    {
        $dailyAttendance->load(['employee.department', 'employee.designation', 'employee.shift']);
        $shifts = Shift::query()->orderBy('name')->get();

        return view('attendance.edit', [
            'record' => $dailyAttendance,
            'shifts' => $shifts,
            'departments' => Department::query()->orderBy('name')->get(),
            'statuses' => AttendanceStatus::cases(),
        ]);
    }

    /** Update a daily attendance record manually (Super Admin / authorized Admin). */
    public function update(Request $request, DailyAttendance $dailyAttendance): RedirectResponse
    {
        if (! $request->user()?->can('edit_attendance')) {
            abort(403, 'Unauthorized: Super Admin access required.');
        }

        $this->normalizeAttendanceDate($request);

        // Normalize time inputs: handle datetime-local (T separator), 12-hour AM/PM, slash-separated dates
        foreach (['first_in', 'last_out'] as $field) {
            $value = $request->input($field);
            if (is_string($value)) {
                $v = trim($value);
                // Replace T with space for datetime-local
                $v = str_replace('T', ' ', $v);
                // Convert 12-hour AM/PM to 24-hour: e.g., "09:05 AM" -> "09:05", "12:30 PM" -> "12:30", "12:30 AM" -> "00:30"
                if (preg_match('/^(\d{1,2}):(\d{2})\s*(AM|PM)$/i', $v, $m)) {
                    $hour = (int) $m[1];
                    $minute = $m[2];
                    $ampm = strtoupper($m[3]);
                    if ($ampm === 'AM' && $hour === 12) {
                        $hour = 0;
                    } elseif ($ampm === 'PM' && $hour !== 12) {
                        $hour += 12;
                    }
                    $v = sprintf('%02d:%02d', $hour, $minute);
                }
                // Replace slash-separated dates (e.g., 12/07/2026) with dashes
                $v = str_replace('/', '-', $v);
                // Collapse multiple spaces
                $v = preg_replace('/\s+/', ' ', $v);
                $request->merge([$field => ($v !== '') ? $v : null]);
            }
        }

        $validated = $request->validate([
            'attendance_date' => ['required', 'date_format:Y-m-d'],
            'shift_id' => ['nullable', 'integer', 'exists:shifts,id'],
            'first_in' => ['nullable', 'date_format:Y-m-d H:i'],
            'last_out' => ['nullable', 'date_format:Y-m-d H:i'],
            'late_minutes' => ['nullable', 'integer', 'min:0'],
            'early_leave_minutes' => ['nullable', 'integer', 'min:0'],
            'overtime_minutes' => ['nullable', 'integer', 'min:0'],
            'worked_minutes' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', 'string', 'in:Present,Late,Absent,Leave,Holiday,Holiday Present,Holiday Present (Incomplete),Weekend'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $dateString = $validated['attendance_date'];

        // Prevent clobbering another record when the attendance date is moved.
        $conflict = DailyAttendance::query()
            ->where('employee_id', $dailyAttendance->employee_id)
            ->whereDate('attendance_date', $dateString)
            ->whereKeyNot($dailyAttendance->getKey())
            ->exists();

        if ($conflict) {
            return back()
                ->withErrors(['attendance_date' => 'Another attendance record already exists for this employee on the selected date.'])
                ->withInput();
        }

        $firstIn = ($validated['first_in'] ?? null) ? CarbonImmutable::parse($validated['first_in']) : null;
        $lastOut = ($validated['last_out'] ?? null) ? CarbonImmutable::parse($validated['last_out']) : null;

        // Authoritatively derive worked/late/early/overtime minutes & status from the punches
        // against the selected shift (defaulting to the employee's assigned shift). Explicitly
        // supplied values act as overrides.
        $dailyAttendance->loadMissing('employee.shift');

        if (array_key_exists('shift_id', $validated)) {
            // The form was submitted with an explicit shift choice; an empty value means "no shift".
            $shift = $validated['shift_id'] !== null
                ? Shift::query()->find($validated['shift_id'])
                : null;
        } else {
            $shift = $dailyAttendance->employee?->shift;
        }

        $metrics = $this->attendanceCalculator->calculateMetrics(
            $shift,
            $dateString,
            $firstIn,
            $lastOut,
            $dailyAttendance->employee,
        );

        $resolveMinutes = static fn (int|string|null $submitted, int $computed): int => ($submitted === null || $submitted === '')
            ? $computed
            : (int) $submitted;

        $status = $this->resolveAttendanceStatus($validated['status'], $firstIn, $metrics['status']);
        $isCalendarDay = in_array($metrics['status'], [
            AttendanceStatus::Holiday,
            AttendanceStatus::HolidayPresent,
            AttendanceStatus::HolidayPresentIncomplete,
            AttendanceStatus::Weekend,
        ], true);

        $dailyAttendance->update([
            'attendance_date' => $dateString,
            'first_in' => $firstIn,
            'last_out' => $lastOut,
            'late_minutes' => $resolveMinutes($isCalendarDay ? null : ($validated['late_minutes'] ?? null), $metrics['late_minutes']),
            'early_leave_minutes' => $resolveMinutes($isCalendarDay ? null : ($validated['early_leave_minutes'] ?? null), $metrics['early_leave_minutes']),
            'overtime_minutes' => $resolveMinutes($isCalendarDay ? null : ($validated['overtime_minutes'] ?? null), $metrics['overtime_minutes']),
            'worked_minutes' => $resolveMinutes($isCalendarDay ? null : ($validated['worked_minutes'] ?? null), $metrics['worked_minutes']),
            'status' => $status,
            'remarks' => $validated['remarks'] ?? null,
        ]);

        return redirect()
            ->route('attendance.daily', ['bs_date' => BikramSambat::toBsString($dailyAttendance->attendance_date?->toDateString() ?? $dateString)])
            ->with('status', 'Attendance updated for '.$dailyAttendance->employee->full_name.' on '.(BikramSambat::formatAdToBs($dateString, true) ?? $dateString).'.');
    }

    /** Show the form for creating a new daily attendance record (Super Admin only). */
    public function create(): View
    {
        if (! auth()->user()?->can('edit_attendance')) {
            abort(403, 'Unauthorized: Super Admin access required.');
        }

        $employees = Employee::query()->with('department')->orderBy('full_name')->get();
        $departments = Department::query()->orderBy('name')->get();
        $shifts = Shift::query()->orderBy('name')->get();
        $todayAdDate = $this->todayAdDate();
        $bsMonthLengths = [];

        for ($year = BikramSambat::MIN_YEAR; $year <= BikramSambat::MAX_YEAR; $year++) {
            $bsMonthLengths[$year] = [];

            for ($month = 1; $month <= 12; $month++) {
                $bsMonthLengths[$year][] = BikramSambat::daysInMonth($year, $month);
            }
        }

        return view('attendance.create', [
            'employees' => $employees,
            'departments' => $departments,
            'shifts' => $shifts,
            'statuses' => AttendanceStatus::cases(),
            'defaultBsDate' => BikramSambat::formatAdToBs($todayAdDate, true)
                ?? BikramSambat::toBsString($todayAdDate)
                ?? '',
            'defaultBsDateIso' => BikramSambat::toBsString($todayAdDate) ?? '',
            'bsMonthLengths' => $bsMonthLengths,
        ]);
    }

    /** Store a new daily attendance record (Super Admin only). */
    public function store(Request $request): RedirectResponse
    {
        if (! auth()->user()?->can('edit_attendance')) {
            abort(403, 'Unauthorized: Super Admin access required.');
        }

        if ($request->input('attendance_mode') === 'bulk') {
            return $this->storeBulk($request);
        }

        $this->normalizeAttendanceDate($request);
        $this->normalizeBsPunchDateTimes($request);

        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'attendance_date' => ['required', 'date_format:Y-m-d'],
            'shift_id' => ['nullable', 'integer', 'exists:shifts,id'],
            'first_in' => ['nullable', 'date_format:Y-m-d H:i:s'],
            'last_out' => ['nullable', 'date_format:Y-m-d H:i:s'],
            'status' => ['required', 'string', 'in:Present,Late,Absent,Leave,Holiday,Holiday Present,Holiday Present (Incomplete),Weekend'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        // Prevent duplicate attendance on the same date for the same employee
        $conflict = DailyAttendance::query()
            ->where('employee_id', $validated['employee_id'])
            ->whereDate('attendance_date', $validated['attendance_date'])
            ->exists();

        if ($conflict) {
            return back()
                ->withErrors(['attendance_date' => 'Another attendance record already exists for this employee on the selected date.'])
                ->withInput();
        }

        $dailyAttendance = DailyAttendance::create([
            'employee_id' => $validated['employee_id'],
            'attendance_date' => $validated['attendance_date'],
            'shift_id' => $validated['shift_id'],
            'first_in' => $validated['first_in'] ? CarbonImmutable::parse($validated['first_in']) : null,
            'last_out' => $validated['last_out'] ? CarbonImmutable::parse($validated['last_out']) : null,
            'status' => $validated['status'],
            'remarks' => $validated['remarks'] ?? null,
        ]);

        // Authoritatively derive worked/late/early/overtime minutes & status
        $dailyAttendance->loadMissing('employee.shift');

        $shift = array_key_exists('shift_id', $validated) && $validated['shift_id'] !== null
            ? Shift::query()->find($validated['shift_id'])
            : ($dailyAttendance->employee?->shift);

        $firstIn = $dailyAttendance->first_in ? CarbonImmutable::instance($dailyAttendance->first_in) : null;
        $lastOut = $dailyAttendance->last_out ? CarbonImmutable::instance($dailyAttendance->last_out) : null;

        $metrics = $this->attendanceCalculator->calculateMetrics(
            $shift,
            $validated['attendance_date'],
            $firstIn,
            $lastOut,
            $dailyAttendance->employee,
        );

        $resolveMinutes = static fn (int|string|null $submitted, int $computed): int => ($submitted === null || $submitted === '')
            ? $computed
            : (int) $submitted;

        $status = $this->resolveAttendanceStatus($validated['status'], $firstIn, $metrics['status']);

        $dailyAttendance->update([
            'late_minutes' => $resolveMinutes($validated['late_minutes'] ?? null, $metrics['late_minutes']),
            'early_leave_minutes' => $resolveMinutes($validated['early_leave_minutes'] ?? null, $metrics['early_leave_minutes']),
            'overtime_minutes' => $resolveMinutes($validated['overtime_minutes'] ?? null, $metrics['overtime_minutes']),
            'worked_minutes' => $resolveMinutes($validated['worked_minutes'] ?? null, $metrics['worked_minutes']),
            'status' => $status,
            'remarks' => $validated['remarks'] ?? null,
        ]);

        return redirect()
            ->route('attendance.daily', ['bs_date' => BikramSambat::toBsString($dailyAttendance->attendance_date?->toDateString())])
            ->with('status', 'Attendance created for '.$dailyAttendance->employee->full_name.' on '.(BikramSambat::formatAdToBs($dailyAttendance->attendance_date, true) ?? $dailyAttendance->attendance_date->toDateString()).'.');
    }

    private function storeBulk(Request $request): RedirectResponse
    {
        $bsDate = $this->resolveBulkAttendanceDate($request);
        $request->merge(['bulk_ad_date' => $bsDate?->toDateString()]);

        $validated = $request->validate([
            'bulk_ad_date' => ['required', 'date_format:Y-m-d'],
            'employee_ids' => ['required', 'array', 'min:1'],
            'employee_ids.*' => ['required', 'integer', 'distinct', 'exists:employees,id'],
            'bulk_shift_id' => ['nullable', 'integer', 'exists:shifts,id'],
            'bulk_status' => ['required', 'in:auto,Present,Late,Absent,Leave,Holiday,Holiday Present,Holiday Present (Incomplete),Weekend'],
            'bulk_first_in_time' => ['nullable', 'date_format:H:i'],
            'bulk_last_out_time' => ['nullable', 'date_format:H:i'],
            'bulk_remarks' => ['nullable', 'string', 'max:500'],
            'overrides' => ['nullable', 'array'],
            'overrides.*' => ['array'],
            'overrides.*.status' => ['nullable', 'in:Present,Late,Absent,Leave,Holiday,Holiday Present,Holiday Present (Incomplete),Weekend'],
            'overrides.*.first_in_time' => ['nullable', 'date_format:H:i'],
            'overrides.*.last_out_time' => ['nullable', 'date_format:H:i'],
        ], [
            'bulk_ad_date.required' => 'Select a valid Bikram Sambat attendance date.',
            'employee_ids.required' => 'Select at least one employee.',
            'employee_ids.min' => 'Select at least one employee.',
        ]);

        $dateString = $validated['bulk_ad_date'];
        $savedCount = DB::transaction(function () use ($validated, $dateString): int {
            $employees = Employee::query()
                ->with('shift')
                ->whereIn('id', $validated['employee_ids'])
                ->get()
                ->keyBy('id');
            $selectedShift = ! empty($validated['bulk_shift_id'])
                ? Shift::query()->find($validated['bulk_shift_id'])
                : null;
            $saved = 0;

            foreach ($validated['employee_ids'] as $employeeId) {
                $employee = $employees->get($employeeId);
                if (! $employee instanceof Employee) {
                    abort(422, 'A selected employee no longer exists.');
                }

                $overrides = $validated['overrides'][$employeeId] ?? [];
                $firstInTime = trim((string) ($overrides['first_in_time'] ?? ''));
                $lastOutTime = trim((string) ($overrides['last_out_time'] ?? ''));
                $firstInTime = $firstInTime !== '' ? $firstInTime : ($validated['bulk_first_in_time'] ?? '');
                $lastOutTime = $lastOutTime !== '' ? $lastOutTime : ($validated['bulk_last_out_time'] ?? '');
                $firstIn = $firstInTime !== '' ? CarbonImmutable::parse($dateString.' '.$firstInTime) : null;
                $lastOut = $lastOutTime !== '' ? CarbonImmutable::parse($dateString.' '.$lastOutTime) : null;
                $shift = $selectedShift ?? $employee->shift;

                $metrics = $this->attendanceCalculator->calculateMetrics(
                    $shift,
                    $dateString,
                    $firstIn,
                    $lastOut,
                    $employee,
                );

                $requestedStatus = trim((string) ($overrides['status'] ?? ''));
                $requestedStatus = $requestedStatus !== ''
                    ? $requestedStatus
                    : ($validated['bulk_status'] !== 'auto' ? $validated['bulk_status'] : 'Absent');
                $status = $this->resolveAttendanceStatus($requestedStatus, $firstIn, $metrics['status']);

                DailyAttendance::query()->updateOrCreate(
                    [
                        'employee_id' => $employeeId,
                        'attendance_date' => $dateString,
                    ],
                    [
                        'shift_id' => $selectedShift?->id,
                        'first_in' => $firstIn,
                        'last_out' => $lastOut,
                        'worked_minutes' => $metrics['worked_minutes'],
                        'late_minutes' => $metrics['late_minutes'],
                        'early_leave_minutes' => $metrics['early_leave_minutes'],
                        'overtime_minutes' => $metrics['overtime_minutes'],
                        'status' => $status,
                        'remarks' => $validated['bulk_remarks'] ?? null,
                    ],
                );

                $saved++;
            }

            return $saved;
        });

        return redirect()
            ->route('attendance.daily', ['bs_date' => BikramSambat::toBsString($dateString)])
            ->with('status', "Attendance records saved or updated for {$savedCount} employees.");
    }

    /**
     * Import a monthly attendance CSV for a target month.
     *
     * Expected (flexible) columns: emp_pin / PIN / Device PIN / Sanket No., date (or day),
     * optional BS month/year,
     * first_in / punch_in, last_out / punch_out, status, and optional late/early/overtime/worked minutes & remarks.
     */
    public function importCsv(Request $request): RedirectResponse
    {
        if (! $request->user()?->can('edit_attendance')) {
            abort(403, 'Unauthorized: Super Admin access required.');
        }

        $validated = $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt'],
            'bs_year' => ['required', 'integer', 'min:'.BikramSambat::MIN_YEAR, 'max:'.BikramSambat::MAX_YEAR],
            'bs_month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $bsYear = (int) $validated['bs_year'];
        $bsMonth = (int) $validated['bs_month'];
        $startDate = BikramSambat::toAd($bsYear, $bsMonth, 1);
        $endDate = $startDate?->addDays(BikramSambat::daysInMonth($bsYear, $bsMonth) - 1);

        if ($startDate === null || $endDate === null) {
            return back()->withErrors(['bs_month' => 'The selected Bikram Sambat month is invalid.']);
        }

        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        if ($handle === false) {
            return back()->withErrors(['csv_file' => 'Unable to read uploaded file.']);
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);

            return back()->withErrors(['csv_file' => 'CSV file is empty.']);
        }

        $columns = array_map(fn ($column) => $this->normalizeHeader((string) $column), $header);

        $employees = Employee::query()->with('shift')->get();
        $employeesByPin = $employees->keyBy(fn (Employee $employee) => strtolower(trim((string) $employee->emp_pin)));
        $employeesBySanket = $employees
            ->filter(fn (Employee $employee): bool => trim((string) $employee->sanket_number) !== '')
            ->keyBy(fn (Employee $employee) => strtolower(trim((string) $employee->sanket_number)));
        $employeesByName = $this->indexEmployeesByName($employees);

        $imported = 0;
        $created = 0;
        $updated = 0;
        $summariesCreated = 0;
        $summariesUpdated = 0;
        $skipped = 0;
        $skippedRows = [];
        $rowNumber = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;

            if ($this->rowIsEmpty($row)) {
                continue;
            }

            $data = [];
            foreach ($columns as $index => $key) {
                if ($key === '') {
                    continue;
                }
                $data[$key] = $row[$index] ?? null;
            }

            $identifier = strtolower(trim((string) (
                $data['emp_pin'] ?? $data['employee_pin'] ?? $data['pin'] ?? $data['device_pin']
                ?? $data['sanket_number'] ?? $data['sanket_no'] ?? $data['sanket'] ?? ''
            )));
            $dateValue = trim((string) ($data['date'] ?? $data['date_bs'] ?? $data['attendance_date'] ?? $data['day'] ?? $data['day_bs'] ?? ''));

            $employee = $this->resolveImportEmployee($identifier, $data, $employeesByPin, $employeesBySanket, $employeesByName);
            if ($employee === null) {
                $skipped++;
                $reason = $identifier === ''
                    ? 'blank PIN and no unique employee name match'
                    : 'employee PIN/Sanket number was not found';
                $skippedRows[] = "row {$rowNumber}: {$reason}";

                continue;
            }

            $rowMonth = $this->resolveImportMonth($data, $bsYear, $bsMonth);
            if ($rowMonth === null) {
                $skipped++;
                $skippedRows[] = "row {$rowNumber}: invalid BS year or month";

                continue;
            }

            if ($dateValue === '') {
                $summary = $this->monthlySummaryAttributes($data, $employee, $rowMonth);
                if ($summary === null) {
                    $skipped++;
                    $skippedRows[] = "row {$rowNumber}: missing Day (BS) and no valid monthly summary values";

                    continue;
                }

                $monthlySummary = MonthlyAttendanceSummary::query()->updateOrCreate(
                    [
                        'employee_id' => $employee->id,
                        'bs_year' => $rowMonth['year'],
                        'bs_month' => $rowMonth['month'],
                    ],
                    $summary,
                );

                if ($monthlySummary->wasRecentlyCreated) {
                    $summariesCreated++;
                } else {
                    $summariesUpdated++;
                }

                $imported++;

                continue;
            }

            $rowStartDate = BikramSambat::toAd($rowMonth['year'], $rowMonth['month'], 1);
            $rowEndDate = $rowStartDate?->addDays(BikramSambat::daysInMonth($rowMonth['year'], $rowMonth['month']) - 1);
            if ($rowStartDate === null || $rowEndDate === null) {
                $skipped++;
                $skippedRows[] = "row {$rowNumber}: BS month is outside the supported calendar";

                continue;
            }

            $date = $this->parseDate($dateValue, $rowStartDate, $rowMonth['year'], $rowMonth['month']);
            if ($date === null || $date->lessThan($rowStartDate) || $date->greaterThan($rowEndDate)) {
                $skipped++;
                $skippedRows[] = "row {$rowNumber}: invalid BS day/date or date outside the selected month";

                continue;
            }

            $firstIn = $this->parseTime($data['first_in'] ?? $data['punch_in'] ?? $data['in_time'] ?? $data['time_in'] ?? null, $date);
            $lastOut = $this->parseTime($data['last_out'] ?? $data['punch_out'] ?? $data['out_time'] ?? $data['time_out'] ?? null, $date);

            $workedMinutes = $data['worked_minutes'] ?? null;
            if (is_string($workedMinutes)) {
                $workedMinutes = $this->normalizeDigits($workedMinutes);
            }
            if (($workedMinutes === null || $workedMinutes === '') && $this->hasCsvValue($data['total_worked_hours'] ?? null)) {
                $workedHours = trim((string) $data['total_worked_hours']);
                if (! str_starts_with($workedHours, '=')) {
                    $workedMinutes = $this->parseWorkedHoursToMinutes($workedHours);
                }
            }
            if (($workedMinutes === null || $workedMinutes === '') && $firstIn !== null && $lastOut !== null && $lastOut->greaterThan($firstIn)) {
                $workedMinutes = (int) $firstIn->diffInMinutes($lastOut);
            }

            // Authoritative server-side calc: derive worked minutes from day counts + shift hours
            // when no explicit worked_minutes or punch times are provided.
            if (($workedMinutes === null || $workedMinutes === '') && ($employee->shift !== null)) {
                $presentDays = (int) $this->normalizeDigits((string) ($data['present_days'] ?? 0));
                $lateDays = (int) $this->normalizeDigits((string) ($data['late_days'] ?? 0));
                if ($presentDays > 0 || $lateDays > 0) {
                    $shiftHours = $this->calculateShiftHoursPerDay($employee->shift);
                    $workedMinutes = (int) (($presentDays + $lateDays) * $shiftHours * 60);
                }
            }

            if ($workedMinutes === null || $workedMinutes === '') {
                $workedMinutes = 0;
            }

            $status = trim((string) ($data['status'] ?? ''));
            if (! in_array($status, ['Present', 'Late', 'Absent', 'Leave', 'Holiday', 'Holiday Present', 'Holiday Present (Incomplete)', 'Weekend'], true)) {
                $status = $firstIn !== null ? 'Present' : 'Absent';
            }

            // Match on the calendar day so re-imports update the existing row instead of
            // inserting a duplicate (the stored value serializes as a full datetime).
            $existing = DailyAttendance::query()
                ->where('employee_id', $employee->id)
                ->whereDate('attendance_date', $date->toDateString())
                ->first();

            $attributes = [
                'first_in' => $firstIn,
                'last_out' => $lastOut,
                'late_minutes' => (int) $this->normalizeDigits((string) ($data['late_minutes'] ?? 0)),
                'early_leave_minutes' => (int) $this->normalizeDigits((string) ($data['early_leave_minutes'] ?? 0)),
                'overtime_minutes' => (int) $this->normalizeDigits((string) ($data['overtime_minutes'] ?? 0)),
                'worked_minutes' => (int) ($workedMinutes ?? 0),
                'status' => $status,
                'remarks' => $data['remarks'] ?? null,
            ];

            if ($existing !== null) {
                $existing->update($attributes);
                $updated++;
            } else {
                DailyAttendance::query()->create($attributes + [
                    'employee_id' => $employee->id,
                    'attendance_date' => $date->toDateString(),
                ]);
                $created++;
            }

            $imported++;
        }

        fclose($handle);

        $monthLabel = BikramSambat::MONTHS_NE[$bsMonth - 1].' '.BikramSambat::toNepaliDigits((string) $bsYear);
        $message = "Monthly CSV import for {$monthLabel}: {$imported} row(s) processed ({$created} daily created, {$updated} daily updated, {$summariesCreated} monthly summaries created, {$summariesUpdated} updated, {$skipped} skipped).";
        if ($skippedRows !== []) {
            $message .= ' Skipped: '.implode('; ', array_slice($skippedRows, 0, 10));
            if (count($skippedRows) > 10) {
                $message .= '; and '.(count($skippedRows) - 10).' more row(s)';
            }
        }

        return redirect()
            ->route('attendance.daily', ['date' => $startDate->toDateString()])
            ->with('status', $message);
    }

    /** Download a monthly attendance CSV template (Super Admin only). */
    public function csvTemplate(Request $request): StreamedResponse
    {
        if (! $request->user()?->can('edit_attendance')) {
            abort(403, 'Unauthorized: Super Admin access required.');
        }

        $today = BikramSambat::today();
        $selection = $request->validate([
            'bs_year' => ['sometimes', 'required', 'integer', 'min:'.BikramSambat::MIN_YEAR, 'max:'.BikramSambat::MAX_YEAR],
            'bs_month' => ['sometimes', 'required', 'integer', 'min:1', 'max:12'],
        ]);
        $month = (int) ($selection['bs_month'] ?? $today['month']);
        $year = (int) ($selection['bs_year'] ?? $today['year']);
        $monthName = BikramSambat::MONTHS_NE[$month - 1];

        $employees = Employee::query()->active()->orderBy('emp_pin')->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="monthly-attendance-template.csv"',
        ];

        $callback = function () use ($monthName, $year, $employees): string {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel/LibreOffice

            // Header row
            fputcsv($handle, [
                'Employee PIN',
                'Employee Name (EN)',
                'Employee Name (Ne)',
                'Day (BS)',
                'Month (BS)',
                'Year (BS)',
                'First In',
                'Last Out',
                'Status',
                'Present Days',
                'Late Days',
                'Absent Days',
                'Leave Days',
                'Shift Hours/Day',
                'Total Worked Hours',
                'Remarks',
            ]);

            $row = 2; // First data row is row 2 (row 1 = header)
            foreach ($employees as $employee) {
                $shift = $employee->shift;
                $shiftHours = $shift !== null
                    ? $this->calculateShiftHoursPerDay($shift)
                    : 8.0;

                $fullNameEn = (string) ($employee->full_name_en ?? $employee->full_name ?? '');
                $fullNameNe = (string) ($employee->full_name_ne ?? '');

                // Excel formula: =(Present Days + Late Days) * Shift Hours/Day
                // Columns: A=PIN, B=Name EN, C=Name Ne, D=Day (BS), E=Month (BS), F=Year (BS), J=Present, K=Late, N=Shift Hrs, O=Total Worked Hrs
                $formula = sprintf('=(J%d+K%d)*N%d', $row, $row, $row);

                fputcsv($handle, [
                    $employee->emp_pin,
                    $fullNameEn,
                    $fullNameNe,
                    '',
                    $monthName,
                    $year,
                    '', // First In
                    '', // Last Out
                    '', // Status
                    '', // Present Days - blank for user to fill
                    '', // Late Days
                    '', // Absent Days
                    '', // Leave Days
                    $shiftHours,
                    $formula,
                    '', // Remarks
                ]);

                $row++;
            }

            fclose($handle);

            return '';
        };

        if (ob_get_level()) {
            ob_end_clean();
        }

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Calculate working hours per day from a shift's start/end times.
     *
     * @return float Hours per day (e.g., 8.0 for a 09:00-17:00 shift)
     */
    private function calculateShiftHoursPerDay(?Shift $shift): float
    {
        if ($shift === null) {
            return 8.0;
        }

        $start = CarbonImmutable::parse('2000-01-01 '.$shift->start_time);
        $end = CarbonImmutable::parse('2000-01-01 '.$shift->end_time);

        if ($end->lessThanOrEqualTo($start)) {
            $end = $end->addDay();
        }

        return (float) $start->diffInMinutes($end) / 60.0;
    }

    /**
     * Normalize a CSV header cell into a snake_case lookup key (strips UTF-8 BOM).
     */
    private function normalizeHeader(string $column): string
    {
        $column = preg_replace('/^\xEF\xBB\xBF/', '', $column) ?? $column;
        $column = strtolower(trim($column));
        $column = preg_replace('/[^a-z0-9]+/', '_', $column) ?? $column;

        return trim($column, '_');
    }

    /**
     * Whether every cell in the row is empty.
     *
     * @param  array<int, string|null>  $row
     */
    private function rowIsEmpty(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{year: int, month: int}|null
     */
    private function resolveImportMonth(array $data, int $selectedYear, int $selectedMonth): ?array
    {
        $year = $selectedYear;
        $month = $selectedMonth;

        $rowYear = $data['year_bs'] ?? $data['year'] ?? null;
        if ($rowYear !== null && trim((string) $rowYear) !== '') {
            $year = $this->parseBsYear((string) $rowYear) ?? $selectedYear;
        }

        $rowMonth = $data['month_bs'] ?? $data['month'] ?? null;
        if ($rowMonth !== null && trim((string) $rowMonth) !== '') {
            $month = $this->parseBsMonth((string) $rowMonth) ?? $selectedMonth;
        }

        if (BikramSambat::toAd($year, $month, 1) === null) {
            return null;
        }

        return ['year' => $year, 'month' => $month];
    }

    /**
     * @return array<string, array<int, Employee>>
     */
    private function indexEmployeesByName(Collection $employees): array
    {
        $employeesByName = [];

        foreach ($employees as $employee) {
            foreach (['full_name', 'full_name_en', 'full_name_ne'] as $field) {
                $name = $this->normalizeEmployeeName((string) $employee->{$field});
                if ($name !== '') {
                    $employeesByName[$name][$employee->id] = $employee;
                }
            }
        }

        return $employeesByName;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  Collection<string, Employee>  $employeesByPin
     * @param  Collection<string, Employee>  $employeesBySanket
     * @param  array<string, array<int, Employee>>  $employeesByName
     */
    private function resolveImportEmployee(
        string $identifier,
        array $data,
        Collection $employeesByPin,
        Collection $employeesBySanket,
        array $employeesByName,
    ): ?Employee {
        if ($identifier !== '') {
            return $employeesByPin->get($identifier) ?? $employeesBySanket->get($identifier);
        }

        $matches = [];
        foreach (['employee_name_en', 'full_name_en', 'employee_name_ne', 'full_name_ne', 'employee_name', 'full_name', 'name'] as $field) {
            $name = $this->normalizeEmployeeName((string) ($data[$field] ?? ''));
            foreach ($employeesByName[$name] ?? [] as $employee) {
                $matches[$employee->id] = $employee;
            }
        }

        if (count($matches) !== 1) {
            return null;
        }

        return array_values($matches)[0];
    }

    private function normalizeEmployeeName(string $name): string
    {
        $normalized = preg_replace('/\s+/u', ' ', trim($name)) ?? trim($name);

        return mb_strtolower($normalized);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{year: int, month: int}  $period
     * @return array{present_days: int, late_days: int, absent_days: int, leave_days: int, late_minutes: int, overtime_minutes: int, worked_minutes: int}|null
     */
    private function monthlySummaryAttributes(array $data, Employee $employee, array $period): ?array
    {
        $countFields = ['present_days', 'late_days', 'absent_days', 'leave_days'];
        $hasCountValues = false;
        foreach ($countFields as $field) {
            if (isset($data[$field]) && trim((string) $data[$field]) !== '') {
                $hasCountValues = true;
                break;
            }
        }

        $counts = [];
        foreach ($countFields as $field) {
            $counts[$field] = $this->parseNonNegativeInteger($data[$field] ?? null);
            if ($counts[$field] === null) {
                return null;
            }
        }

        if (! $hasCountValues) {
            $statusField = strtolower(trim((string) ($data['status'] ?? '')));
            $statusCountField = match ($statusField) {
                'present' => 'present_days',
                'late' => 'late_days',
                'absent' => 'absent_days',
                'leave' => 'leave_days',
                default => null,
            };

            if ($statusCountField !== null) {
                $counts[$statusCountField] = 1;
            }
        }

        $hasSummaryData = $hasCountValues
            || $this->hasCsvValue($data['total_worked_hours'] ?? null)
            || $this->hasCsvValue($data['worked_minutes'] ?? null)
            || array_sum($counts) > 0;
        if (! $hasSummaryData) {
            return null;
        }

        $monthStart = BikramSambat::toAd($period['year'], $period['month'], 1);
        if ($monthStart === null) {
            return null;
        }

        foreach (['first_in', 'last_out'] as $field) {
            if ($this->hasCsvValue($data[$field] ?? null) && $this->parseTime($data[$field], $monthStart) === null) {
                return null;
            }
        }

        $workedMinutes = null;
        $workedHours = trim((string) ($data['total_worked_hours'] ?? ''));
        if ($workedHours !== '' && ! str_starts_with($workedHours, '=')) {
            $workedMinutes = $this->parseWorkedHoursToMinutes($workedHours);
            if ($workedMinutes === null) {
                return null;
            }
        }

        $rawWorkedMinutes = $data['worked_minutes'] ?? null;
        if ($workedMinutes === null && $this->hasCsvValue($rawWorkedMinutes)) {
            $workedMinutes = $this->parseNonNegativeInteger($rawWorkedMinutes);
            if ($workedMinutes === null) {
                return null;
            }
        }

        if ($workedMinutes === null) {
            $shiftHoursValue = $data['shift_hours_day'] ?? $data['shift_hours'] ?? null;
            $csvShiftHours = $this->parseNonNegativeDecimal($shiftHoursValue);
            $shiftHours = $employee->shift !== null
                ? $this->calculateShiftHoursPerDay($employee->shift)
                : ($csvShiftHours ?? 8.0);
            $workedMinutes = (int) round(($counts['present_days'] + $counts['late_days']) * $shiftHours * 60);
        }

        $lateMinutes = $this->parseNonNegativeInteger($data['late_minutes'] ?? $data['total_late_minutes'] ?? null);
        $overtimeMinutes = $this->parseNonNegativeInteger($data['overtime_minutes'] ?? $data['total_overtime_minutes'] ?? null);
        if ($lateMinutes === null || $overtimeMinutes === null) {
            return null;
        }

        return [
            'present_days' => $counts['present_days'],
            'late_days' => $counts['late_days'],
            'absent_days' => $counts['absent_days'],
            'leave_days' => $counts['leave_days'],
            'late_minutes' => $lateMinutes,
            'overtime_minutes' => $overtimeMinutes,
            'worked_minutes' => $workedMinutes,
        ];
    }

    private function hasCsvValue(mixed $value): bool
    {
        return $value !== null && trim((string) $value) !== '';
    }

    private function parseNonNegativeInteger(mixed $value): ?int
    {
        if (! $this->hasCsvValue($value)) {
            return 0;
        }

        $normalized = $this->normalizeDigits(trim((string) $value));
        if (preg_match('/^\d+$/', $normalized) !== 1) {
            return null;
        }

        return (int) $normalized;
    }

    private function parseNonNegativeDecimal(mixed $value): ?float
    {
        if (! $this->hasCsvValue($value)) {
            return null;
        }

        $normalized = $this->normalizeDigits(trim((string) $value));
        if (preg_match('/^\d+(?:\.\d+)?$/', $normalized) !== 1) {
            return null;
        }

        return (float) $normalized;
    }

    private function parseWorkedHoursToMinutes(mixed $value): ?int
    {
        if (! $this->hasCsvValue($value)) {
            return null;
        }

        $normalized = $this->normalizeDigits(trim((string) $value));
        if (preg_match('/^(\d+):([0-5]\d)$/', $normalized, $matches) === 1) {
            return ((int) $matches[1] * 60) + (int) $matches[2];
        }

        $hours = $this->parseNonNegativeDecimal($normalized);

        return $hours === null ? null : (int) round($hours * 60);
    }

    private function parseBsYear(string $value): ?int
    {
        $value = $this->normalizeDigits(trim($value));

        if (preg_match('/^\d{4}$/', $value) !== 1) {
            return null;
        }

        $year = (int) $value;

        return $year >= BikramSambat::MIN_YEAR && $year <= BikramSambat::MAX_YEAR
            ? $year
            : null;
    }

    private function parseBsMonth(string $value): ?int
    {
        $value = trim($value);
        $numericMonth = $this->normalizeDigits($value);

        if (preg_match('/^\d{1,2}$/', $numericMonth) === 1) {
            $month = (int) $numericMonth;

            return $month >= 1 && $month <= 12 ? $month : null;
        }

        $monthIndex = array_search($value, BikramSambat::MONTHS_NE, true);
        if ($monthIndex !== false) {
            return $monthIndex + 1;
        }

        $englishMonthIndex = array_search(strtolower($value), array_map('strtolower', BikramSambat::MONTHS_EN), true);

        return $englishMonthIndex === false ? null : $englishMonthIndex + 1;
    }

    private function normalizeDigits(string $value): string
    {
        return strtr($value, [
            '०' => '0',
            '१' => '1',
            '२' => '2',
            '३' => '3',
            '४' => '4',
            '५' => '5',
            '६' => '6',
            '७' => '7',
            '८' => '8',
            '९' => '9',
        ]);
    }

    /**
     * Parse an AD or BS ISO date, or a day number within the resolved BS month.
     */
    private function parseDate(string $value, CarbonImmutable $monthAnchor, int $bsYear, int $bsMonth): ?CarbonImmutable
    {
        $value = $this->normalizeDigits(trim($value));

        if (preg_match('/^\d{1,2}$/', $value) === 1) {
            $day = (int) $value;
            if ($day < 1 || $day > BikramSambat::daysInMonth($bsYear, $bsMonth)) {
                return null;
            }

            return BikramSambat::toAd($bsYear, $bsMonth, $day)?->startOfDay();
        }

        if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})$/', $value, $matches) === 1) {
            $dateYear = (int) $matches[1];
            $dateMonth = (int) $matches[2];
            $dateDay = (int) $matches[3];
            $isoDate = sprintf('%04d-%02d-%02d', $dateYear, $dateMonth, $dateDay);

            if ($dateYear === $bsYear && $dateMonth === $bsMonth) {
                return BikramSambat::toAd($dateYear, $dateMonth, $dateDay)?->startOfDay();
            }

            try {
                $adDate = CarbonImmutable::createFromFormat('!Y-m-d', $isoDate);
                $monthEnd = $monthAnchor->addDays(BikramSambat::daysInMonth($bsYear, $bsMonth) - 1);
                if ($adDate !== false
                    && $adDate->format('Y-m-d') === $isoDate
                    && ! $adDate->lessThan($monthAnchor)
                    && ! $adDate->greaterThan($monthEnd)) {
                    return $adDate->startOfDay();
                }
            } catch (Throwable) {
                // Continue by interpreting the ISO date as a BS date.
            }

            $bsDate = BikramSambat::toAd($dateYear, $dateMonth, $dateDay);
            if ($bsDate !== null) {
                return $bsDate->startOfDay();
            }
        }

        foreach (['Y-m-d', 'Y/m/d', 'd/m/Y', 'd-m-Y', 'm/d/Y'] as $format) {
            try {
                $parsed = CarbonImmutable::createFromFormat('!'.$format, $value);
                if ($parsed !== false && $parsed->format($format) === $value) {
                    return $parsed->startOfDay();
                }
            } catch (Throwable) {
                // try the next format
            }
        }

        try {
            return CarbonImmutable::parse($value)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Parse a time cell, supporting full datetimes and time-only values.
     */
    private function parseTime(mixed $value, CarbonImmutable $date): ?CarbonImmutable
    {
        $raw = $this->normalizeDigits(trim((string) $value));
        if ($raw === '') {
            return null;
        }

        if (preg_match('/\d{4}-\d{2}-\d{2}/', $raw) === 1) {
            try {
                return CarbonImmutable::parse($raw);
            } catch (Throwable) {
                return null;
            }
        }

        $normalized = strtoupper($raw);
        foreach (['H:i:s', 'H:i', 'G:i', 'G:i:s', 'g:i A', 'g:i:s A', 'g:iA'] as $format) {
            try {
                $time = CarbonImmutable::createFromFormat('!'.$format, $normalized);
                if ($time !== false) {
                    return $date->setTime((int) $time->format('H'), (int) $time->format('i'), (int) $time->format('s'));
                }
            } catch (Throwable) {
                // try the next format
            }
        }

        try {
            return CarbonImmutable::parse($date->toDateString().' '.$raw);
        } catch (Throwable) {
            return null;
        }
    }
}
