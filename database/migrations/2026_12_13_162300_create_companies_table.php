<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('national_id', 20)->unique();
            $table->string('registration_no', 30)->nullable();
            $table->string('insurance_no', 30)->nullable();
            $table->string('tax_no', 30)->nullable();

            // Legal bases stay null until a human explicitly confirms them.
            $table->string('housing_basis', 30)->nullable();
            $table->unsignedBigInteger('housing_custom_rial')->nullable();
            $table->unsignedTinyInteger('insurance_total_basis')->nullable();
            $table->string('rounding_policy', 30)->nullable();

            $table->json('workweek')->nullable();
            $table->string('timezone', 50)->default('Asia/Tehran');
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
