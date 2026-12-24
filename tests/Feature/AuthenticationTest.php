<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('SIPERKEPEGAWAIAN')
            ->assertSee('Dinas PUPR Kota Palembang');
    }

    #[DataProvider('roleRedirectProvider')]
    public function test_user_is_redirected_to_the_correct_dashboard_after_login(
        UserRole $role,
        string $dashboardRoute,
    ): void {
        $user = User::factory()->withRole($role)->create();

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route($dashboardRoute));
    }

    public function test_user_cannot_login_with_an_invalid_password(): void
    {
        $user = User::factory()->create();

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password-yang-salah',
        ]);

        $this->assertGuest();
        $response
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $this->assertGuest();
        $response
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Anda berhasil keluar dari sistem.');
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();

        $this->post('/register', [
            'name' => 'Pengguna Tidak Sah',
            'email' => 'unauthorized@example.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertNotFound();
    }

    public function test_password_reset_request_screen_can_be_rendered(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Lupa password');
    }

    public static function roleRedirectProvider(): array
    {
        return [
            'pegawai' => [UserRole::Pegawai, 'dashboard.pegawai'],
            'admin kepegawaian' => [UserRole::AdminKepegawaian, 'dashboard.admin-kepegawaian'],
            'pejabat berwenang' => [UserRole::PejabatBerwenang, 'dashboard.pejabat-berwenang'],
            'administrator sistem' => [UserRole::SystemAdmin, 'dashboard.system-admin'],
        ];
    }
}
