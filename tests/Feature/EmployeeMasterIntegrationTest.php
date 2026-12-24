<?php

namespace Tests\Feature;

use App\Enums\EmploymentStatus;
use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeMasterIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_hr_admin_can_create_update_and_deactivate_employee_with_required_master_fields(): void
    {
        $admin = User::factory()->withRole(UserRole::AdminKepegawaian)->create();
        $unit = WorkUnit::factory()->create();
        $position = Position::factory()->create();

        $response = $this->actingAs($admin)->post(route('master.employees.store'), [
            'nip' => '198801012020121001',
            'name' => 'Budi Santoso',
            'employment_status' => EmploymentStatus::Pns->value,
            'rank' => 'Penata / III.c',
            'work_unit_id' => $unit->id,
            'position_id' => $position->id,
            'is_active' => 1,
        ]);
        $employee = Employee::query()->where('nip', '198801012020121001')->firstOrFail();
        $response->assertRedirect(route('master.employees.show', $employee));

        $this->actingAs($admin)->put(route('master.employees.update', $employee), [
            'nip' => $employee->nip,
            'name' => 'Budi Santoso Pratama',
            'employment_status' => EmploymentStatus::Pns->value,
            'rank' => 'Penata / III.c',
            'work_unit_id' => $unit->id,
            'position_id' => $position->id,
            'is_active' => 0,
        ])->assertRedirect(route('master.employees.show', $employee));

        $this->assertDatabaseHas('employees', ['id' => $employee->id, 'name' => 'Budi Santoso Pratama', 'is_active' => false]);
    }

    public function test_employee_master_rejects_duplicate_nip_and_missing_organization_fields(): void
    {
        $admin = User::factory()->withRole(UserRole::AdminKepegawaian)->create();
        $existing = Employee::factory()->create();

        $this->actingAs($admin)->post(route('master.employees.store'), [
            'nip' => $existing->nip,
            'name' => 'Nama Baru',
            'employment_status' => EmploymentStatus::Pns->value,
            'is_active' => 1,
        ])->assertSessionHasErrors(['nip', 'work_unit_id', 'position_id']);
    }
}
