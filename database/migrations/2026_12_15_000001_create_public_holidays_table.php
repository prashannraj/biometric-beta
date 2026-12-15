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
        Schema::create('public_holidays', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->integer('bs_year')->nullable();
            $table->string('bs_date')->nullable(); // e.g., "मंसिर १, २०८३"
            $table->date('ad_date')->index(); // Gregorian date, indexed
            $table->enum('holiday_type', ['public', 'province', 'female_only', 'optional']);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Ensure unique combination of ad_date and holiday_type
            $table->unique(['ad_date', 'holiday_type']);
        });
    }

    /** Reverse the migrations. */
    public function down(): void
    {
        Schema::dropIfExists('public_holidays');
    }
};