<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contract_allowances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('contract_id')->constrained('contracts')->restrictOnDelete();
            $table->foreignId('allowance_type_id')->constrained('allowance_types')->restrictOnDelete();

            // Exactly one of these is set, depending on the allowance type's calc_type.
            $table->unsignedBigInteger('amount_rial')->nullable();
            $table->decimal('percent', 5, 2)->nullable();

            $table->date('effective_from');
            $table->date('effective_to')->nullable();

            // Requirement F03: every allowance value carries an effective date and a source.
            $table->string('source', 200);
            $table->timestamps();

            $table->unique(['contract_id', 'allowance_type_id', 'effective_from'], 'contract_allowance_unique');
            $table->index(['company_id', 'contract_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_allowances');
    }
};
