<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Database\Seeders\OperatingHourSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_with_settings_hours_and_featured_products(): void
    {
        $this->seed([SettingSeeder::class, OperatingHourSeeder::class]);

        $activeCategory = Category::factory()->create(['name' => 'Espresso Bar', 'slug' => 'espresso-bar', 'is_active' => true]);
        $inactiveCategory = Category::factory()->create(['name' => 'Archived', 'slug' => 'archived', 'is_active' => false]);

        $featured = Product::factory()->create([
            'category_id' => $activeCategory->id,
            'name' => 'Signature Latte',
            'is_featured' => true,
            'availability_status' => Product::STATUS_AVAILABLE,
        ]);

        // Must NOT appear on public homepage
        Product::factory()->create([
            'category_id' => $activeCategory->id,
            'name' => 'Hidden Drink',
            'is_featured' => true,
            'availability_status' => Product::STATUS_INACTIVE,
        ]);
        Product::factory()->create([
            'category_id' => $inactiveCategory->id,
            'name' => 'Archived Drink',
            'is_featured' => true,
            'availability_status' => Product::STATUS_AVAILABLE,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home')
                ->where('settings.shop_name', 'Cafien')
                ->where('occupancySummary.status', 'offline')
                ->has('operatingHours', 7)
                ->has('featuredProducts', 1)
                ->where('featuredProducts.0.name', $featured->name)
            );
    }

    public function test_about_and_contact_pages_render_and_sanitize_non_https_map_urls(): void
    {
        $this->seed([SettingSeeder::class, OperatingHourSeeder::class]);

        Setting::query()->where('key', 'shop_map_embed_url')->update(['value' => 'javascript:alert(1)']);

        $this->get(route('public.about'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/About')
                ->has('operatingHours', 7)
            );

        $this->get(route('public.contact'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Contact')
                ->where('settings.shop_map_embed_url', null)
                ->has('operatingHours', 7)
            );
    }

    public function test_public_menu_supports_category_search_and_availability_filters(): void
    {
        $espresso = Category::factory()->create(['name' => 'Espresso', 'slug' => 'espresso', 'is_active' => true]);
        $tea = Category::factory()->create(['name' => 'Tea', 'slug' => 'tea', 'is_active' => true]);

        Product::factory()->create([
            'category_id' => $espresso->id,
            'name' => 'Caramel Cortado',
            'availability_status' => Product::STATUS_AVAILABLE,
        ]);
        Product::factory()->create([
            'category_id' => $tea->id,
            'name' => 'Uji Matcha',
            'availability_status' => Product::STATUS_SOLD_OUT,
        ]);
        Product::factory()->create([
            'category_id' => $espresso->id,
            'name' => 'Draft Secret Espresso',
            'availability_status' => Product::STATUS_INACTIVE,
        ]);

        // Unfiltered shows only available + sold_out (2 items)
        $this->get(route('public.menu.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Menu/Index')
                ->has('products.data', 2)
            );

        // Filter by category
        $this->get(route('public.menu.index', ['category' => 'tea']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('products.data', 1)
                ->where('products.data.0.name', 'Uji Matcha')
            );

        // Filter by search
        $this->get(route('public.menu.index', ['search' => 'Cortado']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('products.data', 1)
                ->where('products.data.0.name', 'Caramel Cortado')
            );

        // Filter by availability
        $this->get(route('public.menu.index', ['availability' => 'sold_out']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('products.data', 1)
                ->where('products.data.0.name', 'Uji Matcha')
            );
    }

    public function test_menu_detail_renders_visible_product_and_returns_404_for_inactive(): void
    {
        $activeCategory = Category::factory()->create(['is_active' => true]);
        $inactiveCategory = Category::factory()->create(['is_active' => false]);

        $visible = Product::factory()->create([
            'category_id' => $activeCategory->id,
            'slug' => 'flat-white',
            'availability_status' => Product::STATUS_AVAILABLE,
        ]);
        $related = Product::factory()->create([
            'category_id' => $activeCategory->id,
            'slug' => 'cappuccino',
            'availability_status' => Product::STATUS_AVAILABLE,
        ]);
        $inactiveProduct = Product::factory()->create([
            'category_id' => $activeCategory->id,
            'slug' => 'hidden-item',
            'availability_status' => Product::STATUS_INACTIVE,
        ]);
        $hiddenByCategory = Product::factory()->create([
            'category_id' => $inactiveCategory->id,
            'slug' => 'archived-item',
            'availability_status' => Product::STATUS_AVAILABLE,
        ]);

        $this->get(route('public.menu.show', $visible->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Menu/Show')
                ->where('product.slug', 'flat-white')
                ->has('relatedProducts', 1)
                ->where('relatedProducts.0.slug', $related->slug)
            );

        $this->get(route('public.menu.show', $inactiveProduct->slug))->assertNotFound();
        $this->get(route('public.menu.show', $hiddenByCategory->slug))->assertNotFound();
    }
}
