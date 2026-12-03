<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminAccountService
{
    public function __construct(private readonly AdminAuditService $audit) {}

    /** @return array<string, mixed> */
    public function profile(User $admin): array
    {
        $admin->loadMissing('roles');

        return [
            'id' => $admin->getKey(),
            'name' => $admin->name,
            'display_name' => $admin->display_name,
            'first_name' => $admin->first_name,
            'last_name' => $admin->last_name,
            'username' => $admin->username,
            'email' => $admin->email,
            'phone' => $admin->phone,
            'status' => $admin->status,
            'roles' => $admin->roles->pluck('name')->values()->all(),
            'last_login_at' => $admin->last_login_at?->toIso8601String(),
        ];
    }

    /** @param array<string, mixed> $attributes */
    public function updateProfile(User $admin, array $attributes, Request $request): array
    {
        return DB::transaction(function () use ($admin, $attributes, $request): array {
            $lockedAdmin = User::query()->whereKey($admin)->lockForUpdate()->firstOrFail();
            $before = $this->profileAuditSnapshot($lockedAdmin);

            foreach (['name', 'first_name', 'last_name', 'phone'] as $field) {
                if (array_key_exists($field, $attributes)) {
                    $lockedAdmin->setAttribute($field, $attributes[$field]);
                }
            }

            $lockedAdmin->save();
            $lockedAdmin->refresh();

            $this->audit->record(
                $admin,
                'account.profile_updated',
                $lockedAdmin,
                ['profile' => $before],
                ['profile' => $this->profileAuditSnapshot($lockedAdmin)],
                $request,
            );

            return $this->profile($lockedAdmin);
        });
    }

    /** @return array<string, mixed> */
    private function profileAuditSnapshot(User $admin): array
    {
        return [
            'name' => $admin->name,
            'first_name' => $admin->first_name,
            'last_name' => $admin->last_name,
            'phone' => $admin->phone,
        ];
    }

    public function updatePassword(User $admin, string $password, Request $request): User
    {
        return DB::transaction(function () use ($admin, $password, $request): User {
            $lockedAdmin = User::query()->whereKey($admin)->lockForUpdate()->firstOrFail();
            $before = [
                'must_change_password' => (bool) $lockedAdmin->must_change_password,
            ];

            $lockedAdmin->forceFill([
                'password' => $password,
                'must_change_password' => false,
            ])->save();

            $this->audit->record(
                $admin,
                'account.password_changed',
                $lockedAdmin,
                $before,
                [
                    'password_changed' => true,
                    'must_change_password' => false,
                ],
                $request,
            );

            return $lockedAdmin->refresh();
        });
    }
}
