<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dependents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();

            $table->string('name', 150);
            $table->string('relation', 20);

            // Dependent national IDs are PII: encrypted at rest, blind-indexed
            // for duplicate detection, and displayed only by last four digits.
            $table->text('national_id_encrypted')->nullable();
            $table->char('national_id_hash', 64)->nullable();
            $table->char('national_id_last4', 4)->nullable();

            $table->date('birth_date')->nullable();
            $table->boolean('is_insured')->default(false);
            $table->timestamps();

            $table->index(['employee_id']);
            $table->index(['company_id', 'national_id_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dependents');
    }
};
