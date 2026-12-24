<?php

namespace App\Http\Controllers;

use App\Enums\VerificationStatus;
use App\Http\Requests\UploadProposalDocumentRequest;
use App\Models\Proposal;
use App\Models\ProposalDocument;
use App\Models\ProposalRequirement;
use App\Services\ProposalDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProposalDocumentController extends Controller
{
    public function __construct(private ProposalDocumentService $documents) {}
    public function store(UploadProposalDocumentRequest $request, Proposal $proposal): RedirectResponse
    {
        $this->authorize('uploadDocument', $proposal);
        $requirement = $request->filled('proposal_requirement_id') ? ProposalRequirement::query()->where('proposal_type_id', $proposal->proposal_type_id)->where('is_active', true)->findOrFail($request->integer('proposal_requirement_id')) : null;
        $this->documents->store(
            $proposal,
            $request->user(),
            $request->file('document'),
            $requirement,
            $request->string('label')->toString() ?: 'Dokumen Pendukung',
            $request->string('description')->toString() ?: null,
        );
        return back()->with('status', 'Dokumen berhasil diunggah.');
    }
    public function download(ProposalDocument $document): mixed
    {
        $this->authorize('view', $document->proposal);
        return $this->documents->download($document);
    }
    public function verify(Request $request, ProposalDocument $document): RedirectResponse
    {
        $this->authorize('verifyDocument', $document->proposal);
        $data = $request->validate(['verification_status' => ['required', 'in:verified,rejected'], 'verification_note' => ['nullable', 'required_if:verification_status,rejected', 'string', 'max:2000']]);
        $this->documents->verify($document, $request->user(), VerificationStatus::from($data['verification_status']), $data['verification_note'] ?? null);
        return back()->with('status', 'Status dokumen diperbarui.');
    }
}
