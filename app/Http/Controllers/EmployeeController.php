<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Shift;
use App\Services\AttendanceCalculatorService;
use App\Services\DeviceSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __construct(
        private readonly AttendanceCalculatorService $attendanceCalculator,
        private readonly DeviceSyncService $deviceSync,
    ) {}

    /**
     * Display employee directory with search, filters, and CRUD forms.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $departmentId = $request->query('department_id');
        $statusFilter = trim((string) $request->query('status', ''));

        $query = Employee::query()
            ->with(['department', 'designation', 'shift'])
            ->orderBy('emp_pin');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('full_name_en', 'like', "%{$search}%")
                    ->orWhere('full_name_ne', 'like', "%{$search}%")
                    ->orWhere('emp_pin', 'like', "%{$search}%")
                    ->orWhere('sanket_number', 'like', "%{$search}%");
            });
        }

        if (is_numeric($departmentId)) {
            $query->where('department_id', (int) $departmentId);
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        return view('employees.index', [
            'employees' => $query->get(),
            'departments' => Department::query()->orderBy('name')->get(),
            'designations' => Designation::query()->orderBy('title')->get(),
            'shifts' => Shift::query()->orderBy('name')->get(),
            'search' => $search,
            'selectedDepartmentId' => is_numeric($departmentId) ? (int) $departmentId : null,
            'selectedStatus' => $statusFilter,
        ]);
    }

    /**
     * Store a new employee, recalculate past unassigned logs, and sync to all devices.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateEmployee($request);

        [$employee, $recalculatedDays, $queuedDevices] = DB::transaction(function () use ($request, $validated): array {
            $names = $this->resolveNames($validated);

            $employee = Employee::query()->create([
                'emp_pin' => trim($validated['emp_pin']),
                'sanket_number' => $this->nullableTrim($validated['sanket_number'] ?? null),
                'full_name' => $names['full_name'],
                'full_name_en' => $names['full_name_en'],
                'full_name_ne' => $names['full_name_ne'],
                'gender' => $validated['gender'] ?? null,
                'email' => $this->nullableTrim($validated['email'] ?? null),
                'phone' => $this->nullableTrim($validated['phone'] ?? null),
                'department_id' => $validated['department_id'] ?? null,
                'designation_id' => $validated['designation_id'] ?? null,
                'shift_id' => $validated['shift_id'] ?? null,
                'card_number' => $this->nullableTrim($validated['card_number'] ?? null),
                'privilege' => (int) ($validated['privilege'] ?? 0),
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            ]);

            $recalculated = $this->attendanceCalculator->recalculateAllForEmployee($employee);
            $queued = $this->deviceSync->syncEmployeeToAllDevices($employee);

            return [$employee, $recalculated, $queued];
        });

        return redirect()
            ->back(fallback: route('dashboard'))
            ->with('status', "Employee {$employee->full_name} (PIN {$employee->emp_pin}) saved, {$recalculatedDays} past log day(s) recalculated, synced to {$queuedDevices} device(s).");
    }

    /**
     * Update an existing employee, recalculate if PIN/shift changed, and sync to devices.
     */
    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $this->validateEmployee($request, $employee);

        $originalPin = $employee->emp_pin;
        $originalShiftId = $employee->shift_id;
        $originalGender = $employee->gender;

        [$recalculatedDays, $queuedDevices] = DB::transaction(function () use ($request, $employee, $validated, $originalPin, $originalShiftId, $originalGender): array {
            $names = $this->resolveNames($validated);

            $employee->update([
                'emp_pin' => trim($validated['emp_pin']),
                'sanket_number' => $this->nullableTrim($validated['sanket_number'] ?? null),
                'full_name' => $names['full_name'],
                'full_name_en' => $names['full_name_en'],
                'full_name_ne' => $names['full_name_ne'],
                'gender' => $validated['gender'] ?? null,
                'email' => $this->nullableTrim($validated['email'] ?? null),
                'phone' => $this->nullableTrim($validated['phone'] ?? null),
                'department_id' => $validated['department_id'] ?? null,
                'designation_id' => $validated['designation_id'] ?? null,
                'shift_id' => $validated['shift_id'] ?? null,
                'card_number' => $this->nullableTrim($validated['card_number'] ?? null),
                'privilege' => (int) ($validated['privilege'] ?? $employee->privilege),
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $employee->is_active,
            ]);

            $recalculated = 0;
            if ($originalPin !== $employee->emp_pin || $originalShiftId !== $employee->shift_id || $originalGender !== $employee->gender) {
                $recalculated = $this->attendanceCalculator->recalculateAllForEmployee($employee);
            }

            $queued = $this->deviceSync->syncEmployeeToAllDevices($employee);

            return [$recalculated, $queued];
        });

        $suffix = $recalculatedDays > 0 ? " {$recalculatedDays} attendance day(s) recalculated;" : '';

        return redirect()
            ->back(fallback: route('employees.index'))
            ->with('status', "Updated {$employee->full_name} (PIN {$employee->emp_pin}).{$suffix} Synced to {$queuedDevices} device(s).");
    }

    /**
     * Toggle an employee's Active/Inactive status and sync the change to connected devices.
     */
    public function toggleStatus(Employee $employee): RedirectResponse
    {
        $employee->is_active = ! $employee->is_active;
        $employee->save();

        $queuedDevices = $this->deviceSync->syncEmployeeToAllDevices($employee);
        $label = $employee->is_active ? 'Active' : 'Inactive';

        return redirect()
            ->back(fallback: route('employees.index'))
            ->with('status', "Employee {$employee->full_name} marked as {$label} and synced to {$queuedDevices} device(s).");
    }

    /**
     * Validate employee create/update payloads.
     *
     * @return array<string, mixed>
     */
    private function validateEmployee(Request $request, ?Employee $employee = null): array
    {
        return $request->validate([
            'emp_pin' => [
                'required',
                'string',
                'max:50',
                Rule::unique('employees', 'emp_pin')->ignore($employee?->id),
            ],
            'sanket_number' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('employees', 'sanket_number')->ignore($employee?->id),
            ],
            'full_name_en' => ['required', 'string', 'max:255'],
            'full_name_ne' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', 'in:female,male,other'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'designation_id' => ['nullable', 'integer', 'exists:designations,id'],
            'shift_id' => ['nullable', 'integer', 'exists:shifts,id'],
            'card_number' => ['nullable', 'string', 'max:50'],
            'privilege' => ['nullable', 'integer', 'min:0', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }

    private function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * Resolve the synced full_name together with the explicit English/Nepali name fields.
     *
     * @param  array<string, mixed>  $validated
     * @return array{full_name: string, full_name_en: ?string, full_name_ne: ?string}
     */
    private function resolveNames(array $validated): array
    {
        $fullNameEn = $this->nullableTrim($validated['full_name_en'] ?? null);
        $fullNameNe = $this->nullableTrim($validated['full_name_ne'] ?? null);

        return [
            'full_name' => $fullNameEn ?: (string) $fullNameNe,
            'full_name_en' => $fullNameEn,
            'full_name_ne' => $fullNameNe,
        ];
    }
}
