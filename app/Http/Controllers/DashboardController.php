<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\DeviceCommandStatus;
use App\Enums\LeaveRequestStatus;
use App\Models\AttendanceLog;
use App\Models\DailyAttendance;
use App\Models\Device;
use App\Models\DeviceCommand;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Services\AttendanceCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly AttendanceCalculatorService $attendanceCalculator,
    ) {}

    /**
     * Display the BioTime Pro Cloud enterprise admin dashboard.
     */
    public function index(Request $request): View
    {
        $todayString = today()->toDateString();

        $devices = Device::query()
            ->orderByDesc('last_heartbeat_at')
            ->orderBy('serial_number')
            ->get();

        $activeEmployeesCount = Employee::query()->active()->count();
        $presentTodayCount = DailyAttendance::query()
            ->whereDate('attendance_date', $todayString)
            ->whereIn('status', [
                AttendanceStatus::Present,
                AttendanceStatus::HolidayPresent,
                AttendanceStatus::HolidayPresentIncomplete,
            ])
            ->count();
        $lateTodayCount = DailyAttendance::query()
            ->whereDate('attendance_date', $todayString)
            ->where('status', AttendanceStatus::Late)
            ->count();
        $onLeaveTodayCount = DailyAttendance::query()
            ->whereDate('attendance_date', $todayString)
            ->where('status', AttendanceStatus::Leave)
            ->count();
        $explicitAbsentTodayCount = DailyAttendance::query()
            ->whereDate('attendance_date', $todayString)
            ->where('status', AttendanceStatus::Absent)
            ->count();

        $absentTodayCount = max(
            $explicitAbsentTodayCount,
            max(0, $activeEmployeesCount - $presentTodayCount - $lateTodayCount - $onLeaveTodayCount)
        );

        return view('dashboard', [
            'kpis' => [
                'total_active_employees' => $activeEmployeesCount,
                'present_today' => $presentTodayCount,
                'late_today' => $lateTodayCount,
                'on_leave_today' => $onLeaveTodayCount,
                'absent_today' => $absentTodayCount,
                'online_devices' => $devices->where('is_online', true)->count(),
                'total_devices' => $devices->count(),
                'pending_commands' => DeviceCommand::query()
                    ->where('status', DeviceCommandStatus::Pending)
                    ->count(),
                'pending_leaves' => LeaveRequest::query()
                    ->where('status', LeaveRequestStatus::Pending)
                    ->count(),
            ],
            'devices' => $devices,
            'dailyAttendances' => DailyAttendance::query()
                ->with(['employee.department', 'employee.designation', 'employee.shift'])
                ->whereDate('attendance_date', $todayString)
                ->orderBy('first_in')
                ->orderBy('employee_id')
                ->get(),
            'attendanceLogs' => AttendanceLog::query()
                ->with(['employee', 'device'])
                ->orderByDesc('punch_time')
                ->orderByDesc('id')
                ->limit(15)
                ->get(),
            'employees' => Employee::query()
                ->with(['department', 'designation', 'shift'])
                ->orderBy('emp_pin')
                ->get(),
        ]);
    }

    /**
     * Recalculate all raw punch logs that match registered employees.
     */
    public function recalculatePastLogs(): RedirectResponse
    {
        $recalculatedCount = $this->attendanceCalculator->recalculateAllUnassigned();

        return redirect()
            ->back(fallback: route('dashboard'))
            ->with('status', "Recalculated {$recalculatedCount} existing attendance day(s) from punch logs and daily records.");
    }
}
