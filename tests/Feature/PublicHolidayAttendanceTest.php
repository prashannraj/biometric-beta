<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceLog;
use App\Models\DailyAttendance;
use App\Models\Employee;
use App\Models\OfficeSetting;
use App\Models\PublicHoliday;
use App\Models\User;
use App\Services\AttendanceCalculatorService;
use App\Services\AttendanceCalendarService;
use App\Support\BikramSambat;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PublicHoliday2083Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PublicHolidayAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_2083_holidays_seed_and_render_on_master_setup_page(): void
    {
        $this->seed(PublicHoliday2083Seeder::class);
        $this->seed(PublicHoliday2083Seeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(37, PublicHoliday::query()->where('bs_year', 2083)->count());

        $admin = User::query()->where('email', 'superadmin@biotime.local')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('setup.public-holidays'))
            ->assertOk()
            ->assertSee('Nepali New Year')
            ->assertSee('Holiday List (37)')
            ->assertSee('BS Year')
            ->assertSee('Download CSV Sample');
    }

    public function test_public_holidays_can_be_filtered_edited_toggled_and_deleted(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'superadmin@biotime.local')->firstOrFail();
        $holiday = $this->createHoliday('Old Holiday', '2026-12-08', 'public');
        PublicHoliday::query()->create([
            'title' => '2084 Holiday',
            'bs_year' => 2084,
            'bs_date' => '२०८४-०१-०१',
            'ad_date' => '2027-04-14',
            'holiday_type' => 'public',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('setup.public-holidays', ['bs_year' => '2083']))
            ->assertOk()
            ->assertSee('Old Holiday')
            ->assertDontSee('2084 Holiday');

        $this->actingAs($admin)
            ->put(route('setup.public-holidays.update', $holiday), [
                'title' => 'Updated Holiday',
                'bs_year' => 2083,
                'bs_date' => '2083-01-01',
                'holiday_type' => 'public',
                'description' => 'Updated description',
                'list_bs_year' => '2083',
            ])
            ->assertRedirect(route('setup.public-holidays', ['bs_year' => '2083']));

        $holiday->refresh();
        $this->assertSame('Updated Holiday', $holiday->title);

        $this->actingAs($admin)
            ->patch(route('setup.public-holidays.toggle', $holiday), ['list_bs_year' => '2083'])
            ->assertRedirect(route('setup.public-holidays', ['bs_year' => '2083']));
        $this->assertFalse($holiday->fresh()->is_active);

        $this->actingAs($admin)
            ->delete(route('setup.public-holidays.destroy', $holiday), ['list_bs_year' => '2083'])
            ->assertRedirect(route('setup.public-holidays', ['bs_year' => '2083']));
        $this->assertDatabaseMissing('public_holidays', ['id' => $holiday->id]);
    }

    public function test_public_holiday_import_accepts_csv_and_json_and_upserts_rows(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'superadmin@biotime.local')->firstOrFail();
        $json = json_encode([
            [
                'title' => 'Imported New Year',
                'bs_year' => 2083,
                'bs_date' => '२०८३-०१-०२',
                'holiday_type' => 'public',
                'is_active' => true,
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        foreach ([1, 2] as $_) {
            $this->actingAs($admin)
                ->post(route('setup.public-holidays.import'), [
                    'holiday_file' => UploadedFile::fake()->createWithContent('holidays.json', $json),
                ])
                ->assertRedirect(route('setup.public-holidays'));
        }

        $expectedDate = BikramSambat::toAd(2083, 1, 2)?->toDateString();
        $this->assertSame(1, PublicHoliday::query()->where('title', 'Imported New Year')->count());
        $this->assertDatabaseHas('public_holidays', [
            'title' => 'Imported New Year',
            'bs_year' => 2083,
            'ad_date' => $expectedDate.' 00:00:00',
        ]);

        $csv = implode("\r\n", [
            'title,bs_year,bs_date,holiday_type,description,is_active',
            'Imported CSV,2083,2083-01-03,province,Test import,1',
        ]);
        $this->actingAs($admin)
            ->post(route('setup.public-holidays.import'), [
                'holiday_file' => UploadedFile::fake()->createWithContent('holidays.csv', $csv),
            ])
            ->assertRedirect(route('setup.public-holidays'));

        $this->assertDatabaseHas('public_holidays', [
            'title' => 'Imported CSV',
            'holiday_type' => 'province',
            'description' => 'Test import',
        ]);
    }

    public function test_public_holiday_import_reports_invalid_bs_dates_by_row(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'superadmin@biotime.local')->firstOrFail();
        $json = json_encode([
            [
                'title' => 'Invalid Date',
                'bs_year' => 2083,
                'bs_date' => '२०८३-१३-४०',
                'holiday_type' => 'public',
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $this->actingAs($admin)
            ->from(route('setup.public-holidays'))
            ->post(route('setup.public-holidays.import'), [
                'holiday_file' => UploadedFile::fake()->createWithContent('invalid.json', $json),
            ])
            ->assertSessionHasErrors('holiday_file');

        $this->assertDatabaseMissing('public_holidays', ['title' => 'Invalid Date']);
    }

    public function test_recalculation_classifies_weekends_holidays_and_holiday_overtime(): void
    {
        OfficeSetting::query()->create([
            'office_name' => 'Test Office',
            'address' => 'Janakpur',
            'saturday_off' => true,
            'holiday_work_as_overtime' => true,
        ]);

        $femaleEmployee = $this->createEmployee('2001', 'female');
        $maleEmployee = $this->createEmployee('2002', 'male');

        $this->createHoliday('Public Saturday', '2026-12-05', 'public');
        $this->createHoliday('Province Sunday', '2026-12-06', 'province');
        $this->createHoliday("Women's Day", '2026-12-08', 'female_only');
        $this->assertDatabaseHas('public_holidays', [
            'ad_date' => '2026-12-05 00:00:00',
            'holiday_type' => 'public',
            'is_active' => true,
        ]);

        $calculator = app(AttendanceCalculatorService::class);

        $holiday = $calculator->recalculateForEmployeeAndDate($maleEmployee, '2026-12-05');
        $this->assertSame(AttendanceStatus::Holiday, $holiday?->status);

        $weekend = $calculator->recalculateForEmployeeAndDate($maleEmployee, '2026-12-12');
        $this->assertSame(AttendanceStatus::Weekend, $weekend?->status);
        $weekend?->update([
            'first_in' => '2026-12-12 09:00:00',
            'last_out' => '2026-12-12 17:00:00',
        ]);

        $weekend = $calculator->recalculateForEmployeeAndDate($maleEmployee, '2026-12-12');
        $this->assertSame(AttendanceStatus::HolidayPresent, $weekend?->status);
        $this->assertSame(0, $weekend?->late_minutes);
        $this->assertSame(0, $weekend?->early_leave_minutes);
        $this->assertSame(480, $weekend?->overtime_minutes);

        $weekend?->update([
            'first_in' => '2026-12-12 09:00:00',
            'last_out' => null,
        ]);
        $incompleteWeekend = $calculator->recalculateForEmployeeAndDate($maleEmployee, '2026-12-12');
        $this->assertSame(AttendanceStatus::HolidayPresentIncomplete, $incompleteWeekend?->status);
        $this->assertSame(0, $incompleteWeekend?->late_minutes);
        $this->assertSame(0, $incompleteWeekend?->early_leave_minutes);
        $this->assertSame(0, $incompleteWeekend?->overtime_minutes);

        $femaleHoliday = $calculator->recalculateForEmployeeAndDate($femaleEmployee, '2026-12-08');
        $maleHoliday = $calculator->recalculateForEmployeeAndDate($maleEmployee, '2026-12-08');
        $this->assertSame(AttendanceStatus::Holiday, $femaleHoliday?->status);
        $this->assertSame(AttendanceStatus::Absent, $maleHoliday?->status);

        $counts = app(AttendanceCalendarService::class)->countPeriod(
            $maleEmployee,
            '2026-12-05',
            '2026-12-07',
            app(AttendanceCalendarService::class)->activeHolidaysByDate('2026-12-05', '2026-12-07'),
            true,
        );

        $this->assertSame([
            'working_days' => 1,
            'weekend_days' => 1,
            'holiday_days' => 1,
        ], $counts);
    }

    public function test_daily_attendance_materializes_no_punch_weekend_rows(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = Employee::query()->where('emp_pin', '1001')->firstOrFail();

        $this->actingAs(User::query()->where('email', 'superadmin@biotime.local')->firstOrFail())
            ->get(route('attendance.daily', ['date' => '2026-12-05']))
            ->assertOk()
            ->assertSee('Weekend');

        $this->assertDatabaseHas('daily_attendances', [
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-05 00:00:00',
            'status' => AttendanceStatus::Weekend->value,
        ]);

        $this->createHoliday('Public Holiday Title', '2026-12-08', 'public');
        $this->actingAs(User::query()->where('email', 'superadmin@biotime.local')->firstOrFail())
            ->get(route('attendance.daily', ['date' => '2026-12-08']))
            ->assertOk()
            ->assertSee('Holiday — Public Holiday Title');
    }

    public function test_sunday_weekly_off_overtime_punch(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = Employee::query()->where('emp_pin', '1001')->firstOrFail();

        // Create office setting with Sunday weekly off (NGO/2-day weekend configuration)
        OfficeSetting::query()->create([
            'office_name' => 'Test NGO Office',
            'address' => 'Kathmandu',
            'saturday_off' => true,
            'sunday_off' => true,
            'holiday_work_as_overtime' => true,
        ]);

        // Punch in on Sunday with a full shift (with holiday_work_as_overtime enabled)
        $this->createAttendanceLog($employee->emp_pin, '2026-12-08 09:00:00');
        $this->createAttendanceLog($employee->emp_pin, '2026-12-08 17:00:00');

        $this->actingAs(User::query()->where('email', 'superadmin@biotime.local')->firstOrFail())
            ->get(route('attendance.daily', ['date' => '2026-12-08']))
            ->assertOk();

        $daily = DailyAttendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', '2026-12-08')
            ->first();

        $this->assertNotNull($daily);
        $this->assertSame(AttendanceStatus::HolidayPresent->value, $daily->status);
        $this->assertSame(0, $daily->late_minutes);
        $this->assertSame(0, $daily->early_leave_minutes);
        $this->assertSame(480, $daily->worked_minutes);
        $this->assertSame(480, $daily->overtime_minutes);
    }

    public function test_report_exports_working_weekend_holiday_and_holiday_present_counts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $employee = Employee::query()->where('emp_pin', '1001')->firstOrFail();
        $admin = User::query()->where('email', 'admin@biotime.local')->firstOrFail();

        $this->createHoliday('Saturday Holiday', '2026-12-05', 'public');
        $this->createHoliday('Sunday Holiday', '2026-12-06', 'province');
        DailyAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-05',
            'first_in' => '2026-12-05 09:00:00',
            'last_out' => '2026-12-05 17:00:00',
            'worked_minutes' => 480,
            'overtime_minutes' => 480,
            'status' => AttendanceStatus::HolidayPresent,
        ]);
        DailyAttendance::query()->create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-12-06',
            'first_in' => '2026-12-06 09:00:00',
            'last_out' => null,
            'worked_minutes' => 0,
            'overtime_minutes' => 0,
            'status' => AttendanceStatus::HolidayPresentIncomplete,
        ]);

        $csv = $this->actingAs($admin)
            ->get('/reports/export-csv?mode=custom&start_date=2026-12-05&end_date=2026-12-07')
            ->streamedContent();
        $rows = array_map('str_getcsv', explode("\n", substr($csv, 3)));
        $headers = $rows[2];
        $employeeRow = collect($rows)->first(static fn (array $row): bool => ($row[1] ?? null) === '1001');

        $this->assertIsArray($employeeRow);
        $this->assertSame('1', $employeeRow[array_search('Working Days', $headers, true)]);
        $this->assertSame('1', $employeeRow[array_search('Weekend Days', $headers, true)]);
        $this->assertSame('1', $employeeRow[array_search('Holiday Days', $headers, true)]);
        $this->assertSame('2', $employeeRow[array_search('Holiday Present Days', $headers, true)]);
        $this->assertSame('480', $employeeRow[array_search('Total OT Mins', $headers, true)]);
    }

    private function createEmployee(string $pin, string $gender): Employee
    {
        return Employee::query()->create([
            'emp_pin' => $pin,
            'full_name' => "Employee {$pin}",
            'gender' => $gender,
            'is_active' => true,
        ]);
    }

    private function createHoliday(string $title, string $date, string $type): PublicHoliday
    {
        return PublicHoliday::query()->create([
            'title' => $title,
            'bs_year' => 2083,
            'bs_date' => '2083-01-01',
            'ad_date' => $date,
            'holiday_type' => $type,
            'is_active' => true,
        ]);
    }

    private function createAttendanceLog(string $empPin, string $punchTime): void
    {
        AttendanceLog::query()->create([
            'emp_pin' => $empPin,
            'punch_time' => $punchTime,
        ]);
    }
}
