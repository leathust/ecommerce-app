<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\Faq;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminFaqTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_index_route_uses_faq_view_permission_and_respects_admin_boundary(): void
    {
        $route = Route::getRoutes()->getByName('admin.faqs.index');

        $this->assertNotNull($route);
        $this->assertContains('permission:faqs.view', $route->gatherMiddleware());

        $this->get(route('admin.faqs.index'))->assertRedirect(route('admin.login'));
        $this->actingAs($this->userWithRole('catalog_manager'))
            ->get(route('admin.faqs.index'))
            ->assertForbidden();
        $this->actingAs($this->userWithRole('customer_support'))
            ->get(route('admin.faqs.index'))
            ->assertOk();
    }

    public function test_admin_can_search_all_faq_text_fields_and_filter_published_state(): void
    {
        $actor = $this->userWithRole('admin');
        $publishedViQuestion = $this->faq(['question_vi' => 'Thanh toán bằng QR', 'sort_order' => 10]);
        $publishedEnQuestion = $this->faq(['question_en' => 'Shipping policy', 'sort_order' => 20]);
        $publishedViAnswer = $this->faq(['answer_vi' => 'Bạn có thể đổi trả trong 30 ngày', 'sort_order' => 30]);
        $publishedEnAnswer = $this->faq(['answer_en' => 'Refunds are processed within five days', 'sort_order' => 40]);
        $unpublished = $this->faq(['question_vi' => 'Thanh toán nội bộ', 'status' => false, 'sort_order' => 50]);

        foreach ([
            ['Thanh toán', $publishedViQuestion],
            ['Shipping', $publishedEnQuestion],
            ['đổi trả', $publishedViAnswer],
            ['Refunds', $publishedEnAnswer],
        ] as [$query, $expected]) {
            $response = $this->actingAs($actor)
                ->get(route('admin.faqs.index', ['q' => $query, 'status' => 'published']))
                ->assertOk();
            $this->assertContains($expected->id, $response->viewData('faqs')->pluck('id')->all());
        }

        $this->actingAs($actor)
            ->get(route('admin.faqs.index', ['q' => 'Thanh toán', 'status' => 'unpublished']))
            ->assertOk()
            ->assertSeeText($unpublished->question_vi)
            ->assertDontSeeText($publishedViQuestion->question_vi);
    }

    public function test_index_is_stably_sorted_and_pagination_preserves_filters(): void
    {
        $actor = $this->userWithRole('admin');
        foreach (range(1, 16) as $sortOrder) {
            $this->faq([
                'question_vi' => 'FAQ '.$sortOrder,
                'question_en' => 'FAQ '.$sortOrder,
                'sort_order' => $sortOrder,
            ]);
        }

        $response = $this->actingAs($actor)
            ->get(route('admin.faqs.index', ['q' => 'FAQ', 'status' => 'published', 'page' => 2]));

        $response->assertOk()
            ->assertSeeText('FAQ 16')
            ->assertSee('q=FAQ', false)
            ->assertSee('status=published', false);
        $this->assertSame(2, $response->viewData('faqs')->currentPage());
    }

    public function test_admin_can_create_update_delete_faq_and_each_mutation_is_audited(): void
    {
        $actor = $this->userWithRole('admin');
        $payload = $this->payload([
            'question_vi' => '  Câu hỏi mới  ',
            'status' => '0',
            'password' => 'must-not-be-stored',
        ]);

        $this->actingAs($actor)
            ->post(route('admin.faqs.store'), $payload)
            ->assertRedirect(route('admin.faqs.index'));

        $faq = Faq::firstOrFail();
        $this->assertSame('Câu hỏi mới', $faq->question_vi);
        $this->assertFalse($faq->status);
        $this->assertDatabaseHas('admin_audit_logs', [
            'action' => 'faq.created',
            'subject_type' => Faq::class,
            'subject_id' => $faq->id,
        ]);
        $createdAudit = AdminAuditLog::where('action', 'faq.created')->firstOrFail();
        $this->assertSame('Câu hỏi mới', $createdAudit->after_values['faq']['question_vi']);
        $this->assertArrayNotHasKey('password', $createdAudit->after_values);

        $this->actingAs($actor)
            ->put(route('admin.faqs.update', $faq), $this->payload([
                'question_vi' => 'Câu hỏi đã cập nhật',
                'status' => '1',
                'sort_order' => 25,
            ]))
            ->assertRedirect(route('admin.faqs.index'));

        $this->assertSame('Câu hỏi đã cập nhật', $faq->fresh()->question_vi);
        $this->assertTrue($faq->fresh()->status);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'faq.updated', 'subject_id' => $faq->id]);

        $this->actingAs($actor)
            ->delete(route('admin.faqs.destroy', $faq))
            ->assertRedirect(route('admin.faqs.index'));

        $this->assertDatabaseMissing('faqs', ['id' => $faq->id]);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'faq.deleted', 'subject_id' => $faq->id]);
    }

    public function test_faq_mutations_follow_create_update_delete_permissions(): void
    {
        $support = $this->userWithRole('customer_support');
        $faq = $this->faq();

        $this->actingAs($support)
            ->post(route('admin.faqs.store'), $this->payload())
            ->assertForbidden();
        $this->actingAs($support)
            ->put(route('admin.faqs.update', $faq), $this->payload())
            ->assertForbidden();
        $this->actingAs($support)
            ->delete(route('admin.faqs.destroy', $faq))
            ->assertForbidden();
        $this->assertDatabaseHas('faqs', ['id' => $faq->id]);
    }

    public function test_save_request_rejects_html_unknown_values_and_out_of_range_fields(): void
    {
        $actor = $this->userWithRole('admin');

        $this->actingAs($actor)
            ->post(route('admin.faqs.store'), $this->payload([
                'question_vi' => '<script>alert(1)</script>',
                'question_en' => str_repeat('q', 501),
                'answer_vi' => str_repeat('a', 10001),
                'sort_order' => -1,
                'status' => 'not-a-boolean',
                'unexpected' => 'must-not-be-accepted',
            ]))
            ->assertSessionHasErrors(['question_vi', 'question_en', 'answer_vi', 'sort_order', 'status']);

        $this->assertDatabaseCount('faqs', 0);
        $this->assertDatabaseCount('admin_audit_logs', 0);
    }

    public function test_invalid_filter_is_rejected(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get(route('admin.faqs.index', ['status' => 'draft']))
            ->assertSessionHasErrors('status');
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->roles()->attach(Role::where('name', $role)->firstOrFail());

        return $user;
    }

    /** @param array<string, mixed> $overrides */
    private function faq(array $overrides = []): Faq
    {
        return Faq::create(array_merge([
            'question_vi' => 'Câu hỏi VI mặc định',
            'question_en' => 'Default English question',
            'answer_vi' => 'Câu trả lời VI mặc định',
            'answer_en' => 'Default English answer',
            'sort_order' => 0,
            'status' => true,
        ], $overrides));
    }

    /** @param array<string, mixed> $overrides */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'question_vi' => 'Câu hỏi VI',
            'question_en' => 'English question',
            'answer_vi' => 'Câu trả lời VI',
            'answer_en' => 'English answer',
            'sort_order' => 10,
            'status' => '1',
        ], $overrides);
    }
}
