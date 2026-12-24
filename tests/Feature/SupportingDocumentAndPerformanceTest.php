<?php

namespace Tests\Feature;

use App\Enums\EmploymentStatus;
use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\Proposal;
use App\Models\ProposalRequirement;
use App\Models\ProposalType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SupportingDocumentAndPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_additional_supporting_documents_are_linked_to_proposal_and_versioned_by_name(): void
    {
        Storage::fake('local');
        $employee = Employee::factory()->create();
        $owner = User::factory()->withRole(UserRole::Pegawai)->create(['employee_id' => $employee->id]);
        $type = ProposalType::factory()->create(['requires_approval' => false]);
        $proposal = Proposal::factory()->create(['employee_id' => $employee->id, 'proposal_type_id' => $type->id, 'created_by' => $owner->id]);

        foreach (['pertama.pdf', 'kedua.pdf'] as $file) {
            $this->actingAs($owner)->post(route('proposal-documents.store', $proposal), [
                'label' => 'Surat Keterangan',
                'description' => 'Dokumen pendukung pengajuan',
                'document' => UploadedFile::fake()->create($file, 20, 'application/pdf'),
            ])->assertRedirect();
        }

        $this->assertDatabaseHas('proposal_documents', ['proposal_id' => $proposal->id, 'proposal_requirement_id' => null, 'label' => 'Surat Keterangan', 'description' => 'Dokumen pendukung pengajuan', 'version' => 1]);
        $this->assertDatabaseHas('proposal_documents', ['proposal_id' => $proposal->id, 'proposal_requirement_id' => null, 'label' => 'Surat Keterangan', 'version' => 2]);
    }

    public function test_required_document_blocks_submission_but_optional_document_does_not(): void
    {
        Storage::fake('local');
        $employee = Employee::factory()->create();
        $owner = User::factory()->withRole(UserRole::Pegawai)->create(['employee_id' => $employee->id]);
        $type = ProposalType::factory()->create(['requires_approval' => false]);
        ProposalRequirement::query()->create([
            'proposal_type_id' => $type->id, 'name' => 'Dokumen Wajib', 'allowed_extensions' => 'pdf', 'max_kb' => 2048,
            'is_required' => true, 'requires_performance' => false, 'performance_years' => 1, 'sort_order' => 1, 'is_active' => true,
        ]);
        ProposalRequirement::query()->create([
            'proposal_type_id' => $type->id, 'name' => 'Dokumen Opsional', 'allowed_extensions' => 'pdf', 'max_kb' => 2048,
            'is_required' => false, 'requires_performance' => false, 'performance_years' => 1, 'sort_order' => 2, 'is_active' => true,
        ]);
        $proposal = Proposal::factory()->create(['employee_id' => $employee->id, 'proposal_type_id' => $type->id, 'created_by' => $owner->id]);

        $this->actingAs($owner)->post(route('proposals.submit', $proposal))->assertSessionHasErrors('documents');
        $required = $type->requirements()->where('is_required', true)->firstOrFail();
        $this->actingAs($owner)->post(route('proposal-documents.store', $proposal), [
            'proposal_requirement_id' => $required->id,
            'document' => UploadedFile::fake()->create('wajib.pdf', 20, 'application/pdf'),
        ])->assertRedirect();
        $this->actingAs($owner)->post(route('proposals.submit', $proposal->fresh()))->assertRedirect(route('proposals.show', $proposal));
    }

    public function test_hr_admin_records_performance_for_another_employee_with_distinct_assessor_and_recorder(): void
    {
        Storage::fake('local');
        $admin = User::factory()->withRole(UserRole::AdminKepegawaian)->create();
        $employee = Employee::factory()->create(['employment_status' => EmploymentStatus::Pns]);
        $assessor = Employee::factory()->create(['employment_status' => EmploymentStatus::Pns]);

        $this->actingAs($admin)->post(route('performance-assessments.store'), [
            'employee_id' => $employee->id,
            'assessor_employee_id' => $assessor->id,
            'assessment_year' => 2025,
            'assessment_date' => '2025-12-31',
            'score' => 90,
            'predicate' => 'Sangat Baik',
            'status' => 'verified',
            'notes' => 'Terverifikasi',
        ])->assertRedirect(route('performance-assessments.index'));

        $this->assertDatabaseHas('performance_assessments', [
            'employee_id' => $employee->id,
            'assessor_employee_id' => $assessor->id,
            'assessor_name' => $assessor->name,
            'recorded_by' => $admin->id,
        ]);
    }
}
