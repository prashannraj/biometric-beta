<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\PublicHoliday;
use App\Services\AttendanceCalculatorService;
use App\Support\BikramSambat;
use Illuminate\Database\Seeder;
use RuntimeException;

class PublicHoliday2083Seeder extends Seeder
{
    public function run(): void
    {
        $holidays = [
            ['title' => 'Nepali New Year', 'month' => 1, 'day' => 1, 'holiday_type' => 'public'],
            ['title' => 'Loktantra Day', 'month' => 1, 'day' => 11, 'holiday_type' => 'public'],
            ['title' => 'Janaki Navami (Sita Jayanti)', 'month' => 1, 'day' => 12, 'holiday_type' => 'province'],
            ['title' => 'Buddha Jayanti / Labour Day', 'month' => 1, 'day' => 18, 'holiday_type' => 'public'],
            ['title' => 'Eid al-Adha (Bakra Eid)', 'month' => 2, 'day' => 14, 'holiday_type' => 'public'],
            ['title' => 'Republic Day', 'month' => 2, 'day' => 15, 'holiday_type' => 'public'],
            ['title' => 'Janai Purnima', 'month' => 5, 'day' => 12, 'holiday_type' => 'public'],
            ['title' => 'Krishna Janmashtami', 'month' => 5, 'day' => 19, 'holiday_type' => 'public'],
            ['title' => 'Haritalika Teej', 'month' => 5, 'day' => 29, 'holiday_type' => 'female_only'],
            ['title' => 'Constitution Day', 'month' => 6, 'day' => 3, 'holiday_type' => 'public'],
            ['title' => 'Jitiya', 'month' => 6, 'day' => 18, 'holiday_type' => 'female_only'],
            ['title' => 'Ghatasthapana', 'month' => 6, 'day' => 25, 'holiday_type' => 'public'],
            ['title' => 'Fulpati', 'month' => 6, 'day' => 31, 'holiday_type' => 'public'],
            ['title' => 'Maha Ashtami', 'month' => 7, 'day' => 1, 'holiday_type' => 'public'],
            ['title' => 'Dashain Holiday', 'month' => 7, 'day' => 2, 'holiday_type' => 'public'],
            ['title' => 'Maha Navami', 'month' => 7, 'day' => 3, 'holiday_type' => 'public'],
            ['title' => 'Vijaya Dashami', 'month' => 7, 'day' => 4, 'holiday_type' => 'public'],
            ['title' => 'Dashain Holiday', 'month' => 7, 'day' => 6, 'holiday_type' => 'public'],
            ['title' => 'Laxmi Puja', 'month' => 7, 'day' => 22, 'holiday_type' => 'public'],
            ['title' => 'Tihar Holiday (Gai Puja)', 'month' => 7, 'day' => 23, 'holiday_type' => 'public'],
            ['title' => 'Govardhan Puja', 'month' => 7, 'day' => 24, 'holiday_type' => 'public'],
            ['title' => 'Bhai Tika', 'month' => 7, 'day' => 25, 'holiday_type' => 'public'],
            ['title' => 'Tihar Holiday', 'month' => 7, 'day' => 26, 'holiday_type' => 'public'],
            ['title' => 'Chhath Parva', 'month' => 7, 'day' => 29, 'holiday_type' => 'public'],
            ['title' => 'Vivah Panchami', 'month' => 8, 'day' => 28, 'holiday_type' => 'province'],
            ['title' => 'Udhauli / Dhanya Purnima', 'month' => 9, 'day' => 9, 'holiday_type' => 'public'],
            ['title' => 'Christmas Day', 'month' => 9, 'day' => 10, 'holiday_type' => 'public'],
            ['title' => 'Tamu Lhosar', 'month' => 9, 'day' => 15, 'holiday_type' => 'optional'],
            ['title' => 'Prithvi Jayanti / National Unity Day', 'month' => 9, 'day' => 27, 'holiday_type' => 'public'],
            ['title' => 'Maghe Sankranti', 'month' => 10, 'day' => 1, 'holiday_type' => 'public'],
            ['title' => "Martyrs' Day", 'month' => 10, 'day' => 16, 'holiday_type' => 'public'],
            ['title' => 'Sonam Lhosar', 'month' => 10, 'day' => 24, 'holiday_type' => 'optional'],
            ['title' => 'Saraswati Puja / Basanta Panchami', 'month' => 10, 'day' => 28, 'holiday_type' => 'optional'],
            ['title' => 'Democracy Day', 'month' => 11, 'day' => 7, 'holiday_type' => 'public'],
            ['title' => 'Maha Shivaratri', 'month' => 11, 'day' => 22, 'holiday_type' => 'public'],
            ['title' => "International Women's Day", 'month' => 11, 'day' => 24, 'holiday_type' => 'female_only'],
            ['title' => 'Gyalpo Lhosar', 'month' => 11, 'day' => 25, 'holiday_type' => 'optional'],
            ['title' => 'Holi (Madhesh / Terai)', 'month' => 12, 'day' => 8, 'holiday_type' => 'province'],
        ];

        foreach ($holidays as $holiday) {
            $adDate = BikramSambat::toAd(2083, $holiday['month'], $holiday['day']);

            if ($adDate === null) {
                throw new RuntimeException("Invalid BS date for public holiday: {$holiday['title']}.");
            }

            PublicHoliday::query()->updateOrCreate(
                [
                    'bs_year' => 2083,
                    'title' => $holiday['title'],
                ],
                [
                    'bs_date' => BikramSambat::formatNepaliDate(2083, $holiday['month'], $holiday['day']),
                    'ad_date' => $adDate->toDateString(),
                    'holiday_type' => $holiday['holiday_type'],
                    'description' => null,
                    'is_active' => true,
                ],
            );
        }

        app(AttendanceCalculatorService::class)->recalculateAllUnassigned();
    }
}
