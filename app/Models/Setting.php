<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class Setting extends Model
{
    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'key',
        'value',
        'group',
        'type',
    ];

    /**
     * Keys safe to expose to the public storefront and guest pages.
     *
     * @var array<int, string>
     */
    public const PUBLIC_KEYS = [
        'shop_name',
        'shop_tagline',
        'shop_description',
        'shop_story',
        'shop_address',
        'shop_phone',
        'shop_email',
        'shop_instagram',
        'shop_map_embed_url',
        'shop_timezone',
        'shop_logo_path',
        'public_live_video_enabled',
    ];

    /**
     * @return array<string, string|null>
     */
    public static function defaults(): array
    {
        return [
            'shop_name' => 'Cafien',
            'shop_tagline' => 'A better coffee experience starts here.',
            'shop_description' => 'Thoughtfully roasted single-origin beans, calm spaces to gather, and seamless hospitality crafted for our single-location coffee house.',
            'shop_story' => 'Cafien is a single-location specialty coffee house dedicated to small-batch roasting, mindful brewing, and a calm, welcoming atmosphere for work and conversation.',
            'shop_address' => null,
            'shop_phone' => null,
            'shop_email' => null,
            'shop_instagram' => null,
            'shop_map_embed_url' => null,
            'shop_timezone' => 'Asia/Jakarta',
            'shop_logo_path' => null,
            'public_live_video_enabled' => '1',
            'crowd_quiet_max' => '30',
            'crowd_normal_max' => '70',
            'reservation_pending_timeout_minutes' => '30',
            'reservation_default_duration_minutes' => '90',
        ];
    }

    /**
     * Retrieve safe public settings merged with neutral defaults.
     *
     * @return array<string, string|null>
     */
    public static function publicMap(): array
    {
        $defaults = array_intersect_key(self::defaults(), array_flip(self::PUBLIC_KEYS));

        if (! Schema::hasTable('settings')) {
            return $defaults;
        }

        $stored = static::query()
            ->whereIn('key', self::PUBLIC_KEYS)
            ->pluck('value', 'key')
            ->all();

        $merged = array_merge($defaults, $stored);

        // Only allow verified https map embed URLs.
        if (! empty($merged['shop_map_embed_url']) && ! str_starts_with((string) $merged['shop_map_embed_url'], 'https://')) {
            $merged['shop_map_embed_url'] = null;
        }

        $logoPath = $merged['shop_logo_path'] ?? null;
        $merged['shop_logo_url'] = $logoPath
            ? (str_starts_with($logoPath, '/') ? $logoPath : Storage::disk('public')->url($logoPath))
            : null;
        unset($merged['shop_logo_path']);

        return $merged;
    }

    public static function getValue(string $key, ?string $default = null): ?string
    {
        if (! Schema::hasTable('settings')) {
            return $default ?? (self::defaults()[$key] ?? null);
        }

        $record = static::query()->where('key', $key)->first();

        if (! $record) {
            return $default ?? (self::defaults()[$key] ?? null);
        }

        return $record->value;
    }
}
