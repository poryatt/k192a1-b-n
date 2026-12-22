<?php

use App\Models\Dependent;
use App\Models\Employee;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        $dependents = DB::table('dependents')
            ->select(['id', 'company_id', 'national_id_encrypted'])
            ->whereNotNull('national_id_encrypted')
            ->orderBy('id')
            ->get();

        foreach ($dependents as $dependent) {
            $plain = Crypt::decryptString((string) $dependent->national_id_encrypted);

            DB::table('dependents')->where('id', $dependent->id)->update([
                'national_id_hash' => Dependent::hashNationalId($plain),
            ]);
        }

        $duplicateDependents = DB::table('dependents')
            ->select(['company_id', 'national_id_hash'])
            ->whereNotNull('national_id_hash')
            ->groupBy('company_id', 'national_id_hash')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicateDependents) {
            throw new RuntimeException('Duplicate dependent national IDs exist; resolve manually before migrating.');
        }

        Schema::table('dependents', function (Blueprint $table): void {
            $table->dropIndex('dependents_company_id_national_id_hash_index');
        });

        Schema::table('dependents', function (Blueprint $table): void {
            $table->unique(['company_id', 'national_id_hash'], 'dependents_company_id_national_id_hash_unique');
        });

        $this->assertNoDuplicateEmployeeHash('bank_account_hash', 'Duplicate employee bank account hashes exist; resolve manually before migrating.');
        $this->assertNoDuplicateEmployeeHash('sheba_hash', 'Duplicate employee sheba hashes exist; resolve manually before migrating.');

        Schema::table('employees', function (Blueprint $table): void {
            $table->dropIndex('employees_company_id_bank_account_hash_index');
            $table->dropIndex('employees_company_id_sheba_hash_index');
        });

        Schema::table('employees', function (Blueprint $table): void {
            $table->unique(['company_id', 'bank_account_hash'], 'employees_company_id_bank_account_hash_unique');
            $table->unique(['company_id', 'sheba_hash'], 'employees_company_id_sheba_hash_unique');
        });

        DB::table('documents')
            ->select(['id', 'path'])
            ->orderBy('id')
            ->chunkById(100, function ($documents): void {
                $disk = Storage::disk('local');

                foreach ($documents as $document) {
                    $path = (string) $document->path;

                    if ($path === '' || ! $disk->exists($path)) {
                        continue;
                    }

                    $bytes = $disk->get($path);

                    if ($bytes === null) {
                        continue;
                    }

                    try {
                        Crypt::decryptString($bytes);

                        continue;
                    } catch (DecryptException) {
                        // Legacy plaintext bytes are encrypted below.
                    }

                    $disk->put($path, Crypt::encryptString($bytes));
                }
            });
    }

    public function down(): void
    {
        Schema::table('dependents', function (Blueprint $table): void {
            $table->dropUnique('dependents_company_id_national_id_hash_unique');
        });

        Schema::table('dependents', function (Blueprint $table): void {
            $table->index(['company_id', 'national_id_hash'], 'dependents_company_id_national_id_hash_index');
        });

        Schema::table('employees', function (Blueprint $table): void {
            $table->dropUnique('employees_company_id_bank_account_hash_unique');
            $table->dropUnique('employees_company_id_sheba_hash_unique');
        });

        Schema::table('employees', function (Blueprint $table): void {
            $table->index(['company_id', 'bank_account_hash'], 'employees_company_id_bank_account_hash_index');
            $table->index(['company_id', 'sheba_hash'], 'employees_company_id_sheba_hash_index');
        });

        DB::table('documents')
            ->select(['id', 'path'])
            ->orderBy('id')
            ->chunkById(100, function ($documents): void {
                $disk = Storage::disk('local');

                foreach ($documents as $document) {
                    $path = (string) $document->path;

                    if ($path === '' || ! $disk->exists($path)) {
                        continue;
                    }

                    $bytes = $disk->get($path);

                    if ($bytes === null) {
                        continue;
                    }

                    try {
                        $plain = Crypt::decryptString($bytes);
                    } catch (DecryptException) {
                        // Already plaintext; leave unchanged.
                        continue;
                    }

                    $disk->put($path, $plain);
                }
            });

        $dependents = DB::table('dependents')
            ->select(['id', 'company_id', 'national_id_encrypted'])
            ->whereNotNull('national_id_encrypted')
            ->orderBy('id')
            ->get();

        foreach ($dependents as $dependent) {
            $plain = Crypt::decryptString((string) $dependent->national_id_encrypted);

            DB::table('dependents')->where('id', $dependent->id)->update([
                'national_id_hash' => Employee::hashNationalId($plain),
            ]);
        }
    }

    private function assertNoDuplicateEmployeeHash(string $column, string $message): void
    {
        $exists = DB::table('employees')
            ->select(['company_id', $column])
            ->whereNotNull($column)
            ->groupBy('company_id', $column)
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($exists) {
            throw new RuntimeException($message);
        }
    }
};
