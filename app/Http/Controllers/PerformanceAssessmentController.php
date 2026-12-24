<?php

namespace App\Http\Controllers;

use App\Enums\ProposalStatus;
use App\Enums\UserRole;
use App\Http\Requests\SavePerformanceAssessmentRequest;
use App\Models\Employee;
use App\Models\PerformanceAssessment;
use App\Services\AuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

class PerformanceAssessmentController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(): View
    {
        $this->authorize('viewAny', PerformanceAssessment::class);
        $query = PerformanceAssessment::query()->with(['employee', 'assessor', 'recorder'])->latest('assessment_year');
        $user = request()->user();
        if ($user->hasRole(UserRole::Pegawai)) $query->where('employee_id', $user->employee_id);
        if ($user->hasRole(UserRole::PejabatBerwenang)) {
            $authorities = $user->authorityAssignments()->where('is_active', true)->whereDate('starts_at', '<=', today())->where(fn ($q) => $q->whereNull('ends_at')->orWhereDate('ends_at', '>=', today()))->get();
            $query->whereHas('employee.proposals', function ($proposals) use ($authorities): void {
                $proposals->whereIn('status', [ProposalStatus::AwaitingApproval->value, ProposalStatus::Approved->value, ProposalStatus::InProcess->value, ProposalStatus::Forwarded->value, ProposalStatus::AwaitingResult->value])
                    ->whereHas('proposalType.requirements', fn ($requirements) => $requirements->where('requires_performance', true)->where('is_active', true));
                if (! $authorities->contains(fn ($item) => $item->proposal_type_id === null)) $proposals->whereIn('proposal_type_id', $authorities->pluck('proposal_type_id')->filter());
            });
        }
        return view('performance.index', ['assessments' => $query->paginate(20)]);
    }

    public function create(): View
    {
        $this->authorize('create', PerformanceAssessment::class);
        return $this->form(new PerformanceAssessment());
    }

    public function store(SavePerformanceAssessmentRequest $request): RedirectResponse
    {
        $this->authorize('create', PerformanceAssessment::class);
        $data = $request->safe()->except('document');
        if ($request->hasFile('document')) $data['document_path'] = $request->file('document')->store('performance', 'local');
        $data['recorded_by'] = $request->user()->id;
        $this->fillContextSnapshots($data);
        $assessment = PerformanceAssessment::query()->create($data);
        $this->audit->record('performance.created', $assessment);
        return redirect()->route('performance-assessments.index')->with('status', 'Penilaian kinerja disimpan.');
    }

    public function edit(PerformanceAssessment $performanceAssessment): View
    {
        $this->authorize('update', $performanceAssessment);
        return $this->form($performanceAssessment);
    }

    public function update(SavePerformanceAssessmentRequest $request, PerformanceAssessment $performanceAssessment): RedirectResponse
    {
        $this->authorize('update', $performanceAssessment);
        $old = $performanceAssessment->toArray();
        $data = $request->safe()->except('document');
        if ($request->hasFile('document')) {
            if ($performanceAssessment->document_path) Storage::disk('local')->delete($performanceAssessment->document_path);
            $data['document_path'] = $request->file('document')->store('performance', 'local');
        }
        $this->fillContextSnapshots($data);
        $performanceAssessment->update($data);
        $this->audit->record('performance.updated', $performanceAssessment, $old, $performanceAssessment->fresh()->toArray());
        return redirect()->route('performance-assessments.index')->with('status', 'Penilaian kinerja diperbarui.');
    }

    public function destroy(PerformanceAssessment $performanceAssessment): RedirectResponse
    {
        $this->authorize('delete', $performanceAssessment);
        if ($performanceAssessment->document_path) Storage::disk('local')->delete($performanceAssessment->document_path);
        $this->audit->record('performance.deleted', $performanceAssessment, $performanceAssessment->toArray(), []);
        $performanceAssessment->delete();
        return back()->with('status', 'Penilaian dihapus.');
    }

    public function download(PerformanceAssessment $performanceAssessment): mixed
    {
        $this->authorize('view', $performanceAssessment);
        abort_unless($performanceAssessment->document_path && Storage::disk('local')->exists($performanceAssessment->document_path), 404);
        $this->audit->record('performance.document.downloaded', $performanceAssessment);
        return Storage::disk('local')->download($performanceAssessment->document_path, 'penilaian-'.$performanceAssessment->employee->nip.'-'.$performanceAssessment->assessment_year.'.pdf');
    }

    private function form(PerformanceAssessment $assessment): View
    {
        $employeeId = old('employee_id', $assessment->employee_id);
        $assessorId = old('assessor_employee_id', $assessment->assessor_employee_id);

        return view('performance.form', [
            'assessment' => $assessment,
            'selectedEmployee' => $employeeId ? Employee::query()->with(['position', 'workUnit'])->find($employeeId) : null,
            'selectedAssessor' => $assessorId ? Employee::query()->with(['position', 'workUnit'])->find($assessorId) : null,
        ]);
    }

    /** @param array<string,mixed> $data */
    private function fillContextSnapshots(array &$data): void
    {
        $employee = Employee::query()->with(['position', 'workUnit'])->find($data['employee_id'] ?? null);
        $assessor = Employee::query()->find($data['assessor_employee_id'] ?? null);
        $data['position_snapshot'] = $employee?->position?->name;
        $data['work_unit_snapshot'] = $employee?->workUnit?->name;
        $data['assessor_name'] = $assessor?->name;
    }
}
