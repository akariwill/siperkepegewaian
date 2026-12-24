<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveProposalRequest;
use App\Models\Holiday;
use App\Models\LeaveType;
use App\Models\Proposal;
use App\Models\ProposalType;
use App\Repositories\Contracts\ProposalRepositoryInterface;
use App\Services\ProposalWorkflowService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProposalController extends Controller
{
    public function __construct(
        private ProposalRepositoryInterface $repository,
        private ProposalWorkflowService $workflow
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Proposal::class);

        return view('proposals.index', [
            'proposals' => $this->repository->paginateFor(
                $request->user(),
                $request->only([
                    'status',
                    'proposal_type_id',
                    'search',
                ])
            ),
            'types' => ProposalType::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Proposal::class);

        return view('proposals.create', $this->formData());
    }

    public function store(
        SaveProposalRequest $request
    ): RedirectResponse {
        $this->authorize('create', Proposal::class);

        $proposal = $this->workflow->create(
            $request->user(),
            $request->validated()
        );

        return redirect()
            ->route('proposals.edit', $proposal)
            ->with(
                'status',
                'Draft usulan dibuat. Lengkapi dokumen sebelum mengajukan.'
            );
    }

    public function show(Proposal $proposal): View
    {
        $this->authorize('view', $proposal);

        return view('proposals.show', [
            'proposal' => $this->repository->findWithDetails(
                $proposal->id
            ),
        ]);
    }

    public function edit(Proposal $proposal): View
    {
        $this->authorize('update', $proposal);

        return view(
            'proposals.edit',
            array_merge(
                $this->formData(),
                [
                    'proposal' => $this->repository->findWithDetails(
                        $proposal->id
                    ),
                ]
            )
        );
    }

    public function update(
        SaveProposalRequest $request,
        Proposal $proposal
    ): RedirectResponse {
        $this->authorize('update', $proposal);

        $this->workflow->update(
            $proposal,
            $request->user(),
            $request->validated()
        );

        return redirect()
            ->route('proposals.edit', $proposal)
            ->with('status', 'Draft usulan diperbarui.');
    }

    public function submit(
        Request $request,
        Proposal $proposal
    ): RedirectResponse {
        $this->authorize('submit', $proposal);

        $this->workflow->submit(
            $proposal,
            $request->user()
        );

        return redirect()
            ->route('proposals.show', $proposal)
            ->with('status', 'Usulan berhasil diajukan.');
    }

    /**
     * Menyediakan data yang dibutuhkan halaman form pengajuan,
     * termasuk kalender hari libur dan Cuti Bersama resmi.
     */
    private function formData(): array
    {
        $types = ProposalType::query()
            ->with([
                'requirements' => fn ($query) => $query
                    ->where('is_active', true),
            ])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $leaveTypes = LeaveType::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        /*
         * Gunakan nilai tanggal asli dari database agar
         * tanggal DATE tidak bergeser akibat konversi zona waktu.
         */
        $holidays = Holiday::query()
            ->orderBy('holiday_date')
            ->get(['holiday_date', 'name'])
            ->map(fn (Holiday $holiday): array => [
                'date' => substr(
                    (string) $holiday->getRawOriginal('holiday_date'),
                    0,
                    10
                ),
                'name' => $holiday->name,
            ])
            ->values();

        $holidayDates = $holidays
            ->pluck('date')
            ->all();

        $collectiveLeaveDates = $holidays
            ->filter(
                fn (array $holiday): bool => str_starts_with(
                    strtolower($holiday['name']),
                    'cuti bersama'
                )
            )
            ->pluck('date')
            ->values()
            ->all();

        return [
            'types' => $types,
            'leaveTypes' => $leaveTypes,
            'holidayDates' => $holidayDates,
            'collectiveLeaveDates' => $collectiveLeaveDates,
        ];
    }
}