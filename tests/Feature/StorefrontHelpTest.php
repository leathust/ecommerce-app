<?php

namespace Tests\Feature;

use App\Models\Faq;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontHelpTest extends TestCase
{
    use RefreshDatabase;

    public function test_help_page_renders_published_faqs_only(): void
    {
        Faq::create([
            'question_vi' => 'Câu hỏi công khai', 'question_en' => 'Public question',
            'answer_vi' => 'Câu trả lời công khai', 'answer_en' => 'Public answer',
            'sort_order' => 2, 'status' => true,
        ]);
        Faq::create([
            'question_vi' => 'Câu hỏi ẩn', 'question_en' => 'Hidden question',
            'answer_vi' => 'Ẩn', 'answer_en' => 'Hidden',
            'sort_order' => 1, 'status' => false,
        ]);

        $this->withSession(['storefront_locale' => 'en'])->get(route('help'))
            ->assertOk()
            ->assertSee('Public question')
            ->assertSee('Public answer')
            ->assertDontSee('Hidden question');
    }

    public function test_help_escapes_faq_content(): void
    {
        Faq::create([
            'question_vi' => '<script>alert(1)</script>', 'question_en' => '<script>alert(1)</script>',
            'answer_vi' => '<img src=x onerror=alert(1)>', 'answer_en' => '<img src=x onerror=alert(1)>',
            'sort_order' => 1, 'status' => true,
        ]);

        $this->withSession(['storefront_locale' => 'en'])->get(route('help'))
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false);
    }

    public function test_help_links_to_tracking_and_contact(): void
    {
        $this->get(route('help'))->assertOk()
            ->assertSee(route('track-order'), false)
            ->assertSee(route('contact'), false);
    }
}
