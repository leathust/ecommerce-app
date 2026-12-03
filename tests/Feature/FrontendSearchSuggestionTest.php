<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendSearchSuggestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_search_exposes_progressive_suggestion_contract(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-search-form', false)
            ->assertSee('data-suggestions-url="'.route('storefront.search.suggestions').'"', false)
            ->assertSee('role="combobox"', false)
            ->assertSee('aria-controls="storefront-search-suggestions"', false)
            ->assertSee('role="listbox"', false)
            ->assertSee('data-search-loading', false)
            ->assertSee('method="GET"', false)
            ->assertSee('action="'.route('shop').'"', false);
    }

    public function test_suggestion_ui_has_mobile_layout_and_reduced_motion_fallback(): void
    {
        $styles = file_get_contents(public_path('assets/frontend/css/styles.css'));

        $this->assertIsString($styles);
        $this->assertStringContainsString('.search-suggestions', $styles);
        $this->assertStringContainsString('.site-header .search { grid-area: search; display: block;', $styles);
        $this->assertStringContainsString('@media (prefers-reduced-motion: reduce)', $styles);
    }
}
