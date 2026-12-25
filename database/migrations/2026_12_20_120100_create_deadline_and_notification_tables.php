<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deadline_occurrences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('pay_period_id')->constrained('pay_periods')->restrictOnDelete();
            $table->string('kind', 32); // insurance|tax
            $table->string('rule_key', 120);
            $table->string('label_fa', 120);
            $table->date('due_date');
            $table->date('period_end_date');
            $table->string('status', 16)->default('pending'); // pending|completed
            $table->bigInteger('penalty_amount_rial')->nullable();
            $table->string('penalty_note', 255)->default('قواعد جریمه تأییدنشده — مبلغی محاسبه نمی‌شود.');
            $table->foreignId('resolved_rule_pack_id')->nullable()->constrained('rule_packs')->nullOnDelete();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->string('completion_note', 255)->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'pay_period_id', 'kind'], 'deadline_occurrences_company_period_kind_unique');
            $table->index(['company_id', 'status', 'due_date'], 'deadline_occurrences_company_status_due_index');
            $table->index(['company_id', 'kind', 'due_date'], 'deadline_occurrences_company_kind_due_index');
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('permission', 80)->nullable();
            $table->foreignId('deadline_occurrence_id')->nullable()->constrained('deadline_occurrences')->nullOnDelete();
            $table->string('type', 80); // deadline.due_soon|deadline.overdue
            $table->string('dedupe_key', 120);
            $table->string('title_fa', 160);
            $table->string('body_fa', 500);
            $table->json('data_json')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'user_id', 'dedupe_key'], 'notifications_company_user_dedupe_unique');
            $table->index(['company_id', 'user_id', 'read_at'], 'notifications_company_user_read_index');
            $table->index(['company_id', 'type'], 'notifications_company_type_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('deadline_occurrences');
    }
};
