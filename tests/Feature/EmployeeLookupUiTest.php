<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeLookupUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_hr_admin_can_search_employee_master_by_name_or_nip(): void
    {
        $admin = User::factory()->withRole(UserRole::AdminKepegawaian)->create();
        $employee = Employee::factory()->create(['name' => 'Budi Santoso', 'nip' => '198801012020121001']);

        $this->actingAs($admin)
            ->getJson(route('employees.lookup', ['q' => 'Budi']))
            ->assertOk()
            ->assertJsonPath('data.0.id', $employee->id)
            ->assertJsonPath('data.0.nip', '198801012020121001');

        $this->actingAs($admin)
            ->getJson(route('employees.lookup', ['q' => '2020121001']))
            ->assertOk()
            ->assertJsonPath('data.0.id', $employee->id);
    }

    public function test_performance_form_uses_employee_lookup_instead_of_native_employee_selects(): void
    {
        $admin = User::factory()->withRole(UserRole::AdminKepegawaian)->create();

        $response = $this->actingAs($admin)->get(route('performance-assessments.create'));

        $response->assertOk()
            ->assertSee('data-employee-lookup', false)
            ->assertSee('name="employee_id"', false)
            ->assertSee('name="assessor_employee_id"', false)
            ->assertDontSee('<select id="performanceEmployee"', false)
            ->assertDontSee('<select id="performanceAssessor"', false)
            ->assertDontSee('<select name="employee_id"', false)
            ->assertDontSee('<select name="assessor_employee_id"', false);
    }

    public function test_employee_lookup_is_not_exposed_to_ordinary_employee_or_authorized_official(): void
    {
        $pegawai = User::factory()->withRole(UserRole::Pegawai)->create();
        $official = User::factory()->withRole(UserRole::PejabatBerwenang)->create();

        $this->actingAs($pegawai)->getJson(route('employees.lookup', ['q' => 'Budi']))->assertForbidden();
        $this->actingAs($official)->getJson(route('employees.lookup', ['q' => 'Budi']))->assertForbidden();
    }

    public function test_system_admin_employee_lookup_can_exclude_employees_already_linked_to_accounts(): void
    {
        $admin = User::factory()->withRole(UserRole::SystemAdmin)->create();
        $linked = Employee::factory()->create(['name' => 'Pegawai Terhubung']);
        User::factory()->withRole(UserRole::Pegawai)->create(['employee_id' => $linked->id, 'name' => $linked->name]);
        $available = Employee::factory()->create(['name' => 'Pegawai Tersedia']);

        $response = $this->actingAs($admin)->getJson(route('employees.lookup', ['q' => 'Pegawai', 'unlinked' => 1]));

        $response->assertOk();
        $ids = collect($response->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($available->id));
        $this->assertFalse($ids->contains($linked->id));
    }
}
