<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminAccountProfileTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->admin = $this->userWithRole('admin', [
            'name' => 'Original Admin',
            'first_name' => 'Original',
            'last_name' => 'Admin',
            'username' => 'original.admin',
            'email' => 'original-admin@example.test',
            'phone' => '0900000000',
        ]);
        $this->actingAs($this->admin);
    }

    public function test_account_profile_is_self_scoped_and_routes_have_admin_boundary(): void
    {
        $this->get(route('admin.account.profile'))
            ->assertOk()
            ->assertViewHas('account', fn (array $account): bool => $account['email'] === $this->admin->email
                && $account['username'] === $this->admin->username
                && $account['roles'] === ['admin']);

        $profile = Route::getRoutes()->getByName('admin.account.profile');
        $update = Route::getRoutes()->getByName('admin.account.profile.update');

        $this->assertNotNull($profile);
        $this->assertNotNull($update);
        foreach (['auth', 'active', 'admin'] as $middleware) {
            $this->assertContains($middleware, $profile->gatherMiddleware());
            $this->assertContains($middleware, $update->gatherMiddleware());
        }
        $this->assertContains('throttle:profile-mutations', $update->gatherMiddleware());
    }

    public function test_admin_can_update_only_allowlisted_profile_fields(): void
    {
        $this->patch(route('admin.account.profile.update'), [
            'name' => 'Updated Admin',
            'first_name' => 'Updated',
            'last_name' => 'Operator',
            'phone' => '0912345678',
            'email' => 'attacker@example.test',
            'username' => 'attacker',
            'status' => 'blocked',
        ])->assertRedirect(route('admin.account.profile'))
            ->assertSessionHas('success');

        $this->admin->refresh();
        $this->assertSame('Updated Admin', $this->admin->name);
        $this->assertSame('Updated', $this->admin->first_name);
        $this->assertSame('Operator', $this->admin->last_name);
        $this->assertSame('0912345678', $this->admin->phone);
        $this->assertSame('original-admin@example.test', $this->admin->email);
        $this->assertSame('original.admin', $this->admin->username);
        $this->assertSame('active', $this->admin->status);
    }

    public function test_json_profile_update_returns_only_editable_profile_state(): void
    {
        $this->patchJson(route('admin.account.profile.update'), [
            'name' => 'JSON Admin',
            'phone' => '0911111111',
        ])->assertOk()
            ->assertJsonPath('profile.name', 'JSON Admin')
            ->assertJsonPath('profile.phone', '0911111111')
            ->assertJsonMissingPath('profile.email')
            ->assertJsonMissingPath('profile.username')
            ->assertJsonMissingPath('profile.roles');
    }

    public function test_profile_input_is_trimmed_and_invalid_values_are_rejected(): void
    {
        $this->patch(route('admin.account.profile.update'), [
            'name' => '  Updated   Admin  ',
            'first_name' => '  Updated  ',
            'last_name' => '  Operator ',
            'phone' => str_repeat('1', 31),
        ])->assertSessionHasErrors('phone', null, 'profile');

        $this->admin->refresh();
        $this->assertSame('Original Admin', $this->admin->name);
        $this->assertSame('0900000000', $this->admin->phone);

        $this->patch(route('admin.account.profile.update'), ['name' => '  Updated   Admin  '])
            ->assertRedirect(route('admin.account.profile'));

        $this->assertSame('Updated Admin', $this->admin->refresh()->name);
    }

    public function test_guest_and_customer_cannot_access_admin_account_profile(): void
    {
        $this->get(route('admin.account.profile'))->assertOk();

        auth()->logout();
        $this->get(route('admin.account.profile'))->assertRedirect(route('admin.login'));

        $customer = User::factory()->create();
        $this->actingAs($customer)
            ->get(route('admin.account.profile'))
            ->assertForbidden();
    }

    /** @param array<string, mixed> $attributes */
    private function userWithRole(string $roleName, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->roles()->attach(Role::where('name', $roleName)->firstOrFail());

        return $user;
    }
}
