<?php

namespace App\Services;

use App\Enums\VerificationStatus;
use App\Models\Proposal;
use App\Models\ProposalDocument;
use App\Models\ProposalRequirement;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProposalDocumentService
{
    public function __construct(private AuditService $audit) {}

    public function store(
        Proposal $proposal,
        User $user,
        UploadedFile $file,
        ?ProposalRequirement $requirement,
        string $label,
        ?string $description = null,
    ): ProposalDocument {
        $extensions = array_values(array_filter(array_map('trim', explode(',', strtolower($requirement?->allowed_extensions ?? 'pdf,jpg,jpeg,png')))));
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, $extensions, true)) {
            throw ValidationException::withMessages(['document' => 'Ekstensi dokumen tidak diizinkan.']);
        }

        $maxKb = $requirement?->max_kb ?? 5120;
        if ($file->getSize() > $maxKb * 1024) {
            throw ValidationException::withMessages(['document' => "Ukuran dokumen maksimal {$maxKb} KB."]);
        }

        $label = trim($requirement?->name ?? $label);
        if ($label === '') {
            throw ValidationException::withMessages(['label' => 'Nama dokumen wajib diisi.']);
        }

        $versionQuery = ProposalDocument::query()->where('proposal_id', $proposal->id);
        if ($requirement) {
            $versionQuery->where('proposal_requirement_id', $requirement->id);
        } else {
            // Dokumen tambahan memiliki riwayat versi per nama dokumen, tidak satu nomor versi global.
            $versionQuery->whereNull('proposal_requirement_id')->where('label', $label);
        }
        $version = ((int) $versionQuery->max('version')) + 1;
        $path = $file->store("proposals/{$proposal->id}", 'local');

        $document = $proposal->documents()->create([
            'proposal_requirement_id' => $requirement?->id,
            'label' => $label,
            'description' => $description,
            'original_name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize(),
            'version' => $version,
            'verification_status' => VerificationStatus::Pending,
            'uploaded_by' => $user->id,
        ]);
        $this->audit->record('proposal.document.uploaded', $document, [], $document->only(['label', 'description', 'version', 'original_name']));

        return $document;
    }

    public function verify(ProposalDocument $document, User $user, VerificationStatus $status, ?string $note): void
    {
        $old = $document->only(['verification_status', 'verification_note']);
        $document->update([
            'verification_status' => $status,
            'verification_note' => $note,
            'verified_by' => $user->id,
            'verified_at' => now(),
        ]);
        $this->audit->record('proposal.document.verified', $document, $old, $document->only(['verification_status', 'verification_note']));
    }

    public function download(ProposalDocument $document): mixed
    {
        abort_unless(Storage::disk('local')->exists($document->path), 404, 'Berkas tidak ditemukan.');
        $this->audit->record('proposal.document.downloaded', $document);

        return Storage::disk('local')->download($document->path, $document->original_name, ['Content-Type' => $document->mime_type]);
    }
}
