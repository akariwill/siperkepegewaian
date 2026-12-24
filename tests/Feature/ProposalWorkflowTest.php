<?php

namespace Tests\Feature;

use App\Enums\ApprovalDecision;
use App\Enums\ProposalStatus;
use App\Enums\UserRole;
use App\Models\AuthorityAssignment;
use App\Models\Employee;
use App\Models\Proposal;
use App\Models\ProposalType;
use App\Models\User;
use App\Services\ProposalWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProposalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_create_and_submit_complete_proposal(): void
    {
        [$employee, $user] = $this->employeeUser();
        $type = ProposalType::factory()->create(['requires_approval' => false]);
        $service = app(ProposalWorkflowService::class);
        $proposal = $service->create($user, ['proposal_type_id' => $type->id, 'subject' => 'Usulan pengujian']);

        $this->assertSame(ProposalStatus::Draft, $proposal->status);
        $service->submit($proposal, $user);

        $this->assertSame(ProposalStatus::Submitted, $proposal->fresh()->status);
        $this->assertNotNull($proposal->fresh()->submitted_at);
        $this->assertDatabaseHas('proposal_status_histories', ['proposal_id' => $proposal->id, 'to_status' => ProposalStatus::Submitted->value]);
    }

    public function test_admin_verification_and_authorized_official_decision_follow_workflow(): void
    {
        [, $employeeUser] = $this->employeeUser();
        $admin = User::factory()->withRole(UserRole::AdminKepegawaian)->create();
        $official = User::factory()->withRole(UserRole::PejabatBerwenang)->create();
        $type = ProposalType::factory()->create(['requires_approval' => true]);
        AuthorityAssignment::query()->create(['user_id' => $official->id, 'proposal_type_id' => $type->id, 'capacity' => 'Sekretaris Dinas', 'legal_basis' => 'Surat tugas pengujian', 'starts_at' => today(), 'is_active' => true]);
        $service = app(ProposalWorkflowService::class);
        $proposal = $service->create($employeeUser, ['proposal_type_id' => $type->id, 'subject' => 'Kenaikan pangkat']);
        $service->submit($proposal, $employeeUser);
        $service->review($proposal->fresh(), $admin, 'verify', 'Lengkap');
        $this->assertSame(ProposalStatus::AwaitingApproval, $proposal->fresh()->status);

        $service->decide($proposal->fresh(), $official, ApprovalDecision::Approved, 'Disetujui');
        $this->assertSame(ProposalStatus::Approved, $proposal->fresh()->status);
        $this->assertDatabaseHas('approvals', ['proposal_id' => $proposal->id, 'decision' => ApprovalDecision::Approved->value]);
    }

    public function test_official_without_current_authority_cannot_decide(): void
    {
        [, $owner] = $this->employeeUser();
        $official = User::factory()->withRole(UserRole::PejabatBerwenang)->create();
        $proposal = Proposal::factory()->create(['employee_id' => $owner->employee_id, 'created_by' => $owner->id, 'status' => ProposalStatus::AwaitingApproval]);
        $this->actingAs($official)->post(route('approvals.store', $proposal), ['decision' => 'approved'])->assertForbidden();
    }

    public function test_employee_cannot_view_another_employees_proposal(): void
    {
        [, $owner] = $this->employeeUser();
        [, $other] = $this->employeeUser();
        $proposal = Proposal::factory()->create(['employee_id' => $owner->employee_id, 'created_by' => $owner->id]);
        $this->actingAs($other)->get(route('proposals.show', $proposal))->assertForbidden();
    }

    private function employeeUser(): array
    {
        $employee = Employee::factory()->create();
        $user = User::factory()->withRole(UserRole::Pegawai)->create(['employee_id' => $employee->id]);
        return [$employee, $user];
    }
}
