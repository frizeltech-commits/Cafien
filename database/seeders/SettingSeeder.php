<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $entries = [
            ['key' => 'shop_name', 'value' => 'Cafien', 'group' => 'general', 'type' => 'string'],
            ['key' => 'shop_tagline', 'value' => 'A better coffee experience starts here.', 'group' => 'general', 'type' => 'string'],
            [
                'key' => 'shop_description',
                'value' => 'Thoughtfully roasted single-origin beans, calm spaces to gather, and seamless hospitality crafted for our single-location coffee house.',
                'group' => 'general',
                'type' => 'text',
            ],
            [
                'key' => 'shop_story',
                'value' => 'Cafien is a single-location specialty coffee house dedicated to small-batch roasting, mindful brewing, and a calm, welcoming space for work and unhurried conversation.',
                'group' => 'general',
                'type' => 'text',
            ],
            // Intentionally null until configured by Owner/Admin in Settings (never fabricate business contact info).
            ['key' => 'shop_address', 'value' => null, 'group' => 'contact', 'type' => 'text'],
            ['key' => 'shop_phone', 'value' => null, 'group' => 'contact', 'type' => 'string'],
            ['key' => 'shop_email', 'value' => null, 'group' => 'contact', 'type' => 'string'],
            ['key' => 'shop_instagram', 'value' => null, 'group' => 'contact', 'type' => 'string'],
            ['key' => 'shop_map_embed_url', 'value' => null, 'group' => 'contact', 'type' => 'url'],
            ['key' => 'shop_timezone', 'value' => 'Asia/Jakarta', 'group' => 'general', 'type' => 'string'],
            ['key' => 'public_live_video_enabled', 'value' => '1', 'group' => 'occupancy', 'type' => 'boolean'],
            ['key' => 'crowd_quiet_max', 'value' => '30', 'group' => 'occupancy', 'type' => 'integer'],
            ['key' => 'crowd_normal_max', 'value' => '70', 'group' => 'occupancy', 'type' => 'integer'],
            ['key' => 'reservation_pending_timeout_minutes', 'value' => '30', 'group' => 'reservation', 'type' => 'integer'],
            ['key' => 'reservation_default_duration_minutes', 'value' => '90', 'group' => 'reservation', 'type' => 'integer'],
        ];

        foreach ($entries as $entry) {
            Setting::query()->firstOrCreate(
                ['key' => $entry['key']],
                [
                    'value' => $entry['value'],
                    'group' => $entry['group'],
                    'type' => $entry['type'],
                ]
            );
        }
    }
}
