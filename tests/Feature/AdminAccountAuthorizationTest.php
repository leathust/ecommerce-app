<?php

namespace Tests\Feature;

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminAccountController;
use App\Http\Controllers\StorefrontProfileController;
use App\Models\AdminAuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminAccountAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_active_admin_self_service_does_not_require_users_update_and_audits_allowlisted_profile(): void
    {
        $admin = $this->userWithPermissions('account_self_service', ['dashboard.view'], [
            'name' => 'Original Admin',
            'first_name' => 'Original',
            'last_name' => 'Admin',
            'phone' => '0900000000',
            'email' => 'admin-self-service@example.test',
            'username' => 'admin.self.service',
        ]);

        $response = $this->actingAs($admin)
            ->patch(route('admin.account.profile.update'), [
                'name' => 'Updated Admin',
                'first_name' => 'Updated',
                'last_name' => 'Operator',
                'phone' => '0912345678',
                'email' => 'attacker@example.test',
                'username' => 'attacker',
                'status' => 'blocked',
                'password' => 'plain-secret',
            ])
            ->assertRedirect(route('admin.account.profile'));

        $admin->refresh();
        $this->assertSame('Updated Admin', $admin->name);
        $this->assertSame('admin-self-service@example.test', $admin->email);
        $this->assertSame('admin.self.service', $admin->username);
        $this->assertSame('active', $admin->status);
        $this->assertTrue($response->isRedirect());

        $audit = AdminAuditLog::query()
            ->where('action', 'account.profile_updated')
            ->where('subject_id', $admin->id)
            ->firstOrFail();
        $this->assertSame(['name', 'first_name', 'last_name', 'phone'], array_keys($audit->before_values['profile']));
        $this->assertSame(['name', 'first_name', 'last_name', 'phone'], array_keys($audit->after_values['profile']));
        $serialized = json_encode([$audit->before_values, $audit->after_values]);
        $this->assertStringNotContainsString('admin-self-service@example.test', $serialized);
        $this->assertStringNotContainsString('admin.self.service', $serialized);
        $this->assertStringNotContainsString('plain-secret', $serialized);

        $route = Route::getRoutes()->getByName('admin.account.profile.update');
        $this->assertNotNull($route);
        $this->assertNotContains('permission:users.update', $route->gatherMiddleware());
    }

    public function test_inactive_admin_is_logged_out_before_account_self_service(): void
    {
        $admin = $this->userWithRole('admin', ['status' => 'blocked']);

        $this->actingAs($admin)
            ->get(route('admin.account.profile'))
            ->assertRedirect(url('/admin'));

        $this->assertGuest();
    }

    public function test_admin_namespace_does_not_collide_with_storefront_or_legacy_account_routes(): void
    {
        $admin = Route::getRoutes()->getByName('admin.account.profile');
        $storefront = Route::getRoutes()->getByName('account');
        $legacy = Route::getRoutes()->getByName('account.profile');

        $this->assertSame('admin/account', $admin->uri());
        $this->assertSame(AdminAccountController::class.'@profile', $admin->getActionName());
        $this->assertSame('account', $storefront->uri());
        $this->assertSame(StorefrontProfileController::class.'@show', $storefront->getActionName());
        $this->assertSame('account/profile', $legacy->uri());
        $this->assertSame(AccountController::class.'@profile', $legacy->getActionName());
        $this->assertNotSame($admin->getName(), $storefront->getName());
        $this->assertNotSame($admin->getName(), $legacy->getName());
    }

    /** @param array<string, mixed> $attributes */
    private function userWithRole(string $roleName, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->roles()->attach(Role::where('name', $roleName)->firstOrFail());

        return $user;
    }

    /** @param array<int, string> $permissionNames @param array<string, mixed> $attributes */
    private function userWithPermissions(string $roleName, array $permissionNames, array $attributes = []): User
    {
        $role = Role::create([
            'name' => $roleName,
            'is_admin' => true,
            'is_system' => false,
        ]);
        $role->permissions()->sync(Permission::whereIn('name', $permissionNames)->pluck('id'));

        return $this->userWithRole($roleName, $attributes);
    }
}
