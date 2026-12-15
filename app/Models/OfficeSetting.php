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
])]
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
}
