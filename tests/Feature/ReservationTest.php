<?php

namespace Tests\Feature;

use App\Models\CafeTable;
use App\Models\OperatingHour;
use App\Models\Reservation;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\OperatingHourSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    private string $tomorrow;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([SettingSeeder::class, OperatingHourSeeder::class]);
        $this->tomorrow = Carbon::now('Asia/Jakarta')->addDay()->toDateString();
    }

    public function test_guest_can_view_reservation_page_but_must_login_to_book(): void
    {
        $table = CafeTable::factory()->create(['capacity' => 4, 'operational_status' => CafeTable::STATUS_ACTIVE]);

        $this->get(route('public.reservation.index'))->assertOk();

        $this->post(route('reservation.store'), [
            'reservation_date' => $this->tomorrow,
            'start_time' => '10:00',
            'duration_minutes' => 90,
            'guest_count' => 2,
            'table_ids' => [$table->id],
        ])->assertRedirect(route('login'));
    }

    public function test_reservation_validates_operating_hours_and_closed_days(): void
    {
        $customer = User::factory()->customer()->create();
        $table = CafeTable::factory()->create(['capacity' => 4, 'operational_status' => CafeTable::STATUS_ACTIVE]);

        // Outside operating hours (default 07:00 - 22:00)
        $this->getJson(route('reservation.availability', [
            'reservation_date' => $this->tomorrow,
            'start_time' => '21:30',
            'duration_minutes' => 90,
            'guest_count' => 2,
        ]))->assertOk()->assertJson(['valid' => false]);

        $this->actingAs($customer)->post(route('reservation.store'), [
            'reservation_date' => $this->tomorrow,
            'start_time' => '06:00',
            'duration_minutes' => 60,
            'guest_count' => 2,
            'table_ids' => [$table->id],
        ])->assertSessionHasErrors('start_time');

        // Mark tomorrow's day of week as closed
        $tomorrowIso = Carbon::parse($this->tomorrow, 'Asia/Jakarta')->dayOfWeekIso;
        OperatingHour::query()->where('day_of_week', $tomorrowIso)->update(['is_closed' => true]);

        $this->getJson(route('reservation.availability', [
            'reservation_date' => $this->tomorrow,
            'start_time' => '10:00',
            'duration_minutes' => 90,
            'guest_count' => 2,
        ]))->assertOk()->assertJson(['valid' => false]);
    }

    public function test_customer_can_book_prevents_double_booking_and_enforces_capacity_and_active_status(): void
    {
        $customerA = User::factory()->customer()->create();
        $customerB = User::factory()->customer()->create();

        $t1 = CafeTable::factory()->create(['table_number' => 'T-01', 'capacity' => 2, 'operational_status' => CafeTable::STATUS_ACTIVE]);
        $t2 = CafeTable::factory()->create(['table_number' => 'T-02', 'capacity' => 2, 'operational_status' => CafeTable::STATUS_ACTIVE]);
        $maint = CafeTable::factory()->create(['table_number' => 'T-03', 'capacity' => 4, 'operational_status' => CafeTable::STATUS_MAINTENANCE]);

        // Maintenance table must NOT appear in availability and cannot be booked
        $avail = $this->getJson(route('reservation.availability', [
            'reservation_date' => $this->tomorrow,
            'start_time' => '10:00',
            'duration_minutes' => 90,
            'guest_count' => 2,
        ]))->assertOk()->assertJson(['valid' => true]);

        $returnedIds = collect($avail->json('tables'))->pluck('id')->all();
        $this->assertNotContains($maint->id, $returnedIds);

        $this->actingAs($customerA)->post(route('reservation.store'), [
            'reservation_date' => $this->tomorrow,
            'start_time' => '10:00',
            'duration_minutes' => 90,
            'guest_count' => 2,
            'table_ids' => [$maint->id],
        ])->assertSessionHasErrors('table_ids');

        // Reject insufficient capacity (4 guests on a 2-seat table)
        $this->actingAs($customerA)->post(route('reservation.store'), [
            'reservation_date' => $this->tomorrow,
            'start_time' => '10:00',
            'duration_minutes' => 90,
            'guest_count' => 4,
            'table_ids' => [$t1->id],
        ])->assertSessionHasErrors('table_ids');

        // Multi-table booking succeeds (2 + 2 = 4 seats)
        $this->actingAs($customerA)->post(route('reservation.store'), [
            'reservation_date' => $this->tomorrow,
            'start_time' => '10:00',
            'duration_minutes' => 90,
            'guest_count' => 4,
            'table_ids' => [$t1->id, $t2->id],
            'notes' => 'Near window please',
        ])->assertRedirect(route('customer.dashboard'))->assertSessionHas('status');

        $reservation = Reservation::query()->firstOrFail();
        $this->assertSame(Reservation::STATUS_PENDING, $reservation->status);
        $this->assertNotNull($reservation->expires_at);
        $this->assertCount(2, $reservation->tables);

        // Overlapping double booking on T-01 (10:30 - 12:00 overlaps 10:00 - 11:30) MUST fail
        $this->actingAs($customerB)->post(route('reservation.store'), [
            'reservation_date' => $this->tomorrow,
            'start_time' => '10:30',
            'duration_minutes' => 90,
            'guest_count' => 2,
            'table_ids' => [$t1->id],
        ])->assertSessionHasErrors('table_ids');

        // Adjacent non-overlapping slot (11:30 - 13:00) MUST succeed
        $this->actingAs($customerB)->post(route('reservation.store'), [
            'reservation_date' => $this->tomorrow,
            'start_time' => '11:30',
            'duration_minutes' => 90,
            'guest_count' => 2,
            'table_ids' => [$t1->id],
        ])->assertRedirect(route('customer.dashboard'))->assertSessionHasNoErrors();
    }

    public function test_expired_pending_reservation_releases_table_automatically(): void
    {
        $customerA = User::factory()->customer()->create();
        $customerB = User::factory()->customer()->create();
        $table = CafeTable::factory()->create(['capacity' => 4, 'operational_status' => CafeTable::STATUS_ACTIVE]);

        $expired = Reservation::query()->create([
            'user_id' => $customerA->id,
            'reservation_code' => 'CFN-EXPIRED-0001',
            'reservation_date' => $this->tomorrow,
            'start_time' => '14:00:00',
            'end_time' => '15:30:00',
            'guest_count' => 2,
            'status' => Reservation::STATUS_PENDING,
            'expires_at' => now()->subMinutes(5),
        ]);
        $expired->tables()->attach($table->id);

        // Customer B can now book the same slot because expired pending hold is auto-cancelled
        $this->actingAs($customerB)->post(route('reservation.store'), [
            'reservation_date' => $this->tomorrow,
            'start_time' => '14:00',
            'duration_minutes' => 90,
            'guest_count' => 2,
            'table_ids' => [$table->id],
        ])->assertRedirect(route('customer.dashboard'))->assertSessionHasNoErrors();

        $this->assertSame(Reservation::STATUS_CANCELLED, $expired->fresh()->status);
    }

    public function test_customer_can_only_cancel_own_reservation_and_staff_admin_can_manage(): void
    {
        $customerA = User::factory()->customer()->create();
        $customerB = User::factory()->customer()->create();
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();
        $table = CafeTable::factory()->create(['capacity' => 4, 'operational_status' => CafeTable::STATUS_ACTIVE]);

        $res = Reservation::query()->create([
            'user_id' => $customerA->id,
            'reservation_code' => 'CFN-TEST-1001',
            'reservation_date' => $this->tomorrow,
            'start_time' => '13:00:00',
            'end_time' => '14:30:00',
            'guest_count' => 2,
            'status' => Reservation::STATUS_PENDING,
            'expires_at' => now()->addMinutes(30),
        ]);
        $res->tables()->attach($table->id);

        // Customer B cannot cancel Customer A's reservation
        $this->actingAs($customerB)
            ->patch(route('reservations.cancel', $res))
            ->assertForbidden();

        // Customer cannot access internal reservation management
        $this->actingAs($customerA)->get(route('manage.reservations.index'))->assertForbidden();

        // Staff can view and confirm reservation
        $this->actingAs($staff)->get(route('manage.reservations.index'))->assertOk();
        $this->actingAs($staff)->patch(route('manage.reservations.status', $res), [
            'status' => Reservation::STATUS_CONFIRMED,
        ])->assertSessionHasNoErrors();

        $res->refresh();
        $this->assertSame(Reservation::STATUS_CONFIRMED, $res->status);
        $this->assertNull($res->expires_at);

        // Customer A can cancel their own confirmed reservation
        $this->actingAs($customerA)
            ->patch(route('reservations.cancel', $res))
            ->assertSessionHas('status');

        $this->assertSame(Reservation::STATUS_CANCELLED, $res->fresh()->status);

        // Admin can access management console and mark completed on another booking
        $res2 = Reservation::query()->create([
            'user_id' => $customerB->id,
            'reservation_code' => 'CFN-TEST-1002',
            'reservation_date' => $this->tomorrow,
            'start_time' => '16:00:00',
            'end_time' => '17:30:00',
            'guest_count' => 2,
            'status' => Reservation::STATUS_CONFIRMED,
        ]);
        $res2->tables()->attach($table->id);

        $this->actingAs($admin)->patch(route('manage.reservations.status', $res2), [
            'status' => Reservation::STATUS_COMPLETED,
        ])->assertSessionHasNoErrors();

        $this->assertSame(Reservation::STATUS_COMPLETED, $res2->fresh()->status);
    }
}
