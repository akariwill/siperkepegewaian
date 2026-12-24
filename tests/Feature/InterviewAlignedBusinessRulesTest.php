<?php

namespace Tests\Feature;

use App\Enums\ApprovalDecision;
use App\Enums\LetterStatus;
use App\Enums\ProposalStatus;
use App\Enums\UserRole;
use App\Models\AuthorityAssignment;
use App\Models\Employee;
use App\Models\Letter;
use App\Models\Proposal;
use App\Models\ProposalResult;
use App\Models\ProposalType;
use App\Models\User;
use App\Services\ProposalWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class InterviewAlignedBusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_without_letter_can_complete_without_fake_letter(): void
    {
        [$employee, $owner] = $this->employeeUser();
        $admin = User::factory()->withRole(UserRole::AdminKepegawaian)->create();
        $type = ProposalType::factory()->create([
            'requires_approval' => false,
            'requires_letter' => false,
            'requires_forwarding' => false,
            'requires_external_result' => false,
        ]);
        $service = app(ProposalWorkflowService::class);
        $proposal = $service->create($owner, ['proposal_type_id' => $type->id, 'subject' => 'Perbaikan data']);
        $service->submit($proposal, $owner);
        $service->review($proposal->fresh(), $admin, 'verify', 'Lengkap');
        $this->assertSame(ProposalStatus::InProcess, $proposal->fresh()->status);

        $service->progress($proposal->fresh(), $admin, ProposalStatus::Completed, 'Selesai diproses internal.');

        $this->assertSame(ProposalStatus::Completed, $proposal->fresh()->status);
        $this->assertNull($proposal->fresh()->letter);
        $this->assertNotNull($proposal->fresh()->origin_work_unit_id);
        $this->assertSame($employee->work_unit_id, $proposal->fresh()->origin_work_unit_id);
    }

    public function test_service_requiring_forwarding_and_external_result_cannot_complete_before_both_are_recorded(): void
    {
        [, $owner] = $this->employeeUser();
        $admin = User::factory()->withRole(UserRole::AdminKepegawaian)->create();
        $type = ProposalType::factory()->create([
            'requires_approval' => false,
            'requires_letter' => false,
            'requires_forwarding' => true,
            'requires_external_result' => true,
        ]);
        $service = app(ProposalWorkflowService::class);
        $proposal = $service->create($owner, ['proposal_type_id' => $type->id, 'subject' => 'Kenaikan pangkat']);
        $service->submit($proposal, $owner);
        $service->review($proposal->fresh(), $admin, 'verify', 'Lengkap');

        try {
            $service->progress($proposal->fresh(), $admin, ProposalStatus::Completed, 'Selesai');
            $this->fail('Completion seharusnya ditolak sebelum penerusan dan hasil eksternal dicatat.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }

        $service->recordForwarding($proposal->fresh(), $admin, [
            'destination_institution' => 'BKPSDM Pemerintah Kota Palembang',
            'forwarded_at' => now()->toDateTimeString(),
            'reference_number' => 'FWD/001',
            'notes' => 'Diteruskan melalui mekanisme resmi.',
        ]);
        $this->assertSame(ProposalStatus::AwaitingResult, $proposal->fresh()->status);

        $service->recordExternalResult($proposal->fresh(), $admin, [
            'result_status' => 'Disetujui instansi berwenang',
            'result_date' => today()->toDateString(),
            'reference_number' => 'HASIL/001',
            'notes' => 'Hasil diterima.',
        ]);
        $this->assertDatabaseHas('proposal_results', ['proposal_id' => $proposal->id, 'reference_number' => 'HASIL/001']);

        $service->progress($proposal->fresh(), $admin, ProposalStatus::Completed, 'Hasil diterima dan proses selesai.');
        $this->assertSame(ProposalStatus::Completed, $proposal->fresh()->status);
    }

    public function test_approval_and_finalization_preserve_authority_snapshots_and_final_letter_is_immutable(): void
    {
        [, $owner] = $this->employeeUser();
        $admin = User::factory()->withRole(UserRole::AdminKepegawaian)->create();
        $officialEmployee = Employee::factory()->create();
        $official = User::factory()->withRole(UserRole::PejabatBerwenang)->create([
            'employee_id' => $officialEmployee->id,
            'name' => $officialEmployee->name,
        ]);
        $type = ProposalType::factory()->create([
            'requires_approval' => true,
            'requires_letter' => true,
            'requires_forwarding' => false,
            'requires_external_result' => false,
        ]);
        $authority = AuthorityAssignment::query()->create([
            'user_id' => $official->id,
            'proposal_type_id' => $type->id,
            'capacity' => 'Mewakili Kepala Dinas',
            'legal_basis' => 'Surat Pelimpahan Kewenangan 001',
            'starts_at' => today(),
            'is_active' => true,
        ]);
        $service = app(ProposalWorkflowService::class);
        $proposal = $service->create($owner, ['proposal_type_id' => $type->id, 'subject' => 'Cuti']);
        $service->submit($proposal, $owner);
        $service->review($proposal->fresh(), $admin, 'verify', 'Lengkap');
        $service->decide($proposal->fresh(), $official, ApprovalDecision::Approved, 'Disetujui');

        $this->assertDatabaseHas('approvals', [
            'proposal_id' => $proposal->id,
            'authority_assignment_id' => $authority->id,
            'capacity' => 'Mewakili Kepala Dinas',
            'legal_basis' => 'Surat Pelimpahan Kewenangan 001',
        ]);
        $this->assertDatabaseHas('proposal_status_histories', [
            'proposal_id' => $proposal->id,
            'to_status' => ProposalStatus::Approved->value,
            'actor_capacity' => 'Mewakili Kepala Dinas',
        ]);

        $service->progress($proposal->fresh(), $admin, ProposalStatus::InProcess, 'Penyusunan surat.');
        Letter::query()->create([
            'proposal_id' => $proposal->id,
            'number' => 'SURAT/001',
            'subject' => 'Persetujuan',
            'body' => 'Isi surat',
            'status' => LetterStatus::Ready,
            'prepared_by' => $admin->id,
        ]);

        $this->actingAs($official)->post(route('letters.finalize', $proposal))->assertRedirect();
        $this->assertDatabaseHas('letters', [
            'proposal_id' => $proposal->id,
            'status' => LetterStatus::Final->value,
            'authority_assignment_id' => $authority->id,
            'signer_capacity' => 'Mewakili Kepala Dinas',
            'signer_legal_basis' => 'Surat Pelimpahan Kewenangan 001',
        ]);
        $this->actingAs($admin)->get(route('letters.edit', $proposal))->assertForbidden();
    }

    private function employeeUser(): array
    {
        $employee = Employee::factory()->create();
        $user = User::factory()->withRole(UserRole::Pegawai)->create(['employee_id' => $employee->id, 'name' => $employee->name]);

        return [$employee, $user];
    }
}
