<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\OccupancySnapshot;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\User;
use App\Support\UserRole;
use Carbon\Carbon;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReportsAndGovernanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([SettingSeeder::class]);
    }

    public function test_reports_aggregate_actual_occupancy_reservations_and_scope_audit_logs_by_role(): void
    {
        $owner = User::factory()->owner()->create();
        $staff = User::factory()->staff()->create();
        $customer = User::factory()->customer()->create();

        $today = Carbon::now('Asia/Jakarta')->toDateString();

        // Create 4 reservations: 1 completed, 1 confirmed, 1 cancelled, 1 no_show
        foreach ([
            ['code' => 'CFN-RPT-1', 'status' => Reservation::STATUS_COMPLETED],
            ['code' => 'CFN-RPT-2', 'status' => Reservation::STATUS_CONFIRMED],
            ['code' => 'CFN-RPT-3', 'status' => Reservation::STATUS_CANCELLED],
            ['code' => 'CFN-RPT-4', 'status' => Reservation::STATUS_NO_SHOW],
        ] as $row) {
            Reservation::query()->create([
                'user_id' => $customer->id,
                'reservation_code' => $row['code'],
                'reservation_date' => $today,
                'start_time' => '10:00:00',
                'end_time' => '11:30:00',
                'guest_count' => 2,
                'status' => $row['status'],
            ]);
        }

        // Only 2 occupancy snapshots -> must NOT fabricate busy hours (< 10 minimum)
        OccupancySnapshot::query()->create([
            'recorded_at' => now()->subMinutes(10),
            'total_active_tables' => 4,
            'occupied_tables' => 2,
            'available_tables' => 2,
            'unknown_tables' => 0,
            'occupancy_percentage' => 50.0,
            'crowd_level' => 'normal',
        ]);
        OccupancySnapshot::query()->create([
            'recorded_at' => now()->subMinutes(5),
            'total_active_tables' => 4,
            'occupied_tables' => 3,
            'available_tables' => 1,
            'unknown_tables' => 0,
            'occupancy_percentage' => 75.0,
            'crowd_level' => 'busy',
        ]);

        // Trigger a real audit log entry
        $this->actingAs($owner)->put(route('manage.settings.update'), [
            'shop_name' => 'Cafien',
            'shop_timezone' => 'Asia/Jakarta',
            'crowd_quiet_max' => 30,
            'crowd_normal_max' => 70,
            'reservation_pending_timeout_minutes' => 30,
            'reservation_default_duration_minutes' => 90,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $owner->id,
            'action' => 'settings.updated',
        ]);

        // Customer strictly forbidden
        $this->actingAs($customer)->get(route('manage.reports.index'))->assertForbidden();

        // Owner sees full reports + audit logs, with honest insufficient busy hours flag
        $this->actingAs($owner)
            ->get(route('manage.reports.index', ['from' => $today, 'to' => $today]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Manage/Reports/Index')
                ->where('occupancySummary.total_snapshots', 2)
                ->where('occupancySummary.has_enough_busy_hours_data', false)
                ->where('reservationStats.total', 4)
                ->where('reservationStats.cancellation_rate', 25)
                ->where('reservationStats.no_show_rate', 25)
                ->where('canViewAuditLogs', true)
                ->has('activityLogs', 1)
            );

        // Staff sees operational metrics but NOT audit logs
        $this->actingAs($staff)
            ->get(route('manage.reports.index', ['from' => $today, 'to' => $today]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canViewAuditLogs', false)
                ->has('activityLogs', 0)
            );
    }

    public function test_user_role_governance_enforces_owner_and_admin_boundaries(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $customer = User::factory()->customer()->create();

        // Staff & customer forbidden
        $this->actingAs($staff)->get(route('manage.users.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('manage.users.index'))->assertForbidden();

        // Admin cannot modify owner account or assign owner role
        $this->actingAs($admin)->patch(route('manage.users.role', $owner), [
            'role' => UserRole::STAFF,
        ])->assertForbidden();

        $this->actingAs($admin)->patch(route('manage.users.role', $customer), [
            'role' => UserRole::OWNER,
        ])->assertSessionHasErrors('role');

        // Admin can promote customer to staff and audit log is written
        $this->actingAs($admin)->patch(route('manage.users.role', $customer), [
            'role' => UserRole::STAFF,
        ])->assertSessionHas('status');

        $this->assertSame(UserRole::STAFF, $customer->fresh()->roleSlug());
        $this->assertSame(1, ActivityLog::query()->where('action', 'user.role_updated')->count());

        // Owner cannot demote self out of owner role
        $this->actingAs($owner)->patch(route('manage.users.role', $owner), [
            'role' => UserRole::ADMIN,
        ])->assertSessionHas('error');

        $this->assertSame(UserRole::OWNER, $owner->fresh()->roleSlug());

        // Owner can create a new admin account
        $this->actingAs($owner)->post(route('manage.users.store'), [
            'name' => 'New Operations Admin',
            'email' => 'ops.admin@cafien.test',
            'password' => 'StrongPass!2026',
            'role' => UserRole::ADMIN,
        ])->assertSessionHas('status');

        $created = User::query()->where('email', 'ops.admin@cafien.test')->firstOrFail();
        $this->assertSame(UserRole::ADMIN, $created->roleSlug());
    }

    public function test_logo_upload_and_removal_validate_files_and_publish_public_url(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();

        // Reject spoofed PHP file
        $this->actingAs($admin)->post(route('manage.settings.logo.upload'), [
            'logo' => UploadedFile::fake()->create('shell.php', 10, 'text/x-php'),
        ])->assertSessionHasErrors('logo');

        // Accept valid PNG bytes
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $logo = UploadedFile::fake()->createWithContent('cafien-logo.png', $pngBytes);

        $this->actingAs($admin)->post(route('manage.settings.logo.upload'), [
            'logo' => $logo,
        ])->assertSessionHas('status');

        $storedPath = Setting::getValue('shop_logo_path');
        $this->assertNotNull($storedPath);
        Storage::disk('public')->assertExists($storedPath);
        $this->assertNotNull(Setting::publicMap()['shop_logo_url']);

        // Remove logo cleanly
        $this->actingAs($admin)->delete(route('manage.settings.logo.destroy'))
            ->assertSessionHas('status');

        Storage::disk('public')->assertMissing($storedPath);
        $this->assertNull(Setting::publicMap()['shop_logo_url']);
    }
}
