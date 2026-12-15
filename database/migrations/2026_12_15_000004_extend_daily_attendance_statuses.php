<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_attendances', function (Blueprint $table): void {
            $table->string('status')->default('Absent')->change();
        });
    }

    public function down(): void
    {
        DB::table('daily_attendances')
            ->whereIn('status', ['Weekend', 'Holiday Present', 'Holiday Present (Incomplete)'])
            ->update(['status' => 'Holiday']);

        Schema::table('daily_attendances', function (Blueprint $table): void {
            $table->enum('status', ['Present', 'Late', 'Absent', 'Leave', 'Holiday'])
                ->default('Absent')
                ->change();
        });
    }
};
