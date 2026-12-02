<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_search_is_a_native_get_form_to_shop(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('action="'.route('shop').'"', false)
            ->assertSee('method="GET"', false)
            ->assertSee('name="q"', false)
            ->assertDontSee('onsubmit="event.preventDefault();"', false);
    }

    public function test_header_search_preserves_query_when_on_shop(): void
    {
        $this->get(route('shop', ['q' => 'camera']))->assertOk()
            ->assertSee('name="q" value="camera"', false);
    }

    public function test_header_search_query_reaches_catalog_results(): void
    {
        $category = Category::create([
            'name_vi' => 'Điện tử', 'name_en' => 'Electronics', 'slug' => 'electronics', 'status' => true,
        ]);
        Product::create([
            'category_id' => $category->id,
            'sku' => 'SKU-CAMERA-01', 'name_vi' => 'Máy ảnh Alpha', 'name_en' => 'Alpha camera',
            'slug' => 'alpha-camera', 'description_vi' => 'Camera', 'description_en' => 'Camera',
            'price' => 100000, 'quantity' => 4, 'status' => true,
        ]);

        $this->get(route('shop', ['q' => 'camera']))->assertOk()->assertSeeText('Máy ảnh Alpha');
    }

    public function test_full_text_search_covers_product_and_related_catalog_fields(): void
    {
        $category = Category::create([
            'name_vi' => 'Thiết bị âm thanh', 'name_en' => 'Audio Gear', 'slug' => 'category-search-unique', 'status' => true,
        ]);
        $brand = Brand::create([
            'name_vi' => 'Nova Labs', 'name_en' => 'Nova Labs', 'slug' => 'brand-search-unique', 'status' => true,
        ]);

        Product::create([
            'category_id' => $category->id, 'brand_id' => $brand->id,
            'sku' => 'SKU-NAME-UNIQUE', 'name_vi' => 'Alpha Device', 'name_en' => 'Alpha Device',
            'slug' => 'alpha-device', 'description_vi' => 'Mô tả chung', 'description_en' => 'Generic description',
            'price' => 100000, 'quantity' => 4, 'status' => true,
        ]);
        Product::create([
            'category_id' => $category->id, 'brand_id' => $brand->id,
            'sku' => 'SKU-UNIQUE-42', 'name_vi' => 'Beta Camera', 'name_en' => 'Beta Camera',
            'slug' => 'beta-camera', 'description_vi' => 'Mô tả chung', 'description_en' => 'Generic description',
            'price' => 100000, 'quantity' => 4, 'status' => true,
        ]);
        Product::create([
            'category_id' => $category->id, 'brand_id' => $brand->id,
            'sku' => 'SKU-DESCRIPTION-UNIQUE', 'name_vi' => 'Gamma Speaker', 'name_en' => 'Gamma Speaker',
            'slug' => 'gamma-speaker', 'description_vi' => 'Rare description token', 'description_en' => 'Rare description token',
            'price' => 100000, 'quantity' => 4, 'status' => true,
        ]);

        foreach ([
            ['Nova Alpha', 'Alpha Device'],
            ['SKU-UNIQUE-42', 'Beta Camera'],
            ['Nova Labs', 'Gamma Speaker'],
            ['brand-search-unique', 'Gamma Speaker'],
            ['Thiết bị âm thanh', 'Beta Camera'],
            ['category-search-unique', 'Beta Camera'],
            ['description token', 'Gamma Speaker'],
        ] as [$query, $expected]) {
            $this->get(route('shop', ['q' => $query]))
                ->assertOk()
                ->assertSeeText($expected);
        }
    }
}
