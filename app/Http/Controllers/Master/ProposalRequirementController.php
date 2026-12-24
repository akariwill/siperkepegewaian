<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\ProposalRequirement;
use App\Models\ProposalType;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProposalRequirementController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function store(Request $request, ProposalType $proposalType): RedirectResponse
    {
        $requirement = $proposalType->requirements()->create($this->data($request));
        $this->audit->record('master.proposal_requirement.created', $requirement);
        return back()->with('status', 'Persyaratan ditambahkan.');
    }

    public function update(Request $request, ProposalType $proposalType, ProposalRequirement $requirement): RedirectResponse
    {
        abort_unless($requirement->proposal_type_id === $proposalType->id, 404);
        $old = $requirement->toArray();
        $requirement->update($this->data($request));
        $this->audit->record('master.proposal_requirement.updated', $requirement, $old, $requirement->fresh()->toArray());
        return back()->with('status', 'Persyaratan diperbarui.');
    }

    public function destroy(ProposalType $proposalType, ProposalRequirement $requirement): RedirectResponse
    {
        abort_unless($requirement->proposal_type_id === $proposalType->id, 404);
        abort_if($requirement->documents()->exists(), 422, 'Persyaratan yang telah digunakan tidak dapat dihapus.');
        $old = $requirement->toArray();
        $this->audit->record('master.proposal_requirement.deleted', $requirement, $old, []);
        $requirement->delete();
        return back()->with('status', 'Persyaratan dihapus.');
    }

    private function data(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:2000'],
            'allowed_extensions' => ['required', 'regex:/^[a-z0-9]+(,[a-z0-9]+)*$/', 'max:100'],
            'max_kb' => ['required', 'integer', 'min:100', 'max:10240'], 'is_required' => ['required', 'boolean'],
            'requires_performance' => ['required', 'boolean'], 'performance_years' => ['required', 'integer', 'min:1', 'max:5'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:1000'], 'is_active' => ['required', 'boolean'],
        ]);
    }
}
