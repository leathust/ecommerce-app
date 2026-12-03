<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminFaqAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_all_faq_routes_keep_web_admin_active_and_specific_permission_boundaries(): void
    {
        $routes = [
            'admin.faqs.index' => 'faqs.view',
            'admin.faqs.create' => 'faqs.create',
            'admin.faqs.store' => 'faqs.create',
            'admin.faqs.edit' => 'faqs.update',
            'admin.faqs.update' => 'faqs.update',
            'admin.faqs.destroy' => 'faqs.delete',
        ];

        foreach ($routes as $name => $permission) {
            $route = Route::getRoutes()->getByName($name);

            $this->assertNotNull($route, $name);
            $this->assertContains('web', $route->gatherMiddleware(), $name);
            $this->assertContains('auth', $route->gatherMiddleware(), $name);
            $this->assertContains('active', $route->gatherMiddleware(), $name);
            $this->assertContains('admin', $route->gatherMiddleware(), $name);
            $this->assertContains('permission:'.$permission, $route->gatherMiddleware(), $name);
        }
    }

    public function test_guest_inactive_and_non_admin_users_are_blocked_from_faq_admin_area(): void
    {
        $this->get(route('admin.faqs.index'))
            ->assertRedirect(route('admin.login'));

        $inactiveAdmin = $this->userWithRole('admin', ['status' => 'blocked']);
        $this->actingAs($inactiveAdmin)
            ->get(route('admin.faqs.index'))
            ->assertRedirect(route('admin.login'));

        $customer = User::factory()->create(['status' => 'active']);
        $this->actingAs($customer)
            ->get(route('admin.faqs.index'))
            ->assertForbidden();
    }

    public function test_default_role_matrix_allows_support_read_only_and_denies_other_business_roles(): void
    {
        $faq = $this->faq();
        $support = $this->userWithRole('customer_support');

        $this->actingAs($support)
            ->get(route('admin.faqs.index'))
            ->assertOk()
            ->assertSeeText($faq->question_vi);

        foreach ([
            ['get', route('admin.faqs.create')],
            ['get', route('admin.faqs.edit', $faq)],
            ['post', route('admin.faqs.store')],
            ['put', route('admin.faqs.update', $faq)],
            ['delete', route('admin.faqs.destroy', $faq)],
        ] as [$method, $url]) {
            $response = $this->actingAs($support)->{$method}($url, $method === 'get' ? [] : $this->payload());
            $response->assertForbidden();
        }

        foreach (['catalog_manager', 'order_manager'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get(route('admin.faqs.index'))
                ->assertForbidden();
        }
    }

    public function test_missing_individual_permissions_are_denied_without_bypassing_other_faq_actions(): void
    {
        $faq = $this->faq();
        $viewOnly = $this->userWithPermissions('faq_viewer', ['dashboard.view', 'faqs.view']);
        $createOnly = $this->userWithPermissions('faq_creator', ['dashboard.view', 'faqs.create']);
        $updateOnly = $this->userWithPermissions('faq_editor', ['dashboard.view', 'faqs.update']);
        $deleteOnly = $this->userWithPermissions('faq_deleter', ['dashboard.view', 'faqs.delete']);

        $this->actingAs($viewOnly)->get(route('admin.faqs.index'))->assertOk();
        $this->actingAs($viewOnly)->get(route('admin.faqs.create'))->assertForbidden();
        $this->actingAs($createOnly)->get(route('admin.faqs.create'))->assertOk();
        $this->actingAs($createOnly)->get(route('admin.faqs.index'))->assertForbidden();
        $this->actingAs($updateOnly)->get(route('admin.faqs.edit', $faq))->assertOk();
        $this->actingAs($updateOnly)->get(route('admin.faqs.create'))->assertForbidden();
        $this->actingAs($deleteOnly)
            ->delete(route('admin.faqs.destroy', $faq))
            ->assertRedirect(route('admin.faqs.index'));
        $this->assertDatabaseMissing('faqs', ['id' => $faq->id]);
    }

    public function test_super_admin_bypass_keeps_faq_access_even_when_faq_permissions_are_revoked(): void
    {
        $superAdmin = $this->userWithRole(Role::SUPER_ADMIN);
        $role = $superAdmin->roles()->firstOrFail();
        $role->permissions()->detach(Permission::whereIn('name', [
            'faqs.view', 'faqs.create', 'faqs.update', 'faqs.delete',
        ])->pluck('id'));

        $this->actingAs($superAdmin)
            ->get(route('admin.faqs.index'))
            ->assertOk();
        $this->actingAs($superAdmin)
            ->get(route('admin.faqs.create'))
            ->assertOk();

        $this->actingAs($superAdmin)
            ->post(route('admin.faqs.store'), $this->payload())
            ->assertRedirect(route('admin.faqs.index'));
        $faq = Faq::firstOrFail();

        $this->actingAs($superAdmin)
            ->put(route('admin.faqs.update', $faq), $this->payload(['question_vi' => 'Super admin updated']))
            ->assertRedirect(route('admin.faqs.index'));
        $this->actingAs($superAdmin)
            ->delete(route('admin.faqs.destroy', $faq))
            ->assertRedirect(route('admin.faqs.index'));
    }

    public function test_create_form_exposes_csrf_token_and_safe_no_js_submission_contract(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->get(route('admin.faqs.create'))
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('novalidate', false)
            ->assertSee('method="POST"', false);
    }

    private function userWithRole(string $role, array $attributes = []): User
    {
        $user = User::factory()->create(array_merge(['status' => 'active'], $attributes));
        $user->roles()->attach(Role::where('name', $role)->firstOrFail());

        return $user;
    }

    /** @param list<string> $permissionNames */
    private function userWithPermissions(string $roleName, array $permissionNames): User
    {
        $role = Role::create([
            'name' => $roleName,
            'description' => 'FAQ authorization test role',
            'is_admin' => true,
            'is_system' => false,
        ]);
        $role->permissions()->sync(Permission::whereIn('name', $permissionNames)->pluck('id'));

        $user = User::factory()->create(['status' => 'active']);
        $user->roles()->attach($role);

        return $user;
    }

    private function faq(): Faq
    {
        return Faq::create([
            'question_vi' => 'FAQ authorization VI',
            'question_en' => 'FAQ authorization EN',
            'answer_vi' => 'Answer VI',
            'answer_en' => 'Answer EN',
            'sort_order' => 1,
            'status' => true,
        ]);
    }

    /** @param array<string, mixed> $overrides */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'question_vi' => 'Vietnamese question',
            'question_en' => 'English question',
            'answer_vi' => 'Vietnamese answer',
            'answer_en' => 'English answer',
            'sort_order' => 10,
            'status' => '1',
        ], $overrides);
    }
}
