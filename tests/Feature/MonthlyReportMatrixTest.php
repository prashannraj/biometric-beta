<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceLog;
use App\Models\DailyAttendance;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\OfficeSetting;
use App\Models\PublicHoliday;
use App\Models\User;
use App\Support\BikramSambat;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonthlyReportMatrixTest extends TestCase
{
    use RefreshDatabase;

    public function test_monthly_report_renders_bs_matrix_headers_exact_status_codes_and_legend(): void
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
            'designation_id' => $designation->id,
        ]);

        // Kartik 2083: 2083-07-01 is AD 2026-10-18 (Sunday)
        $day1Ad = BikramSambat::toAd(2083, 7, 1)->toDateString(); // १ आइत (Present via DailyAttendance)
        $day2Ad = BikramSambat::toAd(2083, 7, 2)->toDateString(); // २ सोम (Present via AttendanceLog)
        $day3Ad = BikramSambat::toAd(2083, 7, 3)->toDateString(); // ३ मंगल (Public Holiday)
        $day7Ad = BikramSambat::toAd(2083, 7, 7)->toDateString(); // ७ शनि (Weekly Off)

        DailyAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => $day1Ad,
            'first_in' => $day1Ad.' 09:30:00',
            'last_out' => $day1Ad.' 17:30:00',
            'worked_minutes' => 480,
            'status' => AttendanceStatus::Present,
        ]);

        AttendanceLog::query()->create([
            'device_sn' => 'TEST-DEV-01',
            'emp_pin' => $employee->emp_pin,
            'punch_time' => $day2Ad.' 09:45:00',
        ]);

        PublicHoliday::query()->create([
            'title' => 'Festival Holiday',
            'bs_year' => 2083,
            'bs_date' => '२०८३-०७-०३',
            'ad_date' => $day3Ad,
            'holiday_type' => 'public',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get('/reports?mode=monthly&bs_year=2083&bs_month=7');

        $response->assertOk()
            // Combined Nepali day + short weekday headers
            ->assertSee('१ आइत')
            ->assertSee('२ सोम')
            ->assertSee('३ मंगल')
            ->assertSee('७ शनि')
            ->assertSee('३० सोम')
            // Employee left columns
            ->assertSee('EMP-01 / 1001')
            ->assertSee('Aarav Sharma')
            ->assertSee('IT Officer')
            // Exact status codes and CSS color classes
            ->assertSee('सा.बि.')
            ->assertSee('हा')
            ->assertSee('अनु')
            ->assertSee('बिदा')
            ->assertSee('bs-cell-present')
            ->assertSee('bs-cell-absent')
            ->assertSee('bs-cell-weekly-off')
            ->assertSee('bs-cell-holiday')
            ->assertSee('print-color-adjust: exact')
            // Holiday summary and legend
            ->assertSee('Festival Holiday')
            ->assertSee('Present (हाजिर)')
            ->assertSee('Absent (अनुपस्थित)')
            ->assertSee('Weekly Off (साप्ताहिक बिदा)')
            ->assertSee('Public Holiday (सार्वजनिक बिदा)')
            // Action buttons
            ->assertSee('Print View')
            ->assertSee('Export CSV')
            ->assertSee('Export PDF');

        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/title="१ आइत — Present \(हाजिर\)"\s*>हा<\/td>/', $html);
        $this->assertMatchesRegularExpression('/title="२ सोम — Present \(हाजिर\)"\s*>हा<\/td>/', $html);
        $this->assertMatchesRegularExpression('/title="३ मंगल — Festival Holiday"\s*>बिदा<\/td>/', $html);
        $this->assertMatchesRegularExpression('/title="७ शनि — Weekly Off \(साप्ताहिक बिदा\)"\s*>सा\.बि\.<\/td>/', $html);
        $this->assertMatchesRegularExpression('/title="४ बुध — Absent \(अनुपस्थित\)"\s*>अनु<\/td>/', $html);
        // Verify day 7 is not null (ensures variable used cleanly)
        $this->assertNotEmpty($day7Ad);
    }

    public function test_monthly_print_view_and_exports_render_matrix_and_configured_sunday_off(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'admin@biotime.local')->firstOrFail();

        $office = OfficeSetting::query()->first();
        if ($office === null) {
            OfficeSetting::query()->create([
                'office_name' => 'Test NGO Office',
                'address' => 'Kathmandu',
                'saturday_off' => true,
                'sunday_off' => true,
            ]);
        } else {
            $office->update([
                'saturday_off' => true,
                'sunday_off' => true,
            ]);
        }

        $employee = Employee::query()->where('emp_pin', '1001')->firstOrFail();

        // In Kartik 2083, day 1 (१ आइत) is Sunday -> should now be Weekly Off (सा.बि.)
        $day2Ad = BikramSambat::toAd(2083, 7, 2)->toDateString(); // २ सोम
        DailyAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => $day2Ad,
            'first_in' => $day2Ad.' 09:15:00',
            'last_out' => $day2Ad.' 17:15:00',
            'worked_minutes' => 480,
            'status' => AttendanceStatus::Present,
        ]);

        $printResponse = $this->actingAs($admin)
            ->get('/reports/print?mode=monthly&bs_year=2083&bs_month=7');

        $printResponse->assertOk()
            ->assertSee('Back / Cancel')
            ->assertSee('Export CSV')
            ->assertSee('Export PDF')
            ->assertSee('window.print()')
            ->assertSee('सा.बि.')
            ->assertSee('हा')
            ->assertSee('अनु')
            ->assertSee('बिदा')
            ->assertSee('१ आइत')
            ->assertSee('Prepared By (तयार गर्ने)')
            ->assertSee('Approved By (स्वीकृत गर्ने)');

        $printHtml = $printResponse->getContent();
        $this->assertMatchesRegularExpression('/title="१ आइत — Weekly Off \(साप्ताहिक बिदा\)"\s*>सा\.बि\.<\/td>/', $printHtml);
        $this->assertMatchesRegularExpression('/title="२ सोम — Present \(हाजिर\)"\s*>हा<\/td>/', $printHtml);

        $pdfResponse = $this->actingAs($admin)
            ->get('/reports/export-pdf?mode=monthly&bs_year=2083&bs_month=7');

        $pdfResponse->assertOk();
        $this->assertStringStartsWith('%PDF', (string) $pdfResponse->getContent());

        $csvResponse = $this->actingAs($admin)
            ->get('/reports/export-csv?mode=monthly&bs_year=2083&bs_month=7');

        $csvResponse->assertOk();
        $csv = $csvResponse->streamedContent();
        $this->assertStringContainsString('१ आइत', $csv);
        $this->assertStringContainsString('सा.बि.', $csv);
        $this->assertStringContainsString('हा', $csv);
        $this->assertStringContainsString('अनु', $csv);
    }
}
