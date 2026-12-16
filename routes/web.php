<?php

declare(strict_types=1);

use App\Http\Controllers\AdmsPushController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\MasterSetupController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/recalculate', [DashboardController::class, 'recalculatePastLogs'])->name('dashboard.recalculate');

    Route::get('/devices', [DeviceController::class, 'index'])->name('devices.index');
    Route::post('/devices/{device}/command', [DeviceController::class, 'sendCommand'])->name('devices.command');

    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::patch('/employees/{employee}/toggle-status', [EmployeeController::class, 'toggleStatus'])->name('employees.toggle-status');

    Route::get('/attendance/daily', [AttendanceController::class, 'daily'])->name('attendance.daily');
    Route::get('/attendance/daily/print', [AttendanceController::class, 'dailyPrint'])->name('attendance.daily.print');
    Route::get('/attendance/export', [AttendanceController::class, 'exportCsv'])->name('attendance.export');
    Route::get('/attendance/edit/{dailyAttendance}', [AttendanceController::class, 'edit'])->name('attendance.edit');
    Route::put('/attendance/{dailyAttendance}', [AttendanceController::class, 'update'])->name('attendance.update');
    Route::get('/attendance/create', [AttendanceController::class, 'create'])->name('attendance.create');
    Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
    Route::get('/attendance/csv-template', [AttendanceController::class, 'csvTemplate'])->name('attendance.csv-template');
    Route::post('/attendance/import-csv', [AttendanceController::class, 'importCsv'])->name('attendance.import-csv');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/print', [ReportController::class, 'print'])->name('reports.print');
    Route::get('/reports/export-csv', [ReportController::class, 'exportCsv'])->name('reports.export-csv');
    Route::get('/reports/export-pdf', [ReportController::class, 'exportPdf'])->name('reports.export-pdf');

    Route::get('/leaves', [LeaveRequestController::class, 'index'])->name('leaves.index');
    Route::post('/leaves', [LeaveRequestController::class, 'store'])->name('leaves.store');
    Route::post('/leaves/{leaveRequest}/approve', [LeaveRequestController::class, 'approve'])->name('leaves.approve');
    Route::post('/leaves/{leaveRequest}/reject', [LeaveRequestController::class, 'reject'])->name('leaves.reject');

    Route::get('/setup', [MasterSetupController::class, 'index'])->name('setup.index');
    Route::put('/setup/office', [MasterSetupController::class, 'updateOffice'])->name('setup.office.update');
    Route::post('/setup/departments', [MasterSetupController::class, 'storeDepartment'])->name('setup.departments.store');
    Route::put('/setup/departments/{department}', [MasterSetupController::class, 'updateDepartment'])->name('setup.departments.update');
    Route::delete('/setup/departments/{department}', [MasterSetupController::class, 'destroyDepartment'])->name('setup.departments.destroy');
    Route::post('/setup/designations', [MasterSetupController::class, 'storeDesignation'])->name('setup.designations.store');
    Route::put('/setup/designations/{designation}', [MasterSetupController::class, 'updateDesignation'])->name('setup.designations.update');
    Route::delete('/setup/designations/{designation}', [MasterSetupController::class, 'destroyDesignation'])->name('setup.designations.destroy');
    Route::post('/setup/leave-categories', [MasterSetupController::class, 'storeLeaveCategory'])->name('setup.leave-categories.store');
    Route::put('/setup/leave-categories/{leaveCategory}', [MasterSetupController::class, 'updateLeaveCategory'])->name('setup.leave-categories.update');
    Route::delete('/setup/leave-categories/{leaveCategory}', [MasterSetupController::class, 'destroyLeaveCategory'])->name('setup.leave-categories.destroy');

    Route::get('/setup/public-holidays', [MasterSetupController::class, 'publicHolidays'])->name('setup.public-holidays');
    Route::get('/setup/public-holidays/template', [MasterSetupController::class, 'publicHolidayTemplate'])->name('setup.public-holidays.template');
    Route::post('/setup/public-holidays/import', [MasterSetupController::class, 'importPublicHolidays'])->name('setup.public-holidays.import');
    Route::post('/setup/public-holidays', [MasterSetupController::class, 'storePublicHoliday'])->name('setup.public-holidays.store');
    Route::patch('/setup/public-holidays/{publicHoliday}/active', [MasterSetupController::class, 'togglePublicHoliday'])->name('setup.public-holidays.toggle');
    Route::put('/setup/public-holidays/{publicHoliday}', [MasterSetupController::class, 'updatePublicHoliday'])->name('setup.public-holidays.update');
    Route::delete('/setup/public-holidays/{publicHoliday}', [MasterSetupController::class, 'destroyPublicHoliday'])->name('setup.public-holidays.destroy');

    Route::post('/setup/shifts', [MasterSetupController::class, 'storeShift'])->name('setup.shifts.store');
    Route::put('/setup/shifts/{shift}', [MasterSetupController::class, 'updateShift'])->name('setup.shifts.update');
    Route::delete('/setup/shifts/{shift}', [MasterSetupController::class, 'destroyShift'])->name('setup.shifts.destroy');

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::prefix('iclock')->group(function (): void {
    Route::match(['get', 'post'], '/cdata', [AdmsPushController::class, 'cdata'])->name('iclock.cdata');
    Route::get('/getrequest', [AdmsPushController::class, 'getRequest'])->name('iclock.getrequest');
    Route::post('/devicecmd', [AdmsPushController::class, 'deviceCmd'])->name('iclock.devicecmd');
});
