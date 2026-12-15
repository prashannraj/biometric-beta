<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Run the migrations. */
    public function up(): void
    {
        Schema::table('office_settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('office_settings', 'saturday_off')) {
                $table->boolean('saturday_off')->default(true);
            }

            if (! Schema::hasColumn('office_settings', 'holiday_work_as_overtime')) {
                $table->boolean('holiday_work_as_overtime')->default(true);
            }
        });
    }

    /** Reverse the migrations. */
    public function down(): void
    {
        Schema::table('office_settings', function (Blueprint $table): void {
            $columns = [];

            if (Schema::hasColumn('office_settings', 'saturday_off')) {
                $columns[] = 'saturday_off';
            }

            if (Schema::hasColumn('office_settings', 'holiday_work_as_overtime')) {
                $columns[] = 'holiday_work_as_overtime';
            }

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};