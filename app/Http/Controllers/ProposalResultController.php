<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveExternalResultRequest;
use App\Models\Proposal;
use App\Models\ProposalResult;
use App\Services\AuditService;
use App\Services\ProposalWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class ProposalResultController extends Controller
{
    public function __construct(private ProposalWorkflowService $workflow, private AuditService $audit) {}

    public function store(SaveExternalResultRequest $request, Proposal $proposal): RedirectResponse
    {
        $this->authorize('progress', $proposal);
        $this->workflow->recordExternalResult($proposal, $request->user(), $request->validated(), $request->file('document'));
        return back()->with('status', 'Hasil eksternal berhasil dicatat.');
    }

    public function download(ProposalResult $result): mixed
    {
        $this->authorize('view', $result->proposal);
        abort_unless($result->document_path && Storage::disk('local')->exists($result->document_path), 404);
        $this->audit->record('proposal.result.document.downloaded', $result);
        return Storage::disk('local')->download($result->document_path, 'hasil-usulan-'.$result->proposal->reference_number.'.pdf');
    }
}
