<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rule_packs', function (Blueprint $table) {
            $table->id();

            // null = global pack; a company pack wins for its own company.
            $table->foreignId('company_id')->nullable()->constrained('companies')->restrictOnDelete();
            $table->string('code', 64);
            $table->string('title_fa', 191);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();

            // draft | approved | retired
            $table->string('status', 20)->default('draft');
            $table->boolean('is_synthetic')->default(true);
            $table->text('source_note')->nullable();
            $table->char('checksum', 64)->nullable();

            // External accountant sign-off. This does not replace the G4 gate.
            $table->string('approved_by_name', 191)->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->string('approval_reference', 191)->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status', 'effective_from']);
            $table->unique(['company_id', 'code', 'effective_from']);
        });

        Schema::create('rule_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rule_pack_id')->constrained('rule_packs')->cascadeOnDelete();
            $table->string('key', 96);

            // int | decimal | bool | string | date | json
            $table->string('value_type', 16);
            $table->bigInteger('value_int')->nullable();

            // Rates and percentages only; money is stored as integer Rial.
            $table->decimal('value_decimal', 18, 6)->nullable();
            $table->boolean('value_bool')->nullable();
            $table->text('value_text')->nullable();
            $table->string('unit', 32)->nullable();
            $table->string('source_reference', 191)->nullable();
            $table->timestamps();

            $table->unique(['rule_pack_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rule_values');
        Schema::dropIfExists('rule_packs');
    }
};
