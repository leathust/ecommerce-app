<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminAccountPasswordTest extends TestCase
{
    use RefreshDatabase;

    private const CURRENT_PASSWORD = 'Current!Pass123';

    private const NEW_PASSWORD = 'New!SecurePass456';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->admin = $this->userWithRole('admin', [
            'password' => Hash::make(self::CURRENT_PASSWORD),
            'must_change_password' => true,
        ]);
        $this->actingAs($this->admin);
    }

    public function test_admin_can_change_password_and_session_is_regenerated(): void
    {
        $sessionId = session()->getId();
        $csrfToken = session()->token();

        $this->put(route('admin.account.password.update'), $this->validPayload())
            ->assertRedirect(route('admin.account.profile'))
            ->assertSessionHas('success', 'Đã cập nhật mật khẩu tài khoản.');

        $this->admin->refresh();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $this->admin->password));
        $this->assertFalse(Hash::check(self::CURRENT_PASSWORD, $this->admin->password));
        $this->assertFalse($this->admin->must_change_password);
        $this->assertAuthenticatedAs($this->admin);
        $this->assertNotSame($sessionId, session()->getId());
        $this->assertNotSame($csrfToken, session()->token());

        $audit = AdminAuditLog::query()
            ->where('action', 'account.password_changed')
            ->where('subject_id', $this->admin->id)
            ->firstOrFail();
        $serialized = json_encode([$audit->before_values, $audit->after_values]);
        $this->assertStringNotContainsString(self::CURRENT_PASSWORD, $serialized);
        $this->assertStringNotContainsString(self::NEW_PASSWORD, $serialized);
        $this->assertSame('[REDACTED]', $audit->after_values['password_changed']);
        $this->assertSame('[REDACTED]', $audit->after_values['must_change_password']);
    }

    public function test_json_success_returns_only_message_and_never_credentials(): void
    {
        $response = $this->putJson(route('admin.account.password.update'), $this->validPayload())
            ->assertOk()
            ->assertExactJson(['message' => 'Đã cập nhật mật khẩu tài khoản.']);

        $content = $response->getContent();
        $this->assertStringNotContainsString(self::CURRENT_PASSWORD, $content);
        $this->assertStringNotContainsString(self::NEW_PASSWORD, $content);
    }

    public function test_wrong_current_password_is_rejected_without_changing_hash_or_flag(): void
    {
        $hash = $this->admin->password;

        $this->putJson(route('admin.account.password.update'), array_merge($this->validPayload(), [
            'current_password' => 'Wrong!Pass1234',
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->admin->refresh();
        $this->assertSame($hash, $this->admin->password);
        $this->assertTrue($this->admin->must_change_password);
        $this->assertDatabaseMissing('admin_audit_logs', ['action' => 'account.password_changed']);
    }

    public function test_password_validation_uses_password_error_bag_and_does_not_flash_secrets(): void
    {
        $this->from(route('admin.account.profile'))
            ->put(route('admin.account.password.update'), [
                'current_password' => 'wrong-secret',
                'password' => 'short-secret',
                'password_confirmation' => 'other-secret',
            ])->assertRedirect(route('admin.account.profile'))
            ->assertSessionHasErrors(['current_password', 'password'], null, 'password');

        $oldInput = session()->getOldInput();
        $this->assertArrayNotHasKey('current_password', $oldInput);
        $this->assertArrayNotHasKey('password', $oldInput);
        $this->assertArrayNotHasKey('password_confirmation', $oldInput);
        $this->assertStringNotContainsString('wrong-secret', serialize(session()->all()));
        $this->assertStringNotContainsString('short-secret', serialize(session()->all()));
    }

    public function test_password_route_has_admin_boundary_and_throttle(): void
    {
        $route = Route::getRoutes()->getByName('admin.account.password.update');

        $this->assertNotNull($route);
        foreach (['auth', 'active', 'admin', 'throttle:profile-mutations'] as $middleware) {
            $this->assertContains($middleware, $route->gatherMiddleware());
        }
    }

    /** @param array<string, mixed> $attributes */
    private function userWithRole(string $roleName, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->roles()->attach(Role::where('name', $roleName)->firstOrFail());

        return $user;
    }

    /** @return array{current_password: string, password: string, password_confirmation: string} */
    private function validPayload(): array
    {
        return [
            'current_password' => self::CURRENT_PASSWORD,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ];
    }
}
