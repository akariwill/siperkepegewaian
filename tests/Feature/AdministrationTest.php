<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_system_admin_can_manage_users_but_cannot_open_operational_proposals(): void
    {
        $admin = User::factory()->withRole(UserRole::SystemAdmin)->create();
        $this->actingAs($admin)->get(route('system.users.index'))->assertOk();
        $this->actingAs($admin)->get(route('proposals.index'))->assertForbidden();
    }

    public function test_admin_kepegawaian_can_manage_employees_but_not_system_users(): void
    {
        $admin = User::factory()->withRole(UserRole::AdminKepegawaian)->create();
        $this->actingAs($admin)->get(route('master.employees.index'))->assertOk();
        $this->actingAs($admin)->get(route('system.users.index'))->assertForbidden();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create(['is_active' => false]);
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
