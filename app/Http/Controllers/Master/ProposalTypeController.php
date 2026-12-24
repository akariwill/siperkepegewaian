<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveProposalTypeRequest;
use App\Models\AuthorityAssignment;
use App\Models\ProposalType;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProposalTypeController extends Controller
{
    public function __construct(private AuditService $audit)
    {
    }

    public function index(): View
    {
        return view('proposal-types.index', [
            'types' => ProposalType::query()
                ->withCount('requirements')
                ->orderBy('name')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('proposal-types.form', [
            'type' => new ProposalType(),
        ]);
    }

    public function store(
        SaveProposalTypeRequest $request
    ): RedirectResponse {
        $type = ProposalType::query()->create(
            $request->validated()
        );

        $this->audit->record(
            'master.proposal_type.created',
            $type
        );

        return redirect()
            ->route('master.proposal-types.edit', $type)
            ->with('status', 'Jenis usulan ditambahkan.');
    }

    public function edit(ProposalType $proposalType): View
    {
        return view('proposal-types.form', [
            'type' => $proposalType->load('requirements'),
        ]);
    }

    public function update(
        SaveProposalTypeRequest $request,
        ProposalType $proposalType
    ): RedirectResponse {
        $old = $proposalType->toArray();

        $proposalType->update($request->validated());

        $this->audit->record(
            'master.proposal_type.updated',
            $proposalType,
            $old,
            $proposalType->fresh()->toArray()
        );

        return back()->with(
            'status',
            'Jenis usulan berhasil diperbarui.'
        );
    }

    public function destroy(
        ProposalType $proposalType
    ): RedirectResponse {
        $name = $proposalType->name;

        // Lindungi riwayat pengajuan yang sudah menggunakan jenis ini.
        if ($proposalType->proposals()->exists()) {
            return redirect()
                ->route('master.proposal-types.index')
                ->with(
                    'error',
                    'Jenis usulan "' . $name .
                    '" tidak dapat dihapus karena sudah digunakan ' .
                    'pada data pengajuan. Nonaktifkan jenis usulan ' .
                    'tersebut jika tidak ingin digunakan lagi.'
                );
        }

        // Jangan hapus jenis yang masih terhubung dengan penugasan pejabat.
        $hasAuthorityAssignment = AuthorityAssignment::query()
            ->where('proposal_type_id', $proposalType->id)
            ->exists();

        if ($hasAuthorityAssignment) {
            return redirect()
                ->route('master.proposal-types.index')
                ->with(
                    'error',
                    'Jenis usulan "' . $name .
                    '" masih terhubung dengan penugasan pejabat. ' .
                    'Ubah penugasan tersebut terlebih dahulu.'
                );
        }

        $old = $proposalType->toArray();

        DB::transaction(function () use ($proposalType, $old): void {
            $this->audit->record(
                'master.proposal_type.deleted',
                $proposalType,
                $old,
                []
            );

            $proposalType->delete();
        });

        return redirect()
            ->route('master.proposal-types.index')
            ->with(
                'status',
                'Jenis usulan "' . $name . '" berhasil dihapus.'
            );
    }
}