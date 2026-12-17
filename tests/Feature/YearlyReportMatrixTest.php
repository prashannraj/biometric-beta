<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveRequestStatus;
use App\Models\AttendanceLog;
use App\Models\DailyAttendance;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\LeaveCategory;
use App\Models\LeaveRequest;
use App\Models\PublicHoliday;
use App\Models\User;
use App\Support\BikramSambat;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class YearlyReportMatrixTest extends TestCase
{
    use RefreshDatabase;

    public function test_yearly_report_without_an_employee_renders_the_empty_state_for_a_bs_date_query(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'admin@biotime.local')->firstOrFail();

        $response = $this->actingAs($admin)
            ->get('/reports?mode=yearly&bs=2083-09-01&department_id=&search=');

        $response->assertOk()
            ->assertSee('२०८३')
            ->assertSee('name="year"', false)
            ->assertSee('value="2083" selected', false)
            ->assertSee('name="employee_id"', false)
            ->assertSee('-- कर्मचारी छान्नुहोस् --')
            ->assertSee('Select an employee to view the yearly attendance matrix.');
    }

    public function test_yearly_report_renders_12_month_by_32_day_annual_matrix_and_exports(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'admin@biotime.local')->firstOrFail();

        $designation = Designation::query()->create([
            'title' => 'IT Officer',
            'level' => 'L2',
        ]);

        $employee = Employee::query()->where('emp_pin', '1001')->firstOrFail();
        $employee->update([
            'sanket_number' => 'EMP-01',
            'full_name_ne' => 'आरव शर्मा',
            'designation_id' => $designation->id,
        ]);

        // Baisakh 2083 has 31 days -> day 32 should be disabled '—'
        $baisakh1 = BikramSambat::toAd(2083, 1, 1)->toDateString();
        $baisakh2 = BikramSambat::toAd(2083, 1, 2)->toDateString();
        $baisakh3 = BikramSambat::toAd(2083, 1, 3)->toDateString();
        $baisakh4 = BikramSambat::toAd(2083, 1, 4)->toDateString();

        DailyAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => $baisakh1,
            'first_in' => $baisakh1.' 09:30:00',
            'last_out' => $baisakh1.' 17:30:00',
            'worked_minutes' => 480,
            'status' => AttendanceStatus::Present,
        ]);

        AttendanceLog::query()->create([
            'device_sn' => 'TEST-DEV-01',
            'emp_pin' => $employee->emp_pin,
            'punch_time' => $baisakh2.' 09:45:00',
        ]);

        PublicHoliday::query()->create([
            'title' => 'New Year Holiday',
            'bs_year' => 2083,
            'bs_date' => '२०८३-०१-०३',
            'ad_date' => $baisakh3,
            'holiday_type' => 'public',
            'is_active' => true,
        ]);

        $leaveCategory = LeaveCategory::query()->firstOrCreate(
            ['code' => 'CL'],
            ['name' => 'Casual Leave', 'annual_quota' => 12, 'is_paid' => true, 'is_active' => true],
        );

        LeaveRequest::query()->create([
            'employee_id' => $employee->id,
            'leave_category_id' => $leaveCategory->id,
            'start_date' => $baisakh4,
            'end_date' => $baisakh4,
            'total_days' => 1,
            'reason' => 'Personal work',
            'status' => LeaveRequestStatus::Approved,
        ]);

        $response = $this->actingAs($admin)
            ->get('/reports?mode=yearly&year=2083&employee_id='.$employee->id);

        $response->assertOk()
            ->assertSee('२०८३ सालको आरव शर्मा (EMP-01 / 1001) को वार्षिक हाजिरी विवरण')
            ->assertSee('value="'.$employee->id.'" selected', false)
            ->assertSee('PIN: 1001')
            ->assertSee('Designation: IT Officer')
            ->assertSee('Department:')
            ->assertSee('बैशाख')
            ->assertSee('चैत')
            ->assertSee('३२')
            ->assertSee('सा.बि.')
            ->assertSee('हा')
            ->assertSee('अनु')
            ->assertSee('बिदा')
            ->assertSee('bs-cell-present')
            ->assertSee('bs-cell-absent')
            ->assertSee('bs-cell-weekly-off')
            ->assertSee('bs-cell-holiday')
            ->assertSee('Approved Leave', false)
            ->assertSee('print-color-adjust: exact');

        $printResponse = $this->actingAs($admin)
            ->get('/reports/print?mode=yearly&year=2083&employee_id='.$employee->id);

        $printResponse->assertOk()
            ->assertSee('वार्षिक हाजिरी प्रतिवेदन (Yearly Attendance Report)')
            ->assertSee('२०८३ सालको आरव शर्मा (EMP-01 / 1001) को वार्षिक हाजिरी विवरण')
            ->assertSee('बैशाख')
            ->assertSee('चैत');

        $pdfResponse = $this->actingAs($admin)
            ->get('/reports/export-pdf?mode=yearly&year=2083&employee_id='.$employee->id);

        $pdfResponse->assertOk();
        $this->assertStringStartsWith('%PDF', (string) $pdfResponse->getContent());

        $csvResponse = $this->actingAs($admin)
            ->get('/reports/export-csv?mode=yearly&year=2083&employee_id='.$employee->id);

        $csvResponse->assertOk();
        $csv = $csvResponse->streamedContent();
        $this->assertStringContainsString('बैशाख', $csv);
        $this->assertStringContainsString('चैत', $csv);
        $this->assertStringContainsString('सा.बि.', $csv);
        $this->assertStringContainsString('हा', $csv);
        $this->assertStringContainsString('अनु', $csv);
        $this->assertStringContainsString('बिदा', $csv);
    }
}
