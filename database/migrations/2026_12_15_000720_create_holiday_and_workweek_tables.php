<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->date('holiday_date');
            $table->string('title_fa', 191);

            // Demo/imported calendars must stay visibly non-official.
            $table->boolean('is_synthetic')->default(true);
            $table->string('source_reference', 191)->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'holiday_date']);
            $table->index(['company_id', 'holiday_date']);
        });

        Schema::create('workweek_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();

            // 0 = شنبه … 6 = جمعه
            $table->unsignedTinyInteger('weekday');
            $table->boolean('is_working');
            $table->timestamps();

            $table->unique(['company_id', 'weekday']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workweek_days');
        Schema::dropIfExists('holidays');
    }
};
