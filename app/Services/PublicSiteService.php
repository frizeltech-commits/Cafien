<?php

namespace App\Services;

use App\Models\Gallery;
use App\Models\OperatingHour;
use App\Models\Product;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class PublicSiteService
{
    /**
     * @return array<string, string|null>
     */
    public function settings(): array
    {
        return Setting::publicMap();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function operatingHours(): array
    {
        if (! Schema::hasTable('operating_hours')) {
            return [];
        }

        $timezone = $this->settings()['shop_timezone'] ?? 'Asia/Jakarta';
        $todayIso = Carbon::now($timezone)->dayOfWeekIso;

        return OperatingHour::query()
            ->ordered()
            ->get()
            ->map(fn (OperatingHour $hour) => [
                'id' => $hour->id,
                'day_of_week' => $hour->day_of_week,
                'day_name' => $hour->day_name,
                'open_time' => $hour->open_time ? substr($hour->open_time, 0, 5) : null,
                'close_time' => $hour->close_time ? substr($hour->close_time, 0, 5) : null,
                'is_closed' => $hour->is_closed,
                'formatted' => $hour->formattedRange(),
                'is_today' => $hour->day_of_week === $todayIso,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function featuredProducts(int $limit = 6): array
    {
        if (! Schema::hasTable('products')) {
            return [];
        }

        return Product::query()
            ->with('category:id,name,slug')
            ->publiclyVisible()
            ->featured()
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(fn (Product $product) => $this->formatProduct($product))
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function galleries(int $limit = 6): array
    {
        if (! Schema::hasTable('galleries')) {
            return [];
        }

        return Gallery::query()
            ->active()
            ->ordered()
            ->limit($limit)
            ->get()
            ->map(fn (Gallery $gallery) => [
                'id' => $gallery->id,
                'title' => $gallery->title,
                'caption' => $gallery->caption,
                'image_url' => $gallery->image_url,
            ])
            ->all();
    }

    /**
     * Honest occupancy summary placeholder until Phase 7 AI monitoring connects real data.
     *
     * @return array<string, mixed>
     */
    public function occupancySummary(): array
    {
        return [
            'status' => 'offline',
            'label' => 'Monitoring belum aktif',
            'total_active_tables' => null,
            'available_tables' => null,
            'occupied_tables' => null,
            'occupancy_percentage' => null,
            'crowd_level' => null,
            'last_updated_at' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function formatProduct(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'description' => $product->description,
            'price' => (float) $product->price,
            'image_url' => $product->image_url,
            'availability_status' => $product->availability_status,
            'is_featured' => $product->is_featured,
            'category' => $product->category ? [
                'id' => $product->category->id,
                'name' => $product->category->name,
                'slug' => $product->category->slug,
            ] : null,
        ];
    }
}
