<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\UserRole;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoleAccessAndRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_all_dashboards(): void
    {
        foreach (['/dashboard', '/owner/dashboard', '/admin/dashboard', '/staff/dashboard', '/customer/dashboard'] as $uri) {
            $this->get($uri)->assertRedirect(route('login'));
        }
    }

    public function test_owner_redirects_to_owner_dashboard_and_is_isolated_to_owner_area(): void
    {
        $owner = User::factory()->owner()->create();

        $this->post('/login', [
            'email' => $owner->email,
            'password' => 'password',
        ])->assertRedirect(route('owner.dashboard'));

        $this->get(route('owner.dashboard'))->assertOk();
        $this->get(route('dashboard'))->assertRedirect(route('owner.dashboard'));
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('staff.dashboard'))->assertForbidden();
        $this->get(route('customer.dashboard'))->assertForbidden();
    }

    public function test_admin_redirects_to_admin_dashboard_and_is_isolated_to_admin_area(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
        $this->get(route('owner.dashboard'))->assertForbidden();
        $this->get(route('staff.dashboard'))->assertForbidden();
        $this->get(route('customer.dashboard'))->assertForbidden();
    }

    public function test_staff_redirects_to_staff_dashboard_and_cannot_open_owner_or_admin(): void
    {
        $staff = User::factory()->staff()->create();

        $this->post('/login', [
            'email' => $staff->email,
            'password' => 'password',
        ])->assertRedirect(route('staff.dashboard'));

        $this->get(route('staff.dashboard'))->assertOk();
        $this->get(route('dashboard'))->assertRedirect(route('staff.dashboard'));
        $this->get(route('owner.dashboard'))->assertForbidden();
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('customer.dashboard'))->assertForbidden();
    }

    public function test_customer_redirects_to_customer_dashboard_and_cannot_open_internal_dashboards(): void
    {
        $customer = User::factory()->customer()->create();

        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertRedirect(route('customer.dashboard'));

        $this->get(route('customer.dashboard'))->assertOk();
        $this->get(route('dashboard'))->assertRedirect(route('customer.dashboard'));
        $this->get(route('owner.dashboard'))->assertForbidden();
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('staff.dashboard'))->assertForbidden();
    }

    public function test_user_without_valid_role_falls_back_safely_and_cannot_access_internal_dashboards(): void
    {
        $user = User::factory()->create(['role_id' => null]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->get(route('owner.dashboard'))->assertForbidden();
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('staff.dashboard'))->assertForbidden();
        $this->get(route('customer.dashboard'))->assertForbidden();
    }

    public function test_login_prevents_open_redirect_and_cross_role_intended_urls(): void
    {
        $customer = User::factory()->customer()->create();

        // External open redirect attempt
        $this->withSession(['url.intended' => 'https://evil.example/steal'])
            ->post('/login', [
                'email' => $customer->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('customer.dashboard'));

        $this->post('/logout');

        // Cross-role intended URL attempt
        $this->withSession(['url.intended' => '/admin/dashboard'])
            ->post('/login', [
                'email' => $customer->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('customer.dashboard'));
    }

    public function test_login_honors_safe_same_role_intended_url(): void
    {
        $admin = User::factory()->admin()->create();

        $this->withSession(['url.intended' => '/profile'])
            ->post('/login', [
                'email' => $admin->email,
                'password' => 'password',
            ])
            ->assertRedirect('/profile');
    }

    public function test_login_rate_limits_repeated_failed_attempts_and_avoids_email_enumeration(): void
    {
        $existing = User::factory()->customer()->create(['email' => 'member@cafien.test']);

        $existingRes = $this->from('/login')->post('/login', [
            'email' => $existing->email,
            'password' => 'incorrect',
        ]);

        $unknownRes = $this->from('/login')->post('/login', [
            'email' => 'not-registered@cafien.test',
            'password' => 'incorrect',
        ]);

        $existingError = session('errors')->first('email');
        $unknownError = $unknownRes->baseResponse->getSession()->get('errors')->first('email');
        $this->assertSame($existingError, $unknownError);

        // Exhaust remaining attempts for member@cafien.test
        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', [
                'email' => $existing->email,
                'password' => 'incorrect',
            ]);
        }

        $throttled = $this->post('/login', [
            'email' => $existing->email,
            'password' => 'password',
        ]);

        $throttled->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_demo_user_seeder_populates_all_four_roles_idempotently(): void
    {
        $this->seed(DemoUserSeeder::class);
        $this->seed(DemoUserSeeder::class);

        $this->assertDatabaseCount('users', 4);

        $owner = User::query()->where('email', 'owner@cafien.test')->firstOrFail();
        $admin = User::query()->where('email', 'admin@cafien.test')->firstOrFail();
        $staff = User::query()->where('email', 'staff@cafien.test')->firstOrFail();
        $customer = User::query()->where('email', 'customer@cafien.test')->firstOrFail();

        $this->assertSame(UserRole::OWNER, $owner->roleSlug());
        $this->assertSame(UserRole::ADMIN, $admin->roleSlug());
        $this->assertSame(UserRole::STAFF, $staff->roleSlug());
        $this->assertSame(UserRole::CUSTOMER, $customer->roleSlug());
        $this->assertTrue(Hash::check('CafienOwner!2026', $owner->password));
    }
}
