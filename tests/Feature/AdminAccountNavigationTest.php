<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccountNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_account_page_renders_real_profile_and_no_placeholder_forms(): void
    {
        $admin = $this->userWithRole('admin', [
            'name' => 'Account Operator',
            'first_name' => 'Account',
            'last_name' => 'Operator',
            'username' => 'account.operator',
            'email' => 'account.operator@example.test',
            'phone' => '0901234567',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.account.profile'))
            ->assertOk()
            ->assertSee('Account Operator')
            ->assertSee('name="name"', false)
            ->assertSee('name="first_name"', false)
            ->assertSee('name="last_name"', false)
            ->assertSee('name="phone"', false)
            ->assertSee('name="current_password"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('action="'.route('admin.account.profile.update').'"', false)
            ->assertSee('action="'.route('admin.account.password.update').'"', false)
            ->assertDontSee('Connected accounts')
            ->assertDontSee('API keys')
            ->assertDontSee('onclick="')
            ->assertSee('Billing')
            ->assertSee('aria-disabled="true"', false);

        $this->assertStringNotContainsString('pricing.html', $response->getContent());
        $this->assertStringNotContainsString('invoice.html', $response->getContent());
    }

    public function test_account_dropdown_links_to_account_and_permission_aware_settings(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.account.profile'))
            ->assertOk()
            ->assertSee('class="account-trigger js-acc-btn"', false)
            ->assertSee('aria-controls="admin-account-menu"', false)
            ->assertSee('href="'.route('admin.account.profile').'"', false)
            ->assertSee('href="'.route('admin.settings.index').'"', false)
            ->assertSee('class="account-dropdown__item account-dropdown__item--disabled"', false);

        $viewer = $this->userWithPermissions('account_settings_viewer', ['dashboard.view']);

        $this->actingAs($viewer)
            ->get(route('admin.account.profile'))
            ->assertOk()
            ->assertSee('href="'.route('admin.account.profile').'"', false)
            ->assertDontSee('href="'.route('admin.settings.index').'"', false)
            ->assertSee('Billing')
            ->assertSee('Not available');
    }

    public function test_mobile_navigation_exposes_account_and_disabled_billing_boundary(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.account.profile'))
            ->assertOk()
            ->assertSee('class="header-mobile', false)
            ->assertSee('href="'.route('admin.account.profile').'"', false)
            ->assertSee('class="navbar-mobile__disabled"', false)
            ->assertSee('aria-label="Điều hướng quản trị trên thiết bị di động"', false);
    }

    /** @param array<string, mixed> $attributes */
    private function userWithRole(string $roleName, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->roles()->attach(Role::where('name', $roleName)->firstOrFail());

        return $user;
    }

    /** @param array<int, string> $permissionNames */
    private function userWithPermissions(string $roleName, array $permissionNames): User
    {
        $role = Role::create([
            'name' => $roleName,
            'is_admin' => true,
            'is_system' => false,
        ]);
        $role->permissions()->sync(Permission::whereIn('name', $permissionNames)->pluck('id'));

        return $this->userWithRole($roleName);
    }
}
