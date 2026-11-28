<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Models\OperatingHour;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\OccupancyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function edit(): Response
    {
        $defaults = Setting::defaults();
        $stored = Setting::query()->pluck('value', 'key')->all();
        $settings = array_merge($defaults, $stored);
        $logoPath = $settings['shop_logo_path'] ?? null;
        $settings['shop_logo_url'] = $logoPath
            ? (str_starts_with((string) $logoPath, '/') ? $logoPath : Storage::disk('public')->url((string) $logoPath))
            : null;

        $operatingHours = OperatingHour::query()
            ->ordered()
            ->get()
            ->map(fn (OperatingHour $hour) => [
                'id' => $hour->id,
                'day_of_week' => $hour->day_of_week,
                'day_name' => $hour->day_name,
                'open_time' => $hour->open_time ? substr($hour->open_time, 0, 5) : '07:00',
                'close_time' => $hour->close_time ? substr($hour->close_time, 0, 5) : '22:00',
                'is_closed' => $hour->is_closed,
            ])
            ->all();

        $galleries = Gallery::query()
            ->ordered()
            ->get()
            ->map(fn (Gallery $gallery) => [
                'id' => $gallery->id,
                'title' => $gallery->title,
                'caption' => $gallery->caption,
                'image_url' => $gallery->image_url,
                'is_active' => $gallery->is_active,
                'sort_order' => $gallery->sort_order,
            ])
            ->all();

        return Inertia::render('Manage/Settings/Index', [
            'settings' => $settings,
            'operatingHours' => $operatingHours,
            'galleries' => $galleries,
            'timezones' => [
                'Asia/Jakarta',
                'Asia/Makassar',
                'Asia/Jayapura',
                'Asia/Singapore',
                'UTC',
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shop_name' => ['required', 'string', 'max:120'],
            'shop_tagline' => ['nullable', 'string', 'max:200'],
            'shop_description' => ['nullable', 'string', 'max:1000'],
            'shop_story' => ['nullable', 'string', 'max:3000'],
            'shop_address' => ['nullable', 'string', 'max:500'],
            'shop_phone' => ['nullable', 'string', 'max:50'],
            'shop_email' => ['nullable', 'email', 'max:150'],
            'shop_instagram' => ['nullable', 'string', 'max:100'],
            'shop_map_embed_url' => ['nullable', 'url', 'starts_with:https://', 'max:500'],
            'shop_timezone' => ['required', 'timezone'],
            'crowd_quiet_max' => ['required', 'integer', 'min:5', 'max:90'],
            'crowd_normal_max' => ['required', 'integer', 'gt:crowd_quiet_max', 'max:99'],
            'public_live_video_enabled' => ['nullable', 'boolean'],
            'reservation_pending_timeout_minutes' => ['required', 'integer', 'min:5', 'max:240'],
            'reservation_default_duration_minutes' => ['required', 'integer', 'min:30', 'max:480'],
        ]);

        $groups = [
            'shop_name' => 'general',
            'shop_tagline' => 'general',
            'shop_description' => 'general',
            'shop_story' => 'general',
            'shop_timezone' => 'general',
            'shop_address' => 'contact',
            'shop_phone' => 'contact',
            'shop_email' => 'contact',
            'shop_instagram' => 'contact',
            'shop_map_embed_url' => 'contact',
            'crowd_quiet_max' => 'occupancy',
            'crowd_normal_max' => 'occupancy',
            'public_live_video_enabled' => 'occupancy',
            'reservation_pending_timeout_minutes' => 'reservation',
            'reservation_default_duration_minutes' => 'reservation',
        ];

        foreach ($validated as $key => $value) {
            if ($key === 'public_live_video_enabled') {
                $normalized = ((bool) $value) ? '1' : '0';
            } else {
                $normalized = is_string($value) ? trim($value) : (string) $value;
            }
            Setting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value' => $normalized === '' ? null : $normalized,
                    'group' => $groups[$key] ?? 'general',
                ]
            );
        }

        app(OccupancyService::class)->flushPublicCaches();

        ActivityLogger::record(
            $request->user(),
            'settings.updated',
            'Updated coffee shop settings and operational policies.'
        );

        return back()->with('status', 'Coffee shop settings saved.');
    }

    public function uploadLogo(Request $request): RedirectResponse
    {
        $request->validate([
            'logo' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:2048',
            ],
        ]);

        $previousPath = Setting::getValue('shop_logo_path');
        if ($previousPath && str_starts_with($previousPath, 'brand/')) {
            Storage::disk('public')->delete($previousPath);
        }

        $storedPath = $request->file('logo')->store('brand', 'public');

        Setting::query()->updateOrCreate(
            ['key' => 'shop_logo_path'],
            ['value' => $storedPath, 'group' => 'general', 'type' => 'string']
        );

        ActivityLogger::record(
            $request->user(),
            'settings.logo_updated',
            'Uploaded a new Cafien brand logo.'
        );

        return back()->with('status', 'Brand logo updated.');
    }

    public function removeLogo(Request $request): RedirectResponse
    {
        $previousPath = Setting::getValue('shop_logo_path');
        if ($previousPath && str_starts_with($previousPath, 'brand/')) {
            Storage::disk('public')->delete($previousPath);
        }

        Setting::query()->updateOrCreate(
            ['key' => 'shop_logo_path'],
            ['value' => null, 'group' => 'general', 'type' => 'string']
        );

        ActivityLogger::record(
            $request->user(),
            'settings.logo_removed',
            'Removed custom brand logo and restored Cafien default mark.'
        );

        return back()->with('status', 'Brand logo removed.');
    }

    public function updateOperatingHours(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'hours' => ['required', 'array', 'size:7'],
            'hours.*.day_of_week' => ['required', 'integer', 'between:1,7'],
            'hours.*.is_closed' => ['required', 'boolean'],
            'hours.*.open_time' => ['nullable', 'date_format:H:i'],
            'hours.*.close_time' => ['nullable', 'date_format:H:i'],
        ]);

        foreach ($validated['hours'] as $index => $row) {
            if (! $row['is_closed']) {
                if (empty($row['open_time']) || empty($row['close_time'])) {
                    return back()->withErrors([
                        "hours.{$index}.open_time" => 'Open and close times are required when the shop is open.',
                    ]);
                }

                if ($row['close_time'] <= $row['open_time']) {
                    return back()->withErrors([
                        "hours.{$index}.close_time" => 'Closing time must be after opening time.',
                    ]);
                }
            }
        }

        $dayNames = [
            1 => 'Monday',
            2 => 'Tuesday',
            3 => 'Wednesday',
            4 => 'Thursday',
            5 => 'Friday',
            6 => 'Saturday',
            7 => 'Sunday',
        ];

        foreach ($validated['hours'] as $row) {
            $day = (int) $row['day_of_week'];
            OperatingHour::query()->updateOrCreate(
                ['day_of_week' => $day],
                [
                    'day_name' => $dayNames[$day],
                    'is_closed' => (bool) $row['is_closed'],
                    'open_time' => $row['is_closed'] ? null : $row['open_time'].':00',
                    'close_time' => $row['is_closed'] ? null : $row['close_time'].':00',
                ]
            );
        }

        ActivityLogger::record(
            $request->user(),
            'operating_hours.updated',
            'Updated weekly operating hours.'
        );

        return back()->with('status', 'Operating hours updated.');
    }
}
