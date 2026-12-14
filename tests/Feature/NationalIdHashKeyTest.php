<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Support\NationalIdHashKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class NationalIdHashKeyTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    public function test_blind_index_is_stable_for_the_same_key_and_changes_with_the_key(): void
    {
        $original = config('privacy.national_id_hash_key');

        try {
            config(['privacy.national_id_hash_key' => 'dedicated-test-key-a']);

            $first = Employee::hashNationalId('0012345671');
            $second = Employee::hashNationalId('00-123-456-71');

            $this->assertSame($first, $second);
            $this->assertSame(hash_hmac('sha256', '0012345671', 'dedicated-test-key-a'), $first);

            config(['privacy.national_id_hash_key' => 'dedicated-test-key-b']);
            $this->assertNotSame($first, Employee::hashNationalId('0012345671'));
        } finally {
            config(['privacy.national_id_hash_key' => $original]);
        }
    }

    public function test_a_dedicated_key_always_wins_over_the_app_key(): void
    {
        $this->assertSame(
            'dedicated-production-key',
            NationalIdHashKey::resolve('dedicated-production-key', 'app-key', 'production'),
        );
    }

    public function test_local_and_testing_may_fall_back_to_the_app_key(): void
    {
        $this->assertSame('app-key', NationalIdHashKey::resolve(null, 'app-key', 'local'));
        $this->assertSame('app-key', NationalIdHashKey::resolve('', 'app-key', 'testing'));
    }

    public function test_production_fails_closed_without_a_dedicated_key(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('NATIONAL_ID_HASH_KEY');

        NationalIdHashKey::resolve(null, 'app-key', 'production');
    }

    public function test_staging_and_empty_keys_fail_closed(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('NATIONAL_ID_HASH_KEY');

        NationalIdHashKey::resolve('   ', 'app-key', 'staging');
    }
}
