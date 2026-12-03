<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFaqHelpIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_publish_and_unpublish_are_reflected_immediately_on_help(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.faqs.store'), $this->payload([
                'question_en' => 'New published question',
                'answer_en' => 'New published answer',
                'status' => '1',
            ]))
            ->assertRedirect(route('admin.faqs.index'));

        $faq = Faq::query()->firstOrFail();

        $this->withSession(['storefront_locale' => 'en'])
            ->get(route('help'))
            ->assertOk()
            ->assertSeeText('New published question')
            ->assertSeeText('New published answer');

        $this->actingAs($admin)
            ->put(route('admin.faqs.update', $faq), $this->payload([
                'question_en' => 'No longer published question',
                'answer_en' => 'No longer published answer',
                'status' => '0',
            ]))
            ->assertRedirect(route('admin.faqs.index'));

        $this->withSession(['storefront_locale' => 'en'])
            ->get(route('help'))
            ->assertOk()
            ->assertDontSeeText('New published question')
            ->assertDontSeeText('No longer published question')
            ->assertDontSeeText('No longer published answer');
    }

    public function test_help_published_boundary_and_order_are_consistent_for_vi_and_en(): void
    {
        Faq::create([
            'question_vi' => 'First Vietnamese',
            'question_en' => 'First English',
            'answer_vi' => 'First answer VI',
            'answer_en' => 'First answer EN',
            'sort_order' => 10,
            'status' => true,
        ]);
        Faq::create([
            'question_vi' => 'Second Vietnamese',
            'question_en' => 'Second English',
            'answer_vi' => 'Second answer VI',
            'answer_en' => 'Second answer EN',
            'sort_order' => 20,
            'status' => true,
        ]);
        Faq::create([
            'question_vi' => 'Hidden Vietnamese',
            'question_en' => 'Hidden English',
            'answer_vi' => 'Hidden answer VI',
            'answer_en' => 'Hidden answer EN',
            'sort_order' => 1,
            'status' => false,
        ]);

        $this->withSession(['storefront_locale' => 'vi'])
            ->get(route('help'))
            ->assertOk()
            ->assertSeeInOrder(['First Vietnamese', 'Second Vietnamese'])
            ->assertDontSeeText('Hidden Vietnamese')
            ->assertDontSeeText('Hidden answer VI');

        $this->withSession(['storefront_locale' => 'en'])
            ->get(route('help'))
            ->assertOk()
            ->assertSeeInOrder(['First English', 'Second English'])
            ->assertDontSeeText('Hidden English')
            ->assertDontSeeText('Hidden answer EN');
    }

    public function test_help_falls_back_to_vietnamese_content_when_english_is_blank(): void
    {
        Faq::create([
            'question_vi' => 'Vietnamese fallback question',
            'question_en' => '',
            'answer_vi' => 'Vietnamese fallback answer',
            'answer_en' => '',
            'sort_order' => 1,
            'status' => true,
        ]);

        $this->withSession(['storefront_locale' => 'en'])
            ->get(route('help'))
            ->assertOk()
            ->assertSeeText('Vietnamese fallback question')
            ->assertSeeText('Vietnamese fallback answer');
    }

    public function test_admin_mutation_rejects_html_before_it_can_reach_help(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)
            ->post(route('admin.faqs.store'), $this->payload([
                'question_en' => 'Safe <script>alert(1)</script>',
                'answer_en' => 'Answer <img src=x onerror=alert(1)>',
                'status' => '1',
            ]))
            ->assertSessionHasErrors(['question_en', 'answer_en']);

        $this->assertDatabaseCount('faqs', 0);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->roles()->attach(Role::where('name', $role)->firstOrFail());

        return $user;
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
