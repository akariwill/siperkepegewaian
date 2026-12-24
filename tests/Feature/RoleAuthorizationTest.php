<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('roleRouteProvider')]
    public function test_each_role_can_open_its_own_dashboard(
        UserRole $role,
        string $dashboardRoute,
    ): void {
        $user = User::factory()->withRole($role)->create();

        $this->actingAs($user)
            ->get(route($dashboardRoute))
            ->assertOk()
            ->assertSee($role->label());
    }

    #[DataProvider('unauthorizedRoleRouteProvider')]
    public function test_a_role_cannot_open_another_roles_dashboard(
        UserRole $role,
        string $forbiddenDashboardRoute,
    ): void {
        $user = User::factory()->withRole($role)->create();

        $this->actingAs($user)
            ->get(route($forbiddenDashboardRoute))
            ->assertForbidden();
    }

    #[DataProvider('roleRouteProvider')]
    public function test_dashboard_router_sends_each_role_to_its_dashboard(
        UserRole $role,
        string $dashboardRoute,
    ): void {
        $user = User::factory()->withRole($role)->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route($dashboardRoute));
    }

    #[DataProvider('roleRouteProvider')]
    public function test_guest_cannot_open_a_protected_dashboard(
        UserRole $role,
        string $dashboardRoute,
    ): void {
        $this->get(route($dashboardRoute))
            ->assertRedirect(route('login'));
    }

    public function test_unknown_role_is_rejected_by_dashboard_router(): void
    {
        $user = User::factory()->create();

        DB::table('users')
            ->where('id', $user->id)
            ->update(['role' => 'role_tidak_valid']);

        $this->actingAs($user->fresh())
            ->get(route('dashboard'))
            ->assertForbidden();
    }

    public function test_user_seeder_creates_no_default_accounts_without_bootstrap_environment(): void
    {
        config(['app.env' => 'testing']);
        putenv('SEED_SYSTEM_ADMIN_EMAIL');
        putenv('SEED_SYSTEM_ADMIN_PASSWORD');
        unset($_ENV['SEED_SYSTEM_ADMIN_EMAIL'], $_ENV['SEED_SYSTEM_ADMIN_PASSWORD'], $_SERVER['SEED_SYSTEM_ADMIN_EMAIL'], $_SERVER['SEED_SYSTEM_ADMIN_PASSWORD']);

        $this->seed([MasterDataSeeder::class, UserSeeder::class]);

        $this->assertDatabaseCount('users', 0);
    }

    public static function roleRouteProvider(): array
    {
        return [
            'pegawai' => [UserRole::Pegawai, 'dashboard.pegawai'],
            'admin kepegawaian' => [UserRole::AdminKepegawaian, 'dashboard.admin-kepegawaian'],
            'pejabat berwenang' => [UserRole::PejabatBerwenang, 'dashboard.pejabat-berwenang'],
            'administrator sistem' => [UserRole::SystemAdmin, 'dashboard.system-admin'],
        ];
    }

    public static function unauthorizedRoleRouteProvider(): array
    {
        return [
            'pegawai ke admin' => [UserRole::Pegawai, 'dashboard.admin-kepegawaian'],
            'pegawai ke pejabat' => [UserRole::Pegawai, 'dashboard.pejabat-berwenang'],
            'pegawai ke system admin' => [UserRole::Pegawai, 'dashboard.system-admin'],
            'admin ke pegawai' => [UserRole::AdminKepegawaian, 'dashboard.pegawai'],
            'admin ke pejabat' => [UserRole::AdminKepegawaian, 'dashboard.pejabat-berwenang'],
            'admin ke system admin' => [UserRole::AdminKepegawaian, 'dashboard.system-admin'],
            'pejabat ke pegawai' => [UserRole::PejabatBerwenang, 'dashboard.pegawai'],
            'pejabat ke admin' => [UserRole::PejabatBerwenang, 'dashboard.admin-kepegawaian'],
            'pejabat ke system admin' => [UserRole::PejabatBerwenang, 'dashboard.system-admin'],
            'system admin ke pegawai' => [UserRole::SystemAdmin, 'dashboard.pegawai'],
            'system admin ke admin' => [UserRole::SystemAdmin, 'dashboard.admin-kepegawaian'],
            'system admin ke pejabat' => [UserRole::SystemAdmin, 'dashboard.pejabat-berwenang'],
        ];
    }
}
