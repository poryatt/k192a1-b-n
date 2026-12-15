<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            // Bank details are PII: encrypted at rest, blind-indexed for lookup,
            // and only a last-four fragment is shown in the UI or audit trail.
            $table->string('bank_name', 100)->nullable()->after('insurance_number');
            $table->text('bank_account_encrypted')->nullable()->after('bank_name');
            $table->char('bank_account_hash', 64)->nullable()->after('bank_account_encrypted');
            $table->char('bank_account_last4', 4)->nullable()->after('bank_account_hash');
            $table->text('sheba_encrypted')->nullable()->after('bank_account_last4');
            $table->char('sheba_hash', 64)->nullable()->after('sheba_encrypted');
            $table->char('sheba_last4', 4)->nullable()->after('sheba_hash');

            $table->index(['company_id', 'bank_account_hash']);
            $table->index(['company_id', 'sheba_hash']);
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'bank_account_hash']);
            $table->dropIndex(['company_id', 'sheba_hash']);
            $table->dropColumn([
                'bank_name',
                'bank_account_encrypted',
                'bank_account_hash',
                'bank_account_last4',
                'sheba_encrypted',
                'sheba_hash',
                'sheba_last4',
            ]);
        });
    }
};
