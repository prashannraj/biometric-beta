<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\BikramSambat;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

#[Fillable([
    'title',
    'bs_year',
    'bs_date',
    'ad_date',
    'holiday_type',
    'description',
    'is_active',
])]
class PublicHoliday extends Model
{
    use HasFactory;

    /** Get the attributes that should be cast. */
    protected function casts(): array
    {
        return [
            'bs_year' => 'integer',
            'ad_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /** Get the active public holidays for a given AD date. */
    public static function forDate(string $adDate): \Illuminate\Database\Eloquent\Collection
    {
        return self::query()
            ->where('ad_date', $adDate)
            ->where('is_active', true)
            ->get();
    }

    /** Get the active public holidays for a given BS date. */
    public static function forBsDate(int $bsYear, int $bsMonth, int $bsDay): Collection
    {
        $adDate = BikramSambat::fromParts($bsYear, $bsMonth, $bsDay)?->toDateString();
        if ($adDate === null) {
            return collect();
        }
        return self::forDate($adDate);
    }

    /** Check if the given AD date is a public holiday. */
    public static function isHoliday(string $adDate, string $holidayType = 'public'): bool
    {
        return self::query()
            ->where('ad_date', $adDate)
            ->where('holiday_type', $holidayType)
            ->where('is_active', true)
            ->exists();
    }

    /** Get holiday type display name. */
    public function getHolidayTypeDisplay(): string
    {
        return match ($this->holiday_type) {
            'public' => 'Public Holiday',
            'province' => 'Province Holiday',
            'female_only' => 'Female Only',
            'optional' => 'Optional',
            default => 'Holiday',
        };
    }
}