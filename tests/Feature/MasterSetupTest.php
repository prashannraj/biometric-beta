<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Shift;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterSetupTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(DatabaseSeeder::class);

        return User::query()->where('email', 'admin@biotime.local')->firstOrFail();
    }

    public function test_master_setup_page_lists_work_shifts_section(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get('/setup')
            ->assertOk()
            ->assertSee('Work Shifts')
            ->assertSee('Add Shift')
            ->assertSee('Day Shift');
    }

    public function test_office_settings_section_renders_cleanly_without_escaped_quote_artifacts(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get('/setup');

        $response->assertOk()
            ->assertSee('Office Settings')
            ->assertSee('Branding &amp; Logo / Thumbnail', false)
            ->assertSee('Organization Details')
            ->assertSee('Weekend &amp; Overtime Rules', false)
            ->assertSee('Saturday is a weekend')
            ->assertSee('Sunday is a weekend (for NGOs / 2-day weekend)')
            ->assertSee('Count holiday/weekend work as overtime')
            ->assertSee('Save Office Profile')
            ->assertSee('Departments')
            ->assertDontSee('\"', false);

        $this->actingAs($admin)->put('/setup/office', [
            'office_name' => 'Test NGO Office',
            'address' => 'Kathmandu, Nepal',
            'phone' => '01-5550000',
            'email' => 'info@testngo.org',
            'saturday_off' => '1',
            'sunday_off' => '1',
            'holiday_work_as_overtime' => '1',
        ])->assertRedirect(route('setup.index'));

        $this->assertDatabaseHas('office_settings', [
            'office_name' => 'Test NGO Office',
            'saturday_off' => 1,
            'sunday_off' => 1,
            'holiday_work_as_overtime' => 1,
        ]);
    }

    public function test_admin_can_create_a_new_shift(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/setup/shifts', [
            'name' => 'Night Shift',
            'start_time' => '21:00',
            'end_time' => '05:00',
            'grace_in_minutes' => 20,
            'grace_out_minutes' => 5,
            'overtime_after_minutes' => 45,
        ])->assertRedirect(route('setup.index'));

        $this->assertDatabaseHas('shifts', [
            'name' => 'Night Shift',
            'start_time' => '21:00',
            'end_time' => '05:00',
            'grace_in_minutes' => 20,
            'grace_out_minutes' => 5,
            'overtime_after_minutes' => 45,
        ]);
    }

    public function test_admin_can_update_an_existing_shift(): void
    {
        $admin = $this->admin();
        $shift = Shift::query()->where('name', 'Day Shift')->firstOrFail();

        $this->actingAs($admin)->put("/setup/shifts/{$shift->id}", [
            'name' => 'Day Shift (Revised)',
            'start_time' => '10:00',
            'end_time' => '18:00',
            'grace_in_minutes' => 5,
            'grace_out_minutes' => 5,
            'overtime_after_minutes' => 15,
        ])->assertRedirect(route('setup.index'));

        $this->assertDatabaseHas('shifts', [
            'id' => $shift->id,
            'name' => 'Day Shift (Revised)',
            'start_time' => '10:00',
            'end_time' => '18:00',
            'grace_in_minutes' => 5,
            'grace_out_minutes' => 5,
            'overtime_after_minutes' => 15,
        ]);
    }

    public function test_shift_creation_validates_required_fields(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/setup/shifts', ['name' => '', 'start_time' => '', 'end_time' => ''])
            ->assertSessionHasErrors(['name', 'start_time', 'end_time']);
    }

    public function test_employee_directory_exposes_english_and_nepali_name_fields(): void
    {
        $admin = $this->admin();

        $employee = Employee::query()->where('emp_pin', '1002')->firstOrFail();
        $employee->update([
            'full_name_en' => 'Sita Thapa',
            'full_name_ne' => 'सीता थापा',
            'full_name' => 'Sita Thapa',
        ]);

        $this->actingAs($admin)
            ->get('/employees')
            ->assertOk()
            ->assertSee('Full Name (English)')
            ->assertSee('Full Name (नेपालीमा)')
            ->assertSee('name="full_name_en"', false)
            ->assertSee('name="full_name_ne"', false)
            ->assertSee('Sita Thapa')
            ->assertSee('सीता थापा');
    }

    public function test_employee_update_syncs_full_name_from_split_name_fields(): void
    {
        $admin = $this->admin();

        $employee = Employee::query()->where('emp_pin', '1001')->firstOrFail();

        $this->actingAs($admin)->put("/employees/{$employee->id}", [
            'emp_pin' => '1001',
            'full_name_en' => 'Aarav Sharma (Edited)',
            'full_name_ne' => 'आरव शर्मा',
        ])->assertRedirect();

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'full_name' => 'Aarav Sharma (Edited)',
            'full_name_en' => 'Aarav Sharma (Edited)',
            'full_name_ne' => 'आरव शर्मा',
        ]);
    }
}
