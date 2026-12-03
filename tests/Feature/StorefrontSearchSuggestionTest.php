<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontSearchSuggestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_suggestions_return_safe_product_cards_with_detail_urls(): void
    {
        $category = Category::create([
            'name_vi' => 'Thiết bị ảnh', 'name_en' => 'Photo gear', 'slug' => 'photo-gear', 'status' => true,
        ]);
        $brand = Brand::create([
            'name_vi' => 'Nova Labs', 'name_en' => 'Nova Labs', 'slug' => 'nova-labs', 'status' => true,
        ]);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'sku' => 'SUGGEST-CAMERA-01',
            'name_vi' => 'Máy ảnh Nova',
            'name_en' => 'Nova Camera',
            'slug' => 'nova-camera',
            'price' => 1250000,
            'quantity' => 8,
        ]);

        $response = $this->getJson(route('storefront.search.suggestions', ['q' => 'camera']));

        $response->assertOk()
            ->assertJsonPath('meta.query', 'camera')
            ->assertJsonPath('meta.count', 1)
            ->assertJsonPath('meta.limit', 10)
            ->assertJsonPath('data.0.id', $product->id)
            ->assertJsonPath('data.0.url', route('products.show', ['storefrontProduct' => $product->slug]))
            ->assertJsonPath('data.0.sku', 'SUGGEST-CAMERA-01')
            ->assertJsonMissingPath('data.0.password');
    }

    public function test_suggestions_reuse_full_text_fields_and_exclude_unpublished_products(): void
    {
        $category = Category::create([
            'name_vi' => 'Phụ kiện', 'name_en' => 'Accessories', 'slug' => 'accessories-suggest', 'status' => true,
        ]);
        $brand = Brand::create([
            'name_vi' => 'Atlas Audio', 'name_en' => 'Atlas Audio', 'slug' => 'atlas-audio-suggest', 'status' => true,
        ]);
        $brandMatch = Product::factory()->create([
            'category_id' => $category->id, 'brand_id' => $brand->id,
            'name_vi' => 'Tai nghe chính hãng', 'name_en' => 'Official headphones',
            'sku' => 'SUGGEST-BRAND-01', 'slug' => 'official-headphones',
        ]);
        Product::factory()->inactive()->create([
            'category_id' => $category->id, 'brand_id' => $brand->id,
            'name_vi' => 'Tai nghe ẩn', 'name_en' => 'Hidden headphones',
            'sku' => 'SUGGEST-HIDDEN-01', 'slug' => 'hidden-headphones',
        ]);

        $this->getJson(route('storefront.search.suggestions', ['q' => 'atlas']))
            ->assertOk()
            ->assertJsonPath('data.0.id', $brandMatch->id)
            ->assertJsonCount(1, 'data');

        $this->getJson(route('storefront.search.suggestions', ['q' => 'atlas audio']))
            ->assertOk()
            ->assertJsonPath('data.0.id', $brandMatch->id);
    }

    public function test_suggestions_are_hard_limited_to_ten_and_empty_query_is_safe(): void
    {
        $category = Category::factory()->create(['slug' => 'suggestions-limit']);
        Product::factory()->count(12)->create([
            'category_id' => $category->id,
            'name_vi' => 'Limit result',
            'name_en' => 'Limit result',
        ]);

        $this->getJson(route('storefront.search.suggestions', ['q' => 'limit']))
            ->assertOk()
            ->assertJsonPath('meta.limit', 10)
            ->assertJsonCount(10, 'data');

        $this->getJson(route('storefront.search.suggestions'))
            ->assertOk()
            ->assertJsonPath('meta.count', 0)
            ->assertJsonPath('data', []);
    }

    public function test_suggestions_validate_query_length_and_use_dedicated_throttle(): void
    {
        $this->getJson(route('storefront.search.suggestions', ['q' => str_repeat('x', 101)]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['q']);

        $route = app('router')->getRoutes()->getByName('storefront.search.suggestions');

        $this->assertNotNull($route);
        $this->assertContains('throttle:storefront-search-suggestions', $route->middleware());
    }
}
