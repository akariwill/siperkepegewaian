<?php

namespace App\Http\Controllers;

use App\Enums\ProposalStatus;
use App\Http\Requests\ReviewProposalRequest;
use App\Models\Proposal;
use App\Services\ProposalWorkflowService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProposalReviewController extends Controller
{
    public function __construct(private ProposalWorkflowService $workflow) {}
    public function edit(Proposal $proposal): View { $this->authorize('review', $proposal); return view('proposals.review', compact('proposal')); }
    public function update(ReviewProposalRequest $request, Proposal $proposal): RedirectResponse
    {
        $this->authorize('review', $proposal);
        $this->workflow->review($proposal, $request->user(), $request->string('action')->toString(), $request->input('note'));
        return redirect()->route('proposals.show', $proposal)->with('status', 'Tahap verifikasi berhasil diperbarui.');
    }
    public function progress(Request $request, Proposal $proposal): RedirectResponse
    {
        $this->authorize('progress', $proposal);
        $data = $request->validate(['status' => ['required', 'in:dalam_proses,diteruskan,menunggu_hasil,selesai'], 'note' => ['nullable', 'string', 'max:3000']]);
        $this->workflow->progress($proposal, $request->user(), ProposalStatus::from($data['status']), $data['note'] ?? null);
        return back()->with('status', 'Status proses usulan diperbarui.');
    }
}
