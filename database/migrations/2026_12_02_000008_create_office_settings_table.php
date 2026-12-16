<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('office_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('office_name')->default('BioTime Pro Cloud');
            $table->string('address')->default('Janakpur, Nepal');
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->boolean('saturday_off')->default(true);
            $table->boolean('sunday_off')->default(false);
            $table->boolean('holiday_work_as_overtime')->default(true);
            $table->json('weekly_off_days')->nullable()->default('["saturday"]');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('office_settings');
    }
};
