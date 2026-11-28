<?php

namespace Tests\Feature;

use App\Models\CafeTable;
use App\Models\Camera;
use App\Models\OccupancyCurrent;
use App\Models\OccupancyLog;
use App\Models\OccupancySnapshot;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\TableRegion;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OccupancyIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const TEST_TOKEN = 'cafien-internal-test-token-999';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([SettingSeeder::class]);
        config(['services.ai.token' => self::TEST_TOKEN]);
        config(['services.ai.stale_seconds' => 45]);
        config(['services.ai.snapshot_interval_seconds' => 300]);
    }

    private function samplePolygon(): array
    {
        return [
            ['x' => 0.1, 'y' => 0.1],
            ['x' => 0.4, 'y' => 0.1],
            ['x' => 0.4, 'y' => 0.4],
            ['x' => 0.1, 'y' => 0.4],
        ];
    }

    public function test_internal_ai_api_enforces_token_authentication_and_fail_closed_behavior(): void
    {
        // Missing token -> 401
        $this->getJson(route('api.internal.camera-config'))->assertUnauthorized();

        // Wrong token -> 401
        $this->withToken('wrong-secret')
            ->getJson(route('api.internal.camera-config'))
            ->assertUnauthorized();

        // Unconfigured server token -> 503 fail closed
        config(['services.ai.token' => '']);
        $this->withToken(self::TEST_TOKEN)
            ->getJson(route('api.internal.camera-config'))
            ->assertStatus(503);
    }

    public function test_internal_api_syncs_config_ingests_occupancy_prevents_out_of_order_and_updates_public_page(): void
    {
        $camera = Camera::factory()->create([
            'name' => 'Hall Cam 1',
            'source_path' => '/private/secret/cafien_cam1.mp4',
            'is_active' => true,
        ]);

        $t1 = CafeTable::factory()->create(['table_number' => 'T-01', 'operational_status' => CafeTable::STATUS_ACTIVE]);
        $t2 = CafeTable::factory()->create(['table_number' => 'T-02', 'operational_status' => CafeTable::STATUS_ACTIVE]);
        $unmapped = CafeTable::factory()->create(['table_number' => 'T-03', 'operational_status' => CafeTable::STATUS_ACTIVE]);

        TableRegion::query()->create([
            'camera_id' => $camera->id,
            'table_id' => $t1->id,
            'polygon_points' => $this->samplePolygon(),
            'is_active' => true,
        ]);
        TableRegion::query()->create([
            'camera_id' => $camera->id,
            'table_id' => $t2->id,
            'polygon_points' => $this->samplePolygon(),
            'is_active' => true,
        ]);

        // Fetch camera config with valid Bearer token
        $this->withToken(self::TEST_TOKEN)
            ->getJson(route('api.internal.camera-config', ['camera_id' => $camera->id]))
            ->assertOk()
            ->assertJsonPath('camera_id', $camera->id)
            ->assertJsonCount(2, 'regions');

        // Reject table without active ROI on camera
        $this->withToken(self::TEST_TOKEN)
            ->postJson(route('api.internal.occupancy'), [
                'camera_id' => $camera->id,
                'source_timestamp' => now()->toIso8601String(),
                'tables' => [
                    ['table_id' => $unmapped->id, 'status' => 'occupied', 'confidence' => 0.9],
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tables.0.table_id');

        // Valid batch ingestion at T = now
        $newerTs = now();
        $this->withToken(self::TEST_TOKEN)
            ->postJson(route('api.internal.occupancy'), [
                'camera_id' => $camera->id,
                'source_timestamp' => $newerTs->toIso8601String(),
                'tables' => [
                    ['table_id' => $t1->id, 'status' => 'occupied', 'confidence' => 0.94],
                    ['table_id' => $t2->id, 'status' => 'available', 'confidence' => 0.99],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('result.updated', 2)
            ->assertJsonPath('result.logged_changes', 2)
            ->assertJsonPath('result.ignored_out_of_order', 0)
            ->assertJsonPath('result.snapshot_recorded', true);

        $this->assertSame(2, OccupancyLog::query()->count());
        $this->assertSame(1, OccupancySnapshot::query()->count());

        // Duplicate same-status batch at newer timestamp does NOT spam occupancy_logs
        $this->withToken(self::TEST_TOKEN)
            ->postJson(route('api.internal.occupancy'), [
                'camera_id' => $camera->id,
                'source_timestamp' => $newerTs->copy()->addSeconds(5)->toIso8601String(),
                'tables' => [
                    ['table_id' => $t1->id, 'status' => 'occupied', 'confidence' => 0.95],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('result.updated', 1)
            ->assertJsonPath('result.logged_changes', 0);

        $this->assertSame(2, OccupancyLog::query()->count());

        // Out-of-order older timestamp must NOT overwrite newer occupied status
        $this->withToken(self::TEST_TOKEN)
            ->postJson(route('api.internal.occupancy'), [
                'camera_id' => $camera->id,
                'source_timestamp' => $newerTs->copy()->subSeconds(30)->toIso8601String(),
                'tables' => [
                    ['table_id' => $t1->id, 'status' => 'available', 'confidence' => 0.80],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('result.updated', 0)
            ->assertJsonPath('result.ignored_out_of_order', 1);

        $this->assertSame(
            OccupancyCurrent::STATUS_OCCUPIED,
            OccupancyCurrent::query()->where('table_id', $t1->id)->firstOrFail()->status
        );

        // Public /occupancy page shows live metrics (1 occupied / 3 active = 33.3% -> Normal)
        // and NEVER leaks private camera source_path
        $publicJson = $this->getJson(route('public.occupancy.data'))
            ->assertOk()
            ->assertJsonPath('summary.status', 'live')
            ->assertJsonPath('summary.total_active_tables', 3)
            ->assertJsonPath('summary.occupied_tables', 1)
            ->assertJsonPath('summary.available_tables', 1)
            ->assertJsonPath('summary.crowd_level', 'Normal');

        $this->assertStringNotContainsString('/private/secret/cafien_cam1.mp4', $publicJson->getContent());

        $this->get(route('public.occupancy.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Occupancy')
                ->where('initialOccupancy.summary.status', 'live')
            );
    }

    public function test_stale_and_offline_camera_never_displays_old_occupancy_as_live_and_reservations_stay_separate(): void
    {
        $camera = Camera::factory()->create(['is_active' => true]);
        $t1 = CafeTable::factory()->create(['table_number' => 'T-01', 'operational_status' => CafeTable::STATUS_ACTIVE]);
        $customer = User::factory()->customer()->create();

        TableRegion::query()->create([
            'camera_id' => $camera->id,
            'table_id' => $t1->id,
            'polygon_points' => $this->samplePolygon(),
            'is_active' => true,
        ]);

        // Confirmed reservation covering current time must NOT flip AI occupancy to occupied
        $nowJakarta = Carbon::now('Asia/Jakarta');
        $res = Reservation::query()->create([
            'user_id' => $customer->id,
            'reservation_code' => 'CFN-SEP-0001',
            'reservation_date' => $nowJakarta->toDateString(),
            'start_time' => $nowJakarta->copy()->subMinutes(15)->format('H:i:s'),
            'end_time' => $nowJakarta->copy()->addMinutes(45)->format('H:i:s'),
            'guest_count' => 2,
            'status' => Reservation::STATUS_CONFIRMED,
        ]);
        $res->tables()->attach($t1->id);

        $this->withToken(self::TEST_TOKEN)
            ->postJson(route('api.internal.occupancy'), [
                'camera_id' => $camera->id,
                'source_timestamp' => now()->toIso8601String(),
                'tables' => [
                    ['table_id' => $t1->id, 'status' => 'available', 'confidence' => 0.99],
                ],
            ])
            ->assertOk();

        // AI occupancy remains available while reservation flag is tracked separately
        $this->getJson(route('public.occupancy.data'))
            ->assertOk()
            ->assertJsonPath('summary.status', 'live')
            ->assertJsonPath('tables.0.occupancy_status', 'available')
            ->assertJsonPath('tables.0.has_active_reservation', true);

        // Simulate stale heartbeat (older than 45s)
        $camera->update(['last_processed_at' => now()->subSeconds(120)]);

        $this->getJson(route('public.occupancy.data'))
            ->assertOk()
            ->assertJsonPath('summary.status', 'stale')
            ->assertJsonPath('summary.occupied_tables', null)
            ->assertJsonPath('tables.0.occupancy_status', 'unknown');

        // Camera reports offline -> marks monitored table unknown
        $this->withToken(self::TEST_TOKEN)
            ->postJson(route('api.internal.camera-status'), [
                'camera_id' => $camera->id,
                'status' => Camera::STATUS_OFFLINE,
            ])
            ->assertOk()
            ->assertJsonPath('status', Camera::STATUS_OFFLINE);

        $this->getJson(route('public.occupancy.data'))
            ->assertOk()
            ->assertJsonPath('summary.status', 'offline')
            ->assertJsonPath('tables.0.occupancy_status', 'unknown');
    }

    public function test_monitoring_console_authorization_for_internal_roles_only(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $customer = User::factory()->customer()->create();

        $this->get(route('manage.monitoring.index'))->assertRedirect(route('login'));
        $this->actingAs($customer)->get(route('manage.monitoring.index'))->assertForbidden();
        $this->actingAs($customer)->getJson(route('manage.monitoring.data'))->assertForbidden();

        foreach ([$owner, $admin, $staff] as $internalUser) {
            $this->actingAs($internalUser)
                ->get(route('manage.monitoring.index'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Manage/Monitoring/Index')
                    ->where('canConfigureCameras', $internalUser->hasRole(['owner', 'admin']))
                );

            $this->actingAs($internalUser)
                ->getJson(route('manage.monitoring.data'))
                ->assertOk();
        }
    }

    public function test_public_live_video_frame_upload_freshness_gating_and_admin_toggle(): void
    {
        Storage::fake('local');

        $camera = Camera::factory()->create(['is_active' => true]);

        // Unauthenticated upload rejected
        $this->postJson(route('api.internal.live-frame'), [
            'camera_id' => $camera->id,
        ])->assertUnauthorized();

        // Real minimal valid JPEG bytes
        $img = imagecreatetruecolor(16, 16);
        ob_start();
        imagejpeg($img, null, 80);
        $jpegBytes = (string) ob_get_clean();
        imagedestroy($img);

        $frameFile = UploadedFile::fake()->createWithContent('live.jpg', $jpegBytes);

        // Authorized worker uploads anonymized frame -> public endpoint serves 200 JPEG with no-store
        $this->withToken(self::TEST_TOKEN)
            ->post(route('api.internal.live-frame'), [
                'camera_id' => $camera->id,
                'frame' => $frameFile,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->getJson(route('public.occupancy.data'))
            ->assertOk()
            ->assertJsonPath('live_video.enabled', true)
            ->assertJsonPath('live_video.available', true)
            ->assertJsonPath('live_video.privacy_blur', true);

        $frameResponse = $this->get(route('public.occupancy.live-frame'));
        $frameResponse->assertOk();
        $this->assertStringContainsString('no-store', (string) $frameResponse->headers->get('Cache-Control'));
        $etag = (string) $frameResponse->headers->get('ETag');
        $this->assertNotEmpty($etag);

        // Conditional GET with matching ETag returns 304 Not Modified (0-byte image transfer)
        $notModified = $this->withHeaders(['If-None-Match' => $etag])
            ->get(route('public.occupancy.live-frame'));
        $notModified->assertStatus(304);
        $this->assertSame('', $notModified->getContent());

        // Admin disables public live video -> returns 404 even while camera is online
        Setting::query()->updateOrCreate(
            ['key' => 'public_live_video_enabled'],
            ['value' => '0', 'group' => 'occupancy', 'type' => 'boolean']
        );
        $this->get(route('public.occupancy.live-frame'))->assertNotFound();

        // Re-enable, then mark camera stale -> must return 404 (never show stale frame as live)
        Setting::query()->where('key', 'public_live_video_enabled')->update(['value' => '1']);
        $camera->update(['last_processed_at' => now()->subSeconds(120)]);
        $this->get(route('public.occupancy.live-frame'))->assertNotFound();
    }
}
