<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFaqNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_faq_navigation_is_permission_aware_and_marks_active_route(): void
    {
        $support = $this->userWithRole('customer_support');
        $catalog = $this->userWithRole('catalog_manager');

        $this->actingAs($support)
            ->get(route('admin.faqs.index'))
            ->assertOk()
            ->assertSee(route('admin.faqs.index'), false)
            ->assertSee('fa-circle-question', false)
            ->assertSee('active', false);

        $this->actingAs($support)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.faqs.index'), false);

        $this->actingAs($catalog)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.faqs.index'), false);
    }

    public function test_faq_list_has_responsive_mobile_and_accessible_filter_contract(): void
    {
        $source = file_get_contents(resource_path('views/admin/faqs/index.blade.php'));
        $styles = file_get_contents(public_path('assets/admin/css/app.css'));

        $this->assertIsString($source);
        $this->assertIsString($styles);
        $this->assertStringContainsString('aria-labelledby="faq-filter-title"', $source);
        $this->assertStringContainsString('type="search"', $source);
        $this->assertStringContainsString('class="m-table table align-middle faq-table"', $source);
        $this->assertStringContainsString('data-label="Nội dung"', $source);
        $this->assertStringContainsString('.faq-table td::before', $styles);
        $this->assertStringContainsString('@media (max-width: 767.98px)', $styles);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->roles()->attach(Role::where('name', $role)->firstOrFail());

        return $user;
    }
}
