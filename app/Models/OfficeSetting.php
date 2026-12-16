<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

#[Fillable([
    'office_name',
    'address',
    'phone',
    'email',
    'logo_path',
    'thumbnail_path',
    'saturday_off',
    'holiday_work_as_overtime',
    'sunday_off',
]),]
class OfficeSetting extends Model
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
            'saturday_off' => 'boolean',
            'holiday_work_as_overtime' => 'boolean',
            'sunday_off' => 'boolean',
        ];
    }

    /**
     * Retrieve the active office profile or a default instance when unseeded.
     */
    public static function current(): self
    {
        try {
            if (Schema::hasTable('office_settings')) {
                $existing = self::query()->first();
                if ($existing !== null) {
                    return $existing;
                }
            }
        } catch (Throwable) {
            // Fallback gracefully during CLI bootstrap or pre-migration runs.
        }

        return new self([
            'office_name' => config('app.name', 'BioTime Pro Cloud'),
            'address' => 'Janakpur, Nepal',
            'phone' => null,
            'email' => null,
            'saturday_off' => true,
            'sunday_off' => false,
            'holiday_work_as_overtime' => true,
        ]);
    }

    /** Get the public URL for the office logo (logo_path). */
    public function logoUrl(): ?string
    {
        if ($this->logo_path === null || $this->logo_path === '') {
            return null;
        }

        return asset('storage/' . $this->logo_path);
    }

    /** Get the public URL for the office thumbnail (thumbnail_path). */
    public function thumbnailUrl(): ?string
    {
        if ($this->thumbnail_path === null || $this->thumbnail_path === '') {
            return null;
        }

        return asset('storage/' . $this->thumbnail_path);
    }

    /** Get the weekly off days as a JSON array. */
    public function getWeeklyOffDaysAttribute(): array
    {
        $days = $this->weekly_off_days ?? [];
        if (! empty($days)) {
            return array_map('strtolower', $days);
        }

        // Derive from individual booleans for backward compatibility
        $result = [];
        if ($this->saturday_off) {
            $result[] = 'saturday';
        }
        if ($this->sunday_off) {
            $result[] = 'sunday';
        }
        return empty($result) ? ['saturday'] : $result;
    }

    /** Mutator for weekly_off_days */
    public function setWeeklyOffDaysAttribute(?array $value): void
    {
        $this->attributes['weekly_off_days'] = $value ?? [];
    }

    /** Check if a specific day is a weekly off day. */
    public function isWeeklyOffDay(string $day): bool
    {
        $day = strtolower($day);
        $days = $this->getWeeklyOffDaysAttribute();
        return in_array($day, $days, true);
    }

    /** Get display label for a weekly off day. */
    public function getWeeklyOffDayLabel(string $day): string
    {
        $day = strtolower($day);
        return match ($day) {
            'saturday' => 'Saturday Weekly Off',
            'sunday' => 'Sunday Weekly Off (for NGOs / 2-day weekend)',
            default => ucfirst($day).' Weekly Off',
        };
    }
}
