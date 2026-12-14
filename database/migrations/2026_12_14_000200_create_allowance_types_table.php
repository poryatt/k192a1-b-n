<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allowance_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->string('code', 30);
            $table->string('name', 120);

            // fixed | percent; `formula` is reserved by the report but not implemented.
            $table->string('calc_type', 20);
            $table->boolean('taxable')->default(false);
            $table->boolean('insurable')->default(false);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('source_note', 200)->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'code', 'effective_from']);
            $table->index(['company_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allowance_types');
    }
};
