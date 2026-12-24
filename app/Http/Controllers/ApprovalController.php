<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalDecision;
use App\Http\Requests\DecisionRequest;
use App\Models\Approval;
use App\Models\Proposal;
use App\Services\AuditService;
use App\Services\ProposalWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class ApprovalController extends Controller
{
    public function __construct(
        private ProposalWorkflowService $workflow,
        private AuditService $audit,
    ) {}

    public function store(DecisionRequest $request, Proposal $proposal): RedirectResponse
    {
        $this->authorize('approve', $proposal);
        $this->workflow->decide($proposal, $request->user(), ApprovalDecision::from($request->string('decision')->toString()), $request->input('note'), $request->file('approval_document'));

        return redirect()->route('proposals.show', $proposal)->with('status', 'Keputusan berhasil disimpan.');
    }

    public function download(Approval $approval): mixed
    {
        $approval->loadMissing('proposal');
        $this->authorize('view', $approval->proposal);
        abort_unless($approval->approval_document_path && Storage::disk('local')->exists($approval->approval_document_path), 404);

        $this->audit->record('proposal.approval.document.downloaded', $approval);
        $filename = 'persetujuan-'.$approval->proposal->reference_number.'.pdf';

        return Storage::disk('local')->download($approval->approval_document_path, $filename);
    }
}
