<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table): void {
            $table->dropForeign(['branch_id']);
            $table->dropForeign(['parent_id']);
            $table->foreign('branch_id')->references('id')->on('branches')->restrictOnDelete();
            $table->foreign('parent_id')->references('id')->on('departments')->restrictOnDelete();
        });
        Schema::table('departments', function (Blueprint $table): void {
            $table->unsignedBigInteger('parent_key')->virtualAs('coalesce(parent_id, 0)');
            $table->unique(['company_id', 'name', 'parent_key'], 'departments_company_name_parent_key_unique');
        });
        Schema::table('employees', function (Blueprint $table): void {
            $table->dropForeign(['branch_id']);
            $table->dropForeign(['department_id']);
            $table->dropForeign(['position_id']);
            $table->foreign('branch_id')->references('id')->on('branches')->restrictOnDelete();
            $table->foreign('department_id')->references('id')->on('departments')->restrictOnDelete();
            $table->foreign('position_id')->references('id')->on('positions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            $table->dropForeign(['branch_id']);
            $table->dropForeign(['department_id']);
            $table->dropForeign(['position_id']);
            $table->foreign('branch_id')->references('id')->on('branches')->nullOnDelete();
            $table->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
            $table->foreign('position_id')->references('id')->on('positions')->nullOnDelete();
        });
        Schema::table('departments', function (Blueprint $table): void {
            $table->dropUnique('departments_company_name_parent_key_unique');
            $table->dropColumn('parent_key');
        });
        Schema::table('departments', function (Blueprint $table): void {
            $table->dropForeign(['branch_id']);
            $table->dropForeign(['parent_id']);
            $table->foreign('branch_id')->references('id')->on('branches')->nullOnDelete();
            $table->foreign('parent_id')->references('id')->on('departments')->nullOnDelete();
        });
    }
};
