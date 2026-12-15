<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('type', 30);
            $table->string('title', 150)->nullable();
            $table->string('original_name', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            // Private local-disk path; never exposed publicly or in audit payloads.
            $table->string('path', 255);
            $table->char('file_hash', 64);
            $table->timestamps();

            $table->index(['company_id', 'employee_id']);
            $table->index(['company_id', 'file_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
