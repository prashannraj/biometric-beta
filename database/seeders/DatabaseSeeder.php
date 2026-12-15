<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@biotime.local'],
            [
                'name' => 'BioTime Admin',
                'role' => 'admin',
                'email_verified_at' => now(),
                'password' => 'Test123@',
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'superadmin@biotime.local'],
            [
                'name' => 'Super Administrator',
                'role' => 'super_admin',
                'email_verified_at' => now(),
                'password' => 'SuperAdmin@123',
            ]
        );

        $departments = [
            ['code' => 'ADMIN', 'name' => 'Administration'],
            ['code' => 'ENG', 'name' => 'Engineering'],
            ['code' => 'HR', 'name' => 'Human Resources'],
            ['code' => 'OPS', 'name' => 'Operations'],
        ];

        $departmentMap = [];
        foreach ($departments as $departmentData) {
            $department = Department::query()->updateOrCreate(
                ['code' => $departmentData['code']],
                ['name' => $departmentData['name']]
            );
            $departmentMap[$departmentData['code']] = $department;
        }

        $dayShift = Shift::query()->updateOrCreate(
            ['name' => 'Day Shift'],
            [
                'start_time' => '09:30:00',
                'end_time' => '17:30:00',
                'grace_in_minutes' => 15,
                'grace_out_minutes' => 10,
                'overtime_after_minutes' => 30,
            ]
        );

        $employees = [
            [
                'emp_pin' => '1001',
                'full_name' => 'Aarav Sharma',
                'full_name_en' => 'Aarav Sharma',
                'full_name_ne' => '',
                'gender' => 'male',
                'email' => 'aarav.sharma@biotime.local',
                'phone' => '+977-9800001001',
                'department_id' => $departmentMap['ENG']->id,
                'shift_id' => $dayShift->id,
                'card_number' => '0001001',
                'privilege' => 0,
                'is_active' => true,
            ],
            [
                'emp_pin' => '1002',
                'full_name' => 'Sita Thapa',
                'full_name_en' => 'Sita Thapa',
                'full_name_ne' => '',
                'gender' => 'female',
                'email' => 'sita.thapa@biotime.local',
                'phone' => '+977-9800001002',
                'department_id' => $departmentMap['HR']->id,
                'shift_id' => $dayShift->id,
                'card_number' => '0001002',
                'privilege' => 0,
                'is_active' => true,
            ],
        ];

        foreach ($employees as $employeeData) {
            Employee::query()->updateOrCreate(
                ['emp_pin' => $employeeData['emp_pin']],
                $employeeData
            );
        }
    }
}
