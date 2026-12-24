<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveForwardingRequest;
use App\Models\Proposal;
use App\Models\ProposalForwarding;
use App\Services\AuditService;
use App\Services\ProposalWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class ProposalForwardingController extends Controller
{
    public function __construct(private ProposalWorkflowService $workflow, private AuditService $audit) {}

    public function store(SaveForwardingRequest $request, Proposal $proposal): RedirectResponse
    {
        $this->authorize('progress', $proposal);
        $this->workflow->recordForwarding($proposal, $request->user(), $request->validated(), $request->file('document'));
        return back()->with('status', 'Data penerusan usulan berhasil dicatat.');
    }

    public function download(ProposalForwarding $forwarding): mixed
    {
        $this->authorize('view', $forwarding->proposal);
        abort_unless($forwarding->document_path && Storage::disk('local')->exists($forwarding->document_path), 404);
        $this->audit->record('proposal.forwarding.document.downloaded', $forwarding);
        return Storage::disk('local')->download($forwarding->document_path, 'dokumen-penerusan-'.$forwarding->proposal->reference_number.'.pdf');
    }
}
