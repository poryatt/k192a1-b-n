<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_import_previews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('pay_period_id')->constrained('pay_periods')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('original_name', 191);
            $table->string('stored_path', 191);
            $table->string('file_hash', 64);
            $table->json('headers_json');
            $table->json('mapping_json');
            $table->json('sample_rows_json');
            $table->json('row_errors_json');
            $table->unsignedInteger('total_rows');
            $table->unsignedInteger('error_count')->default(0);
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['company_id', 'expires_at']);
            $table->index(['company_id', 'pay_period_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_import_previews');
    }
};
