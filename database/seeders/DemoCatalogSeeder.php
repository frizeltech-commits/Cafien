<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Gallery;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DemoCatalogSeeder extends Seeder
{
    /**
     * Seed development-only sample menu categories, products, and gallery item.
     * Skipped automatically in production environments.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DemoCatalogSeeder skipped in production environment.');

            return;
        }

        $categories = [
            [
                'slug' => 'espresso-bar',
                'name' => 'Espresso Bar',
                'description' => 'Signature espresso-based drinks pulled from our house seasonal blend.',
                'sort_order' => 1,
            ],
            [
                'slug' => 'manual-brew',
                'name' => 'Manual Brew',
                'description' => 'Hand-poured single-origin coffees highlighting clean terroir notes.',
                'sort_order' => 2,
            ],
            [
                'slug' => 'non-coffee-tea',
                'name' => 'Non-Coffee & Tea',
                'description' => 'Ceremonial matcha, spiced chocolate, and botanical infusions.',
                'sort_order' => 3,
            ],
            [
                'slug' => 'artisan-pastries',
                'name' => 'Artisan Pastries',
                'description' => 'Small-batch bakes paired daily with our espresso and filter menu.',
                'sort_order' => 4,
            ],
        ];

        $categoryMap = [];
        foreach ($categories as $cat) {
            $model = Category::query()->firstOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'description' => $cat['description'],
                    'is_active' => true,
                    'sort_order' => $cat['sort_order'],
                ]
            );
            $categoryMap[$cat['slug']] = $model->id;
        }

        $products = [
            [
                'category' => 'espresso-bar',
                'slug' => 'cafien-signature-latte',
                'name' => 'Cafien Signature Latte',
                'description' => 'Velvety micro-foamed milk poured over a double ristretto with subtle brown sugar caramel notes.',
                'price' => 38000,
                'availability_status' => Product::STATUS_AVAILABLE,
                'is_featured' => true,
            ],
            [
                'category' => 'espresso-bar',
                'slug' => 'flat-white',
                'name' => 'Flat White',
                'description' => 'Balanced double shot espresso topped with silky textured milk in a 6 oz ceramic cup.',
                'price' => 35000,
                'availability_status' => Product::STATUS_AVAILABLE,
                'is_featured' => true,
            ],
            [
                'category' => 'espresso-bar',
                'slug' => 'iced-americano',
                'name' => 'Iced Long Black',
                'description' => 'Crisp, clean double espresso over chilled filtered water and clear ice.',
                'price' => 32000,
                'availability_status' => Product::STATUS_AVAILABLE,
                'is_featured' => false,
            ],
            [
                'category' => 'manual-brew',
                'slug' => 'v60-gayo-natural',
                'name' => 'V60 Aceh Gayo Natural',
                'description' => 'Hand-poured filter coffee with bright berry aromatics, cacao nib sweetness, and a clean finish.',
                'price' => 42000,
                'availability_status' => Product::STATUS_AVAILABLE,
                'is_featured' => true,
            ],
            [
                'category' => 'manual-brew',
                'slug' => 'kalita-flores-bajawa',
                'name' => 'Kalita Wave Flores Bajawa',
                'description' => 'Medium-light roast featuring roasted hazelnut, dark caramel, and gentle citrus acidity.',
                'price' => 40000,
                'availability_status' => Product::STATUS_SOLD_OUT,
                'is_featured' => false,
            ],
            [
                'category' => 'non-coffee-tea',
                'slug' => 'uji-matcha-latte',
                'name' => 'Uji Matcha Latte',
                'description' => 'Stone-milled Japanese Uji ceremonial matcha whisked to order with creamy milk.',
                'price' => 42000,
                'availability_status' => Product::STATUS_AVAILABLE,
                'is_featured' => true,
            ],
            [
                'category' => 'artisan-pastries',
                'slug' => 'butter-croissant',
                'name' => 'French Butter Croissant',
                'description' => 'Flaky, golden laminated pastry baked fresh each morning using cultured butter.',
                'price' => 30000,
                'availability_status' => Product::STATUS_AVAILABLE,
                'is_featured' => true,
            ],
            [
                'category' => 'artisan-pastries',
                'slug' => 'espresso-canele',
                'name' => 'Espresso Cannelé',
                'description' => 'Caramelized crisp crust with a tender vanilla-espresso custard center.',
                'price' => 28000,
                'availability_status' => Product::STATUS_AVAILABLE,
                'is_featured' => true,
            ],
        ];

        foreach ($products as $item) {
            $defaultImagePath = $this->resolveMenuImagePath($item['slug']);

            $product = Product::query()->firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'category_id' => $categoryMap[$item['category']],
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'price' => $item['price'],
                    'image_path' => $defaultImagePath,
                    'availability_status' => $item['availability_status'],
                    'is_featured' => $item['is_featured'],
                ]
            );

            if (! $product->image_path && $defaultImagePath !== null) {
                $product->update(['image_path' => $defaultImagePath]);
            }
        }

        Gallery::query()->firstOrCreate(
            ['title' => 'Main Espresso Bar & Sunlit Seating'],
            [
                'caption' => 'Warm walnut counters, soft morning light, and calm specialty coffee seating at Cafien.',
                'image_path' => '/images/cafien-interior.jpg',
                'is_active' => true,
                'sort_order' => 1,
            ]
        );
    }

    /**
     * Resolve a tracked static menu photograph under `public/images/menu/{slug}.{ext}` if present.
     */
    private function resolveMenuImagePath(string $slug): ?string
    {
        foreach (['jpg', 'jpeg', 'webp', 'png'] as $ext) {
            $relative = "images/menu/{$slug}.{$ext}";
            if (is_file(public_path($relative))) {
                return '/'.$relative;
            }
        }

        return null;
    }
}
