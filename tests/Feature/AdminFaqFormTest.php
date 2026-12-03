<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminFaqFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_create_and_edit_routes_are_permission_protected_and_render_shared_bilingual_form(): void
    {
        $createRoute = Route::getRoutes()->getByName('admin.faqs.create');
        $editRoute = Route::getRoutes()->getByName('admin.faqs.edit');

        $this->assertNotNull($createRoute);
        $this->assertNotNull($editRoute);
        $this->assertContains('permission:faqs.create', $createRoute->gatherMiddleware());
        $this->assertContains('permission:faqs.update', $editRoute->gatherMiddleware());

        $admin = $this->userWithRole('admin');
        $faq = $this->faq();

        $this->actingAs($admin)
            ->get(route('admin.faqs.create'))
            ->assertOk()
            ->assertSee(route('admin.faqs.store'), false)
            ->assertSee('name="question_vi"', false)
            ->assertSee('name="question_en"', false)
            ->assertSee('name="answer_vi"', false)
            ->assertSee('name="answer_en"', false)
            ->assertSee('name="sort_order"', false)
            ->assertSee('name="status"', false);

        $this->actingAs($admin)
            ->get(route('admin.faqs.edit', $faq))
            ->assertOk()
            ->assertSee(route('admin.faqs.update', $faq), false)
            ->assertSee('value="'.$faq->question_vi.'"', false)
            ->assertSee($faq->answer_en, false)
            ->assertSee('name="_method"', false)
            ->assertSee('value="PUT"', false);
    }

    public function test_create_and_edit_forms_are_hidden_from_view_only_support_role(): void
    {
        $support = $this->userWithRole('customer_support');
        $faq = $this->faq();

        $this->actingAs($support)
            ->get(route('admin.faqs.create'))
            ->assertForbidden();

        $this->actingAs($support)
            ->get(route('admin.faqs.edit', $faq))
            ->assertForbidden();

        $this->actingAs($support)
            ->get(route('admin.faqs.index'))
            ->assertOk()
            ->assertSeeText('Chỉ xem')
            ->assertDontSee(route('admin.faqs.edit', $faq), false)
            ->assertDontSee(route('admin.faqs.destroy', $faq), false);
    }

    public function test_admin_list_exposes_edit_delete_actions_with_confirmation_contract(): void
    {
        $admin = $this->userWithRole('admin');
        $faq = $this->faq();

        $this->actingAs($admin)
            ->get(route('admin.faqs.index'))
            ->assertOk()
            ->assertSee(route('admin.faqs.edit', $faq), false)
            ->assertSee(route('admin.faqs.destroy', $faq), false)
            ->assertSee('data-confirm-title=', false)
            ->assertSee('data-confirm-message=', false)
            ->assertSee('data-confirm-button=', false);
    }

    public function test_form_source_keeps_field_errors_old_input_and_no_js_accessibility_contract(): void
    {
        $source = file_get_contents(resource_path('views/admin/faqs/form.blade.php'));

        $this->assertIsString($source);
        $this->assertStringContainsString('novalidate', $source);
        $this->assertStringContainsString('maxlength="500"', $source);
        $this->assertStringContainsString('maxlength="10000"', $source);
        $this->assertStringContainsString('aria-describedby=', $source);
        $this->assertStringContainsString('@error(', $source);
        $this->assertStringContainsString("old('question_", $source);
        $this->assertStringContainsString('type="number"', $source);
        $this->assertStringContainsString('type="checkbox"', $source);
        $this->assertStringContainsString('type="submit"', $source);
        $this->assertStringContainsString("@method('PUT')", $source);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->roles()->attach(Role::where('name', $role)->firstOrFail());

        return $user;
    }

    private function faq(): Faq
    {
        return Faq::create([
            'question_vi' => 'Câu hỏi VI mặc định',
            'question_en' => 'Default English question',
            'answer_vi' => 'Câu trả lời VI mặc định',
            'answer_en' => 'Default English answer',
            'sort_order' => 10,
            'status' => true,
        ]);
    }
}
