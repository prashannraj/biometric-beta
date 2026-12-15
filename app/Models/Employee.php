<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'emp_pin',
    'sanket_number',
    'full_name',
    'full_name_en',
    'full_name_ne',
    'gender',
    'email',
    'phone',
    'department_id',
    'designation_id',
    'shift_id',
    'card_number',
    'privilege',
    'is_active',
])]
class Employee extends Model
{
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'privilege' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the full name with Nepali fallback for display.
     */
    public function getDisplayNameAttribute(): string
    {
        return (string) ($this->attributes['full_name_ne']
            ?: $this->attributes['full_name_en']
            ?: $this->attributes['full_name']
            ?: '');
    }

    /**
     * Get the full name in English, falling back to the legacy synced full_name.
     */
    public function getFullNameEnAttribute(?string $value): ?string
    {
        return $value ?: ($this->attributes['full_name'] ?? null);
    }

    /**
     * Get the full name in Nepali.
     */
    public function getFullNameNeAttribute(?string $value): ?string
    {
        return $value ?: null;
    }

    /**
     * Scope a query to only include active employees.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the department that the employee belongs to.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Get the designation/post assigned to the employee.
     */
    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    /**
     * Get the shift assigned to the employee.
     */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    /**
     * Get the leave requests submitted for this employee.
     */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /**
     * Get the raw attendance punch logs for this employee.
     */
    public function attendanceLogs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class, 'emp_pin', 'emp_pin');
    }

    /**
     * Get the daily attendance records for this employee.
     */
    public function dailyAttendances(): HasMany
    {
        return $this->hasMany(DailyAttendance::class);
    }
}
