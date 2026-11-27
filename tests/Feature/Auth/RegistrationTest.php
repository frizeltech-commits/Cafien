<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use App\Support\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register_and_always_receive_customer_role(): void
    {
        $ownerRole = Role::findBySlug(UserRole::OWNER);

        $response = $this->post('/register', [
            'name' => 'Test Guest',
            'email' => 'guest@cafien.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            // Attempted privilege escalation payloads must be ignored
            'role' => UserRole::OWNER,
            'role_id' => $ownerRole?->id,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('customer.dashboard'));

        $user = User::query()->where('email', 'guest@cafien.test')->firstOrFail();
        $this->assertSame(UserRole::CUSTOMER, $user->roleSlug());
    }
}
