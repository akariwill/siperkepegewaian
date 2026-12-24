<?php

namespace Tests\Feature;

use App\Enums\ProposalStatus;
use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\Proposal;
use App\Models\ProposalDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_proposal_document_is_private_and_only_authorized_users_can_download(): void
    {
        Storage::fake('local'); Storage::disk('local')->put('proposals/1/test.pdf', 'content');
        $employee = Employee::factory()->create(); $owner = User::factory()->withRole(UserRole::Pegawai)->create(['employee_id' => $employee->id]);
        $proposal = Proposal::factory()->create(['employee_id' => $employee->id, 'created_by' => $owner->id]);
        $document = ProposalDocument::query()->create(['proposal_id' => $proposal->id, 'label' => 'SK', 'original_name' => 'sk.pdf', 'path' => 'proposals/1/test.pdf', 'mime_type' => 'application/pdf', 'size' => 7, 'version' => 1, 'uploaded_by' => $owner->id]);
        $this->actingAs($owner)->get(route('proposal-documents.download', $document))->assertOk();
        $outsiderEmployee = Employee::factory()->create(); $outsider = User::factory()->withRole(UserRole::Pegawai)->create(['employee_id' => $outsiderEmployee->id]);
        $this->actingAs($outsider)->get(route('proposal-documents.download', $document))->assertForbidden();
    }

    public function test_admin_can_verify_document_but_employee_cannot(): void
    {
        $employee = Employee::factory()->create(); $owner = User::factory()->withRole(UserRole::Pegawai)->create(['employee_id' => $employee->id]);
        $proposal = Proposal::factory()->create(['employee_id' => $employee->id, 'created_by' => $owner->id, 'status' => ProposalStatus::Submitted]);
        $document = ProposalDocument::query()->create(['proposal_id' => $proposal->id, 'label' => 'SK', 'original_name' => 'sk.pdf', 'path' => 'x', 'mime_type' => 'application/pdf', 'size' => 1, 'version' => 1, 'uploaded_by' => $owner->id]);
        $this->actingAs($owner)->put(route('proposal-documents.verify', $document), ['verification_status' => 'verified'])->assertForbidden();
        $admin = User::factory()->withRole(UserRole::AdminKepegawaian)->create();
        $this->actingAs($admin)->put(route('proposal-documents.verify', $document), ['verification_status' => 'verified'])->assertRedirect();
        $this->assertDatabaseHas('proposal_documents', ['id' => $document->id, 'verification_status' => 'verified', 'verified_by' => $admin->id]);
    }
}
