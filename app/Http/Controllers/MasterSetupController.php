<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Designation;
use App\Models\LeaveCategory;
use App\Models\OfficeSetting;
use App\Models\PublicHoliday;
use App\Models\Shift;
use App\Services\AttendanceCalculatorService;
use App\Support\BikramSambat;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use JsonException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MasterSetupController extends Controller
{
    public function __construct(
        private readonly AttendanceCalculatorService $attendanceCalculator,
    ) {}

    /**
     * Display the Master Setup workspace for office profile, departments, posts, and leave categories.
     */
    public function index(): View
    {
        return view('setup.index', [
            'office' => OfficeSetting::current(),
            'departments' => Department::query()->withCount('employees')->orderBy('name')->get(),
            'designations' => Designation::query()->withCount('employees')->orderBy('title')->get(),
            'leaveCategories' => LeaveCategory::query()->withCount('leaveRequests')->orderBy('name')->get(),
            'shifts' => Shift::query()->withCount('employees')->orderBy('name')->get(),
        ]);
    }

    /**
     * Update the global office profile settings.
     */
    public function updateOffice(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'office_name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'saturday_off' => ['sometimes', 'boolean'],
            'sunday_off' => ['sometimes', 'boolean'],
            'holiday_work_as_overtime' => ['sometimes', 'boolean'],
            'weekly_off_days' => ['sometimes', 'array'],
            'logo' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'thumbnail' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:1024'],
        ]);

        $office = OfficeSetting::query()->first() ?? new OfficeSetting;
        $saturdayOff = $request->has('saturday_off')
            ? $request->boolean('saturday_off')
            : (bool) ($office->saturday_off ?? true);
        $sundayOff = $request->has('sunday_off')
            ? $request->boolean('sunday_off')
            : (bool) ($office->sunday_off ?? false);
        $holidayWorkAsOvertime = $request->has('holiday_work_as_overtime')
            ? $request->boolean('holiday_work_as_overtime')
            : (bool) ($office->holiday_work_as_overtime ?? true);

        // Derive weekly_off_days from individual checkboxes or use provided value
        $weeklyOffDays = $request->has('weekly_off_days')
            ? array_map('strtolower', $request->get('weekly_off_days'))
            : null;
        if ($weeklyOffDays === null) {
            // Derive from individual booleans for backward compatibility
            $weeklyOffDays = [];
            if ($saturdayOff) {
                $weeklyOffDays[] = 'saturday';
            }
            if ($sundayOff) {
                $weeklyOffDays[] = 'sunday';
            }
            $weeklyOffDays = empty($weeklyOffDays) ? ['saturday'] : $weeklyOffDays;
        }

        $calendarSettingsChanged = (bool) ($office->saturday_off ?? true) !== $saturdayOff
            || (bool) ($office->sunday_off ?? false) !== $sundayOff
            || (bool) ($office->holiday_work_as_overtime ?? true) !== $holidayWorkAsOvertime;
        $office->fill([
            'office_name' => trim($validated['office_name']),
            'address' => trim($validated['address']),
            'phone' => isset($validated['phone']) ? trim($validated['phone']) : null,
            'email' => isset($validated['email']) ? trim($validated['email']) : null,
            'saturday_off' => $saturdayOff,
            'sunday_off' => $sundayOff,
            'holiday_work_as_overtime' => $holidayWorkAsOvertime,
            'weekly_off_days' => $weeklyOffDays,
        ]);

        // Handle logo upload: delete old file, store new one
        if ($request->hasFile('logo')) {
            $this->deleteOfficeImage($office->logo_path);
            $office->logo_path = $request->file('logo')->store('office/logos', 'public');
        }

        // Handle thumbnail upload: delete old file, store new one
        if ($request->hasFile('thumbnail')) {
            $this->deleteOfficeImage($office->thumbnail_path);
            $office->thumbnail_path = $request->file('thumbnail')->store('office/thumbnails', 'public');
        }

        $office->save();
        $recalculatedDays = $calendarSettingsChanged
            ? $this->attendanceCalculator->recalculateAllUnassigned()
            : 0;
        $message = 'Office settings updated successfully.';

        if ($calendarSettingsChanged) {
            $message .= " {$recalculatedDays} existing attendance day(s) recalculated.";
        }

        return redirect()
            ->route('setup.index')
            ->with('status', $message);
    }

    /** Delete an old office image file from storage if it exists. */
    private function deleteOfficeImage(?string $path): void
    {
        if ($path !== null && $path !== '' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Store a new department.
     */
    public function storeDepartment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:departments,code'],
        ]);

        Department::query()->create([
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
        ]);

        return redirect()
            ->route('setup.index')
            ->with('status', "Department '{$validated['name']}' created.");
    }

    /**
     * Update an existing department.
     */
    public function updateDepartment(Request $request, Department $department): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', Rule::unique('departments', 'code')->ignore($department->id)],
        ]);

        $department->update([
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
        ]);

        return redirect()
            ->route('setup.index')
            ->with('status', "Department '{$department->name}' updated.");
    }

    /**
     * Delete a department.
     */
    public function destroyDepartment(Department $department): RedirectResponse
    {
        $name = $department->name;
        $department->delete();

        return redirect()
            ->route('setup.index')
            ->with('status', "Department '{$name}' deleted.");
    }

    /**
     * Store a new designation/post.
     */
    public function storeDesignation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'level' => ['nullable', 'string', 'max:100'],
        ]);

        Designation::query()->create([
            'title' => trim($validated['title']),
            'level' => isset($validated['level']) && trim($validated['level']) !== '' ? trim($validated['level']) : null,
        ]);

        return redirect()
            ->route('setup.index')
            ->with('status', "Designation '{$validated['title']}' created.");
    }

    /**
     * Update an existing designation/post.
     */
    public function updateDesignation(Request $request, Designation $designation): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'level' => ['nullable', 'string', 'max:100'],
        ]);

        $designation->update([
            'title' => trim($validated['title']),
            'level' => isset($validated['level']) && trim($validated['level']) !== '' ? trim($validated['level']) : null,
        ]);

        return redirect()
            ->route('setup.index')
            ->with('status', "Designation '{$designation->title}' updated.");
    }

    /**
     * Delete a designation/post.
     */
    public function destroyDesignation(Designation $designation): RedirectResponse
    {
        $title = $designation->title;
        $designation->delete();

        return redirect()
            ->route('setup.index')
            ->with('status', "Designation '{$title}' deleted.");
    }

    /**
     * Store a new leave category.
     */
    public function storeLeaveCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:leave_categories,name'],
            'code' => ['required', 'string', 'max:50', 'unique:leave_categories,code'],
            'days_per_year' => ['required', 'integer', 'min:0', 'max:366'],
            'is_paid' => ['sometimes', 'boolean'],
        ]);

        LeaveCategory::query()->create([
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
            'days_per_year' => (int) $validated['days_per_year'],
            'is_paid' => $request->has('is_paid') ? $request->boolean('is_paid') : false,
        ]);

        return redirect()
            ->route('setup.index')
            ->with('status', "Leave category '{$validated['name']}' created.");
    }

    /**
     * Update an existing leave category.
     */
    public function updateLeaveCategory(Request $request, LeaveCategory $leaveCategory): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('leave_categories', 'name')->ignore($leaveCategory->id)],
            'code' => ['required', 'string', 'max:50', Rule::unique('leave_categories', 'code')->ignore($leaveCategory->id)],
            'days_per_year' => ['required', 'integer', 'min:0', 'max:366'],
            'is_paid' => ['sometimes', 'boolean'],
        ]);

        $leaveCategory->update([
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
            'days_per_year' => (int) $validated['days_per_year'],
            'is_paid' => $request->has('is_paid') ? $request->boolean('is_paid') : false,
        ]);

        return redirect()
            ->route('setup.index')
            ->with('status', "Leave category '{$leaveCategory->name}' updated.");
    }

    /**
     * Delete a leave category when unused by leave requests.
     */
    public function destroyLeaveCategory(LeaveCategory $leaveCategory): RedirectResponse
    {
        if ($leaveCategory->leaveRequests()->exists()) {
            return redirect()
                ->route('setup.index')
                ->withErrors(['leave_category' => "Cannot delete '{$leaveCategory->name}' because leave requests exist under it."]);
        }

        $name = $leaveCategory->name;
        $leaveCategory->delete();

        return redirect()
            ->route('setup.index')
            ->with('status', "Leave category '{$name}' deleted.");
    }

    /** Display the Public Holidays management page. */
    public function publicHolidays(Request $request): View
    {
        $validated = $request->validate([
            'bs_year' => ['nullable', Rule::in(['all', '2083', '2084'])],
        ]);
        $selectedBsYear = (string) ($validated['bs_year'] ?? 'all');

        $holidaysQuery = PublicHoliday::query()
            ->orderBy('bs_year', 'desc')
            ->orderBy('ad_date');

        if ($selectedBsYear !== 'all') {
            $holidaysQuery->where('bs_year', (int) $selectedBsYear);
        }

        return view('setup.public_holidays', [
            'holidays' => $holidaysQuery->get(),
            'bsYear' => BikramSambat::today()['year'],
            'selectedBsYear' => $selectedBsYear,
        ]);
    }

    /** Download a CSV template for importing holidays. */
    public function publicHolidayTemplate(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                throw new \RuntimeException('Unable to open the holiday template output stream.');
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['title', 'bs_year', 'bs_date', 'holiday_type', 'description', 'is_active'], ',', '"', '');
            fputcsv($handle, ['Nepali New Year', '2083', 'वैशाख १, २०८३', 'public', '', '1'], ',', '"', '');
            fputcsv($handle, ["International Women's Day", '2083', 'फाल्गुन २४, २०८३', 'female_only', '', '1'], ',', '"', '');
            fclose($handle);
        }, 'public_holidays_template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /** Import public holidays from CSV or JSON. */
    public function importPublicHolidays(Request $request): RedirectResponse
    {
        $request->validate([
            'holiday_file' => ['required', 'file', 'max:2048'],
        ]);

        $file = $request->file('holiday_file');

        if (! $file instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'holiday_file' => 'Choose a CSV or JSON holiday file to import.',
            ]);
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, ['csv', 'json'], true)) {
            throw ValidationException::withMessages([
                'holiday_file' => 'The holiday file must use the .csv or .json extension.',
            ]);
        }

        $rows = $extension === 'csv'
            ? $this->readPublicHolidayCsv($file)
            : $this->readPublicHolidayJson($file);
        $validatedRows = $this->validateImportedHolidays($rows, $extension);

        $importedCount = DB::transaction(function () use ($validatedRows): int {
            foreach ($validatedRows as $holiday) {
                $existing = PublicHoliday::query()
                    ->whereDate('ad_date', $holiday['ad_date'])
                    ->where('holiday_type', $holiday['holiday_type'])
                    ->first();

                if ($existing === null) {
                    PublicHoliday::query()->create($holiday);
                } else {
                    $existing->update($holiday);
                }
            }

            return count($validatedRows);
        });

        $recalculatedDays = $this->attendanceCalculator->recalculateAllUnassigned();

        return $this->redirectToPublicHolidays($request)
            ->with('status', "{$importedCount} holiday row(s) imported; {$recalculatedDays} attendance day(s) recalculated.");
    }

    /** Store a new public holiday. */
    public function storePublicHoliday(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'bs_year' => ['required', 'integer', 'min:'.BikramSambat::MIN_YEAR, 'max:'.BikramSambat::MAX_YEAR],
            'bs_date' => ['required', 'string', 'max:100'],
            'holiday_type' => ['required', 'in:public,province,female_only,optional'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $adDate = $this->resolvePublicHolidayDate($validated['bs_date'], (int) $validated['bs_year']);

        PublicHoliday::query()->create([
            'title' => $validated['title'],
            'bs_year' => $validated['bs_year'],
            'bs_date' => $validated['bs_date'],
            'ad_date' => $adDate->toDateString(),
            'holiday_type' => $validated['holiday_type'],
            'description' => $validated['description'],
            'is_active' => true,
        ]);
        $recalculatedDays = $this->attendanceCalculator->recalculateAllUnassigned();

        return $this->redirectToPublicHolidays($request)
            ->with('status', "Public holiday '{$validated['title']}' created; {$recalculatedDays} attendance day(s) recalculated.");
    }

    /** Update an existing public holiday. */
    public function updatePublicHoliday(Request $request, PublicHoliday $publicHoliday): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'bs_year' => ['required', 'integer', 'min:'.BikramSambat::MIN_YEAR, 'max:'.BikramSambat::MAX_YEAR],
            'bs_date' => ['required', 'string', 'max:100'],
            'holiday_type' => ['required', 'in:public,province,female_only,optional'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $adDate = $this->resolvePublicHolidayDate($validated['bs_date'], (int) $validated['bs_year']);

        $publicHoliday->update([
            'title' => $validated['title'],
            'bs_year' => $validated['bs_year'],
            'bs_date' => $validated['bs_date'],
            'ad_date' => $adDate->toDateString(),
            'holiday_type' => $validated['holiday_type'],
            'description' => $validated['description'],
        ]);
        $recalculatedDays = $this->attendanceCalculator->recalculateAllUnassigned();

        return $this->redirectToPublicHolidays($request)
            ->with('status', "Public holiday '{$validated['title']}' updated; {$recalculatedDays} attendance day(s) recalculated.");
    }

    /** Delete a public holiday. */
    public function destroyPublicHoliday(Request $request, PublicHoliday $publicHoliday): RedirectResponse
    {
        $name = $publicHoliday->title;
        $publicHoliday->delete();
        $recalculatedDays = $this->attendanceCalculator->recalculateAllUnassigned();

        return $this->redirectToPublicHolidays($request)
            ->with('status', "Public holiday '{$name}' deleted; {$recalculatedDays} attendance day(s) recalculated.");
    }

    /** Toggle whether a public holiday is applied to attendance calculations. */
    public function togglePublicHoliday(Request $request, PublicHoliday $publicHoliday): RedirectResponse
    {
        $publicHoliday->update(['is_active' => ! $publicHoliday->is_active]);
        $recalculatedDays = $this->attendanceCalculator->recalculateAllUnassigned();
        $status = $publicHoliday->is_active ? 'activated' : 'deactivated';

        return $this->redirectToPublicHolidays($request)
            ->with('status', "Public holiday '{$publicHoliday->title}' {$status}; {$recalculatedDays} attendance day(s) recalculated.");
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function readPublicHolidayCsv(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        $handle = $path !== false ? fopen($path, 'r') : false;

        if ($handle === false) {
            throw ValidationException::withMessages([
                'holiday_file' => 'The uploaded CSV file could not be read.',
            ]);
        }

        try {
            $header = fgetcsv($handle, null, ',', '"', '');

            if (! is_array($header)) {
                throw ValidationException::withMessages([
                    'holiday_file' => 'The CSV file must start with a header row.',
                ]);
            }

            $header = array_map(
                static fn (mixed $column): string => strtolower(trim(str_replace("\xEF\xBB\xBF", '', (string) $column))),
                $header,
            );
            $requiredColumns = ['title', 'bs_year', 'bs_date', 'holiday_type'];
            $missingColumns = array_diff($requiredColumns, $header);

            if ($missingColumns !== []) {
                throw ValidationException::withMessages([
                    'holiday_file' => 'CSV headers must include: title, bs_year, bs_date, and holiday_type.',
                ]);
            }

            $rows = [];
            while (($columns = fgetcsv($handle, null, ',', '"', '')) !== false) {
                if (! array_filter($columns, static fn ($value): bool => trim((string) $value) !== '')) {
                    continue;
                }

                $row = [];
                foreach ($header as $index => $column) {
                    $row[$column] = trim((string) ($columns[$index] ?? ''));
                }
                $rows[] = $row;
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function readPublicHolidayJson(UploadedFile $file): array
    {
        try {
            $rows = json_decode($file->get(), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages([
                'holiday_file' => 'The JSON file is not valid JSON.',
            ]);
        }

        if (is_array($rows) && isset($rows['holidays']) && is_array($rows['holidays'])) {
            $rows = $rows['holidays'];
        }

        if (! is_array($rows) || ! array_is_list($rows)) {
            throw ValidationException::withMessages([
                'holiday_file' => 'JSON must contain a list of holiday objects (or a "holidays" list).',
            ]);
        }

        return $rows;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function validateImportedHolidays(array $rows, string $extension): array
    {
        if ($rows === []) {
            throw ValidationException::withMessages([
                'holiday_file' => 'The holiday file contains no data rows.',
            ]);
        }

        $validatedRows = [];
        $errors = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + ($extension === 'csv' ? 2 : 1);

            if (! is_array($row)) {
                $errors[] = "Row {$rowNumber}: each holiday must be an object with named fields.";

                continue;
            }

            $scalarValue = static fn (mixed $value): string => is_scalar($value) ? trim((string) $value) : '';
            $title = $scalarValue($row['title'] ?? null);
            $rawYear = $scalarValue($row['bs_year'] ?? null);
            $bsDate = $scalarValue($row['bs_date'] ?? null);
            $holidayType = strtolower($scalarValue($row['holiday_type'] ?? null));
            $description = $scalarValue($row['description'] ?? null);
            $rowErrors = [];

            foreach (['title', 'bs_year', 'bs_date', 'holiday_type', 'description', 'is_active'] as $field) {
                if (array_key_exists($field, $row) && $row[$field] !== null && ! is_scalar($row[$field])) {
                    $rowErrors[] = "{$field} must be a scalar value";
                }
            }

            if ($title === '' || mb_strlen($title) > 255) {
                $rowErrors[] = 'title is required and must be at most 255 characters';
            }

            $yearDate = $rawYear !== '' ? BikramSambat::parseDate($rawYear.'-01-01') : null;
            $bsYear = $yearDate !== null ? (BikramSambat::fromAd($yearDate)['year'] ?? null) : null;
            if ($bsYear === null) {
                $rowErrors[] = 'bs_year must be a valid BS year';
            }

            $adDate = $bsDate !== '' ? BikramSambat::parseDate($bsDate) : null;
            $dateParts = $adDate !== null ? BikramSambat::fromAd($adDate) : null;
            if ($adDate === null || $dateParts === null || $bsYear === null || $dateParts['year'] !== $bsYear) {
                $rowErrors[] = 'bs_date must be valid and belong to the supplied bs_year (use BS YYYY-MM-DD or a Nepali month date)';
            }

            if (! in_array($holidayType, ['public', 'province', 'female_only', 'optional'], true)) {
                $rowErrors[] = 'holiday_type must be public, province, female_only, or optional';
            }

            if (mb_strlen($description) > 500) {
                $rowErrors[] = 'description must be at most 500 characters';
            }

            $isActive = true;
            if (array_key_exists('is_active', $row) && $row['is_active'] !== '' && $row['is_active'] !== null) {
                $parsedIsActive = is_scalar($row['is_active'])
                    ? filter_var($row['is_active'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
                    : null;
                if ($parsedIsActive === null) {
                    $rowErrors[] = 'is_active must be true/false or 1/0';
                } else {
                    $isActive = $parsedIsActive;
                }
            }

            if ($rowErrors !== []) {
                foreach ($rowErrors as $rowError) {
                    $errors[] = "Row {$rowNumber}: {$rowError}.";
                }

                continue;
            }

            $validatedRows[] = [
                'title' => $title,
                'bs_year' => $bsYear,
                'bs_date' => $bsDate,
                'ad_date' => $adDate->toDateString(),
                'holiday_type' => $holidayType,
                'description' => $description !== '' ? $description : null,
                'is_active' => $isActive,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'holiday_file' => $errors,
            ]);
        }

        return $validatedRows;
    }

    private function redirectToPublicHolidays(Request $request): RedirectResponse
    {
        $filter = (string) $request->input('list_bs_year', 'all');
        $parameters = in_array($filter, ['2083', '2084'], true) ? ['bs_year' => $filter] : [];

        return redirect()->route('setup.public-holidays', $parameters);
    }

    private function resolvePublicHolidayDate(string $bsDate, int $bsYear): CarbonImmutable
    {
        $adDate = BikramSambat::parseDate($bsDate);
        $parsedBsDate = $adDate !== null ? BikramSambat::fromAd($adDate) : null;

        if ($adDate === null || $parsedBsDate === null || $parsedBsDate['year'] !== $bsYear) {
            throw ValidationException::withMessages([
                'bs_date' => 'Enter a valid Bikram Sambat date in the selected year.',
            ]);
        }

        return $adDate;
    }

    /** Store a new work shift. */
    public function storeShift(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'grace_in_minutes' => ['nullable', 'integer', 'min:0'],
            'grace_out_minutes' => ['nullable', 'integer', 'min:0'],
            'overtime_after_minutes' => ['nullable', 'integer', 'min:0'],
        ]);

        Shift::query()->create([
            'name' => trim($validated['name']),
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'grace_in_minutes' => $validated['grace_in_minutes'] ?? 15,
            'grace_out_minutes' => $validated['grace_out_minutes'] ?? 10,
            'overtime_after_minutes' => $validated['overtime_after_minutes'] ?? 30,
        ]);

        return redirect()
            ->route('setup.index')
            ->with('status', "Shift '{$validated['name']}' created.");
    }

    /** Update an existing work shift. */
    public function updateShift(Request $request, Shift $shift): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'grace_in_minutes' => ['nullable', 'integer', 'min:0'],
            'grace_out_minutes' => ['nullable', 'integer', 'min:0'],
            'overtime_after_minutes' => ['nullable', 'integer', 'min:0'],
        ]);

        $shift->update([
            'name' => trim($validated['name']),
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'grace_in_minutes' => $validated['grace_in_minutes'] ?? $shift->grace_in_minutes,
            'grace_out_minutes' => $validated['grace_out_minutes'] ?? $shift->grace_out_minutes,
            'overtime_after_minutes' => $validated['overtime_after_minutes'] ?? $shift->overtime_after_minutes,
        ]);

        return redirect()
            ->route('setup.index')
            ->with('status', "Shift '{$shift->name}' updated.");
    }

    /** Delete a shift if unused by employees. */
    public function destroyShift(Shift $shift): RedirectResponse
    {
        if ($shift->employees()->exists()) {
            return redirect()
                ->route('setup.index')
                ->withErrors(['shift' => "Cannot delete '{$shift->name}' because employees are assigned to it."]);
        }

        $name = $shift->name;
        $shift->delete();

        return redirect()
            ->route('setup.index')
            ->with('status', "Shift '{$name}' deleted.");
    }
}
