<?php

namespace Database\Factories;

use App\Models\AttendanceDeviceToken;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceDeviceToken>
 */
class AttendanceDeviceTokenFactory extends Factory
{
    protected $model = AttendanceDeviceToken::class;

    public function definition(): array
    {
        $plain = 'kdt_'.bin2hex(random_bytes(32));

        return [
            'company_id' => Company::factory(),
            'name' => 'دستگاه نمونه',
            'token_hash' => hash('sha256', $plain),
            'token_prefix' => substr($plain, 0, 12),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (): array => ['expires_at' => now()->subMinute()]);
    }

    public function revoked(): static
    {
        return $this->state(fn (): array => ['revoked_at' => now()]);
    }
}
