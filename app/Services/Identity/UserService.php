<?php

namespace App\Services\Identity;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class UserService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(int $companyId, array $data): User
    {
        return DB::transaction(function () use ($companyId, $data): User {
            $user = User::query()->create([
                'company_id' => $companyId,
                'name' => $data['name'],
                'email' => Str::lower(trim($data['email'])),
                'password' => $data['password'],
                'status' => 'active',
            ]);

            $user->assignRole($data['role']);

            AuditLog::record(
                action: 'user.created',
                entityType: User::class,
                entityId: $user->id,
                companyId: $companyId,
                after: [
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $data['role'],
                    'status' => $user->status,
                ],
            );

            return $user;
        });
    }

    public function deactivate(User $user): void
    {
        $role = $user->getRoleNames()->first();

        DB::transaction(function () use ($user, $role): void {
            $before = ['status' => $user->status, 'role' => $role];

            $user->forceFill([
                'status' => 'suspended',
                'remember_token' => null,
            ])->save();

            DB::table('sessions')->where('user_id', $user->id)->delete();

            AuditLog::record(
                action: 'user.deactivated',
                entityType: User::class,
                entityId: $user->id,
                companyId: $user->company_id,
                before: $before,
                after: ['status' => 'suspended', 'role' => $role],
            );
        });
    }

    public function activate(User $user): void
    {
        $role = $user->getRoleNames()->first();

        DB::transaction(function () use ($user, $role): void {
            $before = ['status' => $user->status, 'role' => $role];

            $user->forceFill(['status' => 'active'])->save();

            AuditLog::record(
                action: 'user.activated',
                entityType: User::class,
                entityId: $user->id,
                companyId: $user->company_id,
                before: $before,
                after: ['status' => 'active', 'role' => $role],
            );
        });
    }
}
