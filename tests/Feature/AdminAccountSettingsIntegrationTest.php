<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminSystemSettingController;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\SystemSettingService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminAccountSettingsIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_account_setting_link_reuses_canonical_p5_route_without_private_payload(): void
    {
        $admin = $this->userWithRole('admin');
        $response = $this->actingAs($admin)
            ->get(route('admin.account.profile'))
            ->assertOk()
            ->assertSee('href="'.route('admin.settings.index').'"', false);

        $settingsRoute = Route::getRoutes()->getByName('admin.settings.index');
        $this->assertSame(AdminSystemSettingController::class.'@index', $settingsRoute->getActionName());
        $this->assertStringNotContainsString('auth.google_client_secret', $response->getContent());
        $this->assertStringNotContainsString('settings[auth.google_client_secret]', $response->getContent());
        $this->assertStringNotContainsString('settings.group_updated', $response->getContent());
    }

    public function test_settings_view_permission_survives_account_navigation_but_update_stays_forbidden(): void
    {
        $viewer = $this->userWithPermissions('account_settings_viewer', ['dashboard.view', 'settings.view']);

        $this->actingAs($viewer)
            ->get(route('admin.account.profile'))
            ->assertOk()
            ->assertSee('href="'.route('admin.settings.index').'"', false);

        $this->actingAs($viewer)
            ->get(route('admin.settings.index', ['group' => 'contact']))
            ->assertOk()
            ->assertSee('text-bg-warning', false)
            ->assertDontSee('<button class="btn btn-primary" type="submit" data-settings-submit', false);

        $this->actingAs($viewer)
            ->put(route('admin.settings.update', 'contact'), [
                'settings' => ['contact.email' => 'forbidden@example.test'],
            ])
            ->assertForbidden();
    }

    public function test_p5_registry_service_and_view_remain_the_single_settings_owners(): void
    {
        $definitions = config('system_settings.settings');
        $serviceDefinitions = app(SystemSettingService::class)->definitions();
        $view = file_get_contents(resource_path('views/admin/settings/index.blade.php'));
        $accountView = file_get_contents(resource_path('views/account/profile/profile.blade.php'));

        $this->assertSame(array_keys($definitions), array_keys($serviceDefinitions));
        $this->assertSame(AdminSystemSettingController::class.'@index', Route::getRoutes()->getByName('admin.settings.index')->getActionName());
        $this->assertStringContainsString("view('admin.settings.index'", file_get_contents(app_path('Http/Controllers/AdminSystemSettingController.php')));
        $this->assertStringContainsString('@foreach($definitions as', $view);
        $this->assertStringNotContainsString('definitionsForGroup(', $accountView);
        $this->assertStringNotContainsString('auth.google_client_secret', $accountView);
    }

    /** @param array<string, mixed> $attributes */
    private function userWithRole(string $roleName, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->roles()->attach(Role::query()->where('name', $roleName)->firstOrFail());

        return $user;
    }

    /** @param array<int, string> $permissionNames */
    private function userWithPermissions(string $roleName, array $permissionNames): User
    {
        $role = Role::query()->create([
            'name' => $roleName,
            'is_admin' => true,
            'is_system' => false,
        ]);
        $role->permissions()->sync(Permission::query()->whereIn('name', $permissionNames)->pluck('id'));

        return $this->userWithRole($roleName);
    }
}
