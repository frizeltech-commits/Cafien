<?php

namespace Tests\Feature;

use App\Models\CafeTable;
use App\Models\Category;
use App\Models\Gallery;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_authorization_for_management_routes(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $customer = User::factory()->customer()->create();

        // Owner & Admin have full access
        foreach ([$owner, $admin] as $manager) {
            $this->actingAs($manager)->get(route('manage.products.index'))->assertOk();
            $this->actingAs($manager)->get(route('manage.categories.index'))->assertOk();
            $this->actingAs($manager)->get(route('manage.tables.index'))->assertOk();
            $this->actingAs($manager)->get(route('manage.settings.edit'))->assertOk();
        }

        // Staff can view tables read-only, forbidden on mutations, menu, and settings
        $this->actingAs($staff)
            ->get(route('manage.tables.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('canManage', false));

        $this->actingAs($staff)->post(route('manage.tables.store'), [
            'table_number' => 'T-99',
            'capacity' => 2,
            'location' => 'Main',
            'operational_status' => CafeTable::STATUS_ACTIVE,
        ])->assertForbidden();

        $this->actingAs($staff)->get(route('manage.products.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('manage.categories.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('manage.settings.edit'))->assertForbidden();

        // Customer is forbidden on all management routes
        $this->actingAs($customer)->get(route('manage.tables.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('manage.products.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('manage.categories.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('manage.settings.edit'))->assertForbidden();
    }

    public function test_admin_can_crud_categories_and_cannot_delete_category_with_products(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('manage.categories.store'), [
            'name' => 'Cold Brew',
            'slug' => '',
            'description' => 'Slow steeped coffee.',
            'is_active' => true,
            'sort_order' => 5,
        ])->assertSessionHasNoErrors();

        $category = Category::query()->where('slug', 'cold-brew')->firstOrFail();

        $this->actingAs($admin)->put(route('manage.categories.update', $category), [
            'name' => 'Cold Brew & Nitro',
            'slug' => 'cold-brew-nitro',
            'description' => 'Updated description',
            'is_active' => true,
            'sort_order' => 2,
        ])->assertSessionHasNoErrors();

        $category->refresh();
        $this->assertSame('cold-brew-nitro', $category->slug);

        // Attach a product: deletion must be prevented safely
        $product = Product::factory()->create(['category_id' => $category->id]);

        $this->actingAs($admin)
            ->delete(route('manage.categories.destroy', $category))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        // Remove product then delete category cleanly
        $product->delete();

        $this->actingAs($admin)
            ->delete(route('manage.categories.destroy', $category))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_admin_can_crud_products_with_validated_image_upload_and_reject_invalid_inputs(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();

        // Reject negative price & spoofed non-image file
        $this->actingAs($admin)->post(route('manage.products.store'), [
            'category_id' => $category->id,
            'name' => 'Bad Product',
            'price' => -5000,
            'availability_status' => Product::STATUS_AVAILABLE,
            'is_featured' => false,
            'image' => UploadedFile::fake()->create('script.php', 10, 'text/x-php'),
        ])->assertSessionHasErrors(['price', 'image']);

        // Create valid product with real PNG binary bytes (no GD dependency needed)
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $image = UploadedFile::fake()->createWithContent('latte.png', $pngBytes);

        $this->actingAs($admin)->post(route('manage.products.store'), [
            'category_id' => $category->id,
            'name' => 'Oat Milk Latte',
            'slug' => '',
            'description' => 'Smooth oat milk latte.',
            'price' => 45000,
            'availability_status' => Product::STATUS_AVAILABLE,
            'is_featured' => true,
            'image' => $image,
        ])->assertSessionHasNoErrors();

        $product = Product::query()->where('slug', 'oat-milk-latte')->firstOrFail();
        $this->assertNotNull($product->image_path);
        Storage::disk('public')->assertExists($product->image_path);

        // Toggle status
        $this->actingAs($admin)->patch(route('manage.products.status', $product), [
            'availability_status' => Product::STATUS_SOLD_OUT,
        ])->assertSessionHasNoErrors();

        $this->assertSame(Product::STATUS_SOLD_OUT, $product->fresh()->availability_status);

        // Delete removes stored image cleanly
        $storedPath = $product->image_path;
        $this->actingAs($admin)->delete(route('manage.products.destroy', $product))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        Storage::disk('public')->assertMissing($storedPath);
    }

    public function test_owner_can_crud_tables_with_operational_status(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->post(route('manage.tables.store'), [
            'table_number' => 't-10',
            'capacity' => 4,
            'location' => 'Indoor Main',
            'operational_status' => CafeTable::STATUS_ACTIVE,
            'description' => 'Corner table',
        ])->assertSessionHasNoErrors();

        $table = CafeTable::query()->where('table_number', 'T-10')->firstOrFail();

        // Duplicate table_number rejected
        $this->actingAs($owner)->post(route('manage.tables.store'), [
            'table_number' => 'T-10',
            'capacity' => 2,
            'location' => 'Patio',
            'operational_status' => CafeTable::STATUS_ACTIVE,
        ])->assertSessionHasErrors('table_number');

        // Switch operational status to maintenance
        $this->actingAs($owner)->patch(route('manage.tables.status', $table), [
            'operational_status' => CafeTable::STATUS_MAINTENANCE,
        ])->assertSessionHasNoErrors();

        $this->assertSame(CafeTable::STATUS_MAINTENANCE, $table->fresh()->operational_status);

        // Delete table
        $this->actingAs($owner)->delete(route('manage.tables.destroy', $table))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('tables', ['id' => $table->id]);
    }

    public function test_admin_can_update_settings_operating_hours_and_gallery(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();

        // Invalid crowd threshold and non-HTTPS map URL rejected
        $this->actingAs($admin)->put(route('manage.settings.update'), [
            'shop_name' => 'Cafien',
            'shop_timezone' => 'Asia/Jakarta',
            'shop_map_embed_url' => 'http://insecure.example/map',
            'crowd_quiet_max' => 60,
            'crowd_normal_max' => 50,
            'reservation_pending_timeout_minutes' => 30,
            'reservation_default_duration_minutes' => 90,
        ])->assertSessionHasErrors(['shop_map_embed_url', 'crowd_normal_max']);

        // Valid settings update
        $this->actingAs($admin)->put(route('manage.settings.update'), [
            'shop_name' => 'Cafien',
            'shop_tagline' => 'A better coffee experience starts here.',
            'shop_address' => 'Jl. Specialty Coffee No. 1',
            'shop_timezone' => 'Asia/Jakarta',
            'crowd_quiet_max' => 30,
            'crowd_normal_max' => 70,
            'reservation_pending_timeout_minutes' => 25,
            'reservation_default_duration_minutes' => 90,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Jl. Specialty Coffee No. 1', Setting::getValue('shop_address'));

        // Operating hours validation (close <= open rejected)
        $badHours = collect(range(1, 7))->map(fn ($day) => [
            'day_of_week' => $day,
            'is_closed' => false,
            'open_time' => '22:00',
            'close_time' => '08:00',
        ])->all();

        $this->actingAs($admin)->put(route('manage.operating-hours.update'), [
            'hours' => $badHours,
        ])->assertSessionHasErrors('hours.0.close_time');

        // Valid operating hours
        $goodHours = collect(range(1, 7))->map(fn ($day) => [
            'day_of_week' => $day,
            'is_closed' => $day === 7,
            'open_time' => '08:00',
            'close_time' => '21:00',
        ])->all();

        $this->actingAs($admin)->put(route('manage.operating-hours.update'), [
            'hours' => $goodHours,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('operating_hours', [
            'day_of_week' => 7,
            'is_closed' => true,
        ]);

        // Gallery upload & deletion using real PNG bytes
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $photo = UploadedFile::fake()->createWithContent('bar.png', $pngBytes);
        $this->actingAs($admin)->post(route('manage.galleries.store'), [
            'title' => 'Espresso Bar',
            'caption' => 'Morning sunlight',
            'image' => $photo,
            'is_active' => true,
            'sort_order' => 1,
        ])->assertSessionHasNoErrors();

        $gallery = Gallery::query()->where('title', 'Espresso Bar')->firstOrFail();
        Storage::disk('public')->assertExists($gallery->image_path);

        $stored = $gallery->image_path;
        $this->actingAs($admin)->delete(route('manage.galleries.destroy', $gallery))
            ->assertSessionHas('status');

        Storage::disk('public')->assertMissing($stored);
    }
}
